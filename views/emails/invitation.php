<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Join <?= e($workspace->name) ?> on Kanso</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f6;font-family:Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1c1d21;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f6;padding:40px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border:1px solid #e4e4e8;border-radius:12px;">
                <tr>
                    <td style="padding:36px 36px 8px;">
                        <div style="font-size:15px;font-weight:600;letter-spacing:-0.01em;">Kanso</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 36px 0;">
                        <h1 style="margin:0 0 12px;font-size:20px;font-weight:600;letter-spacing:-0.01em;">Join <?= e($workspace->name) ?></h1>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b4d55;"><?= e($inviter->name) ?> invited you to the <?= e($workspace->name) ?> workspace on Kanso as <?= e($role->name) ?>. Create your account or log in with this email address to accept. The invitation is valid for <?= (int) $days ?> days.</p>
                        <a href="<?= e($link) ?>" style="display:inline-block;padding:10px 18px;background:#5e6ad2;color:#ffffff;text-decoration:none;border-radius:8px;font-size:14px;font-weight:500;">Accept invitation</a>
                        <p style="margin:24px 0 0;font-size:12px;line-height:1.6;color:#8a8c94;">If the button doesn't work, paste this link into your browser:<br><a href="<?= e($link) ?>" style="color:#5e6ad2;word-break:break-all;"><?= e($link) ?></a></p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 36px 32px;">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:#8a8c94;">If you weren't expecting this invitation, you can ignore this email.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
