// Raja Sambit OP ON V1.s4s5dsd75d
var apiObj = null;
var moderatorId = null;
var teacherParticipantId = null;
var currentUserRole = 'student';
var classStatusPollInterval = null;
var sessionEnding = false;
/** Prevents duplicate force_end_jitsi_class calls (teacher/admin). */
var __nexeduJitsiEndSent = false;
var __jitsiRoomName = null;
var __jitsiDisplayName = null;

/** Heartbeat state (teacher/admin only) */
var __heartbeatInterval = null;
var __classEndToken = null;      // one-time token returned by first heartbeat ping
var __classMaxTimer  = null;     // fires at 3 hours to auto-end the class

/** Embedded Meet iframe: media + display-capture (tab / screen) when the server allows it. */
var NEXEDU_JITSI_IFRAME_ALLOW = 'camera; microphone; fullscreen; autoplay; clipboard-write; display-capture';

/**
 * External API creates the iframe asynchronously; patch allow list so display-capture is not blocked.
 */
function applyNexeduJitsiIframePermissions(apiObj) {
    try {
        if (apiObj && typeof apiObj.getIFrame === 'function') {
            var iframe = apiObj.getIFrame();
            if (iframe && iframe.setAttribute) {
                iframe.setAttribute('allow', NEXEDU_JITSI_IFRAME_ALLOW);
                iframe.setAttribute('allowfullscreen', 'true');
            }
        }
    } catch (e) {
        console.log('nexedu jitsi iframe allow:', e);
    }
    try {
        var root = document.querySelector('#jitsi-meet-conf-container');
        if (!root) {
            return;
        }
        var list = root.querySelectorAll('iframe');
        for (var i = 0; i < list.length; i++) {
            list[i].setAttribute('allow', NEXEDU_JITSI_IFRAME_ALLOW);
            list[i].setAttribute('allowfullscreen', 'true');
        }
    } catch (e2) {
        console.log('nexedu jitsi iframe allow (container):', e2);
    }
}

function isMobileJitsiClient() {
    try {
        return /Android|webOS|iPhone|iPad|iPod|Mobile/i.test(navigator.userAgent || '');
    } catch (e) {
        return false;
    }
}

/**
 * Tell the server the live class row is ended (teacher or admin leaving / ending conference).
 */
/**
 * Tell the server the live class row is ended (teacher or admin leaving / ending conference).
 * Employs token-based auth for window close event to ensure reliable delivery.
 */
function notifyTeacherEndedClass(shouldTerminate) {
    if (currentUserRole !== 'teacher' && currentUserRole !== 'admin') {
        return;
    }
    if (!shouldTerminate) {
        return;
    }
    if (!liveClassId || liveClassId === '0') {
        return;
    }
    if (__nexeduJitsiEndSent) {
        return;
    }
    __nexeduJitsiEndSent = true;

    // Clean up timers
    if (__heartbeatInterval) {
        clearInterval(__heartbeatInterval);
        __heartbeatInterval = null;
    }
    if (__classMaxTimer) {
        clearTimeout(__classMaxTimer);
        __classMaxTimer = null;
    }

    var payload = 'live_class_id=' + encodeURIComponent(liveClassId) + 
                  '&action=end' + 
                  '&end_token=' + encodeURIComponent(__classEndToken || '');

    try {
        if (navigator.sendBeacon) {
            var blob = new Blob([payload], { type: 'application/x-www-form-urlencoded' });
            navigator.sendBeacon(baseurl + 'ajaxcall/live_class_heartbeat', blob);
            return;
        }
    } catch (e) {
        console.log('sendBeacon failed:', e);
    }

    fetch(baseurl + 'ajaxcall/live_class_heartbeat', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: payload,
        keepalive: true
    }).catch(function (error) {
        console.log('live_class_heartbeat end error:', error);
    });
}

/**
 * Runs the heartbeat ping loop for teachers to prevent session orphan status.
 */
