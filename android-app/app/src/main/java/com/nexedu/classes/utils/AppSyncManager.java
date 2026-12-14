package com.nexedu.classes.utils;

import android.app.Activity;
import android.content.Context;
import android.os.Handler;
import android.os.Looper;
import android.text.TextUtils;
import android.util.Log;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.model.BannerModel;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.google.gson.Gson;
import com.google.gson.reflect.TypeToken;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.EOFException;
import java.io.IOException;
import java.lang.reflect.Type;
import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.List;
import java.util.Locale;
import java.util.Random;
import java.util.concurrent.CopyOnWriteArrayList;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Centralized cache-first state manager, crash-proof JSON parser, and
 * throttled/jittered background sync engine powered by POST home/app_sync_state.
 */
public final class AppSyncManager {

    private static final String TAG = "AppSyncManager";

    // Cooldown & TTL constants
    public static final long SYNC_COOLDOWN_MS = 20_000L;           // 20 seconds
    public static final long BANNER_TTL_MS = 30 * 60 * 1000L;      // 30 minutes
    public static final long BATCHES_TTL_MS = 10 * 60 * 1000L;     // 10 minutes
    public static final long PROGRESS_TTL_MS = 5 * 60 * 1000L;     // 5 minutes
    public static final long SUBJECTS_TTL_MS = 15 * 60 * 1000L;    // 15 minutes
    public static final long VIDEOS_TTL_MS = 20_000L;              // 20 seconds (stale-while-revalidate)
    public static final long LIBRARY_TTL_MS = 15 * 60 * 1000L;     // 15 minutes
    public static final long HOMEWORK_TTL_MS = 30_000L;            // 30 seconds

    // Jitter bounds (250 - 1200 ms)
    private static final int JITTER_MIN_MS = 250;
    private static final int JITTER_SPAN_MS = 951;

    // Cache key prefix
    private static final String PREFIX = "sync_v1_";

    private static final Handler MAIN_HANDLER = new Handler(Looper.getMainLooper());
    private static final Random RANDOM = new Random();

    // In-memory coalescing & cooldown state
    private static final CopyOnWriteArrayList<SyncCallback> PENDING_CALLBACKS = new CopyOnWriteArrayList<>();
    private static Runnable scheduledSyncRunnable = null;
    private static volatile boolean syncInFlight = false;
    private static volatile long lastSyncSuccessAtMs = 0L;
    private static volatile String lastSyncedStudentId = "";
    private static volatile String lastSyncedBatchId = "";
    private static volatile String attendanceInFlightKey = "";

    private AppSyncManager() {
    }

    public interface SyncCallback {
        void onSyncResult(SyncResult result);
        void onForceLogout(String message);
    }

    public static class SyncResult {
        public JSONArray enrolledBatches;
        public JSONArray activeLiveClasses;
        public JSONObject versionStamp;
        public boolean fromCache;
        public boolean batchesChanged;
        public boolean bannersChanged;
        public boolean videosChanged;
        public boolean libraryChanged;
        public boolean homeworkChanged;
    }

    // ==================== CRASH-PROOF GUARDS ====================

    public static boolean isActivityAlive(Activity activity) {
        return activity != null && !activity.isFinishing() && !activity.isDestroyed();
    }

    public static boolean isStatusTrue(JSONObject json) {
        if (json == null || !json.has("status")) {
            return false;
        }
        if (json.optBoolean("status", false)) {
            return true;
        }
        String s = String.valueOf(json.opt("status")).trim();
        return "true".equalsIgnoreCase(s) || "1".equals(s) || "success".equalsIgnoreCase(s);
    }

