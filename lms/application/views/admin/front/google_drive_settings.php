<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$st = is_array($gdrive_status ?? null) ? $gdrive_status : array();
$isConnected  = !empty($st['connected']);
$isConfigured = !empty($st['configured']);
$storageReady = !empty($st['storage_ready']);

$quotaLimit = isset($st['quota_limit_bytes']) && is_numeric($st['quota_limit_bytes']) ? (float) $st['quota_limit_bytes'] : 0.0;
$quotaUsage = isset($st['quota_usage_bytes']) && is_numeric($st['quota_usage_bytes']) ? (float) $st['quota_usage_bytes'] : 0.0;
$quotaPct   = ($quotaLimit > 0) ? min(100, round(($quotaUsage / $quotaLimit) * 100, 1)) : 0;

$formatBytes = function ($bytes) {
    if ($bytes === null || !is_numeric($bytes) || (float) $bytes < 0) {
        return 'Unlimited / Workspace';
    }
    $b = (float) $bytes;
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    $i = 0;
    while ($b >= 1024 && $i < count($units) - 1) {
        $b /= 1024;
        $i++;
    }
    return number_format($b, $i >= 3 ? 2 : 0) . ' ' . $units[$i];
};
?>
<style>
.gd-settings-page {
    --gd-primary: var(--Primary-Color, #1e3a5f);
    --gd-accent: #2563eb;
    --gd-border: #e2e8f0;
    --gd-surface: #ffffff;
    --gd-muted: #64748b;
    --gd-ink: #0f172a;
    --gd-ease: cubic-bezier(0.22, 1, 0.36, 1);
}
.gd-settings-page * {
    box-sizing: border-box;
}
.gd-card {
    background: var(--gd-surface);
    border: 1px solid var(--gd-border);
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.04);
    transition: box-shadow 0.25s var(--gd-ease), transform 0.25s var(--gd-ease);
    overflow-wrap: break-word;
    word-break: break-word;
}
.gd-header-banner {
    background: linear-gradient(135deg, #0f172a 0%, #1e3a5f 60%, #1d4ed8 100%);
    color: #ffffff;
    border-radius: 16px;
    padding: 26px 28px;
    margin-bottom: 24px;
    box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
}
.gd-header-banner h3 {
    color: #ffffff !important;
    font-size: 22px;
    font-weight: 800;
    margin: 0 0 6px 0;
    letter-spacing: -0.02em;
}
.gd-header-banner p {
    color: rgba(255, 255, 255, 0.84);
    font-size: 14px;
    margin: 0;
    line-height: 1.55;
}
.gd-badge {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 6px 13px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.02em;
    white-space: nowrap;
}
.gd-badge-connected {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #86efac;
}
.gd-badge-pending {
    background: #fef9c3;
    color: #854d0e;
    border: 1px solid #fde047;
}
.gd-badge-disconnected {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
}
.gd-status-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 14px;
    margin-top: 18px;
}
.gd-stat-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px 16px;
    min-width: 0;
}
.gd-stat-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: var(--gd-muted);
    margin-bottom: 4px;
}
.gd-stat-value {
    font-size: 14px;
    font-weight: 700;
    color: var(--gd-ink);
    overflow-wrap: break-word;
    word-break: break-word;
}
.gd-quota-track {
    height: 8px;
    background: #e2e8f0;
    border-radius: 999px;
    overflow: hidden;
    margin-top: 8px;
}
.gd-quota-fill {
    height: 100%;
    background: linear-gradient(90deg, #2563eb, #10b981);
    border-radius: 999px;
    transition: width 0.45s var(--gd-ease);
}
.gd-copy-box {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    background: #f8fafc;
    border: 1.5px dashed #cbd5e1;
    border-radius: 10px;
    padding: 10px 12px;
    margin-top: 6px;
}
.gd-copy-code {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12.5px;
    color: #0f172a;
    overflow-wrap: anywhere;
    word-break: break-word;
    flex: 1;
    min-width: 0;
}
.gd-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    border: 1px solid transparent;
    transition: all 0.2s var(--gd-ease);
    text-decoration: none !important;
    line-height: 1.3;
}
.gd-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}
.gd-btn-primary {
    background: var(--gd-primary);
    color: #ffffff !important;
}
.gd-btn-primary:hover:not(:disabled) {
    filter: brightness(1.08);
    transform: translateY(-1px);
}
.gd-btn-google {
    background: #ffffff;
    color: #0f172a !important;
    border-color: #cbd5e1;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
}
.gd-btn-google:hover:not(:disabled) {
    background: #f8fafc;
    border-color: #94a3b8;
    transform: translateY(-1px);
}
.gd-btn-outline {
    background: #f8fafc;
    color: #1e293b !important;
    border-color: #cbd5e1;
}
.gd-btn-outline:hover:not(:disabled) {
    background: #e2e8f0;
}
.gd-btn-danger {
    background: #fff1f2;
    color: #be123c !important;
    border-color: #fecdd3;
}
.gd-btn-danger:hover:not(:disabled) {
    background: #ffe4e6;
}
.gd-btn-sm {
    padding: 6px 11px;
    font-size: 12px;
    border-radius: 8px;
    flex-shrink: 0;
}
.gd-form-label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #334155;
    margin-bottom: 6px;
    display: block;
}
.gd-input {
    width: 100%;
    border-radius: 10px;
    border: 1.5px solid #cbd5e1;
    padding: 10px 14px;
    font-size: 14px;
    color: #0f172a;
    background: #ffffff;
    transition: border-color 0.2s var(--gd-ease), box-shadow 0.2s var(--gd-ease);
}
.gd-input:focus {
    outline: none;
    border-color: var(--gd-accent);
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
}
.gd-help {
    font-size: 12px;
    color: var(--gd-muted);
    margin-top: 5px;
    line-height: 1.5;
}
.gd-step-list {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 16px;
}
.gd-step-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    padding: 14px 16px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
}
.gd-step-num {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--gd-primary);
    color: #ffffff;
    font-size: 13px;
    font-weight: 800;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    margin-top: 1px;
}
.gd-step-body {
    flex: 1;
    min-width: 0;
}
.gd-step-title {
    font-size: 14px;
    font-weight: 700;
    color: var(--gd-ink);
    margin: 0 0 4px 0;
}
.gd-step-desc {
    font-size: 13px;
    color: #475569;
    margin: 0;
    line-height: 1.55;
}
.gd-step-desc code, .gd-callout code {
    background: #e2e8f0;
    color: #0f172a;
    padding: 2px 6px;
    border-radius: 5px;
    font-size: 12px;
    overflow-wrap: anywhere;
}
.gd-callout {
    border-radius: 12px;
    padding: 14px 16px;
    font-size: 13px;
    line-height: 1.55;
    margin-top: 16px;
}
.gd-callout-warn {
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #78350f;
}
.gd-callout-info {
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1e3a8a;
}
.gd-alert {
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 20px;
    font-size: 13.5px;
    font-weight: 600;
    display: flex;
    align-items: center;
    gap: 10px;
}
.gd-alert-ok {
    background: #dcfce7;
    border: 1px solid #86efac;
    color: #166534;
}
.gd-alert-err {
    background: #fee2e2;
    border: 1px solid #fca5a5;
    color: #991b1b;
}
.gd-folder-tree {
    font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    font-size: 12.5px;
    background: #0f172a;
    color: #e2e8f0;
    padding: 14px 16px;
    border-radius: 10px;
    line-height: 1.65;
    overflow-x: auto;
    margin-top: 10px;
}
@media (max-width: 767.98px) {
    .gd-card, .gd-header-banner {
        padding: 18px;
    }
    .gd-copy-box {
        flex-direction: column;
        align-items: stretch;
    }
}
</style>

