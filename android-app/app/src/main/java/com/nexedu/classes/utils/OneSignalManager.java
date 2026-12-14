package com.nexedu.classes.utils;

import android.Manifest;
import android.content.Context;
import android.content.pm.PackageManager;
import android.os.Build;
import android.text.TextUtils;
import android.util.Log;

import androidx.core.app.NotificationManagerCompat;
import androidx.core.content.ContextCompat;

import com.google.firebase.messaging.FirebaseMessaging;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import org.json.JSONObject;

import java.util.Map;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Direct Firebase token manager. The legacy class name is retained so an app
 * update does not disturb login, logout, splash, or home-screen integrations.
 */
public final class OneSignalManager {
    private static final String TAG = "FirebasePushManager";
    private static Context context;
    private static String currentStudentId = "";
    private static String currentToken = "";

    private OneSignalManager() {}

    public static void init(Context ctx) {
        context = ctx.getApplicationContext();
        FirebaseMessaging.getInstance().setAutoInitEnabled(true);
    }

    public static void setUserInfo(String studentId, String batchId, String adminId) {
        if (context == null || TextUtils.isEmpty(studentId)) return;
        currentStudentId = studentId;
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            if (!task.isSuccessful() || TextUtils.isEmpty(task.getResult())) {
                Log.w(TAG, "Unable to obtain Firebase token", task.getException());
                return;
            }
            currentToken = task.getResult();
            SharedPref.getInstance(context).setStringValue("fcm_push_token", currentToken);
            uploadToken(studentId, currentToken);
        });
    }

    public static void updateToken(String token) {
        if (context == null || TextUtils.isEmpty(token)) return;
        currentToken = token;
        SharedPref.getInstance(context).setStringValue("fcm_push_token", token);
        String studentId = currentStudentId;
        if (TextUtils.isEmpty(studentId)) {
            ModelLogin.Data user = SharedPref.getInstance(context).getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
            if (user != null) studentId = user.getStudentId();
        }
        if (!TextUtils.isEmpty(studentId)) uploadToken(studentId, token);
    }

    private static void uploadToken(String studentId, String token) {
        ApiService api = RetrofitClient.getClient().create(ApiService.class);
        api.updateFirebaseToken(studentId, token).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (!response.isSuccessful()) Log.w(TAG, "Firebase token update HTTP " + response.code());
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable throwable) {
                Log.w(TAG, "Firebase token update failed", throwable);
            }
        });
    }

    public static void updateBatchId(String newBatchId) {
        // Batch targeting is resolved from server enrollment records.
    }

    public static void clearUserData() {
        currentStudentId = "";
        currentToken = "";
    }

    public static void requestPermission() {
        // Android 13+ permission is requested by MainActivity, which has an Activity context.
    }

    public static boolean isSubscribed() {
        if (context == null || !NotificationManagerCompat.from(context).areNotificationsEnabled()) return false;
        return Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU
                || ContextCompat.checkSelfPermission(context, Manifest.permission.POST_NOTIFICATIONS) == PackageManager.PERMISSION_GRANTED;
    }

    public static String getSubscriptionId() {
        return currentToken;
    }

    public static void getSubscriptionStatus(SubscriptionCallback callback) {
        if (callback == null) return;
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            String token = task.isSuccessful() ? task.getResult() : null;
            if (!TextUtils.isEmpty(token)) currentToken = token;
            boolean enabled = isSubscribed();
            callback.onStatus(enabled, token, enabled && !TextUtils.isEmpty(token));
        });
    }

    public static void getUserTags(TagsCallback callback) {
        if (callback != null) callback.onTags(new JSONObject());
    }

    public static void addTag(String key, String value) {}
    public static void removeTag(String key) {}
    public static void addTags(Map<String, String> tags) {}

    public static void printDebugInfo() {
        Log.d(TAG, "Firebase permission=" + isSubscribed() + ", tokenAvailable=" + !TextUtils.isEmpty(currentToken));
    }

    public interface TagsCallback {
        void onTags(JSONObject tags);
    }

    public interface SubscriptionCallback {
        void onStatus(boolean hasPermission, String subscriptionId, boolean isPushEnabled);
    }
}
