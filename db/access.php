<?php
/**
 * Capability definitions.
 *
 * @package local_inlinegrades
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    // Change how a course shows grades on its page.
    'local/inlinegrades:manage' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes' => ['editingteacher' => CAP_ALLOW, 'manager' => CAP_ALLOW],
        'clonepermissionsfrom' => 'moodle/course:update',
    ],
];
