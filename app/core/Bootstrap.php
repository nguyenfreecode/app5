<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Autoload\Loader;
use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Di\FactoryDefault;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Router;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Php as PhpEngine;
use Phalcon\Session\Adapter\Stream as SessionStream;
use Phalcon\Session\Manager as SessionManager;

/**
 * Khoi dong ung dung Modular Monolith: 5 module he thong sys_lang..sys_log.
 * Them module moi: tao app/modules/<ten>/Module.php + Controllers, dang ky trong $modules ben duoi
 * va trong app/config/modules.php.
 */
final class Bootstrap
{
    /** @var array<string,string> ten module => namespace goc */
    private array $modules = [
        'sys_lang' => 'App\\Modules\\Sys_lang',
        'sys_org' => 'App\\Modules\\Sys_org',
        'sys_user' => 'App\\Modules\\Sys_user',
        'sys_acl' => 'App\\Modules\\Sys_acl',
        'sys_log' => 'App\\Modules\\Sys_log',
        'sys_workflow' => 'App\\Modules\\Sys_workflow',
        'sys_approval' => 'App\\Modules\\Sys_approval',
        'com_notification' => 'App\\Modules\\Com_notification',
        'sys_sequence' => 'App\\Modules\\Sys_sequence',
        'com_file' => 'App\\Modules\\Com_file',
        'com_document' => 'App\\Modules\\Com_document',
        'com_template' => 'App\\Modules\\Com_template',
        'com_importexport' => 'App\\Modules\\Com_importexport',
        'sys_email' => 'App\\Modules\\Sys_email',
        'sys_backup' => 'App\\Modules\\Sys_backup',
        'sys_monitor' => 'App\\Modules\\Sys_monitor',
        'com_search' => 'App\\Modules\\Com_search',
        'sys_cache' => 'App\\Modules\\Sys_cache',
        'com_report' => 'App\\Modules\\Com_report',
        'com_ai' => 'App\\Modules\\Com_ai',
        'sys_integration' => 'App\\Modules\\Sys_integration',
        'sys_api' => 'App\\Modules\\Sys_api',
        'sys_scheduler' => 'App\\Modules\\Sys_scheduler',
        'com_customfield' => 'App\\Modules\\Com_customfield',
        'sys_security' => 'App\\Modules\\Sys_security',
        'sys_maintenance' => 'App\\Modules\\Sys_maintenance',
        'sys_config' => 'App\\Modules\\Sys_config',
        'sys_masterdata' => 'App\\Modules\\Sys_masterdata',
        'bsn001' => 'App\\Modules\\Bsn001',
    ];

    public function run(): void
    {
        $config = require APP_PATH . '/config/config.php';
        date_default_timezone_set($config['timezone']);

        $namespaces = ['App\\Core' => APP_PATH . '/core'];
        foreach ($this->modules as $name => $ns) {
            $namespaces[$ns] = APP_PATH . '/modules/' . $name;
        }
        $loader = new Loader();
        $loader->setNamespaces($namespaces)->register();
        require APP_PATH . '/core/helpers.php';

        $di = new FactoryDefault();
        $this->registerServices($di, $config);

        header('X-Frame-Options: SAMEORIGIN');
        header("Content-Security-Policy: frame-ancestors 'self'");
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        if (!empty($config['hsts']) && !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=' . (int) $config['hsts']);
        }

        $app = new Application($di);
        $modules = [];
        foreach ($this->modules as $name => $ns) {
            $modules[$name] = ['className' => $ns . '\\Module', 'path' => APP_PATH . '/modules/' . $name . '/Module.php'];
        }
        $app->registerModules($modules);

        try {
            if (is_file(BASE_PATH . '/storage/tmp/maintenance') && time() - filemtime(BASE_PATH . '/storage/tmp/maintenance') < 1800) {
                http_response_code(503);
                header('Retry-After: 120');
                echo '<!doctype html><meta charset="utf-8"><title>503</title><body style="font-family:sans-serif;text-align:center;margin-top:15vh"><h2>Maintenance / Bảo trì / 維護中</h2><p>Restoring data… please wait / Đang phục hồi dữ liệu… / 資料還原中…</p>';
                return;
            }
            $uri = (string) ($_GET['_url'] ?? '/');
            $response = $app->handle($uri);
            // Co email cho gui ngay: tra phan hoi truoc (Content-Length + dong ket noi) roi moi gui, khong lam cham nguoi dung
            $instant = \App\Core\Mail\Mail::$pending && \App\Core\Mail\Mail::setting('send_instant', '1') === '1';
            if ($instant && !$response->isSent() && is_string($response->getContent())) {
                $response->setHeader('Content-Length', (string) strlen((string) $response->getContent()));
                $response->setHeader('Connection', 'close');
            }
            $response->send();
            $this->recordPerf($app, $uri, $response);
            if ($instant) {
                ignore_user_abort(true);
                @set_time_limit(60);
                if (function_exists('fastcgi_finish_request')) {
                    fastcgi_finish_request();
                } else {
                    @ob_end_flush();
                    @flush();
                }
                try {
                    \App\Core\Mail\Mail::process(20);
                } catch (\Throwable $e) {
                }
            }
        } catch (\Throwable $e) {
            $this->fail($e, $config);
        }
    }

