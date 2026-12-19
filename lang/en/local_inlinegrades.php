<?php
/**
 * English strings.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Grades on course page';
$string['inlinegrades:manage'] = 'Change how grades show on the course page';
$string['privacy:metadata'] = 'The Grades on course page plugin stores course settings only, nothing about people.';

// Settings, site and course.
$string['nav'] = 'Grades on course page';
$string['intro'] = 'Show each student their own grade with every quiz and assignment they have attempted or submitted, on the course page. A grade appears only where the student could already see it in the gradebook, and the details follow each quiz\'s Review options.';
$string['saved'] = 'Settings saved.';
$string['siteoff'] = 'An administrator has switched grades on course pages off for the whole site, so these settings have no effect for now.';
$string['active'] = 'Show grades on course pages';
$string['active_desc'] = 'Switches the plugin on or off for the whole site. When off, no course shows grades on its page, whatever its own settings.';
$string['defaults'] = 'Course defaults';
$string['defaults_desc'] = 'Every course starts with these settings. A teacher can change them for their course under More → Grades on course page.';
$string['enabled'] = 'Show grades on the course page';
$string['enabled_desc'] = 'Whether courses show grades on their page until a teacher decides otherwise. Off by default, so each course opts in.';
$string['enabled_course'] = 'On for this course';
$string['enabled_help'] = 'Shows each student their grade with every quiz and assignment on the course page, and teachers a summary of the class.';
$string['placement'] = 'Where';
$string['placement_below'] = 'Below each activity name';
$string['placement_inline'] = 'Next to the activity name';
$string['summary'] = 'In the summary';
$string['showpoints'] = 'Points (8.50 / 10.00)';
$string['showpercentage'] = 'Percentage';
$string['showletter'] = 'Letter grade';
$string['showstatus'] = 'Status when there is no grade yet (submitted, awaiting grading)';
$string['showattempts'] = 'Attempts and date graded';
$string['detailsquiz'] = 'Details button: quizzes';
$string['detailsquiz_help'] = 'The details show the attempt the quiz grade comes from. Normally each quiz\'s Review options still apply: a mark, feedback or right answer the quiz hides at that moment stays hidden here too.

With "Show these even where the quiz\'s Review options hide them" ticked, the course page shows the quiz grade and the details ticked above whatever the Review options say, but only once the quiz is over for that student: its close date has passed (or their override\'s), or they have no attempts left. Until then the Review options apply as usual. The quiz\'s own review page and the student\'s Grades page still follow the Review options. A grade hidden for one student in the gradebook, or a course that hides its gradebook from students, still hides it here.';
$string['quizmarks'] = 'Mark for each question';
$string['quizfeedback'] = 'Question feedback and teacher comments';
$string['quizoverall'] = 'Overall feedback';
$string['quizrightanswer'] = 'Correct answers';
$string['quizignorereview'] = 'Show these even where the quiz\'s Review options hide them, once the quiz is over for the student';
$string['detailsassign'] = 'Details button: assignments';
$string['detailsassign_help'] = 'The details show what the assignment\'s own page shows under Feedback. Nothing shows before the grade is released, when the assignment uses a marking workflow.';
$string['assigncomments'] = 'Feedback comments';
$string['assignrubric'] = 'Rubric or marking guide scores';
$string['assignfiles'] = 'Feedback files and annotated PDF';
$string['people'] = 'Students and teachers';
$string['teachersummary'] = 'Show teachers a class summary (average, how many attempted, how many need grading)';
$string['teachersummary_desc'] = 'Teachers see this in place of a grade of their own.';

// The course page.
$string['showdetails'] = 'Grade details for {$a}';
$string['nodetails'] = 'There are no grade details to show for this activity.';
$string['graded'] = 'Graded';
$string['awaitinggrading'] = 'Awaiting grading';
$string['inprogress'] = 'In progress';
$string['finished'] = 'Finished';
$string['marksnotyet'] = 'marks are not shown yet';
$string['oneattempt'] = '1 attempt';
$string['attemptsmethod'] = '{$a->method} of {$a->count} attempts';
$string['submitted'] = 'Submitted';
$string['notgradedyet'] = 'not graded yet';
$string['draft'] = 'Draft (not submitted)';
$string['notsubmitted'] = 'Not submitted';
$string['gradedon'] = 'graded {$a}';
$string['average'] = 'Average {$a}';
$string['nogradesyet'] = 'No grades yet';
$string['attemptedcount'] = '{$a->count} of {$a->total} students attempted';
$string['submittedcount'] = '{$a} submitted';
$string['gradedcount'] = '{$a} graded';
$string['needgrading'] = '{$a} need grading';
$string['needgrading_one'] = '1 needs grading';
$string['needgradingattempts'] = '{$a} attempts need grading';
$string['needgradingattempts_one'] = '1 attempt needs grading';

// Details panels.
$string['nothingyet'] = 'There is nothing to show yet.';
$string['noreview'] = 'This quiz does not let you review your attempt at the moment.';
$string['attemptfinished'] = 'Attempt {$a->number}, finished {$a->date}';
$string['reviewattempt'] = 'Review attempt';
$string['question'] = 'Question';
$string['status'] = 'Status';
$string['marks'] = 'Marks';
$string['feedback'] = 'Feedback';
$string['total'] = 'Total marks';
$string['outof'] = '{$a->grade} / {$a->max}';
$string['overallfeedback'] = 'Overall feedback';
$string['gradedonat'] = 'Graded {$a}';
$string['gradedby'] = 'by {$a}';
$string['openassignment'] = 'Open the assignment';
$string['gradebreakdown'] = 'Grade breakdown';
$string['nofeedback'] = 'No feedback was given.';
$string['averageperquestion'] = 'Average mark on each question';
$string['lowquestions'] = 'Questions where the class averages under 50% are marked orange.';
$string['openreport'] = 'Open the quiz results';
$string['participants'] = 'Participants';
$string['needgradinglabel'] = 'Need grading';
$string['gradedlabel'] = 'Graded';
$string['opengrading'] = 'Open the grading table';
