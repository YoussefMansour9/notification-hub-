# Quick Start

## 1. Run Backend API (Terminal 1)

```bash
cd /Users/youssefmansour/notification\ hub
php -S localhost:8000 -t api/
```

This starts the API server on `http://localhost:8000`.

## 2. Run Frontend UI (Terminal 2)

```bash
cd /Users/youssefmansour/notification\ hub
php -S localhost:3000 -t ui/
```

Open `http://localhost:3000` in your browser.

## 3. Test End-to-End

1. Open `http://localhost:3000`
2. Fill the form and click **Send Notification**
3. Watch deliveries appear in the table
4. Click **Process Next** to simulate delivery
5. Check stats update in real-time

## 4. Run Automated Tests

```bash
cd /Users/youssefmansour/notification\ hub
vendor/bin/phpunit
```

```bash
php tests/test-integration.php
```

## Architecture

| Layer | Technology |
|-------|------------|
| Frontend | HTML + vanilla JS |
| API | PHP built-in server |
| Backend | Notification Hub package |
| Database | SQLite (file-based) |

## Key Features Tested

- Multi-channel notifications (Email, SMS, Push, Slack)
- Idempotency (duplicate prevention)
- State machine (Pending → Processing → Sent/Failed)
- Queue processing (simulate worker)
- SQLite persistence (no MySQL required)
