package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.graphics.Color;
import android.graphics.drawable.GradientDrawable;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ImageButton;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.cardview.widget.CardView;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import androidx.viewpager2.widget.ViewPager2;

import com.bumptech.glide.Glide;
import com.google.android.material.bottomsheet.BottomSheetBehavior;
import com.google.android.material.bottomsheet.BottomSheetDialog;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.BannerSliderAdapter;
import com.nexedu.classes.model.BannerModel;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.AppSyncManager;
import com.nexedu.classes.utils.LogoutHelper;
import com.nexedu.classes.utils.OneSignalManager;
import com.nexedu.classes.utils.ThemeManager;
import com.google.gson.Gson;
import com.google.gson.reflect.TypeToken;

import org.json.JSONArray;
import org.json.JSONObject;

import java.lang.reflect.Type;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class HomeActivity extends AppCompatActivity {

    private static final String TAG = "HomeActivity";

    private TextView tvUserName, tvLiveClassName, tvLiveClassStatus, tvNotifBadge;
    private ImageView imgLogo, imgNotification;
    private ImageButton btnThemeToggle;
    private androidx.cardview.widget.CardView fabAskDoubt;
    private LinearLayout layoutOngoingClass;
    private LinearLayout batchSelector;
    private TextView tvSelectedBatch;

    // Banner Slider Variables
    private CardView bannerCard;
    private ViewPager2 bannerViewPager;
    private LinearLayout dotsIndicator;
    private BannerSliderAdapter bannerAdapter;
    private List<BannerModel> bannerList;
    private Handler sliderHandler;
    private Runnable sliderRunnable;
    private int currentPage = 0;

    // Social Media Cards
    private CardView cardYoutube, cardInstagram, cardWhatsapp, cardTelegram;
    private CardView cardHelpSupport;
    private CardView cardCourseProgress;
    private CardView cardHomework;
    private ProgressBar progressCourseOverall;
    private TextView tvCourseProgressPercent;

    private SharedPref sharedPref;
    private ModelLogin.Data studentData;

    private ApiService apiService;
    private String batchId = "";
    private String batchName = "";
    private String courseName = "";
    private String studentId = "";

    private boolean isActivityDestroyed = false;
    private boolean hasActiveLiveClass = false;
    private int activeLiveClassCount = 0;

    private ActivityResultLauncher<String[]> doubtFilePickerLauncher;
    private DoubtChatbotDialog.AttachmentPickCallback pendingDoubtAttachCallback;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        doubtFilePickerLauncher = registerForActivityResult(
                new ActivityResultContracts.OpenDocument(),
                uri -> {
                    if (uri != null && pendingDoubtAttachCallback != null) {
                        pendingDoubtAttachCallback.onFilePicked(uri);
                    }
                });
        setContentView(R.layout.activity_home);

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        boolean isRegistered = sharedPref.getBooleanValue(AppConsts.IS_REGISTER, false);
        if (!isRegistered) {
            navigateToLogin();
            return;
        }

        if (!loadStudentData()) {
            navigateToLogin();
            return;
        }

        if (!loadBatchData()) {
            showNoBatchError();
            return;
        }

        initializeViews();
        loadUserData();
        
        // Request Android 13+ notification permission right on HomeActivity and sync FCM token
        requestNotificationPermissionIfNeeded();
        if (!TextUtils.isEmpty(studentId)) {
            OneSignalManager.setUserInfo(studentId, batchId, studentData != null ? studentData.getAdminId() : "");
        }
        Log.d(TAG, "Checking notification setup status...");
        OneSignalManager.getSubscriptionStatus((hasPermission, subscriptionId, isPushEnabled) -> {
            Log.d(TAG, "Notification Setup Status: Permission=" + hasPermission + ", Subscribed=" + (subscriptionId != null) + ", PushEnabled=" + isPushEnabled);
        });
        
        renderCachedHomeData();
        if (!AppSyncManager.isBannersFresh(this)) {
            loadBannerImages();
        }
        if (!AppSyncManager.isCourseProgressFresh(this, studentId, batchId)) {
            loadCourseProgress();
        }
        setupClickListeners();
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (isTaskRoot()) {
                    finishAffinity();
                } else {
                    finish();
                }
            }
        });
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        isActivityDestroyed = true;
        if (sliderHandler != null && sliderRunnable != null) {
            sliderHandler.removeCallbacks(sliderRunnable);
        }
    }

    @Override
    protected void onPause() {
        super.onPause();
        if (sliderHandler != null && sliderRunnable != null) {
            sliderHandler.removeCallbacks(sliderRunnable);
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (TextUtils.isEmpty(batchName)) {
            loadBatchData();
            updateBatchSelector();
        }

        // Resume slider if banners already loaded
        if (bannerList != null && bannerList.size() > 1) {
            startAutoSlide();
        }

        // Coalesced, jittered background sync + once-per-day attendance check
        syncHomeStateInBackground(false);
        AppSyncManager.pingDailyAttendanceIfNeeded(this, studentId, batchId);
        refreshNotificationBadge();
    }

    private void renderCachedHomeData() {
        List<BannerModel> cachedBanners = AppSyncManager.getCachedBanners(this);
        if (cachedBanners != null && !cachedBanners.isEmpty()) {
            bannerList = cachedBanners;
            setupBannerSlider();
        }

        JSONArray cachedLive = AppSyncManager.getCachedLiveClasses(this, studentId);
        if (cachedLive != null) {
            applyLiveClassArray(cachedLive);
        }

        JSONObject cachedProgress = AppSyncManager.getCachedCourseProgress(this, studentId, batchId);
        if (cachedProgress != null) {
            applyCourseProgressJson(cachedProgress);
        }
    }

    private void syncHomeStateInBackground(boolean force) {
        if (TextUtils.isEmpty(studentId)) return;
        AppSyncManager.syncInBackground(this, studentId, batchId, "", force, !force, new AppSyncManager.SyncCallback() {
            @Override
            public void onSyncResult(AppSyncManager.SyncResult result) {
                if (!AppSyncManager.isActivityAlive(HomeActivity.this) || result == null) return;

                String latestBatchId = sharedPref.getStringValue(AppConsts.BATCH_ID, batchId);
                String latestBatchName = sharedPref.getStringValue("selected_batch_name", batchName);
                boolean batchChanged = !TextUtils.equals(batchId, latestBatchId)
                        || !TextUtils.equals(batchName, latestBatchName);

                if (batchChanged) {
                    batchId = latestBatchId;
                    batchName = latestBatchName;
                    courseName = sharedPref.getStringValue("selected_course_name", courseName);
                    updateBatchSelector();
                    loadCourseProgress();
                }

                if (result.activeLiveClasses != null) {
                    applyLiveClassArray(result.activeLiveClasses);
                }

                if (result.bannersChanged) {
                    loadBannerImages();
                }
            }

            @Override
            public void onForceLogout(String message) {
                if (!AppSyncManager.isActivityAlive(HomeActivity.this)) return;
                Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                LogoutHelper.logout(HomeActivity.this, studentId);
            }
        });
    }

    private boolean loadStudentData() {
        try {
            studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);

            if (studentData == null || studentData.getStudentId() == null) {
                Toast.makeText(this, "Please login again", Toast.LENGTH_SHORT).show();
                return false;
            }

            studentId = studentData.getStudentId();
            return true;

        } catch (Exception e) {
            Toast.makeText(this, "Error loading user data", Toast.LENGTH_SHORT).show();
            return false;
        }
    }

    private boolean loadBatchData() {
        // Always read from SharedPreferences first (persisted batch selection)
        String savedBatchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        String savedBatchName = sharedPref.getStringValue("selected_batch_name", "");
        String savedCourseName = sharedPref.getStringValue("selected_course_name", "");

        // Check if we have data from intent (e.g., coming from login or batch selection)
        if (getIntent() != null) {
            String intentBatchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            String intentBatchName = getIntent().getStringExtra("batch_name");
            String intentCourseName = getIntent().getStringExtra("course_name");

            // Use intent data if available, otherwise use saved data
            if (!TextUtils.isEmpty(intentBatchId)) {
                batchId = cleanBatchId(intentBatchId);
            } else {
                batchId = cleanBatchId(savedBatchId);
            }

            if (!TextUtils.isEmpty(intentBatchName)) {
                batchName = intentBatchName;
            } else {
                batchName = savedBatchName;
            }

            if (!TextUtils.isEmpty(intentCourseName)) {
                courseName = intentCourseName;
            } else {
                courseName = savedCourseName;
            }
        } else {
            // No intent, use saved data
            batchId = cleanBatchId(savedBatchId);
            batchName = savedBatchName;
            courseName = savedCourseName;
        }

        // Save current values to SharedPreferences
        if (!TextUtils.isEmpty(batchId)) {
            sharedPref.setStringValue(AppConsts.BATCH_ID, batchId);
        }
        if (!TextUtils.isEmpty(batchName)) {
            sharedPref.setStringValue("selected_batch_name", batchName);
        }
        if (!TextUtils.isEmpty(courseName)) {
            sharedPref.setStringValue("selected_course_name", courseName);
        }

        return !TextUtils.isEmpty(batchId);
    }

    private String cleanBatchId(String rawBatchId) {
        if (TextUtils.isEmpty(rawBatchId)) {
            return "";
        }

        String trimmed = rawBatchId.trim();

        if (trimmed.startsWith("[") && trimmed.endsWith("]")) {
            try {
                JSONArray jsonArray = new JSONArray(trimmed);
                if (jsonArray.length() > 0) {
                    String firstId = jsonArray.optString(0, "").trim();
                    if (!firstId.isEmpty() && !firstId.equalsIgnoreCase("null")) {
                        return firstId;
                    }
                }
            } catch (Exception e) {
                String cleaned = trimmed.replace("[", "").replace("]", "").replace("\"", "");
                String[] parts = cleaned.split(",");
                if (parts.length > 0) {
                    String firstId = parts[0].trim();
                    if (!firstId.isEmpty() && !firstId.equalsIgnoreCase("null")) {
                        return firstId;
                    }
                }
            }
        }

        String cleaned = trimmed.replace("\"", "");
        if (cleaned.contains(",")) {
            cleaned = cleaned.split(",")[0].trim();
        }
        if (cleaned.isEmpty() || cleaned.equals("0") || cleaned.equalsIgnoreCase("null")) {
            return "";
        }
        return cleaned;
    }

    private void initializeViews() {
        tvUserName = findViewById(R.id.tvUserName);
        tvLiveClassName = findViewById(R.id.tvLiveClassName);
        tvLiveClassStatus = findViewById(R.id.tvLiveClassStatus);
        imgLogo = findViewById(R.id.imgLogo);
        imgNotification = findViewById(R.id.imgNotification);
        tvNotifBadge = findViewById(R.id.tvNotifBadge);
        btnThemeToggle = findViewById(R.id.btnThemeToggle);
        updateThemeToggleIconUi();
        fabAskDoubt = findViewById(R.id.fabAskDoubt);
        batchSelector = findViewById(R.id.batchSelector);
        tvSelectedBatch = findViewById(R.id.tvSelectedBatch);

        // Banner Slider Views
        bannerCard = findViewById(R.id.bannerCard);
        bannerViewPager = findViewById(R.id.bannerViewPager);
        dotsIndicator = findViewById(R.id.dotsIndicator);
        bannerList = new ArrayList<>();

        // Keep the banner viewport at exactly 16:9 on phones, tablets and
        // resizable windows. Images use FIT_CENTER, so no edge is cropped.
        if (bannerCard != null) {
            bannerCard.addOnLayoutChangeListener((view, left, top, right, bottom,
                                                  oldLeft, oldTop, oldRight, oldBottom) -> {
                int availableWidth = right - left;
                if (availableWidth <= 0) {
                    return;
                }
                int targetHeight = Math.round(availableWidth * 9f / 16f);
                ViewGroup.LayoutParams params = view.getLayoutParams();
                if (params.height != targetHeight) {
                    params.height = targetHeight;
                    view.setLayoutParams(params);
                }
            });
        }
        
        // Optimize ViewPager2 for smoother scrolling
        if (bannerViewPager != null) {
            bannerViewPager.setOffscreenPageLimit(1);
            View pagerChild = bannerViewPager.getChildAt(0);
            if (pagerChild != null) {
                pagerChild.setOverScrollMode(View.OVER_SCROLL_NEVER);
            }
        }

        layoutOngoingClass = findViewById(R.id.layoutOngoingClass);

        // Social Media Cards
        cardYoutube = findViewById(R.id.cardYoutube);
        cardInstagram = findViewById(R.id.cardInstagram);
        cardWhatsapp = findViewById(R.id.cardWhatsapp);
        cardTelegram = findViewById(R.id.cardTelegram);
        cardHelpSupport = findViewById(R.id.cardHelpSupport);
        cardCourseProgress = findViewById(R.id.cardCourseProgress);
        cardHomework = findViewById(R.id.cardHomework);
        progressCourseOverall = findViewById(R.id.progressCourseOverall);
        tvCourseProgressPercent = findViewById(R.id.tvCourseProgressPercent);
        if (cardCourseProgress != null) {
            cardCourseProgress.setOnClickListener(v -> launchCourseProgressScreen());
        }

        if (getSupportActionBar() != null && !TextUtils.isEmpty(batchName)) {
            getSupportActionBar().setTitle(batchName);
            if (!TextUtils.isEmpty(courseName)) {
                getSupportActionBar().setSubtitle(courseName);
            }
        }

        // Update batch selector
        updateBatchSelector();
    }

    private void updateBatchSelector() {
        if (tvSelectedBatch != null) {
            if (!TextUtils.isEmpty(batchName)) {
                tvSelectedBatch.setText(batchName);
                Log.d("HomeActivity", "Batch selector updated with: " + batchName);
            } else {
                tvSelectedBatch.setText("Select Batch");
                Log.d("HomeActivity", "Batch name empty, showing default text");
            }
        } else {
            Log.e("HomeActivity", "tvSelectedBatch is null!");
        }
    }

    private void loadUserData() {
        try {
            if (studentData != null) {
                String fullName = studentData.getFullName();

                if (!TextUtils.isEmpty(fullName)) {
                    String displayName = fullName.contains(" ") ?
                            fullName.split(" ")[0] : fullName;
                    if (tvUserName != null) {
                        tvUserName.setText("Hi, " + displayName);
                    }
                } else {
                    if (tvUserName != null) {
                        tvUserName.setText("Hi, Student");
                    }
                }
            } else {
                if (tvUserName != null) {
                    tvUserName.setText("Hi, Student");
                }
            }
        } catch (Exception e) {
            if (tvUserName != null) {
                tvUserName.setText("Hi, User");
            }
        }
    }

    private void launchCourseProgressScreen() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            Toast.makeText(this, "Select a batch first", Toast.LENGTH_SHORT).show();
            return;
        }
        Intent intent = new Intent(this, CourseProgressActivity.class);
        intent.putExtra(AppConsts.STUDENT_ID, studentId);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        intent.putExtra("batch_name", batchName);
        startActivity(intent);
    }

    private void loadCourseProgress() {
        if (cardCourseProgress == null || progressCourseOverall == null
                || tvCourseProgressPercent == null) {
            return;
        }
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            cardCourseProgress.setVisibility(View.GONE);
            return;
        }
        cardCourseProgress.setVisibility(View.VISIBLE);
        applyHomeProgressUi(0, "…", true);
        String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        apiService.getCourseProgress(studentId, batchId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                if (!AppSyncManager.isActivityAlive(HomeActivity.this)) return;
                JSONObject json = AppSyncManager.safeParseJson(response);
                if (json == null) {
                    if (AppSyncManager.getCachedCourseProgress(HomeActivity.this, studentId, batchId) == null) {
                        applyHomeProgressUi(0, "—", false);
                    }
                    return;
                }
                AppSyncManager.putCachedCourseProgress(HomeActivity.this, studentId, batchId, json);
                applyCourseProgressJson(json);
            }

            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                if (!AppSyncManager.isActivityAlive(HomeActivity.this)) return;
                if (AppSyncManager.getCachedCourseProgress(HomeActivity.this, studentId, batchId) == null) {
                    applyHomeProgressUi(0, "—", false);
                }
            }
        });
    }

    private void applyCourseProgressJson(JSONObject json) {
        if (json == null || cardCourseProgress == null) return;
        cardCourseProgress.setVisibility(View.VISIBLE);
        boolean ok = AppSyncManager.isStatusTrue(json);
        if (!ok || !json.optBoolean("tracking_enabled", false)) {
            applyHomeProgressUi(0, "—", false);
            return;
        }
        JSONObject p = json.optJSONObject("progress");
        if (p == null) {
            applyHomeProgressUi(0, "—", false);
            return;
        }
        double ovPct = getProgressNumeric(p, "overall_progress_pct");
        int pct = (int) Math.round(Math.min(100, Math.max(0, ovPct)));
        String pctLabel = String.format(Locale.US, "%d%%", pct);
        applyHomeProgressUi(pct, pctLabel, true);
    }

    /** Updates the compact home progress row: 0–100 bar + percent only. */
    private void applyHomeProgressUi(int progressOutOf100, String percentLabel, boolean showBarAsActive) {
        if (progressCourseOverall != null) {
            progressCourseOverall.setProgress(progressOutOf100);
            progressCourseOverall.setAlpha(showBarAsActive ? 1f : 0.45f);
        }
        if (tvCourseProgressPercent != null) {
            tvCourseProgressPercent.setText(percentLabel);
        }
    }

    private static double getProgressNumeric(JSONObject p, String key) {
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

    // ========== BANNER SLIDER METHODS ==========

    private void loadBannerImages() {
        apiService.getBannerImages().enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                if (!response.isSuccessful() || response.body() == null) {
                    setupDefaultBanner();
                    return;
                }

                try {
                    String jsonStr = response.body().string();
                    JSONObject json = new JSONObject(jsonStr);
                    String status = json.optString("status", "false");

                    if (status.equalsIgnoreCase("true")) {
                        JSONArray bannersArray = json.optJSONArray("bannerImages");

                        if (bannersArray != null && bannersArray.length() > 0) {
                            AppSyncManager.putCachedBanners(HomeActivity.this, bannersArray);
                            Gson gson = new Gson();
                            Type listType = new TypeToken<List<BannerModel>>() {}.getType();
                            bannerList = gson.fromJson(bannersArray.toString(), listType);

                            setupBannerSlider();
                        } else {
                            setupDefaultBanner();
                        }
                    } else {
                        setupDefaultBanner();
                    }

                } catch (Exception e) {
                    setupDefaultBanner();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isActivityDestroyed) return;
                setupDefaultBanner();
            }
        });
    }

    private void setupBannerSlider() {
        runOnUiThread(() -> {
            if (bannerList == null || bannerList.isEmpty()) {
                setupDefaultBanner();
                return;
            }

            bannerAdapter = new BannerSliderAdapter(HomeActivity.this, bannerList);
            bannerViewPager.setAdapter(bannerAdapter);

            setupDotsIndicator(bannerList.size());
            setCurrentIndicator(0);

            bannerViewPager.registerOnPageChangeCallback(new ViewPager2.OnPageChangeCallback() {
                @Override
                public void onPageSelected(int position) {
                    super.onPageSelected(position);
                    currentPage = position;
                    setCurrentIndicator(position);
                }
            });

            if (bannerList.size() > 1) {
                startAutoSlide();
            }
        });
    }

    private void setupDotsIndicator(int count) {
        dotsIndicator.removeAllViews();
        ImageView[] dots = new ImageView[count];

        for (int i = 0; i < count; i++) {
            dots[i] = new ImageView(this);
            dots[i].setImageResource(R.drawable.ic_dot_inactive);

            LinearLayout.LayoutParams params = new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.WRAP_CONTENT,
                    LinearLayout.LayoutParams.WRAP_CONTENT
            );
            params.setMargins(8, 0, 8, 0);

            dotsIndicator.addView(dots[i], params);
        }
    }

    private void setCurrentIndicator(int position) {
        int childCount = dotsIndicator.getChildCount();

        for (int i = 0; i < childCount; i++) {
            ImageView imageView = (ImageView) dotsIndicator.getChildAt(i);
            if (i == position) {
                imageView.setImageResource(R.drawable.ic_dot_active);
            } else {
                imageView.setImageResource(R.drawable.ic_dot_inactive);
            }
        }
    }

    private void startAutoSlide() {
        if (sliderHandler == null) {
            sliderHandler = new Handler(Looper.getMainLooper());
        }

        if (sliderRunnable != null) {
            sliderHandler.removeCallbacks(sliderRunnable);
        }

        sliderRunnable = new Runnable() {
            @Override
            public void run() {
                if (bannerList != null && !bannerList.isEmpty()) {
                    currentPage++;
                    if (currentPage >= bannerList.size()) {
                        currentPage = 0;
                    }
                    bannerViewPager.setCurrentItem(currentPage, true);
                    sliderHandler.postDelayed(this, 3000);
                }
            }
        };

        sliderHandler.postDelayed(sliderRunnable, 3000);
    }

    private void setupDefaultBanner() {
        runOnUiThread(() -> {
            bannerViewPager.setVisibility(View.GONE);
            dotsIndicator.setVisibility(View.GONE);
        });
    }

    // ========== LIVE CLASS METHODS ==========

    private void applyLiveClassArray(JSONArray liveClasses) {
        if (liveClasses == null || liveClasses.length() == 0) {
            setNoLiveClass();
            return;
        }
        activeLiveClassCount = liveClasses.length();
        JSONObject firstClass = liveClasses.optJSONObject(0);
        if (firstClass == null) {
            setNoLiveClass();
            return;
        }
        String meetingNumber = firstNonEmpty(
                firstClass.optString("meetingNumber", ""),
                firstClass.optString("meeting_number", ""),
                firstClass.optString("room_name", ""),
                firstClass.optString("roomName", "")
        );
        if (TextUtils.isEmpty(meetingNumber)) {
            setNoLiveClass();
            return;
        }
        String className = firstNonEmpty(
                firstClass.optString("subjectName", ""),
                firstClass.optString("subject_name", ""),
                firstClass.optString("class_title", ""),
                firstClass.optString("title", ""),
                firstClass.optString("name", "")
        );
        String batchLabel = firstNonEmpty(
                firstClass.optString("batchName", ""),
                firstClass.optString("batch_name", "")
        );
        if (activeLiveClassCount > 1) {
            setLiveClassActive(
                    activeLiveClassCount + " live classes are running now",
                    "Tap to choose any active batch"
            );
        } else {
            String subtitle = firstNonEmpty(batchLabel, "Tap to join now");
            setLiveClassActive(
                    TextUtils.isEmpty(className) ? "Live Class" : className,
                    subtitle
            );
        }
        hasActiveLiveClass = true;
    }

    private void loadLiveClassData() {
        if (TextUtils.isEmpty(studentId)) {
            setNoLiveClass();
            return;
        }

        String authToken = sharedPref != null ? sharedPref.getStringValue(AppConsts.TOKEN, "") : "";
        apiService.getLiveClassData(studentId, authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                if (!response.isSuccessful() || response.body() == null) {
                    setNoLiveClass();
                    return;
                }

                try {
                    String jsonStr = response.body().string();
                    JSONObject json = new JSONObject(jsonStr);

                    String statusStr = json.optString("status", "");
                    boolean statusBool = json.optBoolean("status", false);

                    boolean isSuccess = statusStr.equalsIgnoreCase("true") ||
                            statusStr.equals("1") ||
                            statusStr.equalsIgnoreCase("success") ||
                            statusBool;

                    if (isSuccess) {
                        JSONArray liveClasses = json.optJSONArray("data");
                        JSONObject firstClass = null;

                        if (liveClasses != null && liveClasses.length() > 0) {
                            activeLiveClassCount = liveClasses.length();
                            firstClass = liveClasses.optJSONObject(0);
                        } else {
                            JSONObject liveClass = json.optJSONObject("liveClass");
                            if (liveClass == null) {
                                liveClass = json.optJSONObject("data");
                            }
                            if (liveClass != null) {
                                activeLiveClassCount = 1;
                                firstClass = liveClass;
                            }
                        }

                        if (firstClass != null) {
                            String meetingNumber = firstNonEmpty(
                                    firstClass.optString("meetingNumber", ""),
                                    firstClass.optString("meeting_number", ""),
                                    firstClass.optString("room_name", ""),
                                    firstClass.optString("roomName", ""),
                                    json.optString("meeting_number", "")
                            );

                            if (!TextUtils.isEmpty(meetingNumber)) {
                                String className = firstNonEmpty(
                                        firstClass.optString("subjectName", ""),
                                        firstClass.optString("subject_name", ""),
                                        firstClass.optString("title", ""),
                                        firstClass.optString("name", "")
                                );
                                String batchLabel = firstNonEmpty(
                                        firstClass.optString("batchName", ""),
                                        firstClass.optString("batch_name", "")
                                );

                                if (activeLiveClassCount > 1) {
                                    setLiveClassActive(
                                            activeLiveClassCount + " live classes are running now",
                                            "Tap to choose any active batch"
                                    );
                                } else {
                                    String subtitle = firstNonEmpty(batchLabel, "Tap to join now");
                                    setLiveClassActive(
                                            TextUtils.isEmpty(className) ? "Live Class" : className,
                                            subtitle
                                    );
                                }
                                hasActiveLiveClass = true;
                                return;
                            }
                        }
                    }

                    setNoLiveClass();

                } catch (Exception e) {
                    setNoLiveClass();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isActivityDestroyed) return;
                setNoLiveClass();
            }
        });
    }

    private void getLiveClassDataFallback() {
        apiService.getLiveClassDataByBatch(batchId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                if (!response.isSuccessful() || response.body() == null) {
                    setNoLiveClass();
                    return;
                }

                try {
                    String jsonStr = response.body().string();
                    JSONObject json = new JSONObject(jsonStr);

                    String statusStr = json.optString("status", "");
                    boolean statusBool = json.optBoolean("status", false);

                    boolean isSuccess = statusStr.equalsIgnoreCase("true") ||
                            statusStr.equals("1") ||
                            statusStr.equalsIgnoreCase("success") ||
                            statusBool;

                    if (!isSuccess) {
                        setNoLiveClass();
                        return;
                    }

                    JSONArray arr = json.optJSONArray("data");
                    if (arr != null && arr.length() > 0) {
                        for (int i = 0; i < arr.length(); i++) {
                            JSONObject classObj = arr.getJSONObject(i);
                            String classBatchId = classObj.optString("batch_id", "");

                            if (!TextUtils.isEmpty(classBatchId) && !classBatchId.equals(batchId)) {
                                continue;
                            }

                            String meetingNumber = firstNonEmpty(
                                    classObj.optString("meetingNumber", ""),
                                    classObj.optString("meeting_number", ""),
                                    classObj.optString("room_name", ""),
                                    classObj.optString("roomName", "")
                            );

                            if (TextUtils.isEmpty(meetingNumber)) {
                                continue;
                            }

                            String className = classObj.optString("class_title", "");
                            if (TextUtils.isEmpty(className)) {
                                className = classObj.optString("title", "");
                            }
                            if (TextUtils.isEmpty(className)) {
                                className = classObj.optString("subjectName", "");
                            }
                            if (TextUtils.isEmpty(className)) {
                                className = classObj.optString("class_name", "Live Class");
                            }

                            setLiveClassActive(className, "● LIVE NOW - Tap to join");
                            hasActiveLiveClass = true;
                            return;
                        }
                    }

                    setNoLiveClass();

                } catch (Exception e) {
                    setNoLiveClass();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isActivityDestroyed) return;
                setNoLiveClass();
            }
        });
    }

    private void setLiveClassActive(String className, String statusText) {
        runOnUiThread(() -> {
            if (tvLiveClassName != null) {
                tvLiveClassName.setText(className);
            }
            if (tvLiveClassStatus != null) {
                tvLiveClassStatus.setText(statusText);
            }
            if (layoutOngoingClass != null) {
                layoutOngoingClass.setVisibility(View.VISIBLE);
            }
        });
    }

    private void setNoLiveClass() {
        hasActiveLiveClass = false;
        activeLiveClassCount = 0;
        runOnUiThread(() -> {
            if (tvLiveClassName != null) {
                tvLiveClassName.setText("No Live Class");
            }
            if (tvLiveClassStatus != null) {
                tvLiveClassStatus.setText("Tap to join when available");
            }
        });
    }

    private String firstNonEmpty(String... values) {
        for (String value : values) {
            if (!TextUtils.isEmpty(value) && !"null".equalsIgnoreCase(value)) {
                return value;
            }
        }
        return "";
    }

    // ========== CLICK LISTENERS ==========

    private void setupClickListeners() {
        View notifBellWrap = findViewById(R.id.notifBellWrap);
        if (notifBellWrap != null) {
            notifBellWrap.setOnClickListener(v -> fetchAndShowRecentNotifications());
        }
        if (imgNotification != null) {
            imgNotification.setOnClickListener(v -> fetchAndShowRecentNotifications());
        }
        if (btnThemeToggle != null) {
            btnThemeToggle.setOnClickListener(v ->
                    v.post(() -> ThemeManager.toggleDarkMode(HomeActivity.this)));
        }
        if (fabAskDoubt != null) {
            fabAskDoubt.setOnClickListener(v -> {
                String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
                DoubtChatbotDialog.show(HomeActivity.this, apiService, studentId, authToken, batchId, batchName,
                        (mimeTypes, cb) -> {
                            pendingDoubtAttachCallback = cb;
                            if (doubtFilePickerLauncher != null) {
                                doubtFilePickerLauncher.launch(mimeTypes);
                            }
                        });
            });
        }

        if (batchSelector != null) {
            batchSelector.setOnClickListener(v -> {
                // Navigate to batch selection page
                Intent intent = new Intent(HomeActivity.this, MainActivity.class);
                intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }

        if (layoutOngoingClass != null) {
            layoutOngoingClass.setOnClickListener(v -> {
                if (!TextUtils.isEmpty(batchId)) {
                    Intent intent = new Intent(HomeActivity.this, LiveClassActivity.class);
                    intent.putExtra(AppConsts.BATCH_ID, batchId);
                    intent.putExtra("batch_name", batchName);
                    startActivity(intent);
                } else {
                    Toast.makeText(this, "Batch information not available", Toast.LENGTH_SHORT).show();
                }
            });
        }

        if (cardHomework != null) {
            cardHomework.setOnClickListener(v -> {
                if (TextUtils.isEmpty(batchId)) {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                    return;
                }
                Intent intent = new Intent(HomeActivity.this, HomeworkActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra("batch_name", batchName);
                startActivity(intent);
            });
        }

        setupSocialMediaButtons();
        setupHelpSupport();
        setupNavigationBar();
    }

    private void refreshNotificationBadge() {
        if (TextUtils.isEmpty(studentId) || apiService == null) return;
        String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        apiService.getRecentNotifications(studentId, batchId, "15", authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                if (isActivityDestroyed || !response.isSuccessful() || response.body() == null) return;
                try {
                    JSONObject json = new JSONObject(response.body().string());
                    int unread = json.optInt("unreadTotal", -1);
                    if (unread < 0) {
                        JSONArray arr = json.optJSONArray("recentNotifications");
                        unread = 0;
                        if (arr != null) {
                            for (int i = 0; i < arr.length(); i++) {
                                JSONObject row = arr.optJSONObject(i);
                                if (row != null && row.optInt("status", 0) == 0) unread++;
                            }
                        }
                    }
                    updateNotifBadgeUi(unread);
                } catch (Exception ignored) {}
            }
            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {}
        });
    }

    private void updateNotifBadgeUi(int unread) {
        if (tvNotifBadge == null) return;
        if (unread > 0) {
            tvNotifBadge.setText(unread > 9 ? "9+" : String.valueOf(unread));
            tvNotifBadge.setVisibility(View.VISIBLE);
        } else {
            tvNotifBadge.setVisibility(View.GONE);
        }
    }

    private void fetchAndShowRecentNotifications() {
        if (TextUtils.isEmpty(studentId)) {
            Toast.makeText(this, "Notification data not available", Toast.LENGTH_SHORT).show();
            return;
        }

        String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
        apiService.getRecentNotifications(studentId, batchId, "20", authToken).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(HomeActivity.this, "Unable to load notifications", Toast.LENGTH_SHORT).show();
                    return;
                }

                try {
                    String jsonStr = response.body().string();
                    JSONObject json = new JSONObject(jsonStr);
                    if (!"true".equalsIgnoreCase(json.optString("status"))) {
                        Toast.makeText(HomeActivity.this, "No notifications yet", Toast.LENGTH_SHORT).show();
                        return;
                    }

                    JSONArray notifications = json.optJSONArray("recentNotifications");
                    if (notifications == null || notifications.length() == 0) {
                        updateNotifBadgeUi(0);
                        Toast.makeText(HomeActivity.this, "No notifications yet", Toast.LENGTH_SHORT).show();
                        return;
                    }

                    String authToken = sharedPref.getStringValue(AppConsts.TOKEN, "");
                    apiService.markNotificationsRead(studentId, batchId, authToken).enqueue(new Callback<ResponseBody>() {
                        @Override
                        public void onResponse(@NonNull Call<ResponseBody> c, @NonNull Response<ResponseBody> r) {
                            updateNotifBadgeUi(0);
                        }
                        @Override
                        public void onFailure(@NonNull Call<ResponseBody> c, @NonNull Throwable t) {}
                    });

                    final List<JSONObject> rows = new ArrayList<>();
                    for (int i = 0; i < notifications.length(); i++) {
                        JSONObject row = notifications.optJSONObject(i);
                        if (row != null) rows.add(row);
                    }
                    showRichNotificationsSheet(rows, authToken);

                } catch (Exception e) {
                    Toast.makeText(HomeActivity.this, "Unable to parse notifications", Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isActivityDestroyed) return;
                Toast.makeText(HomeActivity.this, "Unable to load notifications", Toast.LENGTH_SHORT).show();
            }
        });
    }

    private void showRichNotificationsSheet(List<JSONObject> rows, String authToken) {
        if (isActivityDestroyed || isFinishing()) return;

        BottomSheetDialog dialog = new BottomSheetDialog(HomeActivity.this);
        View view = getLayoutInflater().inflate(R.layout.dialog_notifications, null);
        dialog.setContentView(view);

        View parent = (View) view.getParent();
        if (parent != null) {
            parent.setBackgroundColor(Color.TRANSPARENT);
            int maxHeight = (int) (getResources().getDisplayMetrics().heightPixels * 0.86f);
            ViewGroup.LayoutParams lp = parent.getLayoutParams();
            lp.height = maxHeight;
            parent.setLayoutParams(lp);
            BottomSheetBehavior<?> beh = BottomSheetBehavior.from(parent);
            beh.setPeekHeight(maxHeight);
            beh.setState(BottomSheetBehavior.STATE_EXPANDED);
        }

        TextView tvSub = view.findViewById(R.id.tvNotifDialogSubtitle);
        ImageButton btnClose = view.findViewById(R.id.btnNotifClose);
        LinearLayout llList = view.findViewById(R.id.llNotifList);

        if (tvSub != null) {
            tvSub.setText(rows.size() == 1 ? "1 recent update" : (rows.size() + " recent updates"));
        }
        if (btnClose != null) {
            btnClose.setOnClickListener(v -> dialog.dismiss());
        }

        float d = getResources().getDisplayMetrics().density;
        for (JSONObject row : rows) {
            View card = getLayoutInflater().inflate(R.layout.item_notification_card, llList, false);
            View flIconBg = card.findViewById(R.id.flNotifIconBg);
            ImageView ivCat = card.findViewById(R.id.ivNotifCategoryIcon);
            TextView tvType = card.findViewById(R.id.tvNotifType);
            TextView tvTime = card.findViewById(R.id.tvNotifTime);
            TextView tvAction = card.findViewById(R.id.tvNotifActionPill);
            TextView tvMsg = card.findViewById(R.id.tvNotifMsg);
            CardView cardImg = card.findViewById(R.id.cardNotifImage);
            ImageView ivImg = card.findViewById(R.id.ivNotifImage);
            CardView cardEmbed = card.findViewById(R.id.cardNotifEmbedLink);
            View flYtThumb = card.findViewById(R.id.flNotifYoutubeThumb);
            ImageView ivYtThumb = card.findViewById(R.id.ivNotifYoutubeThumb);
            View flEmbedIcon = card.findViewById(R.id.flEmbedIcon);
            ImageView ivEmbedIcon = card.findViewById(R.id.ivEmbedIcon);
            TextView tvEmbedTitle = card.findViewById(R.id.tvEmbedTitle);
            TextView tvEmbedHost = card.findViewById(R.id.tvEmbedHost);
            TextView tvEmbedCta = card.findViewById(R.id.tvEmbedCta);

            String rawType = row.optString("notification_type", "Notice");
            String typeLower = rawType.toLowerCase(Locale.US);
            String msg = row.optString("msg", "").trim();
            String url = row.optString("url", "").trim();
            String time = row.optString("timeFormatted", row.optString("time", ""));

            // Category styling
            int bgHex = Color.parseColor("#EFF6FF");
            int iconTint = Color.parseColor("#1D4ED8");
            int iconRes = R.drawable.ic_notifications;
            if (typeLower.contains("doubt")) {
                bgHex = Color.parseColor("#EEF2FF");
                iconTint = Color.parseColor("#4F46E5");
                iconRes = R.drawable.ic_chat_doubt;
            } else if (typeLower.contains("live")) {
                bgHex = Color.parseColor("#FEF2F2");
                iconTint = Color.parseColor("#DC2626");
                iconRes = R.drawable.ic_video_call;
            } else if (typeLower.contains("video") || typeLower.contains("lecture")) {
                bgHex = Color.parseColor("#EFF6FF");
                iconTint = Color.parseColor("#2563EB");
                iconRes = R.drawable.ic_video_library;
            } else if (typeLower.contains("homework") || typeLower.contains("assignment")) {
                bgHex = Color.parseColor("#FFFBEB");
                iconTint = Color.parseColor("#D97706");
                iconRes = R.drawable.ic_homework;
            } else if (typeLower.contains("note") || typeLower.contains("book") || typeLower.contains("pdf")) {
                bgHex = Color.parseColor("#ECFDF5");
                iconTint = Color.parseColor("#059669");
                iconRes = R.drawable.ic_subject;
            }

            GradientDrawable circleBg = new GradientDrawable();
            circleBg.setShape(GradientDrawable.OVAL);
            circleBg.setColor(bgHex);
            flIconBg.setBackground(circleBg);
            ivCat.setImageResource(iconRes);
            ivCat.setColorFilter(iconTint);

            GradientDrawable pillBg = new GradientDrawable();
            pillBg.setColor(bgHex);
            pillBg.setCornerRadius(10 * d);
            tvAction.setBackground(pillBg);
            tvAction.setTextColor(iconTint);

            tvType.setText(TextUtils.isEmpty(rawType) ? "Notice" : rawType);
            if (!TextUtils.isEmpty(time)) {
                tvTime.setText(time);
                tvTime.setVisibility(View.VISIBLE);
            } else {
                tvTime.setVisibility(View.GONE);
            }

            if (!TextUtils.isEmpty(msg)) {
                tvMsg.setText(msg);
                tvMsg.setVisibility(View.VISIBLE);
            } else {
                tvMsg.setVisibility(View.GONE);
            }

            // Image preview if present in JSON fields or message/url
            String imgUrl = extractNotificationImageUrl(row);
            if (!TextUtils.isEmpty(imgUrl)) {
                cardImg.setVisibility(View.VISIBLE);
                Glide.with(HomeActivity.this)
                        .load(imgUrl)
                        .centerCrop()
                        .into(ivImg);
                ivImg.setOnClickListener(v -> {
                    ImageView big = new ImageView(HomeActivity.this);
                    big.setAdjustViewBounds(true);
                    big.setScaleType(ImageView.ScaleType.FIT_CENTER);
                    Glide.with(HomeActivity.this).load(imgUrl).into(big);
                    new AlertDialog.Builder(HomeActivity.this)
                            .setView(big)
                            .setPositiveButton("Close", null)
                            .show();
                });
            } else {
                cardImg.setVisibility(View.GONE);
            }

            // Rich Embedded Link Card (YouTube / Google Drive / PDF / External Web Link)
            final String embedUrl = extractNotificationActionLink(row, imgUrl);
            if (!TextUtils.isEmpty(embedUrl) && cardEmbed != null) {
                cardEmbed.setVisibility(View.VISIBLE);
                String ytId = extractYoutubeVideoId(embedUrl);
                String lowerLink = embedUrl.toLowerCase(Locale.US);
                boolean isDrive = lowerLink.contains("drive.google.com") || lowerLink.contains("docs.google.com");
                boolean isPdf = lowerLink.endsWith(".pdf") || lowerLink.contains(".pdf?");

                GradientDrawable embedIconBg = new GradientDrawable();
                embedIconBg.setShape(GradientDrawable.OVAL);

                if (!TextUtils.isEmpty(ytId)) {
                    flYtThumb.setVisibility(View.VISIBLE);
                    String thumbUrl = "https://img.youtube.com/vi/" + ytId + "/hqdefault.jpg";
                    Glide.with(HomeActivity.this).load(thumbUrl).centerCrop().into(ivYtThumb);
                    embedIconBg.setColor(Color.parseColor("#FEF2F2"));
                    ivEmbedIcon.setImageResource(R.drawable.ic_play);
                    ivEmbedIcon.setColorFilter(Color.parseColor("#DC2626"));
                    tvEmbedTitle.setText("YouTube Video");
                    tvEmbedCta.setText("Watch ↗");
                    tvEmbedCta.setTextColor(Color.parseColor("#DC2626"));
                } else if (isDrive) {
                    flYtThumb.setVisibility(View.GONE);
                    embedIconBg.setColor(Color.parseColor("#EFF6FF"));
                    ivEmbedIcon.setImageResource(R.drawable.ic_attachment);
                    ivEmbedIcon.setColorFilter(Color.parseColor("#2563EB"));
                    tvEmbedTitle.setText("Google Drive Document");
                    tvEmbedCta.setText("Open ↗");
                    tvEmbedCta.setTextColor(Color.parseColor("#2563EB"));
                } else if (isPdf) {
                    flYtThumb.setVisibility(View.GONE);
                    embedIconBg.setColor(Color.parseColor("#FEF2F2"));
                    ivEmbedIcon.setImageResource(R.drawable.ic_attachment);
                    ivEmbedIcon.setColorFilter(Color.parseColor("#DC2626"));
                    tvEmbedTitle.setText("PDF Document");
                    tvEmbedCta.setText("View PDF ↗");
                    tvEmbedCta.setTextColor(Color.parseColor("#DC2626"));
                } else {
                    flYtThumb.setVisibility(View.GONE);
                    embedIconBg.setColor(Color.parseColor("#EEF2FF"));
                    ivEmbedIcon.setImageResource(R.drawable.ic_attachment);
                    ivEmbedIcon.setColorFilter(Color.parseColor("#4F46E5"));
                    tvEmbedTitle.setText("Attached Link");
                    tvEmbedCta.setText("Open ↗");
                    tvEmbedCta.setTextColor(Color.parseColor("#4F46E5"));
                }
                flEmbedIcon.setBackground(embedIconBg);

                String hostLabel = embedUrl;
                try {
                    Uri parsed = Uri.parse(embedUrl);
                    if (!TextUtils.isEmpty(parsed.getHost())) {
                        hostLabel = parsed.getHost().replaceFirst("^www\\.", "");
                    }
                } catch (Exception ignored) {}
                tvEmbedHost.setText(hostLabel);

                cardEmbed.setOnClickListener(v -> {
                    dialog.dismiss();
                    openEmbeddedNotificationLink(embedUrl);
                });
            } else if (cardEmbed != null) {
                cardEmbed.setVisibility(View.GONE);
            }

            card.setOnClickListener(v -> {
                dialog.dismiss();
                String urlLower = url.toLowerCase(Locale.US);
                if (typeLower.contains("doubt") || urlLower.contains("doubt")) {
                    DoubtChatbotDialog.show(HomeActivity.this, apiService, studentId, authToken, batchId, batchName,
                            (mimeTypes, cb) -> {
                                pendingDoubtAttachCallback = cb;
                                if (doubtFilePickerLauncher != null) {
                                    doubtFilePickerLauncher.launch(mimeTypes);
                                }
                            });
                } else if (!TextUtils.isEmpty(embedUrl) && (typeLower.contains("notice") || typeLower.contains("update") || TextUtils.isEmpty(typeLower))) {
                    openEmbeddedNotificationLink(embedUrl);
                } else {
                    JSONObject payload = new JSONObject();
                    try {
                        payload.put("type", typeLower);
                        payload.put("batch_id", batchId);
                        if (!TextUtils.isEmpty(url)) {
                            payload.put("url", url);
                        }
                        if (!TextUtils.isEmpty(msg)) {
                            payload.put("msg", msg);
                        }
                        com.nexedu.classes.utils.NotificationHandler.handleNotificationClick(HomeActivity.this, payload);
                    } catch (Exception ignored) {}
                }
            });

            llList.addView(card);
        }

        dialog.show();
    }

    private String extractNotificationImageUrl(JSONObject row) {
        if (row == null) return "";
        String[] keys = {"image", "image_url", "imageUrl", "img", "attachmentUrl", "attachment", "banner", "thumbnail", "photo"};
        for (String k : keys) {
            String val = row.optString(k, "").trim();
            if (!TextUtils.isEmpty(val) && !"null".equalsIgnoreCase(val)) {
                return resolveAbsoluteUrl(val);
            }
        }
        String url = row.optString("url", "").trim();
        if (looksLikeImageUrl(url)) {
            return resolveAbsoluteUrl(url);
        }
        String msg = row.optString("msg", "");
        if (!TextUtils.isEmpty(msg)) {
            java.util.regex.Matcher m = java.util.regex.Pattern
                    .compile("(https?://[^\\s\"'<>]+\\.(?:png|jpe?g|webp|gif)(?:\\?[^\\s\"'<>]*)?)", java.util.regex.Pattern.CASE_INSENSITIVE)
                    .matcher(msg);
            if (m.find()) {
                return m.group(1);
            }
        }
        return "";
    }

    private boolean looksLikeImageUrl(String u) {
        if (TextUtils.isEmpty(u)) return false;
        String lower = u.toLowerCase(Locale.US);
        int q = lower.indexOf('?');
        if (q > 0) lower = lower.substring(0, q);
        return lower.endsWith(".jpg") || lower.endsWith(".jpeg") || lower.endsWith(".png")
                || lower.endsWith(".webp") || lower.endsWith(".gif");
    }

    private String resolveAbsoluteUrl(String raw) {
        if (TextUtils.isEmpty(raw)) return "";
        if (raw.startsWith("http://") || raw.startsWith("https://")) return raw;
        String base = AppConsts.BASE_URL;
        if (!base.endsWith("/")) base = base + "/";
        if (raw.startsWith("/")) raw = raw.substring(1);
        return base + raw;
    }

    private String extractNotificationActionLink(JSONObject row, String alreadyShownImageUrl) {
        if (row == null) return "";
        String[] keys = {"link", "action_url", "external_url", "youtube_url", "pdf_url", "url"};
        for (String k : keys) {
            String val = row.optString(k, "").trim();
            if ((val.startsWith("http://") || val.startsWith("https://"))
                    && !val.equalsIgnoreCase(alreadyShownImageUrl)
                    && !looksLikeImageUrl(val)) {
                return val;
            }
        }
        String msg = row.optString("msg", "");
        if (!TextUtils.isEmpty(msg)) {
            java.util.regex.Matcher m = java.util.regex.Pattern
                    .compile("(https?://[^\\s\"'<>]+)", java.util.regex.Pattern.CASE_INSENSITIVE)
                    .matcher(msg);
            while (m.find()) {
                String found = m.group(1).replaceAll("[.,;:!?)]+$", "");
                if (!found.equalsIgnoreCase(alreadyShownImageUrl) && !looksLikeImageUrl(found)) {
                    return found;
                }
            }
        }
        return "";
    }

    private String extractYoutubeVideoId(String url) {
        if (TextUtils.isEmpty(url)) return "";
        java.util.regex.Matcher m = java.util.regex.Pattern
                .compile("(?:youtu\\.be/|youtube\\.com/(?:watch\\?.*v=|embed/|shorts/|live/))([A-Za-z0-9_-]{11})",
                        java.util.regex.Pattern.CASE_INSENSITIVE)
                .matcher(url);
        return m.find() ? m.group(1) : "";
    }

    private void openEmbeddedNotificationLink(String targetUrl) {
        if (TextUtils.isEmpty(targetUrl)) return;
        String lower = targetUrl.toLowerCase(Locale.US);
        boolean isDirectPdf = (lower.endsWith(".pdf") || lower.contains(".pdf?")) && !lower.contains("drive.google.com");
        if (isDirectPdf) {
            Intent intent = new Intent(HomeActivity.this, PdfViewerActivity.class);
            intent.putExtra("pdf_url", targetUrl);
            intent.putExtra("pdf_title", "Notice PDF");
            startActivity(intent);
        } else {
            openUrl(targetUrl);
        }
    }

    private void requestNotificationPermissionIfNeeded() {
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.TIRAMISU
                && ContextCompat.checkSelfPermission(this, android.Manifest.permission.POST_NOTIFICATIONS)
                != android.content.pm.PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this,
                    new String[]{android.Manifest.permission.POST_NOTIFICATIONS}, 1402);
        }
    }

    private void updateThemeToggleIconUi() {
        if (btnThemeToggle == null) return;
        boolean dark = ThemeManager.isDarkModeEnabled(this);
        if (dark) {
            btnThemeToggle.setImageResource(R.drawable.ic_sun);
            btnThemeToggle.setColorFilter(Color.parseColor("#FACC15"));
        } else {
            btnThemeToggle.setImageResource(R.drawable.ic_moon);
            btnThemeToggle.setColorFilter(androidx.core.content.ContextCompat.getColor(this, R.color.icon_tint_primary));
        }
    }

    private void setupHelpSupport() {
        if (cardHelpSupport != null) {
            cardHelpSupport.setOnClickListener(v -> {
                String phoneNumber = getString(R.string.support_whatsapp_phone);
                String message = "i need help in app";
                String url = "https://wa.me/" + phoneNumber + "?text=" + Uri.encode(message);
                openUrl(url);
            });
        }
    }

    private void setupSocialMediaButtons() {
        if (cardYoutube != null) {
            cardYoutube.setOnClickListener(v -> openUrl(getString(R.string.social_youtube_url)));
        }
        if (cardInstagram != null) {
            cardInstagram.setOnClickListener(v -> openUrl(getString(R.string.social_instagram_url)));
        }
        if (cardWhatsapp != null) {
            cardWhatsapp.setOnClickListener(v -> openUrl(getString(R.string.social_whatsapp_channel_url)));
        }
        if (cardTelegram != null) {
            cardTelegram.setOnClickListener(v -> openUrl(getString(R.string.social_telegram_url)));
        }
    }

    private void setupNavigationBar() {
        LinearLayout navHome = findViewById(R.id.navHome);
        LinearLayout navBatches = findViewById(R.id.navBatches);
        LinearLayout navLibrary = findViewById(R.id.navLibrary);
        LinearLayout navProfile = findViewById(R.id.navProfile);

        if (navHome != null) {
            navHome.setOnClickListener(v ->
                    Toast.makeText(this, "Already on Home", Toast.LENGTH_SHORT).show()
            );
        }

        if (navBatches != null) {
            navBatches.setOnClickListener(v -> {
                // Navigate to My Course page for batch selection
                // Use FLAG_ACTIVITY_CLEAR_TOP to ensure fresh data load
                Intent intent = new Intent(HomeActivity.this, MainActivity.class);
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

                Intent intent = new Intent(HomeActivity.this, LibraryActivity.class);
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra("batch_name", batchName);
                startActivity(intent);
            });
        }

        if (navProfile != null) {
            navProfile.setOnClickListener(v -> {
                Intent intent = new Intent(HomeActivity.this, ProfileActivity.class);
                startActivity(intent);
            });
        }
    }

    private void openUrl(String url) {
        try {
            Intent intent = new Intent(Intent.ACTION_VIEW, Uri.parse(url));
            startActivity(intent);
        } catch (Exception e) {
            Toast.makeText(this, "Cannot open link", Toast.LENGTH_SHORT).show();
        }
    }

    private void openWhatsApp() {
        try {
            Intent intent = new Intent(Intent.ACTION_VIEW);
            intent.setData(Uri.parse("https://wa.me/" + getString(R.string.support_whatsapp_secondary_phone)));
            startActivity(intent);
        } catch (Exception e) {
            Toast.makeText(this, "WhatsApp not installed", Toast.LENGTH_SHORT).show();
        }
    }

    private void navigateToLogin() {
        Intent intent = new Intent(this, LoginActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    private void showNoBatchError() {
        Toast.makeText(this, "Please select a batch first", Toast.LENGTH_LONG).show();

        Intent intent = new Intent(this, MainActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP);
        startActivity(intent);
        finish();
    }

    public String getCurrentBatchId() {
        return batchId;
    }

    public String getCurrentBatchName() {
        return batchName;
    }
}
