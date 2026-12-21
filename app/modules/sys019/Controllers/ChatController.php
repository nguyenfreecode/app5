<?php
declare(strict_types=1);

namespace App\Modules\Sys019\Controllers;

use App\Core\Ai\Ai;
use App\Core\Ai\Chat;
use App\Core\BaseController;
use App\Core\Logger;
use App\Core\Repo;

/** Chatbot hoi dap & tra cuu du lieu ERP (theo quyen nguoi dung). */
class ChatController extends BaseController
{
    protected string $permFunc = 'chat';
    protected array $actionPerm = ['send' => 'add'];

    private function uid(): int
    {
        return (int) di('auth')->id();
    }

    public function indexAction($id = null)
    {
        $uid = $this->uid();
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $convs = Repo::all('SELECT id, title, updated_at FROM sys019conversations WHERE user_id = ? AND deleted_at IS ' . ($trash ? 'NOT NULL' : 'NULL') . ' ORDER BY updated_at DESC LIMIT 50', [$uid]);
        $cur = null;
        $msgs = [];
        if ((int) $id > 0) {
            $cur = Repo::find('sys019conversations', (int) $id, true);
            if (!$cur || (int) $cur['user_id'] !== $uid) {
                return $this->redirect('sys019/chat');
            }
            $msgs = Repo::all('SELECT * FROM sys019messages WHERE conversation_id = ? ORDER BY id', [$cur['id']]);
        }
        $models = Ai::modelsFor($uid);
        $this->render('sys019/chat/index', ['title' => t('menu.ai_chat'), 'convs' => $convs, 'cur' => $cur, 'msgs' => $msgs, 'models' => $models, 'trash' => $trash, 'enabled' => Ai::enabled(),
            'selModel' => (int) ($cur['model_id'] ?? ($models[0]['id'] ?? 0)), 'canSend' => can('sys019.chat.add'), 'canDel' => can('sys019.chat.delete'), 'q' => $uid ? Ai::used($uid) : [], 'quota' => Ai::quota($uid)]);
    }

    public function sendAction()
    {
        $uid = $this->uid();
        if (!$this->request->isPost()) {
            return $this->redirect('sys019/chat');
        }
        $cid = (int) $this->request->getPost('conv', 'int', 0);
        $q = trim((string) $this->request->getPost('q', null, ''));
        $q = mb_substr($q, 0, 2000);
        $conv = $cid ? Repo::find('sys019conversations', $cid) : null;
        if ($cid && (!$conv || (int) $conv['user_id'] !== $uid)) {
            return $this->redirect('sys019/chat');
        }
        $back = 'sys019/chat' . ($conv ? '/index/' . $cid : '');
        if ($q === '') {
            return $this->redirect($back);
        }
        if (!Ai::enabled()) {
            $this->flash('danger', t('ai.err.disabled'));
            return $this->redirect($back);
        }
        $model = Ai::pickModel($uid, (int) $this->request->getPost('model', 'int', 0));
        if (!$model) {
            $this->flash('danger', t('ai.err.no_model'));
            return $this->redirect($back);
        }
        if ($e = Ai::checkQuota($uid)) {
            Ai::log($uid, $model, 'chat', 'blocked', 0, 0, 0, 0, null, $e);
            $this->flash('danger', t($e));
            return $this->redirect($back);
        }
        $history = $conv ? Repo::all('SELECT role, content FROM sys019messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 6', [$cid]) : [];
        $history = array_reverse($history);
        try {
            $a = Chat::answer($uid, $model, $q, $history);
        } catch (\Throwable $e) {
            error_log('[sys019] ' . $e->getMessage());
            $this->flash('danger', Ai::errText($e));
            return $this->redirect($back);
        }
        $now = date('Y-m-d H:i:s');
        Repo::tx(function () use (&$cid, $conv, $uid, $q, $model, $a, $now) {
            if (!$conv) {
                $cid = Repo::insert('sys019conversations', ['user_id' => $uid, 'title' => mb_substr(preg_replace('/\s+/', ' ', $q), 0, 80), 'model_id' => $model['id']]);
            } else {
                Repo::update('sys019conversations', $cid, ['model_id' => $model['id']]);
            }
            Repo::exec('INSERT INTO sys019messages (conversation_id, role, content, created_at) VALUES (?,?,?,?)', [$cid, 'user', $q, $now]);
            Repo::exec('INSERT INTO sys019messages (conversation_id, role, content, extra, created_at) VALUES (?,?,?,?,?)',
                [$cid, 'assistant', $a['text'], json_encode($a['extra'] + ['engine' => $a['engine'], 'model' => $model['name'], 'tokens' => $a['in'] + $a['out'], 'cost' => $a['cost']], JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s')]);
        });
        Logger::operation('create', 'sys019 chat#' . $cid);
        return $this->redirect('sys019/chat/index/' . $cid);
    }

    public function deleteAction()
    {
        $c = $this->request->isPost() ? Repo::find('sys019conversations', (int) $this->request->getPost('id', 'int', 0)) : null;
        if ($c && (int) $c['user_id'] === $this->uid()) {
            Logger::operation('delete', 'sys019conversations#' . $c['id']);
            Repo::softDelete('sys019conversations', (int) $c['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('sys019/chat');
    }

    public function restoreAction()
    {
        $c = $this->request->isPost() ? Repo::find('sys019conversations', (int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($c && $c['deleted_at'] !== null && (int) $c['user_id'] === $this->uid()) {
            Logger::operation('restore', 'sys019conversations#' . $c['id']);
            Repo::restore('sys019conversations', (int) $c['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('sys019/chat?trash=1');
    }
}
