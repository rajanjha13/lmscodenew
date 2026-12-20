<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Direct-to-Google-Drive Resumable Upload Initializer & Zero-Buffering HTTP Range Stream Proxy.
 *
 * Security invariants:
 * - Raw Google Drive file IDs and OAuth2 access/refresh tokens are NEVER exposed to students.
 * - Playback requires a valid short-lived HMAC-SHA256 signed token (or active staff session preview).
 * - Student playback honors per-institute `playback_surface` ('apps_only' vs 'allow_browser').
 * - PHP session lock is released before streaming so concurrent HTML5/ExoPlayer Range requests never block.
 */
class Google_drive_video extends CI_Controller
{
    const CHUNK_SIZE_BYTES = 5242880; // 5 MB (multiple of Google's 256 KB chunk granularity)

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
        $this->load->library('session');
        $this->load->helper('url');
        $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
    }

    /**
     * POST admin/gdrive-video/init-upload
     * Creates a Google Drive resumable upload session inside {Root_Folder}/{Subject_Name}.
     */
    public function init_upload()
    {
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            $this->jsonResponse(405, array('success' => false, 'message' => 'Method not allowed.'));
            return;
        }

        $adminId = $this->resolveStaffAdminId();
        if ($adminId <= 0) {
            $this->jsonResponse(403, array('success' => false, 'message' => 'Unauthorized. Please sign in as Admin or Teacher.'));
            return;
        }

        if (!$this->gdrive->isConnected($adminId)) {
            $this->jsonResponse(400, array(
                'success' => false,
                'message' => 'Google Drive is not connected yet. Please connect Google Drive in Drive Storage settings first.',
            ));
            return;
        }

        $fileName     = trim((string) $this->input->post('file_name', TRUE));
        $fileSize     = trim((string) $this->input->post('file_size', TRUE));
        $mimeType     = trim((string) $this->input->post('mime_type', TRUE));
        $subjectId    = trim((string) $this->input->post('subject_id', TRUE));
        $materialType = strtolower(trim((string) $this->input->post('material_type', TRUE)));
        $encryptMode  = !empty($this->input->post('encrypt_mode'));

        if ($fileName === '') {
            $this->jsonResponse(422, array('success' => false, 'message' => 'File name is required.'));
            return;
        }
        if (!preg_match('/^[1-9][0-9]{0,12}$/', $fileSize)) {
            $this->jsonResponse(422, array('success' => false, 'message' => 'File size must be greater than zero.'));
            return;
        }
        $isMaterial = in_array($materialType, array('book', 'notes', 'homework'), true);
        if ($isMaterial) {
            if ($mimeType === '' || !preg_match('/^(application\/pdf|application\/octet-stream|image\/[A-Za-z0-9.+-]+|application\/msword|application\/vnd\.openxmlformats-officedocument\.wordprocessingml\.document)$/i', $mimeType)) {
                $this->jsonResponse(422, array('success' => false, 'message' => 'Only valid PDF/document files can be uploaded.'));
                return;
            }
        } else {
            $videoPattern = $encryptMode
                ? '/^(video\/[A-Za-z0-9.+-]+|application\/octet-stream)$/i'
                : '/^video\/[A-Za-z0-9.+-]+$/i';
            if ($mimeType === '' || !preg_match($videoPattern, $mimeType)) {
                $this->jsonResponse(422, array('success' => false, 'message' => 'Only valid video/* files can be uploaded.'));
                return;
            }
        }
        if ($subjectId === '') {
            $this->jsonResponse(422, array('success' => false, 'message' => 'Please select a Subject before uploading.'));
            return;
        }

        $subjectName = $this->resolveSubjectName($subjectId, $adminId);
        if ($subjectName === '') {
            $this->jsonResponse(422, array('success' => false, 'message' => 'Selected Subject could not be found.'));
            return;
        }

        $chapterRaw  = trim((string) $this->input->post('chapter_id', TRUE));
        $chapterName = '';
        if ($chapterRaw !== '') {
            if (ctype_digit($chapterRaw)) {
                $chRow = $this->db->select('chapter_name')->from('chapters')->where('id', (int) $chapterRaw)->limit(1)->get()->row_array();
                $chapterName = !empty($chRow['chapter_name']) ? trim((string) $chRow['chapter_name']) : $chapterRaw;
            } else {
                $chapterName = $chapterRaw;
            }
        }
        if ($chapterName === '' && $isMaterial) {
            $chapterName = ucfirst($materialType === 'notes' ? 'Notes' : ($materialType === 'book' ? 'Books' : 'Homework'));
        }

        $origin = $this->resolveBrowserOrigin();

        try {
            $session = $this->gdrive->createResumableUploadSession(
                $adminId,
                $subjectName,
                $fileName,
                $mimeType,
                $fileSize,
                $origin,
                $chapterName
            );

            $respPayload = array(
                'success'    => true,
                'upload_url' => $session['upload_url'],
                'folder_id'  => $session['folder_id'],
                'chunk_size' => self::CHUNK_SIZE_BYTES,
            );
            if ($encryptMode) {
                $ticket = $this->gdrive->issueUploadEncryptionTicket($adminId);
                $respPayload['encrypted']  = true;
                $respPayload['enc_key']    = $ticket['enc_key'];
                $respPayload['enc_iv']     = $ticket['enc_iv'];
                $respPayload['enc_ticket'] = $ticket['enc_ticket'];
            }
            $this->jsonResponse(200, $respPayload);
        } catch (Exception $e) {
            log_message('error', 'Google_drive_video::init_upload failed for admin_id=' . $adminId . ': ' . $e->getMessage());
            $this->jsonResponse(400, array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * POST admin/gdrive-video/verify-file
     * Verifies that a finished direct-to-Drive file exists and is not trashed.
     */
    public function verify_file()
    {
        if (strtoupper((string) $this->input->method()) !== 'POST') {
            $this->jsonResponse(405, array('success' => false, 'message' => 'Method not allowed.'));
            return;
        }

        $adminId = $this->resolveStaffAdminId();
        if ($adminId <= 0) {
            $this->jsonResponse(403, array('success' => false, 'message' => 'Unauthorized.'));
            return;
        }

        $rawFileInput = trim((string) $this->input->post('file_id', TRUE));
        $fileId = GoogleDriveCredentialManager::extractDriveFileId($rawFileInput);
        if ($fileId === '') {
            $this->jsonResponse(422, array('success' => false, 'message' => 'Invalid Google Drive link or file ID.'));
            return;
        }

        try {
            $file = $this->gdrive->verifyDriveFile($adminId, $fileId);
            $this->jsonResponse(200, array(
                'success' => true,
                'file'    => $file,
            ));
        } catch (Exception $e) {
            log_message('error', 'Google_drive_video::verify_file failed for admin_id=' . $adminId . ': ' . $e->getMessage());
            $this->jsonResponse(400, array(
                'success' => false,
                'message' => $e->getMessage(),
            ));
        }
    }

    /**
     * GET gdrive_material/(:any)
     * Streams private Google Drive Books, Notes, or Homework PDFs via signed HMAC token.
     */
    public function stream_material($token = '')
    {
        $method = strtoupper((string) $this->input->method());
        if (!in_array($method, array('GET', 'HEAD'), true)) {
            $this->sendStreamError(405, 'Method not allowed.');
            return;
        }

        $payload = $this->gdrive->verifySignedMaterialToken(trim((string) $token));
        if (!is_array($payload)) {
            $this->sendStreamError(403, 'This document link has expired or is invalid.');
            return;
        }

        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        $tableMap = array(
            'book'     => 'book_pdf',
            'notes'    => 'notes_pdf',
            'homework' => 'homeworks',
        );
        $table = $tableMap[$payload['m']];
        $row = $this->db->select('id, admin_id, file_name')
            ->from($table)
            ->where('id', (int) $payload['i'])
            ->limit(1)
            ->get()
            ->row_array();

        $rawFn = !empty($row['file_name']) ? (string) $row['file_name'] : '';
        $isEncMat = strpos($rawFn, 'gdrive_enc:') === 0;
        $isPlainMat = strpos($rawFn, 'gdrive:') === 0;
        if (!$row || (!$isEncMat && !$isPlainMat)) {
            $this->sendStreamError(404, 'Google Drive document not found.');
            return;
        }
        $matKeyRow = null;
        if ($isEncMat) {
            $matKeyRow = $this->gdrive->getMaterialEncryptionKey($payload['m'], (int) $payload['i']);
            if (empty($matKeyRow['enc_key']) || empty($matKeyRow['enc_iv'])) {
                $this->sendStreamError(500, 'Decryption keys missing for material.');
                return;
            }
        }

        $fileId = trim(substr($rawFn, $isEncMat ? 11 : 7));
        $adminId = !empty($row['admin_id']) ? (int) $row['admin_id'] : (int) $payload['a'];

        $meta = $this->gdrive->getDriveFileMetaCached($adminId, $fileId);
        $knownSize = (is_array($meta) && !empty($meta['size'])) ? (int) $meta['size'] : 0;
        $knownMime = (!empty($matKeyRow['orig_mime'])) ? (string) $matKeyRow['orig_mime'] : ((is_array($meta) && !empty($meta['mimeType']) && $meta['mimeType'] !== 'application/octet-stream') ? (string) $meta['mimeType'] : 'application/pdf');

        if ($method === 'HEAD' && $knownSize > 0) {
            header('HTTP/1.1 200 OK', true, 200);
            header('Content-Type: ' . $knownMime, true);
            header('Content-Length: ' . $knownSize, true);
            header('Accept-Ranges: bytes', true);
            header('Content-Disposition: inline; filename="document.pdf"', true);
            header('Cache-Control: private, no-store', true);
            $this->_sendStreamCorsHeader();
            header('Access-Control-Expose-Headers: Content-Range, Accept-Ranges, Content-Length', true);
            return;
        }

        try {
            $accessToken = $this->gdrive->getValidAccessToken($adminId);
        } catch (Exception $e) {
            $this->sendStreamError(503, 'Google Drive access unavailable.');
            return;
        }

        $driveUrl = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId) . '?alt=media&supportsAllDrives=true';
        $rangeHeader = isset($_SERVER['HTTP_RANGE']) ? trim((string) $_SERVER['HTTP_RANGE']) : '';
        $headers = array('Authorization: Bearer ' . $accessToken);
        if ($rangeHeader !== '') {
            $headers[] = 'Range: ' . $rangeHeader;
        }

        $matDecryptPos = 0;
        $ch = curl_init($driveUrl);
        curl_setopt_array($ch, array(
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_NOBODY         => ($method === 'HEAD'),
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT        => 0,
            CURLOPT_HEADERFUNCTION => function($curl, $headerLine) use (&$matDecryptPos, $matKeyRow, $knownMime) {
                $len = strlen($headerLine);
                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $name = strtolower(trim($parts[0]));
                    $val  = trim($parts[1]);
                    if ($name === 'content-range' && preg_match('/bytes\s+(\d+)-/i', $val, $crm)) {
                        $matDecryptPos = (int) $crm[1];
                    }
                    if ($name === 'content-type' && !empty($matKeyRow)) {
                        header('Content-Type: ' . $knownMime, true);
                    } elseif (in_array($name, array('content-type', 'content-length', 'content-range', 'accept-ranges'), true)) {
                        header($parts[0] . ': ' . $val, true);
                    }
                } elseif (stripos($headerLine, 'HTTP/') === 0 && preg_match('/\s(\d{3})\b/', $headerLine, $m)) {
                    http_response_code((int) $m[1]);
                }
                return $len;
            },
            CURLOPT_WRITEFUNCTION => function($curl, $data) use (&$matDecryptPos, $matKeyRow) {
                $len = strlen($data);
                if (!empty($matKeyRow) && $len > 0) {
                    $data = $this->aesCtrDecryptAtOffset(
                        hex2bin($matKeyRow['enc_key']),
                        hex2bin($matKeyRow['enc_iv']),
                        $matDecryptPos,
                        $data
                    );
                    $matDecryptPos += $len;
                }
                echo $data;
                if (ob_get_level() > 0) @ob_flush();
                flush();
                return $len;
            },
        ));
        header('Accept-Ranges: bytes', true);
        header('Content-Disposition: inline; filename="document.pdf"', true);
        header('Cache-Control: private, no-store', true);
        $this->_sendStreamCorsHeader();
        header('Access-Control-Expose-Headers: Content-Range, Accept-Ranges, Content-Length', true);
        curl_exec($ch);
        curl_close($ch);
    }

    private function _sendStreamCorsHeader()
    {
        $origin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
        if ($origin === '') return;
        $originHost = strtolower((string) parse_url($origin, PHP_URL_HOST));
        $baseHost   = strtolower((string) parse_url(base_url(), PHP_URL_HOST));
        $allowed    = ($originHost !== '' && ($originHost === $baseHost || $originHost === 'localhost' || $originHost === '127.0.0.1'));
        if (!$allowed && $baseHost !== '' && $originHost !== '') {
            $rootHost = implode('.', array_slice(explode('.', $baseHost), -2));
            if (strpos($rootHost, '.') !== false && ($originHost === $rootHost || substr($originHost, -strlen('.' . $rootHost)) === '.' . $rootHost)) {
                $allowed = true;
            }
        }
        if ($allowed) {
            header('Access-Control-Allow-Origin: ' . $origin, true);
            header('Vary: Origin', true);
        }
    }

    /**
     * GET gdrive_stream/play/(:any)
     * Zero-buffering HTTP Range video stream proxy from Google Drive.
     */
    public function stream($token = '', $sub1 = '', $sub2 = '')
    {
        $method = strtoupper((string) $this->input->method());
        if (!in_array($method, array('GET', 'HEAD'), true)) {
            $this->sendStreamError(405, 'Method not allowed.');
            return;
        }

        $token = trim((string) $token);
        $staffAdminId = $this->resolveStaffAdminId();

        // 1. Validate signed token, or allow explicit staff preview session for numeric video ID
        $payload = $this->gdrive->verifySignedStreamToken($token);
        $isStaffPreview = false;

        if ($payload === null && $staffAdminId > 0 && ctype_digit($token) && (int) $token > 0) {
            $payload = array(
                'a' => $staffAdminId,
                'v' => (int) $token,
                's' => 0,
                'b' => 0,
                'e' => time() + 300,
            );
            $isStaffPreview = true;
        }

        if (!is_array($payload)) {
            $this->sendStreamError(403, 'This lecture playback link has expired or is invalid. Please reopen the video.');
            return;
        }

        if ((int) $payload['s'] === 0) {
            // Token was minted specifically for admin/teacher preview
            $isStaffPreview = true;
        } elseif ($staffAdminId > 0 && $staffAdminId === (int) $payload['a']) {
            $isStaffPreview = true;
        }

        // Release PHP session file lock IMMEDIATELY so parallel browser/ExoPlayer Range requests never queue
        if (function_exists('session_status') && session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        } else {
            @session_write_close();
        }

        // 2. Fetch video lecture record
        $videoId = (int) $payload['v'];
        $video = $this->db->select('id, admin_id, url, video_type, status')
            ->from('video_lectures')
            ->where('id', $videoId)
            ->limit(1)
            ->get()
            ->row_array();

        $vtype = !empty($video['video_type']) ? strtolower(trim((string) $video['video_type'])) : '';
        if (empty($video) || !in_array($vtype, array('gdrive', 'gdrive_enc'), true)) {
            $this->sendStreamError(404, 'Lecture video not found.');
            return;
        }
        $encKeyRow = null;
        if ($vtype === 'gdrive_enc') {
            if (!$isStaffPreview) {
                $this->sendStreamError(403, 'Encrypted lectures can only be played inside the official Student Android or Laptop App.');
                return;
            }
            $encKeyRow = $this->gdrive->getVideoEncryptionKey($videoId);
            if (empty($encKeyRow['enc_key']) || empty($encKeyRow['enc_iv'])) {
                $this->sendStreamError(500, 'Encryption key missing for preview.');
                return;
            }
        }

        if (!$isStaffPreview && (int) $video['status'] !== 1) {
            $this->sendStreamError(403, 'This lecture is currently inactive.');
            return;
        }

        $adminId = !empty($video['admin_id']) ? (int) $video['admin_id'] : (int) $payload['a'];
        if (!empty($video['admin_id']) && (int) $video['admin_id'] !== (int) $payload['a']) {
            $this->sendStreamError(403, 'Lecture access denied.');
            return;
        }

        $fileId = GoogleDriveCredentialManager::extractDriveFileId((string) $video['url']);
        if ($fileId === '') {
            $this->sendStreamError(404, 'Lecture video source is invalid.');
            return;
        }

        // 3. Enforce Playback Surface restriction for students
        if ((int) $payload['s'] > 0 && $this->gdrive->getPlaybackSurface($adminId) === 'apps_only') {
            if (!$this->isTrustedNexEduAppRequest()) {
                $this->sendStreamError(403, 'This lecture can only be played inside the NexEDU Mobile or Desktop App.');
                return;
            }
        }

        // 3b. Support Private Google Drive HLS Folders (master.m3u8 + quality subfolders)
        $meta = $this->gdrive->getDriveFileMetaCached($adminId, $fileId);
        $isFolder = is_array($meta) && !empty($meta['is_hls_folder']);
        $forcedMime = '';
        if ($isFolder) {
            @file_put_contents(APPPATH . 'cache/gdrive_hls_video_' . $videoId . '.flag', '1');
            $sub1 = trim((string) $sub1, "/ \t\r\n");
            $sub2 = trim((string) $sub2, "/ \t\r\n");
            if ($sub1 === '') {
                $targetUrl = base_url('gdrive_stream/play/' . rawurlencode($token) . '/master.m3u8');
                header('Location: ' . $targetUrl, true, 302);
                header('Cache-Control: no-store, no-cache, must-revalidate');
                return;
            }
            $relPath = ($sub2 !== '') ? ($sub1 . '/' . $sub2) : $sub1;
            if (strpos($relPath, '..') !== false || !preg_match('#^[A-Za-z0-9_./-]+$#', $relPath)) {
                $this->sendStreamError(400, 'Invalid HLS path.');
                return;
            }
            $index = $this->gdrive->getHlsFolderIndex($adminId, $fileId, false);
            if (empty($index[$relPath])) {
                $index = $this->gdrive->getHlsFolderIndex($adminId, $fileId, true);
            }
            if (empty($index[$relPath])) {
                $this->sendStreamError(404, 'HLS segment not found.');
                return;
            }
            $fileId = (string) $index[$relPath];
            if (substr(strtolower($relPath), -5) === '.m3u8') {
                $forcedMime = 'application/vnd.apple.mpegurl; charset=utf-8';
            } elseif (substr(strtolower($relPath), -3) === '.ts') {
                $forcedMime = 'video/mp2t';
            }
        }

        // 4. Prepare zero-buffering environment & Google OAuth access token
        @set_time_limit(0);
        @ini_set('zlib.output_compression', 'Off');
        @ini_set('output_buffering', 'Off');
        @ini_set('implicit_flush', '1');
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        try {
            $accessToken = $this->gdrive->getValidAccessToken($adminId);
        } catch (Exception $e) {
            log_message('error', 'Google_drive_video::stream token failure for video_id=' . $videoId . ': ' . $e->getMessage());
            $this->sendStreamError(502, 'Lecture storage is temporarily unavailable. Please try again shortly.');
            return;
        }

        $useShared = $this->gdrive->isUsingSharedDrive($adminId);
        $driveMediaUrl = 'https://www.googleapis.com/drive/v3/files/' . rawurlencode($fileId)
            . '?alt=media'
            . ($useShared ? '&supportsAllDrives=true' : '');

        $clientRange = isset($_SERVER['HTTP_RANGE']) ? trim((string) $_SERVER['HTTP_RANGE']) : '';
        if ($clientRange !== '' && preg_match('/^bytes=(\d+)-(\d*)$/i', $clientRange, $rm)) {
            $rangeStart = (int) $rm[1];
            if ($rm[2] !== '') {
                $rangeEnd = (int) $rm[2];
                $maxEnd = $rangeStart + 4194303;
                if ($rangeEnd > $maxEnd) {
                    $rangeEnd = $maxEnd;
                }
                $forwardRange = 'bytes=' . $rangeStart . '-' . $rangeEnd;
            } else {
                // First chunk capped at 2.5 MB for fast moov + instant start; subsequent open-ended chunks at 4 MB
                $chunkSpan = ($rangeStart === 0) ? 2621439 : 4194303;
                $forwardRange = 'bytes=' . $rangeStart . '-' . ($rangeStart + $chunkSpan);
            }
        } else {
            $forwardRange = 'bytes=0-2621439';
        }

        $upstreamHeaders = array(
            'Authorization: Bearer ' . $accessToken,
            'Range: ' . $forwardRange,
        );

        $upstreamStatus  = 0;
        $capturedHeaders = array();
        $headersSent     = false;
        $upstreamSuccess = false;
        $errorSnippet    = '';
        $decryptOffset   = 0;

        $ch = curl_init($driveMediaUrl);
        if ($ch === false) {
            $this->sendStreamError(500, 'Stream initialization failed.');
            return;
        }

        curl_setopt_array($ch, array(
            CURLOPT_HTTPHEADER     => $upstreamHeaders,
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_HEADER         => false,
            CURLOPT_NOBODY         => ($method === 'HEAD'),
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT        => 0,
            CURLOPT_BUFFERSIZE     => 131072,
            CURLOPT_TCP_KEEPALIVE  => 1,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HEADERFUNCTION => function ($curl, $headerLine) use (&$upstreamStatus, &$capturedHeaders, &$headersSent, &$upstreamSuccess, &$decryptOffset, $forcedMime, $encKeyRow) {
                $len = strlen($headerLine);
                $trimmed = trim($headerLine);

                if (preg_match('#^HTTP/\d+(?:\.\d+)?\s+(\d{3})#i', $trimmed, $m)) {
                    $code = (int) $m[1];
                    if ($code >= 200) {
                        $upstreamStatus  = $code;
                        $capturedHeaders = array();
                    }
                    return $len;
                }

                if ($trimmed === '') {
                    if (!$headersSent && ($upstreamStatus === 200 || $upstreamStatus === 206)) {
                        $upstreamSuccess = true;
                        $headersSent     = true;

                        if ($upstreamStatus === 206) {
                            header('HTTP/1.1 206 Partial Content', true, 206);
                        } else {
                            header('HTTP/1.1 200 OK', true, 200);
                        }

                        $contentType = $forcedMime !== ''
                            ? $forcedMime
                            : (isset($capturedHeaders['content-type']) ? $capturedHeaders['content-type'] : 'video/mp4');
                        if (stripos($contentType, 'application/octet-stream') === 0 || $contentType === '') {
                            $contentType = 'video/mp4';
                        }
                        header('Content-Type: ' . $contentType);

                        if (isset($capturedHeaders['content-length']) && preg_match('/^\d+$/', $capturedHeaders['content-length'])) {
                            header('Content-Length: ' . $capturedHeaders['content-length']);
                        }
                        if (isset($capturedHeaders['content-range'])) {
                            header('Content-Range: ' . $capturedHeaders['content-range']);
                            if (preg_match('/bytes\s+(\d+)-/i', $capturedHeaders['content-range'], $crMatch)) {
                                $decryptOffset = (int) $crMatch[1];
                            }
                        }
                        if (!empty($encKeyRow) && !empty($encKeyRow['orig_mime'])) {
                            header('Content-Type: ' . $encKeyRow['orig_mime'], true);
                        }

                        header('Accept-Ranges: bytes');
                        header('Cache-Control: private, no-store, no-cache, must-revalidate');
                        header('Pragma: no-cache');
                        header('X-Content-Type-Options: nosniff');
                    }
                    return $len;
                }

                $parts = explode(':', $headerLine, 2);
                if (count($parts) === 2) {
                    $hName = strtolower(trim($parts[0]));
                    $hVal  = trim($parts[1]);
                    if (in_array($hName, array('content-type', 'content-length', 'content-range', 'accept-ranges'), true)) {
                        $capturedHeaders[$hName] = $hVal;
                    }
                }

                return $len;
            },
            CURLOPT_WRITEFUNCTION => function ($curl, $chunk) use (&$upstreamSuccess, &$errorSnippet, &$decryptOffset, $encKeyRow) {
                $len = strlen($chunk);
                if ($upstreamSuccess) {
                    if (!empty($encKeyRow) && $len > 0) {
                        $chunk = $this->aesCtrDecryptAtOffset(
                            hex2bin($encKeyRow['enc_key']),
                            hex2bin($encKeyRow['enc_iv']),
                            $decryptOffset,
                            $chunk
                        );
                        $decryptOffset += $len;
                    }
                    echo $chunk;
                    if (function_exists('flush')) {
                        @flush();
                    }
                    if (connection_aborted()) {
                        return 0; // Abort upstream download immediately when client seeks elsewhere
                    }
                    return $len;
                }

                if (strlen($errorSnippet) < 1024) {
                    $errorSnippet .= substr($chunk, 0, 1024 - strlen($errorSnippet));
                }
                return $len;
            },
        ));

        $ok = curl_exec($ch);
        $curlErrNo = curl_errno($ch);
        $curlErr   = curl_error($ch);
        curl_close($ch);

        if (!$headersSent) {
            if ($upstreamStatus === 416) {
                header('HTTP/1.1 416 Range Not Satisfiable', true, 416);
                header('Cache-Control: private, no-store');
                return;
            }
            if ($upstreamStatus === 404) {
                log_message('error', 'Google_drive_video::stream 404 on Drive for video_id=' . $videoId);
                $this->sendStreamError(404, 'Lecture video file was not found in Google Drive.');
                return;
            }

            // CURLE_WRITE_ERROR (23) when client disconnected mid-header is benign
            if ($ok === false && $curlErrNo === 23 && connection_aborted()) {
                return;
            }

            log_message('error', 'Google_drive_video::stream upstream error for video_id=' . $videoId . ' status=' . $upstreamStatus . ' curl=' . $curlErr);
            $this->sendStreamError(502, 'Unable to stream lecture video right now. Please retry.');
        }
    }

    /**
     * Resolve institute admin_id for signed-in Admin (role 1) or Teacher (role 3).
     */
    private function resolveStaffAdminId()
    {
        $role = (int) $this->session->userdata('role');
        if ($role === 1) {
            return max(0, (int) $this->session->userdata('uid'));
        }
        if ($role === 3) {
            return max(0, (int) $this->session->userdata('admin_id'));
        }
        return 0;
    }

    /**
     * Resolve human-readable Subject folder name from `subjects` table (supports ID or legacy name).
     */
    private function resolveSubjectName($subjectIdOrName, $adminId)
    {
        $val = trim((string) $subjectIdOrName);
        if ($val === '') {
            return '';
        }

        if (ctype_digit($val) && (int) $val > 0) {
            $row = $this->db->select('subject_name')
                ->from('subjects')
                ->where('id', (int) $val)
                ->limit(1)
                ->get()
                ->row_array();
            if (!empty($row['subject_name'])) {
                return trim((string) $row['subject_name']);
            }
            return '';
        }

        // Legacy fallback if form holds subject_name directly
        $this->db->select('subject_name')->from('subjects')->where('subject_name', $val);
        if ($adminId > 0) {
            $this->db->where('admin_id', (int) $adminId);
        }
        $row = $this->db->limit(1)->get()->row_array();
        if (!empty($row['subject_name'])) {
            return trim((string) $row['subject_name']);
        }

        return $val;
    }

    /**
     * Extract browser Origin header (or derive scheme://host[:port] from base_url()) for Google CORS PUT chunks.
     */
    private function resolveBrowserOrigin()
    {
        $headerOrigin = isset($_SERVER['HTTP_ORIGIN']) ? trim((string) $_SERVER['HTTP_ORIGIN']) : '';
        if ($headerOrigin !== '' && preg_match('#^https?://[A-Za-z0-9.-]+(?::[0-9]{1,5})?$#i', $headerOrigin)) {
            return $headerOrigin;
        }

        $parts = @parse_url(base_url());
        if (is_array($parts) && !empty($parts['scheme']) && !empty($parts['host'])) {
            $origin = strtolower($parts['scheme']) . '://' . $parts['host'];
            if (!empty($parts['port'])) {
                $origin .= ':' . (int) $parts['port'];
            }
            return $origin;
        }

        return '';
    }

    /**
     * Check whether playback request originates from NexEDU Android App or NexEDU Desktop App (Electron).
     */
    private function isTrustedNexEduAppRequest()
    {
        $clientHeader = strtolower(trim((string) $this->input->get_request_header('X-NexEdu-Client', TRUE)));
        if ($clientHeader === '' && isset($_SERVER['HTTP_X_NEXEDU_CLIENT'])) {
            $clientHeader = strtolower(trim((string) $_SERVER['HTTP_X_NEXEDU_CLIENT']));
        }
        if (in_array($clientHeader, array('android', 'desktop', 'electron', 'ios', 'apple', 'ipad', 'macos', 'classbackup'), true)) {
            return true;
        }

        $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';
        if ($ua === '') {
            return false;
        }

        // Android, Apple (ClassBackup Learn), & Desktop Electron native players
        if (stripos($ua, 'okhttp') !== false
            || stripos($ua, 'ExoPlayer') !== false
            || stripos($ua, 'AndroidXMedia3') !== false
            || stripos($ua, 'Electron') !== false
            || stripos($ua, 'NexEdu') !== false
            || stripos($ua, 'ClassBackup') !== false) {
            return true;
        }

        return false;
    }

    private function sendStreamError($statusCode, $message)
    {
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? strtolower((string) $_SERVER['HTTP_ACCEPT']) : '';
        $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

        http_response_code((int) $statusCode);
        header('Cache-Control: private, no-store, no-cache, must-revalidate');
        header('X-Content-Type-Options: nosniff');

        if ($isAjax || strpos($accept, 'application/json') !== false) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(array(
                'success' => false,
                'message' => (string) $message,
            ), JSON_UNESCAPED_SLASHES);
            return;
        }

        header('Content-Type: text/plain; charset=UTF-8');
        echo (string) $message;
    }

    private function aesCtrDecryptAtOffset($keyBin, $baseIvBin, $offset, $cipherChunk)
    {
        $blockIndex = intdiv((int) $offset, 16);
        $intraSkip  = ((int) $offset) % 16;

        // Add $blockIndex to 16-byte big-endian counter IV
        $ctr = $baseIvBin;
        $carry = $blockIndex;
        for ($i = 15; $i >= 0 && $carry > 0; $i--) {
            $sum = ord($ctr[$i]) + ($carry & 0xFF);
            $ctr[$i] = chr($sum & 0xFF);
            $carry = ($carry >> 8) + ($sum >> 8);
        }

        if ($intraSkip > 0) {
            $padded = str_repeat("\0", $intraSkip) . $cipherChunk;
            $dec = openssl_decrypt($padded, 'aes-256-ctr', $keyBin, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $ctr);
            return $dec !== false ? substr($dec, $intraSkip) : $cipherChunk;
        }
        $dec = openssl_decrypt($cipherChunk, 'aes-256-ctr', $keyBin, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, $ctr);
        return $dec !== false ? $dec : $cipherChunk;
    }

    private function jsonResponse($statusCode, array $payload)
    {
        $this->output
            ->set_status_header((int) $statusCode)
            ->set_header('Cache-Control: private, no-store')
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload, JSON_UNESCAPED_SLASHES));
    }
}
