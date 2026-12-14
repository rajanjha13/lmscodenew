<html>
    <head>
         <title> <?php echo html_escape($this->common->siteTitle).((isset($title) && !empty($title)) ? ' | '.$title:'');?></title>
        <meta charset="utf-8" />
        <meta name="format-detection" content="telephone=no">
        <meta http-equiv="origin-trial" content="">
        <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
        <meta http-equiv="Permissions-Policy" content="display-capture=(self &quot;https://meet.easyconect.in&quot;), microphone=(self &quot;https://meet.easyconect.in&quot;), camera=(self &quot;https://meet.easyconect.in&quot;)">
        <link rel="shortcut icon" type="image/x-icon" href="<?php echo html_escape($this->common->siteFavicon); ?>" />
        <style>
            html, body {
                margin: 0;
                padding: 0;
                width: 100%;
                height: 100%;
                overflow: hidden;
                position: fixed;
                inset: 0;
                background: #000;
                -webkit-overflow-scrolling: touch;
            }
            .container {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                height: 100dvh;
                max-height: -webkit-fill-available;
                background: #000;
                display: none;
                box-sizing: border-box;
            }
            #jitsi-meet-conf-container {
                width: 100%;
                height: 100%;
                box-sizing: border-box;
                overflow: hidden;
            }
            #jitsi-meet-conf-container iframe {
                width: 100% !important;
                height: 100% !important;
                border: 0;
                display: block;
            }
        </style>
        <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
        <script src='https://meet.easyconect.in/external_api.js'></script>
        <script>
            var baseurl = "<?php echo base_url();?>";
            var liveClassId = "<?php echo $inser_id;?>";
            var classBatchId = "<?php echo isset($batch_id) ? (int)$batch_id : 0;?>";
        </script>
        <script src="<?php echo base_url();?>assets/js/jitsi.js?<?php echo filemtime(FCPATH . 'assets/js/jitsi.js');?>"></script>
        <script>
        var name = "<?php echo $display_name;?>";
        var meetingID = "<?php echo $meeting_number;?>";
            $(function(){
                var meeting_id = meetingID;
                if (!meeting_id) {
                    alert('meeting id is missing');
                    return;
                }
                var dispNme = name || "New User";
                BindEvent();
                StartMeeting(meeting_id, dispNme, 'student');
                function pingLiveAttendance() {
                    if (liveClassId && classBatchId) {
                        $.ajax({
                            type: 'POST',
                            url: baseurl + 'ajaxcall/student_live_attendance_ping',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            data: { live_history_id: liveClassId }
                        });
                    }
                }
                pingLiveAttendance();
                setInterval(pingLiveAttendance, 5 * 60 * 1000);
            });
        </script>
    </head>
    <body>
        <div id="container" class="container">
            <div id="jitsi-meet-conf-container"></div>
        </div>
    </body>
</html>
