package com.nexedu.classes.utils;

import android.content.Context;
import android.net.Uri;
import android.os.Handler;
import android.os.Looper;
import android.security.keystore.KeyGenParameterSpec;
import android.security.keystore.KeyProperties;
import android.text.TextUtils;
import android.util.Base64;
import android.util.Log;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.annotation.OptIn;
import androidx.media3.common.C;
import androidx.media3.common.util.UnstableApi;
import androidx.media3.datasource.BaseDataSource;
import androidx.media3.datasource.DataSource;
import androidx.media3.datasource.DataSpec;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.model.modellogin.ModelLogin;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import org.json.JSONObject;

import java.io.EOFException;
import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.io.InputStream;
import java.io.RandomAccessFile;
import java.math.BigInteger;
import java.nio.charset.StandardCharsets;
import java.security.KeyStore;
import java.security.MessageDigest;
import java.security.SecureRandom;
import java.util.Arrays;
import java.util.HashSet;
import java.util.List;
import java.util.Map;
import java.util.Set;
import java.util.concurrent.ConcurrentHashMap;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;
import java.util.concurrent.TimeUnit;

import javax.crypto.Cipher;
import javax.crypto.KeyGenerator;
import javax.crypto.SecretKey;
import javax.crypto.spec.GCMParameterSpec;
import javax.crypto.spec.IvParameterSpec;
import javax.crypto.spec.SecretKeySpec;

import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.Response;
import okhttp3.ResponseBody;

/**
 * App-only AES-256-CTR encrypted offline lecture storage & seekable Media3 DataSource.
 * Encrypted chunks live inside app-private filesDir/offline_lectures; zero plaintext
 * media files are ever written to device storage.
 */
public final class OfflineVideoManager {

    private static final String TAG = "OfflineVideoManager";
    private static final String DIR_NAME = "offline_lectures";
    private static final String KEYSTORE_ALIAS = "nexedu_offline_master_key_v1";
    private static final String PREF_WRAPPED_KEY = "offline_aes_wrapped_v1";
    private static final String PREF_FALLBACK_KEY = "offline_aes_raw_v1";
    private static final String OFFLINE_SCHEME = "nexedu-offline";
    private static final int BUFFER_SIZE = 65536; // 64 KB (multiple of 16-byte AES block)
    /** Max offline grace period without an online app_sync_state verification (3 days). */
    private static final long OFFLINE_MAX_LEASE_MS = 3L * 24L * 60L * 60L * 1000L;

    private static final ExecutorService DOWNLOAD_POOL = Executors.newFixedThreadPool(2);
    private static final Handler MAIN_HANDLER = new Handler(Looper.getMainLooper());
    private static final Map<String, Integer> ACTIVE_PROGRESS = new ConcurrentHashMap<>();

    public interface DownloadListener {
        void onProgress(String videoId, int percent);
        void onCompleted(String videoId);
        void onError(String videoId, String message);
    }

    private OfflineVideoManager() {}

    public static String sanitizeId(String videoId) {
        if (TextUtils.isEmpty(videoId)) return "";
        return videoId.trim().replaceAll("[^a-zA-Z0-9_-]", "_");
    }

    public static File getOfflineDir(Context ctx) {
        File dir = new File(ctx.getApplicationContext().getFilesDir(), DIR_NAME);
        if (!dir.exists()) {
            //noinspection ResultOfMethodCallIgnored
            dir.mkdirs();
        }
        return dir;
    }

    public static File getEncryptedFile(Context ctx, String videoId) {
        return new File(getOfflineDir(ctx), sanitizeId(videoId) + ".enc");
    }

    private static File getTempFile(Context ctx, String videoId) {
        return new File(getOfflineDir(ctx), sanitizeId(videoId) + ".enc.tmp");
    }

    private static File getMetaFile(Context ctx, String videoId) {
        return new File(getOfflineDir(ctx), sanitizeId(videoId) + ".meta.json");
    }

    public static boolean isDownloaded(Context ctx, String videoId) {
        String safe = sanitizeId(videoId);
        if (ctx == null || TextUtils.isEmpty(safe)) return false;
        File enc = getEncryptedFile(ctx, safe);
        File meta = getMetaFile(ctx, safe);
        return enc.exists() && enc.length() > 0 && meta.exists();
    }

