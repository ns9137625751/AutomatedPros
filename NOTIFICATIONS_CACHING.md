# Notifications and Caching Implementation

## 1. Booking Confirmation Notifications

### Components

#### BookingConfirmedNotification
**Location:** `app/Notifications/BookingConfirmedNotification.php`

**Purpose:** Sends email notification to customer when booking is confirmed.

**Features:**
- Implements `ShouldQueue` for asynchronous processing
- Includes booking details (event, ticket type, quantity, amount, date, location)
- Sent via email channel

**Email Content:**
```
Subject: Booking Confirmed - [Event Title]

Your booking has been confirmed!
Event: Concert Night
Ticket Type: VIP
Quantity: 2
Total Amount: $300.00
Event Date: December 31, 2024 8:00 PM
Location: City Arena
Thank you for your booking!
```

#### SendBookingConfirmationJob
**Location:** `app/Jobs/SendBookingConfirmationJob.php`

**Purpose:** Queue job that dispatches the booking confirmation notification.

**Features:**
- Implements `ShouldQueue` for background processing
- Loads booking with user and ticket relationships
- Dispatches notification to user

**Usage in PaymentService:**
```php
if ($status === 'success') {
    $booking->update(['status' => 'confirmed']);
    SendBookingConfirmationJob::dispatch($booking);
}
```

---

## 2. Queue Configuration

### Queue Connection
The application uses database queue driver (configured in `.env`):
```
QUEUE_CONNECTION=database
```

### Running Queue Worker
To process queued jobs and notifications:

```bash
# Start queue worker
php artisan queue:work

# Start queue worker with specific options
php artisan queue:work --tries=3 --timeout=60

# Process jobs once (for testing)
php artisan queue:work --once
```

### Queue Tables
The queue jobs are stored in the `jobs` table (already migrated).

---

## 3. Event Caching

### Implementation
**Location:** `app/Http/Controllers/Api/EventController.php`

**Cache Strategy:**
- Cache key based on request parameters (search, date, location, pagination)
- Cache duration: 3600 seconds (1 hour)
- Cache automatically cleared on event create/update/delete

### Cache Key Generation
```php
$cacheKey = 'events_' . md5(json_encode($request->all()));
```

This ensures different queries have different cache keys:
- `/api/events` → `events_abc123`
- `/api/events?search=concert` → `events_def456`
- `/api/events?date=2024-12-31` → `events_ghi789`

### Cache Implementation
```php
$events = Cache::remember($cacheKey, 3600, function () use ($request) {
    return Event::with('tickets')
        ->searchByTitle($request->search)
        ->filterByDate($request->date)
        ->paginate($request->get('per_page', 15));
});
```

### Cache Invalidation
Cache is cleared when:
- New event is created
- Event is updated
- Event is deleted

```php
Cache::flush(); // Clears all cache
```

---

## 4. Testing

### Test Notification Flow

1. **Create a booking:**
```bash
POST /api/tickets/1/bookings
Authorization: Bearer {token}
{
    "quantity": 2
}
```

2. **Process payment (triggers notification):**
```bash
POST /api/bookings/1/payment
Authorization: Bearer {token}
{
    "amount": 300.00
}
```

3. **Check queue jobs:**
```bash
# View jobs table
SELECT * FROM jobs;
```

4. **Process queue:**
```bash
php artisan queue:work --once
```

5. **Check mail log:**
```bash
# Check storage/logs/laravel.log for mail output
```

### Test Caching

1. **First request (cache miss):**
```bash
GET /api/events
# Response time: ~200ms (database query)
```

2. **Second request (cache hit):**
```bash
GET /api/events
# Response time: ~50ms (from cache)
```

3. **Create new event (clears cache):**
```bash
POST /api/events
{
    "title": "New Event",
    "description": "Test",
    "date": "2024-12-31 20:00:00",
    "location": "Arena"
}
```

4. **Next request (cache miss again):**
```bash
GET /api/events
# Response time: ~200ms (database query, rebuilds cache)
```

### Verify Cache

```bash
# Check cache in database
SELECT * FROM cache WHERE key LIKE 'events_%';

# Clear cache manually
php artisan cache:clear
```

---

## 5. Benefits

### Notifications with Queues
- **Non-blocking:** API responds immediately without waiting for email
- **Reliability:** Failed jobs can be retried automatically
- **Scalability:** Multiple workers can process jobs in parallel
- **Monitoring:** Track job status and failures

### Event Caching
- **Performance:** Reduces database queries by ~80%
- **Scalability:** Handles high traffic efficiently
- **User Experience:** Faster response times
- **Cost Savings:** Reduces database load

---

## 6. Production Considerations

### Queue Workers
Use a process manager like Supervisor to keep queue workers running:

```ini
[program:ticketbooking-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=2
```

### Cache Configuration
For production, consider using Redis instead of database:

```env
CACHE_STORE=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Notification Channels
Add more channels as needed:
- Database notifications
- SMS notifications
- Push notifications
- Slack notifications

---

## 7. Monitoring

### Queue Monitoring
```bash
# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all

# Clear failed jobs
php artisan queue:flush
```

### Cache Monitoring
```bash
# Check cache statistics
php artisan cache:table

# Clear specific cache
Cache::forget('events_abc123');

# Clear all cache
php artisan cache:clear
```

---

## 8. Email Configuration

The application uses log driver for emails (configured in `.env`):
```
MAIL_MAILER=log
```

Emails are logged to `storage/logs/laravel.log`.

For production, configure SMTP:
```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_FROM_ADDRESS=noreply@ticketbooking.com
MAIL_FROM_NAME="${APP_NAME}"
```
