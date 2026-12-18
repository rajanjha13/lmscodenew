<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.teacher_dashboard_main {
    background: linear-gradient(180deg, #f1f5f9 0%, #e2e8f0 100%);
    min-height: 100vh;
    padding: 32px 16px 48px;
    font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
    color: #0f172a;
}

.td_shell {
    max-width: 780px;
    margin: 0 auto;
}

.td_hero {
    background: linear-gradient(135deg, #1e1b4b 0%, #312e81 55%, #4338ca 100%);
    border-radius: 20px;
    padding: 26px 28px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    box-shadow: 0 18px 38px -14px rgba(49, 46, 129, 0.45);
    margin-bottom: 22px;
}

.td_hero_badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 4px 10px;
    border-radius: 999px;
    background: rgba(255, 255, 255, 0.14);
    color: #c7d2fe;
    margin-bottom: 10px;
}

.td_hero h2 {
    font-size: 24px;
    font-weight: 700;
    line-height: 1.25;
    margin-bottom: 6px;
}

.td_hero p {
    font-size: 14px;
    color: #cbd5e1;
    line-height: 1.5;
}

.td_hero_art {
    width: 92px;
    height: 92px;
    flex-shrink: 0;
    border-radius: 18px;
    background: rgba(255, 255, 255, 0.1);
    border: 1px solid rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
}

.td_card {
    background: #ffffff;
    border-radius: 20px;
    padding: 26px 28px 28px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 12px 30px -12px rgba(15, 23, 42, 0.12);
}

.td_stepper {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-bottom: 24px;
}

.td_step_pill {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px 12px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
}

.td_step_pill.active {
    background: #eef2ff;
    border-color: #6366f1;
}

.td_step_pill.done {
    background: #ecfdf5;
    border-color: #10b981;
}

.td_step_num {
    width: 26px;
    height: 26px;
    border-radius: 999px;
    background: #e2e8f0;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.td_step_pill.active .td_step_num {
    background: #4f46e5;
    color: #fff;
}

.td_step_pill.done .td_step_num {
    background: #10b981;
    color: #fff;
}

.td_step_meta {
    min-width: 0;
}

.td_step_label {
    font-size: 11px;
    font-weight: 600;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.td_step_title {
    font-size: 13px;
    font-weight: 700;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.td_field {
    margin-bottom: 18px;
}

.td_field_head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 7px;
}

.td_field_head label {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
}

.td_field_step {
    font-size: 11px;
    font-weight: 600;
    color: #6366f1;
    background: #eef2ff;
    padding: 2px 8px;
    border-radius: 999px;
}

/* Searchable Select Widget */
.ss_wrap {
    position: relative;
}

.ss_native {
    position: absolute !important;
    opacity: 0 !important;
    pointer-events: none !important;
    width: 1px !important;
    height: 1px !important;
}

.ss_trigger {
    width: 100%;
    min-height: 46px;
    padding: 10px 38px 10px 14px;
    border-radius: 12px;
    border: 1.5px solid #cbd5e1;
    background: #f8fafc;
    color: #0f172a;
    font-size: 14px;
    font-weight: 500;
    text-align: left;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: border-color 0.2s ease, background 0.2s ease, box-shadow 0.2s ease;
    position: relative;
}

.ss_trigger:hover:not(:disabled) {
    border-color: #94a3b8;
    background: #ffffff;
}

.ss_trigger.open,
.ss_trigger:focus {
    outline: none;
    border-color: #4f46e5;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.14);
}

.ss_trigger_text {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.ss_trigger_text.placeholder {
    color: #64748b;
    font-weight: 400;
}

.ss_caret {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    pointer-events: none;
    transition: transform 0.2s ease;
}

.ss_trigger.open .ss_caret {
    transform: translateY(-50%) rotate(180deg);
}

.ss_dropdown {
    display: none;
    position: absolute;
    left: 0;
    right: 0;
    top: calc(100% + 6px);
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    box-shadow: 0 18px 36px -10px rgba(15, 23, 42, 0.2);
    z-index: 90;
    overflow: hidden;
}

.ss_dropdown.open {
    display: block;
}

.ss_search_box {
    padding: 8px 10px;
    border-bottom: 1px solid #e2e8f0;
    background: #f8fafc;
    display: flex;
    align-items: center;
    gap: 8px;
}

.ss_search_input {
    width: 100%;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    padding: 7px 10px;
    font-size: 13px;
    color: #0f172a;
    background: #fff;
    outline: none;
}

.ss_search_input:focus {
    border-color: #4f46e5;
}

.ss_options {
    max-height: 220px;
    overflow-y: auto;
    padding: 4px;
}

.ss_option {
    padding: 9px 12px;
    border-radius: 8px;
    font-size: 13.5px;
    color: #1e293b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

.ss_option:hover {
    background: #eef2ff;
    color: #3730a3;
}

.ss_option.selected {
    background: #e0e7ff;
    color: #312e81;
    font-weight: 600;
}

.ss_empty {
    padding: 14px 12px;
    text-align: center;
    font-size: 13px;
    color: #64748b;
}

.td_submit_btn {
    width: 100%;
    min-height: 50px;
    margin-top: 8px;
    border: 0;
    border-radius: 14px;
    background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
    color: #ffffff;
    font-size: 15px;
    font-weight: 700;
    letter-spacing: 0.02em;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 10px 24px -8px rgba(79, 70, 229, 0.55);
    transition: transform 0.15s ease, box-shadow 0.2s ease, opacity 0.2s ease;
}

.td_submit_btn:hover:not(:disabled) {
    transform: translateY(-1px);
    box-shadow: 0 14px 28px -8px rgba(79, 70, 229, 0.65);
}

.td_submit_btn:disabled {
    background: #cbd5e1;
    color: #64748b;
    box-shadow: none;
    cursor: not-allowed;
}

.td_info {
    margin-top: 16px;
    padding: 12px 14px;
    border-radius: 12px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-size: 12.5px;
    color: #475569;
    display: flex;
    align-items: center;
    gap: 10px;
}

.error_message {
    background: #fef2f2;
    border: 1px solid #fecaca;
    color: #b91c1c;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 13px;
    margin-bottom: 16px;
    display: flex;
    align-items: center;
    gap: 8px;
}

@media (max-width: 640px) {
    .td_hero {
        padding: 20px;
        flex-direction: column;
        align-items: flex-start;
    }
    .td_hero_art {
        display: none;
    }
    .td_card {
        padding: 20px 16px;
    }
    .td_stepper {
        grid-template-columns: 1fr;
    }
}
</style>

<div class="teacher_dashboard_main">
    <div class="td_shell">
        <div class="td_hero">
            <div>
                <div class="td_hero_badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="8"/></svg>
                    Live Class Studio
                </div>
                <h2>Welcome, <?php echo html_escape($teacher_name); ?></h2>
                <p>Complete the 3 quick steps below to launch your live class with HD video, chat, polls &amp; student controls.</p>
            </div>
            <div class="td_hero_art" aria-hidden="true">
                <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="#e0e7ff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="2" y="5" width="15" height="14" rx="2.5" fill="rgba(255,255,255,0.12)"/>
                    <path d="M17 10l5-3v10l-5-3z" fill="rgba(255,255,255,0.2)"/>
                    <circle cx="9.5" cy="12" r="2.2" fill="#34d399" stroke="none"/>
                </svg>
            </div>
        </div>

        <div class="td_card">
            <div class="td_stepper">
                <div class="td_step_pill active" id="stepPill1">
                    <span class="td_step_num">1</span>
                    <div class="td_step_meta">
                        <div class="td_step_label">Step 1</div>
                        <div class="td_step_title" id="stepTitle1">Select Batch</div>
                    </div>
                </div>
                <div class="td_step_pill" id="stepPill2">
                    <span class="td_step_num">2</span>
                    <div class="td_step_meta">
                        <div class="td_step_label">Step 2</div>
                        <div class="td_step_title" id="stepTitle2">Select Subject</div>
                    </div>
                </div>
                <div class="td_step_pill" id="stepPill3">
                    <span class="td_step_num">3</span>
                    <div class="td_step_meta">
                        <div class="td_step_label">Step 3</div>
                        <div class="td_step_title" id="stepTitle3">Select Topic</div>
                    </div>
                </div>
            </div>

            <?php if($this->session->flashdata('error')): ?>
            <div class="error_message">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                <span><?php echo html_escape($this->session->flashdata('error')); ?></span>
            </div>
            <?php endif; ?>

            <form id="liveClassForm" method="post" target="_blank" action="<?php echo base_url('teacher-jetsi-meeting');?>">
                <input type="hidden" name="<?php echo html_escape($this->security->get_csrf_token_name()); ?>" value="<?php echo html_escape($this->security->get_csrf_hash()); ?>">
                <!-- Step 1: Batch -->
                <div class="td_field">
                    <div class="td_field_head">
                        <label for="batch_select">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            Select Batch <sup style="color:#dc2626;">*</sup>
                        </label>
                        <span class="td_field_step">Step 1 of 3</span>
                    </div>
                    <select class="require" name="batch_id" id="batch_select">
                        <option value="">Choose a batch...</option>
                        <?php
                        if(!empty($batches)){
                            foreach($batches as $batch){
                                echo '<option value="'.$batch['id'].'" data-batch-id="'.$batch['id'].'">'.$batch['batch_name'].'</option>';
                            }
                        }
                        ?>
                    </select>
                </div>

                <!-- Step 2: Subject -->
                <div class="td_field">
                    <div class="td_field_head">
                        <label for="subject_select">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                            Select Subject <sup style="color:#dc2626;">*</sup>
                        </label>
                        <span class="td_field_step">Step 2 of 3</span>
                    </div>
                    <select class="require" name="subject_id" id="subject_select">
                        <option value="">First select a batch...</option>
                    </select>
                </div>

                <!-- Step 3: Topic/Chapter -->
                <div class="td_field">
                    <div class="td_field_head">
                        <label for="chapter_select">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
                            Select Topic / Chapter <sup style="color:#dc2626;">*</sup>
                        </label>
                        <span class="td_field_step">Step 3 of 3</span>
                    </div>
                    <select class="require" name="chapter_id" id="chapter_select">
                        <option value="">First select a subject...</option>
                    </select>
                </div>

                <input type="hidden" name="live_class_id" id="live_class_id" value="">

                <button type="submit" class="td_submit_btn" id="startClassBtn" disabled>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    <span>Start Live Class</span>
                </button>

                <div class="td_info">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#4f46e5" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    <span>Students in the selected batch will automatically receive a live class notification when you start.</span>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?php echo base_url();?>assets/js/jquery.min.js"></script>
<script>
var base_url = "<?php echo base_url();?>";
window.NEX_CSRF = {name: <?php echo json_encode($this->security->get_csrf_token_name()); ?>, value: <?php echo json_encode($this->security->get_csrf_hash()); ?>};
if (window.jQuery) { jQuery.ajaxPrefilter(function(options) {
  if (!window.NEX_CSRF || !window.NEX_CSRF.value) return;
  var method = (options.type || options.method || 'GET').toUpperCase();
  if (method === 'GET' || /\/api\//.test(options.url || '')) return;
  if (options.data instanceof FormData) options.data.set(window.NEX_CSRF.name, window.NEX_CSRF.value);
  else if (typeof options.data === 'string') options.data += (options.data ? '&' : '') + encodeURIComponent(window.NEX_CSRF.name) + '=' + encodeURIComponent(window.NEX_CSRF.value);
  else options.data = jQuery.extend({}, options.data || {}, {[window.NEX_CSRF.name]: window.NEX_CSRF.value});
}); }

$(document).ready(function(){
    var $batch    = $('#batch_select');
    var $subject  = $('#subject_select');
    var $chapter  = $('#chapter_select');
    var $startBtn = $('#startClassBtn');
    var $liveClassId = $('#live_class_id');

    function createSearchableSelect($select, searchPlaceholder) {
        $select.addClass('ss_native');
        var $wrap = $('<div class="ss_wrap"></div>');
        var $trigger = $('<button type="button" class="ss_trigger"><span class="ss_trigger_text placeholder"></span><svg class="ss_caret" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg></button>');
        var $dropdown = $('<div class="ss_dropdown"><div class="ss_search_box"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg><input type="text" class="ss_search_input" placeholder="' + searchPlaceholder + '"></div><div class="ss_options"></div></div>');

        $select.after($wrap);
        $wrap.append($select).append($trigger).append($dropdown);

        var $triggerText = $trigger.find('.ss_trigger_text');
        var $search = $dropdown.find('.ss_search_input');
        var $options = $dropdown.find('.ss_options');

        function renderOptions(filter) {
            var q = (filter || '').toLowerCase().trim();
            $options.empty();
            var count = 0;
            $select.find('option').each(function () {
                var val = $(this).attr('value') || '';
                var text = $(this).text();
                if (!val && q) return;
                if (q && text.toLowerCase().indexOf(q) === -1) return;
                count++;
                var $opt = $('<div class="ss_option"></div>').text(text).attr('data-val', val);
                if (val && val === ($select.val() || '')) $opt.addClass('selected');
                $opt.on('click', function (e) {
                    e.stopPropagation();
                    $select.val(val).trigger('change');
                    closeDropdown();
                    syncLabel();
                });
                $options.append($opt);
            });
            if (count === 0) {
                $options.append('<div class="ss_empty">No matches found</div>');
            }
        }

        function syncLabel() {
            var $sel = $select.find('option:selected');
            var val = $select.val() || '';
            var txt = $sel.length ? $sel.text() : 'Select...';
            $triggerText.text(txt).toggleClass('placeholder', !val);
        }

        function closeDropdown() {
            $dropdown.removeClass('open');
            $trigger.removeClass('open');
        }

        $trigger.on('click', function (e) {
            e.stopPropagation();
            var willOpen = !$dropdown.hasClass('open');
            $('.ss_dropdown.open').not($dropdown).removeClass('open');
            $('.ss_trigger.open').not($trigger).removeClass('open');
            if (willOpen) {
                $search.val('');
                renderOptions('');
                $dropdown.addClass('open');
                $trigger.addClass('open');
                setTimeout(function () { $search.focus(); }, 10);
            } else {
                closeDropdown();
            }
        });

        $search.on('input', function () {
            renderOptions($(this).val());
        });

        $dropdown.on('click', function (e) {
            e.stopPropagation();
        });

        syncLabel();
        return { sync: function () { syncLabel(); if ($dropdown.hasClass('open')) renderOptions($search.val()); } };
    }

    $(document).on('click', function () {
        $('.ss_dropdown.open').removeClass('open');
        $('.ss_trigger.open').removeClass('open');
    });

    var batchUi = createSearchableSelect($batch, 'Search batch...');
    var subjectUi = createSearchableSelect($subject, 'Search subject...');
    var chapterUi = createSearchableSelect($chapter, 'Search topic / chapter...');

    function updateStepper() {
        var hasBatch = !!$batch.val();
        var hasSubj  = !!$subject.val();
        var hasChap  = !!$chapter.val();

        $('#stepPill1').toggleClass('done', hasBatch).toggleClass('active', !hasBatch);
        $('#stepPill2').toggleClass('done', hasSubj).toggleClass('active', hasBatch && !hasSubj);
        $('#stepPill3').toggleClass('done', hasChap).toggleClass('active', hasBatch && hasSubj && !hasChap);

        $('#stepTitle1').text(hasBatch ? $batch.find('option:selected').text() : 'Select Batch');
        $('#stepTitle2').text(hasSubj ? $subject.find('option:selected').text() : 'Select Subject');
        $('#stepTitle3').text(hasChap ? $chapter.find('option:selected').text() : 'Select Topic');
    }

    function safeParse(resp){
        if (resp !== null && typeof resp === 'object') { return resp; }
        try { return JSON.parse(resp); } catch (e) { return null; }
    }

    function setBtnState(){
        var ready = ($batch.val() && $subject.val() && $chapter.val());
        $startBtn.prop('disabled', !ready);
        updateStepper();
    }

    function loadJitsiConfig(batchId){
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/get_jetsi_live_class_id',
            data: { batch_id: batchId },
            success: function(resp){
                var parsed = safeParse(resp);
                if (parsed && parsed.status == '1' && parsed.live_class_id) {
                    $liveClassId.val(parsed.live_class_id);
                } else {
                    $liveClassId.val('');
                }
                setBtnState();
            },
            error: function(){
                $liveClassId.val('');
                setBtnState();
            }
        });
    }

    function loadSubjects(batchId){
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/get_batch_subjects',
            data: { batch_id: batchId },
            success: function(resp){
                var parsed = safeParse(resp);
                if (parsed && parsed.status == '1' && parsed.html) {
                    $subject.html(parsed.html);
                } else {
                    $subject.html('<option value="">No subjects available</option>');
                }
                subjectUi.sync();
                setBtnState();
            },
            error: function(){
                $subject.html('<option value="">Error loading subjects</option>');
                subjectUi.sync();
                setBtnState();
            }
        });
    }

    function loadChapters(subjectId, batchId){
        $.ajax({
            method: 'POST',
            url: base_url + 'ajaxcall/get_subject_chapters',
            data: { subject_id: subjectId, batch_id: batchId },
            success: function(resp){
                var parsed = safeParse(resp);
                if (parsed && parsed.status == '1' && parsed.html) {
                    $chapter.html(parsed.html);
                } else {
                    $chapter.html('<option value="">No topics available</option>');
                }
                chapterUi.sync();
                setBtnState();
            },
            error: function(){
                $chapter.html('<option value="">Error loading topics</option>');
                chapterUi.sync();
                setBtnState();
            }
        });
    }

    $batch.on('change', function(){
        var batchId = $(this).val();
        $subject.html('<option value="">Loading subjects...</option>');
        $chapter.html('<option value="">First select a subject...</option>');
        $liveClassId.val('');
        batchUi.sync();
        subjectUi.sync();
        chapterUi.sync();

        if (!batchId) {
            $subject.html('<option value="">First select a batch...</option>');
            subjectUi.sync();
            setBtnState();
            return;
        }

        loadJitsiConfig(batchId);
        loadSubjects(batchId);
        setBtnState();
    });

    $subject.on('change', function(){
        var subjectId = $(this).val();
        var batchId = $batch.val();

        $chapter.html('<option value="">Loading topics...</option>');
        subjectUi.sync();
        chapterUi.sync();

        if (!subjectId || !batchId) {
            $chapter.html('<option value="">First select a subject...</option>');
            chapterUi.sync();
            setBtnState();
            return;
        }

        loadChapters(subjectId, batchId);
    });

    $chapter.on('change', function(){
        chapterUi.sync();
        setBtnState();
    });

    $('#liveClassForm').on('submit', function(e){
        if ($startBtn.prop('disabled') || !$batch.val() || !$subject.val() || !$chapter.val()) {
            e.preventDefault();
            alert('Please fill all required fields');
            return false;
        }
        return true;
    });

    setBtnState();
});
</script>
