<?php
    $currentSetting = isset($settings['app_device_setting']) ? $settings['app_device_setting'] : 'single_device';
    $currentSetting = in_array($currentSetting, ['single_device','dual_device','multi_login']) ? $currentSetting : 'single_device';
?>
<style>
.dl-policy-card { border-radius: 12px; border: 2px solid #e2e8f0; padding: 22px 24px; cursor: pointer; transition: all 0.2s; position: relative; background: #fff; height: 100%; }
.dl-policy-card:hover { border-color: #4a6cf7; box-shadow: 0 4px 16px rgba(74,108,247,0.12); }
.dl-policy-card.active { border-color: #4a6cf7; background: #f0f4ff; }
.dl-policy-card.active .dl-check { display: flex !important; }
.dl-check { display: none; position: absolute; top: 12px; right: 14px; background: #4a6cf7; color: #fff; border-radius: 50%; width: 22px; height: 22px; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; }
.dl-policy-card .policy-icon { font-size: 30px; margin-bottom: 10px; }
.dl-policy-card h6 { font-weight: 700; font-size: 15px; margin-bottom: 6px; color: #1e293b; }
.dl-policy-card p { font-size: 13px; color: #64748b; margin: 0; line-height: 1.5; }
.dl-example-row { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
.dl-example-tag { background: #f1f5f9; border-radius: 20px; padding: 3px 10px; font-size: 11px; color: #475569; }
</style>

<section class="edu_admin_content">
    <div class="edu_admin_right sectionHolder">

        <div class="edu_btn_wrapper sectionHolder padderBottom20">
            <div class="row align-items-center">
                <div class="col-lg-8 col-md-8 col-12">
                    <h4 style="margin:0;font-weight:700;color:#1e293b;"><i class="fa fa-lock" style="color:#4a6cf7;margin-right:8px;"></i> Device Lock Policy</h4>
                    <p style="color:#64748b;font-size:13px;margin-top:4px;margin-bottom:0;">Controls how many active sessions (app + web combined) each student can have.</p>
                </div>
                <div class="col-lg-4 col-md-4 col-12 text-right">
                    <a href="<?php echo base_url('admin/device-manage'); ?>" class="btn btn-outline-primary btn-sm">
                        <i class="fa fa-list"></i> Manage Devices
                    </a>
                </div>
            </div>
        </div>

        <div class="sectionHolder" style="background:#fff;border-radius:10px;padding:28px;">

            <h6 style="font-weight:600;color:#475569;font-size:12px;text-transform:uppercase;letter-spacing:0.5px;margin-bottom:18px;">
                <i class="fa fa-globe" style="margin-right:6px;"></i> Global Policy &mdash; applies to all students (app + web combined)
            </h6>

            <div class="row" id="policyCards">
                <div class="col-lg-4 col-md-12 col-12 mb-3">
                    <div class="dl-policy-card <?php echo $currentSetting === 'single_device' ? 'active' : ''; ?>" data-value="single_device" onclick="selectPolicy(this)">
                        <div class="dl-check"><i class="fa fa-check"></i></div>
                        <div class="policy-icon">&#128274;</div>
                        <h6>Single Device</h6>
                        <p>Only <strong>1 active session</strong> at a time across app + web. If a student is already logged in on their phone, they cannot login on web — and vice versa.</p>
                        <div class="dl-example-row">
                            <span class="dl-example-tag">Phone <strong>OR</strong> Web</span>
                            <span class="dl-example-tag">Not both</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12 col-12 mb-3">
                    <div class="dl-policy-card <?php echo $currentSetting === 'dual_device' ? 'active' : ''; ?>" data-value="dual_device" onclick="selectPolicy(this)">
                        <div class="dl-check"><i class="fa fa-check"></i></div>
                        <div class="policy-icon">&#128273;</div>
                        <h6>Dual Device</h6>
                        <p>Up to <strong>2 active sessions</strong> total (any combination). A student can use one phone and one browser simultaneously.</p>
                        <div class="dl-example-row">
                            <span class="dl-example-tag">1 Phone + 1 Web</span>
                            <span class="dl-example-tag">Max 2 total</span>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12 col-12 mb-3">
                    <div class="dl-policy-card <?php echo $currentSetting === 'multi_login' ? 'active' : ''; ?>" data-value="multi_login" onclick="selectPolicy(this)">
                        <div class="dl-check"><i class="fa fa-check"></i></div>
                        <div class="policy-icon">&#128275;</div>
                        <h6>Multi Device</h6>
                        <p><strong>Unlimited sessions</strong> allowed. Students can login from any number of devices and browsers simultaneously.</p>
                        <div class="dl-example-row">
                            <span class="dl-example-tag">Unlimited</span>
                            <span class="dl-example-tag">No restriction</span>
                        </div>
                    </div>
                </div>
            </div>

            <div style="margin-top:8px;">
                <button class="btn btn-primary" id="savePolicyBtn" onclick="savePolicy()">
                    <i class="fa fa-save"></i> Save Policy
                </button>
                <span id="policyStatus" style="margin-left:14px;font-size:13px;color:#64748b;"></span>
            </div>

            <div style="background:#f0f9ff;border-left:4px solid #0ea5e9;border-radius:6px;padding:14px 18px;margin-top:22px;">
                <p style="margin:0;font-size:13px;color:#0369a1;">
                    <strong><i class="fa fa-info-circle"></i> Per-Student Override:</strong>
                    You can override this global policy for individual students on the
                    <a href="<?php echo base_url('admin/device-manage'); ?>">Device Manage</a> page.
                </p>
            </div>

        </div>

    </div>
</section>

<script>
var selectedPolicy = '<?php echo $currentSetting; ?>';

function selectPolicy(el) {
    document.querySelectorAll('.dl-policy-card').forEach(function(c){ c.classList.remove('active'); });
    el.classList.add('active');
    selectedPolicy = el.getAttribute('data-value');
    document.getElementById('policyStatus').textContent = '';
}

function savePolicy() {
    var btn = document.getElementById('savePolicyBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

    $.ajax({
        method: 'POST',
        url: base_url + 'ajaxcall/save_device_settings',
        data: { setting: selectedPolicy },
        success: function(resp) {
            var parsed = JSON.parse(resp);
            if (parsed.status === '1') {
                toastr.success('Device policy updated successfully');
                document.getElementById('policyStatus').innerHTML = '<i class="fa fa-check-circle" style="color:#10b981;"></i> Saved';
            } else {
                toastr.error(parsed.msg || 'Failed to update policy');
            }
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save Policy';
        },
        error: function() {
            toastr.error(ltr_something_msg);
            btn.disabled = false;
            btn.innerHTML = '<i class="fa fa-save"></i> Save Policy';
        }
    });
}
</script>
