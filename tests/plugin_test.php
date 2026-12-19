<?php
/**
 * Smoke test: the plugin installs, and teachers get its settings page.
 *
 * @package local_inlinegrades
 * @covers  \local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class plugin_test extends \advanced_testcase {

    public function test_plugin_is_installed(): void {
        $info = \core_plugin_manager::instance()->get_plugin_info('local_inlinegrades');

        $this->assertNotNull($info);
        $this->assertMatchesRegularExpression('/^\d{10}$/', (string)$info->versiondisk);
        $this->assertSame('Grades on course page', get_string('pluginname', 'local_inlinegrades'));
    }

    public function test_privacy_says_nothing_about_people_is_stored(): void {
        $this->assertNotEmpty(get_string(\local_inlinegrades\privacy\provider::get_reason(), 'local_inlinegrades'));
    }

    public function test_teachers_get_the_settings_and_students_do_not(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $teacher = $generator->create_and_enrol($course, 'editingteacher');
        $student = $generator->create_and_enrol($course, 'student');
        $context = \context_course::instance($course->id);

        $this->assertTrue(has_capability('local/inlinegrades:manage', $context, $teacher));
        $this->assertFalse(has_capability('local/inlinegrades:manage', $context, $student));
    }

    public function test_settings_go_with_a_deleted_course(): void {
        global $DB;
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        options::save_for_course($course->id, ['enabled' => 0]);

        delete_course($course, false);

        $this->assertFalse($DB->record_exists('local_inlinegrades', ['courseid' => $course->id]));
    }
}
