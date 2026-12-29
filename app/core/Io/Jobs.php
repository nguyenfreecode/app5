<?php
declare(strict_types=1);

namespace App\Core\Io;

use App\Core\Files;
use App\Core\Repo;

/** Cong viec nhap/xuat (com_importexport_jobs): tao, xac thuc, chay, luu ket qua + lich su. */
final class Jobs
{
    /** Dieu kien SQL cac cong viec nguoi dung duoc xem (alias t): cua chinh minh; super admin xem tat ca. */
    public static function visibleSql(string $alias = 't'): array
    {
        return di('acl')->isSuper() ? ['1=1', []] : ["$alias.created_by = ?", [(int) di('auth')->id()]];
    }

    public static function load(int $id): ?array
    {
        $j = Repo::find('com_importexport_jobs', $id);
        if (!$j) {
            return null;
        }
        return di('acl')->isSuper() || (int) $j['created_by'] === (int) di('auth')->id() ? $j : null;
    }

    /** Doc + xac thuc (chay thu) tep nguon cua job. Cap nhat job va chi tiet dong. */
    public static function validate(int $jobId): void
    {
        $job = Repo::find('com_importexport_jobs', $jobId);
        $e = Io::entity((string) $job['entity']);
        $src = Repo::find('com_file_files', (int) $job['source_file_id']);
        try {
            if (!$e || !$src) {
                throw new \RuntimeException(t('msg.not_found'));
            }
            [$header, $rows] = Io::parse(Files::fullPath($src), (string) $job['format']);
            $hm = Io::mapHeader($e, $header, (string) $job['mode']);
            if ($hm['missing'] || $hm['dup']) {
                throw new \RuntimeException(($hm['missing'] ? t('io.err.missing_cols', ['cols' => implode(', ', $hm['missing'])]) : '')
                    . ($hm['dup'] ? ' ' . t('io.err.dup_cols', ['cols' => implode(', ', $hm['dup'])]) : ''));
            }
            $res = Io::process($e, $header, $rows, (string) $job['mode'], false);
            self::saveRows($jobId, $res['rows']);
            Repo::update('com_importexport_jobs', $jobId, [
                'status' => 'validated', 'total_rows' => $res['total'], 'valid_rows' => $res['ok'], 'error_rows' => $res['error'],
                'message' => $hm['unknown'] ? t('io.warn.unknown_cols', ['cols' => mb_substr(implode(', ', $hm['unknown']), 0, 300)]) : null,
            ], true, false);
        } catch (\RuntimeException $ex) {
            Repo::update('com_importexport_jobs', $jobId, ['status' => 'failed', 'message' => mb_substr($ex->getMessage(), 0, 500), 'finished_at' => Repo::now()], true, false);
        }
    }

    /** Nhap that. on_error=abort: co bat ky loi nao -> khong ghi gi; skip: bo qua dong loi, ghi dong hop le. Tat ca trong 1 giao dich. */
    public static function run(int $jobId): void
    {
        $job = Repo::find('com_importexport_jobs', $jobId);
        $e = Io::entity((string) $job['entity']);
        $src = Repo::find('com_file_files', (int) $job['source_file_id']);
        Repo::update('com_importexport_jobs', $jobId, ['status' => 'running', 'started_at' => Repo::now()], true, false);
        try {
            if (!$e || !$src) {
                throw new \RuntimeException(t('msg.not_found'));
            }
            [$header, $rows] = Io::parse(Files::fullPath($src), (string) $job['format']);
            if ($job['on_error'] === 'abort') {
                $dry = Io::process($e, $header, $rows, (string) $job['mode'], false);
                if ($dry['error'] > 0) {
                    self::saveRows($jobId, $dry['rows']);
                    Repo::update('com_importexport_jobs', $jobId, ['status' => 'failed', 'total_rows' => $dry['total'], 'valid_rows' => $dry['ok'], 'error_rows' => $dry['error'],
                        'message' => t('io.err.aborted', ['n' => (string) $dry['error']]), 'finished_at' => Repo::now()], true, false);
                    return;
                }
            }
            $res = Repo::tx(fn() => Io::process($e, $header, $rows, (string) $job['mode'], true));
            self::saveRows($jobId, $res['rows']);
            Repo::update('com_importexport_jobs', $jobId, [
                'status' => 'completed', 'total_rows' => $res['total'], 'valid_rows' => $res['ok'], 'error_rows' => $res['error'],
                'inserted_rows' => $res['inserted'], 'updated_rows' => $res['updated'], 'skipped_rows' => $res['skipped'],
                'message' => null, 'finished_at' => Repo::now(),
            ], true, false);
        } catch (\Throwable $ex) {
            @file_put_contents(BASE_PATH . '/storage/logs/app.log', '[' . date('Y-m-d H:i:s') . '] IMPORT job ' . $jobId . ': ' . $ex->getMessage() . "\n", FILE_APPEND);
            $msg = $ex instanceof \RuntimeException ? $ex->getMessage() : t('io.err.db');
            Repo::update('com_importexport_jobs', $jobId, ['status' => 'failed', 'message' => mb_substr($msg, 0, 500), 'finished_at' => Repo::now()], true, false);
        }
    }

    /** Xuat du lieu, luu tep ket qua (neu duoc) va ghi lich su. @return array{job:int,bytes:string,name:string,mime:string} */
    public static function export(IoEntity $e, string $format, array $cols, array $filters): array
    {
        $started = Repo::now();
        $out = Io::export($e, $format, $cols, $filters);
        $jobId = Repo::insert('com_importexport_jobs', [
            'kind' => 'export', 'entity' => $e->key(), 'format' => $format, 'status' => 'completed', 'total_rows' => $out['count'],
            'valid_rows' => $out['count'], 'options' => json_encode(['columns' => $cols, 'filters' => $filters], JSON_UNESCAPED_UNICODE),
            'started_at' => $started, 'finished_at' => Repo::now(),
        ], true, false);
        try {
            $fid = Files::storeContent($out['bytes'], $out['name'], ['visibility' => 'private', 'ref_type' => 'com_importexport_jobs', 'ref_id' => $jobId, '_system' => true]);
            Repo::update('com_importexport_jobs', $jobId, ['result_file_id' => $fid], true, false);
        } catch (\Throwable $ex) {
            Repo::update('com_importexport_jobs', $jobId, ['message' => t('io.warn.not_retained')], true, false);
        }
        return ['job' => $jobId] + $out;
    }

    private static function saveRows(int $jobId, array $rows): void
    {
        Repo::exec('DELETE FROM com_importexport_job_rows WHERE job_id = ?', [$jobId]);
        foreach (array_chunk($rows, 200) as $chunk) {
            $vals = implode(',', array_fill(0, count($chunk), '(?,?,?,?,?,?)'));
            $bind = [];
            foreach ($chunk as $r) {
                array_push($bind, $jobId, $r['row_no'], $r['status'], $r['action'], $r['message'], $r['data']);
            }
            Repo::exec("INSERT INTO com_importexport_job_rows (job_id, row_no, status, action, message, data) VALUES $vals", $bind);
        }
    }
}
