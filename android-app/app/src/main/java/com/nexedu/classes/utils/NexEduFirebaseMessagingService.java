package com.nexedu.classes.utils;

import android.app.PendingIntent;
import android.content.Intent;

import androidx.annotation.NonNull;
import androidx.core.app.NotificationCompat;
import androidx.core.app.NotificationManagerCompat;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;
import com.nexedu.classes.MainActivity;
import com.nexedu.classes.R;

import org.json.JSONObject;

import java.util.Map;

/** Receives direct FCM messages and displays them while the app is active. */
public class NexEduFirebaseMessagingService extends FirebaseMessagingService {
    private static final String CHANNEL_ID = "nexedu_alerts_v2";

    @Override
    public void onNewToken(@NonNull String token) {
        super.onNewToken(token);
        OneSignalManager.updateToken(token);
    }

    @Override
    public void onMessageReceived(@NonNull RemoteMessage remoteMessage) {
        super.onMessageReceived(remoteMessage);
        Map<String, String> data = remoteMessage.getData();
        String type = data.get("type");
        String batchId = data.get("batch_id");

        if ("force_logout".equals(type)) {
            NotificationHandler.handleNotificationClick(this, new JSONObject(data));
            return;
        }

        // Invalidate relevant domain caches smoothly when push arrives
        if ("video_lecture".equals(type)) {
            AppSyncManager.invalidateVideos(this, batchId);
            AppSyncManager.invalidateSubjects(this, "", batchId);
        } else if ("homework".equals(type)) {
            AppSyncManager.invalidateHomework(this, batchId);
            AppSyncManager.invalidateSubjects(this, "", batchId);
        } else if ("book".equals(type) || "notes".equals(type) || "old_paper".equals(type)) {
            AppSyncManager.invalidateLibrary(this, batchId);
        } else if ("live_class".equals(type) || "extra_class".equals(type) || "extraclasses".equals(type)) {
            AppSyncManager.invalidateLiveClasses(this);
        } else if ("notice".equals(type) || "batch".equals(type) || "batch_updated".equals(type)) {
            AppSyncManager.invalidateBatches(this, "");
        }

        String title = getString(R.string.app_name);
        String body = "You have a new notification.";
        if (remoteMessage.getNotification() != null) {
            if (remoteMessage.getNotification().getTitle() != null) title = remoteMessage.getNotification().getTitle();
            if (remoteMessage.getNotification().getBody() != null) body = remoteMessage.getNotification().getBody();
        }
        if (data.containsKey("notification_title")) title = data.get("notification_title");
        if (data.containsKey("notification_body")) body = data.get("notification_body");

        Intent intent = new Intent(this, MainActivity.class);
        intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_SINGLE_TOP);
        for (Map.Entry<String, String> entry : data.entrySet()) intent.putExtra(entry.getKey(), entry.getValue());
        intent.putExtra("from_firebase_notification", true);

        PendingIntent pendingIntent = PendingIntent.getActivity(
                this,
                (int) (System.currentTimeMillis() & 0x7fffffff),
                intent,
                PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE
        );

        NotificationCompat.Builder notification = new NotificationCompat.Builder(this, CHANNEL_ID)
                .setSmallIcon(R.drawable.ic_notifications)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(new NotificationCompat.BigTextStyle().bigText(body))
                .setPriority(NotificationCompat.PRIORITY_HIGH)
                .setAutoCancel(true)
                .setContentIntent(pendingIntent)
                .setDefaults(NotificationCompat.DEFAULT_ALL);

        if (NotificationManagerCompat.from(this).areNotificationsEnabled()) {
            NotificationManagerCompat.from(this).notify((int) (System.currentTimeMillis() & 0x7fffffff), notification.build());
        }
    }
}
