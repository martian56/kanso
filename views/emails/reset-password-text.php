Hi <?= $user->firstName() ?>,

We received a request to reset the password for your <?= $appName ?> account.

Open this link to choose a new password. It expires in <?= (int) $minutes ?> minutes and works once:
<?= $link ?>


If you didn't ask for this, you can ignore this email. Your password won't change.
