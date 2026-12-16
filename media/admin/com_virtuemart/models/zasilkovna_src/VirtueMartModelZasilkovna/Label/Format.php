<?php

namespace VirtueMartModelZasilkovna\Label;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

class Format
{
    const A6_ON_A4 = 'A6 on A4';
    const A6_ON_A6 = 'A6 on A6';
    const A7_ON_A4 = "A7 on A4";
    const A7_ON_A7 = "A7 on A7";
    const A8_ON_A8 = "A8 on A8";
    const SIZE_105x35MM_ON_A4 = "105x35mm on A4";
    const CARRIER_A6_ON_A4 = 'carrier A6 on A4';
    const CARRIER_A6_ON_A6 = 'carrier A6 on A6';
    const DEFAULT_LABEL_FORMAT = 'A6_on_A4';
    const DEFAULT_CARRIER_LABEL_FORMAT = 'carriers_A6_on_A4';
    const TYPE_INTERNAL = 'internal';
    const TYPE_CARRIER = 'carrier';
    const LAST_LABEL_FORMAT = 'zasilkovna_last_label_format';
    const LAST_CARRIER_LABEL_FORMAT = 'zasilkovna_last_carrier_label_format';

    const LABEL_FORMAT_OPTIONS = [
        self::A7_ON_A4 => ['value' =>  'A7_on_A4', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_A7_ON_A4', 'type' => self::TYPE_INTERNAL],
        self::A6_ON_A4 => ['value' => 'A6_on_A4', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_A6_ON_A4', 'type' => self::TYPE_INTERNAL],
        self::A6_ON_A6 => ['value' => 'A6_on_A6', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_A6_ON_A6', 'type' => self::TYPE_INTERNAL],
        self::A7_ON_A7 => ['value' => 'A7_on_A7', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_A7_ON_A7', 'type' => self::TYPE_INTERNAL],
        self::A8_ON_A8 => ['value' => 'A8_on_A8', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_A8_ON_A8', 'type' => self::TYPE_INTERNAL],
        self::SIZE_105x35MM_ON_A4 => ['value' => '105x35mm_on_A4', 'label' => 'PLG_VMSHIPMENT_PACKETERY_LABELS_PRINT_105X35MM_ON_A4', 'type' => self::TYPE_INTERNAL],
        self::CARRIER_A6_ON_A4 => ['value' => 'carriers_A6_on_A4', 'label' => 'PLG_VMSHIPMENT_PACKETERY_CARRIER_LABELS_PRINT_A6_ON_A4', 'type' => self::TYPE_CARRIER],
        self::CARRIER_A6_ON_A6 => ['value' => 'carriers_A6_on_A6', 'label' => 'PLG_VMSHIPMENT_PACKETERY_CARRIER_LABELS_PRINT_A6_ON_A6', 'type' => self::TYPE_CARRIER],
    ];

    /** @var string */
    private $value;

    /**
     * @param string $value
     */
    public function __construct($value)
    {
        if (!self::isValid($value)) {
            throw new \InvalidArgumentException('Unknown label format');
        }

        $this->value = $value;
    }

    /**
     * @param string $value
     * @return bool
     */
    public static function isValid($value)
    {
        if (
            in_array(
                $value,
                [
                    self::A6_ON_A4,
                    self::A6_ON_A6,
                    self::A7_ON_A4,
                    self::A7_ON_A7,
                    self::A8_ON_A8,
                    self::SIZE_105x35MM_ON_A4,
                ],
                true
            )
        ) {
            return true;
        }

        return false;
    }

    /**
     * @return string
     */
    public function getValue()
    {
        return $this->value;
    }

    /**
     * @param string $selected
     * @param string $type
     * @return mixed
     */
    public static function getLabelFormatSelectHtml($selected, $type = '') {
        $options = [];
        foreach (self::LABEL_FORMAT_OPTIONS as $option) {
            if ($type !== '' && $option['type'] !== $type) {
                continue;
            }
            $options[] = HTMLHelper::_('select.option', $option['value'], Text::_($option['label']));
        }

        $attributes = 'size="10" class="packetery-label-format-select"';

        return HTMLHelper::_('select.genericlist', $options, 'print_type', $attributes, 'value', 'text', $selected, 'print_type');
    }
}
