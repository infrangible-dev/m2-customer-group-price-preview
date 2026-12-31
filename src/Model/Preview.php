<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Model\AbstractModel;

/**
 * A price preview: the price of a customer group that customers can get into, for example by buying a product.
 */
class Preview extends AbstractModel implements IdentityInterface
{
    /** The tag of all pages that depend on the price previews, so that saving one renews them in the page cache. */
    public const CACHE_TAG = 'infrangible_customer_group_price_preview';

    /**
     * Sets the resource model.
     *
     * @return void
     * @throws LocalizedException
     */
    protected function _construct(): void
    {
        $this->_init(ResourceModel\Preview::class);
    }

    /**
     * Returns the cache tag of the price previews.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        return [self::CACHE_TAG];
    }
}
