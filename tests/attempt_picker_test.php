<?php
/**
 * Which attempt the details show.
 *
 * @package local_inlinegrades
 * @covers  \local_inlinegrades\attempt_picker
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class attempt_picker_test extends \basic_testcase {

    private function attempts(?float ...$sums): array {
        $attempts = [];
        foreach ($sums as $i => $sum) {
            $attempts[] = (object)['id' => 100 + $i, 'attempt' => $i + 1, 'sumgrades' => $sum];
        }
        // Out of order on purpose: the picker must not rely on it.
        return array_reverse($attempts);
    }

    public function test_highest_takes_the_best_and_the_earlier_of_a_tie(): void {
        $this->assertSame(2, attempt_picker::pick($this->attempts(1.0, 2.0, 2.0), attempt_picker::HIGHEST)->attempt);
    }

    public function test_highest_skips_attempts_still_being_graded(): void {
        $this->assertSame(1, attempt_picker::pick($this->attempts(1.0, null), attempt_picker::HIGHEST)->attempt);
        $this->assertSame(2, attempt_picker::pick($this->attempts(null, null), attempt_picker::HIGHEST)->attempt);
    }

    public function test_first_last_and_average(): void {
        $attempts = $this->attempts(2.0, 1.0, 0.5);
        $this->assertSame(1, attempt_picker::pick($attempts, attempt_picker::FIRST)->attempt);
        $this->assertSame(3, attempt_picker::pick($attempts, attempt_picker::LAST)->attempt);
        $this->assertSame(3, attempt_picker::pick($attempts, attempt_picker::AVERAGE)->attempt);
    }

    public function test_no_attempts(): void {
        $this->assertNull(attempt_picker::pick([], attempt_picker::HIGHEST));
    }
}
