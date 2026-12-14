package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Intent;
import android.content.pm.PackageInfo;
import android.os.Bundle;
import android.text.TextUtils;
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
import com.nexedu.classes.utils.OneSignalManager;
import com.google.firebase.messaging.FirebaseMessaging;

import org.json.JSONObject;

import java.text.SimpleDateFormat;
import java.util.Calendar;
import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class RegisterActivity extends AppCompatActivity {

    EditText etFullName, etEmail, etMobile, etPassword, etConfirmPassword;
    LinearLayout btnRegister;
    TextView tvLogin, tvLoginDes;

    ApiService apiService;
    SharedPref sharedPref;

    String fcmToken = "";
    int versionCode = 1;
    private boolean registrationInProgress = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_register);

        try {
            PackageInfo pkg = getPackageManager().getPackageInfo(getPackageName(), 0);
            versionCode = pkg.versionCode;
        } catch (Exception ignored) {
        }

        apiService = RetrofitClient.getClient().create(ApiService.class);
        sharedPref = SharedPref.getInstance(this);

        initViews();
        setListeners();
        getFCMToken();
    }

    private void initViews() {
        etFullName = findViewById(R.id.etFullName);
        etEmail = findViewById(R.id.etEmail);
        etMobile = findViewById(R.id.etMobile);
        etPassword = findViewById(R.id.etPassword);
        etConfirmPassword = findViewById(R.id.etConfirmPassword);
        btnRegister = findViewById(R.id.btnRegister);
        tvLogin = findViewById(R.id.tvLogin);
        tvLoginDes = findViewById(R.id.tvLoginDes);
    }

    private void setListeners() {
        btnRegister.setOnClickListener(v -> attemptRegistration());

        tvLogin.setOnClickListener(v -> navigateToLogin());

        tvLoginDes.setOnClickListener(v -> navigateToLogin());
    }

    private void getFCMToken() {
        FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
            if (task.isSuccessful() && task.getResult() != null) {
                fcmToken = task.getResult();
                sharedPref.setStringValue(AppConsts.TOKEN, fcmToken);
            } else {
                fcmToken = "device_" + System.currentTimeMillis();
            }
        });
    }

    private void attemptRegistration() {
        String fullName = etFullName.getText().toString().trim();
        String email = etEmail.getText().toString().trim();
        String mobile = etMobile.getText().toString().trim();

        // Validation
        if (TextUtils.isEmpty(fullName)) {
            Toast.makeText(this, "Enter Full Name", Toast.LENGTH_SHORT).show();
            etFullName.requestFocus();
            return;
        }

        if (fullName.length() < 2) {
            Toast.makeText(this, "Name must be at least 2 characters", Toast.LENGTH_SHORT).show();
            etFullName.requestFocus();
            return;
        }

        if (TextUtils.isEmpty(email)) {
            Toast.makeText(this, "Enter Email", Toast.LENGTH_SHORT).show();
            etEmail.requestFocus();
            return;
        }

        if (!isValidEmail(email)) {
            Toast.makeText(this, "Enter a valid email address", Toast.LENGTH_SHORT).show();
            etEmail.requestFocus();
            return;
        }

        if (TextUtils.isEmpty(mobile)) {
            Toast.makeText(this, "Enter Mobile Number", Toast.LENGTH_SHORT).show();
            etMobile.requestFocus();
            return;
        }

        if (mobile.length() < 10) {
            Toast.makeText(this, "Enter a valid mobile number", Toast.LENGTH_SHORT).show();
            etMobile.requestFocus();
            return;
        }

        String password = etPassword.getText().toString().trim();
        String confirm = etConfirmPassword.getText().toString().trim();
        if (TextUtils.isEmpty(password)) {
            Toast.makeText(this, "Enter password (min 8 characters)", Toast.LENGTH_SHORT).show();
            etPassword.requestFocus();
            return;
        }
        if (password.length() < 8) {
            Toast.makeText(this, "Password must be at least 8 characters", Toast.LENGTH_SHORT).show();
            etPassword.requestFocus();
            return;
        }
        if (!password.equals(confirm)) {
            Toast.makeText(this, "Passwords do not match", Toast.LENGTH_SHORT).show();
            etConfirmPassword.requestFocus();
            return;
        }

        // Push setup is optional. Registration must not wait for Firebase.
        // The server resolves this LMS's configured free/demo batch.
        performRegistration(fullName, email, mobile, password, confirm, "");
    }

    private boolean isValidEmail(String email) {
        String emailPattern = "[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\\.[a-zA-Z]{2,4}";
        return email.matches(emailPattern);
    }

    private void checkEmailExists(String fullName, String email, String mobile, String password, String confirmPassword) {
        Toast.makeText(this, "Checking availability...", Toast.LENGTH_SHORT).show();

        apiService.checkBatch(email).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(RegisterActivity.this,
                            "Server Error", Toast.LENGTH_SHORT).show();
                    return;
                }

                try {
                    String responseStr = response.body().string();
                    JSONObject json = new JSONObject(responseStr);

                    String isEmailExist = json.optString("isEmailExist", "false");

                    if ("true".equalsIgnoreCase(isEmailExist)) {
                        Toast.makeText(RegisterActivity.this,
                                "Email already registered. Please login instead.",
                                Toast.LENGTH_LONG).show();
                        navigateToLogin();
                    } else {
                        // Email doesn't exist, proceed with registration
                        // Updated default batch_id to "38"
                        performRegistration(fullName, email, mobile, password, confirmPassword, "38");
                    }

                } catch (Exception e) {
                    Toast.makeText(RegisterActivity.this,
                            com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(e, "Something went wrong. Please try again."), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                Toast.makeText(RegisterActivity.this,
                        com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_LONG).show();
            }
        });
    }

    private void performRegistration(String fullName, String email, String mobile,
                                     String password, String confirmPassword, String batchId) {
        if (registrationInProgress) {
            return;
        }
        registrationInProgress = true;
        btnRegister.setEnabled(false);
        btnRegister.setAlpha(0.65f);
        Toast.makeText(this, "Registering...", Toast.LENGTH_SHORT).show();

        final String passwordForLogin = password;

        // Call student_registration API (password chosen by user; matches web registration)
        Call<ResponseBody> call = apiService.registerStudent(
                fullName,
                email,
                mobile,
                password,
                confirmPassword,
                batchId,
                fcmToken,
                String.valueOf(versionCode)
        );

        call.enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                setRegistrationInProgress(false);
                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(RegisterActivity.this,
                            "Registration failed", Toast.LENGTH_SHORT).show();
                    return;
                }

                try {
                    String responseStr = response.body().string();
                    JSONObject json = new JSONObject(responseStr);

                    if ("true".equalsIgnoreCase(json.optString("status"))) {
                        String msg = json.optString("msg", "Registration successful!");
                        Toast.makeText(RegisterActivity.this, msg, Toast.LENGTH_LONG).show();

                        // Get student data and auto-login
                        JSONObject studentData = json.optJSONObject("studentData");
                        if (studentData != null) {
                            String enrollmentId = studentData.optString("enrollmentId");
                            String serverPassword = studentData.optString("password");
                            String loginPassword = !TextUtils.isEmpty(serverPassword)
                                    ? serverPassword
                                    : passwordForLogin;

                            Toast.makeText(RegisterActivity.this,
                                    "Enrollment ID: " + enrollmentId,
                                    Toast.LENGTH_LONG).show();

                            new android.os.Handler().postDelayed(
                                    () -> autoLogin(enrollmentId, loginPassword),
                                    2000
                            );
                        } else {
                            // No auto-login data, just go to login screen
                            navigateToLogin();
                        }
                    } else {
                        String errorMsg = json.optString("msg", "Registration failed");
                        Toast.makeText(RegisterActivity.this, errorMsg, Toast.LENGTH_LONG).show();
                    }

                } catch (Exception e) {
                    Toast.makeText(RegisterActivity.this,
                            com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(e, "Something went wrong. Please try again."), Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                setRegistrationInProgress(false);
                Toast.makeText(RegisterActivity.this,
                        "Could not register right now. Check your connection and try again.", Toast.LENGTH_LONG).show();
            }
        });
    }

    private void setRegistrationInProgress(boolean inProgress) {
        registrationInProgress = inProgress;
        if (btnRegister != null) {
            btnRegister.setEnabled(!inProgress);
            btnRegister.setAlpha(inProgress ? 0.65f : 1f);
        }
    }

    private void autoLogin(String enrollmentId, String password) {
        Toast.makeText(this, "Logging in...", Toast.LENGTH_SHORT).show();

        Call<ModelLogin> call = apiService.loginUser(
                enrollmentId,
                password,
                fcmToken,
                String.valueOf(versionCode)
        );

        call.enqueue(new Callback<ModelLogin>() {
            @Override
            public void onResponse(Call<ModelLogin> call, Response<ModelLogin> response) {
                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(RegisterActivity.this,
                            "Auto-login failed. Please login manually.", Toast.LENGTH_SHORT).show();
                    navigateToLogin();
                    return;
                }

                ModelLogin result = response.body();

                if (!"true".equalsIgnoreCase(result.getStatus())) {
                    navigateToLogin();
                    return;
                }

                if (result.getStudentData() == null) {
                    navigateToLogin();
                    return;
                }

                // Save user data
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
                    sharedPref.setStringValue(AppConsts.BATCH_ID, "");
                    sharedPref.setStringValue("selected_batch_name", "");
                    sharedPref.setStringValue("selected_course_name", "");
                }

                // Apply notification targeting at first login, without changing
                // the existing batch notification rules on the server.
                OneSignalManager.setUserInfo(
                        result.getStudentData().getStudentId(),
                        batchId,
                        result.getStudentData().getAdminId());
                // Notification targeting updated cleanly (in-app notifications enabled without prompt)

                // Save login date
                String format = new SimpleDateFormat("E, MMM d, yyyy", Locale.getDefault())
                        .format(Calendar.getInstance().getTime());
                sharedPref.setDate("date", format);

                // Open Home only with a concrete batch; otherwise show the batch list.
                Intent intent = TextUtils.isEmpty(batchId)
                        ? new Intent(RegisterActivity.this, MainActivity.class)
                        : new Intent(RegisterActivity.this, HomeActivity.class);
                intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
                startActivity(intent);
                finish();
            }

            @Override
            public void onFailure(Call<ModelLogin> call, Throwable t) {
                Toast.makeText(RegisterActivity.this,
                        "Auto-login failed. Please login manually.", Toast.LENGTH_SHORT).show();
                navigateToLogin();
            }
        });
    }

    private String extractPrimaryBatchId(String rawBatchId) {
        if (TextUtils.isEmpty(rawBatchId)) return "";
        String value = rawBatchId.trim()
                .replace("[", "")
                .replace("]", "")
                .replace("\"", "");
        for (String candidate : value.split(",")) {
            String id = candidate.trim();
            if (!TextUtils.isEmpty(id) && !"0".equals(id) && !"null".equalsIgnoreCase(id)) {
                return id;
            }
        }
        return "";
    }

    private void navigateToLogin() {
        Intent intent = new Intent(RegisterActivity.this, LoginActivity.class);
        startActivity(intent);
        finish();
    }

    @SuppressLint("GestureBackNavigation")
    @Override
    public void onBackPressed() {
        super.onBackPressed();
        navigateToLogin();
    }
}
