package com.nexedu.classes.utils;

import android.content.Context;
import android.content.Intent;
import android.net.Uri;
import android.text.TextUtils;
import android.util.Log;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.sharedpref.SharedPref;
import com.nexedu.classes.ui.HomeworkActivity;
import com.nexedu.classes.ui.LibraryActivity;
import com.nexedu.classes.ui.LiveClassActivity;
import com.nexedu.classes.ui.LoginActivity;
import com.nexedu.classes.ui.VideosActivity;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

/**
 * Notification handler for Firebase and compatible legacy payloads.
 * Handles navigation based on notification type
 */
public class NotificationHandler {

    private static final String TAG = "NotificationHandler";

    /**
     * Flatten server payloads and compatible legacy custom_data values.
     */
    public static JSONObject normalizeAdditionalData(JSONObject raw) {
        if (raw == null) return null;
        try {
            JSONObject out = new JSONObject();
            copyJsonKeys(raw, out);
            Object custom = raw.opt("custom_data");
            if (custom instanceof String) {
                String s = ((String) custom).trim();
                if (!s.isEmpty()) {
                    copyJsonKeys(new JSONObject(s), out);
                }
            } else if (custom instanceof JSONObject) {
                copyJsonKeys((JSONObject) custom, out);
            }
            return out;
        } catch (Exception e) {
            Log.w(TAG, "normalizeAdditionalData: using raw payload", e);
            return raw;
        }
    }

    private static void copyJsonKeys(JSONObject from, JSONObject to) throws JSONException {
        JSONArray names = from.names();
        if (names == null) return;
        for (int i = 0; i < names.length(); i++) {
            String key = names.getString(i);
            if ("custom_data".equals(key)) continue;
            to.put(key, from.get(key));
        }
    }

    /**
     * Handle notification click and navigate to appropriate screen
     */
    public static void handleNotificationClick(Context context, JSONObject additionalData) {
        additionalData = normalizeAdditionalData(additionalData);
        if (additionalData == null) return;

        try {
            String type = additionalData.optString("type", "");
            String batchId = additionalData.optString("batch_id", "");

            Log.d(TAG, "Handling notification - Type: " + type + ", Batch: " + batchId);

            switch (type) {
                case "video_lecture":
                case "videoLecture":
                    handleVideoLecture(context, additionalData);
                    break;

                case "live_class":
                case "liveClass":
                    handleLiveClass(context, additionalData);
                    break;

                case "extra_class":
                case "extraclasses":
                    handleExtraClass(context, additionalData);
                    break;

                case "homework":
                case "assignment":
                    handleHomework(context, additionalData);
                    break;

                case "notice":
                case "notice_personal":
                    handleNotice(context, additionalData);
                    break;

                case "mock_test":
                case "mockTest":
                    handleMockTest(context, additionalData);
                    break;

                case "practice":
                case "practice_paper":
                case "practicePaper":
                    handlePracticePaper(context, additionalData);
                    break;

                case "book":
                case "addNewBook":
                    handleStudyMaterial(context, additionalData, "book");
                    break;

                case "notes":
                case "addNewNotes":
                    handleStudyMaterial(context, additionalData, "notes");
                    break;

                case "old_paper":
                    handleStudyMaterial(context, additionalData, type);
                    break;

                case "vacancy":
                    handleVacancy(context, additionalData);
                    break;

                case "force_logout":
                    handleForceLogout(context);
                    break;

                default:
                    openMainActivity(context);
                    break;
            }

        } catch (Exception e) {
            Log.e(TAG, "Error handling notification", e);
            openMainActivity(context);
        }
    }

