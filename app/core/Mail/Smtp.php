<?php
declare(strict_types=1);

namespace App\Core\Mail;

/** SMTP client toi thieu: SSL/STARTTLS, AUTH PLAIN/LOGIN, DATA co dot-stuffing. Khong phu thuoc thu vien ngoai. */
final class Smtp
{
    /** @var resource|null */
    private $fp = null;
    private string $last = '';

    public function __construct(private array $a) {}

    private function read(): string
    {
        $out = '';
        while (($line = fgets($this->fp, 1024)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        if ($out === '') {
            throw new \RuntimeException('SMTP: no response (timeout)');
        }
        return $this->last = trim($out);
    }

    private function cmd(string $c, string $expect, ?string $mask = null): string
    {
        fwrite($this->fp, $c . "\r\n");
        $r = $this->read();
        if (!str_starts_with($r, $expect[0]) || ($expect !== $expect[0] && !str_starts_with($r, $expect))) {
            throw new \RuntimeException('SMTP ' . ($mask ?? strtok($c, ' ')) . ': ' . mb_substr($r, 0, 200));
        }
        return $r;
    }

    private function open(): void
    {
        $timeout = max(3, (int) ($this->a['timeout_sec'] ?? 15));
        $scheme = ($this->a['encryption'] ?? 'none') === 'ssl' ? 'ssl' : 'tcp';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'allow_self_signed' => false]]);
        $this->fp = @stream_socket_client("$scheme://{$this->a['host']}:{$this->a['port']}", $en, $es, $timeout, STREAM_CLIENT_CONNECT, $ctx);
        if (!$this->fp) {
            throw new \RuntimeException("SMTP connect {$this->a['host']}:{$this->a['port']}: $es");
        }
        stream_set_timeout($this->fp, $timeout);
        $r = $this->read();
        if (!str_starts_with($r, '220')) {
            throw new \RuntimeException('SMTP greeting: ' . mb_substr($r, 0, 200));
        }
        $host = preg_replace('/[^A-Za-z0-9.\-]/', '', (string) gethostname()) ?: 'app5.local';
        $ehlo = $this->cmd("EHLO $host", '250');
        if (($this->a['encryption'] ?? 'none') === 'tls') {
            $this->cmd('STARTTLS', '220');
            if (!@stream_socket_enable_crypto($this->fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException('SMTP STARTTLS failed');
            }
            $ehlo = $this->cmd("EHLO $host", '250');
        }
        $user = (string) ($this->a['username'] ?? '');
        if ($user !== '') {
            $pass = (string) $this->a['password'];
            if (stripos($ehlo, 'AUTH') !== false && stripos($ehlo, 'PLAIN') !== false) {
                $this->cmd('AUTH PLAIN ' . base64_encode("\0$user\0$pass"), '235', 'AUTH');
            } else {
                $this->cmd('AUTH LOGIN', '334');
                $this->cmd(base64_encode($user), '334', 'AUTH');
                $this->cmd(base64_encode($pass), '235', 'AUTH');
            }
        }
    }

    /** Thu ket noi + dang nhap. */
    public function test(): string
    {
        try {
            $this->open();
            return 'OK ' . $this->last;
        } finally {
            $this->close();
        }
    }

    /** @param string[] $rcpt  tat ca nguoi nhan (to+cc+bcc). @return string phan hoi cuoi cua may chu */
    public function send(string $from, array $rcpt, string $rawMessage): string
    {
        try {
            $this->open();
            $this->cmd('MAIL FROM:<' . $from . '>', '250');
            $ok = 0;
            $err = '';
            foreach ($rcpt as $r) {
                fwrite($this->fp, 'RCPT TO:<' . $r . ">\r\n");
                $resp = $this->read();
                if (str_starts_with($resp, '250') || str_starts_with($resp, '251')) {
                    $ok++;
                } else {
                    $err = $resp;
                }
            }
            if ($ok === 0) {
                throw new \RuntimeException('SMTP RCPT: ' . mb_substr($err, 0, 200));
            }
            $this->cmd('DATA', '354');
            $data = preg_replace('/^\./m', '..', $rawMessage);
            fwrite($this->fp, $data . "\r\n.\r\n");
            $r = $this->read();
            if (!str_starts_with($r, '250')) {
                throw new \RuntimeException('SMTP DATA: ' . mb_substr($r, 0, 200));
            }
            return mb_substr($r, 0, 200);
        } finally {
            $this->close();
        }
    }

    private function close(): void
    {
        if ($this->fp) {
            @fwrite($this->fp, "QUIT\r\n");
            @fclose($this->fp);
            $this->fp = null;
        }
    }
}
