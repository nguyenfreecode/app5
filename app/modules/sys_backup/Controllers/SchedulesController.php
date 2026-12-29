<?php
declare(strict_types=1);

namespace App\Modules\Sys_backup\Controllers;

use App\Core\Backup\Backup;
use App\Core\CrudController;

/** Lich sao luu tu dong (can bin/cron.php chay moi phut). */
class SchedulesController extends CrudController
{
    use SuperOnly;

    protected string $table = 'sys_backup_schedules';
    protected string $permFunc = 'schedules';
    protected string $titleKey = 'menu.backup_schedules';
    protected array $searchCols = ['t.name'];
    protected string $orderBy = 't.id DESC';

    protected function fields(): array
    {
        return [
            ['name' => 'name', 'label' => 'field.name', 'required' => true],
            ['name' => 'backup_type', 'label' => 'bk.type', 'type' => 'select', 'required' => true, 'default' => 'full', 'options' => ['db' => t('bk.type.db'), 'files' => t('bk.type.files'), 'full' => t('bk.type.full')]],
            ['name' => 'frequency', 'label' => 'bk.frequency', 'type' => 'select', 'required' => true, 'default' => 'daily',
                'options' => ['interval' => t('bk.freq.interval'), 'daily' => t('bk.freq.daily'), 'weekly' => t('bk.freq.weekly'), 'monthly' => t('bk.freq.monthly')]],
            ['name' => 'interval_minutes', 'label' => 'bk.interval_minutes', 'type' => 'number', 'default' => 60, 'help' => 'help.bk_interval'],
            ['name' => 'run_time', 'label' => 'bk.run_time', 'default' => '02:00', 'help' => 'help.bk_run_time'],
            ['name' => 'weekday', 'label' => 'bk.weekday', 'type' => 'select', 'default' => '1', 'options' => array_combine(range(1, 7), array_map(fn($i) => t('bk.wd.' . $i), range(1, 7)))],
            ['name' => 'month_day', 'label' => 'bk.month_day', 'type' => 'number', 'default' => 1, 'help' => 'help.bk_month_day'],
            ['name' => 'keep_last', 'label' => 'bk.keep_last', 'type' => 'number', 'default' => 7, 'help' => 'help.bk_keep'],
            ['name' => 'verify_after', 'label' => 'bk.verify_after', 'type' => 'checkbox'],
            ['name' => 'enabled', 'label' => 'bk.enabled', 'type' => 'checkbox'],
        ];
    }

    protected function columns(): array
    {
        return [
            ['name' => 'name', 'label' => 'field.name'],
            ['type' => 'html', 'label' => 'bk.type', 'fn' => fn(array $r) => e(t('bk.type.' . $r['backup_type']))],
            ['type' => 'html', 'label' => 'bk.frequency', 'fn' => fn(array $r) => e(t('bk.freq.' . $r['frequency'])) . ($r['frequency'] === 'interval' ? ' (' . (int) $r['interval_minutes'] . ' min)' : ' ' . e($r['run_time']))],
            ['name' => 'keep_last', 'label' => 'bk.keep_last'],
            ['name' => 'enabled', 'label' => 'bk.enabled', 'type' => 'bool'],
            ['type' => 'html', 'label' => 'bk.next_run', 'fn' => fn(array $r) => $r['enabled'] && $r['next_run_at'] ? e(fmt_datetime($r['next_run_at'])) : '—'],
            ['type' => 'html', 'label' => 'bk.last_run', 'fn' => fn(array $r) => $r['last_run_at'] ? '<span class="badge text-bg-' . ($r['last_status'] === 'completed' ? 'success' : 'danger') . '" title="' . e((string) $r['last_message']) . '">' . e(fmt_datetime($r['last_run_at'])) . '</span>' : '—'],
        ];
    }

    protected function beforeSave(array &$data, ?array $old): ?string
    {
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $data['run_time'])) {
            return t('msg.invalid_value') . ' (HH:MM)';
        }
        $data['interval_minutes'] = max(5, min(10080, (int) $data['interval_minutes']));
        $data['month_day'] = max(1, min(31, (int) $data['month_day']));
        $data['weekday'] = max(1, min(7, (int) $data['weekday']));
        $data['keep_last'] = max(0, min(365, (int) $data['keep_last']));
        $data['next_run_at'] = Backup::nextRun($data);
        return null;
    }
}