    /**
     * Safely reads and parses a Retrofit ResponseBody into a JSONObject.
     * Protects against HTML 502/504 error pages, truncated streams (EOFException),
     * malformed JSON, and null bodies so callers never crash.
     */
    public static JSONObject safeParseJson(Response<ResponseBody> response) {
        if (response == null || !response.isSuccessful() || response.body() == null) {
            return null;
        }
        try {
            String raw = response.body().string();
            if (raw == null) {
                return null;
            }
            String trimmed = raw.trim();
            if (trimmed.isEmpty() || trimmed.startsWith("<") || !trimmed.startsWith("{")) {
                Log.w(TAG, "Non-JSON response ignored (len=" + trimmed.length() + ")");
                return null;
            }
            return new JSONObject(trimmed);
        } catch (EOFException e) {
            Log.w(TAG, "Truncated HTTP response stream (EOFException)", e);
            return null;
        } catch (IOException e) {
            Log.w(TAG, "IO error reading response body", e);
            return null;
        } catch (JSONException e) {
            Log.w(TAG, "Malformed JSON payload", e);
            return null;
        } catch (Throwable t) {
            Log.e(TAG, "Unexpected error reading response body", t);
            return null;
        }
    }

    // ==================== GENERIC CACHE PRIMITIVES ====================

    private static void putCacheRaw(Context ctx, String key, String value) {
        if (ctx == null || TextUtils.isEmpty(key)) return;
        SharedPref sp = SharedPref.getInstance(ctx);
        sp.setStringValue(PREFIX + key, value != null ? value : "");
        sp.setLongValue(PREFIX + key + "_ts", System.currentTimeMillis());
    }

    private static String getCacheRaw(Context ctx, String key) {
        if (ctx == null || TextUtils.isEmpty(key)) return "";
        return SharedPref.getInstance(ctx).getStringValue(PREFIX + key, "");
    }

    private static long getCacheTimestamp(Context ctx, String key) {
        if (ctx == null || TextUtils.isEmpty(key)) return 0L;
        return SharedPref.getInstance(ctx).getLongValue(PREFIX + key + "_ts", 0L);
    }

    private static void bumpInvalidation(Context ctx, String domainKey) {
        if (ctx == null || TextUtils.isEmpty(domainKey)) return;
        SharedPref.getInstance(ctx).setLongValue(PREFIX + "inv_" + domainKey, System.currentTimeMillis());
    }

    private static long getInvalidationTimestamp(Context ctx, String domainKey) {
        if (ctx == null || TextUtils.isEmpty(domainKey)) return 0L;
        return SharedPref.getInstance(ctx).getLongValue(PREFIX + "inv_" + domainKey, 0L);
    }

    private static boolean isEntryFresh(Context ctx, String cacheKey, String domainKey, long ttlMs) {
        String raw = getCacheRaw(ctx, cacheKey);
        if (TextUtils.isEmpty(raw)) return false;
        long cachedAt = getCacheTimestamp(ctx, cacheKey);
        if (cachedAt <= 0L) return false;
        long invAt = getInvalidationTimestamp(ctx, domainKey);
        if (cachedAt < invAt) return false;
        return (System.currentTimeMillis() - cachedAt) < ttlMs;
    }

    // ==================== DOMAIN INVALIDATION HELPERS ====================

    public static void invalidateBanners(Context ctx) {
        bumpInvalidation(ctx, "banners");
    }

    public static void invalidateBatches(Context ctx, String studentId) {
        bumpInvalidation(ctx, "batches_" + safe(studentId));
    }

    public static void invalidateCourseProgress(Context ctx, String studentId, String batchId) {
        bumpInvalidation(ctx, "progress_" + safe(studentId) + "_" + safe(batchId));
    }

    public static void invalidateLiveClasses(Context ctx) {
        bumpInvalidation(ctx, "live");
    }

    public static void invalidateSubjects(Context ctx, String studentId, String batchId) {
        bumpInvalidation(ctx, "subjects_" + safe(batchId));
    }

    public static void invalidateVideos(Context ctx, String batchId) {
        if (TextUtils.isEmpty(batchId)) {
            String activeBatch = ctx != null ? SharedPref.getInstance(ctx).getStringValue(AppConsts.BATCH_ID, "") : "";
            bumpInvalidation(ctx, "videos_" + safe(activeBatch));
        } else {
            bumpInvalidation(ctx, "videos_" + safe(batchId));
        }
    }

    public static void invalidateLibrary(Context ctx, String batchId) {
        if (TextUtils.isEmpty(batchId)) {
            String activeBatch = ctx != null ? SharedPref.getInstance(ctx).getStringValue(AppConsts.BATCH_ID, "") : "";
            bumpInvalidation(ctx, "library_" + safe(activeBatch));
        } else {
            bumpInvalidation(ctx, "library_" + safe(batchId));
        }
    }

