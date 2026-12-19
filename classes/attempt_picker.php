<?php
/**
 * Which quiz attempt the details panel shows: the one the quiz grade comes from.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class attempt_picker {

    // The values of mod/quiz's QUIZ_GRADEHIGHEST and friends.
    public const HIGHEST = 1;
    public const AVERAGE = 2;
    public const FIRST = 3;
    public const LAST = 4;

    /**
     * @param \stdClass[] $attempts Finished attempts, with attempt, sumgrades and timefinish.
     * @param int $grademethod The quiz's grade method.
     */
    public static function pick(array $attempts, int $grademethod): ?\stdClass {
        if (!$attempts) {
            return null;
        }
        usort($attempts, static fn($a, $b) => (int)$a->attempt <=> (int)$b->attempt);

        if ($grademethod === self::FIRST) {
            return reset($attempts);
        }
        if ($grademethod === self::HIGHEST) {
            $best = null;
            foreach ($attempts as $attempt) {
                // Strictly greater, so a tie goes to the earlier attempt.
                if ($attempt->sumgrades !== null && ($best === null || (float)$attempt->sumgrades > (float)$best->sumgrades)) {
                    $best = $attempt;
                }
            }
            if ($best) {
                return $best;
            }
        }
        // Last, average (no single attempt makes the grade), and highest when
        // nothing is graded yet.
        return end($attempts);
    }
}
