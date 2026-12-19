<?php
/**
 * Builds courses with quizzes and assignments that have attempts, submissions and grades.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

/**
 * For advanced_testcase subclasses.
 */
trait course_builder {

    /**
     * A quiz out of 10 with two short-answer questions worth 1 each. "frog" is
     * right, "toad" is 80% right, anything else is wrong.
     */
    protected function quiz(\stdClass $course, array $settings = []): \stdClass {
        $generator = $this->getDataGenerator();
        $quiz = $generator->create_module('quiz', $settings + ['course' => $course->id, 'grade' => 10, 'sumgrades' => 2]);
        $questions = $generator->get_plugin_generator('core_question');
        $category = $questions->create_question_category();
        foreach (['Name the amphibian', 'Name another amphibian'] as $name) {
            $question = $questions->create_question('shortanswer', null, ['category' => $category->id, 'name' => $name]);
            quiz_add_quiz_question($question->id, $quiz, 0, 1);
        }
        return $quiz;
    }

    /**
     * @param string[] $answers One per question, in order.
     */
    protected function attempt(\stdClass $quiz, \stdClass $user, array $answers, bool $finish = true): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $this->setUser($user);
        $attempt = $generator->create_attempt($quiz->id, $user->id);
        $responses = [];
        foreach (array_values($answers) as $i => $answer) {
            $responses[$i + 1] = $answer;
        }
        $generator->submit_responses($attempt->id, $responses, false, $finish);
        $this->setUser(null);
    }

    /** An online-text assignment out of 20 with feedback comments. */
    protected function assignment(\stdClass $course, array $settings = []): \stdClass {
        return $this->getDataGenerator()->create_module('assign', $settings + [
            'course' => $course->id,
            'grade' => 20,
            'assignsubmission_onlinetext_enabled' => 1,
            'assignfeedback_comments_enabled' => 1,
            'submissiondrafts' => 0,
        ]);
    }

    protected function assign_api(\stdClass $assignment): \assign {
        [$course, $cm] = get_course_and_cm_from_instance($assignment->id, 'assign');
        return new \assign(\context_module::instance($cm->id), $cm, $course);
    }

    protected function submit(\stdClass $assignment, \stdClass $student): void {
        $this->setUser($student);
        $this->assign_api($assignment)->save_submission((object)[
            'userid' => $student->id,
            'onlinetext_editor' => ['itemid' => file_get_unused_draft_itemid(), 'text' => 'My answer', 'format' => FORMAT_HTML],
        ], $notices);
        $this->setUser(null);
    }

    protected function grade(\stdClass $assignment, \stdClass $teacher, \stdClass $student, float $grade,
            string $comment = '', array $extra = []): void {
        global $DB;

        // A grade made in the same second as the submission counts as not
        // graded yet, as in core's own tests, so move the submission back.
        $DB->execute('UPDATE {assign_submission} SET timemodified = timemodified - 1 WHERE userid = ?', [$student->id]);
        $this->setUser($teacher);
        $this->assign_api($assignment)->save_grade($student->id, (object)([
            'grade' => $grade,
            'attemptnumber' => -1,
            'assignfeedbackcomments_editor' => [
                'itemid' => file_get_unused_draft_itemid(),
                'text' => $comment,
                'format' => FORMAT_HTML,
            ],
        ] + $extra));
        $this->setUser(null);
    }

    /**
     * @return summary[] cmid => summary
     */
    protected function summaries_for(\stdClass $course, \stdClass $user, ?options $options = null): array {
        $course = get_course($course->id);
        $byid = [];
        foreach (course_grades::summaries($course, $options ?? options::for_course($course->id), $user->id) as $summary) {
            $byid[$summary->cmid] = $summary;
        }
        return $byid;
    }
}
