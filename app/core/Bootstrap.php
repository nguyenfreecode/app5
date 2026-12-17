<?php
declare(strict_types=1);

namespace App\Core;

use Phalcon\Autoload\Loader;
use Phalcon\Db\Adapter\Pdo\Mysql;
use Phalcon\Di\FactoryDefault;
use Phalcon\Mvc\Application;
use Phalcon\Mvc\Router;
use Phalcon\Mvc\Url;
use Phalcon\Mvc\View;
use Phalcon\Mvc\View\Engine\Php as PhpEngine;
use Phalcon\Session\Adapter\Stream as SessionStream;
use Phalcon\Session\Manager as SessionManager;

/**
 * Khoi dong ung dung Modular Monolith: 5 module he thong sys001..sys005.
 * Them module moi: tao app/modules/<ten>/Module.php + Controllers, dang ky trong $modules ben duoi
 * va trong app/config/modules.php.
 */
final class Bootstrap
{
    /** @var array<string,string> ten module => namespace goc */
    private array $modules = [
        'sys001' => 'App\\Modules\\Sys001',
        'sys002' => 'App\\Modules\\Sys002',
        'sys003' => 'App\\Modules\\Sys003',
        'sys004' => 'App\\Modules\\Sys004',
        'sys005' => 'App\\Modules\\Sys005',
        'sys006' => 'App\\Modules\\Sys006',
        'sys007' => 'App\\Modules\\Sys007',
        'sys008' => 'App\\Modules\\Sys008',
        'sys009' => 'App\\Modules\\Sys009',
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

        $app = new Application($di);
        $modules = [];
        foreach ($this->modules as $name => $ns) {
            $modules[$name] = ['className' => $ns . '\\Module', 'path' => APP_PATH . '/modules/' . $name . '/Module.php'];
        }
        $app->registerModules($modules);

        try {
            $uri = (string) ($_GET['_url'] ?? '/');
            $response = $app->handle($uri);
            $response->send();
        } catch (\Throwable $e) {
            $this->fail($e, $config);
        }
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
            ini_set('session.cookie_httponly', '1');
            ini_set('session.use_strict_mode', '1');
            ini_set('session.cookie_samesite', 'Lax');
            ini_set('session.gc_maxlifetime', (string) (12 * 3600));
            $s = new SessionManager();
            $s->setAdapter(new SessionStream(['savePath' => BASE_PATH . '/storage/sessions']));
            $s->setName('APP5SESSID');
            $s->start();
            return $s;
        });

        $baseUri = $config['base_uri'] ?? $this->detectBaseUri();   // tinh truoc: trong closure DI, $this tro toi container
        $di->setShared('url', function () use ($baseUri) {
            $url = new Url();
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
            $r->add('/', ['module' => 'sys003', 'controller' => 'home', 'action' => 'index']);
            $r->add('/:module/:controller/:action/:params', ['module' => 1, 'controller' => 2, 'action' => 3, 'params' => 4]);
            $r->add('/:module/:controller/:action', ['module' => 1, 'controller' => 2, 'action' => 3]);
            $r->add('/:module/:controller', ['module' => 1, 'controller' => 2, 'action' => 'index']);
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
