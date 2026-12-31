<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Catalog\Setup\CategorySetupFactory;
use Magento\Catalog\Setup\Patch\Data\InstallDefaultCategories;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Eav\Model\Entity\Attribute\Source\Boolean;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Validator\ValidateException;

/**
 * Adds the attributes with the settings of single products.
 */
class PreviewAttributes implements DataPatchInterface
{
    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param CategorySetupFactory $categorySetupFactory
     */
    public function __construct(
        protected ModuleDataSetupInterface $moduleDataSetup,
        protected CategorySetupFactory $categorySetupFactory
    ) {
    }

    /**
     * Adds the missing attributes.
     *
     * @return static
     * @throws LocalizedException
     * @throws ValidateException
     */
    public function apply(): static
    {
        $categorySetup = $this->categorySetupFactory->create(['setup' => $this->moduleDataSetup]);

        foreach ($this->getAttributes() as $code => $attribute) {
            if (! $categorySetup->getAttributeId(Product::ENTITY, $code)) {
                $categorySetup->addAttribute(
                    Product::ENTITY,
                    $code,
                    $attribute + [
                        'global'       => ScopedAttributeInterface::SCOPE_STORE,
                        'required'     => false,
                        'user_defined' => true,
                        'group'        => 'Advanced Pricing'
                    ]
                );
            }
        }

        return $this;
    }

    /**
     * The attribute sets have to exist, also if the module is installed together with Magento.
     *
     * @return string[]
     */
    public static function getDependencies(): array
    {
        return [InstallDefaultCategories::class];
    }

    /**
     * There are no former names of this patch.
     *
     * @return string[]
     */
    public function getAliases(): array
    {
        return [];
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
            'price_preview_hidden' => [
                'type'       => 'int',
                'label'      => 'Hide Price Preview',
                'input'      => 'boolean',
                'source'     => Boolean::class,
                'default'    => '0',
                'sort_order' => 300
            ],
            'price_preview_text'   => [
                'type'       => 'text',
                'label'      => 'Text of the Price Preview',
                'input'      => 'textarea',
                'note'       => 'Empty: the general text. Placeholders: {{product}}, {{price}} and {{group}}.',
                'sort_order' => 310
            ]
        ];
    }
}
