<?php
declare(strict_types=1);

namespace App\Modules\Com_ai\Controllers;

use App\Core\Ai\Ai;
use App\Core\Ai\AiException;
use App\Core\Ai\Client;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;
use App\Core\Secret;

/** Cau hinh & ket noi cac mo hinh AI (noi bo offline, OpenAI-tuong thich, Ollama, Anthropic). */
class ModelsController extends BaseController
{
    protected string $permFunc = 'models';
    protected bool $globalWrite = true;
    protected array $actionPerm = ['save' => 'view', 'test' => 'edit'];

    public function indexAction()
    {
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $rows = Repo::all('SELECT m.*, (SELECT COUNT(*) FROM com_ai_model_roles r WHERE r.model_id = m.id) AS nroles FROM com_ai_models m WHERE m.deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY m.is_default DESC, m.provider <> \'builtin\', m.name');
        $this->render('com_ai/models/index', ['title' => t('menu.ai_models'), 'rows' => $rows, 'trash' => $trash, 'canAdd' => can('com_ai.models.add'), 'canEdit' => can('com_ai.models.edit'), 'canDel' => can('com_ai.models.delete')]);
    }

    private function form(array $r)
    {
        $roles = Repo::all("SELECT id, name FROM sys_acl_roles WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");
        $sel = $r['id'] ? array_map('intval', array_column(Repo::all('SELECT role_id FROM com_ai_model_roles WHERE model_id = ?', [$r['id']]), 'role_id')) : [];
        $this->render('com_ai/models/form', ['title' => $r['id'] ? $r['name'] : t('ai.model_new'), 'r' => $r, 'roles' => $roles, 'selRoles' => $sel, 'hasKey' => !empty($r['api_key_enc'])]);
    }

    public function createAction()
    {
        return $this->form(['id' => 0, 'code' => '', 'name' => '', 'provider' => 'openai', 'endpoint' => '', 'model_name' => '', 'api_key_enc' => '', 'timeout_s' => 60, 'max_tokens' => 1024, 'temperature' => '0.20',
            'price_in' => '0', 'price_out' => '0', 'enabled' => 1, 'is_default' => 0, 'note' => '']);
    }

    public function editAction($id = null)
    {
        $r = Repo::find('com_ai_models', (int) $id);
        return $r ? $this->form($r) : $this->redirect('com_ai/models');
    }

