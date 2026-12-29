<?php
// Tac vu he thong cho phep lap lich (sys_scheduler): ma => [lop, phuong thuc, nhan dich]. Phuong thuc nhan mang tham so, tra ve chuoi ket qua.
use App\Core\Scheduler\Handlers as H;

return [
    'cache.sweep'   => [H::class, 'cacheSweep', 'sch.h.cache_sweep'],
    'monitor.tick'  => [H::class, 'monitor', 'sch.h.monitor_tick'],
    'report.purge'  => [H::class, 'reportPurge', 'sch.h.report_purge'],
    'ai.purge'      => [H::class, 'aiPurge', 'sch.h.ai_purge'],
    'int.tick'      => [H::class, 'intTick', 'sch.h.int_tick'],
    'int.purge'     => [H::class, 'intPurge', 'sch.h.int_purge'],
    'api.purge'     => [H::class, 'apiPurge', 'sch.h.api_purge'],
    'sch.purge'     => [H::class, 'schPurge', 'sch.h.sch_purge'],
    'sec.scan'      => [H::class, 'secScan', 'sch.h.sec_scan'],
    'maint.tick'    => [H::class, 'maintTick', 'sch.h.maint_tick'],
    'maint.cleanup' => [H::class, 'maintCleanup', 'sch.h.maint_cleanup'],
    'noop'          => [H::class, 'noop', 'sch.h.noop'],
];
