=== Presswright Coupon Stacking Exemptions for WooCommerce ===
Contributors: mta1
Tags: coupons, discounts, woocommerce, loyalty, checkout
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let chosen coupon-code prefixes stack with Individual use only coupons.

== Description ==

When a coupon has WooCommerce's "Individual use only" option selected, it can't be combined with any other coupon. Applying an individual-use coupon removes every other coupon from the cart, and no other coupon can be added while it's there.

Stores that give out reward coupons from a points program, referral codes, or gift codes sometimes need those codes to stack with a promotion. These codes are often created by the thousand, so listing them one by one isn't practical. This plugin lets you name up to three coupon-code prefixes. A coupon whose code starts with one of those prefixes can be used together with other coupons, including coupons marked Individual use only.

The plugin only changes which coupons are allowed to sit in the cart together. WooCommerce still rejects a coupon that is invalid, expired, or used up, and order totals still cannot go below zero.

= Why this plugin exists =

We built this plugin to solve a long-running problem on a client's WooCommerce store. Shoppers there earn points with WPLoyalty and trade them for reward coupons, and the store also runs promotions with coupons set to Individual use only. Every time a shopper applied a promo code, WooCommerce threw out their reward coupon, and a reward coupon could not be added on top of a promo either. Shoppers who had saved up points lost the reward they earned or had to choose between that reward and the current promotion. That frustration made for a poor shopping experience.

The store also uses Woo Discount Rules to run its build-your-own-bundle and buy-one-get-one deals. Discount Rules was set to switch those deals off whenever a coupon was applied, which kept promo codes from piling on top of them. But reward coupons switched them off too. A shopper who built a bundle and then redeemed their points watched the bundle discount disappear, so using a reward could cost more than it saved. With this plugin, Discount Rules stays on when every coupon in the cart is exempt, so shoppers get both the bundle price and the reward they earned, while regular promo codes still switch the deals off as intended.

We fixed this with custom code snippets first, then turned the fix into this plugin so any store can use it without touching code.

= Works with =

Tested with:

* WPLoyalty (reward coupons use the `wlr-` prefix by default)
* Woo Discount Rules (the mode that turns rules off when a coupon is used)

It also works with any other plugin or process that gives its coupon codes a fixed prefix, such as loyalty and points rewards, referral codes, gift codes, and bulk-generated promo codes. Enter that prefix in the settings and those coupons will stack.

= Features =

* An on/off switch. It is off until you turn it on.
* Up to three coupon-code prefixes.
* Matching ignores upper and lower case.
* Works in both directions: an exempt coupon can stay when an individual-use coupon is applied, and an exempt coupon can be added while an individual-use coupon is already in the cart.
* An exempt coupon that is itself marked Individual use only does not clear the other coupons.
* When Woo Discount Rules is set to turn its rules off as soon as a coupon is used, the rules stay on if every coupon in the cart is exempt, so bundle and buy-one-get-one deals keep working.
* No account, no external requests, and no customer data stored.

WooCommerce 9.0 or newer is required. The plugin declares compatibility with High-Performance Order Storage and with the Cart and Checkout blocks.

== Installation ==

1. Install and activate WooCommerce 9.0 or newer.
2. Install and activate this plugin.
3. Go to WooCommerce > Settings > Coupon Exemptions.
4. Turn on "Enable coupon stacking exemptions".
5. Enter up to three prefixes, such as `pts-` or `wlr-`, and save.

A coupon matches when its code starts with a saved prefix. Include the hyphen if your codes use one. `pts-` matches `pts-abc` and does not match `ptsabc`.

== Frequently Asked Questions ==

= Does this make an invalid coupon valid? =

No. Expired coupons, coupons that have hit their usage limit, and coupons that do not apply to the cart are still rejected. The plugin only decides whether coupons may be used together.

= How many prefixes can I save? =

Three. Empty fields are ignored. A prefix of one character is rejected. A prefix of two characters is saved, and the settings screen warns you, because a short prefix can match more coupons than you might expect.

