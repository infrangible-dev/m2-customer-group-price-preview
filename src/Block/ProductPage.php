<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Block;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Customer;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\Core\Helper\Registry;
use Infrangible\Core\Helper\Stores;
use Infrangible\Core\Model\TextTemplate;
use Infrangible\CustomerGroupPricePreview\Model\Config\Source\Order;
use Infrangible\CustomerGroupPricePreview\Model\Hint;
use Infrangible\CustomerGroupPricePreview\Model\HintFinder;
use Infrangible\CustomerGroupPricePreview\Model\OfferCollector;
use Magento\Catalog\Model\Product;
use Magento\Customer\Model\Context as CustomerContext;
use Magento\Customer\Model\Group;
use Magento\Framework\App\Http\Context as HttpContext;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\View\Element\Template;
use Magento\Tax\Helper\Data as TaxHelper;

/**
 * The prices of other customer groups on the product page.
 */
class ProductPage extends Template implements IdentityInterface
{
    private const CONFIG_PATH = 'infrangible_customergrouppricepreview/product_page/';

    /** @var string */
    protected $_template = 'Infrangible_CustomerGroupPricePreview::product_page.phtml';

    /** @var Hint[]|null */
    private ?array $hints = null;

    /**
     * @param Template\Context $context
     * @param HintFinder $hintFinder
     * @param OfferCollector $offerCollector
     * @param TextTemplate $textTemplate
     * @param Registry $registryHelper
     * @param Stores $storeHelper
     * @param Customer $customerHelper
     * @param ProductHelper $productHelper
     * @param TaxHelper $taxHelper
     * @param HttpContext $httpContext
     * @param Variables $variables
     * @param array $data
     *
     * @phpstan-param array<string, mixed> $data
     */
    public function __construct(
        Template\Context $context,
        protected HintFinder $hintFinder,
        protected OfferCollector $offerCollector,
        protected TextTemplate $textTemplate,
        protected Registry $registryHelper,
        protected Stores $storeHelper,
        protected Customer $customerHelper,
        protected ProductHelper $productHelper,
        protected TaxHelper $taxHelper,
        protected HttpContext $httpContext,
        protected Variables $variables,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Returns the price previews of the product, or an empty array if there are none.
     *
     * @return Hint[]
     */
    public function getHints(): array
    {
        if ($this->hints === null) {
            $product = $this->getProduct();

            $this->hints = $product === null || $product->getData('price_preview_hidden') ? [] :
                $this->hintFinder->getHints(
                    $product,
                    $this->storeHelper->getStoreId(),
                    $this->storeHelper->getWebsiteId(),
                    $this->getCustomerGroupId(),
                    $this->variables->intValue($this->storeHelper->getStoreConfig(self::CONFIG_PATH . 'count', 1)),
                    $this->getSetting('order') === Order::LOWEST_PRICE
                );
        }

        return $this->hints;
    }

    /**
     * Returns the text of a price preview as HTML, with a link to the product and the formatted price.
     *
     * @param Hint $hint
     *
     * @return string
     */
    public function getHintHtml(Hint $hint): string
    {
        $productHtml = $hint->product === null ? '' : sprintf(
            '<a href="%s">%s</a>',
            $this->_escaper->escapeUrl($hint->product->getProductUrl()),
            $this->_escaper->escapeHtml($hint->product->getName())
        );

        $group = $this->customerHelper->loadCustomerGroup($hint->offer->customerGroupId);

        return $this->textTemplate->render(
            nl2br($this->_escaper->escapeHtml($this->getText($hint))),
            [
                'product' => $productHtml,
                'price'   => $this->getPriceHtml($hint),
                'group'   => $this->_escaper->escapeHtml($group->getCode())
            ]
        );
    }

    /**
     * Returns the prices for larger quantities, formatted, if they are enabled in the settings.
     *
     * @param Hint $hint
     *
     * @return string[]
     */
    public function getTierPrices(Hint $hint): array
    {
        $product = $this->getProduct();

        if ($product === null || ! $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'tier_prices')) {
            return [];
        }

        // a product of its own, because the one of the page has to keep the customer group of the visitor
        $groupProduct = $this->productHelper->loadProduct(
            $this->variables->intValue($product->getId()),
            $this->storeHelper->getStoreId()
        );

        $groupProduct->setData('customer_group_id', $hint->offer->customerGroupId);

        $tierPrices = [];

        foreach ($this->productHelper->getTierPricesByProduct($groupProduct) as $tierPrice) {
            $quantity = $tierPrice[ 'qty' ] ?? null;
            $price = $tierPrice[ 'price' ] ?? null;

            if (is_numeric($quantity) && is_numeric($price) && $quantity > 1) {
                $tierPrices[] = __(
                    'From %1 pieces: %2',
                    (float)$quantity,
                    $this->storeHelper->formatPrice((float)$price, false)
                )->render();
            }
        }

        return $tierPrices;
    }

