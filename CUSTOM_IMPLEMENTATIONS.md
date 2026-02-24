# Custom Implementations

## 1. PreventDoubleBooking Middleware

**Location:** `app/Http/Middleware/PreventDoubleBooking.php`

**Purpose:** Prevents users from creating multiple active bookings for the same ticket.

**Logic:**
- Checks if the authenticated user already has a booking for the ticket
- Only considers bookings with status 'pending' or 'confirmed'
- Returns 400 error if duplicate booking is attempted

**Usage:**
```php
Route::post('/tickets/{ticket_id}/bookings', [BookingController::class, 'store'])
    ->middleware('prevent.double.booking');
```

**Response when duplicate detected:**
```json
{
    "message": "You already have an active booking for this ticket"
}
```

---

## 2. PaymentService Class

**Location:** `app/Services/PaymentService.php`

**Purpose:** Handles payment processing logic with simulated success/failure.

**Methods:**

### processPayment(Booking $booking, float $amount)
- Simulates payment processing with 75% success rate
- Creates payment record with status (success/failed)
- Updates booking status to 'confirmed' on successful payment
- Returns array with success flag, payment, and booking

**Usage:**
```php
$paymentService = new PaymentService();
$result = $paymentService->processPayment($booking, 300.00);

// Returns:
[
    'success' => true/false,
    'payment' => Payment model,
    'booking' => Updated Booking model
]
```

### refundPayment(Payment $payment)
- Refunds a successful payment
- Updates payment status to 'refunded'
- Returns boolean success status

---

## 3. CommonQueryScopes Trait

**Location:** `app/Traits/CommonQueryScopes.php`

**Purpose:** Provides reusable query scopes for filtering and searching.

**Scopes:**

### filterByDate($date)
Filters records by date field.

**Usage:**
```php
Event::filterByDate('2024-12-31')->get();
```

### searchByTitle($search)
Searches records by title field using LIKE query.

**Usage:**
```php
Event::searchByTitle('concert')->get();
```

**Combined Usage:**
```php
Event::searchByTitle($request->search)
    ->filterByDate($request->date)
    ->paginate(15);
```

---

## Implementation in Event Model

The Event model uses the CommonQueryScopes trait:

```php
use App\Traits\CommonQueryScopes;

class Event extends Model
{
    use HasFactory, CommonQueryScopes;
    // ...
}
```

---

## Implementation in EventController

The EventController uses the trait scopes for filtering:

```php
public function index(Request $request)
{
    $query = Event::with('tickets')
        ->searchByTitle($request->search)
        ->filterByDate($request->date);
    
    if ($request->has('location')) {
        $query->where('location', 'like', "%{$request->location}%");
    }
    
    $events = $query->paginate($request->get('per_page', 15));
    
    return response()->json($events);
}
```

---

## Testing Examples

### Test Double Booking Prevention
```bash
# First booking (should succeed)
POST /api/tickets/1/bookings
{
    "quantity": 2
}

# Second booking for same ticket (should fail)
POST /api/tickets/1/bookings
{
    "quantity": 1
}
# Response: 400 - "You already have an active booking for this ticket"
```

### Test Payment Service
```bash
POST /api/bookings/1/payment
{
    "amount": 300.00
}

# Response will randomly be success or failed
# Success rate: ~75%
```

### Test Query Scopes
```bash
# Search by title
GET /api/events?search=concert

# Filter by date
GET /api/events?date=2024-12-31

# Combined
GET /api/events?search=concert&date=2024-12-31&location=arena
```

---

## Benefits

1. **PreventDoubleBooking Middleware**
   - Prevents data inconsistency
   - Improves user experience
   - Reduces support tickets

2. **PaymentService**
   - Separates business logic from controller
   - Easy to test and mock
   - Can be easily replaced with real payment gateway

3. **CommonQueryScopes Trait**
   - DRY principle - reusable across models
   - Consistent filtering logic
   - Easy to maintain and extend
