package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.app.Dialog;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.drawable.ColorDrawable;
import android.net.Uri;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.Gravity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.Window;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.bumptech.glide.Glide;
import com.bumptech.glide.load.model.GlideUrl;
import com.bumptech.glide.load.model.LazyHeaders;
import com.google.android.material.bottomsheet.BottomSheetDialog;
import com.google.firebase.messaging.FirebaseMessaging;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.AppSyncManager;
import com.nexedu.classes.utils.LogoutHelper;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * 3-Level Homework Drill-Down Screen:
 * Batch -> Level 1: Subjects -> Level 2: Topics / Chapters (with count badge) -> Level 3: Homework List.
 */
public class HomeworkActivity extends AppCompatActivity {

    private static final String TAG = "HomeworkActivity";

    private ImageView imgBack;
    private TextView tvTitle, tvSubtitle, tvStepBadge;
    private SwipeRefreshLayout swipeRefresh;
    private RecyclerView recyclerView;
    private ProgressBar progressBar;
    private LinearLayout layoutEmpty;
    private TextView tvEmptyMessage, btnEmptyRetry;

    // Bottom Navigation
    private LinearLayout navHome, navBatches, navLibrary, navProfile;

    private ApiService apiService;
    private SharedPref sharedPref;

    private String batchId = "", batchName = "", adminId = "", studentId = "", authToken = "";
    private String currentSubjectId = "", currentSubjectName = "";
    private String currentChapterId = "", currentChapterName = "";

    // Optional deep-link targets from push notification
    private String deepLinkSubjectTarget = "";
    private String deepLinkChapterTarget = "";
    private boolean deepLinkConsumed = false;

    private enum ViewState { SUBJECTS, CHAPTERS, HOMEWORKS }
    private ViewState currentState = ViewState.SUBJECTS;

