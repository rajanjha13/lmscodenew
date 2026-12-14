package com.nexedu.classes.utils;

import android.app.Activity;
import android.app.NotificationManager;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Build;
import android.provider.Settings;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;

/**
 * Optional Student Study Focus Mode (Do Not Disturb).
 * Only activates when the student explicitly toggles it on, and cleanly
 * restores the phone's previous interruption filter when turned off.
 */
public final class FocusModeManager {

    private static final String PREFS = "nexedu_focus_prefs";
    private static final String KEY_ENABLED = "focus_dnd_enabled";
    private static final String KEY_PREV_FILTER = "focus_prev_filter";

    private FocusModeManager() {}

    public static boolean isFocusModeEnabled(Context context) {
        if (context == null) return false;
        SharedPreferences sp = context.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        if (!sp.getBoolean(KEY_ENABLED, false)) return false;
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.M) {
            NotificationManager nm = (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
            if (nm == null || !nm.isNotificationPolicyAccessGranted()) {
                return false;
            }
            int current = nm.getCurrentInterruptionFilter();
            return current == NotificationManager.INTERRUPTION_FILTER_ALARMS
                    || current == NotificationManager.INTERRUPTION_FILTER_PRIORITY
                    || current == NotificationManager.INTERRUPTION_FILTER_NONE;
        }
        return true;
    }

    public static boolean hasDndAccess(Context context) {
        if (context == null) return false;
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) return true;
        NotificationManager nm = (NotificationManager) context.getSystemService(Context.NOTIFICATION_SERVICE);
        return nm != null && nm.isNotificationPolicyAccessGranted();
    }

    public static void setFocusMode(Activity activity, boolean enable, Runnable onStateChanged) {
        if (activity == null || activity.isFinishing()) return;
        SharedPreferences sp = activity.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);

        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.M) {
            sp.edit().putBoolean(KEY_ENABLED, enable).apply();
            if (onStateChanged != null) onStateChanged.run();
            return;
        }

        NotificationManager nm = (NotificationManager) activity.getSystemService(Context.NOTIFICATION_SERVICE);
        if (nm == null) return;

        if (enable) {
            if (!nm.isNotificationPolicyAccessGranted()) {
                new AlertDialog.Builder(activity)
                        .setTitle("Enable Study Focus Mode (DND)")
                        .setMessage("Focus Mode silences distracting notifications while you study (alarms still ring). Grant Do Not Disturb access in Android Settings to use this optional feature.")
                        .setPositiveButton("Open Settings", (d, w) -> {
                            try {
                                Intent intent = new Intent(Settings.ACTION_NOTIFICATION_POLICY_ACCESS_SETTINGS);
                                activity.startActivity(intent);
                            } catch (Exception e) {
                                Toast.makeText(activity, "Unable to open Do Not Disturb settings", Toast.LENGTH_SHORT).show();
                            }
                        })
                        .setNegativeButton("Not Now", (d, w) -> {
                            if (onStateChanged != null) onStateChanged.run();
                        })
                        .show();
                return;
            }

            try {
                int prev = nm.getCurrentInterruptionFilter();
                sp.edit()
                        .putInt(KEY_PREV_FILTER, prev)
                        .putBoolean(KEY_ENABLED, true)
                        .apply();
                nm.setInterruptionFilter(NotificationManager.INTERRUPTION_FILTER_ALARMS);
                Toast.makeText(activity, "Focus Mode ON — Notifications silenced while studying", Toast.LENGTH_SHORT).show();
            } catch (Exception e) {
                Toast.makeText(activity, "Could not enable Focus Mode", Toast.LENGTH_SHORT).show();
            }
        } else {
            try {
                if (nm.isNotificationPolicyAccessGranted()) {
                    int prev = sp.getInt(KEY_PREV_FILTER, NotificationManager.INTERRUPTION_FILTER_ALL);
                    if (prev == NotificationManager.INTERRUPTION_FILTER_UNKNOWN) {
                        prev = NotificationManager.INTERRUPTION_FILTER_ALL;
                    }
                    nm.setInterruptionFilter(prev);
                }
                sp.edit().putBoolean(KEY_ENABLED, false).apply();
                Toast.makeText(activity, "Focus Mode OFF — Notifications restored", Toast.LENGTH_SHORT).show();
            } catch (Exception e) {
                sp.edit().putBoolean(KEY_ENABLED, false).apply();
            }
        }

        if (onStateChanged != null) onStateChanged.run();
    }

    public static void toggleFocusMode(Activity activity, Runnable onStateChanged) {
        boolean currentlyOn = isFocusModeEnabled(activity);
        setFocusMode(activity, !currentlyOn, onStateChanged);
    }
}
