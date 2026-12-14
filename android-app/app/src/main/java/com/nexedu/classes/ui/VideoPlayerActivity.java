package com.nexedu.classes.ui;

import android.annotation.SuppressLint;
import android.content.pm.ActivityInfo;
import android.content.res.Configuration;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.TextUtils;
import android.util.Log;
import android.view.View;
import android.view.WindowManager;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.FrameLayout;
import android.widget.ImageButton;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.RelativeLayout;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import com.rajat.pdfviewer.PdfRendererView;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

import androidx.annotation.NonNull;
import androidx.annotation.OptIn;
import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.core.view.WindowInsetsControllerCompat;
import androidx.media3.common.C;
import androidx.media3.common.Format;
import androidx.media3.common.MediaItem;
import androidx.media3.common.PlaybackException;
import androidx.media3.common.Player;
import androidx.media3.common.TrackGroup;
import androidx.media3.common.TrackSelectionOverride;
import androidx.media3.common.Tracks;
import androidx.media3.common.util.UnstableApi;
import androidx.media3.datasource.DataSource;
import androidx.media3.exoplayer.DefaultLoadControl;
import androidx.media3.exoplayer.ExoPlayer;
import androidx.media3.exoplayer.source.DefaultMediaSourceFactory;
import androidx.media3.exoplayer.trackselection.DefaultTrackSelector;
import androidx.media3.ui.PlayerView;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.utils.DeviceFormFactor;
import com.nexedu.classes.utils.Media3CacheManager;
import com.nexedu.classes.utils.OfflineVideoManager;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.TimeUnit;

import okhttp3.OkHttpClient;
import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.PlayerConstants;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.YouTubePlayer;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.listeners.AbstractYouTubePlayerListener;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.listeners.FullscreenListener;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.options.IFramePlayerOptions;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.views.YouTubePlayerView;

import kotlin.Unit;
import kotlin.jvm.functions.Function0;

public class VideoPlayerActivity extends AppCompatActivity {

    private static final String TAG = "VideoPlayerActivity";

    private YouTubePlayerView youTubePlayerView;
    private PlayerView media3PlayerView;
    private ExoPlayer exoPlayer;
    private DefaultTrackSelector trackSelector;
    private TextView btnMedia3Speed;
    private ImageButton btnMedia3PlayPause;
    private ImageButton btnMedia3Fullscreen;
    private float selectedPlaybackSpeed = 1.0f;
    private boolean hasMedia3RenderedOnce = false;
    private final Handler media3Handler = new Handler(Looper.getMainLooper());
    private Runnable media3ProgressRunnable;

    private RelativeLayout loadingOverlay;
    private LinearLayout errorView;
    private LinearLayout headerLayout;
    private LinearLayout mainContainer;
    private LinearLayout splitWorkspace;
    private LinearLayout splitPdfPane;
    private FrameLayout fullscreenContainer;
    private FrameLayout videoContainer;
    private TextView tvErrorMessage;
    private Button btnRetry;
    private TextView btnSplitPdf;
    private TextView tabSplitBooks, tabSplitNotes, tabSplitHomework;
    private Spinner spinnerSplitPdf;
    private PdfRendererView splitPdfRendererView;
    private ProgressBar splitPdfProgress;
    private TextView tvSplitPdfEmpty;
    private TextView tvSplitPdfWatermark;

