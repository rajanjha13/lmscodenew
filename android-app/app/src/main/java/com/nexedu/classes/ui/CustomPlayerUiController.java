package com.nexedu.classes.ui;

import android.app.Activity;
import android.content.Context;
import android.content.pm.ActivityInfo;
import android.os.Handler;
import android.os.Looper;
import android.text.TextUtils;
import android.view.LayoutInflater;
import android.view.View;
import android.widget.FrameLayout;
import android.widget.ImageButton;
import android.widget.ProgressBar;
import android.widget.SeekBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;

import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.nexedu.classes.AppConsts;
import com.nexedu.classes.R;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.sharedpref.SharedPref;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.PlayerConstants;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.YouTubePlayer;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.listeners.AbstractYouTubePlayerListener;
import com.pierfrancescosoffritti.androidyoutubeplayer.core.player.views.YouTubePlayerView;

import java.net.InetAddress;
import java.net.NetworkInterface;
import java.util.Collections;
import java.util.List;
import java.util.Random;

public class CustomPlayerUiController extends AbstractYouTubePlayerListener {

    private final View rootView;
    private final Context context;
    private final YouTubePlayer youTubePlayer;
    private final YouTubePlayerView youTubePlayerView;

    public interface FullScreenListener {
        void onEnterFullscreen();
        void onExitFullscreen();
    }

    private FullScreenListener fullScreenListener;

    private final View controlsContainer;
    private final ImageButton btnPlayPause;
    private final ImageButton btnRewind;
    private final ImageButton btnForward;
    private final ImageButton btnFullscreen;
    private final ImageButton btnQuality;
    private final TextView btnSpeed;
    private final SeekBar seekBar;
    private final TextView tvCurrentTime;
    private final TextView tvDuration;
    private final ProgressBar bufferingProgress;
    private final TextView tvTitle;
    
    // Floating Watermark
    private final TextView tvWatermarkFloating;
    private final Handler watermarkHandler = new Handler(Looper.getMainLooper());
    private final Random random = new Random();
    private String watermarkText = "";

    private boolean isPlaying = false;
    private boolean isFullscreen = false;
    private float videoDuration = 0f;
    private boolean isUserSeeking = false;
    private float currentSpeed = 1.0f;

    private final Handler hideHandler = new Handler(Looper.getMainLooper());
    private final Handler seekBarUpdateHandler = new Handler(Looper.getMainLooper());
    private static final int HIDE_DELAY = 3000;
    private static final int SEEKBAR_UPDATE_INTERVAL = 100;

    private final Runnable hideControlsRunnable = () -> {
        if (isPlaying) {
            hideControls();
        }
    };

    private final Runnable seekBarUpdateRunnable = new Runnable() {
        @Override
        public void run() {
            if (isPlaying && !isUserSeeking) {
                seekBarUpdateHandler.postDelayed(this, SEEKBAR_UPDATE_INTERVAL);
            }
        }
    };

    // Watermark Logic Runnable
    private final Runnable watermarkRunnable = new Runnable() {
        @Override
        public void run() {
            if (tvWatermarkFloating == null) return;

            if (tvWatermarkFloating.getVisibility() == View.VISIBLE) {
                // Currently visible, hide it
                tvWatermarkFloating.setVisibility(View.GONE);
                // Wait for a random interval before showing again (10 to 30 seconds)
                int nextDelay = 10000 + random.nextInt(20000);
                watermarkHandler.postDelayed(this, nextDelay);
            } else {
                // Currently hidden, show it at a random position
                showRandomWatermark();
                // Keep visible for a random duration (5 to 10 seconds)
                int visibleDuration = 5000 + random.nextInt(5000);
                watermarkHandler.postDelayed(this, visibleDuration);
            }
        }
    };

