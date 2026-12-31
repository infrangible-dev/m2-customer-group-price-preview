<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

/**
 * The table of the price previews.
 */
class Preview extends AbstractDb
{
    /** The name of the table. */
    public const TABLE = 'infrangible_customer_group_price_preview';

    /**
     * Sets the table.
     *
     * @return void
     */
    protected function _construct(): void
    {
        $this->_init(self::TABLE, 'preview_id');
    }
}
