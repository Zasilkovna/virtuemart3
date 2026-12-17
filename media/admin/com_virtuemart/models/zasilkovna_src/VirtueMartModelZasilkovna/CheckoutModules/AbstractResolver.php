<?php

namespace VirtueMartModelZasilkovna\CheckoutModules;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseDriver;

abstract class AbstractResolver
{
    /** @var string */
    private $dir;

    /** Is related to default checkout.
     * @return bool
     */
    abstract public function isDefault();

    /** Is checkout currently active?
     * @return bool
     */
    abstract public function isActive();

    /** __DIR__ of Resolver
     * @return string
     */
    protected function getDir() {
        if ($this->dir === null) {
            $reflector = new \ReflectionClass(get_class($this));
            $this->dir = dirname($reflector->getFileName());
        }

        return $this->dir;
    }

    /** Returns absolute path to PHTML file representing Packeta box in checkout in delivery method selection section
     * @return string
     */
    public function getTemplate() {
        return $this->getDir() . '/template.phtml';
    }

    /** Returns absolute path to PHTML file representing HTML ending piece after all Packeta boxes in checkout in delivery method selection section
     * @return string
     */
    public function getTailBlock() {
        return $this->getDir() . '/tail-block.phtml';
    }

    /** Returns absolute path to Javascript file representing ending piece after all Packeta boxes in checkout in delivery method selection section
     */
    private function getTailBlockJs(): ?string {
        $path = $this->getDir() . '/tail-block.js';
        if (is_file($path)) {
            return $path;
        }

        return null;
    }

    /**
     * Adds the tail block script to vmJsApi.
     * VirtueMart prints it into #cart-js and runs it again after every AJAX cart update.
     */
    public function addTailBlockJs(): void {
        $path = $this->getTailBlockJs();
        if ($path === null) {
            return;
        }

        \vmJsApi::addJScript('packetery-tail-block', file_get_contents($path));
    }

    /**
     * @param string $type
     * @param string $element
     * @return bool
     */
    protected function isModuleEnabled($type, $element) {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $q = "SELECT enabled FROM #__extensions WHERE element = " . $db->quote($element) . " AND type = " . $db->quote($type);
        $db->setQuery($q);
        $obj = $db->loadObject();
        if (empty($obj)) {
            return false;
        }

        return (int)$obj->enabled === 1;
    }
}
