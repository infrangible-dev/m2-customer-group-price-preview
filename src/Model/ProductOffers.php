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
use Magento\Catalog\Model\Product;

/**
 * The offers that count for a product: the connection that is selected in the product, or all offers.
 */
class ProductOffers
{
    public const ATTRIBUTE_GROUP = 'price_preview_group';

    public const ATTRIBUTE_PRODUCT = 'price_preview_product';

    /**
     * @param OfferCollector $offerCollector
     * @param OfferFactory $offerFactory
     * @param ProductHelper $productHelper
     * @param Variables $variables
     */
    public function __construct(
        protected OfferCollector $offerCollector,
        protected OfferFactory $offerFactory,
        protected ProductHelper $productHelper,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the offers of a product.
     *
     * With a customer group in the product, only this connection counts and no other offers are read. With a product to
     * buy only, the offers of this product count.
     *
     * @param Product $product
     * @param int $storeId
     *
     * @return Offer[]
     */
    public function getOffers(Product $product, int $storeId): array
    {
        $customerGroupId = $this->variables->intValue($product->getData(self::ATTRIBUTE_GROUP) ?? 0);
        $sku = trim($this->variables->stringValueOrDefault($product->getData(self::ATTRIBUTE_PRODUCT)));

        if ($sku === '') {
            return $customerGroupId > 0 ? [$this->createOffer($customerGroupId, null)] :
                $this->offerCollector->getOffers($storeId);
        }

        $productId = $this->variables->intValue($this->productHelper->newProduct()->getIdBySku($sku) ?: 0);

        // a product that was deleted in the meantime
        if ($productId === 0) {
            return [];
        }

        if ($customerGroupId > 0) {
            return [$this->createOffer($customerGroupId, $productId)];
        }

        return array_values(
            array_filter(
                $this->offerCollector->getOffers($storeId),
                static fn (Offer $offer): bool => $offer->productId === $productId
            )
        );
    }

    /**
     * Creates the offer of the connection in the product.
     *
     * @param int $customerGroupId
     * @param int|null $productId
     *
     * @return Offer
     */
    private function createOffer(int $customerGroupId, ?int $productId): Offer
    {
        return $this->offerFactory->create(['customerGroupId' => $customerGroupId, 'productId' => $productId]);
    }
}
