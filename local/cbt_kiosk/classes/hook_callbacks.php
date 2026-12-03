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
     * Enforce kiosk redirect and minimum finish time on after_config.
     *
     * @param \core\hook\after_config $hook
     */
    public static function after_config(\core\hook\after_config $hook): void {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        require_once($CFG->dirroot . '/local/cbt_kiosk/lib.php');
        if (function_exists('local_cbt_kiosk_after_config')) {
            local_cbt_kiosk_after_config();
        }
    }

    /**
     * Inject anti-cheat & minimum finish time lock HTML before footer.
     *
     * @param \core\hook\output\before_footer_html_generation $hook
     */
    public static function before_footer_html_generation(\core\hook\output\before_footer_html_generation $hook): void {
        global $CFG;
        if (during_initial_install() || !empty($CFG->upgraderunning)) {
            return;
        }
        require_once($CFG->dirroot . '/local/cbt_kiosk/lib.php');
        if (function_exists('local_cbt_kiosk_before_footer')) {
            $html = local_cbt_kiosk_before_footer();
            if (!empty($html)) {
                $hook->add_html($html);
            }
        }
    }
}
