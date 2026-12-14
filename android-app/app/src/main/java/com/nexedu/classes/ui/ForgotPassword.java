package com.nexedu.classes.ui;

import android.content.Intent;
import android.content.res.Configuration;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Patterns;
import android.widget.LinearLayout;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.nexedu.classes.R;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.google.android.material.textfield.TextInputEditText;

import org.json.JSONObject;

import java.util.Locale;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class ForgotPassword extends AppCompatActivity {

    TextInputEditText etEmail;
    LinearLayout btnSubmit, btnBackToLogin;

    ApiService apiService;
    static String currentLanguage = "en";

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        androidx.core.view.WindowCompat.enableEdgeToEdge(getWindow());
        setContentView(R.layout.activity_forgot);

        apiService = RetrofitClient.getClient().create(ApiService.class);

        initViews();
        handleClicks();
        checkAppLanguage();
    }

    private void initViews() {
        etEmail = findViewById(R.id.etEmail);
        btnSubmit = findViewById(R.id.btnSubmit);
        btnBackToLogin = findViewById(R.id.btnBackToLogin);
    }

    private void handleClicks() {

        btnSubmit.setOnClickListener(v -> {
            String email = etEmail.getText().toString().trim();

            if (!isValidEmail(email)) {
                etEmail.setError("Invalid Email");
                return;
            }

            sendForgotPasswordRequest(email);
        });

        btnBackToLogin.setOnClickListener(v -> {
            startActivity(new Intent(this, LoginActivity.class));
            finish();
        });
    }

    private boolean isValidEmail(String email) {
        return (!TextUtils.isEmpty(email) &&
                Patterns.EMAIL_ADDRESS.matcher(email).matches());
    }

    // -------------------- RESET PASSWORD API --------------------
    private void sendForgotPasswordRequest(String email) {

        Toast.makeText(this, "Sending request...", Toast.LENGTH_SHORT).show();

        apiService.resetPassword(email).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {

                if (!response.isSuccessful() || response.body() == null) {
                    Toast.makeText(ForgotPassword.this,
                            "Server Error!", Toast.LENGTH_SHORT).show();
                    return;
                }

                try {
                    String resp = response.body().string();

                    // If response is not JSON, show it directly
                    if (!resp.trim().startsWith("{")) {
                        Toast.makeText(ForgotPassword.this, resp, Toast.LENGTH_LONG).show();
                        return;
                    }

                    JSONObject json = new JSONObject(resp);

                    String status = json.optString("status", "false");
                    String message = json.optString("msg", "Request processed!");

                    Toast.makeText(ForgotPassword.this, message, Toast.LENGTH_LONG).show();

                    // If successful, go back to login
                    if ("true".equalsIgnoreCase(status)) {
                        new android.os.Handler().postDelayed(() -> {
                            startActivity(new Intent(ForgotPassword.this, LoginActivity.class));
                            finish();
                        }, 2000);
                    }

                } catch (Exception e) {
                    e.printStackTrace();
                    Toast.makeText(ForgotPassword.this,
                            "Something went wrong!", Toast.LENGTH_SHORT).show();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                Toast.makeText(ForgotPassword.this,
                        com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t), Toast.LENGTH_SHORT).show();
            }
        });
    }

    // -------------------- LANGUAGE CHECK API --------------------
    private void checkAppLanguage() {

        apiService.checkLanguage().enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {

                if (!response.isSuccessful() || response.body() == null)
                    return;

                try {
                    String responseString = response.body().string();
                    JSONObject json = new JSONObject(responseString);

                    if (json.getString("status").equalsIgnoreCase("true")) {
                        String serverLang = json.getString("languageName");
                        applyLanguage(serverLang);
                    }

                } catch (Exception e) {
                    e.printStackTrace();
                }
            }

            @Override
            public void onFailure(Call<ResponseBody> call, Throwable t) {
                // Language check failed, continue with default language
            }
        });
    }

    // -------------------- APPLY LANGUAGE --------------------
    private void applyLanguage(String lang) {

        String langCode;

        switch (lang.toLowerCase()) {
            case "arabic":
                langCode = "ar";
                break;
            case "french":
                langCode = "fr";
                break;
            case "german":
                langCode = "de";
                break;
            case "hindi":
                langCode = "hi";
                break;
            case "spanish":
                langCode = "es";
                break;
            default:
                langCode = "en";
        }

        if (!currentLanguage.equals(langCode)) {

            Locale locale = new Locale(langCode);
            Locale.setDefault(locale);

            Configuration config = new Configuration();
            config.setLocale(locale);

            getResources().updateConfiguration(config,
                    getResources().getDisplayMetrics());

            currentLanguage = langCode;
            recreate();
        }
    }
}