= Is matching case-sensitive? =

No. `PTS-` and `pts-` are the same prefix. WooCommerce compares coupon codes without regard to case.

= What happens when the switch is off? =

Nothing is exempt. Individual use only behaves as WooCommerce shipped it, even if prefixes are saved.

= Can an exempt coupon itself be Individual use only? =

Yes. If the coupon being applied is exempt, the coupons already in the cart stay. If an exempt individual-use coupon is already in the cart, another coupon can still be added.

= Does a normal coupon stack with an individual-use coupon that is not exempt? =

No. Two coupons that are not exempt follow WooCommerce's own rule.

= Does this work with the Cart and Checkout blocks? =

Yes. The plugin uses `woocommerce_apply_individual_use_coupon` and `woocommerce_apply_with_individual_use_coupon`. WooCommerce runs both filters in the classic cart and in the Store API that powers the blocks. The plugin returns only coupon codes that are already applied, because the classic cart would otherwise add any extra code on that list and the Store API would not.

= Does this work with Woo Discount Rules? =

When Discount Rules is set to turn its rules off once a coupon is used, this plugin turns the rules back on if every applied coupon is exempt. If any applied coupon is not exempt, the rules stay off. Discount Rules can change a product's cart price while it is checking a coupon, before that coupon is in the cart. This plugin puts that price back when the rules then stay off. The other Discount Rules mode, which removes coupons when a rule applies, is not changed.

The plugin does nothing about Discount Rules unless that plugin is active.

= Does this require WPLoyalty or another loyalty plugin? =

No. Any plugin that puts a fixed prefix on the coupon codes it creates will work. Enter that prefix here. WPLoyalty's own default reward prefix is `wlr-`. If your reward coupons use a different prefix, enter that one.

= What does the plugin store? =

One WordPress option, `coupon_stacking_exemptions`, holding the on/off switch and the prefixes. It does not store customers, orders, or coupon usage. Deleting the plugin removes the option.

= Who can change the settings? =

Only a user who can manage WooCommerce. Saving uses the WooCommerce settings nonce.

= Which PHP versions does it support? =

PHP 7.4 or newer. It has been checked for compatibility through PHP 8.5 and tested on PHP 8.3 and 8.5.

= Where do I get help? =

Post in this plugin's support forum on WordPress.org.

== Screenshots ==

1. WooCommerce > Settings > Coupon Exemptions, with the feature on and two prefixes saved.

== Developer hooks ==

Callbacks are named methods on classes, so another plugin can remove them or change their priority. The hooks below are for a separate add-on. This plugin does not include paid features.

= coupon_stacking_exemptions_is_exempt =

Filter. Arguments: whether the coupon is exempt (bool), the normalized coupon code (string), and the coupon object or null. Return true or false. Prefix matching runs only while the feature is on. This filter still runs when the feature is off.

= coupon_stacking_exemptions_prefixes =

Filter. Arguments: the saved prefixes (array of strings). Return the prefix list to use. This list is not cut back to three, so another plugin can add prefixes.

= coupon_stacking_exemptions_max_prefixes =

Filter. Arguments: 3. Return how many prefixes the settings screen may save. Values below 1 are ignored. Values above 100 are capped at 100.

= coupon_stacking_exemptions_allow_stack =

Filter. Arguments: true, then an array with `direction` (`keep_existing` or `allow_new`), `coupon_code`, `other_code`, and `applied_coupons`. Return false to stop this plugin from keeping or allowing that pair. It does not undo a coupon that another plugin already allowed.

= coupon_stacking_exemptions_decision =

Action. Argument: an array describing one stacking decision. Individual-use checks include `hook`, `coupon_code`, and `applied_coupons`. Discount Rules checks include `context` set to `discount_rules` and `allowed`.

== Changelog ==

= 1.0.0 =
* First release. Exempt up to three coupon-code prefixes from Individual use only, with Woo Discount Rules support for the mode that turns rules off when a coupon is used.

== Upgrade Notice ==

= 1.0.0 =
First release.
