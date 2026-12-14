package com.nexedu.classes.ui;

import android.content.Intent;
import android.content.res.ColorStateList;
import android.graphics.Color;
import android.graphics.Typeface;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.TypedValue;
import android.view.Gravity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.cardview.widget.CardView;

import com.google.android.material.button.MaterialButton;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/** Batch progress for the selected enrollment. */
public class CourseProgressActivity extends AppCompatActivity {

    private ApiService apiService;
    private SharedPref sharedPref;
    private String studentId = "";
    private String batchId = "";
    private String batchName = "";
    private String certificateDownloadUrl = "";

    private View layoutLoadingState;
    private ScrollView scrollContent;
    private TextView tvError;
    private CardView cardMetrics;
    private TextView tvBatchTitle;
    private TextView tvIntro;
    private TextView tvVideosPct;
    private TextView tvMockPct;
    private TextView tvAttendancePct;
    private LinearLayout layoutLiveRow;
    private TextView tvLivePctLabel;
    private TextView tvAttendanceHint;
    private ImageView ivAttendanceOkIcon;
    private TextView tvAttendanceOk;
    private TextView tvOverallPct;
    private TextView tvCertificate;
    private MaterialButton btnDownloadCertificate;
    private CardView cardLeaderboard;
    private LinearLayout layoutLeaderboardList;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_course_progress);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        layoutLoadingState = findViewById(R.id.layoutLoadingState);
        scrollContent = findViewById(R.id.scrollContent);
        tvError = findViewById(R.id.tvError);
        cardMetrics = findViewById(R.id.cardMetrics);
        tvBatchTitle = findViewById(R.id.tvBatchTitle);
        tvIntro = findViewById(R.id.tvIntro);
        tvVideosPct = findViewById(R.id.tvVideosPct);
        tvMockPct = findViewById(R.id.tvMockPct);
        tvAttendancePct = findViewById(R.id.tvAttendancePct);
        layoutLiveRow = findViewById(R.id.layoutLiveRow);
        tvLivePctLabel = findViewById(R.id.tvLivePctLabel);
        tvAttendanceHint = findViewById(R.id.tvAttendanceHint);
        ivAttendanceOkIcon = findViewById(R.id.ivAttendanceOkIcon);
        tvAttendanceOk = findViewById(R.id.tvAttendanceOk);
        tvOverallPct = findViewById(R.id.tvOverallPct);
        tvCertificate = findViewById(R.id.tvCertificate);
        btnDownloadCertificate = findViewById(R.id.btnDownloadCertificate);
        cardLeaderboard = findViewById(R.id.cardLeaderboard);
        layoutLeaderboardList = findViewById(R.id.layoutLeaderboardList);

        ImageView imgBack = findViewById(R.id.imgBack);
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> finish());
        }

        if (btnDownloadCertificate != null) {
            btnDownloadCertificate.setOnClickListener(v -> openCertificatePdf());
        }

        resolveIdsFromIntentOrPrefs();
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            Toast.makeText(this, "Select a batch first", Toast.LENGTH_SHORT).show();
            finish();
            return;
        }

        if (TextUtils.isEmpty(batchName)) {
            batchName = sharedPref.getStringValue("selected_batch_name", "");
        }
        tvBatchTitle.setText(TextUtils.isEmpty(batchName) ? ("Batch #" + batchId) : batchName);

        setupNavigationBar();
        loadProgress();
    }

    /** Same destinations as {@link HomeActivity} bottom bar. */
    private void setupNavigationBar() {
        LinearLayout navHome = findViewById(R.id.navHome);
        LinearLayout navBatches = findViewById(R.id.navBatches);
        LinearLayout navLibrary = findViewById(R.id.navLibrary);
        LinearLayout navProfile = findViewById(R.id.navProfile);

        if (navHome != null) {
            navHome.setOnClickListener(v -> {
                Intent intent = new Intent(CourseProgressActivity.this, HomeActivity.class);
                intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }

        if (navBatches != null) {
            navBatches.setOnClickListener(v -> {
                Intent intent = new Intent(CourseProgressActivity.this, MainActivity.class);
                intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }

        if (navLibrary != null) {
            navLibrary.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_LONG).show();
                    return;
                }
                Intent intent = new Intent(CourseProgressActivity.this, LibraryActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra("batch_name", batchName);
                startActivity(intent);
            });
        }

        if (navProfile != null) {
            navProfile.setOnClickListener(v -> {
                Intent intent = new Intent(CourseProgressActivity.this, ProfileActivity.class);
                startActivity(intent);
            });
        }
    }

    private void resolveIdsFromIntentOrPrefs() {
        if (getIntent() != null) {
            studentId = TextUtils.isEmpty(getIntent().getStringExtra(AppConsts.STUDENT_ID))
                    ? "" : getIntent().getStringExtra(AppConsts.STUDENT_ID);
            batchId = TextUtils.isEmpty(getIntent().getStringExtra(AppConsts.BATCH_ID))
                    ? "" : getIntent().getStringExtra(AppConsts.BATCH_ID);
            batchName = getIntent().getStringExtra("batch_name");
        }
        if (TextUtils.isEmpty(studentId)) {
            ModelLogin.Data u = sharedPref.getUser(AppConsts.STUDENT_DATA);
            if (u != null && u.getStudentId() != null) {
                studentId = u.getStudentId();
            }
        }
        if (TextUtils.isEmpty(batchId)) {
            batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        }
    }

    private void loadProgress() {
        certificateDownloadUrl = "";
        android.content.SharedPreferences cpPrefs = getSharedPreferences("nex_course_progress_cache", MODE_PRIVATE);
        String cacheKey = "cp_" + studentId + "_" + batchId;
        String tsKey = "cp_ts_" + studentId + "_" + batchId;
        long cachedAt = cpPrefs.getLong(tsKey, 0L);
        String cachedJson = cpPrefs.getString(cacheKey, "");
        if (!TextUtils.isEmpty(cachedJson) && (System.currentTimeMillis() - cachedAt) < 24L * 60L * 60L * 1000L) {
            try {
                if (layoutLoadingState != null) layoutLoadingState.setVisibility(View.GONE);
                JSONObject json = new JSONObject(cachedJson);
                if (applyProgressJson(json)) return;
            } catch (Exception ignored) {
            }
        }

        if (layoutLoadingState != null) {
            layoutLoadingState.setVisibility(View.VISIBLE);
        }
        scrollContent.setVisibility(View.GONE);
        tvError.setVisibility(View.GONE);

        String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        apiService.getCourseProgress(studentId, batchId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                if (layoutLoadingState != null) {
                    layoutLoadingState.setVisibility(View.GONE);
                }
                try {
                    if (!response.isSuccessful() || response.body() == null) {
                        showError("Couldn't load.");
                        return;
                    }
                    String jsonStr = response.body().string();
                    JSONObject json = new JSONObject(jsonStr);
                    if (applyProgressJson(json)) {
                        cpPrefs.edit()
                                .putString(cacheKey, jsonStr)
                                .putLong(tsKey, System.currentTimeMillis())
                                .apply();
                    }
                } catch (Exception e) {
                    showError("Couldn't load.");
                }
            }

            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                if (layoutLoadingState != null) {
                    layoutLoadingState.setVisibility(View.GONE);
                }
                showError("Network error.");
            }
        });
    }

    private boolean applyProgressJson(JSONObject json) throws Exception {
                    boolean ok = json.optString("status", "").equalsIgnoreCase("true")
                            || json.optString("status", "").equals("1")
                            || json.optBoolean("status", false);
                    if (!ok) {
                        showError(json.optString("msg", "Couldn't load."));
                        return false;
                    }

                    scrollContent.setVisibility(View.VISIBLE);

                    if (!json.optBoolean("tracking_enabled", false)) {
                        cardMetrics.setVisibility(View.GONE);
                        bindLeaderboard(null);
                        tvIntro.setVisibility(View.VISIBLE);
                        tvIntro.setText("Tracking not enabled for this batch.");
                        return true;
                    }

                    cardMetrics.setVisibility(View.VISIBLE);
                    tvIntro.setVisibility(View.GONE);
                    JSONObject p = json.optJSONObject("progress");
                    JSONObject settings = json.optJSONObject("settings");
                    if (p == null) {
                        showError("No data.");
                        scrollContent.setVisibility(View.GONE);
                        return false;
                    }

                    double vPct = getNumericPct(p, "video_pct");
                    double mPct = getNumericPct(p, "mock_pct");
                    double attPct = getNumericPct(p, "attendance_pct");
                    double ovPct = getNumericPct(p, "overall_progress_pct");
                    double livePct = getNumericPct(p, "live_pct");

                    tvVideosPct.setText(formatPct(vPct));
                    tvMockPct.setText(formatPct(mPct));
                    tvAttendancePct.setText(formatPct(attPct));

                    int loginDays = p.optInt("login_days", -1);
                    bindLoginActivityCard(loginDays, attPct);

                    if (layoutLiveRow != null && tvLivePctLabel != null) {
                        if (livePct > 0.05d) {
                            layoutLiveRow.setVisibility(View.VISIBLE);
                            tvLivePctLabel.setText(String.format(Locale.US, "Live sessions %s", formatPct(livePct)));
                        } else {
                            layoutLiveRow.setVisibility(View.GONE);
                        }
                    }

                    boolean attReq = settings != null && settings.optInt("attendance_enabled", 0) == 1;
                    double minAtt = settings != null ? settings.optDouble("mandatory_attendance_pct", 75) : 75;
                    if (attReq) {
                        tvAttendanceHint.setText(String.format(Locale.US, "≥ %.1f%%", minAtt));
                        tvAttendanceHint.setVisibility(View.VISIBLE);
                    } else {
                        tvAttendanceHint.setVisibility(View.GONE);
                    }

                    boolean metAtt = p.optInt("meets_attendance", 0) == 1;
                    if (attReq) {
                        tvAttendanceOk.setText(metAtt ? "Met" : "Not met");
                        tvAttendanceOk.setTextColor(metAtt ? Color.parseColor("#2E7D32") : Color.parseColor("#C62828"));
                        if (ivAttendanceOkIcon != null) {
                            ivAttendanceOkIcon.setImageTintList(ColorStateList.valueOf(
                                    metAtt ? Color.parseColor("#2E7D32") : Color.parseColor("#C62828")));
                        }
                    } else {
                        tvAttendanceOk.setText("N/A");
                        tvAttendanceOk.setTextColor(Color.parseColor("#78909C"));
                        if (ivAttendanceOkIcon != null) {
                            ivAttendanceOkIcon.setImageTintList(ColorStateList.valueOf(Color.parseColor("#B0BEC5")));
                        }
                    }

                    tvOverallPct.setText(formatPct(ovPct));

                    boolean certIssued = json.optBoolean("certificate_issued", false);
                    boolean certReady = p.optInt("certificate_ready", 0) == 1;
                    boolean criteriaMet = json.optInt("certificate_criteria_met", 0) == 1
                            || certReady
                            || certIssued;

                    certificateDownloadUrl = json.optString("certificate_download_url", "").trim();
                    if (TextUtils.isEmpty(certificateDownloadUrl) && certIssued) {
                        certificateDownloadUrl = AppConsts.MAIN_URl + "uploads/certificate/certificate_"
                                + studentId + "_" + batchId + ".pdf";
                    }

                    if (certIssued) {
                        tvCertificate.setText("Issued");
                        tvCertificate.setTextColor(Color.parseColor("#1565C0"));
                    } else if (certReady) {
                        tvCertificate.setText("Eligible · Pending");
                        tvCertificate.setTextColor(Color.parseColor("#2E7D32"));
                    } else {
                        tvCertificate.setText("—");
                        tvCertificate.setTextColor(Color.parseColor("#757575"));
                    }

                    if (btnDownloadCertificate != null) {
                        btnDownloadCertificate.setEnabled(criteriaMet);
                        btnDownloadCertificate.setAlpha(criteriaMet ? 1f : 0.5f);
                    }

                    JSONArray leaderboard = json.optJSONArray("completion_leaderboard");
                    bindLeaderboard(leaderboard);
                    return true;
    }

    private void openCertificatePdf() {
        if (btnDownloadCertificate == null || !btnDownloadCertificate.isEnabled()) {
            return;
        }
        String url = certificateDownloadUrl;
        if (TextUtils.isEmpty(url)) {
            Toast.makeText(this, "Certificate PDF is not available yet.", Toast.LENGTH_SHORT).show();
            return;
        }
        try {
            Intent intent = new Intent(Intent.ACTION_VIEW);
            intent.setData(Uri.parse(url));
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
            startActivity(Intent.createChooser(intent, "Open certificate"));
        } catch (Exception e) {
            Toast.makeText(this, "Cannot open certificate.", Toast.LENGTH_SHORT).show();
        }
    }

    /**
     * Reads percentage fields whether JSON sends numbers or numeric strings.
     */
    private static double getNumericPct(JSONObject p, String key) {
        try {
            if (!p.has(key)) {
                return 0;
            }
            Object raw = p.get(key);
            if (raw instanceof Number) {
                return ((Number) raw).doubleValue();
            }
            if (raw instanceof String) {
                String s = ((String) raw).trim();
                if (!s.isEmpty()) {
                    return Double.parseDouble(s);
                }
            }
        } catch (Exception ignored) {
            return p.optDouble(key, 0);
        }
        return p.optDouble(key, 0);
    }

    private static String formatPct(double v) {
        return String.format(Locale.US, "%.1f%%", v);
    }

    private void bindLeaderboard(JSONArray leaderboard) {
        if (layoutLeaderboardList == null || cardLeaderboard == null) {
            return;
        }
        layoutLeaderboardList.removeAllViews();
        if (leaderboard == null || leaderboard.length() == 0) {
            cardLeaderboard.setVisibility(View.GONE);
            return;
        }
        cardLeaderboard.setVisibility(View.VISIBLE);
        LayoutInflater inflater = LayoutInflater.from(this);
        for (int i = 0; i < leaderboard.length(); i++) {
            JSONObject e = leaderboard.optJSONObject(i);
            if (e == null) {
                continue;
            }
            View row = inflater.inflate(R.layout.item_course_leaderboard_row, layoutLeaderboardList, false);
            TextView tvRank = row.findViewById(R.id.tvLbRank);
            TextView tvName = row.findViewById(R.id.tvLbName);
            TextView tvYou = row.findViewById(R.id.tvLbYou);
            TextView tvPct = row.findViewById(R.id.tvLbPct);
            int rank = e.optInt("rank", i + 1);
            tvRank.setText(String.format(Locale.US, "%d", rank));
            int badgeColor = rank == 1 ? Color.parseColor("#FFB300")
                    : (rank == 2 ? Color.parseColor("#90A4AE")
                    : (rank == 3 ? Color.parseColor("#A1887F") : Color.parseColor("#5C6BC0")));
            GradientDrawable circle = new GradientDrawable();
            circle.setShape(GradientDrawable.OVAL);
            circle.setColor(badgeColor);
            tvRank.setBackground(circle);

            tvName.setText(e.optString("name", ""));
            boolean you = e.optInt("is_you", 0) == 1;
            if (tvYou != null) {
                tvYou.setVisibility(you ? View.VISIBLE : View.GONE);
            }
            tvPct.setText(formatPct(getNumericPct(e, "overall_progress_pct")));
            int bg = you ? Color.parseColor("#143949AB") : Color.TRANSPARENT;
            row.setBackgroundColor(bg);
            layoutLeaderboardList.addView(row);
        }
    }

    /**
     * Builds (or rebuilds) a "Daily Login Activity" card and inserts it
     * immediately after cardMetrics in its parent ViewGroup.
     */
    private void bindLoginActivityCard(int loginDays, double attPct) {
        if (cardMetrics == null || !(cardMetrics.getParent() instanceof ViewGroup)) return;

        ViewGroup parent = (ViewGroup) cardMetrics.getParent();
        float dip = getResources().getDisplayMetrics().density;

        // Remove any previously added card to avoid duplicates on refresh
        View old = parent.findViewWithTag("login_activity_card");
        if (old != null) parent.removeView(old);

        // Only show if we have data
        if (loginDays < 0) return;

        // ── Card container ────────────────────────────────────────────────
        CardView card = new CardView(this);
        card.setTag("login_activity_card");
        card.setRadius(16 * dip);
        card.setCardElevation(3 * dip);
        card.setUseCompatPadding(true);
        int mx = (int)(12 * dip);
        LinearLayout.LayoutParams cardLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        cardLp.setMargins(mx, 0, mx, (int)(6 * dip));
        card.setLayoutParams(cardLp);

        LinearLayout inner = new LinearLayout(this);
        inner.setOrientation(LinearLayout.VERTICAL);
        int pad = (int)(18 * dip);
        inner.setPadding(pad, pad, pad, (int)(20 * dip));
        inner.setBackgroundColor(Color.WHITE);
        card.addView(inner);

        // ── Header row: icon + title ──────────────────────────────────────
        LinearLayout headerRow = new LinearLayout(this);
        headerRow.setOrientation(LinearLayout.HORIZONTAL);
        headerRow.setGravity(Gravity.CENTER_VERTICAL);
        LinearLayout.LayoutParams hrLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        hrLp.bottomMargin = (int)(14 * dip);
        headerRow.setLayoutParams(hrLp);

        // Icon pill background
        FrameLayout iconWrap = new FrameLayout(this);
        int iconSize = (int)(38 * dip);
        FrameLayout.LayoutParams iconFLp = new FrameLayout.LayoutParams(iconSize, iconSize);
        GradientDrawable iconBg = new GradientDrawable();
        iconBg.setShape(GradientDrawable.RECTANGLE);
        iconBg.setCornerRadius(10 * dip);
        iconBg.setColor(0xFF1565C0);
        iconWrap.setBackground(iconBg);

        TextView tvIcon = new TextView(this);
        tvIcon.setText("📅");
        tvIcon.setTextSize(TypedValue.COMPLEX_UNIT_SP, 18);
        tvIcon.setGravity(Gravity.CENTER);
        tvIcon.setLayoutParams(new FrameLayout.LayoutParams(
                FrameLayout.LayoutParams.MATCH_PARENT, FrameLayout.LayoutParams.MATCH_PARENT));
        iconWrap.addView(tvIcon);
        headerRow.addView(iconWrap, iconFLp);

        // Title + subtitle
        LinearLayout titleCol = new LinearLayout(this);
        titleCol.setOrientation(LinearLayout.VERTICAL);
        LinearLayout.LayoutParams tcLp = new LinearLayout.LayoutParams(0,
                ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
        tcLp.setMarginStart((int)(12 * dip));
        titleCol.setLayoutParams(tcLp);

        TextView tvCardTitle = new TextView(this);
        tvCardTitle.setText("Login Activity");
        tvCardTitle.setTextColor(Color.parseColor("#0F172A"));
        tvCardTitle.setTextSize(TypedValue.COMPLEX_UNIT_SP, 14);
        tvCardTitle.setTypeface(tvCardTitle.getTypeface(), Typeface.BOLD);
        titleCol.addView(tvCardTitle);

        TextView tvCardSub = new TextView(this);
        tvCardSub.setText("Daily app login tracking");
        tvCardSub.setTextColor(Color.parseColor("#94A3B8"));
        tvCardSub.setTextSize(TypedValue.COMPLEX_UNIT_SP, 11);
        titleCol.addView(tvCardSub);

        headerRow.addView(titleCol);
        inner.addView(headerRow);

        // ── Big count row ─────────────────────────────────────────────────
        LinearLayout countRow = new LinearLayout(this);
        countRow.setOrientation(LinearLayout.HORIZONTAL);
        countRow.setGravity(Gravity.CENTER_VERTICAL | Gravity.CENTER_HORIZONTAL);
        LinearLayout.LayoutParams crLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        crLp.bottomMargin = (int)(18 * dip);
        countRow.setLayoutParams(crLp);

        // Big number
        TextView tvCount = new TextView(this);
        tvCount.setText(String.valueOf(loginDays));
        tvCount.setTextColor(Color.parseColor("#1565C0"));
        tvCount.setTextSize(TypedValue.COMPLEX_UNIT_SP, 52);
        tvCount.setTypeface(tvCount.getTypeface(), Typeface.BOLD);
        tvCount.setGravity(Gravity.CENTER_VERTICAL);
        countRow.addView(tvCount);

        // Label next to number
        LinearLayout labelStack = new LinearLayout(this);
        labelStack.setOrientation(LinearLayout.VERTICAL);
        labelStack.setGravity(Gravity.CENTER_VERTICAL);
        LinearLayout.LayoutParams lsLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lsLp.setMarginStart((int)(10 * dip));
        labelStack.setLayoutParams(lsLp);

        TextView tvDayWord = new TextView(this);
        tvDayWord.setText(loginDays == 1 ? "Day" : "Days");
        tvDayWord.setTextColor(Color.parseColor("#1E293B"));
        tvDayWord.setTextSize(TypedValue.COMPLEX_UNIT_SP, 18);
        tvDayWord.setTypeface(tvDayWord.getTypeface(), Typeface.BOLD);
        labelStack.addView(tvDayWord);

        TextView tvLoggedIn = new TextView(this);
        tvLoggedIn.setText("Logged In");
        tvLoggedIn.setTextColor(Color.parseColor("#64748B"));
        tvLoggedIn.setTextSize(TypedValue.COMPLEX_UNIT_SP, 13);
        labelStack.addView(tvLoggedIn);

        countRow.addView(labelStack);
        inner.addView(countRow);

        // ── Dot grid (activity heatmap) ───────────────────────────────────
        // Show up to 35 dots in 7 columns; filled dots = loginDays (estimated daily)
        int totalDots = 35; // represents ~5 weeks
        // How many dots to fill: scale loginDays within range [0, totalDots]
        int filledDots = Math.min(loginDays, totalDots);

        LinearLayout.LayoutParams gridLabel = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        gridLabel.bottomMargin = (int)(8 * dip);

        TextView tvGridLabel = new TextView(this);
        tvGridLabel.setText("Activity (last 5 weeks)");
        tvGridLabel.setTextColor(Color.parseColor("#94A3B8"));
        tvGridLabel.setTextSize(TypedValue.COMPLEX_UNIT_SP, 11);
        tvGridLabel.setTypeface(tvGridLabel.getTypeface(), Typeface.BOLD);
        tvGridLabel.setAllCaps(true);
        tvGridLabel.setLetterSpacing(0.08f);
        tvGridLabel.setLayoutParams(gridLabel);
        inner.addView(tvGridLabel);

        // Grid wrapper
        LinearLayout grid = new LinearLayout(this);
        grid.setOrientation(LinearLayout.VERTICAL);
        LinearLayout.LayoutParams gLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        gLp.bottomMargin = (int)(18 * dip);
        grid.setLayoutParams(gLp);

        int dotSize   = (int)(18 * dip);
        int dotMargin = (int)(4 * dip);
        int dotsPerRow = 7;
        int dotIndex  = 0;

        for (int row = 0; row < 5; row++) {
            LinearLayout rowLayout = new LinearLayout(this);
            rowLayout.setOrientation(LinearLayout.HORIZONTAL);
            LinearLayout.LayoutParams rowLp = new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
            rowLp.bottomMargin = dotMargin;
            rowLayout.setLayoutParams(rowLp);

            for (int col = 0; col < dotsPerRow; col++) {
                boolean filled = (dotIndex < filledDots);
                dotIndex++;

                View dot = new View(this);
                LinearLayout.LayoutParams dotLp = new LinearLayout.LayoutParams(dotSize, dotSize);
                dotLp.rightMargin = dotMargin;

                GradientDrawable dotBg = new GradientDrawable();
                dotBg.setShape(GradientDrawable.RECTANGLE);
                dotBg.setCornerRadius(4 * dip);
                dotBg.setColor(filled ? 0xFF1565C0 : 0xFFE2E8F0);
                dot.setBackground(dotBg);
                dot.setLayoutParams(dotLp);
                rowLayout.addView(dot);
            }
            grid.addView(rowLayout);
        }
        inner.addView(grid);

        // ── Attendance % bar ──────────────────────────────────────────────
        // Label row
        LinearLayout barLabelRow = new LinearLayout(this);
        barLabelRow.setOrientation(LinearLayout.HORIZONTAL);
        LinearLayout.LayoutParams brlLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        brlLp.bottomMargin = (int)(6 * dip);
        barLabelRow.setLayoutParams(brlLp);

        TextView tvBarLabel = new TextView(this);
        tvBarLabel.setText("Attendance Rate");
        tvBarLabel.setTextColor(Color.parseColor("#475569"));
        tvBarLabel.setTextSize(TypedValue.COMPLEX_UNIT_SP, 12);
        tvBarLabel.setTypeface(tvBarLabel.getTypeface(), Typeface.BOLD);
        LinearLayout.LayoutParams blFill = new LinearLayout.LayoutParams(
                0, ViewGroup.LayoutParams.WRAP_CONTENT, 1f);
        tvBarLabel.setLayoutParams(blFill);
        barLabelRow.addView(tvBarLabel);

        int attColor = attPct >= 75 ? Color.parseColor("#2E7D32")
                : (attPct >= 50 ? Color.parseColor("#E65100") : Color.parseColor("#C62828"));
        TextView tvBarPct = new TextView(this);
        tvBarPct.setText(String.format(Locale.US, "%.1f%%", attPct));
        tvBarPct.setTextColor(attColor);
        tvBarPct.setTextSize(TypedValue.COMPLEX_UNIT_SP, 12);
        tvBarPct.setTypeface(tvBarPct.getTypeface(), Typeface.BOLD);
        barLabelRow.addView(tvBarPct);
        inner.addView(barLabelRow);

        // Bar track
        FrameLayout track = new FrameLayout(this);
        LinearLayout.LayoutParams trackLp = new LinearLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, (int)(10 * dip));
        GradientDrawable trackBg = new GradientDrawable();
        trackBg.setShape(GradientDrawable.RECTANGLE);
        trackBg.setCornerRadius(100 * dip);
        trackBg.setColor(Color.parseColor("#E2E8F0"));
        track.setBackground(trackBg);
        track.setLayoutParams(trackLp);

        View fillBar = new View(this);
        GradientDrawable fillBg = new GradientDrawable();
        fillBg.setShape(GradientDrawable.RECTANGLE);
        fillBg.setCornerRadius(100 * dip);
        fillBg.setColor(attColor);
        fillBar.setBackground(fillBg);
        FrameLayout.LayoutParams fbLp = new FrameLayout.LayoutParams(0,
                FrameLayout.LayoutParams.MATCH_PARENT);
        fillBar.setLayoutParams(fbLp);
        track.addView(fillBar);
        inner.addView(track, trackLp);

        // Animate fill width after layout
        final double finalAttPct = attPct;
        track.post(() -> {
            int w = track.getWidth();
            FrameLayout.LayoutParams lp2 = (FrameLayout.LayoutParams) fillBar.getLayoutParams();
            lp2.width = (int)(w * finalAttPct / 100.0);
            fillBar.setLayoutParams(lp2);
        });

        // ── Insert after cardMetrics ───────────────────────────────────────
        int metricsIndex = -1;
        for (int i = 0; i < parent.getChildCount(); i++) {
            if (parent.getChildAt(i) == cardMetrics) {
                metricsIndex = i;
                break;
            }
        }
        if (metricsIndex >= 0) {
            parent.addView(card, metricsIndex + 1);
        } else {
            parent.addView(card);
        }
    }

    private void showError(String msg) {
        tvError.setText(msg);
        tvError.setVisibility(View.VISIBLE);
    }
}
