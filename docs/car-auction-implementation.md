<!-- Yii2 Car Auction detailed implementation -->

# Online Car Auction Platform – Yii2 Advanced Blueprint

## 1. System Architecture (Yii2-Specific)

### Template Choice
- **Yii2 Advanced** template provides isolated `frontend`, `backend`, `api` (optional) and `console` apps sharing `common` models/configs. This separation matches public UI, admin, REST, and background jobs requirements.

### Directory & Module Layout
- `common/models`: `User`, `Car`, `Auction`, `Bid`, `CarImage`, `Notification`, `forms/*`, `services/*`.
- `frontend/controllers`: `SiteController`, `AuctionController`, `BidController`, `DashboardController`, `ProfileController`.
- `frontend/views`: `site/*`, `auction/*`, `bid/_list`, `dashboard/*`, `profile/*`.
- `backend/modules/admin`: Yii2 module with `controllers`, `models`, `views`.
- `console/controllers`: `AuctionController` (cron runs `actionCloseExpired`), `WebSocketController`.
- `console/jobs`: `AuctionCloseJob`, `NotificationJob`, `ImageResizeJob`.
- `api/modules/v1`: REST controllers (optional) for mobile app.

### Component Configuration
- `common/config/main.php`: shared `components` (db, cache, mailer, queue, authManager, formatter), params, bootstrap queue.
- `frontend/config/main.php`: request/asset config, `user` identity, `urlManager` rules, Pusher/WebSocket component alias.
- `backend/config/main.php`: RBAC access control, admin module registration, log targets.
- `console/config/main.php`: queue driver (db/redis), controller map for migrations, websocket server definitions.
- `params.php`: file storage base URLs, bid settings (min increment, min interval).

### Recommended Extensions & Libraries
- `yiisoft/yii2-queue` (db/redis/beanstalk) for closing auctions & notifications.
- `yiisoft/yii2-imagine` for image resizing.
- `yiisoft/yii2-redis` for caching & pub/sub.
- `creocoder/yii2-flysystem-aws-s3` (or `league/flysystem-aws-s3-v3`) for cloud storage.
- `ratchet/pawl` or `cboden/ratchet` for native WebSockets.
- `pusher/pusher-php-server` or Ably/Firebase SDK for third-party broadcasting.
- `yiisoft/yii2-swiftmailer` (default) or Symfony Mailer for email.
- `yiisoft/yii2-authclient` if social sign-in desired.
- Common Yii behaviors: `TimestampBehavior`, `BlameableBehavior`, custom `SoftDeleteBehavior`.

### Real-Time Update Integration
1. **Option A – Self-hosted WebSocket**: Console command boots Ratchet server (`yii websocket/start`). Frontend registers JS client via `wss://ws.example.com`, authenticates via JWT/cookie token, listens to `auction.{id}` channel.
2. **Option B – Pusher/Ably**: Trigger `Yii::$app->pusher->trigger("auction-{$id}", 'bid.created', payload)` on bid save. Frontend uses JS SDK with auth endpoint.
3. **Option C – Long Poll/Pjax**: `yii\widgets\Pjax` wrapping bid list; JS `setInterval` triggers `$.pjax.reload()` every 2s.
4. **Yii2 Events**: `Bid::EVENT_AFTER_INSERT` dispatches `BidPlacedEvent`. Event handler publishes to queue/socket and updates caches.

### API Layer
- Create REST controllers (`api/modules/v1/controllers/AuctionController`) using Yii2 REST features. Provide endpoints for listing auctions, viewing details, placing bids (with OAuth2/JWT). Rate-limit via `yii\filters\RateLimiter`.

## 2. Frontend (within Yii2)

