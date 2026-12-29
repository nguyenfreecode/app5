<?php
declare(strict_types=1);

namespace App\Modules\Sys_user\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Captcha;
use App\Core\Logger;
use App\Core\Mailer;
use App\Core\Repo;
use App\Core\Security\Sec;
use App\Core\Security\Totp;

/** Dang nhap (CAPTCHA, gioi han theo IP va theo cap tai khoan+IP, khoa tam, chinh sach LAN/Internet), dang xuat, quen & dat lai mat khau qua email. */
class AuthController extends BaseController
{
    protected array $publicActions = ['login', 'forgot', 'reset', 'captcha', 'lang', 'totp'];

    public function initialize()
    {
        $this->view->setMainView('layouts/auth');
    }

    private function safeNext(?string $next): string
    {
        $next = ltrim((string) $next, '/');
        return preg_match('/^[A-Za-z0-9\/_\-]*$/', $next) && !str_starts_with($next, 'sys_user/auth') ? $next : '';
    }

    private function history(?array $user, string $login, bool $ok, string $reason): void
    {
        Repo::insert('sys_user_login_history', [
            'user_id' => $user['id'] ?? null, 'username' => mb_substr($login, 0, 190), 'ip' => Auth::clientIp(),
            'user_agent' => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'success' => $ok ? 1 : 0, 'reason' => $reason, 'created_at' => Repo::now(),
        ], false, false);
    }

    private const PENDING = 'totp_pending';

    /** Them mot lan sai cho tai khoan; qua nhieu (tu nhieu IP) thi khoa tam ca tai khoan. */
    private function registerFailure(array $user): void
    {
        $n = Sec::failCount($user) + 1; // lan nay chua ghi vao lich su
        $max = max((int) Sec::setting('account_fail_max'), (int) Auth::setting('max_failed_attempts', '5'), 1);
        if ($n >= $max) {
            Repo::exec('UPDATE sys_user_users SET failed_attempts = 0, locked_until = ? WHERE id = ?',
                [date('Y-m-d H:i:s', time() + max(1, (int) Auth::setting('lock_minutes', '15')) * 60), $user['id']]);
        } else {
            Repo::exec('UPDATE sys_user_users SET failed_attempts = ? WHERE id = ?', [$n, $user['id']]);
        }
    }

