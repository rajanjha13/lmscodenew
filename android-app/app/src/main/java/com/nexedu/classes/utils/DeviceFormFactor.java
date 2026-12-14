package com.nexedu.classes.utils;

import android.app.Activity;
import android.content.Context;
import android.content.pm.ActivityInfo;

public final class DeviceFormFactor {

    private static final int TABLET_MIN_WIDTH_DP = 600;

    private DeviceFormFactor() {
    }

    public static boolean isTablet(Context context) {
        return context.getResources().getConfiguration().smallestScreenWidthDp >= TABLET_MIN_WIDTH_DP;
    }

    public static void applyDefaultOrientation(Activity activity) {
        // Keep every standard screen adaptive on phones, tablets, foldables and desktop windows.
        // Media screens may still rotate temporarily when the student explicitly enters fullscreen.
        activity.setRequestedOrientation(ActivityInfo.SCREEN_ORIENTATION_UNSPECIFIED);
    }
}