function startTeacherHeartbeat() {
    if (currentUserRole !== 'teacher' && currentUserRole !== 'admin') {
        return;
    }
    if (!liveClassId || liveClassId === '0') {
        return;
    }

    function sendPing() {
        var payload = 'live_class_id=' + encodeURIComponent(liveClassId) + 
                      '&action=ping' + 
                      '&end_token=' + encodeURIComponent(__classEndToken || '');

        fetch(baseurl + 'ajaxcall/live_class_heartbeat', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: payload
        })
        .then(response => response.json())
        .then(data => {
            if (data.status === '1') {
                if (data.end_token) {
                    __classEndToken = data.end_token;
                }
                if (data.active === '0') {
                    // Class ended elsewhere/auto-expired
                    console.log('Server reports class is no longer active.');
                    apiObj.executeCommand('endConference');
                    setTimeout(function() {
                        window.location.href = (currentUserRole === 'admin') ? 
                            baseurl + 'admin_profile/jetsi' : 
                            baseurl + 'teacher/live-class';
                    }, 1000);
                }
            }
        })
        .catch(err => console.log('Heartbeat error:', err));
    }

    // Ping immediately, then every 30 seconds
    sendPing();
    __heartbeatInterval = setInterval(sendPing, 30000);

    // Hard limit: auto-end client session locally after 3 hours
    __classMaxTimer = setTimeout(function() {
        alert('Meeting has exceeded the maximum duration of 3 hours and is ending.');
        notifyTeacherEndedClass(true);
        try {
            apiObj.executeCommand('endConference');
        } catch(e){}
    }, 3 * 3600 * 1000);
}

function endStudentSession(message) {
    if (sessionEnding) {
        return;
    }
    sessionEnding = true;

    if (message) {
        alert(message);
    }
    try {
        apiObj.executeCommand('hangup');
    } catch (e) {
        console.log('Hangup error:', e);
    }
    setTimeout(function () {
        window.location.href = baseurl + 'student/my-course';
    }, 400);
}

function findModeratorId(participants) {
    if (!participants) {
        return null;
    }

    function isModeratorRole(role) {
        if (!role) {
            return false;
        }
        if (typeof role === 'string') {
            return role.toLowerCase() === 'moderator';
        }
        if (typeof role === 'object' && role !== null) {
            var v = role.role || role.name || role.type || '';
            return String(v).toLowerCase() === 'moderator';
        }
        return false;
    }

    // Jitsi may return participants either as an array or an object map.
    if (Array.isArray(participants)) {
        for (let i = 0; i < participants.length; i++) {
            const participant = participants[i];
            if (!participant) {
                continue;
            }
            var pid = participant.participantId || participant.id;
            if (isModeratorRole(participant.role) && pid) {
                return pid;
            }
        }
        return null;
    }

    for (let participantId in participants) {
        const participant = participants[participantId];
        if (participant && isModeratorRole(participant.role)) {
            return participant.id || participant.participantId || participantId;
        }
    }
    return null;
}

/** First time we learn who the teacher (moderator) is — used by students only. */
function assignTeacherModeratorId(candidateId) {
    if (currentUserRole !== 'student' || !candidateId) {
        return;
    }
    if (!teacherParticipantId) {
        teacherParticipantId = candidateId;
        moderatorId = candidateId;
    }
}

function hasParticipant(participants, participantId) {
    if (!participants || !participantId) {
        return false;
    }

    if (Array.isArray(participants)) {
        for (let i = 0; i < participants.length; i++) {
            const p = participants[i];
            if (!p) {
                continue;
            }
            if (p.id === participantId || p.participantId === participantId) {
                return true;
            }
        }
        return false;
    }

    return !!participants[participantId];
}

