package com.nexedu.classes.sharedpref;

import android.content.Context;
import android.content.SharedPreferences;

import com.nexedu.classes.model.ModelSettingRecord;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.google.gson.Gson;

public class SharedPref {

    private static SharedPreferences myPrefs;
    private static SharedPreferences.Editor prefsEditor;
    private static SharedPref instance;

    private static final String PREF_NAME = "cmaguru_prefs";

    private SharedPref(Context ctx) {
        myPrefs = ctx.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
        prefsEditor = myPrefs.edit();
    }

    public static SharedPref getInstance(Context ctx) {
        if (instance == null) {
            instance = new SharedPref(ctx.getApplicationContext());
        }
        return instance;
    }

    // ------------------------ Boolean ------------------------
    public boolean getBooleanValue(String key) {
        return myPrefs.getBoolean(key, false);
    }

    public boolean getBooleanValue(String key, boolean defaultValue) {
        return myPrefs.getBoolean(key, defaultValue);
    }

    public void setBooleanValue(String key, boolean value) {
        prefsEditor.putBoolean(key, value);
        prefsEditor.apply();
    }

    // ------------------------ String Methods ------------------------

    /**
     * Set string value
     */
    public void setStringValue(String key, String value) {
        prefsEditor.putString(key, value);
        prefsEditor.apply();
    }

    /**
     * Get string value with empty string default
     */
    public String getStringValue(String key) {
        return myPrefs.getString(key, "");
    }

    /**
     * Get string value with custom default
     */
    public String getStringValue(String key, String defaultValue) {
        return myPrefs.getString(key, defaultValue);
    }

    // ------------------------ Date Methods (Alias for String) ------------------------

    public void setDate(String key, String date) {
        prefsEditor.putString(key, date);
        prefsEditor.apply();
    }

    public String getDate(String key) {
        return myPrefs.getString(key, "");
    }

    public String getDate(String key, String defaultValue) {
        return myPrefs.getString(key, defaultValue);
    }

    // ------------------------ Generic String Methods (Legacy Support) ------------------------

    public void setString(String key, String value) {
        prefsEditor.putString(key, value);
        prefsEditor.apply();
    }

    public String getString(String key) {
        return myPrefs.getString(key, "");
    }

    public String getString(String key, String defaultValue) {
        return myPrefs.getString(key, defaultValue);
    }

    // ------------------------ Integer Methods ------------------------

    public void setIntValue(String key, int value) {
        prefsEditor.putInt(key, value);
        prefsEditor.apply();
    }

    public int getIntValue(String key) {
        return myPrefs.getInt(key, 0);
    }

    public int getIntValue(String key, int defaultValue) {
        return myPrefs.getInt(key, defaultValue);
    }

    // ------------------------ Long Methods ------------------------

    public void setLongValue(String key, long value) {
        prefsEditor.putLong(key, value);
        prefsEditor.apply();
    }

    public long getLongValue(String key) {
        return myPrefs.getLong(key, 0L);
    }

    public long getLongValue(String key, long defaultValue) {
        return myPrefs.getLong(key, defaultValue);
    }

    // ------------------------ Float Methods ------------------------

    public void setFloatValue(String key, float value) {
        prefsEditor.putFloat(key, value);
        prefsEditor.apply();
    }

    public float getFloatValue(String key) {
        return myPrefs.getFloat(key, 0f);
    }

    public float getFloatValue(String key, float defaultValue) {
        return myPrefs.getFloat(key, defaultValue);
    }

    // ------------------------ CHECK EXISTS ------------------------

    public boolean contains(String key) {
        return myPrefs.contains(key);
    }

    // ------------------------ CLEAR ALL ------------------------

    public void clearAllPreferences() {
        prefsEditor.clear();
        prefsEditor.apply();
    }

    // ------------------------ USER (studentData) - Original Method ------------------------

    public void setUser(String key, ModelLogin.Data user) {
        if (user == null) {
            prefsEditor.remove(key);
        } else {
            prefsEditor.putString(key, new Gson().toJson(user));
        }
        prefsEditor.apply();
    }

