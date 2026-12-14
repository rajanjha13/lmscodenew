<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.mcq-test-tile{border:1px solid #e2e8f0;border-radius:14px;padding:18px;background:#fff;box-shadow:0 2px 12px rgba(15,23,42,.05);margin-bottom:14px;display:flex;align-items:flex-start;gap:14px;}
.mcq-test-tile .tile-icon{width:48px;height:48px;border-radius:12px;background:var(--Primary-Color,#4d4a81);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.mcq-test-tile .tile-icon i{color:#fff;font-size:1.2rem;}
.tile-title{font-size:.97rem;font-weight:700;color:#0f172a;margin:0 0 4px;}
.tile-meta{font-size:.78rem;color:#64748b;}
.tile-status{display:inline-block;padding:2px 10px;border-radius:20px;font-size:.7rem;font-weight:700;text-transform:uppercase;margin-bottom:6px;}
.st-available{background:#dcfce7;color:#166534;}
.st-in-progress{background:#fef9c3;color:#854d0e;}
.st-submitted{background:#dbeafe;color:#1e40af;}
.btn-start-tile{background:var(--Primary-Color,#4d4a81);color:#fff;border:none;border-radius:8px;padding:8px 18px;font-size:.85rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;}
.btn-start-tile:hover{opacity:.88;color:#fff;text-decoration:none;}
.btn-result-tile{background:#e0e7ff;color:#3730a3;border:none;border-radius:8px;padding:8px 16px;font-size:.85rem;font-weight:700;cursor:pointer;text-decoration:none;display:inline-block;}
.btn-result-tile:hover{background:#c7d2fe;color:#3730a3;text-decoration:none;}
.type-tabs{display:flex;gap:8px;margin-bottom:20px;}
.type-tab{padding:7px 18px;border-radius:20px;border:1px solid #e2e8f0;background:#fff;font-size:.82rem;font-weight:600;cursor:pointer;transition:all .18s;}
.type-tab.active{background:var(--Primary-Color,#4d4a81);color:#fff;border-color:var(--Primary-Color,#4d4a81);}
</style>

<section class="edu_admin_content" style="max-width:860px;margin:0 auto;">
<div class="edu_admin_right sectionHolder">
<div class="edu_admin_informationdiv sectionHolder mb-3">
    <h3 style="font-size:1.2rem;font-weight:800;margin:0 0 4px;">MCQ Tests</h3>
    <p style="color:#64748b;font-size:.88rem;margin:0;">Available mock and practice tests for your batch.</p>
</div>
<div class="type-tabs">
    <div class="type-tab active" data-type="">All</div>
    <div class="type-tab" data-type="1">Mock Tests</div>
    <div class="type-tab" data-type="2">Practice Papers</div>
</div>
<div id="mcqTileList"><div style="text-align:center;padding:40px;color:#94a3b8;"><i class="fa fa-spinner fa-spin fa-2x mb-2 d-block"></i>Loading...</div></div>
</div>
</section>

<script>
var MCQ_AJAX = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_STU  = '<?php echo base_url("student/mcq/"); ?>';
var activeType = '';

function loadStudentTests(){
    $.ajax({ type:'POST', url:MCQ_AJAX+'student_tests',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{type:activeType}, dataType:'json',
        success:function(r){
            if(!r||r.status!=1){ $('#mcqTileList').html('<p class="text-danger text-center">'+((r&&r.msg)||'Error loading tests')+'</p>'); return; }
            var tests=r.tests||[];
            if(!tests.length){ $('#mcqTileList').html('<div style="text-align:center;padding:40px;color:#94a3b8;"><i class="fa fa-clipboard fa-2x d-block mb-2"></i>No tests available.</div>'); return; }
            var html='';
            tests.forEach(function(t){
                var typeLbl=t.type==1?'Mock Test':'Practice';
                var typeColor=t.type==1?'#e0e7ff':'#dcfce7';
                var typeTextColor=t.type==1?'#3730a3':'#166534';
                var statusHtml='';
                var actionHtml='';
                if(t.attempt_status==='SUBMITTED'){
                    statusHtml='<span class="tile-status st-submitted">Submitted</span>';
                    actionHtml='<a href="'+MCQ_STU+'result/'+t.attempt_id+'" class="btn-result-tile"><i class="fa fa-chart-bar mr-1"></i>View Result</a>';
                } else if(t.attempt_status==='IN_PROGRESS'){
                    statusHtml='<span class="tile-status st-in-progress">In Progress</span>';
                    actionHtml='<a href="'+MCQ_STU+'take/'+t.id+'" class="btn-start-tile"><i class="fa fa-play mr-1"></i>Resume</a>';
                } else {
                    statusHtml='<span class="tile-status st-available">Available</span>';
                    actionHtml='<a href="'+MCQ_STU+'take/'+t.id+'" class="btn-start-tile"><i class="fa fa-play mr-1"></i>Start Test</a>';
                }
                html += '<div class="mcq-test-tile">'
                    +'<div class="tile-icon"><i class="fa fa-'+(t.type==1?'clock-o':'edit')+'"></i></div>'
                    +'<div style="flex:1;">'
                    +'<div style="display:flex;align-items:center;gap:6px;margin-bottom:4px;">'
                    +statusHtml
                    +'<span class="tile-status" style="background:'+typeColor+';color:'+typeTextColor+';">'+typeLbl+'</span>'
                    +'</div>'
                    +'<div class="tile-title">'+t.title+'</div>'
                    +'<div class="tile-meta">'
                    +'<i class="fa fa-list-ol mr-1"></i>'+t.question_count+' questions &nbsp;|&nbsp;'
                    +'<i class="fa fa-clock mr-1"></i>'+Math.round(t.duration_seconds/60)+' min'
                    +(t.topic_name?' &nbsp;|&nbsp; <i class="fa fa-tag mr-1"></i>'+t.topic_name:'')
                    +'</div>'
                    +'</div>'
                    +'<div class="ml-auto pl-2">'+actionHtml+'</div>'
                    +'</div>';
            });
            $('#mcqTileList').html(html);
        },
        error:function(){ $('#mcqTileList').html('<p class="text-danger text-center">Request failed.</p>'); }
    });
}

window.addEventListener('load', function(){
    $(document).on('click','.type-tab',function(){
        $('.type-tab').removeClass('active');
        $(this).addClass('active');
        activeType=$(this).data('type');
        loadStudentTests();
    });
    loadStudentTests();
});
</script>
