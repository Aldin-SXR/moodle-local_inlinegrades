<?php
/**
 * Assignment grades: a student's own, and a class's for teachers.
 *
 * The student's details come from the assignment's own feedback summary, so
 * the marking workflow, hidden graders and hidden grades work as they do on
 * the assignment page.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/assign/locallib.php');

final class assign_grades {

    /** Feedback plugins and the option that shows each. Others are left out. */
    private const FEEDBACK_PLUGINS = [
        'comments' => 'assigncomments',
        'file' => 'assignfiles',
        'editpdf' => 'assignfiles',
    ];

    /**
     * @param \cm_info[] $cms Visible assignments.
     * @param array<string, \grade_grade> $grades From gradebook::visible_grades().
     * @return summary[]
     */
    public static function student_summaries(array $cms, array $grades, options $options, int $userid): array {
        $summaries = [];
        foreach ($cms as $cm) {
            $summary = self::student_summary($cm, $grades["assign:{$cm->instance}"] ?? null, $options, $userid);
            if ($summary) {
                $summaries[] = $summary;
            }
        }
        return $summaries;
    }

    private static function student_summary(\cm_info $cm, ?\grade_grade $grade, options $options, int $userid): ?summary {
        $name = $cm->get_formatted_name(['escape' => false]);

        if ($grade) {
            [$pill, $meta] = summary::grade_parts(gradebook::format($grade), $options);
            $summary = new summary($cm->id, $name, $pill ?: get_string('graded', 'local_inlinegrades'), summary::GRADED);
            $summary->meta = $meta;
            if ($options->on('showattempts') && $grade->get_dategraded()) {
                $summary->meta[] = get_string('gradedon', 'local_inlinegrades',
                    userdate($grade->get_dategraded(), get_string('strftimedateshort', 'langconfig')));
            }
            $summary->hasdetails = $options->on('assigncomments') || $options->on('assignrubric')
                || $options->on('assignfiles');
            return $summary;
        }

        if (!$options->on('showstatus')) {
            return null;
        }
        $assign = new \assign($cm->context, $cm, $cm->get_course());
        if (!$assign->is_any_submission_plugin_enabled()) {
            // Nothing to hand in here, so no status worth showing until there is a grade.
            return null;
        }
        $submission = $assign->get_instance($userid)->teamsubmission
            ? $assign->get_group_submission($userid, 0, false)
            : $assign->get_user_submission($userid, false);

        switch ($submission->status ?? null) {
            case ASSIGN_SUBMISSION_STATUS_SUBMITTED:
                $summary = new summary($cm->id, $name, get_string('submitted', 'local_inlinegrades'), summary::PENDING);
                $summary->meta[] = get_string('notgradedyet', 'local_inlinegrades');
                return $summary;
            case ASSIGN_SUBMISSION_STATUS_DRAFT:
                return new summary($cm->id, $name, get_string('draft', 'local_inlinegrades'), summary::INFO);
            default:
                // Not started: nothing to show.
                return null;
        }
    }

    /** The details panel for a student's own assignment. */
    public static function student_details(\cm_info $cm, options $options, int $userid): string {
        global $OUTPUT, $PAGE;

        $viewurl = new \moodle_url('/mod/assign/view.php', ['id' => $cm->id]);
        if (!$PAGE->has_set_url()) {
            // The feedback summary reads the page URL for its links back; in a
            // web service call there is none, so give it the assignment's own.
            $PAGE->set_url($viewurl);
        }
        $assign = new \assign($cm->context, $cm, $cm->get_course());
        $user = \core_user::get_user($userid, '*', MUST_EXIST);
        $status = $assign->get_assign_feedback_status_renderable($user);
        if (!$status) {
            return $OUTPUT->notification(get_string('nothingyet', 'local_inlinegrades'), 'info', false);
        }

        $feedback = [];
        foreach ($status->feedbackplugins as $plugin) {
            $option = self::FEEDBACK_PLUGINS[$plugin->get_type()] ?? null;
            if (!$option || !$options->on($option) || !$status->grade
                    || !$plugin->is_enabled() || !$plugin->is_visible() || $plugin->is_empty($status->grade)) {
                continue;
            }
            $feedback[] = ['name' => $plugin->get_name(), 'html' => $plugin->view($status->grade)];
        }

        $grader = '';
        if ($status->grader) {
            $grader = fullname($status->grader, $status->canviewfullnames);
        }

        return $OUTPUT->render_from_template('local_inlinegrades/details_assign', [
            'grade' => $status->gradefordisplay ?? '',
            'gradeddate' => $status->gradeddate
                ? userdate($status->gradeddate, get_string('strftimedatetimeshort', 'langconfig'))
                : '',
            'grader' => $grader,
            'feedback' => $feedback,
            'hasfeedback' => (bool)$feedback,
            'rubric' => $options->on('assignrubric') ? (string)$status->gradingcontrollergrade : '',
            'viewurl' => $viewurl->out(false),
        ]);
    }

    /** The class summary for a teacher, or null while no student has submitted or been graded. */
    public static function class_summary(\cm_info $cm): ?summary {
        $assign = new \assign($cm->context, $cm, $cm->get_course());
        $item = gradebook::item($cm->course, 'assign', $cm->instance);
        [$usersql, $userparams] = get_enrolled_sql($cm->context, 'mod/assign:submit', 0, true);
        $average = $item ? gradebook::average($item, $usersql, $userparams) : null;
        $submitted = $assign->count_submissions_with_status(ASSIGN_SUBMISSION_STATUS_SUBMITTED, 0);
        $drafts = $assign->count_submissions_with_status(ASSIGN_SUBMISSION_STATUS_DRAFT, 0);
        $graded = $assign->count_grades();
        if (!$submitted && !$drafts && !$graded && $average === null) {
            return null;
        }

        $summary = new summary($cm->id, $cm->get_formatted_name(['escape' => false]),
            $average === null
                ? get_string('nogradesyet', 'local_inlinegrades')
                : get_string('average', 'local_inlinegrades', gradebook::format_points($average, $item)),
            summary::INFO);

        if ($assign->is_any_submission_plugin_enabled()) {
            $summary->meta[] = get_string('submittedcount', 'local_inlinegrades', $submitted);
        }
        $summary->meta[] = get_string('gradedcount', 'local_inlinegrades', $graded);

        $needgrading = $assign->count_submissions_need_grading(0);
        if ($needgrading > 0) {
            $summary->action = [
                'text' => $needgrading === 1
                    ? get_string('needgrading_one', 'local_inlinegrades')
                    : get_string('needgrading', 'local_inlinegrades', $needgrading),
                'url' => (new \moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']))->out(false),
            ];
        }
        $summary->hasdetails = true;
        return $summary;
    }

    /** How the class stands on an assignment. */
    public static function class_details(\cm_info $cm): string {
        global $OUTPUT;

        $assign = new \assign($cm->context, $cm, $cm->get_course());
        $participants = $assign->count_participants(0);
        $submitted = $assign->count_submissions_with_status(ASSIGN_SUBMISSION_STATUS_SUBMITTED, 0);
        $drafts = $assign->count_submissions_with_status(ASSIGN_SUBMISSION_STATUS_DRAFT, 0);

        $rows = [
            ['label' => get_string('participants', 'local_inlinegrades'), 'value' => $participants],
        ];
        if ($assign->is_any_submission_plugin_enabled()) {
            $rows[] = ['label' => get_string('submitted', 'local_inlinegrades'), 'value' => $submitted];
            $rows[] = ['label' => get_string('draft', 'local_inlinegrades'), 'value' => $drafts];
            $rows[] = ['label' => get_string('notsubmitted', 'local_inlinegrades'),
                'value' => max(0, $participants - $submitted - $drafts)];
        }
        $rows[] = ['label' => get_string('needgradinglabel', 'local_inlinegrades'),
            'value' => $assign->count_submissions_need_grading(0)];
        $rows[] = ['label' => get_string('gradedlabel', 'local_inlinegrades'), 'value' => $assign->count_grades()];

        return $OUTPUT->render_from_template('local_inlinegrades/details_assign_class', [
            'rows' => $rows,
            'gradingurl' => (new \moodle_url('/mod/assign/view.php', ['id' => $cm->id, 'action' => 'grading']))->out(false),
        ]);
    }
}