### View Structure
- `frontend/views/site/index`: hero search, featured auctions.
- `frontend/views/site/login`, `site/signup`.
- `frontend/views/auction/index`: GridView/ListView with filters, Pjax updates.
- `frontend/views/auction/view`: countdown timer, car gallery, bid history (Pjax/WebSocket), bid form.
- `frontend/views/auction/create` & `update`: multi-step ActiveForm with tabs (car info, auction details, images).
- `frontend/views/dashboard/index`: user stats, active auctions, bids.
- `frontend/views/dashboard/bids`: GridView of bids.
- `frontend/views/profile/view` & `profile/update`.
- `frontend/views/admin` served from module for admin panel.

### Widgets & Helpers
- `ActiveForm` + `kartik/fileinput` (optional) for multi-upload.
- `GridView` / `ListView` for listings; filterable by status, make, price.
- `DetailView` for car specs.
- `yii\widgets\Pjax` for bid list fallback.
- Custom `CountdownWidget` using Moment.js/Day.js.
- `Alert` widget for flash messages.

### Pages
1. **Home**: search, featured auctions, CTA.
2. **Auction Listing**: filter sidebar, pagination.
3. **Auction Detail**: gallery, countdown, real-time bids, specs, seller info.
4. **Create Auction**: wizard capturing car + auction data + images.
5. **User Dashboard**: cards for selling/bidding stats, quick links.
6. **Login/Register**: `site/login`, `site/signup`.
7. **Profile**: view/update personal info, manage notifications.
8. **Admin Panel**: accessible via `/admin`, includes dashboards, approvals.

### Real-Time Bid Updates
- Default: WebSocket subscription updates DOM (bid list, highest bid, countdown).
- Fallback: Pjax reload of `_bidList` partial every 2 seconds, comparing latest bid timestamp to avoid redundant renders.

## 3. Backend Functional Design

### User System
- `User` ActiveRecord with IdentityInterface.
- Registration: `SignupForm` handles validation, password hashing via `Yii::$app->security->generatePasswordHash()`.
- Login: `LoginForm` + `SiteController::actionLogin`.
- RBAC: Roles `user`, `admin`; permissions `manageAuction`, `approveAuction`, `placeBid`. Use migration to seed roles via `yii migrate --migrationPath=@console/migrations/rbac`.

### Auction System
- `AuctionController` actions: `index`, `view`, `create`, `update`, `delete`, `publish`, `my`. Apply AccessControl to restrict modifications to owner/admin.
- Models use `TimestampBehavior`, `BlameableBehavior`, `StatusBehavior`.
- Validation: `start_time` >= now+buffer, `end_time` > `start_time`, `starting_price` positive, require at least one car image.
- Status enum: `pending` (awaiting approval), `scheduled`, `active`, `ended`, `canceled`. Use constants + attribute labels.
- Service layer `AuctionService::create($form)` orchestrates car save, images, auction record, queueing job for start.

### Bidding System
- `BidController::actionCreate($auctionId)` accepts POST via AJAX.
- Service `BiddingService::place($auction, $user, $amount)`:
  1. Wrap in `Yii::$app->db->transaction()`.
  2. `SELECT ... FOR UPDATE` on auction to inspect current highest bid & status.
  3. Validate auction active & user not seller & amount >= current + increment.
  4. Insert bid, update cached highest bid, push event.
- Prevent duplicates by unique index `(auction_id, user_id, price)` or server check.
- Return JSON response for AJAX clients.

### Notification Flow
- `NotificationService` writes to `notification` table and enqueues email job via queue.
- Templates stored under `mail/auction/*`.

### Pseudocode Snippet
```
public function actionCreate($id)
{
    Yii::$app->response->format = Response::FORMAT_JSON;
    $auction = Auction::findOne($id);
    if (!$auction) {
        throw new NotFoundHttpException();
    }
    $amount = Yii::$app->request->post('amount');
    $bid = $this->biddingService->place($auction, Yii::$app->user->identity, $amount);
    return ['success' => true, 'bidId' => $bid->id, 'highest' => $bid->price];
}
```

## 4. Database Schema (MySQL)

