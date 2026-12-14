package com.nexedu.classes.network;

import com.nexedu.classes.AppConsts;
import com.nexedu.classes.model.modellogin.ModelLogin;

import okhttp3.MultipartBody;
import okhttp3.RequestBody;
import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.http.Field;
import retrofit2.http.FormUrlEncoded;
import retrofit2.http.Multipart;
import retrofit2.http.POST;
import retrofit2.http.Part;

public interface ApiService {

    @FormUrlEncoded
    @POST(AppConsts.API_LOGIN)
    Call<ModelLogin> loginUser(
            @Field("username") String username,
            @Field("password") String password,
            @Field("token") String token,
            @Field("versionCode") String versionCode
    );

    @FormUrlEncoded
    @POST(AppConsts.API_STUDENT_REGISTRATION)
    Call<ResponseBody> registerStudent(
            @Field("name") String name,
            @Field("email") String email,
            @Field("mobile") String mobile,
            @Field("password") String password,
            @Field("password_confirm") String passwordConfirm,
            @Field("batch_id") String batchId,
            @Field("token") String token,
            @Field("versionCode") String versionCode
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_LAST_LOGIN_TIME)
    Call<ResponseBody> updateLastLogin(
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_UPDATE_PLAYER_ID)
    Call<ResponseBody> updateFirebaseToken(
            @Field("student_id") String studentId,
            @Field("player_id") String firebaseToken
    );

    @FormUrlEncoded
    @POST(AppConsts.API_RESET_PASSWORD)
    Call<ResponseBody> resetPassword(
            @Field("email") String email
    );

    @FormUrlEncoded
    @POST(AppConsts.API_LOGOUT)
    Call<ResponseBody> logout(
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_DELETE)
    Call<ResponseBody> deleteAccount(
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_CHECK_BATCH)
    Call<ResponseBody> checkBatch(
            @Field("email") String email
    );

    @FormUrlEncoded
    @POST(AppConsts.API_CHANGE_BATCH)
    Call<ResponseBody> changeBatch(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GET_BATCH_FEE)
    Call<ResponseBody> getAllBatchData(
            @Field("start") String start,
            @Field("length") String length,
            @Field("limit") String limit,
            @Field("search") String search,
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GET_BATCH_FEE)
    Call<ResponseBody> getBatchFee(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_LIVE_CLASS_DATA)
    Call<ResponseBody> getLiveClassData(
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_LIVE_CLASS_DATA)
    Call<ResponseBody> getLiveClassData(
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_LIVEKIT_JOIN_TOKEN)
    Call<ResponseBody> getLiveKitJoinToken(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_LIVE_CLASS_DATA)
    Call<ResponseBody> getLiveClassDataByBatch(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_CHECK_ACTIVE_LIVE_CLASS)
    Call<ResponseBody> checkActiveLiveClass(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.checkActiveLiveClassJetsi)
    Call<ResponseBody> checkActiveLiveClassJetsi(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_GET_SUB)
    Call<ResponseBody> getSubjects(
            @Field("batch_id") String batchId,
            @Field("admin_id") String adminId,
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_VIEW_SUBJECT_LIST)
    Call<ResponseBody> getSubjectList(
            @Field("batch_id") String batchId,
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_VIEW_SUBJECT_LIST)
    Call<ResponseBody> getDoubtSubjectDetail(
            @Field("batch_id") String batchId,
            @Field("subject_id") String subjectId,
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GET_DOUBTS_ASK)
    Call<ResponseBody> getDoubtsAsk(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_DOUBTS_CLASS_ASK)
    Call<ResponseBody> doubtsClassAsk(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("subject_id") String subjectId,
            @Field("chapter_id") String chapterId,
            @Field("teacher_id") String teacherId,
            @Field("description") String description,
            @Field("token") String token
    );

    @Multipart
    @POST(AppConsts.API_DOUBTS_CLASS_ASK)
    Call<ResponseBody> doubtsClassAskMultipart(
            @Part("student_id") RequestBody studentId,
            @Part("batch_id") RequestBody batchId,
            @Part("subject_id") RequestBody subjectId,
            @Part("chapter_id") RequestBody chapterId,
            @Part("teacher_id") RequestBody teacherId,
            @Part("description") RequestBody description,
            @Part("token") RequestBody token,
            @Part MultipartBody.Part attachment
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_GET_CHAPTER)
    Call<ResponseBody> getChapters(
            @Field("subject_id") String subjectId,
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_PLAY_VIDEO)
    Call<ResponseBody> getVideoLectures(
            @Field("batch_id") String batchId,
            @Field("admin_id") String adminId,
            @Field("chapter") String chapterId,
            @Field("page_no") String pageNo,
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_VIDEO_PLAY_GRANT)
    Call<ResponseBody> getVideoPlayGrant(
            @Field("student_id") String studentId,
            @Field("token") String token,
            @Field("batch_id") String batchId,
            @Field("video_id") String videoId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_NOTES_PDF)
    Call<ResponseBody> getNotesAndPdf(
            @Field("batch_id") String batchId,
            @Field("student_id") String studentId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MATERIAL_ACCESS)
    Call<ResponseBody> getMaterialAccess(
            @Field("student_id") String studentId,
            @Field("token") String token,
            @Field("batch_id") String batchId,
            @Field("material_type") String materialType,
            @Field("item_id") String itemId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_SYLLABUS_DATA)
    Call<ResponseBody> getSyllabusData(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_NOTIFICATION_MERGED)
    Call<ResponseBody> getNotifications(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_NOTIFICATION_KBC)
    Call<ResponseBody> getKbcNotices(
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_RECENT_NOTIFICATIONS)
    Call<ResponseBody> getRecentNotifications(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("limit") String limit,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MARK_NOTIFICATIONS_READ)
    Call<ResponseBody> markNotificationsRead(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_PROFILE_UPDATE)
    Call<ResponseBody> updateProfile(
            @Field("student_id") String studentId,
            @Field("name") String name,
            @Field("email") String email,
            @Field("mobile") String mobile
    );

