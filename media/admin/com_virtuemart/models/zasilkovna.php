<?php
/**
 * @package Zasilkovna
 * @author Zasilkovna
 * @link http://www.zasilkovna.cz
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseDriver;

if(!class_exists('plgVmShipmentZasilkovna')) require_once VMPATH_ROOT . '/plugins/vmshipment/zasilkovna/zasilkovna.php';

/**
 * Class VirtueMartModelZasilkovna
 */
class VirtueMartModelZasilkovna extends VmModel
{
    const VERSION = '1.6.0';
    const PLG_NAME = 'zasilkovna';

    const MAX_WEIGHT_DEFAULT = 5;
    const PRICE_DEFAULT = 100;

    CONST PACKETA_WSDL = 'http://www.zasilkovna.cz/api/soap-php-bugfix.wsdl';

    public $api_key;

    protected $config;

    public $_media_url = "";

    private $_db_table_name = VirtueMartModelZasilkovna\Order\Repository::PACKETERY_ORDER_TABLE_NAME;

    public $errors = array();

    /** @var \VirtueMartModelZasilkovna\Carrier\Repository */
    private $carrierRepository;

    /** @var \VirtueMartModelZasilkovna\Carrier\Downloader */
    private $carrierDownloader;

    /**
     * VirtueMartModelZasilkovna constructor.
     * @throws Exception
     */
    public function __construct()
    {
        $language = Factory::getApplication()->getLanguage();
        $language->load('plg_vmshipment_zasilkovna', JPATH_ADMINISTRATOR, NULL, true);
        $language->load('plg_vmshipment_zasilkovna', JPATH_SITE, NULL, true);

        $this->config = $this->loadConfig();

        $this->api_pass = isset($this->config['zasilkovna_api_pass']) ? $this->config['zasilkovna_api_pass'] : '';
        $this->api_key = isset($this->config['zasilkovna_api_pass']) ? substr($this->config['zasilkovna_api_pass'], 0, 16) : '';
        $this->_media_url = Uri::root(true) . "/media/com_zasilkovna/media/";

        $this->carrierRepository = new \VirtueMartModelZasilkovna\Carrier\Repository();
        $this->carrierDownloader = new \VirtueMartModelZasilkovna\Carrier\Downloader($this->api_key);

        parent::__construct();
    }


    /**
     * Retrieve database configuration value by forward slash separated path, which corresponds to the config fields
     * e.g. config field with name='section[fieldset][value]' can be accessed with path 'section/fieldset/value'
     * returns default value if config value is not found
     *
     * @param string $path Path to config
     * @param mixed|null $default Default value
     * @return mixed|null Config value, or $default if the path does not exist
     */
    public function getConfig($path, $default = NULL){
        $path = explode('/', $path);
        $conf = $this->config;
        foreach ($path as $s){
            if( isset( $conf[$s] ) )$conf = $conf[$s];
            else return $default;
        }
        return $conf;
    }

    /**
     * Returns NULL when the default weight is not set
     */
    public function getDefaultWeight(): ?float
    {
        $value = $this->getConfig('zasilkovna_default_weight', '');

        return $value === '' ? null : (float) $value;
    }

    /**
     * Loads configuration from the database and returns it as an array
     *
     * @return array|null configuration
     */
    public function loadConfig()
    {
        $q = "SELECT custom_data FROM #__extensions WHERE element='zasilkovna'";
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $db->setQuery($q);
        $obj = $db->loadObject();
        return unserialize($obj->custom_data);
    }

    /**
     * @param array $data
     */
    public function updateConfig($data)
    {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $q = "UPDATE #__extensions SET custom_data='" . $db->escape(serialize($data)) . "' WHERE element='zasilkovna'";
        $db->setQuery($q);
        $db->execute();
    }

    /**
     * @return null|int
     */
    public function getExtensionId()
    {
        $q = "SELECT MAX(extension_id) as extension_id FROM #__extensions WHERE element='zasilkovna'";
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $db->setQuery($q);
        $obj = $db->loadObject();

        return $obj->extension_id;
    }

    /**
     * Returns model's table name
     * @return string
     */
    public function getDbTableName()
    {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        return $db->escape($this->_db_table_name);
    }

    /**
     * @return array
     */
    public function getShipmentMethodIds()
    {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $q = "SELECT virtuemart_shipmentmethod_id FROM #__virtuemart_shipmentmethods WHERE shipment_element = '" . $db->escape(self::PLG_NAME) . "'";
        $db->setQuery($q);
        $objList = $db->loadObjectList();
        $list = array();
        foreach($objList as $obj) {
            $list[] = $obj->virtuemart_shipmentmethod_id;
        }

        return $list;
    }

    /**
     * @param $ids
     * @param int $value
     */
    public function publishShipmentMethods($ids, $value = 1)
    {
        if (empty($ids)) {
            return;
        }

        $shipmentMethodIds = [];
        foreach ($ids as $shipmentMethodId) {
            $shipmentMethodIds[] = (int)$shipmentMethodId;
        }

        $imploded = implode(',', $shipmentMethodIds);
        $q = "UPDATE #__virtuemart_shipmentmethods SET published = ".(int)$value." WHERE virtuemart_shipmentmethod_id IN ($imploded)";
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $db->setQuery($q);
        $db->execute();
    }

    /**
     * @param $currency_id
     * @return mixed
     */
    public function getCurrencyCode($currency_id)
    {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $q = 'SELECT   `currency_code_3` FROM `#__virtuemart_currencies` WHERE `virtuemart_currency_id`=' . (int)$currency_id;
        $db->setQuery($q);

        return $db->loadResult();
    }

