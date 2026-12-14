<section class="edu_admin_content">
	<div class="sectionHolder edu_admin_right edu_dashboard_wrap">
	    <style>
  	        .edu_color_boxes {
  	            background: #ffffff;
  	            border-radius: 16px;
  	            border: 1.5px solid #e2e8f0;
  	            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
  	            transition: all 0.3s ease;
  	            display: flex;
  	            flex-direction: column;
  	            justify-content: space-between;
  	            align-items: center;
  	            padding: 32px 24px;
  	            height: 100%;
  	            position: relative;
  	            overflow: hidden;
  	            min-height: 160px;
  	        }
  	        
  	        .edu_color_boxes:hover {
  	            transform: translateY(-4px);
  	            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
  	            border-color: var(--Primary-Color, #2563eb);
  	        }

  	        .edu_dash_box_data {
  	            display: flex;
  	            align-items: center;
  	            justify-content: center;
  	            width: 100%;
  	            flex: 1;
  	        }
  	        
  	        .edu_dash_box_data p {
  	            font-size: 18px;
  	            font-weight: 700;
  	            color: #0f172a;
  	            line-height: 1.4;
  	            margin: 0;
  	            text-align: center;
  	            letter-spacing: 0.3px;
  	        }
  	        
  	        .course-cta-arrow {
  	            display: inline-flex;
  	            align-items: center;
  	            justify-content: center;
  	            gap: 8px;
  	            width: 100%;
  	            max-width: 180px;
  	            padding: 11px 22px;
  	            border-radius: 10px;
  	            border: 1.5px solid var(--Primary-Color, #2563eb);
  	            background: transparent;
  	            color: var(--Primary-Color, #2563eb);
  	            font-size: 14px;
  	            font-weight: 600;
  	            text-decoration: none;
  	            cursor: pointer;
  	            transition: all 0.3s ease;
  	            flex-shrink: 0;
  	            letter-spacing: 0.3px;
  	        }
  	        
  	        .course-cta-arrow:hover {
  	            background: var(--Primary-Color, #2563eb);
  	            color: #ffffff;
  	            transform: translateX(2px);
  	        }
  	        
  	        a.course_active .edu_color_boxes {
  	            border: 2px solid var(--Primary-Color, #2563eb);
  	            background: #f8faff;
  	        }
  	        
  	        a.course_active .edu_color_boxes::after {
  	            content: 'ACTIVE';
  	            position: absolute;
  	            top: 12px;
  	            right: 12px;
  	            background: var(--Primary-Color, #2563eb);
  	            color: #ffffff;
  	            font-size: 10px;
  	            font-weight: 800;
  	            padding: 4px 10px;
  	            border-radius: 16px;
  	            z-index: 2;
  	            letter-spacing: 0.4px;
  	        }
  	        
  	        @media (max-width: 767px) {
  	            .edu_color_boxes {
  	                min-height: 140px;
  	                padding: 24px 20px;
  	            }
  	            
  	            .edu_dash_box_data p {
  	                font-size: 16px;
  	            }
  	            
  	            .course-cta-arrow {
  	                font-size: 13px;
  	                padding: 10px 18px;
  	                max-width: 160px;
  	            }
  	        }
  	        
  	        @media (max-width: 575px) {
  	            .edu_color_boxes {
  	                min-height: 150px;
  	                padding: 20px 16px;
  	                border-radius: 16px;
  	            }
  	            
  	            .edu_dash_box_data p {
  	                font-size: 18px;
  	            }
  	            
  	            .course-cta-arrow {
  	                font-size: 13px;
  	                padding: 10px 18px;
  	                max-width: 200px;
  	            }
  	        }

	        .mycourse-tests-wrap {
	            margin-top: 26px;
	            border: 1px solid #dde8f3;
	            border-radius: 16px;
	            background: linear-gradient(180deg, #f8fbff 0%, #ffffff 100%);
	            padding: 16px;
	        }

	        .mycourse-test-card {
	            border-radius: 14px;
	            padding: 16px;
	            color: #fff;
	            min-height: 140px;
	            box-shadow: 0 8px 20px rgba(15,42,76,0.16);
	        }

	        .mycourse-test-card h5 {
	            font-size: 1.1rem;
	            margin-bottom: 6px;
	            color: #fff;
	        }

	        .mycourse-test-card .count {
	            font-size: 2rem;
	            font-weight: 700;
	            line-height: 1;
	            margin-bottom: 10px;
	        }

	        .mycourse-test-card .btn {
	            border-radius: 999px;
	            font-weight: 600;
	            padding: 6px 14px;
	        }

	        .mycourse-test-card.mock {
	            background: linear-gradient(135deg, #0f766e, #14b8a6);
	        }

	        .mycourse-test-card.practice {
	            background: linear-gradient(135deg, #1d4ed8, #60a5fa);
	        }

	        .mycourse-test-list {
	            margin-top: 16px;
	            background: #fff;
	            border: 1px solid #e2ebf4;
	            border-radius: 12px;
	            overflow: hidden;
	        }

	        .mycourse-test-list th {
	            background: #f2f7fd;
	            color: #234b70;
	            font-weight: 700;
	            border-bottom: 1px solid #dce8f4;
	        }

	        .mycourse-test-list td {
	            vertical-align: middle;
	        }

	        .mycourse-chip {
	            display: inline-block;
	            padding: 4px 10px;
	            border-radius: 999px;
	            font-size: 12px;
	            font-weight: 600;
	            background: #edf4ff;
	            color: #25537e;
	        }

	        @media (max-width: 767px) {
	            .mycourse-tests-wrap {
	                padding: 12px;
	            }
	            .mycourse-test-card {
	                min-height: auto;
	            }
	            .mycourse-test-list th,
	            .mycourse-test-list td {
	                font-size: 12px;
	                white-space: nowrap;
	            }
	        }
	        @media (max-width: 575px) {
	            .edu_dashboard_widgets .row > div {
	                margin-bottom: 10px;
	            }
	            .mycourse-test-card h5 {
	                font-size: 1rem;
	            }
	            .mycourse-test-card .count {
	                font-size: 1.6rem;
	            }
	            .mycourse-test-card .btn {
	                font-size: 12px;
	                padding: 6px 10px;
	            }
	        }
	    </style>
	    
		<div class="edu_dashboard_widgets">
			<div class="row mb-3">
				<div class="col-12 text-right">
					<a href="#tests-across-batches" style="display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:9px 20px;font-weight:700;font-size:13px;letter-spacing:.03em;background:linear-gradient(135deg,#0d3a68,#001f3f);color:#fff;text-decoration:none;box-shadow:0 4px 12px rgba(0,31,63,.32);transition:all .2s;" onmouseover="this.style.boxShadow='0 8px 20px rgba(0,31,63,.45)';this.style.transform='translateY(-1px)'" onmouseout="this.style.boxShadow='0 4px 12px rgba(0,31,63,.32)';this.style.transform='translateY(0)'"><i class="fa fa-list-alt" aria-hidden="true"></i> Go to Tests Across Batches</a>
				</div>
			</div>
    		<div class="row">
                <?php 
                            if(!empty($batches)){
                                foreach($batches as $value){
                                    ?>
                <div class="col-xl-3 col-lg-4 col-md-6 col-sm-12 col-12 mb-4">
                    <a class="<?php if($value['id']==$this->session->userdata('batch_id')){ echo 'course_active';} ?>" href="<?=base_url('student/select-course/'.$value['batch_id'])?>" style="text-decoration:none;">
                    <div class="edu_color_boxes">
                        <div class="edu_dash_box_data">
                            <p><?php echo $value['batch_name'];?></p>
                        </div>
                        <button class="course-cta-arrow">Start Learning →</button>
                    </div>
                    </a>
                </div>
            <?php } 
            }else{
                echo '<section class="edu_admin_content">
                        <div class="edu_admin_right sectionHolder edu_add_users">
                            <div class="edu_admin_informationdiv edu_main_wrapper">
                                <div class="eac_text eac_page_re">'.html_escape($this->common->languageTranslator('ltr_Course_purchase')).'</div>
                            </div>
                        </div>
                    </section>';
            }?>
              
               
        
    		</div>
        </div>

		<div class="mycourse-tests-wrap" id="tests-across-batches">
			<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
				<h4 class="edu_title mb-0">Tests Across Your Courses</h4>
				<small class="text-muted">Open tests from any enrolled batch directly from My Course.</small>
			</div>

			<div class="row">
				<div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 col-12 mb-3">
				<div class="mycourse-test-card mock">
					<h5>Mock Tests</h5>
					<div class="count"><?php echo isset($mycourse_test_counts['mock']) ? (int)$mycourse_test_counts['mock'] : 0; ?></div>
					<span class="btn btn-light btn-sm" style="cursor:default;opacity:.75;">Available below ↓</span>
				</div>
				</div>
				<div class="col-xl-6 col-lg-6 col-md-6 col-sm-12 col-12 mb-3">
				<div class="mycourse-test-card practice">
					<h5>Practice Tests</h5>
					<div class="count"><?php echo isset($mycourse_test_counts['practice']) ? (int)$mycourse_test_counts['practice'] : 0; ?></div>
					<span class="btn btn-light btn-sm" style="cursor:default;opacity:.75;">Available below ↓</span>
				</div>
				</div>
			</div>

			<div class="mycourse-test-list table-responsive">
				<table class="table table-hover mb-0">
					<thead>
						<tr>
							<th>Test</th>
							<th>Type</th>
							<th>Batch</th>
							<th>Details</th>
							<th>Action</th>
						</tr>
					</thead>
				<tbody>
					<?php
					$renderedRows = 0;
					$allTests = array_merge(
						!empty($mycourse_tests['mock'])     ? $mycourse_tests['mock']     : [],
						!empty($mycourse_tests['practice']) ? $mycourse_tests['practice'] : []
					);
					foreach($allTests as $t){
						if($renderedRows >= 12){ break; }
						$typeLabel = $t['type'] == 1 ? 'Mock' : 'Practice';
						$mins      = isset($t['duration_seconds']) ? round((int)$t['duration_seconds']/60) : 0;
						$qCount    = (int)($t['total_question'] ?? 0);
						$batch     = !empty($t['batch_name']) ? html_escape($t['batch_name']) : '-';
						$att       = $t['attempt'] ?? null;

						// Determine action button
						if(!empty($att) && $att['status'] === 'SUBMITTED'){
							$btn = '<a class="btn btn-sm btn-success" href="'.base_url('student/mcq/result/'.$att['id']).'"><i class="fa fa-chart-bar mr-1"></i>View Result</a>';
						} elseif(!empty($att) && $att['status'] === 'IN_PROGRESS'){
							$btn = '<a class="btn btn-sm btn-warning" href="'.base_url('student/mcq/take/'.$t['id']).'"><i class="fa fa-play mr-1"></i>Resume</a>';
						} else {
							$btn = '<a class="btn btn-sm btn-outline-primary" href="'.base_url('student/mcq/take/'.$t['id']).'"><i class="fa fa-play mr-1"></i>Start</a>';
						}

						echo '<tr>';
						echo '<td><strong>'.html_escape($t['name']).'</strong></td>';
						echo '<td><span class="mycourse-chip">'.html_escape($typeLabel).'</span></td>';
						echo '<td>'.$batch.'</td>';
						echo '<td>'.$qCount.' Q | '.$mins.' Min</td>';
						echo '<td>'.$btn.'</td>';
						echo '</tr>';
						$renderedRows++;
					}
					if($renderedRows === 0){
						echo '<tr><td colspan="5" class="text-center text-muted py-3">No tests are currently available in your enrolled batches.</td></tr>';
					}
					?>
				</tbody>
				</table>
			</div>
		</div>
      
       
	</div>
</section> 

