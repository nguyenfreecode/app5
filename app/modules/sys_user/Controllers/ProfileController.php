<?php
declare(strict_types=1);

namespace App\Modules\Sys_user\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Security\Totp;

/** Thong tin ca nhan, doi mat khau, doi ngon ngu, lich su dang nhap cua chinh minh. */
class ProfileController extends BaseController
{
    public function indexAction()
    {
        $user = di('auth')->user();
        $errors = [];
        if ($this->request->isPost()) {
            $data = [
                'full_name' => $this->post('full_name', ''), 'phone' => $this->post('phone') ?: null,
                'email' => $this->post('email') ?: null,
                'language_id' => (int) $this->request->getPost('language_id', 'int', 0) ?: null,
            ];
            if ($data['full_name'] === '') {
                $errors['full_name'] = t('msg.required');
            }
            if ($data['email'] && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = t('msg.invalid_email');
            } elseif ($data['email'] && Repo::val('SELECT id FROM sys_user_users WHERE email = ? AND id <> ?', [$data['email'], $user['id']])) {
                $errors['email'] = t('msg.duplicate');
            }
            if (!isset($errors['email']) && (string) $data['email'] !== (string) $user['email']
                && !password_verify((string) $this->request->getPost('current'), $user['password_hash'])) {
                $errors['current'] = t('msg.current_password_wrong');
            }
            if ($data['language_id'] && !isset(di('lang')->languages()[$data['language_id']])) {
                $errors['language_id'] = t('msg.invalid_value');
            }
            if (!$errors) {
                Logger::operation('update', 'update own profile');
                Repo::update('sys_user_users', $user['id'], $data);
                if ($data['language_id']) {
                    di('session')->set('lang', di('lang')->languages()[$data['language_id']]['code']);
                }
                $this->flash('success', t('msg.saved'));
                return $this->redirect('sys_user/profile');
            }
            $user = $data + $user;
        }
        $nodes = Repo::all('SELECT n.code, n.name, n.node_type FROM sys_user_nodes un JOIN sys_org_nodes n ON n.id = un.node_id WHERE un.user_id = ? ORDER BY n.path', [$user['id']]);
        $roles = Repo::all('SELECT r.name, n.name AS node_name FROM sys_acl_user_roles ur JOIN sys_acl_roles r ON r.id = ur.role_id LEFT JOIN sys_org_nodes n ON n.id = ur.node_id WHERE ur.user_id = ? AND ur.deleted_at IS NULL', [$user['id']]);
        $this->render('sys_user/profile/index', ['title' => t('menu.profile'), 'u' => $user, 'errors' => $errors, 'nodes' => $nodes, 'roles' => $roles, 'langs' => di('lang')->languages()]);
    }