    public ModelLogin.Data getUser(String key) {
        String json = myPrefs.getString(key, "");

        if (json == null || json.trim().isEmpty()) {
            return new ModelLogin.Data();   // prevents null crashes
        }

        try {
            return new Gson().fromJson(json, ModelLogin.Data.class);
        } catch (Exception e) {
            e.printStackTrace();
            return new ModelLogin.Data();   // fallback
        }
    }

    // ------------------------ GENERIC USER METHOD (for flexibility) ------------------------

    public <T> void setUser(String key, T user) {
        if (user == null) {
            prefsEditor.remove(key);
        } else {
            prefsEditor.putString(key, new Gson().toJson(user));
        }
        prefsEditor.apply();
    }

    public <T> T getUser(String key, Class<T> clazz) {
        String json = myPrefs.getString(key, "");

        if (json == null || json.trim().isEmpty()) {
            try {
                return clazz.newInstance();   // return empty instance
            } catch (Exception e) {
                return null;
            }
        }

        try {
            return new Gson().fromJson(json, clazz);
        } catch (Exception e) {
            e.printStackTrace();
            try {
                return clazz.newInstance();   // fallback to empty instance
            } catch (Exception ex) {
                return null;
            }
        }
    }

    // ------------------------ OBJECT STORAGE (Generic) ------------------------

    /**
     * Store any object as JSON
     */
    public <T> void setObject(String key, T object) {
        if (object == null) {
            prefsEditor.remove(key);
        } else {
            prefsEditor.putString(key, new Gson().toJson(object));
        }
        prefsEditor.apply();
    }

    /**
     * Retrieve object from JSON
     */
    public <T> T getObject(String key, Class<T> clazz) {
        String json = myPrefs.getString(key, "");

        if (json == null || json.trim().isEmpty()) {
            return null;
        }

        try {
            return new Gson().fromJson(json, clazz);
        } catch (Exception e) {
            e.printStackTrace();
            return null;
        }
    }

    // ------------------------ APP SETTINGS ------------------------

    public void setSettingInfo(String key, ModelSettingRecord data) {
        if (data == null) {
            prefsEditor.remove(key);
        } else {
            prefsEditor.putString(key, new Gson().toJson(data));
        }
        prefsEditor.apply();
    }

    public ModelSettingRecord getSettingInfo(String key) {
        String json = myPrefs.getString(key, "");

        if (json == null || json.isEmpty()) return null;

        try {
            return new Gson().fromJson(json, ModelSettingRecord.class);
        } catch (Exception e) {
            e.printStackTrace();
            return null;
        }
    }

    // ------------------------ REMOVE SINGLE KEY ------------------------

    public void remove(String key) {
        prefsEditor.remove(key);
        prefsEditor.apply();
    }

    // ------------------------ BATCH HELPER METHODS ------------------------

    /**
     * Quick method to save selected batch
     */
    public void setSelectedBatch(String batchId, String batchName) {
        prefsEditor.putString("batch_id", batchId);
        prefsEditor.putString("selected_batch_name", batchName);
        prefsEditor.apply();
    }

    /**
     * Quick method to get selected batch ID
     */
    public String getSelectedBatchId() {
        return myPrefs.getString("batch_id", "");
    }

    /**
     * Quick method to get selected batch name
     */
    public String getSelectedBatchName() {
        return myPrefs.getString("selected_batch_name", "");
    }

    /**
     * Check if batch is selected
     */
    public boolean isBatchSelected() {
        String batchId = myPrefs.getString("batch_id", "");
        return batchId != null && !batchId.trim().isEmpty();
    }

    /**
     * Clear batch selection
     */
    public void clearBatchSelection() {
        prefsEditor.remove("batch_id");
        prefsEditor.remove("selected_batch_name");
        prefsEditor.remove("selected_course_name");
        prefsEditor.apply();
    }
}