    public CustomPlayerUiController(Context context, YouTubePlayerView youTubePlayerView,
                                    YouTubePlayer youTubePlayer, String title,
                                    FullScreenListener fullScreenListener) {
        this.context = context;
        this.youTubePlayer = youTubePlayer;
        this.youTubePlayerView = youTubePlayerView;
        this.fullScreenListener = fullScreenListener;

        rootView = LayoutInflater.from(context).inflate(R.layout.custom_player_controls, null);

        controlsContainer = rootView.findViewById(R.id.controlsContainer);
        btnPlayPause = rootView.findViewById(R.id.btnPlayPause);
        btnRewind = rootView.findViewById(R.id.btnRewind);
        btnForward = rootView.findViewById(R.id.btnForward);
        btnFullscreen = rootView.findViewById(R.id.btnFullscreen);
        btnQuality = rootView.findViewById(R.id.btnQuality);
        btnSpeed = rootView.findViewById(R.id.btnSpeed);
        seekBar = rootView.findViewById(R.id.seekBar);
        tvCurrentTime = rootView.findViewById(R.id.tvCurrentTime);
        tvDuration = rootView.findViewById(R.id.tvDuration);
        bufferingProgress = rootView.findViewById(R.id.bufferingProgress);
        tvTitle = rootView.findViewById(R.id.tvTitle);
        
        tvWatermarkFloating = rootView.findViewById(R.id.tvWatermarkFloating);

        if (tvTitle != null && title != null) {
            tvTitle.setText(title);
        }

        prepareWatermarkText();

        youTubePlayerView.setCustomPlayerUi(rootView);
        youTubePlayer.addListener(this);

        setupClickListeners();
        setupSeekBar();
        
        // Start the floating watermark cycle
        startWatermarkCycle();
    }

    private void prepareWatermarkText() {
        try {
            SharedPref sharedPref = SharedPref.getInstance(context);
            ModelLogin.Data userData = sharedPref.getUser(AppConsts.STUDENT_DATA);
            
            String phone = "Student";
            if (userData != null && !TextUtils.isEmpty(userData.getMobile())) {
                phone = userData.getMobile();
            } else if (userData != null) {
                phone = userData.getEnrollmentId();
            }

            String ipAddress = getIPAddress(true);
            if (TextUtils.isEmpty(ipAddress)) {
                ipAddress = "Hidden";
            }

            watermarkText = phone + " | " + ipAddress;
        } catch (Exception e) {
            watermarkText = (context != null ? context.getString(R.string.app_name) : "Student") + " Secure";
        }
    }

    private void startWatermarkCycle() {
        watermarkHandler.removeCallbacks(watermarkRunnable);
        watermarkHandler.postDelayed(watermarkRunnable, 2000); // Start after 2 seconds
    }

    private void showRandomWatermark() {
        if (tvWatermarkFloating == null || TextUtils.isEmpty(watermarkText)) return;

        tvWatermarkFloating.setText(watermarkText);
        
        // Ensure parent dimensions are known
        rootView.post(() -> {
            int parentWidth = rootView.getWidth();
            int parentHeight = rootView.getHeight();
            
            if (parentWidth <= 0 || parentHeight <= 0) return;

            // Get watermark dimensions
            tvWatermarkFloating.measure(View.MeasureSpec.UNSPECIFIED, View.MeasureSpec.UNSPECIFIED);
            int width = tvWatermarkFloating.getMeasuredWidth();
            int height = tvWatermarkFloating.getMeasuredHeight();

            // Calculate random margins within safe area (avoid edges slightly)
            int maxX = Math.max(0, parentWidth - width - 100);
            int maxY = Math.max(0, parentHeight - height - 150); // Account for bottom controls

            float randomX = 50 + (maxX > 0 ? random.nextInt(maxX) : 0);
            float randomY = 50 + (maxY > 0 ? random.nextInt(maxY) : 0);

            tvWatermarkFloating.setX(randomX);
            tvWatermarkFloating.setY(randomY);
            
            // Set random rotation
            tvWatermarkFloating.setRotation(random.nextInt(40) - 20); // -20 to +20 degrees
            
            tvWatermarkFloating.setVisibility(View.VISIBLE);
        });
    }

    private String getIPAddress(boolean useIPv4) {
        try {
            List<NetworkInterface> interfaces = Collections.list(NetworkInterface.getNetworkInterfaces());
            for (NetworkInterface intf : interfaces) {
                List<InetAddress> addrs = Collections.list(intf.getInetAddresses());
                for (InetAddress addr : addrs) {
                    if (!addr.isLoopbackAddress()) {
                        String sAddr = addr.getHostAddress();
                        boolean isIPv4 = sAddr.indexOf(':') < 0;

                        if (useIPv4) {
                            if (isIPv4) return sAddr;
                        } else {
                            if (!isIPv4) {
                                int delim = sAddr.indexOf('%');
                                return delim < 0 ? sAddr.toUpperCase() : sAddr.substring(0, delim).toUpperCase();
                            }
                        }
                    }
                }
            }
        } catch (Exception ignored) { }
        return "";
    }

    public void setFullscreenState(boolean fullscreen) {
        this.isFullscreen = fullscreen;
        updateFullscreenButton();
    }

