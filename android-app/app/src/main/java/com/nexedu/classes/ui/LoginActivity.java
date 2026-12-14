package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.content.pm.PackageInfo;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.OneSignalManager; // ADDED
import com.google.firebase.messaging.FirebaseMessaging;

import java.text.SimpleDateFormat;
import java.util.Calendar;
import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * FIXED VERSION - January 2026
 * Added OneSignal user registration after successful login
 */
public class LoginActivity extends AppCompatActivity {

    private static final String TAG = "LoginActivity";

    EditText etEmail, etPassword;
    LinearLayout btnLogin;
    TextView tvForgotPassword, tvRegister, tvRegisterDes;

    ApiService apiService;
    SharedPref sharedPref;

    String fcmToken = "";
    int versionCode = 1;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_login);

        try {
            PackageInfo pkg = getPackageManager().getPackageInfo(getPackageName(), 0);
            versionCode = pkg.versionCode;
        } catch (Exception ignored) {
        }

        apiService = RetrofitClient.getClient().create(ApiService.class);
        sharedPref = SharedPref.getInstance(this);

        // Check if already logged in
        checkIfAlreadyLoggedIn();

        initViews();
        setListeners();
        getFCMToken();
    }

    /**
     * Check if user is already logged in
     */
    private void checkIfAlreadyLoggedIn() {
        boolean isRegistered = sharedPref.getBooleanValue(AppConsts.IS_REGISTER, false);
        if (isRegistered) {
            ModelLogin.Data studentData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
            if (studentData != null) {
                String studentId = studentData.getStudentId();
                String batchId = studentData.getBatchId();
                String adminId = studentData.getAdminId();
                OneSignalManager.setUserInfo(studentId, batchId, adminId);
            }
            // User is already logged in, go to MainActivity
            navigateToMainActivity();
        }
    }

    private void initViews() {
        etEmail = findViewById(R.id.etEmail);
        etPassword = findViewById(R.id.etPassword);
        btnLogin = findViewById(R.id.btnLogin);
        tvForgotPassword = findViewById(R.id.tvForgotPassword);
        tvRegister = findViewById(R.id.tvRegister);
        tvRegisterDes = findViewById(R.id.tvRegisterDes);
    }

    private void setListeners() {
        btnLogin.setOnClickListener(v -> attemptLogin());

        tvForgotPassword.setOnClickListener(v ->
                startActivity(new Intent(this, ForgotPassword.class))
        );

        tvRegister.setOnClickListener(v ->
                startActivity(new Intent(this, RegisterActivity.class))
        );

        tvRegisterDes.setOnClickListener(v ->
                startActivity(new Intent(this, RegisterActivity.class))
        );
    }

    private void getFCMToken() {
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            if (task.isSuccessful() && task.getResult() != null) {
                fcmToken = task.getResult();
                sharedPref.setStringValue(AppConsts.TOKEN, fcmToken);
            } else {
                fcmToken = "device_" + System.currentTimeMillis();
                Log.w(TAG, "FCM token unavailable; using temporary device identifier");
            }
        });
    }

    private void attemptLogin() {
        String username = etEmail.getText().toString().trim();
        String password = etPassword.getText().toString().trim();

        if (TextUtils.isEmpty(username)) {
            Toast.makeText(this, "Enter Email or Enrollment ID", Toast.LENGTH_SHORT).show();
            etEmail.requestFocus();
            return;
        }
        if (TextUtils.isEmpty(password)) {
            Toast.makeText(this, "Enter Password", Toast.LENGTH_SHORT).show();
            etPassword.requestFocus();
            return;
        }

        if (TextUtils.isEmpty(fcmToken)) {
            Toast.makeText(this, "Initializing... Try again.", Toast.LENGTH_SHORT).show();
            getFCMToken();
            return;
        }

        doLogin(username, password);
    }

    private void doLogin(String username, String password) {
        Toast.makeText(this, "Logging in...", Toast.LENGTH_SHORT).show();

        // Correct parameter order (token 3rd, versionCode 4th)
        Call<ModelLogin> call = apiService.loginUser(
                username,
                password,
                fcmToken,
                String.valueOf(versionCode)
        );

        call.enqueue(new Callback<ModelLogin>() {
            @Override
            public void onResponse(Call<ModelLogin> call, Response<ModelLogin> response) {
                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(LoginActivity.this,
                            "Server Error", Toast.LENGTH_SHORT).show();
                    return;
                }

                ModelLogin result = response.body();

                if (!"true".equalsIgnoreCase(result.getStatus())) {
                    String errorMsg = result.getMsg();
                    if (TextUtils.isEmpty(errorMsg)) {
                        errorMsg = "Login failed";
                    }
                    Toast.makeText(LoginActivity.this, errorMsg, Toast.LENGTH_LONG).show();
                    return;
                }

                // Safety check
                if (result.getStudentData() == null) {
                    Toast.makeText(LoginActivity.this,
                            "Login failed: Missing student data!", Toast.LENGTH_SHORT).show();
                    return;
                }

                // Never open the dashboard with an unusable session. This also
                // makes a malformed backend response visible instead of looking
                // like an app crash after the welcome toast.
                if (TextUtils.isEmpty(result.getStudentData().getStudentId())) {
                    Log.e(TAG, "Login response has status=true but no studentId");
                    Toast.makeText(LoginActivity.this,
                            "Login response is incomplete. Please try again.",
                            Toast.LENGTH_LONG).show();
                    return;
                }

                // Save user data - THIS AUTOMATICALLY KEEPS USER LOGGED IN
                sharedPref.setUser(AppConsts.STUDENT_DATA, result.getStudentData());
                sharedPref.setBooleanValue(AppConsts.IS_REGISTER, true);

                // Save batch information for HomeActivity
                String batchId = extractPrimaryBatchId(result.getStudentData().getBatchId());
                String batchName = result.getStudentData().getBatchName();
                if (!TextUtils.isEmpty(batchId)) {
                    sharedPref.setStringValue(AppConsts.BATCH_ID, batchId);
                    sharedPref.setStringValue("selected_batch_name",
                            TextUtils.isEmpty(batchName) ? "My Batch" : batchName);
                } else {
                    // Never retain a batch selected by a previous login.
                    sharedPref.setStringValue(AppConsts.BATCH_ID, "");
                    sharedPref.setStringValue("selected_batch_name", "");
                    sharedPref.setStringValue("selected_course_name", "");
                }

                // Save login date
                String format = new SimpleDateFormat("E, MMM d, yyyy", Locale.getDefault())
                        .format(Calendar.getInstance().getTime());
                sharedPref.setDate("date", format);

                // ========================================
                // CRITICAL FIX: Register user with OneSignal
                // ========================================
                String studentId = result.getStudentData().getStudentId();
                // Reuse batchId already declared above
                String adminId = result.getStudentData().getAdminId();

                Log.d(TAG, "========================================");
                Log.d(TAG, "Registering user with OneSignal");
                Log.d(TAG, "Student ID: " + studentId);
                Log.d(TAG, "Batch ID: " + batchId);
                Log.d(TAG, "Admin ID: " + adminId);
                Log.d(TAG, "========================================");

                // Register with OneSignal
                OneSignalManager.setUserInfo(studentId, batchId, adminId);

                // Print debug info to verify registration
                OneSignalManager.printDebugInfo();
                // ========================================

                // Show success message
                String welcomeName = result.getStudentData().getFullName();
                if (TextUtils.isEmpty(welcomeName)) {
                    welcomeName = result.getStudentData().getEnrollmentId();
                }
                if (TextUtils.isEmpty(welcomeName)) {
                    welcomeName = "Student";
                }
                Toast.makeText(LoginActivity.this,
                        "Welcome " + welcomeName,
                        Toast.LENGTH_SHORT).show();

                // Navigate to batch selection
                navigateToMainActivity();

                // Update last login in background
                updateLastLogin(result.getStudentData().getStudentId());
            }

            @Override
            public void onFailure(Call<ModelLogin> call, Throwable t) {
                Toast.makeText(LoginActivity.this,
                        com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_LONG).show();
                Log.e(TAG, "Login failed", t);
            }
        });
    }

    /**
     * Navigate to HomeActivity after successful login
     * FIXED: Request notification permission after successful login
     */
    private void navigateToMainActivity() {
        String selectedBatchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");
        Intent intent = TextUtils.isEmpty(selectedBatchId)
                ? new Intent(LoginActivity.this, MainActivity.class)
                : new Intent(LoginActivity.this, HomeActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    /**
     * Login returns every active enrollment as either CSV ("76,38"), JSON, or
     * a single id. Home APIs require one batch, so persist only the primary id.
     */
    private String extractPrimaryBatchId(String rawBatchId) {
        if (TextUtils.isEmpty(rawBatchId)) return "";

        String value = rawBatchId.trim()
                .replace("[", "")
                .replace("]", "")
                .replace("\"", "");
        String[] values = value.split(",");
        for (String candidate : values) {
            String id = candidate.trim();
            if (!TextUtils.isEmpty(id) && !"0".equals(id) && !"null".equalsIgnoreCase(id)) {
                return id;
            }
        }
        return "";
    }

    /**
     * Update last login time on server
     */
    private void updateLastLogin(String studentId) {
        if (studentId == null || studentId.isEmpty()) {
            return;
        }

        apiService.updateLastLogin(studentId).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                // Login time updated successfully (silent operation)
                Log.d(TAG, "Last login time updated");
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                // Failed to update, but not critical (silent operation)
                Log.w(TAG, "Failed to update last login time", t);
            }
        });
    }

    @SuppressLint("GestureBackNavigation")
    @Override
    public void onBackPressed() {
        // Exit app instead of going back to splash
        super.onBackPressed();
        finishAffinity();
    }
}
