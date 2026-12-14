package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.graphics.Color;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.AppSyncManager;
import com.nexedu.classes.utils.LogoutHelper;
import com.nexedu.classes.utils.OfflineVideoManager;
import com.google.firebase.messaging.FirebaseMessaging;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class VideosActivity extends AppCompatActivity {

    private static final String TAG = "VideosActivity";

    private ImageView imgBack;
    private TextView tvTitle, tvSubtitle, tvCourseProgressLink;
    private ProgressBar progressBar;
    private RecyclerView recyclerView;
    private LinearLayout layoutEmpty;
    private TextView tvEmptyMessage;

    // Navigation
    private LinearLayout navHome, navBatches, navLibrary, navProfile;

    private ApiService apiService;
    private SharedPref sharedPref;

    private String batchId = "", batchName = "", adminId = "", studentId = "", authToken = "";
    private boolean grantRequestInFlight = false;
    private String currentSubjectId = "", currentSubjectName = "";
    private String currentChapterId = "", currentChapterName = "";

    private ViewState currentState = ViewState.SUBJECTS;

    private List<SubjectModel> subjects = new ArrayList<>();
    private List<ChapterModel> chapters = new ArrayList<>();
    private List<VideoModel> videos = new ArrayList<>();

    private enum ViewState { SUBJECTS, CHAPTERS, VIDEOS }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_videos);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadUserData();
        initializeViews();
        setupClickListeners();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleBackPress();
            }
        });

        Log.d(TAG, "==========================================");
        Log.d(TAG, "VideosActivity Started");
        Log.d(TAG, "Batch ID: " + batchId);
        Log.d(TAG, "Admin ID: " + adminId);
        Log.d(TAG, "Student ID: " + studentId);
        Log.d(TAG, "==========================================");

        ensureAuthTokenAndLoad();
    }

    /**
     * The server binds the student session to the current Firebase device
     * token. Existing installations may not have cached it yet, so obtain it
     * once before the lecture flow starts and reuse it for every request.
     */
    private void ensureAuthTokenAndLoad() {
        authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        if (!TextUtils.isEmpty(authToken)) {
            loadSubjects();
            return;
        }
        showProgress();
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            if (isDestroyed()) return;
            if (task.isSuccessful() && !TextUtils.isEmpty(task.getResult())) {
                authToken = task.getResult();
                sharedPref.setStringValue(AppConsts.TOKEN, authToken);
                loadSubjects();
            } else {
                showEmpty("Unable to verify this device. Please sign in again.");
            }
        });
    }

    private void loadUserData() {
        if (getIntent() != null) {
            batchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            batchName = getIntent().getStringExtra("batch_name");
        }

        if (TextUtils.isEmpty(batchId)) {
            batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        }
        if (TextUtils.isEmpty(batchName)) {
            batchName = sharedPref.getStringValue("selected_batch_name", "My Batch");
        }

        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null) {
            studentId = userData.getStudentId();
            adminId = userData.getAdminId();
        }

        if (TextUtils.isEmpty(studentId)) {
            studentId = sharedPref.getStringValue(AppConsts.STUDENT_ID, "");
        }
        if (TextUtils.isEmpty(adminId)) {
            adminId = sharedPref.getStringValue(AppConsts.IS_ADMIN, "");
        }
    }

    private void initializeViews() {
        imgBack = findViewById(R.id.imgBack);
        tvTitle = findViewById(R.id.tvTitle);
        tvSubtitle = findViewById(R.id.tvSubtitle);
        tvCourseProgressLink = findViewById(R.id.tvCourseProgressLink);
        progressBar = findViewById(R.id.progressBar);
        recyclerView = findViewById(R.id.recyclerView);
        layoutEmpty = findViewById(R.id.layoutEmpty);
        tvEmptyMessage = findViewById(R.id.tvEmptyMessage);

        navHome = findViewById(R.id.navHome);
        navBatches = findViewById(R.id.navBatches);
        navLibrary = findViewById(R.id.navLibrary);
        navProfile = findViewById(R.id.navProfile);

        // Setup RecyclerView with performance optimizations
        LinearLayoutManager layoutManager = new LinearLayoutManager(this);
        recyclerView.setLayoutManager(layoutManager);
        recyclerView.setItemViewCacheSize(20);
        recyclerView.setDrawingCacheEnabled(true);
        recyclerView.setDrawingCacheQuality(View.DRAWING_CACHE_QUALITY_HIGH);

        if (tvSubtitle != null) {
            tvSubtitle.setText(batchName);
            tvSubtitle.setVisibility(View.VISIBLE);
        }
        if (tvCourseProgressLink != null) {
            tvCourseProgressLink.setOnClickListener(v -> openCourseProgress());
        }
    }

    private void openCourseProgress() {
        if (TextUtils.isEmpty(batchId) || TextUtils.isEmpty(studentId)) {
            Toast.makeText(this, "Select a batch first", Toast.LENGTH_SHORT).show();
            return;
        }
        Intent intent = new Intent(this, CourseProgressActivity.class);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        intent.putExtra(AppConsts.STUDENT_ID, studentId);
        intent.putExtra("batch_name", batchName);
        startActivity(intent);
    }

    private void setupClickListeners() {
        if (imgBack != null) imgBack.setOnClickListener(v -> handleBackPress());

        if (navHome != null) navHome.setOnClickListener(v -> {
            startActivity(new Intent(this, HomeActivity.class)
                    .putExtra(AppConsts.BATCH_ID, batchId)
                    .setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP));
            finish();
        });

        if (navBatches != null) navBatches.setOnClickListener(v -> {
            // Navigate to My Course page for batch selection
            // Use FLAG_ACTIVITY_CLEAR_TOP to ensure fresh data load
            Intent intent = new Intent(this, MainActivity.class);
            intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
            startActivity(intent);
        });

        if (navLibrary != null) navLibrary.setOnClickListener(v -> {
            if (TextUtils.isEmpty(batchId)) {
                Toast.makeText(this, "Please select a batch first", Toast.LENGTH_LONG).show();
                return;
            }
            Intent intent = new Intent(this, LibraryActivity.class);
            intent.putExtra(AppConsts.BATCH_ID, batchId);
            intent.putExtra("batch_name", batchName);
            startActivity(intent);
        });

        if (navProfile != null) navProfile.setOnClickListener(v ->
                startActivity(new Intent(this, ProfileActivity.class)));
    }

    // ================== API CALLS ==================

    private void loadSubjects() {
        currentState = ViewState.SUBJECTS;
        updateTitle("Subjects");

        JSONArray cached = AppSyncManager.getCachedSubjects(this, studentId, batchId);
        if (cached != null && cached.length() > 0) {
            applySubjectsArray(cached);
        } else {
            showProgress();
        }

        Log.d(TAG, "Loading subjects with Batch ID: " + batchId);

        apiService.getSubjects(batchId, adminId, studentId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String jsonStr = response.body().string();

                        JSONObject json = new JSONObject(jsonStr);
                        if (isStatusSuccess(json)) {
                            JSONArray dataArray = json.optJSONArray("subject");
                            if (dataArray != null && dataArray.length() > 0) {
                                AppSyncManager.putCachedSubjects(VideosActivity.this, studentId, batchId, dataArray);
                                applySubjectsArray(dataArray);
                            } else if (subjects.isEmpty()) {
                                showEmpty("No subjects found.");
                            }
                        } else {
                            String msg = json.optString("msg", "No subjects available.");
                            if (handleAuthFailure(msg)) return;
                            if (subjects.isEmpty()) showEmpty(msg);
                        }
                    } else if (subjects.isEmpty()) {
                        showEmpty("Server Error: " + response.code());
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing subjects", e);
                    if (subjects.isEmpty()) showEmpty("Error parsing subjects");
                }
            }
            @Override public void onFailure(Call<ResponseBody> call, Throwable t) {
                Log.e(TAG, "Network failure loading subjects", t);
                if (subjects.isEmpty()) showEmpty("Network Error");
            }
        });
    }

    private void applySubjectsArray(JSONArray dataArray) {
        subjects.clear();
        for (int i = 0; i < dataArray.length(); i++) {
            JSONObject obj = dataArray.optJSONObject(i);
            if (obj == null) continue;
            SubjectModel model = new SubjectModel();
            model.id = obj.optString("id");
            model.name = obj.optString("subjectName", obj.optString("subject_name"));
            subjects.add(model);
        }
        if (subjects.isEmpty()) {
            showEmpty("No subjects found.");
        } else {
            displaySubjects();
        }
    }

    private void loadChapters(String subjectId, String subjectName) {
        currentState = ViewState.CHAPTERS;
        currentSubjectId = subjectId;
        currentSubjectName = subjectName;
        updateTitle(subjectName);

        JSONArray cached = AppSyncManager.getCachedVideoChapters(this, batchId, subjectId);
        if (cached != null && cached.length() > 0) {
            applyChaptersArray(cached);
        } else {
            showProgress();
        }

        Log.d(TAG, "Loading chapters for Subject ID: " + subjectId);

        apiService.getChapters(subjectId, studentId, batchId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String jsonStr = response.body().string();

                        JSONObject json = new JSONObject(jsonStr);
                        if (isStatusSuccess(json)) {
                            JSONArray dataArray = json.optJSONArray("chapter");
                            if (dataArray != null && dataArray.length() > 0) {
                                AppSyncManager.putCachedVideoChapters(VideosActivity.this, batchId, subjectId, dataArray);
                                applyChaptersArray(dataArray);
                            } else if (chapters.isEmpty()) {
                                showEmpty("No chapters found.");
                            }
                        } else {
                            String msg = json.optString("msg", "No chapters available.");
                            if (handleAuthFailure(msg)) return;
                            if (chapters.isEmpty()) showEmpty(msg);
                        }
                    } else if (chapters.isEmpty()) {
                        showEmpty("Server Error: " + response.code());
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing chapters", e);
                    if (chapters.isEmpty()) showEmpty("Error parsing chapters");
                }
            }
            @Override public void onFailure(Call<ResponseBody> call, Throwable t) {
                Log.e(TAG, "Network failure loading chapters", t);
                if (chapters.isEmpty()) showEmpty("Network Error");
            }
        });
    }

    private void applyChaptersArray(JSONArray dataArray) {
        chapters.clear();
        for (int i = 0; i < dataArray.length(); i++) {
            JSONObject obj = dataArray.optJSONObject(i);
            if (obj == null) continue;
            if (obj.has("videoCount") && obj.optInt("videoCount", 0) <= 0) {
                continue;
            }
            ChapterModel model = new ChapterModel();
            model.id = obj.optString("id");
            model.name = obj.optString("chapterName", obj.optString("chapter_name"));
            chapters.add(model);
        }
        if (chapters.isEmpty()) {
            showEmpty("No chapters with videos found.");
        } else {
            displayChapters();
        }
    }

    private void loadVideos(String chapterId, String chapterName) {
        currentState = ViewState.VIDEOS;
        currentChapterId = chapterId;
        currentChapterName = chapterName;
        updateTitle(chapterName);

        if (TextUtils.isEmpty(batchId)) {
            Toast.makeText(this, "Error: Batch ID is missing", Toast.LENGTH_LONG).show();
            showEmpty("Batch ID is required");
            return;
        }

        if (TextUtils.isEmpty(chapterId)) {
            Toast.makeText(this, "Error: Chapter ID is missing", Toast.LENGTH_LONG).show();
            showEmpty("Chapter ID is required");
            return;
        }

        JSONArray cached = AppSyncManager.getCachedVideos(this, studentId, batchId, chapterId);
        if (cached != null && cached.length() > 0) {
            applyVideosArray(cached);
        } else {
            showProgress();
        }

        Log.d(TAG, "Loading Videos - Batch: " + batchId + ", Chapter: " + chapterId);

        apiService.getVideoLectures(batchId, adminId, chapterId, "1", studentId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;

                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String jsonStr = response.body().string();

                        JSONObject json = new JSONObject(jsonStr);

                        if (isStatusSuccess(json)) {
                            JSONArray dataArray = json.optJSONArray("videoLecture");

                            if (dataArray != null && dataArray.length() > 0) {
                                AppSyncManager.putCachedVideos(VideosActivity.this, studentId, batchId, chapterId, dataArray);
                                applyVideosArray(dataArray);
                            } else if (videos.isEmpty()) {
                                showEmpty("No videos available for this chapter");
                            }
                        } else {
                            String msg = json.optString("msg", "Failed to load videos");
                            if (handleAuthFailure(msg)) return;
                            if (videos.isEmpty()) showEmpty(msg);
                        }
                    } else if (videos.isEmpty()) {
                        showEmpty("Server Error: " + response.code());
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing video response", e);
                    if (videos.isEmpty()) showEmpty("Error loading videos");
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                Log.e(TAG, "Network failure loading videos", t);
                if (videos.isEmpty()) showEmpty("Network Error");
            }
        });
    }

    private void applyVideosArray(JSONArray dataArray) {
        videos.clear();
        for (int i = 0; i < dataArray.length(); i++) {
            JSONObject obj = dataArray.optJSONObject(i);
            if (obj == null) continue;
            VideoModel model = new VideoModel();

            model.id = obj.optString("id");
            model.title = obj.optString("title");
            model.videoType = obj.optString("video_type", obj.optString("videoType", ""));
            String streamUrl = obj.optString("streamUrl", obj.optString("stream_url", ""));
            String rawUrl = obj.optString("url", "");
            model.url = !TextUtils.isEmpty(streamUrl) ? streamUrl : rawUrl;
            model.description = obj.optString("description");
            model.videoId = obj.optString("videoId", "");
            model.viewRestricted = obj.optInt("view_restricted", 0) == 1;
            model.viewLimitExempt = obj.optInt("view_limit_exempt", 0) == 1;
            model.viewsTotal = obj.optInt("views_total", -1);
            model.viewsRemaining = obj.optInt("views_remaining", -1);
            model.resumeActive = obj.optInt("resume_active", 0) == 1;

            if (!"gdrive".equalsIgnoreCase(model.videoType)
                    && !"gdrive_enc".equalsIgnoreCase(model.videoType)
                    && !"video".equalsIgnoreCase(model.videoType)
                    && (TextUtils.isEmpty(model.url) || !model.url.contains("/gdrive_stream/"))) {
                if (TextUtils.isEmpty(model.videoId) && !TextUtils.isEmpty(model.url)) {
                    model.videoId = extractYouTubeId(model.url);
                }
                model.videoId = cleanYouTubeId(model.videoId);
            }

            videos.add(model);
        }

        if (videos.isEmpty()) {
            showEmpty("No videos available for this chapter");
        } else {
            displayVideos();
        }
    }

    // ================= HELPER METHODS =================

    /**
     * Extract YouTube video ID from various URL formats
     */
    private String extractYouTubeId(String url) {
        if (TextUtils.isEmpty(url)) return "";

        try {
            // Pattern 1: youtube.com/watch?v=VIDEO_ID
            if (url.contains("youtube.com/watch")) {
                String[] parts = url.split("v=");
                if (parts.length > 1) {
                    return parts[1].split("[&?#]")[0];
                }
            }
            // Pattern 2: youtu.be/VIDEO_ID
            else if (url.contains("youtu.be/")) {
                String[] parts = url.split("youtu.be/");
                if (parts.length > 1) {
                    return parts[1].split("[&?#/]")[0];
                }
            }
            // Pattern 3: youtube.com/embed/VIDEO_ID
            else if (url.contains("youtube.com/embed/")) {
                String[] parts = url.split("/embed/");
                if (parts.length > 1) {
                    return parts[1].split("[&?#/]")[0];
                }
            }
            // Pattern 4: youtube.com/shorts/VIDEO_ID
            else if (url.contains("youtube.com/shorts/")) {
                String[] parts = url.split("/shorts/");
                if (parts.length > 1) {
                    return parts[1].split("[&?#/]")[0];
                }
            }
            // Pattern 5: youtube.com/v/VIDEO_ID
            else if (url.contains("youtube.com/v/")) {
                String[] parts = url.split("/v/");
                if (parts.length > 1) {
                    return parts[1].split("[&?#/]")[0];
                }
            }
        } catch (Exception e) {
            Log.e(TAG, "Error extracting YouTube ID", e);
        }

        return "";
    }

    /**
     * Clean YouTube ID - remove any query parameters
     * YouTube video IDs are exactly 11 characters
     */
    private String cleanYouTubeId(String id) {
        if (TextUtils.isEmpty(id)) return "";

        // Remove query parameters
        if (id.contains("?")) {
            id = id.split("\\?")[0];
        }
        if (id.contains("&")) {
            id = id.split("&")[0];
        }
        if (id.contains("#")) {
            id = id.split("#")[0];
        }

        // Trim to 11 characters if longer
        if (id.length() > 11) {
            id = id.substring(0, 11);
        }

        return id.trim();
    }

    private boolean isStatusSuccess(JSONObject json) {
        if (json.has("status")) {
            String s = String.valueOf(json.opt("status"));
            return s.equalsIgnoreCase("true") || s.equals("1") || s.equalsIgnoreCase("success");
        }
        return false;
    }

    private boolean handleAuthFailure(String msg) {
        if (TextUtils.isEmpty(msg)) return false;
        String lower = msg.toLowerCase();
        if (lower.contains("suspend") || lower.contains("logout") || lower.contains("session") || lower.contains("login again")) {
            Toast.makeText(this, msg, Toast.LENGTH_LONG).show();
            LogoutHelper.logout(this, studentId);
            return true;
        }
        return false;
    }

    private void updateTitle(String title) {
        if (tvTitle != null) tvTitle.setText(title);
    }

    private void showProgress() {
        progressBar.setVisibility(View.VISIBLE);
        recyclerView.setVisibility(View.GONE);
        layoutEmpty.setVisibility(View.GONE);
    }

    private void hideProgress() {
        progressBar.setVisibility(View.GONE);
    }

    private void showEmpty(String msg) {
        hideProgress();
        recyclerView.setVisibility(View.GONE);
        layoutEmpty.setVisibility(View.VISIBLE);
        tvEmptyMessage.setText(msg);
    }

    // ================= DATA DISPLAY =================

    private void displaySubjects() {
        hideProgress();
        layoutEmpty.setVisibility(View.GONE);
        recyclerView.setVisibility(View.VISIBLE);
        recyclerView.setAdapter(new SubjectAdapter(subjects, model -> loadChapters(model.id, model.name)));
    }

    /**
     * Filter chapters to only show those that have videos
     */
    private void displayChapters() {
        hideProgress();
        layoutEmpty.setVisibility(View.GONE);
        recyclerView.setVisibility(View.VISIBLE);
        recyclerView.setAdapter(new ChapterAdapter(chapters, model -> loadVideos(model.id, model.name)));
    }

    private void displayVideos() {
        hideProgress();
        layoutEmpty.setVisibility(View.GONE);
        recyclerView.setVisibility(View.VISIBLE);
        videoAdapter = new VideoAdapter(videos, video -> {
            Log.d(TAG, "==========================================");
            Log.d(TAG, "Opening Video Player:");
            Log.d(TAG, "  Title: " + video.title);
            Log.d(TAG, "==========================================");

            if (OfflineVideoManager.isOfflinePlayAllowed(this, video.id, batchId)) {
                openVideoPlayer(video);
            } else if (OfflineVideoManager.isDownloaded(this, video.id) && TextUtils.isEmpty(video.url) && !"gdrive_enc".equalsIgnoreCase(video.videoType)) {
                Toast.makeText(this, "Please connect to the internet once to verify your course access.", Toast.LENGTH_LONG).show();
            } else if ((video.viewRestricted && !video.viewLimitExempt) || "gdrive_enc".equalsIgnoreCase(video.videoType)) {
                requestPlaybackGrant(video);
            } else {
                openVideoPlayer(video);
            }
        });
        recyclerView.setAdapter(videoAdapter);
    }

    private VideoAdapter videoAdapter;

    private boolean isDownloadableVideo(VideoModel m) {
        if (m == null) return false;
        return "gdrive".equalsIgnoreCase(m.videoType)
                || "gdrive_enc".equalsIgnoreCase(m.videoType)
                || "video".equalsIgnoreCase(m.videoType)
                || (!TextUtils.isEmpty(m.url) && m.url.contains("/gdrive_stream/"));
    }

    private void onDownloadClick(VideoModel m) {
        if (OfflineVideoManager.isDownloaded(this, m.id)) {
            new AlertDialog.Builder(this)
                    .setTitle(m.title)
                    .setItems(new String[]{"Play Offline", "Delete Offline Copy"}, (d, which) -> {
                        if (which == 0) {
                            if (OfflineVideoManager.isOfflinePlayAllowed(this, m.id, batchId)) {
                                openVideoPlayer(m);
                            } else {
                                Toast.makeText(this, "Please connect to the internet once to verify your course access.", Toast.LENGTH_LONG).show();
                            }
                        } else {
                            OfflineVideoManager.deleteOfflineVideo(this, m.id);
                            if (videoAdapter != null) videoAdapter.notifyDataSetChanged();
                            Toast.makeText(this, "Offline copy deleted", Toast.LENGTH_SHORT).show();
                        }
                    })
                    .show();
            return;
        }
        if (OfflineVideoManager.isDownloading(m.id)) {
            int p = OfflineVideoManager.getDownloadProgress(m.id);
            Toast.makeText(this, "Downloading (" + Math.max(0, p) + "%)", Toast.LENGTH_SHORT).show();
            return;
        }
        if (!TextUtils.isEmpty(m.url) && !"gdrive_enc".equalsIgnoreCase(m.videoType)) {
            startOfflineDownload(m);
            return;
        }
        if ((m.viewRestricted && !m.viewLimitExempt) || "gdrive_enc".equalsIgnoreCase(m.videoType)) {
            Toast.makeText(this, "Preparing secure download...", Toast.LENGTH_SHORT).show();
            apiService.getVideoPlayGrant(studentId, authToken, batchId, m.id).enqueue(new Callback<ResponseBody>() {
                @Override
                public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                    if (isDestroyed()) return;
                    try {
                        if (response.isSuccessful() && response.body() != null) {
                            JSONObject json = new JSONObject(response.body().string());
                            if (isStatusSuccess(json)) {
                                String streamUrl = json.optString("streamUrl", "");
                                m.url = !TextUtils.isEmpty(streamUrl) ? streamUrl : json.optString("url", "");
                                JSONObject sh = json.optJSONObject("streamHeaders");
                                m.authBearer = sh != null ? sh.optString("Authorization", "") : "";
                                m.encrypted = json.optBoolean("encrypted", false);
                                m.decKey = json.optString("decKey", "");
                                m.decIv = json.optString("decIv", "");
                                if (!TextUtils.isEmpty(m.url)) {
                                    startOfflineDownload(m);
                                    return;
                                }
                            }
                            Toast.makeText(VideosActivity.this, json.optString("msg", "Unable to download lecture."), Toast.LENGTH_LONG).show();
                            return;
                        }
                    } catch (Exception ignored) {}
                    Toast.makeText(VideosActivity.this, "Unable to prepare download.", Toast.LENGTH_SHORT).show();
                }

                @Override
                public void onFailure(Call<ResponseBody> call, Throwable t) {
                    if (!isDestroyed()) {
                        Toast.makeText(VideosActivity.this, "Network error starting download.", Toast.LENGTH_SHORT).show();
                    }
                }
            });
        } else {
            Toast.makeText(this, "Stream URL unavailable for download.", Toast.LENGTH_SHORT).show();
        }
    }

    private void startOfflineDownload(VideoModel m) {
        Toast.makeText(this, "Downloading encrypted offline copy...", Toast.LENGTH_SHORT).show();
        java.util.Map<String, String> headers = null;
        if (!TextUtils.isEmpty(m.authBearer)) {
            headers = new java.util.HashMap<>();
            headers.put("Authorization", m.authBearer);
        }
        OfflineVideoManager.downloadVideo(
                this,
                m.id,
                m.title,
                batchId,
                batchName,
                currentSubjectName,
                currentChapterName,
                m.url,
                m.videoType,
                headers,
                m.encrypted,
                m.decKey,
                m.decIv,
                new OfflineVideoManager.DownloadListener() {
            @Override
            public void onProgress(String videoId, int percent) {
                if (!isDestroyed() && videoAdapter != null) {
                    videoAdapter.notifyDataSetChanged();
                }
            }

            @Override
            public void onCompleted(String videoId) {
                if (!isDestroyed()) {
                    if (videoAdapter != null) videoAdapter.notifyDataSetChanged();
                    Toast.makeText(VideosActivity.this, "Saved for offline playback inside app", Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onError(String videoId, String message) {
                if (!isDestroyed()) {
                    if (videoAdapter != null) videoAdapter.notifyDataSetChanged();
                    Toast.makeText(VideosActivity.this, "Download failed: " + message, Toast.LENGTH_LONG).show();
                }
            }
        });
        if (videoAdapter != null) videoAdapter.notifyDataSetChanged();
    }

    private void requestPlaybackGrant(VideoModel video) {
        if (grantRequestInFlight) return;
        if (video.viewsRemaining == 0 && !video.resumeActive) {
            Toast.makeText(this, "The view limit for this lecture has been reached.", Toast.LENGTH_LONG).show();
            return;
        }
        grantRequestInFlight = true;
        showProgress();
        apiService.getVideoPlayGrant(studentId, authToken, batchId, video.id).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                grantRequestInFlight = false;
                if (isDestroyed()) return;
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        JSONObject json = new JSONObject(response.body().string());
                        if (isStatusSuccess(json)) {
                            String streamUrl = json.optString("streamUrl", "");
                            video.url = !TextUtils.isEmpty(streamUrl) ? streamUrl : json.optString("url", "");
                            String grantedType = json.optString("video_type", json.optString("videoType", ""));
                            if (!TextUtils.isEmpty(grantedType)) {
                                video.videoType = grantedType;
                            }
                            JSONObject sh = json.optJSONObject("streamHeaders");
                            video.authBearer = sh != null ? sh.optString("Authorization", "") : "";
                            video.encrypted = json.optBoolean("encrypted", false);
                            video.decKey = json.optString("decKey", "");
                            video.decIv = json.optString("decIv", "");
                            if (!"gdrive".equalsIgnoreCase(video.videoType)
                                    && !"gdrive_enc".equalsIgnoreCase(video.videoType)
                                    && !"video".equalsIgnoreCase(video.videoType)
                                    && !video.url.contains("/gdrive_stream/")) {
                                video.videoId = cleanYouTubeId(extractYouTubeId(video.url));
                            }
                            video.viewsTotal = json.optInt("views_total", video.viewsTotal);
                            video.viewsRemaining = json.optInt("views_remaining", video.viewsRemaining);
                            video.resumeActive = true;
                            AppSyncManager.invalidateVideos(VideosActivity.this, batchId);
                            if (!TextUtils.isEmpty(video.url)) {
                                openVideoPlayer(video);
                                displayVideos();
                                return;
                            }
                        }
                        String msg = json.optString("msg", "Unable to start this lecture.");
                        if (handleAuthFailure(msg)) return;
                        Toast.makeText(VideosActivity.this, msg, Toast.LENGTH_LONG).show();
                    } else {
                        Toast.makeText(VideosActivity.this, "Unable to start this lecture.", Toast.LENGTH_LONG).show();
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing playback grant", e);
                    Toast.makeText(VideosActivity.this, "Unable to start this lecture.", Toast.LENGTH_LONG).show();
                }
                displayVideos();
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                grantRequestInFlight = false;
                if (isDestroyed()) return;
                Log.e(TAG, "Playback grant request failed", t);
                Toast.makeText(VideosActivity.this, "Network error. Please try again.", Toast.LENGTH_LONG).show();
                displayVideos();
            }
        });
    }

    private void openVideoPlayer(VideoModel video) {
        if (isDownloadableVideo(video)
                && !OfflineVideoManager.isDownloaded(this, video.id)
                && !OfflineVideoManager.isDownloading(video.id)
                && !TextUtils.isEmpty(video.url)
                && (video.url.startsWith("http://") || video.url.startsWith("https://"))) {
            startOfflineDownload(video);
        }
        Intent intent = new Intent(this, VideoPlayerActivity.class);
        intent.putExtra("video_id", video.id);
        intent.putExtra("video_title", video.title);
        intent.putExtra("video_url", video.url);
        intent.putExtra("video_type", video.videoType);
        intent.putExtra("youtube_id", video.videoId);
        intent.putExtra("view_restricted", video.viewRestricted);
        intent.putExtra("views_total", video.viewsTotal);
        intent.putExtra("views_remaining", video.viewsRemaining);
        intent.putExtra("resume_active", video.resumeActive);
        intent.putExtra("stream_auth", video.authBearer);
        intent.putExtra("enc_mode", video.encrypted);
        intent.putExtra("dec_key", video.decKey);
        intent.putExtra("dec_iv", video.decIv);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        intent.putExtra(AppConsts.STUDENT_ID, studentId);
        startActivity(intent);
    }

    private void handleBackPress() {
        if (currentState == ViewState.VIDEOS) {
            loadChapters(currentSubjectId, currentSubjectName);
        } else if (currentState == ViewState.CHAPTERS) {
            loadSubjects();
        } else {
            finish();
        }
    }

    // ================= MODELS =================
    public static class SubjectModel {
        String id, name;
    }

    public static class ChapterModel {
        String id, name;
        boolean hasVideos = false;
    }

    public static class VideoModel {
        String id, title, url, videoType, videoId, description;
        String authBearer = "", decKey = "", decIv = "";
        boolean viewRestricted, viewLimitExempt, resumeActive, encrypted;
        int viewsTotal = -1, viewsRemaining = -1;
    }

    // ================= ADAPTERS =================

    class SubjectAdapter extends RecyclerView.Adapter<SubjectAdapter.ViewHolder> {
        private final List<SubjectModel> list;
        private final OnItemClickListener<SubjectModel> listener;

        SubjectAdapter(List<SubjectModel> list, OnItemClickListener<SubjectModel> listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull @Override
        public ViewHolder onCreateViewHolder(@NonNull ViewGroup p, int t) {
            return new ViewHolder(LayoutInflater.from(p.getContext()).inflate(R.layout.item_subject, p, false));
        }

        @Override
        public void onBindViewHolder(@NonNull ViewHolder h, int p) {
            h.bind(list.get(p));
        }

        @Override
        public int getItemCount() {
            return list.size();
        }

        class ViewHolder extends RecyclerView.ViewHolder {
            TextView tvName;

            ViewHolder(View v) {
                super(v);
                tvName = v.findViewById(R.id.tvSubjectName);
            }

            void bind(SubjectModel m) {
                tvName.setText(m.name);
                itemView.setOnClickListener(v -> listener.onClick(m));
            }
        }
    }

    class ChapterAdapter extends RecyclerView.Adapter<ChapterAdapter.ViewHolder> {
        private final List<ChapterModel> list;
        private final OnItemClickListener<ChapterModel> listener;

        ChapterAdapter(List<ChapterModel> list, OnItemClickListener<ChapterModel> listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull @Override
        public ViewHolder onCreateViewHolder(@NonNull ViewGroup p, int t) {
            return new ViewHolder(LayoutInflater.from(p.getContext()).inflate(R.layout.item_chapter, p, false));
        }

        @Override
        public void onBindViewHolder(@NonNull ViewHolder h, int p) {
            h.bind(list.get(p));
        }

        @Override
        public int getItemCount() {
            return list.size();
        }

        class ViewHolder extends RecyclerView.ViewHolder {
            TextView tvName;

            ViewHolder(View v) {
                super(v);
                tvName = v.findViewById(R.id.tvChapterName);
            }

            void bind(ChapterModel m) {
                tvName.setText(m.name);
                itemView.setOnClickListener(v -> listener.onClick(m));
            }
        }
    }

    class VideoAdapter extends RecyclerView.Adapter<VideoAdapter.ViewHolder> {
        private final List<VideoModel> list;
        private final OnItemClickListener<VideoModel> listener;

        VideoAdapter(List<VideoModel> list, OnItemClickListener<VideoModel> listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull @Override
        public ViewHolder onCreateViewHolder(@NonNull ViewGroup p, int t) {
            return new ViewHolder(LayoutInflater.from(p.getContext()).inflate(R.layout.item_video, p, false));
        }

        @Override
        public void onBindViewHolder(@NonNull ViewHolder h, int p) {
            h.bind(list.get(p));
        }

        @Override
        public int getItemCount() {
            return list.size();
        }

        class ViewHolder extends RecyclerView.ViewHolder {
            TextView tvTitle, tvDesc, tvViewStatus, tvDownloadStatus;
            LinearLayout btnDownloadVideo;
            ImageView imgDownloadIcon;

            ViewHolder(View v) {
                super(v);
                tvTitle = v.findViewById(R.id.tvVideoTitle);
                tvDesc = v.findViewById(R.id.tvVideoDescription);
                tvViewStatus = v.findViewById(R.id.tvVideoViewStatus);
                btnDownloadVideo = v.findViewById(R.id.btnDownloadVideo);
                imgDownloadIcon = v.findViewById(R.id.imgDownloadIcon);
                tvDownloadStatus = v.findViewById(R.id.tvDownloadStatus);
            }

            void bind(VideoModel m) {
                if (tvTitle != null) {
                    tvTitle.setText(m.title);
                }

                if (tvDesc != null) {
                    if (!TextUtils.isEmpty(m.description)) {
                        tvDesc.setText(m.description);
                        tvDesc.setVisibility(View.VISIBLE);
                    } else {
                        tvDesc.setVisibility(View.GONE);
                    }
                }

                if (tvViewStatus != null) {
                    if (m.viewRestricted && !m.viewLimitExempt && m.viewsTotal >= 0) {
                        String status = m.resumeActive
                                ? "Resume available · " + m.viewsRemaining + " of " + m.viewsTotal + " views remaining"
                                : m.viewsRemaining + " of " + m.viewsTotal + " views remaining";
                        tvViewStatus.setText(status);
                        tvViewStatus.setVisibility(View.VISIBLE);
                    } else {
                        tvViewStatus.setVisibility(View.GONE);
                    }
                }

                if (btnDownloadVideo != null) {
                    if (isDownloadableVideo(m)) {
                        btnDownloadVideo.setVisibility(View.VISIBLE);
                        if (OfflineVideoManager.isDownloaded(VideosActivity.this, m.id)) {
                            if (tvDownloadStatus != null) {
                                tvDownloadStatus.setText("Downloaded");
                                tvDownloadStatus.setTextColor(Color.parseColor("#047857"));
                            }
                            if (imgDownloadIcon != null) {
                                imgDownloadIcon.setColorFilter(Color.parseColor("#047857"));
                            }
                        } else if (OfflineVideoManager.isDownloading(m.id)) {
                            int pct = Math.max(0, OfflineVideoManager.getDownloadProgress(m.id));
                            if (tvDownloadStatus != null) {
                                tvDownloadStatus.setText(pct + "%");
                                tvDownloadStatus.setTextColor(Color.parseColor("#D97706"));
                            }
                            if (imgDownloadIcon != null) {
                                imgDownloadIcon.setColorFilter(Color.parseColor("#D97706"));
                            }
                        } else {
                            if (tvDownloadStatus != null) {
                                tvDownloadStatus.setText("Download");
                                tvDownloadStatus.setTextColor(Color.parseColor("#1E3A8A"));
                            }
                            if (imgDownloadIcon != null) {
                                imgDownloadIcon.setColorFilter(Color.parseColor("#1E3A8A"));
                            }
                        }
                        btnDownloadVideo.setOnClickListener(v -> onDownloadClick(m));
                    } else {
                        btnDownloadVideo.setVisibility(View.GONE);
                    }
                }

                itemView.setOnClickListener(v -> listener.onClick(m));
            }
        }
    }

    interface OnItemClickListener<T> {
        void onClick(T item);
    }
}
