# issues-without-sdk

A Laravel 13 app that fails on purpose, to show what Laravel Cloud's Issues captures with no error-tracking package installed.

| Route | What happens |
| --- | --- |
| `GET /invoices/{id}/pay` | Throws `PaymentDeclined`, with `context()` data and a Laravel Context value |
| `GET /reports/average` | Divides by zero when no sales are given |
| `GET /webhooks/notify` | Reports a failed HTTP call with `report()` and still answers 200 |
| `GET /missing` | 404, which Laravel does not report |
| `POST /signup` | Validation error, which Laravel does not report |

`php artisan invoices:sync` also fails, and is scheduled hourly.

Deploy it on Laravel Cloud with this folder as the root directory. Issues is on by default for new applications.