    private void setupClickListeners() {
        btnPlayPause.setOnClickListener(v -> {
            if (isPlaying) {
                youTubePlayer.pause();
            } else {
                youTubePlayer.play();
            }
            resetHideTimer();
        });

        btnRewind.setOnClickListener(v -> {
            float currentTime = seekBar.getProgress();
            float newTime = Math.max(0, currentTime - 10);
            youTubePlayer.seekTo(newTime);
            resetHideTimer();
        });

        btnForward.setOnClickListener(v -> {
            if (videoDuration > 0) {
                float currentTime = seekBar.getProgress();
                float newTime = Math.min(videoDuration, currentTime + 10);
                youTubePlayer.seekTo(newTime);
                resetHideTimer();
            }
        });

        btnFullscreen.setOnClickListener(v -> {
            // Lock a real landscape orientation even if the device's auto-rotate
            // setting is off. The activity listener manages the player chrome.
            if (context instanceof Activity) {
                ((Activity) context).setRequestedOrientation(isFullscreen
                        ? ActivityInfo.SCREEN_ORIENTATION_UNSPECIFIED
                        : ActivityInfo.SCREEN_ORIENTATION_LANDSCAPE);
            }
            if (fullScreenListener != null) {
                if (isFullscreen) {
                    fullScreenListener.onExitFullscreen();
                } else {
                    fullScreenListener.onEnterFullscreen();
                }
                resetHideTimer();
            }
        });

        if (btnSpeed != null) {
            btnSpeed.setOnClickListener(v -> showSpeedOptions());
        }

        if (btnQuality != null) {
            btnQuality.setOnClickListener(v -> showQualityInfo());
        }

        rootView.setOnClickListener(v -> {
            if (controlsContainer.getVisibility() == View.VISIBLE) {
                hideControls();
            } else {
                showControls();
                resetHideTimer();
            }
        });
    }

    private void showSpeedOptions() {
        final String[] speeds = {"0.25x", "0.5x", "0.75x", "Normal", "1.25x", "1.5x", "1.75x", "2.0x"};
        final float[] speedValues = {0.25f, 0.5f, 0.75f, 1.0f, 1.25f, 1.5f, 1.75f, 2.0f};

        int currentSelection = 3; 
        for (int i = 0; i < speedValues.length; i++) {
            if (speedValues[i] == currentSpeed) {
                currentSelection = i;
                break;
            }
        }

        new MaterialAlertDialogBuilder(context)
                .setTitle("Playback Speed")
                .setSingleChoiceItems(speeds, currentSelection, (dialog, which) -> {
                    currentSpeed = speedValues[which];
                    
                    PlayerConstants.PlaybackRate rate;
                    switch (which) {
                        case 0: rate = PlayerConstants.PlaybackRate.RATE_0_25; break;
                        case 1: rate = PlayerConstants.PlaybackRate.RATE_0_5; break;
                        case 2: rate = PlayerConstants.PlaybackRate.RATE_0_75; break;
                        case 4: rate = PlayerConstants.PlaybackRate.RATE_1_25; break;
                        case 5: rate = PlayerConstants.PlaybackRate.RATE_1_5; break;
                        case 6: rate = PlayerConstants.PlaybackRate.RATE_1_75; break;
                        case 7: rate = PlayerConstants.PlaybackRate.RATE_2; break;
                        default: rate = PlayerConstants.PlaybackRate.RATE_1; break;
                    }
                    
                    youTubePlayer.setPlaybackRate(rate);
                    
                    if (btnSpeed != null) {
                        btnSpeed.setText(speeds[which].equals("Normal") ? "1.0x" : speeds[which]);
                    }
                    
                    dialog.dismiss();
                    resetHideTimer();
                })
                .show();
    }

    private void showQualityInfo() {
        new MaterialAlertDialogBuilder(context)
                .setTitle("Video Quality")
                .setMessage("To prevent buffering, YouTube automatically provides the highest quality possible for your current internet connection. High Definition (HD) will trigger automatically on strong connections.")
                .setPositiveButton("OK", (dialog, which) -> dialog.dismiss())
                .show();
        resetHideTimer();
    }

