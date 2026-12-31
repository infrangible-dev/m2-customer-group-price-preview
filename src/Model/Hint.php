<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

use Magento\Catalog\Model\Product;

/**
 * An offer with the price that it leads to.
 */
class Hint
{
    /**
     * @param Offer $offer
     * @param Price $price
     * @param Product|null $product the product that leads to the customer group
     */
    public function __construct(
        public readonly Offer $offer,
        public readonly Price $price,
        public readonly ?Product $product
    ) {
    }
}