    /** Ghi thoi gian phan hoi/bo nho cua yeu cau (sys_monitor); loi o day khong bao gio anh huong nguoi dung. */
    private function recordPerf(Application $app, string $uri, $response): void
    {
        try {
            $module = preg_match('#^((sys|com|bsn)(\d{3}|_[a-z]+))(/|$)#', trim($uri, '/'), $mm) ? $mm[1] : 'other';
            $code = (int) ($response->getStatusCode() ?: 200);
            \App\Core\Monitor\Monitor::record($module, trim($uri, '/'), (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
                $code, (microtime(true) - (float) ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000, memory_get_peak_usage(true));
        } catch (\Throwable $e) {
        }
    }

    /** Chay ma tuy y trong moi truong CLI (cron, bao tri) voi day du dich vu DI. */
    public function runCli(callable $fn): void
    {
        $config = require APP_PATH . '/config/config.php';
        date_default_timezone_set($config['timezone']);
        $namespaces = ['App\\Core' => APP_PATH . '/core'];
        foreach ($this->modules as $name => $ns) {
            $namespaces[$ns] = APP_PATH . '/modules/' . $name;
        }
        (new Loader())->setNamespaces($namespaces)->register();
        require APP_PATH . '/core/helpers.php';
        $di = new FactoryDefault();
        $this->registerServices($di, $config);
        $fn($di);
    }

    private function registerServices(FactoryDefault $di, array $config): void
    {
        $di->setShared('config', fn() => $config);
        $di->setShared('menu', fn() => require APP_PATH . '/config/modules.php');

        $di->setShared('db', function () use ($config) {
            $c = $config['db'];
            $db = new Mysql([
                'host' => $c['host'], 'port' => $c['port'], 'username' => $c['username'],
                'password' => $c['password'], 'dbname' => $c['dbname'], 'charset' => $c['charset'],
            ]);
            $db->execute("SET time_zone = '" . date('P') . "'");
            return $db;
        });

        $di->setShared('session', function () {
            if (PHP_SAPI === 'cli') {   // cron: khong co phien lam viec that
                $s = new SessionManager();
                $s->setAdapter(new SessionStream(['savePath' => BASE_PATH . '/storage/sessions']));
                return $s;
            }
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Lax');
            if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
                ini_set('session.cookie_secure', '1');
            }
            ini_set('session.gc_maxlifetime', (string) (12 * 3600));
            $s = new SessionManager();
            $s->setAdapter(new SessionStream(['savePath' => BASE_PATH . '/storage/sessions']));
            $s->setName('APP5SESSID');
            $s->start();
            return $s;
        });

        $baseUri = $config['base_uri'] ?? $this->detectBaseUri();   // tinh truoc: trong closure DI, $this tro toi container
        $di->setShared('url', function () use ($baseUri) {
            $url = new ShortUrl();
            $url->setBaseUri($baseUri);
            return $url;
        });

        $di->setShared('view', function () {
            $view = new View();
            $view->setViewsDir(APP_PATH . '/views/');
            $view->setMainView('layouts/main');
            $view->setLayoutsDir('_controller_layouts/');   // khong dung layout theo controller; chi dung main view (tranh render layout 2 lan)
            $view->registerEngines(['.phtml' => PhpEngine::class]);
            return $view;
        });

        $di->setShared('router', function () {
            $r = new Router(false);
            $r->removeExtraSlashes(true);
            $r->add('/', ['module' => 'sys_user', 'controller' => 'home', 'action' => 'index']);
            $r->add('/:module/:controller/:action/:params', ['module' => 1, 'controller' => 2, 'action' => 3, 'params' => 4]);
            $r->add('/:module/:controller/:action', ['module' => 1, 'controller' => 2, 'action' => 3]);
            $r->add('/:module/:controller', ['module' => 1, 'controller' => 2, 'action' => 'index']);
            // URL rut gon cua controller chinh (them sau nen duoc xet truoc); ten controller khac van di theo route chung
            foreach (ShortUrl::map() as $module => $main) {
                $others = implode('|', ShortUrl::controllers($module));
                $r->add("/$module", ['module' => $module, 'controller' => $main, 'action' => 'index']);
                $r->add("#^/$module/(?!(?:$others)(?:/|$))([a-z0-9_-]+)(/.*)?$#D", ['module' => $module, 'controller' => $main, 'action' => 1, 'params' => 2]);
            }
            return $r;
        });

        $di->setShared('auth', fn() => new Auth());
        $di->setShared('acl', fn() => new Acl());
        $di->setShared('lang', fn() => new Lang());
    }

    private function detectBaseUri(): string
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
        $dir = rtrim(dirname($script), '/');                 // vd /app5/public
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        if ($dir !== '' && str_starts_with($uri, $dir . '/')) {
            return $dir . '/';                               // truy cap thang /app5/public/...
        }
        $root = rtrim(dirname($dir), '/');                   // /app5 (qua .htaccess goc) hoac '' (vhost tro vao public)
        if ($root === '' || $root === '.') {
            return '/';
        }
        return str_starts_with($uri, $root . '/') || $uri === $root ? $root . '/' : ($dir === '' ? '/' : $dir . '/');
    }

    private function fail(\Throwable $e, array $config): void
    {
        $notFound = $e instanceof \Phalcon\Mvc\Dispatcher\Exception || $e instanceof \Phalcon\Mvc\Router\Exception;
        http_response_code($notFound ? 404 : 500);
        @file_put_contents(BASE_PATH . '/storage/logs/app.log',
            '[' . date('Y-m-d H:i:s') . '] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n", FILE_APPEND);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>' . ($notFound ? '404' : '500') . '</title>';
        echo '<body style="font-family:sans-serif;padding:3rem"><h1>' . ($notFound ? '404 Not Found' : '500 Server Error') . '</h1>';
        if (!empty($config['debug'])) {
            echo '<pre>' . htmlspecialchars($e->getMessage() . "\n\n" . $e->getTraceAsString()) . '</pre>';
        }
        echo '</body>';
    }
}
