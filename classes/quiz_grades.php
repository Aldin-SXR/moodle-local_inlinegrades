<?php
/**
 * Quiz grades: a student's own, and a class's for teachers.
 *
 * A student sees no more than the quiz itself would show them: the overall
 * grade only when the quiz's Review options show marks for every finished
 * attempt (as on the quiz's own page), and per-question marks and feedback
 * only as the review options for that attempt allow at this moment.
 *
 * A course can choose to show its quizzes past their Review options
 * (quizignorereview), but only once the quiz is over for that student: the
 * close date has passed or they have no attempts left, as the quiz's own page
 * decides it. Only then could answers no longer help anyone in that attempt.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

use mod_quiz\quiz_attempt;
use mod_quiz\quiz_settings;
use question_display_options;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/quiz/lib.php');
require_once($CFG->dirroot . '/mod/quiz/locallib.php');
require_once($CFG->dirroot . '/question/engine/lib.php');

final class quiz_grades {

    /**
     * @param \cm_info[] $cms Visible quizzes.
     * @param array<string, \grade_grade> $grades From gradebook::visible_grades().
     * @param array<int, \grade_grade> $hiddenbycolumn From gradebook::quiz_grades_hidden_by_column().
     * @return summary[]
     */
    public static function student_summaries(array $cms, array $grades, options $options, int $userid,
            array $hiddenbycolumn = []): array {
        if (!$cms) {
            return [];
        }
        $byquiz = [];
        foreach ($cms as $cm) {
            $byquiz[$cm->instance] = $cm;
        }
        $attempts = [];
        foreach (quiz_get_user_attempts(array_keys($byquiz), $userid, 'all') as $attempt) {
            $attempts[$attempt->quiz][] = $attempt;
        }

        $summaries = [];
        foreach ($byquiz as $quizid => $cm) {
            $summary = self::student_summary($cm, $grades["quiz:{$quizid}"] ?? null, $hiddenbycolumn[$quizid] ?? null,
                $attempts[$quizid] ?? [], $options, $userid);
            if ($summary) {
                $summaries[] = $summary;
            }
        }
        return $summaries;
    }

    private static function student_summary(\cm_info $cm, ?\grade_grade $grade, ?\grade_grade $hiddenbycolumn,
            array $attempts, options $options, int $userid): ?summary {
        $finished = array_filter($attempts, static fn($a) => $a->state === quiz_attempt::FINISHED);
        $inprogress = array_filter($attempts, static fn($a) => $a->state === quiz_attempt::IN_PROGRESS);
        if (!$attempts) {
            return null;
        }
        $name = $cm->get_formatted_name(['escape' => false]);

        $quizobj = $finished ? quiz_settings::create($cm->instance, $userid) : null;
        $quiz = $quizobj?->get_quiz();
        $pastreview = $quizobj && self::past_review($quizobj, $attempts, $options);
        $grade = $grade ?? ($pastreview ? $hiddenbycolumn : null);
        $marksshown = $quiz && ($pastreview || self::marks_shown($quiz, $finished));

        if ($grade && $marksshown) {
            [$pill, $meta] = summary::grade_parts(gradebook::format($grade), $options);
            $summary = new summary($cm->id, $name, $pill ?: get_string('graded', 'local_inlinegrades'), summary::GRADED);
            $summary->meta = $meta;
            if ($options->on('showattempts')) {
                $summary->meta[] = self::attempts_phrase($quiz, count($finished));
            }
            $summary->hasdetails = $options->on('quizmarks') || $options->on('quizfeedback') || $options->on('quizoverall');
            return $summary;
        }

        if (!$options->on('showstatus')) {
            return null;
        }
        $needsgrading = array_filter($finished, static fn($a) => $a->sumgrades === null);
        if ($needsgrading) {
            return new summary($cm->id, $name, get_string('awaitinggrading', 'local_inlinegrades'), summary::PENDING);
        }
        if ($inprogress) {
            return new summary($cm->id, $name, get_string('inprogress', 'local_inlinegrades'), summary::INFO);
        }
        // Finished, but the quiz does not show marks yet.
        $summary = new summary($cm->id, $name, get_string('finished', 'local_inlinegrades'), summary::PENDING);
        $summary->meta[] = get_string('marksnotyet', 'local_inlinegrades');
        return $summary;
    }

    /**
     * Whether this course shows the quiz past its Review options for this student now:
     * the course says so, and the quiz is over for them (no attempt under way, and the
     * close date has passed or no attempts are left, with their overrides applied).
     *
     * @param \stdClass[] $attempts All the student's attempts at the quiz.
     */
    private static function past_review(quiz_settings $quizobj, array $attempts, options $options): bool {
        if (!$options->on('quizignorereview') || !$attempts) {
            return false;
        }
        $done = [];
        foreach ($attempts as $attempt) {
            if ($attempt->state === quiz_attempt::IN_PROGRESS || $attempt->state === quiz_attempt::OVERDUE) {
                return false;
            }
            $done[(int)$attempt->attempt] = $attempt;
        }
        ksort($done);
        return $quizobj->get_access_manager(time())->is_finished(count($done), end($done));
    }

    /** The quiz grade this student may see on the course page, if any; for the details' gate. */
    public static function grade_shown(\cm_info $cm, ?\grade_grade $visible, ?\grade_grade $hiddenbycolumn,
            options $options, int $userid): bool {
        if ($visible) {
            return true;
        }
        return $hiddenbycolumn && self::past_review(quiz_settings::create($cm->instance, $userid),
            quiz_get_user_attempts($cm->instance, $userid, 'all'), $options);
    }

    /** As the quiz's own page decides whether to show "Your final grade". */
    private static function marks_shown(\stdClass $quiz, array $finished): bool {
        [, $alloptions] = quiz_get_combined_reviewoptions($quiz, $finished);
        return $alloptions->marks >= question_display_options::MARK_AND_MAX && quiz_has_grades($quiz);
    }

    private static function attempts_phrase(\stdClass $quiz, int $count): string {
        if ($count === 1) {
            return get_string('oneattempt', 'local_inlinegrades');
        }
        return get_string('attemptsmethod', 'local_inlinegrades', [
            'count' => $count,
            'method' => \core_text::strtolower(quiz_get_grading_option_name($quiz->grademethod)),
        ]);
    }

    /** The details panel for a student's own quiz. */
    public static function student_details(\cm_info $cm, options $options, int $userid): string {
        global $OUTPUT;

        $quizobj = quiz_settings::create($cm->instance, $userid);
        $quiz = $quizobj->get_quiz();
        $finished = quiz_get_user_attempts($quiz->id, $userid, 'finished');
        $picked = attempt_picker::pick(array_values($finished), (int)$quiz->grademethod);
        if (!$picked) {
            return $OUTPUT->notification(get_string('nothingyet', 'local_inlinegrades'), 'info', false);
        }

        $attemptobj = quiz_attempt::create($picked->id);
        $context = $attemptobj->get_quizobj()->get_context();
        $review = $attemptobj->get_display_options(true);
        $pastreview = self::past_review($quizobj, quiz_get_user_attempts($quiz->id, $userid, 'all'), $options);
        if (!$review->attempt && !$pastreview) {
            return $OUTPUT->notification(get_string('noreview', 'local_inlinegrades'), 'info', false);
        }

        // A copy, narrowed to what the course wants shown on top of what the quiz allows
        // (or of everything, when the course shows this quiz past its Review options).
        $display = clone $review;
        $reviewshowsall = true;
        if ($pastreview) {
            foreach (['attempt', 'correctness', 'feedback', 'numpartscorrect', 'generalfeedback', 'rightanswer',
                    'manualcomment', 'overallfeedback'] as $field) {
                $reviewshowsall = $reviewshowsall && $review->$field;
                $display->$field = question_display_options::VISIBLE;
            }
            $reviewshowsall = $reviewshowsall && $review->marks >= question_display_options::MARK_AND_MAX;
            $display->marks = question_display_options::MARK_AND_MAX;
        }
        $display->context = $context;
        $display->manualcommentlink = null;
        if (!$options->on('quizrightanswer')) {
            $display->rightanswer = question_display_options::HIDDEN;
        }
        if (!$options->on('quizfeedback')) {
            $display->feedback = question_display_options::HIDDEN;
            $display->numpartscorrect = question_display_options::HIDDEN;
            $display->generalfeedback = question_display_options::HIDDEN;
            $display->manualcomment = question_display_options::HIDDEN;
        }
        $showmarks = $options->on('quizmarks') && $display->marks >= question_display_options::MARK_AND_MAX;
        $showfeedback = $options->on('quizfeedback') || $options->on('quizrightanswer');

        $rows = [];
        foreach ($attemptobj->get_slots() as $slot) {
            if (!$attemptobj->is_real_question($slot)) {
                continue;
            }
            $qa = $attemptobj->get_question_attempt($slot);
            $rows[] = [
                'number' => $attemptobj->get_question_number($slot),
                'name' => format_string($attemptobj->get_question_name($slot), true, ['context' => $context]),
                'status' => $attemptobj->get_question_status($slot, $display->correctness),
                'stateclass' => $attemptobj->get_question_state_class($slot, $display->correctness),
                'marks' => $showmarks
                    ? get_string('outof', 'local_inlinegrades', [
                        'grade' => $attemptobj->get_question_mark($slot),
                        'max' => quiz_format_question_grade($quiz, $qa->get_max_mark()),
                    ])
                    : '',
                'feedback' => $showfeedback ? self::question_feedback($qa, $display, $context) : '',
            ];
        }

        $total = '';
        if ($showmarks && $picked->sumgrades !== null) {
            $total = get_string('outof', 'local_inlinegrades', [
                'grade' => quiz_format_grade($quiz, $picked->sumgrades),
                'max' => quiz_format_grade($quiz, $quiz->sumgrades),
            ]);
        }
        $overall = '';
        if ($options->on('quizoverall') && $display->overallfeedback && $picked->sumgrades !== null) {
            $overall = quiz_feedback_for_grade(quiz_rescale_grade($picked->sumgrades, $quiz, false), $quiz, $context);
        }

        return $OUTPUT->render_from_template('local_inlinegrades/details_quiz', [
            'attempt' => get_string('attemptfinished', 'local_inlinegrades', [
                'number' => $picked->attempt,
                'date' => userdate($picked->timefinish, get_string('strftimedatetimeshort', 'langconfig')),
            ]),
            // The quiz's review page, but only when it would show at least as much as this.
            'reviewurl' => $review->attempt && $reviewshowsall
                ? (new \moodle_url('/mod/quiz/review.php', ['attempt' => $picked->id]))->out(false)
                : '',
            'rows' => $rows,
            'showmarks' => $showmarks,
            'showfeedback' => $showfeedback,
            'total' => $total,
            'overall' => $overall,
        ]);
    }

    private static function question_feedback(\question_attempt $qa, question_display_options $display,
            \context $context): string {
        global $PAGE;

        $html = $qa->get_question()->get_renderer($PAGE)->feedback($qa, $display);
        if ($display->manualcomment && $qa->has_manual_comment()) {
            $comment = $qa->get_behaviour(false)->format_comment(null, null, $context);
            $html .= \html_writer::div($comment, 'local-inlinegrades-comment');
        }
        return $html;
    }

    /** The class summary for a teacher, or null while no student has finished an attempt. */
    public static function class_summary(\cm_info $cm): ?summary {
        global $DB;

        $item = gradebook::item($cm->course, 'quiz', $cm->instance);
        [$usersql, $userparams] = get_enrolled_sql($cm->context, 'mod/quiz:attempt', 0, true);

        $counts = $DB->get_record_sql("
            SELECT COUNT(DISTINCT qa.userid) AS attempted,
                   SUM(CASE WHEN qa.sumgrades IS NULL THEN 1 ELSE 0 END) AS needgrading
              FROM {quiz_attempts} qa
              JOIN ({$usersql}) u ON u.id = qa.userid
             WHERE qa.quiz = :quizid AND qa.preview = 0 AND qa.state = :finished",
            $userparams + ['quizid' => $cm->instance, 'finished' => quiz_attempt::FINISHED]);
        $students = count_enrolled_users($cm->context, 'mod/quiz:attempt', 0, true);

        $average = $item ? gradebook::average($item, $usersql, $userparams) : null;
        if (!(int)$counts->attempted && $average === null) {
            return null;
        }
        $summary = new summary($cm->id, $cm->get_formatted_name(['escape' => false]),
            $average === null
                ? get_string('nogradesyet', 'local_inlinegrades')
                : get_string('average', 'local_inlinegrades', gradebook::format_points($average, $item)),
            summary::INFO);
        $summary->meta[] = get_string('attemptedcount', 'local_inlinegrades',
            ['count' => (int)$counts->attempted, 'total' => $students]);
        if ((int)$counts->needgrading > 0) {
            $summary->action = [
                'text' => (int)$counts->needgrading === 1
                    ? get_string('needgradingattempts_one', 'local_inlinegrades')
                    : get_string('needgradingattempts', 'local_inlinegrades', (int)$counts->needgrading),
                'url' => (new \moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'grading']))->out(false),
            ];
        }
        $summary->hasdetails = (int)$counts->attempted > 0;
        return $summary;
    }

    /** Average mark on each question, over students' finished attempts. */
    public static function class_details(\cm_info $cm): string {
        global $OUTPUT;

        [$usersql, $userparams] = get_enrolled_sql($cm->context, 'mod/quiz:attempt', 0, true);
        $qubaids = new \qubaid_join(
            "{quiz_attempts} quiza JOIN ({$usersql}) u ON u.id = quiza.userid",
            'quiza.uniqueid',
            'quiza.quiz = :quizid AND quiza.preview = 0 AND quiza.state = :finished',
            $userparams + ['quizid' => $cm->instance, 'finished' => quiz_attempt::FINISHED]
        );
        $steps = (new \question_engine_data_mapper())->load_questions_usages_latest_steps($qubaids, null,
            'qas.id, qa.slot, qas.fraction');

        $fractions = [];
        foreach ($steps as $step) {
            if ($step->fraction !== null) {
                $fractions[$step->slot][] = (float)$step->fraction;
            }
        }

        $structure = quiz_settings::create($cm->instance)->get_structure();
        $rows = [];
        foreach ($structure->get_slots() as $slot) {
            $number = (int)$slot->slot;
            if (empty($fractions[$number])) {
                continue;
            }
            $percent = (int)round(100 * array_sum($fractions[$number]) / count($fractions[$number]));
            $rows[] = [
                'number' => $structure->get_displayed_number_for_slot($number),
                // Not get_question_name_in_slot(), which looks the name up by the wrong key in 4.5.
                'name' => format_string($structure->get_question_in_slot($number)->name, true, ['context' => $cm->context]),
                'percent' => $percent,
                'low' => $percent < 50,
            ];
        }

        return $OUTPUT->render_from_template('local_inlinegrades/details_quiz_class', [
            'rows' => $rows,
            'hasrows' => (bool)$rows,
            'reporturl' => (new \moodle_url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'overview']))->out(false),
        ]);
    }
}
