# Infrangible Review Requests

Asks customers by mail for reviews of the products they ordered, some days after the shipment. Only customers who agreed
to it in the checkout get a mail, and every mail has a link to end them.

## Which orders get a mail

- **With consent:** the customer selected an optional agreement in the checkout. The agreement and its storage come from
  [Infrangible Checkout Agreements](https://www.infrangible.dev/modules/checkout-agreement).
- **From a set date on:** older orders get no mails. If the mails are enabled without a date, the current day is set.
- **Shipped long enough ago:** the days count from the last shipment, or from the order if nothing was shipped, for
  example with virtual products.
- **With the selected order statuses,** by default complete. Canceled and closed orders and orders on hold get no mail.
- **Not after an objection:** customers who used the link in a mail get no further mails for any order with the same
  email address.

Every order gets at most one mail. A mail that cannot be sent is tried again with the next run. Every mail is added to
the comments of the order, which are not visible to the customer.

## The mail

The mail is sent in the language of the store view of the order. It lists the ordered products with links to their
reviews, without canceled and refunded products and the ones that have no page in the shop anymore. If no product is
left, no mail is sent.

The template can be replaced under Marketing > Email Templates and use these variables:

| Variable                         | Content                              |
|----------------------------------|--------------------------------------|
| `{{var order.increment_id}}`     | Order number                         |
| `{{var request.customer_name}}`  | Name of the customer                 |
| `{{var request.order_date}}`     | Date of the order                    |
| `{{var request.objection_url}}`  | Link to end the mails; keep it       |
| `{{var products_html\|raw}}`     | List of the products with links      |

## Setup

1. Create an optional agreement for the requests under Stores > Settings > Terms and Conditions, see Infrangible
   Checkout Agreements.
2. Select it under Stores > Configuration > Infrangible Solutions > Review Requests and enable the mails.
3. If guests can order, allow them to write reviews: Stores > Configuration > Catalog > Catalog > Product Reviews.

Requests for reviews count as advertising in many countries, so they need a consent. Please have the text of the
agreement checked if in doubt.

## Running

The cron job `task_order_review_reminder` runs every day. The time can be changed under Stores > Configuration > Tasks >
Review Requests. Infrangible Solutions > Tasks > Runs lists every run with its log.

To see which mails are due without sending them:

```bash
bin/magento task:order_review_reminder --console --test
```

`--store_code=<code>` limits a run to one store view.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.6 or newer
- PHP 8.1 or newer

The module works with Luma and with the Hyvä theme.

## Installation

```bash
composer require infrangible/m2-order-review-reminder
bin/magento module:enable Infrangible_OrderReviewReminder
bin/magento setup:upgrade
```

In production mode, also run `bin/magento setup:di:compile` and `bin/magento setup:static-content:deploy`.

## License

Infrangible Review Requests is licensed under the MIT License - see the LICENSE file for details.
