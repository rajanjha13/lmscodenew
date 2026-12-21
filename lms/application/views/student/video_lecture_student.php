<section class="edu_admin_content">

    <div id="subject-section" style="padding:20px;">
        <h3>Select Subject</h3>
        <br><br>
        <div class="row">
            <?php foreach($subject as $sub){ ?>
                <div class="col-md-6 mb-4">
                    <div class="block subject-card" 
                         onclick="fetchChapters(<?= $sub['id'] ?>,'<?= $sub['subject_name'] ?>')">
                        <img src="<?= base_url('assets/images/subjects.png') ?>" height="45">
                        <span style="margin-left:15px; font-size:20px;"><?= $sub['subject_name'] ?></span>
                    </div>
                </div>
            <?php } ?>
        </div>
    </div>

    <div id="chapter-section" style="display:none; padding:20px;">
        <button class="arrow-btn" onclick="backToSubjects()">
            <i class="fa fa-arrow-left"></i>
        </button>
        <br><br>
        <h3>Select Chapter</h3>
        <br><br>
        <div class="row" id="chapter-container"></div>
    </div>

    <div id="video-section" style="display:none; padding:20px;">
        <button class="arrow-btn" onclick="backToChapters()">
            <i class="fa fa-arrow-left"></i>
        </button>

        <h3>
            <img src="<?php echo base_url(); ?>assets/images/video-presentation.png" alt="video" style="height:28px; margin-right:8px; vertical-align:middle;">
            Select Video
        </h3>
        <div class="row" id="video-cards"></div>
    </div>

</section>

<div id="videoPopup" class="mfp-hide white-popup-block">
    <div id="nexSplitToolbar" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:8px 46px 8px 14px;background:#0f172a;color:#fff;border-radius:10px 10px 0 0;">
        <span style="font-size:13px;font-weight:700;opacity:0.92;"><i class="fa fa-play-circle mr-1"></i> Lecture Player</span>
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
            <span id="nexPlayerDownloadBadge" style="display:none;align-items:center;gap:6px;background:rgba(37,99,235,0.22);border:1px solid rgba(96,165,250,0.45);color:#e0f2fe;border-radius:999px;padding:4px 10px;font-size:11.5px;font-weight:700;white-space:nowrap;"></span>
            <button type="button" id="nexPlayerDeleteBtn" onclick="deleteCurrentOfflineVideo()" style="display:none;background:#dc2626;color:#fff;border:none;border-radius:6px;padding:5px 10px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;"><i class="fa fa-trash mr-1"></i> Delete</button>
            <button type="button" id="nexSplitToggleBtn" onclick="toggleSplitPdfPane()" style="background:#2563eb;color:#fff;border:none;border-radius:6px;padding:6px 12px;font-size:12px;font-weight:700;cursor:pointer;">
                <i class="fa fa-columns mr-1"></i> Split-Screen PDF (Book / Notes / HW)
            </button>
        </div>
    </div>
    <div id="nexSplitContainer" class="nex-split-container">
        <div id="popupPlayerWrapper">
            <div id="popupPlayer"></div>
            <div id="lightWatermark" class="light-watermark">
                <span id="watermarkText"></span>
            </div>
        </div>
        <div id="nexPdfPane" style="display:none;">
            <div class="nex-pdf-pane-head" style="flex-direction:column;align-items:stretch;gap:6px;padding:8px 10px;">
                <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;">
                    <div class="nex-pdf-tabs">
                        <button type="button" class="nex-pdf-tab active" data-kind="books" onclick="switchSplitPdfKind('books', this)">Books</button>
                        <button type="button" class="nex-pdf-tab" data-kind="notes" onclick="switchSplitPdfKind('notes', this)">Notes</button>
                        <button type="button" class="nex-pdf-tab" data-kind="homeworks" onclick="switchSplitPdfKind('homeworks', this)">Homework</button>
                    </div>
                    <button type="button" id="nexSplitSavePdfBtn" onclick="saveCurrentSplitPdfOffline()" style="display:none;background:#1e3a8a;color:#fff;border:none;border-radius:6px;padding:6px 12px;font-size:11.5px;font-weight:700;cursor:pointer;white-space:nowrap;">Download</button>
                </div>
                <div id="nexPdfFilterBar" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(115px,1fr));gap:6px;">
                    <select id="nexPdfBatchSelect" onchange="onSplitBatchChange()" title="Batch" style="height:32px;padding:4px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;font-weight:600;color:#0f172a;background:#fff;"></select>
                    <select id="nexPdfSubjectSelect" onchange="onSplitSubjectChange()" title="Subject" style="height:32px;padding:4px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;font-weight:600;color:#0f172a;background:#fff;"></select>
                    <select id="nexPdfTopicSelect" onchange="onSplitTopicChange()" title="Topic / Chapter" style="display:none;height:32px;padding:4px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;font-weight:600;color:#0f172a;background:#fff;"></select>
                    <select id="nexPdfSelect" onchange="loadSelectedSplitPdf()" title="Select PDF" style="height:32px;padding:4px 8px;border-radius:6px;border:1px solid #cbd5e1;font-size:12px;font-weight:600;color:#0f172a;background:#fff;grid-column:1 / -1;"></select>
                </div>
            </div>
            <div id="nexPdfEmpty" style="display:none;padding:28px 16px;text-align:center;color:#64748b;font-size:13px;">No PDFs found in this category for your current batch.</div>
            <div id="nexPdfFrameWrap" style="position:relative;flex:1;min-height:420px;display:flex;flex-direction:column;">
                <iframe id="nexPdfFrame" src="about:blank" style="width:100%;flex:1;min-height:420px;border:none;background:#f8fafc;"></iframe>
                <div id="nexPdfWatermark" style="pointer-events:none;position:absolute;inset:0;display:flex;align-items:center;justify-content:center;overflow:hidden;z-index:5;">
                    <span id="nexPdfWatermarkText" style="transform:rotate(-28deg);font-size:15px;font-weight:700;color:rgba(15,23,42,0.10);letter-spacing:1.2px;text-align:center;user-select:none;white-space:nowrap;"></span>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="popupVideoId">
