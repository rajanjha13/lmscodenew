<?php
$lastrecord = current($this->db_model->select_data('access','users',array('id' => $this->session->userdata('uid')),1,array('id','desc')));
if(isset($lastrecord['access'])) $access = json_decode($lastrecord['access']);
$role = $this->session->userdata('role');

// Currency symbol from settings
$currSin = isset($currSin) ? $currSin : array();
$currency = '₹';
foreach($currSin as $cs){ if($cs['key_text']=='currency_symbol'){ $currency = $cs['velue_text']; break; } }
$currency_html = html_escape((string) $currency);
// The setting is used in both HTML and chart JavaScript; encode for each context.
$currency_js = json_encode((string) $currency, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

// Helpers
function fmt_num($n){ return number_format((float)$n, 0, '.', ','); }
function fmt_money($n, $dec=2){ return number_format((float)$n, $dec, '.', ','); }
?>
<section class="edu_admin_content">
<style>
/* ─── Dashboard CSS ─── */
:root {
    --db-primary:    var(--Primary-Color, #1e3a5f);
    --db-success:    #10b981;
    --db-info:       #3b82f6;
    --db-warning:    #f59e0b;
    --db-danger:     #ef4444;
    --db-purple:     #8b5cf6;
    --db-teal:       #14b8a6;
    --db-orange:     #f97316;
    --db-card-bg:    #ffffff;
    --db-page-bg:    #f1f5fb;
    --db-border:     #e2e8f0;
    --db-text-main:  #0f172a;
    --db-text-muted: #64748b;
    --db-radius:     16px;
    --db-shadow:     0 2px 12px rgba(15,23,42,.07);
    --db-shadow-lg:  0 12px 40px rgba(15,23,42,.12);
}

/* Filter Bar */
.db-filter-bar {
    background: linear-gradient(135deg, var(--db-primary) 0%, color-mix(in srgb, var(--db-primary) 70%, #2563eb) 100%);
    border-radius: var(--db-radius);
    padding: 20px 24px;
    margin-bottom: 28px;
    box-shadow: var(--db-shadow-lg);
}
.db-filter-top { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:14px; }
.db-filter-title { color:#fff; font-size:15px; font-weight:700; display:flex; align-items:center; gap:8px; }
.db-preset-pills { display:flex; gap:6px; flex-wrap:wrap; }
.db-preset { padding:5px 14px; border-radius:20px; border:1.5px solid rgba(255,255,255,.25) !important; background:rgba(0,0,0,.25) !important; color:#ffffff !important; font-size:12px; font-weight:600; cursor:pointer; transition:all .2s; white-space:nowrap; }
.db-preset:hover, .db-preset.active { background:rgba(255,255,255,.2) !important; border-color:#ffffff !important; color:#ffffff !important; }
.db-filter-inputs { display:flex; gap:12px; flex-wrap:wrap; align-items:flex-end; }
.db-filter-group { display:flex; flex-direction:column; gap:4px; }
.db-filter-group label { font-size:11px; font-weight:700; color:rgba(255,255,255,.8); text-transform:uppercase; letter-spacing:.06em; }
.db-filter-group input[type=date] { padding:9px 12px; border:1.5px solid #cbd5e1 !important; border-radius:10px; background:#ffffff !important; color:#0f172a !important; font-size:13px; font-weight:600; min-width:148px; }
.db-filter-group input[type=date]:focus { outline:none; border-color:var(--db-primary); box-shadow:0 0 0 3px rgba(30,58,95,0.1); }
.db-filter-group input[type=date]::-webkit-calendar-picker-indicator { filter:none; }
.db-filter-actions { display:flex; gap:8px; }
.db-btn-apply { padding:9px 20px; background:rgba(255,255,255,.22); border:1.5px solid rgba(255,255,255,.45); border-radius:10px; color:#fff; font-size:13px; font-weight:700; cursor:pointer; transition:all .2s; }
.db-btn-apply:hover { background:rgba(255,255,255,.32); }
.db-btn-reset { padding:9px 16px; background:transparent; border:1.5px solid rgba(255,255,255,.6) !important; border-radius:10px; color:#ffffff !important; font-size:13px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; transition:all .2s; }
.db-btn-reset:hover { border-color:#ffffff !important; color:#ffffff !important; background:rgba(255,255,255,.1) !important; }
.db-date-badge { background:rgba(0,0,0,.4) !important; border:1px solid rgba(255,255,255,.2) !important; border-radius:20px; padding:6px 14px; color:#ffffff !important; font-size:12px; font-weight:600; white-space:nowrap; }


/* Hero Banner */
.db-hero { background:linear-gradient(135deg, var(--db-primary) 0%, color-mix(in srgb, var(--db-primary) 60%, #1d4ed8) 100%); border-radius:var(--db-radius); padding:36px 32px; color:#fff; margin-bottom:28px; position:relative; overflow:hidden; }
.db-hero::before { content:''; position:absolute; right:-60px; top:-60px; width:260px; height:260px; border-radius:50%; background:rgba(255,255,255,.06); }
.db-hero::after { content:''; position:absolute; right:80px; bottom:-80px; width:180px; height:180px; border-radius:50%; background:rgba(255,255,255,.04); }
.db-hero h2 { font-size:28px; font-weight:800; letter-spacing:-0.4px; margin:0 0 8px; position:relative; z-index:1; color:#ffffff !important; }
.db-hero p { font-size:14px; color:rgba(255,255,255,.9) !important; margin:0; position:relative; z-index:1; }
.db-hero-pills { display:flex; gap:12px; flex-wrap:wrap; position:relative; z-index:1; }
.db-hero-pill { background:rgba(255,255,255,.14); border:1px solid rgba(255,255,255,.25); border-radius:12px; padding:14px 18px; text-align:center; min-width:120px; backdrop-filter:blur(8px); transition:all .25s; }
.db-hero-pill:hover { background:rgba(255,255,255,.22); transform:translateY(-2px); }
.db-hero-pill strong { display:block; font-size:22px; font-weight:800; color:#ffffff !important; }
.db-hero-pill span { font-size:11px; text-transform:uppercase; letter-spacing:.05em; color:rgba(255,255,255,.8); font-weight:600; }

/* Section title */
.db-section-title { font-size:15px; font-weight:800; color:var(--db-text-muted); text-transform:uppercase; letter-spacing:.07em; margin:32px 0 16px; display:flex; align-items:center; gap:10px; }
.db-section-title::after { content:''; flex:1; height:1px; background:var(--db-border); }

/* KPI cards */
.db-kpi { background:var(--db-card-bg); border-radius:var(--db-radius); border:1px solid var(--db-border); box-shadow:var(--db-shadow); padding:20px; display:flex; align-items:center; gap:16px; transition:all .25s; margin-bottom:20px; position:relative; overflow:hidden; }
.db-kpi::before { content:''; position:absolute; left:0; top:0; width:4px; height:100%; background:var(--kpi-color, var(--db-primary)); transition:width .25s; }
.db-kpi:hover { transform:translateY(-4px); box-shadow:var(--db-shadow-lg); }
.db-kpi:hover::before { width:6px; }
.db-kpi-icon { width:52px; height:52px; border-radius:14px; display:flex; align-items:center; justify-content:center; flex-shrink:0; background:rgba(0,0,0,.05); font-size:20px; }
.db-kpi-body { flex:1; min-width:0; }
.db-kpi-label { font-size:11px; font-weight:700; color:var(--db-text-muted); text-transform:uppercase; letter-spacing:.07em; margin-bottom:4px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.db-kpi-value { font-size:26px; font-weight:800; color:var(--db-text-main); line-height:1; letter-spacing:-0.5px; }
.db-kpi-sub { font-size:12px; color:var(--db-text-muted); margin-top:4px; font-weight:500; }

/* Chart cards */
.db-chart-card { background:var(--db-card-bg); border-radius:var(--db-radius); border:1px solid var(--db-border); box-shadow:var(--db-shadow); padding:24px; margin-bottom:24px; }
.db-chart-header { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
.db-chart-title { font-size:16px; font-weight:700; color:var(--db-text-main); display:flex; align-items:center; gap:10px; }
.db-chart-title i { color:var(--db-primary); }
.db-chart-body { position:relative; height:320px; }
.db-chart-body.small { height:260px; }

/* Quick links */
.db-quick-links { display:grid; grid-template-columns: repeat(auto-fill, minmax(120px,1fr)); gap:14px; margin-top:4px; }
.db-quick-link { background:#fff; border:1px solid var(--db-border); border-radius:14px; padding:18px 12px; display:flex; flex-direction:column; align-items:center; gap:10px; text-decoration:none; color:var(--db-text-main); font-size:13px; font-weight:600; text-align:center; transition:all .25s; }
.db-quick-link:hover { background:var(--db-primary); color:#fff; transform:translateY(-4px); box-shadow:var(--db-shadow-lg); border-color:transparent; }
.db-quick-link i { font-size:22px; }

/* Responsive */
@media(max-width:991px){
    .db-filter-inputs { flex-direction:column; }
    .db-filter-group input[type=date] { min-width:0; width:100%; }
    .db-filter-actions { flex-direction:row; }
}
@media(max-width:767px){
    .db-filter-bar { padding:16px; }
    .db-filter-top { margin-bottom:10px; }
    .db-hero { padding:24px 18px; }
    .db-hero h2 { font-size:22px; }
    .db-hero-pills { gap:8px; }
    .db-hero-pill { min-width:100px; padding:12px 14px; }
    .db-hero-pill strong { font-size:18px; }
    .db-kpi { padding:14px; gap:12px; }
    .db-kpi-value { font-size:22px; }
    .db-kpi-icon { width:44px; height:44px; font-size:18px; }
    .db-chart-body { height:260px; }
    .db-chart-body.small { height:220px; }
    .db-section-title { font-size:13px; }
    .db-quick-links { grid-template-columns:repeat(3,1fr); gap:10px; }
    .db-quick-link { padding:14px 8px; font-size:12px; }
}
@media(max-width:480px){
    .db-preset { font-size:11px; padding:4px 10px; }
    .db-kpi-value { font-size:20px; }
    .db-quick-links { grid-template-columns:repeat(2,1fr); }
}
</style>

<div class="sectionHolder edu_admin_right edu_dashboard_wrap" style="background:var(--db-page-bg,#f1f5fb);padding:24px;">

<!-- ════════ DATE FILTER BAR ════════ -->
<div class="db-filter-bar">
    <div class="db-filter-top">
        <div class="db-filter-title"><i class="fas fa-filter"></i> Analytics Period</div>
        <div class="db-preset-pills">
            <button class="db-preset" data-days="0">Today</button>
            <button class="db-preset" data-days="6">Last 7 Days</button>
            <button class="db-preset" data-days="29">Last 30 Days</button>
            <button class="db-preset" data-days="89">Last 90 Days</button>
            <button class="db-preset" data-month="1">This Month</button>
        </div>
        <?php $start = isset($start_date) ? date('d M Y', strtotime($start_date)) : ''; $end = isset($end_date) ? date('d M Y', strtotime($end_date)) : ''; ?>
        <?php if($start && $end): ?><div class="db-date-badge"><i class="fas fa-calendar-check"></i> <?php echo $start; ?> → <?php echo $end; ?></div><?php endif; ?>
    </div>
    <form method="GET" style="margin:0;">
        <div class="db-filter-inputs">
            <div class="db-filter-group">
                <label>From Date</label>
                <input type="date" name="start_date" id="db_start" value="<?php echo isset($start_date) ? html_escape($start_date) : ''; ?>">
            </div>
            <div class="db-filter-group">
                <label>To Date</label>
                <input type="date" name="end_date" id="db_end" value="<?php echo isset($end_date) ? html_escape($end_date) : ''; ?>">
            </div>
            <div class="db-filter-actions">
                <button type="submit" class="db-btn-apply"><i class="fas fa-search"></i> Apply</button>
                <a href="<?php echo base_url('admin/dashboard'); ?>" class="db-btn-reset"><i class="fas fa-undo"></i> Reset</a>
            </div>
        </div>
    </form>
</div>

<!-- ════════ HERO BANNER ════════ -->
<div class="db-hero">
    <div class="row align-items-center">
        <div class="col-lg-6 col-md-7">
            <h2>📊 Admin Dashboard</h2>
            <p>Real-time insights across students, revenue & platform activity.</p>
        </div>
        <div class="col-lg-6 col-md-5">
            <div class="db-hero-pills" style="justify-content:flex-end;">
                <div class="db-hero-pill">
                    <strong><?php echo fmt_num(isset($dashboard_count['total_registered']) ? $dashboard_count['total_registered'] : 0); ?></strong>
                    <span>Registered</span>
                </div>
                <div class="db-hero-pill">
                    <strong><?php echo fmt_num(isset($dashboard_count['total_student']) ? $dashboard_count['total_student'] : 0); ?></strong>
                    <span>Enrolled</span>
                </div>
                <div class="db-hero-pill">
                    <strong><?php echo fmt_num(isset($dashboard_count['total_batch']) ? $dashboard_count['total_batch'] : 0); ?></strong>
                    <span>Batches</span>
                </div>
                <div class="db-hero-pill">
                    <strong><?php echo fmt_num(isset($dashboard_count['total_present']) ? $dashboard_count['total_present'] : 0); ?></strong>
                    <span>Today Present</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ════════ QUICK LINKS ════════ -->
<div class="db-section-title"><i class="fas fa-bolt"></i> Quick Actions</div>
<div class="db-quick-links" style="margin-bottom:32px;">
    <a href="<?php echo base_url('admin/batch-manage'); ?>" class="db-quick-link"><i class="fas fa-layer-group"></i>Batches</a>
    <a href="<?php echo base_url('admin/student-manage'); ?>" class="db-quick-link"><i class="fas fa-user-graduate"></i>Students</a>
    <a href="<?php echo base_url('admin/teacher-manage'); ?>" class="db-quick-link"><i class="fas fa-chalkboard-teacher"></i>Teachers</a>
    <a href="<?php echo base_url('admin/video-manage'); ?>" class="db-quick-link"><i class="fas fa-play-circle"></i>Videos</a>
    <a href="<?php echo base_url('admin/video-view-policy'); ?>" class="db-quick-link"><i class="fas fa-eye"></i>View Limits</a>
    <a href="<?php echo base_url('admin/mcq'); ?>" class="db-quick-link"><i class="fas fa-tasks"></i>Test Creator</a>
    <a href="<?php echo base_url('admin/notice-manage'); ?>" class="db-quick-link"><i class="fas fa-bell"></i>Notices</a>
    <?php if($role=='1'): ?>
    <a href="<?php echo base_url('admin/zoho-payments'); ?>" class="db-quick-link"><i class="fas fa-credit-card"></i>Payments</a>
    <a href="<?php echo base_url('admin/course-manage'); ?>" class="db-quick-link"><i class="fas fa-book"></i>Courses</a>
    <?php endif; ?>
    <a href="<?php echo base_url('admin/live-class'); ?>" class="db-quick-link"><i class="fas fa-video"></i>Live Class</a>
    <a href="<?php echo base_url('admin/progress-report'); ?>" class="db-quick-link"><i class="fas fa-chart-bar"></i>Progress</a>
</div>

<?php if($role == '1'): ?>
<!-- ════════ REVENUE CARDS ════════ -->
<div class="db-section-title"><i class="fas fa-rupee-sign"></i> Revenue & Orders</div>
<div class="row">
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#10b981;">
            <div class="db-kpi-icon" style="background:rgba(16,185,129,.1);color:#10b981;"><i class="fas fa-wallet"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Total Revenue</div>
                <div class="db-kpi-value"><?php echo $currency_html; ?><?php echo fmt_money(isset($sales_analytics['total_sales']) ? $sales_analytics['total_sales'] : 0); ?></div>
                <div class="db-kpi-sub">In selected period</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#059669;">
            <div class="db-kpi-icon" style="background:rgba(5,150,105,.1);color:#059669;"><i class="fas fa-calendar-alt"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Month-to-Date</div>
                <div class="db-kpi-value"><?php echo $currency_html; ?><?php echo fmt_money(isset($sales_analytics['mtd_sales']) ? $sales_analytics['mtd_sales'] : 0); ?></div>
                <div class="db-kpi-sub">This calendar month</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#f59e0b;">
            <div class="db-kpi-icon" style="background:rgba(245,158,11,.1);color:#f59e0b;"><i class="fas fa-shopping-bag"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Successful Orders</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($sales_analytics['total_orders']) ? $sales_analytics['total_orders'] : 0); ?></div>
                <div class="db-kpi-sub">Paid orders only</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#8b5cf6;">
            <div class="db-kpi-icon" style="background:rgba(139,92,246,.1);color:#8b5cf6;"><i class="fas fa-percentage"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Conversion Rate</div>
                <div class="db-kpi-value"><?php echo isset($sales_analytics['conversion_rate']) ? $sales_analytics['conversion_rate'] : '0'; ?>%</div>
                <div class="db-kpi-sub">Paid / Total orders</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ════════ USERS & PLATFORM CARDS ════════ -->
<div class="db-section-title"><i class="fas fa-users"></i> Users & Platform</div>
<div class="row">
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:var(--db-primary);">
            <div class="db-kpi-icon" style="background:rgba(30,58,95,.1);color:var(--db-primary);"><i class="fas fa-user-graduate"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Total Students</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($dashboard_count['total_registered']) ? $dashboard_count['total_registered'] : 0); ?></div>
                <div class="db-kpi-sub">Registered users</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#3b82f6;">
            <div class="db-kpi-icon" style="background:rgba(59,130,246,.1);color:#3b82f6;"><i class="fas fa-layer-group"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">In Batches</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($device_metrics['students_in_batches']) ? $device_metrics['students_in_batches'] : 0); ?></div>
                <div class="db-kpi-sub">Active enrollments</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#22c55e;">
            <div class="db-kpi-icon" style="background:rgba(34,197,94,.1);color:#22c55e;"><i class="fas fa-mobile-alt"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Android App Users</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($device_metrics['app_users']) ? $device_metrics['app_users'] : 0); ?></div>
                <div class="db-kpi-sub">Distinct device logins</div>
            </div>
        </div>
    </div>
    <div class="col-xl-3 col-lg-6 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#14b8a6;">
            <div class="db-kpi-icon" style="background:rgba(20,184,166,.1);color:#14b8a6;"><i class="fas fa-globe"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Web Users</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($device_metrics['web_users']) ? $device_metrics['web_users'] : 0); ?></div>
                <div class="db-kpi-sub">Distinct web logins</div>
            </div>
        </div>
    </div>
</div>

<!-- ════════ LMS ACADEMIC CARDS ════════ -->
<div class="db-section-title"><i class="fas fa-book-open"></i> Academics & Engagement</div>
<div class="row">
    <div class="col-xl-4 col-lg-4 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#f97316;">
            <div class="db-kpi-icon" style="background:rgba(249,115,22,.1);color:#f97316;"><i class="fas fa-chalkboard-teacher"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Active Batches</div>
                <div class="db-kpi-value"><?php echo fmt_num(isset($active_courses) ? $active_courses : 0); ?></div>
                <div class="db-kpi-sub">Currently live</div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-4 col-md-6 col-12">
        <div class="db-kpi" style="--kpi-color:#6366f1;">
            <div class="db-kpi-icon" style="background:rgba(99,102,241,.1);color:#6366f1;"><i class="fas fa-tasks"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Avg Course Progress</div>
                <div class="db-kpi-value"><?php echo isset($engagement_analytics['video_completion_rate']) ? $engagement_analytics['video_completion_rate'] : '0'; ?>%</div>
                <div class="db-kpi-sub">Video completion rate</div>
            </div>
        </div>
    </div>
    <div class="col-xl-4 col-lg-4 col-md-12 col-12">
        <div class="db-kpi" style="--kpi-color:#0ea5e9;">
            <div class="db-kpi-icon" style="background:rgba(14,165,233,.1);color:#0ea5e9;"><i class="fas fa-hourglass-half"></i></div>
            <div class="db-kpi-body">
                <div class="db-kpi-label">Total Study Hours</div>
                <div class="db-kpi-value"><?php echo isset($engagement_analytics['total_study_hours']) ? number_format($engagement_analytics['total_study_hours'],1) : '0'; ?></div>
                <div class="db-kpi-sub">Hrs watched (period)</div>
            </div>
        </div>
    </div>
</div>

<!-- ════════ CHARTS ROW ════════ -->
<div class="row" style="margin-top:8px;">
    <?php if($role == '1'): ?>
    <!-- Month-on-Month Revenue Chart -->
    <div class="col-lg-8 col-12">
        <div class="db-chart-card">
            <div class="db-chart-header">
                <div class="db-chart-title"><i class="fas fa-chart-bar"></i> Month-on-Month Revenue (Last 12 Months)</div>
            </div>
            <div class="db-chart-body">
                <canvas id="dbMomChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Platform Split Doughnut -->
    <div class="col-lg-4 col-12">
        <div class="db-chart-card">
            <div class="db-chart-header">
                <div class="db-chart-title"><i class="fas fa-mobile-alt"></i> Platform Users</div>
            </div>
            <div class="db-chart-body small">
                <canvas id="dbPlatformChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Daily Revenue Line Chart (date-filtered) -->
    <div class="col-12">
        <div class="db-chart-card">
            <div class="db-chart-header">
                <div class="db-chart-title"><i class="fas fa-chart-line"></i> Daily Revenue — Selected Period</div>
                <div class="db-date-badge" style="background:rgba(30,58,95,.08);color:var(--db-primary);border-color:var(--db-border);">
                    <?php
                    $sd = isset($start_date) ? date('d M Y', strtotime($start_date)) : '';
                    $ed = isset($end_date)   ? date('d M Y', strtotime($end_date)) : '';
                    echo $sd . ' → ' . $ed;
                    ?>
                </div>
            </div>
            <div class="db-chart-body">
                <canvas id="dbDailyChart"></canvas>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if($role == '1' || $role == '3'): ?>
    <!-- Engagement Bar -->
    <div class="col-lg-6 col-12">
        <div class="db-chart-card">
            <div class="db-chart-header">
                <div class="db-chart-title"><i class="fas fa-user-clock"></i> Engagement (Period)</div>
            </div>
            <div class="db-chart-body small">
                <canvas id="dbEngChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Academic Summary -->
    <div class="col-lg-6 col-12">
        <div class="db-chart-card" style="display:flex;flex-direction:column;justify-content:center;">
            <div class="db-chart-title" style="margin-bottom:20px;"><i class="fas fa-graduation-cap"></i> Academic Summary</div>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <?php
                $academic_items = array(
                    array('label'=>'Active Batches',   'val'=>isset($active_courses)?$active_courses:0,           'icon'=>'fas fa-chalkboard-teacher','color'=>'#f97316'),
                    array('label'=>'Students in Batch','val'=>isset($device_metrics['students_in_batches'])?$device_metrics['students_in_batches']:0,'icon'=>'fas fa-layer-group','color'=>'#3b82f6'),
                    array('label'=>'Present Today',    'val'=>isset($dashboard_count['total_present'])?$dashboard_count['total_present']:0,'icon'=>'fas fa-user-check','color'=>'#10b981'),
                );
                foreach($academic_items as $it):
                    $pct = $it['val'] > 0 ? min(100, round($it['val'] / max($it['val'], 1) * 100)) : 0;
                ?>
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:32px;height:32px;border-radius:8px;background:<?php echo $it['color']; ?>22;color:<?php echo $it['color']; ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:14px;">
                        <i class="<?php echo $it['icon']; ?>"></i>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:4px;">
                            <span style="font-size:13px;font-weight:600;color:#334155;"><?php echo $it['label']; ?></span>
                            <span style="font-size:13px;font-weight:800;color:#0f172a;"><?php echo fmt_num($it['val']); ?></span>
                        </div>
                        <div style="height:5px;background:#f1f5f9;border-radius:4px;overflow:hidden;">
                            <div style="height:100%;width:<?php echo max(4,$pct); ?>%;background:<?php echo $it['color']; ?>;border-radius:4px;transition:width .6s;"></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

</div><!-- /.sectionHolder -->

<!-- ════════ CHART.JS SCRIPTS ════════ -->
<script>
window.addEventListener('load', function(){
    (function(){
        var PRIMARY = (typeof admin_primary !== 'undefined' ? admin_primary : '#1e3a5f');
        var ACCENT  = (typeof admin_alternate !== 'undefined' ? admin_alternate : '#3ac0da');
        var CURRENCY = <?php echo $currency_js; ?>;

        function hexToRgb(h){ h=h.replace('#',''); if(h.length===3) h=h[0]+h[0]+h[1]+h[1]+h[2]+h[2]; var r=parseInt(h.substring(0,2),16),g=parseInt(h.substring(2,4),16),b=parseInt(h.substring(4,6),16); return r+','+g+','+b; }

        var commonTooltip = {
            backgroundColor: 'rgba(15,23,42,.9)',
            titleFont:{size:13,weight:'700'},
            bodyFont:{size:12},
            padding:12,
            cornerRadius:8
        };

        // ─── Month-on-Month Bar Chart ───
        var momCtx = document.getElementById('dbMomChart');
        if(momCtx && typeof Chart !== 'undefined'){
            var momLabels = <?php echo json_encode(isset($mom_chart['labels']) ? $mom_chart['labels'] : []); ?>;
            var momData   = <?php echo json_encode(isset($mom_chart['data'])   ? $mom_chart['data']   : []); ?>;
            var rgb = hexToRgb(PRIMARY);
            new Chart(momCtx, {
                type: 'bar',
                data: {
                    labels: momLabels,
                    datasets:[{
                        label: 'Revenue (' + CURRENCY + ')',
                        data: momData,
                        backgroundColor: 'rgba('+rgb+',.75)',
                        borderColor: 'rgba('+rgb+',1)',
                        borderWidth: 0,
                        borderRadius: 8,
                        borderSkipped: false,
                        hoverBackgroundColor: 'rgba('+rgb+',.95)'
                    }]
                },
                options:{
                    responsive:true, maintainAspectRatio:false,
                    plugins:{
                        legend:{display:false},
                        tooltip:{...commonTooltip, callbacks:{
                            label: function(c){ return CURRENCY + new Intl.NumberFormat('en-IN').format(c.parsed.y); }
                        }}
                    },
                    scales:{
                        y:{beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{color:'#64748b',font:{size:11}, callback:function(v){ return CURRENCY + new Intl.NumberFormat('en-IN').format(v); }}},
                        x:{grid:{display:false}, ticks:{color:'#64748b',font:{size:11}}}
                    }
                }
            });
        }

        // ─── Platform Doughnut ───
        var plCtx = document.getElementById('dbPlatformChart');
        if(plCtx && typeof Chart !== 'undefined'){
            var appUsers = <?php echo isset($device_metrics['app_users']) ? (int)$device_metrics['app_users'] : 0; ?>;
            var webUsers = <?php echo isset($device_metrics['web_users']) ? (int)$device_metrics['web_users'] : 0; ?>;
            new Chart(plCtx, {
                type:'doughnut',
                data:{
                    labels:['Android App','Web'],
                    datasets:[{
                        data:[appUsers, webUsers],
                        backgroundColor:['rgba(34,197,94,.8)','rgba(20,184,166,.8)'],
                        borderColor:['#22c55e','#14b8a6'],
                        borderWidth:2,
                        hoverOffset:8
                    }]
                },
                options:{
                    responsive:true, maintainAspectRatio:false,
                    cutout:'65%',
                    plugins:{
                        legend:{position:'bottom',labels:{font:{size:12,weight:'600'},color:'#334155',padding:16,usePointStyle:true}},
                        tooltip:{...commonTooltip}
                    }
                }
            });
        }

        // ─── Daily Revenue Line Chart ───
        var dailyCtx = document.getElementById('dbDailyChart');
        if(dailyCtx && typeof Chart !== 'undefined'){
            var dLabels = <?php echo json_encode(isset($sales_chart['labels']) ? $sales_chart['labels'] : []); ?>;
            var dData   = <?php echo json_encode(isset($sales_chart['data'])   ? $sales_chart['data']   : []); ?>;
            var rgb = hexToRgb(PRIMARY);
            new Chart(dailyCtx, {
                type:'line',
                data:{
                    labels:dLabels,
                    datasets:[{
                        label:'Daily Revenue (' + CURRENCY + ')',
                        data:dData,
                        borderColor:'rgba('+rgb+',1)',
                        backgroundColor:'rgba('+rgb+',.07)',
                        borderWidth:2.5,
                        fill:true,
                        tension:0.4,
                        pointRadius:4,
                        pointBackgroundColor:'rgba('+rgb+',1)',
                        pointBorderColor:'#fff',
                        pointBorderWidth:2,
                        pointHoverRadius:7
                    }]
                },
                options:{
                    responsive:true, maintainAspectRatio:false,
                    plugins:{
                        legend:{display:false},
                        tooltip:{...commonTooltip, callbacks:{
                            label:function(c){ return CURRENCY + new Intl.NumberFormat('en-IN').format(c.parsed.y); }
                        }}
                    },
                    scales:{
                        y:{beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{color:'#64748b',font:{size:11}, callback:function(v){ return CURRENCY + new Intl.NumberFormat('en-IN').format(v); }}},
                        x:{grid:{display:false}, ticks:{color:'#64748b',font:{size:11}}}
                    }
                }
            });
        }

        // ─── Engagement Bar ───
        var engCtx = document.getElementById('dbEngChart');
        if(engCtx && typeof Chart !== 'undefined'){
            new Chart(engCtx, {
                type:'bar',
                data:{
                    labels:['Study Hours','Avg Min/Student','Active Today','Completion %'],
                    datasets:[{
                        label:'Value',
                        data:[
                            <?php echo isset($engagement_analytics['total_study_hours']) ? $engagement_analytics['total_study_hours'] : 0; ?>,
                            <?php echo isset($engagement_analytics['avg_study_time_student']) ? $engagement_analytics['avg_study_time_student'] : 0; ?>,
                            <?php echo isset($engagement_analytics['active_students_today']) ? $engagement_analytics['active_students_today'] : 0; ?>,
                            <?php echo isset($engagement_analytics['video_completion_rate']) ? $engagement_analytics['video_completion_rate'] : 0; ?>
                        ],
                        backgroundColor:['rgba(14,165,233,.75)','rgba(139,92,246,.75)','rgba(16,185,129,.75)','rgba(99,102,241,.75)'],
                        borderRadius:8
                    }]
                },
                options:{
                    responsive:true, maintainAspectRatio:false,
                    plugins:{legend:{display:false},tooltip:{...commonTooltip}},
                    scales:{
                        y:{beginAtZero:true, grid:{color:'rgba(0,0,0,.04)'}, ticks:{color:'#64748b',font:{size:11}}},
                        x:{grid:{display:false}, ticks:{color:'#64748b',font:{size:11}}}
                    }
                }
            });
        }

        // ─── Preset buttons ───
        document.querySelectorAll('.db-preset').forEach(function(btn){
            btn.addEventListener('click', function(){
                var days  = this.dataset.days;
                var month = this.dataset.month;
                var today = new Date();
                var ed    = today.toISOString().slice(0,10);
                var sd;
                if(month){
                    sd = today.getFullYear()+'-'+(String(today.getMonth()+1).padStart(2,'0'))+'-01';
                } else {
                    var sd_d = new Date(today); sd_d.setDate(today.getDate()-parseInt(days));
                    sd = sd_d.toISOString().slice(0,10);
                }
                document.getElementById('db_start').value = sd;
                document.getElementById('db_end').value   = ed;
                document.querySelector('form [type=submit]').click();
            });
        });

    })();
});
</script>

</section>
