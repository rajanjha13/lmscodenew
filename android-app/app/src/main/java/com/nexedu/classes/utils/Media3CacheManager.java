package com.nexedu.classes.utils;

import android.content.Context;

import androidx.annotation.OptIn;
import androidx.media3.common.util.UnstableApi;
import androidx.media3.database.StandaloneDatabaseProvider;
import androidx.media3.datasource.DataSink;
import androidx.media3.datasource.DataSource;
import androidx.media3.datasource.FileDataSource;
import androidx.media3.datasource.cache.CacheDataSink;
import androidx.media3.datasource.cache.CacheDataSource;
import androidx.media3.datasource.cache.LeastRecentlyUsedCacheEvictor;
import androidx.media3.datasource.cache.SimpleCache;
import androidx.media3.datasource.AesCipherDataSink;
import androidx.media3.datasource.AesCipherDataSource;
import androidx.media3.datasource.okhttp.OkHttpDataSource;

import java.io.File;
import java.io.IOException;
import java.math.BigInteger;
import java.util.Collections;
import java.util.HashMap;
import java.util.Map;
import java.util.concurrent.TimeUnit;

import javax.crypto.Cipher;
import javax.crypto.spec.IvParameterSpec;
import javax.crypto.spec.SecretKeySpec;

import androidx.media3.common.C;
import androidx.media3.datasource.BaseDataSource;
import androidx.media3.datasource.DataSpec;
import okhttp3.OkHttpClient;

/**
 * Shared 150 MB Media3 disk cache so streamed lectures keep downloading ahead
 * and seeking backward/forward within buffered regions is instantaneous.
 */
@OptIn(markerClass = UnstableApi.class)
public final class Media3CacheManager {

    private static final long MAX_CACHE_BYTES = 1024L * 1024L * 1024L; // 1 GB progressive cache
    private static volatile SimpleCache simpleCache;

    private Media3CacheManager() {}

    public static synchronized SimpleCache getCache(Context context) {
        if (simpleCache == null) {
            Context appCtx = context.getApplicationContext();
            File cacheDir = new File(appCtx.getCacheDir(), "media3_stream_cache_enc");
            LeastRecentlyUsedCacheEvictor evictor = new LeastRecentlyUsedCacheEvictor(MAX_CACHE_BYTES);
            StandaloneDatabaseProvider dbProvider = new StandaloneDatabaseProvider(appCtx);
            simpleCache = new SimpleCache(cacheDir, evictor, dbProvider);
        }
        return simpleCache;
    }

    public static DataSource.Factory createCachedHttpDataSourceFactory(Context context) {
        return createCachedHttpDataSourceFactory(context, null);
    }

    public static DataSource.Factory createCachedHttpDataSourceFactory(Context context, String stableCacheKey) {
        return createCachedHttpDataSourceFactory(context, stableCacheKey, null, null, null);
    }

