package com.nexedu.classes.ui;

import android.graphics.Color;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.view.ViewGroup;
import android.view.Window;
import android.view.WindowManager;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.DeviceFormFactor;
import com.nexedu.classes.utils.OfflineVideoManager;
import com.rajat.pdfviewer.PdfRendererView;

import org.json.JSONObject;

import javax.crypto.Cipher;
import javax.crypto.spec.IvParameterSpec;
import javax.crypto.spec.SecretKeySpec;

import java.io.BufferedInputStream;
import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

public class PdfViewerActivity extends AppCompatActivity {

    private static final String TAG = "PdfViewerActivity";

    private PdfRendererView pdfRendererView;
    private ProgressBar progressBar;
    private TextView tvTitle, tvError;
    private ImageView imgBack;
    private View layoutError, watermarkOverlay, headerBar;
    private FrameLayout pdfContainer;

    // Watermark TextViews
    private TextView tvWatermarkCenter, tvWatermarkTop, tvWatermarkBottom,
            tvWatermarkLeft, tvWatermarkRight, tvWatermarkTopLeft, tvWatermarkTopRight,
            tvWatermarkBottomLeft, tvWatermarkBottomRight;

    private SharedPref sharedPref;
    private String pdfUrl = "";
    private String pdfTitle = "";
    private String enrollmentId = "";
    private String materialType = "";
    private String itemId = "";
    private String batchId = "";
    private String streamAuth = "";
    private boolean encMode = false;
    private String decKey = "";
    private String decIv = "";

    private ExecutorService executorService;
    private int headerBaseTopPadding;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        WindowCompat.enableEdgeToEdge(getWindow());
        DeviceFormFactor.applyDefaultOrientation(this);

        setupWindow();
        setContentView(R.layout.activity_pdf_viewer);

        sharedPref = SharedPref.getInstance(this);
        executorService = Executors.newSingleThreadExecutor();

        initializeViews();
        headerBar.post(this::applyStatusBarPadding);
        loadUserData();
        setupClickListeners();
        setupWatermarks();
        disableWatermarkInteraction();

