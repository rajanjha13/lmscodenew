package com.nexedu.classes.jitsi;

import android.app.Activity;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.content.IntentFilter;
import android.os.Bundle;
import android.util.Log;

import androidx.annotation.Nullable;
import androidx.localbroadcastmanager.content.LocalBroadcastManager;

import org.jitsi.meet.sdk.BroadcastEvent;
import org.jitsi.meet.sdk.BroadcastIntentHelper;
import org.jitsi.meet.sdk.JitsiMeet;
import org.jitsi.meet.sdk.JitsiMeetConferenceOptions;
import org.jitsi.meet.sdk.JitsiMeetUserInfo;

import com.nexedu.classes.ui.NexEduJitsiMeetActivity;
import com.nexedu.classes.utils.DeviceFormFactor;

import java.net.MalformedURLException;
import java.net.URL;

/**
 * Helper class for managing Jitsi Meet video conferences
 * Features:
 * - Role-based permissions (host vs student)
 * - Polls disabled for everyone in the app
 * - Local camera / camera toolbar disabled for everyone (receive remote video + audio; screen share for host)
 * - Screen sharing disabled for students
 * - Invite UI disabled for participants
 */
public class JitsiMeetingHelper {

    private static final String TAG = "JitsiMeetingHelper";

    /**
     * Keep the active presenter on the large stage for both hosts and students.
     * Student local video remains disabled; this only changes how remote teacher
     * camera/OBS and screen-share tracks are displayed.
     */
    private static void applyMobileStageLayout(JitsiMeetConferenceOptions.Builder optionsBuilder, boolean isHost) {
        Bundle filmstrip = new Bundle();
        filmstrip.putInt("stageFilmstripParticipants", 1);
        filmstrip.putBoolean("disableStageFilmstrip", false);
        optionsBuilder.setConfigOverride("filmstrip", filmstrip);

        optionsBuilder.setConfigOverride("disableTileEnlargement", false);
        optionsBuilder.setConfigOverride("disableFilmstripAutohiding", true);
        optionsBuilder.setConfigOverride("disable1On1Mode", false);

        Bundle videoQuality = new Bundle();
        videoQuality.putStringArray("mobileCodecPreferenceOrder", new String[]{ "VP8", "H264", "VP9" });
        videoQuality.putStringArray("codecPreferenceOrder", new String[]{ "VP8", "VP9", "H264" });

        // Jitsi normally selects receive quality from the rendered video's height.
        // A phone in landscape can otherwise fall to the 360p layer even though the
        // teacher occupies the whole stage. Request HD once the stage is 360px high.
        Bundle minHeightForQuality = new Bundle();
        minHeightForQuality.putString("180", "low");
        minHeightForQuality.putString("240", "standard");
        minHeightForQuality.putString("360", "high");
        videoQuality.putBundle("minHeightForQualityLvl", minHeightForQuality);
        optionsBuilder.setConfigOverride("videoQuality", videoQuality);

        // Keep students on the large-video path. Resolution controls local capture;
        // the videoQuality thresholds above control the remote layer Android receives.
        optionsBuilder.setConfigOverride("resolution", 720);
        if (!isHost) {
            optionsBuilder.setConfigOverride("disableTileView", true);
            optionsBuilder.setConfigOverride("startWithTileView", false);
            optionsBuilder.setConfigOverride("maxFullResolutionParticipants", 1);
        }
    }

    /** {@code setToken} is for JWT auth only — room passwords must not be passed here or media can fail. */
    private static boolean looksLikeJwt(String value) {
        if (value == null || value.length() < 20) {
            return false;
        }
        int dots = 0;
        for (int i = 0; i < value.length(); i++) {
            if (value.charAt(i) == '.') {
                dots++;
            }
        }
        return dots >= 2;
    }
    private static JitsiMeetingHelper instance;

    private boolean isInMeeting = false;
    private int participantCount = 0;
    private JitsiMeetingCallback callback;
    private BroadcastReceiver broadcastReceiver;
    private Context applicationContext;

    public interface JitsiMeetingCallback {
        void onMeetingJoined();
        void onMeetingEnded();
        void onMeetingError(String error);
    }

    public static JitsiMeetingHelper getInstance() {
        if (instance == null) {
            instance = new JitsiMeetingHelper();
        }
        return instance;
    }

