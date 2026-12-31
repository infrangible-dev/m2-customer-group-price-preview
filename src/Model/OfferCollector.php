<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

use FeWeDev\Base\Variables;
use Infrangible\CustomerGroupPricePreview\Model\ResourceModel\Previews;
use Magento\Framework\DataObject;
use Magento\Framework\DataObjectFactory;
use Magento\Framework\Event\ManagerInterface;

/**
 * Collects the customer groups that customers can get into.
 *
 * They come from the price previews of the admin and from other modules with an observer of the event. The observer
 * gets the data "store_id" and "result". The result is a data object with the lists "offers" and "cache_tags". An offer
 * is an array with the keys "customer_group_id", "product_id" (optional), "text" (optional) and "visitor_group_ids"
 * (optional, the customer groups that can use the offer). The pages with price previews get the cache tags.
 */
class OfferCollector
{
    /** The name of the event. */
    public const EVENT = 'infrangible_customer_group_price_preview_offers';

    /** @var array<int, DataObject> results of the event by store view */
    private array $results = [];

    /**
     * @param Previews $previews
     * @param ManagerInterface $eventManager
     * @param DataObjectFactory $dataObjectFactory
     * @param OfferFactory $offerFactory
     * @param Variables $variables
     */
    public function __construct(
        protected Previews $previews,
        protected ManagerInterface $eventManager,
        protected DataObjectFactory $dataObjectFactory,
        protected OfferFactory $offerFactory,
        protected Variables $variables
    ) {
    }

    /**
     * Returns the offers of a store view, the ones of the admin first.
     *
     * An offer of another module is left out if the admin contains one with the same product and customer group.
     *
     * @param int $storeId
     *
     * @return Offer[]
     */
    public function getOffers(int $storeId): array
    {
        $offers = [];

        foreach ([...$this->previews->getOffers($storeId), ...$this->getOffersOfModules($storeId)] as $offer) {
            $offers[ $offer->customerGroupId . '_' . ($offer->productId ?? 0) ] ??= $offer;
        }

        return array_values($offers);
    }

    /**
     * Returns the cache tags of the offers.
     *
     * @param int $storeId
     *
     * @return string[]
     */
    public function getCacheTags(int $storeId): array
    {
        $cacheTags = $this->getResult($storeId)->getData('cache_tags');

        return [Preview::CACHE_TAG, ...array_values(array_filter(is_array($cacheTags) ? $cacheTags : [], 'is_string'))];
    }

    /**
     * Returns the offers of other modules.
     *
     * @param int $storeId
     *
     * @return Offer[]
     */
    private function getOffersOfModules(int $storeId): array
    {
        $rows = $this->getResult($storeId)->getData('offers');

        $offers = [];

        foreach (is_array($rows) ? $rows : [] as $row) {
            if (is_array($row) && is_numeric($row[ 'customer_group_id' ] ?? null)) {
                $productId = $row[ 'product_id' ] ?? null;
                $visitorGroupIds = $row[ 'visitor_group_ids' ] ?? null;

                $offers[] = $this->offerFactory->create(
                    [
                        'customerGroupId' => $this->variables->intValue($row[ 'customer_group_id' ]),
                        'productId'       => is_numeric($productId) ? $this->variables->intValue($productId) : null,
                        'text'            => trim($this->variables->stringValueOrDefault($row[ 'text' ] ?? null)),
                        'visitorGroupIds' => is_array($visitorGroupIds) ?
                            array_values(array_map($this->variables->intValue(...), $visitorGroupIds)) : []
                    ]
                );
            }
        }

        return $offers;
    }

    /**
     * Returns the result of the event, which is only dispatched once per store view.
     *
     * @param int $storeId
     *
     * @return DataObject
     */
    private function getResult(int $storeId): DataObject
    {
        if (! array_key_exists($storeId, $this->results)) {
            $result = $this->dataObjectFactory->create(['data' => ['offers' => [], 'cache_tags' => []]]);

            $this->eventManager->dispatch(self::EVENT, ['store_id' => $storeId, 'result' => $result]);

            $this->results[ $storeId ] = $result;
        }

        return $this->results[ $storeId ];
    }
}