### Tables & Key Columns
- `user`: `id PK`, `username` (unique), `auth_key`, `password_hash`, `password_reset_token`, `email` (unique), `role`, `status`, `created_at`, `updated_at`, `last_login_at`.
  - Indexes: `UNIQUE(email)`, `UNIQUE(username)`, `idx_user_role`.

- `car`: `id PK`, `user_id FK user(id)`, `make`, `model`, `year`, `mileage`, `vin`, `description`, `condition`, `created_at`, `updated_at`, `is_deleted TINYINT`.
  - Indexes: `idx_car_user`, `idx_car_make_model_year`.

- `car_image`: `id PK`, `car_id FK car(id)`, `path`, `thumbnail_path`, `storage_driver`, `sort_order`, `created_at`.
  - Index: `idx_car_image_car`.

- `auction`: `id PK`, `car_id FK car(id)`, `user_id FK user(id)`, `start_time`, `end_time`, `starting_price`, `current_price`, `reserve_price`, `status`, `winner_bid_id FK bid(id) NULL`, `approved_by`, `approved_at`, `created_at`, `updated_at`, `deleted_at`.
  - Indexes: `idx_auction_status`, `idx_auction_end_time`, `idx_auction_user`, `idx_auction_car`.

- `bid`: `id PK`, `auction_id FK auction(id)`, `user_id FK user(id)`, `price DECIMAL(12,2)`, `created_at`, `ip_address`, `user_agent`.
  - Indexes: `idx_bid_auction_created`, `idx_bid_user`, `UNIQUE(auction_id, user_id, price)` (optional).

- `notification`: `id PK`, `user_id FK user(id)`, `type`, `message`, `payload JSON`, `is_read`, `created_at`.
  - Index: `idx_notification_user_read`.

### Relationships
- user 1:N car, auction, bid, notification.
- car 1:1 auction (per listing) but supports multiple auctions historically if needed.
- auction 1:N bid, belongs to car & seller (user).
- bid belongs to auction & bidder.
- `car_image` ties to car; `auction` references `car`.

### ERD Description (text)
`User` —(1:M)→ `Car` —(1:1)→ `Auction` —(1:M)→ `Bid`; `User` —(1:M)→ `Bid`; `Car` —(1:M)→ `CarImage`; `User` —(1:M)→ `Notification`. `Auction` optionally references `winner_bid_id` for fastest lookups.

## 5. Real-Time Bidding Mechanism

### Option A: WebSockets (Ratchet)
1. Console command `yii websocket/start` spins up Ratchet server on port 8080.
2. Server authenticates via token (JWT or signed query).
3. When `BiddingService` saves a bid, it emits `BidPlacedEvent`.
4. Event handler publishes payload (`auctionId`, `bidId`, `price`, `user`) to Ratchet clients subscribed to `auction-{id}`.
5. JS updates highest bid, list, countdown.

### Option B: Pusher/Ably/Firebase
- Configure component in `common/config/main.php`:
```
'pusher' => [
    'class' => \Pusher\Pusher::class,
    'app_id' => getenv('PUSHER_APP_ID'),
    'key' => getenv('PUSHER_KEY'),
    'secret' => getenv('PUSHER_SECRET'),
    'cluster' => getenv('PUSHER_CLUSTER'),
    'useTLS' => true,
],
```
- Trigger events after bid insert. Frontend uses Pusher JS to subscribe.

### Option C: Pjax Polling
- Wrap bid list partial with `Pjax::begin(['id' => 'bid-list', 'timeout' => 5000]);`.
- JS `setInterval(() => $.pjax.reload({container:'#bid-list'});, 2000);`.