    private JitsiMeetingHelper() {
        // Private constructor
    }

    public void init(Context context, String serverUrl) {
        try {
            this.applicationContext = context.getApplicationContext();

            // Defaults must stay role-neutral (no host-only capture constraints).
            JitsiMeetConferenceOptions defaultOptions = new JitsiMeetConferenceOptions.Builder()
                    .setServerURL(getServerURL(serverUrl))
                    .setFeatureFlag("call-integration.enabled", false)
                    .setFeatureFlag("toolbox.enabled", true)
                    .setFeatureFlag("toolbox.alwaysVisible", false)
                    .setFeatureFlag("pip.enabled", true)
                    .setFeatureFlag("filmstrip.enabled", true)
                    .setFeatureFlag("prejoinpage.enabled", false)
                    .setFeatureFlag("polls.enabled", false)
                    .setFeatureFlag("toggle-camera-button.enabled", false)
                    .setConfigOverride("resolution", 720)
                    .build();

            JitsiMeet.setDefaultConferenceOptions(defaultOptions);
            Log.d(TAG, "Jitsi Meet initialized successfully");

        } catch (Exception e) {
            Log.e(TAG, "Error initializing Jitsi Meet", e);
        }
    }

    public void init(Context context) {
        init(context, null);
    }

    /**
     * Join a Jitsi meeting with role-based UI flags.
     *
     * @param isHost True for teacher/moderator.
     * @param allowStudentCamera Ignored for video (camera is always off in the app); kept for API compatibility.
     * @param liveHistoryId Active live_class_history id from API (optional; for host/telemetry).
     * @param batchId Batch id for student polling — when teacher ends class on LMS, student meeting closes.
     */
    public void joinMeeting(Activity activity, String roomName, String displayName,
                            String password, String serverUrl, boolean isHost,
                            boolean allowStudentCamera, String liveHistoryId,
                            @Nullable String batchId,
                            JitsiMeetingCallback callback) {

        this.callback = callback;
        this.participantCount = 1;

        try {
            JitsiMeetConferenceOptions.Builder optionsBuilder = new JitsiMeetConferenceOptions.Builder()
                    .setServerURL(getServerURL(serverUrl))
                    .setRoom(roomName)
                    .setAudioOnly(false) // Default false, will be overridden below for students
                    .setFeatureFlag("toolbox.enabled", true)
                    .setFeatureFlag("toolbox.alwaysVisible", false);

            // ----------------------------------------------------------------
            //                      SECURITY & RESTRICTIONS
            // ----------------------------------------------------------------

            if (!isHost) {
                // Student: no camera, polls, or screen share.
                optionsBuilder.setVideoMuted(true);
                optionsBuilder.setFeatureFlag("video-mute.enabled", false);
                optionsBuilder.setFeatureFlag("toggle-camera-button.enabled", false);
                optionsBuilder.setFeatureFlag("android.screensharing.enabled", false);
                optionsBuilder.setFeatureFlag("polls.enabled", false);
                optionsBuilder.setFeatureFlag("settings.enabled", false);
                optionsBuilder.setFeatureFlag("meeting-name.enabled", false);
                optionsBuilder.setFeatureFlag("invite.enabled", false);
                optionsBuilder.setAudioMuted(true);
                optionsBuilder.setFeatureFlag("overflow-menu.enabled", true);
                optionsBuilder.setFeatureFlag("reactions.enabled", false);

                boolean compactPhone = !DeviceFormFactor.isTablet(activity);
                applyMobileStageLayout(optionsBuilder, false);
                if (compactPhone) {
                    // Phones: request the teacher's HD layer while keeping the local camera off.
                    optionsBuilder.setConfigOverride("resolution", 720);
                    optionsBuilder.setConfigOverride("channelLastN", 1);
                    optionsBuilder.setConfigOverride("startLastN", 1);
                    optionsBuilder.setFeatureFlag("pip.enabled", false);
                    optionsBuilder.setFeatureFlag("tile-view.enabled", false);
                    optionsBuilder.setFeatureFlag("filmstrip.enabled", false);
                    // Native toolbox always sorts hangup last; narrow portrait often clips it off-screen.
                    // Whitelist only controls we need so hangup stays reachable (see NexEdu auxiliary Leave chip too).
                    optionsBuilder.setConfigOverride("toolbarButtons", new String[]{
                            "microphone", "chat", "raisehand", "hangup"
                    });
                } else {
                    optionsBuilder.setConfigOverride("resolution", 720);
                    optionsBuilder.setConfigOverride("channelLastN", 1);
                    optionsBuilder.setConfigOverride("startLastN", 1);
                    optionsBuilder.setFeatureFlag("tile-view.enabled", false);
                    optionsBuilder.setFeatureFlag("filmstrip.enabled", false);
                }

            } else {
                // Host: no local camera or polls in app; screen share + moderation tools remain.
                optionsBuilder.setVideoMuted(true);
                optionsBuilder.setFeatureFlag("video-mute.enabled", false);
                optionsBuilder.setFeatureFlag("toggle-camera-button.enabled", false);
                optionsBuilder.setFeatureFlag("polls.enabled", false);

                applyMobileStageLayout(optionsBuilder, true);
                if (!DeviceFormFactor.isTablet(activity)) {
                    optionsBuilder.setConfigOverride("resolution", 720);
                    optionsBuilder.setConfigOverride("channelLastN", -1);
                    optionsBuilder.setConfigOverride("startLastN", -1);
                    optionsBuilder.setFeatureFlag("pip.enabled", false);
                } else {
                    optionsBuilder.setConfigOverride("resolution", 720);
                    optionsBuilder.setConfigOverride("channelLastN", -1);
                    optionsBuilder.setConfigOverride("startLastN", -1);
                }

                optionsBuilder.setFeatureFlag("filmstrip.enabled", true);

                optionsBuilder.setFeatureFlag("android.screensharing.enabled", true);

                // Settings / meeting name for host
                optionsBuilder.setFeatureFlag("settings.enabled", true);
                optionsBuilder.setFeatureFlag("meeting-name.enabled", true);

                optionsBuilder.setAudioMuted(false);
                // Local / file recording UI (server must allow recording; Jibri for cloud, browser local for web).
                optionsBuilder.setFeatureFlag("recording.enabled", true);
            }

            // --- ADMIN ONLY CONTROLS ---
            // Even if enabled in UI, these features require moderator rights often checked by server,
            // but disabling the UI buttons for students adds a layer of safety.
            optionsBuilder.setFeatureFlag("kick-out.enabled", isHost);
            optionsBuilder.setFeatureFlag("lobby-mode.enabled", isHost);
            optionsBuilder.setFeatureFlag("meeting-password.enabled", isHost);
            optionsBuilder.setFeatureFlag("video-share.enabled", isHost); // YouTube sharing
            optionsBuilder.setFeatureFlag("invite.enabled", isHost);

            // --- STANDARD FEATURES (For everyone) ---
            optionsBuilder.setFeatureFlag("prejoinpage.enabled", false);
            optionsBuilder.setFeatureFlag("chat.enabled", true);
            optionsBuilder.setFeatureFlag("raise-hand.enabled", true);
            if (isHost) {
                optionsBuilder.setFeatureFlag("tile-view.enabled", true);
                optionsBuilder.setFeatureFlag("overflow-menu.enabled", true);
            }

            if (!isHost) {
                optionsBuilder.setConfigOverride("disableInviteFunctions", true);
                optionsBuilder.setConfigOverride("disableDeepLinking", true);
                optionsBuilder.setConfigOverride("hideConferenceSubject", true);
                optionsBuilder.setConfigOverride("disableEmbedMeeting", true);
                optionsBuilder.setConfigOverride("disableSelfDemote", true);
            }

            // Set User Info
            if (displayName != null && !displayName.isEmpty()) {
                JitsiMeetUserInfo userInfo = new JitsiMeetUserInfo();
                userInfo.setDisplayName(displayName);
                optionsBuilder.setUserInfo(userInfo);
            }

            if (looksLikeJwt(password)) {
                optionsBuilder.setToken(password);
            }

            JitsiMeetConferenceOptions options = optionsBuilder.build();

            registerForBroadcastMessages(activity);
            NexEduJitsiMeetActivity.launch(activity, options, isHost, liveHistoryId, batchId);
            isInMeeting = true;

        } catch (Exception e) {
            Log.e(TAG, "Error joining meeting", e);
            if (callback != null) {
                callback.onMeetingError("Failed to join meeting: " + e.getMessage());
            }
        }
    }

