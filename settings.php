<?php
/**
 * Site switch and the defaults every course starts from.
 *
 * @package local_inlinegrades
 */

use local_inlinegrades\options;

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_inlinegrades', get_string('pluginname', 'local_inlinegrades'));
    $ADMIN->add('localplugins', $settings);

    $str = static fn(string $id): string => get_string($id, 'local_inlinegrades');

    $settings->add(new admin_setting_configcheckbox('local_inlinegrades/active',
        $str('active'), $str('active_desc'), 1));

    $settings->add(new admin_setting_heading('local_inlinegrades/defaults',
        $str('defaults'), $str('defaults_desc')));

    $settings->add(new admin_setting_configcheckbox('local_inlinegrades/enabled',
        $str('enabled'), $str('enabled_desc'), options::FLAGS['enabled']));
    $settings->add(new admin_setting_configselect('local_inlinegrades/placement',
        $str('placement'), '', options::PLACEMENT_BELOW, [
            options::PLACEMENT_BELOW => $str('placement_below'),
            options::PLACEMENT_INLINE => $str('placement_inline'),
        ]));

    foreach (options::GROUPS as $group => $names) {
        $settings->add(new admin_setting_heading("local_inlinegrades/{$group}", $str($group), ''));
        foreach ($names as $name) {
            $settings->add(new admin_setting_configcheckbox("local_inlinegrades/{$name}",
                $str($name), '', options::FLAGS[$name]));
        }
    }

    $settings->add(new admin_setting_heading('local_inlinegrades/people', $str('people'), ''));
    $settings->add(new admin_setting_configcheckbox('local_inlinegrades/teachersummary',
        $str('teachersummary'), $str('teachersummary_desc'), options::FLAGS['teachersummary']));
}
