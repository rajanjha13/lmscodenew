<section class="edu_admin_content">
    <div class="edu_admin_right sectionHolder">
        <div class="edu_admin_informationdiv sectionHolder">
            <div class="edu_main_wrapper subjective-modern-wrap">
                <style>
                    .subjective-modern-wrap {
                        background: linear-gradient(180deg, #f7fbff 0%, #ffffff 100%);
                        border-radius: 18px;
                        border: 1px solid #e2edf8;
                        box-shadow: 0 12px 30px rgba(14, 39, 74, 0.07);
                        padding: 20px;
                    }
                    .subjective-hero {
                        background: radial-gradient(circle at top right, #c9f4e3 0%, #e5f2ff 48%, #ffffff 100%);
                        border: 1px solid #d3e6f6;
                        border-radius: 14px;
                        padding: 16px;
                        margin-bottom: 16px;
                    }
                    .subjective-hero h3 {
                        margin: 0 0 10px;
                        font-size: 1.25rem;
                        font-weight: 700;
                        color: #123e64;
                    }
                    .subjective-meta {
                        display: flex;
                        flex-wrap: wrap;
                        gap: 10px;
                    }
                    .subjective-chip {
                        background: #ffffff;
                        border: 1px solid #d6e5f4;
                        border-radius: 999px;
                        padding: 6px 12px;
                        font-size: 0.88rem;
                        color: #244f72;
                    }
                    .subjective-chip span {
                        color: #5e7d98;
                        margin-right: 5px;
                        font-weight: 600;
                    }
                    .question-list-title {
                        color: #17486e;
                        font-weight: 700;
                        margin: 6px 0 12px;
                    }
                    .question-card {
                        background: #fbfdff;
                        border: 1px solid #e2edf7;
                        border-radius: 12px;
                        padding: 12px 14px;
                        margin-bottom: 12px;
                    }
                    .question-card-head {
                        display: flex;
                        justify-content: space-between;
                        gap: 10px;
                        margin-bottom: 8px;
                    }
                    .question-index {
                        font-weight: 700;
                        color: #17507e;
                    }
                    .question-marks {
                        color: #355d80;
                        font-size: 0.88rem;
                        background: #eaf4ff;
                        border-radius: 999px;
                        padding: 4px 10px;
                        white-space: nowrap;
                    }
                    .subjective-answer-card {
                        background: #ffffff;
                        border: 1px solid #dce9f6;
                        border-radius: 14px;
                        padding: 14px;
                        margin-top: 10px;
                    }
                    .subjective-answer-card label {
                        color: #1f4e74;
                        font-weight: 700;
                    }
                    .subjective-answer-card textarea {
                        border-radius: 10px;
                        border: 1px solid #cfe0f1;
                        min-height: 220px;
                    }
                    .subjective-status {
                        margin-top: 10px;
                        padding: 10px 12px;
                        border-radius: 10px;
                        background: #f5faff;
                        border: 1px solid #dceaf7;
                        color: #4e6d87;
                    }
                    .subjective-status strong {
                        color: #20557f;
                    }
                    @media (max-width: 767px) {
                        .subjective-modern-wrap {
                            padding: 12px;
                        }
                        .subjective-hero {
                            padding: 12px;
                        }
                    }
                </style>
                <div class="subjective-hero">
                    <h3><?php echo html_escape($subjective_test['title']); ?></h3>
                    <div class="subjective-meta">
                        <div class="subjective-chip"><span>Subject:</span><?php echo !empty($subject_data[0]['subject_name']) ? html_escape($subject_data[0]['subject_name']) : 'N/A'; ?></div>
                        <div class="subjective-chip"><span>Duration:</span><?php echo (int)$subjective_test['time_duration']; ?> Min</div>
                        <div class="subjective-chip"><span>Total Marks:</span><?php echo html_escape($subjective_test['total_marks']); ?></div>
                        <?php if(!empty($subjective_test['due_date'])){ ?>
                            <div class="subjective-chip"><span>Due:</span><?php echo date('d-m-Y',strtotime($subjective_test['due_date'])); ?> <?php echo !empty($subjective_test['due_time']) ? date('h:i A',strtotime($subjective_test['due_time'])) : ''; ?></div>
                        <?php } ?>
                    </div>
                </div>

                <?php
                $questions = array();
                if(!empty($subjective_test['questions_json'])){
                    $questions = json_decode($subjective_test['questions_json'], true);
                }
                ?>

                <?php if(!empty($questions) && is_array($questions)){ ?>
                    <h5 class="question-list-title">Questions</h5>
                    <?php foreach($questions as $idx => $q){ ?>
                        <div class="question-card">
                            <div class="question-card-head">
                                <div class="question-index">Q<?php echo $idx + 1; ?></div>
                                <div class="question-marks">Marks: <?php echo isset($q['marks']) ? html_escape($q['marks']) : 0; ?></div>
                            </div>
                            <div><?php echo nl2br(html_escape(isset($q['text']) ? $q['text'] : '')); ?></div>
                        </div>
                    <?php } ?>
                <?php }else if(!empty($subjective_test['question_text']) && $subjective_test['question_text'] !== 'Multi-question test from Excel'){ ?>
                    <h5 class="question-list-title">Question</h5>
                    <div class="question-card">
                        <div><?php echo nl2br(html_escape($subjective_test['question_text'])); ?></div>
                    </div>
                <?php } ?>

                <div class="subjective-answer-card">
                    <form id="subjectiveAnswerForm">
                        <input type="hidden" name="test_id" value="<?php echo (int)$subjective_test['id']; ?>">
                        <div class="form-group mb-2">
                            <label>Write Your Answers <sup>*</sup></label>
                            <textarea class="form-control require" name="answer_text" rows="12" placeholder="Write your answers in detail. You can re-submit to update your answers."><?php echo !empty($submission_data[0]['answer_text']) ? html_escape($submission_data[0]['answer_text']) : ''; ?></textarea>
                        </div>
                        <?php if(!empty($submission_data[0]['submitted_at'])){ ?>
                            <div class="subjective-status">
                                Last submitted: <strong><?php echo date('d-m-Y h:i A',strtotime($submission_data[0]['submitted_at'])); ?></strong>
                                <?php if(!empty($submission_data[0]['score'])){ ?>
                                    <br>Score: <strong><?php echo $submission_data[0]['score']; ?>/<?php echo $subjective_test['total_marks']; ?></strong>
                                <?php } ?>
                            </div>
                        <?php } ?>
                        <button type="button" class="edu_admin_btn submitSubjectiveAnswer">Submit Answer</button>
                        <a href="<?php echo base_url('student/dashboard'); ?>" class="edu_admin_btn ml-2">Back To Dashboard</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
