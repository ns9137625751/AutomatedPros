<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_create_booking()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/bookings", [
                'quantity' => 2,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'id', 'user_id', 'ticket_id', 'quantity', 'status'
            ]);

        $this->assertDatabaseHas('bookings', [
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 2,
            'status' => 'pending',
        ]);

        // Check ticket quantity decreased
        $this->assertEquals(98, $ticket->fresh()->quantity);
    }

    public function test_organizer_cannot_create_booking()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);

        $response = $this->actingAs($organizer, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/bookings", [
                'quantity' => 2,
            ]);

        $response->assertStatus(403);
    }

    public function test_booking_fails_when_not_enough_tickets()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 5,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/bookings", [
                'quantity' => 10,
            ]);

        $response->assertStatus(400)
            ->assertJson(['message' => 'Not enough tickets available']);
    }

    public function test_prevent_double_booking_middleware_works()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);

        // First booking
        $this->actingAs($customer, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/bookings", [
                'quantity' => 2,
            ])
            ->assertStatus(201);

        // Second booking for same ticket (should fail)
        $response = $this->actingAs($customer, 'sanctum')
            ->postJson("/api/tickets/{$ticket->id}/bookings", [
                'quantity' => 1,
            ]);

        $response->assertStatus(400)
            ->assertJson(['message' => 'You already have an active booking for this ticket']);
    }

    public function test_customer_can_view_own_bookings()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        Booking::factory()->count(2)->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->getJson('/api/bookings');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_customer_can_cancel_own_booking()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create([
            'event_id' => $event->id,
            'quantity' => 100,
        ]);
        
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'quantity' => 5,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(200)
            ->assertJson(['message' => 'Booking cancelled successfully']);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'cancelled',
        ]);

        // Check ticket quantity restored
        $this->assertEquals(105, $ticket->fresh()->quantity);
    }

    public function test_customer_cannot_cancel_other_customer_booking()
    {
        $customer1 = User::factory()->create(['role' => 'customer']);
        $customer2 = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->create([
            'user_id' => $customer1->id,
            'ticket_id' => $ticket->id,
        ]);

        $response = $this->actingAs($customer2, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(403);
    }

    public function test_cannot_cancel_already_cancelled_booking()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        
        $booking = Booking::factory()->create([
            'user_id' => $customer->id,
            'ticket_id' => $ticket->id,
            'status' => 'cancelled',
        ]);

        $response = $this->actingAs($customer, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}/cancel");

        $response->assertStatus(400)
            ->assertJson(['message' => 'Booking already cancelled']);
    }
}
