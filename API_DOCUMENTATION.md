# Ticket Booking API Documentation

## Base URL
```
http://localhost:8000/api
```

## Authentication
All protected endpoints require Bearer token authentication:
```
Authorization: Bearer {your-token}
```

---

## User APIs

### POST /api/register
Register a new user.

**Request:**
```json
{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "password123",
    "password_confirmation": "password123",
    "phone": "1234567890",
    "role": "customer"
}
```

**Response (201):**
```json
{
    "user": {
        "id": 1,
        "name": "John Doe",
        "email": "john@example.com",
        "role": "customer"
    },
    "token": "1|abc123..."
}
```

### POST /api/login
Login user.

**Request:**
```json
{
    "email": "john@example.com",
    "password": "password123"
}
```

**Response (200):**
```json
{
    "user": {...},
    "token": "2|xyz789..."
}
```

### POST /api/logout
Logout current user (requires authentication).

**Response (200):**
```json
{
    "message": "Logged out successfully"
}
```

### GET /api/me
Get current authenticated user.

**Response (200):**
```json
{
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "customer"
}
```

---

## Event APIs

### GET /api/events
Get all events with pagination, search, and filters.

**Query Parameters:**
- `search` - Search in title or description
- `date` - Filter by date (YYYY-MM-DD)
- `location` - Filter by location
- `per_page` - Items per page (default: 15)
- `page` - Page number

**Example:**
```
GET /api/events?search=concert&location=arena&per_page=10&page=1
```

**Response (200):**
```json
{
    "current_page": 1,
    "data": [
        {
            "id": 1,
            "title": "Concert Night",
            "description": "Amazing concert",
            "date": "2024-12-31 20:00:00",
            "location": "City Arena",
            "tickets": [...]
        }
    ],
    "per_page": 15,
    "total": 50
}
```

### GET /api/events/{id}
Get single event with tickets.

**Response (200):**
```json
{
    "id": 1,
    "title": "Concert Night",
    "description": "Amazing concert",
    "date": "2024-12-31 20:00:00",
    "location": "City Arena",
    "tickets": [
        {
            "id": 1,
            "type": "VIP",
            "price": "150.00",
            "quantity": 100
        }
    ],
    "creator": {...}
}
```

### POST /api/events
Create new event (organizer only).

**Request:**
```json
{
    "title": "Concert Night",
    "description": "Amazing concert event",
    "date": "2024-12-31 20:00:00",
    "location": "City Arena"
}
```

**Response (201):**
```json
{
    "id": 1,
    "title": "Concert Night",
    "description": "Amazing concert event",
    "date": "2024-12-31 20:00:00",
    "location": "City Arena",
    "created_by": 2
}
```

### PUT /api/events/{id}
Update event (organizer only - own events).

**Request:**
```json
{
    "title": "Updated Concert Night",
    "location": "New Arena"
}
```

**Response (200):**
```json
{
    "id": 1,
    "title": "Updated Concert Night",
    "location": "New Arena",
    ...
}
```

### DELETE /api/events/{id}
Delete event (organizer only - own events).

**Response (200):**
```json
{
    "message": "Event deleted successfully"
}
```

---

## Ticket APIs

### POST /api/events/{event_id}/tickets
Create ticket for event (organizer only).

**Request:**
```json
{
    "type": "VIP",
    "price": 150.00,
    "quantity": 100
}
```

**Response (201):**
```json
{
    "id": 1,
    "type": "VIP",
    "price": "150.00",
    "quantity": 100,
    "event_id": 1
}
```

### PUT /api/tickets/{id}
Update ticket (organizer only).

**Request:**
```json
{
    "price": 175.00,
    "quantity": 150
}
```

**Response (200):**
```json
{
    "id": 1,
    "type": "VIP",
    "price": "175.00",
    "quantity": 150
}
```

### DELETE /api/tickets/{id}
Delete ticket (organizer only).

**Response (200):**
```json
{
    "message": "Ticket deleted successfully"
}
```

---

## Booking APIs

### POST /api/tickets/{id}/bookings
Create booking (customer).

**Request:**
```json
{
    "quantity": 2
}
```

**Response (201):**
```json
{
    "id": 1,
    "user_id": 3,
    "ticket_id": 1,
    "quantity": 2,
    "status": "pending",
    "ticket": {
        "id": 1,
        "type": "VIP",
        "price": "150.00",
        "event": {...}
    }
}
```

### GET /api/bookings
Get customer's bookings.

**Response (200):**
```json
[
    {
        "id": 1,
        "user_id": 3,
        "ticket_id": 1,
        "quantity": 2,
        "status": "pending",
        "ticket": {...},
        "payment": {...}
    }
]
```

### PUT /api/bookings/{id}/cancel
Cancel booking (customer).

**Response (200):**
```json
{
    "message": "Booking cancelled successfully",
    "booking": {
        "id": 1,
        "status": "cancelled",
        ...
    }
}
```

---

## Payment APIs

### POST /api/bookings/{id}/payment
Process payment (mock payment - customer).

**Request:**
```json
{
    "amount": 300.00
}
```

**Response (201):**
```json
{
    "message": "Payment processed",
    "payment": {
        "id": 1,
        "booking_id": 1,
        "amount": "300.00",
        "status": "success"
    },
    "booking": {
        "id": 1,
        "status": "confirmed",
        ...
    }
}
```

### GET /api/payments/{id}
Get payment details.

**Response (200):**
```json
{
    "id": 1,
    "booking_id": 1,
    "amount": "300.00",
    "status": "success",
    "booking": {
        "id": 1,
        "ticket": {
            "event": {...}
        }
    }
}
```

---

## Role-Based Access Control

### Admin
- Full access to all endpoints
- Can manage all events, tickets, and bookings

### Organizer
- Can create events
- Can manage their own events and tickets
- Cannot access booking/payment endpoints

### Customer
- Can view all events and tickets
- Can create bookings and payments
- Can view and cancel their own bookings
- Cannot create or manage events/tickets

---

## Testing Credentials

After running `php artisan migrate:fresh --seed`:

- **Admin**: admin@example.com / password
- **Organizer**: organizer@example.com / password
- **Customer**: Check seeded users in database

---

## Error Responses

### 400 Bad Request
```json
{
    "message": "Not enough tickets available"
}
```

### 401 Unauthenticated
```json
{
    "message": "Unauthenticated"
}
```

### 403 Forbidden
```json
{
    "message": "Forbidden"
}
```

### 404 Not Found
```json
{
    "message": "Resource not found"
}
```

### 422 Validation Error
```json
{
    "message": "The given data was invalid.",
    "errors": {
        "email": ["The email field is required."]
    }
}
```
