<section class="edu_admin_content">
<?php 
   $lastrecord = current($this->db_model->select_data('access','users',array('id' => $this->session->userdata('uid')),1,array('id','desc')));
    if(isset($lastrecord['access']))
    $access = json_decode($lastrecord['access']);

$role = $this->session->userdata('role');
?>	 
    <style>
    /* ===== DATE RANGE FILTER (STICKY) ===== */
    .dashboard-filter-bar {
        position: sticky;
        top: 0;
        z-index: 50;
        background: linear-gradient(to right, #667eea, #764ba2);
        padding: 20px 24px;
        border-radius: 12px;
        margin-bottom: 32px;
        box-shadow: 0 4px 16px rgba(102, 126, 234, 0.15);
    }
    
    .filter-controls {
        display: flex;
        gap: 16px;
        align-items: flex-end;
        flex-wrap: wrap;
    }
    
    .filter-group {
        display: flex;
        flex-direction: column;
        gap: 6px;
        flex: 1;
        min-width: 160px;
    }
    
    .filter-group label {
        font-size: 12px;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.9);
        text-transform: uppercase;
        letter-spacing: 0.08em;
    }
    
    .filter-group input[type="date"] {
        padding: 10px 12px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        font-size: 14px;
        font-weight: 500;
        backdrop-filter: blur(10px);
        transition: all 0.3s ease;
    }
    
    .filter-group input[type="date"]:focus {
        background: rgba(255, 255, 255, 0.25);
        border-color: rgba(255, 255, 255, 0.5);
        box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.1);
    }
    
    .filter-group input[type="date"]::placeholder {
        color: rgba(255, 255, 255, 0.6);
    }
    
    .filter-buttons {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }
    
    .filter-btn {
        padding: 10px 20px;
        border: none;
        border-radius: 8px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
    
    .filter-btn.apply {
        background: rgba(255, 255, 255, 0.25);
        color: #fff;
        border: 1px solid rgba(255, 255, 255, 0.4);
    }
    
    .filter-btn.apply:hover {
        background: rgba(255, 255, 255, 0.35);
        transform: translateY(-1px);
    }
    
    .filter-btn.reset {
        background: rgba(255, 255, 255, 0.15);
        color: rgba(255, 255, 255, 0.9);
        border: 1px solid rgba(255, 255, 255, 0.2);
    }
    
    .filter-btn.reset:hover {
        background: rgba(255, 255, 255, 0.25);
    }
    
    .date-range-badge {
        background: rgba(255, 255, 255, 0.2);
        color: #fff;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid rgba(255, 255, 255, 0.3);
        white-space: nowrap;
    }
    
    @media (max-width: 767px) {
        .dashboard-filter-bar {
            padding: 16px 16px;
            margin-bottom: 24px;
        }
        
        .filter-controls {
            flex-direction: column;
            gap: 12px;
        }
        
        .filter-group {
            width: 100%;
            min-width: unset;
        }
        
        .filter-buttons {
            width: 100%;
        }
        
        .filter-btn {
            flex: 1;
            padding: 10px 12px;
            font-size: 12px;
        }
    }
    
    /* ===== HERO SECTION ===== */
    .dashboard-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 20px;
        padding: 40px 32px;
        color: #fff;
        box-shadow: 0 20px 60px rgba(102, 126, 234, 0.15);
        margin-bottom: 32px;
        position: relative;
        overflow: hidden;
    }
    
    .dashboard-hero::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 300px;
        height: 300px;
        background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
        border-radius: 50%;
        opacity: 0.5;
    }
    
    .dashboard-hero h2 {
        font-size: 32px;
        line-height: 1.3;
        font-weight: 800;
        margin: 0 0 12px;
        color: #fff;
        position: relative;
        z-index: 1;
        letter-spacing: -0.5px;
    }
    
    .dashboard-hero p {
        margin: 0;
        color: rgba(255,255,255,0.95);
        font-size: 15px;
        position: relative;
        z-index: 1;
        font-weight: 300;
        letter-spacing: 0.2px;
    }
    
    .dashboard-hero-metrics {
        display: flex;
        justify-content: flex-end;
        gap: 16px;
        flex-wrap: wrap;
    }
    
    .dashboard-pill {
        padding: 14px 20px;
        border-radius: 12px;
        background: rgba(255,255,255,0.15);
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255,255,255,0.25);
        min-width: 140px;
        text-align: center;
        transition: all 0.3s ease;
    }
    
    .dashboard-pill:hover {
        background: rgba(255,255,255,0.25);
        border-color: rgba(255,255,255,0.4);
        transform: translateY(-2px);
    }
    
    .dashboard-pill strong {
        display: block;
        font-size: 20px;
        line-height: 1.2;
        font-weight: 700;
        margin-bottom: 4px;
    }
    
    .dashboard-pill span {
        font-size: 12px;
        letter-spacing: .04em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.85);
        font-weight: 600;
    }
    
    @media (max-width: 767px) {
        .dashboard-hero {
            padding: 28px 20px;
        }
        .dashboard-hero h2 {
            font-size: 26px;
        }
        .dashboard-hero-metrics {
            justify-content: flex-start;
        }
    }
    
    /* ===== ANALYTICS CARDS ===== */
    .analytics-section-title {
        font-size: 22px;
        font-weight: 800;
        color: #1e293b;
        margin: 36px 0 20px;
        display: flex;
        align-items: center;
        gap: 12px;
        letter-spacing: -0.3px;
    }
    
    .analytics-section-title i {
        font-size: 24px;
    }
    
    .modern-analytics-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        border: 1px solid #e2e8f0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        position: relative;
        overflow: hidden;
        min-height: 100px;
    }
    
    .modern-analytics-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 16px 40px rgba(0, 0, 0, 0.08);
        border-color: #d1d5db;
    }
    
    .modern-analytics-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 4px;
        height: 100%;
        background: var(--Primary-Color);
        transition: all 0.3s ease;
    }
    
    .modern-analytics-card.sales-card::before {
        background: linear-gradient(to bottom, #10b981, #059669);
    }
    
    .modern-analytics-card.engagement-card::before {
        background: linear-gradient(to bottom, #3b82f6, #2563eb);
    }
    
    .modern-analytics-card:hover::before {
        width: 6px;
    }
    
    .analytics-details {
        display: flex;
        flex-direction: column;
        flex: 1;
    }
    
    .analytics-label {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        margin-bottom: 6px;
    }
    
    .analytics-value {
        font-size: 28px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
        letter-spacing: -0.5px;
    }
    
    .analytics-icon-wrap {
        width: 56px;
        height: 56px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(16, 55, 131, 0.06);
        color: var(--Primary-Color);
        transition: all 0.3s ease;
        margin-left: 16px;
        flex-shrink: 0;
    }
    
    .modern-analytics-card.sales-card .analytics-icon-wrap {
        background: rgba(16, 185, 129, 0.08);
        color: #10b981;
    }
    
    .modern-analytics-card.engagement-card .analytics-icon-wrap {
        background: rgba(59, 130, 246, 0.08);
        color: #3b82f6;
    }
    
    .modern-analytics-card:hover .analytics-icon-wrap {
        transform: scale(1.12);
        background: rgba(16, 55, 131, 0.12);
    }
    
    /* ===== CHART SECTION ===== */
    .chart-card {
        background: #ffffff;
        border-radius: 14px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        border: 1px solid #e2e8f0;
        margin: 32px 0;
    }
    
    .chart-card h3 {
        font-size: 18px;
        font-weight: 700;
        color: #1e293b;
        margin-bottom: 20px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .chart-container {
        position: relative;
        height: 350px;
        margin-bottom: 10px;
    }
    
    /* ===== QUICK LINKS ===== */
    .dasboard_links {
        margin-top: 40px;
    }
    
    .edu_quick_links_wrapper {
        margin-top: 20px;
    }
    
    .edu_quick_links {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 24px 18px;
        border-radius: 14px;
        text-decoration: none;
        text-align: center;
        color: #1e293b;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
        font-weight: 600;
        font-size: 14px;
        min-height: 120px;
        border: 1px solid transparent;
        background: #ffffff;
    }
    
    .edu_quick_links:hover {
        transform: translateY(-6px);
        box-shadow: 0 12px 32px rgba(0, 0, 0, 0.12);
        border-color: rgba(0, 0, 0, 0.08);
    }
    
    .edu_quick_links svg {
        width: 40px;
        height: 40px;
        margin-bottom: 12px;
        transition: transform 0.3s ease;
        fill: currentColor;
    }
    
    .edu_quick_links:hover svg {
        transform: scale(1.15);
    }
    
    @media (max-width: 767px) {
        .analytics-section-title {
            font-size: 18px;
            margin: 28px 0 16px;
        }
        
        .modern-analytics-card {
            padding: 18px;
            min-height: 90px;
            flex-direction: column;
            text-align: center;
        }
        
        .analytics-value {
            font-size: 24px;
        }
        
        .analytics-icon-wrap {
            width: 48px;
            height: 48px;
            margin-left: 0;
            margin-top: 12px;
        }
        
        .chart-container {
            height: 300px;
        }
    }
    </style>
    
    <div class="sectionHolder edu_admin_right edu_dashboard_wrap">
        <!-- DATE RANGE FILTER -->
        <form method="GET" class="dashboard-filter-bar">
            <div class="filter-controls">
                <div class="filter-group">
                    <label for="start_date">From Date</label>
                    <input type="date" id="start_date" name="start_date" value="<?php echo isset($start_date) ? html_escape($start_date) : ''; ?>">
                </div>
                <div class="filter-group">
                    <label for="end_date">To Date</label>
                    <input type="date" id="end_date" name="end_date" value="<?php echo isset($end_date) ? html_escape($end_date) : ''; ?>">
                </div>
                <div class="date-range-badge">
                    <?php 
                    $start = isset($start_date) ? date('M d, Y', strtotime($start_date)) : '';
                    $end = isset($end_date) ? date('M d, Y', strtotime($end_date)) : '';
                    echo $start . ' - ' . $end;
                    ?>
                </div>
                <div class="filter-buttons">
                    <button type="submit" class="filter-btn apply">Apply Filter</button>
                    <a href="<?php echo base_url('admin/dashboard'); ?>" class="filter-btn reset">Reset</a>
                </div>
            </div>
        </form>

        <!-- DASHBOARD HERO SECTION -->
        <div class="dashboard-hero">
            <div class="row align-items-center">
                <div class="col-lg-8 col-md-7 col-sm-12 col-12">
                    <h2>Analytics Dashboard</h2>
                    <p>Track students, batches, and revenue from one clean command center.</p>
                </div>
                <div class="col-lg-4 col-md-5 col-sm-12 col-12">
                    <div class="dashboard-hero-metrics">
                        <div class="dashboard-pill">
                            <strong><?php echo isset($dashboard_count['total_registered']) ? html_escape($dashboard_count['total_registered']) : 0;?></strong>
                            <span>Users</span>
                        </div>
                        <div class="dashboard-pill">
                            <strong><?php echo isset($dashboard_count['total_batch']) ? html_escape($dashboard_count['total_batch']) : 0;?></strong>
                            <span>Batches</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SALES ANALYTICS SECTION -->
        <?php if($role == '1'){  ?>
        <div class="analytics-section-title">
            <i class="fas fa-chart-line"></i> Storefront Sales Analytics
        </div>
        <div class="row">
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card sales-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Total Revenue</span>
                        <span class="analytics-value">₹<?php echo isset($sales_analytics['total_sales']) ? number_format($sales_analytics['total_sales'], 2) : '0.00'; ?></span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-wallet fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card sales-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Month-to-Date Sales</span>
                        <span class="analytics-value">₹<?php echo isset($sales_analytics['mtd_sales']) ? number_format($sales_analytics['mtd_sales'], 2) : '0.00'; ?></span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-calendar-alt fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card sales-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Total Orders</span>
                        <span class="analytics-value"><?php echo isset($sales_analytics['total_orders']) ? number_format($sales_analytics['total_orders']) : '0'; ?></span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-shopping-bag fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card sales-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Checkout Conv. Rate</span>
                        <span class="analytics-value"><?php echo isset($sales_analytics['conversion_rate']) ? $sales_analytics['conversion_rate'] : '0'; ?>%</span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-percentage fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>
        <?php } ?>

        <!-- ENGAGEMENT ANALYTICS SECTION -->
        <div class="analytics-section-title">
            <i class="fas fa-user-clock"></i> LMS Engagement & Student Analytics
        </div>
        <div class="row">
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card engagement-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Total Study Time</span>
                        <span class="analytics-value"><?php echo isset($engagement_analytics['total_study_hours']) ? number_format($engagement_analytics['total_study_hours'], 1) : '0'; ?> Hrs</span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-hourglass-half fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card engagement-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Avg Session / Student</span>
                        <span class="analytics-value"><?php echo isset($engagement_analytics['avg_study_time_student']) ? number_format($engagement_analytics['avg_study_time_student'], 1) : '0'; ?> Mins</span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-stopwatch fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card engagement-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Active Today</span>
                        <span class="analytics-value"><?php echo isset($engagement_analytics['active_students_today']) ? number_format($engagement_analytics['active_students_today']) : '0'; ?> Users</span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-users-cog fa-lg"></i>
                    </div>
                </div>
            </div>
            <div class="col-xl-3 col-lg-6 col-md-6 col-sm-12 col-12">
                <div class="modern-analytics-card engagement-card">
                    <div class="analytics-details">
                        <span class="analytics-label">Avg Course Progress</span>
                        <span class="analytics-value"><?php echo isset($engagement_analytics['video_completion_rate']) ? $engagement_analytics['video_completion_rate'] : '0'; ?>%</span>
                    </div>
                    <div class="analytics-icon-wrap">
                        <i class="fas fa-tasks fa-lg"></i>
                    </div>
                </div>
            </div>
        </div>

        <!-- SALES CHART -->
        <?php if($role == '1'){  ?>
        <div class="chart-card">
            <h3><i class="fas fa-chart-area"></i> Sales Growth</h3>
            <div class="chart-container">
                <canvas id="salesChart"></canvas>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var ctx = document.getElementById('salesChart');
            if (ctx) {
                var chartLabels = <?php echo json_encode(isset($sales_chart['labels']) ? $sales_chart['labels'] : array()); ?>;
                var chartData = <?php echo json_encode(isset($sales_chart['data']) ? $sales_chart['data'] : array()); ?>;
                
                new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: chartLabels,
                        datasets: [{
                            label: 'Daily Revenue (₹)',
                            data: chartData,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.05)',
                            borderWidth: 3,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 6,
                            pointBackgroundColor: '#667eea',
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointHoverRadius: 8,
                            pointHoverBackgroundColor: '#764ba2'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: {
                                display: true,
                                labels: {
                                    font: { size: 13, weight: '600' },
                                    color: '#1e293b',
                                    padding: 15,
                                    usePointStyle: true
                                }
                            },
                            tooltip: {
                                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                titleFont: { size: 14, weight: '600' },
                                bodyFont: { size: 13 },
                                padding: 12,
                                displayColors: false,
                                callbacks: {
                                    label: function(context) {
                                        return '₹' + new Intl.NumberFormat('en-IN').format(context.parsed.y);
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: {
                                    drawBorder: false,
                                    color: 'rgba(0, 0, 0, 0.05)'
                                },
                                ticks: {
                                    font: { size: 12 },
                                    color: '#64748b',
                                    callback: function(value) {
                                        return '₹' + new Intl.NumberFormat('en-IN').format(value);
                                    }
                                }
                            },
                            x: {
                                grid: {
                                    display: false,
                                    drawBorder: false
                                },
                                ticks: {
                                    font: { size: 12 },
                                    color: '#64748b'
                                }
                            }
                        }
                    }
                });
            }
        });
        </script>
        <?php } ?>
    </div>
</section>
