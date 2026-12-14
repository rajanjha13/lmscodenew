<?php
$row = isset($theme_color[0]) ? $theme_color[0] : array();
$CI =& get_instance();
$mergeThemes = function ($json, $defaults) {
    $d = json_decode(isset($json) ? $json : '{}', true);
    return array_merge($defaults, is_array($d) ? $d : array());
};
$defAdmin = array(
    'admin_primary' => '#4d4a81',
    'admin_secondary' => '#f7f7fb',
    'admin_accent' => '#f62d51',
    'admin_text' => '#ffffff',
    'admin_alternate' => '#3ac0da',
    'admin_header' => '#5fc5ff',
);
$defTeacher = array(
    'teacher_primary' => '#4d4a81',
    'teacher_secondary' => '#f7f7fb',
    'teacher_accent' => '#f62d51',
    'teacher_text' => '#ffffff',
    'teacher_alternate' => '#3ac0da',
    'teacher_header' => '#5fc5ff',
);
$defStudent = array(
    'student_primary' => '#4d4a81',
    'student_secondary' => '#f7f7fb',
    'student_accent' => '#f62d51',
    'student_text' => '#ffffff',
    'student_alternate' => '#3ac0da',
    'student_header' => '#5fc5ff',
);
$defFrontend = array(
    'frontend_primary' => '#4d4a81',
    'frontend_secondary' => '#f7f7fb',
    'frontend_accent' => '#f62d51',
    'frontend_text' => '#333333',
    'frontend_alternate' => '#3ac0da',
    'frontend_header' => '#5fc5ff',
);
$defLogin = array(
    'login_primary' => '#4d4a81',
    'login_secondary' => '#f7f7fb',
    'login_alternate' => '#ffffff',
);
$admin_themes = $mergeThemes(isset($row['admin_themes']) ? $row['admin_themes'] : '{}', $defAdmin);
$teacher_themes = $mergeThemes(isset($row['teacher_themes']) ? $row['teacher_themes'] : '{}', $defTeacher);
$student_themes = $mergeThemes(isset($row['student_themes']) ? $row['student_themes'] : '{}', $defStudent);
$frontend_themes = $mergeThemes(isset($row['frontend_themes']) ? $row['frontend_themes'] : '{}', $defFrontend);
$login_themes = $mergeThemes(isset($row['login_themes']) ? $row['login_themes'] : '{}', $defLogin);

$pickAccent = function ($t, $accentKey, $fallbackKey) {
    if (!empty($t[$accentKey])) {
        return $t[$accentKey];
    }
    if (!empty($t[$fallbackKey])) {
        return $t[$fallbackKey];
    }
    return '#3ac0da';
};
$admin_accent_val = $pickAccent($admin_themes, 'admin_alternate', 'admin_accent');
$teacher_accent_val = $pickAccent($teacher_themes, 'teacher_alternate', 'teacher_accent');
$student_accent_val = $pickAccent($student_themes, 'student_alternate', 'student_accent');
$frontend_accent_val = $pickAccent($frontend_themes, 'frontend_alternate', 'frontend_accent');

