'use strict';

const { contextBridge, ipcRenderer } = require('electron');

contextBridge.exposeInMainWorld('nexeduDesktop', {
    listOffline: () => ipcRenderer.invoke('offline:list'),
    getLeaseStatus: () => ipcRenderer.invoke('offline:lease-status'),
    tryOnline: () => ipcRenderer.invoke('offline:try-online'),
    isOfflineAllowed: (videoId) => ipcRenderer.invoke('offline:is-allowed', videoId),
    getOfflineStreamUrl: (videoId, kind) => ipcRenderer.invoke('offline:get-stream-url', videoId, kind),
    downloadLecture: (payload) => ipcRenderer.invoke('offline:download', payload),
    downloadAndPlay: (payload) => ipcRenderer.invoke('offline:download-and-play', payload),
    getActiveDownloads: () => ipcRenderer.invoke('offline:active-downloads'),
    deleteOffline: (videoId) => ipcRenderer.invoke('offline:delete', videoId),
    clearOffline: () => ipcRenderer.invoke('offline:clear'),
    onDownloadProgress: (cb) => {
        const listener = (_, data) => cb && cb(data);
        ipcRenderer.on('offline:progress', listener);
        return () => ipcRenderer.removeListener('offline:progress', listener);
    },
});

contextBridge.exposeInMainWorld('nexeduApp', {
    apiGet: (endpoint) => ipcRenderer.invoke('api:get', endpoint),
    apiPost: (endpoint, params) => ipcRenderer.invoke('api:post', endpoint, params),
    apiPostMultipart: (endpoint, fields, fileSpec) => ipcRenderer.invoke('api:post-multipart', endpoint, fields, fileSpec),
    cacheGet: (key) => ipcRenderer.invoke('cache:get', key),
    cacheSet: (key, value) => ipcRenderer.invoke('cache:set', key, value),
    cacheClear: () => ipcRenderer.invoke('cache:clear'),
    getConfig: () => ipcRenderer.invoke('app:get-config'),
    openLiveWindow: (url) => ipcRenderer.invoke('app:open-live-window', url),
    getDeviceId: () => ipcRenderer.invoke('auth:get-device-id'),
    getSavedCredentials: () => ipcRenderer.invoke('auth:get-saved'),
    saveCredentials: (u, p) => ipcRenderer.invoke('auth:save', u, p),
    clearSavedCredentials: () => ipcRenderer.invoke('auth:clear'),
    startExamProctor: (opts) => ipcRenderer.invoke('exam:proctor-start', opts),
    stopExamProctor: () => ipcRenderer.invoke('exam:proctor-stop'),
    onExamProctorViolation: (cb) => {
        ipcRenderer.removeAllListeners('exam:proctor-violation');
        if (typeof cb === 'function') ipcRenderer.on('exam:proctor-violation', (_, payload) => cb(payload));
    },
});

