<?php

/**
 * PasswordResetController — Gestion du mot de passe oublié.
 *
 * Flux :
 *   GET  /forgot-password            → showForgotForm()
 *   POST /forgot-password            → sendResetLink()
 *   GET  /reset-password/:token      → showResetForm($token)
 *   POST /reset-password             → updatePassword()
 */
class PasswordResetController
{
    private Database    $db;
    private MailService $mailer;

    /** Durée de validité du token : 1 heure */
    private const TOKEN_TTL = 3600;

    public function __construct()
    {
        $this->db     = Database::getInstance();
        $this->mailer = new MailService();
    }

    // ── 1. Formulaire « Mot de passe oublié » ────────────────────────────

    public function showForgotForm(): void
    {
        View::withLayout('auth/forgot-password', [], 'layouts/auth');
    }

    // ── 2. Traitement : génération du token + envoi email ─────────────────

    public function sendResetLink(): void
    {
        verifyCsrf();

        $email = strtolower(clean($_POST['email'] ?? ''));

        // Toujours afficher le même message (anti-énumération)
        $success = 'Si cet email existe dans notre système, un lien de réinitialisation vous a été envoyé.';

        if (!isValidEmail($email)) {
            Session::flash('success', $success);
            Response::redirect('/forgot-password');
        }

        // Vérifier que l'email existe en base
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user) {
            // Ne pas révéler si l'email existe ou non
            Session::flash('success', $success);
            Response::redirect('/forgot-password');
        }

        // Supprimer les anciens tokens pour cet email
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = ?');
        $stmt->execute([$email]);

        // Générer un token sécurisé (64 caractères hex)
        $token = bin2hex(random_bytes(32));

        // Insérer le nouveau token
        $stmt = $this->db->prepare(
            'INSERT INTO password_resets (email, token, created_at) VALUES (?, ?, NOW())'
        );
        $stmt->execute([$email, $token]);

        // Construire le lien
        $resetUrl = rtrim(BASE_URL, '/') . '/reset-password/' . $token;

        // Envoyer l'email
        try {
            $storeName = storeName();
            $html      = $this->buildEmailHtml($resetUrl, $storeName);
            $this->mailer->send($email, 'Réinitialisation de votre mot de passe', $html);
            Logger::info('PASSWORD_RESET', "Lien envoyé à : {$email}");
        } catch (\Exception $e) {
            Logger::error('MAIL_ERROR', 'Erreur envoi reset : ' . $e->getMessage());
            // On affiche quand même le message générique pour ne pas bloquer l'utilisateur
        }

