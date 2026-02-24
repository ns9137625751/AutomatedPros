# Ticket Booking System

A comprehensive ticket booking system built with Laravel 11, featuring event management, ticket booking, payment processing, and role-based access control.

## Features

- 🔐 **Authentication & Authorization** - Sanctum-based API authentication with role-based access control
- 🎫 **Event Management** - Create, update, delete events with search and filtering
- 🎟️ **Ticket Booking** - Book tickets with quantity management and double booking prevention
- 💳 **Payment Processing** - Mock payment system with success/failure simulation
- 📧 **Email Notifications** - Queued email notifications for booking confirmations
- 🚀 **Caching** - Redis/Database caching for frequently accessed data
- ✅ **Comprehensive Testing** - 44 tests with 90%+ coverage
- 📚 **API Documentation** - Complete Postman collection included

## Tech Stack

- **Framework**: Laravel 11
- **Database**: MySQL
- **Authentication**: Laravel Sanctum
- **Queue**: Database driver
- **Cache**: Database driver (Redis recommended for production)
- **Testing**: PHPUnit with Feature & Unit tests

## Requirements

- PHP 8.2 or higher
- Composer
- MySQL 5.7 or higher
- Node.js & NPM (optional, for frontend)

## Installation

### 1. Clone the Repository

```bash
git clone <repository-url>
cd ticketbooking
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

```bash
# Copy environment file
copy .env.example .env

# Generate application key
php artisan key:generate
```

### 4. Configure Database

Edit `.env` file with your database credentials:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ticketbooking
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 5. Run Migrations & Seeders

```bash
# Create database tables
php artisan migrate

# Seed database with sample data
php artisan db:seed
```

### 6. Start the Application

```bash
# Start Laravel development server
php artisan serve

# In a separate terminal, start queue worker
php artisan queue:work
```

The application will be available at `http://localhost:8000`

## Seeded Data

After running `php artisan db:seed`, you'll have:

### Users (15 total)

**Admins (2):**
- admin@example.com / password
- admin2@example.com / password

**Organizers (3):**
- organizer1@example.com / password
- organizer2@example.com / password
- organizer3@example.com / password

**Customers (10):**
- customer1@example.com / password
- customer2@example.com / password
- ... (up to customer10@example.com)

### Events (5)
1. Summer Music Festival - Central Park Arena
2. Tech Conference 2024 - Convention Center
3. Food & Wine Expo - Grand Hotel Ballroom
4. Sports Championship - National Stadium
5. Art Gallery Opening - Modern Art Museum

### Tickets (15)
- 3 ticket types per event (VIP, Standard, Economy)
- Total: 15 tickets across all events

### Bookings (20)
- 20 bookings distributed among customers
- Mix of pending and confirmed statuses

## API Documentation

### Base URL
```
http://localhost:8000/api
```

### Authentication
All protected endpoints require Bearer token authentication:
```
Authorization: Bearer {your-token}
```

### Postman Collection

Import the Postman collection for easy API testing:
```
Ticket_Booking_API.postman_collection.json
```

**Steps:**
1. Open Postman
2. Click "Import"
3. Select `Ticket_Booking_API.postman_collection.json`
4. Update `base_url` variable if needed
5. Login to get token (automatically saved)

### Quick API Reference

#### Authentication
- `POST /api/register` - Register new user
- `POST /api/login` - Login user
- `POST /api/logout` - Logout user
- `GET /api/me` - Get current user

#### Events
- `GET /api/events` - List events (with pagination, search, filters)
- `GET /api/events/{id}` - Get event details
- `POST /api/events` - Create event (organizer)
- `PUT /api/events/{id}` - Update event (organizer)
- `DELETE /api/events/{id}` - Delete event (organizer)

#### Tickets
- `POST /api/events/{event_id}/tickets` - Create ticket (organizer)
- `PUT /api/tickets/{id}` - Update ticket (organizer)
- `DELETE /api/tickets/{id}` - Delete ticket (organizer)

#### Bookings
- `POST /api/tickets/{ticket_id}/bookings` - Create booking (customer)
- `GET /api/bookings` - List bookings (customer)
- `PUT /api/bookings/{id}/cancel` - Cancel booking (customer)

#### Payments
- `POST /api/bookings/{id}/payment` - Process payment (customer)
- `GET /api/payments/{id}` - Get payment details

## Testing

### Run All Tests
```bash
php artisan test
```

### Run Specific Test Suite
```bash
php artisan test --filter=AuthTest
php artisan test --filter=EventTest
php artisan test --filter=BookingTest
php artisan test --filter=PaymentTest
```

