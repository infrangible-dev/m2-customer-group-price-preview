<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\CustomerGroupPricePreview\Model\ResourceModel\GroupPrices;
use Magento\Catalog\Model\Product;

/**
 * Finds the offers with a lower price for a product.
 */
class HintFinder
{
    /**
     * @param ProductOffers $productOffers
     * @param GroupPrices $groupPrices
     * @param HintFactory $hintFactory
     * @param ProductHelper $productHelper
     * @param Variables $variables
     */
    public function __construct(
        protected ProductOffers $productOffers,
        protected GroupPrices $groupPrices,
        protected HintFactory $hintFactory,
        protected ProductHelper $productHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the offers with a lower price than the one of the visitor, one per customer group.
     *
     * @param Product $product
     * @param int $storeId
     * @param int $websiteId
     * @param int $customerGroupId customer group of the visitor
     * @param int $limit
     * @param bool $isLowestPriceFirst the lowest prices instead of the first offers
     *
     * @return Hint[]
     */
    public function getHints(
        Product $product,
        int $storeId,
        int $websiteId,
        int $customerGroupId,
        int $limit,
        bool $isLowestPriceFirst = false
    ): array {
        $productId = $this->variables->intValue($product->getId());

        $offers = array_filter(
            $limit > 0 ? $this->productOffers->getOffers($product, $storeId) : [],
            static fn (Offer $offer): bool => $offer->isAvailableFor($customerGroupId) &&
                $offer->productId !== $productId
        );

        $visitorPrice = $offers === [] ? null : $this->groupPrices->getPrice($productId, $customerGroupId, $websiteId);

        if ($visitorPrice === null) {
            return [];
        }

        $lowerPrices = [];

        foreach ($offers as $offer) {
            $groupId = $offer->customerGroupId;

            if (! array_key_exists($groupId, $lowerPrices)) {
                $price = $this->groupPrices->getPrice($productId, $groupId, $websiteId);

                $lowerPrices[ $groupId ] = $price?->isLowerThan($visitorPrice) ? $price : null;
            }
        }

        if ($isLowestPriceFirst) {
            // offers with the same price keep their order
            usort(
                $offers,
                static fn (Offer $first, Offer $second): int =>
                    ($lowerPrices[ $first->customerGroupId ]->minimum ?? INF) <=>
                    ($lowerPrices[ $second->customerGroupId ]->minimum ?? INF)
            );
        }

        return $this->createHints($offers, $lowerPrices, $storeId, $limit);
    }

    /**
     * Returns the hints of the first offers with a lower price whose product is available, one per customer group.
     *
     * @param Offer[] $offers
     * @param array $lowerPrices prices of the customer groups, null for the ones without a lower price
     * @param int $storeId
     * @param int $limit
     *
     * @phpstan-param array<int, Price|null> $lowerPrices
     *
     * @return Hint[]
     */
    private function createHints(array $offers, array $lowerPrices, int $storeId, int $limit): array
    {
        $hints = [];

        foreach ($offers as $offer) {
            $price = $lowerPrices[ $offer->customerGroupId ] ?? null;

            if ($price === null || array_key_exists($offer->customerGroupId, $hints)) {
                continue;
            }

            $product = $offer->productId === null ? null : $this->getAvailableProduct($offer->productId, $storeId);

            if ($offer->productId === null || $product !== null) {
                $hints[ $offer->customerGroupId ] = $this->hintFactory->create(
                    ['offer' => $offer, 'price' => $price, 'product' => $product]
                );
            }

            if (count($hints) >= $limit) {
                break;
            }
        }

        return array_values($hints);
    }

    /**
     * Returns a product if customers can open its page and buy it.
     *
     * @param int $productId
     * @param int $storeId
     *
     * @return Product|null
     */
    private function getAvailableProduct(int $productId, int $storeId): ?Product
    {
        $product = $this->productHelper->loadProduct($productId, $storeId);

        $isAvailable = $product->getId() && $product->isVisibleInSiteVisibility() && $product->isSalable() &&
            in_array($storeId, array_map('intval', $product->getStoreIds()), true);

        return $isAvailable ? $product : null;
    }
}
