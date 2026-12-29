<?php
declare(strict_types=1);

namespace App\Modules\Sys_api\Controllers;

use App\Core\Api\ApiError;
use App\Core\Api\Gateway;
use App\Core\BaseController;

/** Cong API cong khai (JSON). Xac thuc bang API key / token, khong dung phien dang nhap. */
class GatewayController extends BaseController
{
    protected array $publicActions = ['index', 'data', 'token'];
    protected bool $csrfExempt = true;

    private function json(int $status, array $body, array $headers = [])
    {
        $this->view->disable();
        $this->response->setStatusCode($status);
        $this->response->setContentType('application/json', 'UTF-8');
        $this->response->setHeader('Cache-Control', 'no-store');
        $this->response->setHeader('X-Content-Type-Options', 'nosniff');
        foreach ($headers as $k => $v) {
            $this->response->setHeader($k, (string) $v);
        }
        $this->response->setContent(json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
        return $this->response;
    }

    private function fail(ApiError $e, float $t0, string $path)
    {
        $h = $e->retryAfter ? ['Retry-After' => $e->retryAfter] : [];
        if ($e->status === 401) {
            $h['WWW-Authenticate'] = 'Bearer';
        }
        Gateway::log(null, null, $path, $e->status, (int) round((microtime(true) - $t0) * 1000), 0, $e->errCode, $e->keyId);
        return $this->json($e->status, ['error' => ['code' => $e->errCode, 'status' => $e->status]], $h);
    }

    private function path(): string
    {
        return '/' . trim((string) ($_GET['_url'] ?? ''), '/');
    }

    private function run(callable $fn)
    {
        $t0 = microtime(true);
        $path = $this->path();
        try {
            [$key, $via] = Gateway::authenticate();
            [$status, $body, $apiId] = $fn($key);
            $resp = $this->json($status, $body);
            Gateway::log($key, $apiId, $path, $status, (int) round((microtime(true) - $t0) * 1000), strlen((string) $resp->getContent()));
            return $resp;
        } catch (ApiError $e) {
            return $this->fail($e, $t0, $path);
        } catch (\Throwable $e) {
            error_log('[sys_api] ' . $e->getMessage());
            return $this->fail(new ApiError(500, 'server_error'), $t0, $path);
        }
    }

    /** GET /sys_api/gateway : danh sach API ma key duoc phep dung. */
    public function indexAction()
    {
        return $this->run(function (array $key) {
            $out = [];
            foreach (\App\Core\Repo::all("SELECT * FROM sys_api_apis WHERE deleted_at IS NULL AND status <> 'disabled' ORDER BY code, version") as $a) {
                if (Gateway::apiAllowed($key, $a)) {
                    $out[] = ['code' => $a['code'], 'version' => $a['version'], 'name' => $a['name'], 'status' => $a['status'], 'url' => 'sys_api/gateway/data/' . $a['version'] . '/' . $a['code']];
                }
            }
            return [200, ['data' => $out], null];
        });
    }

    /** POST /sys_api/gateway/token : doi API key lay access token ngan han. */
    public function tokenAction()
    {
        if (!$this->request->isPost()) {
            return $this->json(405, ['error' => ['code' => 'method_not_allowed', 'status' => 405]], ['Allow' => 'POST']);
        }
        return $this->run(function (array $key) {
            return [200, Gateway::issueToken($key), null];
        });
    }

    /** GET /sys_api/gateway/data/{version}/{code}?page=&size=&fields=&sort=&filter[field]=value */
    public function dataAction($version = '', $code = '')
    {
        if (!$this->request->isGet()) {
            return $this->json(405, ['error' => ['code' => 'method_not_allowed', 'status' => 405]], ['Allow' => 'GET']);
        }
        return $this->run(function (array $key) use ($version, $code) {
            $api = Gateway::api((string) $version, (string) $code);
            if (!$api || $api['status'] === 'disabled') {
                throw new ApiError(404, 'api_not_found', (int) $key['id']);
            }
            if (!Gateway::apiAllowed($key, $api)) {
                throw new ApiError(403, 'api_not_allowed', (int) $key['id']);
            }
            $r = Gateway::query($api, $_GET);
            $r['meta']['api'] = $api['code'] . '/' . $api['version'];
            if ($api['status'] === 'deprecated') {
                $r['meta']['deprecated'] = true;
            }
            return [200, $r, (int) $api['id']];
        });
    }
}
