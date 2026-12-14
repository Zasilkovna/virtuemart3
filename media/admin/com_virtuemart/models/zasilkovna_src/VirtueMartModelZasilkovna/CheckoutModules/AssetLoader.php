<?php

declare(strict_types=1);

namespace VirtueMartModelZasilkovna\CheckoutModules;

use Joomla\CMS\Document\Document;
use Joomla\CMS\Uri\Uri;

class AssetLoader
{
    private const ASSET_PREFIX = 'plg_vmshipment_zasilkovna.';
    private const MEDIA_DIR = '/media/com_zasilkovna/media/';
    private const PACKETA_LIBRARY_URL = 'https://widget.packeta.com/v6/www/js/library.js';

    public function load(Document $document): void
    {
        $webAssetManager = $document->getWebAssetManager();
        $webAssetManager->registerAndUseStyle(self::ASSET_PREFIX . 'checkout', $this->getMediaUrl('css/packetery.css'));

        // async, so the page does not wait; loaded on every checkout page, as an AJAX update cannot add it to the head
        $webAssetManager->registerAndUseScript(
            self::ASSET_PREFIX . 'packeta-library',
            self::PACKETA_LIBRARY_URL,
            ['version' => false],
            ['async' => true]
        );

        $webAssetManager->registerAndUseScript(
            self::ASSET_PREFIX . 'widget',
            $this->getMediaUrl('js/widget.js'),
            [],
            ['defer' => true],
            ['jquery']
        );
    }

    private function getMediaUrl(string $file): string
    {
        $modifiedTime = filemtime(JPATH_SITE . self::MEDIA_DIR . $file);

        // Keep "?v=": without a query, WebAssetManager resolves the path again and the URL becomes "//media/…".
        return Uri::root(true) . self::MEDIA_DIR . "{$file}?v={$modifiedTime}";
    }
}