    /**
     * Backward compatibility method (Defaults to Student/Guest role, cameras blocked)
     */
    public void joinMeeting(Activity activity, String roomName, String displayName, String password, JitsiMeetingCallback callback) {
        joinMeeting(activity, roomName, displayName, password, null, false, false, null, null, callback);
    }

    /** Student join with explicit camera policy from server */
    public void joinMeeting(Activity activity, String roomName, String displayName,
                            String password, String serverUrl, boolean isHost, JitsiMeetingCallback callback) {
        joinMeeting(activity, roomName, displayName, password, serverUrl, isHost, false, null, null, callback);
    }

    public void joinMeeting(Activity activity, String roomName, String displayName,
                            String password, String serverUrl, boolean isHost,
                            boolean allowStudentCamera, JitsiMeetingCallback callback) {
        joinMeeting(activity, roomName, displayName, password, serverUrl, isHost, allowStudentCamera, null, null, callback);
    }

    private void registerForBroadcastMessages(Context context) {
        IntentFilter intentFilter = new IntentFilter();
        intentFilter.addAction(BroadcastEvent.Type.CONFERENCE_JOINED.getAction());
        intentFilter.addAction(BroadcastEvent.Type.CONFERENCE_TERMINATED.getAction());
        intentFilter.addAction(BroadcastEvent.Type.PARTICIPANT_JOINED.getAction());
        intentFilter.addAction(BroadcastEvent.Type.PARTICIPANT_LEFT.getAction());

        broadcastReceiver = new BroadcastReceiver() {
            @Override
            public void onReceive(Context context, Intent intent) {
                onBroadcastReceived(intent);
            }
        };

        LocalBroadcastManager.getInstance(context)
                .registerReceiver(broadcastReceiver, intentFilter);
    }