</div>
<style>
#videoPopup.nex-split-active { max-width: 96vw !important; width: 96vw !important; }
#videoPopup:fullscreen, #videoPopup:-webkit-full-screen { max-width: 100vw !important; width: 100vw !important; height: 100vh !important; margin: 0 !important; padding: 0 !important; background: #0f172a !important; display: flex !important; flex-direction: column !important; }
#videoPopup:fullscreen #nexSplitContainer, #videoPopup:-webkit-full-screen #nexSplitContainer { flex: 1; height: calc(100vh - 48px); }
#videoPopup:fullscreen #nexPdfFrame, #videoPopup:-webkit-full-screen #nexPdfFrame { height: 100% !important; min-height: 0 !important; }
#nexPdfSelect { color: #0f172a !important; background-color: #ffffff !important; height: 34px !important; line-height: 22px !important; opacity: 1 !important; display: block !important; visibility: visible !important; -webkit-appearance: menulist !important; appearance: menulist !important; }
.nex-split-container { display: flex; gap: 10px; align-items: stretch; }
.nex-split-container #popupPlayerWrapper { flex: 1 1 100%; min-width: 0; }
#videoPopup.nex-split-active .nex-split-container #popupPlayerWrapper { flex: 0 0 56%; max-width: 56%; }
#videoPopup.nex-split-active #nexPdfPane { display: flex !important; flex-direction: column; flex: 0 0 44%; max-width: 44%; background: #fff; border-radius: 0 0 10px 0; overflow: hidden; border: 1px solid #cbd5e1; }
.nex-pdf-pane-head { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding: 8px 10px; background: #f1f5f9; border-bottom: 1px solid #cbd5e1; }
.nex-pdf-tabs { display: flex; gap: 4px; }
.nex-pdf-tab { background: #e2e8f0; color: #334155; border: none; border-radius: 6px; padding: 5px 10px; font-size: 12px; font-weight: 700; cursor: pointer; }
.nex-pdf-tab.active { background: #1e3a8a; color: #fff; }
@media (max-width: 900px) {
    #videoPopup.nex-split-active .nex-split-container { flex-direction: column; }
    #videoPopup.nex-split-active .nex-split-container #popupPlayerWrapper,
    #videoPopup.nex-split-active #nexPdfPane { flex: 1 1 100%; max-width: 100%; }
}
</style>

<link rel="stylesheet" href="<?= base_url('assets/vendor/plyr/plyr.css') ?>" />

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.1.1/crypto-js.min.js"></script>
<script src="<?= base_url('assets/js/jquery.magnific-popup.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/plyr/plyr.min.js') ?>"></script>

<style>
* { box-sizing: border-box; }

.row { display: flex; flex-wrap: wrap; margin: 0 -10px; }
.col-md-6 { flex: 0 0 50%; max-width: 50%; padding: 0 10px; }

@media (max-width: 768px) {
    .col-md-6 { flex: 0 0 100%; max-width: 100%; }
}
.subject-card, .chapter-card {
    background: #ffffff;
    color: #0f2a4c;
    padding: 20px;
    border: 1px solid #e5edf7;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    min-height: 100px;
    gap: 12px;
}

.subject-card span,
.chapter-card span {
    color: #0f2a4c;
    font-weight: 600;
    font-size: 17px;
    line-height: 1.35;
    flex: 1;
    min-width: 0;
    word-break: break-word;
}

.subject-card:hover, .chapter-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(15, 42, 76, 0.12);
}
.video-card {
    background: #fff; color: #333; flex-direction: column; align-items: flex-start;
    border: 1px solid #e0e0e0; box-shadow: 0 4px 10px rgba(0,0,0,.1);
    overflow: hidden; border-radius: 12px; cursor: pointer; transition: all 0.3s ease;
    margin-bottom: 15px; display: flex;
    flex: 0 0 31.33%; max-width: 31.33%; margin: 1%;
}

.video-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.15); }

.video-card .card-head { display:flex; align-items:center; width:100%; padding:15px; }
.video-card .card-head img.icon-img { width:36px; height:36px; object-fit:contain; margin-right:12px; }
.video-card .title { font-size: 18px; font-weight: bold; }
.video-description { padding: 0 15px 15px; color: #666; font-size: 14px; line-height: 1.4; }
.video-meta { padding: 0 15px 15px; font-size: 12px; color: #888; }

@media (max-width: 992px) {
    .video-card { flex: 0 0 48%; max-width: 48%; }
}
@media (max-width: 576px) {
    .video-card { flex: 0 0 100%; max-width: 100%; margin: 0 0 15px 0; }
}

.arrow-btn { 
    background: white; width: 40px; height: 40px; border-radius: 50%; 
    border: 1px solid #ccc; display: flex; align-items: center; justify-content: center; 
    cursor: pointer;
}
.arrow-btn:hover { background: #f0f0f0; }

.loading, .empty-state { text-align: center; padding: 30px; font-size: 18px; color: #666; }
.empty-state i { font-size: 48px; margin-bottom: 15px; color: #ccc; }

.white-popup-block {
    position: relative;
    background: #FFF;
    padding: 5px;
    width: 95%;
    max-width: 1200px;
    margin: 20px auto;
    border-radius: 8px;
    box-shadow: 0 0 20px rgba(0,0,0,0.4);
    overflow: hidden;
}

@media (max-width: 1400px) {
    .white-popup-block {
        max-width: 95%;
    }
}

@media (max-width: 992px) {
    .white-popup-block {
        max-width: 90%;
        margin: 15px auto;
    }
}

@media (max-width: 768px) {
    .white-popup-block {
        max-width: 98%;
        padding: 3px;
        margin: 10px auto;
    }
}

@media (max-width: 576px) {
    .white-popup-block {
        max-width: 99%;
        padding: 2px;
        margin: 5px auto;
        border-radius: 4px;
    }
}

/* Landscape orientation on mobile/tablet devices - CONTAIN approach */
@media (max-width: 992px) and (orientation: landscape) {
    .mfp-wrap {
        padding: 10px !important;
    }
    
    .white-popup-block {
        max-width: none;
        width: auto;
        height: auto;
        max-height: 90vh;
        margin: 0 auto;
        padding: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    #popupPlayerWrapper {
        position: relative;
        padding-top: 0 !important;
        width: auto;
        height: 70vh;
        max-height: 70vh;
        aspect-ratio: 16 / 9;
        max-width: calc(70vh * 16 / 9);
    }
    
    #popupPlayerWrapper .plyr {
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        height: 100% !important;
    }
}

/* Extra small devices in landscape - more compact */
@media (max-height: 500px) and (orientation: landscape) {
    .white-popup-block {
        max-height: 95vh;
        padding: 5px;
    }
    
    #popupPlayerWrapper {
        height: 60vh;
        max-height: 60vh;
        max-width: calc(60vh * 16 / 9);
    }
}

/* Very small height devices */
@media (max-height: 400px) and (orientation: landscape) {
    .white-popup-block {
        padding: 3px;
    }
    
    #popupPlayerWrapper {
        height: 65vh;
        max-height: 65vh;
        max-width: calc(65vh * 16 / 9);
    }
}

.white-popup-block.fullscreen-popup {
    width: 100%;
    max-width: 100%;
    margin: 0;
    padding: 0;
    border-radius: 0;
    height: 100vh;
    background: #000;
}
#popupPlayerWrapper {
    position: relative;
    width: 100%;
    padding-top: 0;
    aspect-ratio: 16 / 9;
    max-height: calc(90vh - 56px);
    background: #000;
    border-radius: 6px;
    overflow: hidden;
}

#popupPlayerWrapper.fullscreen-expand {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    padding-top: 0;
    border-radius: 0;
    z-index: 10001;
    max-width: 100%;
    max-height: 100%;
}

#popupPlayerWrapper .plyr {
    position: absolute; top: 0; left: 0; width: 100% !important; height: 100% !important;
}

#popupPlayer,
#popupPlayer video,
#popupPlayerWrapper video,
#popupPlayerWrapper .plyr,
#popupPlayerWrapper .plyr__video-wrapper,
#popupPlayerWrapper .plyr__video-embed {
    width: 100% !important;
    height: 100% !important;
}
#popupPlayer video,
#popupPlayerWrapper video {
    object-fit: contain;
    display: block;
}

/* Prevent Plyr's YouTube crop behavior on some laptop resolutions. */
#popupPlayerWrapper .plyr__video-embed iframe {
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    transform: none !important;
}

.mfp-wrap { z-index: 10000 !important; }
.mfp-bg { z-index: 9999 !important; }

.mfp-wrap.fullscreen-active {
    overflow: hidden;
}

.mfp-bg.fullscreen-active {
    opacity: 0;
}

/* Blur background when popup is open */
.edu_admin_content.mfp-bg-blur {
    filter: blur(10px);
    pointer-events: none;
}

.plyr .plyr__video-embed iframe, 
.plyr .plyr__poster {
    pointer-events: none !important;
}

/* Light Watermark */
.light-watermark {
    position: absolute;
    padding: 0;
    color: #ff4444;
    font-size: 9px;
    font-weight: bold;
    pointer-events: auto;
    z-index: 1001;
    font-family: Arial, sans-serif;
    transition: all 0.3s ease;
    cursor: pointer;
    text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.5);
    opacity: 0.7;
}