window.addEventListener('DOMContentLoaded', () => {

    // ── BLOCK RIGHT-CLICK CONTEXT MENU ────────────────────────────────────────
    document.addEventListener('contextmenu', (e) => {
        e.preventDefault();
        e.stopImmediatePropagation();
    }, true);

    // ── BLOCK KEYBOARD SHORTCUTS ─────────────────────────────────────────────
    document.addEventListener('keydown', (e) => {
        const k = e.key;
        if (k === 'PrintScreen') { e.preventDefault(); return; }
        if (k === 'F12') { e.preventDefault(); return; }
        if (e.ctrlKey && e.shiftKey && ['I', 'J', 'C', 'i', 'j', 'c'].includes(k)) {
            e.preventDefault(); return;
        }
        if (e.ctrlKey && (k === 'U' || k === 'u')) { e.preventDefault(); return; }
        if (e.ctrlKey && (k === 'S' || k === 's')) { e.preventDefault(); return; }
        if (e.ctrlKey && (k === 'P' || k === 'p')) { e.preventDefault(); return; }
        if (e.metaKey && k === 'PrintScreen') { e.preventDefault(); return; }
    }, true);

    // ── BLOCK DRAG OF MEDIA CONTENT ───────────────────────────────────────────
    document.addEventListener('dragstart', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (['VIDEO', 'AUDIO', 'IMG', 'A'].includes(tag)) {
            e.preventDefault();
        }
    }, true);

    // ── CSS INJECTION: disable user-select and drag on media ─────────────────
    const style = document.createElement('style');
    style.id = '__nexedu_sec__';
    style.textContent = [
        'video, audio, img { -webkit-user-drag: none !important; }',
        'body { -webkit-user-select: none; user-select: none; }',
        'input, textarea, [contenteditable] { -webkit-user-select: text; user-select: text; }',
        'video::-webkit-media-controls-enclosure { overflow: hidden; }',
    ].join('\n');
    if (!document.getElementById('__nexedu_sec__')) {
        document.head.appendChild(style);
    }

    // ── DISABLE window.print() ────────────────────────────────────────────────
    try {
        Object.defineProperty(window, 'print', {
            value: () => {},
            writable: false,
        });

    } catch (_) {}

    // ── DETECT CLIPBOARD API ABUSE ────────────────────────────────────────────
    try {
        const origWrite = navigator.clipboard && navigator.clipboard.writeText;
        if (origWrite) {
            navigator.clipboard.writeText = () => Promise.reject(new Error('Blocked'));
        }
    } catch (_) {}

    // ── DESKTOP ENCRYPTED OFFLINE SAVE & INLINE PLAYBACK (NO SEPARATE MANAGER) ──
    const injectDesktopOfflineUi = async () => {
        if (!document.body || window.__nexeduOfflineUiInit) return;
        window.__nexeduOfflineUiInit = true;

        const activeDownloads = new Set();

        ipcRenderer.on('offline:progress', (_, data) => {
            if (!data || !data.videoId) return;
            try {
                window.dispatchEvent(new CustomEvent('nexedu-download-progress', { detail: data }));
            } catch (_) {}
            const vidStr = String(data.videoId);
            const btn = document.querySelector(`[data-nexedu-save="${vidStr}"]`);
            if (!btn) return;
            if (data.percent >= 100) {
                activeDownloads.delete(vidStr);
                btn.disabled = false;
                btn.textContent = 'Downloaded ✓';
                btn.style.background = '#047857';
                const del = btn.parentElement && btn.parentElement.querySelector('.nexedu-desktop-del-btn');
                if (del) del.style.display = 'inline-block';
            } else if (data.percent > 0) {
                btn.disabled = true;
                const mb = data.downloadedBytes > 0 ? ` (${(data.downloadedBytes / (1024 * 1024)).toFixed(1)} MB)` : '';
                btn.textContent = `Downloading ${data.percent}%${mb}`;
            } else if (data.downloadedBytes > 0) {
                const mb = (data.downloadedBytes / (1024 * 1024)).toFixed(1);
                btn.disabled = true;
                btn.textContent = `Downloading (${mb} MB)`;
            } else if (data.percent >= 0) {
                btn.disabled = true;
                btn.textContent = 'Downloading 0%';
            }
        });



        let selectedSubjectName = '';
        let selectedChapterName = '';
        document.addEventListener('click', (ev) => {
            const subCard = ev.target && ev.target.closest ? ev.target.closest('.subject-card') : null;
            if (subCard) {
                selectedSubjectName = (subCard.textContent || '').trim();
                selectedChapterName = '';
            }
            const chCard = ev.target && ev.target.closest ? ev.target.closest('#chapter-container .block, #chapter-container .chapter-card') : null;
            if (chCard) {
                selectedChapterName = (chCard.textContent || '').trim();
            }
        }, true);

        const getActiveBatchName = () => {
            const sel = document.querySelector('select[name="batch_id"], #batchSelect, .batch-dropdown select');
            if (sel && sel.options && sel.selectedIndex >= 0) {
                return sel.options[sel.selectedIndex].text.trim();
            }
            const badge = document.querySelector('.batch-name, .selected-batch-name, header select option:checked');
            return badge ? badge.textContent.trim() : 'Active Batch';
        };

        const playSavedInline = async (videoId, title) => {
            const streamUrl = await ipcRenderer.invoke('offline:get-stream-url', videoId, 'lecture');
            if (!streamUrl) {
                alert('Offline access expired or unavailable. Please stay connected to refresh your 3-day security lease.');
                return false;
            }
            window.dispatchEvent(new CustomEvent('nexedu-play-offline', {
                detail: { url: streamUrl, title, videoId: Number(videoId) || videoId },
            }));
            return true;
        };

        const enhanceVideoCards = async () => {
            const cards = document.querySelectorAll('#video-cards .video-card');
            if (!cards.length) return;
            const [saved, activeMap] = await Promise.all([
                ipcRenderer.invoke('offline:list'),
                ipcRenderer.invoke('offline:active-downloads').catch(() => ({})),
            ]);
            const savedSet = new Set((saved || []).map((x) => String(x.videoId)));
            Object.keys(activeMap || {}).forEach((k) => activeDownloads.add(String(k)));

            cards.forEach((card) => {
                if (card.querySelector('.nexedu-desktop-actions')) {
                    const b = card.querySelector('.nexedu-desktop-save-btn');
                    const del = card.querySelector('.nexedu-desktop-del-btn');
                    const vid = b ? b.getAttribute('data-nexedu-save') : '';
                    if (vid && activeMap && Object.prototype.hasOwnProperty.call(activeMap, String(vid))) {
                        b.disabled = true;
                        b.textContent = `Downloading ${Math.max(0, activeMap[String(vid)])}%`;
                        return;
                    }
                    if (vid && activeDownloads.has(String(vid))) {
                        return;
                    }
                    if (vid && savedSet.has(vid)) {
                        b.textContent = 'Downloaded ✓';
                        b.style.background = '#047857';
                        if (del) del.style.display = 'inline-block';
                    } else if (b) {
                        b.textContent = 'Download';
                        b.style.background = '#1e3a8a';
                        if (del) del.style.display = 'none';
                    }
                    return;
                }

                const rawOnclick = card.getAttribute('onclick') || '';
                let videoId = '';
                let encodedUrl = '';
                const title = (card.querySelector('.title') && card.querySelector('.title').textContent || 'Lecture').trim();
                let videoType = '';

                const mOpen = rawOnclick.match(/openVideoPopup\('([^']*)','([^']*)',(\d+),'([^']*)'\)/);
                const mGrant = rawOnclick.match(/requestVideoGrant\((\d+),'([^']*)','([^']*)'\)/);
                if (mOpen) {
                    encodedUrl = mOpen[1];
                    videoId = mOpen[3];
                    videoType = (mOpen[4] || '').toLowerCase();
                } else if (mGrant) {
                    videoId = mGrant[1];
                    videoType = (mGrant[3] || '').toLowerCase();
                } else {
                    return;
                }
                if (videoType !== 'gdrive' && videoType !== 'video') return;

                // Progressive Download & Play (Option A): strip inline onclick so only local vault plays
                card.removeAttribute('onclick');
                card.addEventListener('click', async (ev) => {
                    if (ev.target && ev.target.closest && ev.target.closest('.nexedu-desktop-actions')) return;
                    ev.preventDefault();
                    ev.stopImmediatePropagation();
                    if (savedSet.has(String(videoId))) {
                        await playSavedInline(videoId, title);
                        return;
                    }
                    const saveBtnEl = card.querySelector('.nexedu-desktop-save-btn');
                    const delBtnEl = card.querySelector('.nexedu-desktop-del-btn');
                    activeDownloads.add(String(videoId));
                    if (saveBtnEl) { saveBtnEl.disabled = true; saveBtnEl.textContent = 'Downloading 0%'; }
                    try {
                        let streamUrl = encodedUrl ? decodeURIComponent(encodedUrl) : '';
                        if (!streamUrl) {
                            const form = new URLSearchParams();
                            form.set('video_id', videoId);
                            const csrfMatch = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
                            if (csrfMatch) form.set('csrf_test_name', decodeURIComponent(csrfMatch[1]));
                            const resp = await fetch('/student/video-play-grant', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                                body: form.toString(),
                                credentials: 'same-origin',
                            });


                            const json = await resp.json();
                            if (!json || !json.success || !json.url) {
                                throw new Error((json && json.message) || 'Cannot get stream URL.');
                            }
                            streamUrl = json.url;
                        }
                        if (!streamUrl.startsWith('http')) {
                            streamUrl = window.location.origin + '/' + streamUrl.replace(/^\/+/, '');
                        }
                        const res = await ipcRenderer.invoke('offline:download-and-play', {
                            videoId,
                            title,
                            batchName: getActiveBatchName(),
                            subjectName: selectedSubjectName || 'Subject',
                            chapterName: selectedChapterName || 'Chapter',
                            streamUrl,
                        });


                        if (res && res.url) {
                            window.dispatchEvent(new CustomEvent('nexedu-play-offline', {
                                detail: { url: res.url, title, videoId: Number(videoId) || videoId },
                            }));
                        }
                    } catch (err) {
                        if (saveBtnEl) { saveBtnEl.textContent = 'Retry Download'; saveBtnEl.disabled = false; }
                        activeDownloads.delete(String(videoId));
                        alert('Unable to start video: ' + (err && err.message ? err.message : 'Error'));
                    }
                }, true);

                const wrap = document.createElement('div');
                wrap.className = 'nexedu-desktop-actions';
                wrap.style.cssText = 'margin-top:8px;display:flex;align-items:center;gap:6px;';

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'nexedu-desktop-save-btn';
                btn.setAttribute('data-nexedu-save', videoId);
                const isActive = activeMap && Object.prototype.hasOwnProperty.call(activeMap, String(videoId));
                btn.textContent = isSaved ? 'Downloaded ✓' : (isActive ? `Downloading ${Math.max(0, activeMap[String(videoId)])}%` : 'Download');
                btn.disabled = Boolean(isActive);
                btn.style.cssText = `background:${isSaved ? '#047857' : '#1e3a8a'};color:#fff;border:none;border-radius:6px;padding:5px 10px;font-size:12px;font-weight:700;cursor:pointer;`;

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'nexedu-desktop-del-btn';
                delBtn.textContent = 'Delete';
                delBtn.style.cssText = `display:${isSaved ? 'inline-block' : 'none'};background:#dc2626;color:#fff;border:none;border-radius:6px;padding:5px 8px;font-size:11.5px;font-weight:700;cursor:pointer;`;

                delBtn.onclick = async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    await ipcRenderer.invoke('offline:delete', videoId);
                    savedSet.delete(String(videoId));
                    btn.textContent = 'Download';
                    btn.style.background = '#1e3a8a';
                    delBtn.style.display = 'none';
                };

                btn.onclick = async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    if (savedSet.has(String(videoId))) {
                        await playSavedInline(videoId, title);
                        return;
                    }
                    activeDownloads.add(String(videoId));
                    btn.disabled = true;
                    btn.textContent = 'Downloading 0%';
                    try {
                        let streamUrl = encodedUrl ? decodeURIComponent(encodedUrl) : '';
                        if (!streamUrl) {
                            const form = new URLSearchParams();
                            form.set('video_id', videoId);
                            const resp = await fetch('/student/video-play-grant', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                                body: form.toString(),
                                credentials: 'same-origin',
                            });


                            const json = await resp.json();
                            if (!json || !json.success || !json.url) {
                                throw new Error((json && json.message) || 'Cannot get stream URL.');
                            }
                            streamUrl = json.url;
                        }
                        if (!streamUrl.startsWith('http')) {
                            streamUrl = window.location.origin + '/' + streamUrl.replace(/^\/+/, '');
                        }
                        const batchName = getActiveBatchName();
                        const subjectName = selectedSubjectName || 'Subject';
                        const chapterName = selectedChapterName || 'Chapter';
                        await ipcRenderer.invoke('offline:download', {
                            videoId,
                            title,
                            batchName,
                            subjectName,
                            chapterName,
                            streamUrl,
                        });


                        savedSet.add(String(videoId));
                        btn.textContent = 'Downloaded ✓';
                        btn.style.background = '#047857';
                        delBtn.style.display = 'inline-block';
                    } catch (err) {
                        btn.textContent = 'Retry Download';
                        alert('Offline download failed: ' + (err && err.message ? err.message : 'Error'));
                    } finally {
                        activeDownloads.delete(String(videoId));
                        btn.disabled = false;
                    }
                };
                wrap.appendChild(btn);
                wrap.appendChild(delBtn);
                card.appendChild(wrap);
            });


        };

        window.addEventListener('nexedu-offline-deleted', (ev) => {
            const vid = ev && ev.detail && ev.detail.videoId ? String(ev.detail.videoId) : '';
            if (!vid) return;
            const btn = document.querySelector(`[data-nexedu-save="${vid}"]`);
            if (btn) {
                btn.disabled = false;
                btn.textContent = 'Download';
                btn.style.background = '#1e3a8a';
                const del = btn.parentElement && btn.parentElement.querySelector('.nexedu-desktop-del-btn');
                if (del) del.style.display = 'none';
            }
        });

        const observer = new MutationObserver(() => { enhanceVideoCards(); });
        observer.observe(document.body, { childList: true, subtree: true });
        enhanceVideoCards();
    };

    if (window.location.protocol !== 'file:') {
        injectDesktopOfflineUi();
    }
});
