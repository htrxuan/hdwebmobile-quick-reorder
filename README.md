# HDWebmobile Quick Reorder

One-click reorder, saved purchase lists and add-by-SKU for repeat and wholesale buyers, right in My Account.

- **WordPress.org:** https://wordpress.org/plugins/hdwebmobile-quick-reorder/
- **Requires:** WordPress 6.9+, WooCommerce, PHP 7.4+
- **License:** GPLv2 or later

## Description

Customers who buy the same things again and again (offices, restaurants, salons, wholesale buyers) should not have to search the shop every time. HDWebmobile Quick Reorder gives them three shortcuts in their My Account area.

**1. Reorder.** A "Reorder" button on every past order puts the same products and quantities back in the cart, including the exact variation they bought.

**2. Purchase lists.** Customers save named lists, such as "Monthly restock", from their current cart or from a past order. From a list they adjust quantities, tick what they need this time, and add it all to the cart in one click.

**3. Add by SKU.** A quick-order box where customers paste lines like `ABC-123, 4` to add products straight to the cart or to a list. Unknown SKUs are listed so nothing is missed silently.

Products always go into the cart at today's price. Anything that is no longer for sale or out of stock is skipped, with a message naming it.

### Security by design
* Every action needs a logged-in customer and a nonce for that action.
* Customers can only reorder their own orders and only see and change their own lists; the customer is always taken from the login, never from the request.
* Prices are never stored in lists; the cart always uses the product's current price.
* Quantities are capped and every product id is checked before anything is added.

## Limitations

* Customers need an account: guest orders cannot be reordered.
* Up to 20 lists per customer and 200 products per list.
* No list sharing between customers in this version.

## License

GPLv2 or later.