function enforceTeacherPresence() {
    if (!apiObj || currentUserRole !== 'student' || sessionEnding) {
        return;
    }

    apiObj.getParticipantsInfo().then(participants => {
        const currentModeratorId = findModeratorId(participants || {});

        // Still waiting for the teacher to join — do not kick (fixes race when student joins first
        // or moderator role is assigned slightly after connect).
        if (!teacherParticipantId) {
            if (currentModeratorId) {
                assignTeacherModeratorId(currentModeratorId);
            }
            return;
        }

        // Teacher participant must still exist in the room.
        if (!hasParticipant(participants, teacherParticipantId)) {
            endStudentSession('Your teacher has left the meeting. The class is now ended.');
            return;
        }

        // Teacher must remain moderator; if another participant became sole moderator, end session.
        if (currentModeratorId && currentModeratorId !== teacherParticipantId) {
            endStudentSession('Teacher is no longer hosting the class. The meeting has ended.');
            return;
        }

        moderatorId = teacherParticipantId;
    }).catch(e => {
        console.log('Teacher presence check error:', e);
    });
}

function pollClassActiveStatus() {
    if (currentUserRole !== 'student' || sessionEnding) {
        return;
    }

    if (typeof classBatchId === 'undefined' || !classBatchId || classBatchId === '0') {
        return;
    }

    fetch(baseurl + 'ajaxcall/get_jitsi_class_status', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'batch_id=' + encodeURIComponent(classBatchId)
    })
    .then(response => response.text())
    .then(text => {
        var data = {};
        try {
            data = JSON.parse(text);
        } catch (e) {
            console.log('Class status parse error:', e, text);
            return;
        }

        if (data.status === '1' && data.active === '0') {
            endStudentSession('Class has been ended by teacher.');
            return;
        }
    })
    .catch(error => {
        console.log('Class status poll error:', error);
    });
}

function BindEvent(){
    
    $("#btnHangup").on('click', function () {
        try {
            apiObj.executeCommand('hangup');
        } catch (e) {
            console.log('Hangup error:', e);
        }
        if (currentUserRole === 'student') {
            setTimeout(function () {
                window.location.href = baseurl + 'student/my-course';
            }, 500);
        }
    });
    $("#TeacherbtnHangup").on('click', function () {
        notifyTeacherEndedClass(true);
        // End the entire conference first so students are disconnected too.
        apiObj.executeCommand('endConference');
        setTimeout(function () {
            try {
                apiObj.executeCommand('hangup');
            } catch (e2) {
                console.log('Hangup error:', e2);
            }
        }, 400);
    });

    // Teacher closes tab/browser without clicking hangup — must terminate class (sendBeacon / keepalive fetch).
    window.addEventListener('beforeunload', function () {
        notifyTeacherEndedClass(true);
    });
    $("#btnCustomMic").on('click', function () {
        apiObj.executeCommand('toggleAudio');
    });
    
    $("#btnCustomCamera").on('click', function () {
        apiObj.executeCommand('toggleVideo');
    });
    
    $("#btnCustomTileView").on('click', function () {
        apiObj.executeCommand('toggleTileView');
    });
    $("#btnScreenShareCustom").on('click', function () {
        apiObj.executeCommand('toggleShareScreen');
    });
    $("#stopShareVideo").on('click', function () {
        apiObj.executeCommand('stopShareVideo');
    });
    $("#toggleChat").on('click', function () {
        apiObj.executeCommand('toggleChat');
    });
    $("#toggleRaiseHand").on('click', function () {
        apiObj.executeCommand('toggleRaiseHand');
    });
    $("#endConference").on('click', function () {
        apiObj.executeCommand('endConference');
    });
    $("#muteEveryone").on('click', function () {
        apiObj.executeCommand('muteEveryone', 'audio');
    });
    
    // DISABLE MUTE EVERYONE VIDEO FOR STUDENTS
    $("#muteEveryoneVideo").on('click', function () {
        if (currentUserRole === 'student') {
            console.log('Students cannot mute everyone video');
            return false;
        }
        apiObj.executeCommand('muteEveryone', 'video');
    });
    
    $("#toggleCameraMirror").on('click', function () {
        if (currentUserRole === 'student') {
            console.log('Students cannot toggle camera mirror');
            return false;
        }
        apiObj.executeCommand('toggleCameraMirror');
    });
    $("#toggleVirtualBackgroundDialog").on('click', function () {
        if (currentUserRole === 'student') {
            console.log('Students cannot use virtual background');
            return false;
        }
        apiObj.executeCommand('toggleVirtualBackgroundDialog');
    });
    $("#sendChatMessage").on('click', function () {
        apiObj.executeCommand('sendChatMessage',{
            message: 'Hello Guys ',
            to: '',
            ignorePrivacy: true
        });
    });
    $("#toggleParticipantsPane").on('click', function () {
        apiObj.getParticipantsInfo().then(participants => {
            console.log('Participants:', participants);
        });
    });

}

