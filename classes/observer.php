<?php
/**
 * Keeps the plugin's table from outliving the courses it describes.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class observer {

    public static function course_deleted(\core\event\course_deleted $event): void {
        options::delete_for_course((int)$event->courseid);
    }
}
