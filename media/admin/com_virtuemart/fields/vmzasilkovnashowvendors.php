<?php

use Joomla\CMS\Form\Field\HiddenField;
use VirtueMartModelZasilkovna\ShipmentMethod;

defined('_JEXEC') or die('Restricted access');

class JFormFieldVmZasilkovnaShowVendors extends HiddenField
{

    protected $type = 'ShowVendors';

    /**
     * @param SimpleXMLElement $element
     * @param mixed $value
     * @param string|null $group
     * @return bool
     */
    public function setup(SimpleXMLElement $element, $value, $group = null)
    {
        $result = parent::setup($element, $value, $group);
        $this->value = (int) $this->shouldShowVendors();

        return $result;
    }

    /**
     * @return bool
     * @throws Exception
     */
    private function shouldShowVendors()
    {
        /** @var VirtueMartModelZasilkovna $model */
        $model = VmModel::getModel('zasilkovna');
        return $model->getPacketeryShipmentMethod(ShipmentMethod::getShipmentMethodIdFromGet())->needsVendors();
    }
}
