<?php
declare(strict_types=1);

namespace App\Modules\Com_ai\Controllers;

use App\Core\Ai\Ai;
use App\Core\Ai\AiException;
use App\Core\Ai\Docs;
use App\Core\BaseController;
use App\Core\Files;
use App\Core\Logger;
use App\Core\Repo;

/** Xu ly tai lieu tu dong: nhan dien loai, trich xuat truong, ra soat/sua, xuat JSON/CSV. */
class DocsController extends BaseController
{
    protected string $permFunc = 'docs';
    protected array $actionPerm = ['process' => 'add', 'save' => 'edit', 'export' => 'view', 'show' => 'view'];

    private function uid(): int
    {
        return (int) di('auth')->id();
    }

    private function own(int $id, bool $withDeleted = false): ?array
    {
        $d = Repo::find('com_ai_docs', $id, $withDeleted);
        return $d && ((int) $d['user_id'] === $this->uid() || di('acl')->isSuper()) ? $d : null;
    }

    public function indexAction()
    {
        $uid = $this->uid();
        $trash = (bool) $this->request->getQuery('trash', 'int', 0);
        $where = [$trash ? 'd.deleted_at IS NOT NULL' : 'd.deleted_at IS NULL'];
        $b = [];
        if (!di('acl')->isSuper()) {
            $where[] = 'd.user_id = ?';
            $b[] = $uid;
        }
        $q = trim((string) $this->request->getQuery('q', 'string', ''));
        if ($q !== '') {
            $where[] = 'd.title LIKE ?';
            $b[] = '%' . Repo::likeEscape($q) . '%';
        }
        $pg = Repo::page('d.id, d.title, d.schema_code, d.confidence, d.engine, d.status, d.created_at, u.username, s.name AS schema_name', 'com_ai_docs d LEFT JOIN sys_user_users u ON u.id = d.user_id LEFT JOIN com_ai_schemas s ON s.code = d.schema_code', $where, $b, 'd.id DESC', $this->page());
        $this->render('com_ai/docs/index', ['title' => t('menu.ai_docs'), 'pg' => $pg, 'q' => $q, 'trash' => $trash, 'all' => di('acl')->isSuper(), 'canAdd' => can('com_ai.docs.add'), 'canDel' => can('com_ai.docs.delete')]);
    }

    public function createAction()
    {
        $uid = $this->uid();
        $files = [];
        try {
            [$vs, $vb] = Files::visibleSql($uid);
            $files = Repo::all("SELECT t.id, t.original_name, t.ext FROM com_file_files t WHERE t.deleted_at IS NULL AND ($vs) ORDER BY t.id DESC LIMIT 100", $vb);
            $files = array_values(array_filter($files, fn($f) => in_array(strtolower((string) $f['ext']), Docs::EXT, true)));
        } catch (\Throwable $e) {
        }
        $this->render('com_ai/docs/create', ['title' => t('ai.doc_new'), 'schemas' => Docs::schemas(), 'models' => Ai::modelsFor($uid), 'files' => $files, 'ext' => Docs::EXT]);
    }

