<section class="edu_admin_content">
    <div class="edu_admin_right sectionHolder">
	    <div class="edu_admin_informationdiv sectionHolder mb-4">
            <div class="edu_main_wrapper" style="border-radius:14px;padding:20px;border:1px solid #e5e7eb;background:#fff;">
                <h3 style="margin:0 0 8px;font-weight:700;">MCQ Test Module Reset</h3>
                <p style="margin:0 0 14px;color:#475569;">
                    Legacy MCQ create/edit code has been removed as requested. V2 will be rebuilt from scratch.
                </p>
                <div style="padding:12px;border:1px dashed #cbd5e1;border-radius:10px;background:#f8fafc;color:#334155;">
                    <strong>Current status:</strong> Old UI + old edit flow removed from this page.
                    <br>
                    <span style="font-size:13px;">Next step: implement clean V2 schema + APIs + UI in small verified steps.</span>
	                </div>
                <div style="margin-top:16px;padding:14px;border:1px solid #fecaca;border-radius:10px;background:#fff7f7;color:#7f1d1d;">
                    <h4 style="margin:0 0 8px;font-size:16px;font-weight:700;">Database teardown (legacy MCQ)</h4>
                    <p style="margin:0 0 10px;font-size:13px;">
                        This will permanently drop old MCQ tables:
                        <code>exam_batches</code>, <code>exam_test_meta</code>, <code>test_topics</code>, <code>test_folders</code>,
                        <code>mock_result</code>, <code>practice_result</code>, <code>exams</code>.
                    </p>
                    <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
                        <input id="mcqTeardownConfirm" type="text" class="form-control" style="max-width:260px;" placeholder="Type DELETE MCQ">
                        <button type="button" id="mcqTeardownBtn" class="btn btn-danger">Drop legacy MCQ tables</button>
                        <span id="mcqTeardownResult" style="font-size:13px;"></span>
	                        </div>
	                    </div>
	                </div>
	        </div>
	</div>
</section>

<script>
    $(document).on('click', '#mcqTeardownBtn', function(){
        var txt = $.trim($('#mcqTeardownConfirm').val() || '');
        if(txt !== 'DELETE MCQ'){
            toastr.error('Type DELETE MCQ exactly to continue.');
            return;
        }
        var $btn = $(this);
        var $out = $('#mcqTeardownResult');
        $btn.prop('disabled', true).text('Dropping...');
        $out.text('');
        $.ajax({
            type: 'POST',
            url: base_url + 'ajaxcall/nex_drop_legacy_mcq_tables',
            headers: {'X-Requested-With': 'XMLHttpRequest'},
            dataType: 'json',
            data: {confirm: txt},
            success: function(resp){
                $btn.prop('disabled', false).text('Drop legacy MCQ tables');
                if(resp && (resp.status === 1 || resp.status === '1')){
                    var list = (resp.dropped || []).join(', ');
                    $out.css('color', '#166534').text('Done. Dropped: ' + list);
                    toastr.success(resp.msg || 'Legacy MCQ tables dropped.');
                }else{
                    $out.css('color', '#991b1b').text((resp && resp.msg) ? resp.msg : 'Teardown failed.');
                    toastr.error((resp && resp.msg) ? resp.msg : 'Teardown failed.');
                }
            },
            error: function(){
                $btn.prop('disabled', false).text('Drop legacy MCQ tables');
                $out.css('color', '#991b1b').text('Request failed.');
                toastr.error('Request failed.');
            }
		});
	});
</script>
    