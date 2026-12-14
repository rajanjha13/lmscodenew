package com.nexedu.classes;

import android.app.Activity;
import android.app.Application;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.media.AudioAttributes;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.os.Bundle;
import android.provider.Settings;
import android.util.Log;
import android.view.WindowManager;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;

import com.nexedu.classes.utils.OneSignalManager;
import com.nexedu.classes.utils.ThemeManager;

/**
 * FIXED VERSION - January 2026
 */
public class NexEDUApplication extends Application {

    private static final String TAG = "NexEDUApp";
    private static final String NOTIFICATION_CHANNEL_ID = "nexedu_alerts_v2";

    @Override
    public void onCreate() {
        super.onCreate();
        ThemeManager.applySavedTheme(this);

        Log.d(TAG, "========================================");
        Log.d(TAG, "Nex EDU Classes Application Starting");
        Log.d(TAG, "========================================");

        // Security: Register Activity Lifecycle Callbacks to apply security flags globally
        registerActivityLifecycleCallbacks(new ActivityLifecycleCallbacks() {
            @Override
            public void onActivityCreated(@NonNull Activity activity, @Nullable Bundle savedInstanceState) {
                // Block screen recording, screenshots, and hide content in recents
                // Toggling FLAG_SECURE for testing purpose
                if (BuildConfig.DEBUG) {
                    activity.getWindow().clearFlags(WindowManager.LayoutParams.FLAG_SECURE);
                } else {
                    activity.getWindow().setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE);
                }
                
                // Check for USB Debugging
//                checkUsbDebugging(activity);
            }

            @Override
            public void onActivityStarted(@NonNull Activity activity) {}

            @Override
            public void onActivityResumed(@NonNull Activity activity) {
                // Re-check USB Debugging on resume
//                checkUsbDebugging(activity);
            }

            @Override
            public void onActivityPaused(@NonNull Activity activity) {}

            @Override
            public void onActivityStopped(@NonNull Activity activity) {}

            @Override
            public void onActivitySaveInstanceState(@NonNull Activity activity, @NonNull Bundle outState) {}

            @Override
            public void onActivityDestroyed(@NonNull Activity activity) {}
        });

        // Initialize direct Firebase token synchronization.
        OneSignalManager.init(this);

        createNotificationChannel();
        Log.d(TAG, "Direct Firebase messaging initialized");
        Log.d(TAG, "========================================");
    }

    private void createNotificationChannel() {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            return;
        }

        NotificationManager notificationManager = getSystemService(NotificationManager.class);
        if (notificationManager == null) {
            return;
        }

        NotificationChannel existingChannel = notificationManager.getNotificationChannel(NOTIFICATION_CHANNEL_ID);
        if (existingChannel != null) {
            return;
        }

        Uri soundUri = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
        AudioAttributes audioAttributes = new AudioAttributes.Builder()
                .setUsage(AudioAttributes.USAGE_NOTIFICATION)
                .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION)
                .build();

        NotificationChannel notificationChannel = new NotificationChannel(
                NOTIFICATION_CHANNEL_ID,
                getString(R.string.app_name) + " Alerts",
                NotificationManager.IMPORTANCE_HIGH
        );
        notificationChannel.setDescription("Video, notice, notes, and live class alerts");
        notificationChannel.enableLights(true);
        notificationChannel.enableVibration(true);
        notificationChannel.setSound(soundUri, audioAttributes);
        notificationManager.createNotificationChannel(notificationChannel);
        Log.d(TAG, "✓ Notification channel created: " + NOTIFICATION_CHANNEL_ID);
    }

    /**
     * Blocks the app if USB Debugging is enabled
     */
//    private void checkUsbDebugging(Activity activity) {
//        if (activity == null) return;
//
//        boolean isAdbEnabled = Settings.Global.getInt(
//                activity.getContentResolver(),
//                Settings.Global.ADB_ENABLED, 0) != 0;
//
//        if (isAdbEnabled) {
//            Toast.makeText(activity, "Please disable USB Debugging to use this app for security reasons.", Toast.LENGTH_LONG).show();
//            activity.finishAffinity(); // Close all activities and exit
//            System.exit(0);
//        }
//    }

}