    /**
     * Checks whether a downloaded lecture can be played offline right now:
     * 1. File exists and matches expected batchId.
     * 2. Student's cached enrolled batch list still contains that batchId.
     * 3. Online verification lease hasn't expired (prevents indefinite Airplane Mode bypass).
     * 4. Rejects backward device clock tampering.
     */
    public static boolean isOfflinePlayAllowed(Context ctx, String videoId, String expectedBatchId) {
        if (!isDownloaded(ctx, videoId)) return false;
        JSONObject meta = readMetaJson(ctx, videoId);
        if (meta == null) return false;

        String metaBatch = meta.optString("batchId", "").trim();
        if (!TextUtils.isEmpty(expectedBatchId) && !TextUtils.isEmpty(metaBatch)
                && !expectedBatchId.trim().equals(metaBatch)) {
            return false;
        }

        // Verify batch is still in student's locally reconciled enrolled batch list
        if (!TextUtils.isEmpty(metaBatch)) {
            SharedPref sp = SharedPref.getInstance(ctx);
            com.nexedu.classes.model.modellogin.ModelLogin.Data user =
                    sp.getUser(com.nexedu.classes.AppConsts.STUDENT_DATA);
            if (user == null || TextUtils.isEmpty(user.getBatchId())) {
                return false;
            }
            List<String> enrolled = Arrays.asList(user.getBatchId().split(","));
            boolean found = false;
            for (String b : enrolled) {
                if (metaBatch.equals(b.trim())) {
                    found = true;
                    break;
                }
            }
            if (!found) {
                deleteOfflineVideo(ctx, videoId);
                return false;
            }
        }

        long now = System.currentTimeMillis();
        long verifiedAt = meta.optLong("lastVerifiedAt", meta.optLong("downloadedAt", 0L));
        if (verifiedAt <= 0L) return false;
        // Clock rolled back significantly before verification time -> block offline bypass
        if (now + 300_000L < verifiedAt) {
            return false;
        }
        return (now - verifiedAt) <= OFFLINE_MAX_LEASE_MS;
    }

    /**
     * Called after online app_sync_state succeeds: deletes offline lectures for any
     * revoked/expired batches and renews the offline lease for active batches.
     */
    public static void syncOfflineAccessWithEnrolledBatches(Context ctx, List<String> activeBatchIds) {
        if (ctx == null) return;
        File dir = new File(ctx.getApplicationContext().getFilesDir(), DIR_NAME);
        if (!dir.exists() || !dir.isDirectory()) return;

        Set<String> active = new HashSet<>();
        if (activeBatchIds != null) {
            for (String b : activeBatchIds) {
                if (!TextUtils.isEmpty(b)) active.add(b.trim());
            }
        }

        File[] files = dir.listFiles();
        if (files == null) return;
        long now = System.currentTimeMillis();
        for (File f : files) {
            String name = f.getName();
            if (!name.endsWith(".meta.json")) continue;
            try {
                JSONObject meta = readMetaFile(f);
                if (meta == null) continue;
                String vid = meta.optString("videoId", "");
                String batchId = meta.optString("batchId", "").trim();
                if (TextUtils.isEmpty(batchId) || !active.contains(batchId)) {
                    if (!TextUtils.isEmpty(vid)) {
                        deleteOfflineVideo(ctx, vid);
                    } else {
                        //noinspection ResultOfMethodCallIgnored
                        f.delete();
                    }
                    continue;
                }
                meta.put("lastVerifiedAt", now);
                try (FileOutputStream mfos = new FileOutputStream(f)) {
                    mfos.write(meta.toString().getBytes(StandardCharsets.UTF_8));
                }
            } catch (Exception e) {
                Log.w(TAG, "Error reconciling offline meta " + name, e);
            }
        }
    }

    private static JSONObject readMetaJson(Context ctx, String videoId) {
        return readMetaFile(getMetaFile(ctx, sanitizeId(videoId)));
    }

    private static JSONObject readMetaFile(File file) {
        if (file == null || !file.exists()) return null;
        try (java.io.FileInputStream fis = new java.io.FileInputStream(file)) {
            byte[] data = new byte[(int) file.length()];
            int read = 0;
            while (read < data.length) {
                int r = fis.read(data, read, data.length - read);
                if (r < 0) break;
                read += r;
            }
            return new JSONObject(new String(data, 0, read, StandardCharsets.UTF_8));
        } catch (Exception e) {
            return null;
        }
    }

    public static boolean isDownloading(String videoId) {
        String safe = sanitizeId(videoId);
        return !TextUtils.isEmpty(safe) && ACTIVE_PROGRESS.containsKey(safe);
    }

