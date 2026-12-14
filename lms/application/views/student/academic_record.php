<section class="edu_admin_content">
<style>
/* ─── Premium Student Academic Record CSS ─── */
.ar-container {
    padding: 24px;
    background: #f8fafc;
}
.ar-profile-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px rgba(15,23,42,0.05);
    padding: 24px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 24px;
}
.ar-avatar {
    width: 90px;
    height: 90px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid var(--Primary-Color, #1e3a5f);
    padding: 3px;
    background: #fff;
    flex-shrink: 0;
}
.ar-profile-details {
    flex: 1;
}
.ar-profile-name {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    margin-bottom: 6px;
}
.ar-profile-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    font-size: 13px;
    color: #64748b;
}
.ar-meta-item {
    display: flex;
    align-items: center;
    gap: 6px;
}
.ar-meta-item i {
    color: var(--Primary-Color, #1e3a5f);
}

.ar-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
    margin-bottom: 28px;
}
.ar-kpi-card {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #e2e8f0;
    padding: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.02);
}
.ar-kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.ar-kpi-value {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    line-height: 1.1;
}
.ar-kpi-label {
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 3px;
}

.ar-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px rgba(15,23,42,0.05);
    padding: 24px;
    margin-bottom: 28px;
}
.ar-card-title {
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.ar-card-title i {
    color: var(--Primary-Color, #1e3a5f);
}

.ar-nav-tabs {
    display: flex;
    border-bottom: 2px solid #e2e8f0;
    margin-bottom: 24px;
    gap: 16px;
    overflow-x: auto;
}
.ar-tab {
    padding: 12px 18px;
    font-weight: 700;
    font-size: 14px;
    color: #64748b;
    border-bottom: 3px solid transparent;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
}
.ar-tab:hover, .ar-tab.active {
    color: var(--Primary-Color, #1e3a5f);
    border-bottom-color: var(--Primary-Color, #1e3a5f);
}

.ar-tab-content {
    display: none;
}
.ar-tab-content.active {
    display: block;
}

.ar-table {
    width: 100%;
    border-collapse: collapse;
}
.ar-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    padding: 12px 16px;
    text-align: left;
    border-bottom: 2px solid #e2e8f0;
}
.ar-table td {
    padding: 14px 16px;
    font-size: 14px;
    color: #334155;
    border-bottom: 1px solid #f1f5f9;
}
.ar-table tr:hover {
    background: #f8fafc;
}

.progress-bar-container {
    background: #f1f5f9;
    border-radius: 8px;
    height: 8px;
    overflow: hidden;
    margin-top: 6px;
}
.progress-bar-fill {
    height: 100%;
    background: var(--Primary-Color, #1e3a5f);
    border-radius: 8px;
}

@media(max-width:767.98px) {
    .ar-profile-card {
        flex-direction: column;
        text-align: center;
        padding: 16px;
    }
    .ar-profile-meta {
        justify-content: center;
    }
    .ar-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
    .ar-kpi-card {
        padding: 14px;
        flex-direction: column;
        text-align: center;
    }
    .ar-table th, .ar-table td {
        padding: 10px 12px;
        font-size: 13px;
    }
}
@media(max-width:480px) {
    .ar-kpi-grid {
        grid-template-columns: 1fr;
    }
}

/* ─── PDF Export Button ─── */
.ar-export-bar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    margin-bottom: 18px;
    gap: 12px;
}
.ar-btn-pdf {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 22px;
    background: linear-gradient(135deg, var(--Primary-Color, #1e3a5f) 0%, #2563eb 100%);
    color: #ffffff;
    border: none;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(30,58,95,0.25);
    transition: all 0.2s ease;
    letter-spacing: 0.02em;
}
.ar-btn-pdf:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(30,58,95,0.35);
    color: #ffffff;
    text-decoration: none;
}
.ar-btn-pdf i {
    font-size: 16px;
}

/* Print CSS to format PDF export correctly */
@media print {
    /* Hide everything on the page by default */
    body * {
        visibility: hidden !important;
    }
    /* Isolate and display only the ar-container and its child elements */
    .ar-container, .ar-container * {
        visibility: visible !important;
    }
    /* Position the container at the very top-left of the page with 100% width */
    .ar-container {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: #ffffff !important;
        box-shadow: none !important;
    }
    /* Hide elements that shouldn't be printed */
    .no-print,
    .ar-export-bar,
    .ar-nav-tabs,
    .col-lg-4, /* Hide the date filter form card */
    #ar-export-pdf-btn {
        display: none !important;
    }
    .col-lg-8, .col-12 {
        width: 100% !important;
        flex: 0 0 100% !important;
        max-width: 100% !important;
    }
    .ar-profile-card {
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        background: #ffffff !important;
        margin-bottom: 20px !important;
        padding: 20px !important;
    }
    .ar-kpi-grid {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 12px !important;
    }
    .ar-kpi-card {
        flex: 1 1 calc(25% - 12px) !important;
        min-width: 150px !important;
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        padding: 12px !important;
        background: #ffffff !important;
    }
    .ar-card {
        border: 1px solid #cbd5e1 !important;
        box-shadow: none !important;
        page-break-inside: avoid !important;
        margin-bottom: 20px !important;
        padding: 20px !important;
    }
    /* Show all detailed tables in print instead of tab hiding */
    .ar-tab-content {
        display: block !important;
        margin-top: 20px !important;
        page-break-inside: avoid !important;
    }
    .ar-tab-content h3 {
        display: block !important;
        font-size: 15px;
        margin-bottom: 10px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 5px;
    }
}
</style>

<div class="edu_admin_right ar-container">
    <?php if(!empty($student_data)):
        $sd = $student_data[0];
        // Calculate dynamic attendance rate
        $att_rate = ($total_attendance > 0) ? round(($attendance / $total_attendance) * 100, 1) : 0;
        // Calculate average video watch progress
        $total_videos = count($video_progress);
        $total_progress = 0;
        foreach($video_progress as $v) { $total_progress += (float)$v['progress_pct']; }
        $avg_video_progress = ($total_videos > 0) ? round($total_progress / $total_videos, 1) : 0;

        // Fetch student batches
        $join = array('batches',"batches.id = sudent_batchs.batch_id");
        $student_batch = $this->db_model->select_data('sudent_batchs.student_id,sudent_batchs.batch_id,batches.batch_name','sudent_batchs',array('student_id'=>$student_id),'','','',$join);
        $batch_names = [];
        if(!empty($student_batch)){
            foreach($student_batch as $b){
                $batch_names[] = $b['batch_name'];
            }
        }
        $batch_label = !empty($batch_names) ? implode(', ', $batch_names) : 'No Batch purchased';

        $img_url = nexedu_profile_avatar_url();
    ?>
    <!-- ════════ PDF EXPORT BUTTON ════════ -->
    <div class="ar-export-bar no-print">
        <span style="font-size:13px;color:#64748b;"><?php echo html_escape($sd['name']); ?>'s Academic Report</span>
        <button class="ar-btn-pdf" onclick="window.print();" id="ar-export-pdf-btn">
            <i class="fas fa-file-pdf"></i> Export as PDF
        </button>
    </div>

    <!-- ════════ PROFILE HEADER CARD ════════ -->
    <div class="ar-profile-card">
        <img src="<?php echo $img_url; ?>" class="ar-avatar" alt="Avatar">
        <div class="ar-profile-details">
            <h2 class="ar-profile-name"><?php echo html_escape($sd['name']); ?></h2>
            <div class="ar-profile-meta">
                <div class="ar-meta-item"><i class="fas fa-envelope"></i> <?php echo html_escape($sd['email']); ?></div>
                <div class="ar-meta-item"><i class="fas fa-phone"></i> <?php echo html_escape($sd['contact_no']); ?></div>
                <div class="ar-meta-item"><i class="fas fa-layer-group"></i> <strong>Batches:</strong> <?php echo html_escape($batch_label); ?></div>
                <div class="ar-meta-item"><i class="fas fa-calendar-alt"></i> <strong>Admitted:</strong> <?php echo html_escape($sd['admission_date']); ?></div>
            </div>
        </div>
    </div>

    <!-- ════════ KPI GRID ════════ -->
    <div class="ar-kpi-grid">
        <div class="ar-kpi-card">
            <div class="ar-kpi-icon" style="background:#e0f2fe;color:#0284c7;"><i class="fas fa-user-check"></i></div>
            <div>
                <div class="ar-kpi-value"><?php echo $attendance; ?> / <?php echo $total_attendance; ?></div>
                <div class="ar-kpi-label">Class Attendance (<?php echo $att_rate; ?>%)</div>
            </div>
        </div>
        <div class="ar-kpi-card">
            <div class="ar-kpi-icon" style="background:#ecfdf5;color:#059669;"><i class="fas fa-play-circle"></i></div>
            <div>
                <div class="ar-kpi-value"><?php echo $avg_video_progress; ?>%</div>
                <div class="ar-kpi-label">Avg Video Completion</div>
            </div>
        </div>
        <div class="ar-kpi-card">
            <div class="ar-kpi-icon" style="background:#faf5ff;color:#7c3aed;"><i class="fas fa-graduation-cap"></i></div>
            <div>
                <div class="ar-kpi-value"><?php echo $practice_result; ?> / <?php echo $total_practice_test; ?></div>
                <div class="ar-kpi-label">Practice Tests Taken</div>
            </div>
        </div>
        <div class="ar-kpi-card">
            <div class="ar-kpi-icon" style="background:#fef2f2;color:#dc2626;"><i class="fas fa-trophy"></i></div>
            <div>
                <div class="ar-kpi-value"><?php echo $mock_result; ?> / <?php echo $total_mock_test; ?></div>
                <div class="ar-kpi-label">Mock Tests Attempted</div>
            </div>
        </div>
    </div>

    <!-- ════════ ACADEMIC FILTER & CHART CARD ════════ -->
    <div class="row">
        <!-- Chart Section -->
        <div class="col-lg-8 col-12">
            <div class="ar-card">
                <div class="ar-card-title"><i class="fas fa-chart-bar"></i> Performance & Activity Overview</div>
                <div style="height:320px; position:relative;">
                    <canvas id="arPerformanceChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- Filter Card -->
        <div class="col-lg-4 col-12">
            <div class="ar-card" style="height: calc(100% - 28px);">
                <div class="ar-card-title"><i class="fas fa-filter"></i> Date Period Filter</div>
                <form method="POST">
                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold small text-muted">SELECT MONTH</label>
                        <select class="form-control" name="month">
                            <?php
                            for($i=1; $i<=12; $i++){
                                $sel = ($i == (int)$month) ? 'selected' : '';
                                $mnth = ($i<10)?'0'.$i:$i;
                                echo '<option value="'.$mnth.'" '.$sel.'>'.date("F",mktime(0,0,0,$mnth,10)).'</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold small text-muted">SELECT YEAR</label>
                        <select class="form-control" name="year">
                            <?php
                            for($j=2020; $j<=date('Y'); $j++){
                                $sel = ($j == (int)$year) ? 'selected' : '';
                                echo '<option value="'.$j.'" '.$sel.'>'.$j.'</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <?php if(!empty($student_batch)): ?>
                    <div class="form-group mb-4">
                        <label class="form-label font-weight-bold small text-muted">SELECT BATCH</label>
                        <select class="form-control" name="batch_id">
                            <?php foreach($student_batch as $batch):
                                $sel = ($batch['batch_id'] == $selected_batch_id) ? 'selected' : '';
                                echo '<option value="'.$batch['batch_id'].'" '.$sel.'>'.$batch['batch_name'].'</option>';
                            endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <button type="submit" name="filter_performance" class="edu_admin_btn w-100"><i class="fas fa-search"></i> Apply Filter</button>
                </form>
            </div>
        </div>
    </div>

    <!-- ════════ DETAILED METRICS TABS ════════ -->
    <div class="ar-card">
        <div class="ar-nav-tabs">
            <div class="ar-tab active" data-tab="video-tracker"><i class="fas fa-play-circle"></i> Video Progress (<?php echo $total_videos; ?>)</div>
            <div class="ar-tab" data-tab="mock-test"><i class="fas fa-trophy"></i> Mock Results (<?php echo count($mock_results_detailed); ?>)</div>
            <div class="ar-tab" data-tab="practice-test"><i class="fas fa-graduation-cap"></i> Practice Results (<?php echo count($practice_results_detailed); ?>)</div>
        </div>

        <!-- ─── TAB 1: VIDEO PROGRESS ─── -->
        <div class="ar-tab-content active" id="tab-video-tracker">
            <h3 class="print-only" style="display: none; font-size: 16px; font-weight: 700; margin-bottom: 12px; color: #0f172a;">Video Progress</h3>
            <div class="table-responsive">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Video Lecture Title</th>
                            <th>Subject</th>
                            <th>Watch Time</th>
                            <th>Completion Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($video_progress)):
                            foreach($video_progress as $vp):
                                $hrs = round((float)$vp['watch_seconds'] / 3600, 2);
                                $prog = round((float)$vp['progress_pct'], 1);
                        ?>
                        <tr>
                            <td class="font-weight-bold"><?php echo html_escape($vp['video_title'] ?: 'Untitled Lecture'); ?></td>
                            <td><span class="badge badge-light" style="font-size:12px;background:#f1f5f9;color:#475569;padding:6px 10px;"><?php echo html_escape($vp['subject_name'] ?: 'General'); ?></span></td>
                            <td><strong><?php echo $hrs; ?> Hrs</strong> watched</td>
                            <td style="width:200px;">
                                <div style="display:flex;justify-content:space-between;font-size:12px;font-weight:700;">
                                    <span><?php echo $prog; ?>%</span>
                                    <span><?php echo ($prog >= 90) ? 'Completed' : 'Watching'; ?></span>
                                </div>
                                <div class="progress-bar-container">
                                    <div class="progress-bar-fill" style="width:<?php echo $prog; ?>%; background:<?php echo ($prog >= 90) ? '#10b981' : 'var(--Primary-Color)'; ?>;"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">No video lecture progress found for this student.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ─── TAB 2: MOCK TEST RESULTS ─── -->
        <div class="ar-tab-content" id="tab-mock-test">
            <h3 class="print-only" style="display: none; font-size: 16px; font-weight: 700; margin-bottom: 12px; color: #0f172a;">Mock Exam Results</h3>
            <div class="table-responsive">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Mock Exam Name</th>
                            <th>Total Questions</th>
                            <th>Correct / Wrong</th>
                            <th>Percentage Score</th>
                            <th>Date Attempted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($mock_results_detailed)):
                            foreach($mock_results_detailed as $mr):
                                $pct = round((float)$mr['percentage'], 1);
                        ?>
                        <tr>
                            <td class="font-weight-bold"><?php echo html_escape($mr['exam_name']); ?></td>
                            <td><?php echo $mr['no_of_questions']; ?> Questions</td>
                            <td>
                                <span class="text-success font-weight-bold"><?php echo $mr['correct_ans']; ?> <i class="fas fa-check"></i></span>
                                <span class="mx-2">/</span>
                                <span class="text-danger font-weight-bold"><?php echo $mr['wrong_ans']; ?> <i class="fas fa-times"></i></span>
                            </td>
                            <td>
                                <strong style="font-size:15px; color:<?php echo ($pct >= 60) ? '#10b981' : '#ef4444'; ?>;"><?php echo $pct; ?>%</strong>
                            </td>
                            <td><?php echo date('d M Y, H:i', strtotime($mr['added_at'])); ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">No mock exam attempts recorded.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ─── TAB 3: PRACTICE TEST RESULTS ─── -->
        <div class="ar-tab-content" id="tab-practice-test">
            <h3 class="print-only" style="display: none; font-size: 16px; font-weight: 700; margin-bottom: 12px; color: #0f172a;">Practice Exam Results</h3>
            <div class="table-responsive">
                <table class="ar-table">
                    <thead>
                        <tr>
                            <th>Practice Exam Name</th>
                            <th>Correct / Wrong</th>
                            <th>Percentage Score</th>
                            <th>Date Attempted</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(!empty($practice_results_detailed)):
                            foreach($practice_results_detailed as $pr):
                                $pct = round((float)$pr['percentage'], 1);
                        ?>
                        <tr>
                            <td class="font-weight-bold"><?php echo html_escape($pr['exam_name']); ?></td>
                            <td>
                                <span class="text-success font-weight-bold"><?php echo $pr['correct_ans']; ?> <i class="fas fa-check"></i></span>
                                <span class="mx-2">/</span>
                                <span class="text-danger font-weight-bold"><?php echo $pr['wrong_ans']; ?> <i class="fas fa-times"></i></span>
                            </td>
                            <td>
                                <strong style="font-size:15px; color:<?php echo ($pct >= 60) ? '#10b981' : '#ef4444'; ?>;"><?php echo $pct; ?>%</strong>
                            </td>
                            <td><?php echo date('d M Y, H:i', strtotime($pr['added_at'])); ?></td>
                        </tr>
                        <?php endforeach; else: ?>
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">No practice exam attempts recorded.</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="ar-card text-center py-5">
        <h4 class="text-danger"><i class="fas fa-exclamation-triangle"></i> Student Record Not Found</h4>
        <p class="text-muted">Unable to load the academic profile for this student ID.</p>
    </div>
    <?php endif; ?>
</div>

<script>
window.addEventListener('load', function() {
    // ─── TABS TOGGLE FUNCTIONALITY ───
    document.querySelectorAll('.ar-tab').forEach(function(tab) {
        tab.addEventListener('click', function() {
            var target = this.dataset.tab;
            
            // Toggle active class on tabs
            document.querySelectorAll('.ar-tab').forEach(function(t) { t.classList.remove('active'); });
            this.classList.add('active');
            
            // Toggle active class on contents
            document.querySelectorAll('.ar-tab-content').forEach(function(content) {
                content.classList.remove('active');
            });
            document.getElementById('tab-' + target).classList.add('active');
        });
    });

    // ─── Chart.js Performance Bar Chart ───
    var ctx = document.getElementById('arPerformanceChart');
    if (ctx && typeof Chart !== 'undefined') {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: [
                    "Practice Papers (<?php echo (int)$total_practice_test; ?>)",
                    "Mock Tests (<?php echo (int)$total_mock_test; ?>)",
                    "Regular Class (<?php echo (int)$total_attendance; ?>)"
                ],
                datasets: [{
                    data: [
                        <?php echo (int)$practice_result; ?>,
                        <?php echo (int)$mock_result; ?>,
                        <?php echo (int)$attendance; ?>
                    ],
                    backgroundColor: [
                        'rgba(14, 165, 233, 0.8)',
                        'rgba(139, 92, 246, 0.8)',
                        'rgba(16, 185, 129, 0.8)'
                    ],
                    borderColor: [
                        '#0ea5e9',
                        '#8b5cf6',
                        '#10b981'
                    ],
                    borderWidth: 1.5,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.04)' },
                        ticks: { color: '#64748b' }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748b' }
                    }
                }
            }
        });
    }
});
</script>
</section>