<?php
/**
 * Starts the course page's grades script.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

use core\hook\output\before_footer_html_generation;

defined('MOODLE_INTERNAL') || die();

final class hook_callbacks {

    /**
     * On a course page (the whole course or one section), for a user who gets
     * grades there. The grades themselves load afterwards, so the page is not
     * held up working them out.
     */
    public static function before_footer_html_generation(before_footer_html_generation $hook): void {
        global $PAGE, $USER;

        if (!str_starts_with((string)$PAGE->pagetype, 'course-view-') || during_initial_install()) {
            return;
        }
        $course = $PAGE->course;
        if ((int)$course->id === SITEID) {
            return;
        }
        $options = options::for_course($course->id);
        if (!course_grades::mode($course, $options, (int)$USER->id)) {
            return;
        }

        $PAGE->requires->js_call_amd('local_inlinegrades/grades', 'init', [[
            'courseid' => (int)$course->id,
            'placement' => $options->placement(),
        ]]);
    }
}
