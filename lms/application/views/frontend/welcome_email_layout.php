<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($site_name) ? html_escape($site_name) : 'Welcome'; ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f4f4f4;font-family:Roboto,Helvetica,Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f4f4f4;width:100%;">
    <tr>
        <td align="center" style="padding:40px 16px;">
            <table width="600" cellpadding="0" cellspacing="0" border="0" style="background-color:#ffffff;max-width:600px;width:100%;border-radius:8px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,0.1);">
                <tr>
                    <td align="center" style="padding:24px 32px;border-bottom:1px solid #eeeeee;">
                        <a href="<?php echo html_escape(isset($login_url) ? $login_url : base_url()); ?>" target="_blank" rel="noopener">
                            <img src="<?php echo html_escape($logo_url); ?>" alt="<?php echo html_escape(isset($site_name) ? $site_name : ''); ?>" style="max-width:220px;height:auto;display:block;border:0;">
                        </a>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;color:#444;font-size:16px;line-height:1.6;">
                        <?php echo isset($inner_html) ? $inner_html : ''; ?>
                    </td>
                </tr>
                <?php if (!empty($button_text) && !empty($button_url)) { ?>
                <tr>
                    <td align="center" style="padding:0 32px 32px;">
                        <a href="<?php echo html_escape($button_url); ?>" style="display:inline-block;background-color:#ff9548;color:#ffffff;text-decoration:none;font-weight:600;padding:14px 28px;border-radius:6px;font-size:16px;"><?php echo html_escape($button_text); ?></a>
                    </td>
                </tr>
                <?php } ?>
                <tr>
                    <td align="center" style="background-color:#333;padding:14px;">
                        <p style="margin:0;color:#aaa;font-size:12px;">&copy; <?php echo date('Y'); ?> <?php echo html_escape(isset($site_name) ? $site_name : ''); ?></p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
