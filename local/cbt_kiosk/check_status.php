<?php
/**
 * CBT Kiosk - Check lock / remote unlock status for current student
 *
 * @package    local_cbt_kiosk
 * @copyright  2026 ExamAdmin CBT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');

header('Content-Type: application/json; charset=utf-8');

if (!isloggedin() || isguestuser()) {
    echo json_encode(['status' => 'error', 'message' => 'Not authenticated']);
    exit;
}

// Release PHP session lock immediately so concurrent polling does not block other Moodle requests.
\core\session\manager::write_close();

$quizid = optional_param('quizid', 0, PARAM_INT);
$sid    = optional_param('sid', '', PARAM_ALPHANUMEXT);
if ($quizid <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid quiz ID']);
    exit;
}

// Check single-device active session (Multi-Device / Anti-Joki)
$multiDeviceKicked = false;
$newIp = '';
$newDevice = '';
if (!empty($sid)) {
    try {
        $sessKey = 'sess_' . (int)$USER->id . '_' . (int)$quizid;
        $sessJson = $DB->get_field('config_plugins', 'value', [
            'plugin' => 'local_cbt_kiosk',
            'name'   => $sessKey
        ]);
        if ($sessJson) {
            $sessData = json_decode((string)$sessJson, true);
            if (is_array($sessData) && !empty($sessData['sid']) && (time() - (int)($sessData['ts'] ?? 0)) < 1800) {
                $curIp = getremoteaddr();
                $curUaHash = md5($_SERVER['HTTP_USER_AGENT'] ?? '');
                if ($sessData['sid'] !== $sid && (($sessData['ip'] ?? '') !== $curIp || ($sessData['ua'] ?? '') !== $curUaHash)) {
                    $multiDeviceKicked = true;
                    $newIp = (string)($sessData['ip'] ?? '');
                    $newDevice = (string)($sessData['dev'] ?? '');
                }
            }
        }
    } catch (\Throwable $e) {}
}

$dbman = $DB->get_manager();
$tablename = 'local_cbt_kiosk_logs';
if (!$dbman->table_exists($tablename)) {
    echo json_encode([
        'status'              => 'ok',
        'locked'              => false,
        'multi_device_kicked' => $multiDeviceKicked,
        'new_ip'              => $newIp,
        'new_device'          => $newDevice,
    ]);
    exit;
}

// Find the latest kiosk action for this student on this quiz
$lastLog = $DB->get_record_sql(
    "SELECT * FROM {local_cbt_kiosk_logs}
     WHERE userid = :uid AND quizid = :qid
     ORDER BY id DESC",
    ['uid' => (int)$USER->id, 'qid' => (int)$quizid],
    IGNORE_MULTIPLE
);

if (!$lastLog) {
    echo json_encode([
        'status'              => 'ok',
        'locked'              => false,
        'multi_device_kicked' => $multiDeviceKicked,
        'new_ip'              => $newIp,
        'new_device'          => $newDevice,
    ]);
    exit;
}

// If the latest logged action is 'unlocked' or 'remote_unlocked', student is unlocked!
if (in_array($lastLog->action, ['unlocked', 'remote_unlocked'], true)) {
    echo json_encode([
        'status'              => 'ok',
        'locked'              => false,
        'action'              => $lastLog->action,
        'message'             => 'Ujian telah dibuka kembali oleh Pengawas.',
        'multi_device_kicked' => $multiDeviceKicked,
        'new_ip'              => $newIp,
        'new_device'          => $newDevice,
    ]);
    exit;
}

// If latest action is 'locked', student is still locked
if ($lastLog->action === 'locked') {
    echo json_encode([
        'status'              => 'ok',
        'locked'              => true,
        'action'              => 'locked',
        'multi_device_kicked' => $multiDeviceKicked,
        'new_ip'              => $newIp,
        'new_device'          => $newDevice,
    ]);
    exit;
}

// Any other action (warning_1, warning_2, multi_device) means not locked unless kicked
echo json_encode([
    'status'              => 'ok',
    'locked'              => false,
    'action'              => $lastLog->action,
    'multi_device_kicked' => $multiDeviceKicked,
    'new_ip'              => $newIp,
    'new_device'          => $newDevice,
]);