### Race Condition Prevention
- Acquire row-level lock on `auction` while evaluating highest bid.
- Use DB constraints (check amount > current) and server-side logic.
- Wrap entire placement + notification in single DB transaction. Example:
```
$transaction = Yii::$app->db->beginTransaction();
try {
    $auction = Auction::find()->where(['id' => $id])->forUpdate()->one();
    if ($auction->isEnded()) throw new AuctionClosedException();
    if ($amount <= $auction->current_price) throw new InvalidBidException();
    $bid->save(false);
    $auction->current_price = $amount;
    $auction->save(false);
    $transaction->commit();
} catch (\Throwable $e) {
    $transaction->rollBack();
    throw $e;
}
```

## 6. File Storage & Image Upload

### Local Storage Flow
1. `AuctionForm` handles `UploadedFile::getInstances($model, 'images')`.
2. Iterate, save to `@frontend/web/uploads/{userId}/{uuid}.{ext}`.
3. Store relative path in `car_image`.
4. Generate thumbnail via Imagine: `Image::thumbnail($path, 800, 600)->save($thumbPath);`.

### AWS S3 Flow
- Configure Flysystem component:
```
'fs' => [
    'class' => 'creocoder\flysystem\AwsS3Filesystem',
    'key' => getenv('AWS_KEY'),
    'secret' => getenv('AWS_SECRET'),
    'bucket' => getenv('AWS_BUCKET'),
    'region' => getenv('AWS_REGION'),
    'prefix' => 'cars/',
],
```
- Replace local save with `$filesystem->writeStream($path, fopen($temp, 'r'));`.
- Store CDN URL in `car_image.path`.

### Multiple Upload UI
- Use `ActiveForm` + `fileInput(['multiple' => true, 'accept' => 'image/*'])`.
- Validate file size & mime via `image` validator rules.

## 7. Security Requirements
- **CSRF**: Enabled by default; add `<?= Html::csrfMetaTags(); ?>` in layout; require `_csrf` token on AJAX bids.
- **Validation**: All forms define `rules()` ensuring sanitized data; use `HtmlPurifier` for descriptions.
- **Access Control**: `behaviors()` in controllers with `AccessControl` filter; only owners/admins can edit/delete.
- **RBAC**: `authManager` with hierarchies ensuring admin inherits user permissions.
- **Rate Limiting**: Apply `RateLimiter` behavior to REST controllers (bids, login attempts).
- **Spam Prevention**: throttle bids per user/time, reCAPTCHA on signup, email verification.
- **Data Integrity**: Use `yii\filters\VerbFilter` to restrict HTTP verbs; log audit trails using `yii\log\DbTarget`.
- **Input Sanitization**: `HtmlPurifier::process($model->description)` before render; encode outputs.

## 8. Admin Module (`modules/admin`)
- Structure:
  - `modules/admin/Module.php`
  - `modules/admin/controllers/UserController`, `AuctionController`, `ContentController`, `DashboardController`.
  - `modules/admin/views/...`.
- Features:
  - Approve/reject auctions (change status, add notes).
  - Manage users (activate/deactivate, assign roles).
  - Remove abusive bids/comments.
  - Dashboard widgets: total auctions, active bids, revenue, top sellers (use Chart.js or Yii widgets).
  - Reports with `GridView` + filters exportable to CSV (via `yii2-export` optional).
- Access enforced via `rbac` + `AccessControl`.

## 9. Automatic Auction Closing & Notifications

### Console Command
```
namespace console\controllers;

class AuctionController extends Controller
{
    public function actionCloseExpired()
    {
        $jobs = Auction::find()->where(['status' => Auction::STATUS_ACTIVE])
            ->andWhere(['<=', 'end_time', time()])
            ->select('id')->column();
        foreach ($jobs as $auctionId) {
            Yii::$app->queue->push(new AuctionCloseJob(['auctionId' => $auctionId]));
        }
    }
}
```

