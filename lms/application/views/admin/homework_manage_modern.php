<?php
defined('BASEPATH') OR exit('No direct script access allowed');
?>
<style>
.hw-mgr-wrap * { box-sizing: border-box; }
.hw-filter-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 20px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.03);
}
.hw-subject-group {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    margin-bottom: 16px;
    overflow: hidden;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.03);
}
.hw-subject-head {
    padding: 15px 20px;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    cursor: pointer;
    font-weight: 800;
    color: #0f172a;
}
.hw-topic-block {
    margin: 12px 16px;
    border: 1px solid #eef2f6;
    border-radius: 10px;
    overflow: hidden;
}
.hw-topic-head {
    background: #f1f5f9;
    padding: 10px 14px;
    font-weight: 700;
    font-size: 13.5px;
    color: #1e293b;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.hw-item-row {
    padding: 14px 16px;
    border-top: 1px solid #f1f5f9;
    display: flex;
    flex-wrap: wrap;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    background: #ffffff;
    transition: background 0.2s cubic-bezier(0.22, 1, 0.36, 1);
}
.hw-item-row:hover { background: #f8fafc; }
.hw-item-main { flex: 1; min-width: 240px; overflow-wrap: break-word; word-break: break-word; }
.hw-item-title { font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 4px; }
.hw-item-desc { font-size: 13px; color: #475569; margin-bottom: 8px; line-height: 1.5; white-space: pre-line; }
.hw-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
    margin-right: 6px;
    margin-bottom: 4px;
}
.hw-chip-batch { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
.hw-chip-date  { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
.hw-chip-file  { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; text-decoration: none !important; }
.hw-popup-box {
    max-width: 680px;
    margin: 28px auto;
    background: #ffffff;
    border-radius: 18px;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
}
.hw-popup-head {
    background: linear-gradient(135deg, var(--Primary-Color, #1e3a5f) 0%, #2563eb 100%);
    color: #ffffff;
    padding: 20px 24px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.hw-popup-head h4 { color: #ffffff !important; margin: 0; font-size: 19px; font-weight: 800; }
.hw-popup-body { padding: 22px 24px; }
.hw-popup-body label {
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #475569;
    margin-bottom: 6px;
    display: block;
}
</style>

<section class="edu_admin_content hw-mgr-wrap">
    <div class="edu_admin_right sectionHolder">
        <div class="edu_btn_wrapper sectionHolder padderBottom30 d-flex flex-wrap align-items-center justify-content-between" style="gap:12px;">
            <div>
                <h4 class="mb-1" style="font-weight:800;color:#0f172a;">Homework Manager</h4>
                <p class="text-muted small mb-0">Assign homework in the exact Video Lecture sequence: Batch(es) &rarr; Subject &rarr; Topic (Chapter).</p>
            </div>
            <button type="button" id="hwOpenAddBtn" class="edu_admin_btn">
                <i class="icofont-plus"></i> Add Homework
            </button>
        </div>

        <!-- Top Filter Bar: Search + Batch -> Subject -> Topic -->
        <div class="hw-filter-card">
            <div class="row align-items-end">
                <div class="col-lg-3 col-md-6 col-12 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Batch</label>
                    <select id="hwFilterBatch" class="form-control">
                        <option value="">All Batches</option>
                        <?php foreach ($batches as $b): ?>
                            <option value="<?php echo (int) $b['id']; ?>"><?php echo html_escape($b['batch_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Subject</label>
                    <select id="hwFilterSubject" class="form-control">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?php echo (int) $s['id']; ?>"><?php echo html_escape($s['subject_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Topic / Chapter</label>
                    <select id="hwFilterTopic" class="form-control">
                        <option value="">All Topics</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 col-12 mb-2">
                    <label class="small font-weight-bold text-muted mb-1">Search</label>
                    <input type="text" id="hwFilterSearch" class="form-control" placeholder="Search title or instructions...">
                </div>
            </div>
        </div>

        <!-- Folder Grouped Container (Subject -> Topic -> Homework Items) -->
        <div id="hwFolderContainer">
            <div class="text-center p-5 bg-white rounded border text-muted">Loading homework...</div>
        </div>
    </div>
</section>

<!-- Add / Edit Homework Modal (Same Sequence as Video Lecture Manager) -->
<div id="hwModalPopup" class="hw-popup-box mfp-hide">
    <div class="hw-popup-head">
        <h4 id="hwModalTitle">Add Homework</h4>
        <button type="button" class="close text-white border-0 bg-transparent" onclick="$.magnificPopup.close();" style="font-size:24px;line-height:1;cursor:pointer;">&times;</button>
    </div>
    <div class="hw-popup-body">
        <form id="hwSaveForm" enctype="multipart/form-data" autocomplete="off">
            <input type="hidden" name="id" id="hwFormId" value="">
            <div class="row">
                <div class="col-12 mb-3">
                    <label>Homework Title <sup>*</sup></label>
                    <input type="text" name="title" id="hwFormTitle" class="form-control" placeholder="e.g. Chapter 4 Practice Sheet — Depreciation" required>
                </div>

                <div class="col-12 mb-3">
                    <label>Batch(es) <sup>*</sup></label>
                    <select name="batch[]" id="hwFormBatch" class="form-control" multiple="multiple" style="width:100%;">
                        <?php foreach ($batches as $b): ?>
                            <option value="<?php echo (int) $b['id']; ?>"><?php echo html_escape($b['batch_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted">Select one or multiple batches — shared subjects load automatically.</small>
                </div>

                <div class="col-md-6 col-12 mb-3">
                    <label>Subject <sup>*</sup></label>
                    <select name="subject_id" id="hwFormSubject" class="form-control" required>
                        <option value="">Select Subject</option>
                    </select>
                </div>

                <div class="col-md-6 col-12 mb-3">
                    <label>Topic / Chapter <sup>*</sup></label>
                    <select name="topic" id="hwFormTopic" class="form-control" required>
                        <option value="">Select Topic / Chapter</option>
                    </select>
                </div>

                <div class="col-md-6 col-12 mb-3">
                    <label>Homework / Due Date <sup>*</sup></label>
                    <input type="date" name="date" id="hwFormDate" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="col-md-6 col-12 mb-3">
                    <label>Attachment (Optional PDF / Image)</label>
                    <input type="file" name="homework_file" id="hwFormFile" class="form-control" accept=".pdf,.png,.jpg,.jpeg,.webp,.doc,.docx">
                    <?php
                        $gd_role = (int) $this->session->userdata('role');
                        $gd_admin_id = ($gd_role === 1) ? (int) $this->session->userdata('uid') : (int) $this->session->userdata('admin_id');
                        $gd_connected = false;
                        if ($gd_admin_id > 0) {
                            try {
                                $this->load->library('GoogleDriveCredentialManager', null, 'gdrive');
                                $gd_connected = (bool) $this->gdrive->isConnected($gd_admin_id);
                            } catch (Throwable $e) {
                                $gd_connected = false;
                            }
                        }
                    ?>
                    <input type="checkbox" id="hwDriveToggle" <?php echo $gd_connected ? 'checked' : ''; ?> style="display:none;">
                    <input type="hidden" name="gdrive_file_id" id="hwGdriveFileId" value="">
                    <small id="hwCurrentFileNote" class="text-primary font-weight-bold d-block mt-1"></small>
                </div>

                <div class="col-12 mb-4">
                    <label>Homework Instructions / Questions <sup>*</sup></label>
                    <textarea name="description" id="hwFormDesc" rows="4" class="form-control" placeholder="Write questions, page numbers, or instructions clearly..." required></textarea>
                </div>

                <div class="col-12 d-flex justify-content-end" style="gap:10px;">
                    <button type="button" class="btn btn-secondary" onclick="$.magnificPopup.close();">Cancel</button>
                    <button type="submit" id="hwSubmitBtn" class="btn btn-dark font-weight-bold px-4" style="border-radius:8px;height:40px;">Save Homework</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="<?php echo base_url('assets/js/gdrive-material-upload.js?v=2'); ?>"></script>
<script>
window.addEventListener('load', function () {
    if (!window.jQuery) return;
    (function ($) {
        var urls = {
            list:     <?php echo json_encode(base_url('homework_ajax/list')); ?>,
            save:     <?php echo json_encode(base_url('homework_ajax/save')); ?>,
            del:      <?php echo json_encode(base_url('homework_ajax/delete')); ?>,
            status:   <?php echo json_encode(base_url('homework_ajax/status')); ?>,
            subjects: <?php echo json_encode(base_url('ajaxcall/get_subjects')); ?>,
            chapters: <?php echo json_encode(base_url('ajaxcall/get_subject_chapters')); ?>
        };

        var itemsCache = {};
        var pendingEditSubject = '';
        var pendingEditTopic = '';
        var searchTimer = null;

        function notify(msg, ok) {
            if (window.toastr) ok ? toastr.success(msg) : toastr.error(msg);
            else alert(msg);
        }
        function esc(v) { return $('<div>').text(v == null ? '' : String(v)).html(); }

        var hwState = { batch: '', subject: '', chapter: '' };
        var hwTree = {};

        function renderHwFolders() {
            var $c = $('#hwFolderContainer');
            var q = ($('#hwFilterSearch').val() || '').toLowerCase().trim();
            var allBatches = Object.keys(hwTree);
            if (!allBatches.length) {
                $c.html('<div class="text-center p-5 bg-white rounded border text-muted">No homework found for the selected filters. Click <strong>Add Homework</strong> to assign one.</div>');
                return;
            }

            var html = '';
            // Level 1: Batches
            if (!hwState.batch) {
                var bList = allBatches.filter(function(b) {
                    return !q || b.toLowerCase().indexOf(q) !== -1 || Object.keys(hwTree[b]).some(function(s) {
                        return s.toLowerCase().indexOf(q) !== -1 || Object.keys(hwTree[b][s]).some(function(ch) {
                            return ch.toLowerCase().indexOf(q) !== -1 || hwTree[b][s][ch].some(function(it) {
                                return (it.title || '').toLowerCase().indexOf(q) !== -1 || (it.description || '').toLowerCase().indexOf(q) !== -1;
                            });
                        });
                    });
                });
                if (!bList.length) {
                    $c.html('<div class="text-center p-5 text-muted">No batches or homework found matching "<strong>' + esc(q) + '</strong>"</div>');
                    return;
                }
                html += '<div class="row">';
                bList.forEach(function(b) {
                    var subKeys = Object.keys(hwTree[b]);
                    var totalHw = 0;
                    subKeys.forEach(function(s) { Object.keys(hwTree[b][s]).forEach(function(ch) { totalHw += hwTree[b][s][ch].length; }); });
                    html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                        '<div class="hw-folder-batch p-3 d-flex align-items-center justify-content-between" data-batch="' + encodeURIComponent(b) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                        '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-layers text-primary mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + esc(b) + '</h5><small class="text-muted">' + subKeys.length + ' Subject(s) &bull; ' + totalHw + ' Homework</small></div></div>' +
                        '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                        '</div></div>';
                });
                html += '</div>';
            }
            // Level 2: Subjects
            else if (!hwState.subject) {
                html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary hw-back-batches"><i class="icofont-rounded-left"></i> Back to Batches</button>' +
                    '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + esc(hwState.batch) + '</strong></span>' +
                    '</div>';
                var subMap = hwTree[hwState.batch] || {};
                var sList = Object.keys(subMap).filter(function(s) {
                    return !q || s.toLowerCase().indexOf(q) !== -1 || Object.keys(subMap[s]).some(function(ch) {
                        return ch.toLowerCase().indexOf(q) !== -1 || subMap[s][ch].some(function(it) {
                            return (it.title || '').toLowerCase().indexOf(q) !== -1 || (it.description || '').toLowerCase().indexOf(q) !== -1;
                        });
                    });
                });
                if (!sList.length) {
                    html += '<div class="text-center p-4 text-muted">No subjects found matching "<strong>' + esc(q) + '</strong>"</div>';
                } else {
                    html += '<div class="row">';
                    sList.forEach(function(s) {
                        var chKeys = Object.keys(subMap[s]);
                        html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                            '<div class="hw-folder-subject p-3 d-flex align-items-center justify-content-between" data-subject="' + encodeURIComponent(s) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                            '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-folder-open text-warning mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + esc(s) + '</h5><small class="text-muted">' + chKeys.length + ' Chapter(s)</small></div></div>' +
                            '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                            '</div></div>';
                    });
                    html += '</div>';
                }
            }
            // Level 3: Chapters
            else if (!hwState.chapter) {
                html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary hw-back-subjects"><i class="icofont-rounded-left"></i> Back to Subjects</button>' +
                    '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + esc(hwState.batch) + '</strong> &rsaquo; <strong class="text-dark">' + esc(hwState.subject) + '</strong></span>' +
                    '</div>';
                var chMap = (hwTree[hwState.batch] || {})[hwState.subject] || {};
                var cList = Object.keys(chMap).filter(function(ch) {
                    return !q || ch.toLowerCase().indexOf(q) !== -1 || chMap[ch].some(function(it) {
                        return (it.title || '').toLowerCase().indexOf(q) !== -1 || (it.description || '').toLowerCase().indexOf(q) !== -1;
                    });
                });
                if (!cList.length) {
                    html += '<div class="text-center p-4 text-muted">No chapters found matching "<strong>' + esc(q) + '</strong>"</div>';
                } else {
                    html += '<div class="row">';
                    cList.forEach(function(ch) {
                        var cnt = chMap[ch].length;
                        html += '<div class="col-xl-4 col-lg-6 col-md-6 col-sm-12 mb-3">' +
                            '<div class="hw-folder-chapter p-3 d-flex align-items-center justify-content-between" data-chapter="' + encodeURIComponent(ch) + '" style="cursor:pointer;background:#ffffff;border-radius:12px;border:1px solid #e8edf5;box-shadow:0 4px 12px rgba(0,0,0,0.03);">' +
                            '<div class="d-flex align-items-center" style="min-width:0;"><i class="icofont-folder text-info mr-3" style="font-size:28px;flex-shrink:0;"></i><div style="min-width:0;"><h5 class="m-0 font-weight-bold text-truncate" style="color:#1e293b;">' + esc(ch) + '</h5><small class="text-muted">' + cnt + ' Homework</small></div></div>' +
                            '<i class="icofont-rounded-right text-secondary ml-2" style="font-size:18px;flex-shrink:0;"></i>' +
                            '</div></div>';
                    });
                    html += '</div>';
                }
            }
            // Level 4: Homework Items
            else {
                html += '<div class="d-flex flex-wrap align-items-center mb-4 justify-content-between" style="gap:8px;">' +
                    '<button type="button" class="btn btn-sm btn-outline-secondary hw-back-chapters"><i class="icofont-rounded-left"></i> Back to Chapters</button>' +
                    '<span class="font-weight-semibold text-muted">Path: <strong class="text-dark">' + esc(hwState.batch) + '</strong> &rsaquo; <strong class="text-dark">' + esc(hwState.subject) + '</strong> &rsaquo; <strong class="text-dark">' + esc(hwState.chapter) + '</strong></span>' +
                    '</div>';
                var items = (((hwTree[hwState.batch] || {})[hwState.subject] || {})[hwState.chapter] || []).filter(function(it) {
                    return !q || (it.title || '').toLowerCase().indexOf(q) !== -1 || (it.description || '').toLowerCase().indexOf(q) !== -1;
                });
                if (!items.length) {
                    html += '<div class="text-center p-4 text-muted">No homework found matching "<strong>' + esc(q) + '</strong>"</div>';
                } else {
                    html += '<div class="d-flex flex-column" style="gap:10px;">';
                    items.forEach(function(it) {
                        var batchesHtml = (it.batch_names || []).map(function (bn) {
                            return '<span class="hw-chip hw-chip-batch">' + esc(bn) + '</span>';
                        }).join('');
                        var fileHtml = it.file_url
                            ? '<a class="hw-chip hw-chip-file" href="' + esc(it.file_url) + '" target="_blank" rel="noopener"><i class="fa fa-paperclip"></i> View Attachment</a>'
                            : '';
                        var statusBtn = it.can_edit
                            ? '<button type="button" class="btn btn-sm ' + (it.status == 1 ? 'btn-outline-success' : 'btn-outline-secondary') + ' hwToggleStatus" data-id="' + it.id + '" data-next="' + (it.status == 1 ? 0 : 1) + '">' + (it.status == 1 ? 'Active' : 'Hidden') + '</button>'
                            : '';
                        var editBtns = it.can_edit
                            ? '<button type="button" class="btn btn-sm btn-primary hwEditBtn" data-id="' + it.id + '"><i class="fa fa-edit"></i> Edit</button> ' +
                              '<button type="button" class="btn btn-sm btn-outline-danger hwDeleteBtn" data-id="' + it.id + '"><i class="fa fa-trash"></i></button>'
                            : '';
                        html += '<div class="hw-item-row" style="border:1px solid #e8edf5;border-radius:12px;box-shadow:0 2px 8px rgba(15,23,42,0.03);">' +
                            '<div class="hw-item-main">' +
                                '<div class="hw-item-title">' + esc(it.title) + '</div>' +
                                '<div class="hw-item-desc">' + esc(it.description) + '</div>' +
                                '<div>' + batchesHtml +
                                    '<span class="hw-chip hw-chip-date"><i class="fa fa-calendar"></i> ' + esc(it.date_formatted || it.date) + '</span>' +
                                    '<span class="hw-chip hw-chip-date"><i class="fa fa-user"></i> ' + esc(it.teacher_name) + '</span>' +
                                    fileHtml +
                                '</div>' +
                            '</div>' +
                            '<div class="d-flex align-items-center" style="gap:6px;">' + statusBtn + editBtns + '</div>' +
                        '</div>';
                    });
                    html += '</div>';
                }
            }
            $c.html(html);
        }

        function renderGroupedItems(items) {
            itemsCache = {};
            hwTree = {};
            if (!items || !items.length) {
                hwState = { batch: '', subject: '', chapter: '' };
                renderHwFolders();
                return;
            }
            items.forEach(function (it) {
                itemsCache[it.id] = it;
                var bNames = (it.batch_names && it.batch_names.length) ? it.batch_names : ['General Batch'];
                var sName = it.subject_name || 'General Subject';
                var cName = it.chapter_name || 'General Topic';
                bNames.forEach(function(bn) {
                    if (!hwTree[bn]) hwTree[bn] = {};
                    if (!hwTree[bn][sName]) hwTree[bn][sName] = {};
                    if (!hwTree[bn][sName][cName]) hwTree[bn][sName][cName] = [];
                    hwTree[bn][sName][cName].push(it);
                });
            });
            // Auto-drill if top filters narrow to a single batch/subject/chapter
            var fb = $('#hwFilterBatch').val();
            var fs = $('#hwFilterSubject').val();
            var ft = $('#hwFilterTopic').val();
            if (fb && Object.keys(hwTree).length === 1) {
                hwState.batch = Object.keys(hwTree)[0];
            } else if (hwState.batch && !hwTree[hwState.batch]) {
                hwState.batch = ''; hwState.subject = ''; hwState.chapter = '';
            }
            if (fs && hwState.batch && hwTree[hwState.batch] && Object.keys(hwTree[hwState.batch]).length === 1) {
                hwState.subject = Object.keys(hwTree[hwState.batch])[0];
            } else if (hwState.subject && (!hwTree[hwState.batch] || !hwTree[hwState.batch][hwState.subject])) {
                hwState.subject = ''; hwState.chapter = '';
            }
            if (ft && hwState.batch && hwState.subject && hwTree[hwState.batch][hwState.subject] && Object.keys(hwTree[hwState.batch][hwState.subject]).length === 1) {
                hwState.chapter = Object.keys(hwTree[hwState.batch][hwState.subject])[0];
            } else if (hwState.chapter && (!hwTree[hwState.batch] || !hwTree[hwState.batch][hwState.subject] || !hwTree[hwState.batch][hwState.subject][hwState.chapter])) {
                hwState.chapter = '';
            }
            renderHwFolders();
        }

        $(document).on('click', '.hw-folder-batch', function() {
            hwState.batch = decodeURIComponent($(this).attr('data-batch') || '');
            hwState.subject = ''; hwState.chapter = '';
            renderHwFolders();
        });
        $(document).on('click', '.hw-folder-subject', function() {
            hwState.subject = decodeURIComponent($(this).attr('data-subject') || '');
            hwState.chapter = '';
            renderHwFolders();
        });
        $(document).on('click', '.hw-folder-chapter', function() {
            hwState.chapter = decodeURIComponent($(this).attr('data-chapter') || '');
            renderHwFolders();
        });
        $(document).on('click', '.hw-back-batches', function() {
            hwState.batch = ''; hwState.subject = ''; hwState.chapter = '';
            renderHwFolders();
        });
        $(document).on('click', '.hw-back-subjects', function() {
            hwState.subject = ''; hwState.chapter = '';
            renderHwFolders();
        });
        $(document).on('click', '.hw-back-chapters', function() {
            hwState.chapter = '';
            renderHwFolders();
        });

        function loadHomeworks() {
            $.post(urls.list, {
                batch_id:   $('#hwFilterBatch').val(),
                subject_id: $('#hwFilterSubject').val(),
                topic_id:   $('#hwFilterTopic').val(),
                q:          $('#hwFilterSearch').val()
            }, function (res) {
                if (typeof res === 'string') res = JSON.parse(res);
                if (res && res.success) renderGroupedItems(res.items || []);
                else notify((res && res.message) || 'Could not load homework.', false);
            });
        }

        // Top filter interactions
        $('#hwFilterBatch').on('change', function () {
            var bid = $(this).val();
            if (!bid) {
                loadHomeworks();
                return;
            }
            $.post(urls.subjects, { batch_id: bid }, function (raw) {
                var r = typeof raw === 'string' ? JSON.parse(raw) : raw;
                if (r && r.html) {
                    $('#hwFilterSubject').html('<option value="">All Subjects</option>' + r.html.replace(/<option value="">[^<]*<\/option>/i, ''));
                }
                $('#hwFilterTopic').html('<option value="">All Topics</option>');
                loadHomeworks();
            });
        });

        $('#hwFilterSubject').on('change', function () {
            var sid = $(this).val();
            if (!sid) {
                $('#hwFilterTopic').html('<option value="">All Topics</option>');
                loadHomeworks();
                return;
            }
            $.post(urls.chapters, { subject_id: sid }, function (raw) {
                var r = typeof raw === 'string' ? JSON.parse(raw) : raw;
                if (r && r.html) {
                    $('#hwFilterTopic').html('<option value="">All Topics</option>' + r.html.replace(/<option value="">[^<]*<\/option>/i, ''));
                }
                loadHomeworks();
            });
        });

        $('#hwFilterTopic').on('change', loadHomeworks);
        $('#hwFilterSearch').on('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadHomeworks, 280);
        });

        // Form Batch -> Shared Subject -> Topic cascade
        function loadFormChapters(subjectId, preselectTopic) {
            var $t = $('#hwFormTopic');
            if (!subjectId) {
                $t.html('<option value="">Select Topic / Chapter</option>');
                return;
            }
            $t.html('<option value="">Loading...</option>');
            $.post(urls.chapters, { subject_id: subjectId }, function (raw) {
                var r = typeof raw === 'string' ? JSON.parse(raw) : raw;
                $t.html((r && r.html) ? r.html : '<option value="">No chapters available</option>');
                var target = preselectTopic || pendingEditTopic;
                if (target) {
                    $t.val(String(target));
                    pendingEditTopic = '';
                }
            });
        }

        $('#hwFormBatch').on('change', function () {
            var batches = $(this).val() || [];
            if (!Array.isArray(batches)) batches = [batches];
            batches = batches.filter(Boolean);
            var $s = $('#hwFormSubject');
            var $t = $('#hwFormTopic');
            if (!batches.length) {
                $s.html('<option value="">Select Subject</option>');
                $t.html('<option value="">Select Topic / Chapter</option>');
                return;
            }
            $s.html('<option value="">Loading...</option>');
            $.ajax({
                method: 'POST',
                url: urls.subjects,
                traditional: true,
                data: { batch_id: batches },
                success: function (raw) {
                    var r = typeof raw === 'string' ? JSON.parse(raw) : raw;
                    $s.html((r && r.html) ? r.html : '<option value="">Select Subject</option>');
                    if (pendingEditSubject) {
                        var chosen = pendingEditSubject;
                        pendingEditSubject = '';
                        $s.val(String(chosen));
                        loadFormChapters(chosen, pendingEditTopic);
                    } else {
                        $t.html('<option value="">Select Topic / Chapter</option>');
                    }
                }
            });
        });

        $('#hwFormSubject').on('change', function () {
            loadFormChapters($(this).val(), '');
        });

        function getCsrfCookie() {
            var m = document.cookie.match(/(?:^|; )csrf_cookie_name=([^;]*)/);
            return m ? decodeURIComponent(m[1]) : '';
        }

        if ($.ajaxPrefilter) {
            $.ajaxPrefilter(function (options) {
                if (options.type && options.type.toUpperCase() === 'POST') {
                    var tok = getCsrfCookie();
                    if (!tok) return;
                    if (options.data instanceof FormData) {
                        if (!options.data.has('csrf_test_name')) options.data.append('csrf_test_name', tok);
                    } else if (typeof options.data === 'string') {
                        if (options.data.indexOf('csrf_test_name=') === -1) {
                            options.data += (options.data ? '&' : '') + 'csrf_test_name=' + encodeURIComponent(tok);
                        }
                    } else if ($.isPlainObject(options.data)) {
                        options.data.csrf_test_name = tok;
                    }
                }
            });
        }

        function initBatchSelect2() {
            var $b = $('#hwFormBatch');
            if ($.fn && $.fn.select2) {
                if ($b.hasClass('select2-hidden-accessible')) $b.select2('destroy');
                $b.select2({
                    width: '100%',
                    placeholder: 'Select Batch(es)',
                    allowClear: true,
                    dropdownParent: $('#hwModalPopup')
                });
            }
        }

        $('#hwOpenAddBtn').on('click', function () {
            pendingEditSubject = '';
            pendingEditTopic = '';
            $('#hwSaveForm')[0].reset();
            $('#hwFormId').val('');
            $('#hwFormDate').val(<?php echo json_encode(date('Y-m-d')); ?>);
            $('#hwCurrentFileNote').text('');
            $('#hwModalTitle').text('Add Homework');
            $('#hwSubmitBtn').text('Publish Homework');
            initBatchSelect2();
            $('#hwFormBatch').val([]).trigger('change');
            $.magnificPopup.open({ items: { src: '#hwModalPopup' }, type: 'inline' });
        });

        $(document).on('click', '.hwEditBtn', function () {
            var it = itemsCache[$(this).data('id')];
            if (!it) return;
            pendingEditSubject = String(it.subject_id || '');
            pendingEditTopic = String(it.topic_id || '');
            $('#hwSaveForm')[0].reset();
            $('#hwFormId').val(it.id);
            $('#hwFormTitle').val(it.raw_title || it.title);
            $('#hwFormDate').val(it.date);
            $('#hwFormDesc').val(it.description);
            $('#hwCurrentFileNote').text(it.file_name ? ('Current attachment: ' + it.file_name) : '');
            $('#hwModalTitle').text('Edit Homework');
            $('#hwSubmitBtn').text('Update Homework');
            initBatchSelect2();
            $('#hwFormBatch').val(it.batch_ids || []).trigger('change');
            $.magnificPopup.open({ items: { src: '#hwModalPopup' }, type: 'inline' });
        });

        $('#hwSaveForm').on('submit', function (e) {
            e.preventDefault();
            var formEl = this;
            var $btn = $('#hwSubmitBtn');
            var orig = $btn.text();
            $btn.prop('disabled', true).text('Saving...');

            var submitHw = function (fd) {
                var csrfTok = getCsrfCookie();
                if (csrfTok && fd && fd.append && !fd.has('csrf_test_name')) {
                    fd.append('csrf_test_name', csrfTok);
                }
                $.ajax({
                    url: urls.save,
                    type: 'POST',
                    data: fd,
                    processData: false,
                    contentType: false,
                    dataType: 'json'
                }).done(function (res) {
                    if (res && res.success) {
                        notify(res.message || 'Homework saved.', true);
                        $.magnificPopup.close();
                        loadHomeworks();
                    } else {
                        notify((res && res.message) || 'Could not save homework.', false);
                    }
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Server error while saving.';
                    notify(msg, false);
                }).always(function () {
                    $btn.prop('disabled', false).text(orig);
                });
            };

            var fileInput = document.getElementById('hwFormFile');
            var hasHwFile = fileInput && fileInput.files && fileInput.files.length > 0;
            var useDrive = $('#hwDriveToggle').is(':checked');
            if (useDrive && hasHwFile && window.NexGdriveMaterialUpload) {
                var $note = $('#hwCurrentFileNote').text('Uploading attachment to Google Drive...');
                window.NexGdriveMaterialUpload.uploadFile({
                    file: fileInput.files[0],
                    title: $('#hwFormTitle').val() || 'Homework',
                    subjectId: $('#hwFormSubject').val() || '',
                    chapterId: $('#hwFormTopic').val() || '',
                    materialType: 'homework',
                    baseUrl: '<?php echo base_url(); ?>',
                    onProgress: function (pct) { $note.text('Encrypting & uploading to Drive: ' + pct + '%'); }
                }).then(function (upRes) {
                    var driveId = typeof upRes === 'string' ? upRes : (upRes && upRes.fileId ? upRes.fileId : '');
                    var fd = new FormData(formEl);
                    fd.delete('homework_file');
                    fd.set('gdrive_file_id', driveId);
                    if (upRes && upRes.encrypted && upRes.encTicket) {
                        fd.set('gdrive_enc_ticket', upRes.encTicket);
                        fd.set('gdrive_orig_mime', upRes.origMime || 'application/pdf');
                        fd.set('gdrive_orig_size', String(upRes.origSize || 0));
                    }
                    $note.text('Encrypted & saved to Drive ✓');
                    submitHw(fd);
                }).catch(function () {
                    $note.text('Google Drive unavailable — saving file on server...');
                    var fallbackFd = new FormData(formEl);
                    fallbackFd.delete('gdrive_file_id');
                    fallbackFd.delete('gdrive_enc_ticket');
                    fallbackFd.delete('gdrive_orig_mime');
                    fallbackFd.delete('gdrive_orig_size');
                    submitHw(fallbackFd);
                });
                return;
            }

            var fd = new FormData(formEl);
            submitHw(fd);
            return;

            $.ajax({
                url: urls.save,
                type: 'POST',
                data: fd,
                processData: false,
                contentType: false,
                dataType: 'json'
            }).done(function (res) {
                if (res && res.success) {
                    notify(res.message || 'Homework saved.', true);
                    $.magnificPopup.close();
                    loadHomeworks();
                } else {
                    notify((res && res.message) || 'Could not save homework.', false);
                }
            }).fail(function (xhr) {
                notify((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save homework.', false);
            }).always(function () {
                $btn.prop('disabled', false).text(orig);
            });
        });

        $(document).on('click', '.hwToggleStatus', function () {
            var id = $(this).data('id');
            var next = $(this).data('next');
            $.post(urls.status, { id: id, status: next }, function (res) {
                if (typeof res === 'string') res = JSON.parse(res);
                notify((res && res.message) || 'Updated.', !!(res && res.success));
                loadHomeworks();
            });
        });

        $(document).on('click', '.hwDeleteBtn', function () {
            if (!window.confirm('Delete this homework item permanently?')) return;
            var id = $(this).data('id');
            $.post(urls.del, { id: id }, function (res) {
                if (typeof res === 'string') res = JSON.parse(res);
                notify((res && res.message) || 'Deleted.', !!(res && res.success));
                loadHomeworks();
            });
        });

        loadHomeworks();
    })(window.jQuery);
});
</script>
