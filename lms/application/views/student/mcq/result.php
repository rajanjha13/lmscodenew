<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
.res-hero{background:linear-gradient(135deg,#1a237e 0%,#1565c0 60%,#0277bd 100%);border-radius:16px;padding:28px;color:#fff;text-align:center;margin-bottom:24px;}
.score-ring{width:130px;height:130px;border-radius:50%;border:6px solid rgba(255,255,255,.3);display:flex;align-items:center;justify-content:center;margin:0 auto 14px;flex-direction:column;}
.score-ring .pct{font-size:2rem;font-weight:900;line-height:1;}
.score-ring .pct-lbl{font-size:.72rem;opacity:.85;margin-top:2px;}
.res-stat{background:rgba(255,255,255,.15);border-radius:10px;padding:10px 14px;min-width:100px;text-align:center;}
.res-stat .val{font-size:1.3rem;font-weight:800;}
.res-stat .lbl{font-size:.68rem;opacity:.85;}
.q-rev-card{border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:12px;background:#fff;}
.q-rev-card.correct{border-left:4px solid #22c55e;}
.q-rev-card.wrong{border-left:4px solid #ef4444;}
.q-rev-card.unanswered{border-left:4px solid #94a3b8;}
.opt-tag{display:inline-block;padding:2px 10px;border-radius:20px;font-size:.73rem;font-weight:700;margin-top:4px;}
.opt-correct{background:#dcfce7;color:#166534;}
.opt-wrong{background:#fee2e2;color:#991b1b;}
.opt-selected{background:#dbeafe;color:#1e40af;}
</style>

<section class="edu_admin_content" style="max-width:860px;margin:0 auto;">
<div class="edu_admin_informationdiv sectionHolder">

<div id="resultLoading" style="text-align:center;padding:60px;color:#94a3b8;">
    <i class="fa fa-spinner fa-spin fa-2x mb-2"></i><br>Loading result...
</div>

<div id="resultBody" style="display:none;">

<!-- Hero score card -->
<div class="res-hero" id="resHero">
    <div class="score-ring" id="scoreRing">
        <div class="pct" id="resPct">—</div>
        <div class="pct-lbl">Score</div>
    </div>
    <h3 id="resTitle" style="margin:0 0 6px;font-size:1.25rem;font-weight:800;"></h3>
    <div style="opacity:.85;font-size:.88rem;" id="resSubtitle"></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;justify-content:center;margin-top:16px;" id="resStats"></div>
</div>

<!-- Filter row -->
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px;">
    <button class="btn btn-sm btn-primary qfilter active" data-filter="all">All</button>
    <button class="btn btn-sm btn-outline-success qfilter" data-filter="correct">Correct</button>
    <button class="btn btn-sm btn-outline-danger qfilter" data-filter="wrong">Wrong</button>
    <button class="btn btn-sm btn-outline-secondary qfilter" data-filter="unanswered">Unanswered</button>
</div>

<!-- Question review -->
<div id="qReviewList"></div>

<div class="text-center mt-4 mb-4">
    <a href="<?php echo base_url('student/my-course'); ?>" class="btn btn-outline-primary"><i class="fa fa-list mr-1"></i>Back to My Course</a>
</div>

</div><!-- /#resultBody -->
</div>
</section>

<script>
var MCQ_AJAX    = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_ATT_ID  = <?php echo (int)($attempt_id ?? 0); ?>;
var allQReview  = [];

function loadResult(){
    $.ajax({ type:'POST', url:MCQ_AJAX+'result',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{attempt_id:MCQ_ATT_ID}, dataType:'json',
        success:function(r){
            $('#resultLoading').hide();
            if(!r||r.status!=1){ $('#resultBody').show().find('#qReviewList').html('<p class="text-danger">'+( r.msg||'Result not available')+'</p>'); return; }
            var att=r.attempt, test=r.test;
            var pct = parseFloat(r.percentage)||0;

            // Ring colour by score
            var ringBg = pct>=75?'#22c55e':pct>=40?'#f59e0b':'#ef4444';
            $('#scoreRing').css('border-color',ringBg);
            $('#resPct').text(pct.toFixed(1)+'%').css('color',ringBg);
            $('#resTitle').text(test.title);
            var verdict = pct>=75?'Great job!':pct>=40?'Keep practising!':'Better luck next time.';
            $('#resSubtitle').text(verdict);
            $('#resStats').html(
                '<div class="res-stat"><div class="val">'+att.score+'</div><div class="lbl">Score</div></div>'
                +'<div class="res-stat"><div class="val">'+att.correct_count+'</div><div class="lbl">Correct</div></div>'
                +'<div class="res-stat"><div class="val">'+att.incorrect_count+'</div><div class="lbl">Wrong</div></div>'
                +'<div class="res-stat"><div class="val">'+att.unanswered_count+'</div><div class="lbl">Skipped</div></div>'
                +'<div class="res-stat"><div class="val">'+Math.floor(att.time_taken_secs/60)+'m</div><div class="lbl">Time</div></div>'
            );

            allQReview = r.q_review || [];
            renderReview('all');
            $('#resultBody').show();
        },
        error:function(){ $('#resultLoading').hide(); $('#resultBody').show().find('#qReviewList').html('<p class="text-danger">Request failed.</p>'); }
    });
}

function renderReview(filter){
    var list = allQReview;
    if(filter==='correct')    list = list.filter(function(q){return q.is_correct;});
    else if(filter==='wrong') list = list.filter(function(q){return q.selected_key&&!q.is_correct;});
    else if(filter==='unanswered') list = list.filter(function(q){return !q.selected_key;});

    var html='';
    list.forEach(function(q,i){
        var cls = q.is_correct?'correct':(!q.selected_key?'unanswered':'wrong');
        html += '<div class="q-rev-card '+cls+'">'
            +'<div style="font-size:.75rem;text-transform:uppercase;font-weight:700;color:#94a3b8;margin-bottom:4px;">'
            +(q.section_name?q.section_name+' &bull; ':'')+'Q'+(i+1)+'</div>'
            +'<div style="font-size:.93rem;font-weight:600;color:#0f172a;margin-bottom:8px;">'+q.question+'</div>';
        if(q.image_url){ html+='<img src="<?php echo base_url(); ?>'+q.image_url+'" style="max-width:200px;border-radius:6px;margin-bottom:8px;">'; }
        // Show all options
        ['A','B','C','D'].forEach(function(k){
            var optTxt = q.options[k]||'';
            var tag='';
            if(k===q.correct_key){ tag='<span class="opt-tag opt-correct">✓ Correct</span>'; }
            else if(k===q.selected_key && !q.is_correct){ tag='<span class="opt-tag opt-wrong">✗ Your answer</span>'; }
            html += '<div style="display:flex;align-items:flex-start;gap:8px;margin-bottom:4px;">'
                +'<span style="font-weight:700;min-width:20px;">'+k+'.</span>'
                +'<span>'+optTxt+' '+tag+'</span></div>';
        });
        if(!q.selected_key){ html+='<div style="font-size:.78rem;color:#94a3b8;margin-top:4px;">Not answered — correct was <strong>'+q.correct_key+'</strong></div>'; }
        html += '</div>';
    });
    if(!html) html='<p class="text-muted text-center py-4">No questions in this category.</p>';
    $('#qReviewList').html(html);
}

window.addEventListener('load', function(){
    $(document).on('click','.qfilter',function(){
        $('.qfilter').removeClass('active btn-primary').addClass('btn-outline-secondary');
        $(this).removeClass('btn-outline-secondary btn-outline-success btn-outline-danger').addClass('active btn-primary');
        renderReview($(this).data('filter'));
    });
    loadResult();
});
</script>
