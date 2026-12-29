# Order service

## Commands
- One test file: `vendor/bin/phpunit tests/Payment/RefundTest.php`
- Everything CI checks: `composer check`

## Conventions
- Amounts are integers in cents: 59.90 EUR is `5990`.
- `src/Legacy` is still in use. Take patterns for new code from `src/Payment`.

## Migrations
- Put schema changes into new files in `migrations/`. Released ones stay as is.

## Done means
- `composer check` passes, and the answer names the tests that ran.
