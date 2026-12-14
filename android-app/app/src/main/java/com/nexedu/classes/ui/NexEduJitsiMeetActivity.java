package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Context;
import android.content.Intent;
import android.content.res.Configuration;
import android.graphics.drawable.GradientDrawable;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.os.SystemClock;
import android.text.TextUtils;
import android.util.Log;
import android.view.Gravity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.FrameLayout;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.app.AlertDialog;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;
import androidx.localbroadcastmanager.content.LocalBroadcastManager;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.OfflineVideoManager;
import com.rajat.pdfviewer.PdfRendererView;

import org.jitsi.meet.sdk.BroadcastIntentHelper;
import org.jitsi.meet.sdk.JitsiMeetActivity;
import org.jitsi.meet.sdk.JitsiMeetConferenceOptions;
import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.File;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * NexEDU entry for Jitsi: the device back key asks for confirmation, then hangs up like the
 * in-meeting leave control. When the user is host, leaving the app (Home) ends the call instead
 * of picture-in-picture.
 * <p>
 * Students poll the LMS for an active Jitsi session for their batch; when the teacher ends
 * the class (live_class_history closed), we hang up so students do not remain as sole moderator.
 * <p>
 * On phones in portrait, Jitsi’s native toolbox keeps {@code hangup} last and it is often clipped;
 * we add a small Leave chip above the system navigation area once the conference has joined.
 */
public class NexEduJitsiMeetActivity extends JitsiMeetActivity {

    private static final String TAG = "NexEduJitsiMeet";

    /** Ignore poll “inactive” right after join (API/race); avoids instant hang-up → redirect home. */
    private static final long STUDENT_POLL_GRACE_MS = 22_000L;
    /** Require several consecutive inactive responses after grace (handles flaky network / transient DB lag). */
    private static final int STUDENT_POLL_CONSECUTIVE_INACTIVE_TO_LEAVE = 4;

    private long studentPollGraceAnchorElapsed;
    private int studentPollConsecutiveInactive;

    public static final String EXTRA_IS_HOST = "nexedu.is_host";
    public static final String EXTRA_LIVE_HISTORY_ID = "nexedu.live_history_id";
    public static final String EXTRA_BATCH_ID = "nexedu.batch_id";

    private static final String ACTION_JITSI_MEET_CONFERENCE = "org.jitsi.meet.CONFERENCE";
    private static final String JITSI_MEET_CONFERENCE_OPTIONS = "JitsiMeetConferenceOptions";

    private boolean nexeduLeaveConfirmed;
    private volatile boolean nexeduConferenceJoined;
    private String nexeduBatchId;

    private final Handler studentPollHandler = new Handler(Looper.getMainLooper());
    private volatile boolean studentPollRunning;
    private ApiService apiService;

    // ── Split-Screen Study Materials (Books / Notes / HW PDF) ──
    private LinearLayout liveSplitWorkspace;
    private FrameLayout jitsiContainer;
    private LinearLayout liveSplitPdfPane;
    private TextView btnLiveSplitPdf;
    private TextView tabLiveSplitBooks, tabLiveSplitNotes, tabLiveSplitHomework, btnCloseLiveSplitPdf;
    private Spinner spinnerLiveSplitPdf;
    private PdfRendererView liveSplitPdfRendererView;
    private ProgressBar liveSplitPdfProgress;
    private TextView tvLiveSplitPdfEmpty;
    private TextView tvLiveSplitPdfWatermark;

    private boolean isLiveSplitPdfOpen = false;
    private boolean liveSplitMaterialsLoaded = false;
    private String activeLiveSplitKind = "books";
    private String studentId = "";
    private final List<LiveSplitPdfItem> splitBooks = new ArrayList<>();
    private final List<LiveSplitPdfItem> splitNotes = new ArrayList<>();
    private final List<LiveSplitPdfItem> splitHomeworks = new ArrayList<>();
    private final List<LiveSplitPdfItem> displayedSplitItems = new ArrayList<>();
    private final ExecutorService splitPdfExecutor = Executors.newSingleThreadExecutor();

