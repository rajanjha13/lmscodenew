<div class="edu_admin_content">
<div class="edu_admin_right sectionHolder edu_video_view_policy_page">
<div class="edu_btn_wrapper sectionHolder padderBottom30">
    <div class="row">
        <div class="col-12">
            <h4 class="mb-2">Video View Policies</h4>
            <p class="text-muted mb-0">Optional in-app lecture limits. Existing batches remain unlimited until you enable one.</p>
        </div>
    </div>
</div>

<div class="sectionHolder p-4 bg-white mb-4" style="border-radius:12px">
    <h5>Batch policy</h5>
    <div class="row align-items-end">
        <div class="col-md-6 mb-3">
            <label>Batch</label>
            <select id="vvBatch" class="form-control">
                <option value="">Select batch</option>
                <?php foreach ($batches as $batch): ?>
                <option value="<?= (int)$batch['id'] ?>"
                    data-enabled="<?= (int)$batch['enabled'] ?>"
                    data-limit="<?= (int)$batch['max_views_per_video'] ?>">
                    <?= html_escape($batch['batch_name']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 mb-3">
            <label><input type="checkbox" id="vvEnabled"> Enable restriction</label>
        </div>
        <div class="col-md-2 mb-3">
            <label>Views per lecture</label>
            <input id="vvLimit" class="form-control" type="number" min="1" max="1000" value="3">
        </div>
        <div class="col-md-2 mb-3">
            <button id="vvSaveBatch" class="edu_admin_btn w-100">Save</button>
        </div>
    </div>
    <small class="text-muted">A new view starts only after the fixed 30-minute resume window ends. Preview/free lectures stay exempt.</small>
</div>

<div class="sectionHolder p-4 bg-white" style="border-radius:12px">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
        <div><h5 class="mb-1">Student overrides and usage</h5><small class="text-muted">Search is limited to 50 results to keep the page fast.</small></div>
        <div class="d-flex" style="gap:8px;min-width:320px">
            <input id="vvSearch" class="form-control" placeholder="Name, email or enrollment ID">
            <button id="vvFind" class="edu_admin_btn">Search</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-bordered">
            <thead><tr><th>Student</th><th>Usage</th><th>Override</th><th>Custom views</th><th>Actions</th></tr></thead>
            <tbody id="vvStudents"><tr><td colspan="5" class="text-center text-muted">Select a batch and search.</td></tr></tbody>
        </table>
    </div>
</div>
</div>
</div>

<script>
window.addEventListener('load', function(){
if (!window.jQuery) {
    console.error('Video View Policies: jQuery did not load.');
    return;
}
(function($){
    const urls = {
        save: <?= json_encode(base_url('admin/video-view-policy/save')) ?>,
        students: <?= json_encode(base_url('admin/video-view-policy/students')) ?>,
        override: <?= json_encode(base_url('admin/video-view-policy/student-save')) ?>,
        reset: <?= json_encode(base_url('admin/video-view-policy/reset')) ?>
    };
    function message(text, ok){
        if (window.toastr) (ok ? toastr.success(text) : toastr.error(text)); else alert(text);
    }
    $('#vvBatch').on('change', function(){
        const o=$(this).find(':selected');
        $('#vvEnabled').prop('checked', o.data('enabled') == 1);
        $('#vvLimit').val(parseInt(o.data('limit'),10) || 3);
        $('#vvStudents').html('<tr><td colspan="5" class="text-center text-muted">Press Search to load students.</td></tr>');
    });
    $('#vvSaveBatch').on('click', function(){
        const batch=$('#vvBatch').val(); if(!batch){ message('Select a batch.',false); return; }
        $.post(urls.save,{batch_id:batch,enabled:$('#vvEnabled').is(':checked')?1:0,max_views_per_video:$('#vvLimit').val()},function(r){
            if(typeof r==='string') r=JSON.parse(r); message(r.message,!!r.success);
            if(r.success){ const o=$('#vvBatch').find(':selected'); o.data('enabled',$('#vvEnabled').is(':checked')?1:0).data('limit',$('#vvLimit').val()); }
        }).fail(function(x){ message((x.responseJSON&&x.responseJSON.message)||'Could not save policy.',false); });
    });
    function esc(v){ return $('<div>').text(v == null ? '' : v).html(); }
    function loadStudents(){
        const batch=$('#vvBatch').val(); if(!batch){ message('Select a batch.',false); return; }
        $('#vvStudents').html('<tr><td colspan="5" class="text-center">Loading...</td></tr>');
        $.post(urls.students,{batch_id:batch,q:$('#vvSearch').val()},function(r){
            if(typeof r==='string') r=JSON.parse(r); if(!r.success){message(r.message,false);return;}
            let h=''; (r.students||[]).forEach(function(s){
                h+='<tr data-id="'+s.id+'"><td><strong>'+esc(s.name)+'</strong><br><small>'+esc(s.enrollment_id||s.email)+'</small></td>'+
                    '<td>'+parseInt(s.views_used||0,10)+' views across '+parseInt(s.lectures_used||0,10)+' lectures</td>'+
                    '<td><select class="form-control vvMode"><option value="inherit">Use batch policy</option><option value="custom">Custom limit</option><option value="unlimited">Unlimited</option></select></td>'+
                    '<td><input class="form-control vvCustom" type="number" min="1" max="1000" value="'+(parseInt(s.custom_limit||0,10)||3)+'"></td>'+
                    '<td><button class="btn btn-sm btn-primary vvSaveStudent">Save</button> <button class="btn btn-sm btn-outline-danger vvReset">Reset usage</button></td></tr>';
            });
            $('#vvStudents').html(h||'<tr><td colspan="5" class="text-center text-muted">No students found.</td></tr>');
            (r.students||[]).forEach(function(s){ $('#vvStudents tr[data-id="'+s.id+'"]').find('.vvMode').val(s.policy_mode||'inherit'); });
        }).fail(function(){ message('Could not load students.',false); });
    }
    $('#vvFind').on('click',loadStudents);
    $('#vvSearch').on('keydown',function(e){if(e.key==='Enter'){e.preventDefault();loadStudents();}});
    $('#vvStudents').on('click','.vvSaveStudent',function(){
        const tr=$(this).closest('tr'); $.post(urls.override,{batch_id:$('#vvBatch').val(),student_id:tr.data('id'),mode:tr.find('.vvMode').val(),max_views_per_video:tr.find('.vvCustom').val()},function(r){if(typeof r==='string')r=JSON.parse(r);message(r.message,!!r.success);});
    }).on('click','.vvReset',function(){
        const tr=$(this).closest('tr'), reason=prompt('Reason for resetting this student\'s usage:'); if(!reason)return;
        $.post(urls.reset,{batch_id:$('#vvBatch').val(),student_id:tr.data('id'),reason:reason},function(r){if(typeof r==='string')r=JSON.parse(r);message(r.message,!!r.success);if(r.success)loadStudents();});
    });
})(window.jQuery);
});
</script>