/**
 * Student-only: hide invite / deep-link / embed meeting / participants UI (toolbar + overflow).
 */
function hideParticipantsForStudents() {
    if (currentUserRole !== 'student') {
        return;
    }
    try {
        const iframe = document.querySelector('iframe[name="jitsiConferenceFrame0"]');
        if (!iframe || !iframe.contentWindow || !iframe.contentWindow.document) {
            return;
        }
        const doc = iframe.contentWindow.document;
        const id = 'nexedu-student-embed-chrome';
        let style = doc.getElementById(id);
        if (!style) {
            style = doc.createElement('style');
            style.id = id;
            doc.head.appendChild(style);
        }
        style.textContent = [
            '[aria-label*="Invite" i],[aria-label*="invite people" i],[data-testid="invite-more-dialog"],',
            '.invite-more-dialog,.deep-linking-mobile,.deep-linking-desktop,',
            '.deep-linking-mobile__button,.deep-linking-desktop__button,',
            '[aria-label*="embed" i],[aria-label*="Embed meeting" i],[aria-label*="embed meeting" i],',
            '[data-testid="embedMeetingButton"],.embed-meeting-dialog,',
            '[aria-label*="Share your screen" i],[aria-label*="share your screen" i],',
            '[aria-label*="Start sharing" i],[aria-label*="Screen sharing" i],[aria-label*="Share screen" i],',
            '[data-testid="toolbar-button-sharescreen"],[data-testid="share.screen"],[data-testid="desktopSharing"],',
            '.share-screen-button,[id*="sharescreen" i],button[aria-label*="Desktop" i],',
            '[aria-label*="Start your video" i],[aria-label*="Turn on your video" i],[aria-label*="Turn on camera" i],',
            '[aria-label*="Your video" i][aria-label*="Start" i],',
            '[data-testid="toolbar-button-camera"],[data-testid="toggle-camera"],',
            '.participants-pane,#participants-pane,[data-testid="participants-pane"],',
            '.participants_pane,[class*="ParticipantsPane"],',
            'button[aria-label*="participants" i],[data-testid="participants-pane-button"],',
            '[aria-label*="Create a poll" i],[aria-label*="poll" i][aria-label*="create" i],',
            '[aria-label*="Open polls" i],[data-testid="toolbar-button-polls"],[data-testid="polls-button"] {',
            'display:none !important;visibility:hidden !important;pointer-events:none !important;}'
        ].join('');
    } catch (e) {
        console.log('student embed chrome:', e);
    }
}

