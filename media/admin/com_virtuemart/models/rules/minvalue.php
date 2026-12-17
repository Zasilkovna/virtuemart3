<?php
defined('_JEXEC') or die;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormRule;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

/**
 * Class JFormRuleMinvalue
 * rule to validate if the value is greater than or equal to the minimum value
 * with custom error message
 */

class JFormRuleMinvalue extends FormRule
{

    /**
     * @param SimpleXMLElement $element
     * @param $value
     * @param string|null $group
     * @param Registry|null $input
     * @param Form|null $form
     * @return bool
     */
    public function test(SimpleXMLElement $element, $value, $group = null, ?Registry $input = null, ?Form $form = null)
    {
        // Check if the value is empty and the field is not required
        $isRequired = (string) $element['required'] === 'true';
        if (!$isRequired && empty($value)) {
            return true;
        }
        
        // Check if the value is a valid float
        if (filter_var($value, FILTER_VALIDATE_FLOAT) === false) {
            $errorMessage = sprintf(
                Text::_('PLG_VMSHIPMENT_PACKETERY_CONFIG_FIELD_INVALID_FORMAT'),
                Text::_($element['label'])
            );
            $element->addAttribute('message', $errorMessage);

            return false;
        }

        $min = (float) $element['min'];

        // Check if the value is less than the minimum value
        if ($value < $min) {
            $errorMessage = sprintf(
                Text::_('PLG_VMSHIPMENT_PACKETERY_CONFIG_FIELD_MUST_BE_MINIMAL'),
                Text::_($element['label']),
                $min
            );
            $element->addAttribute('message', $errorMessage);

            return false;
        }

        return true;
    }
}