    /** Returns {count, totalBytes} of completed downloaded offline videos. */
    public static long[] getDownloadedSummary(Context ctx) {
        long count = 0;
        long bytes = 0;
        if (ctx == null) return new long[]{0, 0};
        File dir = new File(ctx.getApplicationContext().getFilesDir(), DIR_NAME);
        if (!dir.exists() || !dir.isDirectory()) return new long[]{0, 0};
        File[] files = dir.listFiles();
        if (files == null) return new long[]{0, 0};
        for (File f : files) {
            if (f != null && f.isFile() && f.getName().endsWith(".enc") && f.length() > 0) {
                count++;
                bytes += f.length();
            }
        }
        return new long[]{count, bytes};
    }

    /** Deletes all downloaded offline videos, temp files, and metadata. Returns {deletedVideoCount, freedBytes}. */
    public static long[] deleteAllOfflineVideos(Context ctx) {
        long deletedVideos = 0;
        long freedBytes = 0;
        if (ctx == null) return new long[]{0, 0};
        File dir = new File(ctx.getApplicationContext().getFilesDir(), DIR_NAME);
        if (!dir.exists() || !dir.isDirectory()) return new long[]{0, 0};
        File[] files = dir.listFiles();
        if (files == null) return new long[]{0, 0};
        for (File f : files) {
            if (f == null || !f.isFile()) continue;
            long len = f.length();
            boolean isEnc = f.getName().endsWith(".enc");
            if (f.delete()) {
                freedBytes += len;
                if (isEnc) deletedVideos++;
            }
        }
        return new long[]{deletedVideos, freedBytes};
    }

    public static int getDownloadProgress(String videoId) {
        String safe = sanitizeId(videoId);
        Integer p = ACTIVE_PROGRESS.get(safe);
        return p != null ? p : -1;
    }

    public static Uri buildOfflineUri(String videoId) {
        return new Uri.Builder()
                .scheme(OFFLINE_SCHEME)
                .authority("lecture")
                .appendPath(sanitizeId(videoId))
                .build();
    }

    public static boolean isOfflineUri(@Nullable Uri uri) {
        return uri != null && OFFLINE_SCHEME.equalsIgnoreCase(uri.getScheme());
    }

    public static boolean deleteOfflineVideo(Context ctx, String videoId) {
        if (ctx == null || TextUtils.isEmpty(videoId)) return false;
        String safe = sanitizeId(videoId);
        boolean ok = true;
        File enc = getEncryptedFile(ctx, safe);
        File tmp = getTempFile(ctx, safe);
        File meta = getMetaFile(ctx, safe);
        if (enc.exists()) ok &= enc.delete();
        if (tmp.exists()) ok &= tmp.delete();
        if (meta.exists()) ok &= meta.delete();
        return ok;
    }

    public static void clearAllOfflineVideos(Context ctx) {
        if (ctx == null) return;
        ACTIVE_PROGRESS.clear();
        File dir = new File(ctx.getApplicationContext().getFilesDir(), DIR_NAME);
        if (dir.exists() && dir.isDirectory()) {
            File[] files = dir.listFiles();
            if (files != null) {
                for (File f : files) {
                    //noinspection ResultOfMethodCallIgnored
                    f.delete();
                }
            }
        }
    }

    public static void downloadVideo(
            Context context,
            final String videoId,
            final String title,
            final String batchId,
            final String streamUrl,
            final String videoType,
            final DownloadListener listener
    ) {
        downloadVideo(context, videoId, title, batchId, "", "", "", streamUrl, videoType, listener);
    }

    public static boolean isRootedDevice() {
        String[] paths = {
                "/system/app/Superuser.apk", "/sbin/su", "/system/bin/su",
                "/system/xbin/su", "/data/local/xbin/su", "/data/local/bin/su",
                "/system/sd/xbin/su", "/system/bin/failsafe/su", "/data/local/su",
                "/sbin/magisk", "/system/bin/magisk"
        };
        for (String p : paths) {
            try {
                if (new File(p).exists()) return true;
            } catch (Exception ignored) {}
        }
        String tags = android.os.Build.TAGS;
        return tags != null && tags.contains("test-keys");
    }

    public static void downloadVideo(
            Context context,
            final String videoId,
            final String title,
            final String batchId,
            final String batchName,
            final String subjectName,
            final String chapterName,
            final String streamUrl,
            final String videoType,
            final DownloadListener listener
    ) {
        downloadVideo(context, videoId, title, batchId, batchName, subjectName, chapterName, streamUrl, videoType, null, false, null, null, listener);
    }

