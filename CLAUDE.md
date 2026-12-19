# local_inlinegrades: working notes for Claude

A Moodle local plugin that shows grades on the course page, under (or next to)
each quiz and assignment. Students get their own grade and a details panel;
teachers get a class summary. It writes nothing to the gradebook or the
activities, and stores only each course's settings (nothing about people, so
the privacy provider is a null provider).

This repo *is* the plugin. It is mounted into a dockerized Moodle at
`/var/www/html/local/inlinegrades` for development and testing.

## Running the stack

```bash
cp .env.example .env      # once
docker compose up -d      # first boot installs Moodle, PHPUnit and Behat (~5 min)
```

Moodle: <http://localhost:8480> (admin / `Admin1234!`).
Containers: `moodle-grades-moodle-1`, `-db-1`, `-selenium-1`.
Ports (8480, 8606, 4447) are chosen not to clash with the sibling plugins.

## Running tests (you can and should do this)

```bash
# Re-init after adding or renaming test files, or bumping version.php:
docker exec moodle-grades-moodle-1 sh -lc \
  'php /var/www/html/admin/tool/phpunit/cli/init.php'

docker exec moodle-grades-moodle-1 sh -lc \
  'cd /var/www/html && php vendor/bin/phpunit --testsuite local_inlinegrades_testsuite --configuration local/inlinegrades/phpunit.xml'
```

A change to `db/install.xml` is not picked up by `init.php`; drop the test site
first with `php admin/tool/phpunit/cli/util.php --drop`.

## Running Behat

```bash
docker exec moodle-grades-moodle-1 sh -lc \
  'cd /var/www/html && php admin/tool/behat/cli/init.php'

docker exec moodle-grades-moodle-1 sh -lc \
  'cd /var/www/html && vendor/bin/behat --config /var/moodledata/behat/behatrun/behat/behat.yml --profile=chrome --tags=@local_inlinegrades'
```

If a step fails with `session deleted because of page crash` or a WebDriver
timeout, restart the browser container: `docker restart moodle-grades-selenium-1`.

## After a change that needs it

Bump `version.php` (`YYYYMMDDXX`) for DB schema, capabilities, web services,
hooks, **and new or changed language strings**, then:

```bash
docker exec moodle-grades-moodle-1 sh -lc 'php /var/www/html/admin/cli/upgrade.php --non-interactive'
```

`styles.css` and templates are cached: `php admin/cli/purge_caches.php` after
editing them.

`amd/build` must be rebuilt after editing `amd/src`. Use Moodle's `grunt amd`
from the Moodle root, or any babel AMD transform + terser that produces a
**named** `define("local_inlinegrades/grades", ...)`. Leave the ES2020 syntax
as it is (no preset-env needed).

## How it works

- `hook_callbacks` (on `before_footer_html_generation`) starts
  `amd/src/grades.js` on any `course-view-*` page (the whole course or one
  section), for users who get something there. It passes only the course id
  and the placement.
- The script calls `local_inlinegrades_get_summaries` after the page has
  loaded, so working out grades never holds the page up. It puts each
  summary's HTML into `li[data-for="cmitem"]`: into `.activity-name-area`
  (below the name) or `.activityname` (next to it). A MutationObserver puts it
  back when the course editor re-renders an activity.
- The ⓘ button opens a `core/modal` titled with the activity's name. Its body
  is the promise from `local_inlinegrades_get_details`, so the modal shows its
  own spinner while it loads. The modal closes again if the call fails.
- An activity the student has not started (no quiz attempt, no assignment
  submission or draft) gets no summary at all. For teachers, one that no
  student has finished or submitted, with no grade either, gets none.
- The inline summary sits inside `.activitytitle`, under the activity link's
  `stretched-link`. `z-index: 2` on it keeps the button clickable. Check this
  still works after a Moodle upgrade; the Playwright/Behat runs cover it.
  The button's size rules are scoped under `.local-inlinegrades` to outrank
  core's `.btn.btn-icon`, which loads after plugin styles.
