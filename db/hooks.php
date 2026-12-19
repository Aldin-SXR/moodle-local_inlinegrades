<?php
/**
 * Hook callbacks.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

$callbacks = [
    [
        'hook' => \core\hook\output\before_footer_html_generation::class,
        'callback' => [\local_inlinegrades\hook_callbacks::class, 'before_footer_html_generation'],
    ],
];
