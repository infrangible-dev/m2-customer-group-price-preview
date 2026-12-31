<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\ResourceModel;

use Infrangible\Core\Helper\Product;
use Infrangible\CustomerGroupPricePreview\Model\Price;
use Infrangible\CustomerGroupPricePreview\Model\PriceFactory;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the prices of products for customer groups in the price index of Magento.
 *
 * The index contains the tier prices for one item, the special prices and the prices of the catalog price rules.
 */
class GroupPrices
{
    private const TYPES_WITH_VARIANTS = ['bundle', 'configurable', 'grouped'];

    /**
     * @param Product $productHelper
     * @param ResourceConnection $resourceConnection
     * @param PriceFactory $priceFactory
     */
    public function __construct(
        protected Product $productHelper,
        protected ResourceConnection $resourceConnection,
        protected PriceFactory $priceFactory
    ) {
    }

    /**
     * Returns the price of a product for a customer group.
     *
     * @param int $productId
     * @param int $customerGroupId
     * @param int $websiteId
     *
     * @return Price|null null if the product cannot be bought by the customer group
     */
    public function getPrice(int $productId, int $customerGroupId, int $websiteId): ?Price
    {
        $collection = $this->productHelper->getProductCollection();

        $collection->addPriceData($customerGroupId, $websiteId);
        $collection->addIdFilter($productId);

        $row = $this->resourceConnection->getConnection()->fetchRow($collection->getSelect());

        if (! is_array($row) || ! is_numeric($row[ 'min_price' ] ?? null)) {
            return null;
        }

        $minimum = (float)$row[ 'min_price' ];
        // catalog price rules do not change the highest price of simple products in the index
        $hasVariants = in_array($row[ 'type_id' ] ?? null, self::TYPES_WITH_VARIANTS, true);
        $maximum = $hasVariants ? $row[ 'max_price' ] ?? null : null;

        return $this->priceFactory->create(
            ['minimum' => $minimum, 'maximum' => is_numeric($maximum) ? max($minimum, (float)$maximum) : $minimum]
        );
    }
}
