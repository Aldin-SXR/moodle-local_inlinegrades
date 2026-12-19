<?php
/**
 * A course's settings for grades on its page.
 *
 * @package local_inlinegrades
 */

use local_inlinegrades\form\course_form;
use local_inlinegrades\options;

require_once(__DIR__ . '/../../config.php');

$courseid = required_param('id', PARAM_INT);
$course = get_course($courseid);
$context = context_course::instance($course->id);

require_login($course);
require_capability('local/inlinegrades:manage', $context);

$url = new moodle_url('/local/inlinegrades/course.php', ['id' => $course->id]);
$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('nav', 'local_inlinegrades'));
$PAGE->set_heading($course->fullname);

$courseurl = new moodle_url('/course/view.php', ['id' => $course->id]);
$form = new course_form($url, ['courseid' => $course->id]);
$form->set_data(['id' => $course->id] + options::for_course($course->id)->to_array());

if ($form->is_cancelled()) {
    redirect($courseurl);
}
if ($data = $form->get_data()) {
    options::save_for_course($course->id, $data);
    redirect($url, get_string('saved', 'local_inlinegrades'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('nav', 'local_inlinegrades'));
if (!options::site_active()) {
    echo $OUTPUT->notification(get_string('siteoff', 'local_inlinegrades'), 'warning');
}
echo html_writer::div(get_string('intro', 'local_inlinegrades'), 'mb-3');
$form->display();
echo $OUTPUT->footer();
