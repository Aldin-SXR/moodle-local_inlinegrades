<?php
/**
 * A course's own choice of what to show on its page.
 *
 * @package local_inlinegrades
 */

namespace local_inlinegrades\form;

use local_inlinegrades\options;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

class course_form extends \moodleform {

    protected function definition(): void {
        $form = $this->_form;
        $str = static fn(string $id): string => get_string($id, 'local_inlinegrades');

        $form->addElement('hidden', 'id', $this->_customdata['courseid']);
        $form->setType('id', PARAM_INT);

        $form->addElement('advcheckbox', 'enabled', $str('enabled'), $str('enabled_course'));
        $form->addHelpButton('enabled', 'enabled', 'local_inlinegrades');

        $form->addElement('select', 'placement', $str('placement'), [
            options::PLACEMENT_BELOW => $str('placement_below'),
            options::PLACEMENT_INLINE => $str('placement_inline'),
        ]);
        $form->hideIf('placement', 'enabled');

        foreach (options::GROUPS as $group => $names) {
            $label = $str($group);
            foreach ($names as $name) {
                $form->addElement('advcheckbox', $name, $label, $str($name));
                $form->hideIf($name, 'enabled');
                $label = '';
            }
            if ($group !== 'summary') {
                $form->addHelpButton($names[0], $group, 'local_inlinegrades');
            }
        }

        $form->addElement('advcheckbox', 'teachersummary', $str('people'), $str('teachersummary'));
        $form->hideIf('teachersummary', 'enabled');

        $this->add_action_buttons();
    }
}
