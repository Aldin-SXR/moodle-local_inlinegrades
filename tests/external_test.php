<?php
/**
 * The web services the course page calls.
 *
 * @package local_inlinegrades
 * @covers  \local_inlinegrades\external\get_summaries
 * @covers  \local_inlinegrades\external\get_details
 */

namespace local_inlinegrades;

use core_external\external_api;
use local_inlinegrades\external\get_details;
use local_inlinegrades\external\get_summaries;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/course_builder.php');

final class external_test extends \advanced_testcase {
    use course_builder;

    public function test_a_student_gets_their_summaries(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_inlinegrades');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $quiz = $this->quiz($course);
        $this->attempt($quiz, $student, ['frog', 'frog']);
        $this->setUser($student);

        $result = external_api::clean_returnvalue(get_summaries::execute_returns(), get_summaries::execute($course->id));

        $this->assertSame('student', $result['mode']);
        $this->assertCount(1, $result['items']);
        $this->assertSame((int)$quiz->cmid, $result['items'][0]['cmid']);
        $this->assertStringContainsString('10.00 / 10.00', $result['items'][0]['html']);
        $this->assertStringContainsString('data-action="local_inlinegrades-details"', $result['items'][0]['html']);
        $this->assertStringContainsString('aria-haspopup="dialog"', $result['items'][0]['html']);

        $details = external_api::clean_returnvalue(get_details::execute_returns(), get_details::execute($quiz->cmid));
        $this->assertStringContainsString('Name the amphibian', $details['html']);
    }

    public function test_nothing_for_someone_not_in_the_course(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_inlinegrades');
        $course = $this->getDataGenerator()->create_course();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        get_summaries::execute($course->id);
    }

    public function test_no_details_behind_a_grade_the_student_cannot_see(): void {
        $this->resetAfterTest();
        set_config('enabled', 1, 'local_inlinegrades');
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $student = $generator->create_and_enrol($course, 'student');
        $quiz = $this->quiz($course);
        $this->setUser($student);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('nodetails', 'local_inlinegrades'));
        get_details::execute($quiz->cmid);
    }
}
