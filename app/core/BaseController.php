<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Mvc\Controller;
use Phalcon\Mvc\Dispatcher;

/**
 * Controller co so: xac thuc, kiem tra CSRF, kiem tra quyen (Backend), flash message, render.
 * Controller con khai bao $permFunc (ma chuc nang) -> quyen = <module>.<permFunc>.<view|add|edit|delete|approve>.
 */
abstract class BaseController extends Controller
{
    /** Ma chuc nang dung de ghep ma quyen. Rong = chi can dang nhap. */
    protected string $permFunc = '';
    /** Cac action khong can dang nhap. */
    protected array $publicActions = [];
    /** Controller API (xac thuc bang key/token, khong dung phien) mien kiem tra CSRF. */
    protected bool $csrfExempt = false;
    /** Cau hinh dung chung toan he thong (khong theo don vi): thao tac ghi doi quyen pham vi toan he thong. */
    /** Action ghi du lieu ngoai danh sach chung ben duoi (vd 'run') chi nhan POST. */
    protected array $postOnly = [];

    protected bool $globalWrite = false;
    /** Action -> thao tac quyen. Controller con co the them/ghi de. */
    protected array $actionPerm = [];
    private array $defaultActionPerm = [
        'index' => 'view', 'view' => 'view', 'detail' => 'view', 'export' => 'view',
        'create' => 'add', 'edit' => 'edit', 'delete' => 'delete', 'restore' => 'delete', 'approve' => 'approve',
    ];

    public function beforeExecuteRoute(Dispatcher $d)
    {
        $action = $d->getActionName();
        if (!\App\Core\Security\Sec::ipAllowed(Auth::clientIp())) {
            http_response_code(403);
            exit('403 Forbidden (IP)');
        }
        if (!$this->isCanonicalAction($action)) {
            http_response_code(404);
            exit('404 Not Found');
        }
        if (!$this->csrfExempt && $d->getControllerName() !== 'auth' && ($mt = \App\Core\Maint\Maint::blocking()) && !di('acl')->isSuper() && di('auth')->check()) {
            http_response_code(503);
            header('Retry-After: 300');
            echo \App\Core\Maint\Maint::page($mt);
            exit;
        }
        $public = $action === 'forbidden' || in_array($action, $this->publicActions, true);

        // CSRF chi kiem tra POST: action ghi ma goi bang GET (bam mot duong link) phai bi tu choi
        if (!$public && !$this->request->isPost() && (in_array($action, $this->postOnly, true)
            || preg_match('/^(save|delete|restore|purge|process|upload|activate|deactivate|copy|cancel|lock|unlock|share|unshare|verify)(-|$)/', $action))) {
            $d->forward(['action' => 'forbidden']);
            return false;
        }

        if (!$public && !di('auth')->check()) {
            $reason = di('auth')->denyReason;
            $msg = match ($reason) {
                'expired' => 'msg.session_expired', 'revoked' => 'msg.session_revoked',
                'internet' => 'msg.internet_denied', 'locked' => 'msg.account_locked', default => null,
            };
            if ($msg) {
                $this->flash('warning', t($msg));
            }
            $next = $this->request->isGet() ? '?next=' . rawurlencode((string) ($_GET['_url'] ?? '')) : '';
            $this->response->redirect('sys_user/auth/login' . $next)->send();
            exit;
        }

        if ($this->request->isPost() && !$this->csrfExempt && !Csrf::valid()) {
            http_response_code(419);
            exit('CSRF token invalid. Please reload the page.');
        }

        if (!$public) {
            $user = di('auth')->user();
            if ($user && (int) $user['must_change_password'] && $d->getControllerName() !== 'profile' && $action !== 'logout') {
                $this->flash('warning', t('msg.must_change_password'));
                $this->response->redirect('sys_user/profile/password')->send();
                exit;
            }
            if ($user && $d->getControllerName() !== 'profile' && $action !== 'logout'
                && !\App\Core\Security\Totp::enabled($user) && \App\Core\Security\Totp::required($user)) {
                $this->flash('warning', t('msg.totp_required'));
                $this->response->redirect('sys_user/profile/totp')->send();
                exit;
            }
            if ($this->permFunc !== '') {
                $code = $this->permCode($action);
                $write = $this->request->isPost() || $this->permAction($action) !== 'view';
                if (!di('acl')->can($code) || ($this->globalWrite && $write && di('acl')->scope($code) !== null)) {
                    $d->forward(['action' => 'forbidden']);
                    return false;
                }
            }
        }
        $this->view->setVar('pageTitle', '');
        return true;
    }

    /**
     * PHP goi method khong phan biet hoa/thuong, con bang quyen thi co: chi nhan dung mot cach viet
     * (chu thuong, noi bang '-') khop dung ten method, neu khong "Delete" chi doi quyen 'edit'.
     */
    private function isCanonicalAction(string $action): bool
    {
        if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $action)) {
            return false;
        }
        $method = lcfirst(str_replace('-', '', ucwords($action, '-'))) . 'Action';
        return !method_exists($this, $method) || (new \ReflectionMethod($this, $method))->getName() === $method;
    }

    public function afterExecuteRoute(Dispatcher $d)
    {
        // Dam bao moi thao tac ghi (POST) deu co Operation Log
        if ($this->request->isPost() && !Logger::hasOperation() && di('auth')->check() && !in_array($d->getActionName(), $this->publicActions, true)) {
            Logger::operation('other', $d->getModuleName() . '/' . $d->getControllerName() . '/' . $d->getActionName());
        }
    }

    public function forbiddenAction()
    {
        $this->response->setStatusCode(403, 'Forbidden');
        $this->render('partials/403');
    }

    protected function permAction(string $action): string
    {
        if (isset($this->actionPerm[$action])) {
            return $this->actionPerm[$action];
        }
        $map = $this->defaultActionPerm;
        if ($action === 'save') {
            return $this->request->getPost('id') ? 'edit' : 'add';
        }
        return $map[$action] ?? 'edit';
    }

    protected function permCode(string $action): string
    {
        return $this->dispatcher->getModuleName() . '.' . $this->permFunc . '.' . $this->permAction($action);
    }

    protected function render(string $view, array $vars = []): void
    {
        $this->view->setVars($vars);
        $this->view->pick($view);
    }

    protected function redirect(string $path)
    {
        $this->view->disable();
        return $this->response->redirect($path);
    }

    protected function flash(string $type, string $message): void
    {
        $s = di('session');
        $list = (array) $s->get('flash', []);
        $list[] = ['type' => $type, 'msg' => $message];
        $s->set('flash', $list);
    }

    protected function page(): int
    {
        return max(1, (int) $this->request->getQuery('page', 'int', 1));
    }

    protected function post(string $name, $default = null)
    {
        $v = $this->request->getPost($name, null, $default);
        return is_string($v) ? trim($v) : $v;
    }

    /** Tra ve file tai xuong. */
    protected function download(string $filename, string $content, string $mime)
    {
        $this->view->disable();
        $this->response->setContentType($mime, 'UTF-8');
        $this->response->setHeader('Content-Disposition', 'attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
        $this->response->setContent($content);
        return $this->response;
    }
}