    private void onBroadcastReceived(Intent intent) {
        if (intent == null) return;

        BroadcastEvent event = new BroadcastEvent(intent);

        switch (event.getType()) {
            case CONFERENCE_JOINED:
                isInMeeting = true;
                if (callback != null) callback.onMeetingJoined();
                break;

            case CONFERENCE_TERMINATED:
                isInMeeting = false;
                participantCount = 0;
                if (callback != null) callback.onMeetingEnded();
                break;

            case PARTICIPANT_JOINED:
                participantCount++;
                break;

            case PARTICIPANT_LEFT:
                if (participantCount > 0) participantCount--;
                break;
        }
    }

    public void leaveMeeting(boolean endForAll) {
        if (applicationContext != null) {
            Intent hangupBroadcastIntent = BroadcastIntentHelper.buildHangUpIntent();
            LocalBroadcastManager.getInstance(applicationContext)
                    .sendBroadcast(hangupBroadcastIntent);
        }
        isInMeeting = false;
    }

    public boolean isInMeeting() {
        return isInMeeting;
    }

    public void cleanup() {
        try {
            if (broadcastReceiver != null && applicationContext != null) {
                LocalBroadcastManager.getInstance(applicationContext)
                        .unregisterReceiver(broadcastReceiver);
                broadcastReceiver = null;
            }
            callback = null;
            isInMeeting = false;
            participantCount = 0;
        } catch (Exception e) {
            Log.e(TAG, "Error during cleanup", e);
        }
    }

    private URL getServerURL(String serverUrl) {
        try {
            if (serverUrl != null && !serverUrl.isEmpty()) {
                return new URL(serverUrl);
            }
            return new URL(com.nexedu.classes.AppConsts.DEFAULT_JITSI_URL);
        } catch (MalformedURLException e) {
            Log.e(TAG, "Invalid server URL", e);
            return null;
        }
    }

    public void setAudioMuted(boolean muted) {
        if (applicationContext != null) {
            Intent intent = BroadcastIntentHelper.buildSetAudioMutedIntent(muted);
            LocalBroadcastManager.getInstance(applicationContext).sendBroadcast(intent);
        }
    }

    public void setVideoMuted(boolean muted) {
        if (applicationContext != null) {
            Intent intent = BroadcastIntentHelper.buildSetVideoMutedIntent(muted);
            LocalBroadcastManager.getInstance(applicationContext).sendBroadcast(intent);
        }
    }
}
