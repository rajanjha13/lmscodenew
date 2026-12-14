<section class="edu_admin_content">
	<div class="sectionHolder edu_admin_right edu_dashboard_wrap">
						<div id="student_batch_data">
							<!-- Test UI enhancement: uses existing student routes and session data only. -->
							<section class="nex-student-welcome" aria-label="Learning overview">
								<div class="nex-student-welcome__body">
									<p class="nex-student-welcome__eyebrow">YOUR LEARNING SPACE</p>
									<h1>Welcome back, <?php echo html_escape(isset($this->session->userdata['name']) ? $this->session->userdata['name'] : 'Student'); ?></h1>
									<p>Pick up from your active batch whenever you are ready.</p>
								</div>
								<div class="nex-student-welcome__actions">
									<a class="nex-student-welcome__primary" href="<?php echo base_url('student/video-lecture'); ?>">Continue learning <i class="fa fa-play-circle" aria-hidden="true"></i></a>
									<a class="nex-student-welcome__secondary" href="<?php echo base_url('student/my-course'); ?>">My courses</a>
								</div>
							</section>
	    
		<style>
		.edu_color_boxes {
			background: #ffffff;
			border-radius: 16px;
			border: 1px solid #e2e8f0;
			box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03);
			transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
			display: flex;
			align-items: center;
			justify-content: space-between;
			padding: 20px 24px;
			min-height: 110px;
			height: 100%;
			position: relative;
			overflow: hidden;
		}
		.edu_color_boxes:hover {
			transform: translateY(-4px);
			box-shadow: 0 10px 20px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.03);
			border-color: #cbd5e1;
		}
		.edu_color_boxes::after {
			content: '';
			position: absolute;
			top: 0;
			left: 0;
			width: 4px;
			height: 100%;
			background: var(--Active-icon-Color, #2563eb);
		}
		/* Different accent colors for dashboard cards */
		.box_left::after { background: #2563eb; }
		.box_center::after { background: #10b981; }
		.box_right::after { background: #f59e0b; }
		.box_other::after { background: #8b5cf6; }

		.edu_dash_box_data {
			display: flex;
			flex-direction: column;
			justify-content: center;
			flex-grow: 1;
		}
		.edu_dash_box_data p {
			font-size: 16px;
			font-weight: 700;
			color: #1e293b;
			margin-bottom: 4px;
			line-height: 1.2;
		}
		.edu_dash_box_data h3 {
			font-size: 24px;
			font-weight: 800;
			color: #0f172a;
			margin: 0;
		}
		.edu_dash_box_icon {
			display: flex;
			align-items: center;
			justify-content: center;
			background: #f8fafc;
			border-radius: 12px;
			width: 56px;
			height: 56px;
			padding: 10px;
			transition: background-color 0.2s;
		}
		.edu_color_boxes:hover .edu_dash_box_icon {
			background: #f1f5f9;
		}
		
		.nex-progress-shell { border-radius: 16px; margin-bottom: 24px; border: 1px solid #e2e8f0; background: #ffffff; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
		.nex-progress-head {
			padding: 20px 24px;
			background: linear-gradient(135deg, var(--Primary-Color, #0f172a) 0%, var(--Active-icon-Color, #2563eb) 100%);
			color: #ffffff !important;
		}
		.nex-progress-head h4 { color: #ffffff !important; margin: 0; font-size: 1.15rem; font-weight: 800; display: flex; align-items: center; gap: 8px; }
		.nex-progress-head p { margin: 6px 0 0; opacity: .9; font-size: .88rem; color: #ffffff !important; }
		.nex-progress-grid { padding: 20px 20px 10px; }
		.nex-progress-stat {
			background: #f8fafc;
			border: 1px solid #e2e8f0;
			border-radius: 14px;
			padding: 16px 12px;
			margin-bottom: 16px;
			text-align: center;
			min-height: 100px;
			display: flex;
			flex-direction: column;
			justify-content: center;
			align-items: center;
			transition: all 0.2s ease;
		}
		.nex-progress-stat:hover {
			background: #ffffff;
			border-color: #cbd5e1;
			box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
		}
		.nex-progress-stat .nex-i { font-size: 1.25rem; margin-bottom: 6px; display:block; color: var(--Active-icon-Color, #2563eb); }
		.nex-progress-stat .nex-l { font-size: .75rem; color: #64748b; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
		.nex-progress-stat .nex-v { font-size: 1.3rem; color: #0f172a; font-weight: 800; margin-top: 4px; }
		
		/* Leaderboard Styles */
		.nex-lb-card {
			padding: 24px;
			border-top: 1px solid #e2e8f0;
			background: #ffffff;
		}
		.nex-lb-title {
			font-size: 1.1rem;
			font-weight: 800;
			color: #0f172a;
			margin: 0 0 4px 0;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.nex-lb-title i {
			color: var(--Active-icon-Color, #2563eb);
		}
		.nex-lb-sub {
			font-size: 0.85rem;
			color: #64748b;
			margin: 0 0 16px 0;
		}
		.nex-lb-row {
			display: flex;
			align-items: center;
			gap: 16px;
			padding: 12px 16px;
			border-radius: 10px;
			border: 1px solid #f1f5f9;
			margin-bottom: 8px;
			transition: all 0.2s ease;
			background: #f8fafc;
		}
		.nex-lb-row:hover {
			background: #f0f4f8;
			border-color: #cbd5e1;
		}
		.nex-lb-row.is-you {
			background: #eff6ff;
			border: 1px solid #bfdbfe;
			box-shadow: 0 2px 8px rgba(37, 99, 235, 0.1);
		}
		.nex-lb-row.is-you .nex-lb-name {
			font-weight: 700;
			color: #1e40af;
		}
		.nex-lb-rank {
			display: flex;
			align-items: center;
			justify-content: center;
			width: 40px;
			height: 40px;
			border-radius: 50%;
			font-weight: 800;
			font-size: 0.95rem;
			flex-shrink: 0;
			background: #e2e8f0;
			color: #475569;
			min-width: 40px;
		}
		.nex-lb-rank.r1 {
			background: linear-gradient(135deg, #fbbf24, #f59e0b);
			color: #ffffff;
			font-size: 1rem;
		}
		.nex-lb-rank.r2 {
			background: linear-gradient(135deg, #e5e7eb, #d1d5db);
			color: #374151;
			font-size: 1rem;
		}
		.nex-lb-rank.r3 {
			background: linear-gradient(135deg, #fdba74, #fb923c);
			color: #ffffff;
			font-size: 1rem;
		}
		.nex-lb-rank.rx {
			background: #f1f5f9;
			color: #64748b;
			font-size: 0.9rem;
		}
		.nex-lb-name {
			flex-grow: 1;
			font-size: 0.95rem;
			color: #1e293b;
			font-weight: 600;
			display: flex;
			align-items: center;
			gap: 8px;
		}
		.nex-lb-you {
			display: inline-block;
			background: var(--Active-icon-Color, #2563eb);
			color: #ffffff;
			font-size: 0.7rem;
			font-weight: 700;
			padding: 2px 8px;
			border-radius: 999px;
			text-transform: uppercase;
			letter-spacing: 0.05em;
		}
		.nex-lb-pct {
			font-size: 1rem;
			font-weight: 700;
			color: var(--Active-icon-Color, #2563eb);
			min-width: 50px;
			text-align: right;
		}
		
		@media (max-width: 768px) {
			.edu_dashboard_widgets {
				margin-bottom: 16px;
			}
			.edu_dashboard_widgets .row > div {
				margin-bottom: 16px;
			}
			.edu_color_boxes {
				padding: 16px 20px;
				min-height: 96px;
			}
			.edu_dash_box_icon {
				width: 48px;
				height: 48px;
			}
			.edu_dash_box_icon img {
				width: 36px !important;
				height: 36px !important;
			}
			.nex-lb-card {
				padding: 16px;
			}
			.nex-lb-row {
				padding: 10px 12px;
				gap: 12px;
			}
			.nex-lb-rank {
				width: 36px;
				height: 36px;
				font-size: 0.85rem;
				min-width: 36px;
			}
			.nex-lb-name {
				font-size: 0.9rem;
			}
			.nex-lb-pct {
				font-size: 0.9rem;
				min-width: 45px;
			}
		}
		@media (max-width: 575px) {
			.nex-progress-grid .col-6 {
				padding-left: 6px;
				padding-right: 6px;
			}
		}
		</style>
		<div class="edu_dashboard_widgets">
    		<style>
    			.edu_dashboard_widgets .edu_color_boxes {
    				min-height: 98px;
    				height: 100%;
    				display: flex;
    				align-items: center;
    				justify-content: space-between;
    				gap: 12px;
    			}
    			.edu_dashboard_widgets .edu_dash_box_data p {
    				margin-bottom: 0;
    				font-weight: 700;
    			}
    		</style>
    		<div class="row">
                <!-- Video Lectures Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?php echo base_url()?>student/video-lecture" class="d-block h-100">
                    <div class="edu_color_boxes box_left">
                        <div class="edu_dash_box_data">
                            <p><?php echo html_escape($this->common->languageTranslator('ltr_video_lecture'));?></p>
                            <h3><?php echo html_escape($total_video_lecture);?></h3>
                        </div>
                        <div class="edu_dash_box_icon">
                            <img src="<?php echo base_url(); ?>assets/images/dashboard/video-presentation.png" alt="video" style="width:48px; height:48px; object-fit:contain;">
                        </div>
                    </div>
                    </a>
                </div>
                <!-- Books Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?php echo base_url()?>student/book" class="d-block h-100">
                    <div class="edu_color_boxes box_center">
                        <div class="edu_dash_box_data">
                            <p><?php echo html_escape($this->common->languageTranslator('ltr_books'));?></p>
                        </div>
                        <div class="edu_dash_box_icon">
                            <img src="<?php echo base_url(); ?>assets/images/dashboard/book.png" alt="book" style="width:48px; height:48px; object-fit:contain;">
                        </div>
                    </div>
                    </a>
                </div>
                <!-- Notes Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?php echo base_url()?>student/notes" class="d-block h-100">
                    <div class="edu_color_boxes box_right">
                        <div class="edu_dash_box_data">
                            <p><?php echo html_escape($this->common->languageTranslator('ltr_notes'));?></p>
                        </div>
                        <div class="edu_dash_box_icon">
                            <img src="<?php echo base_url(); ?>assets/images/dashboard/note.png" alt="note" style="width:48px; height:48px; object-fit:contain;">
                        </div>
                    </div>
                    </a>
                </div>
                <!-- Syllabus Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?=(!empty($this->session->userdata('batch_id')))?base_url('student/syllabus/').$this->session->userdata('batch_id'):'javascript:void(0)';?>" class="d-block h-100">
                    <div class="edu_color_boxes box_other">
                        <div class="edu_dash_box_data">
                            <p><?php echo html_escape($this->common->languageTranslator('ltr_syllabus'));?></p>
                        </div>
                        <div class="edu_dash_box_icon">
                            <img src="<?php echo base_url(); ?>assets/images/dashboard/checklist.png" alt="syllabus" style="width:48px; height:48px; object-fit:contain;">
                        </div>
                    </div>
                    </a>
                </div>
                <!-- Homework / Assignments Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?php echo base_url('student/homework'); ?>" class="d-block h-100">
                    <div class="edu_color_boxes box_other">
                        <div class="edu_dash_box_data">
                            <p>Homework / Assignments</p>
                        </div>
                        <div class="edu_dash_box_icon">
                            <span style="width:48px;height:48px;border-radius:12px;background:rgba(77,74,129,0.12);color:#4d4a81;display:inline-flex;align-items:center;justify-content:center;font-size:20px;">
                                <i class="fas fa-clipboard-list" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                    </a>
                </div>
                <!-- Mock & Practice Tests Box -->
                <div class="col-xl-4 col-lg-4 col-md-6 col-sm-6 col-12 mb-4">
                    <a href="<?php echo base_url('student/my-course#tests-across-batches'); ?>" class="d-block h-100">
                    <div class="edu_color_boxes box_left">
                        <div class="edu_dash_box_data">
                            <p>Mock &amp; Practice Tests</p>
                        </div>
                        <div class="edu_dash_box_icon">
                            <span style="width:48px;height:48px;border-radius:12px;background:rgba(37,99,235,0.12);color:#2563eb;display:inline-flex;align-items:center;justify-content:center;font-size:20px;">
                                <i class="fas fa-file-alt" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                    </a>
                </div>
    		</div>
        </div>
		<?php if (!empty($course_progress_current)) {
			$cp = $course_progress_current;
			$p = $cp['progress'];
		?>
		<div class="nex-progress-shell">
			<div class="nex-progress-head">
				<h4><i class="fa fa-line-chart mr-1"></i> Progress &amp; attendance — <?= html_escape($cp['batch_name']); ?></h4>
				<p>Track your completion and compare with top learners in this batch.</p>
			</div>
			<div class="row nex-progress-grid">
				<div class="col-xl-3 col-lg-3 col-md-6 col-6">
					<div class="nex-progress-stat">
						<span class="nex-i"><i class="fa fa-play-circle"></i></span>
						<div class="nex-l">Videos</div>
						<div class="nex-v"><?= number_format((float)$p['video_pct'], 1); ?>%</div>
					</div>
				</div>
				<div class="col-xl-3 col-lg-3 col-md-6 col-6">
					<div class="nex-progress-stat">
						<span class="nex-i"><i class="fa fa-file-text-o"></i></span>
						<div class="nex-l">Mock tests</div>
						<div class="nex-v"><?= number_format((float)$p['mock_pct'], 1); ?>%</div>
					</div>
				</div>
				<div class="col-xl-3 col-lg-3 col-md-6 col-6">
					<div class="nex-progress-stat">
						<span class="nex-i"><i class="fa fa-calendar-check-o"></i></span>
						<div class="nex-l">Attendance</div>
						<div class="nex-v"><?= number_format((float)$p['attendance_pct'], 1); ?>%</div>
					</div>
				</div>
				<div class="col-xl-3 col-lg-3 col-md-6 col-6">
					<div class="nex-progress-stat">
						<span class="nex-i"><i class="fa fa-trophy"></i></span>
						<div class="nex-l">Overall</div>
						<div class="nex-v"><?= number_format((float)$p['overall_progress_pct'], 1); ?>%</div>
					</div>
				</div>
			</div>
			<?php if (!empty($course_progress_leaderboard)) { ?>
			<div class="nex-lb-card">
				<h5 class="nex-lb-title"><i class="fa fa-chart-bar"></i> Course completion leaderboard</h5>
				<p class="nex-lb-sub">Ranked by overall course progress.</p>
				<?php foreach ($course_progress_leaderboard as $entry) {
					$rk = (int)$entry['rank'];
					$isYou = !empty($entry['is_you']);
					$rankClass = ($rk === 1) ? 'r1' : (($rk === 2) ? 'r2' : (($rk === 3) ? 'r3' : 'rx'));
				?>
				<div class="nex-lb-row <?= $isYou ? 'is-you' : ''; ?>">
					<div class="nex-lb-rank <?= $rankClass; ?>"><?= $rk; ?></div>
					<div class="nex-lb-name">
						<?= html_escape($entry['name']); ?>
						<?php if ($isYou) { ?><span class="nex-lb-you">You</span><?php } ?>
					</div>
					<div class="nex-lb-pct"><?= number_format((float)$entry['overall_progress_pct'], 1); ?>%</div>
				</div>
				<?php } ?>
			</div>
			<?php } ?>
		</div>
		<?php } ?>

        <div class="sectionHolder edu_main_wrapper mb_30" style="border-radius:14px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="edu_title mb-0">Tests</h4>
            </div>
            <div class="row">
                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 col-12 mb-3">
                    <div class="edu_color_boxes" style="min-height:170px;background:linear-gradient(135deg,#0f766e,#14b8a6);">
                        <div class="edu_dash_box_data" style="width:100%;">
                            <p style="color:#fff;">Mock Tests</p>
                            <h3 style="color:#fff;"><?php echo !empty($dashboard_mcq_tests['mock']) ? count($dashboard_mcq_tests['mock']) : 0; ?></h3>
                            <a href="<?php echo base_url('student/my-course#tests-across-batches'); ?>" class="edu_admin_btn" style="margin-top:8px;display:inline-block;">Open Mock Tests</a>
                        </div>
                    </div>
                </div>
                <div class="col-xl-6 col-lg-6 col-md-12 col-sm-12 col-12 mb-3">
                    <div class="edu_color_boxes" style="min-height:170px;background:linear-gradient(135deg,#1d4ed8,#60a5fa);">
                        <div class="edu_dash_box_data" style="width:100%;">
                            <p style="color:#fff;">Practice Tests</p>
                            <h3 style="color:#fff;"><?php echo !empty($dashboard_mcq_tests['practice']) ? count($dashboard_mcq_tests['practice']) : 0; ?></h3>
                            <a href="<?php echo base_url('student/my-course#tests-across-batches'); ?>" class="edu_admin_btn" style="margin-top:8px;display:inline-block;">Open Practice Tests</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="sectionHolder score_info_wrap">
    		<div class="edu_admin_informationdiv">
    		    <div class="row"> 
    		       <?php
    		       if(!empty($mock_result[0]['percentage'])){
    		       ?>
    				<div class="col-xl-3 col-lg-4 col-md-12 col-sm-12 col-12">
				        <h4 class="edu_title"><?php echo html_escape($this->common->languageTranslator('ltr_my_score'));?> </h4>
				        <div class="edu_topper_wrapper text-center student-pannel-toppers"> 
    				        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12 p-0">  
    				        <div class="row">
                				<div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 col-12">
            				        <div class="edu_topper_section">
                                       
                                        <img src="<?php echo nexedu_profile_avatar_url(); ?>" alt="" />
                                        
                                        <h4 class="edu_student_name"><?php echo $this->session->userdata['name'];?></h4>
                                        <p class="edu_student_standard">
                                            <?php if(!empty($mock_result)){ $coun =(count($mock_result)-1); echo $mock_result[$coun]['paper_name'];}?>
                                        </p>
                                        <p class="edu_student_scroe">
                                           <?php if(!empty($mock_result)){$coun =(count($mock_result)-1); echo number_format((float)$mock_result[$coun]['percentage'], 2, '.', '') ; } ?> %</p>
                                        <a href="<?php if(!empty($mock_result)){ $coun =(count($mock_result)-1); echo base_url('student/answer-sheet/mock/'.$mock_result[$coun]['id']); } ?>/<?php if(!empty($mock_result[$coun]['paper_id'])){ echo $mock_result[$coun]['paper_id']; } ?>" target="_blank" class="edu_student_level"><?php echo html_escape($this->common->languageTranslator('ltr_view'));?></a>
            				        </div>
            				    </div>
            				  
            				    </div>
            				</div>
            			</div>
				    </div>
				  
    		    <?php if(!empty($top_three)){ ?>
    				<div class="col-xl-9 col-lg-12 col-md-12 col-sm-12 col-12">
				        <h4 class="edu_title"><?php echo html_escape($this->common->languageTranslator('ltr_top_scorer'));?></h4>
				        <div class="edu_topper_wrapper text-center student-pannel-toppers"> 
    				        <div class="col-xl-12 col-lg-10 col-md-12 col-sm-12 col-12 p-0">  
    				        <div class="row">
    				        <?php 
    				        $i=0;
    				        foreach($top_three as $top_threes){
    				        $i++;
                            switch ($i) {
                              case "1":
                                $suffix= "st";
                                break;
                              case "2":
                                $suffix= "nd";
                                break;
                              case "3":
                               $suffix= "rd";
                                break;
                            }
    				        ?>
                				<div class="col-xl-4 col-lg-4 col-md-4 col-sm-12 col-12">
            				        <div class="edu_topper_section">
                                       
                                        <img src="<?php echo nexedu_profile_avatar_url();?>" alt="" />
                                        
                                        <h4 class="edu_student_name"><?php echo $top_threes['name'];?></h4>
                                        <p class="edu_student_standard"><?php echo $top_threes['paper_name'];?></p>
                                        <p class="edu_student_scroe"><?php echo $top_threes['percentage'];?>%</p>
                                        <span class="edu_student_level"><?php echo $i;?><sup><?php echo $suffix;?></sup></span>
            				        </div>
            				    </div>
            				    <?php } ?>
            				    </div>
            				</div>
            			</div>
				    </div>
				    <?php } ?>
				     
				    
				</div>
			</div>
		</div>
        <div class="row">
		    <div class="col-xl-8 col-lg-8 col-md-12 col-sm-12 col-12">
		        
        		<div class="edu_main_wrapper edu_table_wrapper mb_30">
        			<div class="edu_admin_informationdiv sectionHolder">
        				<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12">
        					<div class="row">
        						<div class="col-lg-12 col-md-12 col-sm-12 col-xs-12 sdsds">
        							<canvas id="mock_paper" width="800" height="400"></canvas>
        						</div>
        					</div>
        				</div>
        			</div>
        		</div>
		    </div>
		     <?php } ?>
		</div>
		</div>
	</div>
</section> 

<?php 

if(!empty($mock_result)){
	$mock_date = [];
	$mock_percentage = [];
	foreach($mock_result as $result){
		
		$label = $result['date'].'('.$result['paper_name'].')';
		array_push($mock_percentage,number_format((float)$result['percentage'], 2, '.', ''));
		array_push($mock_date, "'".$label."'");
	}
	
	$mock_label = implode(',',$mock_date);
	$mock_per = implode(',',$mock_percentage);

}
?>
<script>
	var mock_config = {
        type: 'line',
        data: {
			labels: [<?php if(!empty($mock_label)){ echo $mock_label; }?>],
			datasets: [{ 
				data: [<?php if(!empty($mock_per)){ echo $mock_per; }?>],
				label: "Percentage",
				borderColor: "#3e95cd",
				fill: true,
			}]
		},
		options: {
			legend: { display: false },
			title: {
				display: true,
				text: 'Mock Test Paper Progress Report'
			}
		}
    };
</script>
