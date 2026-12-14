<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notification</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f4f4; font-family: 'Roboto', sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color: #f4f4f4; width: 100%;">
        <tr>
            <td align="center" style="padding: 40px 0;">
                
                <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color: #ffffff; max-width: 600px; width: 100%; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                    
                    <tr>
                        <td align="center" style="padding: 30px 40px; border-bottom: 1px solid #eeeeee;">
                            <a href="<?= base_url(); ?>" target="_blank">
                                <img src="<?= $site_logo; ?>" alt="<?= $site_Name; ?>" style="max-width: 200px; height: auto; display: block; border: 0;">
                            </a>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 40px 40px 30px 40px; color: #58616b; font-size: 16px; line-height: 1.6;">
                            
                            <p style="margin: 0 0 20px 0; font-size: 18px; color: #333333; font-weight: 600;">
                                <?php 
                                    $username = !empty($name) ? $name : 'There';
                                    echo 'Hi ' . $username . ',';
                                ?>
                            </p>

                            <?php if($status == 'update') { ?>
                                
                                <p style="margin: 0 0 15px 0;">
                                    We have updated your <strong><?= $site_Name; ?></strong> account.
                                </p>
                                <p style="margin: 0 0 15px 0;">
                                    We are glad to have you as a part of <?= $site_Name; ?>.
                                </p>

                            <?php } elseif($status == 'new' || $status == 'Reset' || $status == 'Update') { ?>

                                <?php if(!empty($productname)) { ?>
                                    <p style="margin: 0 0 10px 0;">Thank you for purchasing:</p>
                                    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 20px;">
                                        <?php 
                                        if(isset($productname) && is_array($productname)){
                                            foreach($productname as $key => $value){
                                                $bch = $value['batch_name'];
                                                echo "<tr><td style='padding: 5px 0; color: #58616b;'><span style='display:inline-block; width:8px; height:8px; background-color:#ff9548; border-radius:50%; margin-right:10px;'></span><strong>$bch</strong></td></tr>";
                                            }
                                        } else {
                                             if(isset($proName)) {
                                                echo "<tr><td style='padding: 5px 0; color: #58616b;'><span style='display:inline-block; width:8px; height:8px; background-color:#ff9548; border-radius:50%; margin-right:10px;'></span><strong>$proName</strong></td></tr>";
                                             }
                                        }
                                        ?>
                                    </table>
                                <?php } ?>

                                <p style="margin: 0 0 25px 0;">
                                    <?php 
                                    if($status == 'Reset'){
                                        echo "Congratulations! We have successfully reset the password for your account on <strong>$site_Name</strong>. Please login using the details below.";
                                    } elseif($status == 'Update'){
                                        echo "Congratulations! We have updated your course details.";
                                    } else {
                                        echo "Congratulations! We have created your account on <strong>$site_Name</strong>. Please login using the details below.";
                                    }
                                    ?>
                                </p>

                                <div style="background-color: #f8f9fa; border: 1px solid #e9ecef; border-radius: 6px; padding: 20px; margin-bottom: 25px;">
                                    <p style="margin: 0 0 15px 0; color: #333333; font-size: 16px; border-bottom: 1px solid #e0e0e0; padding-bottom: 10px;">
                                        <strong>Your <?php if($status != 'Update'){ ?>Login<?php } ?> Details</strong>
                                    </p>
                                    
                                    <table width="100%" cellpadding="0" cellspacing="0" style="font-size: 15px;">
                                        <?php if($status != 'Update'){ ?>
                                        <tr>
                                            <td style="padding-bottom: 8px; width: 110px; color: #58616b;"><strong>Login URL:</strong></td>
                                            <td style="padding-bottom: 8px;"><a href="<?= $link; ?>" style="color: #ff9548; text-decoration: none; font-weight: 600;">Click here to Login</a></td>
                                        </tr>
                                        <?php } ?>
                                        
                                        <tr>
                                            <td style="padding-bottom: 8px; color: #58616b;"><strong>Username:</strong></td>
                                            <td style="padding-bottom: 8px; color: #333333;"><strong><?= $email; ?></strong></td>
                                        </tr>
                                        
                                        <?php if($status != 'Update' && empty($hide_password)){ ?>
                                        <tr>
                                            <td style="color: #58616b;"><strong><?php echo ($status == 'Reset') ? "New Password" : "Password"; ?>:</strong></td>
                                            <td style="color: #333333;"><strong><?= $password; ?></strong></td>
                                        </tr>
                                        <?php } elseif($status != 'Update' && !empty($hide_password)) { ?>
                                        <tr>
                                            <td colspan="2" style="color: #58616b;">You signed up with the password you chose. Use it with your email or enrollment ID to log in.</td>
                                        </tr>
                                        <?php } ?>
                                    </table>
                                </div>

                                <p style="margin: 0 0 15px 0;">
                                    We are glad to have you as a part of <?= $site_Name; ?>.
                                </p>

                                <p style="margin: 0 0 10px 0; font-size: 15px;">
                                    If you have any questions, please reply to this email or contact us at: 6290303823
                                    <a href="mailto:<?= isset($from_email) ? $from_email : ''; ?>" style="color: #ff9548; text-decoration: none; font-weight: 600;">
                                        <?= isset($from_email) ? $from_email : ''; ?>
                                    </a>
                                </p>

                            <?php } ?>

                            <p style="margin: 30px 0 0 0; border-top: 1px solid #eeeeee; padding-top: 20px;">
                                To Your Success,<br>
                                <strong><?= $site_Name; ?> Team</strong>
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td align="center" style="background-color: #333333; padding: 15px;">
                            <p style="margin: 0; color: #aaaaaa; font-size: 13px;">
                                &copy; <?= date('Y'); ?> <?= $site_Name; ?>. All Rights Reserved.
                            </p>
                        </td>
                    </tr>
                </table>
                
            </td>
        </tr>
    </table>

</body>
</html>