        pdfContainer.postDelayed(this::loadPdf, 300);
    }

    private void setupWindow() {
        Window window = getWindow();
        window.addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        WindowInsetsControllerCompat insetsController =
                WindowCompat.getInsetsController(window, window.getDecorView());
        if (insetsController != null) {
            insetsController.setAppearanceLightStatusBars(true);
        }
    }

    private void applyStatusBarPadding() {
        if (headerBar == null) {
            return;
        }

        ViewCompat.setOnApplyWindowInsetsListener(headerBar, (view, insets) -> {
            int statusBarHeight = insets.getInsets(WindowInsetsCompat.Type.statusBars()).top;
            view.setPadding(
                    view.getPaddingLeft(),
                    headerBaseTopPadding + statusBarHeight,
                    view.getPaddingRight(),
                    view.getPaddingBottom()
            );
            Log.d(TAG, "✅ Applied status bar padding: " + statusBarHeight + "px");
            return insets;
        });
        ViewCompat.requestApplyInsets(headerBar);
    }

    private void initializeViews() {
        headerBar = findViewById(R.id.headerBar);
        if (headerBar != null) {
            headerBaseTopPadding = headerBar.getPaddingTop();
        }
        pdfContainer = findViewById(R.id.pdfContainer);
        pdfRendererView = findViewById(R.id.pdfRendererView);
        progressBar = findViewById(R.id.progressBar);
        tvTitle = findViewById(R.id.tvTitle);
        tvError = findViewById(R.id.tvError);
        imgBack = findViewById(R.id.imgBack);
        layoutError = findViewById(R.id.layoutError);
        watermarkOverlay = findViewById(R.id.watermarkOverlay);

        // Initialize all watermark TextViews
        tvWatermarkCenter = findViewById(R.id.tvWatermarkCenter);
        tvWatermarkTop = findViewById(R.id.tvWatermarkTop);
        tvWatermarkBottom = findViewById(R.id.tvWatermarkBottom);
        tvWatermarkLeft = findViewById(R.id.tvWatermarkLeft);
        tvWatermarkRight = findViewById(R.id.tvWatermarkRight);
        tvWatermarkTopLeft = findViewById(R.id.tvWatermarkTopLeft);
        tvWatermarkTopRight = findViewById(R.id.tvWatermarkTopRight);
        tvWatermarkBottomLeft = findViewById(R.id.tvWatermarkBottomLeft);
        tvWatermarkBottomRight = findViewById(R.id.tvWatermarkBottomRight);

        Log.d(TAG, "✅ All views initialized");
    }

    private void loadUserData() {
        if (getIntent() != null) {
            pdfUrl = getIntent().getStringExtra("pdf_url");
            pdfTitle = getIntent().getStringExtra("pdf_title");
            String mt = getIntent().getStringExtra("material_type");
            String iid = getIntent().getStringExtra("item_id");
            String bid = getIntent().getStringExtra("batch_id");
            String sa = getIntent().getStringExtra("stream_auth");
            String dk = getIntent().getStringExtra("dec_key");
            String di = getIntent().getStringExtra("dec_iv");
            materialType = mt != null ? mt : "";
            itemId = iid != null ? iid : "";
            batchId = bid != null ? bid : "";
            streamAuth = sa != null ? sa : "";
            encMode = getIntent().getBooleanExtra("enc_mode", false);
            decKey = dk != null ? dk : "";
            decIv = di != null ? di : "";
        }

        // Get enrollment ID from user data
        ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
        if (userData != null && !TextUtils.isEmpty(userData.getEnrollmentId())) {
            enrollmentId = userData.getEnrollmentId();
            Log.d(TAG, "✅ Got enrollment ID from userData: " + enrollmentId);
        }

        // Fallback to shared preferences
        if (TextUtils.isEmpty(enrollmentId)) {
            enrollmentId = sharedPref.getStringValue("enrollment_id", "");
            Log.d(TAG, "ℹ️ Got enrollment ID from SharedPref: " + enrollmentId);
        }

        // Final fallback
        if (TextUtils.isEmpty(enrollmentId)) {
            enrollmentId = "STUDENT";
            Log.w(TAG, "⚠️ No enrollment ID found, using default: " + enrollmentId);
        }

        if (tvTitle != null && !TextUtils.isEmpty(pdfTitle)) {
            tvTitle.setText(pdfTitle);
        }

        Log.d(TAG, "PDF URL: " + pdfUrl);
        Log.d(TAG, "Enrollment ID for watermark: " + enrollmentId);
    }

    private void setupClickListeners() {
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> finish());
        }
    }

    private void setupWatermarks() {
        Log.d(TAG, "Setting up balanced watermark system: " + enrollmentId);

        // Set enrollment ID on all watermark TextViews
        if (tvWatermarkCenter != null) tvWatermarkCenter.setText(enrollmentId);
        if (tvWatermarkTop != null) tvWatermarkTop.setText(enrollmentId);
        if (tvWatermarkBottom != null) tvWatermarkBottom.setText(enrollmentId);
        if (tvWatermarkLeft != null) tvWatermarkLeft.setText(enrollmentId);
        if (tvWatermarkRight != null) tvWatermarkRight.setText(enrollmentId);
        if (tvWatermarkTopLeft != null) tvWatermarkTopLeft.setText(enrollmentId);
        if (tvWatermarkTopRight != null) tvWatermarkTopRight.setText(enrollmentId);
        if (tvWatermarkBottomLeft != null) tvWatermarkBottomLeft.setText(enrollmentId);
        if (tvWatermarkBottomRight != null) tvWatermarkBottomRight.setText(enrollmentId);

        Log.d(TAG, "✅ 9 watermarks configured with: " + enrollmentId);
        Log.d(TAG, "   - 1 large center (6% opacity)");
        Log.d(TAG, "   - 4 diagonal positions (5% opacity)");
        Log.d(TAG, "   - 4 corner markers (12% opacity)");
    }

    private void disableWatermarkInteraction() {
        if (watermarkOverlay != null) {
            watermarkOverlay.setClickable(false);
            watermarkOverlay.setFocusable(false);
            watermarkOverlay.setFocusableInTouchMode(false);
            watermarkOverlay.setOnTouchListener((v, event) -> false);

            Log.d(TAG, "✅ Watermark overlay non-interactive");
        }
    }

    private void loadPdf() {
        if (TextUtils.isEmpty(pdfUrl)) {
            showError("PDF URL is missing");
            return;
        }

        showProgress();
        Log.d(TAG, "🔄 Starting PDF load process...");

        executorService.execute(() -> {
            try {
                File downloadedPdf = downloadPdfFromUrl(pdfUrl);

                if (downloadedPdf != null && downloadedPdf.exists()) {
                    Log.d(TAG, "✅ PDF file ready, size: " + downloadedPdf.length() + " bytes");

                    runOnUiThread(() -> {
                        try {
                            Log.d(TAG, "📱 Initializing PDF viewer");

                            if (pdfRendererView.getLayoutParams() == null) {
                                FrameLayout.LayoutParams params = new FrameLayout.LayoutParams(
                                        ViewGroup.LayoutParams.MATCH_PARENT,
                                        ViewGroup.LayoutParams.MATCH_PARENT
                                );
                                pdfRendererView.setLayoutParams(params);
                            }

                            pdfRendererView.setVisibility(View.VISIBLE);
                            pdfRendererView.setBackgroundColor(Color.WHITE);
                            pdfRendererView.requestLayout();

                            pdfRendererView.setStatusListener(new PdfRendererView.StatusCallBack() {
                                @Override
                                public void onPdfLoadStart() {
                                    Log.d(TAG, "🔄 PDF loading started");
                                }

                                @Override
                                public void onPdfLoadProgress(int progress, long downloadedBytes, @Nullable Long totalBytes) {
                                    Log.d(TAG, "📊 Progress: " + progress + "%");
                                }

                                @Override
                                public void onPdfLoadSuccess(@NonNull String absolutePath) {
                                    Log.d(TAG, "✅ PDF loaded successfully!");
                                    finalizeDisplay();
                                }

                                @Override
                                public void onError(Throwable t) {
                                    Log.e(TAG, "❌ Error loading PDF", t);
                                    showError(com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(t, "Unable to open this PDF right now. Please try again."));
                                }

                                @Override
                                public void onPageChanged(int currentPage, int totalPages) {
                                    Log.d(TAG, "📄 Page: " + currentPage + "/" + totalPages);
                                }
                            });

                            pdfRendererView.initWithFile(downloadedPdf);

                            // Timeout fallback
                            pdfRendererView.postDelayed(() -> {
                                Log.d(TAG, "⏰ Timeout - forcing display");
                                finalizeDisplay();
                            }, 1500);

                        } catch (Exception e) {
                            Log.e(TAG, "❌ Exception initializing PDF viewer", e);
                            showError(com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(e, "Unable to open this PDF right now. Please try again."));
                        }
                    });
                } else {
                    Log.e(TAG, "❌ Downloaded PDF file is null or doesn't exist");
                    runOnUiThread(() -> showError("Failed to download PDF"));
                }
            } catch (Exception e) {
                Log.e(TAG, "❌ Error in PDF processing", e);
                runOnUiThread(() -> showError(com.nexedu.classes.utils.NetworkErrorHelper.friendlyMessage(e, "Unable to open this PDF right now. Please try again.")));
            }
        });
    }

    private void finalizeDisplay() {
        runOnUiThread(() -> {
            if (progressBar != null) progressBar.setVisibility(View.GONE);
            if (layoutError != null) layoutError.setVisibility(View.GONE);

            if (pdfRendererView != null) {
                pdfRendererView.setVisibility(View.VISIBLE);
                pdfRendererView.setBackgroundColor(Color.WHITE);
                pdfRendererView.bringToFront();
                pdfRendererView.requestLayout();
                pdfRendererView.invalidate();
            }

            if (watermarkOverlay != null) {
                watermarkOverlay.setVisibility(View.VISIBLE);
                watermarkOverlay.bringToFront();
                watermarkOverlay.setClickable(false);
                watermarkOverlay.setFocusable(false);
            }

            if (pdfContainer != null) {
                pdfContainer.requestLayout();
                pdfContainer.invalidate();
            }

            Log.d(TAG, "✅ PDF display complete with watermark: " + enrollmentId);
        });
    }

    private String resolvePdfCacheKey(String urlString) {
        if (!TextUtils.isEmpty(materialType) && !TextUtils.isEmpty(itemId)) {
            return "gd_" + materialType + "_" + itemId;
        }
        try {
            if (urlString != null && urlString.contains("gdrive_material/")) {
                String after = urlString.substring(urlString.indexOf("gdrive_material/") + "gdrive_material/".length());
                int q = after.indexOf('?');
                if (q > 0) after = after.substring(0, q);
                int dot = after.indexOf('.');
                if (dot > 0) {
                    String b64 = after.substring(0, dot).replace('-', '+').replace('_', '/');
                    while (b64.length() % 4 != 0) b64 += "=";
                    String jsonStr = new String(android.util.Base64.decode(b64, android.util.Base64.DEFAULT), java.nio.charset.StandardCharsets.UTF_8);
                    org.json.JSONObject obj = new org.json.JSONObject(jsonStr);
                    String m = obj.optString("m", "");
                    long id = obj.optLong("i", 0);
                    if (!m.isEmpty() && id > 0) {
                        return "gd_" + m + "_" + id;
                    }
                }
            }
        } catch (Exception ignored) {}
        return "pdf_" + Integer.toHexString(urlString != null ? urlString.hashCode() : 0);
    }

    private File downloadPdfFromUrl(String urlString) {
        File pdfFile = null;
        File tempFile = null;
        InputStream inputStream = null;
        FileOutputStream fileOutputStream = null;

        try {
            File cacheDir = new File(getCacheDir(), "pdf_cache");
            if (!cacheDir.exists()) cacheDir.mkdirs();
            pdfFile = new File(cacheDir, resolvePdfCacheKey(urlString) + ".pdf");
            if (pdfFile.exists() && pdfFile.length() > 1024) {
                Log.d(TAG, "✅ Loaded PDF from local cache: " + (pdfFile.length() / 1024) + " KB");
                return pdfFile;
            }

            String curUrl = urlString;
            String curAuth = streamAuth;
            boolean curEnc = encMode;
            String curKey = decKey;
            String curIv = decIv;

            for (int attempt = 0; attempt < 2; attempt++) {
                Log.d(TAG, "📥 Downloading PDF (attempt " + (attempt + 1) + ")...");

                URL url = new URL(curUrl);
                HttpURLConnection urlConnection = (HttpURLConnection) url.openConnection();
                urlConnection.setRequestMethod("GET");
                if (!TextUtils.isEmpty(curAuth)) {
                    urlConnection.setRequestProperty("Authorization", curAuth);
                } else {
                    urlConnection.setRequestProperty("X-NexEdu-Client", "android");
                }
                urlConnection.setInstanceFollowRedirects(true);
                urlConnection.setConnectTimeout(30000);
                urlConnection.setReadTimeout(30000);
                urlConnection.connect();

                int responseCode = urlConnection.getResponseCode();
                Log.d(TAG, "📡 Response: " + responseCode);

                if (responseCode == 401 && attempt == 0 && !TextUtils.isEmpty(materialType) && !TextUtils.isEmpty(itemId)) {
                    urlConnection.disconnect();
                    JSONObject fresh = OfflineVideoManager.fetchMaterialAccessSync(this, batchId, materialType, itemId);
                    if (fresh != null) {
                        String fu = fresh.optString("streamUrl", "");
                        if (!TextUtils.isEmpty(fu)) curUrl = fu;
                        JSONObject fh = fresh.optJSONObject("streamHeaders");
                        if (fh != null) curAuth = fh.optString("Authorization", curAuth);
                        curEnc = fresh.optBoolean("encrypted", curEnc);
                        curKey = fresh.optString("decKey", curKey);
                        curIv = fresh.optString("decIv", curIv);
                        continue;
                    }
                }

                if (responseCode == 200) {
                    Cipher ctrCipher = null;
                    if (curEnc && !TextUtils.isEmpty(curKey) && curKey.length() == 64 && !TextUtils.isEmpty(curIv) && curIv.length() == 32) {
                        try {
                            ctrCipher = Cipher.getInstance("AES/CTR/NoPadding");
                            ctrCipher.init(
                                    Cipher.DECRYPT_MODE,
                                    new SecretKeySpec(OfflineVideoManager.hexToBytes(curKey), "AES"),
                                    new IvParameterSpec(OfflineVideoManager.hexToBytes(curIv))
                            );
                        } catch (Exception ce) {
                            Log.e(TAG, "❌ Failed to initialize PDF AES cipher", ce);
                            urlConnection.disconnect();
                            return null;
                        }
                    }

                    long contentLen = urlConnection.getContentLengthLong();
                    inputStream = new BufferedInputStream(urlConnection.getInputStream());
                    tempFile = new File(cacheDir, resolvePdfCacheKey(urlString) + ".tmp");
                    fileOutputStream = new FileOutputStream(tempFile);

                    byte[] buffer = new byte[16384];
                    int bytesRead;
                    long totalBytes = 0;
                    int lastPct = -1;

                    while ((bytesRead = inputStream.read(buffer)) != -1) {
                        if (ctrCipher != null) {
                            byte[] plain = ctrCipher.update(buffer, 0, bytesRead);
                            if (plain != null && plain.length > 0) {
                                fileOutputStream.write(plain);
                            }
                        } else {
                            fileOutputStream.write(buffer, 0, bytesRead);
                        }
                        totalBytes += bytesRead;
                        if (contentLen > 0 && tvTitle != null) {
                            int pct = (int) Math.min(99, (totalBytes * 100L) / contentLen);
                            if (pct != lastPct && (pct % 5 == 0 || pct == 99)) {
                                lastPct = pct;
                                final String baseTitle = TextUtils.isEmpty(pdfTitle) ? "Document" : pdfTitle;
                                runOnUiThread(() -> {
                                    if (tvTitle != null) tvTitle.setText(baseTitle + " (" + pct + "%)");
                                });
                            }
                        }
                    }
                    if (ctrCipher != null) {
                        try {
                            byte[] tail = ctrCipher.doFinal();
                            if (tail != null && tail.length > 0) {
                                fileOutputStream.write(tail);
                            }
                        } catch (Exception ignored) {}
                    }

                    fileOutputStream.flush();
                    fileOutputStream.close();
                    fileOutputStream = null;

                    if (pdfFile.exists()) pdfFile.delete();
                    if (!tempFile.renameTo(pdfFile)) {
                        pdfFile = tempFile;
                    }
                    if (tvTitle != null && !TextUtils.isEmpty(pdfTitle)) {
                        runOnUiThread(() -> tvTitle.setText(pdfTitle));
                    }
                    Log.d(TAG, "✅ Downloaded & cached: " + (totalBytes / 1024) + " KB");
                } else {
                    pdfFile = null;
                }
                break;
            }

        } catch (IOException e) {
            Log.e(TAG, "❌ Download error", e);
            if (tempFile != null && tempFile.exists()) tempFile.delete();
            pdfFile = null;
        } finally {
            try {
                if (inputStream != null) inputStream.close();
                if (fileOutputStream != null) fileOutputStream.close();
            } catch (IOException e) {
                Log.e(TAG, "Error closing streams", e);
            }
        }

        return pdfFile;
    }

    private void showProgress() {
        runOnUiThread(() -> {
            if (progressBar != null) progressBar.setVisibility(View.VISIBLE);
            if (pdfRendererView != null) pdfRendererView.setVisibility(View.GONE);
            if (layoutError != null) layoutError.setVisibility(View.GONE);
            if (watermarkOverlay != null) watermarkOverlay.setVisibility(View.GONE);
        });
    }

    private void showError(String message) {
        runOnUiThread(() -> {
            if (progressBar != null) progressBar.setVisibility(View.GONE);
            if (pdfRendererView != null) pdfRendererView.setVisibility(View.GONE);
            if (watermarkOverlay != null) watermarkOverlay.setVisibility(View.GONE);

            if (layoutError != null) layoutError.setVisibility(View.VISIBLE);
            if (tvError != null) {
                tvError.setText(message);
                tvError.setVisibility(View.VISIBLE);
            }

            Toast.makeText(PdfViewerActivity.this, message, Toast.LENGTH_LONG).show();
        });
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();

        if (executorService != null && !executorService.isShutdown()) {
            executorService.shutdown();
        }

        cleanupTempFiles();
    }

    private void cleanupTempFiles() {
        try {
            File cacheDir = getCacheDir();
            if (cacheDir != null && cacheDir.exists()) {
                File[] files = cacheDir.listFiles((dir, name) -> name.startsWith("temp_pdf_"));
                if (files != null) {
                    for (File file : files) {
                        if (file.exists()) file.delete();
                    }
                }
            }
        } catch (Exception e) {
            Log.e(TAG, "Error cleaning up", e);
        }
    }
}
