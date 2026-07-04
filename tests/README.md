# Testing Guide

## The Problem

Tests fail because `PdoDeliveryRepository` uses MySQL-specific SQL (`ON DUPLICATE KEY UPDATE`), which fails on SQLite.

## Two Testing Options

### Option A: MySQL (Production)

1. Start MySQL
2. Run: `mysql -u root -p notification_hub < schema.sql`
3. Run: `php tests/test-full-flow.php`

### Option B: SQLite (Development/Testing)

Create a SQLite-compatible repository or use the in-memory approach shown in the domain tests.

## What Works Right Now

Run unit tests (no database needed):
```bash
vendor/bin/phpunit
```

This tests:
- DeliveryStatus transitions (state machine)
- RecipientPreferences logic
- RetryPolicy calculations
- Delivery aggregate behavior

## To Test End-to-End

You need:
1. MySQL running with `notification_hub` database
2. Run `schema.sql` to create tables
3. Update `tests/test-full-flow.php` with your DB credentials
4. Run the test script

## UI Testing

The HTML UI is frontend-only. To make it functional:
1. Start a PHP server: `php -S localhost:8000 -t ui/`
2. Implement a backend API that handles the form submissions
3. Point the UI JavaScript to the API endpoints
