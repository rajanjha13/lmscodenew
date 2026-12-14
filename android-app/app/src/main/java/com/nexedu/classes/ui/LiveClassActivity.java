package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Bundle;
import android.os.SystemClock;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.cardview.widget.CardView;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.jitsi.JitsiMeetingHelper;
import com.nexedu.classes.utils.DeviceFormFactor;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class LiveClassActivity extends AppCompatActivity {

    private static final String TAG = "LiveClassActivity";
    private static final int PERMISSION_REQUEST_CODE = 100;

    private ProgressBar progressBar;
    private LinearLayout layoutNoLiveClass, bottomNavigation, navHome;
    private LinearLayout layoutLiveClassCards;
    private ScrollView scrollLiveClassList;
    private TextView tvNoLiveClassMsg;
    private ImageView imgBack;

    private SharedPref sharedPref;
    private ModelLogin.Data studentData;
    private ApiService apiService;
    private JitsiMeetingHelper jitsiHelper;

    private String roomName = "";
    private String meetingPassword = "";
    private String displayName = "";
    private String studentId = "";
    private String token = "";
    private String batchId = "";
    private String batchName = "";
    private String jitsiServerUrl = null; // Default to helper's default if null

    private boolean hasLiveClassForBatch = false;
    private boolean isJoiningMeeting = false;
    private boolean isInJitsiMeeting = false;
    /** When > 0, meeting appeared to join (used to avoid sending users home on immediate Jitsi teardown). */
    private long jitsiConferenceJoinedAtElapsed;
    private final List<LiveClassItem> activeLiveClasses = new ArrayList<>();
    private LiveClassItem selectedLiveClass;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        DeviceFormFactor.applyDefaultOrientation(this);
        setContentView(R.layout.activity_live_class);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);
        jitsiHelper = JitsiMeetingHelper.getInstance();

        loadStudentData();
        loadBatchData();
        initializeViews();
        setupClickListeners();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                handleLiveBackPress();
            }
        });
        checkPermissions();
    }

    private void loadStudentData() {
        try {
            studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);
            if (studentData != null) {
                studentId = studentData.getStudentId() != null ? studentData.getStudentId() : "";
                displayName = studentData.getFullName() != null ? studentData.getFullName() : "Student";
            } else {
                displayName = "Student";
            }
            token = sharedPref.getStringValue(AppConsts.TOKEN, "");
        } catch (Exception e) {
            displayName = "Student";
        }
    }

    private void loadBatchData() {
        if (getIntent() != null && getIntent().hasExtra(AppConsts.BATCH_ID)) {
            batchId = cleanBatchId(getIntent().getStringExtra(AppConsts.BATCH_ID));
            batchName = getIntent().getStringExtra("batch_name") != null ? getIntent().getStringExtra("batch_name") : "";
        } else {
            batchId = cleanBatchId(sharedPref.getStringValue(AppConsts.BATCH_ID, ""));
            batchName = sharedPref.getStringValue("selected_batch_name", "");
        }
    }

    private String cleanBatchId(String rawBatchId) {
        if (TextUtils.isEmpty(rawBatchId)) return "";
        return rawBatchId.replace("\"", "").replace("[", "").replace("]", "").trim();
    }

    private void initializeViews() {
        progressBar = findViewById(R.id.progressBar);
        layoutNoLiveClass = findViewById(R.id.layoutNoLiveClass);
        layoutLiveClassCards = findViewById(R.id.layoutLiveClassCards);
        scrollLiveClassList = findViewById(R.id.scrollLiveClassList);

        // Safety check for childAt index
        if (layoutNoLiveClass.getChildCount() > 2) {
            tvNoLiveClassMsg = ((TextView) layoutNoLiveClass.getChildAt(2));
        }

        imgBack = findViewById(R.id.imgBack);
        navHome = findViewById(R.id.navHome);
        bottomNavigation = findViewById(R.id.bottomNavigation);
    }

    private void setupClickListeners() {
        if (imgBack != null) imgBack.setOnClickListener(v -> handleLiveBackPress());

        // Navigation listener
        View.OnClickListener homeListener = v -> navigateToHome();
        if (navHome != null) navHome.setOnClickListener(homeListener);

    }

    private void checkPermissions() {
        // Students never publish local video. Only microphone permission is
        // needed; remote teacher video still remains visible in Jitsi.
        String[] required = new String[]{android.Manifest.permission.RECORD_AUDIO};
        List<String> need = new ArrayList<>();
        for (String p : required) {
            if (ContextCompat.checkSelfPermission(this, p) != PackageManager.PERMISSION_GRANTED) {
                need.add(p);
            }
        }
        if (need.isEmpty()) {
            checkActiveLiveClass();
        } else {
            ActivityCompat.requestPermissions(
                    this,
                    need.toArray(new String[0]),
                    PERMISSION_REQUEST_CODE
            );
        }
    }

    @Override
    public void onRequestPermissionsResult(int code, @NonNull String[] perms, @NonNull int[] results) {
        super.onRequestPermissionsResult(code, perms, results);
        if (code == PERMISSION_REQUEST_CODE) {
            if (hasJoinPermissions() && !TextUtils.isEmpty(roomName)) {
                // Continue the pending join immediately after microphone access
                // is granted instead of requiring a second tap.
                joinJitsiMeeting();
            } else {
                if (!hasJoinPermissions()) {
                    showToast("Microphone permission is needed to join live class.");
                }
                // Permission is not required merely to view available classes.
                checkActiveLiveClass();
            }
        }
    }

    private void checkActiveLiveClass() {
        if (TextUtils.isEmpty(studentId)) {
            showNoLiveClass("Please login again.");
            return;
        }

        showProgress();

        apiService.getLiveClassData(studentId, token).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (response.isSuccessful() && response.body() != null) {
                    try {
                        String jsonStr = response.body().string();
                        Log.d(TAG, "Live Class Response: " + jsonStr);
                        JSONObject json = new JSONObject(jsonStr);

                        String status = json.optString("status", "false");
                        if ("true".equalsIgnoreCase(status) || "1".equals(status)) {
                            if (parseLiveClassList(json)) {
                                return;
                            }
                        }
                        showNoLiveClass("No live class active right now.");
                    } catch (Exception e) {
                        Log.e(TAG, "Parse error", e);
                        showNoLiveClass("Error parsing class data.");
                    }
                } else {
                    showNoLiveClass("No active class found.");
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                showNoLiveClass("Network error. Please check internet.");
            }
        });
    }

    private boolean parseLiveClassList(JSONObject json) {
        try {
            activeLiveClasses.clear();

            JSONArray dataArray = json.optJSONArray("data");
            if (dataArray != null) {
                for (int i = 0; i < dataArray.length(); i++) {
                    JSONObject classObj = dataArray.optJSONObject(i);
                    LiveClassItem item = buildLiveClassItem(classObj);
                    if (item != null) {
                        activeLiveClasses.add(item);
                    }
                }
            } else {
                JSONObject liveClass = json.optJSONObject("liveClass");
                if (liveClass == null) {
                    liveClass = json.optJSONObject("data");
                }
                LiveClassItem item = buildLiveClassItem(liveClass);
                if (item != null) {
                    activeLiveClasses.add(item);
                }
            }

            if (!activeLiveClasses.isEmpty()) {
                renderLiveClassCards();
                return true;
            }
        } catch (Exception e) {
            Log.e(TAG, "Data parse error", e);
        }
        return false;
    }

    private void renderLiveClassCards() {
        hideProgress();

        if (activeLiveClasses.isEmpty()) {
            showNoLiveClass("No live class active right now.");
            return;
        }

        hasLiveClassForBatch = true;

        if (layoutNoLiveClass != null) layoutNoLiveClass.setVisibility(View.GONE);
        if (scrollLiveClassList != null) scrollLiveClassList.setVisibility(View.VISIBLE);

        if (layoutLiveClassCards == null) return;
        layoutLiveClassCards.removeAllViews();

        TextView summaryHeader = new TextView(this);
        summaryHeader.setText(activeLiveClasses.size() == 1
                ? "1 Live Class Running Across Your Batches"
                : activeLiveClasses.size() + " Live Classes Running Across Your Batches");
        summaryHeader.setTextSize(13);
        summaryHeader.setTextColor(ContextCompat.getColor(this, R.color.text_secondary));
        summaryHeader.setTypeface(summaryHeader.getTypeface(), android.graphics.Typeface.BOLD);
        LinearLayout.LayoutParams summaryParams = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        summaryParams.bottomMargin = dp(12);
        summaryHeader.setLayoutParams(summaryParams);
        layoutLiveClassCards.addView(summaryHeader);

        int accentColor = ContextCompat.getColor(this, R.color.text_accent);
        for (LiveClassItem item : activeLiveClasses) {
            CardView card = buildLiveClassCard(item, accentColor);

            card.setOnClickListener(v -> {
                selectLiveClass(item);
                joinJitsiMeeting();
            });

            layoutLiveClassCards.addView(card);
        }
    }

    private LiveClassItem buildLiveClassItem(JSONObject liveClass) {
        if (liveClass == null) return null;

        LiveClassItem item = new LiveClassItem();
        item.typeClass = 2;

        String meetingNumber = getJsonString(liveClass, "meetingNumber", "meeting_number", "room_name", "roomName", "jitsi_room");
        if (TextUtils.isEmpty(meetingNumber)) return null;

        item.roomName = meetingNumber;
        item.password = getJsonString(liveClass, "password", "meeting_password");
        item.teacher = defaultIfEmpty(getJsonString(liveClass, "name", "teacher_name", "instructor"), "Teacher");
        item.subject = defaultIfEmpty(getJsonString(liveClass, "subjectName", "subject_name", "subject", "title"), "Live Class");
        item.chapter = defaultIfEmpty(getJsonString(liveClass, "chapterName", "chapter_name", "chapter"), "Join Session");
        item.batchId = getJsonString(liveClass, "batch_id", "batchId");
        item.batchName = defaultIfEmpty(getJsonString(liveClass, "batchName", "batch_name"), TextUtils.isEmpty(item.batchId) ? "Batch" : "Batch " + item.batchId);
        item.liveHistoryId = getJsonString(liveClass, "id", "live_history_id", "live_class_history_id");
        item.liveProvider = defaultIfEmpty(getJsonString(liveClass, "liveProvider", "live_provider"), "jitsi");
        item.studentsCameraAllowed = liveClass.optInt("students_camera_allowed", 0) == 1
                || "1".equals(liveClass.optString("students_camera_allowed", ""));
        return item;
    }

    private void selectLiveClass(LiveClassItem item) {
        if (item == null) return;

        selectedLiveClass = item;
        roomName = item.roomName;
        meetingPassword = item.password;
        if (!TextUtils.isEmpty(item.batchId)) {
            batchId = item.batchId;
        }
        if (!TextUtils.isEmpty(item.batchName)) {
            batchName = item.batchName;
        }

        hasLiveClassForBatch = true;
    }

    private String defaultIfEmpty(String value, String fallback) {
        return TextUtils.isEmpty(value) ? fallback : value;
    }

    private String getJsonString(JSONObject json, String... keys) {
        if (json == null) return "";
        for (String key : keys) {
            String value = json.optString(key, "");
            if (!TextUtils.isEmpty(value) && !value.equalsIgnoreCase("null")) return value;
        }
        return "";
    }

    private void joinJitsiMeeting() {
        if (selectedLiveClass != null && "livekit".equalsIgnoreCase(selectedLiveClass.liveProvider)) {
            joinLiveKitMeeting();
            return;
        }
        if (TextUtils.isEmpty(roomName)) return;
        if (!hasJoinPermissions()) {
            ActivityCompat.requestPermissions(
                    this,
                    new String[]{android.Manifest.permission.RECORD_AUDIO},
                    PERMISSION_REQUEST_CODE
            );
            showToast("Please allow microphone permission to join class.");
            return;
        }

        isJoiningMeeting = true;
        jitsiConferenceJoinedAtElapsed = 0L;
        showProgress();
        try {
            // Init Jitsi SDK
            jitsiHelper.init(this, jitsiServerUrl);

            String liveHistoryId = selectedLiveClass != null ? selectedLiveClass.liveHistoryId : "";
            jitsiHelper.joinMeeting(
                    this,
                    roomName,
                    displayName,
                    meetingPassword,
                    jitsiServerUrl,
                    false,
                    false,
                    liveHistoryId,
                    batchId,
                    new JitsiMeetingHelper.JitsiMeetingCallback() {
                        @Override
                        public void onMeetingJoined() {
                            runOnUiThread(() -> {
                                hideProgress();
                                isJoiningMeeting = false;
                                isInJitsiMeeting = true;
                                jitsiConferenceJoinedAtElapsed = SystemClock.elapsedRealtime();
                                if (bottomNavigation != null) bottomNavigation.setVisibility(View.GONE);
                            });
                        }

                        @Override
                        public void onMeetingEnded() {
                            runOnUiThread(() -> {
                                isJoiningMeeting = false;
                                isInJitsiMeeting = false;
                                long joinedAt = jitsiConferenceJoinedAtElapsed;
                                jitsiConferenceJoinedAtElapsed = 0L;
                                long dt = joinedAt > 0 ? (SystemClock.elapsedRealtime() - joinedAt) : Long.MAX_VALUE;
                                if (bottomNavigation != null) bottomNavigation.setVisibility(View.VISIBLE);
                                hideProgress();
                                if (joinedAt > 0 && dt < 20_000L) {
                                    showToast("Could not stay in the meeting. Please try again.");
                                } else {
                                    showToast("Meeting ended.");
                                }
                                // Do not force HomeActivity; let user rejoin from live class list.
                                checkActiveLiveClass();
                            });
                        }

                        @Override
                        public void onMeetingError(String error) {
                            runOnUiThread(() -> {
                                hideProgress();
                                isJoiningMeeting = false;
                                showToast("Meeting Error: " + error);
                            });
                        }
                    }
            );
        } catch (Throwable t) {
            Log.e(TAG, "Join failed", t);
            hideProgress();
            isJoiningMeeting = false;
            showToast("Unable to start live class on this device.");
        }
    }

    private boolean hasJoinPermissions() {
        return ContextCompat.checkSelfPermission(this, android.Manifest.permission.RECORD_AUDIO)
                == PackageManager.PERMISSION_GRANTED;
    }

    private void showNoLiveClass(String message) {
        hideProgress();
        activeLiveClasses.clear();
        selectedLiveClass = null;
        hasLiveClassForBatch = false;
        if (layoutNoLiveClass != null) layoutNoLiveClass.setVisibility(View.VISIBLE);
        if (scrollLiveClassList != null) scrollLiveClassList.setVisibility(View.GONE);
        if (layoutLiveClassCards != null) layoutLiveClassCards.removeAllViews();
        if (tvNoLiveClassMsg != null) tvNoLiveClassMsg.setText(message);
    }

        private CardView buildLiveClassCard(LiveClassItem item, int themeColor) {
        int cardBg = ContextCompat.getColor(this, R.color.bg_card);
        int textPrimary = ContextCompat.getColor(this, R.color.text_primary);
        int textSecondary = ContextCompat.getColor(this, R.color.text_secondary);
        int iconTint = ContextCompat.getColor(this, R.color.icon_tint_primary);
        int dividerColor = ContextCompat.getColor(this, R.color.border_subtle);

        CardView card = new CardView(this);
        LinearLayout.LayoutParams cardParams = new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        );
        cardParams.bottomMargin = dp(14);
        card.setLayoutParams(cardParams);
        card.setRadius(dp(14));
        card.setCardElevation(dp(4));
        card.setCardBackgroundColor(cardBg);
        card.setUseCompatPadding(true);

        LinearLayout body = new LinearLayout(this);
        body.setOrientation(LinearLayout.VERTICAL);
        body.setPadding(dp(16), dp(16), dp(16), dp(16));

        // Top row: Batch pill + LIVE badge
        LinearLayout topRow = new LinearLayout(this);
        topRow.setOrientation(LinearLayout.HORIZONTAL);
        topRow.setGravity(android.view.Gravity.CENTER_VERTICAL);
        LinearLayout.LayoutParams topRowParams = new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        );
        topRowParams.bottomMargin = dp(10);
        topRow.setLayoutParams(topRowParams);

        TextView batchBadge = new TextView(this);
        batchBadge.setText(item.batchName);
        batchBadge.setTextSize(12);
        batchBadge.setTextColor(0xFFFFFFFF);
        batchBadge.setTypeface(batchBadge.getTypeface(), android.graphics.Typeface.BOLD);
        batchBadge.setPadding(dp(10), dp(4), dp(10), dp(4));
        android.graphics.drawable.GradientDrawable batchBg = new android.graphics.drawable.GradientDrawable();
        batchBg.setColor(0xFF1E3A8A);
        batchBg.setCornerRadius(dp(20));
        batchBadge.setBackground(batchBg);
        batchBadge.setMaxLines(1);
        batchBadge.setEllipsize(TextUtils.TruncateAt.END);
        LinearLayout.LayoutParams badgeParams = new LinearLayout.LayoutParams(
            0,
            LinearLayout.LayoutParams.WRAP_CONTENT,
            1f
        );
        badgeParams.rightMargin = dp(8);
        batchBadge.setLayoutParams(badgeParams);

        TextView livePill = new TextView(this);
        livePill.setText("● LIVE");
        livePill.setTextSize(11);
        livePill.setTextColor(0xFFFFFFFF);
        livePill.setTypeface(livePill.getTypeface(), android.graphics.Typeface.BOLD);
        livePill.setPadding(dp(10), dp(4), dp(10), dp(4));
        android.graphics.drawable.GradientDrawable liveBg = new android.graphics.drawable.GradientDrawable();
        liveBg.setColor(0xFFDC2626);
        liveBg.setCornerRadius(dp(20));
        livePill.setBackground(liveBg);

        topRow.addView(batchBadge);
        topRow.addView(livePill);
        body.addView(topRow);

        TextView heading = new TextView(this);
        heading.setText(item.subject);
        heading.setTextSize(17);
        heading.setTextColor(textPrimary);
        heading.setTypeface(heading.getTypeface(), android.graphics.Typeface.BOLD);
        LinearLayout.LayoutParams headingParams = new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        );
        headingParams.bottomMargin = dp(10);
        heading.setLayoutParams(headingParams);

        body.addView(heading);
        body.addView(buildInfoRow(R.drawable.user, iconTint, "Teacher: " + item.teacher, textSecondary, true));
        body.addView(buildInfoRow(R.drawable.library, iconTint, "Chapter: " + item.chapter, textSecondary, false));

        View divider = new View(this);
        LinearLayout.LayoutParams dividerParams = new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            dp(1)
        );
        dividerParams.topMargin = dp(12);
        dividerParams.bottomMargin = dp(12);
        divider.setLayoutParams(dividerParams);
        divider.setBackgroundColor(dividerColor);
        body.addView(divider);

        TextView cta = new TextView(this);
        cta.setText("JOIN LIVE CLASS →");
        cta.setTextSize(14);
        cta.setTextColor(0xFFFFFFFF);
        cta.setGravity(android.view.Gravity.CENTER);
        cta.setTypeface(cta.getTypeface(), android.graphics.Typeface.BOLD);
        cta.setPadding(dp(14), dp(10), dp(14), dp(10));
        android.graphics.drawable.GradientDrawable ctaBg = new android.graphics.drawable.GradientDrawable();
        ctaBg.setColor(0xFFDC2626);
        ctaBg.setCornerRadius(dp(10));
        cta.setBackground(ctaBg);
        cta.setLayoutParams(new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        ));
        body.addView(cta);

        card.addView(body);
        return card;
        }

        private LinearLayout buildInfoRow(int iconRes, int tintColor, String value, int textColor, boolean addBottomMargin) {
        LinearLayout row = new LinearLayout(this);
        row.setOrientation(LinearLayout.HORIZONTAL);
        row.setGravity(android.view.Gravity.CENTER_VERTICAL);
        LinearLayout.LayoutParams rowParams = new LinearLayout.LayoutParams(
            LinearLayout.LayoutParams.MATCH_PARENT,
            LinearLayout.LayoutParams.WRAP_CONTENT
        );
        if (addBottomMargin) {
            rowParams.bottomMargin = dp(6);
        }
        row.setLayoutParams(rowParams);

        ImageView icon = new ImageView(this);
        LinearLayout.LayoutParams iconParams = new LinearLayout.LayoutParams(dp(18), dp(18));
        iconParams.rightMargin = dp(10);
        icon.setLayoutParams(iconParams);
        icon.setImageResource(iconRes);
        icon.setColorFilter(tintColor);

        TextView text = new TextView(this);
        text.setLayoutParams(new LinearLayout.LayoutParams(
            0,
            LinearLayout.LayoutParams.WRAP_CONTENT,
            1f
        ));
        text.setText(value);
        text.setTextSize(14);
        text.setTextColor(textColor);

        row.addView(icon);
        row.addView(text);
        return row;
        }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }

    private void showProgress() { if (progressBar != null) progressBar.setVisibility(View.VISIBLE); }
    private void hideProgress() { if (progressBar != null) progressBar.setVisibility(View.GONE); }
    private void showToast(String msg) { Toast.makeText(this, msg, Toast.LENGTH_SHORT).show(); }

    private void navigateToHome() {
        // Clean up meeting if active
        if (jitsiHelper != null && jitsiHelper.isInMeeting()) {
            jitsiHelper.leaveMeeting(false);
        }

        Intent intent = new Intent(this, HomeActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        startActivity(intent);
        finish();
    }

    private void handleLiveBackPress() {
        if (isInJitsiMeeting) {
            new AlertDialog.Builder(this)
                    .setTitle(R.string.jitsi_leave_class_title)
                    .setMessage(R.string.jitsi_leave_class_message)
                    .setPositiveButton(R.string.jitsi_leave_confirm, (d, w) -> navigateToHome())
                    .setNegativeButton(R.string.jitsi_stay_in_class, null)
                    .show();
        } else {
            finish();
        }
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        if (jitsiHelper != null) jitsiHelper.cleanup();
    }

    private void joinLiveKitMeeting() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            showToast("Unable to verify batch for live class.");
            return;
        }
        isJoiningMeeting = true;
        showProgress();
        apiService.getLiveKitJoinToken(studentId, batchId, token).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                isJoiningMeeting = false;
                hideProgress();
                if (response.isSuccessful() && response.body() != null) {
                    try {
                        JSONObject json = new JSONObject(response.body().string());
                        String st = json.optString("status", "false");
                        if ("true".equalsIgnoreCase(st) || "1".equals(st)) {
                            String wsUrl = json.optString("wsUrl", "");
                            String lkToken = json.optString("token", "");
                            String studentName = json.optString("studentName", displayName);
                            String title = selectedLiveClass != null
                                    ? selectedLiveClass.subject + " · " + selectedLiveClass.batchName
                                    : batchName;
                            if (!TextUtils.isEmpty(wsUrl) && !TextUtils.isEmpty(lkToken)) {
                                startActivity(LiveKitClassroomActivity.createIntent(
                                        LiveClassActivity.this, wsUrl, lkToken, title, studentName, batchId));
                                return;
                            }
                        }
                        showToast(json.optString("msg", "Could not join LiveKit class."));
                    } catch (Exception e) {
                        Log.e(TAG, "LiveKit join parse error", e);
                        showToast("Could not open live classroom.");
                    }
                } else {
                    showToast("Live classroom service unavailable.");
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                isJoiningMeeting = false;
                hideProgress();
                showToast("Network error while joining live class.");
            }
        });
    }

    private static class LiveClassItem {
        /** Jitsi or LiveKit live class */
        int typeClass = 2;
        String liveProvider = "jitsi";
        String roomName;
        String password;
        String teacher;
        String subject;
        String chapter;
        String batchId;
        String batchName;
        /** Active live_class_history row id from API (when present). */
        String liveHistoryId;
        boolean studentsCameraAllowed;
    }
}
