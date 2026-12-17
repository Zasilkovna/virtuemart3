<?php

declare(strict_types=1);

namespace VirtueMartModelZasilkovna;

use Joomla\CMS\Factory;
use Joomla\CMS\Toolbar\Toolbar;

class AdminToolbar
{
    public static function get(): Toolbar
    {
        if (version_compare(JVERSION, '5.0.0', '>=')) {
            return Factory::getApplication()->getDocument()->getToolbar();
        }

        // In Joomla 4, only Toolbar::getInstance() returns the shared toolbar.
        return Toolbar::getInstance();
    }
}