    public static void downloadVideo(
            Context context,
            final String videoId,
            final String title,
            final String batchId,
            final String batchName,
            final String subjectName,
            final String chapterName,
            final String streamUrl,
            final String videoType,
            final Map<String, String> extraHeaders,
            final boolean externalEncrypted,
            final String decKeyHex,
            final String decIvHex,
            final DownloadListener listener
    ) {
        final Context appCtx = context.getApplicationContext();
        final String safeId = sanitizeId(videoId);
        if (TextUtils.isEmpty(safeId) || TextUtils.isEmpty(streamUrl)) {
            if (listener != null) {
                MAIN_HANDLER.post(() -> listener.onError(videoId, "Invalid lecture stream URL."));
            }
            return;
        }
        if (ACTIVE_PROGRESS.containsKey(safeId)) {
            return;
        }
        ACTIVE_PROGRESS.put(safeId, 0);

        DOWNLOAD_POOL.execute(() -> {
            File tmpFile = getTempFile(appCtx, safeId);
            File finalFile = getEncryptedFile(appCtx, safeId);
            File metaFile = getMetaFile(appCtx, safeId);

            try {
                final boolean isPreEncrypted = externalEncrypted
                        && !TextUtils.isEmpty(decKeyHex) && decKeyHex.length() == 64
                        && !TextUtils.isEmpty(decIvHex) && decIvHex.length() == 32;
                byte[] aesKey = isPreEncrypted ? hexToBytes(decKeyHex) : getOrCreateMasterDataKey(appCtx);
                byte[] baseIv = isPreEncrypted ? hexToBytes(decIvHex) : deriveVideoIv(safeId);

                OkHttpClient client = new OkHttpClient.Builder()
                        .connectTimeout(25, TimeUnit.SECONDS)
                        .readTimeout(120, TimeUnit.SECONDS)
                        .followRedirects(true)
                        .followSslRedirects(true)
                        .build();

                long totalBytes = -1L;
                long downloaded = 0L;
                if (tmpFile.exists()) {
                    //noinspection ResultOfMethodCallIgnored
                    tmpFile.delete();
                }

                try (FileOutputStream fos = new FileOutputStream(tmpFile)) {
                    byte[] buffer = new byte[BUFFER_SIZE];
                    int lastReportedPct = 0;

                    while (true) {
                        // Fetch in 4 MB chunks so Drive proxy responds fast and reliably
                        long chunkEnd = downloaded + (4L * 1024L * 1024L) - 1L;
                        if (totalBytes > 0 && chunkEnd >= totalBytes) {
                            chunkEnd = totalBytes - 1L;
                        }

                        Request.Builder reqBuilder = new Request.Builder()
                                .url(streamUrl)
                                .header("Range", "bytes=" + downloaded + "-" + chunkEnd);
                        if (extraHeaders != null && !extraHeaders.isEmpty()) {
                            for (Map.Entry<String, String> entry : extraHeaders.entrySet()) {
                                if (entry.getKey() != null && entry.getValue() != null) {
                                    reqBuilder.header(entry.getKey(), entry.getValue());
                                }
                            }
                        } else {
                            reqBuilder.header("X-NexEdu-Client", "android");
                        }
                        Request req = reqBuilder.build();

                        try (Response resp = client.newCall(req).execute()) {
                            if (!resp.isSuccessful() && resp.code() != 206) {
                                throw new IOException("Server returned HTTP " + resp.code());
                            }
                            if (totalBytes < 0) {
                                String cr = resp.header("Content-Range");
                                if (cr != null && cr.contains("/")) {
                                    try {
                                        String totalStr = cr.substring(cr.indexOf('/') + 1).trim();
                                        if (!"*".equals(totalStr)) {
                                            totalBytes = Long.parseLong(totalStr);
                                        }
                                    } catch (Exception ignored) {}
                                }
                            }

                            ResponseBody body = resp.body();
                            if (body == null) {
                                throw new IOException("Empty response body");
                            }

                            Cipher cipher = isPreEncrypted ? null : createCtrCipher(Cipher.ENCRYPT_MODE, aesKey, baseIv, downloaded);
                            try (InputStream is = body.byteStream()) {
                                int read;
                                while ((read = is.read(buffer)) != -1) {
                                    if (cipher != null) {
                                        byte[] encrypted = cipher.update(buffer, 0, read);
                                        if (encrypted != null && encrypted.length > 0) {
                                            fos.write(encrypted);
                                        }
                                    } else {
                                        fos.write(buffer, 0, read);
                                    }
                                    downloaded += read;
                                    if (totalBytes > 0) {
                                        int pct = (int) Math.min(99, (downloaded * 100L) / totalBytes);
                                        if (pct != lastReportedPct) {
                                            lastReportedPct = pct;
                                            ACTIVE_PROGRESS.put(safeId, pct);
                                            if (listener != null) {
                                                final int reportPct = pct;
                                                MAIN_HANDLER.post(() -> listener.onProgress(videoId, reportPct));
                                            }
                                        }
                                    }
                                }
                                if (cipher != null) {
                                    byte[] fin = cipher.doFinal();
                                    if (fin != null && fin.length > 0) {
                                        fos.write(fin);
                                    }
                                }
                            }

                            // Stop when full stream received or server didn't return 206 (single response)
                            if (resp.code() == 200 || (totalBytes > 0 && downloaded >= totalBytes)) {
                                break;
                            }
                            if (downloaded == 0) {
                                break;
                            }
                        }
                    }
                    fos.flush();
                }

                if (downloaded <= 0) {
                    throw new IOException("No video bytes downloaded.");
                }
                if (finalFile.exists()) {
                    //noinspection ResultOfMethodCallIgnored
                    finalFile.delete();
                }
                if (!tmpFile.renameTo(finalFile)) {
                    throw new IOException("Failed to finalize offline lecture file.");
                }

                long now = System.currentTimeMillis();
                JSONObject meta = new JSONObject();
                meta.put("videoId", videoId);
                meta.put("title", title != null ? title : "");
                meta.put("batchId", batchId != null ? batchId : "");
                meta.put("batchName", batchName != null ? batchName : "");
                meta.put("subjectName", subjectName != null ? subjectName : "");
                meta.put("chapterName", chapterName != null ? chapterName : "");
                meta.put("videoType", videoType != null ? videoType : "gdrive");
                meta.put("sizeBytes", downloaded);
                meta.put("downloadedAt", now);
                meta.put("lastVerifiedAt", now);
                if (isPreEncrypted) {
                    meta.put("externalEnc", true);
                    meta.put("wrappedKey", wrapStringWithKeystore(decKeyHex + ":" + decIvHex));
                }
                try (FileOutputStream mfos = new FileOutputStream(metaFile)) {
                    mfos.write(meta.toString().getBytes(StandardCharsets.UTF_8));
                }

                ACTIVE_PROGRESS.remove(safeId);
                if (listener != null) {
                    MAIN_HANDLER.post(() -> listener.onCompleted(videoId));
                }
            } catch (Exception e) {
                Log.e(TAG, "Offline download failed for " + videoId, e);
                if (tmpFile.exists()) {
                    //noinspection ResultOfMethodCallIgnored
                    tmpFile.delete();
                }
                ACTIVE_PROGRESS.remove(safeId);
                final String msg = !TextUtils.isEmpty(e.getMessage()) ? e.getMessage() : "Download failed";
                if (listener != null) {
                    MAIN_HANDLER.post(() -> listener.onError(videoId, msg));
                }
            }
        });
    }