.light-watermark.hide {
    opacity: 0;
    pointer-events: none;
}

/* Adjust watermark for landscape mobile */
@media (max-width: 992px) and (orientation: landscape) {
    .light-watermark {
        font-size: 7px !important;
        padding: 2px 4px;
    }
}

@media (max-height: 500px) and (orientation: landscape) {
    .light-watermark {
        font-size: 6px !important;
    }
}

/* Skip buttons styling - YouTube style */
.skip-buttons-container {
    display: flex;
    gap: 8px;
    align-items: center;
}

.skip-buttons-container button {
    background: rgba(0,0,0,0.7) !important;
    color: #fff !important;
    border: 1px solid rgba(255,255,255,0.3) !important;
    padding: 8px 12px !important;
    border-radius: 4px !important;
    cursor: pointer !important;
    font-size: 12px !important;
    font-weight: bold !important;
    transition: all 0.2s !important;
    font-family: Arial, sans-serif !important;
}

.skip-buttons-container button:hover {
    background: rgba(0,0,0,0.9) !important;
    border-color: rgba(255,255,255,0.5) !important;
}

.skip-btn {
    background: transparent;
    border: none;
    color: #fff;
    cursor: pointer;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: 600;
    border-radius: 2px;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 24px;
    position: relative;
}

.skip-btn:hover {
    background: rgba(255, 255, 255, 0.2);
}

.skip-btn:active {
    background: rgba(255, 255, 255, 0.3);
}

.skip-btn small {
    font-size: 9px;
    opacity: 0.8;
}

/* Adjust skip buttons for landscape mobile */
@media (max-width: 992px) and (orientation: landscape) {
    .skip-buttons-container {
        bottom: 55px !important;
        left: 15px !important;
    }
    
    .skip-buttons-container button {
        padding: 6px 10px !important;
        font-size: 10px !important;
    }
}

@media (max-height: 500px) and (orientation: landscape) {
    .skip-buttons-container {
        bottom: 60px !important;
    }
    
    .skip-buttons-container button {
        padding: 5px 8px !important;
        font-size: 9px !important;
    }
}

@media (max-height: 400px) and (orientation: landscape) {
    .skip-buttons-container {
        bottom: 65px !important;
    }
}

</style>

<script>
var selectedSubject = "";
var selectedChapter = "";
var player = null;
var watermarkInterval = null;
var watermarkTimeout = null;
var nexVideoPingLast = 0;
var nexVideoPingLastCur = 0;
var nexPingInterval = null;
var nexPingUrl = '<?= base_url("ajaxcall/student_video_progress_ping") ?>';

function nexSendPing(isFinal) {
    if (!player) return;
    var vid = parseInt($("#popupVideoId").val() || 0, 10);
    var cur = Math.round(player.currentTime || 0);
    var dur = Math.round(player.duration  || 0);
    if (vid <= 0 || dur <= 0) return;
    var delta = isFinal ? 0 : Math.max(0, cur - nexVideoPingLastCur);
    nexVideoPingLast    = nexVideoPingLastCur;
    nexVideoPingLastCur = cur;

    // Save locally on every tick/pause; sync to server at most once per 24 hours per video
    var DAY_MS = 24 * 60 * 60 * 1000;
    var cacheKey = 'nex_vp_cache_' + vid;
    var syncKey  = 'nex_vp_sync_' + vid;
    try {
        var prev = JSON.parse(localStorage.getItem(cacheKey) || '{}');
        var accDelta = (parseInt(prev.delta_sec || 0, 10) || 0) + delta;
        localStorage.setItem(cacheKey, JSON.stringify({
            video_id: vid,
            current_time: cur,
            duration: dur,
            delta_sec: accDelta,
            updated_at: Date.now()
        }));
        var lastSync = parseInt(localStorage.getItem(syncKey) || '0', 10) || 0;
        var completed = isFinal || (dur > 0 && (cur / dur) >= 0.92);
        var doneKey = 'nex_vp_done_' + vid;
        var alreadyDone = localStorage.getItem(doneKey) === '1';
        if ((Date.now() - lastSync) < DAY_MS && !(completed && !alreadyDone)) {
            return;
        }
        $.post(nexPingUrl, { video_id: vid, current_time: cur, duration: dur, delta_sec: accDelta }, function() {
            try {
                localStorage.setItem(syncKey, String(Date.now()));
                localStorage.setItem(cacheKey, JSON.stringify({ video_id: vid, current_time: cur, duration: dur, delta_sec: 0, updated_at: Date.now() }));
                if (completed) localStorage.setItem(doneKey, '1');
            } catch (e) {}
        });
    } catch (e) {
        if (isFinal) {
            $.post(nexPingUrl, { video_id: vid, current_time: cur, duration: dur, delta_sec: delta });
        }
    }
}

// Detect if user is on mobile device
function isMobileDevice() {
    const userAgent = navigator.userAgent || navigator.vendor || window.opera;
    const mobileRegex = /android|webos|iphone|ipad|ipod|blackberry|iemobile|opera mini/i;
    const isSmallScreen = window.innerWidth <= 768;
    return mobileRegex.test(userAgent.toLowerCase()) || isSmallScreen;
}

function backToSubjects() {
    $("#chapter-section").hide();
    $("#video-section").hide();
    $("#subject-section").show();
}

function backToChapters() {
    $("#video-section").hide();
    $("#chapter-section").show();
}

function extractYouTubeId(url) {
    if (!url) return null;
    const patterns = [
        /(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&]+)/,
        /youtube\.com\/embed\/([^?]+)/,
        /youtube\.com\/v\/([^?]+)/,
        /youtube\.com\/shorts\/([^?&\/]+)/,
        /youtube\.com\/live\/([^?&\/]+)/
    ];
    for (let pattern of patterns) {
        const match = url.match(pattern);
        if (match && match[1]) return match[1].split('?')[0].split('&')[0];
    }
    return null;
}

function extractVimeoId(url) {
    if (!url) return null;
    const match = url.match(/(?:vimeo\.com\/|player\.vimeo\.com\/video\/)([0-9]+)/);
    return match ? match[1] : null;
}

function buildEmbedSource(url, videoType) {
    if (!url) return null;
    const cleanUrl = String(url).trim();
    const normType = videoType ? String(videoType).trim().toLowerCase() : '';

    // Google Drive signed stream proxy
    if (normType === 'gdrive' || cleanUrl.indexOf('gdrive_stream/play/') !== -1) {
        let fullUrl = cleanUrl;
        if (!cleanUrl.startsWith('http') && !cleanUrl.startsWith('//')) {
            fullUrl = '<?= base_url() ?>' + cleanUrl.replace(/^\/+/, '');
        }
        return {
            type: 'gdrive',
            embedUrl: fullUrl
        };
    }
    
    // YouTube
    const ytId = extractYouTubeId(cleanUrl);
    if (ytId) {
        return {
            type: 'youtube',
            embedUrl: `https://www.youtube-nocookie.com/embed/${ytId}?rel=0&modestbranding=1&playsinline=1&iv_load_policy=3&enablejsapi=1`
        };
    }
    
    // Vimeo
    const vimeoId = extractVimeoId(cleanUrl);
    if (vimeoId) {
        return {
            type: 'vimeo',
            embedUrl: `https://player.vimeo.com/video/${vimeoId}?loop=false&byline=false&portrait=false&title=false&speed=true&transparent=0&gesture=media`
        };
    }
    
    // Offline Electron protocol (nexedu-offline://)
    if (cleanUrl.startsWith('nexedu-offline:')) {
        return {
            type: 'local',
            embedUrl: cleanUrl
        };
    }

    // Local / HTML5 Video
    if (cleanUrl.indexOf('uploads/') !== -1 || cleanUrl.match(/\.(mp4|webm|ogg|mov)(\?|$)/i) || !cleanUrl.startsWith('http')) {
        let fullUrl = cleanUrl;
        if (!cleanUrl.startsWith('http') && !cleanUrl.startsWith('//') && !cleanUrl.startsWith('nexedu-offline:')) {
            fullUrl = '<?= base_url() ?>' + cleanUrl;
        }
        return {
            type: 'local',
            embedUrl: fullUrl
        };
    }
    
    // Fallback: treat as raw URL
    return {
        type: 'local',
        embedUrl: cleanUrl
    };
}

