package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.Context;
import android.content.Intent;
import android.content.pm.ActivityInfo;
import android.content.res.Configuration;
import android.graphics.Color;
import android.os.Bundle;
import android.text.TextUtils;
import android.util.Log;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.view.WindowManager;
import android.webkit.JavascriptInterface;
import android.webkit.PermissionRequest;
import android.webkit.WebChromeClient;
import android.webkit.WebResourceRequest;
import android.webkit.WebResourceResponse;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;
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
import androidx.appcompat.app.AppCompatActivity;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.OfflineVideoManager;
import com.rajat.pdfviewer.PdfRendererView;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.File;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Google Meet style LiveKit HD classroom viewer for Android students:
 * - Student Mic toggle (audio only, camera never published)
 * - In-call Chat drawer (LiveKit DataChannel)
 * - Split-Screen Books / Notes / Homework PDF viewer (same as Jitsi)
 * - Rotate, FLAG_SECURE, FLAG_KEEP_SCREEN_ON, student watermark
 */
public class LiveKitClassroomActivity extends AppCompatActivity {

    private static final String TAG = "LiveKitClassroom";
    public static final String EXTRA_WS_URL = "extra_ws_url";
    public static final String EXTRA_TOKEN = "extra_token";
    public static final String EXTRA_TITLE = "extra_title";
    public static final String EXTRA_DISPLAY_NAME = "extra_display_name";
    public static final String EXTRA_BATCH_ID = "extra_batch_id";

    private WebView webView;
    private LinearLayout workspace;
    private FrameLayout stageContainer;
    private LinearLayout splitPdfPane;
    private TextView tabBooks, tabNotes, tabHomework, btnClosePdf;
    private Spinner spinnerPdf;
    private PdfRendererView pdfRendererView;
    private ProgressBar pdfProgress;
    private TextView tvPdfEmpty, tvPdfWatermark;

    private boolean isSplitPdfOpen = false;
    private boolean materialsLoaded = false;
    private String activeSplitKind = "books";
    private String studentId = "";
    private String batchId = "";

    private final List<SplitPdfItem> splitBooks = new ArrayList<>();
    private final List<SplitPdfItem> splitNotes = new ArrayList<>();
    private final List<SplitPdfItem> splitHomeworks = new ArrayList<>();
    private final List<SplitPdfItem> displayedItems = new ArrayList<>();
    private final ExecutorService pdfExecutor = Executors.newSingleThreadExecutor();

    private static class SplitPdfItem {
        final String title;
        String url;
        final String materialType;
        final String itemId;
        String streamAuth;
        boolean encrypted;
        String decKey;
        String decIv;

        SplitPdfItem(String title, String url, String materialType, String itemId, String streamAuth, boolean encrypted, String decKey, String decIv) {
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
        public String toString() { return title; }
    }

    public static Intent createIntent(Context context, String wsUrl, String token, String title, String displayName) {
        return createIntent(context, wsUrl, token, title, displayName, "");
    }

    public static Intent createIntent(Context context, String wsUrl, String token, String title, String displayName, String batchId) {
        Intent intent = new Intent(context, LiveKitClassroomActivity.class);
        intent.putExtra(EXTRA_WS_URL, wsUrl);
        intent.putExtra(EXTRA_TOKEN, token);
        intent.putExtra(EXTRA_TITLE, title);
        intent.putExtra(EXTRA_DISPLAY_NAME, displayName);
        intent.putExtra(EXTRA_BATCH_ID, batchId != null ? batchId : "");
        return intent;
    }

    @SuppressLint("SetJavaScriptEnabled")
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE | WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);

        String wsUrl = getIntent().getStringExtra(EXTRA_WS_URL);
        String token = getIntent().getStringExtra(EXTRA_TOKEN);
        String title = getIntent().getStringExtra(EXTRA_TITLE);
        String displayName = getIntent().getStringExtra(EXTRA_DISPLAY_NAME);
        batchId = getIntent().getStringExtra(EXTRA_BATCH_ID);

        try {
            ModelLogin.Data sd = SharedPref.getInstance(this).getUser(AppConsts.STUDENT_DATA);
            if (sd != null && sd.getStudentId() != null) studentId = sd.getStudentId();
            if (TextUtils.isEmpty(batchId)) {
                String fb = SharedPref.getInstance(this).getStringValue(AppConsts.BATCH_ID, "");
                if (!TextUtils.isEmpty(fb)) batchId = fb.replace("\"", "").replace("[", "").replace("]", "").trim();
            }
        } catch (Exception ignored) {}

