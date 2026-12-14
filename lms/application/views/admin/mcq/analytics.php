<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.ana-stat{border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;background:#fff;text-align:center;}
.ana-stat .val{font-size:1.6rem;font-weight:800;color:#0f172a;}
.ana-stat .lbl{font-size:.73rem;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-top:2px;}
.q-row-card{border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:10px;background:#fff;}
.q-row-card .q-txt{font-size:.88rem;font-weight:600;color:#1e293b;margin-bottom:6px;}
.pct-bar{height:8px;border-radius:4px;background:#e2e8f0;overflow:hidden;margin-bottom:4px;}
.pct-bar-fill{height:100%;background:var(--Primary-Color,#4d4a81);border-radius:4px;transition:width .4s;}
.leader-row{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;border:1px solid #e2e8f0;margin-bottom:8px;background:#fff;}
.leader-rank{width:28px;height:28px;border-radius:50%;background:#f1f5f9;text-align:center;line-height:28px;font-weight:800;font-size:.78rem;flex-shrink:0;}
.leader-rank.gold{background:#fef9c3;color:#854d0e;}
.leader-rank.silver{background:#f1f5f9;color:#475569;}
.leader-rank.bronze{background:#fef2e4;color:#92400e;}
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder">
<div class="edu_admin_informationdiv sectionHolder">

<div class="d-flex align-items-center mb-3">
    <a href="<?php echo base_url('admin/mcq'); ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left mr-1"></i>All Tests</a>
    <div class="ml-3">
        <div style="font-size:.72rem;text-transform:uppercase;color:#64748b;font-weight:700;">Analytics</div>
        <h4 style="margin:0;font-weight:800;"><?php echo html_escape($test['title']); ?></h4>
    </div>
    <button class="btn btn-sm btn-outline-primary ml-auto" id="anaLoadBtn"><i class="fa fa-sync mr-1"></i>Load Analytics</button>
</div>

<!-- Summary cards -->
<div class="row mb-4" id="anaSummaryRow">
    <div class="col-6 col-md-2 mb-3"><div class="ana-stat"><div class="val" id="anaTotal">—</div><div class="lbl">Attempts</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ana-stat"><div class="val" id="anaSubmitted">—</div><div class="lbl">Submitted</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ana-stat"><div class="val" id="anaAvgPct">—</div><div class="lbl">Avg Score %</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ana-stat"><div class="val" id="anaTop">—</div><div class="lbl">Top Score</div></div></div>
    <div class="col-6 col-md-2 mb-3"><div class="ana-stat"><div class="val" id="anaFlagged">—</div><div class="lbl">Flagged</div></div></div>
</div>

<div class="row">
<!-- Question difficulty breakdown -->
<div class="col-lg-7 mb-4">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid #f0f4f8;font-weight:700;font-size:.95rem;">Per-Question Accuracy</div>
        <div style="padding:14px 18px;" id="anaQRows"><p class="text-muted text-center py-3">Click "Load Analytics" above.</p></div>
    </div>
</div>
<!-- Leaderboard -->
<div class="col-lg-5 mb-4">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        <div style="padding:14px 18px;border-bottom:1px solid #f0f4f8;font-weight:700;font-size:.95rem;">Top 10 Students</div>
        <div style="padding:14px 18px;" id="anaLeaders"><p class="text-muted text-center py-3">—</p></div>
    </div>
</div>
</div>

<div class="row">
<!-- In Progress Students -->
<div class="col-lg-6 mb-4">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;max-height:400px;overflow-y:auto;">
        <div style="padding:14px 18px;border-bottom:1px solid #f0f4f8;font-weight:700;font-size:.95rem;position:sticky;top:0;background:#fff;z-index:10;">Incomplete Attempts</div>
        <div style="padding:14px 18px;" id="anaInProgress"><p class="text-muted text-center py-3">—</p></div>
    </div>
</div>
<!-- Not Attempted Students -->
<div class="col-lg-6 mb-4">
    <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;max-height:400px;overflow-y:auto;">
        <div style="padding:14px 18px;border-bottom:1px solid #f0f4f8;font-weight:700;font-size:.95rem;position:sticky;top:0;background:#fff;z-index:10;">Not Attempted</div>
        <div style="padding:14px 18px;" id="anaNotAttempted"><p class="text-muted text-center py-3">—</p></div>
    </div>
</div>
</div>

<!-- Proctoring Logs & Attempts -->
<div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:20px;">
    <div style="padding:14px 18px;border-bottom:1px solid #f0f4f8;font-weight:700;font-size:.95rem;">All Exam Attempts & Anti-Cheat Logs</div>
    <div style="padding:18px;overflow-x:auto;">
        <table class="table table-hover table-striped mb-0" style="font-size:.85rem;">
            <thead>
                <tr>
                    <th>Student Name</th>
                    <th>Started At</th>
                    <th>Status</th>
                    <th>Violations Count</th>
                    <th>Submit Reason / End Method</th>
                    <th>Score / Marks</th>
                    <th>Anti-Cheat Media</th>
                </tr>
            </thead>
            <tbody id="anaAttemptsTable">
                <tr><td colspan="7" class="text-center text-muted py-3">Click "Load Analytics" to view attempts.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Chart area -->
<div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:18px;margin-bottom:20px;">
    <canvas id="anaChart" height="80"></canvas>
</div>

<!-- Proctoring Modal -->
<div class="modal fade" id="proctorModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 10px 25px rgba(0,0,0,.15);">
            <div class="modal-header" style="border-bottom:1px solid #f0f4f8;padding:16px 20px;">
                <h5 class="modal-title" style="font-weight:800;color:#0f172a;" id="proctorModalTitle">Anti-Cheat Proctoring Logs</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding:20px;max-height:550px;overflow-y:auto;" id="proctorModalBody">
                <!-- Content injected dynamically -->
            </div>
        </div>
    </div>
</div>

</div></div></section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
var MCQ_AJAX  = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_TEST_ID = <?php echo (int)$test['id']; ?>;
var anaChart = null;

function escapeJsString(str) {
    return str ? str.replace(/'/g, "\\'") : '';
}

window.viewProctoringLogs = function(attemptId, studentName) {
    var vList = (window._examViolations && window._examViolations[attemptId]) || [];
    var html = '<div style="font-size:.85rem;">';
    
    html += '<p>Detailed proctoring violations recorded for student <b>' + studentName + '</b> during this test attempt:</p>';
    
    if (vList.length === 0) {
        html += '<p class="text-center text-muted py-4">No violations logs with screenshots found.</p>';
    } else {
        html += '<div class="list-group">';
        vList.forEach(function(v, idx) {
            var label = v.violation_type.replace('_', ' ').toUpperCase();
            var time = v.created_at;
            var imgHtml = '';
            
            if (v.screenshot_path) {
                var url = '<?php echo base_url(); ?>' + v.screenshot_path;
                imgHtml = '<div style="margin-top:10px;">'
                    + '<a href="' + url + '" target="_blank" title="Click to view full size">'
                    + '<img src="' + url + '" style="max-width:100%; max-height:300px; border-radius:8px; border:2px solid #ef4444; box-shadow:0 3px 6px rgba(0,0,0,.08);" />'
                    + '</a>'
                    + '<div style="font-size:.7rem;color:#64748b;margin-top:4px;"><i class="fa fa-info-circle mr-1"></i>Webcam screenshot captured at exact second of violation (Click image to open full size).</div>'
                    + '</div>';
            } else {
                imgHtml = '<div class="text-muted mt-2" style="font-size:.75rem;font-style:italic;"><i class="fa fa-exclamation-triangle mr-1"></i>No camera screenshot captured for this type of violation (e.g. user left tab or full-screen).</div>';
            }
            
            html += '<div class="list-group-item" style="border-radius:10px;margin-bottom:12px;border:1px solid #fee2e2;background:#fff5f5;padding:14px 16px;">'
                + '<div class="d-flex align-items-center justify-content-between">'
                + '<span class="badge badge-danger" style="font-size:.8rem;padding:5px 10px;font-weight:700;">' + (idx+1) + '. ' + label + '</span>'
                + '<span style="font-size:.73rem;color:#64748b;font-weight:600;"><i class="fa fa-clock-o mr-1"></i>' + time + '</span>'
                + '</div>'
                + imgHtml
                + '</div>';
        });
        html += '</div>';
    }
    
    html += '</div>';
    
    $('#proctorModalTitle').text('Proctoring Screenshots — ' + studentName);
    $('#proctorModalBody').html(html);
    $('#proctorModal').modal('show');
};

function loadAnalytics(){
    $('#anaLoadBtn').prop('disabled',true).html('<i class="fa fa-spinner fa-spin mr-1"></i>Loading...');
    $.ajax({ type:'POST', url:MCQ_AJAX+'analytics',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:MCQ_TEST_ID}, dataType:'json',
        success:function(r){
            $('#anaLoadBtn').prop('disabled',false).html('<i class="fa fa-sync mr-1"></i>Refresh');
            if(!r||r.status!=1){toastr.error(r.msg||'Error');return;}
            var d=r.data, s=d.summary||{};
            $('#anaTotal').text(s.total_attempts||0);
            $('#anaSubmitted').text(s.submitted||0);
            $('#anaAvgPct').text((s.avg_pct||0)+'%');
            $('#anaTop').text(s.top_score||0);
            $('#anaFlagged').text(s.flagged||0);

            // Q rows
            var qhtml='';
            (d.q_stats||[]).forEach(function(q,i){
                var pct = q.total_ans>0 ? Math.round((q.correct_ans/q.total_ans)*100) : 0;
                var color = pct>=70?'#22c55e':pct>=40?'#f59e0b':'#ef4444';
                qhtml += '<div class="q-row-card">'
                    +'<div class="q-txt">Q'+(i+1)+': '+q.question_text.substring(0,80)+(q.question_text.length>80?'...':'')+'</div>'
                    +'<div class="pct-bar"><div class="pct-bar-fill" style="width:'+pct+'%;background:'+color+';"></div></div>'
                    +'<div style="font-size:.73rem;color:#64748b;">'+q.correct_ans+'/'+q.total_ans+' correct ('+pct+'%) &nbsp;|&nbsp; '+q.marks+' marks</div>'
                    +'</div>';
            });
            $('#anaQRows').html(qhtml||'<p class="text-muted text-center">No attempts yet.</p>');

            // Leaderboard
            var lhtml='';
            var ranks=['gold','silver','bronze'];
            (d.leaders||[]).forEach(function(l,i){
                var cls = i<3?ranks[i]:'';
                var mins = Math.floor((l.time_taken_secs||0)/60);
                lhtml += '<div class="leader-row">'
                    +'<div class="leader-rank '+cls+'">'+(i+1)+'</div>'
                    +'<div style="flex:1;"><div style="font-weight:700;font-size:.88rem;">'+l.student_name+'</div>'
                    +'<div style="font-size:.73rem;color:#64748b;">'+l.score+' / '+l.max_score+' marks &nbsp;&bull;&nbsp; '+mins+' min</div></div>'
                    +'<div style="font-weight:800;color:var(--Primary-Color,#4d4a81);">'+l.pct+'%</div>'
                    +'</div>';
            });
            $('#anaLeaders').html(lhtml||'<p class="text-muted text-center">No submissions yet.</p>');

            // In Progress
            var iphtml='';
            (d.in_progress||[]).forEach(function(l,i){
                iphtml += '<div class="leader-row">'
                    +'<div style="flex:1;"><div style="font-weight:700;font-size:.88rem;">'+l.student_name+'</div>'
                    +'<div style="font-size:.73rem;color:#64748b;">Started: '+l.started_at+' &nbsp;&bull;&nbsp; Violations: '+l.violation_count+'</div></div>'
                    +'</div>';
            });
            $('#anaInProgress').html(iphtml||'<p class="text-muted text-center">No incomplete attempts.</p>');

            // Not Attempted
            var nahtml='';
            (d.not_attempted||[]).forEach(function(l,i){
                nahtml += '<div class="leader-row">'
                    +'<div style="flex:1;"><div style="font-weight:700;font-size:.88rem;">'+l.student_name+'</div>'
                    +'<div style="font-size:.73rem;color:#64748b;">Enrollment ID: '+l.enrollment_id+'</div></div>'
                    +'</div>';
            });
            $('#anaNotAttempted').html(nahtml||'<p class="text-muted text-center">All assigned students have attempted the test.</p>');

            // Attempts and Proctoring Logs
            var athtml = '';
            var violationMap = {}; // attempt_id => array of violations
            (d.violations||[]).forEach(function(v){
                if(!violationMap[v.attempt_id]) violationMap[v.attempt_id] = [];
                violationMap[v.attempt_id].push(v);
            });
            window._examViolations = violationMap;

            (d.attempts||[]).forEach(function(a){
                var vCount = parseInt(a.violation_count) || 0;
                var vBadge = vCount > 0 
                    ? '<span class="badge badge-danger" style="font-size:.78rem;padding:4px 8px;">'+vCount+' violations</span>'
                    : '<span class="badge badge-success" style="font-size:.78rem;padding:4px 8px;">Safe (0)</span>';
                
                var statusBadge = a.status === 'SUBMITTED'
                    ? '<span class="badge badge-primary">Submitted</span>'
                    : '<span class="badge badge-warning">In Progress</span>';
                
                var scoreStr = a.status === 'SUBMITTED'
                    ? '<b>'+a.score+'</b> / '+a.max_score
                    : '—';
                
                var viewBtn = vCount > 0
                    ? '<button class="btn btn-xs btn-outline-danger" onclick="viewProctoringLogs('+a.id+', \''+escapeJsString(a.student_name)+'\')"><i class="fa fa-eye mr-1"></i>View Logs</button>'
                    : '<button class="btn btn-xs btn-outline-secondary" disabled><i class="fa fa-eye mr-1"></i>No Logs</button>';

                var reason = a.submit_reason ? a.submit_reason.replace('_',' ').toUpperCase() : 'MANUAL';
                if (a.status !== 'SUBMITTED') reason = 'IN PROGRESS';

                athtml += '<tr>'
                    +'<td><b>'+a.student_name+'</b></td>'
                    +'<td>'+a.started_at+'</td>'
                    +'<td>'+statusBadge+'</td>'
                    +'<td>'+vBadge+'</td>'
                    +'<td><code style="font-size:.78rem;font-weight:700;">'+reason+'</code></td>'
                    +'<td>'+scoreStr+'</td>'
                    +'<td>'+viewBtn+'</td>'
                    +'</tr>';
            });
            $('#anaAttemptsTable').html(athtml || '<tr><td colspan="7" class="text-center text-muted py-3">No attempts found for this test.</td></tr>');

            // Chart
            var labels = (d.q_stats||[]).map(function(q,i){return 'Q'+(i+1);});
            var vals   = (d.q_stats||[]).map(function(q){return q.total_ans>0?Math.round((q.correct_ans/q.total_ans)*100):0;});
            if(anaChart){ anaChart.destroy(); }
            var ctx = document.getElementById('anaChart').getContext('2d');
            anaChart = new Chart(ctx,{
                type:'bar',
                data:{
                    labels:labels,
                    datasets:[{
                        label:'% Students who got it correct',
                        data:vals,
                        backgroundColor:vals.map(function(v){return v>=70?'rgba(34,197,94,.7)':v>=40?'rgba(245,158,11,.7)':'rgba(239,68,68,.7)';}),
                        borderRadius:6,
                    }]
                },
                options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,max:100,ticks:{callback:function(v){return v+'%';}}}}}
            });
        },
        error:function(){ $('#anaLoadBtn').prop('disabled',false).html('<i class="fa fa-sync mr-1"></i>Refresh'); toastr.error('Request failed'); }
    });
}

window.addEventListener('load', function(){
    $('#anaLoadBtn').on('click', loadAnalytics);
    loadAnalytics();
});
</script>
