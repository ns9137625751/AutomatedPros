<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Create 2 Admins
        $admin1 = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        $admin2 = User::factory()->create([
            'name' => 'Admin Two',
            'email' => 'admin2@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
        ]);

        // Create 3 Organizers
        $organizer1 = User::factory()->create([
            'name' => 'Organizer One',
            'email' => 'organizer1@example.com',
            'password' => bcrypt('password'),
            'role' => 'organizer',
        ]);

        $organizer2 = User::factory()->create([
            'name' => 'Organizer Two',
            'email' => 'organizer2@example.com',
            'password' => bcrypt('password'),
            'role' => 'organizer',
        ]);

        $organizer3 = User::factory()->create([
            'name' => 'Organizer Three',
            'email' => 'organizer3@example.com',
            'password' => bcrypt('password'),
            'role' => 'organizer',
        ]);

        // Create 10 Customers
        $customers = [];
        for ($i = 1; $i <= 10; $i++) {
            $customers[] = User::factory()->create([
                'name' => "Customer {$i}",
                'email' => "customer{$i}@example.com",
                'password' => bcrypt('password'),
                'role' => 'customer',
            ]);
        }

        // Create 5 Events
        $events = [
            Event::factory()->create([
                'title' => 'Summer Music Festival',
                'description' => 'The biggest music festival of the year',
                'date' => '2024-07-15 18:00:00',
                'location' => 'Central Park Arena',
                'created_by' => $organizer1->id,
            ]),
            Event::factory()->create([
                'title' => 'Tech Conference 2024',
                'description' => 'Annual technology and innovation conference',
                'date' => '2024-08-20 09:00:00',
                'location' => 'Convention Center',
                'created_by' => $organizer1->id,
            ]),
            Event::factory()->create([
                'title' => 'Food & Wine Expo',
                'description' => 'Culinary experience with top chefs',
                'date' => '2024-09-10 12:00:00',
                'location' => 'Grand Hotel Ballroom',
                'created_by' => $organizer2->id,
            ]),
            Event::factory()->create([
                'title' => 'Sports Championship',
                'description' => 'Final championship game',
                'date' => '2024-10-05 19:00:00',
                'location' => 'National Stadium',
                'created_by' => $organizer2->id,
            ]),
            Event::factory()->create([
                'title' => 'Art Gallery Opening',
                'description' => 'Contemporary art exhibition',
                'date' => '2024-11-01 17:00:00',
                'location' => 'Modern Art Museum',
                'created_by' => $organizer3->id,
            ]),
        ];

        // Create 15 Tickets (3 per event)
        $tickets = [];
        foreach ($events as $event) {
            $tickets[] = Ticket::factory()->create([
                'event_id' => $event->id,
                'type' => 'VIP',
                'price' => 150.00,
                'quantity' => 50,
            ]);
            $tickets[] = Ticket::factory()->create([
                'event_id' => $event->id,
                'type' => 'Standard',
                'price' => 75.00,
                'quantity' => 100,
            ]);
            $tickets[] = Ticket::factory()->create([
                'event_id' => $event->id,
                'type' => 'Economy',
                'price' => 35.00,
                'quantity' => 200,
            ]);
        }

        // Create 20 Bookings
        $bookingCount = 0;
        foreach ($customers as $customer) {
            if ($bookingCount >= 20) break;
            
            // Each customer gets 2 bookings
            for ($i = 0; $i < 2 && $bookingCount < 20; $i++) {
                $ticket = $tickets[array_rand($tickets)];
                $quantity = rand(1, 3);
                
                $booking = Booking::factory()->create([
                    'user_id' => $customer->id,
                    'ticket_id' => $ticket->id,
                    'quantity' => $quantity,
                    'status' => ['pending', 'confirmed', 'confirmed'][rand(0, 2)],
                ]);

                // Create payment for confirmed bookings
                if ($booking->status === 'confirmed') {
                    Payment::factory()->create([
                        'booking_id' => $booking->id,
                        'amount' => $ticket->price * $quantity,
                        'status' => 'success',
                    ]);
                }

                $bookingCount++;
            }
        }
    }
}
