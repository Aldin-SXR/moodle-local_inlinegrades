<?php
/**
 * The summary line of each quiz and assignment on a course page, for the current user.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use local_inlinegrades\course_grades;
use local_inlinegrades\options;

defined('MOODLE_INTERNAL') || die();

class get_summaries extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'courseid' => new external_value(PARAM_INT, 'Course id'),
        ]);
    }

    public static function execute(int $courseid): array {
        global $OUTPUT, $USER;

        ['courseid' => $courseid] = self::validate_parameters(self::execute_parameters(), ['courseid' => $courseid]);
        $course = get_course($courseid);
        self::validate_context(\context_course::instance($course->id));

        $options = options::for_course($course->id);
        $mode = course_grades::mode($course, $options, $USER->id);
        if (!$mode) {
            return ['mode' => '', 'items' => []];
        }

        $items = [];
        foreach (course_grades::summaries($course, $options, $USER->id) as $summary) {
            $items[] = [
                'cmid' => $summary->cmid,
                'html' => $OUTPUT->render_from_template('local_inlinegrades/summary',
                    $summary->export($options->placement())),
            ];
        }
        return ['mode' => $mode, 'items' => $items];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'mode' => new external_value(PARAM_ALPHA, 'student, teacher, or empty when nothing is shown'),
            'items' => new external_multiple_structure(new external_single_structure([
                'cmid' => new external_value(PARAM_INT, 'Course module id'),
                'html' => new external_value(PARAM_RAW, 'HTML of the summary line'),
            ])),
        ]);
    }
}
