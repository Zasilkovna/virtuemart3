<?php
/**
 * Template variables
 * @var \VirtueMartModelZasilkovna\Order\Order $order
 * @var string $trackingLinkHtml
 * @var bool $showConsignPassword
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

$adultYesNo = $order->getAdultContent() ? 'PLG_VMSHIPMENT_PACKETERY_YES' : 'PLG_VMSHIPMENT_PACKETERY_NO';
$exportedYesNo = $order->isExported() ? 'PLG_VMSHIPMENT_PACKETERY_YES' : 'PLG_VMSHIPMENT_PACKETERY_NO';

?>
    <table>
        <?php echo $trackingLinkHtml; ?>
        <?php if ($showConsignPassword && $order->getConsignPassword() !== null && $order->getConsignPassword() !== '') { ?>
            <tr>
                <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_CONSIGNMENT_CODE'); ?></th>
                <td><?php echo htmlentities($order->getConsignPassword()); ?></td>
            </tr>
        <?php } ?>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_SHIPPING_NAME'); ?></th>
            <td><?php echo htmlentities($order->getShipmentName()); ?></td>
        </tr>
        <?php
        if (!$order->isHomeDelivery()) {
            ?>
            <tr>
                <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_BRANCH'); ?></th>
                <td><?php echo htmlentities($order->getBranchNameStreet()); ?></td>
            </tr>
            <?php
        }
        ?>
        <tr>
            <th class="key va-middle"><?php echo Text::_('COM_VIRTUEMART_CURRENCY'); ?></th>
            <td><?php echo htmlentities($order->getBranchCurrency()); ?></td>
        </tr>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_WEIGHT'); ?></th>
            <td><?php echo htmlentities($order->getWeight()); ?> kg</td>
        </tr>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_COD'); ?></th>
            <td><?php echo htmlentities($order->getPacketCod()); ?></td>
        </tr>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_PACKET_PRICE'); ?></th>
            <td><?php echo htmlentities($order->getZasilkovnaPacketPrice()); ?></td>
        </tr>
        <?php
        if ($order->getLength()) {
            ?>
            <tr>
                <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_DIMENSIONS_LENGTH'); ?></th>
                <td>
                    <?php echo htmlentities($order->getLength()); ?>
                    <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_UNIT_MM'); ?>
                </td>
            </tr>
            <?php
        }
        if ($order->getWidth()) {
            ?>
            <tr>
                <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_DIMENSIONS_WIDTH'); ?></th>
                <td>
                    <?php echo htmlentities($order->getWidth()); ?>
                    <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_UNIT_MM'); ?>
                </td>
            </tr>
            <?php
        }
        if ($order->getHeight()) {
            ?>
            <tr>
                <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_DIMENSIONS_HEIGHT'); ?></th>
                <td>
                    <?php echo htmlentities($order->getHeight()); ?>
                    <?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_UNIT_MM'); ?>
                </td>
            </tr>
            <?php
        }
        ?>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_ADULT_CONTENT'); ?></th>
            <td><?php echo Text::_($adultYesNo); ?></td>
        </tr>
        <tr>
            <th class="key va-middle"><?php echo Text::_('PLG_VMSHIPMENT_PACKETERY_EXPORTED'); ?></th>
            <td><?php echo Text::_($exportedYesNo); ?></td>
        </tr>
    </table>
<?php
