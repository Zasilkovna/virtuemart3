<?php

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use VirtueMartModelZasilkovna\AdminToolbar;
use VirtueMartModelZasilkovna\Box\Renderer;
use VirtueMartModelZasilkovna\Order\Detail;

defined('_JEXEC') || die('Restricted access');

/** @var VirtueMartModelZasilkovna $model */
$model = VmModel::getModel('zasilkovna');

$renderer = new Renderer();
$renderer->setTemplate(Detail::TEMPLATES_DIR . DS . 'card.php');

$buttonHtml = '<button onclick="Joomla.submitbutton(\'apply\');" class="btn btn-small button-apply btn-success"><span class="icon-apply icon-white" aria-hidden="true"></span> ' .
    Text::_('Save') . '</button>';
AdminToolbar::get()->prependButton('Custom', $buttonHtml, 'applyZas');
?>

<?php
ob_start();
?>
<!-- base configuration part -->
<table class="admintable">
    <tr>
        <th class="align-top">
            <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_API_PASS'); ?>
        </th>
        <td class="pb-10 pl-3">
            <?php echo VmHTML::input('zasilkovna_api_pass', $model->getConfig('zasilkovna_api_pass')); ?><br>
            <?php echo Text::sprintf('PLG_VMSHIPMENT_PACKETERY_FIND_API_PASS_IN_CS', '<a href="https://client.packeta.com/support" target="_blank">','</a>'); ?><br>
            <?php echo Text::sprintf('PLG_VMSHIPMENT_PACKETERY_NO_ACCOUNT_REGISTER_HERE','<a href="https://client.packeta.com/registration" target=\"_blank\">', '</a>'); ?>
        </td>
    </tr>
    <tr>
        <th class="align-top">
            <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_ESHOP_LABEL')?>
        </th>
        <td class="pb-10 pl-3">
            <?php echo VmHTML::input('zasilkovna_eshop_label', $model->getConfig('zasilkovna_eshop_label')); ?><br>
            <?php echo Text::sprintf(
                'PLG_VMSHIPMENT_PACKETERY_ESHOP_LABEL_DESC',
                '<a href="https://client.packeta.com" target="_blank">',
                '</a>',
                '<a href="https://client.packeta.com/senders" target="_blank">'
            ); ?>
        </td>
    </tr>
    <tr>
        <th class="align-top">
            <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_DEFAULT_WEIGHT')?>
        </th>
        <td class="pb-10 pl-3">
            <?php echo VmHTML::input('zasilkovna_default_weight', $model->getConfig('zasilkovna_default_weight')); ?><br>
            <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_DEFAULT_WEIGHT_DESC'); ?>
        </td>
    </tr>
    <tr>
        <th>
            <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_VERSION')?>
        </th>
        <td class="pl-3">
            <?php echo $this->moduleVersion; ?>
        </td>
    </tr>
</table>
<?php
$baseContent = ob_get_clean();

ob_start();
?>
<table class="admintable">
    <?php foreach ($this->paymentMethods as $paymentMethod) { ?>
        <tr>
            <th>
                <?php echo $paymentMethod->payment_name; ?>
            </th>
            <td class="pl-3">
                <?php echo VmHTML::checkbox('zasilkovna_payment_method_' . $paymentMethod->virtuemart_paymentmethod_id, $model->getConfig('zasilkovna_payment_method_' . $paymentMethod->virtuemart_paymentmethod_id, '0') ); ?>
            </td>
        </tr>
    <?php } ?>
</table>
<?php
$codContent = ob_get_clean();

ob_start();
?>
    <table class="admintable">
        <?php foreach ($this->paymentMethods as $paymentMethod) {
            $selectHtmlName = sprintf('zasilkovna_autosubmission_order_statuses[%d]', $paymentMethod->virtuemart_paymentmethod_id);
            ?>
            <tr>
                <th>
                    <?php echo $paymentMethod->payment_name; ?>
                </th>
                <td class="pl-3">
                    <?php echo HTMLHelper::_(
                        'select.genericlist',
                        $this->orderStatusOptions,
                        $selectHtmlName,
                        'class="autosubmit_order_status_select"',
                        'value',
                        'text',
                        $model->getConfig('zasilkovna_autosubmission_order_statuses/' . $paymentMethod->virtuemart_paymentmethod_id, '')
                    );
                    ?>
                </td>
            </tr>
        <?php } ?>
    </table>

<?php
$autoSubmitContent = ob_get_clean();

ob_start();
?>
    <table class="admintable">
        <tr>
            <th>
                <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_CONSIGNMENT_CODE_SHOW'); ?>
            </th>
            <td class="pl-3">
                <?php echo VmHTML::checkbox('zasilkovna_show_consign_password', $model->getConfig('zasilkovna_show_consign_password', '0')); ?>
            </td>
        </tr>
    </table>
<?php
$consignPasswordContent = ob_get_clean();

$renderer->setVariables([
    'title' => Text::_('PLG_VMSHIPMENT_PACKETERY_SETTINGS'),
    'icon' => 'cog',
    'content' => $baseContent,
]);
echo $renderer->renderToString();

$renderer->setVariables([
    'title' => Text::_('PLG_VMSHIPMENT_PACKETERY_COD'),
    'icon' => 'tag',
    'content' => $codContent,
]);
echo $renderer->renderToString();

$renderer->setVariables([
    'title' => Text::_('PLG_VMSHIPMENT_PACKETERY_AUTOSUBMIT_TITLE'),
    'icon' => 'forward',
    'content' => $autoSubmitContent,
]);

echo $renderer->renderToString();

$renderer->setVariables([
    'title' => Text::_('PLG_VMSHIPMENT_PACKETERY_CONSIGNMENT_CODE_BOX_TITLE'),
    'icon' => 'lock',
    'content' => $consignPasswordContent,
]);

echo $renderer->renderToString();
