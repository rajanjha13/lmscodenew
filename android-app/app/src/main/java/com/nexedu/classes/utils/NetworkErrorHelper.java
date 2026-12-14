package com.nexedu.classes.utils;

import java.io.IOException;
import java.net.ConnectException;
import java.net.SocketTimeoutException;
import java.net.UnknownHostException;
import java.util.Locale;

import javax.net.ssl.SSLException;

/**
 * Converts low-level network/IO exceptions into clean, student-friendly messages
 * without ever exposing internal server hostnames, domains, or IP addresses.
 */
public final class NetworkErrorHelper {

    private NetworkErrorHelper() {}

    public static String friendlyMessage(Throwable t) {
        return friendlyMessage(t, "Unable to connect. Please check your internet and try again.");
    }

    public static String friendlyMessage(Throwable t, String fallback) {
        if (t == null) return fallback;
        if (t instanceof UnknownHostException) {
            return "No internet connection. Please check your network and try again.";
        }
        if (t instanceof SocketTimeoutException) {
            return "Connection timed out. Please check your internet and try again.";
        }
        if (t instanceof ConnectException || t instanceof SSLException) {
            return "Unable to reach the server. Please try again in a moment.";
        }
        String raw = t.getMessage();
        if (raw != null) {
            String lower = raw.toLowerCase(Locale.US);
            if (lower.contains("unable to resolve host") || lower.contains("no address associated") || lower.contains("network is unreachable")) {
                return "No internet connection. Please check your network and try again.";
            }
            if (lower.contains("timeout") || lower.contains("timed out")) {
                return "Connection timed out. Please check your internet and try again.";
            }
            if (lower.contains("failed to connect") || lower.contains("connection reset") || lower.contains("software caused connection abort")) {
                return "Unable to reach the server. Please check your internet and try again.";
            }
        }
        if (t instanceof IOException) {
            return "No internet connection. Please check your network and try again.";
        }
        return fallback;
    }
}
