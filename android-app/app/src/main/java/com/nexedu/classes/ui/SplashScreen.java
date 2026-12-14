package com.nexedu.classes.ui;

import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.TextUtils;
import android.widget.ImageView;
import android.widget.TextView;
import android.content.pm.PackageInfo;
import android.content.pm.PackageManager;

import androidx.appcompat.app.AppCompatActivity;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.utils.OneSignalManager;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class SplashScreen extends AppCompatActivity {

    private static final int SPLASH_DELAY = 2500; // 2.5 seconds
    private static final String TAG = "SplashScreen";
    private SharedPref sharedPref;
    private ApiService apiService;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        getWindow().clearFlags(android.view.WindowManager.LayoutParams.FLAG_FULLSCREEN);
        setContentView(R.layout.activity_splash_screen);

        // Initialize SharedPref
        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        ImageView appLogo = findViewById(R.id.app_logo);
        TextView appVer = findViewById(R.id.version_text);

        // Set version name automatically
        String versionName = getVersionName();
        if (appVer != null) {
            appVer.setText(versionName);
        }

        // Optional: simple fade-in animation
        if (appLogo != null) {
            appLogo.setAlpha(0f);
            appLogo.animate().alpha(1f).setDuration(800).start();
        }

        // Check login status and navigate after delay
        new Handler(Looper.getMainLooper()).postDelayed(() -> {
            checkLoginStatusAndNavigate();
        }, SPLASH_DELAY);
    }

    /**
     * Check if user is logged in and navigate accordingly
     */
    private void checkLoginStatusAndNavigate() {
        boolean isLoggedIn = sharedPref.getBooleanValue(AppConsts.IS_REGISTER, false);

        if (isLoggedIn) {
            // Verify that student data exists
            try {
                ModelLogin.Data studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);

                if (studentData != null && !TextUtils.isEmpty(studentData.getStudentId())) {
                    // User is logged in, auto-select default batch and go to Home
                    autoSelectDefaultBatchAndNavigate(studentData);
                    return;
                }
            } catch (Exception e) {
                e.printStackTrace();
            }
        }

        // User is not logged in or data is invalid, go to LoginActivity
        navigateToLogin();
    }

    /**
     * Auto-select default batch and navigate to Home
     */
    private void autoSelectDefaultBatchAndNavigate(ModelLogin.Data studentData) {
        String rawBatchId = studentData.getBatchId();
        
        if (TextUtils.isEmpty(rawBatchId)) {
            // No batch assigned, go to MainActivity to show message
            navigateToMain();
            return;
        }

        // Check if we already have a selected batch
        String savedBatchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        if (!TextUtils.isEmpty(savedBatchId)) {
            OneSignalManager.setUserInfo(studentData.getStudentId(), savedBatchId, studentData.getAdminId());
            // Already have a batch selected, go directly to Home
            navigateToHome(savedBatchId);
            return;
        }

        // Parse batch IDs and select the first one as default
        List<String> batchIds = parseBatchIds(rawBatchId);
        
        if (batchIds.isEmpty()) {
            // No valid batches, go to MainActivity
            navigateToMain();
            return;
        }

        // Use the first batch as default
        String defaultBatchId = batchIds.get(0);
        String defaultBatchName = studentData.getBatchName();
        
        if (TextUtils.isEmpty(defaultBatchName)) {
            defaultBatchName = "My Batch";
        }

        // Save default batch
        sharedPref.setStringValue(AppConsts.BATCH_ID, defaultBatchId);
        sharedPref.setStringValue("selected_batch_name", defaultBatchName);
        sharedPref.setStringValue("selected_course_name", "");

        OneSignalManager.setUserInfo(studentData.getStudentId(), defaultBatchId, studentData.getAdminId());

        // Navigate to Home with default batch
        navigateToHome(defaultBatchId);
    }

    /**
     * Parse batch IDs from various formats
     */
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

    /**
     * Navigate to MainActivity (for batch selection)
     */
    private void navigateToMain() {
        Intent intent = new Intent(SplashScreen.this, MainActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    /**
     * Navigate to HomeActivity with selected batch
     */
    private void navigateToHome(String batchId) {
        Intent intent = new Intent(SplashScreen.this, HomeActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        startActivity(intent);
        finish();
    }

    /**
     * Navigate to LoginActivity (user is not logged in)
     */
    private void navigateToLogin() {
        Intent intent = new Intent(SplashScreen.this, LoginActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    /**
     * Get app version name
     */
    private String getVersionName() {
        try {
            PackageInfo packageInfo = getPackageManager().getPackageInfo(getPackageName(), 0);
            return "VERSION " + packageInfo.versionName;
        } catch (PackageManager.NameNotFoundException e) {
            e.printStackTrace();
            return "VERSION 1.0"; // Fallback version
        }
    }


}
