package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.Typeface;
import android.os.Bundle;
import android.os.CountDownTimer;
import android.text.TextUtils;
import android.util.Log;
import android.util.TypedValue;
import android.view.View;
import android.view.WindowManager;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.cardview.widget.CardView;

import com.bumptech.glide.Glide;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import org.json.JSONArray;
import org.json.JSONObject;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Date;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class TestExamActivity extends AppCompatActivity {

    private static final String TAG = "TestExamActivity";

    // Header
    private TextView tvExamName, tvQuestionProgress, tvTimer;
    private ProgressBar progressExam, progressBar;
    private ScrollView scrollContent;

    // Question / Options
    private TextView tvQuestionNumber, tvQuestion;
    private ImageView ivQuestionImage;
    private TextView tvOptionA, tvOptionB, tvOptionC, tvOptionD;
    private CardView cardOptionA, cardOptionB, cardOptionC, cardOptionD;

    // Navigation
    private Button btnPrev, btnNext, btnSubmit, btnOverview;

    private ApiService apiService;
    private SharedPref sharedPref;

    private String paperId = "", paperName = "", examType = "", batchId = "";
    private String adminId = "", studentId = "", authToken = "";
    private int timeDurationMinutes = 30;
    private String startTime = "";

    // MCQ V2 state
    private boolean isMcqV2 = false;
    private String mcqAttemptId = "";
    private String mcqAttemptStatus = "NOT_STARTED";
    private long mcqSecsLeft = 0;

    // Exam state
    private List<QuestionModel> questions = new ArrayList<>();
    private int currentIndex = 0;
    private Map<String, String> answers = new HashMap<>(); // questionId → selectedOption key (A/B/C/D)
    private CountDownTimer countDownTimer;
    private boolean examUiActive = false;
    private int securityStrikes = 0;
    private int selectedCardColor = 0xFFE8F5E9;
    private int defaultCardColor = 0xFFFFFFFF;
    private int selectedLabelColor = 0xFF2E7D32;
    private int defaultLabelColor = 0xFFE3F0FF;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_test_exam);
        getWindow().setFlags(WindowManager.LayoutParams.FLAG_SECURE, WindowManager.LayoutParams.FLAG_SECURE);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadIntentData();
        initViews();
        fetchExamPaper();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleExamBackPress();
            }
        });
    }

    private void loadIntentData() {
        Intent i = getIntent();
        paperId = i.getStringExtra("paper_id");
        paperName = i.getStringExtra("paper_name");
        examType = i.getStringExtra("exam_type");
        batchId = i.getStringExtra(AppConsts.BATCH_ID);
        String td = i.getStringExtra("time_duration");
        if (!TextUtils.isEmpty(td)) {
            try { timeDurationMinutes = Integer.parseInt(td); } catch (Exception ignored) {}
        }

        // MCQ V2 extras
        isMcqV2 = i.getBooleanExtra("is_mcq_v2", false);
        mcqAttemptId = i.getStringExtra("attempt_id") != null ? i.getStringExtra("attempt_id") : "";
        mcqAttemptStatus = i.getStringExtra("attempt_status") != null ? i.getStringExtra("attempt_status") : "NOT_STARTED";

        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null) {
            studentId = userData.getStudentId();
            adminId = userData.getAdminId();
        }
        if (TextUtils.isEmpty(studentId)) studentId = sharedPref.getStringValue(AppConsts.STUDENT_ID, "");
        if (TextUtils.isEmpty(adminId)) adminId = sharedPref.getStringValue(AppConsts.IS_ADMIN, "");
        authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
    }

    private void initViews() {
        tvExamName = findViewById(R.id.tvExamName);
        tvQuestionProgress = findViewById(R.id.tvQuestionProgress);
        tvTimer = findViewById(R.id.tvTimer);
        progressExam = findViewById(R.id.progressExam);
        progressBar = findViewById(R.id.progressBar);
        scrollContent = findViewById(R.id.scrollContent);
        tvQuestionNumber = findViewById(R.id.tvQuestionNumber);
        tvQuestion = findViewById(R.id.tvQuestion);
        ivQuestionImage = findViewById(R.id.ivQuestionImage);
        tvOptionA = findViewById(R.id.tvOptionA);
        tvOptionB = findViewById(R.id.tvOptionB);
        tvOptionC = findViewById(R.id.tvOptionC);
        tvOptionD = findViewById(R.id.tvOptionD);
        cardOptionA = findViewById(R.id.cardOptionA);
        cardOptionB = findViewById(R.id.cardOptionB);
        cardOptionC = findViewById(R.id.cardOptionC);
        cardOptionD = findViewById(R.id.cardOptionD);
        btnPrev = findViewById(R.id.btnPrev);
        btnNext = findViewById(R.id.btnNext);
        btnSubmit = findViewById(R.id.btnSubmit);
        btnOverview = findViewById(R.id.btnOverview);

        tvExamName.setText(paperName != null ? paperName : "Exam");

        cardOptionA.setOnClickListener(v -> selectOption("A"));
        cardOptionB.setOnClickListener(v -> selectOption("B"));
        cardOptionC.setOnClickListener(v -> selectOption("C"));
        cardOptionD.setOnClickListener(v -> selectOption("D"));

        btnPrev.setOnClickListener(v -> {
            if (currentIndex > 0) {
                currentIndex--;
                showQuestion(currentIndex);
            }
        });
        btnNext.setOnClickListener(v -> {
            if (currentIndex < questions.size() - 1) {
                currentIndex++;
                showQuestion(currentIndex);
            }
        });
        btnSubmit.setOnClickListener(v -> confirmSubmit());

        if (btnOverview != null) {
            btnOverview.setOnClickListener(v -> showQuestionOverviewDialog());
        }
    }

    private void fetchExamPaper() {
        progressBar.setVisibility(View.VISIBLE);
        scrollContent.setVisibility(View.GONE);

        if (isMcqV2) {
            startMcqV2Exam();
        } else {
            fetchLegacyExamPaper();
        }
    }

    // ── MCQ V2 flow ────────────────────────────────────────────────────────

    private void startMcqV2Exam() {
        Log.d(TAG, "MCQ V2 start — testId: " + paperId + ", existingAttempt: " + mcqAttemptId);
        apiService.mcqStartTest(studentId, paperId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String json = response.body().string();
                        Log.d(TAG, "mcq_start_test response: " + json);
                        JSONObject obj = new JSONObject(json);
                        if ("true".equals(obj.optString("status"))) {
                            mcqAttemptId = obj.optString("attempt_id", mcqAttemptId);
                            mcqSecsLeft = obj.optLong("secs_left", timeDurationMinutes * 60L);
                            fetchMcqV2ExamData();
                        } else {
                            progressBar.setVisibility(View.GONE);
                            Toast.makeText(TestExamActivity.this,
                                    obj.optString("msg", "Cannot start test."), Toast.LENGTH_LONG).show();
                            finish();
                        }
                    } else {
                        progressBar.setVisibility(View.GONE);
                        Toast.makeText(TestExamActivity.this, "Server error: " + response.code(), Toast.LENGTH_SHORT).show();
                        finish();
                    }
                } catch (Exception e) {
                    progressBar.setVisibility(View.GONE);
                    Log.e(TAG, "mcq_start_test error", e);
                    Toast.makeText(TestExamActivity.this, "Error starting exam.", Toast.LENGTH_SHORT).show();
                    finish();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                progressBar.setVisibility(View.GONE);
                Toast.makeText(TestExamActivity.this, com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_SHORT).show();
                finish();
            }
        });
    }

    private void fetchMcqV2ExamData() {
        apiService.mcqExamData(studentId, mcqAttemptId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                progressBar.setVisibility(View.GONE);
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String json = response.body().string();
                        Log.d(TAG, "mcq_exam_data response: " + json);
                        JSONObject obj = new JSONObject(json);
                        if ("true".equals(obj.optString("status"))) {
                            // Update remaining time from server (more accurate)
                            long secsLeft = obj.optLong("secs_left", mcqSecsLeft);
                            if (secsLeft > 0) mcqSecsLeft = secsLeft;

                            // Build section id→name lookup from sections array
                            JSONArray sectionsArr = obj.optJSONArray("sections");
                            java.util.HashMap<String, String> sectionNames = new java.util.HashMap<>();
                            if (sectionsArr != null) {
                                for (int s = 0; s < sectionsArr.length(); s++) {
                                    JSONObject sec = sectionsArr.getJSONObject(s);
                                    String secId   = sec.optString("id", "");
                                    String secName = sec.optString("name", "");
                                    if (!TextUtils.isEmpty(secId)) sectionNames.put(secId, secName);
                                }
                            }

                            // Restore saved answers map from 'answers' object keyed by question_id
                            JSONObject savedAnswers = obj.optJSONObject("answers");

                            // Flat questions array — each has section_id + section_name already via JOIN
                            JSONArray flatQ = obj.optJSONArray("questions");
                            if (flatQ != null) {
                                for (int q = 0; q < flatQ.length(); q++) {
                                    JSONObject qObj = flatQ.getJSONObject(q);
                                    QuestionModel qm = new QuestionModel();
                                    qm.id = qObj.optString("id");
                                    qm.question = qObj.optString("question_text", qObj.optString("question", ""));
                                    qm.imageUrl = qObj.optString("image_url", "");
                                    if ("null".equalsIgnoreCase(qm.imageUrl)) qm.imageUrl = "";
                                    qm.optA = qObj.optString("option_a", "");
                                    qm.optB = qObj.optString("option_b", "");
                                    qm.optC = qObj.optString("option_c", "");
                                    qm.optD = qObj.optString("option_d", "");

                                    // section_name comes from JOIN in API; fallback to our lookup
                                    String secName = qObj.optString("section_name", "");
                                    if (TextUtils.isEmpty(secName)) {
                                        String secId = qObj.optString("section_id", "");
                                        if (!TextUtils.isEmpty(secId) && sectionNames.containsKey(secId)) {
                                            secName = sectionNames.get(secId);
                                        }
                                    }
                                    qm.sectionLabel = secName;

                                    // Restore saved answer from answers map
                                    if (savedAnswers != null && savedAnswers.has(qm.id)) {
                                        JSONObject ansObj = savedAnswers.optJSONObject(qm.id);
                                        String savedKey = ansObj != null
                                                ? ansObj.optString("selected_key", "")
                                                : savedAnswers.optString(qm.id, "");
                                        if (!TextUtils.isEmpty(savedKey) && !savedKey.equals("null")) {
                                            answers.put(qm.id, savedKey.toUpperCase());
                                        }
                                    }
                                    questions.add(qm);
                                }
                            }

                            if (!questions.isEmpty()) {
                                startTime = new SimpleDateFormat("HH:mm:ss", Locale.getDefault()).format(new Date());
                                scrollContent.setVisibility(View.VISIBLE);
                                showQuestion(0);
                                startTimerSeconds(mcqSecsLeft);
                                examUiActive = true;
                                securityStrikes = 0;
                            } else {
                                Toast.makeText(TestExamActivity.this, "No questions found.", Toast.LENGTH_LONG).show();
                                finish();
                            }
                        } else {
                            Toast.makeText(TestExamActivity.this,
                                    obj.optString("msg", "Failed to load exam."), Toast.LENGTH_LONG).show();
                            finish();
                        }
                    } else {
                        Toast.makeText(TestExamActivity.this, "Server error: " + response.code(), Toast.LENGTH_SHORT).show();
                        finish();
                    }
                } catch (Exception e) {
                    Log.e(TAG, "mcq_exam_data error", e);
                    Toast.makeText(TestExamActivity.this, "Error loading exam.", Toast.LENGTH_SHORT).show();
                    finish();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                progressBar.setVisibility(View.GONE);
                Toast.makeText(TestExamActivity.this, com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_SHORT).show();
                finish();
            }
        });
    }

    private void mcqSaveAnswerAsync(String questionId, String selectedKey) {
        if (!isMcqV2 || TextUtils.isEmpty(mcqAttemptId)) return;
        apiService.mcqSaveAnswer(studentId, mcqAttemptId, questionId, selectedKey, authToken)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                        Log.d(TAG, "mcq_save_answer HTTP " + response.code());
                    }
                    @Override
                    public void onFailure(Call<ResponseBody> call, Throwable t) {
                        Log.w(TAG, "mcq_save_answer failed", t);
                    }
                });
    }

    private void mcqLogViolationAsync(String type) {
        if (!isMcqV2 || TextUtils.isEmpty(mcqAttemptId)) return;
        apiService.mcqLogViolation(studentId, mcqAttemptId, type, authToken)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                        try {
                            if (response.body() != null) {
                                String json = response.body().string();
                                JSONObject obj = new JSONObject(json);
                                // Server may auto-submit on 3rd violation
                                if (obj.optBoolean("auto_submitted", false) || "auto_submitted".equals(obj.optString("action", ""))) {
                                    runOnUiThread(() -> {
                                        examUiActive = false;
                                        Toast.makeText(TestExamActivity.this,
                                                "Exam auto-submitted due to violations.", Toast.LENGTH_LONG).show();
                                        finish();
                                    });
                                }
                            }
                        } catch (Exception ignored) {}
                    }
                    @Override
                    public void onFailure(Call<ResponseBody> call, Throwable t) {
                        Log.w(TAG, "mcq_log_violation failed", t);
                    }
                });
    }

    private void submitMcqV2Exam(String reason) {
        examUiActive = false;
        if (countDownTimer != null) countDownTimer.cancel();
        btnSubmit.setEnabled(false);
        btnSubmit.setText("Submitting...");

        apiService.mcqSubmitTest(studentId, mcqAttemptId, reason, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                try {
                    String json = response.body() != null ? response.body().string() : "{}";
                    Log.d(TAG, "mcq_submit response: " + json);
                    JSONObject obj = new JSONObject(json);
                    showMcqResultDialog(obj);
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing mcq_submit", e);
                    Toast.makeText(TestExamActivity.this, "Submitted!", Toast.LENGTH_SHORT).show();
                    finish();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                btnSubmit.setEnabled(true);
                btnSubmit.setText("Submit");
                Toast.makeText(TestExamActivity.this, com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t, "Submission failed. Please check your internet and try again."), Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void showMcqResultDialog(JSONObject obj) {
        int total = questions.size();
        int attempted = answers.size();
        int correct = obj.optInt("correct", 0);
        int wrong = obj.optInt("wrong", 0);
        double score = obj.optDouble("score", 0);
        double maxScore = obj.optDouble("max_score", 0);
        double pct = obj.optDouble("percentage", 0);

        StringBuilder msg = new StringBuilder();
        msg.append("Total Questions: ").append(total)
                .append("\nAnswered: ").append(attempted)
                .append("\nCorrect: ").append(correct)
                .append("\nWrong: ").append(wrong)
                .append("\nScore: ").append(String.format(Locale.getDefault(), "%.1f", score));
        if (maxScore > 0) {
            msg.append(" / ").append(String.format(Locale.getDefault(), "%.0f", maxScore));
        }
        msg.append("\nPercentage: ").append(String.format(Locale.getDefault(), "%.1f%%", pct));

        JSONArray top = obj.optJSONArray("leaderboard");
        if (top == null) top = obj.optJSONArray("topScorers");
        if (top != null && top.length() > 0) {
            msg.append("\n\n—— Top Scorers ——");
            int show = Math.min(top.length(), 10);
            for (int i = 0; i < show; i++) {
                JSONObject row = top.optJSONObject(i);
                if (row == null) continue;
                String isYou = row.optInt("is_you", 0) == 1 ? " ← You" : "";
                msg.append("\n").append(row.optString("rank", String.valueOf(i + 1))).append(". ")
                        .append(row.optString("name", ""))
                        .append(" — ").append(row.optString("percentage", "0")).append("%")
                        .append(isYou);
            }
        }

        new AlertDialog.Builder(this)
                .setTitle("Exam Submitted")
                .setMessage(msg.toString())
                .setCancelable(false)
                .setPositiveButton("Done", (d, w) -> finish())
                .show();
    }

    // ── Legacy (old exam) flow ──────────────────────────────────────────────

    private void fetchLegacyExamPaper() {
        Log.d(TAG, "Fetching legacy paper: " + paperId + ", admin: " + adminId);

        apiService.getExamPaper(paperId, adminId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                progressBar.setVisibility(View.GONE);
                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String json = response.body().string();
                        Log.d(TAG, "Paper response: " + json);
                        JSONObject obj = new JSONObject(json);
                        if ("true".equals(obj.optString("status"))) {
                            JSONArray paperArr = obj.optJSONArray("totalExamData");
                            if (paperArr != null && paperArr.length() > 0) {
                                JSONObject paper = paperArr.getJSONObject(0);
                                JSONArray qArr = paper.optJSONArray("questionDetails");
                                JSONArray sectionMarkers = paper.optJSONArray("sectionMarkers");
                                if (qArr != null) {
                                    for (int i = 0; i < qArr.length(); i++) {
                                        JSONObject q = qArr.getJSONObject(i);
                                        QuestionModel qm = new QuestionModel();
                                        qm.id = q.optString("id");
                                        qm.question = q.optString("question");
                                        qm.sectionLabel = sectionTitleForQuestionIndex(i, sectionMarkers);
                                        JSONArray opts = q.optJSONArray("options");
                                        if (opts != null) {
                                            qm.optA = opts.optString(0, "");
                                            qm.optB = opts.optString(1, "");
                                            qm.optC = opts.optString(2, "");
                                            qm.optD = opts.optString(3, "");
                                        }
                                        questions.add(qm);
                                    }
                                }
                            }
                            if (!questions.isEmpty()) {
                                startTime = new SimpleDateFormat("HH:mm:ss", Locale.getDefault()).format(new Date());
                                scrollContent.setVisibility(View.VISIBLE);
                                showQuestion(0);
                                startTimer();
                                examUiActive = true;
                                securityStrikes = 0;
                            } else {
                                Toast.makeText(TestExamActivity.this, "No questions found.", Toast.LENGTH_LONG).show();
                                finish();
                            }
                        } else {
                            Toast.makeText(TestExamActivity.this,
                                    obj.optString("msg", "Failed to load exam."), Toast.LENGTH_LONG).show();
                            finish();
                        }
                    } else {
                        Toast.makeText(TestExamActivity.this, "Server error: " + response.code(), Toast.LENGTH_SHORT).show();
                        finish();
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing exam paper", e);
                    Toast.makeText(TestExamActivity.this, "Error loading exam.", Toast.LENGTH_SHORT).show();
                    finish();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                progressBar.setVisibility(View.GONE);
                Toast.makeText(TestExamActivity.this, com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_SHORT).show();
                finish();
            }
        });
    }

    private void showQuestion(int index) {
        currentIndex = index;
        QuestionModel q = questions.get(index);
        int total = questions.size();

        tvQuestionNumber.setText("Q" + (index + 1) + ".");
        tvQuestion.setText(q.question);
        bindQuestionImage(q.imageUrl);
        tvOptionA.setText(q.optA);
        tvOptionB.setText(q.optB);
        tvOptionC.setText(q.optC);
        tvOptionD.setText(q.optD);
        tvQuestionProgress.setText("Question " + (index + 1) + " of " + total);
        progressExam.setMax(total);
        progressExam.setProgress(index + 1);

        // Reset option highlights
        resetOptionHighlights();

        // Restore selected answer if any
        String saved = answers.get(q.id);
        if (saved != null) highlightOption(saved, true);

        // Button visibility
        btnPrev.setVisibility(index > 0 ? View.VISIBLE : View.INVISIBLE);
        btnNext.setVisibility(index < total - 1 ? View.VISIBLE : View.GONE);
        btnSubmit.setVisibility(index == total - 1 ? View.VISIBLE : View.GONE);

        scrollContent.scrollTo(0, 0);
    }

    /**
     * Show / hide the question image. Accepts absolute http(s) URLs as returned
     * by mcq_exam_data, and (defensively) prefixes BASE_URL for legacy relative
     * paths in case any code path returns "uploads/...".
     */
    private void bindQuestionImage(String imageUrl) {
        if (ivQuestionImage == null) return;
        if (TextUtils.isEmpty(imageUrl) || "null".equalsIgnoreCase(imageUrl)) {
            ivQuestionImage.setVisibility(View.GONE);
            return;
        }
        String url = imageUrl.trim();
        if (!url.startsWith("http://") && !url.startsWith("https://")) {
            String base = AppConsts.MAIN_URl;
            if (TextUtils.isEmpty(base)) {
                ivQuestionImage.setVisibility(View.GONE);
                return;
            }
            if (!base.endsWith("/")) base = base + "/";
            if (url.startsWith("/")) url = url.substring(1);
            url = base + url;
        }
        ivQuestionImage.setVisibility(View.VISIBLE);
        Glide.with(this).load(url).into(ivQuestionImage);
    }

    private String sectionTitleForQuestionIndex(int questionIndex, JSONArray markers) {
        if (markers == null || markers.length() == 0) {
            return "";
        }
        try {
            for (int m = 0; m < markers.length(); m++) {
                JSONObject mk = markers.getJSONObject(m);
                int start = mk.optInt("start", -1);
                int len = mk.optInt("length", 0);
                if (questionIndex >= start && questionIndex < start + len) {
                    return mk.optString("title", "").trim();
                }
            }
        } catch (Exception ignored) {
        }
        return "";
    }

    private static final class OverviewSection {
        String title;
        final List<Integer> questionIndices = new ArrayList<>();
    }

    private void showQuestionOverviewDialog() {
        if (questions.isEmpty()) {
            return;
        }
        final AlertDialog[] dlgHolder = new AlertDialog[1];
        float dip = getResources().getDisplayMetrics().density;
        int pad = (int) (14 * dip);
        int gap = (int) (6 * dip);

        List<OverviewSection> sections = new ArrayList<>();
        for (int i = 0; i < questions.size(); i++) {
            QuestionModel q = questions.get(i);
            String raw = q.sectionLabel != null ? q.sectionLabel.trim() : "";
            String title = raw.isEmpty() ? "Questions" : raw;
            if (sections.isEmpty() || !title.equals(sections.get(sections.size() - 1).title)) {
                OverviewSection sec = new OverviewSection();
                sec.title = title;
                sections.add(sec);
            }
            sections.get(sections.size() - 1).questionIndices.add(i);
        }

        ScrollView scrollView = new ScrollView(this);
        LinearLayout container = new LinearLayout(this);
        container.setOrientation(LinearLayout.VERTICAL);
        container.setPadding(pad, pad, pad, pad);
        scrollView.addView(container);

        for (int s = 0; s < sections.size(); s++) {
            OverviewSection sec = sections.get(s);
            TextView tvHead = new TextView(this);
            tvHead.setText(sec.title);
            tvHead.setTextSize(TypedValue.COMPLEX_UNIT_SP, 13);
            tvHead.setTypeface(tvHead.getTypeface(), Typeface.BOLD);
            tvHead.setTextColor(Color.parseColor("#37474F"));
            LinearLayout.LayoutParams hp = new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT,
                    LinearLayout.LayoutParams.WRAP_CONTENT);
            hp.topMargin = s == 0 ? 0 : (int) (12 * dip);
            hp.bottomMargin = (int) (6 * dip);
            tvHead.setLayoutParams(hp);
            container.addView(tvHead);

            LinearLayout row = null;
            int col = 0;
            final int cols = 6;
            for (int idx : sec.questionIndices) {
                if (row == null || col >= cols) {
                    row = new LinearLayout(this);
                    row.setOrientation(LinearLayout.HORIZONTAL);
                    container.addView(row);
                    col = 0;
                }
                final int jumpIndex = idx;
                Button b = new Button(this);
                b.setText(String.valueOf(idx + 1));
                b.setTextSize(TypedValue.COMPLEX_UNIT_SP, 13);
                b.setAllCaps(false);
                LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(0, (int) (40 * dip), 1f);
                lp.setMargins(gap / 2, 0, gap / 2, gap);
                b.setLayoutParams(lp);

                boolean answered = answers.containsKey(questions.get(idx).id);
                boolean current = idx == currentIndex;
                if (current) {
                    b.setBackgroundColor(Color.parseColor("#E3F2FD"));
                } else if (answered) {
                    b.setBackgroundColor(Color.parseColor("#E8F5E9"));
                } else {
                    b.setBackgroundColor(Color.WHITE);
                }

                b.setOnClickListener(v -> {
                    showQuestion(jumpIndex);
                    if (dlgHolder[0] != null) {
                        dlgHolder[0].dismiss();
                    }
                });
                row.addView(b);
                col++;
            }
        }

        dlgHolder[0] = new AlertDialog.Builder(this)
                .setTitle("Question overview")
                .setView(scrollView)
                .setNegativeButton("Close", null)
                .create();

        dlgHolder[0].show();
    }

    private void selectOption(String option) {
        if (currentIndex >= questions.size()) return;
        QuestionModel q = questions.get(currentIndex);
        answers.put(q.id, option);
        resetOptionHighlights();
        highlightOption(option, true);
        // MCQ V2: persist answer to server in real-time
        if (isMcqV2) {
            mcqSaveAnswerAsync(q.id, option);
        }
    }

    private void resetOptionHighlights() {
        setCardHighlight(cardOptionA, false);
        setCardHighlight(cardOptionB, false);
        setCardHighlight(cardOptionC, false);
        setCardHighlight(cardOptionD, false);
    }

    private void highlightOption(String option, boolean selected) {
        switch (option) {
            case "A": setCardHighlight(cardOptionA, selected); break;
            case "B": setCardHighlight(cardOptionB, selected); break;
            case "C": setCardHighlight(cardOptionC, selected); break;
            case "D": setCardHighlight(cardOptionD, selected); break;
        }
    }

    private void setCardHighlight(CardView card, boolean selected) {
        card.setCardBackgroundColor(selected ? selectedCardColor : defaultCardColor);
    }

    private void startTimer() {
        startTimerSeconds(timeDurationMinutes * 60L);
    }

    private void startTimerSeconds(long totalSeconds) {
        long millis = totalSeconds * 1000L;
        countDownTimer = new CountDownTimer(millis, 1000) {
            @Override
            public void onTick(long millisUntilFinished) {
                long mins = millisUntilFinished / 60000;
                long secs = (millisUntilFinished % 60000) / 1000;
                tvTimer.setText(String.format(Locale.getDefault(), "%02d:%02d", mins, secs));
                if (millisUntilFinished < 5 * 60 * 1000) {
                    tvTimer.setTextColor(0xFFFF0000);
                }
            }

            @Override
            public void onFinish() {
                tvTimer.setText("00:00");
                Toast.makeText(TestExamActivity.this, "Time's up! Auto-submitting...", Toast.LENGTH_SHORT).show();
                submitExam();
            }
        }.start();
    }

    private void confirmSubmit() {
        int attempted = answers.size();
        int total = questions.size();
        new AlertDialog.Builder(this)
                .setTitle("Submit Exam")
                .setMessage("You have answered " + attempted + " of " + total + " questions.\n\nAre you sure you want to submit?")
                .setPositiveButton("Submit", (d, w) -> submitExam())
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void submitExam() {
        if (isMcqV2) {
            submitMcqV2Exam("MANUAL");
            return;
        }
        // Legacy submit flow
        examUiActive = false;
        if (countDownTimer != null) countDownTimer.cancel();

        JSONObject qaJson = new JSONObject();
        for (Map.Entry<String, String> entry : answers.entrySet()) {
            String qId = entry.getKey();
            String optLetter = entry.getValue();
            for (QuestionModel q : questions) {
                if (q.id.equals(qId)) {
                    String optValue = "";
                    switch (optLetter) {
                        case "A": optValue = q.optA; break;
                        case "B": optValue = q.optB; break;
                        case "C": optValue = q.optC; break;
                        case "D": optValue = q.optD; break;
                    }
                    try { qaJson.put(qId, optValue); } catch (Exception ignored) {}
                    break;
                }
            }
        }

        btnSubmit.setEnabled(false);
        btnSubmit.setText("Submitting...");

        apiService.submitExamPaper(
                examType, adminId, studentId, paperId, paperName,
                String.valueOf(questions.size()), startTime,
                String.valueOf(timeDurationMinutes), batchId,
                qaJson.toString()
        ).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isDestroyed()) return;
                try {
                    String json = response.body() != null ? response.body().string() : "{}";
                    Log.d(TAG, "Submit response: " + json);
                    JSONObject obj = new JSONObject(json);
                    showResultDialog(obj);
                } catch (Exception e) {
                    Log.e(TAG, "Error parsing submit response", e);
                    Toast.makeText(TestExamActivity.this, "Submitted!", Toast.LENGTH_SHORT).show();
                    finish();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isDestroyed()) return;
                Toast.makeText(TestExamActivity.this, com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t, "Submission failed. Please check your internet and try again."), Toast.LENGTH_SHORT).show();
                btnSubmit.setEnabled(true);
                btnSubmit.setText("Submit");
            }
        });
    }

    private void showResultDialog(JSONObject obj) {
        String rightAns = obj.optString("correctAns", obj.optString("rightAnswer", obj.optString("right_answer", "—")));
        String wrongAns = obj.optString("wrongAns", obj.optString("wrongAnswer", obj.optString("wrong_answer", "—")));
        String score = obj.optString("totalScore", obj.optString("total_score", "—"));
        String percent = obj.optString("percentage", "—");
        int total = questions.size();
        int attempted = answers.size();

        StringBuilder message = new StringBuilder();
        message.append("Total Questions: ").append(total)
                .append("\nAttempted: ").append(attempted)
                .append("\nCorrect: ").append(rightAns)
                .append("\nWrong: ").append(wrongAns)
                .append("\nScore: ").append(score)
                .append("\nPercentage: ").append(percent).append("%");
        JSONArray top = obj.optJSONArray("topScorers");
        if (top != null && top.length() > 0) {
            message.append("\n\n—— Top scorers ——");
            int show = Math.min(top.length(), 10);
            for (int i = 0; i < show; i++) {
                JSONObject row = top.optJSONObject(i);
                if (row == null) continue;
                message.append("\n")
                        .append(row.optString("rank", String.valueOf(i + 1))).append(". ")
                        .append(row.optString("name", ""))
                        .append(" — ")
                        .append(row.optString("percentage", "0")).append("%");
            }
        }

        new AlertDialog.Builder(this)
                .setTitle("Exam submitted")
                .setMessage(message.toString())
                .setCancelable(false)
                .setPositiveButton("Done", (d, w) -> finish())
                .show();
    }

    private void handleExamBackPress() {
        if (!examUiActive) {
            finish();
            return;
        }
        String msg = isMcqV2
                ? "Your answers are saved. Exit exam?"
                : "Your progress will be lost. Are you sure you want to exit?";
        new AlertDialog.Builder(this)
                .setTitle("Exit Exam?")
                .setMessage(msg)
                .setPositiveButton("Exit", (d, w) -> {
                    if (isMcqV2) mcqLogViolationAsync("BACK_PRESS");
                    examUiActive = false;
                    if (countDownTimer != null) countDownTimer.cancel();
                    finish();
                })
                .setNegativeButton("Stay", null)
                .show();
    }

    @Override
    protected void onUserLeaveHint() {
        super.onUserLeaveHint();
        handleSecurityLeave("You moved away from the exam.");
    }

    private void handleSecurityLeave(String reason) {
        if (!examUiActive || questions == null || questions.isEmpty()) {
            return;
        }
        securityStrikes++;
        if (isMcqV2) {
            mcqLogViolationAsync("APP_BACKGROUND");
        }
        if (securityStrikes <= 1) {
            Toast.makeText(this, "Warning: " + reason + " Stay in the exam — repeat will auto-submit.", Toast.LENGTH_LONG).show();
            return;
        }
        examUiActive = false;
        Toast.makeText(this, "Exam ended: " + reason, Toast.LENGTH_SHORT).show();
        submitExam();
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        examUiActive = false;
        if (countDownTimer != null) countDownTimer.cancel();
    }

    // ============ MODEL ============

    public static class QuestionModel {
        public String id, question, optA, optB, optC, optD;
        /** Optional question image URL (absolute, or relative to BASE_URL). */
        public String imageUrl = "";
        /** Section title from API sectionMarkers; empty if none */
        public String sectionLabel = "";
    }
}
