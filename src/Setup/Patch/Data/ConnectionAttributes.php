<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Setup\Patch\Data;

use Infrangible\CustomerGroupPricePreview\Model\Product\Attribute\Backend\ProductToBuy;
use Infrangible\CustomerGroupPricePreview\Model\Product\Attribute\Source\CustomerGroup;
use Infrangible\CustomerGroupPricePreview\Model\ProductOffers;

/**
 * Adds the attributes to connect a product directly with a customer group and the product to buy.
 */
class ConnectionAttributes extends PreviewAttributes
{
    /**
     * The attributes of the first version come first.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [PreviewAttributes::class];
    }

    /**
     * Returns the attributes with their settings.
     *
     * @return array
     * @phpstan-return array<string, array<string, int|string>>
     */
    protected function getAttributes(): array
    {
        return [
            ProductOffers::ATTRIBUTE_GROUP   => [
                'type'       => 'int',
                'label'      => 'Customer Group of the Price Preview',
                'input'      => 'select',
                'source'     => CustomerGroup::class,
                'note'       => 'With a group, only its price is shown. Automatic: all price previews are checked.',
                'sort_order' => 280
            ],
            ProductOffers::ATTRIBUTE_PRODUCT => [
                'type'       => 'varchar',
                'label'      => 'Product to Buy (SKU)',
                'input'      => 'text',
                'backend'    => ProductToBuy::class,
                'note'       => 'The product that leads to the group. Without a group: only its price previews.',
                'sort_order' => 290
            ]
        ];
    }
}
