<?php
declare(strict_types=1);

namespace App\Core\Ai;

use App\Core\Secret;

/** Goi mo hinh AI qua HTTP: OpenAI-tuong thich (OpenAI, Azure/vLLM/LM Studio/Ollama /v1), Ollama native, Anthropic, Google Gemini. Khong follow redirect, gioi han kich thuoc phan hoi. */
final class Client
{
    private const MAX_BODY = 2097152;

    /** @return array{text:string,in:int,out:int} */
    public static function send(array $m, array $messages, array $opt = []): array
    {
        $key = Secret::decrypt($m['api_key_enc'] ?? '');
        $maxTok = (int) ($opt['max_tokens'] ?? $m['max_tokens'] ?: 1024);
        $temp = (float) ($opt['temperature'] ?? $m['temperature']);
        $name = (string) $m['model_name'];
        $base = rtrim((string) $m['endpoint'], '/');
        switch ($m['provider']) {
            case 'openai':
                $url = ($base ?: 'https://api.openai.com/v1') . '/chat/completions';
                $h = ['Content-Type: application/json'] + ($key !== '' ? [1 => 'Authorization: Bearer ' . $key] : []);
                $body = ['model' => $name, 'messages' => $messages, 'max_tokens' => $maxTok, 'temperature' => $temp];
                $r = self::post($url, $h, $body, (int) $m['timeout_s']);
                $text = (string) ($r['choices'][0]['message']['content'] ?? '');
                return ['text' => $text, 'in' => (int) ($r['usage']['prompt_tokens'] ?? 0), 'out' => (int) ($r['usage']['completion_tokens'] ?? 0)];
            case 'ollama':
                $url = ($base ?: 'http://localhost:11434') . '/api/chat';
                $body = ['model' => $name, 'messages' => $messages, 'stream' => false, 'options' => ['temperature' => $temp, 'num_predict' => $maxTok]];
                $r = self::post($url, ['Content-Type: application/json'], $body, (int) $m['timeout_s']);
                return ['text' => (string) ($r['message']['content'] ?? ''), 'in' => (int) ($r['prompt_eval_count'] ?? 0), 'out' => (int) ($r['eval_count'] ?? 0)];
            case 'anthropic':
                $url = ($base ?: 'https://api.anthropic.com') . '/v1/messages';
                $sys = '';
                $msgs = [];
                foreach ($messages as $x) {
                    if ($x['role'] === 'system') {
                        $sys .= ($sys ? "\n" : '') . $x['content'];
                    } else {
                        $msgs[] = $x;
                    }
                }
                $h = ['Content-Type: application/json', 'anthropic-version: 2023-06-01', 'x-api-key: ' . $key];
                $body = ['model' => $name, 'max_tokens' => $maxTok, 'temperature' => min(1.0, $temp), 'messages' => $msgs] + ($sys !== '' ? ['system' => $sys] : []);
                $r = self::post($url, $h, $body, (int) $m['timeout_s']);
                $text = '';
                foreach ((array) ($r['content'] ?? []) as $c) {
                    if (($c['type'] ?? '') === 'text') {
                        $text .= (string) $c['text'];
                    }
                }
                return ['text' => $text, 'in' => (int) ($r['usage']['input_tokens'] ?? 0), 'out' => (int) ($r['usage']['output_tokens'] ?? 0)];
            case 'gemini':
                $base = $base ?: 'https://generativelanguage.googleapis.com';
                $name = preg_replace('#^models/#', '', trim($name));
                if (!preg_match('/^[A-Za-z0-9._-]{1,80}$/', $name)) {
                    throw new AiException('ai.err.model_name');
                }
                $url = $base . '/v1beta/models/' . $name . ':generateContent';
                $sys = '';
                $contents = [];
                foreach ($messages as $x) {
                    if ($x['role'] === 'system') {
                        $sys .= ($sys ? "\n" : '') . $x['content'];
                    } else {
                        $contents[] = ['role' => $x['role'] === 'assistant' ? 'model' : 'user', 'parts' => [['text' => (string) $x['content']]]];
                    }
                }
                $h = ['Content-Type: application/json', 'x-goog-api-key: ' . $key];
                $body = ['contents' => $contents, 'generationConfig' => ['maxOutputTokens' => $maxTok, 'temperature' => min(2.0, $temp)]]
                    + ($sys !== '' ? ['systemInstruction' => ['parts' => [['text' => $sys]]]] : []);
                $r = self::post($url, $h, $body, (int) $m['timeout_s']);
                $text = '';
                foreach ((array) ($r['candidates'][0]['content']['parts'] ?? []) as $c) {
                    $text .= (string) ($c['text'] ?? '');
                }
                return ['text' => $text, 'in' => (int) ($r['usageMetadata']['promptTokenCount'] ?? 0), 'out' => (int) ($r['usageMetadata']['candidatesTokenCount'] ?? 0)];
        }
        throw new AiException('ai.err.provider');
    }

    /** Kiem tra URL do quan tri khai bao: chi http/https, chan dia chi metadata/link-local. */
    public static function checkUrl(string $url): void
    {
        $p = parse_url($url);
        if (!$p || !in_array(strtolower($p['scheme'] ?? ''), ['http', 'https'], true) || empty($p['host'])) {
            throw new AiException('ai.err.url');
        }
        $host = $p['host'];
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : (string) @gethostbyname($host);
        if (preg_match('/^(169\.254\.|0\.0\.0\.0|fe80:)/i', $ip)) {
            throw new AiException('ai.err.url');
        }
    }

    private static function post(string $url, array $headers, array $body, int $timeout): array
    {
        self::checkUrl($url);
        $json = json_encode($body, JSON_UNESCAPED_UNICODE);
        $timeout = max(5, min(600, $timeout));
        $verify = Ai::setting('ssl_verify', '1') === '1';
        if (function_exists('curl_init')) {
            $buf = '';
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => $json, CURLOPT_HTTPHEADER => array_values($headers), CURLOPT_TIMEOUT => $timeout, CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_SSL_VERIFYPEER => $verify, CURLOPT_SSL_VERIFYHOST => $verify ? 2 : 0, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_WRITEFUNCTION => function ($c, $d) use (&$buf) {
                    $buf .= $d;
                    return strlen($buf) > self::MAX_BODY ? 0 : strlen($d);
                }]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_error($ch);
            curl_close($ch);
            if ($code === 0) {
                throw new AiException('ai.err.connect: ' . mb_substr($err, 0, 150));
            }
        } else {
            $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => implode("\r\n", $headers), 'content' => $json, 'timeout' => $timeout, 'ignore_errors' => true, 'follow_location' => 0],
                'ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify]]);
            $buf = (string) @file_get_contents($url, false, $ctx, 0, self::MAX_BODY);
            $code = 0;
            foreach ((array) ($http_response_header ?? []) as $hd) {
                if (preg_match('#^HTTP/\S+ (\d{3})#', $hd, $mm)) {
                    $code = (int) $mm[1];
                }
            }
            if ($code === 0) {
                throw new AiException('ai.err.connect');
            }
        }
        $r = json_decode($buf, true);
        if ($code >= 400 || !is_array($r)) {
            $msg = is_array($r) ? (string) ($r['error']['message'] ?? $r['error'] ?? $r['message'] ?? '') : '';
            throw new AiException('HTTP ' . $code . ($msg !== '' ? ': ' . mb_substr(is_string($msg) ? $msg : json_encode($msg), 0, 200) : ''));
        }
        return $r;
    }
}
