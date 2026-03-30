<?php

/**
 * MailService — Envoi d'emails HTML.
 *
 * Deux drivers configurables via MAIL_DRIVER dans .env :
 *
 *  • "mail"  (défaut recommandé sur cPanel) — utilise la fonction PHP mail()
 *            qui passe par l'Exim local du serveur. Exim signe automatiquement
 *            les emails avec DKIM → meilleure délivrabilité, zéro spam.
 *
 *  • "smtp"  — connexion SMTP directe (SSL port 465 ou STARTTLS port 587).
 *            Utile en dev ou si le serveur bloque la fonction mail().
 */
class MailService
{
    private string $driver;       // 'mail' | 'smtp'
    private string $host;
    private int    $port;
    private string $encryption;   // 'ssl' | 'tls'
    private string $username;
    private string $password;
    private string $fromAddress;
    private string $fromName;

    /** @var resource|false */
    private $socket = false;

    public function __construct()
    {
        $this->driver      = strtolower($_ENV['MAIL_DRIVER']       ?? 'mail');
        $this->host        = $_ENV['MAIL_HOST']                    ?? 'localhost';
        $this->port        = (int)($_ENV['MAIL_PORT']              ?? 465);
        $this->encryption  = strtolower($_ENV['MAIL_ENCRYPTION']   ?? 'ssl');
        $this->username    = $_ENV['MAIL_USERNAME']                ?? '';
        $this->password    = $_ENV['MAIL_PASSWORD']                ?? '';
        $this->fromAddress = $_ENV['MAIL_FROM_ADDRESS']            ?? $this->username;
        $this->fromName    = storeName();
    }

    /**
     * Envoie un email HTML.
     *
     * @param  string $to      Adresse destinataire
     * @param  string $subject Objet du mail
     * @param  string $html    Corps HTML du mail
     * @return bool
     * @throws \RuntimeException si l'envoi échoue
     */
    public function send(string $to, string $subject, string $html): bool
    {
        if ($this->driver === 'smtp') {
            return $this->sendViaSmtp($to, $subject, $html);
        }
        return $this->sendViaMail($to, $subject, $html);
    }

    // ── Driver "mail" (PHP mail() → Exim cPanel avec DKIM) ───────────────

    private function sendViaMail(string $to, string $subject, string $html): bool
    {
        $boundary  = '==MP_' . bin2hex(random_bytes(8));
        $messageId = '<' . time() . '.' . bin2hex(random_bytes(6)) . '@' . $this->getHostname() . '>';

        // Encodage objet UTF-8
        $subjectEncoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromFormatted  = '"' . addslashes($this->fromName) . '" <' . $this->fromAddress . '>';

        // Headers
        $headers  = 'From: '         . $fromFormatted                            . "\r\n";
        $headers .= 'Reply-To: '     . $this->fromAddress                        . "\r\n";
        $headers .= 'Return-Path: <' . $this->fromAddress . '>'                  . "\r\n";
        $headers .= 'Message-ID: '   . $messageId                                . "\r\n";
        $headers .= 'Date: '         . date('r')                                 . "\r\n";
        $headers .= 'MIME-Version: 1.0'                                           . "\r\n";
        $headers .= 'Content-Type: multipart/alternative; boundary="' . $boundary . '"' . "\r\n";
        $headers .= 'X-Mailer: PHP/' . PHP_VERSION                               . "\r\n";
        $headers .= 'X-Priority: 3'                                               . "\r\n";

        // Corps multipart : texte brut + HTML
        $plainText = $this->htmlToPlainText($html);
        $body  = '--' . $boundary . "\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($plainText)) . "\r\n";
        $body .= '--' . $boundary . "\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $body .= chunk_split(base64_encode($html)) . "\r\n";
        $body .= '--' . $boundary . '--';

        // Paramètre -f pour définir l'envelope-from (aide SPF)
        $params = '-f ' . escapeshellarg($this->fromAddress);

        $result = mail($to, $subjectEncoded, $body, $headers, $params);

        if (!$result) {
            throw new \RuntimeException('mail() a retourné false. Vérifiez la configuration sendmail du serveur.');
        }

        return true;
    }

    // ── Driver "smtp" (connexion directe SSL/TLS) ─────────────────────────