        if (TextUtils.isEmpty(wsUrl) || TextUtils.isEmpty(token)) {
            Toast.makeText(this, "Live class session could not be opened.", Toast.LENGTH_SHORT).show();
            finish();
            return;
        }
        if (TextUtils.isEmpty(title)) title = "Live Class";
        if (TextUtils.isEmpty(displayName)) displayName = "Student";

        workspace = new LinearLayout(this);
        workspace.setOrientation(LinearLayout.VERTICAL);
        workspace.setBackgroundColor(Color.parseColor("#202124"));

        stageContainer = new FrameLayout(this);
        stageContainer.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));
        webView = new WebView(this);
        webView.setBackgroundColor(Color.parseColor("#202124"));
        stageContainer.addView(webView, new FrameLayout.LayoutParams(
                ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT));

        splitPdfPane = (LinearLayout) LayoutInflater.from(this)
                .inflate(R.layout.layout_live_split_pdf_pane, workspace, false);

        workspace.addView(stageContainer);
        workspace.addView(splitPdfPane);
        setContentView(workspace);

        initPdfViews();

        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true);
        settings.setDomStorageEnabled(true);
        settings.setMediaPlaybackRequiresUserGesture(false);
        settings.setAllowFileAccess(false);
        settings.setAllowContentAccess(false);

        webView.setWebViewClient(new WebViewClient() {
            @Nullable
            @Override
            public WebResourceResponse shouldInterceptRequest(WebView view, WebResourceRequest request) {
                String u = request != null && request.getUrl() != null ? request.getUrl().toString() : "";
                if (u.contains("/assets/livekit-client.umd.min.js")) {
                    try {
                        InputStream is = getAssets().open("livekit-client.umd.min.js");
                        return new WebResourceResponse("application/javascript", "UTF-8", is);
                    } catch (Exception ignored) {}
                }
                return super.shouldInterceptRequest(view, request);
            }
        });
        webView.setWebChromeClient(new WebChromeClient() {
            @Override
            public void onPermissionRequest(final PermissionRequest request) {
                runOnUiThread(() -> request.grant(request.getResources()));
            }
        });

        webView.addJavascriptInterface(new Bridge(), "AndroidLiveKit");
        String html = buildClassroomHtml(wsUrl, token, title, displayName);
        webView.loadDataWithBaseURL("https://live.classbackupapp.in/", html, "text/html", "UTF-8", null);
    }

    private void initPdfViews() {
        tabBooks = splitPdfPane.findViewById(R.id.tabLiveSplitBooks);
        tabNotes = splitPdfPane.findViewById(R.id.tabLiveSplitNotes);
        tabHomework = splitPdfPane.findViewById(R.id.tabLiveSplitHomework);
        btnClosePdf = splitPdfPane.findViewById(R.id.btnCloseLiveSplitPdf);
        spinnerPdf = splitPdfPane.findViewById(R.id.spinnerLiveSplitPdf);
        pdfRendererView = splitPdfPane.findViewById(R.id.liveSplitPdfRendererView);
        pdfProgress = splitPdfPane.findViewById(R.id.liveSplitPdfProgress);
        tvPdfEmpty = splitPdfPane.findViewById(R.id.tvLiveSplitPdfEmpty);
        tvPdfWatermark = splitPdfPane.findViewById(R.id.tvLiveSplitPdfWatermark);

        if (tvPdfWatermark != null) {
            try {
                ModelLogin.Data sd = SharedPref.getInstance(this).getUser(AppConsts.STUDENT_DATA);
                tvPdfWatermark.setText((sd != null && !TextUtils.isEmpty(sd.getMobile())) ? sd.getMobile() : "Student");
            } catch (Exception ignored) {}
        }

        if (tabBooks != null) tabBooks.setOnClickListener(v -> switchKind("books"));
        if (tabNotes != null) tabNotes.setOnClickListener(v -> switchKind("notes"));
        if (tabHomework != null) tabHomework.setOnClickListener(v -> switchKind("homeworks"));
        if (btnClosePdf != null) btnClosePdf.setOnClickListener(v -> { if (isSplitPdfOpen) togglePdfSplit(); });

        if (spinnerPdf != null) {
            spinnerPdf.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
                @Override
                public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                    if (position >= 0 && position < displayedItems.size()) {
                        loadPdfItem(displayedItems.get(position));
                    }
                }
                @Override public void onNothingSelected(AdapterView<?> parent) {}
            });
        }
    }

    private void togglePdfSplit() {
        isSplitPdfOpen = !isSplitPdfOpen;
        applySplitLayout(getResources().getConfiguration().orientation == Configuration.ORIENTATION_LANDSCAPE);
        if (isSplitPdfOpen && !materialsLoaded) {
            fetchStudyMaterials();
        }
    }

    private void applySplitLayout(boolean isLandscape) {
        if (workspace == null || stageContainer == null || splitPdfPane == null) return;
        if (!isSplitPdfOpen) {
            workspace.setOrientation(LinearLayout.VERTICAL);
            stageContainer.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 1f));
            splitPdfPane.setVisibility(View.GONE);
            return;
        }
        splitPdfPane.setVisibility(View.VISIBLE);
        if (isLandscape) {
            workspace.setOrientation(LinearLayout.HORIZONTAL);
            stageContainer.setLayoutParams(new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.MATCH_PARENT, 0.55f));
            splitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(0, ViewGroup.LayoutParams.MATCH_PARENT, 0.45f));
        } else {
            workspace.setOrientation(LinearLayout.VERTICAL);
            stageContainer.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 0.42f));
            splitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(ViewGroup.LayoutParams.MATCH_PARENT, 0, 0.58f));
        }
    }

    @Override
    public void onConfigurationChanged(@NonNull Configuration newConfig) {
        super.onConfigurationChanged(newConfig);
        applySplitLayout(newConfig.orientation == Configuration.ORIENTATION_LANDSCAPE);
    }

    private void switchKind(String kind) {
        activeSplitKind = kind;
        int activeBg = 0xFF2563EB, idleBg = 0xFF334155;
        if (tabBooks != null) tabBooks.setBackgroundColor("books".equals(kind) ? activeBg : idleBg);
        if (tabNotes != null) tabNotes.setBackgroundColor("notes".equals(kind) ? activeBg : idleBg);
        if (tabHomework != null) tabHomework.setBackgroundColor("homeworks".equals(kind) ? activeBg : idleBg);
        displayedItems.clear();
        if ("books".equals(kind)) displayedItems.addAll(splitBooks);
        else if ("notes".equals(kind)) displayedItems.addAll(splitNotes);
        else displayedItems.addAll(splitHomeworks);
        if (spinnerPdf == null) return;
        ArrayAdapter<SplitPdfItem> adapter = new ArrayAdapter<>(this, R.layout.spinner_split_pdf_item, displayedItems);
        adapter.setDropDownViewResource(R.layout.spinner_split_pdf_dropdown);
        spinnerPdf.setAdapter(adapter);
        if (displayedItems.isEmpty()) {
            if (tvPdfEmpty != null) { tvPdfEmpty.setText("No PDFs available in this tab."); tvPdfEmpty.setVisibility(View.VISIBLE); }
            if (pdfRendererView != null) pdfRendererView.setVisibility(View.GONE);
        } else if (tvPdfEmpty != null) tvPdfEmpty.setVisibility(View.GONE);
    }

    private void fetchStudyMaterials() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) return;
        if (pdfProgress != null) pdfProgress.setVisibility(View.VISIBLE);
        pdfExecutor.execute(() -> {
            try {
                String authToken = SharedPref.getInstance(this).getStringValue(AppConsts.TOKEN, "");
                String q = "student_id=" + URLEncoder.encode(studentId, "UTF-8")
                        + "&batch_id=" + URLEncoder.encode(batchId, "UTF-8")
                        + "&token=" + URLEncoder.encode(authToken, "UTF-8");
                String bnpJson = httpGetString(AppConsts.BASE_URL + "Home/list_book_notes_paper?" + q);
                String hwJson = httpGetString(AppConsts.BASE_URL + "Home/homework_list?" + q);
                List<SplitPdfItem> booksTmp = new ArrayList<>(), notesTmp = new ArrayList<>(), hwTmp = new ArrayList<>();
                if (!TextUtils.isEmpty(bnpJson)) {
                    JSONObject obj = new JSONObject(bnpJson);
                    parsePdfArray(obj.optJSONArray("bookPdf"), booksTmp, "book");
                    parsePdfArray(obj.optJSONArray("notesPdf"), notesTmp, "notes");
                }
                if (!TextUtils.isEmpty(hwJson)) {
                    JSONObject obj = new JSONObject(hwJson);
                    JSONArray hws = obj.optJSONArray("homeworks");
                    if (hws != null) {
                        for (int i = 0; i < hws.length(); i++) {
                            JSONObject h = hws.optJSONObject(i);
                            if (h == null) continue;
                            String attUrl = !TextUtils.isEmpty(h.optString("streamUrl", "")) ? h.optString("streamUrl", "") : h.optString("attachmentUrl", "");
                            String ext = h.optString("attachmentType", ""), mime = h.optString("mimeType", "");
                            if (!TextUtils.isEmpty(attUrl) && ("pdf".equalsIgnoreCase(ext) || mime.toLowerCase(Locale.US).contains("pdf") || attUrl.toLowerCase(Locale.US).contains("homework/file/"))) {
                                JSONObject hdrs = h.optJSONObject("streamHeaders");
                                hwTmp.add(new SplitPdfItem(h.optString("title", "Homework"), attUrl, "homework", h.optString("id", ""),
                                        hdrs != null ? hdrs.optString("Authorization", "") : "", h.optBoolean("encrypted", false),
                                        h.optString("decKey", ""), h.optString("decIv", "")));
                            }
                        }
                    }
                }
                runOnUiThread(() -> {
                    splitBooks.clear(); splitBooks.addAll(booksTmp);
                    splitNotes.clear(); splitNotes.addAll(notesTmp);
                    splitHomeworks.clear(); splitHomeworks.addAll(hwTmp);
                    materialsLoaded = true;
                    if (pdfProgress != null) pdfProgress.setVisibility(View.GONE);
                    switchKind(activeSplitKind);
                });
            } catch (Exception e) {
                Log.e(TAG, "Study materials load failed", e);
                runOnUiThread(() -> { if (pdfProgress != null) pdfProgress.setVisibility(View.GONE); });
            }
        });
    }

    private void parsePdfArray(JSONArray arr, List<SplitPdfItem> dest, String type) {
        if (arr == null) return;
        for (int i = 0; i < arr.length(); i++) {
            JSONObject o = arr.optJSONObject(i);
            if (o == null) continue;
            String su = o.optString("streamUrl", ""), base = o.optString("url", ""), fn = o.optString("fileName", "");
            String url = !TextUtils.isEmpty(su) ? su : (!TextUtils.isEmpty(base) && !TextUtils.isEmpty(fn) ? (base.endsWith("/") ? base : base + "/") + fn : base);
            if (!TextUtils.isEmpty(url)) {
                JSONObject hdrs = o.optJSONObject("streamHeaders");
                dest.add(new SplitPdfItem(o.optString("title", "PDF"), url, type, o.optString("id", ""),
                        hdrs != null ? hdrs.optString("Authorization", "") : "", o.optBoolean("encrypted", false),
                        o.optString("decKey", ""), o.optString("decIv", "")));
            }
        }
    }

    private void loadPdfItem(SplitPdfItem item) {
        if (item == null || TextUtils.isEmpty(item.url)) return;
        if (pdfProgress != null) pdfProgress.setVisibility(View.VISIBLE);
        if (tvPdfEmpty != null) tvPdfEmpty.setVisibility(View.GONE);
        final String pdfKey = (!TextUtils.isEmpty(item.materialType) && !TextUtils.isEmpty(item.itemId))
                ? ("pdf_" + item.materialType + "_" + item.itemId) : ("pdf_" + Math.abs(item.url.hashCode()));
        if (OfflineVideoManager.isOfflinePlayAllowed(this, pdfKey, batchId)) {
            pdfExecutor.execute(() -> {
                File dec = OfflineVideoManager.decryptPdfToCache(this, pdfKey);
                runOnUiThread(() -> {
                    if (pdfProgress != null) pdfProgress.setVisibility(View.GONE);
                    if (dec != null && dec.exists() && pdfRendererView != null) {
                        pdfRendererView.setVisibility(View.VISIBLE);
                        pdfRendererView.initWithFile(dec);
                    }
                });
            });
            return;
        }
        OfflineVideoManager.downloadVideo(this, pdfKey, item.title, batchId, "", "", activeSplitKind, item.url, "pdf",
                !TextUtils.isEmpty(item.streamAuth) ? Collections.singletonMap("Authorization", item.streamAuth) : null,
                item.encrypted, item.decKey, item.decIv, new OfflineVideoManager.DownloadListener() {
                    @Override public void onProgress(String id, int p) {}
                    @Override public void onCompleted(String id) {
                        pdfExecutor.execute(() -> {
                            File dec = OfflineVideoManager.decryptPdfToCache(LiveKitClassroomActivity.this, pdfKey);
                            runOnUiThread(() -> {
                                if (pdfProgress != null) pdfProgress.setVisibility(View.GONE);
                                if (dec != null && dec.exists() && pdfRendererView != null) {
                                    pdfRendererView.setVisibility(View.VISIBLE);
                                    pdfRendererView.initWithFile(dec);
                                }
                            });
                        });
                    }
                    @Override public void onError(String id, String msg) {
                        runOnUiThread(() -> {
                            if (pdfProgress != null) pdfProgress.setVisibility(View.GONE);
                            if (tvPdfEmpty != null) { tvPdfEmpty.setText("Failed to open PDF: " + msg); tvPdfEmpty.setVisibility(View.VISIBLE); }
                        });
                    }
                });
    }

    private String httpGetString(String urlStr) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(urlStr).openConnection();
        conn.setConnectTimeout(15000); conn.setReadTimeout(20000);
        try (BufferedReader br = new BufferedReader(new InputStreamReader(conn.getInputStream()))) {
            StringBuilder sb = new StringBuilder(); String line;
            while ((line = br.readLine()) != null) sb.append(line);
            return sb.toString();
        } finally { conn.disconnect(); }
    }

    private String buildClassroomHtml(String wsUrl, String token, String title, String displayName) {
        String cfgJson = "{}";
        try {
            JSONObject obj = new JSONObject();
            obj.put("wsUrl", wsUrl);
            obj.put("token", token);
            obj.put("title", title);
            obj.put("displayName", displayName);
            cfgJson = obj.toString();
        } catch (Exception ignored) {}

        return "<!DOCTYPE html><html><head><meta charset='utf-8'>"
                + "<meta name='viewport' content='width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no'>"
                + "<script src='https://live.classbackupapp.in/assets/livekit-client.umd.min.js'></script>"
                + "<style>"
                + "*{box-sizing:border-box;margin:0;padding:0}"
                + "body{font-family:-apple-system,Roboto,sans-serif;background:#202124;color:#e8eaed;height:100vh;display:flex;flex-direction:column;overflow:hidden}"
                + ".top{position:fixed;top:0;left:0;right:0;height:48px;padding:0 12px;background:linear-gradient(to bottom,rgba(15,16,18,.84),transparent);display:flex;align-items:center;justify-content:space-between;gap:8px;z-index:15;transition:opacity .25s,transform .25s}"
                + ".title{font-size:14px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}"
                + ".pill{font-size:11px;font-weight:600;padding:4px 9px;border-radius:99px;background:#303134;color:#8ab4f8;white-space:nowrap}"
                + ".stage{position:fixed;inset:0;background:#000;display:flex;align-items:center;justify-content:center;overflow:hidden}"
                + "#vid{width:100%;height:100%;display:flex;align-items:center;justify-content:center}"
                + "#vid video{width:100%;height:100%;object-fit:contain!important;background:#000}"
                + ".wm{position:absolute;right:12px;bottom:12px;font-size:11px;font-weight:600;color:rgba(255,255,255,.35);pointer-events:none}"
                + ".msg{color:#9aa0a6;font-size:14px;text-align:center;padding:24px}"
                + ".bar{position:fixed;bottom:0;left:0;right:0;height:66px;padding:0 12px;background:linear-gradient(to top,rgba(15,16,18,.88),transparent);display:flex;align-items:center;justify-content:center;gap:10px;z-index:15;transition:opacity .25s,transform .25s}"
                + "body.hide-ctrl .top{opacity:0;transform:translateY(-100%);pointer-events:none}"
                + "body.hide-ctrl .bar{opacity:0;transform:translateY(100%);pointer-events:none}"
                + ".cbtn{width:44px;height:44px;border-radius:50%;border:0;background:#3c4043;color:#e8eaed;display:inline-flex;align-items:center;justify-content:center;position:relative}"
                + ".cbtn.off{background:#ea4335;color:#fff}.cbtn.on{background:#8ab4f8;color:#202124}"
                + ".pbtn{height:42px;padding:0 14px;border-radius:99px;border:0;background:#3c4043;color:#e8eaed;font-size:12px;font-weight:600}"
                + ".pbtn.on{background:#8ab4f8;color:#202124}"
                + ".leave{height:42px;padding:0 16px;border-radius:99px;border:0;background:#ea4335;color:#fff;font-size:12px;font-weight:700}"
                + ".badge{position:absolute;top:-3px;right:-3px;min-width:16px;height:16px;border-radius:99px;background:#1a73e8;color:#fff;font-size:10px;font-weight:700;display:none;align-items:center;justify-content:center;padding:0 4px}"
                + ".audioBtn{position:absolute;top:14px;left:50%;transform:translateX(-50%);background:#1a73e8;color:#fff;border:none;padding:9px 16px;border-radius:99px;font-size:13px;font-weight:600;display:none;z-index:10}"
                + ".chat{position:absolute;right:8px;top:52px;bottom:70px;width:85%;max-width:320px;background:#2d2e30;border:1px solid #3c4043;border-radius:12px;display:none;flex-direction:column;z-index:20}"
                + ".chat.open{display:flex}.ch{padding:10px 12px;border-bottom:1px solid #3c4043;font-size:13px;font-weight:600;display:flex;justify-content:space-between}"
                + ".cl{flex:1;overflow-y:auto;padding:10px;display:flex;flex-direction:column;gap:8px}"
                + ".cm{background:#3c4043;border-radius:10px;padding:8px 10px;font-size:12px}.cm.self{background:#1e3a5f}"
                + ".cf{padding:8px;border-top:1px solid #3c4043;display:flex;gap:6px}.cf input{flex:1;background:#3c4043;border:1px solid #5f6368;border-radius:99px;padding:7px 12px;color:#fff;font-size:12px;outline:none}"
                + ".cf button{background:#8ab4f8;color:#202124;border:0;border-radius:99px;padding:0 12px;font-weight:700;font-size:12px}"
                + ".rl{position:fixed;inset:0;pointer-events:none;overflow:hidden;z-index:18}"
                + ".rf{position:fixed;bottom:76px;font-size:28px;animation:rfu 2.2s ease-out forwards}"
                + "@keyframes rfu{0%{transform:translateY(0);opacity:0}15%{opacity:1}100%{transform:translateY(-200px);opacity:0}}"
                + ".rb{position:fixed;bottom:74px;left:50%;transform:translateX(-50%);background:#2d2e30;border:1px solid #3c4043;border-radius:99px;padding:4px 8px;display:none;gap:4px;z-index:30}"
                + ".rb.open{display:flex}.rb button{background:none;border:0;font-size:20px;width:34px;height:34px}"
                + ".pc{position:fixed;top:56px;left:10px;width:270px;background:#2d2e30;border:1px solid #3c4043;border-radius:12px;padding:10px;z-index:28;display:none}"
                + ".pc.open{display:block}.po{width:100%;text-align:left;background:#3c4043;color:#e8eaed;border:1px solid #5f6368;border-radius:8px;padding:6px 8px;margin-top:5px;font-size:12px;display:flex;justify-content:space-between}"
                + ".po.v{border-color:#8ab4f8;background:rgba(138,180,248,.2)}"
                + ".ov{position:fixed;inset:0;background:rgba(15,16,18,.92);z-index:50;display:none;align-items:center;justify-content:center;flex-direction:column;gap:8px;font-size:17px;font-weight:600}.ov.open{display:flex}"
                + "</style></head><body>"
                + "<div class='top'><div class='title' id='t'></div><span class='pill' id='st'>Connecting…</span></div>"
                + "<div class='stage'><button id='ab' class='audioBtn'>Tap to enable audio</button>"
                + "<div id='vid'><div class='msg' id='ph'>Waiting for teacher video…</div></div>"
                + "<div class='wm' id='wm'></div><div id='aud' style='display:none'></div><div class='rl' id='rl'></div></div>"
                + "<div class='ov' id='ov'><div>Class Ended</div><div style='font-size:12px;color:#9aa0a6'>Returning…</div></div>"
                + "<div class='pc' id='pc'><div style='font-size:11px;font-weight:700;color:#8ab4f8'>LIVE POLL</div><div id='pq' style='font-size:12px;font-weight:600;margin:4px 0'></div><div id='pos'></div></div>"
                + "<div class='rb' id='rb'><button data-e='👍'>👍</button><button data-e='❤️'>❤️</button><button data-e='😂'>😂</button><button data-e='👏'>👏</button><button data-e='🔥'>🔥</button><button data-e='✋'>✋</button></div>"
                + "<div class='chat' id='chat'><div class='ch'><span>In-call messages</span><span onclick='toggleChat()' style='cursor:pointer'>✕</span></div>"
                + "<div class='cl' id='cl'></div><form class='cf' id='cf'><input id='ci' placeholder='Message…' autocomplete='off'><button type='submit'>Send</button></form></div>"
                + "<div class='bar'>"
                + "<button class='cbtn off' id='bm' title='Mic'>"
                + "<svg id='imo' width='20' height='20' fill='currentColor' viewBox='0 0 24 24' style='display:none'><path d='M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3zm5.91-3c-.49 0-.9.36-.98.85C16.52 14.2 14.47 16 12 16s-4.52-1.8-4.93-4.15c-.08-.49-.49-.85-.98-.85-.61 0-1.09.54-1 1.14.49 3 2.89 5.35 5.91 5.78V20c0 .55.45 1 1 1s1-.45 1-1v-2.08c3.02-.43 5.42-2.78 5.91-5.78.1-.6-.39-1.14-1-1.14z'/></svg>"
                + "<svg id='imx' width='20' height='20' fill='currentColor' viewBox='0 0 24 24'><path d='M19 11h-1.7c0 .74-.16 1.43-.43 2.05l1.23 1.23c.56-.98.9-2.09.9-3.28zm-4.02.17c0-.06.02-.11.02-.17V5c0-1.66-1.34-3-3-3S9 3.34 9 5v.18l5.98 5.99zM4.27 3L3 4.27l6.01 6.01V11c0 1.66 1.33 3 2.99 3 .22 0 .44-.03.65-.08l1.66 1.66c-.71.33-1.5.52-2.31.52-2.76 0-5.3-2.1-5.3-5.1H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c.91-.13 1.77-.45 2.54-.9L19.73 21 21 19.73 4.27 3z'/></svg>"
                + "</button>"
                + "<button class='cbtn' id='bc' title='Chat'><svg width='19' height='19' fill='currentColor' viewBox='0 0 24 24'><path d='M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z'/></svg><span class='badge' id='cb'>0</span></button>"
                + "<button class='cbtn' id='bre' title='React' style='font-size:17px'>😊</button>"
                + "<button class='pbtn' id='bp'>PDF / Notes</button>"
                + "<button class='pbtn' id='br'>Rotate</button>"
                + "<button class='leave' id='lv'>Leave</button>"
                + "</div>"
                + "<script>(function(){const C=" + cfgJson + ";const LK=window.LivekitClient;"
                + "document.getElementById('t').textContent=C.title;document.getElementById('wm').textContent=C.displayName;"
                + "const st=document.getElementById('st'),vid=document.getElementById('vid'),aud=document.getElementById('aud'),ab=document.getElementById('ab'),ph=document.getElementById('ph'),chat=document.getElementById('chat'),cl=document.getElementById('cl'),cb=document.getElementById('cb'),bm=document.getElementById('bm'),bc=document.getElementById('bc');"
                + "let micOn=false,unread=0,ht=null;const room=new LK.Room({adaptiveStream:false,dynacast:true});"
                + "function showCtrl(){document.body.classList.remove('hide-ctrl');if(ht)clearTimeout(ht);ht=setTimeout(function(){if(!chat.classList.contains('open'))document.body.classList.add('hide-ctrl');},4000);}"
                + "document.querySelector('.stage').addEventListener('click',function(){if(document.body.classList.contains('hide-ctrl'))showCtrl();else document.body.classList.add('hide-ctrl');});"
                + "showCtrl();"
                + "function addMsg(s,tx,self){const d=document.createElement('div');d.className='cm'+(self?' self':'');d.textContent=s+': '+tx;cl.appendChild(d);cl.scrollTop=cl.scrollHeight;if(!chat.classList.contains('open')&&!self){unread++;cb.textContent=unread>9?'9+':unread;cb.style.display='inline-flex';}}"
                + "window.toggleChat=function(){const o=chat.classList.toggle('open');bc.classList.toggle('on',o);if(o){unread=0;cb.style.display='none';}};"
                + "bc.onclick=window.toggleChat;"
                + "document.getElementById('bp').onclick=function(){this.classList.toggle('on');AndroidLiveKit.togglePdf();};"
                + "document.getElementById('br').onclick=function(){AndroidLiveKit.toggleRotate();};"
                + "bm.onclick=async function(){micOn=!micOn;try{await room.localParticipant.setMicrophoneEnabled(micOn);bm.classList.toggle('off',!micOn);document.getElementById('imo').style.display=micOn?'':'none';document.getElementById('imx').style.display=micOn?'none':'';}catch(e){micOn=!micOn;}};"
                + "document.getElementById('cf').onsubmit=async function(e){e.preventDefault();const ci=document.getElementById('ci'),tx=(ci.value||'').trim();if(!tx)return;ci.value='';addMsg(C.displayName,tx,true);try{await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({type:'chat',sender:C.displayName,text:tx})),{reliable:true});}catch(e){}};"
                + "let poll=null,myV=-1;function spawnR(e){var d=document.createElement('div');d.className='rf';d.textContent=e;d.style.left=(15+Math.random()*70)+'%';document.getElementById('rl').appendChild(d);setTimeout(function(){d.remove();},2300);}"
                + "function renderP(){var pc=document.getElementById('pc'),pos=document.getElementById('pos');if(!poll){pc.classList.remove('open');return;}pc.classList.add('open');document.getElementById('pq').textContent=poll.q;var tot=poll.c.reduce(function(a,b){return a+b;},0);pos.innerHTML='';poll.o.forEach(function(o,i){var b=document.createElement('button');b.className='po'+(myV===i?' v':'');var pct=tot?Math.round(poll.c[i]*100/tot):0;b.textContent=o+' ('+pct+'%)';b.onclick=async function(){if(myV!==-1)return;myV=i;poll.c[i]++;renderP();try{await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({type:'poll_vote',id:poll.id,optionIndex:i})),{reliable:true});}catch(e){}};pos.appendChild(b);});}"
                + "function endLeave(){document.getElementById('ov').classList.add('open');setTimeout(async function(){try{await room.disconnect();}catch(e){}AndroidLiveKit.leave();},1500);}"
                + "document.getElementById('bre').onclick=function(){document.getElementById('rb').classList.toggle('open');};"
                + "document.querySelectorAll('#rb button').forEach(function(b){b.onclick=async function(){var e=b.getAttribute('data-e');document.getElementById('rb').classList.remove('open');spawnR(e);try{await room.localParticipant.publishData(new TextEncoder().encode(JSON.stringify({type:'reaction',emoji:e})),{reliable:false});}catch(x){}};});"
                + "room.on(LK.RoomEvent.ParticipantDisconnected,function(p){var id=(p&&p.identity)||'';if(id.indexOf('teacher_')===0||id.indexOf('admin_')===0)endLeave();});"
                + "room.on(LK.RoomEvent.DataReceived,function(p,part){try{const m=JSON.parse(new TextDecoder().decode(p));if(!m)return;if(m.type==='chat'&&m.text)addMsg((part&&(part.name||part.identity))||m.sender||'User',m.text,false);else if(m.type==='reaction'&&m.emoji)spawnR(m.emoji);else if(m.type==='poll_start'&&m.question&&m.options){poll={id:m.id,q:m.question,o:m.options,c:m.options.map(function(){return 0;})};myV=-1;renderP();}else if(m.type==='poll_vote'&&poll&&m.id===poll.id&&typeof m.optionIndex==='number'){poll.c[m.optionIndex]++;renderP();}else if(m.type==='class_ended')endLeave();}catch(e){}});"
                + "room.on(LK.RoomEvent.TrackSubscribed,function(tr,pub){if(tr.kind===LK.Track.Kind.Video){if(pub&&pub.setVideoQuality&&LK.VideoQuality)try{pub.setVideoQuality(LK.VideoQuality.HIGH);}catch(e){}vid.innerHTML='';const el=tr.attach();el.playsInline=true;el.autoplay=true;vid.appendChild(el);}else if(tr.kind===LK.Track.Kind.Audio){const el=tr.attach();el.autoplay=true;aud.appendChild(el);}});"
                + "room.on(LK.RoomEvent.TrackUnsubscribed,function(tr){tr.detach().forEach(function(e){e.remove();});if(!vid.querySelector('video')){vid.innerHTML='';vid.appendChild(ph);}});"
                + "room.on(LK.RoomEvent.AudioPlaybackStatusChanged,function(){ab.style.display=room.canPlaybackAudio?'none':'block';});"
                + "ab.onclick=function(){room.startAudio().then(function(){ab.style.display='none';});};"
                + "document.getElementById('lv').onclick=async function(){try{await room.disconnect();}catch(e){}AndroidLiveKit.leave();};"
                + "room.connect(C.wsUrl,C.token).then(function(){st.textContent='Live · HD';}).catch(function(e){st.textContent='Error';ph.textContent='Could not connect: '+(e&&e.message?e.message:'Check network');});"
                + "})();</script></body></html>";
    }

    private class Bridge {
        @JavascriptInterface public void leave() { runOnUiThread(() -> finish()); }
        @JavascriptInterface public void togglePdf() { runOnUiThread(() -> togglePdfSplit()); }
        @JavascriptInterface public void toggleRotate() {
            runOnUiThread(() -> {
                int cur = getResources().getConfiguration().orientation;
                setRequestedOrientation(cur == Configuration.ORIENTATION_LANDSCAPE
                        ? ActivityInfo.SCREEN_ORIENTATION_PORTRAIT
                        : ActivityInfo.SCREEN_ORIENTATION_LANDSCAPE);
            });
        }
    }

    @Override
    public void onBackPressed() {
        if (isSplitPdfOpen) { togglePdfSplit(); return; }
        super.onBackPressed();
    }

    @Override
    protected void onDestroy() {
        try { pdfExecutor.shutdownNow(); } catch (Exception ignored) {}
        if (webView != null) { webView.loadUrl("about:blank"); webView.destroy(); webView = null; }
        super.onDestroy();
    }
}