$themeField = function ($labelKey, $name, $value, $defaultHex) use ($CI) {
    ?>
    <div class="form-group theme-field-row mb-3">
        <label class="d-block font-weight-bold mb-1"><?php echo html_escape($CI->common->languageTranslator($labelKey)); ?></label>
        <input type="text"
               name="<?php echo html_escape($name); ?>"
               class="form-control theme-spectrum-input"
               value="<?php echo html_escape($value); ?>"
               data-default="<?php echo html_escape($defaultHex); ?>"
               maxlength="32"
               autocomplete="off"/>
    </div>
    <?php
};
?>
<style>
.theme-option-wrap .nav-tabs .nav-link { border-radius: 10px 10px 0 0; font-weight: 600; }
.theme-option-wrap .tab-pane { padding-top: 1rem; }
.theme-option-card {
    background: #fff;
    border: 1px solid rgba(21, 34, 67, 0.08);
    border-radius: 14px;
    padding: 1.25rem 1.5rem;
    box-shadow: 0 8px 24px rgba(17, 24, 39, 0.06);
}
.theme-option-wrap .sp-replacer { border-radius: 8px; }
.theme-mobile-note {
    font-size: 0.9rem;
    color: #5a6578;
    border-left: 4px solid var(--Primary-Color, #4d4a81);
    padding: 0.65rem 1rem;
    background: #f8fafc;
    border-radius: 0 10px 10px 0;
}
</style>
<section class="edu_admin_content theme-option-wrap">
    <div class="edu_admin_right sectionHolder edu_question_manager">
        <div class="edu_admin_right sectionHolder edu_home_setting_wrapper">
            <div class="edu_admin_informationdiv edu_main_wrapper edu_main_wrapperRES">
                <div class="container-fluid">
                    <div class="row">
                        <div class="col-lg-12 mb-3">
                            <h2 class="mb-2"><?php echo html_escape($CI->common->languageTranslator('ltr_theme_coloroption')); ?></h2>
                            <p class="text-muted mb-0"><?php echo html_escape($CI->common->languageTranslator('ltr_theme_colors_hint')); ?></p>
                        </div>
                    </div>
                    <form class="themesColor" id="themesColorForm">
                        <input type="hidden" name="themesid" value="<?php echo isset($row['id']) ? (int)$row['id'] : ''; ?>"/>

                        <ul class="nav nav-tabs flex-wrap" role="tablist">
                            <li class="nav-item">
                                <a class="nav-link active" data-toggle="tab" href="#theme-tab-admin" role="tab"><?php echo html_escape($CI->common->languageTranslator('ltr_admin_dashboard')); ?></a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#theme-tab-teacher" role="tab"><?php echo html_escape($CI->common->languageTranslator('ltr_teacher_dashboard')); ?></a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#theme-tab-student" role="tab"><?php echo html_escape($CI->common->languageTranslator('ltr_student_dashboard')); ?></a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#theme-tab-frontend" role="tab"><?php echo html_escape($CI->common->languageTranslator('ltr_frontend_Web')); ?></a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" data-toggle="tab" href="#theme-tab-login" role="tab"><?php echo html_escape($CI->common->languageTranslator('ltr_login_signup_theme_option')); ?></a>
                            </li>
                        </ul>

                        <div class="tab-content mb-4">
                            <div class="tab-pane fade show active" id="theme-tab-admin" role="tabpanel">
                                <div class="theme-option-card mt-3">
                                    <?php $themeField('ltr_primary_color', 'admin_primary', $admin_themes['admin_primary'], '#4d4a81'); ?>
                                    <?php $themeField('ltr_secondary_color', 'admin_secondary', $admin_themes['admin_secondary'], '#f7f7fb'); ?>
                                    <?php $themeField('ltr_accent_color', 'admin_accent', $admin_accent_val, '#3ac0da'); ?>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="theme-tab-teacher" role="tabpanel">
                                <div class="theme-option-card mt-3">
                                    <?php $themeField('ltr_primary_color', 'teacher_primary', $teacher_themes['teacher_primary'], '#4d4a81'); ?>
                                    <?php $themeField('ltr_secondary_color', 'teacher_secondary', $teacher_themes['teacher_secondary'], '#f7f7fb'); ?>
                                    <?php $themeField('ltr_accent_color', 'teacher_accent', $teacher_accent_val, '#3ac0da'); ?>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="theme-tab-student" role="tabpanel">
                                <div class="theme-option-card mt-3">
                                    <?php $themeField('ltr_primary_color', 'student_primary', $student_themes['student_primary'], '#4d4a81'); ?>
                                    <?php $themeField('ltr_secondary_color', 'student_secondary', $student_themes['student_secondary'], '#f7f7fb'); ?>
                                    <?php $themeField('ltr_accent_color', 'student_accent', $student_accent_val, '#3ac0da'); ?>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="theme-tab-frontend" role="tabpanel">
                                <div class="theme-option-card mt-3">
                                    <?php $themeField('ltr_primary_color', 'frontend_primary', $frontend_themes['frontend_primary'], '#4d4a81'); ?>
                                    <?php $themeField('ltr_secondary_color', 'frontend_secondary', $frontend_themes['frontend_secondary'], '#f7f7fb'); ?>
                                    <?php $themeField('ltr_accent_color', 'frontend_accent', $frontend_accent_val, '#3ac0da'); ?>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="theme-tab-login" role="tabpanel">
                                <div class="theme-option-card mt-3">
                                    <?php $themeField('ltr_primary_color', 'login_primary', $login_themes['login_primary'], '#4d4a81'); ?>
                                    <?php $themeField('ltr_secondary_color', 'login_secondary', $login_themes['login_secondary'], '#f7f7fb'); ?>
                                    <?php $themeField('ltr_alternate_color', 'login_alternate', $login_themes['login_alternate'], '#ffffff'); ?>
                                </div>
                            </div>
                        </div>

                        <div class="theme-mobile-note mb-4">
                            <?php echo html_escape($this->common->languageTranslator('ltr_theme_mobile_note')); ?>
                        </div>

                        <div class="edu_theme_option_btn mb-4">
                            <button type="button" class="edu_admin_btn themesColorAdd btn btn-primary px-4"><?php echo html_escape($CI->common->languageTranslator('ltr_submit')); ?></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