    private static class LiveSplitPdfItem {
        final String title;
        String url;
        final String materialType;
        final String itemId;
        String streamAuth;
        boolean encrypted;
        String decKey;
        String decIv;

        LiveSplitPdfItem(String title, String url, String materialType, String itemId, String streamAuth, boolean encrypted, String decKey, String decIv) {
            this.title = title;
            this.url = url;
            this.materialType = materialType != null ? materialType : "";
            this.itemId = itemId != null ? itemId : "";
            this.streamAuth = streamAuth != null ? streamAuth : "";
            this.encrypted = encrypted;
            this.decKey = decKey != null ? decKey : "";
            this.decIv = decIv != null ? decIv : "";
        }

        @NonNull
        @Override
        public String toString() {
            return title;
        }
    }

    private final Runnable studentPollRunnable = new Runnable() {
        @Override
        public void run() {
            if (isFinishing() || !studentPollRunning || nexeduIsHost()) {
                return;
            }
            String bid = nexeduBatchId;
            if (bid == null || bid.isEmpty()) {
                return;
            }
            if (apiService == null) {
                apiService = RetrofitClient.getClient().create(ApiService.class);
            }
            apiService.checkActiveLiveClassJetsi(bid).enqueue(new Callback<ResponseBody>() {
                @Override
                public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                    if (!studentPollRunning || isFinishing()) {
                        return;
                    }
                    try {
                        if (response.isSuccessful() && response.body() != null) {
                            String jsonStr = response.body().string();
                            JSONObject json = new JSONObject(jsonStr);
                            String status = json.optString("status", "false");
                            boolean active = "true".equalsIgnoreCase(status);
                            if (active) {
                                studentPollConsecutiveInactive = 0;
                            } else {
                                long elapsed = SystemClock.elapsedRealtime() - studentPollGraceAnchorElapsed;
                                if (elapsed < STUDENT_POLL_GRACE_MS) {
                                    studentPollConsecutiveInactive = 0;
                                } else {
                                    studentPollConsecutiveInactive++;
                                    if (studentPollConsecutiveInactive >= STUDENT_POLL_CONSECUTIVE_INACTIVE_TO_LEAVE) {
                                        endStudentMeetingBecauseClassClosed();
                                        return;
                                    }
                                }
                            }
                        }
                    } catch (Exception e) {
                        Log.w(TAG, "checkActiveLiveClassJetsi parse", e);
                    }
                    scheduleNextStudentPoll();
                }

                @Override
                public void onFailure(Call<ResponseBody> call, Throwable t) {
                    if (studentPollRunning && !isFinishing()) {
                        scheduleNextStudentPoll();
                    }
                }
            });
        }
    };

    public static void launch(Context context, JitsiMeetConferenceOptions options,
                              boolean isHost, @Nullable String liveHistoryId, @Nullable String batchId) {
        Intent intent = new Intent(context, NexEduJitsiMeetActivity.class);
        intent.setAction(ACTION_JITSI_MEET_CONFERENCE);
        intent.putExtra(JITSI_MEET_CONFERENCE_OPTIONS, options);
        intent.putExtra(EXTRA_IS_HOST, isHost);
        if (liveHistoryId != null && !liveHistoryId.isEmpty()) {
            intent.putExtra(EXTRA_LIVE_HISTORY_ID, liveHistoryId);
        }
        if (batchId != null && !batchId.isEmpty()) {
            intent.putExtra(EXTRA_BATCH_ID, batchId);
        }
        if (!(context instanceof android.app.Activity)) {
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        }
        context.startActivity(intent);
    }

    private boolean nexeduIsHost() {
        Intent intent = getIntent();
        return intent != null && intent.getBooleanExtra(EXTRA_IS_HOST, false);
    }

    private void scheduleNextStudentPoll() {
        studentPollHandler.removeCallbacks(studentPollRunnable);
        if (studentPollRunning && !isFinishing()) {
            studentPollHandler.postDelayed(studentPollRunnable, 3000);
        }
    }

    private void startStudentActiveClassPolling() {
        if (nexeduIsHost() || nexeduBatchId == null || nexeduBatchId.isEmpty()) {
            return;
        }
        studentPollGraceAnchorElapsed = SystemClock.elapsedRealtime();
        studentPollConsecutiveInactive = 0;
        studentPollRunning = true;
        studentPollHandler.removeCallbacks(studentPollRunnable);
        studentPollHandler.post(studentPollRunnable);
    }

    private void stopStudentActiveClassPolling() {
        studentPollRunning = false;
        studentPollHandler.removeCallbacks(studentPollRunnable);
    }

    private void endStudentMeetingBecauseClassClosed() {
        stopStudentActiveClassPolling();
        runOnUiThread(() -> {
            Toast.makeText(NexEduJitsiMeetActivity.this, R.string.jitsi_class_ended_by_teacher, Toast.LENGTH_LONG).show();
            LocalBroadcastManager.getInstance(NexEduJitsiMeetActivity.this)
                    .sendBroadcast(BroadcastIntentHelper.buildHangUpIntent());
        });
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        WindowCompat.enableEdgeToEdge(getWindow());
        nexeduLeaveConfirmed = false;
        Intent intent = getIntent();
        nexeduBatchId = intent != null ? intent.getStringExtra(EXTRA_BATCH_ID) : null;
        try {
            ModelLogin.Data sd = SharedPref.getInstance(this).getUser(AppConsts.STUDENT_DATA);
            if (sd != null && sd.getStudentId() != null) {
                studentId = sd.getStudentId();
            }
            if (TextUtils.isEmpty(nexeduBatchId)) {
                String fallbackBatch = SharedPref.getInstance(this).getStringValue(AppConsts.BATCH_ID, "");
                if (!TextUtils.isEmpty(fallbackBatch)) {
                    nexeduBatchId = fallbackBatch.replace("\"", "").replace("[", "").replace("]", "").trim();
                }
            }
        } catch (Exception ignored) {}
        setupLiveSplitPdfWorkspace();
        applyImmersiveMeetingUi();
    }

    @Override
    public void onDestroy() {
        stopStudentActiveClassPolling();
        try { splitPdfExecutor.shutdownNow(); } catch (Exception ignored) {}
        super.onDestroy();
    }

    @Override
    protected void onConferenceJoined(HashMap extraData) {
        super.onConferenceJoined(extraData);
        nexeduConferenceJoined = true;
        if (!nexeduIsHost()) {
            startStudentActiveClassPolling();
        }
    }

    @Override
    protected void onConferenceTerminated(HashMap extraData) {
        stopStudentActiveClassPolling();
        nexeduConferenceJoined = false;
        super.onConferenceTerminated(extraData);
    }

    @Override
    public void onConfigurationChanged(@NonNull Configuration newConfig) {
        super.onConfigurationChanged(newConfig);
        applyLiveSplitWorkspaceLayout(newConfig.orientation == Configuration.ORIENTATION_LANDSCAPE);
        applyImmersiveMeetingUi();
    }

    private void showLeaveMeetingConfirmation() {
        if (nexeduLeaveConfirmed) {
            return;
        }
        new AlertDialog.Builder(this)
                .setTitle(R.string.jitsi_leave_class_title)
                .setMessage(R.string.jitsi_leave_class_message)
                .setPositiveButton(R.string.jitsi_leave_confirm, (dialog, which) -> {
                    nexeduLeaveConfirmed = true;
                    LocalBroadcastManager.getInstance(NexEduJitsiMeetActivity.this)
                            .sendBroadcast(BroadcastIntentHelper.buildHangUpIntent());
                    leave();
                })
                .setNegativeButton(R.string.jitsi_stay_in_class, null)
                .show();
    }

    @SuppressLint("GestureBackNavigation")
    @Override
    public void onBackPressed() {
        if (isLiveSplitPdfOpen) {
            toggleLiveSplitPdfMode();
            return;
        }
        if (nexeduLeaveConfirmed) {
            super.onBackPressed();
            return;
        }
        showLeaveMeetingConfirmation();
    }

    @Override
    protected void onUserLeaveHint() {
        if (nexeduIsHost()) {
            LocalBroadcastManager.getInstance(this)
                    .sendBroadcast(BroadcastIntentHelper.buildHangUpIntent());
            return;
        }
        super.onUserLeaveHint();
    }

    @Override
    protected void onReadyToClose() {
        nexeduLeaveConfirmed = true;
        super.onReadyToClose();
    }

    @Override
    public void onWindowFocusChanged(boolean hasFocus) {
        super.onWindowFocusChanged(hasFocus);
        if (hasFocus) {
            applyImmersiveMeetingUi();
        }
    }

    private void applyImmersiveMeetingUi() {
        WindowInsetsControllerCompat controller =
                WindowCompat.getInsetsController(getWindow(), getWindow().getDecorView());
        controller.hide(WindowInsetsCompat.Type.systemBars());
        controller.setSystemBarsBehavior(
                WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
    }

    // ── SPLIT-SCREEN PDF / NOTES / BOOKS / HW OVERLAY FOR LIVE CLASS ──────────
    private void setupLiveSplitPdfWorkspace() {
        if (nexeduIsHost()) {
            return;
        }
        try {
            ViewGroup contentRoot = findViewById(android.R.id.content);
            if (contentRoot == null || contentRoot.getChildCount() == 0) {
                return;
            }
            View originalJitsiRoot = contentRoot.getChildAt(0);
            contentRoot.removeView(originalJitsiRoot);

            liveSplitWorkspace = new LinearLayout(this);
            liveSplitWorkspace.setOrientation(LinearLayout.VERTICAL);
            liveSplitWorkspace.setLayoutParams(new FrameLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT,
                    ViewGroup.LayoutParams.MATCH_PARENT
            ));

            jitsiContainer = new FrameLayout(this);
            jitsiContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f
            ));
            jitsiContainer.addView(originalJitsiRoot, new FrameLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT,
                    ViewGroup.LayoutParams.MATCH_PARENT
            ));

            // Floating compact "PDF / Notes" pill in top-right of live class
            btnLiveSplitPdf = new TextView(this);
            btnLiveSplitPdf.setText("PDF / Notes");
            btnLiveSplitPdf.setTextColor(0xFFFFFFFF);
            btnLiveSplitPdf.setTextSize(12f);
            btnLiveSplitPdf.setTypeface(btnLiveSplitPdf.getTypeface(), android.graphics.Typeface.BOLD);
            int padH = dp(12);
            int padV = dp(7);
            btnLiveSplitPdf.setPadding(padH, padV, padH, padV);
            GradientDrawable pillBg = new GradientDrawable();
            pillBg.setColor(0xE62563EB);
            pillBg.setCornerRadius(dp(18));
            pillBg.setStroke(dp(1), 0x66FFFFFF);
            btnLiveSplitPdf.setBackground(pillBg);
            btnLiveSplitPdf.setElevation(dp(8));
            FrameLayout.LayoutParams btnParams = new FrameLayout.LayoutParams(
                    ViewGroup.LayoutParams.WRAP_CONTENT,
                    ViewGroup.LayoutParams.WRAP_CONTENT,
                    Gravity.TOP | Gravity.END
            );
            btnParams.topMargin = dp(14);
            btnParams.rightMargin = dp(12);
            btnLiveSplitPdf.setLayoutParams(btnParams);
            btnLiveSplitPdf.setOnClickListener(v -> toggleLiveSplitPdfMode());
            jitsiContainer.addView(btnLiveSplitPdf);

            liveSplitPdfPane = (LinearLayout) LayoutInflater.from(this)
                    .inflate(R.layout.layout_live_split_pdf_pane, liveSplitWorkspace, false);

            liveSplitWorkspace.addView(jitsiContainer);
            liveSplitWorkspace.addView(liveSplitPdfPane);
            contentRoot.addView(liveSplitWorkspace);

            tabLiveSplitBooks = liveSplitPdfPane.findViewById(R.id.tabLiveSplitBooks);
            tabLiveSplitNotes = liveSplitPdfPane.findViewById(R.id.tabLiveSplitNotes);
            tabLiveSplitHomework = liveSplitPdfPane.findViewById(R.id.tabLiveSplitHomework);
            btnCloseLiveSplitPdf = liveSplitPdfPane.findViewById(R.id.btnCloseLiveSplitPdf);
            spinnerLiveSplitPdf = liveSplitPdfPane.findViewById(R.id.spinnerLiveSplitPdf);
            liveSplitPdfRendererView = liveSplitPdfPane.findViewById(R.id.liveSplitPdfRendererView);
            liveSplitPdfProgress = liveSplitPdfPane.findViewById(R.id.liveSplitPdfProgress);
            tvLiveSplitPdfEmpty = liveSplitPdfPane.findViewById(R.id.tvLiveSplitPdfEmpty);
            tvLiveSplitPdfWatermark = liveSplitPdfPane.findViewById(R.id.tvLiveSplitPdfWatermark);

            if (tvLiveSplitPdfWatermark != null) {
                SharedPref sp = SharedPref.getInstance(this);
                ModelLogin.Data sd = sp.getUser(AppConsts.STUDENT_DATA);
                String phone = (sd != null && !TextUtils.isEmpty(sd.getMobile())) ? sd.getMobile() : "Student";
                tvLiveSplitPdfWatermark.setText(phone);
            }

            if (tabLiveSplitBooks != null) tabLiveSplitBooks.setOnClickListener(v -> switchLiveSplitKind("books"));
            if (tabLiveSplitNotes != null) tabLiveSplitNotes.setOnClickListener(v -> switchLiveSplitKind("notes"));
            if (tabLiveSplitHomework != null) tabLiveSplitHomework.setOnClickListener(v -> switchLiveSplitKind("homeworks"));
            if (btnCloseLiveSplitPdf != null) btnCloseLiveSplitPdf.setOnClickListener(v -> {
                if (isLiveSplitPdfOpen) toggleLiveSplitPdfMode();
            });

            if (spinnerLiveSplitPdf != null) {
                spinnerLiveSplitPdf.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
                    @Override
                    public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                        if (position >= 0 && position < displayedSplitItems.size()) {
                            loadLiveSplitPdfItem(displayedSplitItems.get(position));
                        }
                    }

                    @Override
                    public void onNothingSelected(AdapterView<?> parent) {}
                });
            }
        } catch (Exception e) {
            Log.e(TAG, "Failed to attach live split PDF workspace", e);
        }
    }

    private void toggleLiveSplitPdfMode() {
        isLiveSplitPdfOpen = !isLiveSplitPdfOpen;
        if (btnLiveSplitPdf != null) {
            btnLiveSplitPdf.setText(isLiveSplitPdfOpen ? "Close PDF" : "PDF / Notes");
        }
        boolean isLandscape = getResources().getConfiguration().orientation == Configuration.ORIENTATION_LANDSCAPE;
        applyLiveSplitWorkspaceLayout(isLandscape);

        if (isLiveSplitPdfOpen && !liveSplitMaterialsLoaded) {
            fetchLiveSplitStudyMaterials();
        }
    }

    private void applyLiveSplitWorkspaceLayout(boolean isLandscape) {
        if (liveSplitWorkspace == null || jitsiContainer == null || liveSplitPdfPane == null) return;
        if (!isLiveSplitPdfOpen) {
            liveSplitWorkspace.setOrientation(LinearLayout.VERTICAL);
            jitsiContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));
            liveSplitPdfPane.setVisibility(View.GONE);
            return;
        }
        liveSplitPdfPane.setVisibility(View.VISIBLE);
        if (isLandscape) {
            liveSplitWorkspace.setOrientation(LinearLayout.HORIZONTAL);
            jitsiContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    0, ViewGroup.LayoutParams.MATCH_PARENT, 0.55f));
            liveSplitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(
                    0, ViewGroup.LayoutParams.MATCH_PARENT, 0.45f));
        } else {
            liveSplitWorkspace.setOrientation(LinearLayout.VERTICAL);
            jitsiContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT, 0, 0.42f));
            liveSplitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(
                    ViewGroup.LayoutParams.MATCH_PARENT, 0, 0.58f));
        }
    }

    private void switchLiveSplitKind(String kind) {
        activeLiveSplitKind = kind;
        int activeBg = 0xFF2563EB;
        int idleBg = 0xFF334155;
        if (tabLiveSplitBooks != null) tabLiveSplitBooks.setBackgroundColor("books".equals(kind) ? activeBg : idleBg);
        if (tabLiveSplitNotes != null) tabLiveSplitNotes.setBackgroundColor("notes".equals(kind) ? activeBg : idleBg);
        if (tabLiveSplitHomework != null) tabLiveSplitHomework.setBackgroundColor("homeworks".equals(kind) ? activeBg : idleBg);
        updateLiveSplitSpinner();
    }

    private void updateLiveSplitSpinner() {
        displayedSplitItems.clear();
        if ("books".equals(activeLiveSplitKind)) displayedSplitItems.addAll(splitBooks);
        else if ("notes".equals(activeLiveSplitKind)) displayedSplitItems.addAll(splitNotes);
        else displayedSplitItems.addAll(splitHomeworks);

        if (spinnerLiveSplitPdf == null) return;
        ArrayAdapter<LiveSplitPdfItem> adapter = new ArrayAdapter<>(
                this, R.layout.spinner_split_pdf_item, displayedSplitItems);
        adapter.setDropDownViewResource(R.layout.spinner_split_pdf_dropdown);
        spinnerLiveSplitPdf.setAdapter(adapter);

        if (displayedSplitItems.isEmpty()) {
            if (tvLiveSplitPdfEmpty != null) {
                tvLiveSplitPdfEmpty.setText("No PDFs available in this tab for your batch.");
                tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
            }
            if (liveSplitPdfRendererView != null) liveSplitPdfRendererView.setVisibility(View.GONE);
        } else {
            if (tvLiveSplitPdfEmpty != null) tvLiveSplitPdfEmpty.setVisibility(View.GONE);
        }
    }

    private void fetchLiveSplitStudyMaterials() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(nexeduBatchId)) {
            if (tvLiveSplitPdfEmpty != null) {
                tvLiveSplitPdfEmpty.setText("Student batch info unavailable.");
                tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
            }
            return;
        }
        if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.VISIBLE);
        splitPdfExecutor.execute(() -> {
            try {
                String authToken = SharedPref.getInstance(this).getStringValue(AppConsts.TOKEN, "");
                String q = "student_id=" + URLEncoder.encode(studentId, "UTF-8")
                        + "&batch_id=" + URLEncoder.encode(nexeduBatchId, "UTF-8")
                        + "&token=" + URLEncoder.encode(authToken, "UTF-8");
                String bnpJson = httpGetString(AppConsts.BASE_URL + "Home/list_book_notes_paper?" + q);
                String hwJson = httpGetString(AppConsts.BASE_URL + "Home/homework_list?" + q);

                List<LiveSplitPdfItem> booksTmp = new ArrayList<>();
                List<LiveSplitPdfItem> notesTmp = new ArrayList<>();
                List<LiveSplitPdfItem> hwTmp = new ArrayList<>();

                if (!TextUtils.isEmpty(bnpJson)) {
                    JSONObject obj = new JSONObject(bnpJson);
                    parseLivePdfArray(obj.optJSONArray("bookPdf"), booksTmp, "book");
                    parseLivePdfArray(obj.optJSONArray("notesPdf"), notesTmp, "notes");
                }
                if (!TextUtils.isEmpty(hwJson)) {
                    JSONObject obj = new JSONObject(hwJson);
                    JSONArray hws = obj.optJSONArray("homeworks");
                    if (hws != null) {
                        for (int i = 0; i < hws.length(); i++) {
                            JSONObject h = hws.optJSONObject(i);
                            if (h == null) continue;
                            String streamUrl = h.optString("streamUrl", "");
                            String attUrl = !TextUtils.isEmpty(streamUrl) ? streamUrl : h.optString("attachmentUrl", "");
                            String ext = h.optString("attachmentType", "");
                            String mime = h.optString("mimeType", "");
                            if (!TextUtils.isEmpty(attUrl) && ("pdf".equalsIgnoreCase(ext) || mime.toLowerCase(Locale.US).contains("pdf") || attUrl.toLowerCase(Locale.US).contains("homework/file/"))) {
                                String t = h.optString("title", "Homework");
                                JSONObject hdrs = h.optJSONObject("streamHeaders");
                                String auth = hdrs != null ? hdrs.optString("Authorization", "") : "";
                                hwTmp.add(new LiveSplitPdfItem(
                                        t,
                                        attUrl,
                                        "homework",
                                        h.optString("id", ""),
                                        auth,
                                        h.optBoolean("encrypted", false),
                                        h.optString("decKey", ""),
                                        h.optString("decIv", "")
                                ));
                            }
                        }
                    }
                }

                runOnUiThread(() -> {
                    splitBooks.clear();
                    splitBooks.addAll(booksTmp);
                    splitNotes.clear();
                    splitNotes.addAll(notesTmp);
                    splitHomeworks.clear();
                    splitHomeworks.addAll(hwTmp);
                    liveSplitMaterialsLoaded = true;
                    if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                    switchLiveSplitKind(activeLiveSplitKind);
                });
            } catch (Exception e) {
                Log.e(TAG, "Error loading live split study materials", e);
                runOnUiThread(() -> {
                    if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                    if (tvLiveSplitPdfEmpty != null) {
                        tvLiveSplitPdfEmpty.setText("Unable to load study PDFs.");
                        tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
                    }
                });
            }
        });
    }

    private void parseLivePdfArray(JSONArray arr, List<LiveSplitPdfItem> dest, String materialType) {
        if (arr == null) return;
        for (int i = 0; i < arr.length(); i++) {
            JSONObject o = arr.optJSONObject(i);
            if (o == null) continue;
            String streamUrl = o.optString("streamUrl", "");
            String base = o.optString("url", "");
            String fname = o.optString("fileName", "");
            String title = o.optString("title", "PDF");
            String finalUrl;
            if (!TextUtils.isEmpty(streamUrl)) {
                finalUrl = streamUrl;
            } else if (!TextUtils.isEmpty(base) && (base.contains("gdrive_material/") || base.contains("/stream/"))) {
                finalUrl = base;
            } else if (!TextUtils.isEmpty(base) && !TextUtils.isEmpty(fname)) {
                finalUrl = (base.endsWith("/") ? base : (base + "/")) + fname;
            } else {
                finalUrl = base;
            }
            if (!TextUtils.isEmpty(finalUrl)) {
                JSONObject hdrs = o.optJSONObject("streamHeaders");
                String auth = hdrs != null ? hdrs.optString("Authorization", "") : "";
                dest.add(new LiveSplitPdfItem(
                        title,
                        finalUrl,
                        materialType,
                        o.optString("id", ""),
                        auth,
                        o.optBoolean("encrypted", false),
                        o.optString("decKey", ""),
                        o.optString("decIv", "")
                ));
            }
        }
    }

    private void loadLiveSplitPdfItem(LiveSplitPdfItem item) {
        if (item == null || TextUtils.isEmpty(item.url)) return;
        if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.VISIBLE);
        if (tvLiveSplitPdfEmpty != null) tvLiveSplitPdfEmpty.setVisibility(View.GONE);
        final String pdfKey = (!TextUtils.isEmpty(item.materialType) && !TextUtils.isEmpty(item.itemId))
                ? ("pdf_" + item.materialType + "_" + item.itemId)
                : ("pdf_" + Math.abs(item.url.hashCode()));

        if (OfflineVideoManager.isOfflinePlayAllowed(this, pdfKey, nexeduBatchId)) {
            splitPdfExecutor.execute(() -> {
                File dec = OfflineVideoManager.decryptPdfToCache(this, pdfKey);
                runOnUiThread(() -> {
                    if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                    if (dec != null && dec.exists() && liveSplitPdfRendererView != null) {
                        liveSplitPdfRendererView.setVisibility(View.VISIBLE);
                        liveSplitPdfRendererView.initWithFile(dec);
                    } else if (tvLiveSplitPdfEmpty != null) {
                        tvLiveSplitPdfEmpty.setText("Failed to decrypt offline PDF.");
                        tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
                    }
                });
            });
            return;
        }

        downloadLiveSplitPdfWithRetry(item, pdfKey, true);
    }

    private void downloadLiveSplitPdfWithRetry(LiveSplitPdfItem item, String pdfKey, boolean allowRetry) {
        java.util.Map<String, String> hdrs = !TextUtils.isEmpty(item.streamAuth)
                ? Collections.singletonMap("Authorization", item.streamAuth)
                : null;
        OfflineVideoManager.downloadVideo(
                this,
                pdfKey,
                item.title,
                nexeduBatchId,
                "",
                "",
                activeLiveSplitKind,
                item.url,
                "pdf",
                hdrs,
                item.encrypted,
                item.decKey,
                item.decIv,
                new OfflineVideoManager.DownloadListener() {
                    @Override
                    public void onProgress(String id, int percent) {}

                    @Override
                    public void onCompleted(String id) {
                        splitPdfExecutor.execute(() -> {
                            File dec = OfflineVideoManager.decryptPdfToCache(NexEduJitsiMeetActivity.this, pdfKey);
                            runOnUiThread(() -> {
                                if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                                if (dec != null && dec.exists() && liveSplitPdfRendererView != null) {
                                    liveSplitPdfRendererView.setVisibility(View.VISIBLE);
                                    liveSplitPdfRendererView.initWithFile(dec);
                                } else if (tvLiveSplitPdfEmpty != null) {
                                    tvLiveSplitPdfEmpty.setText("Failed to open PDF.");
                                    tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
                                }
                            });
                        });
                    }

                    @Override
                    public void onError(String id, String message) {
                        if (allowRetry && !TextUtils.isEmpty(item.materialType) && !TextUtils.isEmpty(item.itemId)) {
                            splitPdfExecutor.execute(() -> {
                                JSONObject fresh = OfflineVideoManager.fetchMaterialAccessSync(NexEduJitsiMeetActivity.this, nexeduBatchId, item.materialType, item.itemId);
                                if (fresh != null) {
                                    String fu = fresh.optString("streamUrl", "");
                                    if (!TextUtils.isEmpty(fu)) item.url = fu;
                                    JSONObject fh = fresh.optJSONObject("streamHeaders");
                                    if (fh != null) item.streamAuth = fh.optString("Authorization", item.streamAuth);
                                    item.encrypted = fresh.optBoolean("encrypted", item.encrypted);
                                    item.decKey = fresh.optString("decKey", item.decKey);
                                    item.decIv = fresh.optString("decIv", item.decIv);
                                    downloadLiveSplitPdfWithRetry(item, pdfKey, false);
                                    return;
                                }
                                runOnUiThread(() -> {
                                    if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                                    if (tvLiveSplitPdfEmpty != null) {
                                        tvLiveSplitPdfEmpty.setText("Failed to open PDF: " + message);
                                        tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
                                    }
                                });
                            });
                            return;
                        }
                        runOnUiThread(() -> {
                            if (liveSplitPdfProgress != null) liveSplitPdfProgress.setVisibility(View.GONE);
                            if (tvLiveSplitPdfEmpty != null) {
                                tvLiveSplitPdfEmpty.setText("Failed to open PDF: " + message);
                                tvLiveSplitPdfEmpty.setVisibility(View.VISIBLE);
                            }
                        });
                    }
                }
        );
    }

    private String httpGetString(String urlStr) throws Exception {
        URL u = new URL(urlStr);
        HttpURLConnection conn = (HttpURLConnection) u.openConnection();
        conn.setConnectTimeout(15000);
        conn.setReadTimeout(20000);
        try (BufferedReader br = new BufferedReader(new InputStreamReader(conn.getInputStream()))) {
            StringBuilder sb = new StringBuilder();
            String line;
            while ((line = br.readLine()) != null) sb.append(line);
            return sb.toString();
        } finally {
            conn.disconnect();
        }
    }

    private int dp(int value) {
        return Math.round(value * getResources().getDisplayMetrics().density);
    }
}
