<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Controller\Adminhtml\Preview;

use Infrangible\CustomerGroupPricePreview\Traits\Preview;

/**
 * Deletes several price previews.
 */
class MassDelete extends \Infrangible\BackendWidget\Controller\Backend\Object\MassDelete
{
    use Preview;

    /**
     * Returns the message after deleting.
     *
     * @return string
     */
    protected function getObjectsDeletedMessage(): string
    {
        return (string)__('%d price previews have been deleted.');
    }
}