    public static DataSource.Factory createCachedHttpDataSourceFactory(
            Context context,
            String stableCacheKey,
            Map<String, String> extraHeaders,
            byte[] externalAesKey,
            byte[] externalBaseIv
    ) {
        Context appCtx = context.getApplicationContext();
        byte[] secretKey = null;
        try {
            secretKey = OfflineVideoManager.getOrCreateMasterDataKey(appCtx);
        } catch (Exception ignored) {}

        OkHttpClient okHttpClient = new OkHttpClient.Builder()
                .connectTimeout(20, TimeUnit.SECONDS)
                .readTimeout(60, TimeUnit.SECONDS)
                .followRedirects(true)
                .followSslRedirects(true)
                .build();

        Map<String, String> reqHeaders = new HashMap<>();
        if (extraHeaders != null && !extraHeaders.isEmpty()) {
            reqHeaders.putAll(extraHeaders);
        } else {
            reqHeaders.put("X-NexEdu-Client", "android");
        }

        OkHttpDataSource.Factory httpFactory = new OkHttpDataSource.Factory(okHttpClient)
                .setUserAgent("NexEdu-Android-Media3/1.4")
                .setDefaultRequestProperties(reqHeaders);

        DataSource.Factory upstreamFactory = (externalAesKey != null && externalAesKey.length == 32 && externalBaseIv != null && externalBaseIv.length == 16)
                ? () -> new AesCtrHttpDataSource(httpFactory.createDataSource(), externalAesKey, externalBaseIv)
                : httpFactory;

        SimpleCache cache = getCache(appCtx);
        CacheDataSource.Factory factory = new CacheDataSource.Factory()
                .setCache(cache)
                .setUpstreamDataSourceFactory(upstreamFactory)
                .setFlags(CacheDataSource.FLAG_IGNORE_CACHE_ON_ERROR);

        if (secretKey != null && secretKey.length > 0) {
            final byte[] keyCopy = secretKey;
            DataSource.Factory cacheReadFactory = () -> new AesCipherDataSource(keyCopy, new FileDataSource());
            DataSink.Factory cacheWriteFactory = () -> new AesCipherDataSink(
                    keyCopy,
                    new CacheDataSink(cache, CacheDataSink.DEFAULT_FRAGMENT_SIZE),
                    new byte[16384]
            );
            factory.setCacheReadDataSourceFactory(cacheReadFactory)
                   .setCacheWriteDataSinkFactory(cacheWriteFactory);
        }

        if (stableCacheKey != null && !stableCacheKey.trim().isEmpty()) {
            final String fixedKey = stableCacheKey.trim();
            factory.setCacheKeyFactory(dataSpec -> fixedKey);
        }
        return factory;
    }

    /**
     * Wraps OkHttpDataSource to decrypt pre-encrypted Google Drive AES-256-CTR streams on the fly.
     */
    private static final class AesCtrHttpDataSource extends BaseDataSource {
        private final DataSource upstream;
        private final byte[] aesKey;
        private final byte[] baseIv;
        private Cipher cipher;
        private boolean opened;

        AesCtrHttpDataSource(DataSource upstream, byte[] aesKey, byte[] baseIv) {
            super(true);
            this.upstream = upstream;
            this.aesKey = aesKey;
            this.baseIv = baseIv;
        }

        @Override
        public long open(DataSpec dataSpec) throws IOException {
            try {
                long len = upstream.open(dataSpec);
                long blockIdx = dataSpec.position / 16L;
                int skip = (int) (dataSpec.position % 16L);
                BigInteger ivInt = new BigInteger(1, baseIv).add(BigInteger.valueOf(blockIdx));
                byte[] ivBytes = ivInt.toByteArray();
                byte[] ctrIv = new byte[16];
                if (ivBytes.length >= 16) {
                    System.arraycopy(ivBytes, ivBytes.length - 16, ctrIv, 0, 16);
                } else {
                    System.arraycopy(ivBytes, 0, ctrIv, 16 - ivBytes.length, ivBytes.length);
                }
                cipher = Cipher.getInstance("AES/CTR/NoPadding");
                cipher.init(Cipher.DECRYPT_MODE, new SecretKeySpec(aesKey, "AES"), new IvParameterSpec(ctrIv));
                if (skip > 0) cipher.update(new byte[skip]);
                opened = true;
                transferStarted(dataSpec);
                return len;
            } catch (IOException ioe) {
                throw ioe;
            } catch (Exception e) {
                throw new IOException("AES-CTR stream open failed", e);
            }
        }

        @Override
        public int read(byte[] buffer, int offset, int length) throws IOException {
            int n = upstream.read(buffer, offset, length);
            if (n <= 0) return n;
            byte[] slice = new byte[n];
            System.arraycopy(buffer, offset, slice, 0, n);
            byte[] plain = cipher.update(slice, 0, n);
            if (plain != null && plain.length > 0) {
                int copyLen = Math.min(plain.length, n);
                System.arraycopy(plain, 0, buffer, offset, copyLen);
                bytesTransferred(copyLen);
                return copyLen;
            }
            return 0;
        }

        @Override
        public android.net.Uri getUri() {
            return upstream.getUri();
        }

        @Override
        public void close() throws IOException {
            try {
                upstream.close();
            } finally {
                cipher = null;
                if (opened) {
                    opened = false;
                    transferEnded();
                }
            }
        }
    }
}
