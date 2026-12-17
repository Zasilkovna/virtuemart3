<?php
/**
 *
 * Config controller
 *
 * @package    VirtueMart
 * @subpackage Config
 * @author RickG
 * @link http://www.virtuemart.net
 * @copyright Copyright (c) 2004 - 2010 VirtueMart Team. All rights reserved.
 * @license http://www.gnu.org/copyleft/gpl.html GNU/GPL, see LICENSE.php
 * VirtueMart is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 * @version $Id: config.php 6188 2012-06-29 09:38:30Z Milbo $
 */

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseDriver;
use VirtueMartModelZasilkovna\FlashMessage;
use VirtueMartModelZasilkovna\Order\DefaultWeight;

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die('Restricted access');

if(!class_exists('plgVmShipmentZasilkovna')) require_once VMPATH_ROOT . '/plugins/vmshipment/zasilkovna/zasilkovna.php';

use VirtueMartModelZasilkovna\Label;

/**
 * Class VirtuemartControllerZasilkovna
 * @property $redirectPath
 */
class VirtuemartControllerZasilkovna extends VmController
{
    const ZASILKOVNA_LIMITATIONS_REMOVED_NOTICE_DISMISSED = 'zasilkovna_limitations_removed_notice_dismissed';

    /** @var \VirtueMartModelZasilkovna\Order\Detail */
    private $orderDetail;

    /** @var VirtueMartModelZasilkovna_orders $zasOrdersModel */
    private $zasOrdersModel;

    public function __construct()
    {
        parent::__construct();
        $this->orderDetail = new \VirtueMartModelZasilkovna\Order\Detail();
        $this->zasOrdersModel = VmModel::getModel('zasilkovna_orders');
    }

    /**
     * Updates carriers.
     */
    public function updateCarriers()
    {
        /** @var VirtueMartModelZasilkovna $model */
        $model = VmModel::getModel('zasilkovna');
        $message = null;

        $model->updateCarriers();
        $model->raiseErrors(Factory::getApplication());
        
        if (empty($model->errors)) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_CARRIERS_UPDATED'), FlashMessage::TYPE_MESSAGE);
        }

