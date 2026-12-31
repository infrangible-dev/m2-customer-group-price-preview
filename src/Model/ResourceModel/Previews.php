<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\ResourceModel;

use FeWeDev\Base\Variables;
use Infrangible\CustomerGroupPricePreview\Model\Offer;
use Infrangible\CustomerGroupPricePreview\Model\OfferFactory;
use Magento\Framework\App\ResourceConnection;

/**
 * Reads the active price previews.
 */
class Previews
{
    /**
     * @param ResourceConnection $resourceConnection
     * @param OfferFactory $offerFactory
     * @param Variables $variables
     */
    public function __construct(
        protected ResourceConnection $resourceConnection,
        protected OfferFactory $offerFactory,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the active price previews of a store view, sorted by their position.
     *
     * @param int $storeId
     *
     * @return Offer[]
     */
    public function getOffers(int $storeId): array
    {
        $connection = $this->resourceConnection->getConnection();

        $select = $connection->select();

        $select->from(
            $this->resourceConnection->getTableName(Preview::TABLE),
            ['customer_group_id', 'product_id', 'text']
        );
        $select->where('active = 1');
        $select->where('store_id IN (?)', [0, $storeId]);
        $select->order(['position', 'preview_id']);

        $offers = [];

        foreach ($connection->fetchAll($select) as $row) {
            if (is_array($row)) {
                $productId = $row[ 'product_id' ] ?? null;

                $offers[] = $this->offerFactory->create(
                    [
                        'customerGroupId' => $this->variables->intValue($row[ 'customer_group_id' ] ?? 0),
                        'productId'       => $productId === null ? null : $this->variables->intValue($productId),
                        'text'            => trim($this->variables->stringValueOrDefault($row[ 'text' ] ?? null))
                    ]
                );
            }
        }

        return $offers;
    }
}