    private function sendViaSmtp(string $to, string $subject, string $html): bool
    {
        $prefix  = ($this->encryption === 'ssl') ? 'ssl://' : '';
        $context = stream_context_create([
            'ssl' => [
                'verify_peer'       => false,
                'verify_peer_name'  => false,
                'allow_self_signed' => true,
            ],
        ]);

        $this->socket = stream_socket_client(
            $prefix . $this->host . ':' . $this->port,
            $errno, $errstr, 30,
            STREAM_CLIENT_CONNECT, $context
        );

        if (!$this->socket) {
            throw new \RuntimeException("SMTP connexion échouée ({$errno}): {$errstr}");
        }

        stream_set_timeout($this->socket, 30);
        $this->read(); // 220 banner

        if ($this->encryption === 'tls') {
            $this->cmd('EHLO ' . $this->getHostname());
            $this->cmd('STARTTLS');
            stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
        }

        $this->cmd('EHLO ' . $this->getHostname());
        $this->cmd('AUTH LOGIN');
        $this->cmd(base64_encode($this->username));
        $this->cmd(base64_encode($this->password));
        $this->cmd('MAIL FROM:<' . $this->fromAddress . '>');
        $this->cmd('RCPT TO:<' . $to . '>');
        $this->cmd('DATA');

        $boundary  = '==MP_' . bin2hex(random_bytes(8));
        $messageId = '<' . time() . '.' . bin2hex(random_bytes(6)) . '@' . $this->getHostname() . '>';
        $subjectEncoded = '=?UTF-8?B?' . base64_encode($subject) . '?=';
        $fromFormatted  = '=?UTF-8?B?' . base64_encode($this->fromName) . '?= <' . $this->fromAddress . '>';
        $plainText = $this->htmlToPlainText($html);

        $msg  = "Date: "       . date('r')       . "\r\n";
        $msg .= "From: "       . $fromFormatted  . "\r\n";
        $msg .= "To: <{$to}>\r\n";
        $msg .= "Reply-To: "   . $this->fromAddress . "\r\n";
        $msg .= "Return-Path: <" . $this->fromAddress . ">\r\n";
        $msg .= "Message-ID: " . $messageId . "\r\n";
        $msg .= "Subject: "    . $subjectEncoded  . "\r\n";
        $msg .= "MIME-Version: 1.0\r\n";
        $msg .= "Content-Type: multipart/alternative; boundary=\"{$boundary}\"\r\n";
        $msg .= "X-Mailer: PHP/" . PHP_VERSION . "\r\n";
        $msg .= "X-Priority: 3\r\n";
        $msg .= "\r\n";
        $msg .= "--{$boundary}\r\n";
        $msg .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($plainText)) . "\r\n";
        $msg .= "--{$boundary}\r\n";
        $msg .= "Content-Type: text/html; charset=UTF-8\r\n";
        $msg .= "Content-Transfer-Encoding: base64\r\n\r\n";
        $msg .= chunk_split(base64_encode($html)) . "\r\n";
        $msg .= "--{$boundary}--\r\n";
        $msg .= ".";

        $response = $this->cmd($msg);
        $this->cmd('QUIT');
        fclose($this->socket);
        $this->socket = false;

        if (!str_starts_with(trim($response), '250')) {
            throw new \RuntimeException("SMTP erreur lors de l'envoi : {$response}");
        }

        return true;
    }

    // ── Utilitaires privés ────────────────────────────────────────────────

    private function cmd(string $command): string
    {
        fwrite($this->socket, $command . "\r\n");
        return $this->read();
    }

    private function read(): string
    {
        $data = '';
        while ($line = fgets($this->socket, 4096)) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    }

    private function getHostname(): string
    {
        $host = parse_url($_ENV['APP_URL'] ?? '', PHP_URL_HOST);
        return $host ?: (gethostname() ?: 'localhost');
    }

    /**
     * Convertit le HTML en texte brut lisible (version plain text du mail).
     */
    private function htmlToPlainText(string $html): string
    {
        $text = preg_replace('/<br\s*\/?>/i',   "\n",    $html);
        $text = preg_replace('/<\/p>/i',         "\n\n",  $text);
        $text = preg_replace('/<\/tr>/i',         "\n",   $text);
        $text = preg_replace('/<\/td>/i',         ' | ',  $text);
        $text = preg_replace('/<[^>]+>/',         '',     $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\n{3,}/',          "\n\n", $text);
        return trim($text);
    }
}