    /**
     * @return bool
     */
    public function checkConfiguration()
    {
        $key = $this->api_key;

        if(!$key) {
            $this->errors[] = Text::_('PLG_VMSHIPMENT_PACKETERY_API_KEY_NOT_SET');

            return false;
        }
        if(!$this->httpAccessMethod()) {
            $this->errors[] = 'cannot load curl or url_fopen';

            return false;
        }

        return true;
    }

    /**
     * @return bool
     */
    private function httpAccessMethod()
    {
        if(extension_loaded('curl')) return true;
        if(ini_get('allow_url_fopen')) return true;

        return false;

    }

    /**
     * @return int
     */
    public function getTotalUsableCarriersCount() {
        return $this->carrierRepository->getTotalUsableCarriersCount();
    }

    /**
     * @return string
     */
    public function getLastCarriersUpdateTimeFormatted() {
        $config = $this->loadConfig();
        $time = null;
        if (isset($config['carriers_updated_at'])) {
            $time = $config['carriers_updated_at'];
        }

        if (!$time) {
            return Text::_('PLG_VMSHIPMENT_PACKETERY_NEVER');
        }

        $timeInstance = \DateTime::createFromFormat(\DateTime::ATOM, $time);
        return $timeInstance->format(Text::_('PLG_VMSHIPMENT_PACKETERY_DATETIME_FORMAT'));
    }

    /**
     * @return void
     */
    public function updateCarriers()
    {
        $language = Factory::getApplication()->getLanguage();
        $language2code = substr($language->getTag(), 0, 2);
        try {
            $carriers = $this->carrierDownloader->run($language2code);
        } catch (\VirtueMartModelZasilkovna\Carrier\DownloadException $e) {
            $this->errors[] = $e->getMessage();

            return;
        }

        $this->saveCarriers($carriers);
    }

    /**
     * @param array $carriers
     * @return void
     */
    private function saveCarriers(array $carriers) {

        $carrierIdsToDelete = $this->carrierRepository->getAllActiveCarrierIds();
        foreach ($carriers as $carrier) {
            unset($carrierIdsToDelete[$carrier['id']]);

            $data = [
                'id' => $carrier['id'],
                'name' => $carrier['name'],
                'is_pickup_points' => $this->transformStringBool($carrier['pickupPoints']),
                'has_carrier_direct_label' => $this->transformStringBool($carrier['apiAllowed']),
                'separate_house_number' => $this->transformStringBool($carrier['separateHouseNumber']),
                'customs_declarations' => $this->transformStringBool($carrier['customsDeclarations']),
                'requires_email' => $this->transformStringBool($carrier['requiresEmail']),
                'requires_phone' => $this->transformStringBool($carrier['requiresPhone']),
                'requires_size' => $this->transformStringBool($carrier['requiresSize']),
                'disallows_cod' => $this->transformStringBool($carrier['disallowsCod']),
                'country' => $carrier['country'],
                'currency' => $carrier['currency'],
                'max_weight' => $carrier['maxWeight'],
                'deleted' => 0,
            ];

            $this->carrierRepository->insertUpdateCarrier($data);
        }

        $this->carrierRepository->setCarriersDeleted($carrierIdsToDelete);

        $config = $this->loadConfig();
        $config['carriers_updated_at'] = (new \DateTime())->format(\DateTime::ATOM);
        $this->updateConfig($config);
    }

    /**
     * @param string $value
     * @return bool
     */
    private function transformStringBool($value) {
        return !((string)$value === 'false');
    }

    /**
     * Shows errors in module administration
     * @param \Joomla\CMS\Application\AdministratorApplication $app
     * @return void
     */
    public function raiseErrors(\Joomla\CMS\Application\AdministratorApplication $app)
    {
        foreach($this->errors as $error) {
            $app->enqueueMessage($error, 'warning');
        }
    }

    /**
     * @param int $shipmentMethodId
     * @return \VirtueMartModelZasilkovna\ShipmentMethod
     */
    public function getPacketeryShipmentMethod($shipmentMethodId)
    {
        $model = \VmModel::getModel('shipmentmethod');
        $shipment = $model->getShipment($shipmentMethodId);

        return \VirtueMartModelZasilkovna\ShipmentMethod::fromRandom($shipment);
    }

    /**
     * @param int|null $shipmentMethodId
     * @param bool $isPickupPoints
     * @return array
     */
    public function getAvailableCarriersByShipmentId($shipmentMethodId, $isPickupPoints)
    {
        if (!$shipmentMethodId) {
            return [];
        }

        $carriers = $this->carrierRepository->getActiveCarriersForPublishedCountries($isPickupPoints);

        return $this->filterCarriersByShipmentMethod($carriers, $shipmentMethodId);
    }

    /**
     * Filters given carriers by countries allowed by the shipment method
     *
     * @param array $carriers
     * @param int $shipmentMethodId
     * @return array
     */
    public function filterCarriersByShipmentMethod($carriers, $shipmentMethodId)
    {
        $method = $this->getPacketeryShipmentMethod($shipmentMethodId);
        $countries = $method->getAllowedCountries();
        $blockingCountries = $method->getBlockingCountries();

        if (empty($countries)) {
            $filteredCarriers = array_filter($carriers,
                static function ($carrier) use ($blockingCountries) {
                    // intentional type unsafe comparison, handles both string (PHP < 8.1) and int (PHP >= 8.1) returned from DB
                    return !in_array($carrier['vm_country'], $blockingCountries, false);
                });
        } else {
            $allowedCountries = array_diff($countries, $blockingCountries);
            $filteredCarriers = array_filter($carriers,
                static function ($carrier) use ($allowedCountries) {
                    // intentional type unsafe comparison, handles both string (PHP < 8.1) and int (PHP >= 8.1) returned from db
                    return in_array($carrier['vm_country'], $allowedCountries, false);
                });
        }

        return $filteredCarriers;
    }
}