    /** Da qua moi buoc xac thuc: lap phien va ghi lich su. */
    private function completeLogin(array $user, string $login, string $next)
    {
        Repo::exec('UPDATE sys_user_users SET failed_attempts = 0, locked_until = NULL, last_login_at = ?, last_login_ip = ? WHERE id = ?',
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

    /** Buoc 2 cho tai khoan bat xac thuc hai lop: mat khau da dung, chua co phien dang nhap. */
    public function totpAction()
    {
        if (di('auth')->check()) {
            return $this->redirect('');
        }
        $session = di('session');
        $p = $session->get(self::PENDING);
        $user = is_array($p) && $p['exp'] >= time()
            ? Repo::one("SELECT * FROM sys_user_users WHERE id = ? AND deleted_at IS NULL AND status = 'active'", [$p['uid']]) : null;
        $abort = function (string $msgKey) use ($session) {
            $session->remove(self::PENDING);
            $this->flash('danger', t($msgKey));
            return $this->redirect('sys_user/auth/login');
        };
        if (!$user || !Totp::enabled($user) || !hash_equals($p['pw'], hash('sha256', $user['password_hash']))
            || (!(int) $user['allow_internet'] && !Auth::isLan(Auth::clientIp()))) {
            return $abort('msg.totp_expired');
        }
        if ($this->request->isPost()) {
            $ip = Auth::clientIp();
            $login = (string) $user['username'];
            if (!Sec::loginSlot($ip, $login)) {
                $this->history($user, $login, false, 'ip_blocked');
                return $abort('msg.account_temp_locked');
            }
            if (($user['locked_until'] && $user['locked_until'] > Repo::now())
                || Sec::failCount($user, $ip) >= max(1, (int) Auth::setting('max_failed_attempts', '5'))) {
                $this->history($user, $login, false, 'temp_locked');
                return $abort('msg.account_temp_locked');
            }
            if (!Totp::consume($user, (string) $this->request->getPost('code'))) {
                $this->registerFailure($user);
                $this->history($user, $login, false, 'totp_failed');
                Logger::operation('login_failed', 'totp_failed: ' . $login, $login, (int) $user['id']);
                $this->flash('danger', t('msg.totp_invalid'));
                return $this->redirect('sys_user/auth/totp');
            }
            $session->remove(self::PENDING);
            return $this->completeLogin($user, $login, $p['next']);
        }
        $this->render('sys_user/auth/totp', ['title' => t('menu.totp')]);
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
                return $this->redirect('sys_user/auth/login' . ($next ? '?next=' . rawurlencode($next) : ''));
            };
            $ip = Auth::clientIp();
            if (!Sec::loginSlot($ip, $login)) {
                return $fail('msg.account_temp_locked', null, 'ip_blocked');
            }
            if (Captcha::enabled() && !Captcha::check((string) $this->request->getPost('captcha'))) {
                return $fail('msg.captcha_invalid', null, 'captcha');
            }
            $user = $login === '' ? null : Repo::one('SELECT * FROM sys_user_users WHERE deleted_at IS NULL AND (username = ? OR email = ? OR employee_code = ?)', [$login, $login, $login]);
            $hash = $user['password_hash'] ?? '$2y$10$abcdefghijklmnopqrstuuI7pWf1mS7mF3dJ0m2m9s8x1m6y0h2Ke'; // chong do thoi gian
            $okPass = password_verify($pass, $hash);
            // Moi truong hop tu choi deu tra cung mot thong bao: khong cho biet mat khau dung hay sai
            // khi tai khoan dang khoa hoac bi han che (ly do that ghi trong lich su dang nhap).
            // Dang khoa tam thi khong xet mat khau va khong dem them (tranh keo dai khoa).
            // Sai max_failed_attempts lan tu mot IP chi chan IP do voi tai khoan do; khoa ca tai khoan
            // chi khi nhieu IP cung do (account_fail_max), de mot nguoi ngoai khong khoa duoc nguoi khac.
            if ($user && (($user['locked_until'] && $user['locked_until'] > Repo::now())
                || Sec::failCount($user, $ip) >= max(1, (int) Auth::setting('max_failed_attempts', '5')))) {
                return $fail('msg.login_failed', $user, 'temp_locked');
            }
            if (!$user || !$okPass) {
                if ($user) {
                    $this->registerFailure($user);
                }
                return $fail('msg.login_failed', $user, 'bad_credentials');
            }
            if ($user['status'] !== 'active') {
                return $fail('msg.login_failed', $user, 'locked');
            }
            if (!(int) $user['allow_internet'] && !Auth::isLan(Auth::clientIp())) {
                return $fail('msg.login_failed', $user, 'internet_denied');
            }
            if (Totp::enabled($user)) {
                di('session')->regenerateId();
                di('session')->set(self::PENDING, ['uid' => (int) $user['id'], 'exp' => time() + 300, 'next' => $next, 'pw' => hash('sha256', $user['password_hash'])]);
                return $this->redirect('sys_user/auth/totp');
            }
            return $this->completeLogin($user, $login, $next);
        }
        $this->render('sys_user/auth/login', ['title' => t('auth.login'), 'next' => $next, 'captcha' => Captcha::enabled()]);
    }

    public function logoutAction()
    {
        if ($this->request->isPost() && di('auth')->check()) {
            Logger::operation('logout', 'logout');
            di('auth')->logout();
        }
        return $this->redirect('sys_user/auth/login');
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
        return $this->redirect('sys_user/auth/login');
    }

