<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<style>
/* ── MCQ Manager Styles ── */
.mcq-hero{background:linear-gradient(135deg,#1a237e 0%,#1565c0 55%,#0277bd 100%);border-radius:16px;padding:28px 28px 22px;color:#fff;margin-bottom:24px;box-shadow:0 10px 32px rgba(13,71,161,.22);}
.mcq-hero h2{margin:0 0 6px;font-size:1.5rem;font-weight:800;color:#ffffff !important;}
.mcq-hero p{margin:0;opacity:.9;font-size:.93rem;color:#e2e8f0;}
.mcq-stat-row{display:flex;gap:16px;flex-wrap:wrap;margin-top:18px;}
.mcq-stat{background:rgba(255,255,255,.18);border-radius:10px;padding:10px 20px;min-width:110px;text-align:center;}
.mcq-stat .val{font-size:1.6rem;font-weight:800;line-height:1;}
.mcq-stat .lbl{font-size:.72rem;opacity:.85;margin-top:2px;}
.mcq-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 4px 18px rgba(15,23,42,.06);margin-bottom:20px;overflow:hidden;}
.mcq-card-header{padding:14px 18px 12px;border-bottom:1px solid #f0f4f8;display:flex;align-items:center;justify-content:space-between;}
.mcq-card-header h4{margin:0;font-size:1rem;font-weight:700;color:#0f172a;}
.mcq-card-body{padding:18px;}
.mcq-step-bar{display:flex;gap:0;margin-bottom:24px;border-radius:10px;overflow:hidden;border:1px solid #e2e8f0;}
.mcq-step{flex:1;padding:10px 8px;text-align:center;font-size:.78rem;font-weight:600;background:#f8fafc;color:#64748b;cursor:pointer;border-right:1px solid #e2e8f0;transition:background .2s;}
.mcq-step:last-child{border-right:none;}
.mcq-step.active{background:var(--Primary-Color,#4d4a81);color:#fff;}
.mcq-step.done{background:#dcfce7;color:#166534;}
.form-label-sm{font-size:.78rem;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:6px;display:block;}
.btn-mcq-primary{background:var(--Primary-Color,#4d4a81);color:#fff;border:none;border-radius:8px;padding:9px 20px;font-size:.9rem;font-weight:600;cursor:pointer;transition:opacity .18s;}
.btn-mcq-primary:hover{opacity:.88;}
.btn-mcq-outline{background:#fff;color:var(--Primary-Color,#4d4a81);border:2px solid var(--Primary-Color,#4d4a81);border-radius:8px;padding:7px 18px;font-size:.9rem;font-weight:600;cursor:pointer;transition:all .18s;}
.btn-mcq-outline:hover{background:var(--Primary-Color,#4d4a81);color:#fff;}
.mcq-test-card{border:1px solid #e2e8f0;border-radius:12px;padding:14px 16px;margin-bottom:12px;background:#fff;display:flex;align-items:flex-start;gap:12px;transition:box-shadow .18s;}
.mcq-test-card:hover{box-shadow:0 4px 16px rgba(0,0,0,.10);}
.mcq-test-card .tc-badge{display:inline-block;padding:2px 10px;border-radius:20px;font-size:.7rem;font-weight:700;text-transform:uppercase;}
.badge-draft{background:#fef9c3;color:#854d0e;}
.badge-published{background:#dcfce7;color:#166534;}
.tc-title{font-weight:700;color:#0f172a;font-size:.95rem;margin:0 0 4px;}
.tc-meta{font-size:.78rem;color:#64748b;}
.tc-actions a,.tc-actions button{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:8px;border:1.5px solid;font-size:.9rem;cursor:pointer;text-decoration:none;transition:all .18s;}
.tc-actions a:hover,.tc-actions button:hover{opacity:.82;transform:scale(1.08);}
.tc-btn-builder{background:#e0f2fe;color:#0369a1;border-color:#7dd3fc;}
.tc-btn-analytics{background:#ede9fe;color:#6d28d9;border-color:#c4b5fd;}
.tc-btn-toggle-pub{background:#dcfce7;color:#15803d;border-color:#86efac;}
.tc-btn-toggle-draft{background:#fef9c3;color:#a16207;border-color:#fde047;}
.tc-btn-delete{background:#fee2e2;color:#b91c1c;border-color:#fca5a5;}
.mcq-empty{text-align:center;padding:40px 20px;color:#94a3b8;}
.mcq-empty i{font-size:2.5rem;display:block;margin-bottom:12px;}
#mcqWizardOverlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center;}
#mcqWizardOverlay.show{display:flex;}
.mcq-wizard-modal{background:#fff;border-radius:18px;width:96%;max-width:680px;max-height:90vh;overflow-y:auto;box-shadow:0 24px 64px rgba(0,0,0,.22);}
.mcq-wizard-head{padding:18px 22px 14px;border-bottom:1px solid #f0f4f8;display:flex;align-items:center;justify-content:space-between;}
.mcq-wizard-head h3{margin:0;font-size:1.1rem;font-weight:800;}
.mcq-wizard-body{padding:22px;}
.mcq-wizard-foot{padding:14px 22px;border-top:1px solid #f0f4f8;display:flex;justify-content:flex-end;gap:10px;}
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder">
<div class="edu_admin_informationdiv sectionHolder mb-2">

<!-- Hero -->
<div class="mcq-hero">
    <h2><i class="fa fa-tasks mr-2"></i> MCQ Test Manager</h2>
    <p>Create batch-linked mock &amp; practice tests with multi-section support, question images, and anti-cheat protection.</p>
    <div class="mcq-stat-row">
        <?php $s = $stats ?? []; ?>
        <div class="mcq-stat"><div class="val"><?php echo (int)($s['total_tests']??0); ?></div><div class="lbl">Total Tests</div></div>
        <div class="mcq-stat"><div class="val"><?php echo (int)($s['published']??0); ?></div><div class="lbl">Published</div></div>
        <div class="mcq-stat"><div class="val"><?php echo (int)($s['drafts']??0); ?></div><div class="lbl">Drafts</div></div>
        <div class="mcq-stat"><div class="val"><?php echo (int)($s['total_attempts']??0); ?></div><div class="lbl">Attempts</div></div>
    </div>
</div>

<!-- Controls row -->
<div class="d-flex align-items-center mb-3 flex-wrap gap-2">
    <button class="btn-mcq-primary" id="mcqOpenWizardBtn"><i class="fa fa-plus mr-1"></i> New Test</button>
    <div class="ml-auto d-flex gap-2 flex-wrap">
        <select id="mcqFilterBatch" class="form-control" style="max-width:180px;">
            <option value="">All batches</option>
            <?php foreach($batches as $b): ?>
            <option value="<?php echo $b['id']; ?>"><?php echo html_escape($b['batch_name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="mcqFilterStatus" class="form-control" style="max-width:160px;">
            <option value="">All status</option>
            <option value="PUBLISHED">Published</option>
            <option value="DRAFT">Draft</option>
        </select>
        <button class="btn-mcq-outline" id="mcqFilterBtn"><i class="fa fa-search"></i> Filter</button>
    </div>
</div>

<!-- Test list -->
<div id="mcqTestList"><div class="mcq-empty"><i class="fa fa-clipboard-list"></i>Loading tests...</div></div>

</div><!-- /.edu_admin_informationdiv -->
</div><!-- /.edu_admin_right -->
</section>

<!-- ── Wizard Modal ── -->
<div id="mcqWizardOverlay">
<div class="mcq-wizard-modal">
    <div class="mcq-wizard-head">
        <h3 id="mcqWizardTitle">Create New Test</h3>
        <button type="button" id="mcqWizardClose" style="background:none;border:none;font-size:1.4rem;cursor:pointer;color:#64748b;">&times;</button>
    </div>
    <div class="mcq-wizard-body">
        <!-- Progress bar -->
        <div class="mcq-step-bar mb-4">
            <div class="mcq-step active" data-step="1">1. Batch &amp; Subject</div>
            <div class="mcq-step" data-step="2">2. Topic</div>
            <div class="mcq-step" data-step="3">3. Test Details</div>
            <div class="mcq-step" data-step="4">4. Settings</div>
        </div>

        <!-- Step 1 -->
        <div id="wizStep1">
            <div class="row">
                <div class="col-md-6">
                    <label class="form-label-sm">Batch <sup class="text-danger">*</sup></label>
                    <select id="wBatch" class="form-control">
                        <option value="">Select Batch</option>
                        <?php foreach($batches as $b): ?>
                        <option value="<?php echo $b['id']; ?>"><?php echo html_escape($b['batch_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mt-3 mt-md-0">
                    <label class="form-label-sm">Subject <sup class="text-danger">*</sup></label>
                    <select id="wSubject" class="form-control">
                        <option value="">Select Batch first</option>
                    </select>
                </div>
                <div class="col-md-6 mt-3">
                    <label class="form-label-sm">Test Type <sup class="text-danger">*</sup></label>
                    <select id="wType" class="form-control">
                        <option value="2">Practice Paper (anytime)</option>
                        <option value="1">Mock Test (scheduled)</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Step 2 -->
        <div id="wizStep2" style="display:none;">
            <label class="form-label-sm">Topic <sup class="text-danger">*</sup></label>
            <select id="wTopic" class="form-control mb-2">
                <option value="">Select topic</option>
                <option value="__new__">+ Create new topic...</option>
            </select>
            <div id="wTopicNewRow" style="display:none;" class="input-group mt-2">
                <input type="text" id="wTopicName" class="form-control" placeholder="New topic name">
                <div class="input-group-append">
                    <button class="btn btn-outline-primary" type="button" id="wTopicSaveBtn">Save Topic</button>
                </div>
            </div>
        </div>

        <!-- Step 3 -->
        <div id="wizStep3" style="display:none;">
            <div class="row">
                <div class="col-12 mb-3">
                    <label class="form-label-sm">Test Title <sup class="text-danger">*</sup></label>
                    <input type="text" id="wTitle" class="form-control" placeholder="e.g. Physics Mock 1 – Wave Optics">
                </div>
                <div class="col-12 mb-3">
                    <label class="form-label-sm">Instructions (optional)</label>
                    <textarea id="wInstructions" class="form-control" rows="3" placeholder="Read all instructions carefully..."></textarea>
                </div>
                <div class="col-md-6 mb-3" id="wDateRow" style="display:none;">
                    <label class="form-label-sm">Scheduled Date</label>
                    <input type="date" id="wDate" class="form-control">
                </div>
                <div class="col-md-6 mb-3" id="wTimeRow" style="display:none;">
                    <label class="form-label-sm">Start Time</label>
                    <input type="time" id="wTime" class="form-control">
                </div>
            </div>
        </div>

        <!-- Step 4 -->
        <div id="wizStep4" style="display:none;">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label-sm">Duration (minutes) <sup class="text-danger">*</sup></label>
                    <input type="number" id="wDuration" class="form-control" value="60" min="1">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label-sm">Negative Marks per wrong answer</label>
                    <input type="number" id="wNeg" class="form-control" value="0.25" min="0" step="0.01">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label-sm">Pass Percentage (%)</label>
                    <input type="number" id="wPass" class="form-control" placeholder="Optional, e.g. 40">
                </div>
                <div class="col-md-6 mb-3 d-flex flex-column justify-content-end">
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" id="wShuffleQ">
                        <label class="form-check-label" for="wShuffleQ">Shuffle questions</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="wShuffleO">
                        <label class="form-check-label" for="wShuffleO">Shuffle options</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="wProctoring">
                        <label class="form-check-label" for="wProctoring">Enable Secured Exam Mode / Proctoring</label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="d-flex gap-3 align-items-center">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="wPublish">
                            <label class="form-check-label font-weight-bold" for="wPublish">Publish immediately</label>
                        </div>
                        <small class="text-muted">(Uncheck to save as draft first)</small>
                    </div>
                </div>
            </div>
        </div>
    </div><!-- /.mcq-wizard-body -->
    <div class="mcq-wizard-foot">
        <button class="btn-mcq-outline" id="wizPrevBtn" style="display:none;">← Back</button>
        <button class="btn-mcq-primary" id="wizNextBtn">Next →</button>
        <button class="btn-mcq-primary" id="wizSaveBtn" style="display:none;"><i class="fa fa-check mr-1"></i>Save &amp; Go to Builder</button>
    </div>
</div>
</div>

<script>
var MCQ_AJAX = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_ADMIN = '<?php echo base_url("admin/mcq/"); ?>';
var mcqCurrentStep = 1, mcqTotalSteps = 4;
var mcqEditTestId = 0;
var MCQ_BATCH_SUBJECTS = <?php echo json_encode($batch_subjects_map ?? new stdClass(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

function mcqFilterSubjectsForBatch(batchId, preserveSubId){
    var $sub = $('#wSubject');
    $sub.empty();
    $('#wTopic').find('option:not([value=""]):not([value="__new__"])').remove();
    $('#wTopic').val('');
    if(!batchId){
        $sub.append('<option value="">Select Batch first</option>');
        return;
    }
    var list = MCQ_BATCH_SUBJECTS[String(batchId)] || [];
    if(!list.length){
        $sub.append('<option value="">No subjects assigned to this batch</option>');
        return;
    }
    $sub.append('<option value="">Select Subject</option>');
    list.forEach(function(s){
        var opt = document.createElement('option');
        opt.value = String(s.id);
        opt.textContent = s.subject_name;
        $sub.append(opt);
    });
    if(preserveSubId){
        $sub.val(String(preserveSubId));
    }
}

/* ── Load test list ── */
function mcqLoadTests(){
    var batch_id  = $('#mcqFilterBatch').val() || '';
    var status    = $('#mcqFilterStatus').val() || '';
    $.ajax({
        type:'POST', url: MCQ_AJAX + 'test_list',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{ batch_id:batch_id, status:status }, dataType:'json',
        success: function(r){
            if(!r || r.status != 1){ $('#mcqTestList').html('<div class="mcq-empty"><i class="fa fa-exclamation-triangle"></i>'+((r&&r.msg)||'Could not load tests')+'</div>'); return; }
            var tests = r.tests || [];
            if(!tests.length){ $('#mcqTestList').html('<div class="mcq-empty"><i class="fa fa-clipboard-list"></i>No tests found. Click <strong>New Test</strong> to create your first one.</div>'); return; }
            var html = '';
            tests.forEach(function(t){
                var badge = t.status==='PUBLISHED'?'<span class="tc-badge badge-published">Published</span>':'<span class="tc-badge badge-draft">Draft</span>';
                var typeLabel = t.type==1?'Mock':'Practice';
                html += '<div class="mcq-test-card">'
                    + '<div style="flex:1;">'
                    + '<div class="d-flex align-items-center gap-2 mb-1">'+badge+' <span class="tc-badge" style="background:#e0e7ff;color:#3730a3;">'+typeLabel+'</span></div>'
                    + '<div class="tc-title">'+t.title+'</div>'
                    + '<div class="tc-meta"><i class="fa fa-list-ol mr-1"></i>'+t.question_count+' questions &nbsp;|&nbsp; '
                    + '<i class="fa fa-clock mr-1"></i>'+Math.round(t.duration_seconds/60)+' min &nbsp;|&nbsp; '
                    + '<i class="fa fa-users mr-1"></i>'+t.attempt_count+' attempts &nbsp;|&nbsp; '
                    + '<span>'+t.topic_name+'</span></div>'
                    + '</div>'
                    + '<div class="tc-actions d-flex gap-1 flex-wrap">'
                    + '<a href="'+MCQ_ADMIN+'builder/'+t.id+'" class="tc-btn-builder" title="Question Builder"><i class="fa fa-pencil-alt"></i></a>'
                    + '<a href="'+MCQ_ADMIN+'analytics/'+t.id+'" class="tc-btn-analytics" title="Analytics"><i class="fa fa-chart-bar"></i></a>'
                    + '<button onclick="mcqToggleStatus('+t.id+',this)" class="'+(t.status==='PUBLISHED'?'tc-btn-toggle-pub':'tc-btn-toggle-draft')+'" title="'+(t.status==='PUBLISHED'?'Unpublish':'Publish')+'" data-status="'+t.status+'"><i class="fa fa-'+(t.status==='PUBLISHED'?'eye-slash':'eye')+'"></i></button>'
                    + '<button onclick="mcqDeleteTest('+t.id+')" class="tc-btn-delete" title="Delete"><i class="fa fa-trash"></i></button>'
                    + '</div>'
                    + '</div>';
            });
            $('#mcqTestList').html(html);
        },
        error:function(){ $('#mcqTestList').html('<div class="mcq-empty"><i class="fa fa-exclamation-circle"></i>Request failed.</div>'); }
    });
}

function mcqToggleStatus(tid, btn){
    if(!confirm('Toggle publish status for this test?')) return;
    $.ajax({ type:'POST', url: MCQ_AJAX+'test_toggle_status',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:tid}, dataType:'json',
        success:function(r){
            if(r && r.status == 1){
                toastr.success(r.msg);
                // Update button appearance immediately without full reload
                var ns = r.new_status;
                var $btn = $(btn);
                $btn.attr('class', ns==='PUBLISHED' ? 'tc-btn-action tc-btn-toggle-pub' : 'tc-btn-action tc-btn-toggle-draft');
                $btn.attr('title', ns==='PUBLISHED' ? 'Unpublish' : 'Publish');
                $btn.html('<i class="fa fa-'+(ns==='PUBLISHED'?'eye-slash':'eye')+'"></i>');
                $btn.attr('data-status', ns);
                mcqLoadTests(); // full refresh to sync all card data
            } else {
                toastr.error(r.msg || 'Failed to update status');
            }
        },
        error:function(){ toastr.error('Network error. Could not update status.'); }
    });
}
function mcqDeleteTest(tid){
    if(!confirm('Delete this test and ALL its questions/results? This cannot be undone.')) return;
    $.ajax({ type:'POST', url: MCQ_AJAX+'test_delete',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:tid}, dataType:'json',
        success:function(r){ if(r&&r.status==1){toastr.success(r.msg);mcqLoadTests();}else{toastr.error(r.msg);} }
    });
}

/* ── Wizard ── */
function mcqShowStep(n){
    for(var i=1;i<=mcqTotalSteps;i++){
        $('#wizStep'+i).hide();
        var $s = $('.mcq-step[data-step="'+i+'"]');
        $s.removeClass('active done');
        if(i<n) $s.addClass('done');
        if(i===n) $s.addClass('active');
    }
    $('#wizStep'+n).show();
    $('#wizPrevBtn').toggle(n>1);
    $('#wizNextBtn').toggle(n<mcqTotalSteps);
    $('#wizSaveBtn').toggle(n===mcqTotalSteps);
    mcqCurrentStep = n;
    if(n===2){ mcqLoadTopics(); }
    if(n===3){ var t=$('#wType').val(); $('#wDateRow,#wTimeRow').toggle(t=='1'); }
}

function mcqLoadTopics(){
    var batch_id=$('#wBatch').val(), subject_id=$('#wSubject').val();
    if(!batch_id||!subject_id) return;
    $.ajax({ type:'POST', url: MCQ_AJAX+'topics_list',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{batch_id:batch_id,subject_id:subject_id}, dataType:'json',
        success:function(r){
            var $sel=$('#wTopic');
            $sel.find('option:not([value=""]):not([value="__new__"])').remove();
            if(r&&r.status==1){ (r.topics||[]).forEach(function(t){ $sel.append('<option value="'+t.id+'">'+t.name+'</option>'); }); }
        }
    });
}

/* All jQuery-dependent bindings must wait until window.load so that
   jquery.min.js (loaded in admin_footer) is definitely available. */
window.addEventListener('load', function(){

    $('#wBatch').on('change', function(){
        mcqFilterSubjectsForBatch($(this).val(), '');
    });
    $('#wTopic').on('change',function(){ $('#wTopicNewRow').toggle($(this).val()==='__new__'); });

    $('#wTopicSaveBtn').on('click',function(){
        var name=$.trim($('#wTopicName').val());
        if(!name){toastr.error('Enter topic name');return;}
        $.ajax({ type:'POST', url: MCQ_AJAX+'topic_save',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:{batch_id:$('#wBatch').val(),subject_id:$('#wSubject').val(),name:name}, dataType:'json',
            success:function(r){
                if(r&&r.status==1){
                    toastr.success(r.msg);
                    var $sel=$('#wTopic');
                    $sel.append('<option value="'+r.id+'">'+name+'</option>');
                    $sel.val(r.id);
                    $('#wTopicNewRow').hide(); $('#wTopicName').val('');
                }else{ toastr.error(r.msg||'Error'); }
            }
        });
    });

    $('#wizNextBtn').on('click',function(){
        if(mcqCurrentStep===1){
            if(!$('#wBatch').val()||!$('#wSubject').val()||!$('#wType').val()){toastr.error('Select batch, subject and type');return;}
        } else if(mcqCurrentStep===2){
            var tv=$('#wTopic').val();
            if(!tv||tv==='__new__'){toastr.error('Select or create a topic');return;}
        } else if(mcqCurrentStep===3){
            if(!$.trim($('#wTitle').val())){toastr.error('Enter a test title');return;}
        }
        if(mcqCurrentStep < mcqTotalSteps){ mcqShowStep(mcqCurrentStep+1); }
    });
    $('#wizPrevBtn').on('click',function(){ if(mcqCurrentStep>1){ mcqShowStep(mcqCurrentStep-1); } });

    $('#wizSaveBtn').on('click',function(){
        var dur = Math.max(1,parseInt($('#wDuration').val()||60,10));
        var data = {
            batch_id:$('#wBatch').val(), subject_id:$('#wSubject').val(),
            topic_id:$('#wTopic').val(), type:$('#wType').val(),
            title:$.trim($('#wTitle').val()), instructions:$('#wInstructions').val(),
            scheduled_date:$('#wDate').val(), start_time:$('#wTime').val(),
            duration_seconds: dur*60,
            negative_marks:$('#wNeg').val()||0,
            pass_percentage:$('#wPass').val()||'',
            shuffle_questions:$('#wShuffleQ').is(':checked')?1:0,
            shuffle_options:$('#wShuffleO').is(':checked')?1:0,
            proctoring_enabled:$('#wProctoring').is(':checked')?1:0,
            publish:$('#wPublish').is(':checked')?1:0,
            test_id: mcqEditTestId,
        };
        $.ajax({ type:'POST', url: MCQ_AJAX+'test_save',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:data, dataType:'json',
            success:function(r){
                if(r&&r.status==1){
                    toastr.success(r.msg);
                    window.location.href = MCQ_ADMIN+'builder/'+r.test_id;
                }else{ toastr.error(r.msg||'Error saving test'); }
            },
            error:function(){ toastr.error('Request failed'); }
        });
    });

    $('#mcqOpenWizardBtn').on('click',function(){
        mcqEditTestId=0; $('#mcqWizardTitle').text('Create New Test');
        $('#wBatch').val('');
        mcqFilterSubjectsForBatch('', '');
        mcqShowStep(1);
        $('#mcqWizardOverlay').addClass('show');
    });
    $('#mcqWizardClose, #mcqWizardOverlay').on('click',function(e){
        if(e.target===this){ $('#mcqWizardOverlay').removeClass('show'); }
    });
    $('#mcqFilterBtn').on('click', mcqLoadTests);

    mcqLoadTests();
});
</script>