    private final List<SubjectModel> subjects = new ArrayList<>();
    private final List<HomeworkChapterModel> chapters = new ArrayList<>();
    private final List<HomeworkItemModel> homeworks = new ArrayList<>();

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_homework);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadUserDataAndIntent();
        initializeViews();
        setupClickListeners();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleBackPress();
            }
        });

        if (TextUtils.isEmpty(batchId) || TextUtils.isEmpty(studentId)) {
            showEmpty("Please select an active batch first.");
            return;
        }

        ensureAuthTokenAndLoadSubjects(false);
    }

    private void loadUserDataAndIntent() {
        if (getIntent() != null) {
            batchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            batchName = getIntent().getStringExtra(AppConsts.BATCH_NAME);
            if (TextUtils.isEmpty(batchName)) {
                batchName = getIntent().getStringExtra("batch_name");
            }
            deepLinkSubjectTarget = firstNonEmpty(
                    getIntent().getStringExtra(AppConsts.SUBJECT_ID),
                    getIntent().getStringExtra(AppConsts.SUBJECT)
            );
            deepLinkChapterTarget = firstNonEmpty(
                    getIntent().getStringExtra(AppConsts.CHAPTER_ID),
                    getIntent().getStringExtra("chapter")
            );
        }

        if (TextUtils.isEmpty(batchId)) {
            batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        }
        if (TextUtils.isEmpty(batchName)) {
            batchName = sharedPref.getStringValue("selected_batch_name", "My Batch");
        }

        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA);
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
        authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
    }

    private void initializeViews() {
        imgBack = findViewById(R.id.imgBack);
        tvTitle = findViewById(R.id.tvTitle);
        tvSubtitle = findViewById(R.id.tvSubtitle);
        tvStepBadge = findViewById(R.id.tvStepBadge);
        swipeRefresh = findViewById(R.id.swipeRefresh);
        recyclerView = findViewById(R.id.recyclerView);
        progressBar = findViewById(R.id.progressBar);
        layoutEmpty = findViewById(R.id.layoutEmpty);
        tvEmptyMessage = findViewById(R.id.tvEmptyMessage);
        btnEmptyRetry = findViewById(R.id.btnEmptyRetry);

        navHome = findViewById(R.id.navHome);
        navBatches = findViewById(R.id.navBatches);
        navLibrary = findViewById(R.id.navLibrary);
        navProfile = findViewById(R.id.navProfile);

        LinearLayoutManager lm = new LinearLayoutManager(this);
        recyclerView.setLayoutManager(lm);
        recyclerView.setItemViewCacheSize(20);

        if (swipeRefresh != null) {
            swipeRefresh.setColorSchemeColors(0xFF001F3F, 0xFF1A3A6E);
            swipeRefresh.setOnRefreshListener(this::refreshCurrentLevel);
        }
    }

    private void setupClickListeners() {
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> handleBackPress());
        }
        if (btnEmptyRetry != null) {
            btnEmptyRetry.setOnClickListener(v -> refreshCurrentLevel());
        }
        if (navHome != null) {
            navHome.setOnClickListener(v -> {
                startActivity(new Intent(this, HomeActivity.class)
                        .putExtra(AppConsts.BATCH_ID, batchId)
                        .setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP));
                finish();
            });
        }
        if (navBatches != null) {
            navBatches.setOnClickListener(v -> {
                Intent intent = new Intent(this, MainActivity.class);
                intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }
        if (navLibrary != null) {
            navLibrary.setOnClickListener(v -> {
                Intent intent = new Intent(this, LibraryActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
                intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP);
                startActivity(intent);
            });
        }
        if (navProfile != null) {
            navProfile.setOnClickListener(v -> startActivity(new Intent(this, ProfileActivity.class)));
        }
    }

    private void refreshCurrentLevel() {
        if (currentState == ViewState.SUBJECTS) {
            AppSyncManager.invalidateSubjects(this, studentId, batchId);
            loadSubjects(true);
        } else if (currentState == ViewState.CHAPTERS) {
            AppSyncManager.invalidateHomework(this, batchId);
            loadHomeworkChapters(currentSubjectId, currentSubjectName, true);
        } else {
            AppSyncManager.invalidateHomework(this, batchId);
            loadHomeworkItems(currentChapterId, currentChapterName, true);
        }
    }

    private void ensureAuthTokenAndLoadSubjects(boolean forceRefresh) {
        // Render cached subjects immediately if available (0 ms blocking!)
        JSONArray cachedSubjects = AppSyncManager.getCachedSubjects(this, studentId, batchId);
        if (cachedSubjects != null && cachedSubjects.length() > 0 && !forceRefresh) {
            currentState = ViewState.SUBJECTS;
            updateHeader("Homework", batchName, "Subjects");
            parseAndDisplaySubjects(cachedSubjects);
            if (AppSyncManager.isSubjectsFresh(this, studentId, batchId)) {
                maybeFollowDeepLinkFromSubjects();
                return;
            }
        }

        if (!TextUtils.isEmpty(authToken)) {
            loadSubjects(forceRefresh);
            return;
        }

        if (subjects.isEmpty()) {
            showProgress();
        }
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            if (!AppSyncManager.isActivityAlive(this)) return;
            if (task.isSuccessful() && !TextUtils.isEmpty(task.getResult())) {
                authToken = task.getResult();
                sharedPref.setStringValue(AppConsts.TOKEN, authToken);
            }
            loadSubjects(forceRefresh);
        });
    }

    // ==================== LEVEL 1: SUBJECTS ====================

    private void loadSubjects(boolean forceNetwork) {
        currentState = ViewState.SUBJECTS;
        updateHeader("Homework", batchName, "Subjects");

        JSONArray cached = AppSyncManager.getCachedSubjects(this, studentId, batchId);
        boolean hasCached = false;
        if (cached != null && cached.length() > 0) {
            parseAndDisplaySubjects(cached);
            hasCached = true;
            if (!forceNetwork && AppSyncManager.isSubjectsFresh(this, studentId, batchId)) {
                stopRefreshing();
                maybeFollowDeepLinkFromSubjects();
                return;
            }
        }

        if (!hasCached) {
            showProgress();
        }

        final boolean hadCached = hasCached;
        apiService.getSubjects(batchId, adminId, studentId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                stopRefreshing();

                JSONObject json = AppSyncManager.safeParseJson(response);
                if (json == null) {
                    if (!hadCached) {
                        loadSubjectsFallback();
                    }
                    return;
                }

                if (AppSyncManager.isStatusTrue(json)) {
                    JSONArray arr = json.optJSONArray("subject");
                    if (arr == null) arr = json.optJSONArray("subjectData");
                    if (arr == null) arr = json.optJSONArray("data");

                    if (arr != null && arr.length() > 0) {
                        AppSyncManager.putCachedSubjects(HomeworkActivity.this, studentId, batchId, arr);
                        if (currentState == ViewState.SUBJECTS) {
                            parseAndDisplaySubjects(arr);
                            maybeFollowDeepLinkFromSubjects();
                        }
                    } else if (!hadCached) {
                        showEmpty("No subjects found for this batch.");
                    }
                } else {
                    String msg = json.optString("msg", "No subjects available.");
                    if (handleAuthFailure(msg)) return;
                    if (!hadCached) {
                        loadSubjectsFallback();
                    }
                }
            }

            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                stopRefreshing();
                Log.w(TAG, "Network failure loading subjects", t);
                if (!hadCached) {
                    showEmpty("Unable to load subjects. Pull down to retry.");
                }
            }
        });
    }

    private void loadSubjectsFallback() {
        apiService.getSubjectList(batchId, studentId, SharedPref.getInstance(this).getStringValue(AppConsts.TOKEN, "")).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                stopRefreshing();
                JSONObject json = AppSyncManager.safeParseJson(response);
                if (json != null && AppSyncManager.isStatusTrue(json)) {
                    JSONArray arr = json.optJSONArray("subjectData");
                    if (arr == null) arr = json.optJSONArray("data");
                    if (arr == null) arr = json.optJSONArray("subject");
                    if (arr != null && arr.length() > 0) {
                        AppSyncManager.putCachedSubjects(HomeworkActivity.this, studentId, batchId, arr);
                        if (currentState == ViewState.SUBJECTS) {
                            parseAndDisplaySubjects(arr);
                            maybeFollowDeepLinkFromSubjects();
                        }
                        return;
                    }
                }
                showEmpty("No subjects available for this batch.");
            }

            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                stopRefreshing();
                showEmpty("Network error. Tap Refresh to try again.");
            }
        });
    }

    private void parseAndDisplaySubjects(JSONArray arr) {
        subjects.clear();
        for (int i = 0; i < arr.length(); i++) {
            JSONObject obj = arr.optJSONObject(i);
            if (obj == null) continue;
            SubjectModel m = new SubjectModel();
            m.id = firstNonEmpty(obj.optString("id"), obj.optString("subjectId"), obj.optString("subject_id"));
            m.name = firstNonEmpty(obj.optString("subjectName"), obj.optString("subject_name"), obj.optString("name"), "Subject");
            if (!TextUtils.isEmpty(m.id)) {
                subjects.add(m);
            }
        }
        if (subjects.isEmpty()) {
            showEmpty("No subjects found for this batch.");
        } else {
            hideProgress();
            layoutEmpty.setVisibility(View.GONE);
            recyclerView.setVisibility(View.VISIBLE);
            recyclerView.setAdapter(new SubjectAdapter(subjects, s ->
                    loadHomeworkChapters(s.id, s.name, false)));
        }
    }

    private void maybeFollowDeepLinkFromSubjects() {
        if (deepLinkConsumed || TextUtils.isEmpty(deepLinkSubjectTarget) || subjects.isEmpty()) {
            return;
        }
        for (SubjectModel s : subjects) {
            if (deepLinkSubjectTarget.equalsIgnoreCase(s.id)
                    || deepLinkSubjectTarget.equalsIgnoreCase(s.name)) {
                deepLinkConsumed = true;
                loadHomeworkChapters(s.id, s.name, false);
                return;
            }
        }
    }

    // ==================== LEVEL 2: TOPICS / CHAPTERS ====================

    private void loadHomeworkChapters(String subjectId, String subjectName, boolean forceNetwork) {
        currentState = ViewState.CHAPTERS;
        currentSubjectId = subjectId;
        currentSubjectName = subjectName;
        updateHeader(subjectName, batchName + " • Select Topic", "Topics");

        JSONArray cached = AppSyncManager.getCachedHomeworkChapters(this, batchId, subjectId);
        boolean hasCached = false;
        if (cached != null && cached.length() > 0) {
            parseAndDisplayChapters(cached);
            hasCached = true;
            if (!forceNetwork && AppSyncManager.isHomeworkChaptersFresh(this, batchId, subjectId)) {
                stopRefreshing();
                maybeFollowDeepLinkFromChapters();
                return;
            }
        }

        if (!hasCached) {
            showProgress();
        }

        final boolean hadCached = hasCached;
        final String requestedSubjectId = subjectId;

        apiService.getHomeworkList(studentId, batchId, adminId, subjectId, "", authToken)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                        if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                        stopRefreshing();

                        JSONObject json = AppSyncManager.safeParseJson(response);
                        if (json == null) {
                            if (!hadCached && currentState == ViewState.CHAPTERS) {
                                showEmpty("Unable to load topics right now. Tap Refresh to retry.");
                            }
                            return;
                        }

                        if (AppSyncManager.isStatusTrue(json)) {
                            JSONArray arr = json.optJSONArray("chapters");
                            if (arr == null) arr = json.optJSONArray("chapter");
                            if (arr == null) arr = json.optJSONArray("data");

                            if (arr != null) {
                                AppSyncManager.putCachedHomeworkChapters(HomeworkActivity.this, batchId, requestedSubjectId, arr);
                                if (currentState == ViewState.CHAPTERS && requestedSubjectId.equals(currentSubjectId)) {
                                    if (arr.length() > 0) {
                                        parseAndDisplayChapters(arr);
                                        maybeFollowDeepLinkFromChapters();
                                    } else {
                                        showEmpty("No homework topics posted for " + subjectName + " yet.");
                                    }
                                }
                            } else if (!hadCached && currentState == ViewState.CHAPTERS) {
                                showEmpty("No homework topics posted for " + subjectName + " yet.");
                            }
                        } else {
                            String msg = json.optString("msg", "No homework topics available.");
                            if (handleAuthFailure(msg)) return;
                            if (!hadCached && currentState == ViewState.CHAPTERS) {
                                showEmpty(msg);
                            }
                        }
                    }

                    @Override
                    public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                        if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                        stopRefreshing();
                        Log.w(TAG, "Network failure loading homework chapters", t);
                        if (!hadCached && currentState == ViewState.CHAPTERS) {
                            showEmpty("Network error loading topics. Pull down to retry.");
                        }
                    }
                });
    }

    private void parseAndDisplayChapters(JSONArray arr) {
        chapters.clear();
        for (int i = 0; i < arr.length(); i++) {
            JSONObject obj = arr.optJSONObject(i);
            if (obj == null) continue;
            HomeworkChapterModel m = new HomeworkChapterModel();
            m.id = firstNonEmpty(obj.optString("id"), obj.optString("chapterId"), obj.optString("chapter_id"));
            m.chapterName = firstNonEmpty(obj.optString("chapterName"), obj.optString("chapter_name"), obj.optString("name"), "Topic");
            m.homeworkCount = obj.optInt("homeworkCount", obj.optInt("homework_count", 0));
            if (!TextUtils.isEmpty(m.id)) {
                chapters.add(m);
            }
        }

        if (chapters.isEmpty()) {
            showEmpty("No homework topics posted for " + currentSubjectName + " yet.");
        } else {
            hideProgress();
            layoutEmpty.setVisibility(View.GONE);
            recyclerView.setVisibility(View.VISIBLE);
            recyclerView.setAdapter(new HomeworkChapterAdapter(chapters, ch ->
                    loadHomeworkItems(ch.id, ch.chapterName, false)));
        }
    }

    private void maybeFollowDeepLinkFromChapters() {
        if (TextUtils.isEmpty(deepLinkChapterTarget) || chapters.isEmpty()) {
            return;
        }
        String target = deepLinkChapterTarget;
        deepLinkChapterTarget = "";
        for (HomeworkChapterModel ch : chapters) {
            if (target.equalsIgnoreCase(ch.id) || target.equalsIgnoreCase(ch.chapterName)) {
                loadHomeworkItems(ch.id, ch.chapterName, false);
                return;
            }
        }
    }

    // ==================== LEVEL 3: HOMEWORK ITEMS ====================

    private void loadHomeworkItems(String chapterId, String chapterName, boolean forceNetwork) {
        currentState = ViewState.HOMEWORKS;
        currentChapterId = chapterId;
        currentChapterName = chapterName;
        updateHeader(chapterName, currentSubjectName + " • " + batchName, "Homework");

        JSONArray cached = AppSyncManager.getCachedHomeworkItems(this, batchId, currentSubjectId, chapterId);
        boolean hasCached = false;
        if (cached != null && cached.length() > 0) {
            parseAndDisplayHomeworks(cached);
            hasCached = true;
            if (!forceNetwork && AppSyncManager.isHomeworkItemsFresh(this, batchId, currentSubjectId, chapterId)) {
                stopRefreshing();
                return;
            }
        }

        if (!hasCached) {
            showProgress();
        }

        final boolean hadCached = hasCached;
        final String reqSubjectId = currentSubjectId;
        final String reqChapterId = chapterId;

        apiService.getHomeworkList(studentId, batchId, adminId, reqSubjectId, reqChapterId, authToken)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                        if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                        stopRefreshing();

                        JSONObject json = AppSyncManager.safeParseJson(response);
                        if (json == null) {
                            if (!hadCached && currentState == ViewState.HOMEWORKS) {
                                showEmpty("Unable to load homework right now. Tap Refresh to retry.");
                            }
                            return;
                        }

                        if (AppSyncManager.isStatusTrue(json)) {
                            JSONArray arr = json.optJSONArray("homeworks");
                            if (arr == null) arr = json.optJSONArray("homework");
                            if (arr == null) arr = json.optJSONArray("data");

                            if (arr != null) {
                                AppSyncManager.putCachedHomeworkItems(
                                        HomeworkActivity.this, batchId, reqSubjectId, reqChapterId, arr);
                                if (currentState == ViewState.HOMEWORKS && reqChapterId.equals(currentChapterId)) {
                                    if (arr.length() > 0) {
                                        parseAndDisplayHomeworks(arr);
                                    } else {
                                        showEmpty("No homework assigned in " + chapterName + " yet.");
                                    }
                                }
                            } else if (!hadCached && currentState == ViewState.HOMEWORKS) {
                                showEmpty("No homework assigned in " + chapterName + " yet.");
                            }
                        } else {
                            String msg = json.optString("msg", "No homework found.");
                            if (handleAuthFailure(msg)) return;
                            if (!hadCached && currentState == ViewState.HOMEWORKS) {
                                showEmpty(msg);
                            }
                        }
                    }

                    @Override
                    public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                        if (!AppSyncManager.isActivityAlive(HomeworkActivity.this)) return;
                        stopRefreshing();
                        Log.w(TAG, "Network failure loading homework list", t);
                        if (!hadCached && currentState == ViewState.HOMEWORKS) {
                            showEmpty("Network error loading homework. Pull down to retry.");
                        }
                    }
                });
    }

    private void parseAndDisplayHomeworks(JSONArray arr) {
        homeworks.clear();
        for (int i = 0; i < arr.length(); i++) {
            JSONObject obj = arr.optJSONObject(i);
            if (obj == null) continue;
            HomeworkItemModel item = new HomeworkItemModel();
            item.id = obj.optString("id", "");
            item.title = firstNonEmpty(obj.optString("title"), "Homework Assignment");
            item.description = obj.optString("description", "").trim();
            item.date = obj.optString("date", "");
            item.dateFormatted = firstNonEmpty(obj.optString("dateFormatted"), item.date);
            item.subjectName = firstNonEmpty(obj.optString("subjectName"), currentSubjectName);
            item.chapterName = firstNonEmpty(obj.optString("chapterName"), currentChapterName);
            item.teacherName = firstNonEmpty(obj.optString("teacherName"), "Faculty");
            item.hasAttachment = obj.optBoolean("hasAttachment", false)
                    || "1".equals(obj.optString("hasAttachment", ""))
                    || "true".equalsIgnoreCase(obj.optString("hasAttachment", ""));
            item.attachmentName = firstNonEmpty(obj.optString("attachmentName"), "Attachment");
            String streamUrl = obj.optString("streamUrl", "");
            item.attachmentUrl = normalizeUrl(!TextUtils.isEmpty(streamUrl) ? streamUrl : obj.optString("attachmentUrl", ""));
            item.attachmentType = obj.optString("attachmentType", "").trim().toLowerCase(Locale.US);
            item.mimeType = obj.optString("mimeType", "").trim().toLowerCase(Locale.US);
            item.encrypted = obj.optBoolean("encrypted", false);
            JSONObject hdrs = obj.optJSONObject("streamHeaders");
            item.streamAuth = (hdrs != null) ? hdrs.optString("Authorization", "") : "";
            item.decKey = obj.optString("decKey", "");
            item.decIv = obj.optString("decIv", "");

            if (TextUtils.isEmpty(item.attachmentUrl)) {
                item.hasAttachment = false;
            }
            homeworks.add(item);
        }

        if (homeworks.isEmpty()) {
            showEmpty("No homework assigned in " + currentChapterName + " yet.");
        } else {
            hideProgress();
            layoutEmpty.setVisibility(View.GONE);
            recyclerView.setVisibility(View.VISIBLE);
            recyclerView.setAdapter(new HomeworkItemAdapter(homeworks));
        }
    }

    // ==================== DETAILS BOTTOM SHEET & ATTACHMENTS ====================

    private void showHomeworkDetailSheet(HomeworkItemModel item) {
        if (!AppSyncManager.isActivityAlive(this)) return;
        BottomSheetDialog dialog = new BottomSheetDialog(this);
        View sheetView = LayoutInflater.from(this).inflate(R.layout.dialog_homework_detail, null);
        dialog.setContentView(sheetView);

        TextView tvSheetContext = sheetView.findViewById(R.id.tvSheetContext);
        TextView tvSheetDate = sheetView.findViewById(R.id.tvSheetDate);
        TextView tvSheetTitle = sheetView.findViewById(R.id.tvSheetTitle);
        TextView tvSheetTeacher = sheetView.findViewById(R.id.tvSheetTeacher);
        TextView tvSheetDescription = sheetView.findViewById(R.id.tvSheetDescription);
        TextView btnSheetClose = sheetView.findViewById(R.id.btnSheetClose);
        TextView btnSheetOpenAttachment = sheetView.findViewById(R.id.btnSheetOpenAttachment);

        if (tvSheetContext != null) {
            tvSheetContext.setText(item.subjectName + " • " + item.chapterName);
        }
        if (tvSheetDate != null) {
            if (!TextUtils.isEmpty(item.dateFormatted)) {
                tvSheetDate.setText(item.dateFormatted);
                tvSheetDate.setVisibility(View.VISIBLE);
            } else {
                tvSheetDate.setVisibility(View.GONE);
            }
        }
        if (tvSheetTitle != null) {
            tvSheetTitle.setText(item.title);
        }
        if (tvSheetTeacher != null) {
            tvSheetTeacher.setText("Assigned by " + item.teacherName);
        }
        if (tvSheetDescription != null) {
            tvSheetDescription.setText(
                    TextUtils.isEmpty(item.description)
                            ? "Refer to the attached file or instructions from your faculty."
                            : item.description
            );
        }
        if (btnSheetClose != null) {
            btnSheetClose.setOnClickListener(v -> dialog.dismiss());
        }
        if (btnSheetOpenAttachment != null) {
            if (item.hasAttachment && !TextUtils.isEmpty(item.attachmentUrl)) {
                btnSheetOpenAttachment.setVisibility(View.VISIBLE);
                btnSheetOpenAttachment.setOnClickListener(v -> {
                    dialog.dismiss();
                    openAttachment(item);
                });
            } else {
                btnSheetOpenAttachment.setVisibility(View.GONE);
            }
        }

        dialog.show();
    }

    private void openAttachment(HomeworkItemModel item) {
        if (item == null || TextUtils.isEmpty(item.attachmentUrl)) {
            Toast.makeText(this, "Attachment URL not available", Toast.LENGTH_SHORT).show();
            return;
        }

        String type = item.attachmentType != null ? item.attachmentType.toLowerCase(Locale.US) : "";
        String lowerName = item.attachmentName != null ? item.attachmentName.toLowerCase(Locale.US) : "";
        String lowerUrl = item.attachmentUrl.toLowerCase(Locale.US);

        boolean isPdf = "pdf".equals(type)
                || lowerName.endsWith(".pdf")
                || lowerUrl.contains(".pdf")
                || (item.mimeType != null && item.mimeType.contains("pdf"));

        if (isPdf) {
            Intent intent = new Intent(this, PdfViewerActivity.class);
            intent.putExtra("pdf_url", item.attachmentUrl);
            intent.putExtra("pdf_title", !TextUtils.isEmpty(item.title) ? item.title : item.attachmentName);
            intent.putExtra("material_type", "homework");
            intent.putExtra("item_id", item.id);
            intent.putExtra("batch_id", batchId);
            intent.putExtra("stream_auth", item.streamAuth);
            intent.putExtra("enc_mode", item.encrypted);
            intent.putExtra("dec_key", item.decKey);
            intent.putExtra("dec_iv", item.decIv);
            startActivity(intent);
            return;
        }

        boolean isImage = "image".equals(type)
                || "jpg".equals(type) || "jpeg".equals(type) || "png".equals(type)
                || "webp".equals(type) || "gif".equals(type)
                || lowerName.endsWith(".jpg") || lowerName.endsWith(".jpeg")
                || lowerName.endsWith(".png") || lowerName.endsWith(".webp");

        if (isImage) {
            showInAppImageDialog(item);
            return;
        }

        openExternalUrl(item.attachmentUrl);
    }

    private void showInAppImageDialog(HomeworkItemModel item) {
        if (!AppSyncManager.isActivityAlive(this)) return;
        Dialog dialog = new Dialog(this, android.R.style.Theme_Black_NoTitleBar_Fullscreen);
        dialog.requestWindowFeature(Window.FEATURE_NO_TITLE);
        if (dialog.getWindow() != null) {
            dialog.getWindow().setBackgroundDrawable(new ColorDrawable(Color.parseColor("#F2000000")));
        }

        FrameLayout root = new FrameLayout(this);
        root.setLayoutParams(new ViewGroup.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
        ));

        ProgressBar loader = new ProgressBar(this);
        FrameLayout.LayoutParams loaderLp = new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT,
                ViewGroup.LayoutParams.WRAP_CONTENT,
                Gravity.CENTER
        );
        root.addView(loader, loaderLp);

        ImageView imageView = new ImageView(this);
        imageView.setScaleType(ImageView.ScaleType.FIT_CENTER);
        FrameLayout.LayoutParams imgLp = new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.MATCH_PARENT
        );
        int pad = dpToPx(12);
        imgLp.setMargins(pad, dpToPx(64), pad, dpToPx(64));
        root.addView(imageView, imgLp);

        // Top bar with Close & Open Externally
        LinearLayout topBar = new LinearLayout(this);
        topBar.setOrientation(LinearLayout.HORIZONTAL);
        topBar.setGravity(Gravity.CENTER_VERTICAL);
        topBar.setPadding(dpToPx(16), dpToPx(16), dpToPx(16), dpToPx(12));

        TextView titleView = new TextView(this);
        titleView.setText(!TextUtils.isEmpty(item.attachmentName) ? item.attachmentName : item.title);
        titleView.setTextColor(Color.WHITE);
        titleView.setTextSize(15f);
        titleView.setMaxLines(1);
        titleView.setEllipsize(TextUtils.TruncateAt.END);
        LinearLayout.LayoutParams titleLp = new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
        titleLp.setMarginEnd(dpToPx(12));
        topBar.addView(titleView, titleLp);

        TextView openBrowserBtn = new TextView(this);
        openBrowserBtn.setText("Open Externally");
        openBrowserBtn.setTextColor(Color.WHITE);
        openBrowserBtn.setTextSize(12f);
        openBrowserBtn.setPadding(dpToPx(12), dpToPx(8), dpToPx(12), dpToPx(8));
        openBrowserBtn.setOnClickListener(v -> {
            dialog.dismiss();
            openExternalUrl(item.attachmentUrl);
        });
        topBar.addView(openBrowserBtn);

        TextView closeBtn = new TextView(this);
        closeBtn.setText("Close");
        closeBtn.setTextColor(Color.WHITE);
        closeBtn.setTextSize(13f);
        closeBtn.setPadding(dpToPx(14), dpToPx(8), dpToPx(8), dpToPx(8));
        closeBtn.setOnClickListener(v -> dialog.dismiss());
        topBar.addView(closeBtn);

        root.addView(topBar, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT,
                ViewGroup.LayoutParams.WRAP_CONTENT,
                Gravity.TOP
        ));

        dialog.setContentView(root);
        dialog.show();

        GlideUrl glideUrl = new GlideUrl(
                item.attachmentUrl,
                new LazyHeaders.Builder()
                        .addHeader(RetrofitClient.HEADER_CLIENT_NAME, RetrofitClient.HEADER_CLIENT_VALUE)
                        .build()
        );
        Glide.with(this)
                .load(glideUrl)
                .error(R.drawable.ic_error)
                .into(imageView);
    }

    private void openExternalUrl(String url) {
        try {
            Intent intent = new Intent(Intent.ACTION_VIEW, Uri.parse(url));
            startActivity(intent);
        } catch (Exception e) {
            Toast.makeText(this, "No app installed to open this attachment.", Toast.LENGTH_LONG).show();
        }
    }

    private String normalizeUrl(String rawUrl) {
        if (TextUtils.isEmpty(rawUrl) || "null".equalsIgnoreCase(rawUrl.trim())) {
            return "";
        }
        String u = rawUrl.trim();
        if (u.startsWith("http://") || u.startsWith("https://")) {
            return u;
        }
        if (u.startsWith("/")) {
            return AppConsts.MAIN_URl + u.substring(1);
        }
        return AppConsts.MAIN_URl + u;
    }

    // ==================== NAVIGATION & UI HELPERS ====================

    private void updateHeader(String title, String subtitle, String badge) {
        if (tvTitle != null) tvTitle.setText(title);
        if (tvSubtitle != null) tvSubtitle.setText(subtitle);
        if (tvStepBadge != null) tvStepBadge.setText(badge);
    }

    private void showProgress() {
        if (progressBar != null) progressBar.setVisibility(View.VISIBLE);
        if (recyclerView != null) recyclerView.setVisibility(View.GONE);
        if (layoutEmpty != null) layoutEmpty.setVisibility(View.GONE);
    }

    private void hideProgress() {
        if (progressBar != null) progressBar.setVisibility(View.GONE);
    }

    private void stopRefreshing() {
        if (swipeRefresh != null && swipeRefresh.isRefreshing()) {
            swipeRefresh.setRefreshing(false);
        }
    }

    private void showEmpty(String message) {
        hideProgress();
        stopRefreshing();
        if (recyclerView != null) recyclerView.setVisibility(View.GONE);
        if (layoutEmpty != null) layoutEmpty.setVisibility(View.VISIBLE);
        if (tvEmptyMessage != null) tvEmptyMessage.setText(message);
    }

    private boolean handleAuthFailure(String msg) {
        if (TextUtils.isEmpty(msg)) return false;
        String lower = msg.toLowerCase(Locale.US);
        if (lower.contains("suspend") || lower.contains("force logout") || lower.contains("login again")) {
            Toast.makeText(this, msg, Toast.LENGTH_LONG).show();
            LogoutHelper.logout(this, studentId);
            return true;
        }
        return false;
    }

    private void handleBackPress() {
        if (currentState == ViewState.HOMEWORKS) {
            loadHomeworkChapters(currentSubjectId, currentSubjectName, false);
        } else if (currentState == ViewState.CHAPTERS) {
            loadSubjects(false);
        } else {
            finish();
        }
    }

    private String firstNonEmpty(String... values) {
        if (values == null) return "";
        for (String v : values) {
            if (!TextUtils.isEmpty(v) && !"null".equalsIgnoreCase(v.trim())) {
                return v.trim();
            }
        }
        return "";
    }

    private int dpToPx(int dp) {
        return Math.round(dp * getResources().getDisplayMetrics().density);
    }

    // ==================== MODELS & ADAPTERS ====================

    static class SubjectModel {
        String id;
        String name;
    }

    static class HomeworkChapterModel {
        String id;
        String chapterName;
        int homeworkCount;
    }

    static class HomeworkItemModel {
        String id;
        String title;
        String description;
        String date;
        String dateFormatted;
        String subjectName;
        String chapterName;
        String teacherName;
        boolean hasAttachment;
        String attachmentName;
        String attachmentUrl;
        String attachmentType;
        String mimeType;
        String streamAuth;
        boolean encrypted;
        String decKey;
        String decIv;
    }

    interface OnItemClick<T> {
        void onClick(T item);
    }

    static class SubjectAdapter extends RecyclerView.Adapter<SubjectAdapter.VH> {
        private final List<SubjectModel> items;
        private final OnItemClick<SubjectModel> listener;

        SubjectAdapter(List<SubjectModel> items, OnItemClick<SubjectModel> listener) {
            this.items = items;
            this.listener = listener;
        }

        @NonNull
        @Override
        public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_subject, parent, false);
            return new VH(v);
        }

        @Override
        public void onBindViewHolder(@NonNull VH holder, int position) {
            SubjectModel m = items.get(position);
            if (holder.tvName != null) {
                holder.tvName.setText(m.name);
            }
            holder.itemView.setOnClickListener(v -> listener.onClick(m));
        }

        @Override
        public int getItemCount() {
            return items.size();
        }

        static class VH extends RecyclerView.ViewHolder {
            TextView tvName;
            VH(View v) {
                super(v);
                tvName = v.findViewById(R.id.tvSubjectName);
            }
        }
    }

    static class HomeworkChapterAdapter extends RecyclerView.Adapter<HomeworkChapterAdapter.VH> {
        private final List<HomeworkChapterModel> items;
        private final OnItemClick<HomeworkChapterModel> listener;

        HomeworkChapterAdapter(List<HomeworkChapterModel> items, OnItemClick<HomeworkChapterModel> listener) {
            this.items = items;
            this.listener = listener;
        }

        @NonNull
        @Override
        public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_homework_chapter, parent, false);
            return new VH(v);
        }

        @Override
        public void onBindViewHolder(@NonNull VH holder, int position) {
            HomeworkChapterModel m = items.get(position);
            if (holder.tvChapterName != null) {
                holder.tvChapterName.setText(m.chapterName);
            }
            if (holder.tvCountBadge != null) {
                String label = m.homeworkCount == 1 ? "1 HW" : (m.homeworkCount + " HW");
                holder.tvCountBadge.setText(label);
                if (m.homeworkCount > 0) {
                    holder.tvCountBadge.setBackgroundResource(R.drawable.bg_homework_badge);
                    holder.tvCountBadge.setTextColor(Color.parseColor("#001f3f"));
                } else {
                    holder.tvCountBadge.setBackgroundResource(R.drawable.bg_homework_badge_muted);
                    holder.tvCountBadge.setTextColor(Color.parseColor("#64748B"));
                }
            }
            holder.itemView.setOnClickListener(v -> listener.onClick(m));
        }

        @Override
        public int getItemCount() {
            return items.size();
        }

        static class VH extends RecyclerView.ViewHolder {
            TextView tvChapterName;
            TextView tvCountBadge;
            VH(View v) {
                super(v);
                tvChapterName = v.findViewById(R.id.tvChapterName);
                tvCountBadge = v.findViewById(R.id.tvHomeworkCountBadge);
            }
        }
    }

    class HomeworkItemAdapter extends RecyclerView.Adapter<HomeworkItemAdapter.VH> {
        private final List<HomeworkItemModel> items;

        HomeworkItemAdapter(List<HomeworkItemModel> items) {
            this.items = items;
        }

        @NonNull
        @Override
        public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_homework, parent, false);
            return new VH(v);
        }

        @Override
        public void onBindViewHolder(@NonNull VH holder, int position) {
            HomeworkItemModel item = items.get(position);
            if (holder.tvTitle != null) {
                holder.tvTitle.setText(item.title);
            }
            if (holder.layoutDatePill != null && holder.tvDate != null) {
                if (!TextUtils.isEmpty(item.dateFormatted)) {
                    holder.tvDate.setText(item.dateFormatted);
                    holder.layoutDatePill.setVisibility(View.VISIBLE);
                } else {
                    holder.layoutDatePill.setVisibility(View.GONE);
                }
            }
            if (holder.tvTeacher != null) {
                holder.tvTeacher.setText("Assigned by " + item.teacherName);
            }
            if (holder.tvDescription != null) {
                if (!TextUtils.isEmpty(item.description)) {
                    holder.tvDescription.setText(item.description);
                    holder.tvDescription.setVisibility(View.VISIBLE);
                    if (holder.tvViewFull != null) {
                        holder.tvViewFull.setVisibility(
                                (item.description.length() > 110 || item.description.contains("\n"))
                                        ? View.VISIBLE : View.GONE
                        );
                    }
                } else {
                    holder.tvDescription.setVisibility(View.GONE);
                    if (holder.tvViewFull != null) {
                        holder.tvViewFull.setVisibility(View.GONE);
                    }
                }
            }

            if (holder.layoutAttachment != null) {
                if (item.hasAttachment && !TextUtils.isEmpty(item.attachmentUrl)) {
                    holder.layoutAttachment.setVisibility(View.VISIBLE);
                    if (holder.tvAttachmentName != null) {
                        holder.tvAttachmentName.setText(item.attachmentName);
                    }
                    if (holder.btnOpenAttachment != null) {
                        holder.btnOpenAttachment.setOnClickListener(v -> openAttachment(item));
                    }
                    holder.layoutAttachment.setOnClickListener(v -> openAttachment(item));
                } else {
                    holder.layoutAttachment.setVisibility(View.GONE);
                }
            }

            holder.itemView.setOnClickListener(v -> showHomeworkDetailSheet(item));
        }

        @Override
        public int getItemCount() {
            return items.size();
        }

        class VH extends RecyclerView.ViewHolder {
            TextView tvTitle, tvDate, tvTeacher, tvDescription, tvViewFull, tvAttachmentName, btnOpenAttachment;
            View layoutDatePill, layoutAttachment;

            VH(View v) {
                super(v);
                tvTitle = v.findViewById(R.id.tvHomeworkTitle);
                tvDate = v.findViewById(R.id.tvHomeworkDate);
                layoutDatePill = v.findViewById(R.id.layoutDatePill);
                tvTeacher = v.findViewById(R.id.tvTeacherName);
                tvDescription = v.findViewById(R.id.tvHomeworkDescription);
                tvViewFull = v.findViewById(R.id.tvViewFullInstructions);
                layoutAttachment = v.findViewById(R.id.layoutAttachment);
                tvAttachmentName = v.findViewById(R.id.tvAttachmentName);
                btnOpenAttachment = v.findViewById(R.id.btnOpenAttachment);
            }
        }
    }
}
