# Infrangible Customer Group Price Preview

Shows on the product page which price a customer would get in another customer group, and which product to buy for it:
"If you buy Premium Membership, you get this product for $79.00." For shops with prices for customer groups, for
example for members, partners or customers with a service contract.

## Price previews

The price previews are managed under Infrangible Solutions > Price Previews:

| Field          | Meaning                                                                                   |
|----------------|-------------------------------------------------------------------------------------------|
| Customer Group | The prices of this group are shown                                                        |
| Product to Buy | The product that leads to the group. Empty if customers get into the group in another way |
| Store View     | All store views or a single one                                                           |
| Text           | Own text of this price preview. Empty: the text of the settings                           |
| Position       | The price previews of the lowest position are shown first                                 |
| Active         | Turns the price preview on or off                                                         |

Texts can contain the placeholders `{{product}}` (name with a link to the product), `{{price}}` and `{{group}}` (name
of the customer group).

The module only shows prices. [Infrangible Customer Group
Purchase](https://www.infrangible.dev/modules/customer-group-purchase) moves customers into the group when they buy the
product. With it, its rules are shown automatically and need no price preview of their own.

## When a price preview is shown

- The price of the other group is lower than the price of the visitor. Tier prices for one item, special prices and
  catalog price rules are considered.
- The visitor is not in the group yet.
- The product to buy is available in the store view and can be bought. It gets no preview for its own group.
- For products with variants, the text shows the lowest price as "from".

Prices are shown with or without tax like the other prices of the shop, with the tax class of the other customer group.
They come from the price index of Magento. Fixed product taxes (FPT) are not included.

With Magento 2.4.8 and the built-in full page cache, customers who are logged in get the cached pages of guests because
of a bug in Magento. [Infrangible Page Cache Vary Fix](https://www.infrangible.dev/modules/page-cache-vary-fix) solves
it.

## Settings of single products

Products have these attributes in the group "Advanced Pricing", each per store view:

- Customer Group of the Price Preview: connects the product directly with a customer group. Only the price of this group
  is shown, the other price previews are not checked. This needs neither an entry under Price Previews nor another
  module.
- Product to Buy (SKU): the product that leads to this group. Without a selected group, only the price previews of this
  product are checked.
- Hide Price Preview: shows no price preview for the product
- Text of the Price Preview: own text for the product

## Configuration

Stores > Configuration > Infrangible Solutions > Price Previews, per store view.

| Setting                          | Default                                                            |
|----------------------------------|--------------------------------------------------------------------|
| Enabled                          | Yes                                                                |
| Number of Price Previews         | 1                                                                  |
| Order of the Price Previews      | By Position and Priority, or Lowest Price First                    |
| Show Prices for Larger Quantities| No                                                                 |
| Text with a Product              | "If you buy {{product}}, you get this product for {{price}}."      |
| Text without a Product           | "Customers of the group "{{group}}" pay {{price}}."                |
| Note for Guests                  | "Requires a customer account.", with previews of a product to buy  |

## For developers

Other modules can add price previews with an observer of the event `infrangible_customer_group_price_preview_offers`.
It gets the ID of the store view in `store_id`, and in `result` a data object with two lists to extend:

- `offers`: arrays with the keys `customer_group_id`, `product_id` (optional), `text` (optional) and
  `visitor_group_ids` (customer groups that can use the offer, optional)
- `cache_tags`: cache tags for the pages with price previews

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The output on the product page is made for Luma and themes based on it.

For the Hyvä theme:
[Infrangible Customer Group Price Preview Hyvä](https://www.infrangible.dev/modules/customer-group-price-preview-hyva).

## Installation

```bash
composer require infrangible/m2-customer-group-price-preview
bin/magento module:enable Infrangible_CustomerGroupPricePreview
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Customer Group Price Preview is licensed under the MIT License - see the LICENSE file for details.
