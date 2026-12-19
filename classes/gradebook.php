<?php
/**
 * The activity grades a user may see in the gradebook, and how they are written.
 *
 * Everything shown to a student starts here, so a grade hidden in the
 * gradebook, hidden until a date, or not yet released by an assignment's
 * marking workflow (which keeps it out of the gradebook) never shows.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/gradelib.php');

final class gradebook {

    public const MODULES = ['quiz', 'assign'];

    /**
     * @return array<string, \grade_grade> "modname:instance" => the user's grade, with its grade_item set.
     */
    public static function visible_grades(\stdClass $course, int $userid): array {
        return self::grades($course, $userid)[0];
    }

    /**
     * Quiz grades a student cannot see only because the quiz's whole column is hidden.
     *
     * A quiz hides its own column when its Review options never show marks, so a
     * course that shows quizzes past their Review options needs these. A grade
     * hidden for this student alone, or a course that hides its gradebook, still
     * keeps it out.
     *
     * @return array<int, \grade_grade> quiz id => the user's grade.
     */
    public static function quiz_grades_hidden_by_column(\stdClass $course, int $userid): array {
        return self::grades($course, $userid)[1];
    }

    /**
     * @return array{0: array<string, \grade_grade>, 1: array<int, \grade_grade>}
     */
    private static function grades(\stdClass $course, int $userid): array {
        global $DB;

        $context = \context_course::instance($course->id);
        if (empty($course->showgrades) || !has_capability('moodle/grade:view', $context, $userid)) {
            return [[], []];
        }
        $viewhidden = has_capability('moodle/grade:viewhidden', $context, $userid);

        $items = [];
        foreach (\grade_item::fetch_all(['courseid' => $course->id, 'itemtype' => 'mod']) ?: [] as $item) {
            // Item 0 is the activity's own grade; quizzes with grade items per
            // section and assignments' other items stay out.
            if (in_array($item->itemmodule, self::MODULES, true) && (int)$item->itemnumber === 0) {
                $items[$item->id] = $item;
            }
        }
        if (!$items) {
            return [[], []];
        }

        [$insql, $params] = $DB->get_in_or_equal(array_keys($items), SQL_PARAMS_NAMED);
        $records = $DB->get_records_select('grade_grades', "userid = :userid AND itemid {$insql}",
            $params + ['userid' => $userid]);

        $grades = [];
        $bycolumn = [];
        foreach ($records as $record) {
            $grade = new \grade_grade($record, false);
            $grade->grade_item = $items[$record->itemid];
            if ($grade->finalgrade === null) {
                continue;
            }
            $item = $grade->grade_item;
            if ($viewhidden || !$grade->is_hidden()) {
                $grades[$item->itemmodule . ':' . $item->iteminstance] = $grade;
            } else if ($item->itemmodule === 'quiz' && $item->is_hidden() && !self::hidden_for_user($grade)) {
                $bycolumn[(int)$item->iteminstance] = $grade;
            }
        }
        return [$grades, $bycolumn];
    }

    /** Whether this one grade is hidden, leaving its column aside. */
    private static function hidden_for_user(\grade_grade $grade): bool {
        return $grade->hidden == 1 || ($grade->hidden > 1 && $grade->hidden > time());
    }

    /**
     * @return array{points: string, percentage: string, letter: string}
     */
    public static function format(\grade_grade $grade): array {
        $item = $grade->grade_item;
        $value = (float)$grade->finalgrade;
        return [
            'points' => self::format_points($value, $item),
            'percentage' => grade_format_gradevalue($value, $item, true, GRADE_DISPLAY_TYPE_PERCENTAGE),
            'letter' => grade_format_gradevalue($value, $item, true, GRADE_DISPLAY_TYPE_LETTER),
        ];
    }

    /**
     * The average final grade of the given users on an activity, or null if none is graded.
     *
     * @param string $usersql SQL returning a column "id" of users, from get_enrolled_sql().
     */
    public static function average(\grade_item $item, string $usersql, array $userparams): ?float {
        global $DB;

        $average = $DB->get_field_sql("
            SELECT AVG(gg.finalgrade)
              FROM {grade_grades} gg
              JOIN ({$usersql}) u ON u.id = gg.userid
             WHERE gg.itemid = :itemid AND gg.finalgrade IS NOT NULL", $userparams + ['itemid' => $item->id]);
        return $average === null || $average === false ? null : (float)$average;
    }

    public static function item(int $courseid, string $modname, int $instance): ?\grade_item {
        $item = \grade_item::fetch([
            'courseid' => $courseid,
            'itemtype' => 'mod',
            'itemmodule' => $modname,
            'iteminstance' => $instance,
            'itemnumber' => 0,
        ]);
        return $item ?: null;
    }

    /** "8.50 / 10.00", or the scale item's name for a scale. */
    public static function format_points(float $value, \grade_item $item): string {
        $points = grade_format_gradevalue($value, $item, true, GRADE_DISPLAY_TYPE_REAL);
        if ((int)$item->gradetype === GRADE_TYPE_VALUE) {
            $points .= ' / ' . grade_format_gradevalue((float)$item->grademax, $item, true, GRADE_DISPLAY_TYPE_REAL);
        }
        return $points;
    }
}
