package com.nexedu.classes.network;

import com.nexedu.classes.AppConsts;

import java.util.concurrent.TimeUnit;

import okhttp3.Interceptor;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.logging.HttpLoggingInterceptor;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;

public class RetrofitClient {

    public static final String HEADER_CLIENT_NAME = "X-NexEdu-Client";
    public static final String HEADER_CLIENT_VALUE = "android";

    private static Retrofit retrofit;
    private static OkHttpClient apiOkHttpClient;
    private static OkHttpClient streamOkHttpClient;

    private static Interceptor createClientHeaderInterceptor() {
        return chain -> {
            Request original = chain.request();
            Request updated = original.newBuilder()
                    .header(HEADER_CLIENT_NAME, HEADER_CLIENT_VALUE)
                    .build();
            return chain.proceed(updated);
        };
    }

    public static synchronized OkHttpClient getOkHttpClient() {
        if (apiOkHttpClient == null) {
            // Student tokens and playable video URLs must never reach device logs.
            HttpLoggingInterceptor loggingInterceptor = new HttpLoggingInterceptor();
            loggingInterceptor.setLevel(HttpLoggingInterceptor.Level.NONE);

            apiOkHttpClient = new OkHttpClient.Builder()
                    .addInterceptor(createClientHeaderInterceptor())
                    .addInterceptor(loggingInterceptor)
                    .connectTimeout(30, TimeUnit.SECONDS)
                    .readTimeout(120, TimeUnit.SECONDS)
                    .writeTimeout(180, TimeUnit.SECONDS)
                    .retryOnConnectionFailure(true)
                    .build();
        }
        return apiOkHttpClient;
    }

    /**
     * Dedicated OkHttpClient for ExoPlayer HTTP Range media streaming and large attachments.
     */
    public static synchronized OkHttpClient getStreamOkHttpClient() {
        if (streamOkHttpClient == null) {
            streamOkHttpClient = new OkHttpClient.Builder()
                    .addInterceptor(createClientHeaderInterceptor())
                    .connectTimeout(30, TimeUnit.SECONDS)
                    .readTimeout(60, TimeUnit.SECONDS)
                    .writeTimeout(30, TimeUnit.SECONDS)
                    .followRedirects(true)
                    .followSslRedirects(true)
                    .retryOnConnectionFailure(true)
                    .build();
        }
        return streamOkHttpClient;
    }

    public static synchronized Retrofit getClient() {
        if (retrofit == null) {
            retrofit = new Retrofit.Builder()
                    .baseUrl(AppConsts.BASE_URL)
                    .client(getOkHttpClient())
                    .addConverterFactory(GsonConverterFactory.create())
                    .build();
        }
        return retrofit;
    }
}
