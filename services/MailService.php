<?php
// =============================================================
// Money Planner v2 — MailService (PHPMailer + SMTP SSL)
// =============================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once ROOT_PATH . '/vendor/autoload.php';
require_once ROOT_PATH . '/models/ServiceEvent.php';

class MailService
{
    /**
     * Envia um e-mail HTML via SMTP configurado.
     */
    public function send(
        string $toEmail,
        string $toName,
        string $subject,
        string $htmlBody,
        string $textBody = ''
    ): bool {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = MAIL_HOST;
            $mail->SMTPAuth   = true;
            $mail->Username   = MAIL_USERNAME;
            $mail->Password   = MAIL_PASSWORD;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL porta 465
            $mail->Port       = MAIL_PORT;
            $mail->Timeout    = MAIL_TIMEOUT;

            $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
            $mail->addAddress($toEmail, $toName);
            $mail->CharSet = 'UTF-8';

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody ?: strip_tags(str_replace(['<br>', '<br/>'], "\n", $htmlBody));

            $mail->send();
            ServiceEvent::record('smtp', true, $subject);
            return true;

        } catch (Exception $e) {
            error_log('[MailService] Falha ao enviar e-mail: ' . $mail->ErrorInfo);
            ServiceEvent::record('smtp', false, $subject);
            return false;
        }
    }

    /**
     * Envia o e-mail de recuperação de senha.
     */
    public function sendPasswordReset(string $toEmail, string $toName, string $token): bool
    {
        $resetUrl = APP_URL . '/reset_password.php?token=' . urlencode($token);
        $appName  = APP_NAME;
        $subject  = "{$appName} — Recuperação de senha";

        $htmlBody = <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:40px 0;">
    <tr>
      <td align="center">
        <table width="520" cellpadding="0" cellspacing="0"
               style="background:#ffffff;border-radius:10px;padding:40px;box-shadow:0 4px 16px rgba(0,0,0,0.08);">
          <tr>
            <td>
              <h2 style="color:#0d6efd;margin:0 0 8px;">{$appName}</h2>
              <p style="color:#555;margin:0 0 24px;font-size:14px;">Controle financeiro pessoal</p>

              <p style="font-size:16px;">Olá, <strong>{$toName}</strong>!</p>
              <p style="color:#444;">Recebemos uma solicitação para redefinir a senha da sua conta.</p>
              <p style="color:#444;">Clique no botão abaixo para criar uma nova senha.
                 O link é válido por <strong>1 hora</strong>.</p>

              <p style="text-align:center;margin:32px 0;">
                <a href="{$resetUrl}"
                   style="background:#0d6efd;color:#fff;padding:14px 32px;
                          border-radius:6px;text-decoration:none;font-weight:bold;font-size:15px;">
                  Redefinir minha senha
                </a>
              </p>

              <p style="color:#888;font-size:13px;">
                Se você não solicitou a redefinição, ignore este e-mail — sua senha permanece a mesma.<br><br>
                Ou cole este link no navegador:<br>
                <a href="{$resetUrl}" style="color:#0d6efd;word-break:break-all;">{$resetUrl}</a>
              </p>

              <hr style="border:none;border-top:1px solid #eee;margin:32px 0 16px;">
              <p style="color:#bbb;font-size:12px;text-align:center;margin:0;">
                &copy; {$appName} — Este é um e-mail automático, não responda.
              </p>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

        $textBody = <<<TEXT
Olá, {$toName}!

Recebemos uma solicitação para redefinir a senha da sua conta no {$appName}.

Acesse o link abaixo para criar uma nova senha (válido por 1 hora):
{$resetUrl}

Se você não solicitou, ignore este e-mail.

— {$appName}
TEXT;

        return $this->send($toEmail, $toName, $subject, $htmlBody, $textBody);
    }
}
