<?php
declare(strict_types=1);

namespace App\Modules\Sys_security\Controllers;

use App\Core\Auth;
use App\Core\CrudController;
use App\Core\Net;
use App\Core\Security\Sec;

/** Danh sach IP/CIDR cho phep hoac chan truy cap he thong. Co quy tac cho phep -> chi cac IP do duoc vao (loopback luon duoc). */
class IprulesController extends CrudController
{
    protected string $table = 'sys_security_ip_rules';
    protected string $permFunc = 'iprules';
    protected bool $globalWrite = true;
    protected string $titleKey = 'menu.sec_iprules';
    protected array $searchCols = ['t.cidr', 't.note'];
    protected string $orderBy = 't.rule_type, t.id';

    protected function fields(): array
    {
        return [
            ['name' => 'rule_type', 'label' => 'sec.rule_type', 'type' => 'select', 'required' => true, 'default' => 'deny', 'options' => ['deny' => t('sec.rt.deny'), 'allow' => t('sec.rt.allow')], 'help' => 'sec.rule_hint'],
            ['name' => 'cidr', 'label' => 'sec.cidr', 'required' => true, 'help' => 'sec.cidr_hint'],
            ['name' => 'note', 'label' => 'field.note', 'nullable' => true],
            ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'checkbox'],
        ];
    }

    protected function showForm(?array $row, array $values, array $errors = []): void
    {
        if (!$row) {
            $values += ['enabled' => 1];
        }
        parent::showForm($row, $values, $errors);
    }

    protected function columns(): array
    {
        return [
            ['type' => 'html', 'label' => 'sec.rule_type', 'fn' => fn(array $r) => '<span class="badge text-bg-' . ($r['rule_type'] === 'allow' ? 'success' : 'danger') . '">' . e(t('sec.rt.' . $r['rule_type'])) . '</span>'],
            ['name' => 'cidr', 'label' => 'sec.cidr'], ['name' => 'note', 'label' => 'field.note'], ['name' => 'enabled', 'label' => 'ai.s.enabled', 'type' => 'bool'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!Net::validCidr((string) $data['cidr'])) {
            return t('api.err.ip') . ': ' . $data['cidr'];
        }
        $data['cidr'] = trim((string) $data['cidr']);
        // khong cho tu chan chinh minh
        if ($data['rule_type'] === 'deny' && !empty($data['enabled']) && Net::inCidr(Auth::clientIp(), $data['cidr'])) {
            return t('sec.err.self_block');
        }
        return null;
    }

    protected function afterSave(int $id, bool $isNew, array $data): void
    {
        Sec::forgetIp();
        // quy tac cho phep moi khong chua IP hien tai -> canh bao
        if ($data['rule_type'] === 'allow' && !Sec::ipAllowed(Auth::clientIp())) {
            $this->flash('warning', t('sec.warn_allow_self'));
        }
    }

    public function deleteAction()
    {
        $r = parent::deleteAction();
        Sec::forgetIp();
        return $r;
    }

    public function restoreAction()
    {
        $r = parent::restoreAction();
        Sec::forgetIp();
        return $r;
    }
}