<section class="edu_admin_content gd-settings-page">
    <div class="edu_admin_right sectionHolder">

        <!-- Top Hero Banner -->
        <div class="gd-header-banner">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:16px;">
                <div class="d-flex align-items-center" style="gap:16px; min-width:0; flex:1;">
                    <div style="width:52px;height:52px;border-radius:14px;background:rgba(255,255,255,0.12);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <!-- Crisp Vector Google Drive Icon -->
                        <svg width="28" height="28" viewBox="0 0 87.3 78" aria-hidden="true">
                            <path d="m6.6 66.85 3.85 6.65c.8 1.4 1.95 2.5 3.3 3.3l13.75-23.8h-27.5c0 1.55.4 3.1 1.2 4.5z" fill="#0066da"/>
                            <path d="m43.65 25-13.75-23.8c-1.35.8-2.5 1.9-3.3 3.3l-25.4 44a9.06 9.06 0 0 0 -1.2 4.5h27.5z" fill="#00ac47"/>
                            <path d="m73.55 76.8c1.35-.8 2.5-1.9 3.3-3.3l1.6-2.75 7.65-13.25c.8-1.4 1.2-2.95 1.2-4.5h-27.502l5.852 11.5z" fill="#ea4335"/>
                            <path d="m43.65 25 13.75-23.8c-1.35-.8-2.9-1.2-4.5-1.2h-18.5c-1.6 0-3.15.45-4.5 1.2z" fill="#00832d"/>
                            <path d="m59.8 53h-32.3l-13.75 23.8c1.35.8 2.9 1.2 4.5 1.2h50.8c1.6 0 3.15-.45 4.5-1.2z" fill="#2684fc"/>
                            <path d="m73.4 26.5-12.7-22c-.8-1.4-1.95-2.5-3.3-3.3l-13.75 23.8 16.15 28h27.45c0-1.55-.4-3.1-1.2-4.5z" fill="#ffba00"/>
                        </svg>
                    </div>
                    <div style="min-width:0;">
                        <h3>Google Drive Private Lecture Storage</h3>
                        <p>Connect this institute's own Google Drive (Google One / Workspace) for private 1 GB+ direct chunked lecture uploads, multi-batch sharing without file duplication, and zero-buffering encrypted app playback.</p>
                    </div>
                </div>
                <div>
                    <a href="<?php echo base_url('admin/video-manage'); ?>" class="gd-btn gd-btn-google">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                        Video Lecture Manager
                    </a>
                </div>
            </div>
        </div>

        <?php if (!empty($flash_success)): ?>
            <div class="gd-alert gd-alert-ok">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                <span><?php echo html_escape($flash_success); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($flash_error)): ?>
            <div class="gd-alert gd-alert-err">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?php echo html_escape($flash_error); ?></span>
            </div>
        <?php endif; ?>

        <?php if (!$storageReady): ?>
            <div class="gd-alert gd-alert-err">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                <?php
                    $gdStorageHint = trim((string) getenv('GDRIVE_CREDENTIALS_DIR'));
                    if ($gdStorageHint === '') {
                        $gdFbEnv = trim((string) getenv('FIREBASE_SERVICE_ACCOUNT_PATH'));
                        $gdStorageHint = $gdFbEnv !== '' ? dirname($gdFbEnv) : rtrim(FCPATH . 'uploads/.secrets', '/\\');
                    }
                ?>
                <span>Credential directory is not writable on this container. Verify <code><?php echo html_escape($gdStorageHint); ?></code> ownership/permissions before saving credentials.</span>
            </div>
        <?php endif; ?>

        <!-- Live Connection Summary Card -->
        <div class="gd-card mb-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:12px;">
                <div class="d-flex flex-wrap align-items-center" style="gap:12px;">
                    <h5 class="mb-0" style="font-weight:800;color:#0f172a;">Connection Status</h5>
                    <span id="gdStatusBadge" class="gd-badge <?php echo $isConnected ? 'gd-badge-connected' : ($isConfigured ? 'gd-badge-pending' : 'gd-badge-disconnected'); ?>">
                        <?php if ($isConnected): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Connected &amp; Ready
                        <?php elseif ($isConfigured): ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            Credentials Saved — Click "Connect Google Drive"
                        <?php else: ?>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                            Not Configured
                        <?php endif; ?>
                    </span>
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap:10px;">
                    <a id="gdConnectBtn"
                       href="<?php echo base_url('admin/google-drive-settings/connect'); ?>"
                       class="gd-btn gd-btn-google"
                       <?php echo !$isConfigured ? 'style="pointer-events:none;opacity:0.55;" title="Save Client ID and Secret first"' : ''; ?>>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"></path><polyline points="10 17 15 12 10 7"></polyline><line x1="15" y1="12" x2="3" y2="12"></line></svg>
                        <span id="gdConnectBtnText"><?php echo $isConnected ? 'Reconnect Google Account' : 'Connect Google Drive'; ?></span>
                    </a>

                    <button type="button" id="gdTestBtn" class="gd-btn gd-btn-outline" <?php echo !$isConnected ? 'disabled' : ''; ?>>
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"></polyline><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"></path></svg>
                        Test &amp; Verify Folder
                    </button>

                    <button type="button" id="gdDisconnectBtn" class="gd-btn gd-btn-danger" <?php echo !$isConnected ? 'style="display:none;"' : ''; ?>>
                        Disconnect
                    </button>
                </div>
            </div>

            <div class="gd-status-grid">
                <div class="gd-stat-box">
                    <div class="gd-stat-label">Connected Google Account</div>
                    <div class="gd-stat-value" id="gdStatAccount">
                        <?php if (!empty($st['connected_email'])): ?>
                            <?php echo html_escape($st['connected_email']); ?>
                            <?php if (!empty($st['connected_name'])): ?>
                                <div class="text-muted small font-weight-normal"><?php echo html_escape($st['connected_name']); ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted font-weight-normal">Not linked yet</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="gd-stat-box">
                    <div class="gd-stat-label">Drive Storage Quota</div>
                    <div class="gd-stat-value" id="gdStatQuota">
                        <?php if ($quotaLimit > 0): ?>
                            <?php echo html_escape($formatBytes($quotaUsage) . ' / ' . $formatBytes($quotaLimit) . ' (' . $quotaPct . '%)'); ?>
                            <div class="gd-quota-track"><div class="gd-quota-fill" style="width:<?php echo (float) $quotaPct; ?>%;"></div></div>
                        <?php elseif ($isConnected && $st['quota_usage_bytes'] !== null): ?>
                            <?php echo html_escape($formatBytes($quotaUsage) . ' used (Workspace)'); ?>
                        <?php else: ?>
                            <span class="text-muted font-weight-normal">Verify connection to view</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="gd-stat-box">
                    <div class="gd-stat-label">Active Root LMS Folder</div>
                    <div class="gd-stat-value" id="gdStatFolder">
                        <?php echo html_escape(!empty($st['root_folder_name']) ? $st['root_folder_name'] : 'LMS_Master_Videos'); ?>
                        <?php if (!empty($st['root_folder_id'])): ?>
                            <div class="text-muted small font-weight-normal">ID: <code><?php echo html_escape($st['root_folder_id']); ?></code></div>
                        <?php else: ?>
                            <div class="text-muted small font-weight-normal">Auto-created on first verify/upload</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="gd-stat-box">
                    <div class="gd-stat-label">Secret Isolation &amp; Last Check</div>
                    <div class="gd-stat-value" id="gdStatVerified">
                        <span style="color:#16a34a;">Outside Web Root (0600)</span>
                        <div class="text-muted small font-weight-normal">
                            <?php echo !empty($st['last_verified_at']) ? 'Verified: ' . html_escape($st['last_verified_at']) : (!empty($st['updated_at']) ? 'Saved: ' . html_escape($st['updated_at']) : 'No credentials saved'); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Two-Column Workspace: Left = Settings Form, Right = Step-by-Step Setup Instructions -->
        <div class="row">
            <!-- LEFT COLUMN: CONNECTION & FOLDER SETTINGS -->
            <div class="col-xl-7 col-lg-7 col-12 mb-4">
                <div class="gd-card h-100">
                    <h5 style="font-weight:800;color:#0f172a;margin-bottom:4px;">1. Institute Google Drive Credentials</h5>
                    <p class="text-muted small mb-4">Each institute connects its own Google account so storage quota, bandwidth limits, and lecture files remain 100% isolated per client.</p>

                    <!-- Auto-Detected Callback & Origin Box -->
                    <div class="mb-4 p-3" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                        <div class="mb-3">
                            <span class="gd-form-label mb-1">Authorized JavaScript Origin (Copy into Google Cloud Console)</span>
                            <div class="gd-copy-box">
                                <span class="gd-copy-code" id="gdJsOriginText"><?php echo html_escape($js_origin); ?></span>
                                <button type="button" class="gd-btn gd-btn-outline gd-btn-sm gd-copy-trigger" data-copy-target="gdJsOriginText">Copy Origin</button>
                            </div>
                            <div class="gd-help">Required so teacher browsers can upload 1 GB+ videos directly to Google Drive in 5 MB resumable chunks without PHP timeouts.</div>
                        </div>

                        <div>
                            <span class="gd-form-label mb-1">Authorized Redirect URI (Copy into Google Cloud Console)</span>
                            <div class="gd-copy-box">
                                <span class="gd-copy-code" id="gdRedirectUriText"><?php echo html_escape($redirect_uri); ?></span>
                                <button type="button" class="gd-btn gd-btn-outline gd-btn-sm gd-copy-trigger" data-copy-target="gdRedirectUriText">Copy Redirect URI</button>
                            </div>
                        </div>
                    </div>

                    <form id="gdSettingsForm" autocomplete="off">
                        <div class="form-group mb-3">
                            <label class="gd-form-label" for="gdClientId">Google OAuth 2.0 Client ID <span class="text-danger">*</span></label>
                            <input type="text"
                                   id="gdClientId"
                                   name="client_id"
                                   class="gd-input"
                                   value="<?php echo html_escape($st['client_id'] ?? ''); ?>"
                                   placeholder="e.g. 123456789012-abc123def456.apps.googleusercontent.com"
                                   required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="gd-form-label" for="gdClientSecret">
                                Google OAuth 2.0 Client Secret
                                <?php if (empty($st['has_client_secret'])): ?><span class="text-danger">*</span><?php endif; ?>
                            </label>
                            <input type="password"
                                   id="gdClientSecret"
                                   name="client_secret"
                                   class="gd-input"
                                   value=""
                                   placeholder="<?php echo !empty($st['has_client_secret']) ? '•••••••••••••••••••••••• (Saved securely — leave blank to keep current)' : 'Enter GOCSPX-... Client Secret from Google Cloud Console'; ?>">
                            <div class="gd-help">Stored mode <code>0600</code> outside the web root and never displayed back in the browser or logs.</div>
                        </div>

                        <hr class="my-4">

                        <h6 style="font-weight:800;color:#0f172a;margin-bottom:12px;">2. Drive Folder Structure &amp; Workspace Options</h6>

                        <div class="row">
                            <div class="col-md-6 col-12 mb-3">
                                <label class="gd-form-label" for="gdRootFolderName">Root LMS Folder Name</label>
                                <input type="text"
                                       id="gdRootFolderName"
                                       name="root_folder_name"
                                       class="gd-input"
                                       value="<?php echo html_escape($st['root_folder_name'] ?? 'LMS_Master_Videos'); ?>"
                                       placeholder="LMS_Master_Videos">
                                <div class="gd-help">Subjects auto-create clean subfolders inside this root folder.</div>
                            </div>

                            <div class="col-md-6 col-12 mb-3">
                                <label class="gd-form-label" for="gdRootFolderId">Existing Root Folder ID <span class="text-muted font-weight-normal">(Optional)</span></label>
                                <input type="text"
                                       id="gdRootFolderId"
                                       name="root_folder_id"
                                       class="gd-input"
                                       value="<?php echo html_escape($st['root_folder_id'] ?? ''); ?>"
                                       placeholder="Leave blank to auto-create">
                                <div class="gd-help">Paste a specific Drive folder ID only if you created one manually.</div>
                            </div>
                        </div>

                        <div class="mb-3 p-3" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                            <label class="d-flex align-items-center mb-0" style="gap:10px;cursor:pointer;font-weight:700;font-size:13.5px;color:#0f172a;">
                                <input type="checkbox" id="gdUseSharedDrive" name="use_shared_drive" value="1" <?php echo !empty($st['use_shared_drive']) ? 'checked' : ''; ?>>
                                <span>Use Google Workspace Shared Drive (<code>supportsAllDrives=true</code>)</span>
                            </label>
                            <div id="gdSharedDriveWrap" class="mt-3" style="<?php echo !empty($st['use_shared_drive']) ? '' : 'display:none;'; ?>">
                                <label class="gd-form-label" for="gdSharedDriveId">Workspace Shared Drive ID</label>
                                <input type="text"
                                       id="gdSharedDriveId"
                                       name="shared_drive_id"
                                       class="gd-input"
                                       value="<?php echo html_escape($st['shared_drive_id'] ?? ''); ?>"
                                       placeholder="e.g. 0A1B2C3D4E5F6G7H8I9J">
                                <div class="gd-help">Leave unchecked if using a regular Gmail / Google One (15 GB / 100 GB / 2 TB) account.</div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <h6 style="font-weight:800;color:#0f172a;margin-bottom:12px;">3. Student Playback Security Policy</h6>

                        <div class="form-group mb-3">
                            <label class="gd-form-label" for="gdPlaybackSurface">Allowed Playback Devices for Private Drive Lectures</label>
                            <select id="gdPlaybackSurface" name="playback_surface" class="gd-input">
                                <option value="apps_only" <?php echo (($st['playback_surface'] ?? 'apps_only') === 'apps_only') ? 'selected' : ''; ?>>
                                    Android App + Windows/Mac Desktop App Only (Recommended — High Piracy Protection)
                                </option>
                                <option value="allow_browser" <?php echo (($st['playback_surface'] ?? '') === 'allow_browser') ? 'selected' : ''; ?>>
                                    Android App + Desktop App + Web Browser (Convenient, Lower Browser Protection)
                                </option>
                            </select>
                            <div class="gd-help">
                                In all modes, <strong>students never see a Google Drive link, File ID, or Google OAuth token</strong>. Playback uses short-lived single-lecture grants enforced by your Batch &amp; Student View Limit Policies.
                            </div>
                        </div>

                        <!-- Optional Advanced Manual Refresh Token -->
                        <details class="mb-4" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;">
                            <summary style="cursor:pointer;font-weight:700;font-size:13px;color:#334155;">
                                Advanced: Paste Manual OAuth Refresh Token (Optional Fallback)
                            </summary>
                            <div class="mt-3">
                                <label class="gd-form-label" for="gdManualRefresh">OAuth 2.0 Refresh Token</label>
                                <input type="password"
                                       id="gdManualRefresh"
                                       name="manual_refresh_token"
                                       class="gd-input"
                                       value=""
                                       placeholder="<?php echo !empty($st['has_refresh_token']) ? '•••••••••••••••• (Refresh token already active — leave blank)' : 'Optional: 1//0g... token from Google OAuth Playground'; ?>">
                                <div class="gd-help">Normally leave this blank and use the <strong>Connect Google Drive</strong> button above after saving your Client ID &amp; Secret.</div>
                            </div>
                        </details>

                        <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap:12px;">
                            <button type="submit" id="gdSaveBtn" class="gd-btn gd-btn-primary">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                                Save Drive Settings
                            </button>

                            <?php if ($isConfigured): ?>
                                <button type="button" id="gdPurgeBtn" class="gd-btn gd-btn-sm gd-btn-danger">
                                    Delete Saved Credentials
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- RIGHT COLUMN: COMPLETE SETUP INSTRUCTIONS & ARCHITECTURE NOTES -->
            <div class="col-xl-5 col-lg-5 col-12 mb-4">
                <div class="gd-card h-100">
                    <h5 style="font-weight:800;color:#0f172a;margin-bottom:6px;">Step-by-Step Setup Guide</h5>
                    <p class="text-muted small mb-3">Follow these 4 steps once per institute (~3 minutes) to connect a Google One (15 GB / 100 GB / 2 TB) or Google Workspace Drive.</p>

                    <ol class="gd-step-list">
                        <li class="gd-step-item">
                            <span class="gd-step-num">1</span>
                            <div class="gd-step-body">
                                <h6 class="gd-step-title">Enable Google Drive API</h6>
                                <p class="gd-step-desc">
                                    Open <a href="https://console.cloud.google.com/apis/library/drive.googleapis.com" target="_blank" rel="noopener noreferrer"><strong>Google Cloud Console &rarr; Drive API</strong></a>, create or select a project for this institute, and click <strong>Enable</strong>.
                                </p>
                            </div>
                        </li>

                        <li class="gd-step-item">
                            <span class="gd-step-num">2</span>
                            <div class="gd-step-body">
                                <h6 class="gd-step-title">Configure OAuth Consent Screen</h6>
                                <p class="gd-step-desc">
                                    Go to <strong>APIs &amp; Services &rarr; OAuth consent screen</strong>:
                                    <br>&bull; Choose <strong>External</strong> (for Gmail / Google One) or <strong>Internal</strong> (for Workspace).
                                    <br>&bull; Add scopes: <code>https://www.googleapis.com/auth/drive.readonly</code> and <code>https://www.googleapis.com/auth/drive.file</code> (allows streaming private videos you upload manually in Google Drive and pasting their link in LMS, plus direct LMS uploads, without allowing edits/deletes to your personal Drive files).
                                    <br>&bull; Under <strong>Audience / Test users</strong>, add the institute's Google email (or click <strong>Publish App</strong> so refresh tokens never expire after 7 days).
                                </p>
                            </div>
                        </li>

                        <li class="gd-step-item">
                            <span class="gd-step-num">3</span>
                            <div class="gd-step-body">
                                <h6 class="gd-step-title">Create Web OAuth Client ID &amp; Secret</h6>
                                <p class="gd-step-desc">
                                    Go to <strong>APIs &amp; Services &rarr; Credentials &rarr; Create Credentials &rarr; OAuth client ID</strong>:
                                    <br>&bull; Application type: <strong>Web application</strong>.
                                    <br>&bull; Paste the exact <strong>Authorized JavaScript Origin</strong> and <strong>Authorized Redirect URI</strong> from the copy boxes on the left.
                                    <br>&bull; Copy the generated <strong>Client ID</strong> and <strong>Client Secret</strong>.
                                </p>
                            </div>
                        </li>

                        <li class="gd-step-item">
                            <span class="gd-step-num">4</span>
                            <div class="gd-step-body">
                                <h6 class="gd-step-title">Save, Connect &amp; Verify</h6>
                                <p class="gd-step-desc">
                                    Paste your Client ID &amp; Secret on the left and click <strong>Save Drive Settings</strong>. Then click <strong>Connect Google Drive</strong> at the top, approve access, and click <strong>Test &amp; Verify Folder</strong> to confirm your storage quota and root folder.
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>


            </div>
