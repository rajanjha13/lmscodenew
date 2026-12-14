(function () {
    'use strict';

    window.createNexStudentExtras = function (ctx) {
        const { state, api, esc, showToast, navigate, render, openPdfModal, loadMaterials, getWatermarkText } = ctx;
        let examTimerHandle = null;
        let examSecHandlers = null;
        let examCamStream = null;
        let examCamStatus = 'INIT'; // 'LIVE' | 'NO_CAM' | 'INIT'
        let lastBlurWarnMs = 0;
        let lastDoubtBatchId = '__init__';
        let doubtSending = false;
        let doubtCompressing = false;
        let selectedDoubtFile = null;
        let chatbotBoundObserver = false;

        const MAX_DOUBT_BYTES = 100 * 1024 * 1024;

        function fmtBytes(n) {
            const b = Number(n || 0);
            if (b >= 1024 * 1024) return (b / (1024 * 1024)).toFixed(1) + ' MB';
            if (b >= 1024) return Math.round(b / 1024) + ' KB';
            return b + ' B';
        }

        async function compressImageFile(file) {
            const bitmapUrl = URL.createObjectURL(file);
            try {
                const img = await new Promise((resolve, reject) => {
                    const i = new Image();
                    i.onload = () => resolve(i);
                    i.onerror = reject;
                    i.src = bitmapUrl;
                });
                const maxDim = 1600;
                const scale = Math.min(1, maxDim / Math.max(1, img.width, img.height));
                const w = Math.max(1, Math.round(img.width * scale));
                const h = Math.max(1, Math.round(img.height * scale));
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx2d = canvas.getContext('2d');
                ctx2d.fillStyle = '#ffffff';
                ctx2d.fillRect(0, 0, w, h);
                ctx2d.drawImage(img, 0, 0, w, h);

                let blob = null;
                for (const q of [0.78, 0.62, 0.45]) {
                    blob = await new Promise((res) => canvas.toBlob(res, 'image/jpeg', q));
                    if (blob && blob.size <= 5 * 1024 * 1024) break;
                }
                if (!blob) throw new Error('Image compression failed');
                const buf = new Uint8Array(await blob.arrayBuffer());
                if (buf.byteLength > MAX_DOUBT_BYTES) {
                    throw new Error('Compressed image still exceeds 100 MB limit.');
                }
                const cleanBase = String(file.name || 'screenshot').replace(/\.[^.]+$/, '');
                return {
                    name: cleanBase + '.jpg',
                    mime: 'image/jpeg',
                    type: 'image',
                    origSize: file.size || buf.byteLength,
                    compSize: buf.byteLength,
                    bytes: buf,
                };
            } finally {
                URL.revokeObjectURL(bitmapUrl);
            }
        }

        async function attachDoubtFile(file) {
            if (!file) return;
            const fname = String(file.name || 'attachment');
            const mime = String(file.type || '').toLowerCase();
            const isPdf = mime === 'application/pdf' || /\.pdf$/i.test(fname);
            const isImg = mime.startsWith('image/') || /\.(jpe?g|png|webp|gif|bmp)$/i.test(fname);
            if (!isPdf && !isImg) {
                showToast('Only images, screenshots, or PDF files can be attached.', 'err');
                return;
            }
            doubtCompressing = true;
            syncChatbotUi();
            try {
                if (isImg) {
                    selectedDoubtFile = await compressImageFile(file);
                    showToast(`Compressed image: ${fmtBytes(selectedDoubtFile.compSize)}`, 'ok');
                } else {
                    if (file.size > MAX_DOUBT_BYTES) {
                        showToast('PDF exceeds 100 MB max file size limit.', 'err');
                        return;
                    }
                    const buf = new Uint8Array(await file.arrayBuffer());
                    selectedDoubtFile = {
                        name: fname,
                        mime: 'application/pdf',
                        type: 'pdf',
                        origSize: file.size || buf.byteLength,
                        compSize: buf.byteLength,
                        bytes: buf,
                    };
                    showToast(`PDF ready (${fmtBytes(buf.byteLength)} — will compress on upload)`, 'ok');
                }
            } catch (e) {
                showToast((e && e.message) || 'Could not process attachment.', 'err');
            } finally {
                doubtCompressing = false;
                syncChatbotUi();
            }
        }

        function openDoubtImagePreview(url) {
            let ov = document.getElementById('doubtImgPreviewOverlay');
            if (!ov) {
                ov = document.createElement('div');
                ov.id = 'doubtImgPreviewOverlay';
                ov.style.cssText = 'position:fixed;inset:0;z-index:260;background:rgba(2,6,23,.86);display:flex;align-items:center;justify-content:center;padding:20px;cursor:zoom-out;';
                ov.onclick = () => ov.remove();
                document.body.appendChild(ov);
            }
            ov.innerHTML = `<img src="${esc(url)}" style="max-width:94vw;max-height:90vh;border-radius:12px;box-shadow:0 20px 60px rgba(0,0,0,.5);background:#fff;" />`;
        }

        function post(ep, params) {
            const base = {};
            if (state.session && state.session.studentData) {
                base.student_id = state.session.studentData.studentId;
                if (state.session.token) base.token = state.session.token;
            }
            return api.apiPost(ep, Object.assign(base, params || {}));
        }

        function stopExamWebcam() {
            if (examCamStream) {
                try {
                    examCamStream.getTracks().forEach((t) => t.stop());
                } catch (_) {}
                examCamStream = null;
            }
            examCamStatus = 'INIT';
        }

        async function startExamWebcam() {
            if (examCamStream || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) examCamStatus = 'NO_CAM';
                return;
            }
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    video: { width: { ideal: 240 }, height: { ideal: 180 }, facingMode: 'user' },
                    audio: false,
                });
                if (!state.activeExam || state.view !== 'exam_runner') {
                    stream.getTracks().forEach((t) => t.stop());
                    return;
                }
                examCamStream = stream;
                examCamStatus = 'LIVE';
                const vid = document.getElementById('catProctorCam');
                if (vid && vid.srcObject !== examCamStream) vid.srcObject = examCamStream;
                const st = document.getElementById('catCamTag');
                if (st) st.textContent = 'LIVE';
            } catch (_) {
                examCamStatus = 'NO_CAM';
                if (state.activeExam && state.view === 'exam_runner') render();
            }
        }

        function detachExamSecurity() {
            if (examSecHandlers) {
                window.removeEventListener('blur', examSecHandlers.onBlur);
                document.removeEventListener('visibilitychange', examSecHandlers.onVis);
                document.removeEventListener('contextmenu', examSecHandlers.onBlock, true);
                document.removeEventListener('copy', examSecHandlers.onBlock, true);
                document.removeEventListener('cut', examSecHandlers.onBlock, true);
                document.removeEventListener('paste', examSecHandlers.onBlock, true);
                document.removeEventListener('selectstart', examSecHandlers.onBlock, true);
                document.removeEventListener('keydown', examSecHandlers.onKeyDown, true);
                window.removeEventListener('beforeunload', examSecHandlers.onUnload);
                examSecHandlers = null;
            }
            if (api && typeof api.onExamProctorViolation === 'function') {
                api.onExamProctorViolation(null);
            }
            if (api && typeof api.stopExamProctor === 'function') {
                try { api.stopExamProctor(); } catch (_) {}
            }
            stopExamWebcam();
            if (document.fullscreenElement) {
                try { document.exitFullscreen(); } catch (_) {}
            }
        }

        function clearExamTimer() {
            if (examTimerHandle) {
                clearInterval(examTimerHandle);
                examTimerHandle = null;
            }
            detachExamSecurity();
        }

        async function recordExamViolation(reasonLabel, customMsg) {
            const ex = state.activeExam;
            if (!ex || state.view !== 'exam_runner' || ex.submitting) return;
            const now = Date.now();
            if ((now - lastBlurWarnMs) < 1600) return;
            lastBlurWarnMs = now;

            ex.violations = Number(ex.violations || 0) + 1;
            if (ex.mode === 'mcqv2') {
                try {
                    const res = await post('Home/mcq_log_violation', {
                        attempt_id: ex.attemptId,
                        type: reasonLabel || 'WINDOW_BLUR',
                    });
                    if (res && res.violation_count != null) ex.violations = Number(res.violation_count);
                    if (res && res.auto_submitted) {
                        ex.submitting = true;
                        clearExamTimer();
                        const attId = ex.attemptId;
                        const tId = ex.testId;
                        const ttl = ex.title;
                        state.activeExam = null;
                        showToast('Exam auto-submitted due to repeated proctoring violations.', 'err');
                        await viewMcqResult(attId, tId, ttl);
                        return;
                    }
                } catch (_) {}
            } else if (ex.violations >= 3) {
                ex.submitting = true;
                clearExamTimer();
                showToast('3 proctoring violations reached — auto-submitting your paper.', 'err');
                await submitActiveExam('VIOLATION_LIMIT', true);
                return;
            }

            const countEl = document.getElementById('examViolationCount');
            if (countEl) countEl.textContent = String(ex.violations);
            showToast(customMsg || `Proctoring Warning (${ex.violations}/3): Stay in fullscreen exam window!`, 'err');
        }

        function attachExamSecurity() {
            detachExamSecurity();
            if (api && typeof api.startExamProctor === 'function') {
                api.startExamProctor({ strict: true }).catch(() => {});
            } else {
                try {
                    if (document.documentElement.requestFullscreen && !document.fullscreenElement) {
                        document.documentElement.requestFullscreen().catch(() => {});
                    }
                } catch (_) {}
            }

            if (api && typeof api.onExamProctorViolation === 'function') {
                api.onExamProctorViolation((payload) => {
                    const p = payload || {};
                    recordExamViolation(p.type || 'OS_LOCK', p.msg || '');
                });
            }
            startExamWebcam();

            const onBlock = (e) => {
                if (!state.activeExam || state.view !== 'exam_runner') return;
                e.preventDefault();
                e.stopPropagation();
            };
            const onKeyDown = (e) => {
                if (!state.activeExam || state.view !== 'exam_runner') return;
                const k = String(e.key || '').toLowerCase();
                if (
                    k === 'f12' || k === 'f11' || k === 'f5' || k === 'printscreen' || k === 'escape' ||
                    ((e.ctrlKey || e.metaKey) && ['c', 'x', 'v', 'a', 'p', 's', 'u', 'w', 'r', 'n', 't'].includes(k)) ||
                    (e.ctrlKey && e.shiftKey && ['i', 'j', 'c'].includes(k)) ||
                    (e.altKey && (k === 'tab' || k === 'f4'))
                ) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            };
            const onBlur = () => {
                if (!(api && typeof api.onExamProctorViolation === 'function')) {
                    recordExamViolation('WINDOW_BLUR');
                }
            };
            const onVis = () => { if (document.hidden) recordExamViolation('TAB_HIDDEN'); };
            const onUnload = (e) => {
                if (state.activeExam && state.view === 'exam_runner' && !state.activeExam.submitting) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            };

            window.addEventListener('blur', onBlur);
            document.addEventListener('visibilitychange', onVis);
            document.addEventListener('contextmenu', onBlock, true);
            document.addEventListener('copy', onBlock, true);
            document.addEventListener('cut', onBlock, true);
            document.addEventListener('paste', onBlock, true);
            document.addEventListener('selectstart', onBlock, true);
            document.addEventListener('keydown', onKeyDown, true);
            window.addEventListener('beforeunload', onUnload);
            examSecHandlers = { onBlur, onVis, onBlock, onKeyDown, onUnload };
        }

        function formatClock(totalSecs) {
            const s = Math.max(0, Math.floor(Number(totalSecs) || 0));
            const h = Math.floor(s / 3600);
            const m = Math.floor((s % 3600) / 60);
            const sec = s % 60;
            if (h > 0) return `${h}:${String(m).padStart(2, '0')}:${String(sec).padStart(2, '0')}`;
            return `${String(m).padStart(2, '0')}:${String(sec).padStart(2, '0')}`;
        }

        function safeSubName(item) {
            if (item.subjectName || item.subject_name) return item.subjectName || item.subject_name;
            const sid = String(item.subject || '');
            const found = (state.subjects || []).find((s) => String(s.id) === sid);
            return found ? (found.subjectName || found.subject_name || '') : '';
        }

        // ── DATA LOADERS ─────────────────────────────────────────────────────
        async function loadTestsData(tabOverride) {
            if (!state.online || !state.session) {
                showToast('Tests require an internet connection.', 'err');
                return;
            }
            const tab = tabOverride || state.testTab || 'practice';
            state.testTab = tab;
            state.loadingView = true;
            render();

            const sd = state.session.studentData;
            const bid = String(state.activeBatchId || '');
            try {
                if (tab === 'results') {
                    const res = await post('Home/student_all_results', {
                        student_id: sd.studentId,
                        batch_id: bid,
                    });
                    state.allTestResults = (res && (res.status === 'true' || res.status === true))
                        ? {
                            mcq: res.mcqResults || [],
                            practice: res.practiceResults || [],
                            mock: res.mockResults || [],
                        }
                        : { mcq: [], practice: [], mock: [] };
                } else {
                    const mcqType = tab === 'mock_test' ? '1' : '2';
                    const legacyType = tab === 'mock_test' ? 'mock_test' : 'practice';
                    const [mcqRes, legRes] = await Promise.all([
                        post('Home/mcq_tests', {
                            student_id: sd.studentId,
                            batch_id: bid,
                            type: mcqType,
                            token: state.session.token,
                        }),
                        post('Exam/exam_paper', {
                            exam_type: legacyType,
                            batch_id: bid,
                            admin_id: sd.adminId,
                            student_id: sd.studentId,
                        }),
                    ]);
                    state.testsData = {
                        mcq: (mcqRes && (mcqRes.status === 'true' || mcqRes.status === true) && Array.isArray(mcqRes.tests)) ? mcqRes.tests : [],
                        legacy: (legRes && (legRes.status === 'true' || legRes.status === true) && Array.isArray(legRes.examPaper)) ? legRes.examPaper : [],
                        folders: (legRes && Array.isArray(legRes.testFolders)) ? legRes.testFolders : [],
                    };
                }
            } catch (err) {
                showToast('Could not load tests: ' + (err.message || 'Error'), 'err');
            } finally {
                state.loadingView = false;
                render();
            }
        }

        function buildCatSections(ex) {
            const qs = ex.questions || [];
            const secOrder = [];
            const byName = new Map();
            if (Array.isArray(ex.rawSections)) {
                ex.rawSections.forEach((s) => {
                    const nm = String(s.name || s.title || s.section_name || '').trim();
                    if (nm && !byName.has(nm)) {
                        byName.set(nm, []);
                        secOrder.push(nm);
                    }
                });
            }
            qs.forEach((q, idx) => {
                const nm = String(q.section_name || q.subject_name || 'General').trim() || 'General';
                if (!byName.has(nm)) {
                    byName.set(nm, []);
                    secOrder.push(nm);
                }
                byName.get(nm).push(idx);
            });
            return secOrder
                .filter((nm) => (byName.get(nm) || []).length > 0)
                .map((nm) => ({ name: nm, indices: byName.get(nm) }));
        }

        function getCatQState(ex, q) {
            const qid = String(q.id);
            const hasAns = ex.mode === 'mcqv2'
                ? Boolean(ex.answers[qid] && ex.answers[qid].selected_key)
                : Boolean(ex.answers[qid]);
            const isRev = ex.mode === 'mcqv2'
                ? Boolean(ex.answers[qid] && ex.answers[qid].is_marked_for_review)
                : Boolean(ex.markReviewLocal && ex.markReviewLocal[qid]);
            const isVisited = Boolean(ex.visited && ex.visited[qid]);
            if (hasAns && isRev) return 's-ansrev';
            if (!hasAns && isRev) return 's-rev';
            if (hasAns) return 's-ans';
            if (isVisited) return 's-na';
            return 's-nv';
        }

        function computeCatCounts(ex, indices) {
            const c = { ans: 0, na: 0, nv: 0, rev: 0, ansrev: 0, total: indices.length };
            indices.forEach((idx) => {
                const st = getCatQState(ex, ex.questions[idx]);
                if (st === 's-ans') c.ans++;
                else if (st === 's-na') c.na++;
                else if (st === 's-rev') c.rev++;
                else if (st === 's-ansrev') c.ansrev++;
                else c.nv++;
            });
            return c;
        }

        function syncExamSectionToCurrent() {
            const ex = state.activeExam;
            if (!ex || !ex.questions || !ex.questions[ex.currentIdx]) return;
            const q = ex.questions[ex.currentIdx];
            ex.visited[String(q.id)] = true;
            const secs = buildCatSections(ex);
            const secIdx = secs.findIndex((s) => s.indices.includes(ex.currentIdx));
            if (secIdx >= 0) ex.activeSectionIdx = secIdx;
        }

        async function startMcqTest(testItem) {
            if (!state.online || !state.session) return;
            const sd = state.session.studentData;
            try {
                const startRes = await post('Home/mcq_start_test', {
                    student_id: sd.studentId,
                    test_id: testItem.id,
                });
                if (!startRes || (startRes.status !== 'true' && startRes.status !== true) || !startRes.attempt_id) {
                    if (startRes && startRes.attempt_id && String(startRes.msg || '').toLowerCase().includes('already')) {
                        await viewMcqResult(startRes.attempt_id, testItem.id, testItem.title || testItem.name);
                        return;
                    }
                    throw new Error((startRes && startRes.msg) || 'Unable to start test.');
                }
                const dataRes = await post('Home/mcq_exam_data', {
                    student_id: sd.studentId,
                    attempt_id: startRes.attempt_id,
                });
                if (!dataRes || (dataRes.status !== 'true' && dataRes.status !== true) || !Array.isArray(dataRes.questions)) {
                    throw new Error((dataRes && dataRes.msg) || 'Could not load questions.');
                }
                const visitedInit = {};
                if (dataRes.questions[0]) visitedInit[String(dataRes.questions[0].id)] = true;
                Object.keys(dataRes.answers || {}).forEach((qid) => {
                    const a = dataRes.answers[qid];
                    if (a && (a.selected_key || a.is_marked_for_review)) visitedInit[String(qid)] = true;
                });
                state.activeExam = {
                    mode: 'mcqv2',
                    attemptId: String(startRes.attempt_id),
                    testId: String(testItem.id),
                    title: (dataRes.test && dataRes.test.title) || testItem.title || 'MCQ Exam',
                    instructions: (dataRes.test && dataRes.test.instructions) || '',
                    negMarksDefault: Number((dataRes.test && dataRes.test.negative_marks) || 0),
                    rawSections: Array.isArray(dataRes.sections) ? dataRes.sections : [],
                    questions: dataRes.questions,
                    answers: dataRes.answers || {},
                    visited: visitedInit,
                    markReviewLocal: {},
                    activeSectionIdx: 0,
                    sideCollapsed: false,
                    catModal: null,
                    currentIdx: 0,
                    secsLeft: Number(dataRes.secs_left || startRes.secs_left || 1800),
                    violations: 0,
                    submitting: false,
                };
                startExamTimer();
                attachExamSecurity();
                navigate('exam_runner');
            } catch (err) {
                showToast(err.message || 'Could not start exam.', 'err');
            }
        }

        async function startLegacyTest(paperItem) {
            if (!state.online || !state.session) return;
            const sd = state.session.studentData;
            try {
                const res = await post('Exam/get_exam_paper', {
                    paper_id: paperItem.id,
                    admin_id: sd.adminId,
                });
                const pd = res && res.totalExamData && res.totalExamData[0];
                if (!res || (res.status !== 'true' && res.status !== true) || !pd || !Array.isArray(pd.questionDetails)) {
                    throw new Error((res && res.msg) || 'No questions available in this paper.');
                }
                const mins = Math.max(1, Number(pd.timeDuration || paperItem.timeDuration || 30));
                const visitedInit = {};
                if (pd.questionDetails[0]) visitedInit[String(pd.questionDetails[0].id)] = true;
                state.activeExam = {
                    mode: 'legacy',
                    examType: paperItem.examType || (state.testTab === 'mock_test' ? 'mock_test' : 'practice'),
                    paperId: String(pd.id),
                    title: pd.name || paperItem.name || 'Practice Paper',
                    instructions: '',
                    negMarksDefault: 0,
                    rawSections: [],
                    timeDuration: String(mins),
                    questions: pd.questionDetails,
                    answers: {},
                    visited: visitedInit,
                    markReviewLocal: {},
                    activeSectionIdx: 0,
                    sideCollapsed: false,
                    catModal: null,
                    currentIdx: 0,
                    secsLeft: mins * 60,
                    violations: 0,
                    submitting: false,
                    startedAtStr: new Date().toTimeString().slice(0, 8),
                };
                startExamTimer();
                attachExamSecurity();
                navigate('exam_runner');
            } catch (err) {
                showToast(err.message || 'Could not load exam paper.', 'err');
            }
        }

        function startExamTimer() {
            clearExamTimer();
            examTimerHandle = setInterval(() => {
                if (!state.activeExam || state.view !== 'exam_runner') {
                    clearExamTimer();
                    return;
                }
                state.activeExam.secsLeft = Math.max(0, state.activeExam.secsLeft - 1);
                const el = document.getElementById('examTimerDisplay');
                if (el) el.textContent = formatClock(state.activeExam.secsLeft);
                const box = document.getElementById('catTimerBox');
                if (box && state.activeExam.secsLeft <= 300) box.classList.add('low');
                if (state.activeExam.secsLeft <= 0) {
                    clearExamTimer();
                    submitActiveExam('TIME_UP', true);
                }
            }, 1000);
        }

        async function selectExamOption(optKey, skipRender) {
            const ex = state.activeExam;
            if (!ex) return;
            const q = ex.questions[ex.currentIdx];
            if (!q) return;
            const qid = String(q.id);
            ex.visited[qid] = true;
            if (ex.mode === 'mcqv2') {
                if (!ex.answers[qid]) ex.answers[qid] = {};
                ex.answers[qid].selected_key = optKey;
                if (!skipRender) render();
                post('Home/mcq_save_answer', {
                    student_id: state.session.studentData.studentId,
                    attempt_id: ex.attemptId,
                    question_id: qid,
                    selected_key: optKey,
                }).catch(() => {});
            } else {
                if (optKey) ex.answers[qid] = optKey;
                else delete ex.answers[qid];
                if (!skipRender) render();
            }
        }

        async function setReviewFlag(qid, wantReview) {
            const ex = state.activeExam;
            if (!ex) return;
            if (ex.mode === 'mcqv2') {
                if (!ex.answers[qid]) ex.answers[qid] = {};
                const cur = Boolean(ex.answers[qid].is_marked_for_review);
                if (cur === wantReview) return;
                ex.answers[qid].is_marked_for_review = wantReview;
                post('Home/mcq_toggle_flag', {
                    student_id: state.session.studentData.studentId,
                    attempt_id: ex.attemptId,
                    question_id: qid,
                    flag_type: 'review',
                }).then((res) => {
                    if (res && (res.status === 'true' || res.status === true) && ex.answers[qid]) {
                        ex.answers[qid].is_marked_for_review = Boolean(res.marked_review);
                    }
                }).catch(() => {});
            } else {
                if (wantReview) ex.markReviewLocal[qid] = true;
                else delete ex.markReviewLocal[qid];
            }
        }

        async function toggleMcqFlag(flagType) {
            const ex = state.activeExam;
            if (!ex || ex.mode !== 'mcqv2') return;
            const q = ex.questions[ex.currentIdx];
            if (!q) return;
            const qid = String(q.id);
            const res = await post('Home/mcq_toggle_flag', {
                student_id: state.session.studentData.studentId,
                attempt_id: ex.attemptId,
                question_id: qid,
                flag_type: flagType,
            });
            if (res && (res.status === 'true' || res.status === true)) {
                if (!ex.answers[qid]) ex.answers[qid] = {};
                if (flagType === 'review') ex.answers[qid].is_marked_for_review = Boolean(res.marked_review);
                else ex.answers[qid].is_bookmarked = Boolean(res.bookmarked);
                render();
            }
        }

        function catMoveNext() {
            const ex = state.activeExam;
            if (!ex) return;
            if (ex.currentIdx < ex.questions.length - 1) {
                ex.currentIdx++;
                syncExamSectionToCurrent();
            } else {
                showToast('Reached the last question. Click Submit to finish.', 'info');
            }
            render();
        }

        async function submitActiveExam(reason, skipPrompt) {
            const ex = state.activeExam;
            if (!ex || !state.session) return;
            const forced = Boolean(skipPrompt) || reason === 'TIME_UP' || reason === 'VIOLATION_LIMIT';
            if (!forced) {
                ex.catModal = 'submit';
                render();
                return;
            }
            ex.submitting = true;
            clearExamTimer();
            const sd = state.session.studentData;
            try {
                if (ex.mode === 'mcqv2') {
                    const res = await post('Home/mcq_submit_test', {
                        student_id: sd.studentId,
                        attempt_id: ex.attemptId,
                        reason: reason || 'MANUAL',
                    });
                    if (!res || (res.status !== 'true' && res.status !== true)) {
                        throw new Error((res && res.msg) || 'Submit failed.');
                    }
                    showToast(`Submitted! Score: ${res.score}/${res.max_score} (${res.percentage}%)`, 'ok');
                    const attId = ex.attemptId;
                    const tId = ex.testId;
                    const ttl = ex.title;
                    state.activeExam = null;
                    await viewMcqResult(attId, tId, ttl);
                } else {
                    const qaMap = {};
                    Object.keys(ex.answers || {}).forEach((k) => {
                        if (ex.answers[k]) qaMap[k] = ex.answers[k];
                    });
                    const res = await post('Exam/submit_paper', {
                        exam_type: ex.examType === 'mock_test' ? 'mock_test' : 'practice',
                        admin_id: sd.adminId,
                        student_id: sd.studentId,
                        paper_id: ex.paperId,
                        paper_name: ex.title,
                        total_question: String(ex.questions.length),
                        start_time: ex.startedAtStr,
                        time_duration: ex.timeDuration,
                        batch_id: String(state.activeBatchId),
                        question_answer: JSON.stringify(qaMap),
                    });
                    if (!res || (res.status !== 'true' && res.status !== true)) {
                        throw new Error((res && res.msg) || 'Submit failed.');
                    }
                    state.activeExam = null;
                    showToast(`Submitted! Score: ${res.totalScore || 0} (${res.percentage || 0}%)`, 'ok');
                    state.testTab = 'results';
                    navigate('tests');
                }
            } catch (err) {
                ex.submitting = false;
                showToast(err.message || 'Submit error.', 'err');
                if (ex) {
                    startExamTimer();
                    attachExamSecurity();
                    render();
                }
            }
        }

        async function viewMcqResult(attemptId, testId, title) {
            const sd = state.session.studentData;
            state.loadingView = true;
            navigate('answer_sheet');
            try {
                const [res, lb] = await Promise.all([
                    post('Home/mcq_result', { student_id: sd.studentId, attempt_id: attemptId }),
                    testId ? post('Home/mcq_leaderboard', { student_id: sd.studentId, test_id: testId }) : Promise.resolve(null),
                ]);
                if (!res || (res.status !== 'true' && res.status !== true)) {
                    throw new Error((res && res.msg) || 'Result unavailable.');
                }
                state.answerSheetData = {
                    mode: 'mcqv2',
                    title: (res.test && res.test.title) || title || 'Exam Result',
                    score: res.attempt ? res.attempt.score : 0,
                    maxScore: res.attempt ? res.attempt.max_score : 0,
                    percentage: res.percentage || 0,
                    correct: res.attempt ? res.attempt.correct_count : 0,
                    wrong: res.attempt ? res.attempt.incorrect_count : 0,
                    unanswered: res.attempt ? res.attempt.unanswered_count : 0,
                    questions: res.q_review || [],
                    leaders: (lb && lb.leaders) || [],
                    myRank: lb ? lb.my_rank : null,
                };
            } catch (err) {
                state.answerSheetData = { error: err.message || 'Could not load answer sheet.' };
            } finally {
                state.loadingView = false;
                render();
            }
        }

        async function viewLegacyAnswerSheet(examType, resultId, paperId, title) {
            state.loadingView = true;
            navigate('answer_sheet');
            try {
                const res = await post('Exam/view_ans_sheet', {
                    exam_type: examType === 'mock' || examType === 'mock_test' ? 'mock' : 'practice',
                    result_id: resultId || '0',
                    paper_id: paperId || '0',
                });
                const rd = res && res.resultData;
                if (!res || (res.status !== 'true' && res.status !== true) || !rd) {
                    throw new Error((res && res.msg) || 'Answer sheet unavailable.');
                }
                const qList = (rd.allQuestions || []).map((q) => {
                    let opts = {};
                    try {
                        const arr = typeof q.options === 'string' ? JSON.parse(q.options) : q.options;
                        if (Array.isArray(arr)) {
                            ['A', 'B', 'C', 'D'].forEach((k, idx) => { if (arr[idx] != null) opts[k] = arr[idx]; });
                        } else if (arr && typeof arr === 'object') {
                            opts = arr;
                        }
                    } catch (_) {}
                    return {
                        id: q.id,
                        question: q.question,
                        options: opts,
                        correct_key: q.answer,
                        selected_key: q.studentAnswer || null,
                        is_correct: q.rightAnswer === 'right',
                    };
                });
                state.answerSheetData = {
                    mode: 'legacy',
                    title: rd.paperName || title || 'Answer Sheet',
                    score: rd.attemptedQuestion || 0,
                    maxScore: rd.totalQuestion || qList.length,
                    percentage: rd.percentage || 0,
                    correct: qList.filter((x) => x.is_correct).length,
                    wrong: qList.filter((x) => x.selected_key && !x.is_correct).length,
                    unanswered: qList.filter((x) => !x.selected_key).length,
                    questions: qList,
                    leaders: [],
                };
            } catch (err) {
                state.answerSheetData = { error: err.message || 'Could not load answer sheet.' };
            } finally {
                state.loadingView = false;
                render();
            }
        }

        // ── FLOATING DOUBT CHATBOT, PROGRESS, ACADEMIC, CERTIFICATES ────────
        function getSelectedDoubtBatchId() {
            if (state.doubtBatchPicked !== undefined) return String(state.doubtBatchPicked || '');
            return String(state.activeBatchId || '');
        }

        async function loadDoubtsData(silent) {
            if (!state.online || !state.session) return;
            const sd = state.session.studentData;
            const bid = getSelectedDoubtBatchId();
            if (bid !== lastDoubtBatchId) {
                lastDoubtBatchId = bid;
                state.doubtMeta = null;
                state.doubtSubjects = [];
                state.selectedDoubtSubjectId = '';
                state.selectedDoubtChapterId = '';
            }
            if (!silent) syncChatbotUi();
            try {
                const [subRes, listRes] = await Promise.all([
                    bid ? post('Home/view_subject_list', { batch_id: bid }) : Promise.resolve(null),
                    post('Home/get_doubts_ask', { student_id: sd.studentId, batch_id: bid || '' }),
                ]);
                if (subRes && Array.isArray(subRes.subjectData)) state.doubtSubjects = subRes.subjectData;
                state.doubtsList = (listRes && Array.isArray(listRes.doubtsData)) ? listRes.doubtsData : [];
            } finally {
                syncChatbotUi();
            }
        }

        async function selectDoubtBatch(batchId) {
            state.doubtBatchPicked = String(batchId || '');
            state.selectedDoubtSubjectId = '';
            state.selectedDoubtChapterId = '';
            state.doubtSubjects = [];
            state.doubtMeta = { teachers: [], chapters: [] };
            await loadDoubtsData(false);
        }

        async function selectDoubtSubject(subjectId) {
            state.selectedDoubtSubjectId = String(subjectId || '');
            state.selectedDoubtChapterId = '';
            state.doubtMeta = { teachers: [], chapters: [] };
            const bid = getSelectedDoubtBatchId();
            if (!state.selectedDoubtSubjectId || !state.online || !bid) { syncChatbotUi(); return; }
            const res = await post('Home/view_subject_list', {
                batch_id: bid,
                subject_id: state.selectedDoubtSubjectId,
            });
            const row = res && Array.isArray(res.subjectData) && res.subjectData[0];
            if (row) {
                state.doubtMeta = {
                    teachers: Array.isArray(row.teacherData) ? row.teacherData : [],
                    chapters: Array.isArray(row.chapterData) ? row.chapterData : [],
                };
            }
            syncChatbotUi();
        }

        async function submitDoubtForm() {
            if (!state.online || !state.session || doubtSending || doubtCompressing) return;
            const sd = state.session.studentData;
            const bid = (document.getElementById('doubtChatBatchSel') || {}).value ?? getSelectedDoubtBatchId();
            const subId = (document.getElementById('doubtChatSubSel') || {}).value || state.selectedDoubtSubjectId || '';
            const chapId = (document.getElementById('doubtChatChapSel') || {}).value || state.selectedDoubtChapterId || '';
            const teachId = ((state.doubtMeta && state.doubtMeta.teachers && state.doubtMeta.teachers[0]) || {}).id || '';
            const descEl = document.getElementById('doubtChatInput');
            const desc = String((descEl || {}).value || '').trim();
            if (!desc && !selectedDoubtFile) {
                showToast('Please type your doubt or attach an image / PDF.', 'err');
                return;
            }
            doubtSending = true;
            syncChatbotUi();
            try {
                const payload = {
                    student_id: sd.studentId,
                    token: state.session.token || '',
                    batch_id: bid || '',
                    subject_id: subId || '',
                    chapter_id: chapId || '',
                    teacher_id: teachId || '',
                    description: desc,
                };
                const res = selectedDoubtFile && api.apiPostMultipart
                    ? await api.apiPostMultipart('Home/doubts_class_ask', payload, selectedDoubtFile)
                    : await post('Home/doubts_class_ask', payload);
                if (res && (res.status === 'true' || res.status === true)) {
                    if (descEl) descEl.value = '';
                    selectedDoubtFile = null;
                    await loadDoubtsData(true);
                } else {
                    showToast((res && res.msg) || 'Could not submit doubt.', 'err');
                }
            } finally {
                doubtSending = false;
                syncChatbotUi();
            }
        }

        function openDoubtChatbot() {
            if (!state.session) return;
            state.doubtChatOpen = true;
            syncChatbotUi();
            loadDoubtsData(false);
        }

        async function loadCourseProgressData() {
            if (!state.online || !state.session) return;
            state.loadingView = true;
            render();
            const sd = state.session.studentData;
            const res = await post('Home/get_course_progress', {
                student_id: sd.studentId,
                batch_id: state.activeBatchId,
                token: state.session.token,
            });
            state.loadingView = false;
            state.courseProgress = (res && (res.status === 'true' || res.status === true)) ? res : null;
            render();
        }

        async function loadAcademicData() {
            if (!state.online || !state.session) return;
            const now = new Date();
            if (!state.acadMonth) state.acadMonth = String(now.getMonth() + 1).padStart(2, '0');
            if (!state.acadYear) state.acadYear = String(now.getFullYear());
            state.loadingView = true;
            render();
            const sd = state.session.studentData;
            const res = await post('Home/getAcademicRecord', {
                student_id: sd.studentId,
                batch_id: state.activeBatchId,
                month: state.acadMonth,
                year: state.acadYear,
            });
            state.loadingView = false;
            state.academicRecord = (res && res.academicRecord) ? res.academicRecord : null;
            render();
        }

        async function loadCertificatesData() {
            if (!state.online || !state.session) return;
            state.loadingView = true;
            render();
            const sd = state.session.studentData;
            const res = await post('Home/certificate', { student_id: sd.studentId });
            state.loadingView = false;
            state.certificatesList = (res && Array.isArray(res.data)) ? res.data : [];
            render();
        }

        // ── RENDERERS ────────────────────────────────────────────────────────
        function renderTests() {
            const tab = state.testTab || 'practice';
            const tabsHtml = `
            <div class="tabs-bar">
                <button type="button" class="tab-pill ${tab === 'practice' ? 'active' : ''}" data-test-tab="practice">Practice Papers</button>
                <button type="button" class="tab-pill ${tab === 'mock_test' ? 'active' : ''}" data-test-tab="mock_test">Mock Papers</button>
                <button type="button" class="tab-pill ${tab === 'results' ? 'active' : ''}" data-test-tab="results">My Results &amp; Answer Sheets</button>
            </div>`;
            if (state.loadingView) return `<div class="sec-head"><h2>Tests &amp; Exams</h2></div>${tabsHtml}<div class="empty-box">Loading...</div>`;

            if (tab === 'results') {
                const r = state.allTestResults || { mcq: [], practice: [], mock: [] };
                const mcqCards = (r.mcq || []).map((x) => `
                    <div class="mat-card">
                        <div>
                            <div class="mat-title">${esc(x.title || 'Test')} <span class="badge-pill badge-blue">${esc((x.examType || 'test').toUpperCase())}</span></div>
                            <div class="mat-meta">Score: <strong>${esc(x.score)}/${esc(x.max_score)} (${esc(x.percentage)}%)</strong> • Correct: ${esc(x.correct_count)} • Wrong: ${esc(x.incorrect_count)}${x.submitted_at ? ' • ' + esc(x.submitted_at) : ''}</div>
                        </div>
                        <div class="card-actions">
                            <button type="button" class="btn-open" data-mcq-res="${esc(x.attempt_id)}" data-mcq-tid="${esc(x.test_id)}" data-mcq-title="${esc(x.title)}">Answer Sheet &amp; Rank</button>
                        </div>
                    </div>`).join('');
                const legCards = []
                    .concat((r.practice || []).map((x) => ({ ...x, _kind: 'practice' })))
                    .concat((r.mock || []).map((x) => ({ ...x, _kind: 'mock' })))
                    .map((x) => `
                    <div class="mat-card">
                        <div>
                            <div class="mat-title">${esc(x.paperName || 'Paper')} <span class="badge-pill badge-amber">${esc(x._kind.toUpperCase())}</span></div>
                            <div class="mat-meta">Percentage: <strong>${esc(x.percentage)}%</strong> • Attempted: ${esc(x.attemptedQuestion)}/${esc(x.totalQuestion)}${x.date ? ' • ' + esc(x.date) : ''}</div>
                        </div>
                        <div class="card-actions">
                            <button type="button" class="btn-open" data-leg-res="${esc(x.resultId)}" data-leg-pid="${esc(x.paperId)}" data-leg-type="${esc(x._kind)}" data-leg-title="${esc(x.paperName)}">Answer Sheet</button>
                        </div>
                    </div>`).join('');
                return `<div class="sec-head"><h2>Tests &amp; Exams</h2></div>${tabsHtml}${mcqCards}${legCards}`
                    + (!mcqCards && !legCards ? '<div class="empty-box">No test attempts recorded yet.</div>' : '');
            }

            const td = state.testsData || { mcq: [], legacy: [], folders: [] };
            const curFolder = state.testFolderId || null;
            const folderCrumb = curFolder
                ? `<div class="filter-row"><button type="button" class="tab-pill" id="btnTestFolderUp">&larr; Back Folder</button></div>`
                : '';
            const childFolders = (td.folders || []).filter((f) => {
                const pid = f.parent_id ? Number(f.parent_id) : null;
                return (curFolder === null && !pid) || (curFolder !== null && pid === Number(curFolder));
            });
            const folderHtml = childFolders.length ? `
                <div class="two-grid" style="margin-bottom:16px;">
                    ${childFolders.map((f) => `
                        <div class="nav-card" data-test-folder="${esc(f.id)}">
                            <div class="nav-card-ico">&#128193;</div>
                            <div class="nav-card-title">${esc(f.name || 'Folder')}</div>
                        </div>`).join('')}
                </div>` : '';

            const mcqHtml = (td.mcq || []).map((t) => {
                const submitted = t.attempt_status === 'SUBMITTED';
                const inProg = t.attempt_status === 'IN_PROGRESS';
                const mins = Math.round((Number(t.duration_seconds || 0)) / 60);
                return `
                <div class="mat-card">
                    <div>
                        <div class="mat-title">${esc(t.title || 'MCQ Test')} ${submitted ? `<span class="badge-pill badge-green">Submitted · ${esc(t.score_pct || 0)}%</span>` : (inProg ? '<span class="badge-pill badge-amber">In Progress</span>' : '')}</div>
                        <div class="mat-meta">${esc(t.question_count || 0)} Questions • ${mins} mins${t.topic_name ? ' • ' + esc(t.topic_name) : ''}${t.scheduled_date ? ' • ' + esc(t.scheduled_date) : ''}</div>
                    </div>
                    <div class="card-actions">
                        ${submitted && t.attempt_id
                            ? `<button type="button" class="btn-open" data-mcq-res="${esc(t.attempt_id)}" data-mcq-tid="${esc(t.id)}" data-mcq-title="${esc(t.title)}">Result &amp; Answer Sheet</button>`
                            : `<button type="button" class="btn-open" data-start-mcq="${esc(t.id)}">${inProg ? 'Resume Test' : 'Start Test'}</button>`}
                    </div>
                </div>`;
            }).join('');

            const legacyFiltered = (td.legacy || []).filter((p) => {
                const fid = p.folder_id ? Number(p.folder_id) : 0;
                return curFolder === null ? (!fid) : (fid === Number(curFolder));
            });
            const legHtml = legacyFiltered.map((p) => `
                <div class="mat-card">
                    <div>
                        <div class="mat-title">${esc(p.name || 'Paper')} ${p.hasAttempt === '1' ? `<span class="badge-pill badge-green">Last: ${esc(p.latestPercentage || 0)}%</span>` : ''}</div>
                        <div class="mat-meta">${esc(p.totalQuestion || 0)} Questions • ${esc(p.timeDuration || 0)} mins • Marks: ${esc(p.Total || '-')}</div>
                    </div>
                    <div class="card-actions">
                        ${p.canAttempt === '1' ? `<button type="button" class="btn-open" data-start-leg="${esc(p.id)}">${p.hasAttempt === '1' ? 'Re-Attempt' : 'Start Paper'}</button>` : '<span class="badge-pill badge-amber">Max attempts reached</span>'}
                    </div>
                </div>`).join('');

            const hasAny = childFolders.length || mcqHtml || legHtml;
            return `<div class="sec-head"><h2>Tests &amp; Exams</h2></div>${tabsHtml}${folderCrumb}${folderHtml}${mcqHtml}${legHtml}`
                + (!hasAny ? '<div class="empty-box">No tests published for this course yet.</div>' : '');
        }

        function extractQuestionOpts(ex, q) {
            let opts = {};
            if (ex.mode === 'mcqv2') {
                opts = { A: q.option_a, B: q.option_b, C: q.option_c, D: q.option_d };
            } else {
                try {
                    const parsed = typeof q.options === 'string' ? JSON.parse(q.options) : q.options;
                    if (Array.isArray(parsed)) ['A', 'B', 'C', 'D'].forEach((k, idx) => { if (parsed[idx] != null) opts[k] = parsed[idx]; });
                    else if (parsed && typeof parsed === 'object') opts = parsed;
                } catch (_) {}
            }
            return opts;
        }

        function renderCatModal(ex, secs) {
            if (!ex.catModal) return '';
            if (ex.catModal === 'instructions') {
                return `
                <div class="cat-modal-bg">
                    <div class="cat-modal">
                        <div class="cat-modal-head">
                            <span>Instructions &amp; Palette Guide</span>
                            <button type="button" class="cat-top-btn" id="btnCatCancelModal">&times; Close</button>
                        </div>
                        <div class="cat-modal-body" style="font-size:13.5px;line-height:1.6;">
                            ${ex.instructions ? `<div class="panel-box" style="margin-bottom:14px;">${ex.instructions}</div>` : ''}
                            <h4 style="margin:0 0 8px;">Question Palette Legend</h4>
                            <ul style="margin:0 0 14px;padding-left:18px;">
                                <li><strong style="color:#16a34a;">Green</strong>: You have answered the question.</li>
                                <li><strong style="color:#dc2626;">Red</strong>: You have visited the question without answering it.</li>
                                <li><strong>Grey / White</strong>: You have not visited the question yet.</li>
                                <li><strong style="color:#7c3aed;">Purple Circle</strong>: Marked for Review without answering (<strong>NOT</strong> evaluated).</li>
                                <li><strong style="color:#7c3aed;">Purple Circle + Green Dot</strong>: Answered &amp; Marked for Review (<strong>WILL</strong> be considered for evaluation).</li>
                            </ul>
                            <h4 style="margin:0 0 8px;">Proctoring Rules</h4>
                            <ul style="margin:0;padding-left:18px;">
                                <li>The exam runs in locked fullscreen with screenshot protection active.</li>
                                <li>Do not press Alt+Tab, Escape, or switch windows. After 3 proctoring warnings, the test auto-submits automatically.</li>
                            </ul>
                        </div>
                        <div class="cat-modal-foot">
                            <button type="button" class="cat-btn cat-btn-primary" id="btnCatCancelModalFoot">Back to Exam</button>
                        </div>
                    </div>
                </div>`;
            }
            if (ex.catModal === 'paper') {
                const sec = secs[ex.activeSectionIdx] || secs[0] || { name: 'Questions', indices: ex.questions.map((_, i) => i) };
                return `
                <div class="cat-modal-bg">
                    <div class="cat-modal" style="width:860px;">
                        <div class="cat-modal-head">
                            <span>Question Paper &mdash; ${esc(sec.name)}</span>
                            <button type="button" class="cat-top-btn" id="btnCatCancelModal">&times; Close</button>
                        </div>
                        <div class="cat-modal-body">
                            ${sec.indices.map((qIdx) => {
                                const item = ex.questions[qIdx];
                                const opts = extractQuestionOpts(ex, item);
                                const qTxt = item.question_text || item.question || '';
                                return `
                                <div style="padding:12px 0;border-bottom:1px solid #e2e8f0;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
                                        <strong>Q.${qIdx + 1}</strong>
                                        <button type="button" class="cat-btn" data-paper-jump="${qIdx}" style="padding:3px 10px;font-size:11.5px;">Go to Q.${qIdx + 1}</button>
                                    </div>
                                    <div style="font-size:14px;line-height:1.5;margin-bottom:8px;">${qTxt}</div>
                                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:4px 14px;font-size:13px;color:#475569;">
                                        ${Object.keys(opts).filter((k) => opts[k] != null && String(opts[k]).trim() !== '').map((k) => `<div><strong>(${esc(k)})</strong> ${String(opts[k])}</div>`).join('')}
                                    </div>
                                </div>`;
                            }).join('')}
                        </div>
                        <div class="cat-modal-foot">
                            <button type="button" class="cat-btn cat-btn-primary" id="btnCatCancelModalFoot">Back to Exam</button>
                        </div>
                    </div>
                </div>`;
            }
            if (ex.catModal === 'submit') {
                const rows = secs.map((s) => ({ name: s.name, c: computeCatCounts(ex, s.indices) }));
                const tot = computeCatCounts(ex, ex.questions.map((_, i) => i));
                return `
                <div class="cat-modal-bg">
                    <div class="cat-modal" style="width:760px;">
                        <div class="cat-modal-head">
                            <span>Exam Summary &mdash; Confirm Submission</span>
                            <button type="button" class="cat-top-btn" id="btnCatCancelModal">&times; Close</button>
                        </div>
                        <div class="cat-modal-body">
                            <p style="margin:0 0 12px;font-size:13.5px;font-weight:700;">Review your section-wise question counts before final submission. You cannot re-enter once submitted.</p>
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Section Name</th>
                                        <th>No. of Qs</th>
                                        <th>Answered</th>
                                        <th>Not Answered</th>
                                        <th>Marked Review</th>
                                        <th>Ans &amp; Marked</th>
                                        <th>Not Visited</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    ${rows.map((r) => `
                                    <tr>
                                        <td><strong>${esc(r.name)}</strong></td>
                                        <td>${r.c.total}</td>
                                        <td style="color:#16a34a;font-weight:800;">${r.c.ans}</td>
                                        <td style="color:#dc2626;font-weight:800;">${r.c.na}</td>
                                        <td style="color:#7c3aed;font-weight:800;">${r.c.rev}</td>
                                        <td style="color:#7c3aed;font-weight:800;">${r.c.ansrev}</td>
                                        <td>${r.c.nv}</td>
                                    </tr>`).join('')}
                                    <tr style="background:#f1f5f9;font-weight:800;">
                                        <td>Total</td>
                                        <td>${tot.total}</td>
                                        <td style="color:#16a34a;">${tot.ans}</td>
                                        <td style="color:#dc2626;">${tot.na}</td>
                                        <td style="color:#7c3aed;">${tot.rev}</td>
                                        <td style="color:#7c3aed;">${tot.ansrev}</td>
                                        <td>${tot.nv}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="cat-modal-foot">
                            <button type="button" class="cat-btn" id="btnCatCancelModalFoot">No, Return to Exam</button>
                            <button type="button" class="cat-btn cat-btn-primary" id="btnCatConfirmSubmit">Yes, Final Submit</button>
                        </div>
                    </div>
                </div>`;
            }
            return '';
        }

        function renderExamRunner() {
            const ex = state.activeExam;
            if (!ex) return '<div class="empty-box">No active exam.</div>';
            const qs = ex.questions || [];
            const q = qs[ex.currentIdx];
            if (!q) return '<div class="empty-box">No questions in this exam.</div>';

            if (!ex.visited) ex.visited = {};
            const qid = String(q.id);
            ex.visited[qid] = true;

            const secs = buildCatSections(ex);
            let secIdx = Number(ex.activeSectionIdx || 0);
            if (secIdx < 0 || secIdx >= secs.length) secIdx = 0;
            const activeSec = secs[secIdx] || { name: 'Questions', indices: qs.map((_, i) => i) };

            const opts = extractQuestionOpts(ex, q);
            const curAns = ex.mode === 'mcqv2' ? (ex.answers[qid] && ex.answers[qid].selected_key) : ex.answers[qid];
            const isBm = ex.mode === 'mcqv2' && ex.answers[qid] && ex.answers[qid].is_bookmarked;
            const qHtml = q.question_text || q.question || '';
            const imgUrl = q.image_url || '';
            const wmTxt = getWatermarkText ? getWatermarkText() : '';

            const posMarks = Number(q.marks != null ? q.marks : 1);
            const negMarks = Number(q.negative_marks != null ? q.negative_marks : (ex.negMarksDefault || 0));

            const sd = (state.session && state.session.studentData) || {};
            const stuName = sd.studentName || sd.name || 'Candidate';
            const stuInit = String(stuName).trim().slice(0, 1).toUpperCase() || 'S';

            const secCounts = computeCatCounts(ex, activeSec.indices);
            const lowTime = Number(ex.secsLeft || 0) <= 300;
            const vioCount = Number(ex.violations || 0);

            return `
            ${wmTxt ? `<div class="exam-wm-overlay">${esc(wmTxt)} &nbsp;&bull;&nbsp; PROCTORED EXAM &nbsp;&bull;&nbsp; ${esc(wmTxt)}</div>` : ''}
            <header class="cat-header">
                <div class="cat-header-left">
                    <span class="cat-brand-tag">CBT PROCTOR</span>
                    <span class="cat-title">${esc(ex.title)}</span>
                </div>
                <div class="cat-header-right">
                    <div class="cat-proctor-pill" title="Fullscreen Lock &amp; Screenshot Protection Active">
                        <span class="cat-proctor-dot ${vioCount > 0 ? 'warn' : ''}"></span>
                        <span>Proctored &bull; Warnings: <strong id="examViolationCount">${vioCount}</strong>/3</span>
                    </div>
                    <button type="button" class="cat-top-btn" id="btnCatPaper">&#128196; Question Paper</button>
                    <button type="button" class="cat-top-btn" id="btnCatInst">&#9432; Instructions</button>
                </div>
            </header>

            <div class="cat-body">
                <div class="cat-main">
                    <div class="cat-sec-strip">
                        <div class="cat-sec-tabs">
                            <span class="cat-sec-label">Sections:</span>
                            ${secs.map((s, sIdx) => {
                                const sc = computeCatCounts(ex, s.indices);
                                return `
                                <button type="button" class="cat-sec-tab ${sIdx === secIdx ? 'active' : ''}" data-cat-sec="${sIdx}">
                                    <span>${esc(s.name)}</span>
                                    <span class="sec-cnt">${sc.ans + sc.ansrev}/${sc.total}</span>
                                </button>`;
                            }).join('')}
                        </div>
                        <div id="catTimerBox" class="cat-timer-box ${lowTime ? 'low' : ''}">
                            Time Left: <span id="examTimerDisplay">${formatClock(ex.secsLeft)}</span>
                        </div>
                    </div>

                    <div class="cat-qbar">
                        <div class="cat-qbar-num">Question No. ${ex.currentIdx + 1} <span style="font-size:12px;font-weight:600;color:#64748b;">of ${qs.length}</span></div>
                        <div class="cat-qbar-right">
                            <span class="cat-mark-pos">+${esc(posMarks)} Mark${posMarks === 1 ? '' : 's'}</span>
                            <span class="cat-mark-neg">-${esc(negMarks)} Negative</span>
                            ${ex.mode === 'mcqv2' ? `<button type="button" class="cat-bm-btn ${isBm ? 'active' : ''}" id="btnExamBookmark">${isBm ? '&#9733; Bookmarked' : '&#9734; Bookmark'}</button>` : ''}
                        </div>
                    </div>

                    <div class="cat-q-scroll">
                        <div class="cat-q-text">${qHtml}</div>
                        ${imgUrl ? `<img src="${esc(imgUrl)}" class="cat-q-img" />` : ''}
                        <div class="cat-opts">
                            ${Object.keys(opts).filter((k) => opts[k] != null && String(opts[k]).trim() !== '').map((k) => `
                                <button type="button" class="cat-opt ${String(curAns) === String(k) ? 'selected' : ''}" data-q-opt="${esc(k)}">
                                    <span class="cat-radio"></span>
                                    <div class="cat-opt-body"><span class="cat-opt-key">${esc(k)}.</span>${String(opts[k])}</div>
                                </button>`).join('')}
                        </div>
                    </div>

                    <div class="cat-footer">
                        <div class="cat-foot-left">
                            <button type="button" class="cat-btn cat-btn-review" id="btnCatMarkReviewNext">Mark for Review &amp; Next</button>
                            <button type="button" class="cat-btn" id="btnCatClear">Clear Response</button>
                            <button type="button" class="cat-btn" id="btnCatPrev" ${ex.currentIdx === 0 ? 'disabled' : ''}>&larr; Previous</button>
                        </div>
                        <button type="button" class="cat-btn cat-btn-primary" id="btnCatSaveNext">Save &amp; Next &rarr;</button>
                    </div>
                </div>

                <button type="button" class="cat-collapse-btn" id="btnCatToggleSide" title="${ex.sideCollapsed ? 'Show Palette' : 'Hide Palette'}">${ex.sideCollapsed ? '&lsaquo;' : '&rsaquo;'}</button>

                <aside class="cat-side ${ex.sideCollapsed ? 'collapsed' : ''}">
                    <div class="cat-cand-box">
                        <div class="cat-cand-info">
                            <div class="cat-avatar">${esc(stuInit)}</div>
                            <div>
                                <div class="cat-cand-name">${esc(stuName)}</div>
                                <div class="cat-cand-sub">${sd.enrollmentId ? esc(sd.enrollmentId) : 'Candidate'}</div>
                            </div>
                        </div>
                        <div class="cat-cam-box" title="Proctoring Camera">
                            ${examCamStatus === 'NO_CAM'
                                ? '<span>NO CAM</span>'
                                : `<video id="catProctorCam" autoplay muted playsinline></video><span id="catCamTag" class="cat-cam-tag">${examCamStatus === 'LIVE' ? 'LIVE' : 'CAM'}</span>`}
                        </div>
                    </div>

                    <div class="cat-legend">
                        <div class="cat-leg-item"><span class="cat-sym s-ans">${secCounts.ans}</span><span>Answered</span></div>
                        <div class="cat-leg-item"><span class="cat-sym s-na">${secCounts.na}</span><span>Not Answered</span></div>
                        <div class="cat-leg-item"><span class="cat-sym s-nv">${secCounts.nv}</span><span>Not Visited</span></div>
                        <div class="cat-leg-item"><span class="cat-sym s-rev">${secCounts.rev}</span><span>Marked Review</span></div>
                        <div class="cat-leg-item cat-leg-full"><span class="cat-sym s-ansrev">${secCounts.ansrev}</span><span>Answered &amp; Marked for Review (Evaluated)</span></div>
                    </div>

                    <div class="cat-pal-head">
                        <span>${esc(activeSec.name)}</span>
                        <span>Choose a Question</span>
                    </div>

                    <div class="cat-pal-scroll">
                        <div class="cat-pal-grid">
                            ${activeSec.indices.map((qIdx) => {
                                const item = ex.questions[qIdx];
                                const st = getCatQState(ex, item);
                                const isCur = qIdx === ex.currentIdx;
                                return `<button type="button" class="cat-pal-btn ${st} ${isCur ? 'cur' : ''}" data-q-jump="${qIdx}">${qIdx + 1}</button>`;
                            }).join('')}
                        </div>
                    </div>

                    <div class="cat-side-foot">
                        <button type="button" class="cat-submit-btn" id="btnCatOpenSubmit">Submit Exam</button>
                    </div>
                </aside>
            </div>
            ${renderCatModal(ex, secs)}`;
        }

        function renderAnswerSheet() {
            if (state.loadingView) return '<div class="sec-head"><h2>Result &amp; Answer Sheet</h2></div><div class="empty-box">Loading answer sheet...</div>';
            const d = state.answerSheetData;
            if (!d || d.error) return `<div class="sec-head"><h2>Answer Sheet</h2></div><div class="empty-box">${esc((d && d.error) || 'Result unavailable.')}</div>`;
            return `
            <div class="sec-head"><h2>${esc(d.title)} — Answer Sheet</h2></div>
            <div class="stat-grid">
                <div class="stat-card"><div class="stat-val">${esc(d.score)} / ${esc(d.maxScore)}</div><div class="stat-lbl">Score</div></div>
                <div class="stat-card"><div class="stat-val">${esc(d.percentage)}%</div><div class="stat-lbl">Percentage</div></div>
                <div class="stat-card"><div class="stat-val" style="color:#059669;">${esc(d.correct)}</div><div class="stat-lbl">Correct</div></div>
                <div class="stat-card"><div class="stat-val" style="color:#dc2626;">${esc(d.wrong)}</div><div class="stat-lbl">Wrong</div></div>
                ${d.myRank ? `<div class="stat-card"><div class="stat-val">#${esc(d.myRank)}</div><div class="stat-lbl">Your Rank</div></div>` : ''}
            </div>
            ${(d.leaders && d.leaders.length) ? `
                <div class="panel-box">
                    <div style="font-weight:800;margin-bottom:10px;">Top Performers Leaderboard</div>
                    <table class="data-table">
                        <thead><tr><th>Rank</th><th>Student</th><th>Score</th><th>%</th></tr></thead>
                        <tbody>${d.leaders.map((l) => `<tr><td>#${esc(l.rank)}</td><td>${esc(l.name)}${l.is_you ? ' <strong>(You)</strong>' : ''}</td><td>${esc(l.score)}</td><td>${esc(l.percentage)}%</td></tr>`).join('')}</tbody>
                    </table>
                </div>` : ''}
            ${(d.questions || []).map((q, idx) => {
                const opts = q.options || {};
                const keys = Object.keys(opts);
                return `
                <div class="panel-box">
                    <div style="display:flex;justify-content:space-between;gap:8px;margin-bottom:8px;">
                        <strong>Q${idx + 1}.</strong>
                        <span class="badge-pill ${q.is_correct ? 'badge-green' : (q.selected_key ? 'badge-red' : 'badge-amber')}">${q.is_correct ? 'Correct' : (q.selected_key ? 'Wrong' : 'Unanswered')}</span>
                    </div>
                    <div style="margin-bottom:10px;font-weight:600;">${q.question || ''}</div>
                    ${q.image_url ? `<img src="${esc(q.image_url)}" style="max-width:100%;max-height:220px;border-radius:8px;margin-bottom:10px;" />` : ''}
                    ${keys.map((k) => {
                        const isCor = String(q.correct_key) === String(k);
                        const isSel = String(q.selected_key) === String(k);
                        const cls = 'q-opt ' + (isCor ? 'correct' : (isSel ? 'wrong' : ''));
                        return `<div class="${cls}" style="cursor:default;"><span class="q-key">${esc(k)}</span><div style="flex:1;">${String(opts[k] || '')}</div>${isCor ? '<span class="badge-pill badge-green">Correct</span>' : (isSel ? '<span class="badge-pill badge-red">Your Answer</span>' : '')}</div>`;
                    }).join('')}
                </div>`;
            }).join('')}`;
        }

        function syncChatbotUi() {
            const host = document.getElementById('doubtChatbotHost');
            if (!host) return;

            if (!chatbotBoundObserver) {
                chatbotBoundObserver = true;
                ['playerBackdrop', 'pdfBackdrop', 'liveBackdrop'].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el && typeof MutationObserver !== 'undefined') {
                        new MutationObserver(() => syncChatbotUi()).observe(el, { attributes: true, attributeFilter: ['class'] });
                    }
                });
            }

            const modalOpen = ['playerBackdrop', 'pdfBackdrop', 'liveBackdrop'].some((id) => {
                const el = document.getElementById(id);
                return el && el.classList.contains('open');
            });
            if (!state.session || !state.session.studentData || state.view === 'exam_runner' || modalOpen) {
                host.innerHTML = '';
                return;
            }

            const pendingCount = (state.doubtsList || []).filter((d) => Number(d.status) === 0).length;
            if (!state.doubtChatOpen) {
                host.innerHTML = `
                <button type="button" class="doubt-fab" id="doubtFabBtn" title="Ask a Doubt">
                    <span>&#128172;</span>
                    <span>Ask Doubt</span>
                    ${pendingCount ? `<span class="doubt-fab-badge">${pendingCount}</span>` : ''}
                </button>`;
                const fab = document.getElementById('doubtFabBtn');
                if (fab) fab.onclick = () => openDoubtChatbot();
                return;
            }

            const pickedBid = getSelectedDoubtBatchId();
            const curBatch = (state.batches || []).find((b) => String(b.id) === String(pickedBid));
            const batchLabel = curBatch ? curBatch.name : 'General (All Courses)';
            const subs = state.doubtSubjects || [];
            const meta = state.doubtMeta || { chapters: [] };
            const list = (state.doubtsList || []).slice().reverse();

            const prevDraft = (document.getElementById('doubtChatInput') || {}).value || '';
            host.innerHTML = `
            <div class="doubt-widget">
                <div class="doubt-head">
                    <div>
                        <div class="doubt-head-title">&#128172; Ask Doubt Assistant</div>
                        <div class="doubt-head-sub">${esc(batchLabel)}</div>
                    </div>
                    <div class="doubt-head-btns">
                        <button type="button" class="doubt-icon-btn" id="doubtChatRefresh" title="Refresh replies">&#8635;</button>
                        <button type="button" class="doubt-icon-btn" id="doubtChatClose" title="Minimize">&times;</button>
                    </div>
                </div>
                <div class="doubt-thread" id="doubtChatThread">
                    ${list.length ? list.map((d) => {
                        const attUrl = d.attachmentUrl || '';
                        const attType = String(d.attachmentType || '').toLowerCase();
                        const attHtml = attUrl
                            ? (attType === 'pdf' || /\.pdf(\?|$)/i.test(attUrl)
                                ? `<button type="button" class="doubt-att-pdf" data-doubt-pdf="${esc(attUrl)}">&#128196; Open Attached PDF</button>`
                                : `<img class="doubt-att-img" src="${esc(attUrl)}" data-doubt-img="${esc(attUrl)}" alt="Attachment" />`)
                            : '';
                        const hdrParts = [d.batchName && d.batchName !== 'General' ? d.batchName : '', d.subjectName || '', d.chapterName || ''].filter(Boolean);
                        return `
                            <div class="doubt-msg-stu">
                                <div class="doubt-msg-meta">
                                    <span>${esc(hdrParts.length ? hdrParts.join(' · ') : 'General Doubt')}</span>
                                    <span>${Number(d.status) === 1 ? 'Resolved ✓' : 'Pending'}</span>
                                </div>
                                ${d.usersDescription ? `<div>${esc(d.usersDescription)}</div>` : ''}
                                ${attHtml}
                            </div>
                            ${d.teacherDescription ? `
                            <div class="doubt-msg-tch">
                                <div class="doubt-msg-meta" style="color:#047857;">
                                    <strong>${esc(d.teacherName || 'Faculty')}</strong>
                                    <span>${d.appointmentDate ? esc(d.appointmentDate) : 'Reply'}</span>
                                </div>
                                <div>${esc(d.teacherDescription)}</div>
                            </div>` : ''}`;
                    }).join('') : '<div class="empty-box" style="padding:20px;font-size:13px;">Hi! Type your doubt or attach a screenshot / PDF (up to 100 MB). Batch, subject &amp; topic are all optional.</div>'}
                </div>
                <div class="doubt-composer">
                    <div class="doubt-picks">
                        <select id="doubtChatBatchSel" class="doubt-pick-full" title="Batch (Optional)">
                            <option value="">Batch (Optional — All / General)</option>
                            ${(state.batches || []).map((b) => `<option value="${esc(b.id)}" ${String(pickedBid) === String(b.id) ? 'selected' : ''}>${esc(b.name || ('Batch #' + b.id))}</option>`).join('')}
                        </select>
                        <select id="doubtChatSubSel" title="Subject (Optional)" ${!pickedBid ? 'disabled' : ''}>
                            <option value="">Subject (Optional)</option>
                            ${subs.map((s) => `<option value="${esc(s.subjectId)}" ${String(state.selectedDoubtSubjectId) === String(s.subjectId) ? 'selected' : ''}>${esc(s.subjectName || ('Subject #' + s.subjectId))}</option>`).join('')}
                        </select>
                        <select id="doubtChatChapSel" title="Chapter / Topic (Optional)" ${!(meta.chapters || []).length ? 'disabled' : ''}>
                            <option value="">Topic (Optional)</option>
                            ${(meta.chapters || []).map((c) => `<option value="${esc(c.id)}" ${String(state.selectedDoubtChapterId) === String(c.id) ? 'selected' : ''}>${esc(c.chapter_name)}</option>`).join('')}
                        </select>
                    </div>
                    ${selectedDoubtFile ? `
                    <div class="doubt-file-chip">
                        <span>${selectedDoubtFile.type === 'pdf' ? '&#128196;' : '&#128444;'} ${esc(selectedDoubtFile.name)} (${esc(fmtBytes(selectedDoubtFile.compSize))}${selectedDoubtFile.type === 'image' ? ' · compressed' : ''})</span>
                        <button type="button" id="doubtChatClearFile" title="Remove attachment">&times;</button>
                    </div>` : ''}
                    <input type="file" id="doubtChatFileInp" accept="image/*,.pdf,application/pdf" style="display:none;" />
                    <div class="doubt-send-row">
                        <button type="button" class="doubt-attach-btn" id="doubtChatAttachBtn" title="Attach Image / Screenshot / PDF (max 100 MB)" ${doubtSending || doubtCompressing ? 'disabled' : ''}>&#128206;</button>
                        <textarea id="doubtChatInput" placeholder="Ask your doubt or paste screenshot...">${esc(prevDraft)}</textarea>
                        <button type="button" class="btn-open" id="doubtChatSendBtn" style="height:42px;flex-shrink:0;" ${doubtSending || doubtCompressing ? 'disabled' : ''}>${doubtCompressing ? 'Comp...' : (doubtSending ? '...' : 'Send')}</button>
                    </div>
                </div>
            </div>`;

            const thread = document.getElementById('doubtChatThread');
            if (thread) thread.scrollTop = thread.scrollHeight;
            const cBtn = document.getElementById('doubtChatClose');
            if (cBtn) cBtn.onclick = () => { state.doubtChatOpen = false; syncChatbotUi(); };
            const rBtn = document.getElementById('doubtChatRefresh');
            if (rBtn) rBtn.onclick = () => loadDoubtsData(false);
            const bSel = document.getElementById('doubtChatBatchSel');
            if (bSel) bSel.onchange = (e) => selectDoubtBatch(e.target.value);
            const sSel = document.getElementById('doubtChatSubSel');
            if (sSel) sSel.onchange = (e) => selectDoubtSubject(e.target.value);
            const chSel = document.getElementById('doubtChatChapSel');
            if (chSel) chSel.onchange = (e) => { state.selectedDoubtChapterId = String(e.target.value || ''); };
            const attBtn = document.getElementById('doubtChatAttachBtn');
            const fInp = document.getElementById('doubtChatFileInp');
            if (attBtn && fInp) attBtn.onclick = () => fInp.click();
            if (fInp) fInp.onchange = (e) => { if (e.target.files && e.target.files[0]) attachDoubtFile(e.target.files[0]); fInp.value = ''; };
            const clrFile = document.getElementById('doubtChatClearFile');
            if (clrFile) clrFile.onclick = () => { selectedDoubtFile = null; syncChatbotUi(); };
            document.querySelectorAll('[data-doubt-img]').forEach((el) => {
                el.onclick = () => openDoubtImagePreview(el.getAttribute('data-doubt-img'));
            });
            document.querySelectorAll('[data-doubt-pdf]').forEach((el) => {
                el.onclick = () => {
                    const url = el.getAttribute('data-doubt-pdf');
                    openPdfModal({ id: 'doubt_pdf_' + Date.now(), title: 'Doubt Attachment PDF', subjectName: 'Doubt', url, type: 'doubt_pdf' });
                };
            });
            const sendBtn = document.getElementById('doubtChatSendBtn');
            if (sendBtn) sendBtn.onclick = submitDoubtForm;
            const inp = document.getElementById('doubtChatInput');
            if (inp) {
                inp.onkeydown = (e) => {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        submitDoubtForm();
                    }
                };
                inp.onpaste = (e) => {
                    const items = (e.clipboardData && e.clipboardData.items) || [];
                    for (const it of items) {
                        if (it.type && it.type.startsWith('image/')) {
                            const f = it.getAsFile();
                            if (f) { e.preventDefault(); attachDoubtFile(f); break; }
                        }
                    }
                };
            }
        }

        function renderProgress() {
            if (state.loadingView) return '<div class="sec-head"><h2>Course Progress</h2></div><div class="empty-box">Calculating course progress...</div>';
            const cp = state.courseProgress;
            if (!cp || !cp.progress) return '<div class="sec-head"><h2>Course Progress</h2></div><div class="empty-box">Progress tracking data unavailable for this batch.</div>';
            const p = cp.progress;
            const overall = Number(p.overall_pct || p.overall_progress_pct || 0).toFixed(1);
            const vidPct = Number(p.video_pct || 0).toFixed(1);
            const mockPct = Number(p.mock_pct || 0).toFixed(1);
            const attPct = Number(p.attendance_pct || 0).toFixed(1);
            const lb = cp.completion_leaderboard || [];
            return `
            <div class="sec-head"><h2>Course Progress</h2></div>
            <div class="stat-grid">
                <div class="stat-card"><div class="stat-val">${esc(overall)}%</div><div class="stat-lbl">Overall Progress</div><div class="prog-track"><div class="prog-fill" style="width:${Math.min(100, overall)}%;"></div></div></div>
                <div class="stat-card"><div class="stat-val">${esc(vidPct)}%</div><div class="stat-lbl">Video Lectures Watched</div><div class="prog-track"><div class="prog-fill" style="width:${Math.min(100, vidPct)}%;"></div></div></div>
                <div class="stat-card"><div class="stat-val">${esc(mockPct)}%</div><div class="stat-lbl">Mock Test Score / Avg</div><div class="prog-track"><div class="prog-fill" style="width:${Math.min(100, mockPct)}%;"></div></div></div>
                <div class="stat-card"><div class="stat-val">${esc(attPct)}%</div><div class="stat-lbl">Attendance</div><div class="prog-track"><div class="prog-fill" style="width:${Math.min(100, attPct)}%;"></div></div></div>
            </div>
            <div class="panel-box" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <div style="font-weight:800;font-size:15px;">Certificate Eligibility</div>
                    <div class="mat-meta">${cp.certificate_issued ? 'Certificate Issued ✓' : (cp.certificate_criteria_met ? 'Criteria Met — Ready for issuance' : 'Keep watching lectures & completing tests to qualify.')}</div>
                </div>
                ${cp.certificate_download_url ? `<button type="button" class="btn-open" data-cert-url="${esc(cp.certificate_download_url)}" data-cert-title="Course Certificate">Download Certificate PDF</button>` : ''}
            </div>
            ${lb.length ? `
                <div class="panel-box">
                    <div style="font-weight:800;margin-bottom:10px;">Batch Completion Leaderboard</div>
                    <table class="data-table">
                        <thead><tr><th>#</th><th>Student</th><th>Overall %</th></tr></thead>
                        <tbody>${lb.map((r, i) => `<tr><td>${i + 1}</td><td>${esc(r.name || r.student_name || 'Student')}</td><td>${esc(r.overall_pct || r.pct || 0)}%</td></tr>`).join('')}</tbody>
                    </table>
                </div>` : ''}`;
        }

        function renderMonthYearPicker(prefix, mVal, yVal, btnId) {
            const months = ['01','02','03','04','05','06','07','08','09','10','11','12'];
            const yNow = new Date().getFullYear();
            const years = [yNow - 2, yNow - 1, yNow, yNow + 1].map(String);
            return `
            <div class="filter-row">
                <select id="${prefix}MonthSel">${months.map((m) => `<option value="${m}" ${m === mVal ? 'selected' : ''}>Month ${m}</option>`).join('')}</select>
                <select id="${prefix}YearSel">${years.map((y) => `<option value="${y}" ${y === yVal ? 'selected' : ''}>${y}</option>`).join('')}</select>
                <button type="button" class="btn-open" id="${btnId}">Load</button>
            </div>`;
        }

        function renderAcademic() {
            const ar = state.academicRecord;
            return `
            <div class="sec-head"><h2>Academic Record</h2></div>
            ${renderMonthYearPicker('acad', state.acadMonth, state.acadYear, 'btnLoadAcad')}
            ${state.loadingView ? '<div class="empty-box">Loading academic record...</div>' : (ar ? `
                <div class="stat-grid">
                    <div class="stat-card"><div class="stat-val">${esc(ar.practiceResult || 0)} / ${esc(ar.totalPracticeTest || 0)}</div><div class="stat-lbl">Practice Tests Attempted</div></div>
                    <div class="stat-card"><div class="stat-val">${esc(ar.mockResult || 0)} / ${esc(ar.totalMockTest || 0)}</div><div class="stat-lbl">Mock Tests Attempted</div></div>
                </div>` : '<div class="empty-box">No academic records found for selected month.</div>')}`;
        }

        function renderCertificates() {
            if (state.loadingView) return '<div class="sec-head"><h2>Certificates</h2></div><div class="empty-box">Loading certificates...</div>';
            const list = state.certificatesList || [];
            return `
            <div class="sec-head"><h2>My Certificates</h2></div>
            ${list.length ? list.map((c) => `
                <div class="mat-card">
                    <div>
                        <div class="mat-title">${esc(c.batch_name || 'Course')}</div>
                        <div class="mat-meta">${c.assign ? '<span class="badge-pill badge-green">Issued ✓</span>' : '<span class="badge-pill badge-amber">Not Issued Yet</span>'}</div>
                    </div>
                    <div class="card-actions">
                        ${c.assign && c.fileUrl ? `<button type="button" class="btn-open" data-cert-url="${esc(c.fileUrl)}" data-cert-title="${esc((c.batch_name || 'Course') + ' Certificate')}">Open Certificate PDF</button>` : ''}
                    </div>
                </div>`).join('') : '<div class="empty-box">No enrolled courses found for certificates.</div>'}`;
        }

        function bindEvents() {
            document.querySelectorAll('[data-test-tab]').forEach((el) => {
                el.onclick = () => loadTestsData(el.getAttribute('data-test-tab'));
            });
            document.querySelectorAll('[data-test-folder]').forEach((el) => {
                el.onclick = () => { state.testFolderId = el.getAttribute('data-test-folder'); render(); };
            });
            const upBtn = document.getElementById('btnTestFolderUp');
            if (upBtn) upBtn.onclick = () => {
                const folders = (state.testsData && state.testsData.folders) || [];
                const cur = folders.find((f) => String(f.id) === String(state.testFolderId));
                state.testFolderId = cur && cur.parent_id ? String(cur.parent_id) : null;
                render();
            };
            document.querySelectorAll('[data-start-mcq]').forEach((el) => {
                el.onclick = () => {
                    const tid = el.getAttribute('data-start-mcq');
                    const item = (state.testsData && state.testsData.mcq || []).find((x) => String(x.id) === String(tid));
                    if (item) startMcqTest(item);
                };
            });
            document.querySelectorAll('[data-start-leg]').forEach((el) => {
                el.onclick = () => {
                    const pid = el.getAttribute('data-start-leg');
                    const item = (state.testsData && state.testsData.legacy || []).find((x) => String(x.id) === String(pid));
                    if (item) startLegacyTest(item);
                };
            });
            document.querySelectorAll('[data-mcq-res]').forEach((el) => {
                el.onclick = () => viewMcqResult(el.getAttribute('data-mcq-res'), el.getAttribute('data-mcq-tid'), el.getAttribute('data-mcq-title'));
            });
            document.querySelectorAll('[data-leg-res]').forEach((el) => {
                el.onclick = () => viewLegacyAnswerSheet(el.getAttribute('data-leg-type'), el.getAttribute('data-leg-res'), el.getAttribute('data-leg-pid'), el.getAttribute('data-leg-title'));
            });
            const camVid = document.getElementById('catProctorCam');
            if (camVid && examCamStream && camVid.srcObject !== examCamStream) {
                camVid.srcObject = examCamStream;
            }
            document.querySelectorAll('[data-cat-sec]').forEach((el) => {
                el.onclick = () => {
                    const ex = state.activeExam;
                    if (!ex) return;
                    const sIdx = Number(el.getAttribute('data-cat-sec'));
                    const secs = buildCatSections(ex);
                    if (!secs[sIdx]) return;
                    ex.activeSectionIdx = sIdx;
                    ex.currentIdx = secs[sIdx].indices[0] || 0;
                    syncExamSectionToCurrent();
                    render();
                };
            });
            document.querySelectorAll('[data-q-opt]').forEach((el) => {
                el.onclick = () => selectExamOption(el.getAttribute('data-q-opt'));
            });
            document.querySelectorAll('[data-q-jump]').forEach((el) => {
                el.onclick = () => {
                    if (!state.activeExam) return;
                    state.activeExam.currentIdx = Number(el.getAttribute('data-q-jump'));
                    syncExamSectionToCurrent();
                    render();
                };
            });
            document.querySelectorAll('[data-paper-jump]').forEach((el) => {
                el.onclick = () => {
                    if (!state.activeExam) return;
                    state.activeExam.catModal = null;
                    state.activeExam.currentIdx = Number(el.getAttribute('data-paper-jump'));
                    syncExamSectionToCurrent();
                    render();
                };
            });
            const exPrev = document.getElementById('btnCatPrev');
            if (exPrev) exPrev.onclick = () => {
                if (state.activeExam && state.activeExam.currentIdx > 0) {
                    state.activeExam.currentIdx--;
                    syncExamSectionToCurrent();
                    render();
                }
            };
            const exSaveNext = document.getElementById('btnCatSaveNext');
            if (exSaveNext) exSaveNext.onclick = () => {
                const ex = state.activeExam;
                if (!ex || !ex.questions[ex.currentIdx]) return;
                const qid = String(ex.questions[ex.currentIdx].id);
                setReviewFlag(qid, false);
                catMoveNext();
            };
            const exMarkRevNext = document.getElementById('btnCatMarkReviewNext');
            if (exMarkRevNext) exMarkRevNext.onclick = () => {
                const ex = state.activeExam;
                if (!ex || !ex.questions[ex.currentIdx]) return;
                const qid = String(ex.questions[ex.currentIdx].id);
                setReviewFlag(qid, true);
                catMoveNext();
            };
            const exClr = document.getElementById('btnCatClear');
            if (exClr) exClr.onclick = () => selectExamOption('');
            const exBm = document.getElementById('btnExamBookmark');
            if (exBm) exBm.onclick = () => toggleMcqFlag('bookmark');
            const exSideBtn = document.getElementById('btnCatToggleSide');
            if (exSideBtn) exSideBtn.onclick = () => {
                if (!state.activeExam) return;
                state.activeExam.sideCollapsed = !state.activeExam.sideCollapsed;
                render();
            };
            const exPaperBtn = document.getElementById('btnCatPaper');
            if (exPaperBtn) exPaperBtn.onclick = () => { if (state.activeExam) { state.activeExam.catModal = 'paper'; render(); } };
            const exInstBtn = document.getElementById('btnCatInst');
            if (exInstBtn) exInstBtn.onclick = () => { if (state.activeExam) { state.activeExam.catModal = 'instructions'; render(); } };
            const exOpenSub = document.getElementById('btnCatOpenSubmit');
            if (exOpenSub) exOpenSub.onclick = () => { if (state.activeExam) { state.activeExam.catModal = 'submit'; render(); } };
            const exCancelModal = document.getElementById('btnCatCancelModal');
            if (exCancelModal) exCancelModal.onclick = () => { if (state.activeExam) { state.activeExam.catModal = null; render(); } };
            const exCancelModalFoot = document.getElementById('btnCatCancelModalFoot');
            if (exCancelModalFoot) exCancelModalFoot.onclick = () => { if (state.activeExam) { state.activeExam.catModal = null; render(); } };
            const exConfSub = document.getElementById('btnCatConfirmSubmit');
            if (exConfSub) exConfSub.onclick = () => submitActiveExam('MANUAL', true);

            const btnLoadAcad = document.getElementById('btnLoadAcad');
            if (btnLoadAcad) btnLoadAcad.onclick = () => {
                state.acadMonth = (document.getElementById('acadMonthSel') || {}).value || state.acadMonth;
                state.acadYear = (document.getElementById('acadYearSel') || {}).value || state.acadYear;
                loadAcademicData();
            };

            document.querySelectorAll('[data-cert-url]').forEach((el) => {
                el.onclick = () => openPdfModal({
                    id: 'cert_' + state.activeBatchId,
                    title: el.getAttribute('data-cert-title') || 'Certificate',
                    subjectName: 'Certificate',
                    url: el.getAttribute('data-cert-url'),
                    type: 'certificate',
                });
            });
        }

        function onNavigate(view) {
            if (view !== 'exam_runner') clearExamTimer();
            if (view === 'tests') loadTestsData();
            else if (view === 'progress') loadCourseProgressData();
            else if (view === 'academic') loadAcademicData();
            else if (view === 'certificates') loadCertificatesData();
        }

        function renderView(view) {
            if (view === 'tests') return renderTests();
            if (view === 'exam_runner') return renderExamRunner();
            if (view === 'answer_sheet') return renderAnswerSheet();
            if (view === 'progress') return renderProgress();
            if (view === 'academic') return renderAcademic();
            if (view === 'certificates') return renderCertificates();
            return null;
        }

        return { onNavigate, renderView, bindEvents, clearExamTimer, syncChatbotUi, openDoubtChatbot };
    };
})();
