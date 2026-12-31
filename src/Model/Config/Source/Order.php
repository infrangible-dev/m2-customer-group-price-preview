<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;

/**
 * The order of the price previews of a product.
 */
class Order implements OptionSourceInterface
{
    public const POSITION = 'position';

    public const LOWEST_PRICE = 'price';

    /**
     * Returns the options.
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function toOptionArray(): array
    {
        return [
            ['value' => self::POSITION, 'label' => __('By Position and Priority')],
            ['value' => self::LOWEST_PRICE, 'label' => __('Lowest Price First')]
        ];
    }
}
