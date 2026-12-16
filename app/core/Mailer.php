<?php
declare(strict_types=1);

namespace App\Core;

/** Gui mail qua SMTP noi bo (khong ma hoa, co the AUTH LOGIN). Neu mail.enabled=false thi ghi vao storage/logs/mail.log. */
final class Mailer
{
    public static function send(string $to, string $subject, string $body): bool
    {
        $cfg = di('config')['mail'];
        if (empty($cfg['enabled'])) {
            @file_put_contents(BASE_PATH . '/storage/logs/mail.log',
                "=== " . date('Y-m-d H:i:s') . " TO: $to\nSUBJECT: $subject\n$body\n\n", FILE_APPEND);
            return true;
        }
        try {
            $fp = @stream_socket_client('tcp://' . $cfg['host'] . ':' . $cfg['port'], $en, $es, 10);
            if (!$fp) {
                throw new \RuntimeException("SMTP connect: $es");
            }
            stream_set_timeout($fp, 10);
            $read = function () use ($fp): string {
                $out = '';
                while (($line = fgets($fp, 515)) !== false) {
                    $out .= $line;
                    if (strlen($line) < 4 || $line[3] === ' ') {
                        break;
                    }
                }
                return $out;
            };
            $cmd = function (string $c, string $expect) use ($fp, $read): void {
                fwrite($fp, $c . "\r\n");
                $r = $read();
                if (!str_starts_with($r, $expect)) {
                    throw new \RuntimeException("SMTP '$c' => $r");
                }
            };
            $read();
            $cmd('EHLO app5.local', '250');
            if ($cfg['username'] !== '') {
                $cmd('AUTH LOGIN', '334');
                $cmd(base64_encode($cfg['username']), '334');
                $cmd(base64_encode($cfg['password']), '235');
            }
            $cmd('MAIL FROM:<' . $cfg['from'] . '>', '250');
            $cmd('RCPT TO:<' . $to . '>', '250');
            $cmd('DATA', '354');
            $headers = 'From: =?UTF-8?B?' . base64_encode($cfg['from_name']) . '?= <' . $cfg['from'] . ">\r\n"
                . "To: <$to>\r\nSubject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n"
                . 'Date: ' . date('r') . "\r\n";
            fwrite($fp, $headers . "\r\n" . chunk_split(base64_encode($body)) . "\r\n.\r\n");
            if (!str_starts_with($read(), '250')) {
                throw new \RuntimeException('SMTP DATA rejected');
            }
            fwrite($fp, "QUIT\r\n");
            fclose($fp);
            return true;
        } catch (\Throwable $e) {
            @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] MAIL: ' . $e->getMessage() . "\n", FILE_APPEND);
            return false;
        }
    }
}