    @OptIn(markerClass = UnstableApi.class)
    public static DataSource.Factory createOfflineDataSourceFactory(final Context context) {
        final Context appCtx = context.getApplicationContext();
        return () -> new EncryptedOfflineDataSource(appCtx);
    }

    @OptIn(markerClass = UnstableApi.class)
    private static final class EncryptedOfflineDataSource extends BaseDataSource {

        private final Context appCtx;
        private Uri uri;
        private RandomAccessFile raf;
        private Cipher cipher;
        private byte[] aesKey;
        private byte[] baseIv;
        private long bytesRemaining;
        private long currentOffset;
        private boolean opened;

        EncryptedOfflineDataSource(Context appCtx) {
            super(false);
            this.appCtx = appCtx;
        }

        @Override
        public long open(@NonNull DataSpec dataSpec) throws IOException {
            try {
                uri = dataSpec.uri;
                transferInitializing(dataSpec);

                String videoId = uri.getLastPathSegment();
                if (TextUtils.isEmpty(videoId)) {
                    throw new IOException("Missing offline video ID");
                }
                File file = getEncryptedFile(appCtx, videoId);
                if (!file.exists()) {
                    throw new IOException("Offline lecture file not found");
                }

                JSONObject meta = readMetaJson(appCtx, videoId);
                if (meta != null && meta.optBoolean("externalEnc", false)) {
                    String[] pair = unwrapExternalPair(meta.optString("wrappedKey", ""));
                    if (pair == null) {
                        throw new IOException("External decryption key missing");
                    }
                    aesKey = hexToBytes(pair[0]);
                    baseIv = hexToBytes(pair[1]);
                } else {
                    aesKey = getOrCreateMasterDataKey(appCtx);
                    baseIv = deriveVideoIv(sanitizeId(videoId));
                }

                raf = new RandomAccessFile(file, "r");
                long fileLen = raf.length();
                if (dataSpec.position > fileLen) {
                    throw new EOFException("Seek position beyond file length");
                }

                currentOffset = dataSpec.position;
                raf.seek(currentOffset);
                cipher = createCtrCipher(Cipher.DECRYPT_MODE, aesKey, baseIv, currentOffset);

                if (dataSpec.length != C.LENGTH_UNSET) {
                    bytesRemaining = Math.min(dataSpec.length, fileLen - currentOffset);
                } else {
                    bytesRemaining = fileLen - currentOffset;
                }
                opened = true;
                transferStarted(dataSpec);
                return bytesRemaining;
            } catch (IOException e) {
                throw e;
            } catch (Exception e) {
                throw new IOException("Failed to open encrypted offline lecture", e);
            }
        }