### Test Coverage
- **Total Tests**: 44
- **Total Assertions**: 151
- **Coverage**: 90%+
- **Success Rate**: 100%

## Queue Workers

The application uses queues for sending email notifications. Make sure to run the queue worker:

```bash
# Start queue worker
php artisan queue:work

# With options
php artisan queue:work --tries=3 --timeout=60

# Process one job (for testing)
php artisan queue:work --once
```

## Caching

Events list is cached for 1 hour. Cache is automatically cleared when events are created, updated, or deleted.

### Clear Cache Manually
```bash
php artisan cache:clear
```

## Role-Based Access Control

### Admin
- Full access to all resources
- Can manage all events, tickets, and bookings

### Organizer
- Can create and manage their own events
- Can create and manage tickets for their events
- Cannot access booking/payment endpoints

### Customer
- Can view all events and tickets
- Can create bookings and payments
- Can view and cancel their own bookings
- Cannot create or manage events/tickets

## Project Structure

```
ticketbooking/
├── app/
│   ├── Console/Commands/      # Artisan commands
│   ├── Http/
│   │   ├── Controllers/Api/   # API controllers
│   │   └── Middleware/        # Custom middleware
│   ├── Jobs/                  # Queue jobs
│   ├── Models/                # Eloquent models
│   ├── Notifications/         # Notification classes
│   ├── Services/              # Service classes
│   └── Traits/                # Reusable traits
├── database/
│   ├── factories/             # Model factories
│   ├── migrations/            # Database migrations
│   └── seeders/               # Database seeders
├── routes/
│   └── api.php                # API routes
├── tests/
│   ├── Feature/               # Feature tests
│   └── Unit/                  # Unit tests
└── storage/
    └── logs/                  # Application logs
```

## Key Features Implementation

### 1. Double Booking Prevention
Custom middleware prevents users from booking the same ticket multiple times:
```php
PreventDoubleBooking middleware
```

### 2. Payment Service
Simulates payment processing with 75% success rate:
```php
PaymentService::processPayment()
```

### 3. Query Scopes
Reusable query scopes for filtering:
```php
CommonQueryScopes trait
- searchByTitle()
- filterByDate()
```

### 4. Notifications
Queued email notifications for booking confirmations:
```php
BookingConfirmedNotification
SendBookingConfirmationJob
```

### 5. Caching
Events list cached for performance:
```php
Cache::remember('events_key', 3600, function() {...})
```

## Troubleshooting

### Queue Jobs Not Processing
```bash
# Make sure queue worker is running
php artisan queue:work

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

### Database Connection Error
```bash
# Check database credentials in .env
# Make sure MySQL is running
# Create database if it doesn't exist
mysql -u root -p
CREATE DATABASE ticketbooking;
```

### Cache Issues
```bash
# Clear all cache
php artisan cache:clear
php artisan config:clear
php artisan route:clear
```

### Permission Errors
```bash
# Windows
icacls storage /grant Users:F /T
icacls bootstrap/cache /grant Users:F /T

# Linux/Mac
chmod -R 775 storage bootstrap/cache
```

## Production Deployment

### 1. Environment Configuration
```env
APP_ENV=production
APP_DEBUG=false
QUEUE_CONNECTION=redis
CACHE_STORE=redis
```

### 2. Optimize Application
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### 3. Setup Supervisor (Queue Workers)
```ini
[program:ticketbooking-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /path/to/artisan queue:work --sleep=3 --tries=3
autostart=true
autorestart=true
numprocs=2
user=www-data
```

### 4. Configure Web Server
- Use Nginx or Apache
- Point document root to `/public`
- Enable HTTPS
- Configure proper permissions

## Documentation

- `API_DOCUMENTATION.md` - Complete API documentation
- `CUSTOM_IMPLEMENTATIONS.md` - Custom middleware, services, and traits
- `NOTIFICATIONS_CACHING.md` - Notifications and caching implementation
- `TEST_DOCUMENTATION.md` - Testing guide
- `TEST_SUMMARY.md` - Test coverage summary
- `QUICK_START.md` - Quick start guide

## Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open Pull Request

## Testing Before Commit

```bash
# Run tests
php artisan test

# Check code style (if configured)
./vendor/bin/phpcs

# Fix code style (if configured)
./vendor/bin/phpcbf
```

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Support

For issues, questions, or contributions, please open an issue in the repository.

## Changelog

### Version 1.0.0
- Initial release
- Complete authentication system
- Event management with caching
- Ticket booking with double booking prevention
- Payment processing with notifications
- Comprehensive test suite (90%+ coverage)
- Complete API documentation
- Postman collection

## Credits

Built with Laravel 11 and modern PHP practices.
