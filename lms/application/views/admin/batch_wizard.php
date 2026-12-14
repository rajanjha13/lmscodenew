<section class="edu_admin_content">
<style>
/* ─── Wizard CSS ─── */
.wizard-container {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 4px 20px rgba(15,23,42,.05);
    padding: 32px;
}
.wizard-steps {
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    margin-bottom: 40px;
    max-width: 800px;
    margin-left: auto;
    margin-right: auto;
}
.wizard-steps::before {
    content: '';
    position: absolute;
    top: 24px;
    left: 0;
    right: 0;
    height: 3px;
    background: #e2e8f0;
    z-index: 1;
}
.wizard-progress-bar {
    position: absolute;
    top: 24px;
    left: 0;
    width: 0%;
    height: 3px;
    background: var(--Primary-Color, #1e3a5f);
    z-index: 2;
    transition: width 0.3s ease;
}
.wizard-step {
    position: relative;
    z-index: 3;
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
}
.wizard-step-circle {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: #ffffff;
    border: 3px solid #e2e8f0;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    transition: all 0.3s ease;
}
.wizard-step.active .wizard-step-circle {
    border-color: var(--Primary-Color, #1e3a5f);
    color: var(--Primary-Color, #1e3a5f);
    box-shadow: 0 0 0 4px rgba(30,58,95,.1);
}
.wizard-step.completed .wizard-step-circle {
    background: var(--Primary-Color, #1e3a5f);
    border-color: var(--Primary-Color, #1e3a5f);
    color: #ffffff;
}
.wizard-step-label {
    margin-top: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: .05em;
    text-align: center;
}
.wizard-step.active .wizard-step-label {
    color: var(--Primary-Color, #1e3a5f);
}
.wizard-panel {
    display: none;
}
.wizard-panel.active {
    display: block;
}
.wizard-card-option {
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 24px;
    text-align: center;
    cursor: pointer;
    transition: all 0.25s;
    height: 100%;
}
.wizard-card-option:hover {
    border-color: var(--Primary-Color, #1e3a5f);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(15,23,42,.08);
}
.wizard-card-option.selected {
    border-color: var(--Primary-Color, #1e3a5f);
    background: rgba(30,58,95,.02);
}
.wizard-card-option i {
    font-size: 32px;
    color: var(--Primary-Color, #1e3a5f);
    margin-bottom: 12px;
}
.wizard-card-option h4 {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 4px;
}
.wizard-card-option p {
    font-size: 12px;
    color: #64748b;
    margin: 0;
}
.wizard-navigation {
    display: flex;
    justify-content: space-between;
    margin-top: 32px;
    border-top: 1px solid #e2e8f0;
    padding-top: 24px;
}
.wizard-creation-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px;
    margin-top: 20px;
    display: none;
}
.wizard-summary-item {
    display: flex;
    justify-content: space-between;
    padding: 12px 0;
    border-bottom: 1px dashed #e2e8f0;
}
.wizard-summary-item:last-child {
    border: none;
}
.wizard-summary-label {
    font-weight: 600;
    color: #64748b;
}
.wizard-summary-value {
    font-weight: 700;
    color: #0f172a;
}
.wizard-chapter-select {
    min-height: 148px;
    padding: 8px;
}
.wizard-chapter-select option {
    padding: 8px 10px;
}
.wizard-chapter-select {
    display: none;
}
.wizard-chapter-picker {
    display: none;
    max-height: 210px;
    overflow-y: auto;
    border: 1px solid #e2e8f0;
    background: #ffffff;
}
.wizard-chapter-picker.open {
    display: block;
}
.wizard-chapter-toggle {
    display: flex;
    align-items: center;
    justify-content: space-between;
    width: 100%;
    min-height: 42px;
    padding: 8px 12px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    text-align: left;
}
.wizard-chapter-option {
    display: flex;
    align-items: center;
    gap: 10px;
    min-height: 42px;
    margin: 0;
    padding: 9px 12px;
    border-bottom: 1px solid #f1f5f9;
    cursor: pointer;
}
.wizard-chapter-option:last-child {
    border-bottom: 0;
}
.wizard-chapter-option:hover {
    background: #f8fafc;
}

/* Fallback: keep original select hidden even if Select2 CSS is not loaded correctly. */
select.select2-hidden-accessible {
    position: absolute !important;
    width: 1px !important;
    height: 1px !important;
    padding: 0 !important;
    margin: -1px !important;
    overflow: hidden !important;
    clip: rect(0, 0, 0, 0) !important;
    border: 0 !important;
}
</style>

<div class="sectionHolder edu_admin_right edu_add_users" style="padding:24px;">
    <div class="wizard-container">
        
        <!-- STEP INDICATORS -->
        <div class="wizard-steps">
            <div class="wizard-progress-bar" id="wizardProgress"></div>
            <div class="wizard-step active" data-step="1">
                <div class="wizard-step-circle">1</div>
                <div class="wizard-step-label">Category</div>
            </div>
            <div class="wizard-step" data-step="2">
                <div class="wizard-step-circle">2</div>
                <div class="wizard-step-label">Sub-Category</div>
            </div>
            <div class="wizard-step" data-step="3">
                <div class="wizard-step-circle">3</div>
                <div class="wizard-step-label">Subjects</div>
            </div>
            <div class="wizard-step" data-step="4">
                <div class="wizard-step-circle">4</div>
                <div class="wizard-step-label">Batch Info</div>
            </div>
            <div class="wizard-step" data-step="5">
                <div class="wizard-step-circle">5</div>
                <div class="wizard-step-label">Tracking</div>
            </div>
            <div class="wizard-step" data-step="6">
                <div class="wizard-step-circle">6</div>
                <div class="wizard-step-label">Confirm</div>
            </div>
        </div>

        <form id="wizardForm" class="form" enctype="multipart/form-data" method="POST">
            <!-- Hidden inputs to store created/selected values -->
            <input type="hidden" name="type" value="add">
            <input type="hidden" name="category" id="w_category_id">
            <input type="hidden" name="subcategory" id="w_subcategory_id">
            <input type="hidden" name="nex_apply_tracking_with_batch" value="1">

            <!-- ════════ PANEL 1: CATEGORY ════════ -->
            <div class="wizard-panel active" data-step="1">
                <h3 class="mb-4" style="font-weight:700;">Step 1: Batch Category Selection</h3>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="wizard-card-option selected" id="opt_select_cat">
                            <i class="fas fa-list-ul"></i>
                            <h4>Select Existing Category</h4>
                            <p>Choose from categories already built in Settings.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="wizard-card-option" id="opt_create_cat">
                            <i class="fas fa-plus-circle"></i>
                            <h4>Create New Category</h4>
                            <p>Directly build and register a new Category.</p>
                        </div>
                    </div>
                </div>

                <!-- Select Box Dropdown -->
                <div class="form-group" id="cat_select_wrap">
                    <label>Select Category <sup>*</sup></label>
                    <select class="form-control" id="dd_category" style="width:100%;">
                        <option value="">-- Choose Category --</option>
                        <?php foreach($category_data as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo html_escape($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Create New Category Input -->
                <div class="wizard-creation-box" id="cat_create_wrap">
                    <h5 class="mb-3" style="font-weight:700;">Create New Category</h5>
                    <div class="form-group">
                        <label>Category Name <sup>*</sup></label>
                        <input type="text" class="form-control" id="new_cat_name" placeholder="e.g. Science Classes">
                    </div>
                    <button type="button" class="edu_admin_btn" id="btn_save_cat_ajax">Save Category</button>
                </div>
            </div>

            <!-- ════════ PANEL 2: SUB-CATEGORY ════════ -->
            <div class="wizard-panel" data-step="2">
                <h3 class="mb-4" style="font-weight:700;">Step 2: Sub-Category Selection</h3>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <div class="wizard-card-option selected" id="opt_select_subcat">
                            <i class="fas fa-folder-open"></i>
                            <h4>Select Existing Sub-Category</h4>
                            <p>Choose from sub-categories inside the Category.</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="wizard-card-option" id="opt_create_subcat">
                            <i class="fas fa-plus-circle"></i>
                            <h4>Create New Sub-Category</h4>
                            <p>Build a sub-category directly inside this Category.</p>
                        </div>
                    </div>
                </div>

                <!-- Select Box Dropdown -->
                <div class="form-group" id="subcat_select_wrap">
                    <label>Select Sub-Category <sup>*</sup></label>
                    <select class="form-control" id="dd_subcategory" style="width:100%;">
                        <option value="">-- Choose Sub-Category --</option>
                    </select>
                </div>

                <!-- Create New Subcategory Input -->
                <div class="wizard-creation-box" id="subcat_create_wrap">
                    <h5 class="mb-3" style="font-weight:700;">Create New Sub-Category</h5>
                    <div class="form-group">
                        <label>Sub-Category Name <sup>*</sup></label>
                        <input type="text" class="form-control" id="new_subcat_name" placeholder="e.g. Physics Section A">
                    </div>
                    <button type="button" class="edu_admin_btn" id="btn_save_subcat_ajax">Save Sub-Category</button>
                </div>
            </div>

            <!-- ════════ PANEL 3: SUBJECTS ════════ -->
            <div class="wizard-panel" data-step="3">
                <h3 class="mb-4" style="font-weight:700;">Step 3: Assign Subjects &amp; Chapters</h3>
                <p class="text-muted small mb-4">Assign one or more subjects, select the chapters included in this batch, and choose the assigned teacher. If the subject or chapter doesn't exist, you can create it inline below.</p>

                <!-- Accordion container for adding subjects -->
                <div class="edu_accordion_container" id="subjects_accordion">
                    <!-- Template Accordion Row -->
                    <div class="edu_accord_parent" id="subject_row_tpl">
                        <span class="edu_accordion_header">
                            <span class="subjects_name">Subject &amp; Instructor Configuration</span> 
                            <i>
                                <i class="fa fa-angle-right upDownI"></i>
                                <i class="fa fa-trash removeAccSub eb_removeacc"></i>
                            </i>
                        </span>
                        <div class="edu_accordion_content">
                            <div class="row">
                                <div class="col-lg-6 col-12 mb-3">
                                    <div class="form-group">
                                        <label>Select Subject <sup>*</sup></label>
                                        <select class="form-control wizard-native-select filter_subject" name="batch_subject[]" style="width:100%;" data-placeholder="-- Choose Subject --">
                                            <option value="">-- Choose Subject --</option>
                                            <?php foreach($subject as $sub): ?>
                                                <option value="<?php echo $sub['id']; ?>"><?php echo html_escape($sub['subject_name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div style="margin-top:8px;">
                                        <a href="javascript:;" class="btn_create_subject_inline text-primary small"><i class="fas fa-plus"></i> Create New Subject Inline</a>
                                        <div class="inline-subject-form" style="display:none;margin-top:10px;background:#f8fafc;padding:12px;border:1px solid #e2e8f0;border-radius:8px;">
                                            <input type="text" class="form-control form-control-sm mb-2 txt_new_subject_name" placeholder="Subject Name">
                                            <button type="button" class="btn btn-sm btn-primary btn_save_subject_inline">Save</button>
                                            <button type="button" class="btn btn-sm btn-light btn_cancel_subject_inline">Cancel</button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-6 col-12 mb-3">
                                    <div class="form-group">
                                        <label>Instructor / Teacher <sup>*</sup></label>
                                        <select class="form-control wizard-native-select filter_teacher" name="batch_teacher[]" style="width:100%;" data-placeholder="-- Choose Teacher --">
                                            <option value="">-- Choose Teacher --</option>
                                            <?php foreach($teacher as $t): ?>
                                                <option value="<?php echo $t['id']; ?>"><?php echo html_escape($t['name']); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-lg-12 col-12">
                                    <div class="form-group">
                                        <label>Select Chapters <sup>*</sup></label>
                                        <select class="form-control wizard-native-select wizard-chapter-select filter_chapter" multiple size="5" style="width:100%;" data-placeholder="Select Chapters">
                                        </select>
                                        <button type="button" class="wizard-chapter-toggle">Select Chapters <i class="fa fa-angle-down"></i></button>
                                        <div class="wizard-chapter-picker" aria-label="Select Chapters"></div>
                                    </div>
                                    <div style="margin-top:8px;">
                                        <a href="javascript:;" class="btn_create_chapter_inline text-primary small"><i class="fas fa-plus"></i> Create New Chapters Inline (comma separated)</a>
                                        <div class="inline-chapter-form" style="display:none;margin-top:10px;background:#f8fafc;padding:12px;border:1px solid #e2e8f0;border-radius:8px;">
                                            <input type="text" class="form-control form-control-sm mb-2 txt_new_chapters" placeholder="e.g. Chapter 1, Chapter 2">
                                            <button type="button" class="btn btn-sm btn-primary btn_save_chapters_inline">Save</button>
                                            <button type="button" class="btn btn-sm btn-light btn_cancel_chapter_inline">Cancel</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="button" class="edu_admin_btn" id="btn_add_another_subject">+ Assign Another Subject</button>
                </div>
            </div>

            <!-- ════════ PANEL 4: BATCH DETAILS ════════ -->
            <div class="wizard-panel" data-step="4">
                <h3 class="mb-4" style="font-weight:700;">Step 4: Batch Basic Details</h3>
                <div class="row">
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="form-group">
                            <label>Batch Name <sup>*</sup></label>
                            <input type="text" class="form-control" name="batch_name" id="w_batch_name" placeholder="e.g. Physics Morning Batch 2026">
                        </div>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="form-group">
                            <label>Pay Mode <sup>*</sup></label>
                            <select class="form-control" name="payMode" id="w_payMode">
                                <option value="Online">Online</option>
                                <option value="offline">Offline</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="form-group">
                            <label>Start Date <sup>*</sup></label>
                            <input type="date" class="form-control" name="start_date" id="w_start_date">
                        </div>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="form-group">
                            <label>Validity Duration (Months) <sup>*</sup></label>
                            <input type="number" class="form-control" name="validity_months" id="w_validity_months" value="12" min="1">
                        </div>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <div class="form-group">
                            <label>Batch Type <sup>*</sup></label>
                            <select class="form-control" name="batchType" id="w_batchType">
                                <option value="1">Free</option>
                                <option value="2">Paid</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6 col-12 mb-3" id="price_fields_wrap" style="display:none;">
                        <div class="row">
                            <div class="col-6">
                                <label>Base Price (<?php echo $currency_code; ?>) <sup>*</sup></label>
                                <input type="number" step="0.01" class="form-control" name="batchPrice" id="w_batchPrice" value="0.00">
                            </div>
                            <div class="col-6">
                                <label>Offer Price (<?php echo $currency_code; ?>) <sup>*</sup></label>
                                <input type="number" step="0.01" class="form-control" name="batchOfferPrice" id="w_batchOfferPrice" value="0.00">
                            </div>
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label>Batch Image (optional)</label>
                            <input type="file" class="form-control" name="batch_image" id="w_batch_image">
                        </div>
                    </div>
                    <div class="col-12 mb-3">
                        <div class="form-group">
                            <label>Batch Description</label>
                            <textarea class="form-control" name="batch_description" id="w_batch_description" placeholder="Write batch details, timing details, course syllabus summary..." style="height:100px;"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ════════ PANEL 5: TRACKING ════════ -->
            <div class="wizard-panel" data-step="5">
                <h3 class="mb-3" style="font-weight:700;">Step 5: Progress &amp; Certificate Tracking Settings</h3>
                <p class="text-muted small mb-4">Set target parameters for course progression, ended live attendance tracking, and automation rules for certificate generation.</p>
                <div class="row">
                    <div class="col-lg-6 col-12 mb-3">
                        <label class="d-block small font-weight-bold mb-1">Linked course (optional)</label>
                        <select class="form-control" name="nex_course_id">
                            <option value="0">— None —</option>
                            <?php foreach($courses_list as $co): ?>
                                <option value="<?php echo $co['id']; ?>"><?php echo html_escape($co['course_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-lg-6 col-12 mb-3 d-flex align-items-end">
                        <label class="d-flex align-items-center mb-0"><input type="checkbox" name="nex_attendance_enabled" value="1" checked class="mr-2"> Enable mandatory attendance tracking</label>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <label class="d-block small font-weight-bold mb-1">Minimum attendance % required</label>
                        <input type="number" step="0.01" class="form-control" name="nex_mandatory_attendance_pct" value="75">
                    </div>
                    <div class="col-lg-6 col-12 mb-3 d-flex align-items-end">
                        <label class="d-flex align-items-center mb-0"><input type="checkbox" name="nex_certificate_progress_enabled" value="1" checked class="mr-2"> Enable minimum course progress checklist</label>
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <label class="d-block small font-weight-bold mb-1">Min overall progress % required</label>
                        <input type="number" step="0.01" class="form-control" name="nex_certificate_min_progress_pct" value="80">
                    </div>
                    <div class="col-lg-6 col-12 mb-3">
                        <label class="d-block small font-weight-bold mb-1">Video weight % (rest = mock tests)</label>
                        <input type="number" step="0.01" class="form-control" name="nex_video_weight_pct" value="50">
                    </div>
                    <div class="col-lg-6 col-12 mb-3 d-flex align-items-end">
                        <label class="d-flex align-items-center mb-0"><input type="checkbox" name="nex_enforce_progress_for_certificate" value="1" class="mr-2"> Block manual certificate until rules met</label>
                    </div>
                    <div class="col-lg-6 col-12 mb-3 d-flex align-items-end">
                        <label class="d-flex align-items-center mb-0"><input type="checkbox" name="nex_auto_issue_certificate" value="1" checked class="mr-2"> Auto-generate certificate upon completion</label>
                    </div>
                </div>
            </div>

            <!-- ════════ PANEL 6: CONFIRM ════════ -->
            <div class="wizard-panel" data-step="6">
                <h3 class="mb-4" style="font-weight:700;">Step 6: Confirm Batch Configuration</h3>
                <p class="text-muted small mb-4">Please review all values chosen. Click "Finalize &amp; Create Batch" to save.</p>
                <div class="card p-3 mb-4" style="border:1px solid var(--db-border);background:#fafbff;">
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Category:</span>
                        <span class="wizard-summary-value" id="sum_category">-</span>
                    </div>
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Sub-Category:</span>
                        <span class="wizard-summary-value" id="sum_subcategory">-</span>
                    </div>
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Batch Name:</span>
                        <span class="wizard-summary-value" id="sum_batch_name">-</span>
                    </div>
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Start Date:</span>
                        <span class="wizard-summary-value" id="sum_start_date">-</span>
                    </div>
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Price Mode:</span>
                        <span class="wizard-summary-value" id="sum_price_mode">-</span>
                    </div>
                    <div class="wizard-summary-item">
                        <span class="wizard-summary-label">Assigned Subjects:</span>
                        <span class="wizard-summary-value" id="sum_subjects">-</span>
                    </div>
                </div>
            </div>

            <!-- Acc hidden input for CI controller to read multiselect chapters -->
            <input type="hidden" name="batch_chapter" id="w_batch_chapter">

            <!-- WIZARD NAVIGATION BAR -->
            <div class="wizard-navigation">
                <button type="button" class="btn btn-secondary btn-lg" id="btn_wizard_prev" style="display:none;"><i class="fas fa-arrow-left"></i> Previous</button>
                <div></div>
                <button type="button" class="edu_admin_btn" id="btn_wizard_next">Next <i class="fas fa-arrow-right"></i></button>
                <button type="submit" class="edu_admin_btn" id="btn_wizard_submit" style="display:none;"><i class="fas fa-check-circle"></i> Finalize &amp; Create Batch</button>
            </div>
        </form>
    </div>
</div>
</section>

<!-- WIZARD JAVASCRIPT LOGIC -->
<script>
window.addEventListener('load', function() {
(function() {
    var currentStep = 1;
    var totalSteps = 6;

    function updateProgressBar() {
        var pct = ((currentStep - 1) / (totalSteps - 1)) * 100;
        $('#wizardProgress').css('width', pct + '%');
        
        $('.wizard-step').removeClass('active completed');
        $('.wizard-step').each(function() {
            var step = $(this).data('step');
            if (step < currentStep) {
                $(this).addClass('completed');
            } else if (step === currentStep) {
                $(this).addClass('active');
            }
        });
    }

    function showPanel(step) {
        $('.wizard-panel').removeClass('active');
        $('.wizard-panel[data-step="' + step + '"]').addClass('active');
        
        // Navigation Buttons control
        if (step === 1) {
            $('#btn_wizard_prev').hide();
        } else {
            $('#btn_wizard_prev').show();
        }

        if (step === totalSteps) {
            $('#btn_wizard_next').hide();
            $('#btn_wizard_submit').show();
            generateSummary();
        } else {
            $('#btn_wizard_next').show();
            $('#btn_wizard_submit').hide();
        }
    }

    function generateSummary() {
        $('#sum_category').text($('#dd_category option:selected').text() || 'None chosen');
        $('#sum_subcategory').text($('#dd_subcategory option:selected').text() || 'None chosen');
        $('#sum_batch_name').text($('#w_batch_name').val() || '-');
        $('#sum_start_date').text($('#w_start_date').val() || '-');
        
        var isPaid = $('#w_batchType').val() === '2';
        var priceStr = isPaid ? ('Paid (' + $('#w_batchOfferPrice').val() + ')') : 'Free';
        $('#sum_price_mode').text(priceStr);

        var subjects = [];
        $('#subjects_accordion .edu_accord_parent').each(function() {
            var subText = $(this).find('.filter_subject option:selected').text();
            if (subText && subText.indexOf('-- Choose') === -1) {
                var teacherText = $(this).find('.filter_teacher option:selected').text();
                subjects.push(subText + ' (' + teacherText + ')');
            }
        });
        $('#sum_subjects').text(subjects.length > 0 ? subjects.join(', ') : 'None assigned');
    }

    function initPanelOptions() {
        // Step 1: Category Toggles
        $('#opt_select_cat').on('click', function() {
            $('.wizard-card-option').removeClass('selected');
            $(this).addClass('selected');
            $('#cat_select_wrap').show();
            $('#cat_create_wrap').hide();
        });
        $('#opt_create_cat').on('click', function() {
            $('.wizard-card-option').removeClass('selected');
            $(this).addClass('selected');
            $('#cat_select_wrap').hide();
            $('#cat_create_wrap').show();
        });

        // Step 2: Subcategory Toggles
        $('#opt_select_subcat').on('click', function() {
            $('.wizard-card-option').removeClass('selected');
            $(this).addClass('selected');
            $('#subcat_select_wrap').show();
            $('#subcat_create_wrap').hide();
        });
        $('#opt_create_subcat').on('click', function() {
            $('.wizard-card-option').removeClass('selected');
            $(this).addClass('selected');
            $('#subcat_select_wrap').hide();
            $('#subcat_create_wrap').show();
        });

        // Step 4: Price details toggle
        $('#w_batchType').on('change', function() {
            if ($(this).val() === '2') {
                $('#price_fields_wrap').show();
            } else {
                $('#price_fields_wrap').hide();
            }
        });
    }

    function initAjaxHooks() {
        // Create Category Inline Ajax
        $('#btn_save_cat_ajax').on('click', function() {
            var name = $('#new_cat_name').val().trim();
            if (name === '') {
                toastr.error('Category Name is required.');
                return;
            }
            $.ajax({
                type: 'POST',
                url: base_url + 'Ajaxcall/add_category',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                data: { name: name },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === '1') {
                        toastr.success('Category created successfully!');
                        // Fetch latest category table list to populate dropdown (or simply reload page/append option)
                        $.ajax({
                            url: base_url + 'admin_profile/create_batch_wizard',
                            success: function(html) {
                                var temp = $('<div>').html(html);
                                var options = temp.find('#dd_category').html();
                                $('#dd_category').html(options);
                                // select the newly created category (find option by text)
                                $('#dd_category option').each(function() {
                                    if ($(this).text() === name) {
                                        $('#dd_category').val($(this).val()).trigger('change');
                                    }
                                });
                                $('#opt_select_cat').click();
                                $('#new_cat_name').val('');
                            }
                        });
                    } else if (resp.status === '2') {
                        toastr.error('Category already exists.');
                    } else {
                        toastr.error('Unable to create category.');
                    }
                }
            });
        });

        function loadSubcategories(catId, selectName) {
            $('#dd_subcategory').html('<option value="">-- Choose Sub-Category --</option>');
            if (catId) {
                $.ajax({
                    type: 'POST',
                    url: base_url + 'ajaxcall/subcategory_data',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    data: { category_id: catId },
                    dataType: 'json',
                    success: function(resp) {
                        var opts = '<option value="">-- Choose Sub-Category --</option>';
                        if (resp && resp.status == 1 && resp.data) {
                            resp.data.forEach(function(sub) {
                                opts += '<option value="' + sub.id + '">' + sub.name + '</option>';
                            });
                        }
                        $('#dd_subcategory').html(opts);
                        if (selectName) {
                            $('#dd_subcategory option').each(function() {
                                if ($(this).text().trim() === selectName) {
                                    $('#dd_subcategory').val($(this).val()).trigger('change');
                                }
                            });
                        }
                    }
                });
            }
        }

        // On Category Dropdown Change, populate Subcategories
        $('#dd_category').on('change', function() {
            var catId = $(this).val();
            $('#w_category_id').val(catId);
            loadSubcategories(catId);
        });

        // Create Sub-Category Inline Ajax
        $('#btn_save_subcat_ajax').on('click', function() {
            var name = $('#new_subcat_name').val().trim();
            var catId = $('#dd_category').val();
            if (catId === '') {
                toastr.error('Please select or create a Category first in Step 1.');
                return;
            }
            if (name === '') {
                toastr.error('Sub-Category Name is required.');
                return;
            }
            $.ajax({
                type: 'POST',
                url: base_url + 'Ajaxcall/add_subcategory',
                headers: {'X-Requested-With': 'XMLHttpRequest'},
                data: { name: name, cat_id: catId },
                dataType: 'json',
                success: function(resp) {
                    if (resp.status === '1') {
                        toastr.success('Sub-Category created successfully!');
                        loadSubcategories(catId, name);
                        $('#opt_select_subcat').click();
                        $('#new_subcat_name').val('');
                    } else {
                        toastr.error('Unable to create sub-category.');
                    }
                }
            });
        });

        // On Subcategory change
        $('#dd_subcategory').on('change', function() {
            $('#w_subcategory_id').val($(this).val());
        });
    }

    function initAccordionAndSubjectDynamicFields() {
        function initSelect2Safe($el, options) {
            if (!$.fn.select2) return;
            $el.each(function() {
                var $s = $(this);
                if ($s.hasClass('wizard-native-select')) return;
                if ($s.hasClass('select2-hidden-accessible')) {
                    $s.select2('destroy');
                }
                var opts = $.extend({ width: '100%' }, options || {});
                if (!$s.find('option[value=""]').length) {
                    var ph = $s.data('placeholder') || 'Select option';
                    $s.prepend('<option value="">' + ph + '</option>');
                }
                $s.select2(opts);
            });
        }

        // Clone clean template: remove any pre-initialized Select2 wrappers from global scripts.
        var $tplSource = $('#subject_row_tpl');
        if ($.fn.select2) {
            $tplSource.find('select.select2-hidden-accessible').each(function() {
                try {
                    $(this).select2('destroy');
                } catch (e) {}
                $(this).removeClass('select2-hidden-accessible').removeAttr('data-select2-id tabindex aria-hidden');
            });
        }
        var $tpl = $tplSource.clone();
        $tpl.find('span.select2').remove();
        $tpl.find('select').removeAttr('data-select2-id tabindex aria-hidden');
        var tplHtml = $('<div>').append($tpl).html();
        $('#subject_row_tpl').remove(); // remove from DOM so it doesn't show default

        function addSubjectRow() {
            var newRow = $(tplHtml).appendTo('#subjects_accordion');
            newRow.removeAttr('id'); // remove tpl id
            newRow.find('span.select2').remove();

            // Show content immediately so Select2 can measure widths correctly.
            newRow.find('.edu_accordion_content').show();
            newRow.find('.edu_accordion_header').addClass('open');

            // Accordion toggle click handler
            newRow.find('.edu_accordion_header').on('click', function(e) {
                if ($(e.target).hasClass('removeAccSub')) return;
                $(this).toggleClass('open');
                var $content = $(this).next('.edu_accordion_content');
                $content.slideToggle(300, function() {
                    // Re-init Select2 after expand to fix width recalculation.
                    if ($content.is(':visible')) {
                        initSelect2Safe(newRow.find('.edu_selectbox_with_search'), { width: '100%' });
                    }
                });
            });

            // Remove Row click handler
            newRow.find('.removeAccSub').on('click', function() {
                if ($('#subjects_accordion .edu_accord_parent').length === 1) {
                    toastr.error('At least one subject must be assigned to the batch.');
                    return;
                }
                newRow.remove();
            });

            // Inline Subject creation toggle
            newRow.find('.btn_create_subject_inline').on('click', function() {
                $(this).next('.inline-subject-form').show();
            });
            newRow.find('.btn_cancel_subject_inline').on('click', function() {
                $(this).closest('.inline-subject-form').hide();
            });

            function renderChapterPicker() {
                var chapterSelect = newRow.find('.filter_chapter');
                var picker = newRow.find('.wizard-chapter-picker');
                var selected = chapterSelect.val() || [];
                var allOptions = chapterSelect.find('option');
                var html = '';
                if (allOptions.length > 0) {
                    var allChecked = (selected.length > 0 && selected.length === allOptions.length) ? ' checked' : '';
                    html += '<label class="wizard-chapter-option font-weight-bold" style="background:#f1f5f9;"><input type="checkbox" class="chk_select_all_chapters"' + allChecked + '><span>ALL CHAPTERS</span></label>';
                }
                allOptions.each(function() {
                    var option = $(this);
                    if (!option.val()) return;
                    var checked = selected.indexOf(option.val()) !== -1 ? ' checked' : '';
                    html += '<label class="wizard-chapter-option"><input type="checkbox" class="chk_chapter_item" value="' + option.val() + '"' + checked + '><span>' + $('<div>').text(option.text()).html() + '</span></label>';
                });
                picker.html(html || '<div class="text-muted p-3">Select a subject to load chapters.</div>');
                newRow.find('.wizard-chapter-toggle').contents().first()[0].nodeValue = selected.length ? selected.length + ' chapters selected ' : 'Select Chapters ';
            }

            newRow.find('.wizard-chapter-toggle').on('click', function() {
                newRow.find('.wizard-chapter-picker').toggleClass('open');
            });

            newRow.on('change', '.wizard-chapter-picker .chk_select_all_chapters', function() {
                var isChecked = $(this).is(':checked');
                newRow.find('.wizard-chapter-picker .chk_chapter_item').prop('checked', isChecked);
                var selected = [];
                if (isChecked) {
                    newRow.find('.wizard-chapter-picker .chk_chapter_item').each(function() {
                        selected.push($(this).val());
                    });
                }
                newRow.find('.filter_chapter').val(selected).trigger('change');
            });

            newRow.on('change', '.wizard-chapter-picker .chk_chapter_item', function() {
                var selected = [];
                var total = newRow.find('.wizard-chapter-picker .chk_chapter_item').length;
                newRow.find('.wizard-chapter-picker .chk_chapter_item:checked').each(function() {
                    selected.push($(this).val());
                });
                newRow.find('.wizard-chapter-picker .chk_select_all_chapters').prop('checked', selected.length === total && total > 0);
                newRow.find('.filter_chapter').val(selected).trigger('change');
            });

            // Inline Subject Save
            newRow.find('.btn_save_subject_inline').on('click', function() {
                var btn = $(this);
                var input = btn.siblings('.txt_new_subject_name');
                var name = input.val().trim();
                if (name === '') {
                    toastr.error('Subject Name is required.');
                    return;
                }
                $.ajax({
                    type: 'POST',
                    url: base_url + 'ajaxcall/add_subject',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    data: { name: name },
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.status === '1') {
                            toastr.success('Subject saved successfully!');
                            // Refresh all subject select dropdowns in accordion
                            $.ajax({
                                url: base_url + 'admin_profile/create_batch_wizard',
                                success: function(html) {
                                    var temp = $('<div>').html(html);
                                    var options = temp.find('.filter_subject').html();
                                    $('#subjects_accordion .filter_subject').each(function() {
                                        var currentVal = $(this).val();
                                        $(this).html(options).val(currentVal);
                                    });
                                    newRow.find('.filter_subject option').each(function() {
                                        if ($(this).text() === name) {
                                            newRow.find('.filter_subject').val($(this).val()).trigger('change');
                                        }
                                    });
                                    btn.closest('.inline-subject-form').hide();
                                    input.val('');
                                }
                            });
                        } else {
                            toastr.error('Unable to save subject.');
                        }
                    }
                });
            });

            // Initialize Select2 — content is already visible at this point.
            initSelect2Safe(newRow.find('.edu_selectbox_with_search'), { width: '100%' });

            // Fetch chapters and teachers when subject changes
            newRow.find('.filter_subject').on('change', function() {
                var subId = $(this).val();
                var chapSel = newRow.find('.filter_chapter');
                var teachSel = newRow.find('.filter_teacher');
                
                chapSel.html('');
                renderChapterPicker();
                initSelect2Safe(chapSel, { placeholder: 'Select Chapters' });
                chapSel.trigger('change');
                if (subId) {
                    $.ajax({
                        type: 'POST',
                        url: base_url + 'ajaxcall/get_chapter',
                        headers: {'X-Requested-With': 'XMLHttpRequest'},
                        data: { subject: subId, teacher: 'yes' },
                        dataType: 'json',
                        success: function(resp) {
                            if (resp && String(resp.status) === '1') {
                                var curTeachVal = teachSel.val();
                                var curChapVal = chapSel.val();
                                chapSel.html(resp.html);
                                if (resp.teacherHtml) {
                                    var $tempT = $('<div>').html(resp.teacherHtml);
                                    if ($tempT.find('option[value!=""]').length > 0) {
                                        teachSel.html(resp.teacherHtml);
                                    }
                                }
                                initSelect2Safe(chapSel, { placeholder: 'Select Chapters' });
                                initSelect2Safe(teachSel, { placeholder: '-- Choose Teacher --' });
                                
                                if (curTeachVal && teachSel.find('option[value="' + curTeachVal + '"]').length) {
                                    teachSel.val(curTeachVal);
                                } else {
                                    var firstTeach = teachSel.find('option[value!=""]:first').val();
                                    if (firstTeach) {
                                        teachSel.val(firstTeach);
                                    }
                                }

                                if (curChapVal && curChapVal.length > 0) {
                                    chapSel.val(curChapVal);
                                } else {
                                    var allChaps = [];
                                    chapSel.find('option').each(function() {
                                        if ($(this).val()) { allChaps.push($(this).val()); }
                                    });
                                    if (allChaps.length > 0) {
                                        chapSel.val(allChaps);
                                    }
                                }
                                
                                chapSel.trigger('change.select2');
                                teachSel.trigger('change.select2');
                                renderChapterPicker();
                            } else {
                                chapSel.html('');
                                newRow.find('.wizard-chapter-picker').html('<div class="text-muted p-3">No chapters are available for this subject.</div>');
                            }
                        },
                        error: function() {
                            chapSel.html('');
                            newRow.find('.wizard-chapter-picker').html('<div class="text-muted p-3">Unable to load chapters. Please select the subject again.</div>');
                        }
                    });
                }
            });

            // Inline Chapter creation toggle
            newRow.find('.btn_create_chapter_inline').on('click', function() {
                $(this).next('.inline-chapter-form').show();
            });
            newRow.find('.btn_cancel_chapter_inline').on('click', function() {
                $(this).closest('.inline-chapter-form').hide();
            });

            // Inline Chapter Save
            newRow.find('.btn_save_chapters_inline').on('click', function() {
                var btn = $(this);
                var input = btn.siblings('.txt_new_chapters');
                var names = input.val().trim();
                var subId = newRow.find('.filter_subject').val();
                if (!subId) {
                    toastr.error('Please select a Subject first before creating chapters.');
                    return;
                }
                if (names === '') {
                    toastr.error('Enter at least one chapter name.');
                    return;
                }
                $.ajax({
                    type: 'POST',
                    url: base_url + 'ajaxcall/add_chapter',
                    headers: {'X-Requested-With': 'XMLHttpRequest'},
                    data: { name: names, sid: subId },
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.status === '1') {
                            toastr.success('Chapters created successfully!');
                            newRow.find('.filter_subject').trigger('change');
                            btn.closest('.inline-chapter-form').hide();
                            input.val('');
                        } else if (resp.status === '2') {
                            toastr.error('Chapter "' + resp.char + '" already exists.');
                        } else {
                            toastr.error('Unable to create chapters.');
                        }
                    }
                });
            });

        }

        // Add first row initially
        addSubjectRow();

        $('#btn_add_another_subject').on('click', function() {
            addSubjectRow();
        });
    }

    function initWizardNavigation() {
        $('#btn_wizard_next').on('click', function() {
            // Simple validation before going forward
            if (currentStep === 1) {
                if ($('#dd_category').val() === '' && $('#opt_select_cat').hasClass('selected')) {
                    toastr.error('Please select a Category or create a new one.');
                    return;
                }
            } else if (currentStep === 2) {
                if ($('#dd_subcategory').val() === '' && $('#opt_select_subcat').hasClass('selected')) {
                    toastr.error('Please select a Sub-Category or create a new one.');
                    return;
                }
            } else if (currentStep === 3) {
                var valid = true;
                var configuredCount = 0;
                $('#subjects_accordion .edu_accord_parent').each(function() {
                    var $row = $(this);
                    var sVal = $row.find('.filter_subject').val();
                    var tVal = $row.find('.filter_teacher').val();
                    var cVal = $row.find('.filter_chapter').val();

                    if (sVal) {
                        if (!tVal) {
                            var firstT = $row.find('.filter_teacher option[value!=""]:first').val();
                            if (firstT) {
                                $row.find('.filter_teacher').val(firstT).trigger('change');
                                tVal = firstT;
                            }
                        }
                        if (!cVal || cVal.length === 0) {
                            var allCh = [];
                            $row.find('.filter_chapter option').each(function() {
                                if ($(this).val()) allCh.push($(this).val());
                            });
                            if (allCh.length > 0) {
                                $row.find('.filter_chapter').val(allCh).trigger('change');
                                cVal = allCh;
                            }
                        }

                        if (!tVal || !cVal || cVal.length === 0) {
                            valid = false;
                        } else {
                            configuredCount++;
                        }
                    } else {
                        if ($('#subjects_accordion .edu_accord_parent').length > 1) {
                            $row.remove();
                        } else {
                            valid = false;
                        }
                    }
                });
                if (!valid || configuredCount === 0) {
                    toastr.error('Please configure Subject, Teacher, and at least one Chapter for all rows.');
                    return;
                }
            } else if (currentStep === 4) {
                if ($('#w_batch_name').val().trim() === '') {
                    toastr.error('Batch Name is required.');
                    return;
                }
                if ($('#w_start_date').val() === '') {
                    toastr.error('Start Date is required.');
                    return;
                }
            }

            if (currentStep < totalSteps) {
                currentStep++;
                updateProgressBar();
                showPanel(currentStep);
            }
        });

        $('#btn_wizard_prev').on('click', function() {
            if (currentStep > 1) {
                currentStep--;
                updateProgressBar();
                showPanel(currentStep);
            }
        });

        // Form Submit Hook to compile JSON fields properly
        $('#wizardForm').on('submit', function(e) {
            e.preventDefault();
            
            // Format batch_chapter JSON input structure
            // Example format: [["13","14"], ["15"]]
            var chaptersArray = [];
            $('#subjects_accordion .edu_accord_parent').each(function() {
                var chVals = $(this).find('.filter_chapter').val() || [];
                chaptersArray.push(chVals);
            });
            $('#w_batch_chapter').val(JSON.stringify(chaptersArray));

            var formdata = new FormData(this);
            
            // Save batch details
            $('.edu_preloader').css('background-color','rgba(255,255,255,0.80)').css('display','block');
            $.ajax({
                type: 'POST',
                url: base_url + 'ajaxcall/addbatch',
                data: formdata,
                processData: false,
                contentType: false,
                success: function(resp) {
                    var resp = $.parseJSON(resp);
                    if (resp.status === '1') {
                        toastr.success(resp.msg || 'Batch created successfully!');
                        setTimeout(function() {
                            window.location.href = base_url + 'admin/batch-manage';
                        }, 1000);
                    } else {
                        toastr.error(resp.msg || 'Failed to create batch. Please check inputs.');
                    }
                    $('.edu_preloader').fadeOut();
                },
                error: function() {
                    toastr.error('An error occurred during submission.');
                    $('.edu_preloader').fadeOut();
                }
            });
        });
    }

    $(document).ready(function() {
        initPanelOptions();
        initAjaxHooks();
        initAccordionAndSubjectDynamicFields();
        initWizardNavigation();
        updateProgressBar();
    });
})();
});
</script>
