<?php
use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;

class Mailer
{
    public static function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody
    ): bool {
        $autoload = ROOT_PATH . '/vendor/autoload.php';

        if (!file_exists($autoload)) {
            if (IS_LOCAL) {
                error_log('Mailer: vendor/autoload.php not found. Run: composer install');
            }

            return false;
        }

        require_once $autoload;

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = MAIL_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = MAIL_USERNAME;
            $mail->Password = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = MAIL_PORT;
            $mail->CharSet = 'UTF-8';
            $mail->SMTPDebug = SMTP::DEBUG_OFF;

            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->addReplyTo(MAIL_FROM_EMAIL, MAIL_FROM_NAME);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = self::wrap_template($htmlBody);
            $mail->AltBody = strip_tags($htmlBody);

            $mail->send();
            return true;
        } catch (MailException $e) {
            if (IS_LOCAL) {
                error_log('Mailer error: ' . $mail->ErrorInfo);
            }

            return false;
        }
    }

    private static function wrap_template(string $content): string
    {
        return '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
  body { margin:0; padding:0; background:#F0F4F8; font-family: Arial, sans-serif; }
  .wrapper { max-width:600px; margin:32px auto; background:#FFFFFF;
             border-radius:16px; overflow:hidden;
             border:1px solid #CBD8F0; }
  .header  { background:linear-gradient(135deg,#1B3A6B,#2A5298);
             padding:24px 32px; text-align:center; }
  .header h1 { color:#fff; margin:0; font-size:20px; font-weight:500; }
  .header p  { color:rgba(255,255,255,0.7); margin:4px 0 0; font-size:13px; }
  .body    { padding:32px; color:#1B3A6B; font-size:15px; line-height:1.7; }
  .footer  { background:#EBF0FA; padding:16px 32px; text-align:center;
             font-size:12px; color:#6B7FA3; }
  .btn     { display:inline-block; padding:12px 28px;
             background:linear-gradient(180deg,#2A5298,#1B3A6B);
             color:#fff; text-decoration:none; border-radius:12px;
             font-size:14px; font-weight:500; margin:16px 0; }
  .info-box { background:#EBF0FA; border-radius:10px; padding:16px;
              margin:16px 0; font-size:14px; }
  hr { border:none; border-top:1px solid #CBD8F0; margin:20px 0; }
</style>
</head>
<body>
<div class="wrapper">
  <div class="header">
    <h1>AGL Dental Point Clinic</h1>
    <p>Your smile, our priority</p>
  </div>
  <div class="body">' . $content . '</div>
  <div class="footer">
    &copy; ' . date('Y') . ' AGL Dental Point Clinic &middot;
    This is an automated message, please do not reply directly.
  </div>
</div>
</body>
</html>';
    }
}
