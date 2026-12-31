<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\CustomerGroupPricePreview\Model\ResourceModel\GroupPrices;
use Magento\Catalog\Model\Product;

/**
 * Finds the offers with a lower price for a product.
 */
class HintFinder
{
    /**
     * @param OfferCollector $offerCollector
     * @param GroupPrices $groupPrices
     * @param HintFactory $hintFactory
     * @param ProductHelper $productHelper
     */
    public function __construct(
        protected OfferCollector $offerCollector,
        protected GroupPrices $groupPrices,
        protected HintFactory $hintFactory,
        protected ProductHelper $productHelper
    ) {
    }

    /**
     * Returns the offers with a lower price than the one of the visitor, one per customer group.
     *
     * @param int $productId
     * @param int $storeId
     * @param int $websiteId
     * @param int $customerGroupId customer group of the visitor
     * @param int $limit
     *
     * @return Hint[]
     */
    public function getHints(int $productId, int $storeId, int $websiteId, int $customerGroupId, int $limit): array
    {
        $offers = array_filter(
            $limit > 0 ? $this->offerCollector->getOffers($storeId) : [],
            static fn (Offer $offer): bool => $offer->isAvailableFor($customerGroupId) &&
                $offer->productId !== $productId
        );

        $visitorPrice = $offers === [] ? null : $this->groupPrices->getPrice($productId, $customerGroupId, $websiteId);

        if ($visitorPrice === null) {
            return [];
        }

        $prices = [];
        $hints = [];

        foreach ($offers as $offer) {
            $groupId = $offer->customerGroupId;

            if (array_key_exists($groupId, $hints)) {
                continue;
            }

            $prices[ $groupId ] ??= $this->groupPrices->getPrice($productId, $groupId, $websiteId) ?? $visitorPrice;

            if (! $prices[ $groupId ]->isLowerThan($visitorPrice)) {
                continue;
            }

            $product = $offer->productId === null ? null : $this->getAvailableProduct($offer->productId, $storeId);

            if ($offer->productId === null || $product !== null) {
                $hints[ $groupId ] = $this->hintFactory->create(
                    ['offer' => $offer, 'price' => $prices[ $groupId ], 'product' => $product]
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
