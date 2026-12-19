<?php
/**
 * The details panel of one quiz or assignment, for the current user.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use local_inlinegrades\course_grades;
use local_inlinegrades\options;

defined('MOODLE_INTERNAL') || die();

class get_details extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'Course module id'),
        ]);
    }

    public static function execute(int $cmid): array {
        global $USER;

        ['cmid' => $cmid] = self::validate_parameters(self::execute_parameters(), ['cmid' => $cmid]);
        [$course, $cm] = get_course_and_cm_from_cmid($cmid);
        self::validate_context($cm->context);

        $html = course_grades::details($cm, options::for_course($course->id), $USER->id);
        if ($html === null) {
            throw new \moodle_exception('nodetails', 'local_inlinegrades');
        }
        return ['html' => $html];
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'html' => new external_value(PARAM_RAW, 'HTML of the details panel'),
        ]);
    }
}