    public function passwordAction()
    {
        $user = di('auth')->user();
        if ($this->request->isPost()) {
            $cur = (string) $this->request->getPost('current');
            $p1 = (string) $this->request->getPost('password');
            $p2 = (string) $this->request->getPost('password2');
            $err = !password_verify($cur, $user['password_hash']) ? t('msg.current_password_wrong')
                : ($p1 !== $p2 ? t('msg.password_mismatch') : Auth::passwordError($p1, (int) $user['id']));
            if (!$err && password_verify($p1, $user['password_hash'])) {
                $err = t('msg.password_same');
            }
            if ($err) {
                $this->flash('danger', $err);
                return $this->redirect('sys_user/profile/password');
            }
            \App\Core\Security\Sec::rememberPassword((int) $user['id']);
            Logger::operation('update', 'change own password');
            Repo::update('sys_user_users', $user['id'], ['password_hash' => Auth::hashPassword($p1), 'password_changed_at' => Repo::now(), 'must_change_password' => 0]);
            Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL AND session_token <> ?',
                [Repo::now(), $user['id'], $user['id'], (string) di('session')->get('auth_token')]);
            $this->flash('success', t('msg.password_changed'));
            return $this->redirect('');
        }
        $this->render('sys_user/profile/password', ['title' => t('menu.change_password')]);
    }

    // ---- Xac thuc hai lop (tuy chon cho tung nguoi dung) ----
    public function totpAction()
    {
        $user = di('auth')->user();
        $setup = di('session')->get('totp_setup');
        $setup = is_array($setup) && $setup['uid'] === (int) $user['id'] && $setup['exp'] >= time() ? $setup : null;
        $codes = di('session')->get('totp_codes');
        di('session')->remove('totp_codes'); // chi hien mot lan
        $this->response->setHeader('Cache-Control', 'no-store');
        $this->render('sys_user/profile/totp', [
            'title' => t('menu.totp'), 'on' => Totp::enabled($user), 'required' => Totp::required($user), 'left' => Totp::codesLeft((int) $user['id']), 'codes' => $codes,
            'secret' => $setup['secret'] ?? null,
            'uri' => $setup ? Totp::uri($setup['secret'], (string) $user['username'], (string) di('config')['app_name']) : null,
        ]);
    }

    /** Buoc 1: xac nhan mat khau, sinh khoa (chua luu CSDL cho toi khi nhap dung ma). */
    public function totpEnableAction()
    {
        $user = di('auth')->user();
        if ($this->request->isPost() && !Totp::enabled($user)) {
            if (!password_verify((string) $this->request->getPost('current'), $user['password_hash'])) {
                $this->flash('danger', t('msg.current_password_wrong'));
            } else {
                di('session')->set('totp_setup', ['uid' => (int) $user['id'], 'secret' => Totp::newSecret(), 'exp' => time() + 600]);
            }
        }
        return $this->redirect('sys_user/profile/totp');
    }

    public function totpConfirmAction()
    {
        $user = di('auth')->user();
        $setup = di('session')->get('totp_setup');
        if ($this->request->isPost() && !Totp::enabled($user) && is_array($setup) && $setup['uid'] === (int) $user['id'] && $setup['exp'] >= time()) {
            $step = Totp::match($setup['secret'], (string) preg_replace('/\s+/', '', (string) $this->request->getPost('code')));
            if ($step === null) {
                $this->flash('danger', t('msg.totp_invalid'));
            } else {
                Logger::operation('update', 'enable two-factor authentication');
                di('session')->set('totp_codes', Totp::enable((int) $user['id'], $setup['secret'], $step));
                di('session')->remove('totp_setup');
                // cac phien khac dang mo phai dang nhap lai (co ma xac thuc)
                Repo::exec('UPDATE sys_user_sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL AND session_token <> ?',
                    [Repo::now(), $user['id'], $user['id'], (string) di('session')->get('auth_token')]);
                $this->flash('success', t('totp.enabled_ok'));
            }
        }
        return $this->redirect('sys_user/profile/totp');
    }

    /** Thay doi khi dang bat: can ca mat khau lan ma xac thuc (phien bi muon khong tat duoc). */
    private function totpReauth(array $user): bool
    {
        if (!$this->request->isPost() || !Totp::enabled($user)) {
            return false;
        }
        if (!password_verify((string) $this->request->getPost('current'), $user['password_hash'])) {
            $this->flash('danger', t('msg.current_password_wrong'));
            return false;
        }
        if (!Totp::consume($user, (string) $this->request->getPost('code'))) {
            $this->flash('danger', t('msg.totp_invalid'));
            return false;
        }
        return true;
    }

    public function totpDisableAction()
    {
        $user = di('auth')->user();
        if (Totp::required($user)) {
            $this->flash('danger', t('msg.totp_required'));
        } elseif ($this->totpReauth($user)) {
            Logger::operation('update', 'disable two-factor authentication');
            Totp::disable((int) $user['id']);
            $this->flash('success', t('totp.disabled_ok'));
        }
        return $this->redirect('sys_user/profile/totp');
    }

    public function totpCodesAction()
    {
        $user = di('auth')->user();
        if ($this->totpReauth($user)) {
            Logger::operation('update', 'new two-factor recovery codes');
            di('session')->set('totp_codes', Totp::newRecoveryCodes((int) $user['id']));
        }
        return $this->redirect('sys_user/profile/totp');
    }

    public function historyAction()
    {
        $pg = Repo::page('*', 'sys_user_login_history', ['user_id = ?'], [di('auth')->id()], 'id DESC', $this->page());
        $this->render('sys_user/users/history', ['title' => t('menu.login_history'), 'pg' => $pg, 'back' => 'sys_user/profile']);
    }

    public function langAction($code = null)
    {
        di('lang')->switchTo((string) $code);
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $path = parse_url($ref, PHP_URL_PATH);
        if ($ref !== '' && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0] && $path) {
            $q = parse_url($ref, PHP_URL_QUERY);
            $this->view->disable();
            return $this->response->redirect($path . ($q ? '?' . $q : ''), true);
        }
        return $this->redirect('');
    }
}