</section>

<script>
window.addEventListener('load', function () {
    if (!window.jQuery) return;
    (function ($) {
        var urls = {
            save:       <?php echo json_encode(base_url('admin/google-drive-settings/save')); ?>,
            test:       <?php echo json_encode(base_url('admin/google-drive-settings/test')); ?>,
            disconnect: <?php echo json_encode(base_url('admin/google-drive-settings/disconnect')); ?>,
            connect:    <?php echo json_encode(base_url('admin/google-drive-settings/connect')); ?>
        };

        function notify(msg, ok) {
            if (window.toastr) {
                ok ? toastr.success(msg) : toastr.error(msg);
            } else {
                alert(msg);
            }
        }

        function esc(str) {
            return $('<div>').text(str == null ? '' : String(str)).html();
        }

        function fmtBytes(bytes) {
            if (bytes === null || bytes === undefined || bytes === '' || isNaN(Number(bytes))) {
                return 'Unlimited / Workspace';
            }
            var b = Number(bytes);
            var units = ['B', 'KB', 'MB', 'GB', 'TB'];
            var i = 0;
            while (b >= 1024 && i < units.length - 1) {
                b /= 1024;
                i++;
            }
            return b.toFixed(i >= 3 ? 2 : 0) + ' ' + units[i];
        }

        function refreshStatusUI(st) {
            if (!st) return;
            var $badge = $('#gdStatusBadge');
            var $connectBtn = $('#gdConnectBtn');
            var $testBtn = $('#gdTestBtn');
            var $discBtn = $('#gdDisconnectBtn');

            $badge.removeClass('gd-badge-connected gd-badge-pending gd-badge-disconnected');
            if (st.connected) {
                $badge.addClass('gd-badge-connected').html('Connected &amp; Ready');
                $('#gdConnectBtnText').text('Reconnect Google Account');
                $connectBtn.css({ 'pointer-events': 'auto', 'opacity': '1' }).removeAttr('title');
                $testBtn.prop('disabled', false);
                $discBtn.show();
            } else if (st.configured) {
                $badge.addClass('gd-badge-pending').html('Credentials Saved &mdash; Click "Connect Google Drive"');
                $('#gdConnectBtnText').text('Connect Google Drive');
                $connectBtn.css({ 'pointer-events': 'auto', 'opacity': '1' }).removeAttr('title');
                $testBtn.prop('disabled', true);
                $discBtn.hide();
            } else {
                $badge.addClass('gd-badge-disconnected').html('Not Configured');
                $('#gdConnectBtnText').text('Connect Google Drive');
                $connectBtn.css({ 'pointer-events': 'none', 'opacity': '0.55' });
                $testBtn.prop('disabled', true);
                $discBtn.hide();
            }

            if (st.connected_email) {
                var acctHtml = esc(st.connected_email);
                if (st.connected_name) {
                    acctHtml += '<div class="text-muted small font-weight-normal">' + esc(st.connected_name) + '</div>';
                }
                $('#gdStatAccount').html(acctHtml);
            } else {
                $('#gdStatAccount').html('<span class="text-muted font-weight-normal">Not linked yet</span>');
            }

            var limit = Number(st.quota_limit_bytes || 0);
            var usage = Number(st.quota_usage_bytes || 0);
            if (limit > 0) {
                var pct = Math.min(100, Math.round((usage / limit) * 1000) / 10);
                $('#gdStatQuota').html(
                    esc(fmtBytes(usage) + ' / ' + fmtBytes(limit) + ' (' + pct + '%)') +
                    '<div class="gd-quota-track"><div class="gd-quota-fill" style="width:' + pct + '%;"></div></div>'
                );
            } else if (st.connected && st.quota_usage_bytes !== null) {
                $('#gdStatQuota').text(fmtBytes(usage) + ' used (Workspace)');
            } else {
                $('#gdStatQuota').html('<span class="text-muted font-weight-normal">Verify connection to view</span>');
            }

            var folderHtml = esc(st.root_folder_name || 'LMS_Master_Videos');
            if (st.root_folder_id) {
                folderHtml += '<div class="text-muted small font-weight-normal">ID: <code>' + esc(st.root_folder_id) + '</code></div>';
                $('#gdRootFolderId').val(st.root_folder_id);
            } else {
                folderHtml += '<div class="text-muted small font-weight-normal">Auto-created on first verify/upload</div>';
            }
            $('#gdStatFolder').html(folderHtml);

            var timeNote = st.last_verified_at
                ? 'Verified: ' + esc(st.last_verified_at)
                : (st.updated_at ? 'Saved: ' + esc(st.updated_at) : 'No credentials saved');
            $('#gdStatVerified').html('<span style="color:#16a34a;">Outside Web Root (0600)</span><div class="text-muted small font-weight-normal">' + timeNote + '</div>');

            if (st.has_client_secret) {
                $('#gdClientSecret').val('').attr('placeholder', '•••••••••••••••••••••••• (Saved securely — leave blank to keep current)');
            }
            if (st.has_refresh_token) {
                $('#gdManualRefresh').val('').attr('placeholder', '•••••••••••••••• (Refresh token already active — leave blank)');
            }
        }

        // Toggle Workspace Shared Drive input
        $('#gdUseSharedDrive').on('change', function () {
            if ($(this).is(':checked')) {
                $('#gdSharedDriveWrap').slideDown(180);
            } else {
                $('#gdSharedDriveWrap').slideUp(180);
            }
        });

        // Copy URI buttons
        $(document).on('click', '.gd-copy-trigger', function () {
            var targetId = $(this).data('copy-target');
            var text = $.trim($('#' + targetId).text());
            var $btn = $(this);
            var orig = $btn.text();
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(function () {
                    $btn.text('Copied!');
                    setTimeout(function () { $btn.text(orig); }, 1600);
                });
            } else {
                var $tmp = $('<textarea>').val(text).appendTo('body').select();
                document.execCommand('copy');
                $tmp.remove();
                $btn.text('Copied!');
                setTimeout(function () { $btn.text(orig); }, 1600);
            }
        });

        // Save Settings AJAX
        $('#gdSettingsForm').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#gdSaveBtn');
            var origHtml = $btn.html();
            $btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: urls.save,
                type: 'POST',
                dataType: 'json',
                data: $(this).serialize()
            }).done(function (res) {
                if (res && res.success) {
                    notify(res.message || 'Settings saved.', true);
                    refreshStatusUI(res.status);
                } else {
                    notify((res && res.message) || 'Could not save settings.', false);
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save Google Drive settings.';
                notify(msg, false);
            }).always(function () {
                $btn.prop('disabled', false).html(origHtml);
            });
        });

        // Test & Verify Folder AJAX
        $('#gdTestBtn').on('click', function () {
            var $btn = $(this);
            var origHtml = $btn.html();
            $btn.prop('disabled', true).text('Verifying Drive...');

            $.ajax({
                url: urls.test,
                type: 'POST',
                dataType: 'json',
                data: {}
            }).done(function (res) {
                if (res && res.success) {
                    notify(res.message || 'Google Drive verified.', true);
                    refreshStatusUI(res.status);
                } else {
                    notify((res && res.message) || 'Verification failed.', false);
                }
            }).fail(function (xhr) {
                var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Google Drive verification failed.';
                notify(msg, false);
            }).always(function () {
                $btn.prop('disabled', false).html(origHtml);
            });
        });

        // Disconnect Account AJAX
        $('#gdDisconnectBtn').on('click', function () {
            if (!window.confirm('Disconnect the linked Google Drive account? Existing Drive files will not be deleted, and your Client ID & Secret will be kept.')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: urls.disconnect,
                type: 'POST',
                dataType: 'json',
                data: { purge_credentials: 0 }
            }).done(function (res) {
                notify((res && res.message) || 'Disconnected.', !!(res && res.success));
                if (res && res.status) refreshStatusUI(res.status);
            }).fail(function (xhr) {
                notify((xhr.responseJSON && xhr.responseJSON.message) || 'Could not disconnect.', false);
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        // Delete Saved Credentials completely
        $(document).on('click', '#gdPurgeBtn', function () {
            if (!window.confirm('Permanently delete saved Google OAuth Client ID, Client Secret, and Refresh Token for this institute?')) {
                return;
            }
            var $btn = $(this);
            $btn.prop('disabled', true);

            $.ajax({
                url: urls.disconnect,
                type: 'POST',
                dataType: 'json',
                data: { purge_credentials: 1 }
            }).done(function (res) {
                notify((res && res.message) || 'Credentials deleted.', !!(res && res.success));
                window.location.reload();
            }).fail(function (xhr) {
                notify((xhr.responseJSON && xhr.responseJSON.message) || 'Could not remove credentials.', false);
                $btn.prop('disabled', false);
            });
        });

        // ─── Cloudflare R2 Settings AJAX ───
        $('#r2SettingsForm').on('submit', function (e) {
            e.preventDefault();
            var $btn = $('#r2SaveBtn');
            $btn.prop('disabled', true).text('Saving...');
            $.post('<?php echo base_url("admin/r2-settings/save"); ?>', $(this).serialize(), function (res) {
                if (res && res.success) {
                    notify(res.message || 'R2 settings saved.', true);
                    $('#r2StatusBadge').removeClass('gd-badge-disconnected').addClass('gd-badge-connected').text('Connected & Ready');
                    $('#r2TestBtn').prop('disabled', false);
                    $('#r2DisconnectBtn').show();
                    $('#r2SecretAccessKey').val('').attr('placeholder', '••••••••••••••••••••••••');
                } else {
                    notify((res && res.message) || 'Could not save R2 settings.', false);
                }
            }, 'json').fail(function (xhr) {
                notify((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save R2 settings.', false);
            }).always(function () {
                $btn.prop('disabled', false).text('Save R2 Settings');
            });
        });

        $('#r2TestBtn').on('click', function () {
            var $btn = $(this);
            $btn.prop('disabled', true).text('Testing & Configuring CORS...');
            $.post('<?php echo base_url("admin/r2-settings/test"); ?>', {}, function (res) {
                notify((res && res.message) || 'R2 verified & CORS configured!', !!(res && res.success));
            }, 'json').fail(function (xhr) {
                notify((xhr.responseJSON && xhr.responseJSON.message) || 'R2 verification failed.', false);
            }).always(function () {
                $btn.prop('disabled', false).text('Test & Auto-Configure CORS');
            });
        });

        $('#r2DisconnectBtn').on('click', function () {
            if (!window.confirm('Remove saved Cloudflare R2 credentials? Existing bucket files are not deleted.')) return;
            var $btn = $(this);
            $btn.prop('disabled', true);
            $.post('<?php echo base_url("admin/r2-settings/disconnect"); ?>', {}, function (res) {
                notify((res && res.message) || 'R2 disconnected.', !!(res && res.success));
                $('#r2StatusBadge').removeClass('gd-badge-connected').addClass('gd-badge-disconnected').text('Not Configured');
                $('#r2TestBtn').prop('disabled', true);
                $('#r2DisconnectBtn').hide();
            }, 'json').always(function () {
                $btn.prop('disabled', false);
            });
        });


    })(window.jQuery);
});
</script>