function StartMeeting(roomName, dispNme, userRole = 'student', opts){
    opts = opts || {};
    const domain = 'meet.easyconect.in';
    currentUserRole = userRole;
    sessionEnding = false;
    __nexeduJitsiEndSent = false;
    __jitsiRoomName = roomName;
    __jitsiDisplayName = dispNme;

    var jitsiMobile = isMobileJitsiClient();

    // Shared audio settings: disable auto gain processing so the browser/Jitsi
    // does not auto-lower or auto-raise microphone input levels.
    const sharedAudioConfig = {
        disableAGC: true,
        disableNS: false,
        disableAEC: false,
        audioConstraints: {
            autoGainControl: false,
            googAutoGainControl: false,
            googAutoGainControl2: false,
            echoCancellation: true,
            noiseSuppression: true
        }
    };

    function applySharedAudioConfig(targetConfig) {
        targetConfig.disableAGC = sharedAudioConfig.disableAGC;
        targetConfig.disableNS = sharedAudioConfig.disableNS;
        targetConfig.disableAEC = sharedAudioConfig.disableAEC;
        targetConfig.constraints = targetConfig.constraints || {};
        targetConfig.constraints.audio = Object.assign(
            {},
            targetConfig.constraints.audio || {},
            sharedAudioConfig.audioConstraints
        );
    }

    function applyPresenterVideoConfig(targetConfig) {
        var mobile = isMobileJitsiClient();
        targetConfig.resolution = mobile ? 480 : 720;
        targetConfig.disableSuspendVideo = true;
        targetConfig.enableLayerSuspension = false;
        targetConfig.constraints = targetConfig.constraints || {};
        targetConfig.constraints.video = mobile ? {
            facingMode: 'user',
            height: { ideal: 480, max: 540, min: 240 },
            width: { ideal: 854, max: 960, min: 320 },
            frameRate: { ideal: 24, max: 30 }
        } : {
            height: {
                ideal: 720,
                max: 720,
                min: 360
            },
            width: {
                ideal: 1280,
                max: 1280,
                min: 640
            },
            frameRate: { ideal: 24, max: 30 }
        };
        targetConfig.p2p = {
            enabled: false,
            backToP2PDelay: 0
        };
        // Force JVB (bridge) for multi-party so all participants get media; -1 = no cap.
        targetConfig.maxFullResolutionParticipants = -1;
        targetConfig.startLastN = -1;
        targetConfig.channelLastN = -1;
        targetConfig.disableSimulcast = false;
        targetConfig.disableRtx = false;
        targetConfig.videoQuality = {
            codecPreferenceOrder: ['VP9', 'VP8', 'H264'],
            mobileCodecPreferenceOrder: ['VP8', 'H264', 'VP9'],
            minHeightForQualityLvl: {
                360: 'standard',
                720: 'high'
            },
            vp9: {
                maxBitratesVideo: {
                    low: 100000,
                    standard: 500000,
                    high: 2000000,
                    ssHigh: 4000000
                },
                scalabilityModeEnabled: true,
                useSimulcast: false,
                useKSVC: true
            },
            vp8: {
                maxBitratesVideo: {
                    low: 200000,
                    standard: 500000,
                    high: 2500000,
                    ssHigh: 4000000
                },
                scalabilityModeEnabled: false
            },
            h264: {
                maxBitratesVideo: {
                    low: 200000,
                    standard: 500000,
                    high: 2500000,
                    ssHigh: 4000000
                },
                scalabilityModeEnabled: true
            }
        };
    }

    /**
     * Students: receive-only over JVB; do not cap LastN or enable layer suspension or video goes missing with 2+ people.
     */
    function applyStudentReceiveConfig(targetConfig) {
        targetConfig.p2p = { enabled: false, backToP2PDelay: 0 };
        targetConfig.maxFullResolutionParticipants = -1;
        targetConfig.startLastN = -1;
        targetConfig.channelLastN = -1;
        targetConfig.enableLayerSuspension = false;
        targetConfig.disableSuspendVideo = true;
        targetConfig.disableSimulcast = false;
        targetConfig.disableRtx = false;
        targetConfig.videoQuality = {
            codecPreferenceOrder: ['VP8', 'VP9', 'H264'],
            mobileCodecPreferenceOrder: ['VP8', 'H264', 'VP9'],
            minHeightForQualityLvl: {
                180: 'low',
                360: 'standard',
                720: 'high'
            }
        };
    }
    
    // Participants (students): hide invite / share / dial-out per Jitsi config.js + interface_config.js
    // — disableInviteFunctions: https://github.com/jitsi/jitsi-meet/blob/master/config.js (search disableInviteFunctions)
    // — HIDE_INVITE_MORE_HEADER, SHARING_FEATURES, ENABLE_DIAL_OUT: interface_config.js (IFrame API interfaceConfigOverwrite)
    const studentConfig = {
        doNotStoreRoom: true,
        startWithVideoMuted: true,
        startWithAudioMuted: true,
        enableWelcomePage: false,
        prejoinPageEnabled: false,
        disableRemoteMute: true,
        disableInviteFunctions: true,
        disableDeepLinking: true,
        deeplinking: { disabled: true },
        hideConferenceSubject: true,
        disableTileView: false,
        disablePolls: true,
        hiddenDomain: 'recorder.jit.si',
        disable1On1Mode: true,
        /** View others only: no self camera tile / no local video pipeline. */
        disableSelfView: true,
        disableSelfViewSettings: true,
        disableVideoIPAddress: true,
        disableSpeakerStatsSearch: true,
        readOnlyName: true,
        disableProfile: true,
        hideParticipantsStats: true,
        disablePrivateMessages: true,
        disableEmbedMeeting: true,
        disableScreensharing: true,
        desktopSharingEnabled: false,
        fileRecordingsEnabled: false,
        localRecording: { disable: true },
        /**
         * Config-level toolbar (applies inside the Meet client; required when the parent page
         * cannot access the iframe DOM cross-origin — CSS injection in hideParticipantsForStudents
         * will not run for meet.easyconect.in from app.nexedu.org).
         */
        toolbarButtons: ['microphone', 'chat', 'raisehand', 'tileview', 'filmstrip', 'hangup'],
        remoteVideoMenu: {
            disableKick: true,
            disablePrivateChat: true,
            disableGrantModerator: true,
            disableAskUnmute: true
        }
    };

    applySharedAudioConfig(studentConfig);
    applyStudentReceiveConfig(studentConfig);
    
    // TEACHERS: fileRecordingsEnabled must be true or Jitsi often hides all recording UI (local + file).
    const teacherConfig = {
        doNotStoreRoom: true,
        startWithVideoMuted: false,
        startWithAudioMuted: false,
        enableWelcomePage: false,
        prejoinPageEnabled: false,
        disableRemoteMute: false,
        recordingService: { enabled: false },
        fileRecordingsEnabled: true,
        localRecording: {
            disable: false,
            disableSelfRecording: false,
            notifyAllParticipants: true
        },
        recordings: {
            recordAudioAndVideo: true,
            suggestRecording: false
        },
        remoteVideoMenu: {
            disableKick: false
        }
    };

    applySharedAudioConfig(teacherConfig);
    applyPresenterVideoConfig(teacherConfig);
    teacherConfig.disableDeepLinking = true;
    teacherConfig.deeplinking = { disabled: true };
    
    const adminConfig = {
        doNotStoreRoom: true,
        startWithVideoMuted: false,
        startWithAudioMuted: false,
        enableWelcomePage: false,
        prejoinPageEnabled: false,
        disableRemoteMute: false,
        recordingService: { enabled: false },
        fileRecordingsEnabled: true,
        localRecording: {
            disable: false,
            disableSelfRecording: false,
            notifyAllParticipants: true
        },
        recordings: {
            recordAudioAndVideo: true,
            suggestRecording: false
        },
        remoteVideoMenu: {
            disableKick: false
        }
    };

    applySharedAudioConfig(adminConfig);
    applyPresenterVideoConfig(adminConfig);
    adminConfig.disableDeepLinking = true;
    adminConfig.deeplinking = { disabled: true };

    /* Students: mic + chat only — no camera, screen share, polls, embed (see config + DISABLE_POLLS). */
    var studentToolbar = ['microphone', 'chat', 'raisehand', 'tileview', 'filmstrip', 'hangup'];
    const teacherToolbar = ['camera', 'chat', 'closedcaptions', 'desktop', 'filmstrip', 'fullscreen', 'microphone', 'participants-pane', 'profile', 'raisehand', 'recording', 'security', 'select-background', 'settings', 'shareaudio', 'sharedvideo', 'tileview', 'toggle-camera', 'videoquality', 'whiteboard', 'hangup'];
    const adminToolbar = ['camera', 'chat', 'closedcaptions', 'desktop', 'filmstrip', 'fullscreen', 'microphone', 'participants-pane', 'profile', 'raisehand', 'recording', 'security', 'select-background', 'settings', 'shareaudio', 'sharedvideo', 'tileview', 'toggle-camera', 'videoquality', 'whiteboard', 'hangup'];
    
    let selectedConfig, selectedToolbar;
    
    if (userRole === 'teacher') {
        selectedConfig = teacherConfig;
        selectedToolbar = teacherToolbar;
    } else if (userRole === 'admin') {
        selectedConfig = adminConfig;
        selectedToolbar = adminToolbar;
    } else {
        selectedConfig = studentConfig;
        selectedToolbar = studentToolbar;
    }

    if (userRole === 'teacher') {
        selectedConfig.toolbarButtons = teacherToolbar;
    } else if (userRole === 'admin') {
        selectedConfig.toolbarButtons = adminToolbar;
    }

    // Mobile: vertical filmstrip on the left steals width and crops the stage; use bottom strip + shorter throttle.
    selectedConfig = Object.assign({}, selectedConfig, {
        filmstrip: { placement: jitsiMobile ? 'bottom' : 'left' }
    });
    if (jitsiMobile && userRole === 'student') {
        selectedConfig.disableThumbnailScreenshots = true;
    }

    var interfaceConfigOverwrite = {
        filmStripOnly: false,
        SHOW_JITSI_WATERMARK: false,
        SHOW_WATERMARK_FOR_GUESTS: false,
        DEFAULT_REMOTE_DISPLAY_NAME: 'New User',
        TOOLBAR_BUTTONS: selectedToolbar,
        FILM_STRIP_MAX_HEIGHT: jitsiMobile
            ? (userRole === 'student' ? 92 : 130)
            : (userRole === 'student' ? 108 : 140),
        VERTICAL_FILMSTRIP: !jitsiMobile,
        DISABLE_POLLS: userRole === 'student',
        DISABLE_FOCUS_INDICATOR: true,
        DISABLE_DOMINANT_SPEAKER_INDICATOR: true,
        HIDE_INVITE_MORE_HEADER: userRole === 'student',
        DISABLE_PRESENCE_STATUS: userRole === 'student',
        DISABLE_JOIN_LEAVE_NOTIFICATIONS: userRole === 'student'
    };
    if (userRole === 'student') {
        interfaceConfigOverwrite.SHARING_FEATURES = [];
        interfaceConfigOverwrite.MOBILE_APP_PROMO = false;
        interfaceConfigOverwrite.ENABLE_DIAL_OUT = false;
        /* Narrow Settings dialog (embed/profile/moderator live under defaults). */
        interfaceConfigOverwrite.SETTINGS_SECTIONS = ['language', 'sounds'];
        interfaceConfigOverwrite.DISABLE_VIDEO_BACKGROUND = true;
        interfaceConfigOverwrite.VIDEO_QUALITY_LABEL_DISABLED = true;
    }
    
    const options = {
        roomName: roomName,
        width: '100%',
        height: '100%',
        parentNode: document.querySelector('#jitsi-meet-conf-container'),
        userInfo: {
            displayName: dispNme
        },
        configOverwrite: selectedConfig,
        interfaceConfigOverwrite: interfaceConfigOverwrite,
        onload: function () {
            $('#container').show();
            setTimeout(function () {
                applyNexeduJitsiIframePermissions(apiObj);
            }, 0);
        }
    };
    
    apiObj = new JitsiMeetExternalAPI(domain, options);

    applyNexeduJitsiIframePermissions(apiObj);
    [0, 80, 250, 600, 1500, 3000].forEach(function (ms) {
        setTimeout(function () {
            applyNexeduJitsiIframePermissions(apiObj);
        }, ms);
    });

    apiObj.addEventListeners({
        videoConferenceJoined: function(event) {
            console.log('Joined as:', userRole);

            if (userRole === 'teacher' || userRole === 'admin') {
                startTeacherHeartbeat();
            }

            if (userRole === 'student') {
                function syncModeratorFromRoom() {
                    if (!apiObj) {
                        return;
                    }
                    apiObj.getParticipantsInfo().then(function (parts) {
                        var mid = findModeratorId(parts || {});
                        if (mid) {
                            assignTeacherModeratorId(mid);
                        }
                    }).catch(function () {});
                }
                setTimeout(syncModeratorFromRoom, 300);
                setTimeout(syncModeratorFromRoom, 1500);
                setTimeout(function () {
                    hideParticipantsForStudents();
                    try {
                        apiObj.executeCommand('toggleParticipantsPane', false);
                    } catch (e) {
                        console.log('toggleParticipantsPane:', e);
                    }
                }, 400);
                setTimeout(function () {
                    hideParticipantsForStudents();
                    try {
                        apiObj.executeCommand('toggleParticipantsPane', false);
                    } catch (e2) {
                        console.log('toggleParticipantsPane:', e2);
                    }
                }, 2200);

                // Jitsi can re-render toolbar after join; keep student-only chrome hidden.
                var hideChromeInterval = setInterval(function () {
                    hideParticipantsForStudents();
                }, 4000);
                setTimeout(function () {
                    clearInterval(hideChromeInterval);
                }, 120000);

                var pollMs = jitsiMobile ? 3500 : 2000;
                classStatusPollInterval = setInterval(function () {
                    pollClassActiveStatus();
                    enforceTeacherPresence();
                }, pollMs);

                pollClassActiveStatus();
            }
        },
        
        participantJoined: function(participant){
            console.log('Participant joined:', participant);
            var pid = participant && (participant.id || participant.participantId);
            var role = participant && participant.role;
            if (role === 'moderator' && pid) {
                moderatorId = pid;
                if (userRole === 'student') {
                    assignTeacherModeratorId(pid);
                }
            } else if (userRole === 'student' && pid && !teacherParticipantId) {
                apiObj.getParticipantsInfo().then(function (parts) {
                    var mid = findModeratorId(parts || {});
                    if (mid) {
                        assignTeacherModeratorId(mid);
                    }
                }).catch(function () {});
            }
        },
        
        participantRoleChanged: function(event) {
            if (event.role === 'moderator') {
                var eid = event.id || event.participantId;
                if (userRole === 'student') {
                    if (!teacherParticipantId && eid) {
                        assignTeacherModeratorId(eid);
                        return;
                    }
                    if (teacherParticipantId && eid && teacherParticipantId !== eid) {
                        endStudentSession('Your teacher has left the meeting. The class is now ended.');
                        return;
                    }
                    moderatorId = teacherParticipantId;
                } else if (eid) {
                    moderatorId = eid;
                }
            }
        },
        
        
        participantLeft: function(participant){
            var leftId = participant && (participant.id || participant.participantId);
            console.log('Participant left:', leftId, participant && participant.displayName);
            if (leftId && (leftId === moderatorId || (teacherParticipantId && leftId === teacherParticipantId))) {
                moderatorId = null;
                teacherParticipantId = null;
                console.log('Moderator/Teacher left the meeting');
                
                if (currentUserRole === 'student') {
                    console.log('Teacher left - Closing meeting for student');
                    endStudentSession('Your teacher has left the meeting. The class is now ended.');
                    return;
                }
            }
        },
        
        readyToClose: function () {
            if (classStatusPollInterval) {
                clearInterval(classStatusPollInterval);
            }
            $('#jitsi-meet-conf-container').empty();
            $('#container').hide();

            if (currentUserRole === 'student') {
                window.location.href = baseurl + 'student/my-course';
                return;
            }
            if (currentUserRole === 'teacher') {
                notifyTeacherEndedClass(true);
                window.location.href = baseurl + 'teacher/live-class';
                return;
            }
            if (currentUserRole === 'admin') {
                notifyTeacherEndedClass(true);
                window.location.href = baseurl + 'admin_profile/jetsi';
                return;
            }
        },
        
        audioMuteStatusChanged: function (data) {
            $("#btnCustomMic").text(data.muted ? 'Unmute' : 'Mute');
        },
        
        videoMuteStatusChanged: function (data) {
            $("#btnCustomCamera").text(data.muted ? 'Start Cam' : 'Stop Cam');
        },
        
        screenSharingStatusChanged: function (data) {
            $("#btnScreenShareCustom").text(data.on ? 'Stop SS' : 'Start SS');
        }
    });

    apiObj.executeCommand('subject', 'Live class');
}