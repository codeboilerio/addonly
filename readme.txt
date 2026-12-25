=== Addonly – Product Options & Add-Ons for WooCommerce ===
Contributors: codeboilerio
Tags: product options, product addons, custom fields, woocommerce, conditional logic
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Add extra fields to WooCommerce products: text, dropdowns, checkboxes, swatches and file uploads, each with its own price and conditional logic.

== Description ==

Addonly lets shoppers personalise a product before they buy it. Add an engraving line, a gift note, a size or colour choice, an upload for a print file, or any extra you charge for. Each choice can carry its own price, and the total updates on the page as shoppers choose.

**Field types**

* Text and text area, with an optional character limit
* Number, with minimum, maximum and step
* Date
* File upload, with allowed file types and a size limit
* Dropdown, radio buttons and checkboxes
* Colour swatches and image swatches
* Heading and text, to explain a section

**Prices**

* Flat amount, or a percentage of the product price
* Per character (for engraving and printing)
* Per unit entered (for example metres or square feet)
* Charged per item, or once per order line
* Every price is worked out again on the server, so shoppers can't change it

**Conditional logic**

Show or hide a field depending on what the shopper chose in other fields: is, is not, is empty, is not empty, contains, greater than, less than. Combine rules with "all" or "any".

**Where fields show**

Build option groups once and show each group on all products, on chosen products, or on products in chosen categories. Any product can add extra groups or turn options off from its own Product options tab.

**Everywhere the order goes**

Chosen options appear in the cart, the checkout, the order screen, order emails and the customer's account. "Order again" keeps them. Works with the classic cart and checkout and with the Cart and Checkout blocks, and with WooCommerce's high-performance order storage (HPOS).

Uploaded files are kept in a private folder that the web server will not list or serve. Shop managers download them from the order screen.

== Installation ==

1. Install and activate WooCommerce.
2. Install Addonly from Plugins → Add New, or upload the zip, and activate it.
3. Go to Products → Product options and add an option group.
4. Add fields, set their prices, and choose which products the group shows on.

== Frequently Asked Questions ==

= Does it work with variable products? =

Yes. Fields show above the add to cart button on simple and variable products, and percentage prices follow the chosen variation's price.

= Does it work with the Cart and Checkout blocks? =

Yes. Chosen options and their prices show in the block cart and checkout as well as the classic ones.

= Where are uploaded files stored? =

In `wp-content/uploads/addonly-uploads/`, under random file names, with web access blocked on Apache. On Nginx, add a rule that denies access to that folder. Shop managers download files from the order screen.

= Does Addonly send any data to outside servers? =

No. Addonly makes no outside requests and collects no usage data.

= Can I translate it? =

Yes. All text is translatable with the `addonly` text domain.

== Screenshots ==

1. Product page with option fields, swatches and the running total.
2. The option group editor: fields, choices and prices.
3. Conditional logic: show a field only when another field matches.
4. Choosing where a group shows: all products, chosen products or categories.
5. Chosen options in the block cart.
6. Chosen options on the order screen, with the uploaded file link.

== Changelog ==

= 0.2.0 =
* Admin screens restyled: the product tab, the settings section, the option group editor and the order file links use the same look as the rest of Codeboiler's plugins.

= 0.1.0 =
* First release.

== Upgrade Notice ==

= 0.2.0 =
A tidier look for Addonly's admin screens. Nothing changes in your shop or settings.

= 0.1.0 =
First release.