    private boolean isSplitPdfOpen = false;
    private boolean splitMaterialsLoaded = false;
    private String activeSplitKind = "books";
    private final List<SplitPdfItem> splitBooks = new ArrayList<>();
    private final List<SplitPdfItem> splitNotes = new ArrayList<>();
    private final List<SplitPdfItem> splitHomeworks = new ArrayList<>();
    private final List<SplitPdfItem> displayedSplitItems = new ArrayList<>();
    private final ExecutorService splitPdfExecutor = Executors.newSingleThreadExecutor();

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
        public String toString() {
            return title;
        }
    }
    private ImageView imgBack;
    private TextView tvVideoTitle;
    private TextView tvVideoViewStatus;

    private String videoId = "";
    private String videoTitle = "";
    private String videoUrl = "";
    private String videoType = "";
    private String youtubeId = "";
    private String streamAuth = "";
    private boolean encMode = false;
    private String decKey = "";
    private String decIv = "";
    private boolean viewRestricted = false;
    private boolean resumeActive = false;
    private int viewsTotal = -1;
    private int viewsRemaining = -1;

    private String studentId = "";
    private String batchId = "";
    private ApiService apiService;

    /** Lecture row id in video_lectures (same as intent video_id). */
    private String lectureDbId = "";

    private float reportedVideoDuration = 0f;
    private float lastPlaybackSecond = 0f;
    private float lastPingAtVideoSecond = -1f;
    private static final float PING_INTERVAL_SEC = 15f;
    /** Avoid duplicate final ping when ENDED already flushed progress before onDestroy. */
    private boolean playbackEndedEventReceived = false;

    private final AbstractYouTubePlayerListener progressPingListener = new AbstractYouTubePlayerListener() {
        @Override
        public void onVideoDuration(@NonNull YouTubePlayer youTubePlayer, float duration) {
            if (duration > 0) {
                reportedVideoDuration = duration;
            }
        }

        @Override
        public void onCurrentSecond(@NonNull YouTubePlayer youTubePlayer, float second) {
            lastPlaybackSecond = second;
            if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId) || TextUtils.isEmpty(lectureDbId)) {
                return;
            }
            float dur = reportedVideoDuration > 0 ? reportedVideoDuration : second;
            if (dur <= 0) {
                return;
            }
            boolean nearEnd = second >= dur - 2f;
            if (!nearEnd && second - lastPingAtVideoSecond < PING_INTERVAL_SEC) {
                return;
            }
            sendVideoProgressPing(second, dur);
            lastPingAtVideoSecond = second;
        }
    };

    private YouTubePlayer currentPlayer = null;
    private String currentVideoId = null;
    private boolean isFullscreen = false;
    private CustomPlayerUiController customUiController = null;

    private Function0<Unit> exitFullscreenCallback = null;
    private WindowInsetsControllerCompat windowInsetsController;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        WindowCompat.enableEdgeToEdge(getWindow());
        DeviceFormFactor.applyDefaultOrientation(this);

        // Make fullscreen
        hideSystemUI();

        setContentView(R.layout.activity_video_player);

        // Keep screen on
        getWindow().addFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);

        apiService = RetrofitClient.getClient().create(ApiService.class);

        loadIntentData();
        if (isDirectStreamVideo()) {
            getWindow().addFlags(WindowManager.LayoutParams.FLAG_SECURE);
        }
        initializeViews();
        setupClickListeners();

        if (isDirectStreamVideo()) {
            if (!com.nexedu.classes.BuildConfig.DEBUG && OfflineVideoManager.isRootedDevice()) {
                showError("Protected playback is not allowed on rooted devices.");
                return;
            }
            boolean hasOffline = OfflineVideoManager.isOfflinePlayAllowed(this, videoId, batchId);
            if (!hasOffline && OfflineVideoManager.isDownloaded(this, videoId) && TextUtils.isEmpty(videoUrl)) {
                showError("Offline verification expired. Please connect to the internet once.");
            } else if (!hasOffline && TextUtils.isEmpty(videoUrl)) {
                showError("Private video stream URL is unavailable.");
            } else {
                initializeMedia3Player();
            }
        } else {
            currentVideoId = getFinalYouTubeId();
            if (TextUtils.isEmpty(currentVideoId)) {
                showError("No valid video ID found");
            } else {
                initializePlayer();
            }
        }
        getOnBackPressedDispatcher().addCallback(this, new androidx.activity.OnBackPressedCallback(true) {
            @Override
            public void handleOnBackPressed() {
                if (isFullscreen) {
                    if (exitFullscreenCallback != null) {
                        exitFullscreenCallback.invoke();
                    } else {
                        exitAppFullscreenMode();
                    }
                } else {
                    finish();
                }
            }
        });
    }

    private boolean isDirectStreamVideo() {
        if ("gdrive".equalsIgnoreCase(videoType) || "gdrive_enc".equalsIgnoreCase(videoType) || "video".equalsIgnoreCase(videoType)) {
            return true;
        }
        if (!TextUtils.isEmpty(videoUrl)) {
            String lower = videoUrl.toLowerCase(Locale.US);
            return lower.contains("/gdrive_stream/")
                    || lower.endsWith(".mp4")
                    || lower.endsWith(".webm");
        }
        return false;
    }

    private void hideSystemUI() {
        windowInsetsController = WindowCompat.getInsetsController(getWindow(), getWindow().getDecorView());
        if (windowInsetsController != null) {
            windowInsetsController.hide(WindowInsetsCompat.Type.systemBars());
            windowInsetsController.setSystemBarsBehavior(WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
        }
    }

    private void hideAllSystemUI() {
        if (windowInsetsController != null) {
            windowInsetsController.hide(WindowInsetsCompat.Type.systemBars());
            windowInsetsController.setSystemBarsBehavior(WindowInsetsControllerCompat.BEHAVIOR_SHOW_TRANSIENT_BARS_BY_SWIPE);
        }
    }

    private void enterAppFullscreenMode() {
        isFullscreen = true;

        if (headerLayout != null) {
            headerLayout.setVisibility(View.GONE);
        }

        setRequestedOrientation(ActivityInfo.SCREEN_ORIENTATION_LANDSCAPE);
        hideAllSystemUI();

        if (customUiController != null) {
            customUiController.setFullscreenState(true);
        }
    }

    private void exitAppFullscreenMode() {
        isFullscreen = false;

        if (headerLayout != null) {
            headerLayout.setVisibility(View.VISIBLE);
        }

        // Return control to Android when the student leaves fullscreen.
        setRequestedOrientation(ActivityInfo.SCREEN_ORIENTATION_UNSPECIFIED);
        hideSystemUI();

        if (customUiController != null) {
            customUiController.setFullscreenState(false);
        }
    }

    private void loadIntentData() {
        if (getIntent() != null) {
            videoId = getIntent().getStringExtra("video_id");
            lectureDbId = videoId;
            videoTitle = getIntent().getStringExtra("video_title");
            videoUrl = getIntent().getStringExtra("video_url");
            videoType = getIntent().getStringExtra("video_type");
            youtubeId = getIntent().getStringExtra("youtube_id");
            streamAuth = getIntent().getStringExtra("stream_auth");
            encMode = getIntent().getBooleanExtra("enc_mode", false);
            decKey = getIntent().getStringExtra("dec_key");
            decIv = getIntent().getStringExtra("dec_iv");
            viewRestricted = getIntent().getBooleanExtra("view_restricted", false);
            resumeActive = getIntent().getBooleanExtra("resume_active", false);
            viewsTotal = getIntent().getIntExtra("views_total", -1);
            viewsRemaining = getIntent().getIntExtra("views_remaining", -1);
            batchId = getIntent().getStringExtra(AppConsts.BATCH_ID);
            studentId = getIntent().getStringExtra(AppConsts.STUDENT_ID);

            Log.d(TAG, "==========================================");
            Log.d(TAG, "Video Player Data:");
            Log.d(TAG, "  ID: " + videoId);
            Log.d(TAG, "  Title: " + videoTitle);
            Log.d(TAG, "==========================================");
        }
        SharedPref sp = SharedPref.getInstance(this);
        if (TextUtils.isEmpty(studentId)) {
            ModelLogin.Data user = sp.getUser(AppConsts.STUDENT_DATA);
            if (user != null && user.getStudentId() != null) {
                studentId = user.getStudentId();
            }
        }
        if (TextUtils.isEmpty(batchId)) {
            batchId = sp.getStringValue(AppConsts.BATCH_ID, "");
        }
    }

    private void sendVideoProgressPing(float currentTime, float duration) {
        if (apiService == null || TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId) || TextUtils.isEmpty(lectureDbId)) {
            return;
        }
        float ct = Math.max(0f, currentTime);
        float dur = duration > 0 ? duration : ct;
        int deltaSec;
        if (lastPingAtVideoSecond < 0) {
            deltaSec = (int) Math.min(120, Math.max(0, Math.round(ct)));
        } else {
            deltaSec = (int) Math.min(120, Math.max(0, Math.round(ct - lastPingAtVideoSecond)));
        }
        // Allow delta 0 near end so completion percentage still updates on server.
        if (deltaSec <= 0 && (dur <= 0 || ct / dur < 0.92f)) {
            return;
        }
        // Save progress locally on every tick; sync to server at most once per 24h per video
        android.content.SharedPreferences prefs = getSharedPreferences("nex_progress_cache", MODE_PRIVATE);
        long dayMs = 24L * 60L * 60L * 1000L;
        long now = System.currentTimeMillis();
        String accKey = "delta_" + lectureDbId;
        String syncKey = "sync_ts_" + lectureDbId;
        String doneKey = "done_" + lectureDbId;
        int accDelta = prefs.getInt(accKey, 0) + deltaSec;
        boolean completed = dur > 0 && (ct / dur) >= 0.92f;
        boolean alreadyDone = prefs.getBoolean(doneKey, false);
        prefs.edit()
                .putFloat("ct_" + lectureDbId, ct)
                .putFloat("dur_" + lectureDbId, dur)
                .putInt(accKey, accDelta)
                .apply();

        long lastSync = prefs.getLong(syncKey, 0L);
        if ((now - lastSync) < dayMs && !(completed && !alreadyDone)) {
            return;
        }

        final int syncDelta = accDelta;
        final boolean markDone = completed;
        apiService.studentVideoProgressPing(
                studentId,
                batchId,
                lectureDbId,
                Float.toString(ct),
                Float.toString(dur),
                Integer.toString(syncDelta)
        ).enqueue(new Callback<ResponseBody>() {
            @Override
            public void onResponse(@NonNull Call<ResponseBody> call, @NonNull Response<ResponseBody> response) {
                Log.d(TAG, "Video progress ping HTTP " + response.code());
                if (response.isSuccessful()) {
                    android.content.SharedPreferences.Editor ed = prefs.edit()
                            .putLong(syncKey, System.currentTimeMillis())
                            .putInt(accKey, 0);
                    if (markDone) ed.putBoolean(doneKey, true);
                    ed.apply();
                }
            }

            @Override
            public void onFailure(@NonNull Call<ResponseBody> call, @NonNull Throwable t) {
                Log.w(TAG, "Video progress ping failed", t);
            }
        });
    }

    private void sendFinalVideoProgressPing() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId) || TextUtils.isEmpty(lectureDbId)) {
            return;
        }
        float dur = reportedVideoDuration > 0 ? reportedVideoDuration : Math.max(lastPlaybackSecond, 1f);
        float ct = Math.max(lastPlaybackSecond, dur * 0.995f);
        sendVideoProgressPing(ct, dur);
    }

    private void initializeViews() {
        youTubePlayerView = findViewById(R.id.youtubePlayerView);
        media3PlayerView = findViewById(R.id.media3PlayerView);
        loadingOverlay = findViewById(R.id.loadingOverlay);
        errorView = findViewById(R.id.errorView);
        headerLayout = findViewById(R.id.headerLayout);
        mainContainer = findViewById(R.id.mainContainer);
        fullscreenContainer = findViewById(R.id.fullscreenContainer);
        videoContainer = findViewById(R.id.videoContainer);
        tvErrorMessage = findViewById(R.id.tvErrorMessage);
        btnRetry = findViewById(R.id.btnRetry);
        imgBack = findViewById(R.id.imgBack);
        tvVideoTitle = findViewById(R.id.tvVideoTitle);
        tvVideoViewStatus = findViewById(R.id.tvVideoViewStatus);
        splitWorkspace = findViewById(R.id.splitWorkspace);
        splitPdfPane = findViewById(R.id.splitPdfPane);
        btnSplitPdf = findViewById(R.id.btnSplitPdf);
        tabSplitBooks = findViewById(R.id.tabSplitBooks);
        tabSplitNotes = findViewById(R.id.tabSplitNotes);
        tabSplitHomework = findViewById(R.id.tabSplitHomework);
        spinnerSplitPdf = findViewById(R.id.spinnerSplitPdf);
        splitPdfRendererView = findViewById(R.id.splitPdfRendererView);
        splitPdfProgress = findViewById(R.id.splitPdfProgress);
        tvSplitPdfEmpty = findViewById(R.id.tvSplitPdfEmpty);
        tvSplitPdfWatermark = findViewById(R.id.tvSplitPdfWatermark);
        if (tvSplitPdfWatermark != null) {
            ModelLogin.Data u = SharedPref.getInstance(this).getUser(AppConsts.STUDENT_DATA);
            String phone = (u != null && !TextUtils.isEmpty(u.getMobile())) ? u.getMobile()
                    : ((u != null && !TextUtils.isEmpty(u.getEnrollmentId())) ? u.getEnrollmentId() : "Student");
            String ip = "";
            try {
                java.util.Enumeration<java.net.NetworkInterface> ifaces = java.net.NetworkInterface.getNetworkInterfaces();
                while (ifaces != null && ifaces.hasMoreElements() && TextUtils.isEmpty(ip)) {
                    java.net.NetworkInterface ni = ifaces.nextElement();
                    java.util.Enumeration<java.net.InetAddress> addrs = ni.getInetAddresses();
                    while (addrs.hasMoreElements()) {
                        java.net.InetAddress addr = addrs.nextElement();
                        if (!addr.isLoopbackAddress() && addr instanceof java.net.Inet4Address) {
                            ip = addr.getHostAddress();
                            break;
                        }
                    }
                }
            } catch (Exception ignored) {}
            tvSplitPdfWatermark.setTextColor(0x180F172A);
            tvSplitPdfWatermark.setTextSize(14f);
            tvSplitPdfWatermark.setText(TextUtils.isEmpty(ip) ? phone : (phone + " • " + ip));
        }

        if (tvVideoTitle != null && !TextUtils.isEmpty(videoTitle)) {
            tvVideoTitle.setText(videoTitle);
        }
        if (tvVideoViewStatus != null && viewRestricted && viewsTotal >= 0) {
            String status = (resumeActive ? "Resume · " : "")
                    + viewsRemaining + "/" + viewsTotal + " left";
            tvVideoViewStatus.setText(status);
            tvVideoViewStatus.setVisibility(View.VISIBLE);
        }
    }

    private void setupClickListeners() {
        if (imgBack != null) {
            imgBack.setOnClickListener(v -> {
                if (isFullscreen && exitFullscreenCallback != null) {
                    exitFullscreenCallback.invoke();
                } else if (isFullscreen) {
                    exitAppFullscreenMode();
                } else {
                    finish();
                }
            });
        }

        if (btnSplitPdf != null) {
            btnSplitPdf.setOnClickListener(v -> toggleSplitPdfMode());
        }
        if (tabSplitBooks != null) {
            tabSplitBooks.setOnClickListener(v -> switchSplitKind("books"));
        }
        if (tabSplitNotes != null) {
            tabSplitNotes.setOnClickListener(v -> switchSplitKind("notes"));
        }
        if (tabSplitHomework != null) {
            tabSplitHomework.setOnClickListener(v -> switchSplitKind("homeworks"));
        }
        if (spinnerSplitPdf != null) {
            spinnerSplitPdf.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
                @Override
                public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                    if (position >= 0 && position < displayedSplitItems.size()) {
                        loadSplitPdfItem(displayedSplitItems.get(position));
                    }
                }
                @Override
                public void onNothingSelected(AdapterView<?> parent) {}
            });
        }

        if (btnRetry != null) {
            btnRetry.setOnClickListener(v -> {
                hideError();
                if (isDirectStreamVideo()) {
                    if (exoPlayer != null && !TextUtils.isEmpty(videoUrl)) {
                        showLoading();
                        exoPlayer.setMediaItem(MediaItem.fromUri(videoUrl));
                        exoPlayer.prepare();
                        exoPlayer.setPlayWhenReady(true);
                    } else {
                        initializeMedia3Player();
                    }
                } else if (currentPlayer != null && !TextUtils.isEmpty(currentVideoId)) {
                    showLoading();
                    currentPlayer.loadVideo(currentVideoId, 0f);
                } else {
                    initializePlayer();
                }
            });
        }
    }

    private String getFinalYouTubeId() {
        String id = null;

        if (!TextUtils.isEmpty(youtubeId)) {
            id = youtubeId;
        } else if (!TextUtils.isEmpty(videoUrl)) {
            id = extractYouTubeId(videoUrl);
        }

        if (!TextUtils.isEmpty(id)) {
            id = cleanYouTubeId(id);
        }

        Log.d(TAG, "Final YouTube ID: " + id);
        return id;
    }

    private String cleanYouTubeId(String id) {
        if (TextUtils.isEmpty(id)) return null;

        int queryIndex = id.indexOf('?');
        if (queryIndex > 0) {
            id = id.substring(0, queryIndex);
        }

        int ampIndex = id.indexOf('&');
        if (ampIndex > 0) {
            id = id.substring(0, ampIndex);
        }

        int hashIndex = id.indexOf('#');
        if (hashIndex > 0) {
            id = id.substring(0, hashIndex);
        }

        id = id.trim();
        if (id.length() > 11) {
            id = id.substring(0, 11);
        }

        Log.d(TAG, "Cleaned ID: " + id + " (length: " + id.length() + ")");
        return id;
    }

    @OptIn(markerClass = UnstableApi.class)
    private void initializeMedia3Player() {
        if (media3PlayerView == null) {
            showError("Player view missing");
            return;
        }
        showLoading();
        if (youTubePlayerView != null) {
            youTubePlayerView.setVisibility(View.GONE);
        }
        media3PlayerView.setVisibility(View.VISIBLE);

        if (exoPlayer != null) {
            exoPlayer.release();
            exoPlayer = null;
        }
        hasMedia3RenderedOnce = false;

        boolean playOffline = OfflineVideoManager.isOfflinePlayAllowed(this, videoId, batchId);

        DataSource.Factory dataSourceFactory;
        Uri playbackUri;
        if (playOffline) {
            dataSourceFactory = OfflineVideoManager.createOfflineDataSourceFactory(this);
            playbackUri = OfflineVideoManager.buildOfflineUri(videoId);
        } else {
            if (TextUtils.isEmpty(videoUrl) || OfflineVideoManager.isOfflineUri(Uri.parse(videoUrl))) {
                showError("Offline verification expired. Please connect to the internet once.");
                return;
            }
            String stableKey = !TextUtils.isEmpty(videoId) ? ("gdrive_video_" + videoId) : null;
            if (encMode && !TextUtils.isEmpty(decKey) && !TextUtils.isEmpty(decIv)) {
                java.util.Map<String, String> hdrs = null;
                if (!TextUtils.isEmpty(streamAuth)) {
                    hdrs = Collections.singletonMap("Authorization", streamAuth);
                }
                dataSourceFactory = Media3CacheManager.createCachedHttpDataSourceFactory(
                        this,
                        stableKey,
                        hdrs,
                        OfflineVideoManager.hexToBytes(decKey),
                        OfflineVideoManager.hexToBytes(decIv)
                );
            } else {
                dataSourceFactory = Media3CacheManager.createCachedHttpDataSourceFactory(this, stableKey);
            }
            playbackUri = Uri.parse(videoUrl);
        }

        // Keep 90s buffered ahead and 60s retained behind playhead for instant +/- skip
        DefaultLoadControl loadControl = new DefaultLoadControl.Builder()
                .setBufferDurationsMs(15_000, 90_000, 1_500, 2_500)
                .setBackBuffer(60_000, true)
                .build();

        trackSelector = new DefaultTrackSelector(this);
        exoPlayer = new ExoPlayer.Builder(this)
                .setTrackSelector(trackSelector)
                .setLoadControl(loadControl)
                .setMediaSourceFactory(new DefaultMediaSourceFactory(dataSourceFactory))
                .build();
        exoPlayer.setPlaybackSpeed(selectedPlaybackSpeed);

        media3PlayerView.setPlayer(exoPlayer);
        media3PlayerView.setControllerShowTimeoutMs(3000);
        bindCustomMedia3Controls();

        exoPlayer.addListener(new Player.Listener() {
            @Override
            public void onPlaybackStateChanged(int playbackState) {
                if (playbackState == Player.STATE_READY) {
                    hasMedia3RenderedOnce = true;
                    hideLoading();
                    hideError();
                    long durMs = exoPlayer != null ? exoPlayer.getDuration() : 0L;
                    if (durMs > 0L) {
                        reportedVideoDuration = durMs / 1000f;
                    }
                    startMedia3ProgressTicks();
                } else if (playbackState == Player.STATE_ENDED) {
                    playbackEndedEventReceived = true;
                    sendFinalVideoProgressPing();
                    stopMedia3ProgressTicks();
                } else if (playbackState == Player.STATE_BUFFERING && !hasMedia3RenderedOnce) {
                    showLoading();
                }
            }

            @Override
            public void onIsPlayingChanged(boolean isPlaying) {
                updateMedia3PlayPauseIcon(isPlaying);
            }

            @Override
            public void onPlayerError(@NonNull PlaybackException error) {
                Log.e(TAG, "Media3 player error: " + error.getErrorCodeName(), error);
                hideLoading();
                stopMedia3ProgressTicks();
                showError("Unable to stream video (" + error.getErrorCodeName() + "). Tap Retry.");
            }
        });

        exoPlayer.setMediaItem(MediaItem.fromUri(playbackUri));
        exoPlayer.prepare();
        exoPlayer.setPlayWhenReady(true);
    }

    @OptIn(markerClass = UnstableApi.class)
    private void bindCustomMedia3Controls() {
        if (media3PlayerView == null) return;
        TextView tvTitle = media3PlayerView.findViewById(R.id.tvMedia3Title);
        if (tvTitle != null && !TextUtils.isEmpty(videoTitle)) {
            tvTitle.setText(videoTitle);
        }

        btnMedia3Speed = media3PlayerView.findViewById(R.id.btnMedia3Speed);
        btnMedia3PlayPause = media3PlayerView.findViewById(R.id.btnMedia3PlayPause);
        ImageButton btnRewind = media3PlayerView.findViewById(R.id.btnMedia3Rewind);
        ImageButton btnForward = media3PlayerView.findViewById(R.id.btnMedia3Forward);
        btnMedia3Fullscreen = media3PlayerView.findViewById(R.id.btnMedia3Fullscreen);

        updateMedia3SpeedLabel();
        updateMedia3PlayPauseIcon(exoPlayer != null && exoPlayer.isPlaying());

        if (btnRewind != null) {
            btnRewind.setOnClickListener(v -> {
                if (exoPlayer == null) return;
                long pos = exoPlayer.getCurrentPosition();
                exoPlayer.seekTo(Math.max(0L, pos - 10_000L));
                media3PlayerView.showController();
            });
        }

        if (btnForward != null) {
            btnForward.setOnClickListener(v -> {
                if (exoPlayer == null) return;
                long pos = exoPlayer.getCurrentPosition();
                long dur = exoPlayer.getDuration();
                long target = (dur > 0L) ? Math.min(dur, pos + 10_000L) : (pos + 10_000L);
                exoPlayer.seekTo(target);
                media3PlayerView.showController();
            });
        }

        if (btnMedia3PlayPause != null) {
            btnMedia3PlayPause.setOnClickListener(v -> {
                if (exoPlayer == null) return;
                if (exoPlayer.isPlaying()) {
                    exoPlayer.pause();
                } else {
                    if (exoPlayer.getPlaybackState() == Player.STATE_ENDED) {
                        exoPlayer.seekTo(0);
                    }
                    exoPlayer.play();
                }
                media3PlayerView.showController();
            });
        }

        if (btnMedia3Speed != null) {
            btnMedia3Speed.setOnClickListener(v -> showMedia3SpeedDialog());
        }

        if (btnMedia3Fullscreen != null) {
            btnMedia3Fullscreen.setOnClickListener(v -> {
                if (isFullscreen) {
                    exitAppFullscreenMode();
                } else {
                    enterAppFullscreenMode();
                }
                media3PlayerView.showController();
            });
        }
    }

    private void updateMedia3PlayPauseIcon(boolean playing) {
        if (btnMedia3PlayPause != null) {
            btnMedia3PlayPause.setImageResource(playing ? R.drawable.ic_pause : R.drawable.ic_play);
        }
    }

    private void showMedia3SpeedDialog() {
        if (exoPlayer == null) return;
        final String[] labels = new String[] { "0.5x", "0.75x", "1.0x (Normal)", "1.25x", "1.5x", "1.75x", "2.0x" };
        final float[] speeds = new float[] { 0.5f, 0.75f, 1.0f, 1.25f, 1.5f, 1.75f, 2.0f };
        int checked = 2;
        for (int i = 0; i < speeds.length; i++) {
            if (Math.abs(speeds[i] - selectedPlaybackSpeed) < 0.01f) {
                checked = i;
                break;
            }
        }
        new AlertDialog.Builder(this)
                .setTitle("Playback Speed")
                .setSingleChoiceItems(labels, checked, (dialog, which) -> {
                    applyPlaybackSpeed(speeds[which]);
                    dialog.dismiss();
                })
                .setNegativeButton("Cancel", null)
                .show();
    }

    private void applyPlaybackSpeed(float speed) {
        selectedPlaybackSpeed = speed;
        if (exoPlayer != null) {
            exoPlayer.setPlaybackSpeed(speed);
        }
        updateMedia3SpeedLabel();
    }

    private void updateMedia3SpeedLabel() {
        if (btnMedia3Speed != null) {
            btnMedia3Speed.setText(selectedPlaybackSpeed == 1.0f ? "1.0x" : (selectedPlaybackSpeed + "x"));
        }
    }

    private void startMedia3ProgressTicks() {
        stopMedia3ProgressTicks();
        media3ProgressRunnable = new Runnable() {
            @Override
            public void run() {
                if (exoPlayer == null) return;
                if (exoPlayer.isPlaying()) {
                    float posSec = Math.max(0f, exoPlayer.getCurrentPosition() / 1000f);
                    long durMs = exoPlayer.getDuration();
                    float durSec = durMs > 0L ? (durMs / 1000f) : reportedVideoDuration;
                    if (durSec > 0f) {
                        reportedVideoDuration = durSec;
                    }
                    lastPlaybackSecond = posSec;
                    boolean nearEnd = durSec > 0f && posSec >= durSec - 2f;
                    if (durSec > 0f && (nearEnd || (posSec - lastPingAtVideoSecond >= PING_INTERVAL_SEC))) {
                        sendVideoProgressPing(posSec, durSec);
                        lastPingAtVideoSecond = posSec;
                    }
                }
                media3Handler.postDelayed(this, 1000L);
            }
        };
        media3Handler.postDelayed(media3ProgressRunnable, 1000L);
    }

    private void stopMedia3ProgressTicks() {
        if (media3ProgressRunnable != null) {
            media3Handler.removeCallbacks(media3ProgressRunnable);
            media3ProgressRunnable = null;
        }
    }

    private void initializePlayer() {
        showLoading();

        // Add lifecycle observer
        getLifecycle().addObserver(youTubePlayerView);

        // Disable automatic initialization
        youTubePlayerView.setEnableAutomaticInitialization(false);

        // Add fullscreen listener - This is the library's built-in fullscreen handling
        youTubePlayerView.addFullscreenListener(new FullscreenListener() {
            @Override
            public void onEnterFullscreen(@NonNull View fullscreenView, @NonNull Function0<Unit> exitFullscreen) {
                exitFullscreenCallback = exitFullscreen;

                // Hide main container, show fullscreen container
                mainContainer.setVisibility(View.GONE);
                fullscreenContainer.setVisibility(View.VISIBLE);
                fullscreenContainer.addView(fullscreenView);

                enterAppFullscreenMode();

                Log.d(TAG, "Entered fullscreen");
            }

            @Override
            public void onExitFullscreen() {
                exitFullscreenCallback = null;

                // Show main container, hide fullscreen container
                mainContainer.setVisibility(View.VISIBLE);
                fullscreenContainer.setVisibility(View.GONE);
                fullscreenContainer.removeAllViews();

                exitAppFullscreenMode();

                Log.d(TAG, "Exited fullscreen");
            }
        });

        // Configure IFrame player options - CRITICAL SETTINGS TO PREVENT EXTERNAL OPENING
        String originUrl = AppConsts.MAIN_URl.replaceAll("/+$", "");
        IFramePlayerOptions playerOptions = new IFramePlayerOptions.Builder(this)
                .origin(originUrl)     // Required by YouTube IFrame API to prevent Error 152/153 ("Embedding may be disabled")
                .controls(0)           // Hide ALL YouTube default controls
                .rel(0)                // Don't show related videos at end
                .ivLoadPolicy(3)       // Hide video annotations
                .ccLoadPolicy(1)       // Show closed captions if available
                .fullscreen(1)         // Enable fullscreen button
                .autoplay(0)           // Don't autoplay
                .build();

        // Initialize player
        youTubePlayerView.initialize(new AbstractYouTubePlayerListener() {
            @Override
            public void onReady(@NonNull YouTubePlayer youTubePlayer) {
                Log.d(TAG, "YouTube Player Ready!");
                currentPlayer = youTubePlayer;

                // Create FullScreenListener for custom UI
                CustomPlayerUiController.FullScreenListener fullScreenListener = new CustomPlayerUiController.FullScreenListener() {
                    @Override
                    public void onEnterFullscreen() {
                        if (!isFullscreen) {
                            enterAppFullscreenMode();
                        }
                    }

                    @Override
                    public void onExitFullscreen() {
                        if (exitFullscreenCallback != null) {
                            exitFullscreenCallback.invoke();
                        } else if (isFullscreen) {
                            exitAppFullscreenMode();
                        }
                    }
                };

                // Add custom UI controller with all 5 parameters
                customUiController = new CustomPlayerUiController(
                        VideoPlayerActivity.this,
                        youTubePlayerView,
                        youTubePlayer,
                        videoTitle,
                        fullScreenListener  // Pass the listener
                );

                youTubePlayer.addListener(progressPingListener);

                if (!TextUtils.isEmpty(currentVideoId)) {
                    Log.d(TAG, "Loading video: " + currentVideoId);
                    youTubePlayer.cueVideo(currentVideoId, 0f);
                }
            }

            @Override
            public void onStateChange(@NonNull YouTubePlayer youTubePlayer, @NonNull PlayerConstants.PlayerState state) {
                Log.d(TAG, "Player state: " + state);

                switch (state) {
                    case PLAYING:
                    case PAUSED:
                    case VIDEO_CUED:
                        hideLoading();
                        hideError();
                        break;
                    case BUFFERING:
                        break;
                    case ENDED:
                        Log.d(TAG, "Video ended");
                        playbackEndedEventReceived = true;
                        sendFinalVideoProgressPing();
                        break;
                    case UNSTARTED:
                        break;
                    default:
                        break;
                }
            }

            @Override
            public void onError(@NonNull YouTubePlayer youTubePlayer, @NonNull PlayerConstants.PlayerError error) {
                Log.e(TAG, "Player error: " + error);
                hideLoading();

                String msg;
                switch (error) {
                    case VIDEO_NOT_FOUND:
                        msg = "Video not found";
                        break;
                    case VIDEO_NOT_PLAYABLE_IN_EMBEDDED_PLAYER:
                        msg = "This video cannot be played.\nEmbedding may be disabled by the owner.";
                        break;
                    case INVALID_PARAMETER_IN_REQUEST:
                        msg = "Invalid video parameter";
                        break;
                    case HTML_5_PLAYER:
                        msg = "Player error occurred";
                        break;
                    default:
                        msg = "Error playing video";
                        break;
                }
                showError(msg);
            }
        }, playerOptions);
    }

    private String extractYouTubeId(String url) {
        if (TextUtils.isEmpty(url)) return null;

        try {
            if (url.contains("youtube.com/watch")) {
                int vIndex = url.indexOf("v=");
                if (vIndex >= 0) {
                    String id = url.substring(vIndex + 2);
                    int endIndex = id.indexOf('&');
                    if (endIndex > 0) id = id.substring(0, endIndex);
                    endIndex = id.indexOf('?');
                    if (endIndex > 0) id = id.substring(0, endIndex);
                    return id;
                }
            }

            if (url.contains("youtu.be/")) {
                int index = url.indexOf("youtu.be/") + 9;
                String id = url.substring(index);
                int endIndex = id.indexOf('?');
                if (endIndex > 0) id = id.substring(0, endIndex);
                endIndex = id.indexOf('&');
                if (endIndex > 0) id = id.substring(0, endIndex);
                return id;
            }

            if (url.contains("/embed/")) {
                int index = url.indexOf("/embed/") + 7;
                String id = url.substring(index);
                int endIndex = id.indexOf('?');
                if (endIndex > 0) id = id.substring(0, endIndex);
                endIndex = id.indexOf('&');
                if (endIndex > 0) id = id.substring(0, endIndex);
                return id;
            }

            if (url.contains("/shorts/")) {
                int index = url.indexOf("/shorts/") + 8;
                String id = url.substring(index);
                int endIndex = id.indexOf('?');
                if (endIndex > 0) id = id.substring(0, endIndex);
                endIndex = id.indexOf('&');
                if (endIndex > 0) id = id.substring(0, endIndex);
                return id;
            }

        } catch (Exception e) {
            Log.e(TAG, "Error extracting ID", e);
        }

        return null;
    }

    private void showLoading() {
        if (loadingOverlay != null) loadingOverlay.setVisibility(View.VISIBLE);
        if (errorView != null) errorView.setVisibility(View.GONE);
    }

    private void hideLoading() {
        if (loadingOverlay != null) loadingOverlay.setVisibility(View.GONE);
    }

    private void showError(String message) {
        if (loadingOverlay != null) loadingOverlay.setVisibility(View.GONE);
        if (errorView != null) errorView.setVisibility(View.VISIBLE);
        if (tvErrorMessage != null) tvErrorMessage.setText(message);
    }

    private void hideError() {
        if (errorView != null) errorView.setVisibility(View.GONE);
    }

    @Override
    public void onConfigurationChanged(@NonNull Configuration newConfig) {
        super.onConfigurationChanged(newConfig);
        // Handle orientation change
        if (newConfig.orientation == Configuration.ORIENTATION_LANDSCAPE) {
            hideAllSystemUI();
            if (isFullscreen && headerLayout != null) {
                headerLayout.setVisibility(View.GONE);
            }
        } else {
            hideSystemUI();
            if (isFullscreen && exitFullscreenCallback == null) {
                exitAppFullscreenMode();
            }
        }
        applySplitWorkspaceLayout(newConfig.orientation == Configuration.ORIENTATION_LANDSCAPE);
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (isFullscreen) {
            hideAllSystemUI();
        } else {
            hideSystemUI();
        }
    }

    @Override
    protected void onPause() {
        super.onPause();
        if (exoPlayer != null) {
            exoPlayer.pause();
        }
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        stopMedia3ProgressTicks();
        if (!playbackEndedEventReceived) {
            sendFinalVideoProgressPing();
        }
        if (exoPlayer != null) {
            exoPlayer.release();
            exoPlayer = null;
        }
        if (currentPlayer != null) {
            currentPlayer.removeListener(progressPingListener);
        }
        if (customUiController != null) {
            customUiController.release();
        }
        if (youTubePlayerView != null) {
            youTubePlayerView.release();
        }
        currentPlayer = null;
        exitFullscreenCallback = null;
        splitPdfExecutor.shutdownNow();
        File[] tmpFiles = getCacheDir().listFiles();
        if (tmpFiles != null) {
            for (File f : tmpFiles) {
                if (f.getName().startsWith("dec_pdf_") || f.getName().startsWith("split_")) {
                    //noinspection ResultOfMethodCallIgnored
                    f.delete();
                }
            }
        }
        getWindow().clearFlags(WindowManager.LayoutParams.FLAG_KEEP_SCREEN_ON);
    }

    private void toggleSplitPdfMode() {
        isSplitPdfOpen = !isSplitPdfOpen;
        if (btnSplitPdf != null) {
            btnSplitPdf.setText(isSplitPdfOpen ? "Close PDF" : "PDF");
        }
        if (splitPdfPane != null) {
            splitPdfPane.setVisibility(isSplitPdfOpen ? View.VISIBLE : View.GONE);
        }
        boolean isLandscape = getResources().getConfiguration().orientation == Configuration.ORIENTATION_LANDSCAPE;
        applySplitWorkspaceLayout(isLandscape);

        if (isSplitPdfOpen && !splitMaterialsLoaded) {
            fetchSplitStudyMaterials();
        }
    }

    private void applySplitWorkspaceLayout(boolean isLandscape) {
        if (splitWorkspace == null || videoContainer == null || splitPdfPane == null) return;
        if (!isSplitPdfOpen) {
            splitWorkspace.setOrientation(LinearLayout.VERTICAL);
            LinearLayout.LayoutParams vp = new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, 0, 1f);
            videoContainer.setLayoutParams(vp);
            splitPdfPane.setVisibility(View.GONE);
            return;
        }
        splitPdfPane.setVisibility(View.VISIBLE);
        if (isLandscape) {
            splitWorkspace.setOrientation(LinearLayout.HORIZONTAL);
            videoContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    0, LinearLayout.LayoutParams.MATCH_PARENT, 0.55f));
            splitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(
                    0, LinearLayout.LayoutParams.MATCH_PARENT, 0.45f));
        } else {
            splitWorkspace.setOrientation(LinearLayout.VERTICAL);
            videoContainer.setLayoutParams(new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, 0, 0.42f));
            splitPdfPane.setLayoutParams(new LinearLayout.LayoutParams(
                    LinearLayout.LayoutParams.MATCH_PARENT, 0, 0.58f));
        }
    }

    private void switchSplitKind(String kind) {
        activeSplitKind = kind;
        int activeBg = 0xFF2563EB;
        int idleBg = 0xFF334155;
        if (tabSplitBooks != null) tabSplitBooks.setBackgroundColor("books".equals(kind) ? activeBg : idleBg);
        if (tabSplitNotes != null) tabSplitNotes.setBackgroundColor("notes".equals(kind) ? activeBg : idleBg);
        if (tabSplitHomework != null) tabSplitHomework.setBackgroundColor("homeworks".equals(kind) ? activeBg : idleBg);
        updateSplitSpinner();
    }

    private void updateSplitSpinner() {
        displayedSplitItems.clear();
        if ("books".equals(activeSplitKind)) displayedSplitItems.addAll(splitBooks);
        else if ("notes".equals(activeSplitKind)) displayedSplitItems.addAll(splitNotes);
        else displayedSplitItems.addAll(splitHomeworks);

        if (spinnerSplitPdf == null) return;
        ArrayAdapter<SplitPdfItem> adapter = new ArrayAdapter<>(
                this, R.layout.spinner_split_pdf_item, displayedSplitItems);
        adapter.setDropDownViewResource(R.layout.spinner_split_pdf_dropdown);
        spinnerSplitPdf.setAdapter(adapter);

        if (displayedSplitItems.isEmpty()) {
            if (tvSplitPdfEmpty != null) {
                tvSplitPdfEmpty.setText("No PDFs available in this tab for your batch.");
                tvSplitPdfEmpty.setVisibility(View.VISIBLE);
            }
            if (splitPdfRendererView != null) splitPdfRendererView.setVisibility(View.GONE);
        } else {
            if (tvSplitPdfEmpty != null) tvSplitPdfEmpty.setVisibility(View.GONE);
        }
    }

    private void fetchSplitStudyMaterials() {
        if (TextUtils.isEmpty(studentId) || TextUtils.isEmpty(batchId)) {
            if (tvSplitPdfEmpty != null) {
                tvSplitPdfEmpty.setText("Student batch info unavailable.");
                tvSplitPdfEmpty.setVisibility(View.VISIBLE);
            }
            return;
        }
        if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.VISIBLE);
        splitPdfExecutor.execute(() -> {
            try {
                String authToken = SharedPref.getInstance(this).getStringValue(AppConsts.TOKEN, "");
                String q = "student_id=" + URLEncoder.encode(studentId, "UTF-8")
                        + "&batch_id=" + URLEncoder.encode(batchId, "UTF-8")
                        + "&token=" + URLEncoder.encode(authToken, "UTF-8");
                String bnpJson = httpGetString(AppConsts.BASE_URL + "Home/list_book_notes_paper?" + q);
                String hwJson = httpGetString(AppConsts.BASE_URL + "Home/homework_list?" + q);

                List<SplitPdfItem> booksTmp = new ArrayList<>();
                List<SplitPdfItem> notesTmp = new ArrayList<>();
                List<SplitPdfItem> hwTmp = new ArrayList<>();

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
                            String streamUrl = h.optString("streamUrl", "");
                            String attUrl = !TextUtils.isEmpty(streamUrl) ? streamUrl : h.optString("attachmentUrl", "");
                            String ext = h.optString("attachmentType", "");
                            String mime = h.optString("mimeType", "");
                            if (!TextUtils.isEmpty(attUrl) && ("pdf".equalsIgnoreCase(ext) || mime.toLowerCase(Locale.US).contains("pdf") || attUrl.toLowerCase(Locale.US).contains("homework/file/"))) {
                                String t = h.optString("title", "Homework");
                                JSONObject hdrs = h.optJSONObject("streamHeaders");
                                String auth = hdrs != null ? hdrs.optString("Authorization", "") : "";
                                hwTmp.add(new SplitPdfItem(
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
                    splitMaterialsLoaded = true;
                    if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                    switchSplitKind(activeSplitKind);
                });
            } catch (Exception e) {
                Log.e(TAG, "Error loading split study materials", e);
                runOnUiThread(() -> {
                    if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                    if (tvSplitPdfEmpty != null) {
                        tvSplitPdfEmpty.setText("Unable to load study PDFs.");
                        tvSplitPdfEmpty.setVisibility(View.VISIBLE);
                    }
                });
            }
        });
    }

    private void parsePdfArray(JSONArray arr, List<SplitPdfItem> dest, String materialType) {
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
                dest.add(new SplitPdfItem(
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

    private void loadSplitPdfItem(SplitPdfItem item) {
        if (item == null || TextUtils.isEmpty(item.url)) return;
        if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.VISIBLE);
        if (tvSplitPdfEmpty != null) tvSplitPdfEmpty.setVisibility(View.GONE);
        final String pdfKey = (!TextUtils.isEmpty(item.materialType) && !TextUtils.isEmpty(item.itemId))
                ? ("pdf_" + item.materialType + "_" + item.itemId)
                : ("pdf_" + Math.abs(item.url.hashCode()));

        if (OfflineVideoManager.isOfflinePlayAllowed(this, pdfKey, batchId)) {
            splitPdfExecutor.execute(() -> {
                File dec = OfflineVideoManager.decryptPdfToCache(this, pdfKey);
                runOnUiThread(() -> {
                    if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                    if (dec != null && dec.exists() && splitPdfRendererView != null) {
                        splitPdfRendererView.setVisibility(View.VISIBLE);
                        splitPdfRendererView.initWithFile(dec);
                    } else if (tvSplitPdfEmpty != null) {
                        tvSplitPdfEmpty.setText("Failed to decrypt offline PDF.");
                        tvSplitPdfEmpty.setVisibility(View.VISIBLE);
                    }
                });
            });
            return;
        }

        downloadSplitPdfWithRetry(item, pdfKey, true);
    }

    private void downloadSplitPdfWithRetry(SplitPdfItem item, String pdfKey, boolean allowRetry) {
        java.util.Map<String, String> hdrs = !TextUtils.isEmpty(item.streamAuth)
                ? Collections.singletonMap("Authorization", item.streamAuth)
                : null;
        OfflineVideoManager.downloadVideo(
                this,
                pdfKey,
                item.title,
                batchId,
                "",
                "",
                activeSplitKind,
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
                            File dec = OfflineVideoManager.decryptPdfToCache(VideoPlayerActivity.this, pdfKey);
                            runOnUiThread(() -> {
                                if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                                if (dec != null && dec.exists() && splitPdfRendererView != null) {
                                    splitPdfRendererView.setVisibility(View.VISIBLE);
                                    splitPdfRendererView.initWithFile(dec);
                                } else if (tvSplitPdfEmpty != null) {
                                    tvSplitPdfEmpty.setText("Failed to open encrypted PDF.");
                                    tvSplitPdfEmpty.setVisibility(View.VISIBLE);
                                }
                            });
                        });
                    }

                    @Override
                    public void onError(String id, String message) {
                        if (allowRetry && !TextUtils.isEmpty(item.materialType) && !TextUtils.isEmpty(item.itemId)) {
                            splitPdfExecutor.execute(() -> {
                                JSONObject fresh = OfflineVideoManager.fetchMaterialAccessSync(VideoPlayerActivity.this, batchId, item.materialType, item.itemId);
                                if (fresh != null) {
                                    String fu = fresh.optString("streamUrl", "");
                                    if (!TextUtils.isEmpty(fu)) item.url = fu;
                                    JSONObject fh = fresh.optJSONObject("streamHeaders");
                                    if (fh != null) item.streamAuth = fh.optString("Authorization", item.streamAuth);
                                    item.encrypted = fresh.optBoolean("encrypted", item.encrypted);
                                    item.decKey = fresh.optString("decKey", item.decKey);
                                    item.decIv = fresh.optString("decIv", item.decIv);
                                    downloadSplitPdfWithRetry(item, pdfKey, false);
                                    return;
                                }
                                runOnUiThread(() -> {
                                    if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                                    if (tvSplitPdfEmpty != null) {
                                        tvSplitPdfEmpty.setText("Failed to open PDF: " + message);
                                        tvSplitPdfEmpty.setVisibility(View.VISIBLE);
                                    }
                                });
                            });
                            return;
                        }
                        runOnUiThread(() -> {
                            if (splitPdfProgress != null) splitPdfProgress.setVisibility(View.GONE);
                            if (tvSplitPdfEmpty != null) {
                                tvSplitPdfEmpty.setText("Failed to open PDF: " + message);
                                tvSplitPdfEmpty.setVisibility(View.VISIBLE);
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
}