    public function processAction()
    {
        $uid = $this->uid();
        if (!$this->request->isPost()) {
            return $this->redirect('com_ai/docs');
        }
        if (!Ai::enabled()) {
            $this->flash('danger', t('ai.err.disabled'));
            return $this->redirect('com_ai/docs/create');
        }
        $model = Ai::pickModel($uid, (int) $this->request->getPost('model', 'int', 0));
        if (!$model) {
            $this->flash('danger', t('ai.err.no_model'));
            return $this->redirect('com_ai/docs/create');
        }
        $schema = (string) $this->post('schema', '') ?: null;
        $jobs = [];   // [title, source, file_id, loader]
        $up = $_FILES['files'] ?? null;
        if ($up && is_array($up['name'])) {
            $max = min(Files::maxUploadBytes(), 10 * 1048576);
            foreach (array_slice($up['name'], 0, 10, true) as $i => $n) {
                if ($up['error'][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $jobs[] = [mb_substr((string) $n, 0, 200), 'upload', null, ($up['error'][$i] === UPLOAD_ERR_OK && is_uploaded_file($up['tmp_name'][$i]) && $up['size'][$i] <= $max) ? [$up['tmp_name'][$i], strtolower(pathinfo((string) $n, PATHINFO_EXTENSION))] : null];
            }
        }
        $fid = (int) $this->request->getPost('file_id', 'int', 0);
        if ($fid > 0) {
            $f = Repo::find('com_file_files', $fid);
            if ($f && Files::can($f, 'view', $uid)) {
                $jobs[] = [mb_substr((string) $f['original_name'], 0, 200), 'file', $fid, [Files::fullPath($f), strtolower((string) $f['ext'])]];
            }
        }
        $pasted = trim((string) $this->request->getPost('text', null, ''));
        if ($pasted !== '') {
            $jobs[] = [mb_substr(trim((string) $this->post('title', '')) ?: t('ai.doc_pasted'), 0, 200), 'text', null, mb_substr($pasted, 0, 200000)];
        }
        if (!$jobs) {
            $this->flash('danger', t('ai.err.nofile'));
            return $this->redirect('com_ai/docs/create');
        }
        @set_time_limit(300);
        $last = 0;
        $ok = 0;
        $bad = 0;
        foreach ($jobs as [$title, $src, $fileId, $load]) {
            $t0 = microtime(true);
            $row = ['user_id' => $uid, 'title' => $title, 'source' => $src, 'file_id' => $fileId, 'model_id' => $model['id'], 'engine' => 'builtin'];
            try {
                if ($load === null) {
                    throw new AiException('ai.err.upload');
                }
                $text = is_array($load) ? Docs::fromFile($load[0], $load[1]) : $load;
                if ($e = Ai::checkQuota($uid)) {
                    throw new AiException($e);
                }
                $r = Docs::process($uid, $model, $text, $schema);
                if ($model['provider'] === 'builtin') {
                    Ai::logBuiltin($uid, $model, 'extract', (int) round((microtime(true) - $t0) * 1000), $title, $text);
                }
                $row['engine'] = $r['engine'];
                $row += ['schema_code' => $r['schema'], 'confidence' => $r['confidence'], 'text_content' => $text, 'result' => json_encode(['fields' => $r['fields'], 'llm_error' => $r['llm_error']], JSON_UNESCAPED_UNICODE), 'status' => 'done'];
                $ok++;
            } catch (\Throwable $e) {
                $row += ['status' => 'error', 'error' => mb_substr(Ai::errText($e), 0, 300)];
                $bad++;
            }
            $last = Repo::insert('com_ai_docs', $row);
        }
        Logger::operation('create', 'com_ai_docs ' . count($jobs) . ' job(s)');
        $this->flash($bad ? ($ok ? 'warning' : 'danger') : 'success', t('ai.doc_done', ['ok' => $ok, 'bad' => $bad]));
        return $this->redirect(count($jobs) === 1 ? 'com_ai/docs/show/' . $last : 'com_ai/docs');
    }

    public function showAction($id = null)
    {
        $d = $this->own((int) $id, true);
        if (!$d) {
            return $this->redirect('com_ai/docs');
        }
        $res = $d['result'] ? (array) json_decode($d['result'], true) : [];
        $this->render('com_ai/docs/show', ['title' => $d['title'], 'd' => $d, 'fields' => $res['fields'] ?? [], 'llmErr' => $res['llm_error'] ?? null, 'schemas' => Docs::schemas(),
            'canEdit' => can('com_ai.docs.edit') && $d['deleted_at'] === null]);
    }

    public function saveAction()
    {
        $d = $this->request->isPost() ? $this->own((int) $this->request->getPost('id', 'int', 0)) : null;
        if (!$d || !can('com_ai.docs.edit')) {
            return $this->redirect('com_ai/docs');
        }
        $res = (array) json_decode((string) $d['result'], true);
        $fields = (array) ($res['fields'] ?? []);
        $newSchema = (string) $this->post('schema_code', (string) $d['schema_code']);
        $schemas = array_column(Docs::schemas(), null, 'code');
        if ($newSchema !== $d['schema_code'] && isset($schemas[$newSchema])) {
            // doi loai -> chay lai quy tac tren van ban da luu
            $fields = Docs::extractBuiltin((string) $d['text_content'], $schemas[$newSchema]['fields_arr']);
        } else {
            $in = (array) $this->request->getPost('v', null, []);
            foreach ($fields as $k => &$f) {
                if (array_key_exists($k, $in)) {
                    $v = trim((string) $in[$k]);
                    $f['value'] = $v === '' ? null : mb_substr($v, 0, 500);
                    $f['conf'] = 1.0;
                }
            }
            unset($f);
        }
        Logger::operation('update', 'com_ai_docs#' . $d['id']);
        Repo::update('com_ai_docs', (int) $d['id'], ['schema_code' => isset($schemas[$newSchema]) ? $newSchema : $d['schema_code'], 'result' => json_encode(['fields' => $fields], JSON_UNESCAPED_UNICODE), 'status' => 'reviewed']);
        $this->flash('success', t('msg.saved'));
        return $this->redirect('com_ai/docs/show/' . $d['id']);
    }

    public function exportAction($id = null)
    {
        $d = $this->own((int) $id);
        if (!$d) {
            return $this->redirect('com_ai/docs');
        }
        $fields = (array) (((array) json_decode((string) $d['result'], true))['fields'] ?? []);
        $name = 'doc_' . (int) $d['id'];
        if ($this->request->getQuery('fmt', 'string', 'json') === 'csv') {
            $h = fopen('php://temp', 'r+');
            fputcsv($h, ['key', 'label', 'value', 'confidence'], ',', '"', '');
            foreach ($fields as $k => $f) {
                $v = (string) ($f['value'] ?? '');
                fputcsv($h, [$k, $f['label'], preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v, $f['conf']], ',', '"', '');
            }
            rewind($h);
            return $this->download($name . '.csv', "\xEF\xBB\xBF" . stream_get_contents($h), 'text/csv');
        }
        $o = ['title' => $d['title'], 'schema' => $d['schema_code'], 'confidence' => (float) $d['confidence'], 'fields' => array_map(fn($f) => $f['value'] ?? null, $fields)];
        return $this->download($name . '.json', json_encode($o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 'application/json');
    }

    public function deleteAction()
    {
        $d = $this->request->isPost() ? $this->own((int) $this->request->getPost('id', 'int', 0)) : null;
        if ($d) {
            Logger::operation('delete', 'com_ai_docs#' . $d['id']);
            Repo::softDelete('com_ai_docs', (int) $d['id']);
            $this->flash('success', t('msg.deleted'));
        }
        return $this->redirect('com_ai/docs');
    }

    public function restoreAction()
    {
        $d = $this->request->isPost() ? $this->own((int) $this->request->getPost('id', 'int', 0), true) : null;
        if ($d && $d['deleted_at'] !== null) {
            Logger::operation('restore', 'com_ai_docs#' . $d['id']);
            Repo::restore('com_ai_docs', (int) $d['id']);
            $this->flash('success', t('msg.restored'));
        }
        return $this->redirect('com_ai/docs?trash=1');
    }
}
