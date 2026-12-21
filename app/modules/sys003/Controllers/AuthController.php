<?php
declare(strict_types=1);

namespace App\Modules\Sys003\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Captcha;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Repo;

/** Dang nhap (CAPTCHA, khoa tam sau nhieu lan sai, chinh sach LAN/Internet), dang xuat, quen & dat lai mat khau qua email. */
class AuthController extends BaseController
{
    protected array $publicActions = ['login', 'forgot', 'reset', 'captcha', 'lang'];

    public function initialize()
    {
        $this->view->setMainView('layouts/auth');
    }

    private function safeNext(?string $next): string
    {
        $next = ltrim((string) $next, '/');
        return preg_match('/^[A-Za-z0-9\/_\-]*$/', $next) && !str_starts_with($next, 'sys003/auth') ? $next : '';
    }

    private function history(?array $user, string $login, bool $ok, string $reason): void
    {
        Repo::insert('sys003login_history', [
            'user_id' => $user['id'] ?? null, 'username' => mb_substr($login, 0, 190), 'ip' => Auth::clientIp(),
            'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'success' => $ok ? 1 : 0, 'reason' => $reason, 'created_at' => Repo::now(),
        ], false, false);
    }

    public function loginAction()
    {
        if (di('auth')->check()) {
            return $this->redirect('');
        }
        $next = $this->safeNext($this->request->getQuery('next') ?? $this->request->getPost('next'));
        if ($this->request->isPost()) {
            $login = trim((string) $this->request->getPost('username'));
            $pass = (string) $this->request->getPost('password');
            $fail = function (string $msgKey, ?array $user, string $reason) use ($login, $next) {
                $this->history($user, $login, false, $reason);
                Logger::operation('login_failed', $reason . ': ' . $login, $login, $user['id'] ?? null);
                $this->flash('danger', t($msgKey));
                return $this->redirect('sys003/auth/login' . ($next ? '?next=' . rawurlencode($next) : ''));
            };
            if (Captcha::enabled() && !Captcha::check((string) $this->request->getPost('captcha'))) {
                return $fail('msg.captcha_invalid', null, 'captcha');
            }
            $user = $login === '' ? null : Repo::one('SELECT * FROM sys003users WHERE deleted_at IS NULL AND (username = ? OR email = ? OR employee_code = ?)', [$login, $login, $login]);
            $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuI7pWf1mS7mF3dJ0m2m9s8x1m6y0h2Ke'; // chong do thoi gian
            $okPass = password_verify($pass, $hash);
            if (!$user || !$okPass) {
                if ($user) {
                    $n = (int) $user['failed_attempts'] + 1;
                    $max = max(1, (int) Auth::setting('max_failed_attempts', '5'));
                    if ($n >= $max) {
                        Repo::exec('UPDATE sys003users SET failed_attempts = 0, locked_until = ? WHERE id = ?',
                            [date('Y-m-d H:i:s', time() + max(1, (int) Auth::setting('lock_minutes', '15')) * 60), $user['id']]);
                    } else {
                        Repo::exec('UPDATE sys003users SET failed_attempts = ? WHERE id = ?', [$n, $user['id']]);
                    }
                }
                return $fail('msg.login_failed', $user, 'bad_credentials');
            }
            if ($user['status'] !== 'active') {
                return $fail('msg.account_locked', $user, 'locked');
            }
            if ($user['locked_until'] && $user['locked_until'] > Repo::now()) {
                return $fail('msg.account_temp_locked', $user, 'temp_locked');
            }
            if (!(int) $user['allow_internet'] && !Auth::isLan(Auth::clientIp())) {
                return $fail('msg.internet_denied', $user, 'internet_denied');
            }
            Repo::exec('UPDATE sys003users SET failed_attempts = 0, locked_until = NULL, last_login_at = ?, last_login_ip = ? WHERE id = ?',
                [Repo::now(), Auth::clientIp(), $user['id']]);
            di('auth')->login($user);
            if ($user['language_id']) {
                foreach (di('lang')->languages() as $l) {
                    if ((int) $l['id'] === (int) $user['language_id']) {
                        di('session')->set('lang', $l['code']);
                    }
                }
            }
            $this->history($user, $login, true, 'ok');
            Logger::operation('login', 'login', $user['username'], (int) $user['id']);
            return $this->redirect($next);
        }
        $this->render('sys003/auth/login', ['title' => t('auth.login'), 'next' => $next, 'captcha' => Captcha::enabled()]);
    }

