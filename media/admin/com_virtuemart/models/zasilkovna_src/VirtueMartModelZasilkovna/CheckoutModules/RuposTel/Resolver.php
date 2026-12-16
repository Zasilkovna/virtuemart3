<?php

namespace VirtueMartModelZasilkovna\CheckoutModules\RuposTel;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;
use VirtueMartModelZasilkovna\CheckoutModules\AbstractResolver;

class Resolver extends AbstractResolver
{
    public function isDefault() {
        return false;
    }

    public function isActive() {
        return $this->isModuleEnabled('plugin', 'opc') && $this->isModuleEnabled('component', 'com_onepage') && $this->isRuposTelOnepageEnabled();
    }

    private function isRuposTelOnepageEnabled() {
        $q = "SELECT 1 FROM #__onepage_config WHERE config_name='opc_vm_config' AND config_subname = 'disable_op'";
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $db->setQuery($q);
        $obj = $db->loadObject();
        return empty($obj); // checkbox is not checked, meaning OPC is not disabled
    }
}
