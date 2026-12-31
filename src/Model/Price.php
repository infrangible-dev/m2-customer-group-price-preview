<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

/**
 * The price of a product for a customer group, in the base currency and as entered in the admin.
 */
class Price
{
    /**
     * @param float $minimum
     * @param float $maximum the highest price of the variants, or the same price
     */
    public function __construct(public readonly float $minimum, public readonly float $maximum)
    {
    }

    /**
     * Returns whether the price depends on the selected variant.
     *
     * @return bool
     */
    public function isRange(): bool
    {
        return $this->maximum - $this->minimum >= 0.005;
    }

    /**
     * Returns whether the price is lower than another one.
     *
     * @param Price $price
     *
     * @return bool
     */
    public function isLowerThan(Price $price): bool
    {
        return $price->minimum - $this->minimum >= 0.005;
    }
}
