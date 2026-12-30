=== Pickup Desk Lite ===
Contributors: staystronguniversity
Tags: local pickup, woocommerce, click and collect, pickup time, order slots
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Schedule local pickup at one counter. Set opening days, preparation time and an order limit for each half-hour at classic WooCommerce checkout.

== Description ==

For a bakery, farm shop, florist or collection desk that handles all orders at a single pickup location. Local pickup must already be configured in WooCommerce. Pickup Desk Lite adds a required time to every classic checkout order when enabled. It starts disabled.

* Preview the next available times before enabling checkout.
* Each order uses one place, regardless of how many items are in it.
* Filled times disappear from the list. The order is checked again at submission.
* Pickup times appear in order details and in WooCommerce order email metadata.
* Cancellation, failure or a full refund releases the place.

Supports both HPOS and legacy WooCommerce order storage. No external service, API key, subscription or tracking is built in.

== Installation ==

1. Back up the site and use a staging store first. Requires single-site WordPress 6.5+, PHP 8.1+ and WooCommerce 9.0+. Activate WooCommerce before installing.
2. In Plugins > Add New Plugin > Upload Plugin, select pickup-desk-lite.zip. Install and activate Pickup Desk Lite.
3. Use [woocommerce_checkout] on the assigned checkout page. Turn off express payment buttons. Only offer pickup. Verify the time zone under Settings > General.
4. Go to WooCommerce > Pickup Desk Lite as an administrator. Set open days, one daily opening period, 1 to 100 orders per window and 0 to 1440 preparation minutes. Save and review the preview. Today's date and the next seven local dates are considered.
5. Enable the pickup requirement and save. With capacity one, choose the same time in two browser sessions. Place one test order and check that the second cannot claim the same place. Cancel the first and refresh. Confirm the time is available again. Test your own theme and payment method in sandbox mode.
6. If pickup is unavailable, check open days, lead time, time zone and order capacity. Uncheck the requirement and save to stop taking new reservations.

== Frequently Asked Questions ==

= What stores are supported? =

One location, pickup-only, using the classic checkout shortcode. No Checkout Block, delivery orders, express checkout, subscriptions, split shifts or overnight periods. This plugin does not configure a shipping method, shipping fees or taxes. If no times are available the required checkout cannot complete.

= How should I manage existing reservations? =

Keep hours, capacity and store time zone stable while bookings are outstanding. Pending and on-hold orders use capacity. Review unpaid orders. Customers cannot pay for an order whose slot has passed or been released. Partial refunds keep the booking. Restoring a cancelled order does not reserve a new place.

= Can I install both editions? =

Use one edition at a time. Lite skips its checkout field while the multi-location edition is active. The two editions use separate tables and settings. Finish existing reservations before switching. No automatic migration is included.

= What is stored? =

The store database contains order IDs, time stamps and seat numbers in a local table. Orders keep pickup labels and timestamps in metadata. Daily WooCommerce scheduled maintenance removes reservation rows more than seven days past their start time. Deactivation and removal retain data. No data is sent to the author.

== Changelog ==

= 1.0.0 =
Initial single-counter release.