        @Override
        public int read(@NonNull byte[] buffer, int offset, int length) throws IOException {
            if (length == 0) return 0;
            if (bytesRemaining == 0) return C.RESULT_END_OF_INPUT;

            int toRead = (int) Math.min(length, bytesRemaining);
            byte[] encBuf = new byte[toRead];
            int bytesRead = raf.read(encBuf, 0, toRead);
            if (bytesRead == -1) {
                return C.RESULT_END_OF_INPUT;
            }

            byte[] plain = cipher.update(encBuf, 0, bytesRead);
            if (plain != null && plain.length > 0) {
                int copyLen = Math.min(plain.length, toRead);
                System.arraycopy(plain, 0, buffer, offset, copyLen);
                bytesRemaining -= copyLen;
                currentOffset += copyLen;
                bytesTransferred(copyLen);
                return copyLen;
            }
            return 0;
        }

        @Override
        @Nullable
        public Uri getUri() {
            return uri;
        }

        @Override
        public void close() throws IOException {
            uri = null;
            try {
                if (raf != null) {
                    raf.close();
                }
            } finally {
                raf = null;
                cipher = null;
                if (opened) {
                    opened = false;
                    transferEnded();
                }
            }
        }
    }

    private static Cipher createCtrCipher(int mode, byte[] aesKey, byte[] baseIv, long byteOffset) throws Exception {
        long blockIndex = byteOffset / 16L;
        int intraBlockSkip = (int) (byteOffset % 16L);

        BigInteger ivInt = new BigInteger(1, baseIv).add(BigInteger.valueOf(blockIndex));
        byte[] ivBytes = ivInt.toByteArray();
        byte[] counterIv = new byte[16];
        if (ivBytes.length >= 16) {
            System.arraycopy(ivBytes, ivBytes.length - 16, counterIv, 0, 16);
        } else {
            System.arraycopy(ivBytes, 0, counterIv, 16 - ivBytes.length, ivBytes.length);
        }

        Cipher cipher = Cipher.getInstance("AES/CTR/NoPadding");
        cipher.init(mode, new SecretKeySpec(aesKey, "AES"), new IvParameterSpec(counterIv));
        if (intraBlockSkip > 0) {
            byte[] dummy = new byte[intraBlockSkip];
            cipher.update(dummy);
        }
        return cipher;
    }

    private static byte[] deriveVideoIv(String safeVideoId) throws Exception {
        MessageDigest md = MessageDigest.getInstance("SHA-256");
        byte[] digest = md.digest(("nexedu_ctr_" + safeVideoId).getBytes(StandardCharsets.UTF_8));
        return Arrays.copyOf(digest, 16);
    }

