<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * NotificationService
 *
 * Stable application-facing boundary for LMS notifications. Controllers should
 * call this service rather than constructing provider payloads themselves.
 * Firebase Cloud Messaging HTTP v1 is the only staging push provider.
 */
class NotificationService
{
    /** @var CI_Controller */
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->library('FirebaseMessagingService');
    }

    /** Send an announcement to all students through the existing provider. */
    public function sendToAllStudents($title, $message, array $data = array())
    {
        return $this->ci->firebasemessagingservice->sendToAllStudents($title, $message, $data);
    }

    /** Send an announcement only to students enrolled in the requested batch. */
    public function sendToBatch($batchId, $title, $message, array $data = array())
    {
        $batchId = trim((string) $batchId);
        if ($batchId === '') {
            log_message('error', 'NotificationService rejected an empty batch identifier.');
            return array('success' => false, 'error' => 'missing_batch');
        }

        return $this->ci->firebasemessagingservice->sendToBatch($batchId, $title, $message, $data);
    }

    /** Notify the selected batch when a video or notes item becomes available. */
    public function sendStudyMaterial($batchId, $materialType, $title, $subject)
    {
        $batchId = trim((string) $batchId);
        if ($batchId === '') {
            log_message('error', 'NotificationService rejected study material without a batch.');
            return array('success' => false, 'error' => 'missing_batch');
        }

        $typeName = ucfirst(str_replace('_', ' ', (string) $materialType));
        return $this->ci->firebasemessagingservice->sendToBatch(
            $batchId,
            'New ' . $typeName . ' Added',
            (string) $title . ' for ' . (string) $subject,
            array(
                'type' => (string) $materialType,
                'batch_id' => $batchId,
                'title' => (string) $title,
                'subject' => (string) $subject,
            )
        );
    }

    public function validateProvider()
    {
        return $this->ci->firebasemessagingservice->validateConfiguration();
    }
}
