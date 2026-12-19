<?php
/**
 * Who sees what on a course page, and the summaries and details they get.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class course_grades {

    public const STUDENT = 'student';
    public const TEACHER = 'teacher';

    /** Student, teacher, or null when this user gets nothing on this course. */
    public static function mode(\stdClass $course, options $options, int $userid): ?string {
        if (!$userid || isguestuser($userid) || !options::site_active() || !$options->on('enabled')) {
            return null;
        }
        $context = \context_course::instance($course->id);
        if (has_capability('moodle/grade:viewall', $context, $userid)) {
            return $options->on('teachersummary') ? self::TEACHER : null;
        }
        if (!empty($course->showgrades) && has_capability('moodle/grade:view', $context, $userid)) {
            return self::STUDENT;
        }
        return null;
    }

    /** @return summary[] */
    public static function summaries(\stdClass $course, options $options, int $userid): array {
        $mode = self::mode($course, $options, $userid);
        if (!$mode) {
            return [];
        }

        $cms = ['quiz' => [], 'assign' => []];
        foreach (get_fast_modinfo($course, $userid)->get_cms() as $cm) {
            if (isset($cms[$cm->modname]) && $cm->uservisible && $cm->is_visible_on_course_page()) {
                $cms[$cm->modname][] = $cm;
            }
        }

        if ($mode === self::TEACHER) {
            $summaries = [];
            foreach ($cms['quiz'] as $cm) {
                $summaries[] = quiz_grades::class_summary($cm);
            }
            foreach ($cms['assign'] as $cm) {
                $summaries[] = assign_grades::class_summary($cm);
            }
            return array_values(array_filter($summaries));
        }

        $grades = gradebook::visible_grades($course, $userid);
        $hiddenbycolumn = $options->on('quizignorereview') ? gradebook::quiz_grades_hidden_by_column($course, $userid) : [];
        return array_merge(
            quiz_grades::student_summaries($cms['quiz'], $grades, $options, $userid, $hiddenbycolumn),
            assign_grades::student_summaries($cms['assign'], $grades, $options, $userid)
        );
    }

    /**
     * The details panel of one activity, or null if this user may not open it.
     */
    public static function details(\cm_info $cm, options $options, int $userid): ?string {
        $mode = self::mode($cm->get_course(), $options, $userid);
        if (!$mode || !in_array($cm->modname, gradebook::MODULES, true) || !$cm->uservisible) {
            return null;
        }

        if ($mode === self::TEACHER) {
            return $cm->modname === 'quiz' ? quiz_grades::class_details($cm) : assign_grades::class_details($cm);
        }

        // Only behind a grade the summary shows, which is where it offers the details.
        $course = $cm->get_course();
        $grade = gradebook::visible_grades($course, $userid)["{$cm->modname}:{$cm->instance}"] ?? null;
        if ($cm->modname === 'assign') {
            return $grade ? assign_grades::student_details($cm, $options, $userid) : null;
        }
        $hiddenbycolumn = $options->on('quizignorereview')
            ? gradebook::quiz_grades_hidden_by_column($course, $userid)[(int)$cm->instance] ?? null
            : null;
        return quiz_grades::grade_shown($cm, $grade, $hiddenbycolumn, $options, $userid)
            ? quiz_grades::student_details($cm, $options, $userid)
            : null;
    }
}
