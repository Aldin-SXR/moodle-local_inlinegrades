<?php
/**
 * Web services the course page calls.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'local_inlinegrades_get_summaries' => [
        'classname' => \local_inlinegrades\external\get_summaries::class,
        'description' => 'The grade summary to show under each quiz and assignment of a course, for the current user.',
        'type' => 'read',
        'ajax' => true,
    ],
    'local_inlinegrades_get_details' => [
        'classname' => \local_inlinegrades\external\get_details::class,
        'description' => 'The grade details of one quiz or assignment, for the current user.',
        'type' => 'read',
        'ajax' => true,
    ],
];
