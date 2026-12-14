<section class="edu_admin_content">
	<div class="edu_admin_right sectionHolder edu_student_manager padding_none">
	    <div class="edu_table_wrapper sectionHolder margin-space">
			<div class="edu_admin_informationdiv">
              <form method="post" action="" autocomplete="off" id="attendance_filter_form">
                    <div class="edu_manage_studer_filter edu_main_wrapper ss"> 
                        <div class="row">
                            <div class="col-lg-4 col-md-4 col-sm-6 col-xs-12">
                                <div class="form-group"> 
                                    <span> 
                                        <select class="form-control edu_selectbox_with_search" id="attendance_batch" name="batch_id" required>
                                            <option value="">Select Batch</option>
                                            <?php if(!empty($batch_name)){
                                                foreach($batch_name as $batch){
                                                    $selected = (isset($selected_batch) && $selected_batch == $batch['id']) ? 'selected' : '';
                                                    echo '<option value="'.$batch['id'].'" '.$selected.'>'.$batch['batch_name'].'</option>';    
                                                }
                                            } ?>
                                        </select>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-4 col-sm-6 col-xs-12">
                                <div class="form-group"> 
                                    <span> 
                                        <input type="date" name="attendance_date" id="attendance_date" class="form-control" value="<?php echo isset($selected_date) ? $selected_date : date('Y-m-d'); ?>" required>
                                    </span>
                                </div>
                            </div>
                            <div class="col-lg-4 col-md-4 col-sm-12 col-xs-12">
                                <div class="form-group" style="display:flex;gap:10px;align-items:center;"> 
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-search"></i> Load Attendance</button> 
                                    <?php if(isset($students) && !empty($students)){ ?>
                                        <button type="button" class="btn btn-success" id="export_attendance_csv" style="height: 48px; line-height: 24px; padding: 10px 20px;"><i class="fa fa-download"></i> Export CSV</button>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                    </div>	
                </form>  
			</div>
		</div>
		
		<?php if(isset($students) && !empty($students)){ ?>
		<div class="edu_main_wrapper edu_table_wrapper sectionHolder ">
			<div class="edu_admin_informationdiv dropdown_height">
                <div class="tableFullWrapper">
                    <table class="table table-striped table-hover dt-responsive" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Name</th>
                                <th>Enrolment ID</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody> 
                            <?php $i=1; foreach($students as $st){ ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td><?php echo $st['name']; ?></td>
                                    <td><?php echo $st['enrollment_id']; ?></td>
                                    <td>
                                        <?php if($st['is_present']){ ?>
                                            <span class="badge badge-success" style="background:#28a745;color:#fff;">Present</span>
                                        <?php }else{ ?>
                                            <span class="badge badge-danger" style="background:#dc3545;color:#fff;">Absent</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm <?php echo $st['is_present'] ? 'btn-danger' : 'btn-success'; ?> toggle_attendance" data-student="<?php echo $st['id']; ?>" data-batch="<?php echo $selected_batch; ?>" data-date="<?php echo $selected_date; ?>" data-status="<?php echo $st['is_present'] ? 0 : 1; ?>">
                                            Mark <?php echo $st['is_present'] ? 'Absent' : 'Present'; ?>
                                        </button>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
			</div>
		</div>
		<?php } else if(isset($selected_batch)) { ?>
		    <div class="edu_main_wrapper edu_table_wrapper sectionHolder ">
		        <div class="edu_admin_informationdiv dropdown_height">
		            <p class="text-center">No students found for this batch.</p>
		        </div>
		    </div>
		<?php } ?>
	</div>
</section>

<script>
$(document).ready(function(){
    $('.toggle_attendance').click(function(){
        var btn = $(this);
        var student_id = btn.data('student');
        var batch_id = btn.data('batch');
        var date = btn.data('date');
        var status = btn.data('status');
        
        $.ajax({
            url: "<?php echo base_url('ajaxcall/mark_student_attendance'); ?>",
            type: "POST",
            data: {student_id: student_id, batch_id: batch_id, date: date, status: status},
            success: function(resp){
                var res = JSON.parse(resp);
                if(res.status == 1){
                    location.reload();
                }else{
                    alert("Failed to update attendance.");
                }
            }
        });
    });

    $('#export_attendance_csv').click(function(){
        var csv = [];
        // Add header
        csv.push(['#', 'Name', 'Enrolment ID', 'Status'].join(','));
        
        // Loop through rows
        $('table tbody tr').each(function(){
            var row = [];
            $(this).find('td').each(function(index){
                if(index < 4) { // omit the action button column
                    var text = $(this).text().trim().replace(/(\r\n|\n|\r)/gm, "");
                    // escape double quotes
                    text = '"' + text.replace(/"/g, '""') + '"';
                    row.push(text);
                }
            });
            csv.push(row.join(','));
        });
        
        // Download CSV
        var csv_string = csv.join('\n');
        var filename = 'attendance_' + $('#attendance_batch option:selected').text().replace(/[^a-z0-9]/gi, '_').toLowerCase() + '_' + $('#attendance_date').val() + '.csv';
        var link = document.createElement('a');
        link.style.display = 'none';
        link.setAttribute('target', '_blank');
        link.setAttribute('href', 'data:text/csv;charset=utf-8,' + encodeURIComponent(csv_string));
        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
});
</script>
