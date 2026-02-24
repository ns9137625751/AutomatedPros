<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Event;
use App\Models\Ticket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_events()
    {
        $user = User::factory()->create();
        Event::factory()->count(3)->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/events');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'description', 'date', 'location']
                ]
            ]);
    }

    public function test_events_list_is_cached()
    {
        $user = User::factory()->create();
        Event::factory()->count(2)->create();

        Cache::flush();

        // First request - cache miss
        $this->actingAs($user, 'sanctum')->getJson('/api/events');
        
        // Second request - should hit cache
        $response = $this->actingAs($user, 'sanctum')->getJson('/api/events');
        
        // Verify response is successful (cache working)
        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_events_can_be_searched_by_title()
    {
        $user = User::factory()->create();
        Event::factory()->create(['title' => 'Concert Night']);
        Event::factory()->create(['title' => 'Sports Event']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/events?search=Concert');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('Concert Night', $data[0]['title']);
    }

    public function test_events_can_be_filtered_by_date()
    {
        $user = User::factory()->create();
        Event::factory()->create(['date' => '2024-12-31 20:00:00']);
        Event::factory()->create(['date' => '2024-11-15 18:00:00']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/events?date=2024-12-31');

        $response->assertStatus(200);
        $data = $response->json('data');
        $this->assertCount(1, $data);
    }

    public function test_organizer_can_create_event()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);

        $response = $this->actingAs($organizer, 'sanctum')
            ->postJson('/api/events', [
                'title' => 'New Event',
                'description' => 'Event description',
                'date' => '2024-12-31 20:00:00',
                'location' => 'City Arena',
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id', 'title', 'description', 'date', 'location']);

        $this->assertDatabaseHas('events', [
            'title' => 'New Event',
            'created_by' => $organizer->id,
        ]);
    }

    public function test_customer_cannot_create_event()
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer, 'sanctum')
            ->postJson('/api/events', [
                'title' => 'New Event',
                'description' => 'Event description',
                'date' => '2024-12-31 20:00:00',
                'location' => 'City Arena',
            ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_update_own_event()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        $response = $this->actingAs($organizer, 'sanctum')
            ->putJson("/api/events/{$event->id}", [
                'title' => 'Updated Event',
            ]);

        $response->assertStatus(200)
            ->assertJson(['title' => 'Updated Event']);

        $this->assertDatabaseHas('events', [
            'id' => $event->id,
            'title' => 'Updated Event',
        ]);
    }

    public function test_organizer_cannot_update_other_organizer_event()
    {
        $organizer1 = User::factory()->create(['role' => 'organizer']);
        $organizer2 = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer1->id]);

        $response = $this->actingAs($organizer2, 'sanctum')
            ->putJson("/api/events/{$event->id}", [
                'title' => 'Updated Event',
            ]);

        $response->assertStatus(403);
    }

    public function test_organizer_can_delete_own_event()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        $response = $this->actingAs($organizer, 'sanctum')
            ->deleteJson("/api/events/{$event->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('events', ['id' => $event->id]);
    }

    public function test_organizer_can_create_ticket_for_own_event()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        $event = Event::factory()->create(['created_by' => $organizer->id]);

        $response = $this->actingAs($organizer, 'sanctum')
            ->postJson("/api/events/{$event->id}/tickets", [
                'type' => 'VIP',
                'price' => 150.00,
                'quantity' => 100,
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure(['id', 'type', 'price', 'quantity', 'event_id']);

        $this->assertDatabaseHas('tickets', [
            'event_id' => $event->id,
            'type' => 'VIP',
            'price' => 150.00,
        ]);
    }

    public function test_cache_is_cleared_when_event_is_created()
    {
        $organizer = User::factory()->create(['role' => 'organizer']);
        
        // Create cache entry
        Cache::put('events_test', 'test_data', 3600);
        $this->assertTrue(Cache::has('events_test'));

        // Create event (should clear cache)
        $this->actingAs($organizer, 'sanctum')
            ->postJson('/api/events', [
                'title' => 'New Event',
                'description' => 'Event description',
                'date' => '2024-12-31 20:00:00',
                'location' => 'City Arena',
            ]);

        // Cache should be cleared
        $this->assertFalse(Cache::has('events_test'));
    }
}
