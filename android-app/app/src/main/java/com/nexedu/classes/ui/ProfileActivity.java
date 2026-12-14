package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.app.ProgressDialog;
import android.content.Intent;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.appcompat.widget.SwitchCompat;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.FocusModeManager;
import com.nexedu.classes.utils.OfflineVideoManager;
import com.nexedu.classes.utils.ThemeManager;

import org.json.JSONObject;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class ProfileActivity extends AppCompatActivity {

    private static final String TAG = "ProfileActivity";

    // Views
    private TextView tvLoginEmail, tvPhoneNumber, tvFocusModeStatus, tvDownloadedSummary;
    private EditText etName, etPassword;
    private Button btnUpdate, btnDeleteAllDownloads;
    private SwitchCompat switchDarkMode, switchFocusMode;
    private boolean suppressPrefListeners = false;
    private ProgressDialog progressDialog;

    // Data
    private SharedPref sharedPref;
    private ApiService apiService;
    private ModelLogin.Data studentData;
    private String studentId = "";
    private String batchId = "";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_profile);

        Log.d(TAG, "ProfileActivity started");

        sharedPref = SharedPref.getInstance(this);
        apiService = RetrofitClient.getClient().create(ApiService.class);

        initializeViews();
        loadUserData();
        setupClickListeners();
        setupNavigationBar();
    }

    private void initializeViews() {
        tvLoginEmail = findViewById(R.id.tvLoginEmail);
        tvPhoneNumber = findViewById(R.id.tvPhoneNumber);
        tvFocusModeStatus = findViewById(R.id.tvFocusModeStatus);
        tvDownloadedSummary = findViewById(R.id.tvDownloadedSummary);
        etName = findViewById(R.id.etName);
        etPassword = findViewById(R.id.etPassword);
        btnUpdate = findViewById(R.id.btnUpdate);
        btnDeleteAllDownloads = findViewById(R.id.btnDeleteAllDownloads);
        switchDarkMode = findViewById(R.id.switchDarkMode);
        switchFocusMode = findViewById(R.id.switchFocusMode);

        setupStudyPreferenceToggles();
        setupOfflineDownloadsSection();

        progressDialog = new ProgressDialog(this);
        progressDialog.setMessage("Please wait...");
        progressDialog.setCancelable(false);
    }

    @Override
    protected void onResume() {
        super.onResume();
        syncFocusModeSwitchUi();
        refreshDownloadedSummaryUi();
    }

    private void setupOfflineDownloadsSection() {
        refreshDownloadedSummaryUi();
        if (btnDeleteAllDownloads != null) {
            btnDeleteAllDownloads.setOnClickListener(v -> {
                long[] summary = OfflineVideoManager.getDownloadedSummary(ProfileActivity.this);
                if (summary[0] <= 0) {
                    Toast.makeText(ProfileActivity.this, "No downloaded videos to delete", Toast.LENGTH_SHORT).show();
                    return;
                }
                String sizeLabel = formatBytesReadable(summary[1]);
                new AlertDialog.Builder(ProfileActivity.this)
                        .setTitle("Delete All Downloaded Videos?")
                        .setMessage("This will remove " + summary[0] + " downloaded video" + (summary[0] == 1 ? "" : "s")
                                + " (" + sizeLabel + ") from this device. You can re-download them anytime.")
                        .setPositiveButton("Delete All", (d, w) -> {
                            long[] res = OfflineVideoManager.deleteAllOfflineVideos(ProfileActivity.this);
                            refreshDownloadedSummaryUi();
                            Toast.makeText(ProfileActivity.this,
                                    "Deleted " + res[0] + " video" + (res[0] == 1 ? "" : "s")
                                            + " • Freed " + formatBytesReadable(res[1]),
                                    Toast.LENGTH_LONG).show();
                        })
                        .setNegativeButton("Cancel", null)
                        .show();
            });
        }
    }

    private void refreshDownloadedSummaryUi() {
        long[] summary = OfflineVideoManager.getDownloadedSummary(this);
        long count = summary[0];
        long bytes = summary[1];
        if (tvDownloadedSummary != null) {
            if (count <= 0) {
                tvDownloadedSummary.setText("No downloaded videos on device");
            } else {
                tvDownloadedSummary.setText(count + (count == 1 ? " video • " : " videos • ") + formatBytesReadable(bytes));
            }
        }
        if (btnDeleteAllDownloads != null) {
            btnDeleteAllDownloads.setEnabled(count > 0);
            btnDeleteAllDownloads.setAlpha(count > 0 ? 1.0f : 0.45f);
        }
    }

    private static String formatBytesReadable(long bytes) {
        if (bytes >= 1024L * 1024L * 1024L) {
            return String.format(java.util.Locale.US, "%.2f GB", bytes / (1024.0 * 1024.0 * 1024.0));
        }
        if (bytes >= 1024L * 1024L) {
            return String.format(java.util.Locale.US, "%.1f MB", bytes / (1024.0 * 1024.0));
        }
        if (bytes >= 1024L) {
            return Math.round(bytes / 1024.0) + " KB";
        }
        return bytes + " B";
    }

    private void setupStudyPreferenceToggles() {
        if (switchDarkMode != null) {
            switchDarkMode.setSaveEnabled(false);
            switchDarkMode.setChecked(ThemeManager.isDarkModeEnabled(this));
            switchDarkMode.setOnClickListener(v -> {
                boolean target = switchDarkMode.isChecked();
                v.post(() -> ThemeManager.setDarkMode(ProfileActivity.this, target));
            });
        }
        if (switchFocusMode != null) {
            switchFocusMode.setSaveEnabled(false);
            syncFocusModeSwitchUi();
            switchFocusMode.setOnClickListener(v -> {
                boolean target = switchFocusMode.isChecked();
                FocusModeManager.setFocusMode(ProfileActivity.this, target, this::syncFocusModeSwitchUi);
            });
        }
    }

    private void syncFocusModeSwitchUi() {
        boolean on = FocusModeManager.isFocusModeEnabled(this);
        if (switchFocusMode != null) {
            suppressPrefListeners = true;
            switchFocusMode.setChecked(on);
            suppressPrefListeners = false;
        }
        if (tvFocusModeStatus != null) {
            tvFocusModeStatus.setText(on
                    ? "Active — phone notifications are silenced while you study"
                    : "Optional: silence distracting notifications while studying");
        }
    }

    private void loadUserData() {
        try {
            studentData = sharedPref.getUser(AppConsts.STUDENT_DATA);

            if (studentData == null || studentData.getStudentId() == null) {
                Log.e(TAG, "Student data is null");
                Toast.makeText(this, "Please login again", Toast.LENGTH_SHORT).show();
                navigateToLogin();
                return;
            }

            studentId = studentData.getStudentId();
            batchId = sharedPref.getStringValue(AppConsts.BATCH_ID, "");

            // Set name
            String name = studentData.getFullName();
            if (!TextUtils.isEmpty(name)) {
                etName.setText(name);
            }
            String email = studentData.getUserEmail();
            String mobile = studentData.getMobile();
            if (tvLoginEmail != null) {
                tvLoginEmail.setText(!TextUtils.isEmpty(email) ? email : "Not available");
            }
            if (tvPhoneNumber != null) {
                tvPhoneNumber.setText(!TextUtils.isEmpty(mobile) ? mobile : "Not available");
            }

            Log.d(TAG, "User data loaded: " + name + " (ID: " + studentId + ")");

        } catch (Exception e) {
            Log.e(TAG, "Error loading user data", e);
            Toast.makeText(this, "Error loading profile", Toast.LENGTH_SHORT).show();
        }
    }

    private void setupClickListeners() {
        // Update profile
        btnUpdate.setOnClickListener(v -> updateProfile());

        View cardCourseProgressEntry = findViewById(R.id.cardCourseProgressEntry);
        if (cardCourseProgressEntry != null) {
            cardCourseProgressEntry.setOnClickListener(v -> openCourseProgressScreen());
        }
    }

    private void openCourseProgressScreen() {
        if (TextUtils.isEmpty(batchId) || TextUtils.isEmpty(studentId)) {
            Toast.makeText(this, "Select a batch first", Toast.LENGTH_SHORT).show();
            return;
        }
        String title = sharedPref.getStringValue("selected_batch_name", "");
        Intent intent = new Intent(this, CourseProgressActivity.class);
        intent.putExtra(AppConsts.BATCH_ID, batchId);
        intent.putExtra(AppConsts.STUDENT_ID, studentId);
        intent.putExtra("batch_name", title);
        startActivity(intent);
    }

    private void updateProfile() {
        String name = etName.getText().toString().trim();
        String password = etPassword.getText().toString().trim();

        // Validate name
        if (TextUtils.isEmpty(name)) {
            etName.setError("Name is required");
            etName.requestFocus();
            return;
        }

        // Validate password if entered (optional field)
        if (!TextUtils.isEmpty(password) && password.length() < 6) {
            etPassword.setError("Password must be at least 6 characters");
            etPassword.requestFocus();
            return;
        }

        progressDialog.setMessage("Updating profile...");
        progressDialog.show();

        // Get email and mobile from student data
        String email = studentData.getUserEmail();
        String mobile = studentData.getMobile();

        // Call update profile API with password
        apiService.updateProfileWithPassword(studentId, name, email, mobile, password)
                .enqueue(new Callback<ResponseBody>() {
                    @Override
                    public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
                        progressDialog.dismiss();

                        if (!response.isSuccessful() || response.body() == null) {
                            Toast.makeText(ProfileActivity.this, "Update failed", Toast.LENGTH_SHORT).show();
                            return;
                        }

                        try {
                            String jsonStr = response.body().string();
                            Log.d(TAG, "Update profile response: " + jsonStr);

                            // Handle non-JSON response
                            if (!jsonStr.trim().startsWith("{")) {
                                Toast.makeText(ProfileActivity.this, jsonStr, Toast.LENGTH_LONG).show();
                                return;
                            }

                            JSONObject json = new JSONObject(jsonStr);
                            String status = json.optString("status", "false");
                            String message = json.optString("msg",
                                    json.optString("message", "Profile updated!"));

                            boolean isSuccess = status.equalsIgnoreCase("true") || status.equals("1");

                            if (isSuccess) {
                                // Update local data
                                studentData.setFullName(name);
                                if (!TextUtils.isEmpty(password)) {
                                    studentData.setPassword(password);
                                }
                                sharedPref.setUser(AppConsts.STUDENT_DATA, studentData);

                                // Clear password field after successful update
                                etPassword.setText("");

                                Toast.makeText(ProfileActivity.this,
                                        "Profile updated successfully", Toast.LENGTH_SHORT).show();
                            } else {
                                Toast.makeText(ProfileActivity.this, message, Toast.LENGTH_SHORT).show();
                            }

                        } catch (Exception e) {
                            Log.e(TAG, "Error parsing update response", e);
                            Toast.makeText(ProfileActivity.this,
                                    "Something went wrong", Toast.LENGTH_SHORT).show();
                        }
                    }

                    @Override
                    public void onFailure(Call<ResponseBody> call, Throwable t) {
                        progressDialog.dismiss();
                        Log.e(TAG, "Update profile failed", t);
                        Toast.makeText(ProfileActivity.this,
                                com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_SHORT).show();
                    }
                });
    }

    private void navigateToLogin() {
        Intent intent = new Intent(this, LoginActivity.class);
        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(intent);
        finish();
    }

    private void setupNavigationBar() {
        LinearLayout navHome = findViewById(R.id.navHome);
        LinearLayout navBatches = findViewById(R.id.navBatches);
        LinearLayout navLibrary = findViewById(R.id.navLibrary);
        LinearLayout navProfile = findViewById(R.id.navProfile);

        if (navHome != null) {
            navHome.setOnClickListener(v -> {
                if (!TextUtils.isEmpty(batchId)) {
                    Intent intent = new Intent(this, HomeActivity.class);
                    intent.putExtra(AppConsts.BATCH_ID, batchId);
                    startActivity(intent);
                    finish();
                } else {
                    Intent intent = new Intent(this, MainActivity.class);
                    startActivity(intent);
                    finish();
                }
            });
        }

        if (navBatches != null) {
            navBatches.setOnClickListener(v -> {
                if (!TextUtils.isEmpty(batchId)) {
                    Intent intent = new Intent(this, VideosActivity.class);
                    intent.putExtra(AppConsts.BATCH_ID, batchId);
                    startActivity(intent);
                } else {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                }
            });
        }

        if (navLibrary != null) {
            navLibrary.setOnClickListener(v -> {
                if (!TextUtils.isEmpty(batchId)) {
                    Intent intent = new Intent(this, LibraryActivity.class);
                    intent.putExtra(AppConsts.BATCH_ID, batchId);
                    startActivity(intent);
                } else {
                    Toast.makeText(this, "Please select a batch first", Toast.LENGTH_SHORT).show();
                }
            });
        }

        if (navProfile != null) {
            navProfile.setOnClickListener(v ->
                    Toast.makeText(this, "Already on Profile", Toast.LENGTH_SHORT).show()
            );
        }
    }

    @SuppressLint("GestureBackNavigation")
    @Override
    public void onBackPressed() {
        super.onBackPressed();
        if (!TextUtils.isEmpty(batchId)) {
            Intent intent = new Intent(this, HomeActivity.class);
            intent.putExtra(AppConsts.BATCH_ID, batchId);
            startActivity(intent);
        } else {
            Intent intent = new Intent(this, MainActivity.class);
            startActivity(intent);
        }
        finish();
    }
}
