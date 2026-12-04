<?php
/**
 * CBT Kiosk - Remote Force Finish endpoint for Proctor / CBT Admin
 *
 * Allows Exam-Admin Dashboard to cleanly finish & grade an in-progress
 * student quiz attempt using Moodle's native quiz grading engine.
 *
 * @package    local_cbt_kiosk
 * @copyright  2026 ExamAdmin CBT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('AJAX_SCRIPT', true);
require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');

header('Content-Type: application/json; charset=utf-8');

$attemptid = optional_param('attemptid', 0, PARAM_INT);
$sig       = optional_param('sig', '', PARAM_ALPHANUMEXT);

if ($attemptid <= 0 || empty($sig)) {
    echo json_encode(['success' => false, 'message' => 'Parameter tidak valid.']);
    exit;
}

$proctorPin = local_cbt_kiosk_get_proctor_pin();
$expectedSig = hash_hmac('sha256', (string)$attemptid, $proctorPin);

if (!hash_equals($expectedSig, strtolower($sig))) {
    echo json_encode(['success' => false, 'message' => 'Tanda tangan otorisasi tidak valid.']);
    exit;
}

try {
    if (function_exists('quiz_create_attempt_handling_errors')) {
        $attemptobj = quiz_create_attempt_handling_errors($attemptid);
    } else {
        $attemptobj = \mod_quiz\quiz_attempt::create($attemptid);
    }

    if ($attemptobj->is_finished()) {
        echo json_encode(['success' => true, 'message' => 'Attempt sudah berstatus selesai sebelumnya.']);
        exit;
    }

    $attemptobj->process_finish(time(), false);

    echo json_encode([
        'success' => true,
        'message' => 'Ujian siswa berhasil dipaksa selesai dan nilai otomatis dihitung oleh Moodle.'
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Gagal memproses selesai ujian: ' . $e->getMessage()
    ]);
}
