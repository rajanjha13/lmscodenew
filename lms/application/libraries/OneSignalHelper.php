<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Temporary compatibility adapter for installed apps and legacy controllers.
 * The historical class name is retained, but every delivery uses Firebase
 * Cloud Messaging HTTP v1 and no OneSignal credential or network call exists.
 */
class OneSignalHelper
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('FirebaseMessagingService');
    }

    public function sendToStudents($studentIds, $title, $message, $data = array())
    {
        return $this->ci->firebasemessagingservice->sendToStudents(
            $studentIds, (string) $title, (string) $message, is_array($data) ? $data : array()
        );
    }

    public function sendToBatch($batchId, $title, $message, $data = array())
    {
        return $this->ci->firebasemessagingservice->sendToBatch(
            (string) $batchId, (string) $title, (string) $message, is_array($data) ? $data : array()
        );
    }

    public function sendUserTypeNotification($targetType, $title, $message, $adminId = null)
    {
        if ($targetType !== 'Student' && $targetType !== 'Both') {
            log_message('warning', 'Firebase student app cannot target unsupported user type: ' . (string) $targetType);
            return array('success' => false, 'provider' => 'firebase', 'error' => 'unsupported_user_type');
        }
        return $this->ci->firebasemessagingservice->sendToAllStudents(
            (string) $title, (string) $message, array('type' => 'notice'), $adminId
        );
    }

    public function sendNewVideoNotification($batchId, $videoTitle, $subject, $chapter, $videoId)
    {
        return $this->sendToBatch($batchId, 'New Video Lecture Added',
            'New video: ' . $videoTitle . ' in ' . $subject . ' - ' . $chapter,
            array('type' => 'video_lecture', 'video_id' => $videoId, 'batch_id' => $batchId,
                'subject' => $subject, 'chapter' => $chapter));
    }

    public function sendLiveClassNotification($batchId, $subject, $teacherName, $startTime)
    {
        return $this->sendToBatch($batchId, 'Live Class Started',
            'Join live class for ' . $subject . ' with ' . $teacherName,
            array('type' => 'live_class', 'batch_id' => $batchId, 'subject' => $subject,
                'teacher' => $teacherName, 'start_time' => $startTime));
    }

    public function sendExtraClassNotification($batchId, $date, $time, $subject)
    {
        return $this->sendToBatch($batchId, 'Extra Class Scheduled',
            'Extra class for ' . $subject . ' on ' . $date . ' at ' . $time,
            array('type' => 'extra_class', 'batch_id' => $batchId, 'date' => $date,
                'time' => $time, 'subject' => $subject));
    }

    public function sendHomeworkNotification($batchId, $subject, $date, $description)
    {
        return $this->sendToBatch($batchId, 'New Homework Assigned',
            'Homework for ' . $subject . ' - Due: ' . $date,
            array('type' => 'homework', 'batch_id' => $batchId, 'subject' => $subject,
                'date' => $date, 'description' => $description));
    }

    public function sendNoticeNotification($batchId, $noticeTitle, $noticeDescription)
    {
        return $this->sendToBatch($batchId, 'New Notice', (string) $noticeTitle,
            array('type' => 'notice', 'batch_id' => $batchId, 'title' => $noticeTitle,
                'description' => $noticeDescription));
    }

    public function sendMockTestNotification($batchId, $testName, $testDate, $testTime)
    {
        return $this->sendToBatch($batchId, 'New Mock Test Available',
            $testName . ' scheduled on ' . $testDate . ' at ' . $testTime,
            array('type' => 'mock_test', 'batch_id' => $batchId, 'test_name' => $testName,
                'test_date' => $testDate, 'test_time' => $testTime));
    }

    public function sendPracticePaperNotification($batchId, $paperName, $subject)
    {
        return $this->sendToBatch($batchId, 'New Practice Paper Available',
            $paperName . ' for ' . $subject,
            array('type' => 'practice_paper', 'batch_id' => $batchId,
                'paper_name' => $paperName, 'subject' => $subject));
    }

    public function sendStudyMaterialNotification($batchId, $materialType, $titleText, $subject)
    {
        $typeName = ucfirst(str_replace('_', ' ', (string) $materialType));
        return $this->sendToBatch($batchId, 'New ' . $typeName . ' Added',
            $titleText . ' for ' . $subject,
            array('type' => $materialType, 'batch_id' => $batchId,
                'title' => $titleText, 'subject' => $subject));
    }

    public function sendVacancyNotification($adminId, $vacancyTitle, $lastDate)
    {
        return $this->ci->firebasemessagingservice->sendToAllStudents(
            'New Job Vacancy', $vacancyTitle . ' - Apply by ' . $lastDate,
            array('type' => 'vacancy', 'admin_id' => $adminId,
                'title' => $vacancyTitle, 'last_date' => $lastDate), $adminId
        );
    }

    public function sendForceLogoutNotification($studentId)
    {
        return $this->sendToStudents(array((string) $studentId), 'Session Terminated',
            'Your session on a device was ended by the administrator.', array('type' => 'force_logout'));
    }

    public function sendToAll($title, $message, $data = array())
    {
        return $this->ci->firebasemessagingservice->sendToAllStudents(
            (string) $title, (string) $message, is_array($data) ? $data : array()
        );
    }

    public function testConnection()
    {
        return $this->ci->firebasemessagingservice->validateConfiguration();
    }

    public function getNotification($notificationId)
    {
        return array('success' => false, 'provider' => 'firebase', 'error' => 'message_lookup_not_supported');
    }
}
