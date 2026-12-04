<?php

use Illuminate\Support\Facades\Http;

it('renders event assignments with distinct volunteer counts', function () {
    Http::fake([
        '*/rest/v1/volunteer_events*' => Http::response([
            [
                'id' => 55,
                'name' => 'Food Drive',
                'description' => 'Community food drive',
                'status' => 1,
                'date' => now()->addDay()->toDateString(),
                'ngo_id' => 1,
            ],
        ]),
        '*/rest/v1/volunteer_activities*' => Http::response([
            ['id' => 101, 'volunteer_event_id' => 55],
            ['id' => 102, 'volunteer_event_id' => 55],
        ]),
        '*/rest/v1/volunteer_assignments*' => Http::response([
            ['activity_id' => 101, 'account_id' => 4],
            ['activity_id' => 102, 'account_id' => 4],
            ['activity_id' => 101, 'account_id' => 7],
        ]),
    ]);

    $response = $this->get('/assignments');

    $response->assertOk()->assertViewIs('assignments');
    expect($response->viewData('events')->first()['volunteer_count'])->toBe(2);
});

it('returns the distinct volunteer count for an event', function () {
    Http::fake([
        '*/rest/v1/volunteer_activities*' => Http::response([
            ['id' => 101, 'volunteer_event_id' => 55],
            ['id' => 102, 'volunteer_event_id' => 55],
        ]),
        '*/rest/v1/volunteer_assignments*' => Http::response([
            ['activity_id' => 101, 'account_id' => 4],
            ['activity_id' => 102, 'account_id' => 4],
            ['activity_id' => 101, 'account_id' => 7],
        ]),
    ]);

    $this->getJson('/events/55/assigned-count')
        ->assertOk()
        ->assertExactJson(['count' => 2]);
});