- `course_grades::mode()` decides the role. A user with `moodle/grade:viewall`
  is a teacher (or gets nothing if the course turned the class summary off).
  A user with `moodle/grade:view` is a student, but only on a course whose
  gradebook is shown to students.
- **Students: what may show.** `gradebook::visible_grades()` is the gate for
  every grade a student sees. It reads `grade_grades` for item 0 of each quiz
  and assignment, and drops grades that are hidden or hidden-until, unless the
  user has `moodle/grade:viewhidden`. Marking-workflow grades never reach the
  gradebook before they are released, so they never show.
- **Quizzes** also have to pass the quiz's own test before the overall grade
  shows. This is the same test the quiz page uses for "Your final grade":
  `quiz_get_combined_reviewoptions()` marks ≥ MARK_AND_MAX for all finished
  attempts.
  - The details show the attempt the grade comes from, chosen by
    `attempt_picker` from the quiz's grading method.
  - They use `quiz_attempt::get_display_options(true)`, cloned and then
    narrowed by the course's options.
  - Feedback comes from the question renderer's public `feedback()` and the
    behaviour's `format_comment()`.
  - `quizignorereview` (off by default) shows the grade and details past the
    Review options, but only once the quiz is over for the student. The test is
    the quiz page's own: `access_manager::is_finished()` with overrides applied,
    and no attempt under way. With reviews off, the quiz hides its own gradebook
    column, so `gradebook::quiz_grades_hidden_by_column()` gives those grades
    back. A grade hidden for one student, and `showgrades` off, still win.
    The "Review attempt" link only shows when that page would show as much.
  - Test quizzes turn reviews off with the form fields (`marksimmediately`,
    ...), not the `review*` columns: `quiz_process_options()` rebuilds those.
- **Assignments:** the details come from
  `assign::get_assign_feedback_status_renderable()`. That is what the
  assignment page itself uses, so marking workflow, hidden graders and hidden
  grades behave the same.
  - It reads `$PAGE->url`, so `assign_grades` sets one when a web service has
    none.
  - It triggers `feedback_viewed`, which is correct here.
- **Teachers:**
  - Averages come from `grade_grades.finalgrade` over active users enrolled
    with `mod/quiz:attempt` or `mod/assign:submit`.
  - Quiz per-question averages come from
    `question_engine_data_mapper::load_questions_usages_latest_steps()`.
  - Assignment counts come from `assign`'s own `count_*` methods.
- `options` holds every setting. Site defaults live in plugin config. A course
  that has been saved keeps a full copy as JSON in `local_inlinegrades`, so a
  later change to a site default does not change it. An observer deletes the
  row with the course.

Moodle 4.5.0's `structure::get_question_name_in_slot()` looks the name up by
the wrong key. Use `get_question_in_slot($n)->name` instead.

## Tests

`tests/fixtures/course_builder.php` builds quizzes and attempts. Its
short-answer questions accept `frog` (100%) and `toad` (80%); anything else is
wrong. The question generator wants each response as a plain string per slot.
`grade()` moves the submission back a second, as core's tests do. Otherwise a
grade made in the same second counts as "needs grading".

## Conventions

- Terse code that explains itself. Comments only where the *why* is not obvious.
- Classes in `classes/` under the `local_inlinegrades` namespace.
- Short file docblocks (`@package local_inlinegrades`).
- Every user-visible string goes through `get_string()`.
- Unit tests for pure logic, `advanced_testcase` for anything touching the DB.
  New behaviour ships with tests.
- Check current Moodle API usage against the source in the container
  (`/var/www/html`) or `ctx7` rather than recalled signatures.

## Branching & committing

One branch per feature or fix (`feat/...`, `fix/...`); do not commit to `main`.
CI (`.github/workflows/ci.yml`) runs phplint, validate, PHPUnit and Behat
against Moodle 4.5 / PHP 8.2.