    public static void invalidateHomework(Context ctx, String batchId) {
        if (TextUtils.isEmpty(batchId)) {
            String activeBatch = ctx != null ? SharedPref.getInstance(ctx).getStringValue(AppConsts.BATCH_ID, "") : "";
            bumpInvalidation(ctx, "homework_" + safe(activeBatch));
        } else {
            bumpInvalidation(ctx, "homework_" + safe(batchId));
        }
    }

    /**
     * Clears in-memory sync state when a user logs out so a subsequent login starts clean.
     */
    public static void resetStateOnLogout(Context ctx) {
        if (scheduledSyncRunnable != null) {
            MAIN_HANDLER.removeCallbacks(scheduledSyncRunnable);
            scheduledSyncRunnable = null;
        }
        PENDING_CALLBACKS.clear();
        syncInFlight = false;
        lastSyncSuccessAtMs = 0L;
        lastSyncedStudentId = "";
        lastSyncedBatchId = "";
        attendanceInFlightKey = "";
    }

    // ==================== TYPED SCREEN CACHES ====================

    // 1. Banners
    public static List<BannerModel> getCachedBanners(Context ctx) {
        String raw = getCacheRaw(ctx, "banners");
        if (TextUtils.isEmpty(raw)) return null;
        try {
            Type listType = new TypeToken<List<BannerModel>>() {}.getType();
            return new Gson().fromJson(raw, listType);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedBanners(Context ctx, JSONArray bannersArray) {
        if (bannersArray == null) return;
        putCacheRaw(ctx, "banners", bannersArray.toString());
    }

    public static boolean isBannersFresh(Context ctx) {
        return isEntryFresh(ctx, "banners", "banners", BANNER_TTL_MS);
    }

    // 2. Course Progress
    public static JSONObject getCachedCourseProgress(Context ctx, String studentId, String batchId) {
        String raw = getCacheRaw(ctx, "progress_" + safe(studentId) + "_" + safe(batchId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONObject(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedCourseProgress(Context ctx, String studentId, String batchId, JSONObject progressJson) {
        if (progressJson == null) return;
        putCacheRaw(ctx, "progress_" + safe(studentId) + "_" + safe(batchId), progressJson.toString());
    }

    public static boolean isCourseProgressFresh(Context ctx, String studentId, String batchId) {
        String key = "progress_" + safe(studentId) + "_" + safe(batchId);
        return isEntryFresh(ctx, key, key, PROGRESS_TTL_MS);
    }

    // 3. Enrolled Batches
    public static JSONArray getCachedEnrolledBatchesJson(Context ctx, String studentId) {
        String raw = getCacheRaw(ctx, "batches_" + safe(studentId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static List<MainActivity.BatchModel> getCachedEnrolledBatches(Context ctx, String studentId) {
        JSONArray arr = getCachedEnrolledBatchesJson(ctx, studentId);
        if (arr == null) return null;
        return parseBatchModelsFromJsonArray(arr);
    }

    public static void putCachedEnrolledBatches(Context ctx, String studentId, JSONArray enrolledArray) {
        if (enrolledArray == null) return;
        putCacheRaw(ctx, "batches_" + safe(studentId), enrolledArray.toString());
    }

    public static boolean isEnrolledBatchesFresh(Context ctx, String studentId) {
        String key = "batches_" + safe(studentId);
        return isEntryFresh(ctx, key, key, BATCHES_TTL_MS);
    }

    public static List<MainActivity.BatchModel> parseBatchModelsFromJsonArray(JSONArray arr) {
        List<MainActivity.BatchModel> list = new ArrayList<>();
        if (arr == null) return list;
        for (int i = 0; i < arr.length(); i++) {
            JSONObject batchObj = arr.optJSONObject(i);
            if (batchObj == null) continue;
            String id = batchObj.optString("id", batchObj.optString("batchId", "")).trim();
            if (TextUtils.isEmpty(id)) continue;

            MainActivity.BatchModel batch = new MainActivity.BatchModel();
            batch.setBatchId(id);
            batch.setBatchName(batchObj.optString("batchName", batchObj.optString("batch_name", "")));
            batch.setCourseName(batchObj.optString("courseName", batchObj.optString("course_name", "")));
            batch.setBatchFee(batchObj.optString("batchPrice", ""));
            batch.setDiscountedFee(batchObj.optString("batchOfferPrice", ""));
            batch.setBatchImage(batchObj.optString("batchImage", ""));
            batch.setDescription(batchObj.optString("description", ""));
            batch.setStartDate(batchObj.optString("startDate", ""));
            batch.setBatchType(batchObj.optString("batchType", ""));
            batch.setCurrencyCode(batchObj.optString("currencyDecimalCode", "₹"));
            list.add(batch);
        }
        return list;
    }

    // 4. Active Live Classes
    public static JSONArray getCachedLiveClasses(Context ctx, String studentId) {
        String raw = getCacheRaw(ctx, "live_" + safe(studentId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedLiveClasses(Context ctx, String studentId, JSONArray liveArray) {
        if (liveArray == null) return;
        putCacheRaw(ctx, "live_" + safe(studentId), liveArray.toString());
    }

    // 5. Subjects (get_subject and view_subject_list)
    public static JSONArray getCachedSubjects(Context ctx, String studentId, String batchId) {
        String raw = getCacheRaw(ctx, "subjects_" + safe(studentId) + "_" + safe(batchId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedSubjects(Context ctx, String studentId, String batchId, JSONArray subjectsArray) {
        if (subjectsArray == null) return;
        putCacheRaw(ctx, "subjects_" + safe(studentId) + "_" + safe(batchId), subjectsArray.toString());
    }

    public static boolean isSubjectsFresh(Context ctx, String studentId, String batchId) {
        return isEntryFresh(ctx,
                "subjects_" + safe(studentId) + "_" + safe(batchId),
                "subjects_" + safe(batchId),
                SUBJECTS_TTL_MS);
    }

    public static JSONArray getCachedLibrarySubjects(Context ctx, String batchId) {
        String raw = getCacheRaw(ctx, "lib_subjects_" + safe(batchId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedLibrarySubjects(Context ctx, String batchId, JSONArray subjectsArray) {
        if (subjectsArray == null) return;
        putCacheRaw(ctx, "lib_subjects_" + safe(batchId), subjectsArray.toString());
    }

    public static boolean isLibrarySubjectsFresh(Context ctx, String batchId) {
        return isEntryFresh(ctx,
                "lib_subjects_" + safe(batchId),
                "library_" + safe(batchId),
                LIBRARY_TTL_MS);
    }

    // 6. Video Chapters & Video Lectures
    public static JSONArray getCachedVideoChapters(Context ctx, String batchId, String subjectId) {
        String raw = getCacheRaw(ctx, "vid_chapters_" + safe(batchId) + "_" + safe(subjectId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedVideoChapters(Context ctx, String batchId, String subjectId, JSONArray chaptersArray) {
        if (chaptersArray == null) return;
        putCacheRaw(ctx, "vid_chapters_" + safe(batchId) + "_" + safe(subjectId), chaptersArray.toString());
    }

    public static boolean isVideoChaptersFresh(Context ctx, String batchId, String subjectId) {
        return isEntryFresh(ctx,
                "vid_chapters_" + safe(batchId) + "_" + safe(subjectId),
                "videos_" + safe(batchId),
                VIDEOS_TTL_MS);
    }

    public static JSONArray getCachedVideos(Context ctx, String studentId, String batchId, String chapterId) {
        String raw = getCacheRaw(ctx, "videos_" + safe(studentId) + "_" + safe(batchId) + "_" + safe(chapterId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedVideos(Context ctx, String studentId, String batchId, String chapterId, JSONArray videosArray) {
        if (videosArray == null) return;
        putCacheRaw(ctx, "videos_" + safe(studentId) + "_" + safe(batchId) + "_" + safe(chapterId), videosArray.toString());
    }

    public static boolean isVideosFresh(Context ctx, String studentId, String batchId, String chapterId) {
        return isEntryFresh(ctx,
                "videos_" + safe(studentId) + "_" + safe(batchId) + "_" + safe(chapterId),
                "videos_" + safe(batchId),
                VIDEOS_TTL_MS);
    }

    // 7. Library Books & Notes (list_book_notes_paper full payload)
    public static JSONObject getCachedNotesAndPdf(Context ctx, String studentId, String batchId) {
        String raw = getCacheRaw(ctx, "notes_pdf_" + safe(studentId) + "_" + safe(batchId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONObject(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedNotesAndPdf(Context ctx, String studentId, String batchId, JSONObject payload) {
        if (payload == null) return;
        putCacheRaw(ctx, "notes_pdf_" + safe(studentId) + "_" + safe(batchId), payload.toString());
    }

    public static boolean isNotesAndPdfFresh(Context ctx, String studentId, String batchId) {
        return isEntryFresh(ctx,
                "notes_pdf_" + safe(studentId) + "_" + safe(batchId),
                "library_" + safe(batchId),
                LIBRARY_TTL_MS);
    }

    // 8. Homework Chapters & Items
    public static JSONArray getCachedHomeworkChapters(Context ctx, String batchId, String subjectId) {
        String raw = getCacheRaw(ctx, "hw_chapters_" + safe(batchId) + "_" + safe(subjectId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedHomeworkChapters(Context ctx, String batchId, String subjectId, JSONArray chaptersArray) {
        if (chaptersArray == null) return;
        putCacheRaw(ctx, "hw_chapters_" + safe(batchId) + "_" + safe(subjectId), chaptersArray.toString());
    }

    public static boolean isHomeworkChaptersFresh(Context ctx, String batchId, String subjectId) {
        return isEntryFresh(ctx,
                "hw_chapters_" + safe(batchId) + "_" + safe(subjectId),
                "homework_" + safe(batchId),
                HOMEWORK_TTL_MS);
    }

    public static JSONArray getCachedHomeworkItems(Context ctx, String batchId, String subjectId, String chapterId) {
        String raw = getCacheRaw(ctx, "hw_items_" + safe(batchId) + "_" + safe(subjectId) + "_" + safe(chapterId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONArray(raw);
        } catch (Exception e) {
            return null;
        }
    }

    public static void putCachedHomeworkItems(Context ctx, String batchId, String subjectId, String chapterId, JSONArray itemsArray) {
        if (itemsArray == null) return;
        putCacheRaw(ctx, "hw_items_" + safe(batchId) + "_" + safe(subjectId) + "_" + safe(chapterId), itemsArray.toString());
    }

    public static boolean isHomeworkItemsFresh(Context ctx, String batchId, String subjectId, String chapterId) {
        return isEntryFresh(ctx,
                "hw_items_" + safe(batchId) + "_" + safe(subjectId) + "_" + safe(chapterId),
                "homework_" + safe(batchId),
                HOMEWORK_TTL_MS);
    }

    // 9. Version Stamp
    public static JSONObject getCachedVersionStamp(Context ctx, String studentId, String batchId) {
        String raw = getCacheRaw(ctx, "vstamp_" + safe(studentId) + "_" + safe(batchId));
        if (TextUtils.isEmpty(raw)) return null;
        try {
            return new JSONObject(raw);
        } catch (Exception e) {
            return null;
        }
    }

    private static void putCachedVersionStamp(Context ctx, String studentId, String batchId, JSONObject stamp) {
        if (stamp == null) return;
        putCacheRaw(ctx, "vstamp_" + safe(studentId) + "_" + safe(batchId), stamp.toString());
    }

    // ==================== DAILY ATTENDANCE (ONCE PER DAY PER BATCH) ====================

    public static void pingDailyAttendanceIfNeeded(Context context, String studentId, String batchId) {
        if (context == null || TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            return;
        }
        final Context appCtx = context.getApplicationContext();
        final SharedPref sp = SharedPref.getInstance(appCtx);
        final String prefKey = "last_attendance_date_" + studentId.trim() + "_" + batchId.trim();
        final String today = new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(new Date());

        if (today.equals(sp.getStringValue(prefKey, ""))) {
            return; // Already recorded today for this student + batch
        }

        final String flightKey = studentId.trim() + "_" + batchId.trim() + "_" + today;
        if (flightKey.equals(attendanceInFlightKey)) {
            return;
        }
        attendanceInFlightKey = flightKey;

        ApiService apiService = RetrofitClient.getClient().create(ApiService.class);
        apiService.markAttendance(studentId, batchId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                attendanceInFlightKey = "";
                if (response.isSuccessful()) {
                    sp.setStringValue(prefKey, today);
                    Log.d(TAG, "Daily attendance recorded for " + prefKey + " -> " + today);
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                attendanceInFlightKey = "";
                Log.w(TAG, "Daily attendance ping failed (will retry next resume)", t);
            }
        });
    }

    // ==================== COALESCED + JITTERED BACKGROUND SYNC ====================

    public static void syncInBackground(
            Context context,
            String studentId,
            String batchId,
            String adminId,
            boolean force,
            boolean withJitter,
            SyncCallback callback
    ) {
        if (context == null || TextUtils.isEmpty(studentId)) {
            return;
        }
        final Context appCtx = context.getApplicationContext();
        final String safeStudentId = studentId.trim();
        final String safeBatchId = batchId != null ? batchId.trim() : "";
        final String safeAdminId = resolveAdminId(appCtx, adminId);

        long now = System.currentTimeMillis();
        boolean withinCooldown = !force
                && safeStudentId.equals(lastSyncedStudentId)
                && safeBatchId.equals(lastSyncedBatchId)
                && (now - lastSyncSuccessAtMs) < SYNC_COOLDOWN_MS;

        if (withinCooldown) {
            if (callback != null) {
                SyncResult cached = buildCachedResult(appCtx, safeStudentId, safeBatchId);
                MAIN_HANDLER.post(() -> callback.onSyncResult(cached));
            }
            return;
        }

        if (callback != null) {
            PENDING_CALLBACKS.add(callback);
        }

        if (syncInFlight) {
            return; // Coalesce onto active HTTP call
        }

        if (scheduledSyncRunnable != null) {
            if (!force) {
                return; // Coalesce onto already-scheduled jitter timer
            }
            MAIN_HANDLER.removeCallbacks(scheduledSyncRunnable);
            scheduledSyncRunnable = null;
        }

        int delayMs = withJitter ? (JITTER_MIN_MS + RANDOM.nextInt(JITTER_SPAN_MS)) : 0;
        scheduledSyncRunnable = () -> {
            scheduledSyncRunnable = null;
            executeSyncNetworkCall(appCtx, safeStudentId, safeBatchId, safeAdminId);
        };

        if (delayMs > 0) {
            MAIN_HANDLER.postDelayed(scheduledSyncRunnable, delayMs);
        } else {
            MAIN_HANDLER.post(scheduledSyncRunnable);
        }
    }

    private static void executeSyncNetworkCall(
            final Context appCtx,
            final String studentId,
            final String batchId,
            final String adminId
    ) {
        if (syncInFlight) return;
        syncInFlight = true;

        final SharedPref sp = SharedPref.getInstance(appCtx);
        final String token = sp.getStringValue(AppConsts.TOKEN, "");
        final ApiService apiService = RetrofitClient.getClient().create(ApiService.class);

        apiService.appSyncState(studentId, batchId, adminId, token).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                syncInFlight = false;
                JSONObject json = safeParseJson(response);

                if (json == null) {
                    // Transient 502/504/HTML/malformed response: NEVER log out student!
                    Log.w(TAG, "app_sync_state returned non-JSON or HTTP " + response.code() + "; keeping cached state");
                    dispatchSyncResult(buildCachedResult(appCtx, studentId, batchId));
                    return;
                }

                boolean forceLogout = json.optBoolean("forceLogout", false);
                if (forceLogout) {
                    String msg = json.optString("msg", "Session expired. Please login again.");
                    dispatchForceLogout(appCtx, studentId, msg);
                    return;
                }

                if (!isStatusTrue(json) || !json.optBoolean("sessionValid", true)) {
                    // Do not force logout unless server explicitly sent forceLogout == true
                    Log.w(TAG, "app_sync_state status false without forceLogout; keeping session");
                    dispatchSyncResult(buildCachedResult(appCtx, studentId, batchId));
                    return;
                }

                lastSyncSuccessAtMs = System.currentTimeMillis();
                lastSyncedStudentId = studentId;
                lastSyncedBatchId = batchId;

                SyncResult result = new SyncResult();
                result.fromCache = false;

                // 1. Enrolled batches
                JSONArray enrolled = json.optJSONArray("enrolledBatches");
                if (enrolled != null) {
                    JSONArray oldEnrolled = getCachedEnrolledBatchesJson(appCtx, studentId);
                    result.batchesChanged = (oldEnrolled == null || !oldEnrolled.toString().equals(enrolled.toString()));
                    putCachedEnrolledBatches(appCtx, studentId, enrolled);
                    reconcileStudentBatchesInPrefs(sp, enrolled);
                    List<MainActivity.BatchModel> activeModels = parseBatchModelsFromJsonArray(enrolled);
                    List<String> activeIds = new ArrayList<>();
                    for (MainActivity.BatchModel bm : activeModels) {
                        activeIds.add(bm.getBatchId());
                    }
                    OfflineVideoManager.syncOfflineAccessWithEnrolledBatches(appCtx, activeIds);
                    result.enrolledBatches = enrolled;
                } else {
                    result.enrolledBatches = getCachedEnrolledBatchesJson(appCtx, studentId);
                }

                // 2. Active live classes
                JSONArray activeLive = json.optJSONArray("activeLiveClasses");
                if (activeLive != null) {
                    putCachedLiveClasses(appCtx, studentId, activeLive);
                    result.activeLiveClasses = activeLive;
                } else {
                    result.activeLiveClasses = getCachedLiveClasses(appCtx, studentId);
                }

                // 3. Version stamp delta check
                JSONObject newStamp = json.optJSONObject("versionStamp");
                if (newStamp != null) {
                    result.versionStamp = newStamp;
                    JSONObject prevStamp = getCachedVersionStamp(appCtx, studentId, batchId);
                    if (prevStamp != null) {
                        if (!prevStamp.optString("batchesHash", "").equals(newStamp.optString("batchesHash", ""))) {
                            result.batchesChanged = true;
                            invalidateBatches(appCtx, studentId);
                        }
                        String prevBannerHash = prevStamp.optString("bannerHash", "");
                        String newBannerHash = newStamp.optString("bannerHash", "");
                        if (!prevBannerHash.isEmpty() && !prevBannerHash.equals(newBannerHash)) {
                            result.bannersChanged = true;
                            invalidateBanners(appCtx);
                        }
                        if (prevStamp.optInt("videoMaxId", -1) != newStamp.optInt("videoMaxId", -1)
                                || prevStamp.optInt("videoCount", -1) != newStamp.optInt("videoCount", -1)) {
                            result.videosChanged = true;
                            invalidateVideos(appCtx, batchId);
                            invalidateSubjects(appCtx, studentId, batchId);
                        }
                        if (prevStamp.optInt("notesMaxId", -1) != newStamp.optInt("notesMaxId", -1)
                                || prevStamp.optInt("booksMaxId", -1) != newStamp.optInt("booksMaxId", -1)) {
                            result.libraryChanged = true;
                            invalidateLibrary(appCtx, batchId);
                        }
                        if (prevStamp.optInt("homeworkMaxId", -1) != newStamp.optInt("homeworkMaxId", -1)
                                || prevStamp.optInt("homeworkCount", -1) != newStamp.optInt("homeworkCount", -1)) {
                            result.homeworkChanged = true;
                            invalidateHomework(appCtx, batchId);
                            invalidateSubjects(appCtx, studentId, batchId);
                        }
                    }
                    putCachedVersionStamp(appCtx, studentId, batchId, newStamp);
                }

                dispatchSyncResult(result);
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                syncInFlight = false;
                Log.w(TAG, "app_sync_state network failure (keeping cached state)", t);
                dispatchSyncResult(buildCachedResult(appCtx, studentId, batchId));
            }
        });
    }

    private static SyncResult buildCachedResult(Context appCtx, String studentId, String batchId) {
        SyncResult r = new SyncResult();
        r.fromCache = true;
        r.enrolledBatches = getCachedEnrolledBatchesJson(appCtx, studentId);
        r.activeLiveClasses = getCachedLiveClasses(appCtx, studentId);
        r.versionStamp = getCachedVersionStamp(appCtx, studentId, batchId);
        return r;
    }

    private static void dispatchSyncResult(final SyncResult result) {
        List<SyncCallback> snapshot = new ArrayList<>(PENDING_CALLBACKS);
        PENDING_CALLBACKS.clear();
        MAIN_HANDLER.post(() -> {
            for (SyncCallback cb : snapshot) {
                try {
                    cb.onSyncResult(result);
                } catch (Exception e) {
                    Log.e(TAG, "Callback error in onSyncResult", e);
                }
            }
        });
    }

    private static void dispatchForceLogout(final Context appCtx, final String studentId, final String msg) {
        List<SyncCallback> snapshot = new ArrayList<>(PENDING_CALLBACKS);
        PENDING_CALLBACKS.clear();
        MAIN_HANDLER.post(() -> {
            if (snapshot.isEmpty()) {
                LogoutHelper.logout(appCtx, studentId);
                return;
            }
            for (SyncCallback cb : snapshot) {
                try {
                    cb.onForceLogout(msg);
                } catch (Exception e) {
                    Log.e(TAG, "Callback error in onForceLogout", e);
                }
            }
        });
    }

    /**
     * Reconciles STUDENT_DATA and primary selected BATCH_ID against server's enrolledBatches.
     */
    public static void reconcileStudentBatchesInPrefs(SharedPref sp, JSONArray enrolledArray) {
        if (sp == null || enrolledArray == null) return;
        List<MainActivity.BatchModel> models = parseBatchModelsFromJsonArray(enrolledArray);
        List<String> freshIds = new ArrayList<>();
        String primaryName = "";
        for (MainActivity.BatchModel b : models) {
            freshIds.add(b.getBatchId());
            if (TextUtils.isEmpty(primaryName)) {
                primaryName = b.getBatchName();
            }
        }

        ModelLogin.Data studentData = sp.getUser(AppConsts.STUDENT_DATA);
        if (studentData != null && !TextUtils.isEmpty(studentData.getStudentId())) {
            studentData.setBatchId(TextUtils.join(",", freshIds));
            if (!TextUtils.isEmpty(primaryName)) {
                studentData.setBatchName(primaryName);
            }
            sp.setUser(AppConsts.STUDENT_DATA, studentData);
        }

        if (!models.isEmpty()) {
            String selectedId = sp.getStringValue(AppConsts.BATCH_ID, "");
            if (TextUtils.isEmpty(selectedId) || !freshIds.contains(selectedId)) {
                MainActivity.BatchModel primary = models.get(0);
                sp.setStringValue(AppConsts.BATCH_ID, primary.getBatchId());
                sp.setStringValue("selected_batch_name", primary.getBatchName());
                sp.setStringValue("selected_course_name", primary.getCourseName());
            } else {
                // Keep batch name in sync if admin renamed the currently selected batch
                for (MainActivity.BatchModel m : models) {
                    if (selectedId.equals(m.getBatchId())) {
                        if (!TextUtils.isEmpty(m.getBatchName())) {
                            sp.setStringValue("selected_batch_name", m.getBatchName());
                        }
                        if (!TextUtils.isEmpty(m.getCourseName())) {
                            sp.setStringValue("selected_course_name", m.getCourseName());
                        }
                        break;
                    }
                }
            }
        }
    }

    private static String resolveAdminId(Context ctx, String providedAdminId) {
        if (!TextUtils.isEmpty(providedAdminId)) return providedAdminId.trim();
        SharedPref sp = SharedPref.getInstance(ctx);
        ModelLogin.Data user = sp.getUser(AppConsts.STUDENT_DATA);
        if (user != null && !TextUtils.isEmpty(user.getAdminId())) {
            return user.getAdminId().trim();
        }
        return sp.getStringValue(AppConsts.IS_ADMIN, "");
    }

    private static String safe(String s) {
        return s == null ? "" : s.trim();
    }
}
