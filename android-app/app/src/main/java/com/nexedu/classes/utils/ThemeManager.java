package com.nexedu.classes.utils;

import android.content.Context;
import android.content.SharedPreferences;
import android.content.res.Configuration;

import androidx.appcompat.app.AppCompatDelegate;

/**
 * Persists and applies Light / True AMOLED Dark mode across the app.
 * Defaults to following the phone's system Light/Dark setting until the student
 * manually switches it. Strictly idempotent to prevent recreate loops.
 */
public final class ThemeManager {

    private static final String PREFS = "nexedu_theme_prefs";
    private static final String KEY_THEME_MODE = "theme_mode_v2"; // 0=system, 1=light, 2=dark

    public static final int MODE_SYSTEM = 0;
    public static final int MODE_LIGHT = 1;
    public static final int MODE_DARK = 2;

    private ThemeManager() {}

    public static int getSavedMode(Context context) {
        if (context == null) return MODE_SYSTEM;
        SharedPreferences sp = context.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        return sp.getInt(KEY_THEME_MODE, MODE_SYSTEM);
    }

    public static boolean isCurrentlyNight(Context context) {
        if (context == null) return false;
        int mode = context.getResources().getConfiguration().uiMode & Configuration.UI_MODE_NIGHT_MASK;
        return mode == Configuration.UI_MODE_NIGHT_YES;
    }

    /** Returns true if Dark Mode is currently active (explicitly or via System Dark Mode). */
    public static boolean isDarkModeEnabled(Context context) {
        int saved = getSavedMode(context);
        if (saved == MODE_DARK) return true;
        if (saved == MODE_LIGHT) return false;
        return isCurrentlyNight(context);
    }

    public static void applySavedTheme(Context context) {
        int saved = getSavedMode(context);
        int desired;
        if (saved == MODE_DARK) {
            desired = AppCompatDelegate.MODE_NIGHT_YES;
        } else if (saved == MODE_LIGHT) {
            desired = AppCompatDelegate.MODE_NIGHT_NO;
        } else {
            desired = AppCompatDelegate.MODE_NIGHT_FOLLOW_SYSTEM;
        }
        if (AppCompatDelegate.getDefaultNightMode() != desired) {
            AppCompatDelegate.setDefaultNightMode(desired);
        }
    }

    public static void setDarkMode(Context context, boolean enabled) {
        if (context == null) return;
        int newMode = enabled ? MODE_DARK : MODE_LIGHT;
        SharedPreferences sp = context.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
        sp.edit().putInt(KEY_THEME_MODE, newMode).commit();
        int desired = enabled
                ? AppCompatDelegate.MODE_NIGHT_YES
                : AppCompatDelegate.MODE_NIGHT_NO;
        if (AppCompatDelegate.getDefaultNightMode() != desired) {
            AppCompatDelegate.setDefaultNightMode(desired);
        }
    }

    public static void toggleDarkMode(Context context) {
        setDarkMode(context, !isDarkModeEnabled(context));
    }
}
