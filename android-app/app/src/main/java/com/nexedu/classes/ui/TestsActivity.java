package com.nexedu.classes.ui;

import android.content.Intent;
import android.graphics.Color;
import android.graphics.drawable.ColorDrawable;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.util.TypedValue;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowManager;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.Collections;
import java.util.Comparator;
import java.util.HashSet;
import java.util.List;
import java.util.Objects;
import java.util.Set;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class TestsActivity extends AppCompatActivity {

    private static final String TAG = "TestsActivity";

    private ImageView imgBack;
    private TextView tvUserName;
    private TextView tabMock, tabPractice;
    private View tabIndicator;
    private SwipeRefreshLayout swipeRefresh;
    private ProgressBar progressBar;
    private RecyclerView recyclerView;
    private LinearLayout layoutEmpty;
    private TextView tvEmptyMessage;
    private LinearLayout navHome, navBatches, navLibrary, navProfile;
    private LinearLayout folderNavBar;
    private TextView tvFolderUp, tvFolderCrumb;

    private ApiService apiService;
    private SharedPref sharedPref;

    private String batchId = "", batchName = "", adminId = "", studentId = "";
    private String currentTab = "mock_test";
    private int requestCounter = 0;
    private int latestRequestId = 0;

    /** MCQ folder drill-down: null = root */
    private Integer currentFolderContextId = null;
    private final List<JSONObject> cachedFolders = new ArrayList<>();
    private final List<TestModel> cachedMcqExams = new ArrayList<>();

    private List<TestModel> testList = new ArrayList<>();
    private TestAdapter adapter;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_tests);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadUserData();
        initViews();
        updateUserDisplay();
        setupTabs();
        setupNav();
        loadTests("mock_test");
    }

    @Override
    protected void onResume() {
        super.onResume();
        // Refresh after returning from exam so status/score are always up to date.
        loadTests(currentTab);
    }

    private void loadUserData() {
        if (getIntent() != null) {
            batchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            batchName = getIntent().getStringExtra(AppConsts.BATCH_NAME);
        }
        if (TextUtils.isEmpty(batchId)) batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        if (TextUtils.isEmpty(batchName)) batchName = sharedPref.getStringValue("selected_batch_name", "My Batch");

        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null) {
            studentId = userData.getStudentId();
            adminId = userData.getAdminId();
        }
        if (TextUtils.isEmpty(studentId)) studentId = sharedPref.getStringValue(AppConsts.STUDENT_ID, "");
        if (TextUtils.isEmpty(adminId)) adminId = sharedPref.getStringValue(AppConsts.IS_ADMIN, "");
    }

    private void initViews() {
        imgBack = findViewById(R.id.imgBack);
        tvUserName = findViewById(R.id.tvUserName);
        tabMock = findViewById(R.id.tabMock);
        tabPractice = findViewById(R.id.tabPractice);
        swipeRefresh = findViewById(R.id.swipeRefresh);
        tabIndicator = findViewById(R.id.tabIndicator);
        progressBar = findViewById(R.id.progressBar);
        recyclerView = findViewById(R.id.recyclerView);
        layoutEmpty = findViewById(R.id.layoutEmpty);
        tvEmptyMessage = findViewById(R.id.tvEmptyMessage);
        navHome = findViewById(R.id.navHome);
        navBatches = findViewById(R.id.navBatches);
        navLibrary = findViewById(R.id.navLibrary);
        navProfile = findViewById(R.id.navProfile);
        folderNavBar = findViewById(R.id.folderNavBar);
        tvFolderUp = findViewById(R.id.tvFolderUp);
        tvFolderCrumb = findViewById(R.id.tvFolderCrumb);
        if (tvFolderUp != null) {
            tvFolderUp.setOnClickListener(v -> goUpOneFolder());
        }

        adapter = new TestAdapter(testList, model -> openExam(model));
        recyclerView.setLayoutManager(new LinearLayoutManager(this));
        recyclerView.setAdapter(adapter);

        if (swipeRefresh != null) {
            swipeRefresh.setColorSchemeColors(0xFF1565C0, 0xFFFF6F00, 0xFF6A1B9A);
            swipeRefresh.setOnRefreshListener(() -> loadTests(currentTab, true));
        }

        if (imgBack != null) imgBack.setOnClickListener(v -> handleBackPress());
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleBackPress();
            }
        });
    }

    private void updateUserDisplay() {
        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null && tvUserName != null) {
            String fullName = userData.getFullName();
            if (!TextUtils.isEmpty(fullName)) {
                String displayName = fullName.contains(" ") ? fullName.split(" ")[0] : fullName;
                tvUserName.setText("Hi, " + displayName);
            } else {
                tvUserName.setText("Hi, Student");
            }
        } else if (tvUserName != null) {
            tvUserName.setText("Hi, Student");
        }
    }

    private void setupTabs() {
        tabMock.setOnClickListener(v -> {
            selectTab("mock_test");
            loadTests("mock_test");
        });
        tabPractice.setOnClickListener(v -> {
            selectTab("practice");
            loadTests("practice");
        });
        selectTab("mock_test");
    }

    private void selectTab(String tab) {
        currentTab = tab;
        currentFolderContextId = null;
        cachedFolders.clear();
        cachedMcqExams.clear();
        updateFolderNavUi();
        if (tab.equals("mock_test")) {
            tabMock.setTextColor(0xFFFF6F00);
            tabPractice.setTextColor(0xFF888888);
            tabIndicator.setBackgroundColor(0xFFFF6F00);
        } else {
            tabMock.setTextColor(0xFF888888);
            tabPractice.setTextColor(0xFFFF6F00);
            tabIndicator.setBackgroundColor(0xFF1565C0);
        }
    }

    private void setupNav() {
        if (navHome != null) navHome.setOnClickListener(v -> {
            startActivity(new Intent(this, HomeActivity.class)
                    .putExtra(AppConsts.BATCH_ID, batchId)
                    .setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP));
            finish();
        });
        if (navBatches != null) navBatches.setOnClickListener(v -> {
            startActivity(new Intent(this, MainActivity.class)
                    .setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP));
        });
        if (navLibrary != null) navLibrary.setOnClickListener(v -> finish());
        if (navProfile != null) navProfile.setOnClickListener(v ->
                startActivity(new Intent(this, ProfileActivity.class)));
    }

    private void loadTests(String examType) {
        loadTests(examType, false);
    }

    private void loadTests(String examType, boolean isPullRefresh) {
        final int requestId = ++requestCounter;
        latestRequestId = requestId;

        if (isPullRefresh) {
            if (swipeRefresh != null && !swipeRefresh.isRefreshing()) {
                swipeRefresh.setRefreshing(true);
            }
        } else {
            showProgress();
            testList.clear();
            adapter.notifyDataSetChanged();
        }

        if (TextUtils.isEmpty(batchId) || TextUtils.isEmpty(studentId)) {
            if (swipeRefresh != null) swipeRefresh.setRefreshing(false);
            showEmpty("Missing batch or student information.");
            return;
        }

        // MCQ V2 type mapping: mock_test → "1", practice → "2"
        String mcqType = "mock_test".equals(examType) ? "1" : "2";
        Log.d(TAG, "Loading MCQ V2 tests — type: " + mcqType + ", batch: " + batchId);

        apiService.getMcqTests(studentId, batchId, mcqType, SharedPref.getInstance(this).getStringValue(AppConsts.TOKEN, "")).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed() || requestId != latestRequestId) return;
                if (swipeRefresh != null) swipeRefresh.setRefreshing(false);
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String json = response.body().string();
                        Log.d(TAG, "MCQ V2 tests response: " + json);
                        JSONObject obj = new JSONObject(json);
                        if ("true".equals(obj.optString("status"))) {
                            JSONArray arr = obj.optJSONArray("tests");
                            if (arr != null && arr.length() > 0) {
                                cachedFolders.clear();
                                cachedMcqExams.clear();
                                Set<String> seenIds = new HashSet<>();
                                for (int i = 0; i < arr.length(); i++) {
                                    JSONObject item = arr.getJSONObject(i);
                                    String id = item.optString("id");
                                    if (TextUtils.isEmpty(id) || seenIds.contains(id)) continue;
                                    seenIds.add(id);

                                    TestModel m = new TestModel();
                                    m.id = id;
                                    m.name = item.optString("title", item.optString("name", ""));
                                    // type: 1=mock, 2=practice
                                    int typeInt = item.optInt("type", "mock_test".equals(examType) ? 1 : 2);
                                    m.examType = (typeInt == 1) ? "mock_test" : "practice";
                                    m.totalQuestion = item.optString("question_count", "0");

                                    // duration in seconds → minutes
                                    int durSec = item.optInt("duration_seconds", 0);
                                    m.timeDuration = String.valueOf(durSec > 0 ? durSec / 60 : 0);

                                    // Attempt status: NOT_STARTED / IN_PROGRESS / SUBMITTED
                                    String status = item.optString("attempt_status", "NOT_STARTED");
                                    m.attemptStatus = status;
                                    m.attemptId = item.optString("attempt_id", "");
                                    m.hasAttempt = "SUBMITTED".equals(status);
                                    m.canAttempt = !"SUBMITTED".equals(status);

                                    // Score info
                                    m.latestPercentage = item.optString("score_pct", item.optString("percentage", ""));
                                    m.latestSubmitDate = item.optString("submitted_at", "");
                                    m.latestSubmitTime = "";
                                    m.latestAttemptedQuestion = item.optString("answered_count", "");

                                    m.scheduledDate = item.optString("scheduled_date", "");
                                    m.scheduledTime = item.optString("start_time", "");
                                    m.totalMarks = item.optString("total_marks", "");
                                    m.subjectName = item.optString("topic_name", item.optString("subject_name", ""));
                                    m.source = "mcqv2";
                                    m.isFolder = false;
                                    m.folderId = "";
                                    cachedMcqExams.add(m);
                                }
                                rebuildMcqListFromCache();
                                updateFolderNavUi();
                                showList();
                            } else {
                                showEmpty("No " + getTabLabel(examType) + " available for this batch.");
                            }
                        } else {
                            showEmpty(obj.optString("msg", "No " + getTabLabel(examType) + " available."));
                        }
                    } else {
                        showEmpty("Server error: " + response.code());
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing MCQ V2 tests", e);
                    showEmpty("Error loading tests.");
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed() || requestId != latestRequestId) return;
                if (swipeRefresh != null) swipeRefresh.setRefreshing(false);
                Log.e(TAG, "Network failure", t);
                showEmpty("Network error. Please check your connection.");
            }
        });
    }

    private String getTabLabel(String type) {
        if ("mock_test".equals(type)) return "mock tests";
        return "practice tests";
    }

    private Integer readFolderParentId(JSONObject f) {
        if (f == null || f.isNull("parent_id")) {
            return null;
        }
        try {
            String s = f.optString("parent_id", "");
            if (TextUtils.isEmpty(s) || "null".equalsIgnoreCase(s)) {
                return null;
            }
            int p = Integer.parseInt(s.trim());
            return p > 0 ? p : null;
        } catch (Exception e) {
            int p = f.optInt("parent_id", 0);
            return p > 0 ? p : null;
        }
    }

    private void rebuildMcqListFromCache() {
        testList.clear();
        List<JSONObject> foldersHere = new ArrayList<>();
        for (JSONObject f : cachedFolders) {
            Integer p = readFolderParentId(f);
            if (Objects.equals(p, currentFolderContextId)) {
                foldersHere.add(f);
            }
        }
        Collections.sort(foldersHere, (a, b) -> a.optString("name", "").compareToIgnoreCase(b.optString("name", "")));

        for (JSONObject f : foldersHere) {
            TestModel m = new TestModel();
            m.isFolder = true;
            m.id = String.valueOf(f.optInt("id"));
            m.name = f.optString("name", "Folder");
            m.examType = currentTab;
            m.folderId = "";
            m.canAttempt = true;
            m.hasAttempt = false;
            testList.add(m);
        }

        for (TestModel ex : cachedMcqExams) {
            boolean atRoot = (currentFolderContextId == null);
            boolean match;
            if (atRoot) {
                match = TextUtils.isEmpty(ex.folderId) || "0".equals(ex.folderId);
            } else {
                match = String.valueOf(currentFolderContextId).equals(ex.folderId);
            }
            if (match) {
                testList.add(ex);
            }
        }
        adapter.notifyDataSetChanged();
    }

    private Integer parentIdOfFolder(int folderId) {
        for (JSONObject f : cachedFolders) {
            if (f.optInt("id") == folderId) {
                return readFolderParentId(f);
            }
        }
        return null;
    }

    private String folderNameById(int folderId) {
        for (JSONObject f : cachedFolders) {
            if (f.optInt("id") == folderId) {
                return f.optString("name", "");
            }
        }
        return "";
    }

    private String buildFolderCrumb() {
        if (currentFolderContextId == null) {
            return "Browsing: All folders";
        }
        List<String> parts = new ArrayList<>();
        Integer walk = currentFolderContextId;
        int guard = 0;
        while (walk != null && guard++ < 64) {
            parts.add(folderNameById(walk));
            walk = parentIdOfFolder(walk);
        }
        Collections.reverse(parts);
        StringBuilder sb = new StringBuilder();
        for (int i = 0; i < parts.size(); i++) {
            if (i > 0) sb.append(" / ");
            sb.append(parts.get(i));
        }
        return sb.length() > 0 ? ("In: " + sb) : "";
    }

    private void updateFolderNavUi() {
        if (folderNavBar == null) return;
        if (cachedFolders.isEmpty()) {
            folderNavBar.setVisibility(View.GONE);
            return;
        }
        folderNavBar.setVisibility(View.VISIBLE);
        if (tvFolderUp != null) {
            tvFolderUp.setVisibility(currentFolderContextId != null ? View.VISIBLE : View.INVISIBLE);
        }
        if (tvFolderCrumb != null) {
            tvFolderCrumb.setText(buildFolderCrumb());
        }
    }

    private void handleBackPress() {
        if (currentFolderContextId != null) {
            goUpOneFolder();
        } else {
            finish();
        }
    }

    private void goUpOneFolder() {
        if (currentFolderContextId == null) return;
        currentFolderContextId = parentIdOfFolder(currentFolderContextId);
        rebuildMcqListFromCache();
        updateFolderNavUi();
    }

    private void openExam(TestModel model) {
        if (model.isFolder) {
            try {
                currentFolderContextId = Integer.parseInt(model.id);
                rebuildMcqListFromCache();
                updateFolderNavUi();
                showList();
            } catch (NumberFormatException ignored) { }
            return;
        }
        if (model.hasAttempt && !model.canAttempt) {
            showScoreDialog(model);
            return;
        }
        if (!model.canAttempt) {
            Toast.makeText(this, "This test is closed.", Toast.LENGTH_SHORT).show();
            return;
        }
        Intent intent = new Intent(this, TestExamActivity.class);
        intent.putExtra("paper_id", model.id);
        intent.putExtra("paper_name", model.name);
        intent.putExtra("exam_type", model.examType);
        intent.putExtra("time_duration", model.timeDuration);
        intent.putExtra("total_question", model.totalQuestion);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        // MCQ V2 extras
        if ("mcqv2".equals(model.source)) {
            intent.putExtra("is_mcq_v2", true);
            intent.putExtra("attempt_id", model.attemptId);
            intent.putExtra("attempt_status", model.attemptStatus);
        }
        startActivity(intent);
    }

    private void showScoreDialog(TestModel model) {
        float dip = getResources().getDisplayMetrics().density;

        // Derive values
        double pct = 0;
        try { pct = Double.parseDouble(model.latestPercentage); } catch (Exception ignored) {}
        boolean isMock    = "mock_test".equals(model.examType);
        String typeName   = isMock ? "Mock Test" : "Practice Test";
        int    typeColor  = isMock ? 0xFFFF6F00 : 0xFF1565C0;
        String answered   = TextUtils.isEmpty(model.latestAttemptedQuestion) ? "—" : model.latestAttemptedQuestion;
        String totalQ     = TextUtils.isEmpty(model.totalQuestion) ? "—" : model.totalQuestion;
        String marks      = TextUtils.isEmpty(model.totalMarks) ? "" : model.totalMarks;
        String submitted  = TextUtils.isEmpty(model.latestSubmitDate) ? "" : model.latestSubmitDate;
        if (!TextUtils.isEmpty(model.latestSubmitTime) && !TextUtils.isEmpty(submitted)) {
            submitted += "  " + model.latestSubmitTime;
        }

        // Score colour: ≥70% green, ≥40% amber, <40% red
        int scoreColor = pct >= 70 ? 0xFF2E7D32 : (pct >= 40 ? 0xFFE65100 : 0xFFC62828);

        // Effectively-final copies for use inside anonymous inner class (onDraw)
        final double finalPct        = pct;
        final int    finalScoreColor = scoreColor;

        // ── Root container (scrollable vertical)
        android.widget.ScrollView scroll = new android.widget.ScrollView(this);
        scroll.setBackgroundColor(0xFFFFFFFF);

        LinearLayout root = new LinearLayout(this);
        root.setOrientation(LinearLayout.VERTICAL);
        root.setBackgroundColor(0xFFFFFFFF);
        scroll.addView(root);

        // ── Top colour band with title + type badge ──────────────────────
        LinearLayout header = new LinearLayout(this);
        header.setOrientation(LinearLayout.VERTICAL);
        header.setBackgroundColor(0xFF1E293B);
        int hp = (int)(24 * dip);
        header.setPadding(hp, (int)(28 * dip), hp, (int)(28 * dip));
        root.addView(header);

        // Type badge
        TextView tvBadge = new TextView(this);
        tvBadge.setText(typeName);
        tvBadge.setTextColor(typeColor);
        tvBadge.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 11);
        tvBadge.setTypeface(tvBadge.getTypeface(), android.graphics.Typeface.BOLD);
        tvBadge.setAllCaps(true);
        tvBadge.setLetterSpacing(0.12f);
        android.graphics.drawable.GradientDrawable badgeBg = new android.graphics.drawable.GradientDrawable();
        badgeBg.setShape(android.graphics.drawable.GradientDrawable.RECTANGLE);
        badgeBg.setCornerRadius(100 * dip);
        badgeBg.setColor(0x22FFFFFF);
        tvBadge.setBackground(badgeBg);
        tvBadge.setPadding((int)(10*dip), (int)(4*dip), (int)(10*dip), (int)(4*dip));
        LinearLayout.LayoutParams bLp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.WRAP_CONTENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        bLp.bottomMargin = (int)(10 * dip);
        header.addView(tvBadge, bLp);

        // Test title
        TextView tvTitle = new TextView(this);
        tvTitle.setText(model.name);
        tvTitle.setTextColor(0xFFFFFFFF);
        tvTitle.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 17);
        tvTitle.setTypeface(tvTitle.getTypeface(), android.graphics.Typeface.BOLD);
        tvTitle.setLineSpacing(0, 1.2f);
        header.addView(tvTitle);

        // ── Score ring section ────────────────────────────────────────────
        LinearLayout scoreSection = new LinearLayout(this);
        scoreSection.setOrientation(LinearLayout.VERTICAL);
        scoreSection.setGravity(android.view.Gravity.CENTER);
        scoreSection.setBackgroundColor(0xFF1E293B);
        scoreSection.setPadding(hp, (int)(4*dip), hp, (int)(32*dip));
        root.addView(scoreSection);

        // Circular score canvas
        android.widget.FrameLayout ringFrame = new android.widget.FrameLayout(this);
        int ringSize = (int)(140 * dip);
        LinearLayout.LayoutParams rfLp = new LinearLayout.LayoutParams(ringSize, ringSize);
        rfLp.gravity = android.view.Gravity.CENTER_HORIZONTAL;
        rfLp.bottomMargin = (int)(16 * dip);

        // Custom canvas view for the arc
        android.view.View ring = new android.view.View(this) {
            @Override protected void onDraw(android.graphics.Canvas canvas) {
                super.onDraw(canvas);
                float w = getWidth(), h = getHeight();
                float cx = w/2f, cy = h/2f, r = Math.min(w,h)/2f - 10*dip;
                android.graphics.Paint bg = new android.graphics.Paint(android.graphics.Paint.ANTI_ALIAS_FLAG);
                bg.setStyle(android.graphics.Paint.Style.STROKE);
                bg.setStrokeWidth(12*dip);
                bg.setStrokeCap(android.graphics.Paint.Cap.ROUND);
                bg.setColor(0x33FFFFFF);
                canvas.drawCircle(cx, cy, r, bg);

                android.graphics.Paint fg = new android.graphics.Paint(android.graphics.Paint.ANTI_ALIAS_FLAG);
                fg.setStyle(android.graphics.Paint.Style.STROKE);
                fg.setStrokeWidth(12*dip);
                fg.setStrokeCap(android.graphics.Paint.Cap.ROUND);
                fg.setColor(finalScoreColor);
                android.graphics.RectF oval = new android.graphics.RectF(cx-r, cy-r, cx+r, cy+r);
                float sweep = (float)(finalPct / 100.0 * 360.0);
                canvas.drawArc(oval, -90, sweep, false, fg);
            }
        };
        ring.setLayoutParams(new android.widget.FrameLayout.LayoutParams(
                android.widget.FrameLayout.LayoutParams.MATCH_PARENT,
                android.widget.FrameLayout.LayoutParams.MATCH_PARENT));

        // Percentage text on top of ring
        LinearLayout ringText = new LinearLayout(this);
        ringText.setOrientation(LinearLayout.VERTICAL);
        ringText.setGravity(android.view.Gravity.CENTER);
        android.widget.FrameLayout.LayoutParams rtLp = new android.widget.FrameLayout.LayoutParams(
                android.widget.FrameLayout.LayoutParams.MATCH_PARENT,
                android.widget.FrameLayout.LayoutParams.MATCH_PARENT);
        ringText.setLayoutParams(rtLp);

        TextView tvPct = new TextView(this);
        tvPct.setText(String.format(java.util.Locale.getDefault(), "%.1f%%", pct));
        tvPct.setTextColor(0xFFFFFFFF);
        tvPct.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 26);
        tvPct.setTypeface(tvPct.getTypeface(), android.graphics.Typeface.BOLD);
        tvPct.setGravity(android.view.Gravity.CENTER);
        ringText.addView(tvPct);

        TextView tvPctLabel = new TextView(this);
        tvPctLabel.setText("Score");
        tvPctLabel.setTextColor(0xFFCBD5E1);
        tvPctLabel.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 11);
        tvPctLabel.setGravity(android.view.Gravity.CENTER);
        ringText.addView(tvPctLabel);

        ringFrame.addView(ring);
        ringFrame.addView(ringText);
        scoreSection.addView(ringFrame, rfLp);

        // ── Stats row: Answered / Total Questions / Marks ─────────────────
        LinearLayout statsRow = new LinearLayout(this);
        statsRow.setOrientation(LinearLayout.HORIZONTAL);
        statsRow.setBackgroundColor(0xFFF8FAFC);
        int sp = (int)(16 * dip);
        statsRow.setPadding(sp, (int)(20*dip), sp, (int)(20*dip));
        root.addView(statsRow);

        addStatCell(statsRow, answered, "Answered", dip, true);
        addStatDivider(statsRow, dip);
        addStatCell(statsRow, totalQ, "Total Q's", dip, true);
        if (!TextUtils.isEmpty(marks)) {
            addStatDivider(statsRow, dip);
            addStatCell(statsRow, marks, "Max Marks", dip, true);
        }

        // ── Progress bar ──────────────────────────────────────────────────
        LinearLayout progSection = new LinearLayout(this);
        progSection.setOrientation(LinearLayout.VERTICAL);
        int pp = (int)(20*dip);
        progSection.setPadding(pp, (int)(18*dip), pp, (int)(8*dip));
        progSection.setBackgroundColor(0xFFFFFFFF);
        root.addView(progSection);

        // Progress label row
        LinearLayout progLabelRow = new LinearLayout(this);
        progLabelRow.setOrientation(LinearLayout.HORIZONTAL);
        LinearLayout.LayoutParams fillLp = new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f);
        TextView tvProgLabel = new TextView(this);
        tvProgLabel.setText("Performance");
        tvProgLabel.setTextColor(0xFF64748B);
        tvProgLabel.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 12);
        tvProgLabel.setTypeface(tvProgLabel.getTypeface(), android.graphics.Typeface.BOLD);
        tvProgLabel.setLayoutParams(fillLp);

        TextView tvProgPct = new TextView(this);
        tvProgPct.setText(String.format(java.util.Locale.getDefault(), "%.1f%%", pct));
        tvProgPct.setTextColor(scoreColor);
        tvProgPct.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 12);
        tvProgPct.setTypeface(tvProgPct.getTypeface(), android.graphics.Typeface.BOLD);
        progLabelRow.addView(tvProgLabel);
        progLabelRow.addView(tvProgPct);
        progSection.addView(progLabelRow);

        // Progress bar track
        android.widget.FrameLayout track = new android.widget.FrameLayout(this);
        LinearLayout.LayoutParams trackLp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT, (int)(8*dip));
        trackLp.topMargin = (int)(8*dip);
        android.graphics.drawable.GradientDrawable trackBg = new android.graphics.drawable.GradientDrawable();
        trackBg.setShape(android.graphics.drawable.GradientDrawable.RECTANGLE);
        trackBg.setCornerRadius(100*dip);
        trackBg.setColor(0xFFE2E8F0);
        track.setBackground(trackBg);

        android.view.View fill = new android.view.View(this);
        android.widget.FrameLayout.LayoutParams fillBarLp = new android.widget.FrameLayout.LayoutParams(0, android.widget.FrameLayout.LayoutParams.MATCH_PARENT);
        android.graphics.drawable.GradientDrawable fillBg = new android.graphics.drawable.GradientDrawable();
        fillBg.setShape(android.graphics.drawable.GradientDrawable.RECTANGLE);
        fillBg.setCornerRadius(100*dip);
        fillBg.setColor(scoreColor);
        fill.setBackground(fillBg);
        fill.setLayoutParams(fillBarLp);
        track.addView(fill);
        progSection.addView(track, trackLp);

        // Animate progress bar width after layout
        track.post(() -> {
            int trackW = track.getWidth();
            int fillW  = (int)(trackW * finalPct / 100.0);
            android.widget.FrameLayout.LayoutParams lp2 =
                    (android.widget.FrameLayout.LayoutParams) fill.getLayoutParams();
            lp2.width = fillW;
            fill.setLayoutParams(lp2);
        });

        // ── Submitted date ────────────────────────────────────────────────
        if (!TextUtils.isEmpty(submitted)) {
            LinearLayout dateRow = new LinearLayout(this);
            dateRow.setOrientation(LinearLayout.HORIZONTAL);
            dateRow.setGravity(android.view.Gravity.CENTER_VERTICAL);
            dateRow.setPadding(pp, (int)(14*dip), pp, (int)(4*dip));
            dateRow.setBackgroundColor(0xFFFFFFFF);

            TextView tvClock = new TextView(this);
            tvClock.setText("🕐 ");
            tvClock.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 13);

            TextView tvDate = new TextView(this);
            tvDate.setText("Submitted: " + submitted);
            tvDate.setTextColor(0xFF64748B);
            tvDate.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 12);

            dateRow.addView(tvClock);
            dateRow.addView(tvDate);
            root.addView(dateRow);
        }

        // ── Subject / topic ───────────────────────────────────────────────
        if (!TextUtils.isEmpty(model.subjectName)) {
            TextView tvSubj = new TextView(this);
            tvSubj.setText("📚  " + model.subjectName);
            tvSubj.setTextColor(0xFF94A3B8);
            tvSubj.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 12);
            tvSubj.setPadding(pp, (int)(4*dip), pp, (int)(20*dip));
            tvSubj.setBackgroundColor(0xFFFFFFFF);
            root.addView(tvSubj);
        } else {
            // bottom spacer
            android.view.View spacer = new android.view.View(this);
            root.addView(spacer, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, (int)(20*dip)));
        }

        // ── Dialog ───────────────────────────────────────────────────────
        AlertDialog dialog = new AlertDialog.Builder(this)
                .setView(scroll)
                .setPositiveButton("Close", null)
                .create();

        // Rounded dialog window
        if (dialog.getWindow() != null) {
            dialog.getWindow().setBackgroundDrawable(new android.graphics.drawable.ColorDrawable(android.graphics.Color.TRANSPARENT));
        }
        dialog.show();

        // Constrain width on wider screens
        if (dialog.getWindow() != null) {
            int maxW = (int)(Math.min(getResources().getDisplayMetrics().widthPixels * 0.92f, 440 * dip));
            dialog.getWindow().setLayout(maxW, android.view.WindowManager.LayoutParams.WRAP_CONTENT);
            android.graphics.drawable.GradientDrawable dialogBg = new android.graphics.drawable.GradientDrawable();
            dialogBg.setShape(android.graphics.drawable.GradientDrawable.RECTANGLE);
            dialogBg.setCornerRadius(20 * dip);
            dialogBg.setColor(0xFFFFFFFF);
            dialog.getWindow().setBackgroundDrawable(dialogBg);
        }
    }

    /** Adds a stat cell (value + label) that takes equal horizontal weight. */
    private void addStatCell(LinearLayout parent, String value, String label, float dip, boolean weighted) {
        LinearLayout cell = new LinearLayout(this);
        cell.setOrientation(LinearLayout.VERTICAL);
        cell.setGravity(android.view.Gravity.CENTER);
        cell.setPadding((int)(8*dip), 0, (int)(8*dip), 0);
        if (weighted) {
            cell.setLayoutParams(new LinearLayout.LayoutParams(0, LinearLayout.LayoutParams.WRAP_CONTENT, 1f));
        }

        TextView tvVal = new TextView(this);
        tvVal.setText(value);
        tvVal.setTextColor(0xFF0F172A);
        tvVal.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 22);
        tvVal.setTypeface(tvVal.getTypeface(), android.graphics.Typeface.BOLD);
        tvVal.setGravity(android.view.Gravity.CENTER);

        TextView tvLbl = new TextView(this);
        tvLbl.setText(label);
        tvLbl.setTextColor(0xFF94A3B8);
        tvLbl.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 11);
        tvLbl.setGravity(android.view.Gravity.CENTER);

        cell.addView(tvVal);
        cell.addView(tvLbl);
        parent.addView(cell);
    }

    /** Adds a vertical 1dp divider line between stat cells. */
    private void addStatDivider(LinearLayout parent, float dip) {
        android.view.View div = new android.view.View(this);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams((int)(1*dip), (int)(36*dip));
        lp.gravity = android.view.Gravity.CENTER_VERTICAL;
        div.setBackgroundColor(0xFFE2E8F0);
        div.setLayoutParams(lp);
        parent.addView(div);
    }

    private void showProgress() {
        progressBar.setVisibility(View.VISIBLE);
        recyclerView.setVisibility(View.GONE);
        layoutEmpty.setVisibility(View.GONE);
    }

    private void showList() {
        progressBar.setVisibility(View.GONE);
        recyclerView.setVisibility(View.VISIBLE);
        layoutEmpty.setVisibility(View.GONE);
        adapter.notifyDataSetChanged();
    }

    private void showEmpty(String msg) {
        progressBar.setVisibility(View.GONE);
        recyclerView.setVisibility(View.GONE);
        layoutEmpty.setVisibility(View.VISIBLE);
        if (tvEmptyMessage != null) tvEmptyMessage.setText(msg);
    }

    // ============ MODEL ============

    public static class TestModel {
        public String id, name, examType, totalQuestion, timeDuration;
        public String scheduledDate, scheduledTime, currentTime;
        public boolean hasAttempt, canAttempt;
        public String latestPercentage, latestSubmitDate, latestSubmitTime, latestAttemptedQuestion;
        public String totalMarks, subjectName, questionText;
        public boolean isFolder;
        public String folderId = "";
        // MCQ V2 fields
        public String source = "";       // "mcqv2" for new tests
        public String attemptId = "";    // existing attempt id (if IN_PROGRESS or SUBMITTED)
        public String attemptStatus = ""; // NOT_STARTED | IN_PROGRESS | SUBMITTED
    }

    // ============ ADAPTER ============

    interface OnTestClick { void onClick(TestModel model); }

    class TestAdapter extends RecyclerView.Adapter<TestAdapter.VH> {
        private final List<TestModel> list;
        private final OnTestClick listener;

        TestAdapter(List<TestModel> list, OnTestClick listener) {
            this.list = list;
            this.listener = listener;
        }

        @NonNull
        @Override
        public VH onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            View v = LayoutInflater.from(parent.getContext()).inflate(R.layout.item_test, parent, false);
            return new VH(v);
        }

        @Override
        public void onBindViewHolder(@NonNull VH h, int pos) {
            TestModel m = list.get(pos);
            if (m.isFolder) {
                h.tvName.setText(m.name);
                h.tvQuestions.setText("-");
                h.tvDuration.setText("-");
                h.tvType.setText("Folder");
                h.tvType.setBackgroundTintList(android.content.res.ColorStateList.valueOf(0xFF00897B));
                h.tvScheduled.setVisibility(View.GONE);
                h.tvStatus.setText("Tap to open");
                h.tvStatus.setTextColor(0xFF616161);
                h.tvScore.setVisibility(View.GONE);
                h.tvStart.setText("OPEN");
                h.tvStart.setAlpha(1.0f);
                h.tvStart.setOnClickListener(v -> listener.onClick(m));
                h.itemView.setOnClickListener(v -> listener.onClick(m));
                return;
            }
            h.tvName.setText(m.name);
            h.tvQuestions.setText(m.totalQuestion);
            h.tvDuration.setText(m.timeDuration + " min");

            boolean isMock = "mock_test".equals(m.examType);
            h.tvType.setText(isMock ? "Mock" : "Practice");
            h.tvType.setBackgroundTintList(
                    android.content.res.ColorStateList.valueOf(isMock ? 0xFFFF6F00 : 0xFF1565C0));

            if (isMock && !TextUtils.isEmpty(m.scheduledTime)) {
                h.tvScheduled.setVisibility(View.VISIBLE);
                h.tvScheduled.setText("Scheduled: " + m.scheduledDate + " " + m.scheduledTime);
            } else {
                h.tvScheduled.setVisibility(View.GONE);
            }

            if (m.hasAttempt) {
                h.tvStatus.setText("Status: Attempted");
                h.tvStatus.setTextColor(0xFF2E7D32);
                String percentage = TextUtils.isEmpty(m.latestPercentage) ? "0" : m.latestPercentage;
                h.tvScore.setText("Last Score: " + percentage + "%");
                h.tvScore.setVisibility(View.VISIBLE);
                h.tvStart.setText(m.canAttempt ? "RETAKE" : "VIEW SCORE");
            } else {
                h.tvStatus.setText(m.canAttempt ? "Status: Not Attempted" : "Status: Closed");
                h.tvStatus.setTextColor(m.canAttempt ? 0xFF616161 : 0xFFC62828);
                h.tvScore.setVisibility(View.GONE);
                h.tvStart.setText(m.canAttempt ? "START" : "CLOSED");
            }

            h.tvStart.setAlpha(m.canAttempt || m.hasAttempt ? 1.0f : 0.6f);

            h.tvStart.setOnClickListener(v -> listener.onClick(m));
            h.itemView.setOnClickListener(v -> listener.onClick(m));
            h.tvScore.setOnClickListener(v -> {
                if (m.hasAttempt) {
                    showScoreDialog(m);
                }
            });
        }

        @Override
        public int getItemCount() { return list.size(); }

        class VH extends RecyclerView.ViewHolder {
            TextView tvName, tvType, tvQuestions, tvDuration, tvStart, tvScheduled, tvStatus, tvScore;
            VH(View v) {
                super(v);
                tvName = v.findViewById(R.id.tvTestName);
                tvType = v.findViewById(R.id.tvTestType);
                tvQuestions = v.findViewById(R.id.tvQuestionCount);
                tvDuration = v.findViewById(R.id.tvDuration);
                tvStart = v.findViewById(R.id.tvStartBtn);
                tvScheduled = v.findViewById(R.id.tvScheduledTime);
                tvStatus = v.findViewById(R.id.tvAttemptStatus);
                tvScore = v.findViewById(R.id.tvScoreInfo);
            }
        }
    }
}
