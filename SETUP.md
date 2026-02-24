# Quick Setup Guide

## Prerequisites
- PHP 8.2+
- Composer
- MySQL 5.7+

## Setup Steps

### 1. Install Dependencies
```bash
composer install
```

### 2. Configure Environment
```bash
copy .env.example .env
php artisan key:generate
```

### 3. Configure Database
Edit `.env`:
```env
DB_DATABASE=ticketbooking
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 4. Setup Database
```bash
php artisan migrate:fresh --seed
```

### 5. Start Application
```bash
# Terminal 1: Start server
php artisan serve

# Terminal 2: Start queue worker
php artisan queue:work
```

## Test Credentials

### Admins
- admin@example.com / password
- admin2@example.com / password

### Organizers
- organizer1@example.com / password
- organizer2@example.com / password
- organizer3@example.com / password

### Customers
- customer1@example.com / password
- customer2@example.com / password
- ... (up to customer10@example.com)

## Quick Test

### 1. Login
```bash
POST http://localhost:8000/api/login
{
    "email": "customer1@example.com",
    "password": "password"
}
```

### 2. Get Events
```bash
GET http://localhost:8000/api/events
Authorization: Bearer {token}
```

### 3. Create Booking
```bash
POST http://localhost:8000/api/tickets/1/bookings
Authorization: Bearer {token}
{
    "quantity": 2
}
```

## Import Postman Collection

1. Open Postman
2. Click "Import"
3. Select `Ticket_Booking_API.postman_collection.json`
4. Use "Login" request to get token
5. Token is automatically saved for other requests

## Seeded Data Summary

- **Users**: 15 (2 admins, 3 organizers, 10 customers)
- **Events**: 5 events with different themes
- **Tickets**: 15 tickets (3 types per event: VIP, Standard, Economy)
- **Bookings**: 20 bookings across customers

## Run Tests
```bash
php artisan test
```

Expected: 44 tests passing with 151 assertions

## Troubleshooting

### Queue not working?
```bash
php artisan queue:work
```

### Cache issues?
```bash
php artisan cache:clear
```

### Database errors?
```bash
# Check MySQL is running
# Verify credentials in .env
# Create database manually if needed
```

## Next Steps

1. ✅ Import Postman collection
2. ✅ Login with test credentials
3. ✅ Test API endpoints
4. ✅ Check email logs in `storage/logs/laravel.log`
5. ✅ Review documentation in `README.md`

## Documentation Files

- `README.md` - Complete documentation
- `API_DOCUMENTATION.md` - API reference
- `TEST_DOCUMENTATION.md` - Testing guide
- `QUICK_START.md` - This file
- `Ticket_Booking_API.postman_collection.json` - Postman collection

## Support

For detailed documentation, see `README.md`