        $this->setRedirectWithMessage($this->redirectPath, $message);
    }

    /**
     * Handle the save task.
     * @param int $data
     * @throws Exception
     */
    public function save($data = 0)
    {
        vRequest::vmCheckToken();
        $data = vRequest::getPost();
        $message = null;

        /** @var VirtueMartModelZasilkovna $model */
        $model = VmModel::getModel('zasilkovna');
        $currentData = $model->loadConfig();
        $defaultWeight = DefaultWeight::normalize(
            isset($data['zasilkovna_default_weight']) ? (string) $data['zasilkovna_default_weight'] : ''
        );
        $defaultWeightError = DefaultWeight::validate($defaultWeight);

        if (strlen($data['zasilkovna_api_pass']) !== 32) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_API_PASS_INVALID'), FlashMessage::TYPE_ERROR);
        } elseif ($defaultWeightError !== null) {
            $message = new FlashMessage(Text::_($defaultWeightError), FlashMessage::TYPE_ERROR);
        } else {
            $data['zasilkovna_default_weight'] = DefaultWeight::format($defaultWeight);
            $model->updateConfig(array_replace_recursive($currentData, $data));
        }

        $redir = 'index.php?option=com_virtuemart';
        $app = Factory::getApplication();
        if ($app->getInput()->getString('task') === 'apply') {
            $redir = $this->redirectPath;
        }
        $this->updateZasilkovnaOrders();
        $this->setRedirectWithMessage($redir, $message);
    }

    /**
     * Save change packets info to zasilkovna plugin db.
     */
    public function updateZasilkovnaOrders()
    {
        $this->zasOrdersModel->updateOrders($_POST['orders']);
    }

    /**
     * Export orders to csv.
     */
    public function exportZasilkovnaOrders()
    {
        $this->zasOrdersModel->exportToCSV($this->getExportOrders());
    }

    /**
     * Update and export orders to csv.
     */
    public function updateAndExportZasilkovnaOrders()
    {
        $this->updateZasilkovnaOrders();
        $this->exportZasilkovnaOrders();
        $this->setRedirect($this->redirectPath);
    }

    public function printLabels()
    {
        $postData = vRequest::getPost();

        $packetIds = [];
        if (isset($postData['printLabels'])) {
            $packetIds = $postData['printLabels'];
        }

        $fromOrderDetail = false;
        if (!empty($postData['virtuemart_order_id'])) {
            $redirectPathToDetail = sprintf(
                '%sindex.php?option=com_virtuemart&view=orders&task=edit&virtuemart_order_id=%s',
                Uri::base(false),
                $postData['virtuemart_order_id']
            );
            $fromOrderDetail = true;
        }

        $isCarrierLabel = strpos($postData['print_type'], 'carriers_') === 0;

        if (!empty($postData['print_type'])) {
            /** @var VirtueMartModelZasilkovna $model */
            $model = VmModel::getModel('zasilkovna');
            $config = $model->loadConfig();
            $configKey = $isCarrierLabel ? Label\Format::LAST_CARRIER_LABEL_FORMAT : Label\Format::LAST_LABEL_FORMAT;
            $config[$configKey] = $postData['print_type'];
            $model->updateConfig($config);
        }

        if ($isCarrierLabel) {
            $format = str_replace(['carriers_', '_'], ['', ' '], $postData['print_type']);
            $result = $this->zasOrdersModel->printCarrierLabels(
                $packetIds,
                new Label\Format($format),
                (int)$postData['label_first_page_skip']
            );
            if ($fromOrderDetail === true) {
                $result = $this->zasOrdersModel->printPacketaLabels(
                    $packetIds,
                    new Label\Format($format),
                    (int)$postData['label_first_page_skip'],
                    $fromOrderDetail
                );
            }
        } else {
            $format = str_replace('_', ' ', $postData['print_type']);
            $result = $this->zasOrdersModel->printPacketaLabels(
                $packetIds,
                new Label\Format($format),
                (int)$postData['label_first_page_skip']
            );
        }

        $app = Factory::getApplication();
        foreach ($result as $error) {
            $app->enqueueMessage($error, 'warning');
        }

        $this->setRedirect($fromOrderDetail ? $redirectPathToDetail : $this->redirectPath);
    }

    /**
     * Cancel order.
     */
    public function cancelOrderSubmitToZasilkovna()
    {
        $this->zasOrdersModel->cancelOrderSubmitToZasilkovna($_GET['cancel_order_id']);

        // Create message content.
        $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_ORDER_SUBMIT_CANCELED'), FlashMessage::TYPE_MESSAGE);

        $this->setRedirectWithMessage($this->redirectPath, $message);
    }

    public function submitToZasilkovna()
    {
        $this->updateZasilkovnaOrders();
        $exportOrders = $this->getExportOrders();
        $result = $this->zasOrdersModel->submitToZasilkovna($exportOrders);
        $exportedOrders = $result['exported'];
        $failedOrders = $result['failed'];
        $message = null;

        if (count($exportOrders) === 0) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_NO_ORDERS_SELECTED'), FlashMessage::TYPE_ERROR);
        } elseif (count($exportOrders) === count($exportedOrders)) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_ALL_ORDERS_SUBMITTED'), FlashMessage::TYPE_MESSAGE);
        } else {
            $app = Factory::getApplication();
            $app->enqueueMessage(
                sprintf(
                    '%s: %s. %s: (%s):',
                    Text::_('PLG_VMSHIPMENT_PACKETERY_SUBMITTED_ORDERS'),
                    count($exportedOrders),
                    Text::_('PLG_VMSHIPMENT_PACKETERY_NOT_SUBMITTED_ORDERS'),
                    count($failedOrders)
                ),
                'warning'
            );
            foreach ($failedOrders as $failedOrder) {
                $app->enqueueMessage($failedOrder['order_number'] . ": " . $failedOrder['message'], 'warning');
            }
        }

        $this->setRedirectWithMessage($this->redirectPath, $message);
    }

    /**
     * Overwrite the remove task
     * Removing config is forbidden.
     * @author Max Milbers
     */
    public function remove()
    {
        $message = new FlashMessage(Text::_('COM_VIRTUEMART_ERROR_CONFIGS_COULD_NOT_BE_DELETED'), FlashMessage::TYPE_MESSAGE);
        $this->setRedirectWithMessage($this->redirectPath, $message);
    }

    /**
     * @param $redirectPath
     * @param FlashMessage|null $message
     * @return void
     */
    public function setRedirectWithMessage($redirectPath, FlashMessage $message = null)
    {
        $this->setRedirect(
            $redirectPath,
            $message ? $message->getMessage() : null,
            $message ? $message->getType() : null);
    }

    /**
     * @return void
     */
    public function updatePacketeryOrderDetail()
    {
        vRequest::vmCheckToken();
        $formData = vRequest::getPost();
        $message = null;
        $redirectPath = sprintf(
            '%sindex.php?option=com_virtuemart&view=orders&task=edit&virtuemart_order_id=%s',
            Uri::base(false),
            $formData['virtuemart_order_id']
        );

        $validationReport = $this->orderDetail->validateFormData($formData);
        $app = Factory::getApplication();
        if (!$validationReport->isValid()) {
            foreach ($validationReport->getErrors() as $error) {
                $app->enqueueMessage($error, 'warning');
            }
            $this->setRedirectWithMessage($redirectPath);

            return;
        }

        $this->zasOrdersModel->updateOrderDetail($formData);

        if (empty($zasOrdersModel->errors)) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_ORDER_DETAILS_UPDATED'),
                FlashMessage::TYPE_MESSAGE);
        } else {
            foreach ($zasOrdersModel->errors as $error) {
                $app->enqueueMessage($error, 'warning');
            }
        }

        $this->setRedirectWithMessage($redirectPath, $message);
    }

    /**
     * @return void
     */
    public function dismissLimitationsRemovedNotice()
    {
        /** @var VirtueMartModelZasilkovna $model */
        $model = VmModel::getModel('zasilkovna');
        $config = $model->loadConfig();

        // Guards a config value false set outside the admin; the admin only writes true.
        if (!isset($config[self::ZASILKOVNA_LIMITATIONS_REMOVED_NOTICE_DISMISSED]) || $config[self::ZASILKOVNA_LIMITATIONS_REMOVED_NOTICE_DISMISSED] === false) {
            $config[self::ZASILKOVNA_LIMITATIONS_REMOVED_NOTICE_DISMISSED] = true;
            $model->updateConfig($config);
        }

        $this->setRedirect($this->redirectPath);
    }

    /**
     * @return array
     */
    private function getExportOrders()
    {
        return isset($_POST['exportOrders']) && is_array($_POST['exportOrders']) ? $_POST['exportOrders'] : [];
    }

    private function isPluginEnabled()
    {
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $query = $db->getQuery(true)
            ->select('enabled')
            ->from('#__extensions')
            ->where("element = 'zasilkovna'")
            ->where("type = 'plugin'");
        $db->setQuery($query);

        return (bool) $db->loadResult();
    }

    public function display($cachable = false, $urlparams = false)
    {
        if (!$this->isPluginEnabled()) {
            $extensionManagerUrl = 'index.php?option=com_installer&view=manage&filter[search]=zasilkovna';
            $messageText = sprintf(
                Text::_('PLG_VMSHIPMENT_PACKETERY_PLUGIN_DISABLED'),
                '<a href="' . $extensionManagerUrl . '">',
                '</a>'
            );
            $message = new FlashMessage($messageText, FlashMessage::TYPE_ERROR);
            $this->setRedirectWithMessage('index.php?option=com_virtuemart&view=virtuemart', $message);
            return $this;
        }

        return parent::display($cachable, $urlparams);
    }

    /**
     * called by URL like administrator/index.php?option=com_virtuemart&view=zasilkovna&task=submitPacket&virtuemart_order_id=123
     */
    public function submitPacket()
    {
        $getParams = vRequest::getGet() ;
        $orderRepository = new VirtueMartModelZasilkovna\Order\Repository();

        $vmOrderId = isset($getParams['virtuemart_order_id']) ? (int) $getParams['virtuemart_order_id'] : null;

        if (!$vmOrderId) {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_INVALID_ORDER_ID'), FlashMessage::TYPE_WARNING);
            $this->setRedirectWithMessage($this->redirectPath, $message);
            return;
        }
         
        try {
            /** @var VirtueMartModelZasilkovna\Order\Order $order */
            $order =  $orderRepository->getOrderByVmOrderId($vmOrderId);
        } catch (\InvalidArgumentException $e) {
            $message = new FlashMessage(
                sprintf(Text::_('PLG_VMSHIPMENT_PACKETERY_ORDER_NOT_FOUND'), $getParams['virtuemart_order_id']),
                FlashMessage::TYPE_WARNING
            );
            $this->setRedirectWithMessage($this->redirectPath, $message);
            return;
        }

        $result = $this->zasOrdersModel->submitToZasilkovna([$order->getOrderNumber()]);

        $failedOrders = $result['failed'];

        if (!empty($failedOrders)) {
            $messageText = Text::_('PLG_VMSHIPMENT_PACKETERY_ORDER_SUBMIT_FAILED') . '<br>' . $failedOrders[0]['message'];
            $message = new FlashMessage($messageText, FlashMessage::TYPE_WARNING);
        } else {
            $message = new FlashMessage(Text::_('PLG_VMSHIPMENT_PACKETERY_ORDER_SUBMIT_SUCCESS'), FlashMessage::TYPE_MESSAGE);
        }
        $redirectPath = sprintf(
            '%sindex.php?option=com_virtuemart&view=orders&task=edit&virtuemart_order_id=%s',
            Uri::base(false),
            $vmOrderId
        );

        $this->setRedirectWithMessage($redirectPath, $message);
    }
}