    public function saveAction()
    {
        if (!$this->request->isPost()) {
            return $this->redirect('com_ai/models');
        }
        $id = (int) $this->request->getPost('id', 'int', 0);
        $old = $id ? Repo::find('com_ai_models', $id) : null;
        if (($id && !$old) || ($old ? !can('com_ai.models.edit') : !can('com_ai.models.add'))) {
            return $this->redirect('com_ai/models');
        }
        $back = $old ? 'com_ai/models/edit/' . $id : 'com_ai/models/create';
        $builtin = $old && $old['provider'] === 'builtin';
        $prov = $builtin ? 'builtin' : (string) $this->post('provider', 'openai');
        $code = strtoupper((string) $this->post('code', $old['code'] ?? ''));
        $name = mb_substr((string) $this->post('name', ''), 0, 100);
        if (!in_array($prov, ['openai', 'ollama', 'anthropic', 'gemini', 'builtin'], true) || !preg_match('/^[A-Z][A-Z0-9_.-]{1,39}$/', $code) || $name === '' || (!$old && $prov === 'builtin')) {
            $this->flash('danger', t('msg.invalid_value'));
            return $this->redirect($back);
        }
        if (Repo::val('SELECT COUNT(*) FROM com_ai_models WHERE code = ? AND id <> ?', [$code, $id])) {
            $this->flash('danger', t('ai.err.dup'));
            return $this->redirect($back);
        }
        $endpoint = trim((string) $this->post('endpoint', ''));
        $modelName = trim((string) $this->post('model_name', ''));
        if (!$builtin) {
            try {
                if ($endpoint !== '') {
                    Client::checkUrl($endpoint);
                }
            } catch (AiException $e) {
                $this->flash('danger', Ai::errText($e));
                return $this->redirect($back);
            }
            if ($modelName === '') {
                $this->flash('danger', t('ai.err.model_name'));
                return $this->redirect($back);
            }
        }
        $d = ['code' => $code, 'name' => $name, 'provider' => $prov, 'endpoint' => $endpoint ?: null, 'model_name' => $modelName ?: null,
            'timeout_s' => max(5, min(600, (int) $this->post('timeout_s', 60))), 'max_tokens' => max(16, min(100000, (int) $this->post('max_tokens', 1024))),
            'temperature' => max(0, min(2, (float) $this->post('temperature', 0.2))), 'price_in' => max(0, (float) $this->post('price_in', 0)), 'price_out' => max(0, (float) $this->post('price_out', 0)),
            'enabled' => $this->request->getPost('enabled') ? 1 : 0, 'is_default' => $this->request->getPost('is_default') ? 1 : 0, 'note' => mb_substr((string) $this->post('note', ''), 0, 300) ?: null];
        $key = (string) $this->request->getPost('api_key', null, '');
        if ($this->request->getPost('clear_key')) {
            $d['api_key_enc'] = null;
        } elseif ($key !== '') {
            $d['api_key_enc'] = Secret::encrypt($key);
        }
        if ($builtin) {
            $d['enabled'] = 1;
        }
        Repo::tx(function () use ($old, $d, &$id) {
            if ($d['is_default']) {
                Repo::exec('UPDATE com_ai_models SET is_default = 0');
            }
            if ($old) {
                Logger::operation('update', 'com_ai_models#' . $id);
                Repo::update('com_ai_models', $id, $d);
            } else {
                Logger::operation('create', 'com_ai_models ' . $d['code']);
                $id = Repo::insert('com_ai_models', $d);
            }
            Repo::exec('DELETE FROM com_ai_model_roles WHERE model_id = ?', [$id]);
            foreach (array_unique(array_map('intval', (array) $this->request->getPost('roles', null, []))) as $rid) {
                if ($rid > 0) {
                    Repo::exec('INSERT INTO com_ai_model_roles (model_id, role_id) VALUES (?, ?)', [$id, $rid]);
                }
            }
        });
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_ai/models');
    }

    public function testAction()
    {
        $m = $this->request->isPost() ? Repo::find('com_ai_models', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($m) {
            $uid = (int) di('auth')->id();
            $ok = true;
            $msg = 'OK';
            $t0 = microtime(true);
            if ($m['provider'] !== 'builtin') {
                try {
                    $r = Ai::call($uid, $m, 'test', [['role' => 'user', 'content' => 'Reply with the single word: pong']], ['max_tokens' => 20, 'temperature' => 0]);
                    $msg = mb_substr(trim($r['text']), 0, 80) . ' (' . $r['ms'] . ' ms)';
                } catch (\Throwable $e) {
                    $ok = false;
                    $msg = mb_substr(Ai::errText($e), 0, 280);
                }
            } else {
                $msg = 'builtin (' . (int) round((microtime(true) - $t0) * 1000) . ' ms)';
            }
            Repo::exec('UPDATE com_ai_models SET last_test_at = ?, last_test_ok = ?, last_test_msg = ? WHERE id = ?', [date('Y-m-d H:i:s'), $ok ? 1 : 0, $msg, $m['id']]);
            Logger::operation('update', 'com_ai_models#' . $m['id'] . ' test');
            $this->flash($ok ? 'success' : 'danger', t($ok ? 'ai.test_ok' : 'ai.test_fail') . ': ' . $msg);
        }
        return $this->redirect('com_ai/models');
    }

    public function deleteAction()
    {
        $m = $this->request->isPost() ? Repo::find('com_ai_models', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($m && $m['provider'] !== 'builtin') {
            Logger::operation('delete', 'com_ai_models#' . $m['id']);
            Repo::softDelete('com_ai_models', (int) $m['id']);
            $this->flash('success', t('msg.deleted'));
        } elseif ($m) {
            $this->flash('danger', t('ai.err.builtin'));
        }
        return $this->redirect('com_ai/models');
    }

    public function restoreAction()
    {
        $m = $this->request->isPost() ? Repo::find('com_ai_models', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($m && $m['deleted_at'] !== null) {
            Logger::operation('restore', 'com_ai_models#' . $m['id']);
            Repo::restore('com_ai_models', (int) $m['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com_ai/models?trash=1');
    }
}
