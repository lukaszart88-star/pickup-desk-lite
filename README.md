# Pickup Desk Lite

A free WordPress plugin for a **single pickup counter** using WooCommerce classic checkout. Customers choose a collection time, and the shop sets how many orders can fit into each half hour.

**[Try Lite in WordPress Playground](https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/lukaszart88-star/pickup-desk-lite/80016bf5dcd07d05a763e70cf89aa405a65ad168/docs/playground.json)** · [Download the installable ZIP](https://github.com/lukaszart88-star/pickup-desk-lite/releases/latest/download/pickup-desk-lite.zip) · [Setup guide](readme.txt) · [Report an issue](https://github.com/lukaszart88-star/pickup-desk-lite/issues/new/choose)

The demo opens a temporary WooCommerce store in your browser. Open the time selector, change **Orders per window** from 4 to 2 and click **Save Changes**. The available times should now show two places each. This preview creates no order or payment. If the session disconnects, reopen the demo to start fresh.

## Which edition fits your store?

For one counter and a regular weekly schedule, start with Lite. If a bakery needs different pickup limits at two branches, wants to close just one for a holiday or needs a list of upcoming pickups, see **[Pickup Desk on Contra · $35 once](https://contra.com/products/9OlOmYfK-pickup-desk-for-woo-commerce-or-time-slot-capacity-plugin)**.

| Feature | Lite · Free | Full · $35 one time |
| --- | --- | --- |
| Locations | One | Up to five, each with its own hours and capacity |
| Window length | 30 minutes | 15, 30 or 60 minutes |
| Order limit | 1–100 per window | 1–50 per location per window |
| Preparation time | Up to 24 hours | Up to seven days |
| Schedule | Weekly hours | Weekly hours and date-specific closures |
| Staff view | Pickup time on each order | Next 100 pickups with links to orders |

Both editions require a pickup-only, single-site store with classic checkout. There is no automatic migration between editions.

### What happens when the last place is booked?

The front counter accepts two orders at 09:00. The second order takes 09:00 off the list for that counter. A cancellation makes it available again while the time is still eligible. The side entrance has its own limit. This illustrated example uses test orders from the full edition.

![Test store showing the last place being taken and then released, followed by the edition comparison](docs/slot-demo.gif)

## Is Lite a fit?

Use it for a pickup-only bakery, florist or shop. It requires WordPress 6.5+, WooCommerce 9.0+, PHP 8.1+ and the classic checkout shortcode. The Checkout Block, express pay, mixed shipping and pickup, subscriptions and multiple locations are outside this edition. Configure local pickup separately. There is no trial, account or license key.

| At the counter | At checkout |
| --- | --- |
| Set open days and one daily opening period | Times follow the store time zone |
| Allow 1–100 orders per half hour | One order takes one place, regardless of item count |
| Set 0–1440 preparation minutes | Times too close to the current time are omitted |
| Cancel or fully refund an order | Its place becomes available again if the time is still eligible |

## Start on staging

1. Install the release ZIP under **Plugins → Add New Plugin → Upload Plugin**. Activate WooCommerce first. Pickup selection starts disabled.
2. Check that your assigned checkout page uses `[woocommerce_checkout]` and offers local pickup only. Switch off accelerated checkout.
3. Open **WooCommerce → Pickup Desk Lite**. Save the schedule and review the next available times. Enable the requirement and save.
4. Set capacity to one. Select the same future time in two test sessions. Submit one order, then the other. The second checkout should reject the old selection. Cancel the first test order and refresh to see the time again.
5. Test your theme and payment gateway in sandbox mode before using it with customers. Keep the schedule stable while bookings are outstanding.

## Feedback from stores

[Share a store experience](https://github.com/lukaszart88-star/pickup-desk-lite/issues/new?template=merchant-experience.yml) if you tried the plugin. The form distinguishes test installations from live use. Problems and unsuccessful installations are useful feedback too. Do not post customer information, order IDs, screenshots containing private data, access credentials or store URLs.

## Data and compatibility

Booking positions are held in a local database table with a unique key for each time and seat. The order keeps the pickup timestamp and label. The plugin does not send usage statistics. Both legacy and high-performance order storage (HPOS) are supported. [Read about data retention and operational limits](readme.txt).

The full edition and Lite have separate data. Finish outstanding reservations before switching. Do not run both editions at once.

## License

[GPL-2.0-or-later](LICENSE). This independent extension is maintained by STAY STRONG UNIVERSITY.
