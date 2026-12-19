<?php
/**
 * The line under one activity: a pill, a few words after it, and whether it opens details.
 *
 * Built by the quiz and assignment classes, turned into template data here, so
 * which parts appear is decided in one place.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class summary {

    public const GRADED = 'graded';
    public const PENDING = 'pending';
    public const MISSING = 'missing';
    public const INFO = 'info';

    /** @var string[] Short phrases shown after the pill, in order. */
    public array $meta = [];

    /** @var array{text: string, url: string}|null A second pill that links somewhere (teachers' "need grading"). */
    public ?array $action = null;

    public bool $hasdetails = false;

    public function __construct(
        public readonly int $cmid,
        /** Plain text, unescaped: the template escapes it. */
        public readonly string $activityname,
        public string $pill,
        public string $tone,
    ) {
    }

    /**
     * Picks the pill and meta for a grade from the parts the course wants shown.
     *
     * The first of points, percentage and letter becomes the pill; the others follow it.
     *
     * @param array{points?: ?string, percentage?: ?string, letter?: ?string} $parts Already formatted.
     * @param options $options
     * @return array{0: string, 1: string[]} Pill text and meta, or an empty pill if none is wanted.
     */
    public static function grade_parts(array $parts, options $options): array {
        $shown = [];
        foreach (['points' => 'showpoints', 'percentage' => 'showpercentage', 'letter' => 'showletter'] as $part => $flag) {
            if ($options->on($flag) && ($parts[$part] ?? '') !== '') {
                $shown[] = $parts[$part];
            }
        }
        if (!$shown) {
            return ['', []];
        }
        return [array_shift($shown), $shown];
    }

    public function export(string $placement): array {
        return [
            'cmid' => $this->cmid,
            'pill' => $this->pill,
            'tone' => $this->tone,
            'meta' => implode(' · ', $this->meta),
            'hasmeta' => (bool)$this->meta,
            'action' => $this->action,
            'hasdetails' => $this->hasdetails,
            'title' => $this->activityname,
            'detailslabel' => get_string('showdetails', 'local_inlinegrades', $this->activityname),
            'inline' => $placement === options::PLACEMENT_INLINE,
        ];
    }
}