### Queue Job
```
class AuctionCloseJob extends BaseObject implements JobInterface
{
    public $auctionId;
    public function execute($queue)
    {
        $transaction = Yii::$app->db->beginTransaction();
        $auction = Auction::find()->forUpdate()->where(['id'=>$this->auctionId])->one();
        if (!$auction || $auction->status !== Auction::STATUS_ACTIVE) { $transaction->rollBack(); return; }
        $winningBid = $auction->getBids()->orderBy(['price'=>SORT_DESC, 'created_at'=>SORT_ASC])->one();
        if ($winningBid) {
            $auction->winner_bid_id = $winningBid->id;
            $auction->status = Auction::STATUS_ENDED;
            $auction->save(false);
            NotificationService::notifyWinner($winningBid);
            NotificationService::notifySeller($auction, $winningBid);
        } else {
            $auction->status = Auction::STATUS_ENDED;
            $auction->save(false);
        }
        $transaction->commit();
    }
}
```

### Scheduling
- Cron: `* * * * * /var/www/yii queue/run --verbose=1 --isolate=0`.
- Alternative: `yii queue/listen`.
- For WebSocket server use Supervisor/systemd to keep process alive.

## 10. Deployment & Scalability

### Production Configuration
- `environments/prod/common/config/main-local.php`: DB credentials, Redis cache, mail transport.
- Disable debug modules, enable schema caching.
- `config-prod.php` includes CDN URLs for images and secure cookies (`cookieValidationKey`).

### Deployment Steps
1. `composer install --no-dev --optimize-autoloader`.
2. `php yii migrate --interactive=0` plus RBAC migrations.
3. `php yii cache/flush-all`.
4. Run `yii asset/compress` if needed.
5. Ensure `runtime/`, `web/assets/`, `frontend/web/uploads/` writable (`chmod -R 775` or Windows ACL).
6. Configure web server:
   - **Nginx**: `server` blocks pointing to `frontend/web/index.php` and `backend/web/index.php`.
   - Enable HTTPS, HTTP/2, gzip.
7. Setup `Supervisor` for `yii queue/listen`, `yii websocket/start`.
8. Configure cron for `auction/close-expired`.

### Scalability Considerations
- **DB Indexing**: indexes on `auction.status`, `auction.end_time`, `bid.auction_id`, `bid.created_at`.
- **Caching**: Redis for homepage & listing fragments; use `tagDependency` to invalidate on changes.
- **CDN**: Serve `uploads` via CloudFront/S3 or Nginx caching.
- **Load Balancing**: Sticky sessions for WebSockets; use Redis pub/sub to broadcast across WS nodes.
- **Queueing**: Use Redis/Beanstalkd for notification and image jobs to avoid blocking web requests.
- **Pagination/Lazy Loading**: Apply to listings, bid history; infinite scrolling with `ListView`.
- **Horizontal Scaling**: Stateless app servers + shared session storage (DB/Redis).

## Request/Response Flow (Text Diagram)
```
[Browser] --create auction--> [Frontend Controller] --forms--> [AuctionService]
    -> [Car + Auction AR Save] -> [Queue ImageResizeJob]
    -> Response view

[Browser Bid Form] --AJAX POST--> [BidController::actionCreate]
    -> [BiddingService + Transaction] -> [Bid AR]
    -> [Event] -> [Queue/WebSocket/Pusher]
    <- JSON (success/highest)

[Cron] -> [Console AuctionController::actionCloseExpired]
    -> [Queue AuctionCloseJob] -> [Job selects highest bid]
    -> [NotificationService] -> [Email + Notification table]
```

## Best Practices Recap
- Use Service + Repository layers to keep controllers thin.
- Centralize status constants and transitions.
- Cover critical flows with Codeception tests (functional + unit).
- Monitor queue/websocket health via Supervisor logs.
- Implement feature flags in `params.php` (e.g., toggle WebSocket vs Pjax).
- Document env vars in `.env.example`.

---

This document translates the high-level plan into a concrete implementation guide covering architecture, frontend/backoffice interactions, database design, real-time mechanisms, storage, security, admin tooling, automation, deployment, and scalability tailored to Yii2.

