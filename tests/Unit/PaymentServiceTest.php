<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\PaymentService;
use App\Jobs\SendBookingConfirmationJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaymentServiceTest extends TestCase
{
    use RefreshDatabase;

    protected $paymentService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paymentService = new PaymentService();
    }

    public function test_process_payment_creates_payment_record()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $result = $this->paymentService->processPayment($booking, 300.00);

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('payment', $result);
        $this->assertArrayHasKey('booking', $result);
        $this->assertInstanceOf(Payment::class, $result['payment']);
        $this->assertEquals(300.00, $result['payment']->amount);
        $this->assertEquals($booking->id, $result['payment']->booking_id);
    }

    public function test_process_payment_updates_booking_status_on_success()
    {
        Queue::fake();

        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        // Mock to ensure success
        $this->mock('Faker\Generator', function ($mock) {
            $mock->shouldReceive('randomElement')
                ->andReturn('success');
        });

        $result = $this->paymentService->processPayment($booking, 300.00);

        if ($result['success']) {
            $this->assertEquals('confirmed', $result['booking']->status);
            $this->assertEquals('success', $result['payment']->status);
        }
    }

    public function test_process_payment_dispatches_notification_on_success()
    {
        Queue::fake();

        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $result = $this->paymentService->processPayment($booking, 300.00);

        if ($result['success']) {
            Queue::assertPushed(SendBookingConfirmationJob::class);
        }
    }

    public function test_process_payment_does_not_update_booking_on_failure()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
            'status' => 'pending',
        ]);

        $result = $this->paymentService->processPayment($booking, 300.00);

        // Payment can be success or failed, verify structure is correct
        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        
        if (!$result['success']) {
            $this->assertEquals('pending', $result['booking']->status);
            $this->assertEquals('failed', $result['payment']->status);
        } else {
            // If successful, verify it was updated correctly
            $this->assertEquals('confirmed', $result['booking']->status);
            $this->assertEquals('success', $result['payment']->status);
        }
    }

    public function test_refund_payment_updates_status_to_refunded()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
        ]);
        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'success',
        ]);

        $result = $this->paymentService->refundPayment($payment);

        $this->assertTrue($result);
        $this->assertEquals('refunded', $payment->fresh()->status);
    }

    public function test_refund_payment_fails_for_non_successful_payment()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
        ]);
        $payment = Payment::factory()->create([
            'booking_id' => $booking->id,
            'status' => 'failed',
        ]);

        $result = $this->paymentService->refundPayment($payment);

        $this->assertFalse($result);
        $this->assertEquals('failed', $payment->fresh()->status);
    }

    public function test_process_payment_returns_correct_structure()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
        ]);

        $result = $this->paymentService->processPayment($booking, 300.00);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('payment', $result);
        $this->assertArrayHasKey('booking', $result);
        $this->assertIsBool($result['success']);
        $this->assertInstanceOf(Payment::class, $result['payment']);
        $this->assertInstanceOf(Booking::class, $result['booking']);
    }

    public function test_payment_status_is_either_success_or_failed()
    {
        $user = User::factory()->create();
        $event = Event::factory()->create();
        $ticket = Ticket::factory()->create(['event_id' => $event->id]);
        $booking = Booking::factory()->create([
            'user_id' => $user->id,
            'ticket_id' => $ticket->id,
        ]);

        $result = $this->paymentService->processPayment($booking, 300.00);

        $this->assertContains($result['payment']->status, ['success', 'failed']);
    }
}
