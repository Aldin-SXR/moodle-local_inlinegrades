<?php
/**
 * Course navigation.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

/**
 * @param navigation_node $navigation
 * @param stdClass $course
 * @param context_course $context
 */
function local_inlinegrades_extend_navigation_course($navigation, $course, $context): void {
    if (!\local_inlinegrades\options::site_active() || !has_capability('local/inlinegrades:manage', $context)) {
        return;
    }

    $navigation->add(
        get_string('nav', 'local_inlinegrades'),
        new moodle_url('/local/inlinegrades/course.php', ['id' => $course->id]),
        navigation_node::TYPE_SETTING,
        null,
        'local_inlinegrades',
        new pix_icon('i/grades', '')
    );
}