        Session::flash('success', $success);
        Response::redirect('/forgot-password');
    }

    // ── 3. Formulaire de saisie du nouveau mot de passe ──────────────────

    public function showResetForm(string $token): void
    {
        $token = preg_replace('/[^a-f0-9]/', '', $token); // sécuriser le token

        // Vérifier que le token existe et n'est pas expiré
        $stmt = $this->db->prepare(
            'SELECT email FROM password_resets
             WHERE token = ?
               AND created_at > DATE_SUB(NOW(), INTERVAL ' . self::TOKEN_TTL . ' SECOND)
             LIMIT 1'
        );
        $stmt->execute([$token]);
        $row = $stmt->fetch();

        if (!$row) {
            Session::flash('error', 'Ce lien de réinitialisation est invalide ou a expiré. Veuillez recommencer.');
            Response::redirect('/forgot-password');
        }

        View::withLayout('auth/reset-password', ['token' => $token], 'layouts/auth');
    }

    // ── 4. Enregistrement du nouveau mot de passe ─────────────────────────

    public function updatePassword(): void
    {
        verifyCsrf();

        $token    = preg_replace('/[^a-f0-9]/', '', $_POST['token'] ?? '');
        $password = $_POST['password']         ?? '';
        $confirm  = $_POST['password_confirm'] ?? '';

        // Vérifier le token (avec TTL)
        $stmt = $this->db->prepare(
            'SELECT email FROM password_resets
             WHERE token = ?
               AND created_at > DATE_SUB(NOW(), INTERVAL ' . self::TOKEN_TTL . ' SECOND)
             LIMIT 1'
        );
        $stmt->execute([$token]);
        $row = $stmt->fetch();

        if (!$row) {
            Session::flash('error', 'Ce lien de réinitialisation est invalide ou a expiré.');
            Response::redirect('/forgot-password');
        }

        // Valider le mot de passe
        if (!isValidPassword($password)) {
            Session::flash('error', 'Le mot de passe doit comporter au moins 8 caractères.');
            Response::redirect('/reset-password/' . $token);
        }

        if ($password !== $confirm) {
            Session::flash('error', 'Les deux mots de passe ne correspondent pas.');
            Response::redirect('/reset-password/' . $token);
        }

        $email = $row['email'];

        // Mettre à jour le mot de passe dans la table users
        $hash = hashPassword($password);
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE email = ?');
        $stmt->execute([$hash, $email]);

        // Supprimer le token utilisé
        $stmt = $this->db->prepare('DELETE FROM password_resets WHERE email = ?');
        $stmt->execute([$email]);

        Logger::info('PASSWORD_RESET', "Mot de passe réinitialisé pour : {$email}");

        Session::flash('success', 'Votre mot de passe a été réinitialisé avec succès. Vous pouvez maintenant vous connecter.');
        Response::redirect('/login');
    }

    // ── Template email HTML ───────────────────────────────────────────────

    private function buildEmailHtml(string $resetUrl, string $storeName): string
    {
        $year = date('Y');
        return <<<HTML
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Réinitialisation du mot de passe</title>
</head>
<body style="margin:0;padding:0;background:#f4f6fb;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:40px 0;">
    <tr>
      <td align="center">
        <table width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:14px;overflow:hidden;box-shadow:0 4px 24px rgba(15,23,42,0.10);">

          <!-- Header -->
          <tr>
            <td style="background:linear-gradient(135deg,#1a3a5c 0%,#2d5478 100%);padding:32px 40px;text-align:center;">
              <div style="font-size:26px;font-weight:800;color:#ffffff;letter-spacing:-0.5px;">{$storeName}</div>
              <div style="font-size:13px;color:rgba(255,255,255,0.75);margin-top:6px;">Espace de gestion</div>
            </td>
          </tr>

          <!-- Body -->
          <tr>
            <td style="padding:40px 40px 30px;">
              <div style="font-size:22px;font-weight:700;color:#1a3a5c;margin-bottom:12px;">Réinitialisation du mot de passe</div>
              <p style="color:#475569;font-size:15px;line-height:1.7;margin:0 0 20px;">
                Vous avez demandé la réinitialisation du mot de passe de votre compte.
                Cliquez sur le bouton ci-dessous pour choisir un nouveau mot de passe.
              </p>
              <p style="color:#94a3b8;font-size:13px;margin:0 0 28px;">
                Ce lien est valable pendant <strong style="color:#475569;">1 heure</strong>. Passé ce délai, vous devrez faire une nouvelle demande.
              </p>

              <!-- CTA Button -->
              <table cellpadding="0" cellspacing="0" style="margin:0 auto 28px;">
                <tr>
                  <td align="center" style="background:linear-gradient(135deg,#1d4ed8,#2563eb);border-radius:10px;">
                    <a href="{$resetUrl}" target="_blank"
                       style="display:inline-block;padding:14px 36px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none;letter-spacing:0.2px;">
                      Réinitialiser mon mot de passe
                    </a>
                  </td>
                </tr>
              </table>

              <p style="color:#94a3b8;font-size:12px;line-height:1.6;margin:0;">
                Si le bouton ne fonctionne pas, copiez et collez ce lien dans votre navigateur :<br>
                <a href="{$resetUrl}" style="color:#2563eb;word-break:break-all;">{$resetUrl}</a>
              </p>
            </td>
          </tr>

          <!-- Separator -->
          <tr>
            <td style="padding:0 40px;">
              <hr style="border:none;border-top:1px solid #e2e8f0;margin:0;">
            </td>
          </tr>

          <!-- Footer -->
          <tr>
            <td style="padding:24px 40px;text-align:center;">
              <p style="color:#94a3b8;font-size:12px;margin:0 0 6px;">
                Si vous n'êtes pas à l'origine de cette demande, ignorez simplement cet email. Votre mot de passe restera inchangé.
              </p>
              <p style="color:#cbd5e1;font-size:11px;margin:0;">
                &copy; {$year} {$storeName} — Email automatique, ne pas répondre.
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
    }
}
