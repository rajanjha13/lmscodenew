<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$isTeacher = !empty($livekit_is_teacher);
$wsUrl = isset($livekit_ws_url) ? (string)$livekit_ws_url : '';
$lkToken = isset($livekit_token) ? (string)$livekit_token : '';
$lkRoom = isset($livekit_room) ? (string)$livekit_room : '';
$displayName = isset($display_name) ? (string)$display_name : ($isTeacher ? 'Teacher' : 'Student');
$batchLabel = isset($roomName) && $roomName !== '' ? (string)$roomName : 'Live Class';
$leaveUrl = isset($livekit_leave_url) ? (string)$livekit_leave_url : site_url();
$canPublish = !empty($livekit_can_publish) || !$isTeacher;
$batchId = isset($livekit_batch_id) ? (int)$livekit_batch_id : (int)$this->session->userdata('batch_id');
$studyMaterialsUrl = site_url('student_profile/study_materials_json');
$localSdkUrl = base_url('assets/js/livekit-client.umd.min.js');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo html_escape($batchLabel); ?> — Live Class</title>
  <script src="<?php echo html_escape($localSdkUrl); ?>"></script>
  <script>
    if (!window.LivekitClient) {
      document.write('<script src="https://cdn.jsdelivr.net/npm/livekit-client@2/dist/livekit-client.umd.min.js"><\/script>');
    }
  </script>
  <style>
    * { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: "Google Sans", Roboto, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
      background: #202124;
      color: #e8eaed;
      height: 100vh;
      display: flex;
      flex-direction: column;
      overflow: hidden;
    }

    /* Top Meet Bar (auto-hides on student full-screen stage) */
    .gm-topbar {
      height: 52px;
      padding: 0 20px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-shrink: 0;
      background: #202124;
      transition: opacity .25s ease, transform .25s ease;
    }
    body.student-fs .gm-topbar {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      z-index: 20;
      background: linear-gradient(to bottom, rgba(15, 16, 18, 0.82), transparent);
    }
    body.student-fs .gm-main {
      padding: 0;
    }
    body.student-fs .gm-stage-wrap {
      border-radius: 0;
    }
    body.student-fs .gm-controls {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      z-index: 20;
      background: linear-gradient(to top, rgba(15, 16, 18, 0.88), transparent);
    }
    body.student-fs.controls-hidden .gm-topbar {
      opacity: 0;
      transform: translateY(-100%);
      pointer-events: none;
    }
    body.student-fs.controls-hidden .gm-controls {
      opacity: 0;
      transform: translateY(100%);
      pointer-events: none;
    }
    .gm-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
    }
    .gm-live-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(234, 67, 53, 0.16);
      color: #f28b82;
      border: 1px solid rgba(234, 67, 53, 0.35);
      border-radius: 999px;
      padding: 4px 10px;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: .3px;
      flex-shrink: 0;
    }
    .gm-live-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #ea4335;
      box-shadow: 0 0 8px #ea4335;
    }
    .gm-title {
      font-size: 15px;
      font-weight: 600;
      color: #e8eaed;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .gm-top-right {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }
    .gm-chip {
      font-size: 12px;
      font-weight: 500;
      padding: 5px 11px;
      border-radius: 999px;
      background: #303134;
      color: #bdc1c6;
      white-space: nowrap;
    }

    /* Main Workspace */
    .gm-main {
      flex: 1;
      display: flex;
      min-height: 0;
      padding: 0 16px 8px;
      gap: 14px;
      position: relative;
    }
    .gm-stage-wrap {
      flex: 1;
      background: #000;
      border-radius: 14px;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      min-width: 0;
    }
    #stageVideoContainer {
      width: 100%;
      height: 100%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    /* Keep 16:9 OBS / teacher video uncropped */
    #stageVideoContainer video {
      width: 100%;
      height: 100%;
      object-fit: contain !important;
      background: #000;
    }
    .gm-placeholder {
      text-align: center;
      color: #9aa0a6;
      padding: 28px;
      max-width: 440px;
    }
    .gm-placeholder h3 {
      color: #e8eaed;
      margin-bottom: 8px;
      font-size: 18px;
      font-weight: 600;
    }
    .gm-watermark {
      position: absolute;
      right: 16px;
      bottom: 14px;
      font-size: 12px;
      font-weight: 600;
      color: rgba(255, 255, 255, 0.35);
      pointer-events: none;
      user-select: none;
    }
    .gm-audio-banner {
      position: absolute;
      top: 16px;
      left: 50%;
      transform: translateX(-50%);
      z-index: 15;
      background: #1a73e8;
      color: #fff;
      border: 0;
      padding: 9px 18px;
      border-radius: 999px;
      font-weight: 600;
      font-size: 13px;
      cursor: pointer;
      display: none;
      box-shadow: 0 6px 20px rgba(0, 0, 0, .45);
    }

    /* Side Drawers (PDF Split + Chat) */
    .gm-drawer {
      width: 360px;
      background: #2d2e30;
      border: 1px solid #3c4043;
      border-radius: 14px;
      display: flex;
      flex-direction: column;
      flex-shrink: 0;
      overflow: hidden;
    }
    .gm-drawer.pdf-wide { width: 44%; min-width: 360px; max-width: 620px; }
    .gm-drawer.hidden { display: none; }
    .gm-drawer-head {
      padding: 13px 16px;
      border-bottom: 1px solid #3c4043;
      display: flex;
      align-items: center;
      justify-content: space-between;
      font-weight: 600;
      font-size: 14px;
      color: #e8eaed;
    }
    .gm-icon-x {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      border: 0;
      background: transparent;
      color: #9aa0a6;
      cursor: pointer;
      font-size: 18px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }
    .gm-icon-x:hover { background: #3c4043; color: #fff; }

    /* Chat */
    .gm-chat-list {
      flex: 1;
      overflow-y: auto;
      padding: 14px;
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .gm-chat-msg {
      background: #3c4043;
      border-radius: 12px;
      padding: 9px 12px;
      font-size: 13px;
      line-height: 1.4;
    }
    .gm-chat-msg.self { background: #1e3a5f; }
    .gm-chat-meta {
      font-size: 11px;
      color: #8ab4f8;
      font-weight: 600;
      margin-bottom: 3px;
      display: flex;
      justify-content: space-between;
    }
    .gm-chat-form {
      padding: 10px 12px;
      border-top: 1px solid #3c4043;
      display: flex;
      gap: 8px;
      background: #292a2d;
    }
    .gm-chat-form input {
      flex: 1;
      background: #3c4043;
      border: 1px solid #5f6368;
      border-radius: 999px;
      padding: 9px 14px;
      color: #e8eaed;
      font-size: 13px;
      outline: none;
    }
    .gm-chat-form input:focus { border-color: #8ab4f8; }
    .gm-chat-form button {
      background: #8ab4f8;
      color: #202124;
      border: 0;
      border-radius: 999px;
      padding: 0 16px;
      font-weight: 700;
      font-size: 13px;
      cursor: pointer;
    }

    /* Split PDF */
    .gm-pdf-bar {
      padding: 10px 12px;
      border-bottom: 1px solid #3c4043;
      display: flex;
      flex-direction: column;
      gap: 8px;
      background: #292a2d;
    }
    .gm-pdf-tabs { display: flex; gap: 6px; }
    .gm-pdf-tab {
      flex: 1;
      border: 0;
      background: #3c4043;
      color: #e8eaed;
      padding: 7px 10px;
      border-radius: 8px;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
    }
    .gm-pdf-tab.active { background: #8ab4f8; color: #202124; }
    .gm-pdf-sel {
      width: 100%;
      background: #3c4043;
      color: #e8eaed;
      border: 1px solid #5f6368;
      border-radius: 8px;
      padding: 7px 10px;
      font-size: 12px;
    }
    .gm-pdf-frame-wrap {
      flex: 1;
      position: relative;
      background: #17181a;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .gm-pdf-frame-wrap iframe {
      width: 100%;
      height: 100%;
      border: 0;
      background: #fff;
    }
    .gm-pdf-empty {
      position: absolute;
      color: #9aa0a6;
      font-size: 13px;
      text-align: center;
      padding: 20px;
    }

    /* Google Meet Bottom Control Bar */
    .gm-controls {
      height: 76px;
      padding: 0 20px;
      background: #202124;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-shrink: 0;
      transition: opacity .25s ease, transform .25s ease;
    }
    .gm-ctrl-left, .gm-ctrl-center, .gm-ctrl-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .gm-ctrl-left { min-width: 160px; }
    .gm-ctrl-right { min-width: 160px; justify-content: flex-end; }
    .gm-select {
      background: #303134;
      color: #e8eaed;
      border: 1px solid #3c4043;
      border-radius: 999px;
      padding: 7px 12px;
      font-size: 12px;
      max-width: 170px;
      outline: none;
    }
    .gm-circle-btn {
      width: 46px;
      height: 46px;
      border-radius: 50%;
      border: 0;
      background: #3c4043;
      color: #e8eaed;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      position: relative;
      transition: background .15s, transform .1s;
    }
    .gm-circle-btn:hover { background: #4a4e52; }
    .gm-circle-btn:active { transform: scale(.96); }
    .gm-circle-btn.off { background: #ea4335; color: #fff; }
    .gm-circle-btn.on-blue { background: #8ab4f8; color: #202124; }
    .gm-circle-btn svg { width: 20px; height: 20px; fill: currentColor; }
    .gm-pill-btn {
      height: 44px;
      padding: 0 16px;
      border-radius: 999px;
      border: 0;
      background: #3c4043;
      color: #e8eaed;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      position: relative;
    }
    .gm-pill-btn:hover { background: #4a4e52; }
    .gm-pill-btn.on-blue { background: #8ab4f8; color: #202124; }
    .gm-leave-btn {
      height: 44px;
      padding: 0 20px;
      border-radius: 999px;
      border: 0;
      background: #ea4335;
      color: #fff;
      font-size: 13px;
      font-weight: 700;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }
    .gm-leave-btn:hover { background: #d93025; }
    .gm-badge {
      position: absolute;
      top: -3px;
      right: -3px;
      min-width: 18px;
      height: 18px;
      border-radius: 999px;
      background: #1a73e8;
      color: #fff;
      font-size: 10px;
      font-weight: 700;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 0 4px;
    }

    /* Floating Reactions + Popover + Poll Card */
    .gm-react-layer { position: absolute; inset: 0; pointer-events: none; overflow: hidden; z-index: 18; }
    .gm-react-float {
      position: absolute;
      bottom: 84px;
      font-size: 30px;
      animation: gmFloatUp 2.4s ease-out forwards;
      text-shadow: 0 4px 12px rgba(0,0,0,.5);
    }
    @keyframes gmFloatUp {
      0% { transform: translateY(0) scale(.8); opacity: 0; }
      15% { opacity: 1; transform: translateY(-20px) scale(1.1); }
      100% { transform: translateY(-220px) scale(1); opacity: 0; }
    }
    .gm-react-bar {
      position: fixed;
      bottom: 84px;
      left: 50%;
      transform: translateX(-50%);
      background: #2d2e30;
      border: 1px solid #3c4043;
      border-radius: 999px;
      padding: 6px 10px;
      display: none;
      gap: 6px;
      z-index: 30;
      box-shadow: 0 8px 24px rgba(0,0,0,.45);
    }
    .gm-react-bar.open { display: flex; }
    .gm-react-bar button {
      background: transparent; border: 0; font-size: 20px; cursor: pointer;
      width: 36px; height: 36px; border-radius: 50%;
    }
    .gm-react-bar button:hover { background: #3c4043; }
    .gm-poll-card {
      position: fixed;
      top: 64px;
      left: 16px;
      width: 310px;
      max-width: calc(100vw - 32px);
      background: #2d2e30;
      border: 1px solid #3c4043;
      border-radius: 14px;
      padding: 14px;
      z-index: 28;
      display: none;
      box-shadow: 0 12px 32px rgba(0,0,0,.5);
    }
    .gm-poll-card.open { display: block; }
    .gm-poll-opt {
      width: 100%; text-align: left; background: #3c4043; color: #e8eaed;
      border: 1px solid #5f6368; border-radius: 8px; padding: 8px 10px;
      margin-top: 6px; font-size: 12px; cursor: pointer;
      display: flex; justify-content: space-between; align-items: center;
    }
    .gm-poll-opt.voted { border-color: #8ab4f8; background: rgba(138,180,248,.18); }
    .gm-ended-toast {
      position: fixed; inset: 0; background: rgba(15,16,18,.92); z-index: 50;
      display: none; align-items: center; justify-content: center; flex-direction: column; gap: 10px;
      color: #fff; font-size: 18px; font-weight: 600;
    }
    .gm-ended-toast.open { display: flex; }

    @media (max-width: 900px) {
      .gm-ctrl-left { display: none; }
      .gm-ctrl-right { min-width: auto; }
      .gm-drawer { position: absolute; right: 12px; top: 0; bottom: 8px; z-index: 25; width: calc(100% - 24px); max-width: 420px; }
      .gm-drawer.pdf-wide { width: calc(100% - 24px); max-width: none; }
    }
  </style>
</head>
<body class="<?php echo $isTeacher ? '' : 'student-fs'; ?>">
  <div class="gm-topbar">
    <div class="gm-brand">
      <span class="gm-live-badge"><span class="gm-live-dot"></span>LIVE</span>
      <span class="gm-title"><?php echo html_escape($batchLabel); ?></span>
      <span class="gm-chip" id="statusPill">Connecting…</span>
    </div>
    <div class="gm-top-right">
      <span class="gm-chip" id="timerPill">00:00</span>
      <div style="position:relative;display:inline-block;">
        <button type="button" class="gm-chip" id="participantPill" title="Click to view joined students" style="cursor:pointer;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.08);color:#fff;">1 online</button>
        <div id="participantsPopover" style="display:none;position:absolute;top:110%;right:0;min-width:220px;max-height:300px;overflow-y:auto;background:#1e293b;border:1px solid rgba(255,255,255,0.15);border-radius:12px;padding:10px 12px;box-shadow:0 12px 30px rgba(0,0,0,0.45);z-index:9999;color:#f8fafc;font-size:13px;">
          <div style="font-weight:700;margin-bottom:8px;padding-bottom:6px;border-bottom:1px solid rgba(255,255,255,0.12);">Joined Students (<span id="participantsCount">0</span>)</div>
          <div id="participantsList" style="display:flex;flex-direction:column;gap:6px;"></div>
        </div>
      </div>
    </div>
  </div>

  <div class="gm-main">
    <div class="gm-stage-wrap">
      <button id="btnUnlockAudio" class="gm-audio-banner" type="button">Tap to enable class audio</button>
      <div id="stageVideoContainer">
        <div class="gm-placeholder" id="stagePlaceholder">
          <h3><?php echo $isTeacher ? 'Starting your HD camera &amp; mic…' : 'Waiting for teacher stream…'; ?></h3>
          <p id="stageHint">
            <?php echo $isTeacher
              ? 'Your last selected camera (e.g. OBS Virtual Camera) and microphone turn on automatically.'
              : 'Your teacher’s video and audio will appear here automatically.'; ?>
          </p>
        </div>
      </div>
      <div class="gm-watermark"><?php echo html_escape($displayName); ?></div>
      <div class="gm-react-layer" id="reactLayer"></div>
      <div id="audioBin" style="display:none;"></div>
    </div>

    <div class="gm-ended-toast" id="endedOverlay">
      <div>Class Ended</div>
      <div style="font-size:13px;color:#9aa0a6;">Redirecting you back…</div>
    </div>

    <div class="gm-poll-card" id="pollCard">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:6px;">
        <span style="font-size:12px;font-weight:700;color:#8ab4f8;">LIVE POLL</span>
        <button type="button" id="btnClosePoll" style="background:none;border:0;color:#9aa0a6;cursor:pointer;font-size:16px;">&times;</button>
      </div>
      <div id="pollQuestion" style="font-size:13px;font-weight:600;margin-bottom:6px;"></div>
      <div id="pollOptions"></div>
    </div>

    <div class="gm-react-bar" id="reactBar">
      <button type="button" data-emoji="👍">👍</button>
      <button type="button" data-emoji="❤️">❤️</button>
      <button type="button" data-emoji="😂">😂</button>
      <button type="button" data-emoji="👏">👏</button>
      <button type="button" data-emoji="🔥">🔥</button>
      <button type="button" data-emoji="✋">✋</button>
    </div>

    <?php if (!$isTeacher): ?>
    <aside class="gm-drawer pdf-wide hidden" id="pdfPanel">
      <div class="gm-drawer-head">
        <span>Books / Notes / Homework</span>
        <button class="gm-icon-x" id="btnClosePdf" type="button" title="Close">&times;</button>
      </div>
      <div class="gm-pdf-bar">
        <div class="gm-pdf-tabs">
          <button type="button" class="gm-pdf-tab active" data-kind="books">Books</button>
          <button type="button" class="gm-pdf-tab" data-kind="notes">Notes</button>
          <button type="button" class="gm-pdf-tab" data-kind="homeworks">Homework</button>
        </div>
        <select id="pdfItemSelect" class="gm-pdf-sel">
          <option value="">Loading materials…</option>
        </select>
      </div>
      <div class="gm-pdf-frame-wrap">
        <div class="gm-pdf-empty" id="pdfEmptyMsg">Select a Book, Note, or Homework PDF above.</div>
        <iframe id="pdfFrame" src="about:blank" style="display:none;"></iframe>
      </div>
    </aside>
    <?php endif; ?>

    <aside class="gm-drawer hidden" id="chatPanel">
      <div class="gm-drawer-head">
        <span>In-call messages</span>
        <button class="gm-icon-x" id="btnCloseChat" type="button" title="Close">&times;</button>
      </div>
      <div class="gm-chat-list" id="chatList"></div>
      <form class="gm-chat-form" id="chatForm">
        <input type="text" id="chatInput" placeholder="Send a message to everyone" maxlength="400" autocomplete="off">
        <button type="submit">Send</button>
      </form>
    </aside>
    <?php if ($isTeacher): ?>
    <aside class="gm-drawer hidden" id="participantsDrawer">
      <div class="gm-drawer-head">
        <span>Participants (<span id="participantsDrawerCount">0</span>)</span>
        <button class="gm-icon-x" type="button" id="btnCloseParticipants" title="Close">&times;</button>
      </div>
      <div style="padding:10px 12px;border-bottom:1px solid rgba(255,255,255,0.1);display:flex;flex-wrap:wrap;gap:6px;">
        <button type="button" id="btnMuteAll" style="flex:1 1 48%;padding:7px 8px;border-radius:8px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.08);color:#fff;font-size:12px;font-weight:600;cursor:pointer;">Mute All</button>
        <button type="button" id="btnLockMic" style="flex:1 1 48%;padding:7px 8px;border-radius:8px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.08);color:#fff;font-size:12px;font-weight:600;cursor:pointer;">Block Unmute: OFF</button>
        <button type="button" id="btnLockChat" style="flex:1 1 100%;padding:7px 8px;border-radius:8px;border:1px solid rgba(255,255,255,0.16);background:rgba(255,255,255,0.08);color:#fff;font-size:12px;font-weight:600;cursor:pointer;">Block Chat: OFF</button>
      </div>
      <div id="participantsDrawerList" style="flex:1;overflow-y:auto;padding:10px 12px;display:flex;flex-direction:column;gap:8px;">
        <div style="color:#94a3b8;font-size:12px;">No students joined yet</div>
      </div>
    </aside>
    <?php endif; ?>
  </div>

  <div class="gm-controls">
    <div class="gm-ctrl-left">
      <?php if ($isTeacher): ?>
        <select id="cameraSelect" class="gm-select" title="Camera">
          <option value="">Default Camera</option>
        </select>
        <select id="micSelect" class="gm-select" title="Microphone">
          <option value="">Default Mic</option>
        </select>
      <?php endif; ?>
    </div>

    <div class="gm-ctrl-center">
      <!-- Mic Button (Google Meet icon + slash when off) -->
      <button class="gm-circle-btn <?php echo $isTeacher ? '' : 'off'; ?>" id="btnMic" type="button" title="Toggle Microphone">
        <svg id="iconMicOn" viewBox="0 0 24 24" style="<?php echo $isTeacher ? '' : 'display:none;'; ?>"><path d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3zm5.91-3c-.49 0-.9.36-.98.85C16.52 14.2 14.47 16 12 16s-4.52-1.8-4.93-4.15c-.08-.49-.49-.85-.98-.85-.61 0-1.09.54-1 1.14.49 3 2.89 5.35 5.91 5.78V20c0 .55.45 1 1 1s1-.45 1-1v-2.08c3.02-.43 5.42-2.78 5.91-5.78.1-.6-.39-1.14-1-1.14z"/></svg>
        <svg id="iconMicOff" viewBox="0 0 24 24" style="<?php echo $isTeacher ? 'display:none;' : ''; ?>"><path d="M19 11h-1.7c0 .74-.16 1.43-.43 2.05l1.23 1.23c.56-.98.9-2.09.9-3.28zm-4.02.17c0-.06.02-.11.02-.17V5c0-1.66-1.34-3-3-3S9 3.34 9 5v.18l5.98 5.99zM4.27 3L3 4.27l6.01 6.01V11c0 1.66 1.33 3 2.99 3 .22 0 .44-.03.65-.08l1.66 1.66c-.71.33-1.5.52-2.31.52-2.76 0-5.3-2.1-5.3-5.1H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c.91-.13 1.77-.45 2.54-.9L19.73 21 21 19.73 4.27 3z"/></svg>
      </button>

      <?php if ($isTeacher): ?>
      <button class="gm-circle-btn" id="btnCam" type="button" title="Toggle Camera">
        <svg id="iconCamOn" viewBox="0 0 24 24"><path d="M17 10.5V7c0-.55-.45-1-1-1H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.55 0 1-.45 1-1v-3.5l4 4v-11l-4 4z"/></svg>
        <svg id="iconCamOff" viewBox="0 0 24 24" style="display:none;"><path d="M21 6.5l-4 4V7c0-.55-.45-1-1-1H9.82L21 17.18V6.5zM3.27 2L2 3.27 4.73 6H4c-.55 0-1 .45-1 1v10c0 .55.45 1 1 1h12c.21 0 .39-.08.54-.18L19.73 21 21 19.73 3.27 2z"/></svg>
      </button>
      <button class="gm-circle-btn" id="btnScreen" type="button" title="Share Screen">
        <svg viewBox="0 0 24 24"><path d="M20 18c1.1 0 1.99-.9 1.99-2L22 6c0-1.1-.9-2-2-2H4c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2H0v2h24v-2h-4zM4 16V6h16v10.01L4 16zm9-6.87c-3.89.54-5.44 3.2-6 5.87 1.39-1.87 3.22-2.72 6-2.72v2.19l4-3.74L13 7v2.13z"/></svg>
      </button>
      <?php endif; ?>

      <?php if (!$isTeacher): ?>
      <button class="gm-pill-btn" id="btnTogglePdf" type="button" title="Open Books / Notes / Homework PDF">
        <svg style="width:18px;height:18px;fill:currentColor;" viewBox="0 0 24 24"><path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 1.99 2H18c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/></svg>
        <span>PDF / Notes</span>
      </button>
      <?php endif; ?>

      <?php if ($isTeacher): ?>
      <button class="gm-pill-btn" id="btnNewPoll" type="button" title="Create Live Poll">Poll</button>
      <?php endif; ?>

      <button class="gm-circle-btn" id="btnReact" type="button" title="Send Reaction">
        <svg viewBox="0 0 24 24"><path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm3.5-9c.83 0 1.5-.67 1.5-1.5S16.33 8 15.5 8 14 8.67 14 9.5s.67 1.5 1.5 1.5zm-7 0c.83 0 1.5-.67 1.5-1.5S9.33 8 8.5 8 7 8.67 7 9.5 7.67 11 8.5 11zm3.5 6.5c2.33 0 4.31-1.46 5.11-3.5H6.89c.8 2.04 2.78 3.5 5.11 3.5z"/></svg>
      </button>

      <button class="gm-circle-btn" id="btnToggleChat" type="button" title="Chat">
        <svg viewBox="0 0 24 24"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm0 14H6l-2 2V4h16v12z"/></svg>
        <span class="gm-badge" id="chatBadge">0</span>
      </button>
      <?php if ($isTeacher): ?>
      <button class="gm-circle-btn" id="btnToggleParticipants" type="button" title="Participants &amp; Controls">
        <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      </button>
      <?php endif; ?>

      <button class="gm-circle-btn" id="btnFullscreen" type="button" title="Fullscreen">
        <svg viewBox="0 0 24 24"><path d="M7 14H5v5h5v-2H7v-3zm-2-4h2V7h3V5H5v5zm12 7h-3v2h5v-5h-2v3zM14 5v2h3v3h2V5h-5z"/></svg>
      </button>
    </div>

    <div class="gm-ctrl-right">
      <button class="gm-leave-btn" id="btnLeave" type="button">
        <span><?php echo $isTeacher ? 'End Class' : 'Leave'; ?></span>
      </button>
    </div>
  </div>

  <script>
    (function () {
      const CONFIG = {
        wsUrl: <?php echo json_encode($wsUrl); ?>,
        token: <?php echo json_encode($lkToken); ?>,
        roomName: <?php echo json_encode((string)($livekit_room ?? '')); ?>,
        moderateUrl: <?php echo json_encode(site_url('teacher_profile/livekit_moderate')); ?>,
        isTeacher: <?php echo $isTeacher ? 'true' : 'false'; ?>,
        canPublish: <?php echo $canPublish ? 'true' : 'false'; ?>,
        displayName: <?php echo json_encode($displayName); ?>,
        leaveUrl: <?php echo json_encode($leaveUrl); ?>,
        batchId: <?php echo (int)$batchId; ?>,
        studyMaterialsUrl: <?php echo json_encode($studyMaterialsUrl); ?>,
      };

      const CAM_STORE_KEY = 'nexedu_lk_cam_id';
      const MIC_STORE_KEY = 'nexedu_lk_mic_id';

      const LK = window.LivekitClient;
      const statusPill = document.getElementById('statusPill');

      // Auto-hide controls after 4s of inactivity for students; tap/click/move reveals them
      if (!CONFIG.isTeacher) {
        let hideTimer = null;
        function showControlsTemporarily() {
          document.body.classList.remove('controls-hidden');
          if (hideTimer) clearTimeout(hideTimer);
          hideTimer = setTimeout(function () {
            const chatOpen = chatPanel && !chatPanel.classList.contains('hidden');
            const pdfEl = document.getElementById('pdfPanel');
            const pdfOpen = pdfEl && !pdfEl.classList.contains('hidden');
            if (!chatOpen && !pdfOpen) {
              document.body.classList.add('controls-hidden');
            }
          }, 4000);
        }
        ['mousemove', 'mousedown', 'touchstart', 'keydown'].forEach(function (ev) {
          document.addEventListener(ev, showControlsTemporarily, { passive: true });
        });
        showControlsTemporarily();
      }
      const timerPill = document.getElementById('timerPill');
      const participantPill = document.getElementById('participantPill');
      const stageContainer = document.getElementById('stageVideoContainer');
      const stagePlaceholder = document.getElementById('stagePlaceholder');
      const audioBin = document.getElementById('audioBin');
      const btnUnlockAudio = document.getElementById('btnUnlockAudio');
      const chatPanel = document.getElementById('chatPanel');
      const chatList = document.getElementById('chatList');
      const chatForm = document.getElementById('chatForm');
      const chatInput = document.getElementById('chatInput');
      const chatBadge = document.getElementById('chatBadge');
      const btnToggleChat = document.getElementById('btnToggleChat');

      // Live timer
      const startedAt = Date.now();
      setInterval(function () {
        const sec = Math.floor((Date.now() - startedAt) / 1000);
        const m = String(Math.floor(sec / 60)).padStart(2, '0');
        const s = String(sec % 60).padStart(2, '0');
        if (timerPill) timerPill.textContent = m + ':' + s;
      }, 1000);

      if (!LK || !CONFIG.wsUrl || !CONFIG.token) {
        statusPill.textContent = 'Configuration missing';
        return;
      }

      const room = new LK.Room({
        adaptiveStream: false,
        dynacast: true,
        publishDefaults: {
          simulcast: true,
          videoCodec: 'h264',
          videoEncoding: { maxBitrate: 4500000, maxFramerate: 30 },
          screenShareEncoding: { maxBitrate: 4500000, maxFramerate: 25 },
          degradationPreference: 'maintain-resolution',
        },
      });

      let localVideoTrack = null;
      let localAudioTrack = null;
      let screenEnabled = false;
      let unreadChat = 0;

      const participantsPopover = document.getElementById('participantsPopover');
      const participantsList = document.getElementById('participantsList');
      const participantsCount = document.getElementById('participantsCount');
      if (participantPill && participantsPopover) {
        participantPill.addEventListener('click', function (e) {
          e.stopPropagation();
          participantsPopover.style.display = participantsPopover.style.display === 'none' ? 'block' : 'none';
        });
        document.addEventListener('click', function () {
          participantsPopover.style.display = 'none';
        });
        participantsPopover.addEventListener('click', function (e) {
          e.stopPropagation();
        });
      }

      const participantsDrawer = document.getElementById('participantsDrawer');
      const participantsDrawerList = document.getElementById('participantsDrawerList');
      const participantsDrawerCount = document.getElementById('participantsDrawerCount');
      const btnToggleParticipants = document.getElementById('btnToggleParticipants');
      const btnCloseParticipants = document.getElementById('btnCloseParticipants');
      const btnMuteAll = document.getElementById('btnMuteAll');
      const btnLockMic = document.getElementById('btnLockMic');
      const btnLockChat = document.getElementById('btnLockChat');
      let micLockedByTeacher = false;
      let chatLockedByTeacher = false;

      function sendModCommand(payloadObj) {
        try {
          const bytes = new TextEncoder().encode(JSON.stringify(payloadObj));
          room.localParticipant.publishData(bytes, { reliable: true });
        } catch (e) {}
      }
      function postServerMod(params) {
        if (!CONFIG.isTeacher || !CONFIG.moderateUrl || !CONFIG.roomName) return;
        try {
          const body = new URLSearchParams(Object.assign({ room: CONFIG.roomName }, params));
          const lkCsrfName = <?php echo json_encode($this->security->get_csrf_token_name()); ?>;
          const lkCsrfMatch = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
          const lkCsrfVal = lkCsrfMatch ? decodeURIComponent(lkCsrfMatch[1]) : <?php echo json_encode($this->security->get_csrf_hash()); ?>;
          if (lkCsrfVal && !body.has(lkCsrfName)) body.set(lkCsrfName, lkCsrfVal);
          fetch(CONFIG.moderateUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
          }).catch(function () {});
        } catch (e) {}
      }

      if (btnToggleParticipants && participantsDrawer) {
        btnToggleParticipants.addEventListener('click', function () {
          const isHidden = participantsDrawer.classList.toggle('hidden');
          btnToggleParticipants.classList.toggle('on-blue', !isHidden);
          if (!isHidden && chatPanel) {
            chatPanel.classList.add('hidden');
            if (btnToggleChat) btnToggleChat.classList.remove('on-blue');
          }
        });
      }
      if (btnCloseParticipants && participantsDrawer) {
        btnCloseParticipants.addEventListener('click', function () {
          participantsDrawer.classList.add('hidden');
          if (btnToggleParticipants) btnToggleParticipants.classList.remove('on-blue');
        });
      }
      if (btnMuteAll) {
        btnMuteAll.addEventListener('click', function () {
          sendModCommand({ type: 'mod_mute_all' });
          postServerMod({ action: 'mute_all' });
        });
      }
      if (btnLockMic) {
        btnLockMic.addEventListener('click', function () {
          micLockedByTeacher = !micLockedByTeacher;
          btnLockMic.textContent = 'Block Unmute: ' + (micLockedByTeacher ? 'ON' : 'OFF');
          btnLockMic.style.background = micLockedByTeacher ? '#dc2626' : 'rgba(255,255,255,0.08)';
          sendModCommand({ type: 'mod_lock_mic', locked: micLockedByTeacher });
          postServerMod({ action: 'permissions', mic_locked: micLockedByTeacher ? '1' : '0', chat_locked: chatLockedByTeacher ? '1' : '0' });
        });
      }
      if (btnLockChat) {
        btnLockChat.addEventListener('click', function () {
          chatLockedByTeacher = !chatLockedByTeacher;
          btnLockChat.textContent = 'Block Chat: ' + (chatLockedByTeacher ? 'ON' : 'OFF');
          btnLockChat.style.background = chatLockedByTeacher ? '#dc2626' : 'rgba(255,255,255,0.08)';
          sendModCommand({ type: 'mod_lock_chat', locked: chatLockedByTeacher });
          postServerMod({ action: 'permissions', mic_locked: micLockedByTeacher ? '1' : '0', chat_locked: chatLockedByTeacher ? '1' : '0' });
        });
      }
      if (participantsDrawerList) {
        participantsDrawerList.addEventListener('click', function (e) {
          const btn = e.target.closest('[data-kick]');
          if (!btn) return;
          const targetId = btn.getAttribute('data-kick');
          if (targetId && confirm('Remove this student from the live class?')) {
            sendModCommand({ type: 'mod_kick', targetIdentity: targetId });
            postServerMod({ action: 'kick', identity: targetId });
          }
        });
      }

      function updateParticipants() {
        const remoteCount = room.remoteParticipants.size;
        participantPill.textContent = (1 + remoteCount) + ' online';
        if (participantsCount) participantsCount.textContent = String(remoteCount);
        if (participantsDrawerCount) participantsDrawerCount.textContent = String(remoteCount);
        if (participantsList) {
          if (remoteCount === 0) {
            participantsList.innerHTML = '<div style="color:#94a3b8;font-size:12px;">No students joined yet</div>';
          } else {
            const items = [];
            room.remoteParticipants.forEach(function (p) {
              const displayName = (p.name || p.identity || 'Student').replace(/</g, '&lt;').replace(/>/g, '&gt;');
              items.push('<div style="display:flex;align-items:center;gap:8px;"><span style="width:8px;height:8px;border-radius:50%;background:#22c55e;flex-shrink:0;"></span><span>' + displayName + '</span></div>');
            });
            participantsList.innerHTML = items.join('');
          }
        }
        if (participantsDrawerList) {
          if (remoteCount === 0) {
            participantsDrawerList.innerHTML = '<div style="color:#94a3b8;font-size:12px;">No students joined yet</div>';
          } else {
            const rows = [];
            room.remoteParticipants.forEach(function (p) {
              const displayName = (p.name || p.identity || 'Student').replace(/</g, '&lt;').replace(/>/g, '&gt;');
              const safeId = String(p.identity || '').replace(/"/g, '&quot;');
              rows.push('<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 8px;border-radius:8px;background:rgba(255,255,255,0.05);"><span style="font-size:13px;color:#f8fafc;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">' + displayName + '</span><button type="button" data-kick="' + safeId + '" style="padding:3px 8px;border-radius:6px;border:0;background:#dc2626;color:#fff;font-size:11px;font-weight:600;cursor:pointer;flex-shrink:0;">Remove</button></div>');
            });
            participantsDrawerList.innerHTML = rows.join('');
          }
        }
      }

      function renderTrackToStage(track) {
        stageContainer.innerHTML = '';
        const el = track.attach();
        el.playsInline = true;
        el.autoplay = true;
        stageContainer.appendChild(el);
      }

      function restorePlaceholderIfEmpty() {
        if (!stageContainer.querySelector('video') && stagePlaceholder) {
          stageContainer.innerHTML = '';
          stageContainer.appendChild(stagePlaceholder);
        }
      }

      room.on(LK.RoomEvent.TrackSubscribed, function (track, publication) {
        if (track.kind === LK.Track.Kind.Video) {
          if (publication && typeof publication.setVideoQuality === 'function' && LK.VideoQuality) {
            try { publication.setVideoQuality(LK.VideoQuality.HIGH); } catch (e) {}
          }
          renderTrackToStage(track);
        } else if (track.kind === LK.Track.Kind.Audio) {
          const el = track.attach();
          el.autoplay = true;
          audioBin.appendChild(el);
        }
      });

      room.on(LK.RoomEvent.TrackUnsubscribed, function (track) {
        track.detach().forEach(function (el) { el.remove(); });
        restorePlaceholderIfEmpty();
      });

      function leaveBecauseClassEnded() {
        if (CONFIG.isTeacher) return;
        const ov = document.getElementById('endedOverlay');
        if (ov) ov.classList.add('open');
        setTimeout(async function () {
          try { await room.disconnect(); } catch (e) {}
          window.location.href = CONFIG.leaveUrl;
        }, 1600);
      }

      room.on(LK.RoomEvent.ParticipantConnected, function () {
        updateParticipants();
        if (CONFIG.isTeacher && (micLockedByTeacher || chatLockedByTeacher)) {
          setTimeout(function () {
            if (micLockedByTeacher) sendModCommand({ type: 'mod_lock_mic', locked: true });
            if (chatLockedByTeacher) sendModCommand({ type: 'mod_lock_chat', locked: true });
            postServerMod({ action: 'permissions', mic_locked: micLockedByTeacher ? '1' : '0', chat_locked: chatLockedByTeacher ? '1' : '0' });
          }, 800);
        }
      });
      room.on(LK.RoomEvent.ParticipantDisconnected, function (participant) {
        updateParticipants();
        const id = participant && participant.identity ? String(participant.identity) : '';
        if (!CONFIG.isTeacher && (id.indexOf('teacher_') === 0 || id.indexOf('admin_') === 0)) {
          leaveBecauseClassEnded();
        }
      });
      room.on(LK.RoomEvent.AudioPlaybackStatusChanged, function () {
        btnUnlockAudio.style.display = room.canPlaybackAudio ? 'none' : 'block';
      });
      btnUnlockAudio.addEventListener('click', function () {
        room.startAudio().then(function () { btnUnlockAudio.style.display = 'none'; });
      });

      // Chat
      function appendChat(sender, text, isSelf) {
        const div = document.createElement('div');
        div.className = 'gm-chat-msg' + (isSelf ? ' self' : '');
        const now = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        div.innerHTML = '<div class="gm-chat-meta"><span></span><span>' + now + '</span></div><div class="gm-chat-body"></div>';
        div.querySelector('.gm-chat-meta span').textContent = sender || 'Participant';
        div.querySelector('.gm-chat-body').textContent = text;
        chatList.appendChild(div);
        chatList.scrollTop = chatList.scrollHeight;
        if (chatPanel.classList.contains('hidden') && !isSelf) {
          unreadChat++;
          chatBadge.textContent = unreadChat > 9 ? '9+' : String(unreadChat);
          chatBadge.style.display = 'inline-flex';
        }
      }

      // Reactions & Polls
      const reactLayer = document.getElementById('reactLayer');
      const reactBar = document.getElementById('reactBar');
      const btnReact = document.getElementById('btnReact');
      const pollCard = document.getElementById('pollCard');
      const pollQuestion = document.getElementById('pollQuestion');
      const pollOptions = document.getElementById('pollOptions');
      let activePoll = null;
      let myPollVote = -1;

      function spawnReaction(emoji) {
        if (!reactLayer || !emoji) return;
        const el = document.createElement('div');
        el.className = 'gm-react-float';
        el.textContent = emoji;
        el.style.left = (15 + Math.random() * 70) + '%';
        reactLayer.appendChild(el);
        setTimeout(function () { el.remove(); }, 2500);
      }

      function renderPoll() {
        if (!activePoll) { pollCard.classList.remove('open'); return; }
        pollCard.classList.add('open');
        pollQuestion.textContent = activePoll.question;
        const total = activePoll.counts.reduce(function (a, b) { return a + b; }, 0);
        pollOptions.innerHTML = '';
        activePoll.options.forEach(function (optText, idx) {
          const cnt = activePoll.counts[idx] || 0;
          const pct = total > 0 ? Math.round((cnt * 100) / total) : 0;
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'gm-poll-opt' + (myPollVote === idx ? ' voted' : '');
          btn.innerHTML = '<span></span><span>' + pct + '% (' + cnt + ')</span>';
          btn.querySelector('span').textContent = optText;
          btn.onclick = async function () {
            if (myPollVote !== -1) return;
            myPollVote = idx;
            activePoll.counts[idx] = (activePoll.counts[idx] || 0) + 1;
            renderPoll();
            try {
              await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({
                type: 'poll_vote', id: activePoll.id, optionIndex: idx
              })), { reliable: true });
            } catch (e) {}
          };
          pollOptions.appendChild(btn);
        });
      }

      if (btnReact) {
        btnReact.addEventListener('click', function () {
          reactBar.classList.toggle('open');
        });
      }
      if (reactBar) {
        reactBar.querySelectorAll('button[data-emoji]').forEach(function (b) {
          b.addEventListener('click', async function () {
            const em = b.getAttribute('data-emoji');
            reactBar.classList.remove('open');
            spawnReaction(em);
            try {
              await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({
                type: 'reaction', emoji: em, sender: CONFIG.displayName
              })), { reliable: false });
            } catch (e) {}
          });
        });
      }
      const btnClosePoll = document.getElementById('btnClosePoll');
      if (btnClosePoll) btnClosePoll.addEventListener('click', function () { pollCard.classList.remove('open'); });
      const btnNewPoll = document.getElementById('btnNewPoll');
      if (btnNewPoll) {
        btnNewPoll.addEventListener('click', async function () {
          const q = prompt('Poll Question:');
          if (!q || !q.trim()) return;
          const optsRaw = prompt('Options (comma separated, e.g. Yes, No, Maybe):', 'Yes, No');
          if (!optsRaw) return;
          const opts = optsRaw.split(',').map(function (s) { return s.trim(); }).filter(Boolean).slice(0, 4);
          if (opts.length < 2) return;
          activePoll = { id: String(Date.now()), question: q.trim(), options: opts, counts: opts.map(function () { return 0; }) };
          myPollVote = -1;
          renderPoll();
          try {
            await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({
              type: 'poll_start', id: activePoll.id, question: activePoll.question, options: activePoll.options
            })), { reliable: true });
          } catch (e) {}
        });
      }

      room.on(LK.RoomEvent.DataReceived, function (payload, participant) {
        try {
          const msg = JSON.parse(new TextDecoder().decode(payload));
          if (!msg) return;
          if (msg.type === 'chat' && msg.text) {
            appendChat((participant && (participant.name || participant.identity)) || msg.sender || 'User', msg.text, false);
          } else if (msg.type === 'mod_mute_all' && !CONFIG.isTeacher) {
            if (localAudioTrack) {
              localAudioTrack.mute();
              setMicUi(false);
            }
          } else if (msg.type === 'mod_lock_mic' && !CONFIG.isTeacher) {
            micLockedByTeacher = !!msg.locked;
            if (micLockedByTeacher && localAudioTrack) {
              localAudioTrack.mute();
              setMicUi(false);
            }
            const mBtn = document.getElementById('btnMic');
            if (mBtn) {
              mBtn.disabled = micLockedByTeacher;
              mBtn.style.opacity = micLockedByTeacher ? '0.45' : '1';
              mBtn.title = micLockedByTeacher ? 'Microphone locked by teacher' : 'Toggle Microphone';
            }
          } else if (msg.type === 'mod_lock_chat' && !CONFIG.isTeacher) {
            chatLockedByTeacher = !!msg.locked;
            if (chatInput) {
              chatInput.disabled = chatLockedByTeacher;
              chatInput.placeholder = chatLockedByTeacher ? 'Chat is disabled by teacher' : 'Send a message to everyone';
            }
          } else if (msg.type === 'mod_kick' && !CONFIG.isTeacher) {
            if (msg.targetIdentity && room.localParticipant && room.localParticipant.identity === msg.targetIdentity) {
              alert('You have been removed from the live class by the teacher.');
              room.disconnect();
              window.location.href = CONFIG.leaveUrl || '/';
            }
          } else if (msg.type === 'reaction' && msg.emoji) {
            spawnReaction(msg.emoji);
          } else if (msg.type === 'poll_start' && msg.question && Array.isArray(msg.options)) {
            activePoll = { id: msg.id || String(Date.now()), question: msg.question, options: msg.options, counts: msg.options.map(function () { return 0; }) };
            myPollVote = -1;
            renderPoll();
          } else if (msg.type === 'poll_vote' && activePoll && msg.id === activePoll.id && typeof msg.optionIndex === 'number') {
            activePoll.counts[msg.optionIndex] = (activePoll.counts[msg.optionIndex] || 0) + 1;
            renderPoll();
          } else if (msg.type === 'class_ended') {
            leaveBecauseClassEnded();
          }
        } catch (e) {}
      });

      chatForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (!CONFIG.isTeacher && chatLockedByTeacher) return;
        const text = (chatInput.value || '').trim();
        if (!text) return;
        chatInput.value = '';
        appendChat(CONFIG.displayName, text, true);
        try {
          const bytes = new TextEncoder().encode(JSON.stringify({ type: 'chat', sender: CONFIG.displayName, text: text }));
          await room.localParticipant.publishData(bytes, { reliable: true });
        } catch (err) {}
      });

      btnToggleChat.addEventListener('click', function () {
        const opening = chatPanel.classList.toggle('hidden');
        btnToggleChat.classList.toggle('on-blue', !opening);
        if (!opening) {
          unreadChat = 0;
          chatBadge.style.display = 'none';
        }
      });
      document.getElementById('btnCloseChat').addEventListener('click', function () {
        chatPanel.classList.add('hidden');
        btnToggleChat.classList.remove('on-blue');
      });

      document.getElementById('btnFullscreen').addEventListener('click', function () {
        if (!document.fullscreenElement) document.documentElement.requestFullscreen().catch(function () {});
        else document.exitFullscreen().catch(function () {});
      });

      let teacherEndedSent = false;
      function broadcastClassEnded() {
        if (!CONFIG.isTeacher) return;
        try {
          room.localParticipant.publishData(
            new TextEncoder().encode(JSON.stringify({ type: 'class_ended' })),
            { reliable: true }
          );
        } catch (e) {}
      }
      function endClassBeacon() {
        if (!CONFIG.isTeacher || teacherEndedSent || !CONFIG.leaveUrl) return;
        teacherEndedSent = true;
        broadcastClassEnded();
        try {
          if (navigator.sendBeacon) navigator.sendBeacon(CONFIG.leaveUrl);
          else fetch(CONFIG.leaveUrl, { method: 'GET', keepalive: true, credentials: 'same-origin' });
        } catch (e) {}
      }
      if (CONFIG.isTeacher) {
        window.addEventListener('pagehide', endClassBeacon);
        window.addEventListener('beforeunload', endClassBeacon);
      }

      document.getElementById('btnLeave').addEventListener('click', async function () {
        if (CONFIG.isTeacher) {
          teacherEndedSent = true;
          broadcastClassEnded();
          await new Promise(function (r) { setTimeout(r, 180); });
        }
        try { await room.disconnect(); } catch (e) {}
        window.location.href = CONFIG.leaveUrl;
      });

      // Student Split-Screen PDF (Books / Notes / HW)
      if (!CONFIG.isTeacher) {
        const pdfPanel = document.getElementById('pdfPanel');
        const btnTogglePdf = document.getElementById('btnTogglePdf');
        const btnClosePdf = document.getElementById('btnClosePdf');
        const pdfSelect = document.getElementById('pdfItemSelect');
        const pdfFrame = document.getElementById('pdfFrame');
        const pdfEmptyMsg = document.getElementById('pdfEmptyMsg');
        let materialsCache = null;
        let activeKind = 'books';

        function renderPdfList() {
          if (!materialsCache) return;
          const bList = (materialsCache.batches || []);
          const batchObj = bList.find(function (b) { return Number(b.id) === Number(CONFIG.batchId); }) || bList[0];
          const items = batchObj ? (batchObj[activeKind] || []) : [];
          pdfSelect.innerHTML = '';
          if (!items.length) {
            pdfSelect.innerHTML = '<option value="">No PDFs available in this tab</option>';
            pdfFrame.style.display = 'none';
            pdfEmptyMsg.style.display = 'block';
            pdfEmptyMsg.textContent = 'No PDFs available in this tab.';
            return;
          }
          items.forEach(function (it, idx) {
            const opt = document.createElement('option');
            opt.value = it.url || '';
            opt.textContent = (it.subject ? '[' + it.subject + '] ' : '') + (it.title || ('Document ' + (idx + 1)));
            pdfSelect.appendChild(opt);
          });
          loadSelectedPdf();
        }

        function loadSelectedPdf() {
          const url = pdfSelect.value;
          if (!url) {
            pdfFrame.style.display = 'none';
            pdfEmptyMsg.style.display = 'block';
            return;
          }
          pdfEmptyMsg.style.display = 'none';
          pdfFrame.style.display = 'block';
          pdfFrame.src = url;
        }

        async function loadStudyMaterials() {
          if (materialsCache) { renderPdfList(); return; }
          try {
            const resp = await fetch(CONFIG.studyMaterialsUrl, { credentials: 'same-origin' });
            const data = await resp.json();
            if (data && data.status) {
              materialsCache = data;
              renderPdfList();
            } else {
              pdfEmptyMsg.textContent = 'Could not load study materials.';
            }
          } catch (e) {
            pdfEmptyMsg.textContent = 'Could not load study materials.';
          }
        }

        if (btnTogglePdf) {
          btnTogglePdf.addEventListener('click', function () {
            const hidden = pdfPanel.classList.toggle('hidden');
            btnTogglePdf.classList.toggle('on-blue', !hidden);
            if (!hidden) loadStudyMaterials();
          });
        }
        if (btnClosePdf) {
          btnClosePdf.addEventListener('click', function () {
            pdfPanel.classList.add('hidden');
            if (btnTogglePdf) btnTogglePdf.classList.remove('on-blue');
          });
        }
        document.querySelectorAll('.gm-pdf-tab').forEach(function (tab) {
          tab.addEventListener('click', function () {
            document.querySelectorAll('.gm-pdf-tab').forEach(function (t) { t.classList.remove('active'); });
            tab.classList.add('active');
            activeKind = tab.getAttribute('data-kind') || 'books';
            renderPdfList();
          });
        });
        pdfSelect.addEventListener('change', loadSelectedPdf);
      }

      // Devices & Publish (Teacher: Cam + Mic auto-ON with remembered devices; Student: Mic only)
      async function populateDevices() {
        if (!CONFIG.isTeacher || !navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
        try {
          // Request permission briefly so device labels & IDs are populated
          try {
            const tmp = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });
            tmp.getTracks().forEach(function (t) { t.stop(); });
          } catch (e) {}

          const devices = await navigator.mediaDevices.enumerateDevices();
          const savedCam = localStorage.getItem(CAM_STORE_KEY) || '';
          const savedMic = localStorage.getItem(MIC_STORE_KEY) || '';

          const camSel = document.getElementById('cameraSelect');
          const micSel = document.getElementById('micSelect');

          if (camSel) {
            camSel.innerHTML = '<option value="">Default Camera</option>';
            let matchedSaved = false;
            devices.filter(function (d) { return d.kind === 'videoinput'; }).forEach(function (d, i) {
              const opt = document.createElement('option');
              opt.value = d.deviceId;
              opt.textContent = d.label || ('Camera ' + (i + 1));
              if (savedCam && d.deviceId === savedCam) { opt.selected = true; matchedSaved = true; }
              else if (!savedCam && /obs/i.test(opt.textContent)) { opt.selected = true; }
              camSel.appendChild(opt);
            });
            if (!matchedSaved && savedCam) localStorage.removeItem(CAM_STORE_KEY);
          }

          if (micSel) {
            micSel.innerHTML = '<option value="">Default Mic</option>';
            let matchedMic = false;
            devices.filter(function (d) { return d.kind === 'audioinput'; }).forEach(function (d, i) {
              const opt = document.createElement('option');
              opt.value = d.deviceId;
              opt.textContent = d.label || ('Mic ' + (i + 1));
              if (savedMic && d.deviceId === savedMic) { opt.selected = true; matchedMic = true; }
              micSel.appendChild(opt);
            });
            if (!matchedMic && savedMic) localStorage.removeItem(MIC_STORE_KEY);
          }
        } catch (e) {}
      }

      function setMicUi(isOn) {
        const btnMic = document.getElementById('btnMic');
        const onIco = document.getElementById('iconMicOn');
        const offIco = document.getElementById('iconMicOff');
        if (btnMic) btnMic.classList.toggle('off', !isOn);
        if (onIco) onIco.style.display = isOn ? '' : 'none';
        if (offIco) offIco.style.display = isOn ? 'none' : '';
      }
      function setCamUi(isOn) {
        const btnCam = document.getElementById('btnCam');
        const onIco = document.getElementById('iconCamOn');
        const offIco = document.getElementById('iconCamOff');
        if (btnCam) btnCam.classList.toggle('off', !isOn);
        if (onIco) onIco.style.display = isOn ? '' : 'none';
        if (offIco) offIco.style.display = isOn ? 'none' : '';
      }

      async function startHdCamera() {
        const camSel = document.getElementById('cameraSelect');
        const deviceId = camSel ? camSel.value : '';
        if (deviceId) localStorage.setItem(CAM_STORE_KEY, deviceId);
        if (localVideoTrack) {
          await room.localParticipant.unpublishTrack(localVideoTrack);
          localVideoTrack.stop();
          localVideoTrack = null;
        }
        localVideoTrack = await LK.createLocalVideoTrack({
          deviceId: deviceId || undefined,
          resolution: { width: 1920, height: 1080, frameRate: 30 },
        });
        if (localVideoTrack.mediaStreamTrack && 'contentHint' in localVideoTrack.mediaStreamTrack) {
          localVideoTrack.mediaStreamTrack.contentHint = 'detail';
        }
        await room.localParticipant.publishTrack(localVideoTrack, {
          simulcast: true,
          videoCodec: 'h264',
          videoEncoding: { maxBitrate: 4500000, maxFramerate: 30 },
          degradationPreference: 'maintain-resolution',
        });
        renderTrackToStage(localVideoTrack);
        setCamUi(true);
      }

      async function startMic() {
        const micSel = document.getElementById('micSelect');
        const deviceId = micSel ? micSel.value : '';
        if (deviceId) localStorage.setItem(MIC_STORE_KEY, deviceId);
        if (localAudioTrack) {
          await room.localParticipant.unpublishTrack(localAudioTrack);
          localAudioTrack.stop();
          localAudioTrack = null;
        }
        localAudioTrack = await LK.createLocalAudioTrack({
          deviceId: deviceId || undefined,
          echoCancellation: true,
          noiseSuppression: true,
          autoGainControl: true,
        });
        await room.localParticipant.publishTrack(localAudioTrack);
        setMicUi(true);
      }

      async function toggleMic() {
        if (!CONFIG.isTeacher && micLockedByTeacher) return;
        if (localAudioTrack) {
          const muted = !localAudioTrack.isMuted;
          if (muted) await localAudioTrack.mute();
          else await localAudioTrack.unmute();
          setMicUi(!muted);
          return;
        }
        await startMic();
      }

      const btnMic = document.getElementById('btnMic');
      if (btnMic) btnMic.addEventListener('click', function () { toggleMic().catch(function () {}); });

      if (CONFIG.isTeacher) {
        const btnCam = document.getElementById('btnCam');
        const btnScreen = document.getElementById('btnScreen');
        const camSel = document.getElementById('cameraSelect');
        const micSel = document.getElementById('micSelect');

        if (btnCam) {
          btnCam.addEventListener('click', async function () {
            if (localVideoTrack) {
              await room.localParticipant.unpublishTrack(localVideoTrack);
              localVideoTrack.stop();
              localVideoTrack = null;
              setCamUi(false);
              restorePlaceholderIfEmpty();
            } else {
              await startHdCamera();
            }
          });
        }
        if (camSel) camSel.addEventListener('change', function () {
          if (camSel.value) localStorage.setItem(CAM_STORE_KEY, camSel.value);
          if (localVideoTrack) startHdCamera();
        });
        if (micSel) micSel.addEventListener('change', function () {
          if (micSel.value) localStorage.setItem(MIC_STORE_KEY, micSel.value);
          if (localAudioTrack) startMic();
        });
        if (btnScreen) {
          btnScreen.addEventListener('click', async function () {
            screenEnabled = !screenEnabled;
            await room.localParticipant.setScreenShareEnabled(screenEnabled, {
              resolution: { width: 1920, height: 1080, frameRate: 20 },
              contentHint: 'detail',
            });
            btnScreen.classList.toggle('on-blue', screenEnabled);
          });
        }
      }

      room.connect(CONFIG.wsUrl, CONFIG.token).then(async function () {
        statusPill.textContent = 'Connected';
        updateParticipants();
        if (CONFIG.isTeacher) {
          await populateDevices();
          // Auto-start last selected Camera & Mic ON by default for Teacher
          try { await startHdCamera(); } catch (e) {
            const btnCam = document.getElementById('btnCam');
            if (btnCam) btnCam.classList.add('off');
          }
          try { await startMic(); } catch (e) {
            if (btnMic) btnMic.classList.add('off');
          }
        }
      }).catch(function (err) {
        statusPill.textContent = 'Connection failed';
        const hint = document.getElementById('stageHint');
        if (hint) hint.textContent = 'Could not connect: ' + (err && err.message ? err.message : 'Check network');
      });
    })();
  </script>
</body>
</html>