function fetchChapters(subjectId, subjectName) {
    selectedSubject = subjectName;
    $("#subject-section").hide();
    $("#chapter-section").show();
    $("#chapter-container").html('<div class="loading">Loading chapters...</div>');

    $.post("<?= base_url('ajaxcall/get_chapter') ?>", { subject: subjectId }, function(res) {
        try {
            let data = JSON.parse(res);
            let html = "";
            if (!data.html || data.html.trim() === "") {
                $("#chapter-container").html('<div class="empty-state"><i class="fa fa-folder-open"></i><br>No chapters available</div>');
                return;
            }
            let select = $("<select>"+data.html+"</select>");
            select.find("option").each(function(){
                if ($(this).val()) {
                    html += `
                        <div class="col-md-6 mb-3">
                            <div class="chapter-card" onclick="fetchVideos(${ $(this).val() },'${ $(this).text().replace(/'/g, "\\'") }')">
                                <img src="${ base_url }assets/images/subjects.png" height="38" style="flex-shrink:0;">
                                <span>${ $(this).text() }</span>
                            </div>
                        </div>`;
                }
            });
            $("#chapter-container").html(html || '<div class="empty-state"><i class="fa fa-folder-open"></i><br>No chapters available</div>');
        } catch (e) {
            $("#chapter-container").html('<div class="empty-state"><i class="fa fa-exclamation-triangle"></i><br>Error loading chapters</div>');
        }
    }).fail(function() {
        $("#chapter-container").html('<div class="empty-state"><i class="fa fa-exclamation-triangle"></i><br>Failed to load chapters</div>');
    });
}

function fetchVideos(chapterId, chapterName) {
    selectedChapter = chapterName;
    $("#chapter-section").hide();
    $("#video-section").show();
    $("#video-cards").html('<div class="loading">Loading videos for: ' + chapterName + '</div>');

    $.post("<?= base_url('ajaxcall/get_videos_student') ?>", { chapter_id: chapterId }, function(response) {
        try {
            let data = typeof response === 'string' ? JSON.parse(response) : response;
            let html = "";

            if (!data.success || !data.videos || data.videos.length === 0) {
                $("#video-cards").html(`<div class="empty-state"><i class="fa fa-video-camera"></i><br>${data.message || 'No videos available'}</div>`);
                return;
            }

            data.videos.forEach(v => {
                let safeTitle = v.title ? v.title.replace(/'/g, "\\'").replace(/"/g, '&quot;') : 'Untitled';
                let safeType = (v.video_type || '').replace(/[^a-z0-9_-]/gi, '').toLowerCase();
                let restricted = parseInt(v.view_restricted || 0, 10) === 1;
                let encodedUrl = v.url ? encodeURIComponent(v.url) : '';
                let clickAction = restricted
                    ? `requestVideoGrant(${parseInt(v.id,10)},'${safeTitle}','${safeType}')`
                    : `openVideoPopup('${encodedUrl}','${safeTitle}',${parseInt(v.id,10)},'${safeType}')`;
                let viewState = '';
                if (restricted) {
                    if (parseInt(v.resume_active || 0, 10) === 1) {
                        viewState = '<div class="small text-success mt-2"><i class="fa fa-clock-o"></i> Resume session active</div>';
                    } else if (parseInt(v.views_remaining || 0, 10) < 1) {
                        clickAction = 'showVideoLimitMessage()';
                        viewState = '<div class="small text-danger mt-2"><i class="fa fa-lock"></i> View limit reached</div>';
                    }
                }
                if (!restricted && !encodedUrl) return;
                
                html += `
                <div class="video-card" onclick="${clickAction}">
                    <div class="card-head">
                        <img class="icon-img" src="<?php echo base_url(); ?>assets/images/video-presentation.png" alt="video icon">
                        <div class="title">${v.title}</div>
                    </div>
                    ${v.description ? `<div class="video-description">${v.description}</div>` : ''}
                    ${viewState}
                </div>`;
            });
            $("#video-cards").html(html);
        } catch (e) {
            $("#video-cards").html('<div class="empty-state"><i class="fa fa-exclamation-triangle"></i><br>Error loading videos</div>');
        }
    }).fail(function(xhr, status, error) {
        $("#video-cards").html(`<div class="empty-state"><i class="fa fa-exclamation-triangle"></i><br>Server error: ${error}</div>`);
    });
}

function showVideoLimitMessage() {
    alert('The view limit for this lecture has been reached. Please contact your institute if you need help.');
}

function requestVideoGrant(videoId, title, videoType) {
    $.post("<?= base_url('student/video-play-grant') ?>", { video_id: videoId }, function(response) {
        let result = typeof response === 'string' ? JSON.parse(response) : response;
        if (!result || !result.success || !result.url) {
            alert((result && result.message) ? result.message : 'Could not start this lecture.');
            return;
        }
        let resolvedType = (result.video_type || videoType || '').toLowerCase();
        openVideoPopup(encodeURIComponent(result.url), title, videoId, resolvedType);
    }).fail(function(xhr) {
        let result = xhr.responseJSON || {};
        alert(result.message || 'Could not start this lecture. Please sign in again and retry.');
    });
}