    public static synchronized byte[] getOrCreateMasterDataKey(Context ctx) throws Exception {
        SharedPref sp = SharedPref.getInstance(ctx);
        String wrapped = sp.getStringValue(PREF_WRAPPED_KEY, "");
        if (!TextUtils.isEmpty(wrapped)) {
            try {
                String[] parts = wrapped.split(":");
                if (parts.length == 2) {
                    byte[] iv = Base64.decode(parts[0], Base64.NO_WRAP);
                    byte[] enc = Base64.decode(parts[1], Base64.NO_WRAP);
                    SecretKey ksKey = getOrCreateKeystoreKey();
                    if (ksKey != null) {
                        Cipher c = Cipher.getInstance("AES/GCM/NoPadding");
                        c.init(Cipher.DECRYPT_MODE, ksKey, new GCMParameterSpec(128, iv));
                        return c.doFinal(enc);
                    }
                }
            } catch (Exception e) {
                Log.w(TAG, "Keystore unwrap failed, checking fallback", e);
            }
        }

        String rawB64 = sp.getStringValue(PREF_FALLBACK_KEY, "");
        if (!TextUtils.isEmpty(rawB64)) {
            return Base64.decode(rawB64, Base64.NO_WRAP);
        }

        byte[] newKey = new byte[32]; // 256-bit AES key
        new SecureRandom().nextBytes(newKey);

        try {
            SecretKey ksKey = getOrCreateKeystoreKey();
            if (ksKey != null) {
                Cipher c = Cipher.getInstance("AES/GCM/NoPadding");
                c.init(Cipher.ENCRYPT_MODE, ksKey);
                byte[] enc = c.doFinal(newKey);
                String payload = Base64.encodeToString(c.getIV(), Base64.NO_WRAP) + ":"
                        + Base64.encodeToString(enc, Base64.NO_WRAP);
                sp.setStringValue(PREF_WRAPPED_KEY, payload);
                return newKey;
            }
        } catch (Exception e) {
            Log.w(TAG, "Keystore wrap unavailable, using app-private prefs fallback", e);
        }

        sp.setStringValue(PREF_FALLBACK_KEY, Base64.encodeToString(newKey, Base64.NO_WRAP));
        return newKey;
    }

    public static byte[] hexToBytes(String hex) {
        if (TextUtils.isEmpty(hex)) return new byte[0];
        int len = hex.length();
        byte[] out = new byte[len / 2];
        for (int i = 0; i < len; i += 2) {
            out[i / 2] = (byte) ((Character.digit(hex.charAt(i), 16) << 4)
                    + Character.digit(hex.charAt(i + 1), 16));
        }
        return out;
    }

    private static String wrapStringWithKeystore(String plain) {
        try {
            SecretKey ksKey = getOrCreateKeystoreKey();
            if (ksKey != null) {
                Cipher c = Cipher.getInstance("AES/GCM/NoPadding");
                c.init(Cipher.ENCRYPT_MODE, ksKey);
                byte[] enc = c.doFinal(plain.getBytes(StandardCharsets.UTF_8));
                return "ks:" + Base64.encodeToString(c.getIV(), Base64.NO_WRAP) + ":"
                        + Base64.encodeToString(enc, Base64.NO_WRAP);
            }
        } catch (Exception ignored) {}
        return "raw:" + Base64.encodeToString(plain.getBytes(StandardCharsets.UTF_8), Base64.NO_WRAP);
    }

    @Nullable
    private static String[] unwrapExternalPair(String wrapped) {
        if (TextUtils.isEmpty(wrapped)) return null;
        try {
            String plain = null;
            if (wrapped.startsWith("ks:")) {
                String[] parts = wrapped.split(":", 3);
                if (parts.length == 3) {
                    SecretKey ksKey = getOrCreateKeystoreKey();
                    if (ksKey != null) {
                        Cipher c = Cipher.getInstance("AES/GCM/NoPadding");
                        c.init(Cipher.DECRYPT_MODE, ksKey, new GCMParameterSpec(128, Base64.decode(parts[1], Base64.NO_WRAP)));
                        plain = new String(c.doFinal(Base64.decode(parts[2], Base64.NO_WRAP)), StandardCharsets.UTF_8);
                    }
                }
            } else if (wrapped.startsWith("raw:")) {
                plain = new String(Base64.decode(wrapped.substring(4), Base64.NO_WRAP), StandardCharsets.UTF_8);
            }
            if (!TextUtils.isEmpty(plain) && plain.contains(":")) {
                String[] kv = plain.split(":", 2);
                if (kv.length == 2 && kv[0].length() == 64 && kv[1].length() == 32) {
                    return kv;
                }
            }
        } catch (Exception ignored) {}
        return null;
    }

