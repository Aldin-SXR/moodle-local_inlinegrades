<?php
/**
 * What students and teachers see under each quiz and assignment, and in its details.
 *
 * @package local_inlinegrades
 * @covers  \local_inlinegrades\course_grades
 * @covers  \local_inlinegrades\quiz_grades
 * @covers  \local_inlinegrades\assign_grades
 * @covers  \local_inlinegrades\gradebook
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/fixtures/course_builder.php');

final class course_grades_test extends \advanced_testcase {
    use course_builder;

    private \stdClass $course;
    private \stdClass $teacher;
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        // Courses start off; these tests are about a course that has it on.
        set_config('enabled', 1, 'local_inlinegrades');
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->student = $generator->create_and_enrol($this->course, 'student');
    }

    public function test_who_gets_what(): void {
        $options = options::for_course($this->course->id);
        $course = get_course($this->course->id);

        $this->assertSame(course_grades::STUDENT, course_grades::mode($course, $options, $this->student->id));
        $this->assertSame(course_grades::TEACHER, course_grades::mode($course, $options, $this->teacher->id));
        $this->assertNull(course_grades::mode($course, $options, guest_user()->id));
        $this->assertNull(course_grades::mode($course, $options, 0));

        options::save_for_course($course->id, ['teachersummary' => 0]);
        $this->assertNull(course_grades::mode($course, options::for_course($course->id), $this->teacher->id));

        options::save_for_course($course->id, ['enabled' => 0]);
        $this->assertNull(course_grades::mode($course, options::for_course($course->id), $this->student->id));

        options::delete_for_course($course->id);
        set_config('active', 0, 'local_inlinegrades');
        $this->assertNull(course_grades::mode($course, options::for_course($course->id), $this->student->id));
    }

    public function test_no_grades_when_the_course_hides_its_gradebook(): void {
        global $DB;
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'frog']);
        $DB->set_field('course', 'showgrades', 0, ['id' => $this->course->id]);

        $this->assertSame([], $this->summaries_for($this->course, $this->student));
    }

    public function test_a_graded_quiz_shows_points_and_attempts_and_a_percentage_only_if_asked(): void {
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'cat']);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];

        $this->assertSame(summary::GRADED, $summary->tone);
        $this->assertSame('5.00 / 10.00', $summary->pill);
        $this->assertSame(['1 attempt'], $summary->meta);
        $this->assertTrue($summary->hasdetails);

        options::save_for_course($this->course->id, ['showpercentage' => 1]);
        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];
        $this->assertSame(['50.00 %', '1 attempt'], $summary->meta);
    }

    public function test_more_attempts_name_the_grading_method(): void {
        $quiz = $this->quiz($this->course, ['grademethod' => QUIZ_GRADEHIGHEST]);
        $this->attempt($quiz, $this->student, ['cat', 'cat']);
        $this->attempt($quiz, $this->student, ['frog', 'frog']);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];

        $this->assertSame('10.00 / 10.00', $summary->pill);
        $this->assertSame('highest grade of 2 attempts', end($summary->meta));
    }

    public function test_a_quiz_that_hides_marks_shows_no_grade(): void {
        // Marks are not shown at any time after the attempt.
        $quiz = $this->quiz($this->course, ['marksimmediately' => 0, 'marksopen' => 0, 'marksclosed' => 0]);
        $this->attempt($quiz, $this->student, ['frog', 'frog']);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];

        $this->assertSame(summary::PENDING, $summary->tone);
        $this->assertSame(get_string('finished', 'local_inlinegrades'), $summary->pill);
        $this->assertFalse($summary->hasdetails);
    }

    public function test_a_quiz_never_started_shows_nothing_and_one_in_progress_says_so(): void {
        $notyet = $this->quiz($this->course);
        $started = $this->quiz($this->course);
        $this->attempt($started, $this->student, ['frog', 'frog'], false);

        $summaries = $this->summaries_for($this->course, $this->student);

        $this->assertArrayNotHasKey($notyet->cmid, $summaries);
        $this->assertSame(get_string('inprogress', 'local_inlinegrades'), $summaries[$started->cmid]->pill);

        options::save_for_course($this->course->id, ['showstatus' => 0]);
        $this->assertSame([], $this->summaries_for($this->course, $this->student));
    }

    public function test_a_grade_hidden_in_the_gradebook_does_not_show(): void {
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'frog']);
        gradebook::item($this->course->id, 'quiz', $quiz->id)->set_hidden(1);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];

        $this->assertNotSame(summary::GRADED, $summary->tone);
        $this->assertStringNotContainsString('10.00', $summary->pill);
        // Nor can the details be fetched behind it.
        $cm = get_fast_modinfo($this->course, $this->student->id)->get_cm($quiz->cmid);
        $this->assertNull(course_grades::details($cm, options::for_course($this->course->id), $this->student->id));
    }

    public function test_a_hidden_quiz_is_left_out(): void {
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'frog']);
        set_coursemodule_visible($quiz->cmid, 0);

        $this->assertArrayNotHasKey($quiz->cmid, $this->summaries_for($this->course, $this->student));
    }

    public function test_quiz_details_show_each_question_as_the_quiz_allows(): void {
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['toad', 'cat']);
        $cm = get_fast_modinfo($this->course, $this->student->id)->get_cm($quiz->cmid);
        $this->setUser($this->student);

        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);

        $this->assertStringContainsString('Name the amphibian', $html);
        $this->assertStringContainsString('Partially correct', $html);
        $this->assertStringContainsString('Incorrect', $html);
        $this->assertStringContainsString('0.80 / 1.00', $html);
        $this->assertStringContainsString('0.80 / 2.00', $html);
        $this->assertStringContainsString('Review attempt', $html);

        // Marks switched off for the course: the column goes, the rest stays.
        options::save_for_course($this->course->id, ['quizmarks' => 0]);
        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->assertStringNotContainsString('0.80 / 1.00', $html);
        $this->assertStringContainsString('Partially correct', $html);
    }

    public function test_quiz_details_hide_right_answers_unless_asked(): void {
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['cat', 'cat']);
        $cm = get_fast_modinfo($this->course, $this->student->id)->get_cm($quiz->cmid);
        $this->setUser($this->student);

        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->assertStringNotContainsString('rightanswer', $html);

        options::save_for_course($this->course->id, ['quizrightanswer' => 1]);
        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->assertStringContainsString('rightanswer', $html);
    }

    public function test_a_graded_assignment_shows_its_grade_and_feedback(): void {
        $assignment = $this->assignment($this->course);
        $this->submit($assignment, $this->student);
        $this->grade($assignment, $this->teacher, $this->student, 18, 'Clean work, good tests.');

        $summary = $this->summaries_for($this->course, $this->student)[$assignment->cmid];
        $this->assertSame('18.00 / 20.00', $summary->pill);
        $this->assertStringStartsWith('graded ', $summary->meta[0]);
        $this->assertTrue($summary->hasdetails);

        $cm = get_fast_modinfo($this->course, $this->student->id)->get_cm($assignment->cmid);
        $this->setUser($this->student);
        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->assertStringContainsString('Clean work, good tests.', $html);

        options::save_for_course($this->course->id, ['assigncomments' => 0]);
        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->assertStringNotContainsString('Clean work', $html);
    }

    public function test_assignment_statuses_without_a_grade(): void {
        $submitted = $this->assignment($this->course);
        $missing = $this->assignment($this->course, ['duedate' => time() - DAYSECS]);
        $draft = $this->assignment($this->course, ['submissiondrafts' => 1]);
        $this->submit($submitted, $this->student);
        $this->submit($draft, $this->student);

        $summaries = $this->summaries_for($this->course, $this->student);

        $this->assertSame(get_string('submitted', 'local_inlinegrades'), $summaries[$submitted->cmid]->pill);
        // Not started, even past its due date: nothing.
        $this->assertArrayNotHasKey($missing->cmid, $summaries);
        $this->assertSame(get_string('draft', 'local_inlinegrades'), $summaries[$draft->cmid]->pill);
    }

    public function test_a_marking_workflow_grade_shows_once_released(): void {
        $assignment = $this->assignment($this->course, ['markingworkflow' => 1]);
        $this->submit($assignment, $this->student);
        $this->grade($assignment, $this->teacher, $this->student, 15, 'Not yet', ['workflowstate' => ASSIGN_MARKING_WORKFLOW_STATE_INMARKING]);

        $summary = $this->summaries_for($this->course, $this->student)[$assignment->cmid];
        $this->assertSame(get_string('submitted', 'local_inlinegrades'), $summary->pill);

        $this->grade($assignment, $this->teacher, $this->student, 15, 'Now', ['workflowstate' => ASSIGN_MARKING_WORKFLOW_STATE_RELEASED]);

        $summary = $this->summaries_for($this->course, $this->student)[$assignment->cmid];
        $this->assertSame('15.00 / 20.00', $summary->pill);
    }

    public function test_teachers_see_the_class(): void {
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $untouchedquiz = $this->quiz($this->course);
        $untouchedassignment = $this->assignment($this->course);
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'cat']);
        $assignment = $this->assignment($this->course);
        $this->submit($assignment, $this->student);
        $this->submit($assignment, $other);
        $this->grade($assignment, $this->teacher, $this->student, 16);

        $this->setUser($this->teacher);
        $summaries = $this->summaries_for($this->course, $this->teacher);

        $this->assertSame('Average 5.00 / 10.00', $summaries[$quiz->cmid]->pill);
        $this->assertSame(['1 of 2 students attempted'], $summaries[$quiz->cmid]->meta);
        $this->assertNull($summaries[$quiz->cmid]->action);

        $this->assertSame('Average 16.00 / 20.00', $summaries[$assignment->cmid]->pill);
        $this->assertSame(['2 submitted', '1 graded'], $summaries[$assignment->cmid]->meta);
        $this->assertSame('1 needs grading', $summaries[$assignment->cmid]->action['text']);

        // Nobody has attempted or submitted these yet.
        $this->assertArrayNotHasKey($untouchedquiz->cmid, $summaries);
        $this->assertArrayNotHasKey($untouchedassignment->cmid, $summaries);
    }

    public function test_teachers_see_the_average_on_each_question(): void {
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $quiz = $this->quiz($this->course);
        $this->attempt($quiz, $this->student, ['frog', 'cat']);
        $this->attempt($quiz, $other, ['toad', 'cat']);
        $this->setUser($this->teacher);
        $cm = get_fast_modinfo($this->course, $this->teacher->id)->get_cm($quiz->cmid);

        $html = course_grades::details($cm, options::for_course($this->course->id), $this->teacher->id);

        // (100% + 80%) / 2 and (0% + 0%) / 2.
        $this->assertStringContainsString('90%', $html);
        $this->assertStringContainsString('0%', $html);
        $this->assertStringContainsString('Name another amphibian', $html);
    }

    /** Review options that show the student nothing, after the attempt, while open or once closed. */
    private static function no_review(): array {
        $settings = [];
        foreach (['attempt', 'correctness', 'maxmarks', 'marks', 'specificfeedback', 'generalfeedback',
                'rightanswer', 'overallfeedback'] as $what) {
            foreach (['during', 'immediately', 'open', 'closed'] as $when) {
                $settings[$what . $when] = 0;
            }
        }
        return $settings;
    }

    private function details_for(\stdClass $quiz): ?string {
        $cm = get_fast_modinfo($this->course, $this->student->id)->get_cm($quiz->cmid);
        $this->setUser($this->student);
        $html = course_grades::details($cm, options::for_course($this->course->id), $this->student->id);
        $this->setUser(null);
        return $html;
    }

    public function test_reviews_off_hide_the_quiz_unless_the_course_shows_it_once_the_quiz_is_over(): void {
        $quiz = $this->quiz($this->course, ['attempts' => 1] + self::no_review());
        $this->attempt($quiz, $this->student, ['frog', 'toad']);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];
        $this->assertSame(get_string('finished', 'local_inlinegrades'), $summary->pill);
        $this->assertNull($this->details_for($quiz));

        // Their one attempt is used, so the quiz is over for them.
        options::save_for_course($this->course->id, ['quizignorereview' => 1]);
        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];
        $this->assertSame(summary::GRADED, $summary->tone);
        $this->assertSame('9.00 / 10.00', $summary->pill);
        $this->assertTrue($summary->hasdetails);

        $html = $this->details_for($quiz);
        $this->assertStringContainsString('0.80 / 1.00', $html);
        $this->assertStringContainsString('Partially correct', $html);
        $this->assertStringContainsString('Frog is a very good answer.', $html);
        // The quiz's own review page would show none of this, so no link to it.
        $this->assertStringNotContainsString('Review attempt', $html);
        // The course's own choices still narrow it.
        $this->assertStringNotContainsString('rightanswer', $html);
    }

    public function test_the_override_waits_while_the_student_can_still_attempt(): void {
        options::save_for_course($this->course->id, ['quizignorereview' => 1]);
        $quiz = $this->quiz($this->course, ['attempts' => 0, 'timeclose' => time() + DAYSECS] + self::no_review());
        $this->attempt($quiz, $this->student, ['frog', 'frog']);

        $this->assertSame(get_string('finished', 'local_inlinegrades'),
            $this->summaries_for($this->course, $this->student)[$quiz->cmid]->pill);
        $this->assertNull($this->details_for($quiz));

        // Once the close date has passed, it shows.
        global $DB;
        $DB->set_field('quiz', 'timeclose', time() - 1, ['id' => $quiz->id]);
        $this->assertSame('10.00 / 10.00', $this->summaries_for($this->course, $this->student)[$quiz->cmid]->pill);
        $this->assertStringContainsString('1.00 / 1.00', $this->details_for($quiz));
    }

    public function test_the_override_still_keeps_a_students_own_hidden_grade_hidden(): void {
        options::save_for_course($this->course->id, ['quizignorereview' => 1]);
        $quiz = $this->quiz($this->course, ['attempts' => 1] + self::no_review());
        $this->attempt($quiz, $this->student, ['frog', 'frog']);
        $item = gradebook::item($this->course->id, 'quiz', $quiz->id);
        $grade = \grade_grade::fetch(['itemid' => $item->id, 'userid' => $this->student->id]);
        $grade->set_hidden(1);

        $summary = $this->summaries_for($this->course, $this->student)[$quiz->cmid];
        $this->assertNotSame(summary::GRADED, $summary->tone);
        $this->assertNull($this->details_for($quiz));
    }

    public function test_the_override_changes_nothing_for_a_course_that_hides_its_gradebook(): void {
        options::save_for_course($this->course->id, ['quizignorereview' => 1]);
        $quiz = $this->quiz($this->course, ['attempts' => 1] + self::no_review());
        $this->attempt($quiz, $this->student, ['frog', 'frog']);
        global $DB;
        $DB->set_field('course', 'showgrades', 0, ['id' => $this->course->id]);
        $this->course = get_course($this->course->id);

        $this->assertSame([], $this->summaries_for($this->course, $this->student));
    }
}