function openVideoPopup(encodedUrl, title, id, videoType) {
    if (!encodedUrl) { alert("Video URL is not available"); return; }

    const rawUrl = decodeURIComponent(encodedUrl);
    const source = buildEmbedSource(rawUrl, videoType);
    if (!source) {
        alert("Could not load video. Please use a valid video URL.");
        return;
    }

    $("#popupVideoId").val(id);

    if (player) {
        player.destroy();
        player = null;
    }

    if (source.type === 'youtube' || source.type === 'vimeo') {
        $("#popupPlayer").html(`
            <div class="plyr__video-embed" id="plyr-player" style="opacity: 0.999; transform: translateZ(0);">
                <iframe
                    src="${source.embedUrl}"
                    allowfullscreen
                    allowtransparency
                    referrerpolicy="strict-origin-when-cross-origin"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                ></iframe>
            </div>
        `);
    } else if (source.type === 'gdrive') {
        $("#popupPlayer").html(`
            <video id="plyr-player" playsinline controlsList="nodownload" disablePictureInPicture disableRemotePlayback preload="metadata" oncontextmenu="return false;">
                <source src="${source.embedUrl}" type="video/mp4" size="720" />
            </video>
        `);
        const gdriveVideoEl = document.getElementById('plyr-player');
        if (gdriveVideoEl) {
            gdriveVideoEl.addEventListener('error', function() {
                fetch(source.embedUrl, {
                    method: 'GET',
                    headers: { 'Range': 'bytes=0-0', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                }).then(function(resp) {
                    if (resp.status === 403 || resp.status === 404 || resp.status >= 500) {
                        return resp.json().catch(function() { return { message: 'Unable to play this lecture in the current browser.' }; });
                    }
                    return null;
                }).then(function(payload) {
                    if (payload && payload.message && document.getElementById('popupPlayer')) {
                        if (player) {
                            try { player.destroy(); } catch (e) {}
                            player = null;
                        }
                        $("#popupPlayer").html(`
                            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;width:100%;height:100%;padding:24px;text-align:center;color:#f8fafc;background:#0f172a;">
                                <i class="fa fa-lock" style="font-size:38px;color:#f59e0b;margin-bottom:14px;"></i>
                                <div style="font-size:17px;font-weight:700;max-width:520px;line-height:1.5;overflow-wrap:break-word;word-break:break-word;"></div>
                            </div>
                        `);
                        $("#popupPlayer div div").last().text(payload.message);
                    }
                }).catch(function() {});
            }, { once: true });
        }
    } else {
        $("#popupPlayer").html(`
            <video id="plyr-player" playsinline controlsList="nodownload" disablePictureInPicture disableRemotePlayback>
                <source src="${source.embedUrl}" type="video/mp4" />
            </video>
        `);
    }

    $.magnificPopup.open({
        items: {
            src: '#videoPopup',
            type: 'inline'
        },
        closeOnContentClick: false, 
        closeOnBgClick: true,
        showCloseBtn: true,
        enableEscapeKey: true,
        callbacks: {
            open: function() {
                // Add blur to background content (not the modal)
                $('.edu_admin_content').addClass('mfp-bg-blur');
                
                const rawVideoEl = document.getElementById('plyr-player');
                if (typeof Plyr === 'undefined') {
                    if (rawVideoEl && rawVideoEl.tagName === 'VIDEO') {
                        rawVideoEl.controls = true;
                    } else if (rawVideoEl) {
                        const fallbackFrame = rawVideoEl.querySelector('iframe');
                        if (fallbackFrame) fallbackFrame.style.pointerEvents = 'auto';
                    }
                    return;
                }
                if (rawVideoEl && rawVideoEl.tagName === 'VIDEO') rawVideoEl.removeAttribute('controls');
                player = new Plyr('#plyr-player', {
                    youtube: { 
                        noCookie: true, 
                        rel: 0, 
                        showinfo: 0, 
                        controls: 0,
                        modestbranding: 1 
                    },
                    ratio: '16:9',
                    autopause: true,
                    fullscreen: { enabled: true, fallback: true, iosNative: true, container: '#videoPopup' },
                    loop: { active: false },
                    settings: ['captions', 'speed', 'loop'],
                    speed: { selected: 1, options: [0.5, 0.75, 1, 1.25, 1.5, 1.75, 2] },
                    hideControls: false,
                    controls: ['play-large', 'play', 'progress', 'current-time', 'mute', 'volume', 'settings', 'fullscreen']
                });
                
                // Add skip buttons after player loads
                addSkipButtons(player);

                // Initialize light watermark
                initializeLightWatermark();

                // ── Progress tracking ──
                nexVideoPingLastCur = 0; nexVideoPingLast = 0;
                clearInterval(nexPingInterval);

                player.on('play', function() {
                    nexVideoPingLastCur = Math.round(player.currentTime || 0);
                    clearInterval(nexPingInterval);
                    // Ping every 30 seconds while playing
                    nexPingInterval = setInterval(function() {
                        if (player && player.playing) { nexSendPing(false); }
                    }, 30000);
                });

                player.on('pause', function() {
                    clearInterval(nexPingInterval);
                    nexSendPing(false); // snapshot on pause
                });

                player.on('ended', function(event) {
                    clearInterval(nexPingInterval);
                    nexSendPing(true); // mark 100%
                    player.stop();
                });
            },
            close: function() {
                // Remove blur from background content
                $('.edu_admin_content').removeClass('mfp-bg-blur');
                
                // Remove skip buttons
                const skipBtns = document.querySelector('.skip-buttons-container');
                if(skipBtns) skipBtns.remove();
                
                // Exit native fullscreen if active
                if(document.fullscreenElement || document.webkitFullscreenElement || 
                   document.mozFullScreenElement || document.msFullscreenElement) {
                    try {
                        if(document.exitFullscreen) {
                            document.exitFullscreen();
                        } else if(document.webkitExitFullscreen) {
                            document.webkitExitFullscreen();
                        } else if(document.mozCancelFullScreen) {
                            document.mozCancelFullScreen();
                        } else if(document.msExitFullscreen) {
                            document.msExitFullscreen();
                        }
                    } catch(e) {
                        console.log('Error exiting fullscreen:', e);
                    }
                }
                
                // Final progress ping before destroying player
                clearInterval(nexPingInterval);
                nexPingInterval = null;
                nexSendPing(false);

                if (player) {
                    player.destroy();
                    player = null;
                }
                const vp = document.getElementById('videoPopup');
                if (vp) vp.classList.remove('nex-split-active');
                const pf = document.getElementById('nexPdfFrame');
                if (pf) pf.src = 'about:blank';
                // Clean up watermark
                clearInterval(watermarkInterval);
                clearTimeout(watermarkTimeout);
                nexVideoPingLastCur = 0;
                $("#popupPlayer").empty();
            }
        }
    });
}

// Skip forward 10 seconds
function skipForward(player) {
    if(player) {
        const currentTime = player.currentTime;
        player.currentTime = currentTime + 10;
    }
}

// Skip backward 10 seconds
function skipBackward(player) {
    if(player) {
        const currentTime = player.currentTime;
        player.currentTime = Math.max(0, currentTime - 10);
    }
}

// Add skip buttons to player controls
function addSkipButtons(player) {
    if(!player) return;
    
    setTimeout(() => {
        const wrapper = document.getElementById('popupPlayerWrapper');
        if(!wrapper) return;
        
        // Check if buttons already exist
        if(document.querySelector('.skip-buttons-container')) return;
        
        // Create container for skip buttons - positioned over player
        const buttonContainer = document.createElement('div');
        buttonContainer.className = 'skip-buttons-container';
        buttonContainer.style.cssText = 'position: absolute; bottom: 50px; left: 15px; z-index: 995; display: flex; gap: 8px;';
        
        // Create skip backward button
        const skipBackBtn = document.createElement('button');
        skipBackBtn.innerHTML = '⏮ -10s';
        skipBackBtn.style.cssText = 'background: rgba(0,0,0,0.7); color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 8px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; transition: all 0.2s; font-family: Arial, sans-serif;';
        skipBackBtn.onmouseover = () => skipBackBtn.style.background = 'rgba(0,0,0,0.9)';
        skipBackBtn.onmouseout = () => skipBackBtn.style.background = 'rgba(0,0,0,0.7)';
        skipBackBtn.title = 'Skip backward 10 seconds (Press J)';
        skipBackBtn.onclick = (e) => {
            e.preventDefault();
            e.stopPropagation();
            skipBackward(player);
        };
        
        // Create skip forward button
        const skipFwdBtn = document.createElement('button');
        skipFwdBtn.innerHTML = '+10s ⏭';
        skipFwdBtn.style.cssText = 'background: rgba(0,0,0,0.7); color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 8px 12px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; transition: all 0.2s; font-family: Arial, sans-serif;';
        skipFwdBtn.onmouseover = () => skipFwdBtn.style.background = 'rgba(0,0,0,0.9)';
        skipFwdBtn.onmouseout = () => skipFwdBtn.style.background = 'rgba(0,0,0,0.7)';
        skipFwdBtn.title = 'Skip forward 10 seconds (Press L)';
        skipFwdBtn.onclick = (e) => {
            e.preventDefault();
            e.stopPropagation();
            skipForward(player);
        };
        
        buttonContainer.appendChild(skipBackBtn);
        buttonContainer.appendChild(skipFwdBtn);

        // Quick Speed Toggle Button
        const speedOptions = [1, 1.25, 1.5, 1.75, 2, 0.75];
        let speedIdx = 0;
        const speedBtn = document.createElement('button');
        speedBtn.innerHTML = '1x';
        speedBtn.style.cssText = 'background: rgba(0,0,0,0.7); color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 8px 10px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: bold; transition: all 0.2s; font-family: Arial, sans-serif;';
        speedBtn.title = 'Cycle playback speed';
        speedBtn.onclick = (e) => {
            e.preventDefault();
            e.stopPropagation();
            speedIdx = (speedIdx + 1) % speedOptions.length;
            const nextSpeed = speedOptions[speedIdx];
            player.speed = nextSpeed;
            speedBtn.innerHTML = nextSpeed + 'x';
        };
        buttonContainer.appendChild(speedBtn);

        wrapper.appendChild(buttonContainer);
        
    }, 300);
    
    // Add keyboard shortcuts
    const keydownHandler = function(e) {
        if(player && document.querySelector('.mfp-ready')) {
            if((e.key === 'j' || e.key === 'J') && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const target = e.target.tagName;
                if(target !== 'INPUT' && target !== 'TEXTAREA') {
                    e.preventDefault();
                    skipBackward(player);
                }
            }
            if((e.key === 'l' || e.key === 'L') && !e.ctrlKey && !e.metaKey && !e.altKey) {
                const target = e.target.tagName;
                if(target !== 'INPUT' && target !== 'TEXTAREA') {
                    e.preventDefault();
                    skipForward(player);
                }
            }
        }
    };
    document.addEventListener('keydown', keydownHandler);
}

// Initialize light watermark
function initializeLightWatermark() {
    let studentName = "<?php 
        $name = '';
        $possibleKeys = array('student_name', 'name', 'student_full_name', 'full_name', 'username');
        foreach($possibleKeys as $key) {
            if(!empty($this->session->userdata($key))) {
                $name = $this->session->userdata($key);
                break;
            }
        }
        echo trim($name);
    ?>";
    
    let phoneNumber = "<?php 
        $phone = '';
        $possiblePhoneKeys = array('phone', 'mobile', 'student_phone', 'contact_number', 'phone_number');
        foreach($possiblePhoneKeys as $key) {
            if(!empty($this->session->userdata($key))) {
                $phone = $this->session->userdata($key);
                break;
            }
        }
        echo trim($phone);
    ?>";
    
    // Build watermark text
    let watermarkText = '';
    studentName = studentName ? studentName.trim() : '';
    phoneNumber = phoneNumber ? phoneNumber.trim() : '';
    
    if(studentName && studentName !== '') {
        watermarkText = studentName;
    }
    if(phoneNumber && phoneNumber !== '') {
        if(watermarkText) {
            watermarkText += ' • ' + phoneNumber;
        } else {
            watermarkText = phoneNumber;
        }
    }
    if(!watermarkText) {
        watermarkText = 'Student';
    }
    
    $("#watermarkText").text(watermarkText);
    console.log('Watermark set to:', watermarkText);
    
    
    const watermark = document.getElementById('lightWatermark');
    const wrapper = document.getElementById('popupPlayerWrapper');
    
    // Detect if in landscape mode on mobile
    const isLandscape = window.matchMedia("(orientation: landscape)").matches;
    const isMobile = window.innerWidth <= 992;
    const isLandscapeMobile = isLandscape && isMobile;
    
    // Array of positions to move watermark around
    // In landscape mobile, ONLY use top positions to avoid interfering with bottom controls
    const positions = isLandscapeMobile ? [
        { top: '15px', left: '15px', bottom: 'auto', right: 'auto' },           // top-left
        { top: '15px', right: '15px', left: 'auto', bottom: 'auto' },           // top-right
        { top: '15px', left: '50%', transform: 'translateX(-50%)', bottom: 'auto', right: 'auto' }  // top-center
    ] : [
        { top: '20px', left: '20px' },           // top-left
        { top: '20px', right: '20px', left: 'auto' },     // top-right
        { bottom: '80px', left: '20px', top: 'auto' },    // bottom-left (higher up)
        { bottom: '80px', right: '20px', left: 'auto', top: 'auto' },  // bottom-right (higher up)
        { top: '50%', left: '50%', transform: 'translate(-50%, -50%)' }, // center
        { top: '40px', left: '50%', transform: 'translateX(-50%)', bottom: 'auto' } // top-center
    ];
    
    let currentPositionIndex = 0;
    
    // Function to move watermark to next position
    function moveWatermark() {
        const pos = positions[currentPositionIndex];
        Object.keys(pos).forEach(key => {
            if (key === 'transform') {
                watermark.style.transform = pos[key];
            } else {
                watermark.style[key] = pos[key];
            }
        });
        currentPositionIndex = (currentPositionIndex + 1) % positions.length;
    }
    
    // Move watermark every 8 seconds
    watermarkInterval = setInterval(moveWatermark, 8000);
    moveWatermark(); // Set initial position
    
    // Toggle watermark visibility on click
    watermark.addEventListener('click', function(e) {
        e.stopPropagation();
        watermark.classList.toggle('hide');
        clearInterval(watermarkInterval);
        clearTimeout(watermarkTimeout);
        
        // Auto-show after 5 seconds if hidden
        if(watermark.classList.contains('hide')) {
            watermarkTimeout = setTimeout(() => {
                if(watermark && document.body.contains(watermark)) {
                    watermark.classList.remove('hide');
                    watermarkInterval = setInterval(moveWatermark, 8000);
                }
            }, 5000);
        } else {
            watermarkInterval = setInterval(moveWatermark, 8000);
        }
    });
    
    // Listen for fullscreen changes to adjust watermark
    ['fullscreenchange', 'webkitfullscreenchange', 'mozfullscreenchange', 'msfullscreenchange'].forEach(event => {
        document.addEventListener(event, function() {
            const isFullscreen = document.fullscreenElement || 
                                 document.webkitFullscreenElement || 
                                 document.mozFullScreenElement || 
                                 document.msFullscreenElement;
            
            // Adjust watermark appearance in fullscreen
            const watermark = document.getElementById('lightWatermark');
            if(watermark) {
                const isLandscape = window.matchMedia("(orientation: landscape)").matches;
                const isMobileWidth = window.innerWidth <= 992;
                
                if(isFullscreen) {
                    if(isLandscape && isMobileWidth) {
                        watermark.style.fontSize = '8px'; // Smaller in landscape mobile fullscreen
                    } else {
                        watermark.style.fontSize = '11px';
                    }
                } else {
                    if(isLandscape && isMobileWidth) {
                        watermark.style.fontSize = '7px';
                    } else {
                        watermark.style.fontSize = '9px';
                    }
                }
            }
        });
    });
}

var nexSplitMaterials = null;
var nexSplitKind = 'books';

window.nexCurrentVideoId = window.nexCurrentVideoId || '';
window.nexSplitActiveBatchId = window.nexSplitActiveBatchId || '';

function setPlayerDownloadBadge(text, state) {
    const badge = document.getElementById('nexPlayerDownloadBadge');
    const delBtn = document.getElementById('nexPlayerDeleteBtn');
    if (delBtn) {
        delBtn.style.display = (state === 'done' && window.nexeduDesktop && window.nexCurrentVideoId) ? 'inline-block' : 'none';
    }
    if (!badge) return;
    if (!text) {
        badge.style.display = 'none';
        badge.textContent = '';
        return;
    }
    badge.style.display = 'inline-flex';
    if (state === 'done') {
        badge.style.background = 'rgba(4,120,87,0.35)';
        badge.style.borderColor = 'rgba(52,211,153,0.6)';
        badge.style.color = '#d1fae5';
    } else {
        badge.style.background = 'rgba(37,99,235,0.25)';
        badge.style.borderColor = 'rgba(96,165,250,0.5)';
        badge.style.color = '#e0f2fe';
    }
    badge.textContent = text;
}

async function deleteCurrentOfflineVideo() {
    if (!window.nexeduDesktop || !window.nexCurrentVideoId) return;
    if (!confirm('Delete this downloaded video from your PC to free up space?')) return;
    const vid = String(window.nexCurrentVideoId);
    try {
        await window.nexeduDesktop.deleteOffline(vid);
        setPlayerDownloadBadge('Deleted from PC', 'progress');
        window.dispatchEvent(new CustomEvent('nexedu-offline-deleted', { detail: { videoId: vid } }));
    } catch (e) {
        alert('Could not delete offline video: ' + (e && e.message ? e.message : 'Error'));
    }
}

window.addEventListener('nexedu-play-offline', async function(e) {
    const detail = (e && e.detail) ? e.detail : {};
    const vid = detail.videoId ? String(detail.videoId) : '';
    window.nexCurrentVideoId = vid;
    if (detail.url && typeof openVideoPopup === 'function') {
        openVideoPopup(encodeURIComponent(detail.url), detail.title || 'Lecture', detail.videoId || vid, 'video');
    }
    if (!vid || !window.nexeduDesktop) {
        setPlayerDownloadBadge('', '');
        return;
    }
    try {
        const allowed = await window.nexeduDesktop.isOfflineAllowed(vid);
        if (allowed) {
            setPlayerDownloadBadge('Downloaded ✓', 'done');
            return;
        }
        if (typeof window.nexeduDesktop.getActiveDownloads === 'function') {
            const active = await window.nexeduDesktop.getActiveDownloads();
            if (active && active[vid]) {
                const p = Math.max(0, Math.min(99, Math.round(active[vid].percent || 0)));
                const mb = ((active[vid].downloadedBytes || 0) / (1024 * 1024)).toFixed(1);
                setPlayerDownloadBadge((p > 0 ? ('Downloading ' + p + '% (' + mb + ' MB)') : ('Downloading (' + mb + ' MB)')), 'progress');
                return;
            }
        }
        setPlayerDownloadBadge('Starting download...', 'progress');
    } catch (_) {
        setPlayerDownloadBadge('', '');
    }
});

window.addEventListener('nexedu-download-progress', function(e) {
    const d = (e && e.detail) ? e.detail : {};
    const vid = d.videoId ? String(d.videoId) : '';
    if (!vid) return;
    if (window.nexCurrentVideoId && vid !== String(window.nexCurrentVideoId)) return;
    const pct = Math.max(0, Math.min(100, Math.round(d.percent || 0)));
    const mb = ((d.downloadedBytes || 0) / (1024 * 1024)).toFixed(1);
    if (pct >= 100) {
        setPlayerDownloadBadge('Downloaded ✓', 'done');
    } else {
        setPlayerDownloadBadge((pct > 0 ? ('Downloading ' + pct + '% (' + mb + ' MB)') : ('Downloading (' + mb + ' MB)')), 'progress');
    }
});

function fetchSplitMaterials(batchId) {
    let url = '<?= base_url("student/study-materials-json") ?>';
    if (batchId) url += '?batch_id=' + encodeURIComponent(batchId);
    return fetch(url, { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(json) {
            nexSplitMaterials = (json && json.status) ? json : { batches: [], active_batch_id: '', books: [], notes: [], homeworks: [] };
            if (nexSplitMaterials.active_batch_id) {
                window.nexSplitActiveBatchId = String(nexSplitMaterials.active_batch_id);
            }
            populateSplitBatchSelect();
        })
        .catch(function() {
            nexSplitMaterials = { batches: [], active_batch_id: '', books: [], notes: [], homeworks: [] };
            populateSplitBatchSelect();
        });
}

function toggleSplitPdfPane() {
    const vp = document.getElementById('videoPopup');
    const btn = document.getElementById('nexSplitToggleBtn');
    if (!vp) return;
    const active = vp.classList.toggle('nex-split-active');
    if (btn) {
        btn.innerHTML = active
            ? '<i class="fa fa-compress mr-1"></i> Close Split PDF'
            : '<i class="fa fa-columns mr-1"></i> Split-Screen PDF (Book / Notes / HW)';
    }
    if (active && !nexSplitMaterials) {
        fetchSplitMaterials(window.nexSplitActiveBatchId);
    } else if (active) {
        populateSplitBatchSelect();
    }
}

function switchSplitPdfKind(kind, tabEl) {
    nexSplitKind = kind;
    document.querySelectorAll('.nex-pdf-tab').forEach(function(b) { b.classList.remove('active'); });
    if (tabEl) tabEl.classList.add('active');
    populateSplitSubjectSelect();
}

function populateSplitBatchSelect() {
    const batchSel = document.getElementById('nexPdfBatchSelect');
    if (batchSel) {
        const batches = (nexSplitMaterials && Array.isArray(nexSplitMaterials.batches)) ? nexSplitMaterials.batches : [];
        batchSel.innerHTML = '';
        if (!batches.length) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Current Batch';
            batchSel.appendChild(opt);
            batchSel.style.display = 'none';
        } else {
            batchSel.style.display = 'block';
            batches.forEach(function(b) {
                const opt = document.createElement('option');
                opt.value = String(b.id);
                opt.textContent = b.name || ('Batch #' + b.id);
                if (String(b.id) === String(window.nexSplitActiveBatchId || (nexSplitMaterials && nexSplitMaterials.active_batch_id) || '')) {
                    opt.selected = true;
                }
                batchSel.appendChild(opt);
            });
        }
    }
    populateSplitSubjectSelect();
}

function onSplitBatchChange() {
    const batchSel = document.getElementById('nexPdfBatchSelect');
    if (!batchSel) return;
    window.nexSplitActiveBatchId = batchSel.value || '';
    fetchSplitMaterials(window.nexSplitActiveBatchId);
}

function populateSplitSubjectSelect() {
    const subSel = document.getElementById('nexPdfSubjectSelect');
    const list = (nexSplitMaterials && nexSplitMaterials[nexSplitKind]) ? nexSplitMaterials[nexSplitKind] : [];
    if (!subSel) { populateSplitTopicSelect(); return; }
    subSel.innerHTML = '';
    const allOpt = document.createElement('option');
    allOpt.value = '';
    allOpt.textContent = 'All Subjects (' + list.length + ')';
    subSel.appendChild(allOpt);
    const seen = {};
    list.forEach(function(item) {
        const sid = String(item.subject_id || '');
        const sname = (item.subject_name || '').trim() || (sid ? ('Subject #' + sid) : 'General');
        const key = sid || sname;
        if (!seen[key]) {
            seen[key] = true;
            const opt = document.createElement('option');
            opt.value = key;
            opt.textContent = sname;
            subSel.appendChild(opt);
        }
    });
    populateSplitTopicSelect();
}

function onSplitSubjectChange() {
    populateSplitTopicSelect();
}

function populateSplitTopicSelect() {
    const topicSel = document.getElementById('nexPdfTopicSelect');
    const subSel = document.getElementById('nexPdfSubjectSelect');
    const selectedSub = subSel ? subSel.value : '';
    const list = (nexSplitMaterials && nexSplitMaterials[nexSplitKind]) ? nexSplitMaterials[nexSplitKind] : [];
    if (!topicSel) { populateSplitPdfSelect(); return; }

    if (nexSplitKind === 'books') {
        topicSel.style.display = 'none';
        topicSel.innerHTML = '';
        populateSplitPdfSelect();
        return;
    }

    const subFiltered = list.filter(function(item) {
        if (!selectedSub) return true;
        const sid = String(item.subject_id || '');
        const sname = (item.subject_name || '').trim() || (sid ? ('Subject #' + sid) : 'General');
        return (sid || sname) === selectedSub;
    });

    topicSel.innerHTML = '';
    const allOpt = document.createElement('option');
    allOpt.value = '';
    allOpt.textContent = 'All Topics';
    topicSel.appendChild(allOpt);

    const seenTopics = {};
    let topicCount = 0;
    subFiltered.forEach(function(item) {
        const tid = String(item.topic_id || '').trim();
        const tname = String(item.topic_name || '').trim();
        const tkey = tname || tid;
        if (tkey && !seenTopics[tkey]) {
            seenTopics[tkey] = true;
            topicCount++;
            const opt = document.createElement('option');
            opt.value = tkey;
            opt.textContent = tname || ('Topic #' + tid);
            topicSel.appendChild(opt);
        }
    });

    topicSel.style.display = topicCount > 0 ? 'block' : 'none';
    populateSplitPdfSelect();
}

function onSplitTopicChange() {
    populateSplitPdfSelect();
}

function populateSplitPdfSelect() {
    const wmPdf = document.getElementById('nexPdfWatermarkText');
    if (wmPdf) {
        <?php
            $wmIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
            if (strpos($wmIp, ',') !== false) { $wmIp = trim(explode(',', $wmIp)[0]); }
            $wmPhone = $this->session->userdata('contact') ?: ($this->session->userdata('mobile') ?: $this->session->userdata('name'));
        ?>
        wmPdf.textContent = '<?= html_escape(trim($wmPhone . ($wmIp ? " • " . $wmIp : ""))) ?>';
    }
    const sel = document.getElementById('nexPdfSelect');
    const subSel = document.getElementById('nexPdfSubjectSelect');
    const topicSel = document.getElementById('nexPdfTopicSelect');
    const frame = document.getElementById('nexPdfFrame');
    const empty = document.getElementById('nexPdfEmpty');
    const saveBtn = document.getElementById('nexSplitSavePdfBtn');
    if (!sel || !frame) return;

    const rawList = (nexSplitMaterials && nexSplitMaterials[nexSplitKind]) ? nexSplitMaterials[nexSplitKind] : [];
    const selectedSub = subSel ? subSel.value : '';
    const selectedTopic = (topicSel && topicSel.style.display !== 'none') ? topicSel.value : '';

    const list = rawList.filter(function(item) {
        if (selectedSub) {
            const sid = String(item.subject_id || '');
            const sname = (item.subject_name || '').trim() || (sid ? ('Subject #' + sid) : 'General');
            if ((sid || sname) !== selectedSub) return false;
        }
        if (selectedTopic && nexSplitKind !== 'books') {
            const tkey = String(item.topic_name || '').trim() || String(item.topic_id || '').trim();
            if (tkey !== selectedTopic) return false;
        }
        return true;
    });

    sel.innerHTML = '';
    if (!list.length) {
        sel.style.display = 'none';
        frame.style.display = 'none';
        frame.src = 'about:blank';
        if (saveBtn) saveBtn.style.display = 'none';
        if (empty) empty.style.display = 'block';
        return;
    }
    sel.style.display = 'block';
    frame.style.display = 'block';
    if (empty) empty.style.display = 'none';
    list.forEach(function(item) {
        const opt = document.createElement('option');
        opt.value = item.url;
        opt.dataset.matType = item.type || nexSplitKind;
        opt.dataset.matId = item.id || '';
        opt.dataset.subjectName = item.subject_name || '';
        opt.textContent = (item.topic_name ? '[' + item.topic_name + '] ' : '') + item.title;
        sel.appendChild(opt);
    });
    loadSelectedSplitPdf();
}

async function loadSelectedSplitPdf() {
    const wmPdf = document.getElementById('nexPdfWatermarkText');
    if (wmPdf) {
        <?php
            $wmIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
            if (strpos($wmIp, ',') !== false) { $wmIp = trim(explode(',', $wmIp)[0]); }
            $wmPhone = $this->session->userdata('contact') ?: ($this->session->userdata('mobile') ?: $this->session->userdata('name'));
        ?>
        wmPdf.textContent = '<?= html_escape(trim($wmPhone . ($wmIp ? " • " . $wmIp : ""))) ?>';
    }
    const sel = document.getElementById('nexPdfSelect');
    const frame = document.getElementById('nexPdfFrame');
    const saveBtn = document.getElementById('nexSplitSavePdfBtn');
    if (!sel || !frame) return;
    const url = sel.value || '';
    if (!url) { frame.src = 'about:blank'; if (saveBtn) saveBtn.style.display = 'none'; return; }

    const opt = sel.options[sel.selectedIndex];
    const pdfKey = opt ? ('pdf_' + (opt.dataset.matType || 'doc') + '_' + (opt.dataset.matId || '')) : '';

    if (window.nexeduDesktop && pdfKey) {
        saveBtn.style.display = 'inline-block';
        try {
            const allowed = await window.nexeduDesktop.isOfflineAllowed(pdfKey);
            if (allowed) {
                saveBtn.textContent = 'Downloaded ✓';
                saveBtn.style.background = '#047857';
                frame.src = 'nexedu-offline://material/' + encodeURIComponent(pdfKey) + '#toolbar=0&navpanes=0';
                return;
            }
        } catch (_) {}
        saveBtn.textContent = 'Download';
        saveBtn.style.background = '#1e3a8a';
    } else if (saveBtn) {
        saveBtn.style.display = 'none';
    }
    frame.src = url + (url.indexOf('#') === -1 ? '#toolbar=0&navpanes=0' : '');
}

async function saveCurrentSplitPdfOffline() {
    if (!window.nexeduDesktop) return;
    const wmPdf = document.getElementById('nexPdfWatermarkText');
    if (wmPdf) {
        <?php
            $wmIp = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? ''));
            if (strpos($wmIp, ',') !== false) { $wmIp = trim(explode(',', $wmIp)[0]); }
            $wmPhone = $this->session->userdata('contact') ?: ($this->session->userdata('mobile') ?: $this->session->userdata('name'));
        ?>
        wmPdf.textContent = '<?= html_escape(trim($wmPhone . ($wmIp ? " • " . $wmIp : ""))) ?>';
    }
    const sel = document.getElementById('nexPdfSelect');
    const saveBtn = document.getElementById('nexSplitSavePdfBtn');
    if (!sel || sel.selectedIndex < 0) return;
    const opt = sel.options[sel.selectedIndex];
    const pdfKey = 'pdf_' + (opt.dataset.matType || 'doc') + '_' + (opt.dataset.matId || '');
    const url = sel.value || '';
    if (!url || !pdfKey) return;
    saveBtn.disabled = true;
    saveBtn.textContent = 'Downloading...';
    try {
        await window.nexeduDesktop.downloadLecture({
            videoId: pdfKey,
            title: opt.textContent || 'Study PDF',
            batchName: 'Batch',
            subjectName: opt.dataset.subjectName || 'Subject',
            chapterName: (opt.dataset.matType || 'PDF').toUpperCase(),
            streamUrl: url,
            mimeType: 'application/pdf',
        });
        saveBtn.textContent = 'Downloaded ✓';
        saveBtn.style.background = '#047857';
        document.getElementById('nexPdfFrame').src = 'nexedu-offline://material/' + encodeURIComponent(pdfKey) + '#toolbar=0&navpanes=0';
    } catch (e) {
        saveBtn.textContent = 'Retry Download';
        alert('Offline PDF download failed: ' + (e && e.message ? e.message : 'Error'));
    } finally {
        saveBtn.disabled = false;
    }
}
</script>
