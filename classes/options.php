<?php
/**
 * What the plugin shows, for the site and for each course.
 *
 * Every option has a site default under Site administration; a course that has
 * been saved on its own settings page keeps its own copy of all of them.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades;

defined('MOODLE_INTERNAL') || die();

final class options {

    public const PLACEMENT_BELOW = 'below';
    public const PLACEMENT_INLINE = 'inline';

    private const TABLE = 'local_inlinegrades';

    /** Switches and their defaults, grouped as the settings pages show them. */
    public const FLAGS = [
        'enabled' => 0,
        // The one-line summary.
        'showpoints' => 1,
        'showpercentage' => 0,
        'showletter' => 0,
        'showstatus' => 1,
        'showattempts' => 1,
        // The details panel: quizzes.
        'quizmarks' => 1,
        'quizfeedback' => 1,
        'quizoverall' => 1,
        'quizrightanswer' => 0,
        // Show the above past the quiz's Review options, once the quiz is over for the student.
        'quizignorereview' => 0,
        // The details panel: assignments.
        'assigncomments' => 1,
        'assignrubric' => 1,
        'assignfiles' => 1,
        // Who sees what.
        'teachersummary' => 1,
    ];

    public const GROUPS = [
        'summary' => ['showpoints', 'showpercentage', 'showletter', 'showstatus', 'showattempts'],
        'detailsquiz' => ['quizmarks', 'quizfeedback', 'quizoverall', 'quizrightanswer', 'quizignorereview'],
        'detailsassign' => ['assigncomments', 'assignrubric', 'assignfiles'],
    ];

    /**
     * @param array<string, int|string> $values
     */
    private function __construct(private readonly array $values) {
    }

    /** Whether the site has the plugin switched on at all. */
    public static function site_active(): bool {
        $active = get_config('local_inlinegrades', 'active');
        return $active === false || (bool)$active;
    }

    public static function site_defaults(): self {
        $config = (array)get_config('local_inlinegrades');
        return new self(self::clean($config, self::builtin()));
    }

    public static function for_course(int $courseid): self {
        global $DB;

        $defaults = self::site_defaults();
        $json = $DB->get_field(self::TABLE, 'config', ['courseid' => $courseid]);
        if ($json === false) {
            return $defaults;
        }
        return new self(self::clean((array)json_decode($json, true), $defaults->values));
    }

    /**
     * @param array<string, mixed>|object $values Form data; unknown keys are dropped.
     */
    public static function save_for_course(int $courseid, array|object $values): void {
        global $DB;

        $record = (object)[
            'courseid' => $courseid,
            'config' => json_encode(self::clean((array)$values, self::site_defaults()->values)),
            'timemodified' => time(),
        ];
        $id = $DB->get_field(self::TABLE, 'id', ['courseid' => $courseid]);
        if ($id) {
            $record->id = $id;
            $DB->update_record(self::TABLE, $record);
        } else {
            $DB->insert_record(self::TABLE, $record);
        }
    }

    public static function delete_for_course(int $courseid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['courseid' => $courseid]);
    }

    /**
     * Keeps the known options from $values, typed, and takes the rest from $defaults.
     *
     * @param array<string, mixed> $values
     * @param array<string, int|string> $defaults
     * @return array<string, int|string>
     */
    public static function clean(array $values, array $defaults): array {
        $clean = [];
        foreach (self::FLAGS as $name => $unused) {
            $clean[$name] = array_key_exists($name, $values) && $values[$name] !== null
                ? (int)(bool)$values[$name]
                : (int)$defaults[$name];
        }
        $placement = $values['placement'] ?? null;
        $clean['placement'] = in_array($placement, [self::PLACEMENT_BELOW, self::PLACEMENT_INLINE], true)
            ? $placement
            : $defaults['placement'];
        return $clean;
    }

    /** @return array<string, int|string> */
    public static function builtin(): array {
        return self::FLAGS + ['placement' => self::PLACEMENT_BELOW];
    }

    public function on(string $name): bool {
        return !empty($this->values[$name]);
    }

    public function placement(): string {
        return (string)$this->values['placement'];
    }

    /** @return array<string, int|string> */
    public function to_array(): array {
        return $this->values;
    }
}
