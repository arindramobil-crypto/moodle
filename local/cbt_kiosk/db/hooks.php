<?php
/**
 * Hook callbacks registration for local_cbt_kiosk (Moodle 4.4+ / 5.x compatible).
 *
 * @package    local_cbt_kiosk
 * @copyright  2026 ExamAdmin CBT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\after_config::class,
        'callback' => [\local_cbt_kiosk\hook_callbacks::class, 'after_config'],
        'priority' => 500,
    ],
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_cbt_kiosk\hook_callbacks::class, 'before_footer_html_generation'],
        'priority' => 500,
    ],
];
