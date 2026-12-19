<?php
/**
 * Site defaults, a course's own settings, and how the summary picks its parts.
 *
 * @package local_inlinegrades
 * @covers  \local_inlinegrades\options
 * @covers  \local_inlinegrades\summary
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class options_test extends \advanced_testcase {

    public function test_clean_keeps_known_options_and_fills_the_rest(): void {
        $clean = options::clean(['showletter' => '1', 'enabled' => '1', 'placement' => 'sideways', 'evil' => 1],
            options::builtin());

        $this->assertSame(1, $clean['showletter']);
        $this->assertSame(1, $clean['enabled']);
        $this->assertSame(options::PLACEMENT_BELOW, $clean['placement']);
        $this->assertSame(1, $clean['quizmarks']);
        $this->assertArrayNotHasKey('evil', $clean);
    }

    public function test_courses_start_off_until_a_teacher_or_the_site_turns_them_on(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();

        $this->assertSame(0, options::builtin()['enabled']);
        $this->assertFalse(options::for_course($course->id)->on('enabled'));

        options::save_for_course($course->id, (object)['enabled' => 1]);
        $this->assertTrue(options::for_course($course->id)->on('enabled'));
    }

    public function test_a_course_starts_from_the_site_defaults_and_keeps_its_own(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        set_config('showletter', 1, 'local_inlinegrades');

        $this->assertTrue(options::for_course($course->id)->on('showletter'));

        options::save_for_course($course->id, (object)['showletter' => 0, 'placement' => 'inline']);
        set_config('quizrightanswer', 1, 'local_inlinegrades');

        $options = options::for_course($course->id);
        $this->assertFalse($options->on('showletter'));
        $this->assertSame(options::PLACEMENT_INLINE, $options->placement());
        // A saved course keeps the value it was saved with, not a later site default.
        $this->assertFalse($options->on('quizrightanswer'));
    }

    public function test_the_first_shown_part_becomes_the_pill(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $parts = ['points' => '8.50 / 10.00', 'percentage' => '85.00 %', 'letter' => 'B'];

        options::save_for_course($course->id, ['showpoints' => 1, 'showpercentage' => 1, 'showletter' => 1]);
        $this->assertSame(['8.50 / 10.00', ['85.00 %', 'B']], summary::grade_parts($parts, options::for_course($course->id)));

        options::save_for_course($course->id, ['showpoints' => 0, 'showpercentage' => 1, 'showletter' => 0]);
        $this->assertSame(['85.00 %', []], summary::grade_parts($parts, options::for_course($course->id)));

        options::save_for_course($course->id, ['showpoints' => 0, 'showpercentage' => 0, 'showletter' => 0]);
        $this->assertSame(['', []], summary::grade_parts($parts, options::for_course($course->id)));
    }
}
