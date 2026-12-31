<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

/**
 * A customer group that customers can get into.
 */
class Offer
{
    /**
     * @param int $customerGroupId
     * @param int|null $productId ID of the product that leads to the group, or null if there is none
     * @param string $text own text, or an empty string for the one of the settings
     * @param int[] $visitorGroupIds customer groups that can use the offer, or an empty array for all
     */
    public function __construct(
        public readonly int $customerGroupId,
        public readonly ?int $productId,
        public readonly string $text = '',
        public readonly array $visitorGroupIds = []
    ) {
    }

    /**
     * Returns whether a visitor of a customer group can use the offer to get into the other group.
     *
     * @param int $customerGroupId
     *
     * @return bool
     */
    public function isAvailableFor(int $customerGroupId): bool
    {
        return $this->customerGroupId !== $customerGroupId &&
            ($this->visitorGroupIds === [] || in_array($customerGroupId, $this->visitorGroupIds, true));
    }
}
