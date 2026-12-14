package com.nexedu.classes;

import android.Manifest;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.net.Uri;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;

import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.ui.HomeActivity;
import com.nexedu.classes.ui.LoginActivity;
import com.nexedu.classes.ui.VideosActivity;
import com.nexedu.classes.utils.AppSyncManager;
import com.nexedu.classes.utils.LogoutHelper;
import com.nexedu.classes.utils.NotificationHandler;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class MainActivity extends AppCompatActivity {

    private static final String TAG = "MainActivity";

    private TextView tvGreeting;
    private ImageView imgLogo, imgBack;
    private RecyclerView recyclerBatches;
    private ProgressBar progressBar;
    private TextView tvNoBatches;
    private SwipeRefreshLayout swipeRefresh;

    // Bottom Navigation
    private LinearLayout navHome, navBatches, navLibrary, navProfile;

    private SharedPref sharedPref;
    private ApiService apiService;
    private ModelLogin.Data studentData;

    private List<BatchModel> batchList = new ArrayList<>();
    private BatchAdapter batchAdapter;

    private boolean isActivityDestroyed = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_main);

        Log.d(TAG, "==========================================");
        Log.d(TAG, "        MainActivity STARTED              ");
        Log.d(TAG, "==========================================");

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        boolean isRegistered = sharedPref.getBooleanValue(AppConsts.IS_REGISTER, false);
        Log.d(TAG, "User registered: " + isRegistered);

        if (!isRegistered) {
            navigateToLogin();
            return;
        }

        if (!loadStudentData()) {
            return;
        }

        initializeViews();
        loadUserData();
        loadBatchesCacheFirst();
        handleFirebaseNotificationIntent(getIntent());
        requestNotificationPermission();
    }

    @Override
    protected void onNewIntent(Intent intent) {
        super.onNewIntent(intent);
        setIntent(intent);
        handleFirebaseNotificationIntent(intent);
    }

    private void requestNotificationPermission() {
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.TIRAMISU
                && ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.POST_NOTIFICATIONS}, 1401);
        }
    }

    private void handleFirebaseNotificationIntent(Intent intent) {
        if (intent == null || !intent.getBooleanExtra("from_firebase_notification", false)) return;
        try {
            JSONObject data = new JSONObject();
            if (intent.getExtras() != null) {
                for (String key : intent.getExtras().keySet()) {
                    Object value = intent.getExtras().get(key);
                    if (value != null && !"from_firebase_notification".equals(key)) data.put(key, String.valueOf(value));
                }
            }
            intent.removeExtra("from_firebase_notification");
            NotificationHandler.handleNotificationClick(this, data);
        } catch (Exception error) {
            Log.e(TAG, "Unable to open Firebase notification", error);
        }
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        isActivityDestroyed = true;
    }

    @Override
    protected void onResume() {
        super.onResume();
        isActivityDestroyed = false;
        syncMainStateInBackground();
    }

    private void loadBatchesCacheFirst() {
        studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);
        if (studentData == null || TextUtils.isEmpty(studentData.getStudentId())) {
            loadEnrolledBatches();
            return;
        }
        String sid = studentData.getStudentId();
        List<BatchModel> cached = AppSyncManager.getCachedEnrolledBatches(this, sid);
        if (cached != null && !cached.isEmpty()) {
            batchList.clear();
            batchList.addAll(cached);
            onBatchesLoaded();
            if (!AppSyncManager.isEnrolledBatchesFresh(this, sid)) {
                loadEnrolledBatchesSilent();
            }
        } else {
            loadEnrolledBatches();
        }
    }

    private void syncMainStateInBackground() {
        studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);
        if (studentData == null || TextUtils.isEmpty(studentData.getStudentId())) {
            return;
        }
        final String sid = studentData.getStudentId();
        final String activeBatch = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        AppSyncManager.syncInBackground(this, sid, activeBatch, "", false, true, new AppSyncManager.SyncCallback() {
            @Override
            public void onSyncResult(AppSyncManager.SyncResult result) {
                if (!AppSyncManager.isActivityAlive(MainActivity.this) || result == null) return;
                if (result.enrolledBatches != null && (!result.fromCache || batchList.isEmpty())) {
                    List<BatchModel> synced = AppSyncManager.parseBatchModelsFromJsonArray(result.enrolledBatches);
                    if (!synced.isEmpty() || result.batchesChanged) {
                        batchList.clear();
                        batchList.addAll(synced);
                        onBatchesLoaded();
                        return;
                    }
                }
                if (result.batchesChanged) {
                    loadEnrolledBatchesSilent();
                }
            }

            @Override
            public void onForceLogout(String message) {
                if (!AppSyncManager.isActivityAlive(MainActivity.this)) return;
                Toast.makeText(MainActivity.this, message, Toast.LENGTH_LONG).show();
                LogoutHelper.logout(MainActivity.this, sid);
            }
        });
    }

    private boolean loadStudentData() {
        try {
            studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);

            if (studentData == null) {
                Log.e(TAG, "Student data is NULL");
                Toast.makeText(this, "Please login again", Toast.LENGTH_SHORT).show();
                navigateToLogin();
                return false;
            }

            String studentId = studentData.getStudentId();
            if (studentId == null || studentId.isEmpty()) {
                Log.e(TAG, "Student ID is empty");
                navigateToLogin();
                return false;
            }

            Log.d(TAG, "==========================================");
            Log.d(TAG, "STUDENT DATA:");
            Log.d(TAG, "  ID: " + studentId);
            Log.d(TAG, "  Name: " + studentData.getFullName());
            Log.d(TAG, "  Batch ID (raw): [" + studentData.getBatchId() + "]");
            Log.d(TAG, "  Batch Name: [" + studentData.getBatchName() + "]");
            Log.d(TAG, "==========================================");

            return true;

        } catch (Exception e) {
            Log.e(TAG, "Error loading student data", e);
            navigateToLogin();
            return false;
        }
    }

    private void initializeViews() {
        imgLogo = findViewById(R.id.imgLogo);
        imgBack = findViewById(R.id.imgBack);
        tvGreeting = findViewById(R.id.tvGreeting);
        recyclerBatches = findViewById(R.id.recyclerBatches);
        progressBar = findViewById(R.id.progressBar);
        tvNoBatches = findViewById(R.id.tvNoBatches);
        swipeRefresh = findViewById(R.id.swipeRefresh);

        // Bottom Navigation
        navHome = findViewById(R.id.navHome);
        navBatches = findViewById(R.id.navBatches);
        navLibrary = findViewById(R.id.navLibrary);
        navProfile = findViewById(R.id.navProfile);

        if (recyclerBatches == null) {
            Log.e(TAG, "CRITICAL: recyclerBatches is NULL!");
            return;
        }

        LinearLayoutManager layoutManager = new LinearLayoutManager(this);
        recyclerBatches.setLayoutManager(layoutManager);
        recyclerBatches.setHasFixedSize(true);
        recyclerBatches.setItemViewCacheSize(20);
        recyclerBatches.setDrawingCacheEnabled(true);
        recyclerBatches.setDrawingCacheQuality(View.DRAWING_CACHE_QUALITY_HIGH);
        
        batchAdapter = new BatchAdapter(batchList, this::onBatchClick);
        batchAdapter.setHasStableIds(true);
        recyclerBatches.setAdapter(batchAdapter);

        Log.d(TAG, "Views initialized, adapter set");

        // Setup back button
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> finish());
        }

        // Setup SwipeRefreshLayout
        if (swipeRefresh != null) {
            swipeRefresh.setColorSchemeColors(
                getResources().getColor(android.R.color.holo_blue_dark),
                getResources().getColor(android.R.color.holo_green_dark),
                getResources().getColor(android.R.color.holo_orange_dark)
            );
            swipeRefresh.setOnRefreshListener(() -> {
                Log.d(TAG, "Pull-to-refresh triggered - fetching fresh batch data");
                if (studentData != null && !TextUtils.isEmpty(studentData.getStudentId())) {
                    AppSyncManager.invalidateBatches(MainActivity.this, studentData.getStudentId());
                }
                loadEnrolledBatches();
            });
        }

        // Setup bottom navigation
        setupBottomNavigation();
    }

    private void setupBottomNavigation() {
        if (navHome != null) {
            navHome.setOnClickListener(v -> {
                Intent intent = new Intent(MainActivity.this, HomeActivity.class);
                intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
                startActivity(intent);
            });
        }

        if (navLibrary != null) {
            navLibrary.setOnClickListener(v -> {
                Intent intent = new Intent(MainActivity.this, com.nexedu.classes.ui.LibraryActivity.class);
                String batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
                String batchName = sharedPref.getStringValue("selected_batch_name", "My Batch");
                intent.putExtra(AppConsts.BATCH_ID, batchId);
                intent.putExtra("batch_name", batchName);
                startActivity(intent);
            });
        }

        if (navProfile != null) {
            navProfile.setOnClickListener(v -> {
                Intent intent = new Intent(MainActivity.this, com.nexedu.classes.ui.ProfileActivity.class);
                startActivity(intent);
            });
        }
    }

    private void loadUserData() {
        if (studentData != null) {
            String fullName = studentData.getFullName();
            if (fullName != null && !fullName.trim().isEmpty()) {
                String firstName = fullName.contains(" ") ? fullName.split(" ")[0] : fullName;
                tvGreeting.setText("Hi, " + firstName);
            } else {
                tvGreeting.setText("Hi, Student");
            }
        }
    }

    private void loadEnrolledBatches() {
        loadEnrolledBatchesInternal(true);
    }

    private void loadEnrolledBatchesSilent() {
        loadEnrolledBatchesInternal(batchList.isEmpty());
    }

    private void loadEnrolledBatchesInternal(boolean showSpinner) {
        if (showSpinner) {
            showLoading(true);
        }
        if (batchList.isEmpty()) {
            showLoading(true);
        }

        // Always fetch fresh student data from SharedPreferences (not cached)
        studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);
        
        if (studentData == null) {
            Log.e(TAG, "Student data is NULL during batch loading");
            showLoading(false);
            showNoBatchesMessage();
            return;
        }

        String rawBatchId = studentData.getBatchId();
        String loginBatchName = studentData.getBatchName();
        String studentId = studentData.getStudentId();

        Log.d(TAG, "==========================================");
        Log.d(TAG, "LOADING BATCHES:");
        Log.d(TAG, "  Raw Batch ID: [" + rawBatchId + "]");
        Log.d(TAG, "  Login Batch Name: [" + loginBatchName + "]");
        Log.d(TAG, "==========================================");

        List<String> batchIds = parseBatchIds(rawBatchId);
        Log.d(TAG, "Parsed " + batchIds.size() + " cached batch IDs: " + batchIds);

        fetchBatchDetailsFromAPI(batchIds, loginBatchName, studentId);
    }

    private List<String> parseBatchIds(String rawBatchId) {
        List<String> batchIds = new ArrayList<>();

        if (TextUtils.isEmpty(rawBatchId)) {
            return batchIds;
        }

        String trimmed = rawBatchId.trim();

        if (trimmed.startsWith("[") && trimmed.endsWith("]")) {
            try {
                JSONArray jsonArray = new JSONArray(trimmed);
                for (int i = 0; i < jsonArray.length(); i++) {
                    String id = jsonArray.optString(i, "").trim();
                    if (!id.isEmpty() && !id.equalsIgnoreCase("null") && !id.equals("0")) {
                        batchIds.add(id);
                    }
                }
            } catch (Exception e) {
                String cleaned = trimmed.replace("[", "").replace("]", "").replace("\"", "");
                for (String part : cleaned.split(",")) {
                    String id = part.trim();
                    if (!id.isEmpty() && !id.equalsIgnoreCase("null") && !id.equals("0")) {
                        batchIds.add(id);
                    }
                }
            }
        } else if (trimmed.contains(",")) {
            for (String part : trimmed.split(",")) {
                String id = part.trim().replace("\"", "");
                if (!id.isEmpty() && !id.equalsIgnoreCase("null") && !id.equals("0")) {
                    batchIds.add(id);
                }
            }
        } else {
            String id = trimmed.replace("\"", "");
            if (!id.isEmpty() && !id.equalsIgnoreCase("null") && !id.equals("0")) {
                batchIds.add(id);
            }
        }

        return batchIds;
    }

    private void fetchBatchDetailsFromAPI(List<String> batchIds, String loginBatchName, String studentId) {
        Log.d(TAG, "Calling API_GET_BATCH_FEE with student_id: " + studentId);

        apiService.getAllBatchData("0", "100", "3", "", studentId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                if (!response.isSuccessful() || response.body() == null) {
                    Log.w(TAG, "API response failed, using fallback");
                    createFallbackBatches(batchIds, loginBatchName);
                    return;
                }

                try {
                    String jsonStr = response.body().string();
                    Log.d(TAG, "API Response (first 1000 chars):");
                    Log.d(TAG, jsonStr.substring(0, Math.min(1000, jsonStr.length())));

                    JSONObject json = new JSONObject(jsonStr);
                    String status = json.optString("status", "false");

                    if (!status.equalsIgnoreCase("true")) {
                        Log.w(TAG, "API status: " + status + ", using fallback");
                        createFallbackBatches(batchIds, loginBatchName);
                        return;
                    }

                    JSONArray batchDataArray = json.optJSONArray("batchData");
                    JSONArray yourBatchArray = json.optJSONArray("yourBatch");

                    Log.d(TAG, "batchData array length: " + (batchDataArray != null ? batchDataArray.length() : 0));
                    Log.d(TAG, "yourBatch array length: " + (yourBatchArray != null ? yourBatchArray.length() : 0));

                    // Source of truth: use server-provided enrolled batches directly.
                    if (yourBatchArray != null) {
                        AppSyncManager.putCachedEnrolledBatches(MainActivity.this, studentId, yourBatchArray);
                        batchList.clear();
                        ArrayList<String> freshBatchIds = new ArrayList<>();
                        String primaryBatchName = "";

                        for (int i = 0; i < yourBatchArray.length(); i++) {
                            JSONObject batchObj = yourBatchArray.getJSONObject(i);
                            String id = batchObj.optString("id", "").trim();
                            if (TextUtils.isEmpty(id)) continue;

                            BatchModel batch = new BatchModel();
                            batch.setBatchId(id);
                            batch.setBatchName(batchObj.optString("batchName", ""));
                            batch.setBatchFee(batchObj.optString("batchPrice", ""));
                            batch.setDiscountedFee(batchObj.optString("batchOfferPrice", ""));
                            batch.setBatchImage(batchObj.optString("batchImage", ""));
                            batch.setDescription(batchObj.optString("description", ""));
                            batch.setStartDate(batchObj.optString("startDate", ""));
                            batch.setBatchType(batchObj.optString("batchType", ""));
                            batch.setCurrencyCode(batchObj.optString("currencyDecimalCode", "₹"));

                            batchList.add(batch);
                            freshBatchIds.add(id);
                            if (TextUtils.isEmpty(primaryBatchName)) {
                                primaryBatchName = batch.getBatchName();
                            }
                        }

                        if (studentData != null) {
                            String joinedIds = TextUtils.join(",", freshBatchIds);
                            studentData.setBatchId(joinedIds);
                            studentData.setBatchName(primaryBatchName);
                            sharedPref.setUser(AppConsts.STUDENT_DATA, studentData);
                            Log.d(TAG, "Updated cached batchId from server: [" + joinedIds + "]");
                        }

                        // Keep a valid primary selection for all screens and repair
                        // sessions created by older builds that cached a CSV batch id.
                        if (!freshBatchIds.isEmpty()) {
                            String selectedId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
                            if (TextUtils.isEmpty(selectedId) || !freshBatchIds.contains(selectedId)) {
                                BatchModel primaryBatch = batchList.get(0);
                                sharedPref.setStringValue(AppConsts.BATCH_ID, primaryBatch.getBatchId());
                                sharedPref.setStringValue("selected_batch_name", primaryBatch.getBatchName());
                                sharedPref.setStringValue("selected_course_name", primaryBatch.getCourseName());
                            }
                        } else {
                            sharedPref.setStringValue(AppConsts.BATCH_ID, "");
                            sharedPref.setStringValue("selected_batch_name", "");
                            sharedPref.setStringValue("selected_course_name", "");
                        }

                        onBatchesLoaded();
                        return;
                    }

                    batchList.clear();
                    for (String enrolledBatchId : batchIds) {
                        BatchModel foundBatch = null;

                        if (yourBatchArray != null) {
                            foundBatch = findBatchInYourBatch(yourBatchArray, enrolledBatchId);
                        }

                        if (foundBatch == null && batchDataArray != null) {
                            foundBatch = findBatchInCategories(batchDataArray, enrolledBatchId);
                        }

                        if (foundBatch != null) {
                            batchList.add(foundBatch);
                            Log.d(TAG, "FOUND batch: ID=" + enrolledBatchId + ", Name=" + foundBatch.getBatchName());
                        } else {
                            BatchModel fallback = new BatchModel();
                            fallback.setBatchId(enrolledBatchId);

                            if (batchIds.indexOf(enrolledBatchId) == 0 && !TextUtils.isEmpty(loginBatchName)) {
                                fallback.setBatchName(loginBatchName);
                            } else {
                                fallback.setBatchName("Course " + enrolledBatchId);
                            }

                            batchList.add(fallback);
                            Log.d(TAG, "FALLBACK batch: ID=" + enrolledBatchId + ", Name=" + fallback.getBatchName());
                        }
                    }

                    onBatchesLoaded();

                } catch (Exception e) {
                    Log.e(TAG, "Error parsing API response", e);
                    createFallbackBatches(batchIds, loginBatchName);
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                if (isActivityDestroyed) return;
                Log.e(TAG, "API call failed", t);
                createFallbackBatches(batchIds, loginBatchName);
            }
        });
    }

    private BatchModel findBatchInYourBatch(JSONArray yourBatchArray, String batchId) {
        try {
            for (int i = 0; i < yourBatchArray.length(); i++) {
                JSONObject batchObj = yourBatchArray.getJSONObject(i);
                String id = batchObj.optString("id", "");

                if (id.equals(batchId)) {
                    BatchModel batch = new BatchModel();
                    batch.setBatchId(id);
                    batch.setBatchName(batchObj.optString("batchName", ""));
                    batch.setBatchFee(batchObj.optString("batchPrice", ""));
                    batch.setDiscountedFee(batchObj.optString("batchOfferPrice", ""));
                    batch.setBatchImage(batchObj.optString("batchImage", ""));
                    batch.setDescription(batchObj.optString("description", ""));
                    batch.setStartDate(batchObj.optString("startDate", ""));
                    batch.setBatchType(batchObj.optString("batchType", ""));
                    batch.setCurrencyCode(batchObj.optString("currencyDecimalCode", "₹"));
                    return batch;
                }
            }
        } catch (Exception e) {
            Log.e(TAG, "Error in findBatchInYourBatch", e);
        }
        return null;
    }

    private BatchModel findBatchInCategories(JSONArray batchDataArray, String batchId) {
        try {
            for (int i = 0; i < batchDataArray.length(); i++) {
                JSONObject category = batchDataArray.getJSONObject(i);
                JSONArray subcategoryArray = category.optJSONArray("subcategory");

                if (subcategoryArray != null) {
                    for (int j = 0; j < subcategoryArray.length(); j++) {
                        JSONObject subcategory = subcategoryArray.getJSONObject(j);
                        JSONArray batchArray = subcategory.optJSONArray("BatchData");

                        if (batchArray != null) {
                            for (int k = 0; k < batchArray.length(); k++) {
                                JSONObject batchObj = batchArray.getJSONObject(k);
                                String id = batchObj.optString("id", "");

                                if (id.equals(batchId)) {
                                    BatchModel batch = new BatchModel();
                                    batch.setBatchId(id);
                                    batch.setBatchName(batchObj.optString("batchName", ""));
                                    batch.setCourseName(subcategory.optString("SubcategoryName", ""));
                                    batch.setBatchFee(batchObj.optString("batchPrice", ""));
                                    batch.setDiscountedFee(batchObj.optString("batchOfferPrice", ""));
                                    batch.setBatchImage(batchObj.optString("batchImage", ""));
                                    batch.setDescription(batchObj.optString("description", ""));
                                    batch.setStartDate(batchObj.optString("startDate", ""));
                                    batch.setBatchType(batchObj.optString("batchType", ""));
                                    batch.setCurrencyCode(batchObj.optString("currencyDecimalCode", "₹"));
                                    return batch;
                                }
                            }
                        }
                    }
                }
            }
        } catch (Exception e) {
            Log.e(TAG, "Error in findBatchInCategories", e);
        }
        return null;
    }

    private void createFallbackBatches(List<String> batchIds, String loginBatchName) {
        Log.d(TAG, "Creating fallback batches for " + batchIds.size() + " IDs");
        batchList.clear();

        for (int i = 0; i < batchIds.size(); i++) {
            String batchId = batchIds.get(i);
            BatchModel batch = new BatchModel();
            batch.setBatchId(batchId);

            if (i == 0 && !TextUtils.isEmpty(loginBatchName)) {
                batch.setBatchName(loginBatchName);
                Log.d(TAG, "Fallback [" + i + "]: Using login batch name: " + loginBatchName);
            } else {
                batch.setBatchName("Enrolled Course " + (i + 1));
                Log.d(TAG, "Fallback [" + i + "]: Using generated name");
            }

            batchList.add(batch);
        }

        onBatchesLoaded();
    }

    private void onBatchesLoaded() {
        showLoading(false);

        Log.d(TAG, "==========================================");
        Log.d(TAG, "BATCHES LOADED: " + batchList.size());
        for (int i = 0; i < batchList.size(); i++) {
            BatchModel b = batchList.get(i);
            Log.d(TAG, "  [" + i + "] ID=" + b.getBatchId() + ", Name=" + b.getBatchName());
        }
        Log.d(TAG, "==========================================");

        if (batchList.isEmpty()) {
            showNoBatchesMessage();
        } else {
            showBatchList();
            batchAdapter.notifyDataSetChanged();
        }
    }

    private void showLoading(boolean show) {
        if (progressBar != null) progressBar.setVisibility(show ? View.VISIBLE : View.GONE);
        if (recyclerBatches != null) recyclerBatches.setVisibility(show ? View.GONE : View.VISIBLE);
        if (tvNoBatches != null) tvNoBatches.setVisibility(View.GONE);
        if (swipeRefresh != null) swipeRefresh.setRefreshing(false);
    }

    private void showBatchList() {
        if (recyclerBatches != null) recyclerBatches.setVisibility(View.VISIBLE);
        if (tvNoBatches != null) tvNoBatches.setVisibility(View.GONE);
        if (progressBar != null) progressBar.setVisibility(View.GONE);
    }

    private void showNoBatchesMessage() {
        if (recyclerBatches != null) recyclerBatches.setVisibility(View.GONE);
        if (tvNoBatches != null) tvNoBatches.setVisibility(View.VISIBLE);
        if (progressBar != null) progressBar.setVisibility(View.GONE);
    }

    private void onBatchClick(BatchModel batch) {
        Log.d(TAG, "==========================================");
        Log.d(TAG, "BATCH SELECTED:");
        Log.d(TAG, "  ID: " + batch.getBatchId());
        Log.d(TAG, "  Name: " + batch.getBatchName());
        Log.d(TAG, "==========================================");

        sharedPref.setStringValue(AppConsts.BATCH_ID, batch.getBatchId());
        sharedPref.setStringValue("selected_batch_name", batch.getBatchName());
        sharedPref.setStringValue("selected_course_name", batch.getCourseName());

        // Navigate to VideosActivity to show subjects/chapters for selected batch
        Intent intent = new Intent(this, VideosActivity.class);
        intent.putExtra(AppConsts.BATCH_ID, batch.getBatchId());
        intent.putExtra("batch_name", batch.getBatchName());
        intent.putExtra("course_name", batch.getCourseName());
        startActivity(intent);
    }

    private void navigateToLogin() {
        Intent intent = new Intent(this, LoginActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    /**
     * Refresh student data from server and reload batches
     * This ensures we always show the latest batch assignments
     */
    private void refreshStudentDataAndBatches() {
        if (studentData == null || TextUtils.isEmpty(studentData.getStudentId())) {
            return;
        }

        String studentId = studentData.getStudentId();
        
        apiService.checkLogin(studentId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (isActivityDestroyed) return;

                try {
                    if (response.isSuccessful() && response.body() != null) {
                        String jsonStr = response.body().string();
                        JSONObject json = new JSONObject(jsonStr);

                        // Check if login is still valid
                        String status = json.optString("status", "false");
                        if (!status.equalsIgnoreCase("true") && !status.equals("1")) {
                            // User logged out or session expired
                            Log.e(TAG, "Session expired or user logged out");
                            navigateToLogin();
                            return;
                        }

                        // Parse updated student data
                        JSONObject studentDataJson = json.optJSONObject("studentData");
                        if (studentDataJson != null) {
                            // Update batch ID if changed
                            String newBatchId = studentDataJson.optString("batchId", "");
                            String oldBatchId = studentData.getBatchId();

                            Log.d(TAG, "==========================================");
                            Log.d(TAG, "BATCH CHECK:");
                            Log.d(TAG, "  Old Batch ID: [" + oldBatchId + "]");
                            Log.d(TAG, "  New Batch ID: [" + newBatchId + "]");
                            Log.d(TAG, "==========================================");

                            // Update student data if batch changed
                            if (!TextUtils.isEmpty(newBatchId) && !newBatchId.equals(oldBatchId)) {
                                Log.d(TAG, "Batch assignment changed! Reloading...");
                                
                                studentData.setBatchId(newBatchId);
                                studentData.setBatchName(studentDataJson.optString("batchName", ""));
                                
                                // Save updated data
                                sharedPref.setUser(AppConsts.STUDENT_DATA, studentData);
                                
                                // Reload batch list
                                loadEnrolledBatches();
                            } else {
                                Log.d(TAG, "No batch changes detected");
                            }
                        }
                    }
                } catch (Exception e) {
                    Log.e(TAG, "Error refreshing student data", e);
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                // Network error - not critical, just log it
                Log.w(TAG, "Failed to refresh student data", t);
            }
        });
    }

    public static class BatchModel {
        private String batchId = "";
        private String batchName = "";
        private String courseName = "";
        private String batchFee = "";
        private String discountedFee = "";
        private String startDate = "";
        private String endDate = "";
        private String status = "";
        private String description = "";
        private String batchImage = "";
        private String batchType = "";
        private String currencyCode = "₹";

        public String getBatchId() { return batchId != null ? batchId : ""; }
        public void setBatchId(String batchId) { this.batchId = batchId; }

        public String getBatchName() {
            if (batchName != null && !batchName.isEmpty() && !batchName.equalsIgnoreCase("null")) {
                return batchName;
            }
            return "Unknown Batch";
        }
        public void setBatchName(String batchName) { this.batchName = batchName; }

        public String getCourseName() { return courseName != null ? courseName : ""; }
        public void setCourseName(String courseName) { this.courseName = courseName; }

        public String getBatchFee() { return batchFee != null ? batchFee : ""; }
        public void setBatchFee(String batchFee) { this.batchFee = batchFee; }

        public String getDiscountedFee() { return discountedFee != null ? discountedFee : ""; }
        public void setDiscountedFee(String discountedFee) { this.discountedFee = discountedFee; }

        public String getStartDate() { return startDate != null ? startDate : ""; }
        public void setStartDate(String startDate) { this.startDate = startDate; }

        public String getEndDate() { return endDate != null ? endDate : ""; }
        public void setEndDate(String endDate) { this.endDate = endDate; }

        public String getStatus() { return status != null ? status : ""; }
        public void setStatus(String status) { this.status = status; }

        public String getDescription() { return description != null ? description : ""; }
        public void setDescription(String description) { this.description = description; }

        public String getBatchImage() { return batchImage != null ? batchImage : ""; }
        public void setBatchImage(String batchImage) { this.batchImage = batchImage; }

        public String getBatchType() { return batchType != null ? batchType : ""; }
        public void setBatchType(String batchType) { this.batchType = batchType; }

        public String getCurrencyCode() { return currencyCode != null ? currencyCode : "₹"; }
        public void setCurrencyCode(String currencyCode) { this.currencyCode = currencyCode; }
    }
}
