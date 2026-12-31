<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\Product\Attribute\Source;

use Magento\Customer\Model\ResourceModel\Group\CollectionFactory;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;

/**
 * The customer groups whose price can be selected in a product.
 */
class CustomerGroup extends AbstractSource
{
    /**
     * @param CollectionFactory $groupCollectionFactory
     */
    public function __construct(protected CollectionFactory $groupCollectionFactory)
    {
    }

    /**
     * Returns the customer groups without the one of guests, and the option to check all price previews.
     *
     * @return array
     * @phpstan-return array<int, array<string, mixed>>
     */
    public function getAllOptions(): array
    {
        if ($this->_options === null) {
            $options = $this->groupCollectionFactory->create()->setRealGroupsFilter()->toOptionArray();

            $this->_options = [['value' => '', 'label' => __('Automatic')], ...array_values($options)];
        }

        return $this->_options;
    }
}
