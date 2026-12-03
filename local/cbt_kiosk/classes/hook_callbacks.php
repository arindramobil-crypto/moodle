<?php
/**
 * Hook listener class for local_cbt_kiosk (Moodle 4.4+ / 5.x).
 *
 * @package    local_cbt_kiosk
 * @copyright  2026 ExamAdmin CBT
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_cbt_kiosk;

defined('MOODLE_INTERNAL') || die();

class hook_callbacks {
    /**
     * Inject anti-cheat & minimum finish time lock HTML before footer.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $CFG;
        require_once($CFG->dirroot . '/local/cbt_kiosk/lib.php');
        if (function_exists('local_cbt_kiosk_before_footer')) {
            $html = local_cbt_kiosk_before_footer();
            if (!empty($html)) {
                $hook->add_html($html);
            }
        }
    }
}