    @Nullable
    private static SecretKey getOrCreateKeystoreKey() {
        try {
            KeyStore ks = KeyStore.getInstance("AndroidKeyStore");
            ks.load(null);
            if (ks.containsAlias(KEYSTORE_ALIAS)) {
                return (SecretKey) ks.getKey(KEYSTORE_ALIAS, null);
            }
            KeyGenerator kg = KeyGenerator.getInstance(KeyProperties.KEY_ALGORITHM_AES, "AndroidKeyStore");
            kg.init(new KeyGenParameterSpec.Builder(
                    KEYSTORE_ALIAS,
                    KeyProperties.PURPOSE_ENCRYPT | KeyProperties.PURPOSE_DECRYPT)
                    .setBlockModes(KeyProperties.BLOCK_MODE_GCM)
                    .setEncryptionPaddings(KeyProperties.ENCRYPTION_PADDING_NONE)
                    .setKeySize(256)
                    .build());
            return kg.generateKey();
        } catch (Exception e) {
            return null;
        }
    }

    @Nullable
    public static JSONObject fetchMaterialAccessSync(Context ctx, String batchId, String materialType, String itemId) {
        if (ctx == null || TextUtils.isEmpty(batchId) || TextUtils.isEmpty(materialType) || TextUtils.isEmpty(itemId)) {
            return null;
        }
        try {
            SharedPref sp = SharedPref.getInstance(ctx.getApplicationContext());
            ModelLogin.Data userData = sp.getUser(AppConsts.STUDENT_DATA, ModelLogin.Data.class);
            String studentId = (userData != null && !TextUtils.isEmpty(userData.getStudentId()))
                    ? userData.getStudentId()
                    : sp.getStringValue(AppConsts.STUDENT_ID, "");
            String token = sp.getStringValue(AppConsts.TOKEN, "");
            if (TextUtils.isEmpty(studentId)) return null;

            ApiService api = RetrofitClient.getClient().create(ApiService.class);
            retrofit2.Response<ResponseBody> resp = api.getMaterialAccess(studentId, token, batchId, materialType, itemId).execute();
            if (resp.isSuccessful() && resp.body() != null) {
                String raw = resp.body().string();
                JSONObject json = new JSONObject(raw);
                String st = String.valueOf(json.opt("status"));
                if ("true".equalsIgnoreCase(st) || "1".equals(st)) {
                    return json;
                }
            }
        } catch (Exception e) {
            Log.w(TAG, "fetchMaterialAccessSync failed", e);
        }
        return null;
    }

    @Nullable
    public static File decryptPdfToCache(Context ctx, String pdfKey) {
        if (ctx == null || TextUtils.isEmpty(pdfKey)) return null;
        String safe = sanitizeId(pdfKey);
        if (!isOfflinePlayAllowed(ctx, safe, "")) return null;
        File enc = getEncryptedFile(ctx, safe);
        if (!enc.exists() || enc.length() <= 0) return null;
        File outFile = new File(ctx.getCacheDir(), "dec_" + safe + ".pdf");
        try {
            byte[] key;
            byte[] baseIv;
            JSONObject meta = readMetaJson(ctx, safe);
            if (meta != null && meta.optBoolean("externalEnc", false)) {
                String[] kv = unwrapExternalPair(meta.optString("wrappedKey", ""));
                if (kv == null) return null;
                key = hexToBytes(kv[0]);
                baseIv = hexToBytes(kv[1]);
            } else {
                key = getOrCreateMasterDataKey(ctx);
                baseIv = deriveVideoIv(safe);
            }
            Cipher cipher = createCtrCipher(Cipher.DECRYPT_MODE, key, baseIv, 0L);
            try (java.io.FileInputStream fis = new java.io.FileInputStream(enc);
                 java.io.FileOutputStream fos = new java.io.FileOutputStream(outFile)) {
                byte[] buf = new byte[16384];
                int n;
                while ((n = fis.read(buf)) > 0) {
                    byte[] plain = cipher.update(buf, 0, n);
                    if (plain != null && plain.length > 0) {
                        fos.write(plain);
                    }
                }
                byte[] tail = cipher.doFinal();
                if (tail != null && tail.length > 0) {
                    fos.write(tail);
                }
            }
            return outFile;
        } catch (Exception e) {
            Log.e(TAG, "decryptPdfToCache failed", e);
            if (outFile.exists()) //noinspection ResultOfMethodCallIgnored
                outFile.delete();
            return null;
        }
    }
}
