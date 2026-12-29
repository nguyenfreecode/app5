<?php
declare(strict_types=1);

namespace App\Modules\Com_notification\Controllers;

use App\Core\CrudController;
use App\Core\Logger;
use App\Core\Notify;
use App\Core\Repo;

/** Quan ly & gui thong bao: gui cho nguoi dung / vai tro / don vi / toan he thong; xem lich su, ty le da doc; xoa mem (thu hoi khoi hop thu) va khoi phuc. */
class NotificationsController extends CrudController
{
    protected string $table = 'com_notification_notifications';
    protected string $permFunc = 'notifications';
    protected string $titleKey = 'menu.notifications';
    protected array $searchCols = ['t.title', 't.body', 't.source'];
    protected string $orderBy = 't.id DESC';
    protected array $actionPerm = ['detail' => 'view'];
    /** @var int[] */
    private array $targets = [];

    private function unscoped(): bool
    {
        return di('acl')->scope('com_notification.notifications.add') === null;
    }

    protected function scopeWhere(): array
    {
        // admin toan quyen thay tat ca (ke ca thong bao he thong); nguoi khac chi thay thong bao do minh gui
        return di('acl')->scope('com_notification.notifications.view') === null ? ['1=1', []] : ['t.created_by = ?', [(int) di('auth')->id()]];
    }

    protected function selectSql(): string
    {
        return 't.*, u.username AS sender, (SELECT COUNT(*) FROM com_notification_recipients r WHERE r.notification_id = t.id AND r.read_at IS NOT NULL) AS read_count';
    }

    protected function fromSql(): string
    {
        return '`com_notification_notifications` t LEFT JOIN sys_user_users u ON u.id = t.created_by';
    }

    protected function extraFilters(array &$where, array &$bind): void
    {
        $c = (string) $this->request->getQuery('category', 'string', '');
        if (in_array($c, Notify::CATEGORIES, true)) {
            $where[] = 't.category = ?';
            $bind[] = $c;
        }
    }

    protected function filtersHtml(): string
    {
        $cur = (string) $this->request->getQuery('category', 'string', '');
        $o = '<option value="">' . e(t('field.category')) . '</option>';
        foreach (Notify::CATEGORIES as $c) {
            $o .= '<option value="' . $c . '"' . ($cur === $c ? ' selected' : '') . '>' . e(t('nt.cat.' . $c)) . '</option>';
        }
        return '<div class="col-auto"><select name="category" class="form-select form-select-sm">' . $o . '</select></div>';
    }

    private function catOptions(): array
    {
        return array_combine(Notify::CATEGORIES, array_map(fn($c) => t('nt.cat.' . $c), Notify::CATEGORIES));
    }

