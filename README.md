## DriveBid – Online Car Auctions (Yii2)

This repository now hosts **DriveBid**, a full-featured car auction platform built on Yii2. Buyers can browse live auctions, place real-time bids, and get instant updates. Sellers can upload vehicles, schedule auctions, and manage inventory, while admins moderate listings and users.

### Features
- User registration/login with RBAC roles (`user`, `admin`)
- Car + auction creation wizard with multi-image upload, Imagine thumbnails, and optional S3 storage
- Live auction listing and detail pages with countdown timers and Pjax-backed bid streams
- Atomic bidding workflow with transactional locking and Pusher/long-polling updates
- Background job to auto-close auctions, choose winners, and notify seller + buyer
- Admin module (`/admin`) to approve auctions, manage users, and review KPIs

---

## 1. Requirements
- PHP 8.0+ (tested with 8.1)
- MySQL 5.7+ (JSON column support)
- Redis (sessions/cache/pub-sub optional)
- Composer

Optional:
- AWS S3 credentials (for remote storage)
- Pusher/Ably keys (for realtime broadcasting)

---

## 2. Installation
```bash
composer install
cp .env.example .env        # if you prefer dotenv, otherwise export vars
php yii migrate             # creates user/car/auction/bid/... tables
php yii migrate --migrationPath=@yii/rbac/migrations
php yii rbac/init           # seeds base roles & permissions
```

Update `config/db.php`, `config/params.php`, or environment variables for:
- DB credentials
- Pusher (`PUSHER_APP_ID`, `PUSHER_KEY`, `PUSHER_SECRET`, `PUSHER_CLUSTER`)
- AWS (`AWS_KEY`, `AWS_SECRET`, `AWS_BUCKET`, etc.)
- Redis host/port if not localhost

Assets live in `web/`, so point your vhost (or `php yii serve`) there.

---

## 3. Runtime Services
| Service | Command | Purpose |
| --- | --- | --- |
| HTTP server | `php yii serve -t web/` or nginx/apache | Frontend |
| Queue worker | `php yii queue/listen` | Executes `AuctionCloseJob`, notification jobs |
| Cron | `* * * * * php yii auction/close-expired` | Finds finished auctions and enqueues jobs |
| WebSocket/Reactor | optional (Pusher hosted) | Realtime bid feed |

If you prefer self-hosted WebSockets, swap the `realtime` component for your implementation.

---

## 4. File Storage
- Default: local filesystem (`@app/web/uploads`)
- Configure AWS S3 via `params['aws']` to enable remote storage (uses Flysystem v3)
- Thumbnails generated with `yii\imagine\Image` (local-only)

---

## 5. Key Modules
### Frontend
- `SiteController`: home, auth, signup
- `AuctionController`: browse/live detail CRUD, publish workflow
- `BidController`: AJAX bids + validation, JSON responses
- `DashboardController` / `ProfileController`
- Views under `views/auction`, `views/dashboard`, `views/profile`

### Backend/Admin
- Module registered at `/admin`
- Controllers: `DefaultController`, `AuctionController`, `UserController`
- Requires `admin` role (assign via RBAC or database)

### Services
- `AuctionService`: orchestrates car + auction creation, image processing
- `BiddingService`: transactional bidding, anti-race logic, realtime broadcast
- `NotificationService`: DB + email (extendable) notifications

### Console + Jobs
- `commands/AuctionController::actionCloseExpired`
- `commands/RbacController::actionInit`
- `jobs/AuctionCloseJob`

---

## 6. Realtime Bidding
The default `realtime` component uses `app\components\PusherComponent`. Configure keys in `config/params.php`. Controllers/services broadcast on channels `auction-{id}` when bids arrive. Fallback polling uses Pjax every 2s (see `views/auction/view.php`).

To switch to Ably/Ratchet, replace the component and update `BiddingService::broadcastBid()`.

---

## 7. Security & Access
- CSRF enabled globally
- Controllers use `AccessControl` + RBAC checks
- Inputs validated via model rules and `HtmlPurifier`
- Rate limiting can be added by attaching `RateLimiter` to bid/API controllers
- Notifications written to `notification` table + queue for emails

---

## 8. Admin Workflow
1. Seller submits auction → status `pending`
2. Admin approves in `/admin/auction/index` → status `active`
3. Background cron closes auction at `end_time`, determines winner, fires notifications

---

## 9. Tests
The original Codeception suites remain configured (`tests/`). Update credentials in `config/test_db.php` and run:
```bash
vendor/bin/codecept run unit,functional
```

---

## 10. Next Steps
- Hook up REST API module when mobile clients are needed
- Add Supervisor/systemd units for queue + cron
- Integrate payments/escrow service before enabling real transactions
- Expand acceptance tests to cover bidding edge cases

Enjoy building on DriveBid! Contributions and issues are welcome.*** End Patch
