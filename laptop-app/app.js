(function () {
    'use strict';

    const CACHE_TTL_MS = 24 * 60 * 60 * 1000;
    const root = document.getElementById('root');

    const state = {
        config: { baseUrl: '', appTitle: 'Student App', primaryColor: '#1e3a8a', accentColor: '#2563eb' },
        session: null,
        authMode: 'login', // login | forgot
        forgotPrefillEmail: '',
        siteHeroBanners: [],
        heroSlideIdx: 0,
        batches: [],
        activeBatchId: '',
        view: 'courses', // courses | dashboard | subjects | chapters | videos | books | notes | homework | syllabus | tests | exam_runner | answer_sheet | doubts | progress | academic | certificates
        historyStack: [],
        loadingView: false,
        selectedSubject: null,
        selectedChapter: null,
        subjects: [],
        chapters: [],
        videos: [],
        materials: { books: [], notes: [], syllabus: [] },
        homeworks: [],
        offlineItems: [],
        activeDownloads: {},
        online: navigator.onLine,
        userMenuOpen: false,
        currentVideo: null,
        plyr: null,
        speedIdx: 0,
        speeds: [1, 1.25, 1.5, 2, 0.75],
        splitKind: 'books',
        splitBatchId: '',
        splitMaterials: {},
        currentPdfModal: null,
        theme: 'light',
        notifOpen: false,
        notifications: [],
        notifUnread: 0,
        lastNotifId: '',
        doubtChatOpen: false,
        savedCreds: null,
        viewLimitsCache: {},
    };

    const api = window.nexeduApp;
    const vault = window.nexeduDesktop;
    const extras = window.createNexStudentExtras
        ? window.createNexStudentExtras({ state, api, esc, showToast, navigate, render, openPdfModal, loadMaterials, getWatermarkText })
        : null;

    function esc(s) {
        return String(s == null ? '' : s)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function showToast(msg, kind = '') {
        const wrap = document.getElementById('toastWrap');
        if (!wrap) return;
        const el = document.createElement('div');
        el.className = 'toast-msg' + (kind ? ' ' + kind : '');
        el.textContent = msg;
        wrap.appendChild(el);
        setTimeout(() => { if (el.parentNode) el.parentNode.removeChild(el); }, 3600);
    }

    function makeToken() {
        const arr = new Uint8Array(16);
        crypto.getRandomValues(arr);
        return 'win_' + Array.from(arr, (b) => b.toString(16).padStart(2, '0')).join('');
    }

    async function cacheGet(key) {
        return api ? await api.cacheGet(key) : null;
    }

    async function cacheSet(key, val) {
        if (api) await api.cacheSet(key, val);
    }

    async function getCachedWithMeta(key) {
        const entry = await cacheGet(key);
        if (!entry || typeof entry !== 'object' || !('data' in entry)) return null;
        return entry;
    }

    async function setCachedWithMeta(key, data) {
        await cacheSet(key, { ts: Date.now(), data });
    }

    async function refreshOfflineList() {
        if (!vault) return;
        try {
            state.offlineItems = (await vault.listOffline()) || [];
            if (typeof vault.getActiveDownloads === 'function') {
                state.activeDownloads = (await vault.getActiveDownloads()) || {};
            }
        } catch (_) {}
    }

    function isSavedOffline(id) {
        const sid = String(id);
        return state.offlineItems.some((x) => String(x.videoId) === sid);
    }

    function getActiveBatchName() {
        const b = state.batches.find((x) => String(x.id) === String(state.activeBatchId));
        return b ? b.name : (state.session && state.session.studentData && state.session.studentData.batchName) || 'Active Course';
    }

    function getWatermarkText() {
        const sd = (state.session && state.session.studentData) || {};
        return [sd.fullName || 'Student', sd.mobile || sd.enrollmentId || ''].filter(Boolean).join(' • ');
    }

    // ── INITIALIZATION & SUSPENSION / EXPIRY CHECK ───────────────────────────
    async function init() {
        if (api) {
            state.config = (await api.getConfig()) || state.config;
            if (state.config && state.config.appTitle) {
                document.title = state.config.appTitle;
            }
            if (state.config && state.config.primaryColor) {
                document.documentElement.style.setProperty('--brand-primary', state.config.primaryColor);
            }
            if (state.config && state.config.accentColor) {
                document.documentElement.style.setProperty('--brand-accent', state.config.accentColor);
            }
            state.session = await cacheGet('session');
            const cachedBanners = await cacheGet('siteHeroBanners');
            if (Array.isArray(cachedBanners)) state.siteHeroBanners = cachedBanners;
            const savedTheme = await cacheGet('theme');
            if (savedTheme === 'dark' || savedTheme === 'light') state.theme = savedTheme;
            state.lastNotifId = (await cacheGet('lastNotifId')) || '';
            state.viewLimitsCache = (await cacheGet('viewLimitsCache')) || {};
            if (typeof api.getSavedCredentials === 'function') {
                state.savedCreds = await api.getSavedCredentials();
            }
            loadSiteHeroBanners();
        }
        document.body.classList.toggle('dark', state.theme === 'dark');
        await refreshOfflineList();

        window.addEventListener('online', () => {
            state.online = true;
            render();
            if (state.session) checkSyncState(false);
        });
        window.addEventListener('offline', () => { state.online = false; render(); });

        if (vault && typeof vault.onDownloadProgress === 'function') {
            vault.onDownloadProgress((d) => {
                if (!d || !d.videoId) return;
                const vid = String(d.videoId);
                if (d.percent >= 100) {
                    delete state.activeDownloads[vid];
                    refreshOfflineList().then(() => updateDownloadUI(vid, d));
                } else {
                    state.activeDownloads[vid] = d;
                    updateDownloadUI(vid, d);
                }
            });
        }

        if (state.session && state.session.studentData) {
            hydrateBatchesFromSession();
            state.view = 'courses';
            render();
            checkSyncState(false).then((ok) => {
                if (ok && state.activeBatchId) autoSyncActiveBatch(false);
            });
            fetchNotifications(false);
            setInterval(() => { if (state.session && state.online) fetchNotifications(true); }, 90 * 1000);
        } else {
            render();
        }
    }

    function hydrateBatchesFromSession() {
        const sd = state.session.studentData || {};
        const savedBatches = Array.isArray(state.session.batches) ? state.session.batches : [];
        if (savedBatches.length) {
            state.batches = savedBatches;
        } else {
            const ids = String(sd.batchId || '').split(',').map((x) => x.trim()).filter(Boolean);
            state.batches = ids.map((id, i) => ({
                id,
                name: i === 0 && sd.batchName ? sd.batchName : ('Course #' + id),
                image: '',
                description: '',
                startDate: '',
            }));
        }
        if (!state.activeBatchId || !state.batches.some((b) => String(b.id) === String(state.activeBatchId))) {
            state.activeBatchId = state.session.activeBatchId || (state.batches[0] ? String(state.batches[0].id) : '');
        }
    }

    async function forceLocalLogout(reasonMsg) {
        if (vault) await vault.clearOffline();
        if (api) await api.cacheClear();
        state.session = null;
        state.batches = [];
        state.activeBatchId = '';
        state.view = 'courses';
        state.historyStack = [];
        await refreshOfflineList();
        render();
        if (reasonMsg) showToast(reasonMsg, 'err');
    }

    async function checkSyncState(showFeedback) {
        if (!state.online || !state.session || !state.session.studentData) return false;
        const sd = state.session.studentData;
        const pendingViews = (await cacheGet('pendingOfflineViews')) || [];
        const syncParams = {
            student_id: sd.studentId,
            batch_id: state.activeBatchId || '',
            admin_id: sd.adminId,
            token: state.session.token,
        };
        if (Array.isArray(pendingViews) && pendingViews.length) {
            syncParams.offline_views = JSON.stringify(pendingViews);
        }
        const res = await api.apiPost('home/app_sync_state', syncParams);
        if (!res || res.offline) return false;
        if (Array.isArray(pendingViews) && pendingViews.length) {
            const latestPending = (await cacheGet('pendingOfflineViews')) || [];
            await cacheSet('pendingOfflineViews', latestPending.slice(pendingViews.length));
        }
        if (res.forceLogout === true || res.sessionValid === false) {
            await forceLocalLogout(res.msg || 'Your session is no longer active.');
            return false;
        }
        if (Array.isArray(res.enrolledBatches)) {
            state.batches = res.enrolledBatches.map((b) => ({
                id: String(b.id),
                name: b.batchName || ('Course #' + b.id),
                image: b.batchImage || '',
                description: b.description || '',
                startDate: b.startDate || '',
            }));
            if (state.batches.length && !state.batches.some((b) => String(b.id) === String(state.activeBatchId))) {
                state.activeBatchId = String(state.batches[0].id);
                if (state.view !== 'courses') state.view = 'courses';
                showToast('Your previously selected course expired or is inactive.', 'err');
            } else if (!state.batches.length) {
                state.activeBatchId = '';
                state.view = 'courses';
            }
            state.session.batches = state.batches;
            state.session.activeBatchId = state.activeBatchId;
            await cacheSet('session', state.session);
            render();
        }
        if (showFeedback) showToast('Course & account status synced.', 'ok');
        return true;
    }

    async function autoSyncActiveBatch(force) {
        if (!state.online || !state.activeBatchId || !state.session) return;
        try {
            await Promise.all([
                loadSubjects(force),
                loadMaterials(state.activeBatchId, force),
                loadHomeworks(force),
                loadSyllabus(force),
            ]);
        } catch (_) {}
    }

    async function fetchNotifications(showInAppToast) {
        if (!state.online || !state.session || !state.session.studentData) return;
        try {
            const sd = state.session.studentData;
            const res = await api.apiPost('home/recent_notifications', {
                student_id: sd.studentId,
                batch_id: state.activeBatchId || '',
                token: state.session.token,
                limit: '20',
            });
            const list = (res && (res.recentNotifications || res.notifications || res.data)) || [];
            if (!Array.isArray(list)) return;
            state.notifications = list;
            state.notifUnread = (res && res.unreadTotal != null)
                ? Number(res.unreadTotal)
                : list.filter((x) => Number(x.status) === 0).length;
            if (list.length) {
                const newestId = String(list[0].id || list[0].time || list[0].msg || '');
                if (showInAppToast && state.notifUnread > 0 && state.lastNotifId && newestId && newestId !== state.lastNotifId) {
                    const n = list[0];
                    showToast((n.notification_type || 'Notice') + ': ' + (n.msg || n.title || 'New update'), 'ok');
                }
                if (newestId) {
                    state.lastNotifId = newestId;
                    await cacheSet('lastNotifId', newestId);
                }
            }
            render();
        } catch (_) {}
    }

    async function markNotificationsRead() {
        if (!state.online || !state.session || !state.session.studentData) return;
        state.notifUnread = 0;
        const badge = document.querySelector('#hdrNotifBtn .notif-badge');
        if (badge) { badge.classList.remove('show'); badge.textContent = ''; }
        try {
            const sd = state.session.studentData;
            await api.apiPost('home/mark_notifications_read', {
                student_id: sd.studentId,
                batch_id: state.activeBatchId || '',
                token: state.session.token,
            });
            state.notifications = state.notifications.map((n) => Object.assign({}, n, { status: 1 }));
        } catch (_) {}
    }

    function handleNotificationClick(n) {
        if (!n) return;
        state.notifOpen = false;
        const t = String(n.notification_type || '').toLowerCase();
        const u = String(n.url || '').toLowerCase();
        if (t.includes('live') || u.includes('live')) { openLiveClass(); return; }
        if (t.includes('doubt') || u.includes('doubt')) { if (extras && extras.openDoubtChatbot) extras.openDoubtChatbot(); return; }
        if (t.includes('homework') || u.includes('homework')) { navigate('homework'); return; }
        if (t.includes('video') || u.includes('video')) { navigate('subjects'); return; }
        if (t.includes('book') || u.includes('book')) { navigate('books'); return; }
        if (t.includes('note') || u.includes('note')) { navigate('notes'); return; }
        if (t.includes('test') || t.includes('mock') || t.includes('practice') || t.includes('exam') || u.includes('mcq')) { navigate('tests'); return; }
        if (t.includes('progress') || t.includes('certificate')) { navigate(t.includes('cert') ? 'certificates' : 'progress'); return; }
        render();
    }

    // ── LOGIN / LOGOUT ───────────────────────────────────────────────────────
    async function handleLogin(ev) {
        ev.preventDefault();
        const u = document.getElementById('loginUser').value.trim();
        const p = document.getElementById('loginPass').value;
        const errEl = document.getElementById('loginErr');
        const btn = document.getElementById('loginBtn');
        errEl.style.display = 'none';
        if (!u || !p) {
            errEl.textContent = 'Please enter your Enrollment ID / Email and Password.';
            errEl.style.display = 'block';
            return;
        }
        btn.disabled = true;
        btn.textContent = 'Signing in...';
        try {
            const persistentDeviceId = (api && typeof api.getDeviceId === 'function') ? await api.getDeviceId() : makeToken();
            const sessionToken = makeToken();
            const rememberEl = document.getElementById('loginRemember');
            const shouldRemember = Boolean(rememberEl && rememberEl.checked);
            const res = await api.apiPost('home/login', {
                username: u,
                password: p,
                token: sessionToken,
                versionCode: '100',
                device_id: persistentDeviceId || sessionToken,
                device_name: 'Windows Desktop App',
                device_os_version: 'Windows',
            });
            if (!res || (res.status !== 'true' && res.status !== true) || !res.studentData) {
                throw new Error((res && res.msg) || 'Invalid credentials or offline.');
            }
            if (api && typeof api.saveCredentials === 'function' && typeof api.clearSavedCredentials === 'function') {
                if (shouldRemember) {
                    await api.saveCredentials(u, p);
                    state.savedCreds = { username: u, password: p };
                } else {
                    await api.clearSavedCredentials();
                    state.savedCreds = null;
                }
            }
            state.session = {
                studentData: res.studentData,
                token: sessionToken,
                deviceId: persistentDeviceId,
                activeBatchId: String(res.studentData.batchId || '').split(',')[0].trim(),
                batches: [],
            };
            hydrateBatchesFromSession();
            await cacheSet('session', state.session);
            state.view = 'courses';
            state.historyStack = [];
            render();
            await checkSyncState(false);
            if (state.activeBatchId) autoSyncActiveBatch(true);
            fetchNotifications(false);
        } catch (err) {
            errEl.textContent = err.message || 'Sign in failed.';
            errEl.style.display = 'block';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Sign In';
        }
    }

    async function handleForgotPassword(ev) {
        ev.preventDefault();
        const emailEl = document.getElementById('forgotEmail');
        const errEl = document.getElementById('forgotErr');
        const okEl = document.getElementById('forgotOk');
        const btn = document.getElementById('forgotBtn');
        const email = emailEl ? emailEl.value.trim() : '';
        errEl.style.display = 'none';
        okEl.style.display = 'none';
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errEl.textContent = 'Please enter a valid registered email address.';
            errEl.style.display = 'block';
            return;
        }
        if (!navigator.onLine) {
            errEl.textContent = 'Internet connection is required to reset your password.';
            errEl.style.display = 'block';
            return;
        }
        btn.disabled = true;
        btn.textContent = 'Sending...';
        try {
            const res = await api.apiPost('home/reset_password', { email });
            if (res && (res.status === 'true' || res.status === true || res.status === 1 || res.status === '1')) {
                okEl.textContent = res.msg || `We've sent a new password to ${email}. Please check your inbox and spam folder.`;
                okEl.style.display = 'block';
            } else {
                errEl.textContent = (res && res.msg) || 'Could not reset password. Please check your email address.';
                errEl.style.display = 'block';
            }
        } catch (err) {
            errEl.textContent = err.message || 'Could not reach the server. Please try again.';
            errEl.style.display = 'block';
        } finally {
            btn.disabled = false;
            btn.textContent = 'Send New Password';
        }
    }

    async function handleLogout() {
        if (!confirm('Sign out of your student account?')) return;
        try {
            if (state.online && state.session && state.session.studentData) {
                await api.apiPost('home/logout', {
                    student_id: state.session.studentData.studentId,
                    token: state.session.token,
                    device_id: state.session.deviceId || state.session.token,
                });
            }
        } catch (_) {}
        await forceLocalLogout('');
    }

    // ── NAVIGATION ───────────────────────────────────────────────────────────
    function navigate(nextView, pushHistory = true) {
        if (nextView === 'doubts') {
            if (extras && extras.openDoubtChatbot) extras.openDoubtChatbot();
            return;
        }
        if (pushHistory && state.view !== nextView) {
            state.historyStack.push(state.view);
        }
        state.view = nextView;
        state.userMenuOpen = false;
        render();
        if (nextView === 'subjects') loadSubjects(false);
        if (nextView === 'books' || nextView === 'notes') loadMaterials(state.activeBatchId, false);
        if (nextView === 'homework') loadHomeworks(false);
        if (nextView === 'syllabus') loadSyllabus(false);
        if (extras) extras.onNavigate(nextView);
    }

    function openCourse(batchId) {
        state.activeBatchId = String(batchId);
        if (state.session) {
            state.session.activeBatchId = state.activeBatchId;
            cacheSet('session', state.session);
        }
        state.historyStack = ['courses'];
        navigate('dashboard', false);
        autoSyncActiveBatch(false);
    }

    function goBack() {
        if (state.view === 'exam_runner' && state.activeExam) {
            if (!window.confirm('Exit active exam? Unsubmitted answers may be lost.')) return;
            if (extras) extras.clearExamTimer();
            state.activeExam = null;
        }
        if (state.historyStack.length) {
            const prev = state.historyStack.pop();
            navigate(prev, false);
        } else if (state.view !== 'courses') {
            navigate('courses', false);
        }
    }

    async function switchBatch(batchId) {
        state.activeBatchId = String(batchId);
        if (state.session) {
            state.session.activeBatchId = state.activeBatchId;
            await cacheSet('session', state.session);
        }
        if (state.view === 'courses') {
            openCourse(batchId);
            return;
        }
        if (state.view === 'subjects' || state.view === 'chapters' || state.view === 'videos') {
            state.view = 'subjects';
            state.historyStack = ['courses', 'dashboard'];
            loadSubjects(false);
        } else if (state.view === 'books' || state.view === 'notes') {
            loadMaterials(state.activeBatchId, false);
        } else if (state.view === 'homework') {
            loadHomeworks(false);
        } else if (state.view === 'syllabus') {
            loadSyllabus(false);
        } else if (extras && ['tests', 'progress', 'academic', 'certificates'].includes(state.view)) {
            extras.onNavigate(state.view);
        } else {
            render();
        }
        if (state.doubtChatOpen && extras && extras.openDoubtChatbot) {
            extras.openDoubtChatbot();
        }
        fetchNotifications(false);
    }

    async function syncAllNow() {
        if (!state.online) { showToast('You are currently offline.', 'err'); return; }
        state.userMenuOpen = false;
        render();
        const ok = await checkSyncState(false);
        if (!ok) return;
        if (state.activeBatchId) {
            await Promise.all([
                loadSubjects(true),
                loadMaterials(state.activeBatchId, true),
                loadHomeworks(true),
                loadSyllabus(true),
                state.selectedSubject ? openSubject(state.selectedSubject, true) : Promise.resolve(),
                state.selectedChapter ? openChapter(state.selectedChapter, true) : Promise.resolve(),
            ]);
        }
        showToast('All courses & content synced!', 'ok');
    }

    // ── DATA LOADERS (CACHE-FIRST + 24H REFRESH) ─────────────────────────────
    async function loadSubjects(forceRefresh) {
        if (!state.activeBatchId) return;
        const key = 'subjects_' + state.activeBatchId;
        const cached = await getCachedWithMeta(key);
        if (cached) {
            state.subjects = cached.data || [];
            state.loadingView = false;
            render();
        } else {
            state.loadingView = true;
            render();
        }
        if (state.online && state.session) {
            const sd = state.session.studentData;
            const res = await api.apiPost('home/get_subject', {
                batch_id: state.activeBatchId,
                admin_id: sd.adminId,
                student_id: sd.studentId,
                token: state.session.token,
            });
            state.loadingView = false;
            if (res && (res.status === 'true' || res.status === true) && Array.isArray(res.subject)) {
                state.subjects = res.subject;
                await setCachedWithMeta(key, res.subject);
            }
            render();
        } else {
            state.loadingView = false;
        }
    }

    async function openSubject(sub, bgOnly = false) {
        state.selectedSubject = sub;
        const key = `chapters_${state.activeBatchId}_${sub.id}`;
        const cached = await getCachedWithMeta(key);
        const cachedList = cached ? (cached.data || []).filter((c) => c.videoCount === undefined || Number(c.videoCount) > 0) : [];
        state.chapters = cachedList;
        if (!bgOnly) {
            state.loadingView = !cached;
            navigate('chapters', true);
        }

        if (state.online && state.session) {
            const sd = state.session.studentData;
            const res = await api.apiPost('home/get_chapter', {
                subject_id: sub.id,
                student_id: sd.studentId,
                batch_id: state.activeBatchId,
                only_with_videos: 1,
                token: state.session.token,
            });
            if (!state.selectedSubject || String(state.selectedSubject.id) !== String(sub.id)) return;
            state.loadingView = false;
            const rawList = (res && (res.chapter || res.chapters)) || [];
            if (Array.isArray(rawList)) {
                const filtered = rawList.filter((c) => c.videoCount === undefined || Number(c.videoCount) > 0);
                state.chapters = filtered;
                await setCachedWithMeta(key, filtered);
            }
            render();
        } else {
            state.loadingView = false;
        }
    }

    async function openChapter(chap, bgOnly = false) {
        state.selectedChapter = chap;
        const subId = state.selectedSubject ? String(state.selectedSubject.id) : '0';
        const key = `videos_${state.activeBatchId}_${subId}_${chap.id}`;
        const cached = await getCachedWithMeta(key);
        state.videos = cached ? (cached.data || []) : [];
        if (!bgOnly) {
            state.loadingView = !cached;
            navigate('videos', true);
        }

        if (state.online && state.session) {
            const sd = state.session.studentData;
            const res = await api.apiPost('home/video_lecture', {
                batch_id: state.activeBatchId,
                admin_id: sd.adminId,
                chapter: chap.id,
                page_no: 1,
                student_id: sd.studentId,
                token: state.session.token,
            });
            if (!state.selectedChapter || String(state.selectedChapter.id) !== String(chap.id)) return;
            state.loadingView = false;
            const list = (res && (res.videoLecture || res.videos || res.video)) || [];
            if (Array.isArray(list)) {
                state.videos = list;
                await setCachedWithMeta(key, list);
                const nextCache = Object.assign({}, state.viewLimitsCache || {});
                list.forEach((v) => {
                    nextCache[String(v.id)] = {
                        viewRestricted: Number(v.view_restricted || 0) === 1,
                        viewLimitExempt: Number(v.view_limit_exempt || 0) === 1,
                        viewsTotal: v.views_total != null ? Number(v.views_total) : null,
                        viewsRemaining: v.views_remaining != null ? Number(v.views_remaining) : null,
                        resumeUntilMs: v.resume_until ? Date.parse(v.resume_until) || 0 : 0,
                    };
                });
                state.viewLimitsCache = nextCache;
                await cacheSet('viewLimitsCache', nextCache);
            }
            render();
        } else {
            state.loadingView = false;
        }
    }

    function normalizePdfUrl(item) {
        const u = String(item.url || '');
        const fn = String(item.fileName || item.file_name || '');
        if (!u) return '';
        if (u.includes('gdrive_material/') || u.includes('/stream/')) return u;
        if (u.endsWith('/')) {
            if (!fn) return '';
            let safeFn = fn;
            try { safeFn = decodeURIComponent(fn); } catch (_) {}
            return u + (safeFn.includes('/') ? safeFn : encodeURIComponent(safeFn));
        }
        return u;
    }

    async function loadMaterials(batchId, forceRefresh) {
        const bid = String(batchId || state.activeBatchId);
        if (!bid) return { books: [], notes: [] };
        const key = 'materials_' + bid;
        const cached = await getCachedWithMeta(key);
        if (cached) {
            if (bid === String(state.activeBatchId)) state.materials = cached.data;
            state.splitMaterials[bid] = cached.data;
            state.loadingView = false;
            render();
        } else if (bid === String(state.activeBatchId)) {
            state.loadingView = true;
            render();
        }
        if (state.online && state.session) {
            const sd = state.session.studentData;
            const res = await api.apiPost('Home/list_book_notes_paper', {
                batch_id: bid,
                student_id: sd.studentId,
                token: state.session.token,
            });
            state.loadingView = false;
            if (res && (res.status === 'true' || res.status === true)) {
                const books = (res.bookPdf || []).map((b) => ({
                    id: String(b.id),
                    title: b.title || 'Book',
                    subjectId: String(b.subject || ''),
                    subjectName: b.subjectName || b.subject_name || '',
                    url: b.streamUrl || normalizePdfUrl(b),
                    streamUrl: b.streamUrl || '',
                    streamHeaders: b.streamHeaders || null,
                    encrypted: Boolean(b.encrypted),
                    decKey: b.decKey || '',
                    decIv: b.decIv || '',
                    mimeType: b.mimeType || 'application/pdf',
                    type: 'book',
                }));
                const notes = (res.notesPdf || []).map((n) => ({
                    id: String(n.id),
                    title: n.title || 'Notes',
                    subjectId: String(n.subject || ''),
                    subjectName: n.subjectName || n.subject_name || '',
                    topic: String(n.topic || ''),
                    url: n.streamUrl || normalizePdfUrl(n),
                    streamUrl: n.streamUrl || '',
                    streamHeaders: n.streamHeaders || null,
                    encrypted: Boolean(n.encrypted),
                    decKey: n.decKey || '',
                    decIv: n.decIv || '',
                    mimeType: n.mimeType || 'application/pdf',
                    type: 'notes',
                }));
                const data = { books, notes };
                await setCachedWithMeta(key, data);
                state.splitMaterials[bid] = data;
                if (bid === String(state.activeBatchId)) state.materials = data;
            }
            render();
        } else {
            state.loadingView = false;
        }
        return state.splitMaterials[bid] || { books: [], notes: [] };
    }

    async function loadHomeworks(forceRefresh) {
        if (!state.activeBatchId) return;
        const key = 'homework_' + state.activeBatchId;
        const cached = await getCachedWithMeta(key);
        if (cached) {
            state.homeworks = cached.data || [];
            state.loadingView = false;
            render();
        } else {
            state.loadingView = true;
            render();
        }
        if (state.online && state.session) {
            const sd = state.session.studentData;
            const res = await api.apiPost('home/homework_list', {
                student_id: sd.studentId,
                batch_id: state.activeBatchId,
                admin_id: sd.adminId,
                subject_id: '',
                chapter_id: '',
                token: state.session.token,
            });
            state.loadingView = false;
            const list = (res && (res.homeworks || res.homework || res.data)) || [];
            if (Array.isArray(list)) {
                state.homeworks = list;
                await setCachedWithMeta(key, list);
            }
            render();
        } else {
            state.loadingView = false;
        }
    }

    async function loadSyllabus(forceRefresh) {
        if (!state.activeBatchId) return;
        const key = 'syllabus_' + state.activeBatchId;
        const cached = await getCachedWithMeta(key);
        if (cached) {
            state.materials.syllabus = cached.data || [];
            state.loadingView = false;
            render();
        } else {
            state.loadingView = true;
            render();
        }
        if (state.online) {
            const res = await api.apiPost('home/get_syllabus_data', { batch_id: state.activeBatchId });
            state.loadingView = false;
            const list = (res && (res.syllabusData || res.data || [])) || [];
            state.materials.syllabus = Array.isArray(list) ? list : [];
            await setCachedWithMeta(key, state.materials.syllabus);
            render();
        } else {
            state.loadingView = false;
        }
    }

    // ── LIVE CLASS (ALL ENROLLED COURSES) ───────────────────────────────────
    function buildLiveJitsiUrl(c) {
        const direct = c.meeting_url || c.jitsi_url || c.live_url || c.url || '';
        if (direct && /^https?:\/\//i.test(direct)) return direct;
        const room = String(c.meetingNumber || c.meeting_number || c.room_name || c.roomName || '').trim();
        const jitsiHost = (state.config && state.config.jitsiUrl) || 'https://meet.easyconect.in';
        if (room) {
            const sd = (state.session && state.session.studentData) || {};
            const displayName = encodeURIComponent(JSON.stringify(sd.fullName || sd.name || 'Student'));
            const hashParams = [
                'userInfo.displayName=' + displayName,
                'config.prejoinPageEnabled=false',
                'config.startWithAudioMuted=true',
                'config.startWithVideoMuted=true',
                'config.disableDeepLinking=true',
                'config.disableInviteFunctions=true',
                'interfaceConfig.SHOW_JITSI_WATERMARK=false',
            ].join('&');
            return jitsiHost.replace(/\/+$/, '') + '/' + encodeURIComponent(room) + '#' + hashParams;
        }
        return state.config.baseUrl + '/student/live-class';
    }

    function stopLiveClassPoll() {
        if (state.livePollTimer) {
            clearInterval(state.livePollTimer);
            state.livePollTimer = null;
        }
        state.livePollConsecutiveInactive = 0;
        state.liveSessionBatchId = '';
        if (state.lkRoom) {
            try { state.lkRoom.disconnect(); } catch (_) {}
            state.lkRoom = null;
        }
    }

    // ── LIVEKIT (self-hosted HD) — used automatically when admin selects LiveKit ──
    function ensureLiveKitLib() {
        if (window.LivekitClient) return Promise.resolve(window.LivekitClient);
        const load = (src) => new Promise((resolve, reject) => {
            const s = document.createElement('script');
            s.src = src;
            s.async = true;
            s.onload = () => (window.LivekitClient ? resolve(window.LivekitClient) : reject(new Error('LiveKit SDK unavailable')));
            s.onerror = () => { s.remove(); reject(new Error('LiveKit SDK failed to load')); };
            document.head.appendChild(s);
        });
        return load('assets/vendor/livekit/livekit-client.umd.min.js')
            .catch(() => load('https://cdn.jsdelivr.net/npm/livekit-client@2/dist/livekit-client.umd.min.js'));
    }

    async function mountLiveKitClassroom(batchId) {
        const slot = document.getElementById('playerSlot');
        const sd = state.session.studentData || {};
        const myName = sd.fullName || sd.name || 'Student';
        slot.innerHTML = `
            <div id="lkStage" style="position:relative;width:100%;height:100%;background:#202124;display:flex;flex-direction:column;overflow:hidden;">
                <div style="flex:1;position:relative;background:#000;display:flex;align-items:center;justify-content:center;overflow:hidden;">
                    <div id="lkVid" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;">
                        <div id="lkMsg" style="color:#9aa0a6;font-size:14px;text-align:center;padding:24px;">Connecting to live class…</div>
                    </div>
                    <button type="button" id="lkAudioBtn" style="display:none;position:absolute;top:14px;left:50%;transform:translateX(-50%);background:#1a73e8;color:#fff;border:0;padding:9px 16px;border-radius:99px;font-weight:600;cursor:pointer;z-index:5;">Click to enable audio</button>
                    <div id="lkAud" style="display:none;"></div>
                    <div id="lkChatBox" style="display:none;position:absolute;right:12px;top:12px;bottom:12px;width:300px;background:#2d2e30;border:1px solid #3c4043;border-radius:12px;flex-direction:column;z-index:10;color:#e8eaed;">
                        <div style="padding:10px 12px;border-bottom:1px solid #3c4043;font-size:13px;font-weight:600;display:flex;justify-content:space-between;align-items:center;">
                            <span>In-call messages</span>
                            <button type="button" id="lkChatClose" style="background:none;border:0;color:#9aa0a6;cursor:pointer;font-size:16px;">&times;</button>
                        </div>
                        <div id="lkChatList" style="flex:1;overflow-y:auto;padding:10px;display:flex;flex-direction:column;gap:8px;font-size:12px;"></div>
                        <form id="lkChatForm" style="padding:8px;border-top:1px solid #3c4043;display:flex;gap:6px;">
                            <input id="lkChatInput" placeholder="Message…" autocomplete="off" style="flex:1;background:#3c4043;border:1px solid #5f6368;border-radius:99px;padding:7px 12px;color:#fff;font-size:12px;outline:none;">
                            <button type="submit" style="background:#8ab4f8;color:#202124;border:0;border-radius:99px;padding:0 12px;font-weight:700;font-size:12px;cursor:pointer;">Send</button>
                        </form>
                    </div>
                </div>
                <div style="height:58px;background:#202124;border-top:1px solid #3c4043;display:flex;align-items:center;justify-content:center;gap:12px;flex-shrink:0;">
                    <button type="button" id="lkMicBtn" style="height:40px;padding:0 16px;border-radius:99px;border:0;background:#ea4335;color:#fff;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;">
                        <svg id="lkMicOnIco" width="16" height="16" fill="currentColor" viewBox="0 0 24 24" style="display:none;"><path d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3zm5.91-3c-.49 0-.9.36-.98.85C16.52 14.2 14.47 16 12 16s-4.52-1.8-4.93-4.15c-.08-.49-.49-.85-.98-.85-.61 0-1.09.54-1 1.14.49 3 2.89 5.35 5.91 5.78V20c0 .55.45 1 1 1s1-.45 1-1v-2.08c3.02-.43 5.42-2.78 5.91-5.78.1-.6-.39-1.14-1-1.14z"/></svg>
                        <svg id="lkMicOffIco" width="16" height="16" fill="currentColor" viewBox="0 0 24 24"><path d="M19 11h-1.7c0 .74-.16 1.43-.43 2.05l1.23 1.23c.56-.98.9-2.09.9-3.28zm-4.02.17c0-.06.02-.11.02-.17V5c0-1.66-1.34-3-3-3S9 3.34 9 5v.18l5.98 5.99zM4.27 3L3 4.27l6.01 6.01V11c0 1.66 1.33 3 2.99 3 .22 0 .44-.03.65-.08l1.66 1.66c-.71.33-1.5.52-2.31.52-2.76 0-5.3-2.1-5.3-5.1H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c.91-.13 1.77-.45 2.54-.9L19.73 21 21 19.73 4.27 3z"/></svg>
                        <span id="lkMicLbl">Mic Off</span>
                    </button>
                    <button type="button" id="lkChatBtn" style="height:38px;padding:0 16px;border-radius:99px;border:0;background:#3c4043;color:#e8eaed;font-size:12px;font-weight:600;cursor:pointer;">Chat</button>
                    <button type="button" id="lkLeaveBtn" style="height:38px;padding:0 18px;border-radius:99px;border:0;background:#ea4335;color:#fff;font-size:12px;font-weight:700;cursor:pointer;">Leave</button>
                </div>
            </div>`;
        const msg = (t) => { const el = document.getElementById('lkMsg'); if (el) el.textContent = t; };
        let grant;
        try {
            grant = await api.apiPost('home/livekit_join_token', {
                student_id: sd.studentId,
                batch_id: batchId,
                token: state.session.token,
            });
        } catch (_) { grant = null; }
        if (!grant || String(grant.status).toLowerCase() !== 'true' || !grant.token || !grant.wsUrl) {
            msg((grant && grant.msg) || 'Could not join the live class right now.');
            return false;
        }
        let LK;
        try { LK = await ensureLiveKitLib(); } catch (e) { msg('Live class player could not load. Check your internet.'); return false; }
        if (!state.isLiveClassOpen) return false;

        const room = new LK.Room({ adaptiveStream: false, dynacast: true });
        state.lkRoom = room;
        const vid = document.getElementById('lkVid');
        const aud = document.getElementById('lkAud');
        const audioBtn = document.getElementById('lkAudioBtn');
        const chatBox = document.getElementById('lkChatBox');
        const chatList = document.getElementById('lkChatList');
        const chatBtn = document.getElementById('lkChatBtn');
        const micBtn = document.getElementById('lkMicBtn');
        let micOn = false;
        let unread = 0;

        const addChat = (sender, text, isSelf) => {
            const d = document.createElement('div');
            d.style.cssText = `background:${isSelf ? '#1e3a5f' : '#3c4043'};border-radius:10px;padding:7px 10px;word-break:break-word;`;
            d.textContent = `${sender}: ${text}`;
            chatList.appendChild(d);
            chatList.scrollTop = chatList.scrollHeight;
            if (chatBox.style.display === 'none' && !isSelf) {
                unread++;
                chatBtn.textContent = `Chat (${unread})`;
            }
        };

        chatBtn.onclick = () => {
            const open = chatBox.style.display === 'none';
            chatBox.style.display = open ? 'flex' : 'none';
            chatBtn.style.background = open ? '#8ab4f8' : '#3c4043';
            chatBtn.style.color = open ? '#202124' : '#e8eaed';
            if (open) { unread = 0; chatBtn.textContent = 'Chat'; }
        };
        document.getElementById('lkChatClose').onclick = () => chatBtn.click();
        document.getElementById('lkLeaveBtn').onclick = () => closePlayerModal();
        micBtn.onclick = async () => {
            micOn = !micOn;
            try {
                await room.localParticipant.setMicrophoneEnabled(micOn);
                document.getElementById('lkMicLbl').textContent = micOn ? 'Mic Live' : 'Mic Off';
                document.getElementById('lkMicOnIco').style.display = micOn ? '' : 'none';
                document.getElementById('lkMicOffIco').style.display = micOn ? 'none' : '';
                micBtn.style.background = micOn ? '#8ab4f8' : '#ea4335';
                micBtn.style.color = micOn ? '#202124' : '#fff';
            } catch (_) { micOn = !micOn; }
        };
        document.getElementById('lkChatForm').onsubmit = async (e) => {
            e.preventDefault();
            const inp = document.getElementById('lkChatInput');
            const tx = (inp.value || '').trim();
            if (!tx) return;
            inp.value = '';
            addChat(myName, tx, true);
            try {
                await room.localParticipant.publishData(
                    new TextEncoder().encode(JSON.stringify({ type: 'chat', sender: myName, text: tx })),
                    { reliable: true }
                );
            } catch (_) {}
        };

        room.on(LK.RoomEvent.ParticipantDisconnected, (part) => {
            const id = (part && part.identity) ? String(part.identity) : '';
            if (id.startsWith('teacher_') || id.startsWith('admin_')) {
                showToast('The teacher has ended this live class.', 'info');
                closePlayerModal();
            }
        });
        room.on(LK.RoomEvent.DataReceived, (payload, part) => {
            try {
                const m = JSON.parse(new TextDecoder().decode(payload));
                if (!m) return;
                if (m.type === 'chat' && m.text) addChat((part && (part.name || part.identity)) || m.sender || 'User', m.text, false);
                else if (m.type === 'class_ended') {
                    showToast('The teacher has ended this live class.', 'info');
                    closePlayerModal();
                }
            } catch (_) {}
        });
        const forceHighQuality = (pub) => {
            if (!pub) return;
            try {
                if (typeof pub.setVideoQuality === 'function' && LK.VideoQuality) {
                    pub.setVideoQuality(LK.VideoQuality.HIGH);
                }
                if (typeof pub.setVideoDimensions === 'function') {
                    pub.setVideoDimensions({ width: 1920, height: 1080 });
                }
            } catch (_) {}
        };
        room.on(LK.RoomEvent.TrackPublished, (pub) => {
            if (pub && pub.kind === LK.Track.Kind.Video) forceHighQuality(pub);
        });
        room.on(LK.RoomEvent.TrackSubscribed, (track, pub) => {
            if (track.kind === LK.Track.Kind.Video) {
                forceHighQuality(pub);
                vid.innerHTML = '';
                const el = track.attach();
                el.playsInline = true;
                el.autoplay = true;
                el.style.cssText = 'width:100%;height:100%;object-fit:contain;background:#000;';
                vid.appendChild(el);
            } else if (track.kind === LK.Track.Kind.Audio) {
                const el = track.attach();
                el.autoplay = true;
                aud.appendChild(el);
            }
        });
        room.on(LK.RoomEvent.TrackUnsubscribed, (track) => {
            track.detach().forEach((e) => e.remove());
            if (!vid.querySelector('video')) vid.innerHTML = '<div id="lkMsg" style="color:#9aa0a6;font-size:14px;text-align:center;padding:24px;">Waiting for teacher video…</div>';
        });
        room.on(LK.RoomEvent.AudioPlaybackStatusChanged, () => {
            audioBtn.style.display = room.canPlaybackAudio ? 'none' : 'block';
        });
        room.on(LK.RoomEvent.Disconnected, () => {
            if (state.isLiveClassOpen && state.lkRoom === room) msg('Disconnected from the live class.');
        });
        audioBtn.onclick = () => room.startAudio().then(() => { audioBtn.style.display = 'none'; }).catch(() => {});
        try {
            await room.connect(grant.wsUrl, grant.token);
            if (!vid.querySelector('video')) msg('Waiting for teacher video…');
            setPlayerBadge('LIVE • HD', false);
            return true;
        } catch (e) {
            msg('Could not connect: ' + ((e && e.message) || 'check your network'));
            return false;
        }
    }

    function openLiveClassInPlayer(liveObj) {
        const url = buildLiveJitsiUrl(liveObj);
        const title = liveObj.title || liveObj.subject_name || liveObj.subjectName || liveObj.topic || 'Live Class';
        const batchName = liveObj.batch_name || liveObj.batchName || '';
        const batchId = String(liveObj.batch_id || liveObj.batchId || state.activeBatchId || '');

        document.getElementById('liveBackdrop').classList.remove('open');
        closePlayerModal();

        state.isLiveClassOpen = true;
        state.liveSessionBatchId = batchId;
        state.liveJoinedAt = Date.now();
        state.livePollConsecutiveInactive = 0;

        document.getElementById('playerModalTitle').textContent = 'LIVE • ' + title + (batchName ? (' (' + batchName + ')') : '');
        document.getElementById('playerWm').textContent = getWatermarkText();
        const skipBar = document.querySelector('#playerWrap .skip-bar');
        if (skipBar) skipBar.style.display = 'none';
        const delBtn = document.getElementById('playerDelBtn');
        if (delBtn) delBtn.style.display = 'none';
        setPlayerBadge('LIVE CLASS', false);

        const isLiveKit = String(liveObj.liveProvider || liveObj.live_provider || '').toLowerCase() === 'livekit';
        const slot = document.getElementById('playerSlot');
        if (isLiveKit && batchId) {
            document.getElementById('playerBackdrop').classList.add('open');
            mountLiveKitClassroom(batchId);
        } else {
            slot.innerHTML = `<iframe id="liveJitsiFrame" src="${esc(url)}" allow="camera; microphone; fullscreen; display-capture; autoplay; clipboard-write" allowfullscreen style="width:100%;height:100%;border:0;background:#000;display:block;"></iframe>`;
            document.getElementById('playerBackdrop').classList.add('open');
        }

        if (batchId) {
            state.livePollTimer = setInterval(async () => {
                if (!state.isLiveClassOpen) { stopLiveClassPoll(); return; }
                try {
                    const st = await api.apiPost('home/checkActiveLiveClassJetsi', { batch_id: batchId });
                    const active = st && String(st.status || '').toLowerCase() === 'true';
                    if (active) {
                        state.livePollConsecutiveInactive = 0;
                    } else if (Date.now() - (state.liveJoinedAt || 0) >= 22000) {
                        state.livePollConsecutiveInactive = (state.livePollConsecutiveInactive || 0) + 1;
                        if (state.livePollConsecutiveInactive >= 4) {
                            showToast('The teacher has ended this live class.', 'info');
                            closePlayerModal();
                        }
                    }
                } catch (_) {}
            }, 5000);
        }
    }

    async function openLiveClass() {
        if (!state.online) {
            showToast('Live classes require an internet connection.', 'err');
            return;
        }
        const sd = state.session.studentData;
        const backdrop = document.getElementById('liveBackdrop');
        const body = document.getElementById('liveModalBody');
        body.innerHTML = '<div class="empty-box">Loading live classes across your courses...</div>';
        backdrop.classList.add('open');
        try {
            const res = await api.apiPost('home/getLiveClassData', {
                student_id: sd.studentId,
                token: state.session.token,
            });
            const list = (res && (res.liveClass || res.data || res.liveData || res.live_class)) || [];
            if (!Array.isArray(list) || !list.length) {
                body.innerHTML = '<div class="empty-box">No live classes scheduled or active across your courses right now.</div>';
                return;
            }
            body.innerHTML = list.map((c, idx) => {
                const title = c.title || c.subject_name || c.subjectName || c.topic || 'Live Class';
                const batch = c.batch_name || c.batchName || '';
                const teacher = c.teacher_name || c.teacherName || c.name || '';
                const chapter = c.chapter_name || c.chapterName || '';
                const time = [c.date, c.start_time || c.time].filter(Boolean).join(' • ');
                const url = buildLiveJitsiUrl(c);
                const lk = String(c.liveProvider || c.live_provider || '').toLowerCase() === 'livekit';
                return `
                <div class="mat-card">
                    <div>
                        <div class="mat-title">${esc(title)}</div>
                        <div class="mat-meta">${[batch, chapter, teacher, time].filter(Boolean).map(esc).join(' • ') || 'Live Session'}</div>
                    </div>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <button type="button" class="live-pill" data-join-live="${idx}">Join Now</button>
                        ${lk ? '' : `<button type="button" class="btn-dl" data-popout-live="${idx}" data-live-url="${esc(url)}" title="Open in separate window">Pop Out</button>`}
                    </div>
                </div>`;
            }).join('');
            body.querySelectorAll('[data-join-live]').forEach((btn) => {
                btn.onclick = () => {
                    const idx = Number(btn.getAttribute('data-join-live'));
                    if (list[idx]) openLiveClassInPlayer(list[idx]);
                };
            });
            body.querySelectorAll('[data-popout-live]').forEach((btn) => {
                btn.onclick = () => {
                    const url = btn.getAttribute('data-live-url');
                    if (url) api.openLiveWindow(url);
                };
            });
        } catch (_) {
            body.innerHTML = '<div class="empty-box">Could not load live classes right now.</div>';
        }
    }

    // ── INSTANT VIDEO PLAYER + BACKGROUND DOWNLOAD ───────────────────────────
    async function resolveVideoStreamSpec(videoObj) {
        const sd = state.session.studentData;
        const res = await api.apiPost('home/video_play_grant', {
            student_id: sd.studentId,
            token: state.session.token,
            batch_id: state.activeBatchId,
            video_id: videoObj.id,
        });
        if (res && res.success === false && res.code === 'AUTH_REQUIRED') {
            await forceLocalLogout(res.msg || 'Please sign in again.');
            throw new Error('Authentication required.');
        }
        if (res && res.success && (res.streamUrl || res.url)) {
            let u = String(res.streamUrl || res.url);
            if (!u.startsWith('http')) u = state.config.baseUrl + '/' + u.replace(/^\/+/, '');
            return {
                streamUrl: u,
                streamHeaders: res.streamHeaders || null,
                encrypted: Boolean(res.encrypted),
                decKey: res.decKey || '',
                decIv: res.decIv || '',
                mimeType: res.mimeType || 'video/mp4',
            };
        }
        let fallback = String(videoObj.url || '');
        if (fallback && !fallback.startsWith('http')) {
            fallback = state.config.baseUrl + '/' + fallback.replace(/^\/+/, '');
        }
        if (fallback) {
            return { streamUrl: fallback, streamHeaders: null, encrypted: false, decKey: '', decIv: '', mimeType: 'video/mp4' };
        }
        throw new Error((res && (res.message || res.msg)) || 'Unable to get video stream.');
    }

    function getVideoSourceType(v) {
        const vt = String((v && (v.video_type || v.videoType)) || '').toLowerCase();
        const u = String((v && v.url) || '').toLowerCase();
        if (vt === 'youtube' || u.includes('youtube.com') || u.includes('youtu.be')) return 'youtube';
        if (vt === 'vimeo' || u.includes('vimeo.com')) return 'vimeo';
        if (vt === 'gdrive_enc') return 'gdrive';
        return 'gdrive';
    }

    function extractYoutubeId(url) {
        const m = String(url || '').match(/(?:v=|\/embed\/|\/shorts\/|youtu\.be\/)([A-Za-z0-9_-]{6,})/);
        return m ? m[1] : String(url || '').trim();
    }

    function extractVimeoId(url) {
        const m = String(url || '').match(/vimeo\.com\/(?:video\/)?(\d+)/);
        return m ? m[1] : String(url || '').trim();
    }

    async function saveViewLimitFromGrant(vid, grantRes) {
        if (!grantRes || !grantRes.success) return;
        const nextCache = Object.assign({}, state.viewLimitsCache || {});
        nextCache[String(vid)] = {
            viewRestricted: Boolean(grantRes.restricted),
            viewLimitExempt: !grantRes.restricted,
            viewsTotal: grantRes.views_total != null ? Number(grantRes.views_total) : null,
            viewsRemaining: grantRes.views_remaining != null ? Number(grantRes.views_remaining) : null,
            resumeUntilMs: grantRes.resume_until ? Date.parse(grantRes.resume_until) || 0 : 0,
        };
        state.viewLimitsCache = nextCache;
        await cacheSet('viewLimitsCache', nextCache);
    }

    async function checkOfflineViewLimit(videoObj) {
        const vid = String(videoObj.id);
        const info = (state.viewLimitsCache && state.viewLimitsCache[vid]) || {
            viewRestricted: Number(videoObj.view_restricted || 0) === 1,
            viewLimitExempt: Number(videoObj.view_limit_exempt || 0) === 1,
            viewsRemaining: videoObj.views_remaining != null ? Number(videoObj.views_remaining) : null,
            resumeUntilMs: videoObj.resume_until ? Date.parse(videoObj.resume_until) || 0 : 0,
        };
        if (!info.viewRestricted || info.viewLimitExempt) return { ok: true, offline: true };
        const now = Date.now();
        if (info.resumeUntilMs && now < info.resumeUntilMs) {
            return { ok: true, offline: true };
        }
        const rem = Number(info.viewsRemaining != null ? info.viewsRemaining : 0);
        if (rem <= 0) {
            return { ok: false, msg: 'Offline view limit reached for this lecture. Connect to the internet to verify.' };
        }
        // Consume 1 offline view & open a 30-min resume window, queued for server sync
        info.viewsRemaining = Math.max(0, rem - 1);
        info.resumeUntilMs = now + 30 * 60 * 1000;
        state.viewLimitsCache[vid] = info;
        await cacheSet('viewLimitsCache', state.viewLimitsCache);
        const pending = (await cacheGet('pendingOfflineViews')) || [];
        pending.push({
            batch_id: Number(state.activeBatchId || 0),
            video_id: Number(vid),
            count: 1,
            played_at: now,
        });
        await cacheSet('pendingOfflineViews', pending);
        return { ok: true, offline: true };
    }

    // Server-side view restriction check (VideoViewRestrictionService via video_play_grant)
    async function checkViewGrant(videoObj) {
        const vid = String(videoObj.id);
        if (!state.online || !state.session) {
            return await checkOfflineViewLimit(videoObj);
        }
        const sd = state.session.studentData;
        const res = await api.apiPost('home/video_play_grant', {
            student_id: sd.studentId,
            token: state.session.token,
            batch_id: state.activeBatchId,
            video_id: videoObj.id,
        });
        if (!res || res.offline) {
            return await checkOfflineViewLimit(videoObj);
        }
        if (res.code === 'AUTH_REQUIRED') {
            await forceLocalLogout(res.msg || 'Please sign in again.');
            return { ok: false, msg: 'Authentication required.' };
        }
        // Backward compatibility: older LMS servers without home/video_play_grant return HTML 404 ('Invalid server response')
        if (res.msg === 'Invalid server response' && typeof res.success === 'undefined') {
            return { ok: true, legacyServer: true };
        }
        if (res.success === false || res.status === 'false') {
            return { ok: false, msg: res.message || res.msg || 'View limit reached for this lecture.' };
        }
        await saveViewLimitFromGrant(vid, res);
        return { ok: true, res };
    }

    async function playVideo(videoObj) {
        const vid = String(videoObj.id);
        state.currentVideo = videoObj;
        const title = videoObj.title || 'Lecture';
        const srcType = getVideoSourceType(videoObj);

        const grant = await checkViewGrant(videoObj);
        if (!grant.ok) {
            state.currentVideo = null;
            showToast(grant.msg, 'err');
            return;
        }

        if (srcType === 'youtube' || srcType === 'vimeo') {
            if (!state.online) {
                showToast('YouTube / Vimeo lectures require an internet connection.', 'err');
                return;
            }
            openPlayerLoading(vid, title);
            try {
                let rawUrl = String((grant.res && (grant.res.url || grant.res.streamUrl)) || videoObj.url || '');
                if (!state.currentVideo || String(state.currentVideo.id) !== vid) return;
                mountEmbedPlayer(srcType, rawUrl);
            } catch (err) {
                closePlayerModal();
                showToast('Unable to load video: ' + (err.message || 'Error'), 'err');
            }
            return;
        }

        if (isSavedOffline(vid)) {
            const localUrl = await vault.getOfflineStreamUrl(vid, 'lecture');
            if (localUrl) {
                openPlayerModal(vid, title, localUrl, true);
                return;
            }
        }
        if (!state.online) {
            showToast('This lecture is not downloaded yet. Connect to internet to stream & download.', 'err');
            return;
        }

        // Open player modal IMMEDIATELY (zero lag!) with loading state
        openPlayerLoading(vid, title);

        try {
            let streamSpec = null;
            if (grant.res && (grant.res.streamUrl || grant.res.url)) {
                let u = String(grant.res.streamUrl || grant.res.url);
                if (!u.startsWith('http')) u = state.config.baseUrl + '/' + u.replace(/^\/+/, '');
                streamSpec = {
                    streamUrl: u,
                    streamHeaders: grant.res.streamHeaders || null,
                    encrypted: Boolean(grant.res.encrypted),
                    decKey: grant.res.decKey || '',
                    decIv: grant.res.decIv || '',
                    mimeType: grant.res.mimeType || 'video/mp4',
                };
            } else {
                streamSpec = await resolveVideoStreamSpec(videoObj);
            }
            const res = await vault.downloadAndPlay({
                videoId: vid,
                title,
                batchName: getActiveBatchName(),
                subjectName: (state.selectedSubject && (state.selectedSubject.subjectName || state.selectedSubject.subject_name)) || 'Subject',
                chapterName: (state.selectedChapter && (state.selectedChapter.chapterName || state.selectedChapter.chapter_name)) || 'Chapter',
                streamUrl: streamSpec.streamUrl,
                streamHeaders: streamSpec.streamHeaders,
                encrypted: streamSpec.encrypted,
                decKey: streamSpec.decKey,
                decIv: streamSpec.decIv,
                mimeType: streamSpec.mimeType,
            });
            // Only mount video if user hasn't closed or switched lectures
            if (!state.currentVideo || String(state.currentVideo.id) !== vid) return;
            if (res && res.url) {
                mountPlayerVideo(vid, res.url, Boolean(res.alreadySaved));
            }
        } catch (err) {
            if (state.currentVideo && String(state.currentVideo.id) === vid) {
                closePlayerModal();
            }
            showToast('Unable to play lecture: ' + (err.message || 'Error'), 'err');
        }
    }

    async function downloadVideoOnly(videoObj) {
        const vid = String(videoObj.id);
        if (!state.online) { showToast('Connect to internet to download this lecture.', 'err'); return; }
        state.activeDownloads[vid] = { videoId: vid, percent: 0, downloadedBytes: 0 };
        render();
        try {
            const spec = await resolveVideoStreamSpec(videoObj);
            await vault.downloadLecture({
                videoId: vid,
                title: videoObj.title || 'Lecture',
                batchName: getActiveBatchName(),
                subjectName: (state.selectedSubject && (state.selectedSubject.subjectName || state.selectedSubject.subject_name)) || 'Subject',
                chapterName: (state.selectedChapter && (state.selectedChapter.chapterName || state.selectedChapter.chapter_name)) || 'Chapter',
                streamUrl: spec.streamUrl,
                streamHeaders: spec.streamHeaders,
                encrypted: spec.encrypted,
                decKey: spec.decKey,
                decIv: spec.decIv,
                mimeType: spec.mimeType,
            });
            delete state.activeDownloads[vid];
            await refreshOfflineList();
            render();
        } catch (err) {
            delete state.activeDownloads[vid];
            render();
            showToast('Download failed: ' + (err.message || 'Error'), 'err');
        }
    }

    async function deleteOfflineItem(id) {
        if (!confirm('Delete this downloaded file from your PC?')) return;
        await vault.deleteOffline(String(id));
        await refreshOfflineList();
        if (state.currentVideo && String(state.currentVideo.id) === String(id)) {
            setPlayerBadge('Deleted from PC', false);
            document.getElementById('playerDelBtn').style.display = 'none';
        }
        render();
    }

    function getDownloadedVideos() {
        return (state.offlineItems || []).filter((x) => !String(x.videoId || '').startsWith('pdf_'));
    }

    async function deleteAllDownloadedVideos() {
        const list = getDownloadedVideos();
        if (!list.length) {
            showToast('No downloaded videos to delete.', '');
            return;
        }
        if (!confirm(`Delete all ${list.length} downloaded video(s) from your PC? You can re-download them anytime.`)) return;
        await Promise.all(list.map((x) => vault.deleteOffline(String(x.videoId))));
        await refreshOfflineList();
        if (state.currentVideo) {
            setPlayerBadge('Deleted from PC', false);
            const delBtn = document.getElementById('playerDelBtn');
            if (delBtn) delBtn.style.display = 'none';
        }
        state.userMenuOpen = false;
        showToast(`Deleted ${list.length} downloaded video(s) from your PC.`, 'ok');
        render();
    }

    function formatDlText(d) {
        const pct = Math.max(0, Math.min(100, Math.round(d.percent || 0)));
        const mb = ((d.downloadedBytes || 0) / (1024 * 1024)).toFixed(1);
        if (pct >= 100) return 'Downloaded ✓';
        return pct > 0 ? `Downloading ${pct}% (${mb} MB)` : `Downloading (${mb} MB)`;
    }

    function updateDownloadUI(vid, d) {
        const btn = document.querySelector(`[data-dl-btn="${vid}"]`);
        if (btn) {
            if (d.percent >= 100) {
                btn.disabled = false;
                btn.textContent = 'Downloaded ✓';
                btn.classList.add('done');
                const del = document.querySelector(`[data-del-btn="${vid}"]`);
                if (del) del.style.display = 'inline-block';
            } else {
                btn.disabled = true;
                btn.textContent = formatDlText(d);
            }
        }
        if (state.currentVideo && String(state.currentVideo.id) === String(vid)) {
            setPlayerBadge(formatDlText(d), d.percent >= 100);
        }
    }

    function setPlayerBadge(text, isDone) {
        const badge = document.getElementById('playerDlBadge');
        const delBtn = document.getElementById('playerDelBtn');
        if (delBtn) delBtn.style.display = isDone ? 'inline-block' : 'none';
        if (!badge) return;
        if (!text) { badge.style.display = 'none'; return; }
        badge.style.display = 'inline-flex';
        badge.className = 'dl-pill' + (isDone ? ' done' : '');
        badge.textContent = text;
    }

    function openPlayerLoading(vid, title) {
        const backdrop = document.getElementById('playerBackdrop');
        const slot = document.getElementById('playerSlot');
        document.getElementById('playerModalTitle').textContent = title;
        document.getElementById('playerWm').textContent = getWatermarkText();
        if (state.plyr) {
            try { state.plyr.destroy(); } catch (_) {}
            state.plyr = null;
        }
        slot.innerHTML = `<div class="player-loading"><div class="nex-spinner"></div><div>Starting lecture &amp; download...</div></div>`;
        setPlayerBadge('Starting download...', false);
        backdrop.classList.add('open');
    }

    function mountPlayerVideo(vid, streamUrl, alreadySaved) {
        const slot = document.getElementById('playerSlot');
        const skipBar = document.querySelector('.skip-bar');
        if (skipBar) skipBar.style.display = 'none';
        if (state.plyr) {
            try { state.plyr.destroy(); } catch (_) {}
            state.plyr = null;
        }
        slot.innerHTML = `<video id="appPlyrVideo" playsinline autoplay controlsList="nodownload" disablePictureInPicture disableRemotePlayback><source src="${esc(streamUrl)}" type="video/mp4" /></video>`;
        if (typeof Plyr !== 'undefined') {
            state.plyr = new Plyr('#appPlyrVideo', {
                hideControls: false,
                ratio: '16:9',
                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                fullscreen: { enabled: true, fallback: true, iosNative: true, container: '#playerModal' },
                settings: ['speed'],
                speed: { selected: 1, options: [0.75, 1, 1.25, 1.5, 2] },
            });
        } else {
            document.getElementById('appPlyrVideo').controls = true;
        }
        if (alreadySaved) {
            setPlayerBadge('Downloaded ✓', true);
        } else if (state.activeDownloads[vid]) {
            setPlayerBadge(formatDlText(state.activeDownloads[vid]), false);
        }
    }

    function ytCmd(iframe, func, args) {
        if (!iframe || !iframe.contentWindow) return;
        iframe.contentWindow.postMessage(JSON.stringify({ event: 'command', func, args: args || [] }), '*');
    }

    function fmtSec(s) {
        s = Math.max(0, Math.floor(s || 0));
        const m = Math.floor(s / 60);
        const sec = s % 60;
        return m + ':' + (sec < 10 ? '0' : '') + sec;
    }

    function mountEmbedPlayer(srcType, rawUrl, resume) {
        const slot = document.getElementById('playerSlot');
        if (state.ytWatchdog) { clearInterval(state.ytWatchdog); state.ytWatchdog = null; }
        const skipBar = document.querySelector('#playerWrap .skip-bar');
        if (skipBar) skipBar.style.display = '';
        if (state.plyr) {
            try { state.plyr.destroy(); } catch (_) {}
            state.plyr = null;
        }
        if (state.ytTimer) { clearInterval(state.ytTimer); state.ytTimer = null; }
        if (srcType === 'vimeo') {
            const embedUrl = `https://player.vimeo.com/video/${encodeURIComponent(extractVimeoId(rawUrl))}?autoplay=1&loop=false&byline=false&portrait=false&title=false`;
            slot.innerHTML = `<iframe src="${embedUrl}" allowfullscreen allow="autoplay; fullscreen; picture-in-picture"></iframe>`;
            setPlayerBadge('Protected Stream', false);
            return;
        }

        const ytId = encodeURIComponent(extractYoutubeId(rawUrl));
        const originParam = (window.location && window.location.origin && window.location.origin.startsWith('http'))
            ? `&origin=${encodeURIComponent(window.location.origin)}`
            : '';
        const resumeAt = resume && Number(resume.start) > 1 ? Math.floor(Number(resume.start)) : 0;
        const startParam = resumeAt > 0 ? `&start=${resumeAt}&autoplay=1` : '';
        const embedUrl = `https://www.youtube.com/embed/${ytId}?controls=0&disablekb=1&fs=0&rel=0&modestbranding=1&playsinline=1&iv_load_policy=3&cc_load_policy=0&enablejsapi=1${startParam}${originParam}`;
        if (typeof Plyr !== 'undefined') {
            // Plyr creates its own iframe from playerVars. A temporary iframe issues
            // duplicate requests and its URL parameters are lost during replacement.
            slot.innerHTML = `<div id="appPlyrYt" data-plyr-provider="youtube" data-plyr-embed-id="${ytId}"></div>`;
            if (!resume) state.ytRecoveries = [];
            state.plyr = new Plyr('#appPlyrYt', {
                hideControls: false,
                ratio: '16:9',
                controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen'],
                fullscreen: { enabled: true, fallback: true, iosNative: true, container: '#playerModal' },
                settings: ['speed'],
                speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2] },
                keyboard: { focused: false, global: false },
                captions: { active: false, update: false, language: '' },
                youtube: { start: resumeAt, noCookie: false, rel: 0, showinfo: 0, modestbranding: 1, iv_load_policy: 3, cc_load_policy: 0 },
            });
            const thisPlyr = state.plyr;
            const disableYtCaptions = () => {
                if (state.plyr !== thisPlyr) return;
                const yt = thisPlyr.embed;
                if (!yt) return;
                try { if (typeof yt.unloadModule === 'function') { yt.unloadModule('captions'); yt.unloadModule('cc'); } } catch (_) {}
                try { if (typeof yt.setOption === 'function') { yt.setOption('captions', 'track', {}); yt.setOption('cc', 'track', {}); } } catch (_) {}
            };
            state.plyr.on('ready', () => {
                if (state.plyr !== thisPlyr) return;
                disableYtCaptions();
                slot.querySelector("iframe")?.setAttribute("tabindex", "-1");
                try {
                    const yt = state.plyr.embed;
                    if (yt && typeof yt.addEventListener === 'function') {
                        yt.addEventListener('onApiChange', disableYtCaptions);
                    }
                } catch (_) {}
                if (resume && Number(resume.speed) > 0 && Number(resume.speed) !== 1) {
                    try { state.plyr.speed = Number(resume.speed); } catch (_) {}
                }
                try { state.plyr.play(); } catch (_) {}
                setTimeout(disableYtCaptions, 800);
                setTimeout(disableYtCaptions, 2500);
            });
            state.plyr.on('playing', disableYtCaptions);
            state.plyr.on('seeked', disableYtCaptions);

            // ── SELF-HEALING WATCHDOG ─────────────────────────────────────────────
            // If the YouTube stream freezes / stays buffering / goes blank (time stops
            // advancing while the student has not paused or reached the end), silently
            // re-mount the player at the last position using adaptive quality.
            let wdLastCt = 0;
            let wdLastMoveAt = Date.now();
            let wdHasPlayed = false;
            let wdUserPaused = false;
            let wdEnded = false;
            let wdLastSeekAt = 0;
            thisPlyr.on('pause', () => { wdUserPaused = true; });
            thisPlyr.on('play', () => { wdUserPaused = false; wdEnded = false; wdLastMoveAt = Date.now(); });
            thisPlyr.on('playing', () => { wdHasPlayed = true; wdUserPaused = false; wdEnded = false; wdLastMoveAt = Date.now(); });
            thisPlyr.on('ended', () => { wdEnded = true; });
            thisPlyr.on('seeking', () => { wdEnded = false; wdLastSeekAt = Date.now(); wdLastMoveAt = Date.now(); });
            const wd = setInterval(() => {
                const backdrop = document.getElementById('playerBackdrop');
                if (state.plyr !== thisPlyr || !backdrop || !backdrop.classList.contains('open')) {
                    clearInterval(wd);
                    return;
                }
                const now = Date.now();
                const ct = Number(thisPlyr.currentTime) || 0;
                const dur = Number(thisPlyr.duration) || 0;
                if (wdEnded || (dur > 0 && ct >= dur - 1.5)) {
                    wdLastMoveAt = now;
                    return;
                }
                if (Math.abs(ct - wdLastCt) > 0.25) {
                    wdLastCt = ct;
                    wdHasPlayed = true;
                    wdLastMoveAt = now;
                    return;
                }
                if (wdUserPaused && thisPlyr.embed?.getPlayerState?.() !== 3) { wdLastMoveAt = now; return; }
                const limit = !wdHasPlayed ? 20000 : ((now - wdLastSeekAt < 20000) ? 8000 : 10000);
                if (now - wdLastMoveAt < limit) return;
                // Stalled: limit recoveries to 3 per 3 minutes so we never loop forever.
                state.ytRecoveries = (state.ytRecoveries || []).filter((t) => now - t < 180000);
                if (state.ytRecoveries.length >= 3) {
                    clearInterval(wd);
                    showToast('Video is loading slowly. Please check your internet connection.', 'err');
                    return;
                }
                state.ytRecoveries.push(now);
                clearInterval(wd);
                const resumeSpeed = Number(thisPlyr.speed) || 1;
                showToast('Reconnecting video…', 'ok');
                mountEmbedPlayer('youtube', rawUrl, { start: ct || (wdHasPlayed ? 0 : resumeAt), speed: resumeSpeed });
            }, 2000);
            state.ytWatchdog = wd;
        } else {
            slot.innerHTML = `<iframe class="yt-locked-frame" tabindex="-1" src="${embedUrl}&autoplay=1" allowfullscreen allow="autoplay; encrypted-media; picture-in-picture"></iframe>`;
        }
        setPlayerBadge('Protected Stream', false);
    }

    function openPlayerModal(vid, title, streamUrl, alreadySaved) {
        stopLiveClassPoll();
        state.isLiveClassOpen = false;
        const skipBar = document.querySelector('#playerWrap .skip-bar');
        if (skipBar) skipBar.style.display = '';
        document.getElementById('playerModalTitle').textContent = title;
        document.getElementById('playerWm').textContent = getWatermarkText();
        document.getElementById('playerBackdrop').classList.add('open');
        mountPlayerVideo(vid, streamUrl, alreadySaved);
    }

    function closePlayerModal() {
        stopLiveClassPoll();
        state.isLiveClassOpen = false;
        const skipBar = document.querySelector('#playerWrap .skip-bar');
        if (skipBar) skipBar.style.display = '';
        if (document.fullscreenElement) {
            try { document.exitFullscreen(); } catch (_) {}
        }
        if (state.ytWatchdog) { clearInterval(state.ytWatchdog); state.ytWatchdog = null; }
        document.getElementById('playerBackdrop').classList.remove('open');
        document.getElementById('playerModal').classList.remove('split-active');
        document.getElementById('playerSplitBtn').textContent = 'Split-Screen PDF (Book / Notes / HW)';
        if (state.plyr) {
            try { state.plyr.destroy(); } catch (_) {}
            state.plyr = null;
        }
        document.getElementById('playerSlot').innerHTML = '';
        document.getElementById('splitPdfFrame').src = 'about:blank';
        state.currentVideo = null;
    }

    // ── SPLIT-SCREEN PDF & AUTO-DOWNLOAD PDF VIEWER ──────────────────────────
    async function toggleSplitPdf() {
        const modal = document.getElementById('playerModal');
        const btn = document.getElementById('playerSplitBtn');
        const active = modal.classList.toggle('split-active');
        btn.textContent = active ? 'Close Split PDF' : 'Split-Screen PDF (Book / Notes / HW)';
        if (active) {
            document.getElementById('splitPdfWm').textContent = getWatermarkText();
            state.splitBatchId = state.liveSessionBatchId || state.activeBatchId;
            await loadSplitMaterialsForBatch(state.splitBatchId);
        }
    }

    async function loadSplitMaterialsForBatch(bid) {
        const batchSel = document.getElementById('splitBatchSel');
        batchSel.innerHTML = state.batches.map((b) => `<option value="${esc(b.id)}" ${String(b.id) === String(bid) ? 'selected' : ''}>${esc(b.name)}</option>`).join('');
        await loadMaterials(bid, false);
        if (state.splitKind === 'homeworks') await loadHomeworks(false);
        populateSplitSubjects();
    }

    function normalizeHomeworkItem(h, batchIdOverride) {
        const bid = String(batchIdOverride || state.splitBatchId || state.activeBatchId || '');
        const fallbackUrl = h.attachmentUrl || h.url || (state.config.baseUrl + '/homework/file/' + h.id + '?student_id=' + state.session.studentData.studentId + '&batch_id=' + bid);
        const effUrl = h.streamUrl || fallbackUrl;
        return {
            id: String(h.id),
            title: h.title || 'Homework',
            subjectId: String(h.subjectId || h.subject_id || ''),
            subjectName: h.subjectName || h.subject_name || '',
            topic: String(h.chapterName || h.topic_name || h.topic || ''),
            url: effUrl,
            streamUrl: h.streamUrl || effUrl,
            streamHeaders: h.streamHeaders || null,
            encrypted: Boolean(h.encrypted),
            decKey: h.decKey || '',
            decIv: h.decIv || '',
            mimeType: h.mimeType || 'application/pdf',
            type: 'homework',
        };
    }

    function getSplitItems() {
        const bid = String(state.splitBatchId || state.activeBatchId);
        if (state.splitKind === 'homeworks') {
            return (state.homeworks || [])
                .filter((h) => h.hasAttachment || h.file_name || h.fileName || h.attachmentUrl || h.url)
                .map((h) => normalizeHomeworkItem(h, bid));
        }
        const m = state.splitMaterials[bid] || { books: [], notes: [] };
        return state.splitKind === 'notes' ? (m.notes || []) : (m.books || []);
    }

    function populateSplitSubjects() {
        const list = getSplitItems();
        const subSel = document.getElementById('splitSubjectSel');
        subSel.innerHTML = `<option value="">All Subjects (${list.length})</option>`;
        const seen = {};
        list.forEach((it) => {
            const k = it.subjectId || it.subjectName || 'General';
            if (!seen[k]) {
                seen[k] = true;
                subSel.innerHTML += `<option value="${esc(k)}">${esc(it.subjectName || ('Subject #' + k))}</option>`;
            }
        });
        populateSplitTopics();
    }

    function populateSplitTopics() {
        const topicSel = document.getElementById('splitTopicSel');
        if (state.splitKind === 'books') {
            topicSel.style.display = 'none';
            topicSel.innerHTML = '';
            populateSplitPdfs();
            return;
        }
        const subVal = document.getElementById('splitSubjectSel').value;
        const list = getSplitItems().filter((it) => !subVal || (it.subjectId || it.subjectName || 'General') === subVal);
        const topics = [];
        const seen = {};
        list.forEach((it) => {
            const t = (it.topic || '').trim();
            if (t && !seen[t]) { seen[t] = true; topics.push(t); }
        });
        topicSel.innerHTML = '<option value="">All Topics</option>' + topics.map((t) => `<option value="${esc(t)}">${esc(t)}</option>`).join('');
        topicSel.style.display = topics.length ? 'block' : 'none';
        populateSplitPdfs();
    }

    async function populateSplitPdfs() {
        const subVal = document.getElementById('splitSubjectSel').value;
        const topicSel = document.getElementById('splitTopicSel');
        const topicVal = topicSel.style.display !== 'none' ? topicSel.value : '';
        const list = getSplitItems().filter((it) => {
            if (subVal && (it.subjectId || it.subjectName || 'General') !== subVal) return false;
            if (topicVal && (it.topic || '').trim() !== topicVal) return false;
            return true;
        });
        const pdfSel = document.getElementById('splitPdfSel');
        const frame = document.getElementById('splitPdfFrame');
        const saveBtn = document.getElementById('splitSavePdfBtn');
        pdfSel.innerHTML = '';
        if (!list.length) {
            pdfSel.innerHTML = '<option value="">No PDFs available</option>';
            frame.src = 'about:blank';
            saveBtn.style.display = 'none';
            return;
        }
        state.splitPdfMap = {};
        list.forEach((it, idx) => {
            const pdfKey = `pdf_${it.type}_${it.id}`;
            state.splitPdfMap[pdfKey] = it;
            const opt = document.createElement('option');
            opt.value = it.streamUrl || it.url;
            opt.dataset.pdfKey = pdfKey;
            opt.dataset.title = it.title;
            opt.dataset.subject = it.subjectName || 'Subject';
            opt.textContent = (it.topic ? `[${it.topic}] ` : '') + it.title;
            if (idx === 0) opt.selected = true;
            pdfSel.appendChild(opt);
        });
        await loadSelectedSplitPdf();
    }

    async function fetchMaterialAccess(item) {
        if (!state.session || !state.session.studentData || !item || !item.id || !item.type) return null;
        const sd = state.session.studentData;
        const bid = String(state.splitBatchId || state.activeBatchId || '');
        const res = await api.apiPost('home/material_access', {
            student_id: sd.studentId,
            batch_id: bid,
            material_type: item.type,
            item_id: item.id,
            token: state.session.token,
        });
        if (!res || (res.status !== 'true' && res.status !== true) || !res.streamUrl) return null;
        return {
            streamUrl: res.streamUrl,
            streamHeaders: res.streamHeaders || null,
            encrypted: Boolean(res.encrypted),
            decKey: res.decKey || '',
            decIv: res.decIv || '',
            mimeType: res.mimeType || 'application/pdf',
        };
    }

    async function downloadMaterialToVault(item, pdfKey, chapterLabel) {
        if (!vault || !item) throw new Error('Offline vault unavailable.');
        let spec = {
            streamUrl: item.streamUrl || item.url,
            streamHeaders: item.streamHeaders || undefined,
            encrypted: Boolean(item.encrypted),
            decKey: item.decKey || '',
            decIv: item.decIv || '',
            mimeType: item.mimeType || 'application/pdf',
        };
        const attemptDownload = (s) => vault.downloadLecture({
            videoId: pdfKey,
            title: item.title || 'PDF',
            batchName: getActiveBatchName(),
            subjectName: item.subjectName || 'Subject',
            chapterName: chapterLabel || String(item.type || 'PDF').toUpperCase(),
            streamUrl: s.streamUrl,
            streamHeaders: s.streamHeaders || undefined,
            encrypted: Boolean(s.encrypted),
            decKey: s.decKey || '',
            decIv: s.decIv || '',
            mimeType: s.mimeType || 'application/pdf',
        });
        try {
            await attemptDownload(spec);
        } catch (err) {
            if (!state.online) throw err;
            const fresh = await fetchMaterialAccess(item);
            if (!fresh) throw err;
            Object.assign(item, fresh, { url: fresh.streamUrl });
            await attemptDownload(fresh);
        }
    }

    async function loadSelectedSplitPdf() {
        const pdfSel = document.getElementById('splitPdfSel');
        const frame = document.getElementById('splitPdfFrame');
        const saveBtn = document.getElementById('splitSavePdfBtn');
        const opt = pdfSel.options[pdfSel.selectedIndex];
        if (!opt || !opt.value) { frame.src = 'about:blank'; saveBtn.style.display = 'none'; return; }
        const pdfKey = opt.dataset.pdfKey;
        const item = (state.splitPdfMap && state.splitPdfMap[pdfKey]) || {
            id: '',
            type: state.splitKind === 'notes' ? 'notes' : (state.splitKind === 'homeworks' ? 'homework' : 'book'),
            title: opt.dataset.title || 'PDF',
            subjectName: opt.dataset.subject || 'Subject',
            url: opt.value,
        };
        saveBtn.style.display = 'inline-block';
        if (vault && await vault.isOfflineAllowed(pdfKey)) {
            const localUrl = await vault.getOfflineStreamUrl(pdfKey, 'material');
            saveBtn.textContent = 'Downloaded ✓';
            saveBtn.className = 'btn-dl done';
            frame.src = localUrl + '#toolbar=0&navpanes=0';
            return;
        }
        saveBtn.textContent = 'Download';
        saveBtn.className = 'btn-dl';
        frame.src = item.encrypted ? 'about:blank' : (opt.value + (opt.value.includes('#') ? '' : '#toolbar=0&navpanes=0'));
        if (state.online && vault && opt.value) {
            saveBtn.disabled = true;
            saveBtn.textContent = item.encrypted ? 'Decrypting & loading...' : 'Downloading...';
            try {
                await downloadMaterialToVault(item, pdfKey, state.splitKind.toUpperCase());
                await refreshOfflineList();
                const curOpt = pdfSel.options[pdfSel.selectedIndex];
                if (curOpt && curOpt.dataset.pdfKey === pdfKey) {
                    const localUrl = await vault.getOfflineStreamUrl(pdfKey, 'material');
                    saveBtn.textContent = 'Downloaded ✓';
                    saveBtn.className = 'btn-dl done';
                    if (localUrl) frame.src = localUrl + '#toolbar=0&navpanes=0';
                }
            } catch (err) {
                saveBtn.textContent = 'Retry Download';
                showToast('Could not load PDF: ' + ((err && err.message) ? err.message : 'Error'), 'err');
            } finally {
                saveBtn.disabled = false;
            }
        }
    }

    async function openPdfModal(item) {
        const pdfKey = `pdf_${item.type}_${item.id}`;
        state.currentPdfModal = { ...item, pdfKey };
        document.getElementById('pdfModalTitle').textContent = item.title || 'Document';
        document.getElementById('pdfModalWm').textContent = getWatermarkText();
        const dlBtn = document.getElementById('pdfModalDlBtn');
        const delBtn = document.getElementById('pdfModalDelBtn');
        const frame = document.getElementById('pdfModalFrame');

        const saved = vault && await vault.isOfflineAllowed(pdfKey);
        if (saved) {
            const localUrl = await vault.getOfflineStreamUrl(pdfKey, 'material');
            dlBtn.textContent = 'Downloaded ✓';
            dlBtn.className = 'btn-dl done';
            dlBtn.disabled = false;
            delBtn.style.display = 'inline-block';
            frame.src = localUrl + '#toolbar=0&navpanes=0';
            document.getElementById('pdfBackdrop').classList.add('open');
            return;
        }

        // Open immediately (for encrypted Drive PDFs, decrypt first into vault then show local proxy URL)
        frame.src = item.encrypted ? 'about:blank' : (item.url + (item.url.includes('#') ? '' : '#toolbar=0&navpanes=0'));
        delBtn.style.display = 'none';
        document.getElementById('pdfBackdrop').classList.add('open');

        if (state.online && vault && item.url) {
            dlBtn.disabled = true;
            dlBtn.textContent = item.encrypted ? 'Decrypting & loading...' : 'Downloading...';
            dlBtn.className = 'btn-dl';
            try {
                await downloadMaterialToVault(state.currentPdfModal, pdfKey, String(item.type || 'PDF').toUpperCase());
                await refreshOfflineList();
                if (state.currentPdfModal && state.currentPdfModal.pdfKey === pdfKey) {
                    const localUrl = await vault.getOfflineStreamUrl(pdfKey, 'material');
                    dlBtn.textContent = 'Downloaded ✓';
                    dlBtn.className = 'btn-dl done';
                    delBtn.style.display = 'inline-block';
                    if (localUrl) frame.src = localUrl + '#toolbar=0&navpanes=0';
                }
                render();
            } catch (err) {
                dlBtn.textContent = 'Retry Download';
                if (item.encrypted) showToast('Could not load encrypted PDF: ' + (err.message || 'Error'), 'err');
            } finally {
                dlBtn.disabled = false;
            }
        }
    }

    // ── RENDERERS ────────────────────────────────────────────────────────────
    function renderHeader() {
        const sd = state.session.studentData;
        const initials = (sd.fullName || 'S').split(/\s+/).map((w) => w[0]).join('').slice(0, 2).toUpperCase();
        const titles = {
            courses: 'My Courses',
            dashboard: getActiveBatchName(),
            subjects: 'Video Lecture',
            chapters: (state.selectedSubject && (state.selectedSubject.subjectName || state.selectedSubject.subject_name)) || 'Chapters',
            videos: (state.selectedChapter && (state.selectedChapter.chapterName || state.selectedChapter.chapter_name)) || 'Videos',
            books: 'Library (Books)',
            notes: 'Notes',
            homework: 'Homework / Assignments',
            syllabus: 'Syllabus',
            tests: 'Tests & Exams',
            exam_runner: (state.activeExam && state.activeExam.paperName) || 'Exam Runner',
            answer_sheet: 'Result & Answer Sheet',
            progress: 'Course Progress',
            academic: 'Academic Record',
            certificates: 'Certificates',
        };
        return `
        <header class="app-header">
            <div class="hdr-left">
                <button class="hdr-back" id="hdrBackBtn" title="Back" ${state.view === 'courses' ? 'style="opacity:.4;pointer-events:none;"' : ''}>&larr;</button>
                <div class="hdr-title">${esc(titles[state.view] || state.config.appTitle || 'Student App')}</div>
                <span class="net-badge ${state.online ? 'net-on' : 'net-off'}">${state.online ? 'Online' : 'Offline Mode'}</span>
            </div>
            <div class="hdr-right">
                ${state.batches.length ? `
                <span class="batch-pill">BATCH</span>
                <select class="batch-select" id="hdrBatchSelect">
                    ${state.batches.map((b) => `<option value="${esc(b.id)}" ${String(b.id) === String(state.activeBatchId) ? 'selected' : ''}>${esc(b.name)}</option>`).join('')}
                </select>` : ''}
                <button class="live-pill" id="hdrLiveBtn"><span class="live-dot"></span> Live Class</button>
                <div class="notif-wrap">
                    <button class="icon-btn" id="hdrNotifBtn" title="Notifications">&#128276;<span class="notif-badge ${state.notifUnread > 0 ? 'show' : ''}">${state.notifUnread > 9 ? '9+' : (state.notifUnread > 0 ? state.notifUnread : '')}</span></button>
                    <div class="notif-drawer ${state.notifOpen ? 'open' : ''}" id="hdrNotifDrawer">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                            <div style="font-weight:800;font-size:13px;">Notifications</div>
                            ${state.notifications.length ? '<button type="button" id="notifMarkReadBtn" style="background:none;border:none;color:#2563eb;font-size:11.5px;font-weight:700;cursor:pointer;">Mark read</button>' : ''}
                        </div>
                        ${state.notifications.length ? state.notifications.map((n, idx) => `
                            <div class="notif-item clickable ${Number(n.status) === 0 ? 'unread' : ''}" data-notif-idx="${idx}">
                                <div class="notif-item-title">${esc(n.msg || n.title || 'Notice')}</div>
                                <div class="notif-item-time">${esc(n.notification_type || 'Notice')}${(n.timeFormatted || n.time) ? ' • ' + esc(n.timeFormatted || n.time) : ''}</div>
                            </div>`).join('') : '<div style="font-size:12.5px;color:#64748b;padding:10px 0;">No notifications yet.</div>'}
                    </div>
                </div>
                <button class="icon-btn" id="hdrThemeBtn" title="Toggle Dark / Light Mode">${state.theme === 'dark' ? '&#9728;' : '&#9790;'}</button>
                <div class="user-wrap">
                    <button class="user-btn" id="hdrUserBtn">
                        <span class="user-avatar">${esc(initials)}</span>
                        <span>${esc(sd.fullName || 'Student')}</span>
                        <span>&#9662;</span>
                    </button>
                    <div class="user-menu ${state.userMenuOpen ? 'open' : ''}" id="hdrUserMenu">
                        <button id="menuCoursesBtn">My Courses</button>
                        <button id="menuSyncBtn">Sync Batch Data</button>
                        ${(() => {
                            const dlCount = getDownloadedVideos().length;
                            return dlCount > 0 ? `<button id="menuClearVideosBtn" class="danger">Delete All Videos (${dlCount})</button>` : '';
                        })()}
                        <button id="menuLogoutBtn" class="danger">Logout</button>
                    </div>
                </div>
            </div>
        </header>`;
    }

    let heroRotateTimer = null;

    async function loadSiteHeroBanners() {
        if (!api || typeof api.apiGet !== 'function' || !state.online) return;
        try {
            const res = await api.apiGet('api/v1/site/settings');
            const hero = res && res.ok && res.data && res.data.home_galleries && Array.isArray(res.data.home_galleries.hero)
                ? res.data.home_galleries.hero
                : [];
            const cleaned = hero
                .filter((x) => x && (x.image_url || x.image))
                .sort((a, b) => Number(a.sort_order || 0) - Number(b.sort_order || 0))
                .map((x) => ({
                    id: x.id,
                    title: x.title || '',
                    caption: x.caption || '',
                    imageUrl: x.image_url || (state.config.baseUrl.replace(/\/+$/, '') + '/uploads/' + String(x.image).replace(/^\/+/, '')),
                    linkUrl: x.link_url || '',
                }));
            state.siteHeroBanners = cleaned;
            state.heroSlideIdx = 0;
            await cacheSet('siteHeroBanners', cleaned);
            if (state.view === 'courses') render();
        } catch (_) {}
    }

    function startHeroRotation() {
        if (heroRotateTimer) { clearInterval(heroRotateTimer); heroRotateTimer = null; }
        if (state.view !== 'courses' || !state.siteHeroBanners || state.siteHeroBanners.length <= 1) return;
        heroRotateTimer = setInterval(() => {
            if (state.view !== 'courses' || !state.siteHeroBanners.length) {
                clearInterval(heroRotateTimer);
                heroRotateTimer = null;
                return;
            }
            state.heroSlideIdx = (state.heroSlideIdx + 1) % state.siteHeroBanners.length;
            updateHeroSlideDom();
        }, 5000);
    }

    function updateHeroSlideDom() {
        document.querySelectorAll('.site-hero-slide').forEach((el, i) => {
            el.classList.toggle('active', i === state.heroSlideIdx);
        });
        document.querySelectorAll('.site-hero-dot').forEach((el, i) => {
            el.classList.toggle('active', i === state.heroSlideIdx);
        });
    }

    function renderSiteHeroBanner() {
        const list = state.siteHeroBanners || [];
        if (!list.length) return '';
        const idx = state.heroSlideIdx % list.length;
        return `
        <section class="site-hero-wrap" aria-label="Featured Banner">
            ${list.map((b, i) => `
                <div class="site-hero-slide ${i === idx ? 'active' : ''}" data-hero-link="${esc(b.linkUrl)}" style="${b.linkUrl ? 'cursor:pointer;' : ''}">
                    <img src="${esc(b.imageUrl)}" alt="${esc(b.title || 'Featured Banner')}" />
                    ${(b.title || b.caption) ? `
                        <div class="site-hero-caption">
                            ${b.title ? `<h3>${esc(b.title)}</h3>` : ''}
                            ${b.caption ? `<p>${esc(b.caption)}</p>` : ''}
                        </div>` : ''}
                </div>`).join('')}
            ${list.length > 1 ? `
                <button type="button" class="site-hero-nav prev" id="siteHeroPrev" aria-label="Previous Banner">&lsaquo;</button>
                <button type="button" class="site-hero-nav next" id="siteHeroNext" aria-label="Next Banner">&rsaquo;</button>
                <div class="site-hero-dots">
                    ${list.map((_, i) => `<button type="button" class="site-hero-dot ${i === idx ? 'active' : ''}" data-hero-dot="${i}"></button>`).join('')}
                </div>` : ''}
        </section>`;
    }

    function renderCourses() {
        const sd = state.session.studentData;
        return `
        <section class="hero-banner">
            <div>
                <p class="hero-eyebrow">YOUR ENROLLED COURSES</p>
                <h1>Welcome back, ${esc(sd.fullName || 'Student')}</h1>
                <p class="hero-sub">Select a course below to access lectures, books, notes, and homework.</p>
            </div>
            <div class="hero-actions">
                <button class="hero-btn-primary" id="heroSyncBtn">Sync Courses</button>
            </div>
        </section>
        ${renderSiteHeroBanner()}
        <div class="sec-head"><h2>My Enrolled Courses (${state.batches.length})</h2></div>
        ${state.batches.length ? `
        <div class="three-grid">
            ${state.batches.map((b) => `
                <div class="course-card" data-course-id="${esc(b.id)}">
                    ${b.image
                        ? `<div class="course-banner"><img src="${esc(b.image)}" alt="${esc(b.name)}" onerror="this.parentElement.style.display='none';" /></div>`
                        : `<div class="course-accent"></div>`
                    }
                    <div class="course-body">
                        <div>
                            ${!b.image ? `
                            <div class="course-head-row">
                                <span class="course-ico-badge">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                </span>
                                <span class="course-pill">Enrolled</span>
                            </div>` : ''}
                            <h3 class="course-title">${esc(b.name)}</h3>
                            ${b.startDate ? `<div class="course-meta">Started: ${esc(b.startDate)}</div>` : ''}
                        </div>
                        <button type="button" class="btn-open" style="width:100%;">Open Course &rarr;</button>
                    </div>
                </div>`).join('')}
        </div>` : `<div class="empty-box">No active enrolled courses found. Your course may have expired or is inactive.</div>`}`;
    }

    function renderDashboard() {
        const sd = state.session.studentData;
        return `
        <section class="hero-banner">
            <div>
                <p class="hero-eyebrow">YOUR LEARNING SPACE</p>
                <h1>${esc(getActiveBatchName())}</h1>
                <p class="hero-sub">Welcome back, ${esc(sd.fullName || 'Student')}. Pick up wherever you left off.</p>
            </div>
            <div class="hero-actions">
                <button class="hero-btn-primary" id="heroContinueBtn">Continue learning &#9654;</button>
                <button class="hero-btn-secondary" id="heroCoursesBtn">All Courses</button>
            </div>
        </section>
        <div class="dash-grid">
            <div class="dash-card" style="--accent:#2563eb;" data-nav="subjects">
                <div><p class="dash-card-title">Video Lecture</p><p class="dash-card-sub">Watch &amp; download classes</p></div>
                <div class="dash-icon">&#127909;</div>
            </div>
            <div class="dash-card" style="--accent:#10b981;" data-nav="books">
                <div><p class="dash-card-title">Books</p><p class="dash-card-sub">All books for your batch</p></div>
                <div class="dash-icon">&#128218;</div>
            </div>
            <div class="dash-card" style="--accent:#f59e0b;" data-nav="notes">
                <div><p class="dash-card-title">Notes</p><p class="dash-card-sub">Chapter-wise PDF notes</p></div>
                <div class="dash-icon">&#128221;</div>
            </div>
            <div class="dash-card" style="--accent:#8b5cf6;" data-nav="syllabus">
                <div><p class="dash-card-title">Syllabus</p><p class="dash-card-sub">Course curriculum overview</p></div>
                <div class="dash-icon">&#128203;</div>
            </div>
            <div class="dash-card" style="--accent:#6366f1;" data-nav="homework">
                <div><p class="dash-card-title">Homework / Assignments</p><p class="dash-card-sub">Practice sheets &amp; tasks</p></div>
                <div class="dash-icon">&#128196;</div>
            </div>
            <div class="dash-card" style="--accent:#dc2626;" data-nav="tests">
                <div><p class="dash-card-title">Tests &amp; Exams</p><p class="dash-card-sub">Practice, mock tests &amp; results</p></div>
                <div class="dash-icon">&#9997;</div>
            </div>
            <div class="dash-card" style="--accent:#059669;" data-nav="progress">
                <div><p class="dash-card-title">Course Progress</p><p class="dash-card-sub">Completion, attendance &amp; rank</p></div>
                <div class="dash-icon">&#128200;</div>
            </div>
            <div class="dash-card" style="--accent:#4f46e5;" data-nav="academic">
                <div><p class="dash-card-title">Academic Record</p><p class="dash-card-sub">Marks &amp; exam performance</p></div>
                <div class="dash-icon">&#127942;</div>
            </div>
            <div class="dash-card" style="--accent:#ca8a04;" data-nav="certificates">
                <div><p class="dash-card-title">Certificates</p><p class="dash-card-sub">Download earned certificates</p></div>
                <div class="dash-icon">&#127894;</div>
            </div>
            <div class="dash-card" style="--accent:#0f172a;" data-nav="courses">
                <div><p class="dash-card-title">My Courses</p><p class="dash-card-sub">Switch enrolled course</p></div>
                <div class="dash-icon">&#127891;</div>
            </div>
        </div>`;
    }

    function renderSubjects() {
        if (state.loadingView) return `<div class="sec-head"><h2>Select Subject</h2></div><div class="empty-box">Loading subjects...</div>`;
        if (!state.subjects.length) return `<div class="sec-head"><h2>Select Subject</h2></div><div class="empty-box">No subjects found for this course.</div>`;
        return `
        <div class="sec-head"><h2>Select Subject</h2></div>
        <div class="two-grid">
            ${state.subjects.map((s, idx) => `
                <div class="nav-card" data-sub-idx="${idx}">
                    <div class="nav-card-ico">&#128214;</div>
                    <div class="nav-card-title">${esc(s.subjectName || s.subject_name || 'Subject')}</div>
                </div>`).join('')}
        </div>`;
    }

    function renderChapters() {
        if (state.loadingView) return `<div class="sec-head"><h2>Select Chapter</h2></div><div class="empty-box">Loading chapters...</div>`;
        if (!state.chapters.length) return `<div class="sec-head"><h2>Select Chapter</h2></div><div class="empty-box">No chapters with videos available in this subject.</div>`;
        return `
        <div class="sec-head"><h2>Select Chapter</h2></div>
        <div class="two-grid">
            ${state.chapters.map((c, idx) => `
                <div class="nav-card" data-chap-idx="${idx}">
                    <div class="nav-card-ico">&#128193;</div>
                    <div class="nav-card-title">${esc(c.chapterName || c.chapter_name || 'Chapter')}</div>
                </div>`).join('')}
        </div>`;
    }

    function renderVideos() {
        if (state.loadingView) return `<div class="sec-head"><h2>Select Video</h2></div><div class="empty-box">Loading lectures...</div>`;
        const dlVids = getDownloadedVideos();
        const delAllBtn = dlVids.length ? `<button type="button" class="btn-del" id="btnDelAllVideos">Delete All Downloaded Videos (${dlVids.length})</button>` : '';
        if (!state.videos.length) return `<div class="sec-head"><h2>Select Video</h2>${delAllBtn}</div><div class="empty-box">No videos found in this chapter.</div>`;
        return `
        <div class="sec-head"><h2>Select Video</h2>${delAllBtn}</div>
        <div class="three-grid">
            ${state.videos.map((v, idx) => {
                const vid = String(v.id);
                const srcType = getVideoSourceType(v);
                const isEmbed = srcType === 'youtube' || srcType === 'vimeo';
                const saved = !isEmbed && isSavedOffline(vid);
                const act = !isEmbed && state.activeDownloads[vid];
                const dlLabel = isEmbed ? 'Watch Now ▶' : (saved ? 'Downloaded ✓' : (act ? formatDlText(act) : 'Download'));
                return `
                <div class="video-card" data-vid-idx="${idx}">
                    <div>
                        <div class="video-card-top">
                            <div class="video-card-ico">&#9654;</div>
                            <div class="video-card-title">${esc(v.title || 'Lecture')}</div>
                        </div>
                        ${v.description ? `<div class="video-card-desc" style="margin-top:8px;">${esc(v.description)}</div>` : ''}
                    </div>
                    <div class="card-actions">
                        <button type="button" class="btn-dl ${saved ? 'done' : ''}" data-dl-btn="${esc(vid)}" data-dl-idx="${idx}" ${act ? 'disabled' : ''}>${esc(dlLabel)}</button>
                        <button type="button" class="btn-del" data-del-btn="${esc(vid)}" style="display:${saved ? 'inline-block' : 'none'};">Delete</button>
                    </div>
                </div>`;
            }).join('')}
        </div>`;
    }

    function renderMaterialsPage(kind) {
        if (state.loadingView) return `<div class="sec-head"><h2>${kind === 'books' ? 'Library Books' : 'Chapter Notes'}</h2></div><div class="empty-box">Loading...</div>`;
        const list = kind === 'books' ? (state.materials.books || []) : (state.materials.notes || []);
        const subFilter = state.matSubFilter || '';
        const q = (state.matSearch || '').toLowerCase();
        const subjects = Array.from(new Set(list.map((x) => x.subjectName).filter(Boolean)));
        const filtered = list.filter((x) => {
            if (subFilter && x.subjectName !== subFilter) return false;
            if (q && !x.title.toLowerCase().includes(q)) return false;
            return true;
        });
        return `
        <div class="sec-head"><h2>${kind === 'books' ? 'Library Books' : 'Chapter Notes'}</h2></div>
        <div class="filter-row">
            <select id="matSubSel">
                <option value="">All Subjects</option>
                ${subjects.map((s) => `<option value="${esc(s)}" ${s === subFilter ? 'selected' : ''}>${esc(s)}</option>`).join('')}
            </select>
            <input type="text" id="matSearchInp" placeholder="Search title..." value="${esc(state.matSearch || '')}" />
        </div>
        ${filtered.length ? filtered.map((m, idx) => {
            const pdfKey = `pdf_${m.type}_${m.id}`;
            const saved = isSavedOffline(pdfKey);
            return `
            <div class="mat-card">
                <div>
                    <div class="mat-title">${esc(m.title)}</div>
                    <div class="mat-meta">${esc(m.subjectName || 'General')}${m.topic ? ' • ' + esc(m.topic) : ''}${saved ? ' • Downloaded ✓' : ''}</div>
                </div>
                <div class="card-actions">
                    <button type="button" class="btn-open" data-mat-idx="${idx}" data-mat-kind="${kind}">Open PDF</button>
                    ${saved ? `<button type="button" class="btn-del" data-del-btn="${esc(pdfKey)}">Delete</button>` : ''}
                </div>
            </div>`;
        }).join('') : `<div class="empty-box">No ${kind} found for this course.</div>`}`;
    }

    function renderHomework() {
        if (state.loadingView) return `<div class="sec-head"><h2>Homework / Assignments</h2></div><div class="empty-box">Loading homework...</div>`;
        const list = state.homeworks || [];
        return `
        <div class="sec-head"><h2>Homework / Assignments</h2></div>
        ${list.length ? list.map((h, idx) => `
            <div class="mat-card">
                <div>
                    <div class="mat-title">${esc(h.title || 'Homework')}</div>
                    <div class="mat-meta">${esc(h.subjectName || h.subject_name || 'Subject')}${(h.chapterName || h.topic_name) ? ' • ' + esc(h.chapterName || h.topic_name) : ''}${(h.dateFormatted || h.date) ? ' • Due: ' + esc(h.dateFormatted || h.date) : ''}</div>
                    ${h.description ? `<div class="video-card-desc" style="margin-top:6px;">${esc(h.description)}</div>` : ''}
                </div>
                <div class="card-actions">
                    ${(h.hasAttachment || h.file_name || h.fileName || h.attachmentUrl || h.url) ? `<button type="button" class="btn-open" data-hw-idx="${idx}">Open Attachment</button>` : ''}
                </div>
            </div>`).join('') : `<div class="empty-box">No homework assignments found for this course.</div>`}`;
    }

    function renderSyllabus() {
        if (state.loadingView) return `<div class="sec-head"><h2>Course Syllabus</h2></div><div class="empty-box">Loading syllabus...</div>`;
        const list = state.materials.syllabus || [];
        return `
        <div class="sec-head"><h2>Course Syllabus</h2></div>
        ${list.length ? list.map((s) => `
            <div class="mat-card">
                <div>
                    <div class="mat-title">${esc(s.subjectName || s.subject_name || s.title || 'Subject')}</div>
                    <div class="mat-meta">${esc(s.chapterName || s.chapter_name || s.description || '')}</div>
                </div>
            </div>`).join('') : `<div class="empty-box">No syllabus details available yet.</div>`}`;
    }

    function render() {
        if (!state.session || !state.session.studentData) {
            const savedU = state.savedCreds && state.savedCreds.username ? state.savedCreds.username : '';
            const savedP = state.savedCreds && state.savedCreds.password ? state.savedCreds.password : '';
            const hasSaved = Boolean(savedU);
            if (state.authMode === 'forgot') {
                const prefill = state.forgotPrefillEmail || (savedU.includes('@') ? savedU : '');
                root.innerHTML = `
                <div class="login-wrap">
                    <form class="login-card" id="forgotForm">
                        <div class="login-brand">
                            <div class="login-logo" style="padding:0;overflow:hidden;"><img src="Assets/app-icon.png" alt="${esc(state.config.appTitle || 'Student App')}" style="width:100%;height:100%;object-fit:cover;display:block;" /></div>
                            <div>
                                <h1>${esc(state.config.appTitle || 'Student App')}</h1>
                                <p>Reset Your Password</p>
                            </div>
                        </div>
                        <p class="auth-helper">Enter your registered email address and we'll send you a new password to sign in.</p>
                        <div class="login-err" id="forgotErr"></div>
                        <div class="login-ok" id="forgotOk"></div>
                        <div class="fld">
                            <label for="forgotEmail">Registered Email</label>
                            <input type="email" id="forgotEmail" value="${esc(prefill)}" placeholder="Enter your registered email" required />
                        </div>
                        <button type="submit" class="btn-primary-full" id="forgotBtn">Send New Password</button>
                        <div class="auth-back-row">
                            <button type="button" class="auth-back-btn" id="backToLoginBtn">&larr; Back to Sign In</button>
                        </div>
                    </form>
                </div>`;
                document.getElementById('forgotForm').addEventListener('submit', handleForgotPassword);
                const backBtn = document.getElementById('backToLoginBtn');
                if (backBtn) {
                    backBtn.onclick = () => {
                        state.authMode = 'login';
                        render();
                    };
                }
                const emailInput = document.getElementById('forgotEmail');
                if (emailInput) emailInput.focus();
                return;
            }
            root.innerHTML = `
            <div class="login-wrap">
                <form class="login-card" id="loginForm">
                    <div class="login-brand">
                        <div class="login-logo" style="padding:0;overflow:hidden;"><img src="Assets/app-icon.png" alt="${esc(state.config.appTitle || 'Student App')}" style="width:100%;height:100%;object-fit:cover;display:block;" /></div>
                        <div>
                            <h1>${esc(state.config.appTitle || 'Student App')}</h1>
                            <p>Offline-Ready Student Desktop App</p>
                        </div>
                    </div>
                    <div class="login-err" id="loginErr"></div>
                    <div class="fld">
                        <label>Enrollment ID or Email</label>
                        <input type="text" id="loginUser" value="${esc(savedU)}" placeholder="Enrollment ID or email" required />
                    </div>
                    <div class="fld">
                        <div class="fld-label-row">
                            <label for="loginPass">Password</label>
                            <button type="button" class="forgot-pass-link" id="forgotPassBtn">Forgot password?</button>
                        </div>
                        <div class="pass-wrap">
                            <input type="password" id="loginPass" value="${esc(savedP)}" placeholder="Enter password" required />
                            <button type="button" class="pass-toggle" id="loginPassToggle">Show</button>
                        </div>
                    </div>
                    <div class="remember-row">
                        <label class="remember-chk">
                            <input type="checkbox" id="loginRemember" ${hasSaved ? 'checked' : 'checked'} />
                            <span>Save ID &amp; Password</span>
                        </label>
                        ${hasSaved ? '<button type="button" class="forget-link" id="forgetCredsBtn">Forget saved</button>' : ''}
                    </div>
                    <button type="submit" class="btn-primary-full" id="loginBtn">Sign In</button>
                </form>
            </div>`;
            document.getElementById('loginForm').addEventListener('submit', handleLogin);
            const forgotPassBtn = document.getElementById('forgotPassBtn');
            if (forgotPassBtn) {
                forgotPassBtn.onclick = () => {
                    const userVal = (document.getElementById('loginUser')?.value || '').trim();
                    state.forgotPrefillEmail = userVal.includes('@') ? userVal : '';
                    state.authMode = 'forgot';
                    render();
                };
            }
            const passToggle = document.getElementById('loginPassToggle');
            const passInput = document.getElementById('loginPass');
            if (passToggle && passInput) {
                passToggle.onclick = () => {
                    const show = passInput.type === 'password';
                    passInput.type = show ? 'text' : 'password';
                    passToggle.textContent = show ? 'Hide' : 'Show';
                };
            }
            const forgetBtn = document.getElementById('forgetCredsBtn');
            if (forgetBtn) {
                forgetBtn.onclick = async () => {
                    if (api && typeof api.clearSavedCredentials === 'function') {
                        await api.clearSavedCredentials();
                    }
                    state.savedCreds = null;
                    render();
                };
            }
            return;
        }

        let bodyHtml = '';
        if (state.view === 'courses') bodyHtml = renderCourses();
        else if (state.view === 'dashboard') bodyHtml = renderDashboard();
        else if (state.view === 'subjects') bodyHtml = renderSubjects();
        else if (state.view === 'chapters') bodyHtml = renderChapters();
        else if (state.view === 'videos') bodyHtml = renderVideos();
        else if (state.view === 'books') bodyHtml = renderMaterialsPage('books');
        else if (state.view === 'notes') bodyHtml = renderMaterialsPage('notes');
        else if (state.view === 'homework') bodyHtml = renderHomework();
        else if (state.view === 'syllabus') bodyHtml = renderSyllabus();
        else if (extras) {
            const extHtml = extras.renderView(state.view);
            if (extHtml !== null) bodyHtml = extHtml;
        }

        if (state.view === 'exam_runner' && state.activeExam && bodyHtml) {
            root.innerHTML = `<main class="cat-fullscreen-wrap">${bodyHtml}</main>`;
        } else {
            root.innerHTML = renderHeader() + `<main class="main-wrap">${bodyHtml}</main>`;
        }
        bindPageEvents();
        if (extras && extras.syncChatbotUi) extras.syncChatbotUi();
    }

    function bindPageEvents() {
        const backBtn = document.getElementById('hdrBackBtn');
        if (backBtn) backBtn.onclick = goBack;
        const batchSel = document.getElementById('hdrBatchSelect');
        if (batchSel) batchSel.onchange = (e) => switchBatch(e.target.value);
        const liveBtn = document.getElementById('hdrLiveBtn');
        if (liveBtn) liveBtn.onclick = openLiveClass;
        const notifBtn = document.getElementById('hdrNotifBtn');
        if (notifBtn) notifBtn.onclick = async (e) => {
            e.stopPropagation();
            state.notifOpen = !state.notifOpen;
            state.userMenuOpen = false;
            const d = document.getElementById('hdrNotifDrawer');
            if (d) d.classList.toggle('open', state.notifOpen);
            if (state.notifOpen) {
                await fetchNotifications(false);
                if (state.notifUnread > 0) await markNotificationsRead();
            }
        };
        const notifDrawer = document.getElementById('hdrNotifDrawer');
        if (notifDrawer) notifDrawer.onclick = (e) => e.stopPropagation();
        const markReadBtn = document.getElementById('notifMarkReadBtn');
        if (markReadBtn) markReadBtn.onclick = () => markNotificationsRead();
        document.querySelectorAll('[data-notif-idx]').forEach((el) => {
            el.onclick = () => handleNotificationClick(state.notifications[Number(el.getAttribute('data-notif-idx'))]);
        });
        const themeBtn = document.getElementById('hdrThemeBtn');
        if (themeBtn) themeBtn.onclick = async () => {
            state.theme = state.theme === 'dark' ? 'light' : 'dark';
            document.body.classList.toggle('dark', state.theme === 'dark');
            await cacheSet('theme', state.theme);
            render();
        };
        const userBtn = document.getElementById('hdrUserBtn');
        if (userBtn) userBtn.onclick = (e) => {
            e.stopPropagation();
            state.userMenuOpen = !state.userMenuOpen;
            document.getElementById('hdrUserMenu').classList.toggle('open', state.userMenuOpen);
        };
        const mCourses = document.getElementById('menuCoursesBtn');
        if (mCourses) mCourses.onclick = () => navigate('courses');
        const mSync = document.getElementById('menuSyncBtn');
        if (mSync) mSync.onclick = syncAllNow;
        const mClearVids = document.getElementById('menuClearVideosBtn');
        if (mClearVids) mClearVids.onclick = deleteAllDownloadedVideos;
        const btnDelAllVids = document.getElementById('btnDelAllVideos');
        if (btnDelAllVids) btnDelAllVids.onclick = deleteAllDownloadedVideos;
        const mOut = document.getElementById('menuLogoutBtn');
        if (mOut) mOut.onclick = handleLogout;

        const hs = document.getElementById('heroSyncBtn');
        if (hs) hs.onclick = () => { loadSiteHeroBanners(); syncAllNow(); };
        const heroPrev = document.getElementById('siteHeroPrev');
        if (heroPrev) heroPrev.onclick = () => {
            if (!state.siteHeroBanners.length) return;
            state.heroSlideIdx = (state.heroSlideIdx - 1 + state.siteHeroBanners.length) % state.siteHeroBanners.length;
            updateHeroSlideDom();
        };
        const heroNext = document.getElementById('siteHeroNext');
        if (heroNext) heroNext.onclick = () => {
            if (!state.siteHeroBanners.length) return;
            state.heroSlideIdx = (state.heroSlideIdx + 1) % state.siteHeroBanners.length;
            updateHeroSlideDom();
        };
        document.querySelectorAll('[data-hero-dot]').forEach((el) => {
            el.onclick = () => {
                state.heroSlideIdx = Number(el.getAttribute('data-hero-dot')) || 0;
                updateHeroSlideDom();
            };
        });
        startHeroRotation();
        const hc = document.getElementById('heroContinueBtn');
        if (hc) hc.onclick = () => navigate('subjects');
        const hCourses = document.getElementById('heroCoursesBtn');
        if (hCourses) hCourses.onclick = () => navigate('courses');

        document.querySelectorAll('[data-course-id]').forEach((el) => {
            el.onclick = () => openCourse(el.getAttribute('data-course-id'));
        });
        document.querySelectorAll('[data-nav]').forEach((el) => {
            el.onclick = () => navigate(el.getAttribute('data-nav'));
        });
        document.querySelectorAll('[data-sub-idx]').forEach((el) => {
            el.onclick = () => openSubject(state.subjects[Number(el.getAttribute('data-sub-idx'))]);
        });
        document.querySelectorAll('[data-chap-idx]').forEach((el) => {
            el.onclick = () => openChapter(state.chapters[Number(el.getAttribute('data-chap-idx'))]);
        });
        document.querySelectorAll('[data-vid-idx]').forEach((el) => {
            el.onclick = (e) => {
                if (e.target.closest('.card-actions')) return;
                playVideo(state.videos[Number(el.getAttribute('data-vid-idx'))]);
            };
        });
        document.querySelectorAll('[data-dl-idx]').forEach((el) => {
            el.onclick = (e) => {
                e.stopPropagation();
                const v = state.videos[Number(el.getAttribute('data-dl-idx'))];
                const st = getVideoSourceType(v);
                if (st === 'youtube' || st === 'vimeo' || isSavedOffline(v.id)) playVideo(v);
                else downloadVideoOnly(v);
            };
        });
        document.querySelectorAll('[data-del-btn]').forEach((el) => {
            el.onclick = (e) => {
                e.stopPropagation();
                deleteOfflineItem(el.getAttribute('data-del-btn'));
            };
        });
        const matSub = document.getElementById('matSubSel');
        if (matSub) matSub.onchange = (e) => { state.matSubFilter = e.target.value; render(); };
        const matSearch = document.getElementById('matSearchInp');
        if (matSearch) matSearch.oninput = (e) => {
            state.matSearch = e.target.value;
            render();
            const inp = document.getElementById('matSearchInp');
            if (inp) { inp.focus(); inp.setSelectionRange(inp.value.length, inp.value.length); }
        };

        document.querySelectorAll('[data-mat-idx]').forEach((el) => {
            el.onclick = () => {
                const kind = el.getAttribute('data-mat-kind');
                const list = (kind === 'books' ? state.materials.books : state.materials.notes).filter((x) => {
                    if (state.matSubFilter && x.subjectName !== state.matSubFilter) return false;
                    if (state.matSearch && !x.title.toLowerCase().includes(state.matSearch.toLowerCase())) return false;
                    return true;
                });
                const item = list[Number(el.getAttribute('data-mat-idx'))];
                if (item) openPdfModal(item);
            };
        });
        document.querySelectorAll('[data-hw-idx]').forEach((el) => {
            el.onclick = () => {
                const h = state.homeworks[Number(el.getAttribute('data-hw-idx'))];
                if (!h) return;
                openPdfModal(normalizeHomeworkItem(h, state.activeBatchId));
            };
        });
        if (extras) extras.bindEvents();
    }

    // ── GLOBAL MODAL LISTENERS ───────────────────────────────────────────────
    document.addEventListener('click', () => {
        if (state.userMenuOpen) {
            state.userMenuOpen = false;
            const m = document.getElementById('hdrUserMenu');
            if (m) m.classList.remove('open');
        }
        if (state.notifOpen) {
            state.notifOpen = false;
            const d = document.getElementById('hdrNotifDrawer');
            if (d) d.classList.remove('open');
        }
    });
    document.getElementById('playerCloseBtn').onclick = closePlayerModal;
    document.getElementById('playerSplitBtn').onclick = toggleSplitPdf;
    document.getElementById('playerDelBtn').onclick = () => {
        if (state.currentVideo) deleteOfflineItem(state.currentVideo.id);
    };
    document.getElementById('btnSkipBack').onclick = () => {
        if (state.plyr) {
            const cur = Number(state.plyr.currentTime) || 0;
            state.plyr.currentTime = Math.max(0, cur - 10);
        }
    };
    document.getElementById('btnSkipFwd').onclick = () => {
        if (state.plyr) {
            const cur = Number(state.plyr.currentTime) || 0;
            const dur = Number(state.plyr.duration) || 0;
            state.plyr.currentTime = dur > 0 ? Math.min(dur, cur + 10) : (cur + 10);
        }
    };
    document.getElementById('btnSpeed').onclick = () => {
        state.speedIdx = (state.speedIdx + 1) % state.speeds.length;
        const spd = state.speeds[state.speedIdx];
        if (state.plyr) state.plyr.speed = spd;
        else document.getElementById('ytSpdBtn')?.click();
        document.getElementById('btnSpeed').textContent = spd + 'x';
    };

    // Keyboard controls for video player (Space/K = Play/Pause, Left/J = -10s, Right/L = +10s, M = Mute, F = Fullscreen)
    document.addEventListener('keydown', (e) => {
        const modal = document.getElementById('playerBackdrop');
        if (!modal || !modal.classList.contains('open') || state.isLiveClassOpen) return;
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
        if (tag === 'input' && e.target.type !== 'range') return;
        if (tag === 'textarea' || tag === 'select') return;

        const key = (e.key || '').toLowerCase();
        if (key === ' ' || key === 'k') {
            e.preventDefault();
            e.stopPropagation();
            if (state.plyr) state.plyr.togglePlay();
            else document.getElementById('ytPlayBtn')?.click();
        } else if (key === 'arrowleft' || key === 'j') {
            e.preventDefault();
            e.stopPropagation();
            const ytBack = document.getElementById('ytBackBtn');
            if (ytBack) ytBack.click();
            else document.getElementById('btnSkipBack')?.click();
        } else if (key === 'arrowright' || key === 'l') {
            e.preventDefault();
            e.stopPropagation();
            const ytFwd = document.getElementById('ytFwdBtn');
            if (ytFwd) ytFwd.click();
            else document.getElementById('btnSkipFwd')?.click();
        } else if (key === 'm') {
            e.preventDefault();
            e.stopPropagation();
            if (state.plyr) state.plyr.muted = !state.plyr.muted;
            else document.getElementById('ytMuteBtn')?.click();
        } else if (key === 'f') {
            e.preventDefault();
            e.stopPropagation();
            if (state.plyr && state.plyr.fullscreen) state.plyr.fullscreen.toggle();
            else document.getElementById('ytFsBtn')?.click();
        }
    }, true);

    document.querySelectorAll('.pdf-tab').forEach((tab) => {
        tab.onclick = async () => {
            document.querySelectorAll('.pdf-tab').forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            state.splitKind = tab.getAttribute('data-kind');
            if (state.splitKind === 'homeworks') await loadHomeworks(false);
            populateSplitSubjects();
        };
    });
    document.getElementById('splitBatchSel').onchange = (e) => {
        state.splitBatchId = e.target.value;
        loadSplitMaterialsForBatch(state.splitBatchId);
    };
    document.getElementById('splitSubjectSel').onchange = populateSplitTopics;
    document.getElementById('splitTopicSel').onchange = populateSplitPdfs;
    document.getElementById('splitPdfSel').onchange = loadSelectedSplitPdf;
    document.getElementById('splitSavePdfBtn').onclick = async () => {
        const pdfSel = document.getElementById('splitPdfSel');
        const btn = document.getElementById('splitSavePdfBtn');
        const opt = pdfSel.options[pdfSel.selectedIndex];
        if (!opt || !opt.value || !vault) return;
        const pdfKey = opt.dataset.pdfKey;
        const item = (state.splitPdfMap && state.splitPdfMap[pdfKey]) || {
            id: '',
            type: state.splitKind === 'notes' ? 'notes' : (state.splitKind === 'homeworks' ? 'homework' : 'book'),
            title: opt.dataset.title || 'PDF',
            subjectName: opt.dataset.subject || 'Subject',
            url: opt.value,
        };
        btn.disabled = true;
        btn.textContent = item.encrypted ? 'Decrypting & loading...' : 'Downloading...';
        try {
            await downloadMaterialToVault(item, pdfKey, state.splitKind.toUpperCase());
            await refreshOfflineList();
            await loadSelectedSplitPdf();
        } catch (err) {
            btn.textContent = 'Retry Download';
            showToast('PDF download failed: ' + (err.message || 'Error'), 'err');
        } finally {
            btn.disabled = false;
        }
    };

    document.getElementById('pdfModalCloseBtn').onclick = () => {
        document.getElementById('pdfBackdrop').classList.remove('open');
        document.getElementById('pdfModalFrame').src = 'about:blank';
        state.currentPdfModal = null;
    };
    document.getElementById('liveModalCloseBtn').onclick = () => {
        document.getElementById('liveBackdrop').classList.remove('open');
    };
    document.getElementById('pdfModalDlBtn').onclick = async () => {
        const item = state.currentPdfModal;
        if (!item || !vault) return;
        const btn = document.getElementById('pdfModalDlBtn');
        btn.disabled = true;
        btn.textContent = item.encrypted ? 'Decrypting & loading...' : 'Downloading...';
        try {
            await downloadMaterialToVault(item, item.pdfKey, String(item.type || 'PDF').toUpperCase());
            await refreshOfflineList();
            await openPdfModal(item);
            render();
        } catch (err) {
            btn.textContent = 'Retry Download';
            showToast('PDF download failed: ' + (err.message || 'Error'), 'err');
        } finally {
            btn.disabled = false;
        }
    };
    document.getElementById('pdfModalDelBtn').onclick = async () => {
        const item = state.currentPdfModal;
        if (!item) return;
        await deleteOfflineItem(item.pdfKey);
        document.getElementById('pdfBackdrop').classList.remove('open');
        document.getElementById('pdfModalFrame').src = 'about:blank';
    };

    init();
})();
