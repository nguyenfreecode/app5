<?php
/**
 * Tham so "cau noi" cua sys_config: gia tri van nam trong bang <module>settings cua module goc.
 * param_key => table, key (setting_key), perm (quyen cua module goc phai co them).
 * Danh sach co dinh trong ma nguon: giao dien khong tro duoc tham so vao bang/khoa tuy y.
 */
$map = [];
$add = function (string $table, string $perm, array $keys) use (&$map) {
    $mod = preg_replace('/_?settings$/', '', $table);
    foreach ($keys as $k) {
        $map[$mod . '.' . $k] = ['table' => $table, 'key' => $k, 'perm' => $perm];
    }
};
$add('sys_user_settings', 'sys_user.settings', ['session_lifetime_minutes', 'captcha_enabled', 'max_failed_attempts', 'lock_minutes', 'reset_token_minutes', 'password_min_length']);
$add('sys_security_settings', 'sys_security.policy', ['pw_upper', 'pw_lower', 'pw_symbol', 'pw_expire_days', 'pw_history', 'max_sessions', 'fail_burst', 'fail_window', 'mass_delete',
    'new_ip_alert', 'offhours_alert', 'offhours_start', 'offhours_end', 'alert_notify', 'event_days']);
$add('sys_email_settings', 'sys_email.settings', ['send_instant', 'notify_enabled']);
$add('sys_monitor_settings', 'sys_monitor.settings', ['enabled', 'perf_enabled', 'notify_resolved', 'sample_minutes', 'retention_days', 'slow_ms', 'refresh_sec', 'confirm_samples']);
$add('sys_cache_settings', 'sys_cache.settings', ['enabled', 'stats_enabled', 'default_ttl', 'max_mb', 'stats_days', 'log_days']);
$add('sys_integration_settings', 'sys_integration.settings', ['enabled', 'max_rows', 'history_days']);
$add('sys_api_settings', 'sys_api.settings', ['enabled', 'token_ttl', 'default_rate', 'default_quota', 'log_days']);
$add('sys_scheduler_settings', 'sys_scheduler.settings', ['enabled', 'history_days']);
$add('sys_maintenance_settings', 'sys_maintenance.settings', ['notice_hours', 'tmp_days', 'sessions_days', 'log_days', 'auto_cleanup', 'post_check']);
$add('com_search_settings', 'com_search.settings', ['page_size', 'max_results', 'snippet_len', 'log_days', 'log_enabled', 'suggest_enabled']);
$add('com_report_settings', 'com_report.settings', ['max_rows', 'export_max', 'history_days', 'record_history']);
$add('com_ai_settings', 'com_ai.settings', ['enabled', 'mask_pii', 'store_content', 'ssl_verify', 'context_rows', 'context_chars', 'doc_chars', 'history_days']);
return $map;