    private static void handleVideoLecture(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String batchName = data.optString(AppConsts.BATCH_NAME, "");
            String videoId = data.optString(AppConsts.NOTIF_KEY_VIDEO_ID, "");
            String subject = data.optString(AppConsts.NOTIF_KEY_SUBJECT, "");
            String chapter = data.optString(AppConsts.NOTIF_KEY_CHAPTER, "");

            AppSyncManager.invalidateVideos(context, batchId);
            AppSyncManager.invalidateSubjects(context, "", batchId);

            Intent intent = new Intent(context, VideosActivity.class);
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            if (!TextUtils.isEmpty(batchName)) {
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
            }
            intent.putExtra("video_id", videoId);
            intent.putExtra(AppConsts.SUBJECT, subject);
            intent.putExtra("chapter", chapter);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to video lecture", e);
        }
    }

    private static void handleLiveClass(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String batchName = data.optString(AppConsts.BATCH_NAME, "");
            String subject = data.optString(AppConsts.NOTIF_KEY_SUBJECT, "");

            Intent intent = new Intent(context, LiveClassActivity.class);
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            if (!TextUtils.isEmpty(batchName)) {
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
            }
            if (!TextUtils.isEmpty(subject)) {
                intent.putExtra(AppConsts.SUBJECT, subject);
            }
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to live class", e);
        }
    }

    private static void handleExtraClass(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String batchName = data.optString(AppConsts.BATCH_NAME, "");
            String date = data.optString(AppConsts.NOTIF_KEY_DATE, "");

            Intent intent = new Intent(context, MainActivity.class);
            intent.putExtra(AppConsts.NOTIF_KEY_TYPE, "extra_class");
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            if (!TextUtils.isEmpty(batchName)) {
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
            }
            intent.putExtra(AppConsts.DATE, date);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to extra class", e);
        }
    }

    private static void handleHomework(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String batchName = data.optString(AppConsts.BATCH_NAME, "");
            String subject = data.optString(AppConsts.NOTIF_KEY_SUBJECT, "");
            String subjectId = data.optString("subject_id", "");
            String chapterId = data.optString("chapter_id", "");
            String chapter = data.optString(AppConsts.NOTIF_KEY_CHAPTER, data.optString("topic", ""));

            AppSyncManager.invalidateHomework(context, batchId);
            AppSyncManager.invalidateSubjects(context, "", batchId);

            Intent intent = new Intent(context, HomeworkActivity.class);
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            if (!TextUtils.isEmpty(batchName)) {
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
            }
            if (!TextUtils.isEmpty(subjectId)) {
                intent.putExtra(AppConsts.SUBJECT_ID, subjectId);
            }
            if (!TextUtils.isEmpty(subject)) {
                intent.putExtra(AppConsts.SUBJECT, subject);
            }
            if (!TextUtils.isEmpty(chapterId)) {
                intent.putExtra(AppConsts.CHAPTER_ID, chapterId);
            }
            if (!TextUtils.isEmpty(chapter)) {
                intent.putExtra("chapter", chapter);
            }
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to homework", e);
        }
    }

    private static void handleNotice(Context context, JSONObject data) {
        try {
            String externalLink = extractExternalLink(data);
            if (!TextUtils.isEmpty(externalLink)) {
                String lower = externalLink.toLowerCase(java.util.Locale.US);
                boolean isDirectPdf = (lower.endsWith(".pdf") || lower.contains(".pdf?")) && !lower.contains("drive.google.com");
                if (isDirectPdf) {
                    Intent pdfIntent = new Intent(context, com.nexedu.classes.ui.PdfViewerActivity.class);
                    pdfIntent.putExtra("pdf_url", externalLink);
                    pdfIntent.putExtra("pdf_title", "Notice PDF");
                    pdfIntent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
                    context.startActivity(pdfIntent);
                    return;
                }
                Intent webIntent = new Intent(Intent.ACTION_VIEW, Uri.parse(externalLink));
                webIntent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
                context.startActivity(webIntent);
                return;
            }

            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");

            Intent intent = new Intent(context, MainActivity.class);
            intent.putExtra(AppConsts.NOTIF_KEY_TYPE, "notice");
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to notice", e);
        }
    }

    private static String extractExternalLink(JSONObject data) {
        if (data == null) return "";
        String[] keys = {"link", "action_url", "external_url", "youtube_url", "pdf_url", "url"};
        for (String k : keys) {
            String val = data.optString(k, "").trim();
            if (val.startsWith("http://") || val.startsWith("https://")) {
                return val;
            }
        }
        String[] textKeys = {"notification_body", "body", "msg", "description"};
        for (String k : textKeys) {
            String text = data.optString(k, "");
            if (!TextUtils.isEmpty(text)) {
                java.util.regex.Matcher m = java.util.regex.Pattern
                        .compile("(https?://[^\\s\"'<>]+)", java.util.regex.Pattern.CASE_INSENSITIVE)
                        .matcher(text);
                if (m.find()) {
                    return m.group(1).replaceAll("[.,;:!?)]+$", "");
                }
            }
        }
        return "";
    }

    private static void handleMockTest(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String testName = data.optString(AppConsts.NOTIF_KEY_TEST_NAME, "");

            Intent intent = new Intent(context, MainActivity.class);
            intent.putExtra(AppConsts.NOTIF_KEY_TYPE, "mock_test");
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            intent.putExtra(AppConsts.NOTIF_KEY_TEST_NAME, testName);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to mock test", e);
        }
    }

    private static void handlePracticePaper(Context context, JSONObject data) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String paperName = data.optString(AppConsts.NOTIF_KEY_PAPER_NAME, "");

            Intent intent = new Intent(context, MainActivity.class);
            intent.putExtra(AppConsts.NOTIF_KEY_TYPE, "practice_paper");
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            intent.putExtra(AppConsts.NOTIF_KEY_PAPER_NAME, paperName);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to practice paper", e);
        }
    }

    private static void handleStudyMaterial(Context context, JSONObject data, String type) {
        try {
            String batchId = data.optString(AppConsts.NOTIF_KEY_BATCH_ID, "");
            String batchName = data.optString(AppConsts.BATCH_NAME, "");
            String title = data.optString(AppConsts.NOTIF_KEY_TITLE, "");

            Intent intent = new Intent(context, LibraryActivity.class);
            if (!TextUtils.isEmpty(batchId)) {
                intent.putExtra(AppConsts.BATCH_ID, batchId);
            }
            if (!TextUtils.isEmpty(batchName)) {
                intent.putExtra(AppConsts.BATCH_NAME, batchName);
            }
            if ("notes".equals(type)) {
                intent.putExtra(AppConsts.OPEN_LIBRARY_SECTION, AppConsts.LIBRARY_SECTION_NOTES);
            } else {
                intent.putExtra(AppConsts.OPEN_LIBRARY_SECTION, AppConsts.LIBRARY_SECTION_BOOKS);
            }
            intent.putExtra(AppConsts.NOTIF_KEY_MATERIAL_TYPE, type);
            intent.putExtra(AppConsts.NOTIF_KEY_TITLE, title);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to study material", e);
        }
    }

    private static void handleVacancy(Context context, JSONObject data) {
        try {
            String title = data.optString(AppConsts.NOTIF_KEY_TITLE, "");

            Intent intent = new Intent(context, MainActivity.class);
            intent.putExtra(AppConsts.NOTIF_KEY_TYPE, "vacancy");
            intent.putExtra(AppConsts.NOTIF_KEY_TITLE, title);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);

        } catch (Exception e) {
            Log.e(TAG, "Error navigating to vacancy", e);
        }
    }

    private static void openMainActivity(Context context) {
        try {
            Intent intent = new Intent(context, MainActivity.class);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
            context.startActivity(intent);
        } catch (Exception e) {
            Log.e(TAG, "Error opening main activity", e);
        }
    }

    private static void handleForceLogout(Context context) {
        try {
            Log.d(TAG, "Force logout triggered by notification");
            SharedPref.getInstance(context).clearAllPreferences();
            OneSignalManager.clearUserData();

            Intent intent = new Intent(context, LoginActivity.class);
            intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
            context.startActivity(intent);
        } catch (Exception e) {
            Log.e(TAG, "Error handling force logout", e);
            openMainActivity(context);
        }
    }
}