    public function logoutAction()
    {
        if ($this->request->isPost() && di('auth')->check()) {
            Logger::operation('logout', 'logout');
            di('auth')->logout();
        }
        return $this->redirect('sys003/auth/login');
    }

    public function captchaAction()
    {
        $this->view->disable();
        if (Captcha::available()) {
            Captcha::render();
        }
        exit;
    }

    public function langAction($code = null)
    {
        di('lang')->switchTo((string) $code);
        return $this->redirect('sys003/auth/login');
    }

    public function forgotAction()
    {
        if ($this->request->isPost()) {
            $id = trim((string) $this->request->getPost('email'));
            $user = $id === '' ? null : Repo::one("SELECT * FROM sys003users WHERE deleted_at IS NULL AND status = 'active' AND email IS NOT NULL AND (email = ? OR username = ? OR employee_code = ?)", [$id, $id, $id]);
            if ($user && Repo::val('SELECT COUNT(*) FROM sys003password_resets WHERE user_id = ? AND created_at > ?', [$user['id'], date('Y-m-d H:i:s', time() - 3600)]) < 3) {
                $raw = bin2hex(random_bytes(32));
                $mins = max(5, (int) Auth::setting('reset_token_minutes', '30'));
                Repo::exec('UPDATE sys003password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [Repo::now(), $user['id']]);
                Repo::insert('sys003password_resets', [
                    'user_id' => $user['id'], 'token_hash' => hash('sha256', $raw), 'ip' => Auth::clientIp(),
                    'expires_at' => date('Y-m-d H:i:s', time() + $mins * 60), 'created_at' => Repo::now(),
                ], false, false);
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $link = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('sys003/auth/reset/' . $raw);
                Mailer::send($user['email'], t('mail.reset_subject'), t('mail.reset_body', ['name' => $user['full_name'], 'link' => $link, 'minutes' => $mins]));
                Logger::operation('reset_password', 'request password reset', $user['username'], (int) $user['id']);
            }
            $this->flash('success', t('msg.reset_sent'));
            return $this->redirect('sys003/auth/login');
        }
        $this->render('sys003/auth/forgot', ['title' => t('auth.forgot')]);
    }

    public function resetAction($token = null)
    {
        $token = (string) $token;
        $row = preg_match('/^[a-f0-9]{64}$/', $token)
            ? Repo::one('SELECT * FROM sys003password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), Repo::now()]) : null;
        if (!$row) {
            $this->flash('danger', t('msg.reset_invalid'));
            return $this->redirect('sys003/auth/forgot');
        }
        if ($this->request->isPost()) {
            $p1 = (string) $this->request->getPost('password');
            $p2 = (string) $this->request->getPost('password2');
            $err = $p1 !== $p2 ? t('msg.password_mismatch') : Auth::passwordError($p1, (int) $row['user_id']);
            if ($err) {
                $this->flash('danger', $err);
                return $this->redirect('sys003/auth/reset/' . $token);
            }
            \App\Core\Security\Sec::rememberPassword((int) $row['user_id']);
            Logger::operation('reset_password', 'password reset completed', null, (int) $row['user_id']);
            Repo::update('sys003users', $row['user_id'], [
                'password_hash' => Auth::hashPassword($p1), 'password_changed_at' => Repo::now(),
                'must_change_password' => 0, 'failed_attempts' => 0, 'locked_until' => null,
            ]);
            Repo::exec('UPDATE sys003password_resets SET used_at = ? WHERE id = ?', [Repo::now(), $row['id']]);
            Repo::exec('UPDATE sys003sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL', [Repo::now(), $row['user_id']]);
            $this->flash('success', t('msg.password_changed'));
            return $this->redirect('sys003/auth/login');
        }
        $this->render('sys003/auth/reset', ['title' => t('auth.reset'), 'token' => $token]);
    }
}
