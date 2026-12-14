<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<style>
.hw-st-wrap * { box-sizing: border-box; }
.hw-st-card {
    background: #ffffff;
    color: #0f2a4c;
    padding: 20px;
    border: 1px solid #e5edf7;
    border-radius: 14px;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.22, 1, 0.36, 1);
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 92px;
    gap: 14px;
}
.hw-st-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(15, 42, 76, 0.10);
}
.hw-st-card-title {
    font-weight: 700;
    font-size: 17px;
    color: #0f2a4c;
    overflow-wrap: break-word;
    word-break: break-word;
}
.hw-st-back {
    background: #ffffff;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    border: 1px solid #cbd5e1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    margin-bottom: 16px;
}
.hw-st-item {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 20px;
    margin-bottom: 16px;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    overflow-wrap: break-word;
    word-break: break-word;
}
.hw-st-item h5 {
    font-size: 17px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 8px 0;
}
.hw-st-desc {
    font-size: 14px;
    color: #334155;
    line-height: 1.6;
    white-space: pre-line;
    margin-bottom: 14px;
}
.hw-st-meta {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    border-top: 1px solid #f1f5f9;
    padding-top: 12px;
    font-size: 12.5px;
    color: #64748b;
}
</style>

<section class="edu_admin_content hw-st-wrap">
    <div id="hwStudentSubjectsView" style="padding:20px;">
        <h3 class="mb-4">Homework — Select Subject</h3>
        <?php if (empty($subjects)): ?>
            <div class="p-4 bg-white rounded border text-center text-muted">No subjects are assigned to your active batch yet.</div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($subjects as $sub): ?>
                    <div class="col-md-6 col-12">
                        <div class="hw-st-card hwSelectSubjectCard"
                             data-id="<?php echo (int) $sub['id']; ?>"
                             data-name="<?php echo html_escape($sub['subject_name']); ?>">
                            <div class="d-flex align-items-center" style="gap:14px;min-width:0;">
                                <img src="<?php echo base_url('assets/images/subjects.png'); ?>" height="42" alt="">
                                <span class="hw-st-card-title"><?php echo html_escape($sub['subject_name']); ?></span>
                            </div>
                            <i class="fa fa-chevron-right text-muted"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <div id="hwStudentTopicsView" style="display:none;padding:20px;">
        <button type="button" class="hw-st-back" id="hwBackToSubjects"><i class="fa fa-arrow-left"></i></button>
        <h3 class="mb-1" id="hwTopicViewHeading">Select Topic</h3>
        <p class="text-muted mb-4" id="hwTopicViewSub"></p>
        <div class="row" id="hwTopicsList"></div>
    </div>

    <div id="hwStudentListView" style="display:none;padding:20px;">
        <button type="button" class="hw-st-back" id="hwBackToTopics"><i class="fa fa-arrow-left"></i></button>
        <h3 class="mb-1" id="hwListHeading">Homework</h3>
        <p class="text-muted mb-4" id="hwListSub"></p>
        <div id="hwItemsList"></div>
    </div>
</section>

<script>
window.addEventListener('load', function () {
    if (!window.jQuery) return;
    (function ($) {
        var feedUrl = <?php echo json_encode(base_url('homework_ajax/student_feed')); ?>;
        var curSubjectId = '';
        var curSubjectName = '';

        function esc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }

        $(document).on('click', '.hwSelectSubjectCard', function () {
            curSubjectId = $(this).data('id');
            curSubjectName = $(this).data('name');
            $('#hwStudentSubjectsView').hide();
            $('#hwStudentListView').hide();
            $('#hwTopicViewHeading').text(curSubjectName + ' — Select Topic');
            $('#hwTopicViewSub').text('Choose a chapter/topic to view assigned homework.');
            $('#hwTopicsList').html('<div class="col-12 text-center p-4 text-muted">Loading topics...</div>');
            $('#hwStudentTopicsView').show();

            $.post(feedUrl, { subject_id: curSubjectId }, function (res) {
                if (typeof res === 'string') res = JSON.parse(res);
                var list = (res && res.chapters) || [];
                if (!list.length) {
                    $('#hwTopicsList').html('<div class="col-12 p-4 bg-white rounded border text-center text-muted">No chapters or homework available for this subject yet.</div>');
                    return;
                }
                var html = '';
                list.forEach(function (ch) {
                    var badge = ch.homework_count > 0
                        ? '<span class="badge badge-primary">' + ch.homework_count + ' Homework</span>'
                        : '<span class="badge badge-light text-muted">0</span>';
                    html += '<div class="col-md-6 col-12">' +
                        '<div class="hw-st-card hwSelectTopicCard" data-id="' + esc(ch.id) + '" data-name="' + esc(ch.chapter_name) + '">' +
                            '<span class="hw-st-card-title">' + esc(ch.chapter_name) + '</span>' +
                            badge +
                        '</div>' +
                    '</div>';
                });
                $('#hwTopicsList').html(html);
            });
        });

        $(document).on('click', '.hwSelectTopicCard', function () {
            var topicId = $(this).data('id');
            var topicName = $(this).data('name');
            $('#hwStudentTopicsView').hide();
            $('#hwListHeading').text(topicName);
            $('#hwListSub').text(curSubjectName);
            $('#hwItemsList').html('<div class="text-center p-4 text-muted">Loading homework...</div>');
            $('#hwStudentListView').show();

            $.post(feedUrl, { subject_id: curSubjectId, topic_id: topicId }, function (res) {
                if (typeof res === 'string') res = JSON.parse(res);
                var items = (res && res.homeworks) || [];
                if (!items.length) {
                    $('#hwItemsList').html('<div class="p-4 bg-white rounded border text-center text-muted">No homework assigned under this topic yet.</div>');
                    return;
                }
                var html = '';
                items.forEach(function (hw) {
                    var fileBtn = hw.has_file
                        ? '<a href="' + esc(hw.file_url) + '" target="_blank" rel="noopener" class="edu_admin_btn" style="padding:7px 14px;font-size:13px;"><i class="fa fa-paperclip"></i> Open Attachment</a>'
                        : '';
                    html += '<div class="hw-st-item">' +
                        '<h5>' + esc(hw.title) + '</h5>' +
                        '<div class="hw-st-desc">' + esc(hw.description) + '</div>' +
                        '<div class="hw-st-meta">' +
                            '<div><i class="fa fa-calendar mr-1"></i> ' + esc(hw.date_formatted || hw.date) + ' &nbsp;&bull;&nbsp; <i class="fa fa-user mr-1"></i> ' + esc(hw.teacher_name) + '</div>' +
                            '<div>' + fileBtn + '</div>' +
                        '</div>' +
                    '</div>';
                });
                $('#hwItemsList').html(html);
            });
        });

        $('#hwBackToSubjects').on('click', function () {
            $('#hwStudentTopicsView').hide();
            $('#hwStudentSubjectsView').show();
        });

        $('#hwBackToTopics').on('click', function () {
            $('#hwStudentListView').hide();
            $('#hwStudentTopicsView').show();
        });
    })(window.jQuery);
});
</script>
