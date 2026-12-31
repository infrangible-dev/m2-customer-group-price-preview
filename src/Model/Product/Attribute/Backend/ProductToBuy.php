<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\Product\Attribute\Backend;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Product as ProductHelper;
use Magento\Eav\Model\Entity\Attribute\Backend\AbstractBackend;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;

/**
 * Checks the SKU of the product to buy, because a price preview with a wrong one would silently not be shown.
 */
class ProductToBuy extends AbstractBackend
{
    /**
     * @param ProductHelper $productHelper
     * @param Variables $variables
     */
    public function __construct(protected ProductHelper $productHelper, protected Variables $variables)
    {
    }

    /**
     * Validates the SKU.
     *
     * @param DataObject $object
     *
     * @return bool
     * @throws LocalizedException if there is no other product with the SKU
     */
    public function validate($object): bool
    {
        $sku = trim(
            $this->variables->stringValueOrDefault($object->getData((string)$this->getAttribute()->getAttributeCode()))
        );

        if ($sku === '') {
            return true;
        }

        if ($sku === $object->getData('sku')) {
            throw new LocalizedException(__('A product cannot be the product to buy for its own price preview.'));
        }

        if (! $this->productHelper->newProduct()->getIdBySku($sku)) {
            throw new LocalizedException(__('The product to buy with the SKU "%1" does not exist.', $sku));
        }

        return true;
    }
}