    protected function fields(): array
    {
        $o = \App\Core\Approvers::options();
        $aud = ['user' => t('wf.assignee.user'), 'role' => t('wf.assignee.role'), 'node' => t('wf.assignee.node')];
        if ($this->unscoped()) {
            $aud['all'] = t('nt.aud.all');
        }
        return [
            ['name' => 'title', 'label' => 'field.title', 'required' => true],
            ['name' => 'body', 'label' => 'nt.body', 'type' => 'textarea', 'nullable' => true],
            ['name' => 'category', 'label' => 'field.category', 'type' => 'select', 'required' => true, 'options' => $this->catOptions(), 'default' => 'system'],
            ['name' => 'level', 'label' => 'nt.level', 'type' => 'select', 'required' => true, 'default' => 'info',
                'options' => array_combine(Notify::LEVELS, array_map(fn($l) => t('nt.lvl.' . $l), Notify::LEVELS))],
            ['name' => 'link', 'label' => 'nt.link', 'nullable' => true, 'help' => 'help.nt_link'],
            ['name' => 'audience_type', 'label' => 'nt.audience', 'type' => 'select', 'required' => true, 'options' => $aud, 'default' => 'user'],
            ['name' => 'audience_user', 'label' => 'wf.assignee.user', 'type' => 'select', 'options' => $o['user']],
            ['name' => 'audience_role', 'label' => 'wf.assignee.role', 'type' => 'select', 'options' => $o['role']],
            ['name' => 'audience_node', 'label' => 'wf.assignee.node', 'type' => 'select', 'options' => $o['node'], 'help' => 'help.nt_node'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['type' => 'html', 'label' => 'field.time', 'fn' => fn(array $r) => e(fmt_datetime($r['created_at']))],
            ['type' => 'html', 'label' => 'field.title', 'fn' => fn(array $r) => '<span class="badge text-bg-' . ['info' => 'info', 'success' => 'success', 'warning' => 'warning', 'danger' => 'danger'][$r['level']] . '">' . e(t('nt.cat.' . $r['category'])) . '</span> ' . e(Notify::text($r)[0])],
            ['type' => 'html', 'label' => 'nt.audience', 'fn' => fn(array $r) => $r['audience_type'] === 'system' ? '<span class="text-muted">' . e(t('nt.aud.system')) . '</span>'
                : ($r['audience_type'] === 'all' ? e(t('nt.aud.all')) : e(\App\Core\Approvers::label($r['audience_type'], (int) $r['audience_id'])))],
            ['type' => 'html', 'label' => 'nt.sender', 'fn' => fn(array $r) => e($r['sender'] ?? t('nt.aud.system'))],
            ['type' => 'html', 'label' => 'nt.read_rate', 'fn' => fn(array $r) => (int) $r['read_count'] . ' / ' . (int) $r['recipient_count']],
        ];
    }

    protected function rowActions(array $r): string
    {
        return '<a class="btn btn-sm btn-outline-info" href="' . e(url('com_notification/notifications/detail/' . $r['id'])) . '" title="' . e(t('common.view')) . '"><i class="bi bi-eye"></i></a> ';
    }

    protected function formVars(?array $row): array
    {
        $js = <<<'JS'
<script>
(function(){var t=document.getElementById('f_audience_type');if(!t)return;
function row(n){var e=document.getElementById('f_'+n);return e?e.closest('.row'):null}
function sync(){['user','role','node'].forEach(function(k){var r=row('audience_'+k);if(r)r.style.display=(t.value===k)?'':'none'})}
t.addEventListener('change',sync);sync();})();
</script>
JS;
        return ['extraFormHtml' => $js];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if ($old) {
            return t('msg.forbidden');
        }
        $acl = di('acl');
        $type = (string) $data['audience_type'];
        $id = $type === 'all' ? null : (int) ($data['audience_' . $type] ?? 0);
        if ($type !== 'all' && !$id) {
            return t('nt.err.need_audience');
        }
        if ($type === 'all' && !$this->unscoped()) {
            return t('msg.forbidden');
        }
        if (!$this->unscoped()) {
            $scope = $acl->scope('com_notification.notifications.add') ?? [];
            if ($type === 'role') {
                return t('msg.forbidden');   // vai tro trai nhieu don vi: chi quan tri toan quyen moi gui theo vai tro
            }
            if ($type === 'node' && !in_array($id, $scope, true)) {
                return t('msg.forbidden');
            }
        }
        $users = Notify::audienceUsers($type, $id);
        if (!$this->unscoped()) {
            $scope = di('acl')->scope('com_notification.notifications.add') ?? [];
            [$ph, $bind] = Repo::in($scope);
            $allowed = array_map('intval', array_column(Repo::all("SELECT DISTINCT user_id FROM sys_user_nodes WHERE node_id IN ($ph)", $bind), 'user_id'));
            $users = array_values(array_intersect($users, $allowed));
        }
        if (!$users) {
            return t('nt.err.no_recipient');
        }
        if (($data['link'] ?? '') !== '' && (preg_match('#^[a-z][a-z0-9+.\-]*:#i', (string) $data['link']) || str_starts_with((string) $data['link'], '//'))) {
            return t('nt.err.link');
        }
        $this->targets = $users;
        $data = ['title' => $data['title'], 'body' => $data['body'], 'category' => $data['category'], 'level' => $data['level'],
                 'link' => $data['link'] ?: null, 'audience_type' => $type, 'audience_id' => $id];
        return null;
    }

    protected function persist(array $data, int $id, ?array $old): void
    {
        Logger::operation('create', 'send notification: ' . $data['title']);
        $nid = Notify::toUsers($this->targets, $data + ['source' => 'com_notification', 'sender_id' => (int) di('auth')->id()]);
        $this->flash($nid ? 'success' : 'danger', $nid ? t('nt.sent', ['n' => (string) count($this->targets)]) : t('nt.err.no_recipient'));
    }

    public function detailAction($id = null)
    {
        $n = $this->findScoped($id);
        if (!$n) {
            return $this->notFound();
        }
        $rec = Repo::all('SELECT r.*, u.username, u.full_name FROM com_notification_recipients r JOIN sys_user_users u ON u.id = r.user_id WHERE r.notification_id = ? ORDER BY u.username', [$n['id']]);
        $this->render('com_notification/notifications/detail', ['title' => t('menu.notifications') . ' #' . $n['id'], 'n' => $n, 'rec' => $rec]);
    }
}
