<?php
/**
 *
 * Description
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
 * @version $Id: view.html.php 6299 2012-07-25 22:53:11Z Milbo $
 */

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseDriver;
use VirtueMartModelZasilkovna\AdminToolbar;

/** @var VirtueMartModelZasilkovna $zas_model */
$zas_model = VmModel::getModel('zasilkovna');
$zas_model->checkConfiguration();

/**
 * HTML View class for the configuration maintenance
 *
 * @package        VirtueMart
 * @subpackage    Config
 * @author        RickG
 */
class VirtuemartViewZasilkovna extends VmViewAdmin {

    function display($tpl = NULL) {


        if(!class_exists('VmHTML'))
            require(VMPATH_ADMIN . DS . 'helpers' . DS . 'html.php');

        /** @var VirtueMartModelZasilkovna $model */
        $model = VmModel::getModel();

        if(!$model->getConfig(VirtuemartControllerZasilkovna::ZASILKOVNA_LIMITATIONS_REMOVED_NOTICE_DISMISSED, false)) {
            $this->showLimitationsRemovedNotice();
        }

        $this->moduleVersion = VirtueMartModelZasilkovna::VERSION;

        $paymentModel = VmModel::getModel('paymentmethod');
        $payments = $paymentModel->getPayments();
        function cmpPayments($a, $b) {
            return strcmp($a->virtuemart_paymentmethod_id, $b->virtuemart_paymentmethod_id);
        }

        usort($payments, "cmpPayments"); //sort, coz it comes in random order
        $this->paymentMethods = $payments;

        /** @var VirtueMartModelZasilkovna_orders $ordersModel */
        $ordersModel = VmModel::getModel('zasilkovna_orders');

        $orderStatusModel = VmModel::getModel('orderstatus');
        $orderStates = $orderStatusModel->getOrderStatusList();
        
        $orderStatusOptions[] = HTMLHelper::_('select.option', null, Text::_('PLG_VMSHIPMENT_PACKETERY_SELECT_ORDER_STATUS'));
        foreach($orderStates as $orderState) {
            $orderStatusOptions[] = HTMLHelper::_('select.option', $orderState->order_status_code, Text::_($orderState->order_status_name));
        }

        $this->SetViewTitle('ORDER');


        ToolbarHelper::title(Text::_('COM_VIRTUEMART_CONFIG'), 'head vm_config_48');


        $mainframe = Factory::getApplication();

        $this->setLayout('default');


        $this->lists['state_list'] = $this->renderOrderstatesList();

        $ordersModel->setPaginationLimits(true);
        
        $shipping_method_selectec_id = $mainframe->getInput()->getInt('order_exported', 0);
        $orderslist = $ordersModel->getOrdersListByShipment($shipping_method_selectec_id);

        $this->orderStatusOptions = $orderStatusOptions;

        /*
         * UpdateStatus removed from the toolbar; don't understand how this was intented to work but
         * the order ID's aren't properly passed. Might be readded later; the controller needs to handle
         * the arguments.
         */

        /* Toolbar */
        ToolbarHelper::save('updateAndExportZasilkovnaOrders', 'CSV');
        /** @var VirtueMartModelZasilkovna $zas_model */
        $zas_model = VmModel::getModel('zasilkovna');

        $this->media_url = $zas_model->_media_url;
        $this->showConsignPassword = ((int)$zas_model->getConfig('zasilkovna_show_consign_password', 0) === 1);

        ToolbarHelper::save('submitToZasilkovna', Text::_('PLG_VMSHIPMENT_PACKETERY_SUBMIT_ORDERS_TO_ZASILKOVNA'));
        AdminToolbar::get()
            ->standardButton('copy', Text::_('PLG_VMSHIPMENT_PACKETERY_DO_PRINT_LABELS'), 'printLabels');

        /* Assign the data */
        $this->orderslist = $orderslist;
        $this->pagination = $ordersModel->getPagination();

        $this->shipmentSelect = $this->renderShipmentsList();
        $model->raiseErrors($mainframe);
        parent::display($tpl);
    }

    public function renderOrderstatesList() {
        $orderstates = Factory::getApplication()->getInput()->getString('order_status_code', '');

        $query = 'SELECT `order_status_code` as value, `order_status_name` as text
			FROM `#__virtuemart_orderstates`
			WHERE published=1 ';
        $db = Factory::getContainer()->get(DatabaseDriver::class);
        $db->setQuery($query);
        $list = $db->loadObjectList();

        return VmHTML::select('order_status_code', $list, $orderstates, 'class="inputbox" onchange="resetTaskAndSubmitForm(this.form);"');
    }

    public function renderShipmentsList()
    {
        $selected_shipment = (int)Factory::getApplication()->getInput()->get('order_exported');

        $objList = array();
        $allObj = new stdClass;
        $allObj->value = VirtueMartModelZasilkovna_orders::NOT_EXPORTED;
        $allObj->text = Text::_('PLG_VMSHIPMENT_PACKETERY_DROPDOWN_NOT_EXPORTED');
        $objList[] = $allObj;
        $zasObj = new stdClass;
        $zasObj->value = VirtueMartModelZasilkovna_orders::EXPORTED;
        $zasObj->text = Text::_('PLG_VMSHIPMENT_PACKETERY_DROPDOWN_EXPORTED');
        $objList[] = $zasObj;

        return VmHTML::select('order_exported', $objList, $selected_shipment, 'class="inputbox" onchange="resetTaskAndSubmitForm(this.form);"');
    }

    /**
     * @return void
     */
    private function showLimitationsRemovedNotice()
    {
        $readmeDeprecationUrl = sprintf(
            'https://github.com/Zasilkovna/virtuemart3/blob/master/README.md%s',
            Text::_('PLG_VMSHIPMENT_PACKETERY_PAYMENT_SHIPMENT_RESTRICTION_DEPRECATION_README_URL_ANCHOR')
        );

        $dismissUrl = Uri::base(true) . '/index.php?option=com_virtuemart&view=zasilkovna&task=dismissLimitationsRemovedNotice';
        $dismissButtonHtml = sprintf(
            '<a class="btn btn-warning" href="%s">%s</a>',
            $dismissUrl,
            Text::_('PLG_VMSHIPMENT_PACKETERY_PAYMENT_SHIPMENT_RESTRICTION_DEPRECATION_DISMISS')
        );

        $limitationsRemovedMessageHtml = sprintf(
            Text::_('PLG_VMSHIPMENT_PACKETERY_PAYMENT_SHIPMENT_RESTRICTION_DEPRECATION'),
            sprintf('<a href="%s" target="_blank">', $readmeDeprecationUrl),
            '</a>'
        );

        $fullFlashMessage = sprintf('%s<br>%s', $limitationsRemovedMessageHtml, $dismissButtonHtml);

        /** @var \Joomla\CMS\Application\CMSApplication $app */
        $app = Factory::getApplication();
        $app->enqueueMessage($fullFlashMessage, \VirtueMartModelZasilkovna\FlashMessage::TYPE_NOTICE);
    }
}
