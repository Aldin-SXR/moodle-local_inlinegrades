<?php
/**
 * Event observers.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\course_deleted',
        'callback' => '\local_inlinegrades\observer::course_deleted',
    ],
];
