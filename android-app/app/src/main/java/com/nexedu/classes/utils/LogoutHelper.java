package com.nexedu.classes.utils;

import android.content.Context;
import android.content.Intent;
import android.util.Log;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.network.ApiService;
import com.nexedu.classes.network.RetrofitClient;
import com.nexedu.classes.sharedpref.SharedPref;

import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class LogoutHelper {

	private static final String TAG = "LogoutHelper";

	public static void logout(final Context context, final String studentId) {
		AppSyncManager.resetStateOnLogout(context);
		OfflineVideoManager.clearAllOfflineVideos(context);
		OneSignalManager.clearUserData();

		if (studentId != null && !studentId.isEmpty()) {
			ApiService apiService = RetrofitClient.getClient().create(ApiService.class);
			apiService.logout(studentId).enqueue(new Callback<ResponseBody>() {
				@Override
				public void onResponse(Call<ResponseBody> call, Response<ResponseBody> response) {
					Log.d(TAG, "Backend logout API: HTTP " + response.code());
				}

				@Override
				public void onFailure(Call<ResponseBody> call, Throwable t) {
					Log.w(TAG, "Backend logout API failed (non-critical): " + t.getMessage());
				}
			});
		}

		SharedPref sharedPref = SharedPref.getInstance(context);
		sharedPref.setBooleanValue(AppConsts.IS_REGISTER, false);
		sharedPref.setStringValue(AppConsts.BATCH_ID, "");
		sharedPref.setStringValue(AppConsts.STUDENT_DATA, "");
		sharedPref.setStringValue("selected_batch_name", "");

		try {
			Class<?> loginClass = Class.forName(context.getPackageName() + ".ui.LoginActivity");
			Intent intent = new Intent(context, loginClass);
			intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
			context.startActivity(intent);
		} catch (ClassNotFoundException e) {
			Log.e(TAG, "LoginActivity not found — cannot navigate after logout", e);
		}
	}
}