    public function forgotAction()
    {
        if (di('auth')->check()) {
            return $this->redirect('');
        }
        if ($this->request->isPost()) {
            $id = trim((string) $this->request->getPost('email'));
            $user = $id === '' ? null : Repo::one("SELECT * FROM sys_user_users WHERE deleted_at IS NULL AND status = 'active' AND email IS NOT NULL AND (email = ? OR username = ? OR employee_code = ?)", [$id, $id, $id]);
            $ipBusy = (int) Repo::val('SELECT COUNT(*) FROM sys_user_password_resets WHERE ip = ? AND created_at > ?',
                [Auth::clientIp(), date('Y-m-d H:i:s', time() - 3600)]) >= max(1, (int) Sec::setting('ip_reset_max'));
            if ($user && !$ipBusy && Repo::val('SELECT COUNT(*) FROM sys_user_password_resets WHERE user_id = ? AND created_at > ?', [$user['id'], date('Y-m-d H:i:s', time() - 3600)]) < 3) {
                $raw = bin2hex(random_bytes(32));
                $mins = max(5, (int) Auth::setting('reset_token_minutes', '30'));
                Repo::exec('UPDATE sys_user_password_resets SET used_at = ? WHERE user_id = ? AND used_at IS NULL', [Repo::now(), $user['id']]);
                Repo::insert('sys_user_password_resets', [
                    'user_id' => $user['id'], 'token_hash' => hash('sha256', $raw), 'ip' => Auth::clientIp(),
                    'expires_at' => date('Y-m-d H:i:s', time() + $mins * 60), 'created_at' => Repo::now(),
                ], false, false);
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                // uu tien dia chi cau hinh san: header Host do nguoi gui yeu cau quyet dinh
                $base = rtrim((string) (di('config')['app_url'] ?? ''), '/') ?: $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
                $link = $base . url('sys_user/auth/reset/' . $raw);
                Mailer::send($user['email'], t('mail.reset_subject'), t('mail.reset_body', ['name' => $user['full_name'], 'link' => $link, 'minutes' => $mins]), true);
                Logger::operation('reset_password', 'request password reset', $user['username'], (int) $user['id']);
            }
            $this->flash('success', t('msg.reset_sent'));
            return $this->redirect('sys_user/auth/login');
        }
        $this->render('sys_user/auth/forgot', ['title' => t('auth.forgot')]);
    }

    public function resetAction($token = null)
    {
        $token = (string) $token;
        $row = preg_match('/^[a-f0-9]{64}$/', $token)
            ? Repo::one('SELECT * FROM sys_user_password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?', [hash('sha256', $token), Repo::now()]) : null;
        if (!$row) {
            $this->flash('danger', t('msg.reset_invalid'));
            return $this->redirect('sys_user/auth/forgot');
        }
        if ($this->request->isPost()) {
            $p1 = (string) $this->request->getPost('password');
            $p2 = (string) $this->request->getPost('password2');
            $err = $p1 !== $p2 ? t('msg.password_mismatch') : Auth::passwordError($p1, (int) $row['user_id']);
            if ($err) {
                $this->flash('danger', $err);
                return $this->redirect('sys_user/auth/reset/' . $token);
            }
            Sec::rememberPassword((int) $row['user_id']);
            Logger::operation('reset_password', 'password reset completed', null, (int) $row['user_id']);
            Repo::update('sys_user_users', $row['user_id'], [
                'password_hash' => Auth::hashPassword($p1), 'password_changed_at' => Repo::now(),
                'must_change_password' => 0, 'failed_attempts' => 0, 'locked_until' => null,
            ]);
            Repo::exec('UPDATE sys_user_password_resets SET used_at = ? WHERE id = ?', [Repo::now(), $row['id']]);
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ? WHERE user_id = ? AND revoked_at IS NULL', [Repo::now(), $row['user_id']]);
            $this->flash('success', t('msg.password_changed'));
            return $this->redirect('sys_user/auth/login');
        }
        $this->render('sys_user/auth/reset', ['title' => t('auth.reset'), 'token' => $token]);
    }
}
