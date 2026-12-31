<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Controller\Adminhtml\Preview;

use Infrangible\CustomerGroupPricePreview\Traits\Preview;
use Magento\Framework\Model\AbstractModel;

/**
 * Saves a price preview.
 */
class Save extends \Infrangible\BackendWidget\Controller\Backend\Object\Save
{
    use Preview;

    /**
     * Saves a price preview without product with a missing value, because there is no product with the ID 0.
     *
     * @param AbstractModel $object
     *
     * @return void
     */
    protected function beforeSave(AbstractModel $object): void
    {
        if (! is_numeric($object->getData('product_id')) || (int)$object->getData('product_id') === 0) {
            $object->setData('product_id');
        }
    }

    /**
     * Returns the message after adding.
     *
     * @return string
     */
    protected function getObjectCreatedMessage(): string
    {
        return __('The price preview has been created.')->render();
    }

    /**
     * Returns the message after editing.
     *
     * @return string
     */
    protected function getObjectUpdatedMessage(): string
    {
        return __('The price preview has been saved.')->render();
    }
}
