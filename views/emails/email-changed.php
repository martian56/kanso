<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Your email address was changed</title>
</head>
<body style="margin:0;padding:0;background:#f4f4f6;font-family:Inter,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1c1d21;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f4f6;padding:40px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border:1px solid #e4e4e8;border-radius:12px;">
                <tr>
                    <td style="padding:36px 36px 8px;">
                        <div style="font-size:15px;font-weight:600;letter-spacing:-0.01em;">◯ <?= e($appName) ?></div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 36px 32px;">
                        <h1 style="margin:0 0 12px;font-size:20px;font-weight:600;letter-spacing:-0.01em;">Your email address was changed</h1>
                        <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#4b4d55;">Hi <?= e($user->firstName()) ?>, the email address of your Kanso account was changed to <strong><?= e($newEmail) ?></strong> on <?= e($when) ?>. From now on you log in and receive password resets there.</p>
                        <p style="margin:0;font-size:14px;line-height:1.6;color:#4b4d55;">If you didn't do this, reply to this email or contact the administrator of your workspace straight away.</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
