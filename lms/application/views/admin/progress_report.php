<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.pr-hero{background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 60%,#0ea5e9 100%);border-radius:14px;padding:24px 28px;color:#fff;margin-bottom:22px;}
.pr-hero h3{margin:0 0 4px;font-size:1.2rem;font-weight:800;color:#ffffff !important;}
.pr-hero p{margin:0;opacity:.85;font-size:.88rem;color:#e2e8f0;}
.pr-filter{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:18px;}
.pr-table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,.07);}
.pr-table thead tr{background:#f1f5f9;}
.pr-table th{padding:10px 14px;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;text-align:left;border-bottom:1px solid #e2e8f0;}
.pr-table td{padding:11px 14px;font-size:.85rem;color:#334155;border-bottom:1px solid #f0f4f8;vertical-align:middle;}
.pr-table tr:last-child td{border-bottom:none;}
.pr-table tr:hover td{background:#f8fafc;}
.prog-bar{height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden;min-width:80px;}
.prog-bar-fill{height:100%;border-radius:999px;transition:width .4s;}
.rank-num{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:#e0e7ff;color:#3730a3;font-size:.75rem;font-weight:800;}
.badge-cert{display:inline-block;padding:2px 9px;border-radius:20px;font-size:.7rem;font-weight:700;}
.badge-cert.yes{background:#dcfce7;color:#166534;}
.badge-cert.no{background:#f1f5f9;color:#94a3b8;}
.no-batch{text-align:center;padding:50px 20px;color:#94a3b8;}
.no-batch i{font-size:2.5rem;display:block;margin-bottom:12px;}
.progress-badge{font-size:.72rem;font-weight:700;margin-left:4px;}
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder">
<div class="edu_admin_informationdiv sectionHolder">

<div class="pr-hero">
    <h3><i class="fa fa-chart-bar mr-2"></i>Student Progress Report</h3>
    <p>Video watch %, mock test completion, live attendance and overall course progress — all in one place.</p>
</div>

<!-- Batch selector -->
<div class="pr-filter">
    <label style="font-weight:700;color:#475569;font-size:.88rem;margin:0;">Select Batch:</label>
    <select id="batchSelector" class="form-control" style="max-width:280px;"
            onchange="window.location.href='<?= base_url('admin/progress-report/') ?>'+this.value">
        <option value="0">-- Choose a batch --</option>
        <?php foreach($batches as $b): ?>
        <option value="<?= (int)$b['id'] ?>" <?= $selected_batch_id==(int)$b['id']?'selected':''; ?>>
            <?= html_escape($b['batch_name']) ?>
        </option>
        <?php endforeach; ?>
    </select>
    <?php if($selected_batch_id > 0): ?>
    <a href="<?= base_url('admin/progress-report/'.$selected_batch_id) ?>" class="btn btn-sm btn-outline-primary">
        <i class="fa fa-sync mr-1"></i>Refresh
    </a>
    <?php endif; ?>
</div>

<?php if($selected_batch_id <= 0): ?>
<div class="no-batch">
    <i class="fa fa-users"></i>
    <p>Choose a batch above to view student progress.</p>
</div>

<?php elseif(empty($students)): ?>
<div class="no-batch">
    <i class="fa fa-user-times"></i>
    <p>No students found in this batch, or course progress tracking is not enabled for it.</p>
    <p style="font-size:.8rem;">To enable tracking: <a href="<?= base_url('admin/add-batch/'.$selected_batch_id) ?>">Edit Batch → Course Progress & Attendance</a></p>
</div>

<?php else: ?>
<p class="text-muted mb-3" style="font-size:.83rem;">
    <i class="fa fa-info-circle mr-1"></i>
    <?= count($students) ?> student<?= count($students)!=1?'s':''; ?> in
    <strong><?= html_escape($batch_row['batch_name'] ?? '') ?></strong>.
    Progress updates automatically when students watch videos, attend live classes, or submit mock tests.
    Rows without values haven't had any tracked activity yet.
</p>

<div class="table-responsive">
<table class="pr-table">
    <thead>
        <tr>
            <th style="width:36px;">#</th>
            <th>Student</th>
            <th>Video %</th>
            <th>Mock %</th>
            <th>Live %</th>
            <th>Login Days</th>
            <th>Overall</th>
            <th>Certificate</th>
            <th>Last Update</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach($students as $i => $s):
        $vp  = (float)$s['video_pct'];
        $mp  = (float)$s['mock_pct'];
        $lp  = (float)$s['live_pct'];
        $op  = (float)$s['overall_pct'];
        $ld  = (int)max($s['live_login_days'] ?? 0, $s['login_days'] ?? 0);
        $vbar_col = $vp >= 80 ? '#22c55e' : ($vp >= 40 ? '#f59e0b' : '#ef4444');
        $mbar_col = $mp >= 80 ? '#22c55e' : ($mp >= 40 ? '#f59e0b' : '#ef4444');
        $obar_col = $op >= 80 ? '#22c55e' : ($op >= 40 ? '#f59e0b' : '#3b82f6');
        $cert = (int)$s['certificate_ready'];
        $updated = !empty($s['progress_updated']) ? date('d M Y, h:i A', strtotime($s['progress_updated'])) : '—';
    ?>
    <tr>
        <td><span class="rank-num"><?= $i+1 ?></span></td>
        <td>
            <div style="font-weight:700;color:#0f172a;"><?= html_escape($s['name']) ?></div>
            <div style="font-size:.75rem;color:#94a3b8;"><?= html_escape($s['email'] ?? '') ?></div>
        </td>
        <td>
            <div class="prog-bar"><div class="prog-bar-fill" style="width:<?= $vp ?>%;background:<?= $vbar_col ?>;"></div></div>
            <small style="font-weight:700;color:<?= $vbar_col ?>;"><?= number_format($vp,1) ?>%</small>
        </td>
        <td>
            <div class="prog-bar"><div class="prog-bar-fill" style="width:<?= $mp ?>%;background:<?= $mbar_col ?>;"></div></div>
            <small style="font-weight:700;color:<?= $mbar_col ?>;"><?= number_format($mp,1) ?>%</small>
        </td>
        <td>
            <small style="color:#64748b;"><?= number_format($lp,1) ?>%</small>
        </td>
        <td>
            <span style="display:inline-flex;align-items:center;gap:5px;">
                <i class="fa fa-calendar-check-o" style="color:<?= $ld>0?'#0ea5e9':'#cbd5e1' ?>;font-size:.9rem;"></i>
                <strong style="color:<?= $ld>0?'#0f172a':'#94a3b8' ?>;"><?= $ld ?></strong>
                <small style="color:#94a3b8;">day<?= $ld!=1?'s':'' ?></small>
            </span>
        </td>
        <td>
            <div class="prog-bar" style="min-width:100px;">
                <div class="prog-bar-fill" style="width:<?= $op ?>%;background:<?= $obar_col ?>;"></div>
            </div>
            <small style="font-weight:800;color:<?= $obar_col ?>;"><?= number_format($op,1) ?>%</small>
        </td>
        <td>
            <span class="badge-cert <?= $cert?'yes':'no' ?>">
                <?= $cert ? '✓ Ready' : 'Not yet' ?>
            </span>
        </td>
        <td style="font-size:.75rem;color:#94a3b8;"><?= $updated ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>

<div class="mt-3" style="font-size:.78rem;color:#94a3b8;">
    <strong>Overall %</strong> = weighted average of Video % and Mock %.
    The weight is configured in <a href="<?= base_url('admin/add-batch/'.$selected_batch_id) ?>">Batch Settings → Course Progress</a>.
    <strong>Login Days</strong> = total unique days the student opened the app or web portal for this batch.
    Students with no activity will show 0% until they watch a video or submit a test.
</div>

<?php endif; ?>
</div>
</div>
</section>
