<?php

declare(strict_types=1);

/**
 * CLI entry point for CRM helpdesk SLA expiry (BR-CRM-05).
 *
 * Marks overdue helpdesk cases as SLA breached.
 * Intended to be run from cron, e.g.:
 *
 *   * * * * * php /var/www/html/modules/ksf_FA_CRM_Helpdesk/tools/sla_expiry.php >> /var/log/ksf_helpdesk_sla.log 2>&1
 *
 * PHP 7.3 compatible.
 *
 * @package ksf_FA_CRM_Helpdesk
 * @since   1.0.0
 */

$path_to_root = dirname(__DIR__, 3);
if (!is_file($path_to_root . '/config_db.php')) {
    fwrite(STDERR, "FA config_db.php not found at $path_to_root\n");
    exit(2);
}

require_once $path_to_root . '/config_db.php';

if (!isset($db_connections[0])) {
    fwrite(STDERR, "BOOT FAIL: no db_connections\n");
    exit(2);
}

$connInfo = $db_connections[0];
$db = new mysqli(
    $connInfo['host'],
    $connInfo['dbuser'],
    $connInfo['dbpassword'],
    $connInfo['dbname'],
    $connInfo['port'] ?? 3306
);
if ($db->connect_errno) {
    fwrite(STDERR, "CONNECT FAIL: " . $db->connect_error . "\n");
    exit(2);
}
$db->query("SET sql_mode = ''");

if (!defined('TB_PREF')) {
    define('TB_PREF', $connInfo['tbpref'] ?? '0_');
}

function db_query($sql, $err_msg = null)
{
    global $db;
    $result = $db->query($sql);
    if ($result === false && $err_msg !== null) {
        fwrite(STDERR, "DB ERROR: $err_msg [" . $db->error . "] [$sql]\n");
    }
    return $result;
}

function db_escape($value)
{
    global $db;
    if ($value === null) {
        return 'NULL';
    }
    return "'" . $db->real_escape_string((string) $value) . "'";
}

$now = date('Y-m-d H:i:s');

$sql = "UPDATE " . TB_PREF . "ksf_crm_helpdesk_cases
    SET sla_breached = 1
    WHERE sla_due_at IS NOT NULL
      AND sla_due_at <> ''
      AND sla_due_at < '" . db_escape($now) . "'
      AND sla_breached = 0
      AND status <> 'closed'";

$result = db_query($sql, 'Cannot mark SLA breached');
$breached = $result ? $db->affected_rows : 0;

fwrite(STDOUT, sprintf("%s sla_breached=%d\n", $now, (int) $breached));
exit(0);