    @POST(AppConsts.API_WELCOME)
    Call<ResponseBody> getAppVersion();

    @POST(AppConsts.API_CHECKLANGUAGE)
    Call<ResponseBody> checkLanguage();

    @POST(AppConsts.API_HOMEGENERAL_SETTING)
    Call<ResponseBody> getGeneralSettings();

    @FormUrlEncoded
    @POST(AppConsts.API_get_all_data)
    Call<ResponseBody> getAllData(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_DB_NEW_CHANGES)
    Call<ResponseBody> checkDbChanges(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_DB_NEW_CHANGES_ALL_BATCH)
    Call<ResponseBody> checkDbChangesAllBatch(
            @Field("student_id") String studentId,
            @Field("admin_id") String adminId
    );

    @POST(AppConsts.API_VACANCIES)
    Call<ResponseBody> viewVacancies();

    @FormUrlEncoded
    @POST(AppConsts.CHECK_LOGIN)
    Call<ResponseBody> checkLogin(
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_VIDEO_PROGRESS_PING)
    Call<ResponseBody> studentVideoProgressPing(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("video_id") String videoLectureId,
            @Field("current_time") String currentTime,
            @Field("duration") String duration,
            @Field("delta_sec") String deltaSec
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GET_COURSE_PROGRESS)
    Call<ResponseBody> getCourseProgress(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOME_PROFILE_UPDATE)
    Call<ResponseBody> updateProfileWithPassword(
            @Field("student_id") String studentId,
            @Field("name") String name,
            @Field("email") String email,
            @Field("mobile") String mobile,
            @Field("password") String password
    );

    @FormUrlEncoded
    @POST(AppConsts.API_CHANGE_PASSWORD)
    Call<ResponseBody> changePassword(
            @Field("student_id") String studentId,
            @Field("password") String newPassword
    );

    @POST(AppConsts.API_GET_BANNER_IMAGES)
    Call<ResponseBody> getBannerImages();

    // ===== EXAM / TEST APIs =====

    @FormUrlEncoded
    @POST(AppConsts.API_PRACTICE_PAPER)
    Call<ResponseBody> getExamList(
            @Field("exam_type") String examType,
            @Field("batch_id") String batchId,
            @Field("admin_id") String adminId,
            @Field("student_id") String studentId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GENERATE_PRACTICE_PAPER)
    Call<ResponseBody> getExamPaper(
            @Field("paper_id") String paperId,
            @Field("admin_id") String adminId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_GET_RESULT)
    Call<ResponseBody> submitExamPaper(
            @Field("exam_type") String examType,
            @Field("admin_id") String adminId,
            @Field("student_id") String studentId,
            @Field("paper_id") String paperId,
            @Field("paper_name") String paperName,
            @Field("total_question") String totalQuestion,
            @Field("start_time") String startTime,
            @Field("time_duration") String timeDuration,
            @Field("batch_id") String batchId,
            @Field("question_answer") String questionAnswer
    );

    // ===== MCQ V2 APIs =====

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_TESTS)
    Call<ResponseBody> getMcqTests(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("type") String type,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_START_TEST)
    Call<ResponseBody> mcqStartTest(
            @Field("student_id") String studentId,
            @Field("test_id") String testId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_EXAM_DATA)
    Call<ResponseBody> mcqExamData(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_SAVE_ANSWER)
    Call<ResponseBody> mcqSaveAnswer(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("question_id") String questionId,
            @Field("selected_key") String selectedKey,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_TOGGLE_FLAG)
    Call<ResponseBody> mcqToggleFlag(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("question_id") String questionId,
            @Field("flag_type") String flagType,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_LOG_VIOLATION)
    Call<ResponseBody> mcqLogViolation(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("type") String violationType,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_SUBMIT_TEST)
    Call<ResponseBody> mcqSubmitTest(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("reason") String reason,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_RESULT)
    Call<ResponseBody> mcqResult(
            @Field("student_id") String studentId,
            @Field("attempt_id") String attemptId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MCQ_LEADERBOARD)
    Call<ResponseBody> mcqLeaderboard(
            @Field("student_id") String studentId,
            @Field("test_id") String testId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_MARK_ATTENDANCE)
    Call<ResponseBody> markAttendance(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_VIDEO_PROGRESS_BATCH)
    Call<ResponseBody> getVideoProgressBatch(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId
    );

    @FormUrlEncoded
    @POST(AppConsts.API_APP_SYNC_STATE)
    Call<ResponseBody> appSyncState(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("admin_id") String adminId,
            @Field("token") String token
    );

    @FormUrlEncoded
    @POST(AppConsts.API_HOMEWORK_LIST)
    Call<ResponseBody> getHomeworkList(
            @Field("student_id") String studentId,
            @Field("batch_id") String batchId,
            @Field("admin_id") String adminId,
            @Field("subject_id") String subjectId,
            @Field("chapter_id") String chapterId,
            @Field("token") String token
    );
}
