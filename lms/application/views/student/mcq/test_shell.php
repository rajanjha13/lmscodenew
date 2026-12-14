<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo html_escape($title ?? 'Exam'); ?></title>
<link rel="stylesheet" href="<?php echo base_url('assets/css/bootstrap.min.css'); ?>">
<link rel="stylesheet" href="<?php echo base_url('assets/css/toastr.min.css'); ?>">
<link rel="stylesheet" href="<?php echo base_url('assets/css/fontawesome.min.css'); ?>">
<style>
*{box-sizing:border-box;}
body{margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',sans-serif;user-select:none;}
/* ── Header bar ── */
.exam-header{position:fixed;top:0;left:0;right:0;height:56px;background:#1e293b;display:flex;align-items:center;padding:0 16px;z-index:200;gap:12px;}
.exam-header .eh-title{color:#fff;font-weight:700;font-size:.95rem;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.timer-wrap{display:flex;align-items:center;gap:6px;background:#0f172a;border-radius:8px;padding:6px 14px;}
.timer-label{color:#94a3b8;font-size:.7rem;text-transform:uppercase;}
.timer-val{color:#fff;font-size:1.1rem;font-weight:800;font-variant-numeric:tabular-nums;min-width:70px;text-align:center;}
.timer-val.danger{color:#f87171;animation:blink 1s infinite;}
@keyframes blink{0%,100%{opacity:1;}50%{opacity:.4;}}
.btn-submit-exam{background:#ef4444;color:#fff;border:none;border-radius:8px;padding:8px 20px;font-weight:700;cursor:pointer;font-size:.88rem;}
.btn-submit-exam:hover{background:#dc2626;}
/* ── Body layout ── */
.exam-body{margin-top:56px;display:grid;grid-template-columns:1fr 280px;min-height:calc(100vh - 56px);}
@media(max-width:768px){.exam-body{grid-template-columns:1fr;} .exam-sidebar{display:none;position:fixed;bottom:0;left:0;right:0;z-index:150;}}
/* ── Question area ── */
.exam-main{padding:20px;overflow-y:auto;}
.q-card{background:#fff;border-radius:14px;padding:22px;box-shadow:0 4px 18px rgba(0,0,0,.07);}
.q-num-label{font-size:.72rem;text-transform:uppercase;font-weight:700;color:#94a3b8;margin-bottom:6px;}
.q-text{font-size:1rem;font-weight:600;color:#0f172a;line-height:1.6;margin-bottom:18px;}
.q-img{max-width:100%;border-radius:8px;margin-bottom:14px;border:1px solid #e2e8f0;}
.option-btn{display:flex;align-items:center;gap:12px;padding:12px 16px;border:2px solid #e2e8f0;border-radius:10px;background:#fff;width:100%;cursor:pointer;margin-bottom:10px;transition:all .18s;font-size:.92rem;text-align:left;}
.option-btn:hover{border-color:var(--Primary-Color,#4d4a81);background:#f5f3ff;}
.option-btn.selected{border-color:var(--Primary-Color,#4d4a81);background:#ede9fe;font-weight:600;}
.option-btn .opt-circle{width:32px;height:32px;border-radius:50%;border:2px solid #cbd5e1;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;}
.option-btn.selected .opt-circle{background:var(--Primary-Color,#4d4a81);border-color:var(--Primary-Color,#4d4a81);color:#fff;}
/* ── Nav row ── */
.q-nav-row{display:flex;align-items:center;justify-content:space-between;margin-top:18px;flex-wrap:wrap;gap:8px;}
.btn-nav{border:1px solid #e2e8f0;background:#fff;border-radius:8px;padding:8px 16px;font-size:.88rem;font-weight:600;cursor:pointer;transition:all .18s;}
.btn-nav:hover{background:#f8fafc;}
.btn-bookmark{border:none;background:#fef9c3;color:#854d0e;border-radius:8px;padding:8px 14px;font-size:.85rem;font-weight:600;cursor:pointer;}
.btn-bookmark.active{background:#fef08a;}
.btn-review{border:none;background:#e0e7ff;color:#3730a3;border-radius:8px;padding:8px 14px;font-size:.85rem;font-weight:600;cursor:pointer;}
.btn-review.active{background:#c7d2fe;}
/* ── Section tabs ── */
.section-tabs{display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px;}
.sec-tab{padding:6px 14px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;font-size:.78rem;font-weight:600;cursor:pointer;transition:all .18s;}
.sec-tab.active{background:var(--Primary-Color,#4d4a81);color:#fff;border-color:var(--Primary-Color,#4d4a81);}
/* ── Sidebar ── */
.exam-sidebar{background:#fff;border-left:1px solid #e2e8f0;padding:16px;overflow-y:auto;position:sticky;top:56px;max-height:calc(100vh - 56px);}
.sidebar-title{font-size:.72rem;text-transform:uppercase;font-weight:700;color:#64748b;margin-bottom:10px;}
.q-palette{display:grid;grid-template-columns:repeat(5,1fr);gap:6px;}
.q-pill{width:36px;height:36px;border-radius:8px;border:1px solid #e2e8f0;background:#f8fafc;font-size:.78rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:all .15s;color:#475569;}
.q-pill:hover{border-color:var(--Primary-Color,#4d4a81);}
.q-pill.answered{background:var(--Primary-Color,#4d4a81);color:#fff;border-color:var(--Primary-Color,#4d4a81);}
.q-pill.bookmarked{background:#fef9c3;color:#854d0e;border-color:#fde68a;}
.q-pill.review{background:#e0e7ff;color:#3730a3;border-color:#c7d2fe;}
.q-pill.current{outline:2px solid #f59e0b;outline-offset:1px;}
.legend-row{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;}
.legend-item{display:flex;align-items:center;gap:4px;font-size:.68rem;color:#64748b;}
.legend-dot{width:12px;height:12px;border-radius:3px;}
/* ── Mobile palette toggle ── */
.mob-palette-toggle{display:none;position:fixed;bottom:16px;right:16px;z-index:300;background:var(--Primary-Color,#4d4a81);color:#fff;border:none;border-radius:50%;width:48px;height:48px;font-size:1.1rem;cursor:pointer;box-shadow:0 4px 16px rgba(0,0,0,.22);}
@media(max-width:768px){.mob-palette-toggle{display:flex;align-items:center;justify-content:center;} .exam-sidebar{display:none;}}
.mob-sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:149;}
.mob-sidebar-panel{display:none;position:fixed;bottom:0;left:0;right:0;background:#fff;border-radius:18px 18px 0 0;padding:16px;z-index:150;max-height:60vh;overflow-y:auto;}
</style>
<script src="https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/dist/face-api.min.js"></script>
</head>
<body>

<!-- Header -->
<div class="exam-header">
    <div class="eh-title"><?php echo html_escape($test['title']); ?></div>
    <div class="timer-wrap">
        <span class="timer-label">Time</span>
        <span class="timer-val" id="timerDisplay">--:--</span>
    </div>
    <button class="btn-submit-exam" id="submitExamBtn"><i class="fa fa-check-circle mr-1"></i>Submit</button>
</div>

<!-- Body -->
<div class="exam-body">

<!-- Main question area -->
<div class="exam-main" id="examMain">
    <!-- Section tabs -->
    <div class="section-tabs" id="sectionTabs"></div>
    <!-- Question card -->
    <div class="q-card" id="qCard">
        <div style="text-align:center;padding:40px;color:#94a3b8;"><i class="fa fa-spinner fa-spin fa-2x"></i><br>Loading exam...</div>
    </div>
</div>

<!-- Sidebar palette -->
<div class="exam-sidebar" id="examSidebar">
    <div class="sidebar-title">Question Overview</div>
    <div class="legend-row">
        <div class="legend-item"><div class="legend-dot" style="background:var(--Primary-Color,#4d4a81);"></div>Answered</div>
        <div class="legend-item"><div class="legend-dot" style="background:#fef9c3;border:1px solid #fde68a;"></div>Bookmarked</div>
        <div class="legend-item"><div class="legend-dot" style="background:#e0e7ff;border:1px solid #c7d2fe;"></div>Review</div>
        <div class="legend-item"><div class="legend-dot" style="background:#f8fafc;border:1px solid #e2e8f0;"></div>Not visited</div>
    </div>
    <div class="q-palette" id="qPalette"></div>
</div>
</div>

<!-- Mobile: palette toggle + overlay -->
<button class="mob-palette-toggle" id="mobPaletteToggle" title="Question overview"><i class="fa fa-th"></i></button>
<div class="mob-sidebar-overlay" id="mobOverlay"></div>
<div class="mob-sidebar-panel" id="mobSidebarPanel">
    <div class="sidebar-title">Question Overview</div>
    <div class="legend-row">
        <div class="legend-item"><div class="legend-dot" style="background:var(--Primary-Color,#4d4a81);"></div>Answered</div>
        <div class="legend-item"><div class="legend-dot" style="background:#fef9c3;border:1px solid #fde68a;"></div>Bookmarked</div>
        <div class="legend-item"><div class="legend-dot" style="background:#e0e7ff;border:1px solid #c7d2fe;"></div>Review</div>
    </div>
    <div class="q-palette" id="qPaletteMob"></div>
</div>

<!-- Submit confirmation modal -->
<div id="submitModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:500;align-items:center;justify-content:center;">
<div style="background:#fff;border-radius:18px;padding:28px;max-width:420px;width:94%;box-shadow:0 24px 64px rgba(0,0,0,.22);">
    <h4 style="margin:0 0 12px;font-size:1.15rem;font-weight:800;">Ready to submit?</h4>
    <div id="submitSummary" style="margin-bottom:18px;font-size:.92rem;color:#475569;"></div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
        <button id="cancelSubmitBtn" style="background:#f1f5f9;border:none;border-radius:8px;padding:10px 20px;font-weight:600;cursor:pointer;">Go back</button>
        <button id="confirmSubmitBtn" style="background:#ef4444;color:#fff;border:none;border-radius:8px;padding:10px 24px;font-weight:700;cursor:pointer;">Yes, Submit</button>
    </div>
</div>
</div>
</div>

<!-- Proctoring Video -->
<video id="proctorVideo" autoplay muted playsinline style="position:fixed; bottom:16px; left:16px; width:160px; height:120px; border-radius:12px; border:2px solid #e2e8f0; z-index:100; object-fit:cover; display:none;"></video>

<script src="<?php echo base_url('assets/js/jquery.min.js'); ?>"></script>
<script src="<?php echo base_url('assets/js/toastr.min.js'); ?>"></script>
<script>
var MCQ_AJAX = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_STU  = '<?php echo base_url("student/mcq/"); ?>';
var MCQ_TEST_ID  = <?php echo (int)$test['id']; ?>;
var examAttemptId = 0;
var examData = {};
var currentQIdx = 0;
var timerInterval = null;
var secsLeft = 0;
var violated = false;
var activeSectionId = 'all';  // 'all' or section id (string)

/* ═══════════════════════════════════════════════
   PROCTORING (Camera & Audio)
═══════════════════════════════════════════════ */
var proctorStream = null;
var audioContext = null;
var analyser = null;
var proctorInterval = null;
var proctorModelsLoaded = false;
var lastFaceDetectTime = Date.now();
var lastNoiseWarnTime = 0;

async function initProctoring() {
    try {
        await faceapi.nets.tinyFaceDetector.loadFromUri('https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.12/model/');
        proctorModelsLoaded = true;
        
        proctorStream = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
        var video = document.getElementById('proctorVideo');
        video.srcObject = proctorStream;
        video.style.display = 'block';

        audioContext = new (window.AudioContext || window.webkitAudioContext)();
        analyser = audioContext.createAnalyser();
        var source = audioContext.createMediaStreamSource(proctorStream);
        source.connect(analyser);
        analyser.fftSize = 256;

        video.addEventListener('play', () => {
            proctorInterval = setInterval(checkProctoring, 1500);
        });
        bootExam();
    } catch (e) {
        alert("Camera and Microphone access is required to take this exam. Please allow access and reload.");
        window.location.href = "<?php echo base_url('student/dashboard'); ?>";
    }
}

async function checkProctoring() {
    if(!examAttemptId) return;
    
    // Check Audio Noise
    if (analyser) {
        var bufferLength = analyser.frequencyBinCount;
        var dataArray = new Uint8Array(bufferLength);
        analyser.getByteFrequencyData(dataArray);
        var sum = 0;
        for(var i=0; i<bufferLength; i++) { sum += dataArray[i]; }
        var avg = sum / bufferLength;
        if(avg > 50) { // threshold for noise
            if(Date.now() - lastNoiseWarnTime > 5000){ // prevent spamming noise warnings
                logViolation('NOISE_VIOLATION');
                lastNoiseWarnTime = Date.now();
            }
        }
    }

    // Check Face
    if (proctorModelsLoaded) {
        var video = document.getElementById('proctorVideo');
        const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions());
        if (detections.length === 0) {
            if(Date.now() - lastFaceDetectTime > 4000) {
                logViolation('FACE_NOT_DETECTED');
                lastFaceDetectTime = Date.now();
            }
        } else if (detections.length > 1) {
            logViolation('MULTIPLE_FACES');
            lastFaceDetectTime = Date.now();
        } else {
            lastFaceDetectTime = Date.now();
        }
    }
}

/* ═══════════════════════════════════════════════
   BOOT: start or resume attempt
═══════════════════════════════════════════════ */
function bootExam(){
    $.ajax({ type:'POST', url:MCQ_AJAX+'start_test',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:MCQ_TEST_ID}, dataType:'json',
        success:function(r){
            if(!r||r.status!=1){ showError(r.msg||'Could not start test.'); return; }
            examAttemptId = r.attempt_id;
            secsLeft      = r.secs_left;
            startTimer();
            loadExamData();
        },
        error:function(){ showError('Connection error. Please reload.'); }
    });
}

function loadExamData(){
    $.ajax({ type:'POST', url:MCQ_AJAX+'exam_data',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{attempt_id:examAttemptId}, dataType:'json',
        success:function(r){
            if(!r||r.status!=1){ showError(r.msg||'Error loading exam.'); return; }
            examData = r;
            secsLeft = r.secs_left;
            buildSectionTabs();
            buildPalette();
            goToQuestion(0);
        },
        error:function(){ showError('Failed to load exam data.'); }
    });
}

function showError(msg){
    $('#qCard').html('<div style="text-align:center;padding:40px;color:#ef4444;"><i class="fa fa-exclamation-circle fa-2x mb-2"></i><br>'+msg+'</div>');
}

/* ═══════════════════════════════════════════════
   TIMER
═══════════════════════════════════════════════ */
function startTimer(){
    clearInterval(timerInterval);
    timerInterval = setInterval(function(){
        secsLeft--;
        updateTimerDisplay();
        if(secsLeft <= 0){
            clearInterval(timerInterval);
            autoSubmit('TIME_UP');
        }
    }, 1000);
    updateTimerDisplay();
}

function updateTimerDisplay(){
    var m = Math.floor(Math.max(0,secsLeft)/60);
    var s = Math.max(0,secsLeft) % 60;
    var str = (m<10?'0':'')+m+':'+(s<10?'0':'')+s;
    $('#timerDisplay').text(str);
    if(secsLeft <= 300){ $('#timerDisplay').addClass('danger'); }
}

/* ═══════════════════════════════════════════════
   SECTION HELPERS
═══════════════════════════════════════════════ */
/** Returns array of global question indices visible under the current section filter. */
function getVisibleIndices(){
    var qs = examData.questions || [];
    if(activeSectionId === 'all') return qs.map(function(_,i){ return i; });
    return qs.reduce(function(acc,q,i){
        if(String(q.section_id) === String(activeSectionId)) acc.push(i);
        return acc;
    }, []);
}

function applySection(sid){
    activeSectionId = sid;
    $('.sec-tab').removeClass('active');
    $('.sec-tab[data-sec-id="'+sid+'"]').addClass('active');
    buildPalette();
    // Jump to first question of this section (or 0 for 'all')
    var vis = getVisibleIndices();
    goToQuestion(vis.length ? vis[0] : 0);
}

/* ═══════════════════════════════════════════════
   SECTIONS + QUESTION PALETTE
═══════════════════════════════════════════════ */
function buildSectionTabs(){
    var secs = examData.sections || [];
    var $tabs = $('#sectionTabs');
    $tabs.empty();
    if(!secs.length){ activeSectionId='all'; return; }
    $tabs.append('<div class="sec-tab active" data-sec-id="all">All</div>');
    secs.forEach(function(s){
        $tabs.append('<div class="sec-tab" data-sec-id="'+s.id+'">'+s.name+'</div>');
    });
    $tabs.off('click').on('click','.sec-tab',function(){
        applySection($(this).data('sec-id').toString());
    });
}

function buildPalette(){
    var qs   = examData.questions || [];
    var secs = examData.sections  || [];
    var ans  = examData.answers   || {};
    var vis  = getVisibleIndices();
    var visSet = {};
    vis.forEach(function(i){ visSet[i] = true; });

    // Build grouped HTML for sidebar
    var html = '';
    if(secs.length && activeSectionId === 'all'){
        // Show section headers in palette when viewing all
        var secMap = {};
        secs.forEach(function(s){ secMap[s.id] = s.name; });
        var lastSecId = '__none__';
        qs.forEach(function(q,i){
            var secId = q.section_id || '__none__';
            if(secId !== lastSecId){
                lastSecId = secId;
                var secLabel = secMap[secId] || (secId==='__none__' ? 'General' : '');
                if(secLabel) html += '<div style="grid-column:1/-1;font-size:.65rem;font-weight:700;color:#64748b;text-transform:uppercase;margin:8px 0 2px;letter-spacing:.05em;">'+secLabel+'</div>';
            }
            html += '<div class="q-pill" data-idx="'+i+'" onclick="goToQuestion('+i+')">'+(i+1)+'</div>';
        });
    } else {
        // Filtered section or no sections
        vis.forEach(function(i){
            html += '<div class="q-pill" data-idx="'+i+'" onclick="goToQuestion('+i+')">'+(i+1)+'</div>';
        });
    }
    $('#qPalette, #qPaletteMob').html(html);
    refreshPalette();
}

function refreshPalette(){
    var qs  = examData.questions || [];
    var ans = examData.answers   || {};
    qs.forEach(function(q,i){
        var a   = ans[q.id];
        var cls = '';
        if(a && a.is_bookmarked)        cls = 'bookmarked';
        else if(a && a.is_marked_for_review) cls = 'review';
        else if(a && a.selected_key)    cls = 'answered';
        var cur = (i === currentQIdx) ? 'current' : '';
        $('#qPalette .q-pill[data-idx="'+i+'"], #qPaletteMob .q-pill[data-idx="'+i+'"]')
            .attr('class','q-pill '+cls+' '+cur);
    });
}

/* ═══════════════════════════════════════════════
   RENDER QUESTION
═══════════════════════════════════════════════ */
function goToQuestion(idx){
    var qs = examData.questions || [];
    if(idx < 0 || idx >= qs.length) return;
    currentQIdx = idx;
    var q = qs[idx];
    var ans = examData.answers[q.id] || {};
    var selected = ans.selected_key || '';
    var bookmarked = ans.is_bookmarked || false;
    var forReview  = ans.is_marked_for_review || false;

    var imgHtml = q.image_url
        ? '<img src="<?php echo base_url(); ?>'+q.image_url+'" class="q-img" alt="Question image">'
        : '';

    var optHtml = '';
    ['A','B','C','D'].forEach(function(k){
        var optTxt = q['option_'+k.toLowerCase()];
        var sel = selected===k ? 'selected' : '';
        optHtml += '<button class="option-btn '+sel+'" data-key="'+k+'" onclick="selectOption(\''+k+'\')">'
            +'<span class="opt-circle">'+k+'</span><span>'+optTxt+'</span>'
            +'</button>';
    });

    var secName = q.section_name ? '<span style="font-size:.72rem;background:#e0e7ff;color:#3730a3;border-radius:20px;padding:2px 10px;font-weight:700;">'+q.section_name+'</span>' : '';

    var vis    = getVisibleIndices();
    var visPos = vis.indexOf(idx);
    var isFirst = visPos === 0;
    var isLast  = visPos === vis.length - 1;
    var qNumInSection = visPos >= 0 ? (visPos+1) : (idx+1);
    var qTotal        = vis.length || qs.length;

    var html = '<div class="q-num-label">Question '+qNumInSection+' of '+qTotal+' &nbsp; '+secName+'</div>'
        + '<div class="q-text">'+q.question_text+'</div>'
        + imgHtml
        + optHtml
        + '<div class="q-nav-row">'
        + '<button class="btn-nav" onclick="prevQ()" '+(isFirst?'disabled':'')+'><i class="fa fa-chevron-left mr-1"></i>Prev</button>'
        + '<div style="display:flex;gap:8px;">'
        + '<button class="btn-bookmark '+(bookmarked?'active':'')+'" id="bmBtn" onclick="toggleFlag(\'bookmark\')" title="Bookmark"><i class="fa fa-bookmark mr-1"></i>'+(bookmarked?'Bookmarked':'Bookmark')+'</button>'
        + '<button class="btn-review '+(forReview?'active':'')+'" id="revBtn" onclick="toggleFlag(\'review\')" title="Mark for review"><i class="fa fa-flag mr-1"></i>'+(forReview?'Marked':'Mark Review')+'</button>'
        + '</div>'
        + '<button class="btn-nav" onclick="nextQ()" '+(isLast?'disabled':'')+'>'+(isLast?'Last':'Next <i class="fa fa-chevron-right ml-1"></i>')+'</button>'
        + '</div>';

    $('#qCard').html(html);
    refreshPalette();
}

function prevQ(){
    var vis = getVisibleIndices();
    var pos = vis.indexOf(currentQIdx);
    if(pos > 0) goToQuestion(vis[pos-1]);
    else if(pos < 0 && vis.length) goToQuestion(vis[0]); // current isn't in filtered set
}
function nextQ(){
    var vis = getVisibleIndices();
    var pos = vis.indexOf(currentQIdx);
    if(pos >= 0 && pos < vis.length-1) goToQuestion(vis[pos+1]);
    else if(pos < 0 && vis.length) goToQuestion(vis[0]);
}

/* ═══════════════════════════════════════════════
   SELECT OPTION (save to server, 400 ms debounce)
═══════════════════════════════════════════════ */
var _saveTimer = null;
function selectOption(key){
    var q = examData.questions[currentQIdx];
    var cur = (examData.answers[q.id]||{}).selected_key;
    var newKey = (cur===key) ? '' : key;
    // Optimistic UI update immediately
    if(!examData.answers[q.id]) examData.answers[q.id]={};
    examData.answers[q.id].selected_key = newKey || null;
    goToQuestion(currentQIdx);
    // Debounce: cancel any pending sync and wait 400 ms before sending.
    // This collapses rapid clicks (e.g. option A → B → C within 400 ms) into one request.
    clearTimeout(_saveTimer);
    var snapQid  = q.id;
    var snapKey  = newKey;
    _saveTimer = setTimeout(function(){
        $.ajax({ type:'POST', url:MCQ_AJAX+'save_answer',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:{attempt_id:examAttemptId, question_id:snapQid, selected_key:snapKey},
            dataType:'json',
            error:function(){ toastr.warning('Answer saved locally but sync failed — will retry.'); }
        });
    }, 400);
}

/* ═══════════════════════════════════════════════
   BOOKMARK / REVIEW FLAGS
═══════════════════════════════════════════════ */
function toggleFlag(type){
    var q = examData.questions[currentQIdx];
    if(!examData.answers[q.id]) examData.answers[q.id]={};
    if(type==='bookmark'){
        examData.answers[q.id].is_bookmarked = !examData.answers[q.id].is_bookmarked;
    } else {
        examData.answers[q.id].is_marked_for_review = !examData.answers[q.id].is_marked_for_review;
    }
    goToQuestion(currentQIdx);
    $.ajax({ type:'POST', url:MCQ_AJAX+'toggle_flag',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{attempt_id:examAttemptId, question_id:q.id, flag_type:type}, dataType:'json' });
}

/* ═══════════════════════════════════════════════
   SUBMIT
═══════════════════════════════════════════════ */
function openSubmitModal(){
    var qs  = examData.questions || [];
    var ans = examData.answers   || {};
    var answered   = qs.filter(function(q){ return ans[q.id]&&ans[q.id].selected_key; }).length;
    var bookmarked = qs.filter(function(q){ return ans[q.id]&&ans[q.id].is_bookmarked; }).length;
    var unanswered = qs.length - answered;
    $('#submitSummary').html(
        '<strong>Total questions:</strong> '+qs.length+'<br>'
        +'<strong style="color:#16a34a;">Answered:</strong> '+answered+'<br>'
        +'<strong style="color:#f59e0b;">Unanswered:</strong> '+unanswered+'<br>'
        +(bookmarked?'<strong style="color:#854d0e;">Bookmarked:</strong> '+bookmarked+'<br>':'')
        +'<br>Once submitted, you cannot change your answers.'
    );
    $('#submitModal').css('display','flex');
}

$('#submitExamBtn').on('click', openSubmitModal);
$('#cancelSubmitBtn').on('click',function(){ $('#submitModal').hide(); });
$('#confirmSubmitBtn').on('click',function(){ doSubmit('MANUAL'); });

function autoSubmit(reason){
    if(examAttemptId) doSubmit(reason);
}

function doSubmit(reason){
    clearInterval(timerInterval);
    $('#submitModal').hide();
    $('#confirmSubmitBtn').prop('disabled',true);
    toastr.info('Submitting your test...');
    $.ajax({ type:'POST', url:MCQ_AJAX+'submit_test',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{attempt_id:examAttemptId, reason:reason}, dataType:'json',
        success:function(r){
            if(r&&r.status==1){
                window.location.href = MCQ_STU+'result/'+examAttemptId;
            }else{
                toastr.error(r.msg||'Submission failed.');
                $('#confirmSubmitBtn').prop('disabled',false);
            }
        },
        error:function(){ toastr.error('Network error during submission.'); $('#confirmSubmitBtn').prop('disabled',false); }
    });
}

/* ═══════════════════════════════════════════════
   ANTI-CHEAT
═══════════════════════════════════════════════ */
function captureProctorScreenshot() {
    var video = document.getElementById('proctorVideo');
    if (!video || video.paused || video.ended) return null;
    try {
        var canvas = document.createElement('canvas');
        canvas.width = 320;
        canvas.height = 240;
        var ctx = canvas.getContext('2d');
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        return canvas.toDataURL('image/jpeg', 0.65);
    } catch (e) {
        console.error('Failed to capture proctor screenshot:', e);
        return null;
    }
}

function logViolation(type){
    if(!examAttemptId) return;
    var screenshot = captureProctorScreenshot();
    $.ajax({ type:'POST', url:MCQ_AJAX+'log_violation',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{attempt_id:examAttemptId, type:type, screenshot:screenshot}, dataType:'json',
        success:function(r){
            if(r&&r.auto_submitted){
                toastr.error('Test auto-submitted due to violations.');
                setTimeout(function(){ window.location.href=MCQ_STU+'result/'+examAttemptId; },1800);
            } else {
                toastr.warning('Warning: '+type.replace('_',' ').toLowerCase()+'. Your activity is being recorded.');
            }
        }
    });
}

document.addEventListener('visibilitychange',function(){
    if(document.hidden && examAttemptId){ logViolation('TAB_SWITCH'); }
});
window.addEventListener('blur',function(){
    if(examAttemptId){ logViolation('WINDOW_BLUR'); }
});
window.addEventListener('popstate',function(){
    if(examAttemptId){ logViolation('BACK_PRESS'); autoSubmit('BACK_PRESS'); }
});
history.pushState(null, '', window.location.href);
document.addEventListener('contextmenu',function(e){ e.preventDefault(); });
document.addEventListener('keydown',function(e){
    if((e.ctrlKey||e.metaKey)&&['c','v','u','a','s','p'].indexOf(e.key.toLowerCase())>-1){ e.preventDefault(); }
    if(e.key==='F12'||e.key==='PrintScreen'){ e.preventDefault(); }
});

/* ═══════════════════════════════════════════════
   MOBILE PALETTE
═══════════════════════════════════════════════ */
$('#mobPaletteToggle').on('click',function(){
    $('#mobSidebarPanel, #mobOverlay').show();
});
$('#mobOverlay').on('click',function(){
    $('#mobSidebarPanel, #mobOverlay').hide();
});

$(function(){ initProctoring(); });
</script>
</body>
</html>
