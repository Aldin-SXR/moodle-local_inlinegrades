# local_inlinegrades

A Moodle plugin that shows each student their grade right on the course page,
under (or next to) every quiz and assignment.

- **Students** see a short summary such as `8.50 / 10.00 · highest
  grade of 2 attempts`, or a status when there is no grade yet: *In progress*,
  *Awaiting grading*, *Submitted*, *Draft*. An activity they have not attempted
  or submitted shows nothing. A small ⓘ button opens the details in a popup:
  - **Quizzes:** each question's status, mark and feedback, plus the overall
    feedback, for the attempt the grade comes from.
  - **Assignments:** feedback comments, rubric or marking guide scores, and
    feedback files.
- **Teachers** see a class summary instead: the average, how many students
  attempted or submitted, and a link to what needs grading. Its ⓘ button opens
  the average mark on each quiz question, or the assignment's submission counts.
  An activity no student has attempted or submitted shows nothing.
- Grades show whenever the course has the plugin on; there is no per-person switch.

Students see nothing that Moodle would not already show them. A grade appears
only if the gradebook shows it to the student. That leaves out hidden grades,
grades hidden until a date, courses that hide their gradebook, and assignment
grades a marking workflow has not released. Quiz marks, feedback and right
answers also follow each quiz's own *Review options* at that moment, unless the
course chooses to show them past the Review options. It shows them only once the
quiz is over for that student (closed, or no attempts left).

## Settings

- **Site:** *Site administration → Plugins → Local plugins → Grades on course
  page* has a site-wide on/off switch and the defaults every course starts from.
- **Course:** a teacher can change those settings for their own course under
  *More → Grades on course page*:
  - on or off
  - below the name, or next to it
  - points, percentage, letter grade, status, attempts (percentage and letter
    are off by default)
  - what the ⓘ button reveals
  - whether teachers get the class summary

Courses start with it off: a teacher turns it on for their course, or an
administrator makes "on" the site default. Correct answers are off by default.

## Requirements

Moodle 4.5+, PHP 8.2+. Works with the Topics and Weekly formats and with any
format that uses core's activity markup.

## Development

```bash
cp .env.example .env
docker compose up -d
```

Moodle runs at <http://localhost:8480> (admin / `Admin1234!`). See `CLAUDE.md`
for how to run the tests.
