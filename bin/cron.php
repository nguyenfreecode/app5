<?php
// Chay moi phut (Windows Task Scheduler / cron): gui email trong hang doi + sao luu theo lich.
//   C:\xampp\php\php.exe C:\xampp\htdocs\app5\bin\cron.php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BASE_PATH', dirname(__DIR__));
define('APP_PATH', BASE_PATH . '/app');
require APP_PATH . '/core/Bootstrap.php';

(new App\Core\Bootstrap())->runCli(function () {
    $dir = BASE_PATH . '/storage/tmp';
    is_dir($dir) || @mkdir($dir, 0775, true);
    $fh = fopen($dir . '/cron.lock', 'c');
    if (!$fh || !flock($fh, LOCK_EX | LOCK_NB)) {
        echo "cron already running\n";
        return;
    }
    $r = \App\Core\Mail\Mail::process(50);
    echo date('c') . " mail: sent={$r['sent']} failed={$r['failed']} retry={$r['retry']}\n";
    echo date('c') . ' monitor: ' . \App\Core\Monitor\Monitor::tick() . "\n";
    $ix = \App\Core\Search\Search::sync();
    $ix && print(date('c') . ' search index: ' . implode(' ', $ix) . "\n");
    echo date('c') . ' cache: ' . \App\Core\Cache\Cache::tick() . "\n";
    if ((int) date('i') === 23) {
        \App\Core\Report\Report::purgeHistory();
        \App\Core\Ai\Ai::purge();
    }
    echo date('c') . ' scheduler: ' . \App\Core\Scheduler\Scheduler::tick() . "\n";
    foreach (\App\Core\Backup\Backup::runDue() as $l) {
        echo date('c') . " backup $l\n";
    }
});