    /**
     * Returns the note that guests need an account, or an empty string if there is nothing to note.
     *
     * @return string
     */
    public function getGuestNote(): string
    {
        $hintsWithProduct = array_filter($this->getHints(), static fn (Hint $hint): bool => $hint->product !== null);

        if ($hintsWithProduct === [] || $this->getCustomerGroupId() !== Group::NOT_LOGGED_IN_ID) {
            return '';
        }

        $note = $this->getSetting('guest_note');

        return $note === '' ? __('Requires a customer account.')->render() : $note;
    }

    /**
     * Returns the cache tags, also without price previews, because a new one can fit to the product.
     *
     * @return string[]
     */
    public function getIdentities(): array
    {
        if (! $this->isEnabled()) {
            return [];
        }

        $identities = [$this->offerCollector->getCacheTags($this->storeHelper->getStoreId())];

        foreach ($this->getHints() as $hint) {
            $identities[] = $hint->product?->getIdentities() ?? [];
        }

        return array_values(array_unique(array_merge(...$identities)));
    }

    /**
     * Returns no HTML if the price previews are disabled or there are none.
     *
     * @return string
     */
    protected function _toHtml(): string
    {
        return $this->isEnabled() && $this->getHints() !== [] ? parent::_toHtml() : '';
    }

    /**
     * Returns the text of a price preview: the one of the product, of the price preview or of the settings.
     *
     * @param Hint $hint
     *
     * @return string
     */
    private function getText(Hint $hint): string
    {
        $productText = $this->getProduct()?->getData('price_preview_text');

        $texts = [
            trim($this->variables->stringValueOrDefault($productText)),
            $hint->offer->text,
            $this->getSetting($hint->product === null ? 'text_group' : 'text_product')
        ];

        foreach ($texts as $text) {
            if ($text !== '') {
                return $text;
            }
        }

        return $hint->product === null ? __('Customers of the group "{{group}}" pay {{price}}.')->render() :
            __('If you buy {{product}}, you get this product for {{price}}.')->render();
    }

    /**
     * Returns the price as HTML, as the shop shows its prices: with tax, without tax or both.
     *
     * @param Hint $hint
     *
     * @return string
     */
    private function getPriceHtml(Hint $hint): string
    {
        $price = $this->getFormattedPrice($hint, ! $this->taxHelper->displayPriceExcludingTax());

        if ($this->taxHelper->displayBothPrices()) {
            $price = __('%1 (%2 excl. tax)', $price, $this->getFormattedPrice($hint, false))->render();
        }

        if ($hint->price->isRange()) {
            $price = __('from %1', $price)->render();
        }

        return sprintf('<strong class="price">%s</strong>', $this->_escaper->escapeHtml($price));
    }

    /**
     * Returns the price in the currency of the visitor, with the tax of the other customer group.
     *
     * @param Hint $hint
     * @param bool $isIncludingTax
     *
     * @return string
     */
    private function getFormattedPrice(Hint $hint, bool $isIncludingTax): string
    {
        $product = $this->getProduct();
        $price = (float)$this->storeHelper->convertPrice($hint->price->minimum);

        if ($product !== null) {
            $group = $this->customerHelper->loadCustomerGroup($hint->offer->customerGroupId);

            $price = $this->productHelper->getTaxPrice(
                $product,
                $price,
                $isIncludingTax,
                null,
                null,
                $this->variables->intValue($group->getData('tax_class_id') ?? 0)
            );
        }

        return $this->storeHelper->formatPrice($price, false);
    }

    /**
     * Returns whether the price previews are enabled.
     *
     * @return bool
     */
    private function isEnabled(): bool
    {
        return $this->storeHelper->getStoreConfigFlag(self::CONFIG_PATH . 'enabled');
    }

    /**
     * Returns the text of a setting.
     *
     * @param string $field
     *
     * @return string
     */
    private function getSetting(string $field): string
    {
        return trim(
            $this->variables->stringValueOrDefault($this->storeHelper->getStoreConfig(self::CONFIG_PATH . $field, ''))
        );
    }

    /**
     * Returns the product of the page.
     *
     * @return Product|null
     */
    private function getProduct(): ?Product
    {
        $product = $this->registryHelper->registry('current_product');

        return $product instanceof Product ? $product : null;
    }

    /**
     * Returns the customer group of the visitor. The page cache keeps a page for each customer group.
     *
     * @return int
     */
    private function getCustomerGroupId(): int
    {
        return $this->variables->intValue($this->httpContext->getValue(CustomerContext::CONTEXT_GROUP) ?? 0);
    }
}
