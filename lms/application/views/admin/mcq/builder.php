<?php defined('BASEPATH') OR exit('No direct script access allowed');
$test_id = $test['id'];
?>
<style>
.qb-shell{display:grid;grid-template-columns:320px 1fr;gap:20px;align-items:start;}
@media(max-width:900px){.qb-shell{grid-template-columns:1fr;}}
.qb-left,.qb-right{background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 4px 18px rgba(15,23,42,.06);}
.qb-panel-head{padding:14px 18px;border-bottom:1px solid #f0f4f8;display:flex;align-items:center;justify-content:space-between;}
.qb-panel-head h4{margin:0;font-size:.95rem;font-weight:700;color:#0f172a;}
.qb-panel-body{padding:16px 18px;}
.q-item{border:1px solid #e2e8f0;border-radius:10px;padding:12px 14px;margin-bottom:10px;cursor:pointer;transition:all .18s;position:relative;}
.q-item:hover,.q-item.active{border-color:var(--Primary-Color,#4d4a81);box-shadow:0 0 0 2px rgba(77,74,129,.15);}
.q-item .qi-num{display:inline-block;width:26px;height:26px;border-radius:50%;background:var(--Primary-Color,#4d4a81);color:#fff;font-size:.72rem;font-weight:700;text-align:center;line-height:26px;margin-right:8px;flex-shrink:0;}
.q-item .qi-text{font-size:.83rem;color:#334155;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.q-item .qi-del{position:absolute;top:8px;right:8px;color:#ef4444;background:none;border:none;cursor:pointer;display:none;}
.q-item:hover .qi-del{display:block;}
.q-item .qi-sec{font-size:.7rem;color:#94a3b8;display:block;margin-top:2px;}
.form-label-sm{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:#64748b;margin-bottom:5px;display:block;}
.option-row{display:grid;grid-template-columns:auto 1fr;gap:8px;align-items:center;margin-bottom:10px;}
.opt-key{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:.85rem;border:2px solid #e2e8f0;cursor:pointer;background:#fff;flex-shrink:0;}
.opt-key.selected{background:var(--Primary-Color,#4d4a81);color:#fff;border-color:var(--Primary-Color,#4d4a81);}
.btn-save-q{background:var(--Primary-Color,#4d4a81);color:#fff;border:none;border-radius:8px;padding:10px 24px;font-size:.9rem;font-weight:700;cursor:pointer;width:100%;margin-top:8px;}
.btn-save-q:hover{opacity:.88;}
.btn-add-q{background:#f0fdf4;border:2px dashed #86efac;color:#166534;border-radius:10px;padding:12px;text-align:center;cursor:pointer;font-weight:600;font-size:.88rem;width:100%;margin-top:8px;transition:all .18s;}
.btn-add-q:hover{background:#dcfce7;}
.sec-chip{display:inline-block;padding:2px 10px;border-radius:20px;background:#e0e7ff;color:#3730a3;font-size:.72rem;font-weight:700;margin-right:4px;margin-bottom:4px;}
.test-stat-bar{background:#f8fafc;border-radius:10px;padding:10px 14px;display:flex;gap:20px;flex-wrap:wrap;margin-bottom:16px;}
.test-stat-bar .ts{font-size:.78rem;color:#475569;font-weight:600;}
.test-stat-bar .ts span{display:block;font-size:1.1rem;font-weight:800;color:#0f172a;}
.img-preview{max-width:100%;border-radius:8px;margin-top:6px;border:1px solid #e2e8f0;}
</style>

<section class="edu_admin_content">
<div class="edu_admin_right sectionHolder">
<div class="edu_admin_informationdiv sectionHolder">

<!-- Breadcrumb -->
<div class="d-flex align-items-center mb-3 flex-wrap gap-2">
    <a href="<?php echo base_url('admin/mcq'); ?>" class="btn btn-sm btn-outline-secondary"><i class="fa fa-arrow-left mr-1"></i> Back to Tests</a>
    <div class="ml-2">
        <span style="font-size:.75rem;color:#64748b;text-transform:uppercase;font-weight:700;">Question Builder</span>
        <h4 style="margin:0;font-size:1.05rem;font-weight:800;"><?php echo html_escape($test['title']); ?></h4>
    </div>
    <div class="ml-auto">
        <?php if($test['status']==='PUBLISHED'): ?>
        <span class="badge badge-success">Published</span>
        <?php else: ?>
        <span class="badge badge-warning">Draft</span>
        <button class="btn btn-sm btn-primary ml-2" id="publishTestBtn">Publish Test</button>
        <?php endif; ?>
        <a href="<?php echo base_url('admin/mcq/analytics/'.$test['id']); ?>" class="btn btn-sm btn-outline-primary ml-2"><i class="fa fa-chart-bar mr-1"></i>Analytics</a>
    </div>
</div>

<!-- Stats bar -->
<div class="test-stat-bar" id="qbStatsBar">
    <div class="ts"><span id="qbTotalQ">...</span>Questions</div>
    <div class="ts"><span id="qbTotalM">...</span>Total Marks</div>
    <div class="ts"><span><?php echo $test['type']==1?'Mock':'Practice'; ?></span>Type</div>
    <div class="ts"><span><?php echo round($test['duration_seconds']/60); ?> min</span>Duration</div>
</div>

<!-- CSV Import bar -->
<div style="margin-bottom:14px;padding:12px 16px;background:#f0fdf4;border:1px solid #86efac;border-radius:10px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
    <div style="flex:1;min-width:200px;">
        <span style="font-size:.82rem;font-weight:700;color:#166534;"><i class="fa fa-file-excel mr-1"></i>Import Questions from Excel/CSV</span>
        <span style="font-size:.75rem;color:#4b7a5a;display:block;">Download the template, fill it in Excel, save as CSV, then upload here.</span>
    </div>
    <a href="<?php echo base_url('admin/mcq/csv_template/'.$test['id']); ?>" class="btn btn-sm btn-success" download>
        <i class="fa fa-download mr-1"></i>Download Template
    </a>
    <div style="display:flex;align-items:center;gap:6px;">
        <input type="file" id="csvImportFile" accept=".csv,.txt" style="display:none;">
        <button class="btn btn-sm btn-primary" onclick="document.getElementById('csvImportFile').click()">
            <i class="fa fa-upload mr-1"></i>Import CSV
        </button>
    </div>
    <div id="csvImportStatus" style="font-size:.8rem;font-weight:600;display:none;"></div>
</div>

<!-- Sections manager -->
<div style="margin-bottom:16px;">
    <button class="btn btn-sm btn-outline-secondary" id="toggleSectionsBtn"><i class="fa fa-layer-group mr-1"></i> Manage Sections</button>
    <div id="sectionsManager" style="display:none;margin-top:10px;border:1px solid #e2e8f0;border-radius:10px;padding:14px;background:#f8fafc;">
        <p class="text-muted" style="font-size:.83rem;margin-bottom:8px;">Sections are optional. Add them to group questions by topic (e.g. "Physics", "Chemistry").</p>
        <div id="sectionsList"></div>
        <button class="btn btn-sm btn-outline-primary mt-2" id="addSectionRowBtn"><i class="fa fa-plus mr-1"></i>Add Section</button>
        <button class="btn btn-sm btn-primary mt-2 ml-2" id="saveSectionsBtn">Save Sections</button>
    </div>
</div>

<div class="qb-shell">
<!-- LEFT: question list -->
<div class="qb-left">
    <div class="qb-panel-head">
        <h4>Questions <span id="qCountBadge" class="badge badge-primary ml-1">0</span></h4>
        <button class="btn btn-sm btn-primary" id="addNewQBtn"><i class="fa fa-plus mr-1"></i>Add</button>
    </div>
    <div class="qb-panel-body">
        <div id="qListContainer"><p class="text-muted text-center py-3">No questions yet.</p></div>
        <button class="btn-add-q" id="addNewQBtn2"><i class="fa fa-plus-circle mr-1"></i> Add Question</button>
    </div>
</div>

<!-- RIGHT: question editor -->
<div class="qb-right">
    <div class="qb-panel-head">
        <h4 id="qEditorTitle">New Question</h4>
        <button class="btn btn-sm btn-outline-secondary" id="clearEditorBtn">Clear</button>
    </div>
    <div class="qb-panel-body">
        <input type="hidden" id="qEditId" value="">
        <div class="mb-3">
            <label class="form-label-sm">Question Text <sup class="text-danger">*</sup></label>
            <textarea id="qText" class="form-control" rows="3" placeholder="Enter the question..."></textarea>
        </div>
        <div class="mb-3">
            <label class="form-label-sm">Question Image (optional)</label>
            <input type="file" id="qImage" accept="image/*" class="form-control-file">
            <div id="qImagePreviewWrap"></div>
        </div>
        <div class="mb-3">
            <label class="form-label-sm">Section (optional)</label>
            <select id="qSection" class="form-control">
                <option value="">No Section</option>
            </select>
        </div>
        <label class="form-label-sm">Answer Options — click the letter circle to mark correct answer <sup class="text-danger">*</sup></label>
        <input type="hidden" id="qCorrectKey" value="">
        <?php foreach(['A','B','C','D'] as $k): ?>
        <div class="option-row">
            <div class="opt-key" data-key="<?php echo $k; ?>" onclick="mcqSelectCorrect('<?php echo $k; ?>')"><?php echo $k; ?></div>
            <input type="text" id="qOpt<?php echo $k; ?>" class="form-control" placeholder="Option <?php echo $k; ?>">
        </div>
        <?php endforeach; ?>
        <div class="row mt-2">
            <div class="col-6">
                <label class="form-label-sm">Marks</label>
                <input type="number" id="qMarks" class="form-control" value="1" min="0" step="0.5">
            </div>
            <div class="col-6">
                <label class="form-label-sm">Negative Marks</label>
                <input type="number" id="qNeg" class="form-control" value="<?php echo $test['negative_marks']; ?>" min="0" step="0.01">
            </div>
        </div>
        <button class="btn-save-q mt-3" id="saveQBtn"><i class="fa fa-save mr-1"></i> Save Question</button>
    </div>
</div>
</div><!-- /.qb-shell -->

</div></div></section>

<script>
var MCQ_AJAX  = '<?php echo base_url("mcq_ajax/"); ?>';
var MCQ_ADMIN = '<?php echo base_url("admin/mcq/"); ?>';
var MCQ_TEST_ID = <?php echo (int)$test_id; ?>;
var qbSections  = [];
var qbQuestions = [];

/* ── Load questions + sections ── */
function qbLoad(){
    $.ajax({ type:'POST', url:MCQ_AJAX+'questions_list',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:MCQ_TEST_ID}, dataType:'json',
        success:function(r){
            if(!r||r.status!=1) return;
            qbSections  = r.sections  || [];
            qbQuestions = r.questions || [];
            qbRenderList();
            qbRenderSections();
            qbPopulateSectionSelect();
            $('#qbTotalQ').text(qbQuestions.length);
            var tot = qbQuestions.reduce(function(s,q){return s+(parseFloat(q.marks)||0);},0);
            $('#qbTotalM').text(tot.toFixed(2));
            $('#qCountBadge').text(qbQuestions.length);
        }
    });
}

function qbRenderList(){
    if(!qbQuestions.length){
        $('#qListContainer').html('<p class="text-muted text-center py-3">No questions yet. Click Add.</p>');
        return;
    }
    var html='';
    qbQuestions.forEach(function(q,i){
        var sec = q.section_name ? '<span class="qi-sec">'+q.section_name+'</span>' : '';
        var txt = q.question_text.length > 60 ? q.question_text.substring(0,60)+'...' : q.question_text;
        html += '<div class="q-item" data-qid="'+q.id+'" onclick="qbEditQ('+q.id+')">'
            + '<span class="qi-num">'+(i+1)+'</span><span class="qi-text">'+txt+'</span>'
            + sec
            + '<button class="qi-del" onclick="event.stopPropagation();qbDelQ('+q.id+')" title="Delete"><i class="fa fa-trash"></i></button>'
            + '</div>';
    });
    $('#qListContainer').html(html);
}

function qbRenderSections(){
    if(!qbSections.length){
        $('#sectionsList').html('<p class="text-muted" style="font-size:.8rem;">No sections added.</p>');
        return;
    }
    var html='';
    qbSections.forEach(function(s,i){
        html += '<div class="input-group mb-2"><input type="text" class="form-control sec-name-inp" value="'+s.name+'" data-idx="'+i+'"><div class="input-group-append"><button class="btn btn-outline-danger sec-del-btn" data-idx="'+i+'"><i class="fa fa-times"></i></button></div></div>';
    });
    $('#sectionsList').html(html);
    $('.sec-del-btn').on('click',function(){ qbSections.splice($(this).data('idx'),1); qbRenderSections(); });
}

function qbPopulateSectionSelect(){
    var $sel = $('#qSection');
    $sel.find('option:not([value=""])').remove();
    qbSections.forEach(function(s){ $sel.append('<option value="'+s.id+'">'+s.name+'</option>'); });
}

/* ── Editor helper functions — kept global so onclick= attributes can reach them ── */
function mcqSelectCorrect(key){
    $('#qCorrectKey').val(key);
    $('.opt-key').removeClass('selected');
    $('.opt-key[data-key="'+key+'"]').addClass('selected');
}

function qbClearEditor(){
    $('#qEditId').val(''); $('#qEditorTitle').text('New Question');
    $('#qText').val(''); $('#qOpts').val('');
    $('#qOptA,#qOptB,#qOptC,#qOptD').val('');
    $('#qCorrectKey').val(''); $('.opt-key').removeClass('selected');
    $('#qMarks').val('1'); $('#qNeg').val(<?php echo (float)$test['negative_marks']; ?>);
    $('#qSection').val(''); $('#qImagePreviewWrap').empty(); $('#qImage').val('');
    $('.q-item').removeClass('active');
}

function qbEditQ(qid){
    var q = qbQuestions.find(function(x){return x.id==qid;});
    if(!q) return;
    qbClearEditor();
    $('#qEditId').val(q.id); $('#qEditorTitle').text('Edit Q'+(qbQuestions.indexOf(q)+1));
    $('#qText').val(q.question_text);
    $('#qOptA').val(q.option_a); $('#qOptB').val(q.option_b);
    $('#qOptC').val(q.option_c); $('#qOptD').val(q.option_d);
    mcqSelectCorrect(q.correct_key);
    $('#qMarks').val(q.marks); $('#qNeg').val(q.negative_marks);
    if(q.section_id) $('#qSection').val(q.section_id);
    if(q.image_url){ $('#qImagePreviewWrap').html('<img src="<?php echo base_url(); ?>'+q.image_url+'" class="img-preview" style="max-height:120px;">'); }
    $('.q-item').removeClass('active');
    $('.q-item[data-qid="'+qid+'"]').addClass('active');
}

function qbDelQ(qid){
    if(!confirm('Delete this question?')) return;
    $.ajax({ type:'POST', url:MCQ_AJAX+'question_delete',
        headers:{'X-Requested-With':'XMLHttpRequest'},
        data:{test_id:MCQ_TEST_ID,q_id:qid}, dataType:'json',
        success:function(r){ if(r&&r.status==1){toastr.success(r.msg);qbLoad();}else{toastr.error(r.msg);} }
    });
}

/* All jQuery event bindings deferred to window.load because jquery.min.js
   is loaded in admin_footer (after this inline script). */
window.addEventListener('load', function(){
    $('#addSectionRowBtn').on('click',function(){
        var name = prompt('Section name:');
        if(name && $.trim(name)){ qbSections.push({id:'',name:$.trim(name)}); qbRenderSections(); }
    });
    $('#saveSectionsBtn').on('click',function(){
        var updated = [];
        $('.sec-name-inp').each(function(){ updated.push({name:$.trim($(this).val())}); });
        $.ajax({ type:'POST', url:MCQ_AJAX+'sections_save',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:{test_id:MCQ_TEST_ID, sections:JSON.stringify(updated)}, dataType:'json',
            success:function(r){ if(r&&r.status==1){toastr.success('Sections saved');qbLoad();}else{toastr.error(r.msg);} }
        });
    });
    $('#toggleSectionsBtn').on('click',function(){ $('#sectionsManager').toggle(); });
    $('#addNewQBtn, #addNewQBtn2').on('click',function(){ qbClearEditor(); });
    $('#clearEditorBtn').on('click',function(){ qbClearEditor(); });
    $('#qImage').on('change',function(){
        var f=this.files[0];
        if(!f) return;
        var r=new FileReader();
        r.onload=function(e){ $('#qImagePreviewWrap').html('<img src="'+e.target.result+'" class="img-preview" style="max-height:120px;">'); };
        r.readAsDataURL(f);
    });
    $('#saveQBtn').on('click',function(){
        var ck = $('#qCorrectKey').val();
        if(!$.trim($('#qText').val())){toastr.error('Enter question text');return;}
        if(!$('#qOptA').val()||!$('#qOptB').val()||!$('#qOptC').val()||!$('#qOptD').val()){toastr.error('Fill all four options');return;}
        if(!ck){toastr.error('Select the correct answer');return;}
        var fd = new FormData();
        fd.append('test_id', MCQ_TEST_ID);
        fd.append('q_id', $('#qEditId').val()||'');
        fd.append('question_text', $('#qText').val());
        fd.append('option_a', $('#qOptA').val());
        fd.append('option_b', $('#qOptB').val());
        fd.append('option_c', $('#qOptC').val());
        fd.append('option_d', $('#qOptD').val());
        fd.append('correct_key', ck);
        fd.append('marks', $('#qMarks').val()||1);
        fd.append('negative_marks', $('#qNeg').val()||0);
        fd.append('section_id', $('#qSection').val()||'');
        var imgFile = $('#qImage')[0].files[0];
        if(imgFile) fd.append('image', imgFile);
        $.ajax({ type:'POST', url:MCQ_AJAX+'question_save',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:fd, processData:false, contentType:false, dataType:'json',
            success:function(r){
                if(r&&r.status==1){ toastr.success(r.msg); qbClearEditor(); qbLoad(); }
                else{ toastr.error(r.msg||'Error'); }
            },
            error:function(){ toastr.error('Request failed'); }
        });
    });
    $('#publishTestBtn').on('click',function(){
        if(!confirm('Publish this test? Students will be able to see it.')) return;
        $.ajax({ type:'POST', url:MCQ_AJAX+'test_toggle_status',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:{test_id:MCQ_TEST_ID}, dataType:'json',
            success:function(r){ if(r&&r.status==1){toastr.success(r.msg);location.reload();}else{toastr.error(r.msg);} }
        });
    });

    /* CSV Import */
    $('#csvImportFile').on('change', function(){
        var file = this.files[0];
        if(!file) return;
        var $status = $('#csvImportStatus');
        $status.show().css('color','#2563eb').text('Uploading…');
        var fd = new FormData();
        fd.append('test_id', MCQ_TEST_ID);
        fd.append('csvfile', file);
        $.ajax({
            type:'POST', url:MCQ_AJAX+'question_import',
            headers:{'X-Requested-With':'XMLHttpRequest'},
            data:fd, processData:false, contentType:false, dataType:'json',
            success:function(r){
                if(r && r.status==1){
                    $status.css('color','#166534').text('✓ '+r.msg);
                    toastr.success(r.msg);
                    if(r.error_count > 0){ toastr.warning(r.error_count+' row(s) skipped — check CSV format'); }
                    qbLoad();
                } else {
                    $status.css('color','#dc2626').text('✗ '+(r.msg||'Import failed'));
                    toastr.error(r.msg||'Import failed');
                }
                $('#csvImportFile').val('');
            },
            error:function(){ $status.css('color','#dc2626').text('✗ Network error'); toastr.error('Import request failed'); $('#csvImportFile').val(''); }
        });
    });

    qbLoad();
}); // end window.load
</script>
