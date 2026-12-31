<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Block\Adminhtml\Preview;

use Infrangible\CustomerGroupPricePreview\Model\Config\Source\StoreView;

/**
 * Form of a price preview.
 */
class Form extends \Infrangible\BackendWidget\Block\Form
{
    /**
     * Adds the fields.
     *
     * @param \Magento\Framework\Data\Form $form
     *
     * @return void
     */
    protected function prepareFields(\Magento\Framework\Data\Form $form): void
    {
        $fieldSet = $form->addFieldset('general', ['legend' => __('General')]);

        $this->addCustomerGroupField($fieldSet, 'customer_group_id', __('Customer Group')->render(), true);
        $this->addProductNameField($fieldSet, 'product_id', __('Product to Buy')->render());
        $this->addOptionsClassField(
            $fieldSet,
            'store_id',
            __('Store View')->render(),
            StoreView::class,
            '0',
            true
        );
        $this->addTextareaField($fieldSet, 'text', __('Text')->render());
        $this->addTextField($fieldSet, 'position', __('Position')->render(), true);
        $this->addYesNoField($fieldSet, 'active', __('Active')->render(), true);

        $form->getElement('customer_group_id')?->setData('note', __('The prices of this group are shown.'));
        $form->getElement('product_id')?->setData(
            'note',
            __('The product that leads to the customer group. Empty if customers get into the group in another way.')
        );
        $form->getElement('text')?->setData(
            'note',
            __('Empty: the text of the settings. Placeholders: {{product}}, {{price}} and {{group}}.')
        );
        $form->getElement('position')?->setData(
            'note',
            __('The price previews of the lowest position are shown first.')
        );
    }
}
