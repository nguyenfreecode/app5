<?php
declare(strict_types=1);

namespace App\Core\Scheduler;

/** Cac tac vu he thong co the lap lich (sys_scheduler); moi ham nhan mang tham so va tra ve chuoi ket qua. */
final class Handlers
{
    public static function cacheSweep(array $p = []): string
    {
        $r = \App\Core\Cache\Cache::sweep('scheduler');
        return 'swept ' . json_encode($r);
    }

    public static function monitor(array $p = []): string
    {
        return (string) \App\Core\Monitor\Monitor::tick();
    }

    public static function reportPurge(array $p = []): string
    {
        \App\Core\Report\Report::purgeHistory();
        return 'ok';
    }

    public static function aiPurge(array $p = []): string
    {
        \App\Core\Ai\Ai::purge();
        return 'ok';
    }

    public static function intTick(array $p = []): string
    {
        return \App\Core\Integration\Integ::tick();
    }

    public static function intPurge(array $p = []): string
    {
        \App\Core\Integration\Integ::purge();
        return 'ok';
    }

    public static function apiPurge(array $p = []): string
    {
        \App\Core\Api\Gateway::purge();
        return 'ok';
    }

    public static function schPurge(array $p = []): string
    {
        return Scheduler::purge($p);
    }

    public static function secScan(array $p = []): string
    {
        return \App\Core\Security\Sec::scan();
    }

    public static function maintTick(array $p = []): string
    {
        return \App\Core\Maint\Maint::tick();
    }

    public static function maintCleanup(array $p = []): string
    {
        return \App\Core\Maint\Maint::cleanup(true);
    }

    public static function noop(array $p = []): string
    {
        if (!empty($p['fail'])) {
            throw new \RuntimeException('Simulated failure (fail=1)');
        }
        return 'noop';
    }
}
