<?php
declare(strict_types=1);

namespace App\Modules\Sys003\Controllers;

use App\Core\Auth;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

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
            } elseif ($data['email'] && Repo::val('SELECT id FROM sys003users WHERE email = ? AND id <> ?', [$data['email'], $user['id']])) {
                $errors['email'] = t('msg.duplicate');
            }
            if ($data['language_id'] && !isset(di('lang')->languages()[$data['language_id']])) {
                $errors['language_id'] = t('msg.invalid_value');
            }
            if (!$errors) {
                Logger::operation('update', 'update own profile');
                Repo::update('sys003users', $user['id'], $data);
                if ($data['language_id']) {
                    di('session')->set('lang', di('lang')->languages()[$data['language_id']]['code']);
                }
                $this->flash('success', t('msg.saved'));
                return $this->redirect('sys003/profile');
            }
            $user = $data + $user;
        }
        $nodes = Repo::all('SELECT n.code, n.name, n.node_type FROM sys003user_nodes un JOIN sys002nodes n ON n.id = un.node_id WHERE un.user_id = ? ORDER BY n.path', [$user['id']]);
        $roles = Repo::all('SELECT r.name, n.name AS node_name FROM sys004user_roles ur JOIN sys004roles r ON r.id = ur.role_id LEFT JOIN sys002nodes n ON n.id = ur.node_id WHERE ur.user_id = ? AND ur.deleted_at IS NULL', [$user['id']]);
        $this->render('sys003/profile/index', ['title' => t('menu.profile'), 'u' => $user, 'errors' => $errors, 'nodes' => $nodes, 'roles' => $roles, 'langs' => di('lang')->languages()]);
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
                return $this->redirect('sys003/profile/password');
            }
            \App\Core\Security\Sec::rememberPassword((int) $user['id']);
            Logger::operation('update', 'change own password');
            Repo::update('sys003users', $user['id'], ['password_hash' => Auth::hashPassword($p1), 'password_changed_at' => Repo::now(), 'must_change_password' => 0]);
            Repo::exec('UPDATE sys003sessions SET revoked_at = ?, revoked_by = ? WHERE user_id = ? AND revoked_at IS NULL AND session_token <> ?',
                [Repo::now(), $user['id'], $user['id'], (string) di('session')->get('auth_token')]);
            $this->flash('success', t('msg.password_changed'));
            return $this->redirect('');
        }
        $this->render('sys003/profile/password', ['title' => t('menu.change_password')]);
    }

    public function historyAction()
    {
        $pg = Repo::page('*', 'sys003login_history', ['user_id = ?'], [di('auth')->id()], 'id DESC', $this->page());
        $this->render('sys003/users/history', ['title' => t('menu.login_history'), 'pg' => $pg, 'back' => 'sys003/profile']);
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