    private void setupSeekBar() {
        seekBar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
            @Override
            public void onProgressChanged(SeekBar seekBar, int progress, boolean fromUser) {
                if (fromUser) {
                    tvCurrentTime.setText(formatTime(progress));
                }
            }

            @Override
            public void onStartTrackingTouch(SeekBar seekBar) {
                isUserSeeking = true;
                hideHandler.removeCallbacks(hideControlsRunnable);
            }

            @Override
            public void onStopTrackingTouch(SeekBar seekBar) {
                isUserSeeking = false;
                youTubePlayer.seekTo(seekBar.getProgress());
                resetHideTimer();
            }
        });
    }

    @Override
    public void onReady(@NonNull YouTubePlayer youTubePlayer) {
        bufferingProgress.setVisibility(View.GONE);
        showControls();
    }

    @Override
    public void onStateChange(@NonNull YouTubePlayer youTubePlayer, @NonNull PlayerConstants.PlayerState state) {
        switch (state) {
            case PLAYING:
                isPlaying = true;
                btnPlayPause.setImageResource(R.drawable.ic_pause);
                bufferingProgress.setVisibility(View.GONE);
                resetHideTimer();
                startSeekBarUpdate();
                break;
            case PAUSED:
                isPlaying = false;
                btnPlayPause.setImageResource(R.drawable.ic_play);
                bufferingProgress.setVisibility(View.GONE);
                showControls();
                hideHandler.removeCallbacks(hideControlsRunnable);
                stopSeekBarUpdate();
                break;
            case BUFFERING:
                bufferingProgress.setVisibility(View.VISIBLE);
                break;
            case ENDED:
                isPlaying = false;
                btnPlayPause.setImageResource(R.drawable.ic_play);
                bufferingProgress.setVisibility(View.GONE);
                showControls();
                hideHandler.removeCallbacks(hideControlsRunnable);
                stopSeekBarUpdate();
                break;
            default:
                bufferingProgress.setVisibility(View.GONE);
                break;
        }
    }

    @Override
    public void onPlaybackRateChange(@NonNull YouTubePlayer youTubePlayer, @NonNull PlayerConstants.PlaybackRate playbackRate) {
        String speedText = "1.0x";
        switch (playbackRate) {
            case RATE_0_25: speedText = "0.25x"; currentSpeed = 0.25f; break;
            case RATE_0_5: speedText = "0.5x"; currentSpeed = 0.5f; break;
            case RATE_0_75: speedText = "0.75x"; currentSpeed = 0.75f; break;
            case RATE_1: speedText = "1.0x"; currentSpeed = 1.0f; break;
            case RATE_1_25: speedText = "1.25x"; currentSpeed = 1.25f; break;
            case RATE_1_5: speedText = "1.5x"; currentSpeed = 1.5f; break;
            case RATE_1_75: speedText = "1.75x"; currentSpeed = 1.75f; break;
            case RATE_2: speedText = "2.0x"; currentSpeed = 2.0f; break;
        }
        if (btnSpeed != null) {
            btnSpeed.setText(speedText);
        }
    }

    @Override
    public void onCurrentSecond(@NonNull YouTubePlayer youTubePlayer, float second) {
        if (!isUserSeeking) {
            seekBar.setProgress((int) second);
            tvCurrentTime.setText(formatTime((int) second));
        }
    }

    @Override
    public void onVideoDuration(@NonNull YouTubePlayer youTubePlayer, float duration) {
        videoDuration = duration;
        seekBar.setMax((int) duration);
        tvDuration.setText(formatTime((int) duration));
    }

    private void showControls() {
        controlsContainer.setVisibility(View.VISIBLE);
        controlsContainer.animate().alpha(1f).setDuration(200).start();
    }

    private void hideControls() {
        controlsContainer.animate().alpha(0f).setDuration(200)
                .withEndAction(() -> controlsContainer.setVisibility(View.GONE)).start();
    }

    private void resetHideTimer() {
        hideHandler.removeCallbacks(hideControlsRunnable);
        if (isPlaying) {
            hideHandler.postDelayed(hideControlsRunnable, HIDE_DELAY);
        }
    }

    private void startSeekBarUpdate() {
        seekBarUpdateHandler.removeCallbacks(seekBarUpdateRunnable);
        seekBarUpdateHandler.post(seekBarUpdateRunnable);
    }

    private void stopSeekBarUpdate() {
        seekBarUpdateHandler.removeCallbacks(seekBarUpdateRunnable);
    }

    private void updateFullscreenButton() {
        if (isFullscreen) {
            btnFullscreen.setImageResource(R.drawable.ic_fullscreen_exit);
        } else {
            btnFullscreen.setImageResource(R.drawable.ic_fullscreen);
        }
    }

    private String formatTime(int seconds) {
        int hours = seconds / 3600;
        int minutes = (seconds % 3600) / 60;
        int secs = seconds % 60;
        if (hours > 0) {
            return String.format("%d:%02d:%02d", hours, minutes, secs);
        } else {
            return String.format("%d:%02d", minutes, secs);
        }
    }

    public void release() {
        hideHandler.removeCallbacks(hideControlsRunnable);
        seekBarUpdateHandler.removeCallbacks(seekBarUpdateRunnable);
        watermarkHandler.removeCallbacks(watermarkRunnable);
        youTubePlayer.removeListener(this);
    }
}
