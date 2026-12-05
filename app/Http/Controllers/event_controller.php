<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Carbon\Carbon;

class event_controller extends Controller
{

    private function getNgoIdOrNull()
    {
        return auth()->check()
            ? auth()->user()->ngo_id
            : session('ngo_id');
    }

    private function supabase()
    {
        return Http::withHeaders([
            'apikey' => env('SUPABASE_SERVICE_KEY'),
            'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
            'Content-Type' => 'application/json',
        ]);
    }


   private function getNgoId()
    {
        $ngoId = auth()->check()
            ? auth()->user()->ngo_id
            : session('ngo_id');

        if (!$ngoId) {
            abort(403, 'NGO ID missing. Please re-login.');
        }

        return (int) $ngoId;
    }


    public function index(Request $request)
    {
        $ngoId = $this->getNgoIdOrNull();

        $query = [
            'select' => 'id,name,description,status,date,ngo_id',
            'order' => 'date.desc',
        ];


        if ($ngoId) {
            $query['ngo_id'] = "eq.$ngoId";
        }

        if ($request->filter === 'active') {
            $query['status'] = 'eq.1';
        } elseif ($request->filter === 'archived') {
            $query['status'] = 'eq.0';
        }

        $response = $this->supabase()
            ->get(env('SUPABASE_URL') . '/rest/v1/volunteer_events', $query);

        if ($response->failed()) {
           
        }

        $events = collect($response->json());

        $activitiesResponse = $this->supabase()
            ->get(env('SUPABASE_URL') . '/rest/v1/volunteer_activities?select=*');

        $activities = collect($activitiesResponse->json());

       
        $events = $events->map(function ($event) use ($activities) {

            $event['activities'] = $activities
                ->where('volunteer_event_id', $event['id'])
                ->values()
                ->all();

            return $event;
        });

        return view('events', compact('events'));
    }

    public function assignments()
    {
        $ngoId = $this->getNgoIdOrNull();
        $query = [
            'select' => 'id,name,description,status,date,ngo_id',
            'order' => 'date.desc',
        ];

        if ($ngoId) {
            $query['ngo_id'] = "eq.$ngoId";
        }

        $response = $this->supabase()
            ->get(env('SUPABASE_URL') . '/rest/v1/volunteer_events', $query);
        $response->throw();

        $events = collect($response->json() ?? []);
        $assignmentCounts = $this->assignmentCountsForEvents($events);
        $events = $events->map(function ($event) use ($assignmentCounts) {
            $event['volunteer_count'] = $assignmentCounts->get($event['id'], 0);

            return $event;
        });

        return view('assignments', compact('events'));
    }

    public function assignedCount($eventId)
    {
        $event = collect([['id' => $eventId]]);
        $count = $this->assignmentCountsForEvents($event)->get($eventId, 0);

        return response()->json(['count' => $count]);
    }

    private function assignmentCountsForEvents($events)
    {
        $eventIds = $events->pluck('id')->all();
        if (empty($eventIds)) {
            return collect();
        }

        $activitiesResponse = $this->supabase()->get(
            env('SUPABASE_URL') . '/rest/v1/volunteer_activities',
            [
                'select' => 'id,volunteer_event_id',
                'volunteer_event_id' => 'in.(' . implode(',', $eventIds) . ')',
            ]
        );
        $activitiesResponse->throw();

        $activities = collect($activitiesResponse->json() ?? []);
        $activityEventIds = $activities->pluck('volunteer_event_id', 'id');
        $activityIds = $activities->pluck('id')->all();
        if (empty($activityIds)) {
            return collect();
        }

        $assignmentsResponse = $this->supabase()->get(
            env('SUPABASE_URL') . '/rest/v1/volunteer_assignments',
            [
                'select' => 'activity_id,account_id',
                'activity_id' => 'in.(' . implode(',', $activityIds) . ')',
            ]
        );
        $assignmentsResponse->throw();

        $assignedAccountsByEvent = [];
        foreach (collect($assignmentsResponse->json() ?? []) as $assignment) {
            $eventId = $activityEventIds->get($assignment['activity_id'] ?? null);
            $accountId = $assignment['account_id'] ?? null;

            if ($eventId !== null && $accountId !== null) {
                $assignedAccountsByEvent[$eventId][$accountId] = true;
            }
        }

        return collect($assignedAccountsByEvent)
            ->map(function ($accounts) {
                return count($accounts);
            });
    }


    public function deleteActivity($id)
    {
        $this->supabase()->delete(
            env('SUPABASE_URL') . "/rest/v1/volunteer_activities?id=eq.$id"
        );

        return back()->with('success', 'Activity deleted.');
    }


 
public function store(Request $request)
{
    $ngoId = $this->getNgoId();

    $request->validate([
        'name' => 'required',
        'description' => 'required',
        'date' => 'required|date',
        'activities' => 'required|array|min:1',
        'activities.*.name' => 'required',
        'activities.*.remarks' => 'required',
    ]);

    // Prevent past event dates
    if (Carbon::parse($request->date)->isPast()) {
        return back()->with('error', 'Event date cannot be in the past.');
    }

    // Insert event and request the inserted record
    $eventResponse = $this->supabase()
        ->withHeaders([
            'Prefer' => 'return=representation',
        ])
        ->post(
            env('SUPABASE_URL') . '/rest/v1/volunteer_events',
            [
                'name' => $request->name,
                'description' => $request->description,
                'date' => $request->date,
                'status' => 1,
                'ngo_id' => $ngoId,
            ]
        );

    // Check event insertion response
    if (!$eventResponse->successful()) {
        return back()->with(
            'error',
            'Failed to create event: ' . $eventResponse->body()
        );
    }

    $event = $eventResponse->json()[0] ?? null;

    if (!$event || !isset($event['id'])) {
        return back()->with(
            'error',
            'Event was inserted, but its ID could not be retrieved. Please check Supabase.'
        );
    }

    $eventId = $event['id'];

    // Insert activities associated with the event
    foreach ($request->activities as $activity) {

        $activityResponse = $this->supabase()->post(
            env('SUPABASE_URL') . '/rest/v1/volunteer_activities',
            [
                'volunteer_event_id' => $eventId,
                'name' => $activity['name'],
                'remarks' => $activity['remarks'],
            ]
        );

        if (!$activityResponse->successful()) {
            return back()->with(
                'error',
                'Event was created, but an activity failed to save: '
                . $activityResponse->body()
            );
        }
    }

    return back()->with('success', 'Event created successfully.');
}



    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required',
            'description' => 'required',
            'date' => 'required|date',
        ]);

        if (empty($request->activities) && empty($request->activities_delete)) {
            return back()->with('error', 'At least one activity is required.');
        }


        $this->supabase()->patch(
            env('SUPABASE_URL') . "/rest/v1/volunteer_events?id=eq.$id",
            [
                'name' => $request->name,
                'description' => $request->description,
                'date' => $request->date,
            ]
        );


        if ($request->activities_delete) {
            foreach ($request->activities_delete as $activityId) {
                $this->supabase()->delete(
                    env('SUPABASE_URL') . "/rest/v1/volunteer_activities?id=eq.$activityId"
                );
            }
        }

      
        if ($request->activities) {

            foreach ($request->activities as $activity) {

               
                if (!empty($activity['id'])) {
                    $this->supabase()->patch(
                        env('SUPABASE_URL') . "/rest/v1/volunteer_activities?id=eq." . $activity['id'],
                        [
                            'name' => $activity['name'],
                            'remarks' => $activity['remarks'],
                        ]
                    );

                }
                
                else {
                    $this->supabase()->post(
                        env('SUPABASE_URL') . "/rest/v1/volunteer_activities",
                        [
                            'volunteer_event_id' => $id,
                            'name' => $activity['name'],
                            'remarks' => $activity['remarks'],
                        ]
                    );
                }
            }
        }

        return back()->with('success', 'Event updated successfully!');
    }


    public function archive($id)
    {
        $this->supabase()->patch(
            env('SUPABASE_URL') . "/rest/v1/volunteer_events?id=eq.$id",
            [
                'status' => 0
            ]
        );

        return back()->with('success', 'Event archived.');
    }


    public function reactivate($id)
    {
        $this->supabase()->patch(
            env('SUPABASE_URL') . "/rest/v1/volunteer_events?id=eq.$id",
            [
                'status' => 1
            ]
        );

        return back()->with('success', 'Event reactivated.');
    }


public function volunteerPage()
{
    $ngoId = $this->getNgoIdOrNull();

    $query = [
        'select' => 'id,name,description,status,date,ngo_id',
        'status' => 'eq.1',
        'date' => 'gte.' . now()->toDateString(),
        'order' => 'date.asc',
    ];

    if ($ngoId) {
        $query['ngo_id'] = 'eq.' . $ngoId;
    }

    $response = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_events',
        $query
    );

    if ($response->failed()) {
        \Illuminate\Support\Facades\Log::error(
            'Failed to fetch upcoming volunteer events.',
            ['response' => $response->body()]
        );

        $events = collect();
    } else {
        $events = collect($response->json());
    }

    return view('volunteer_page', compact('events'));
}



public function assignments(Request $request)
{
    $ngoId = $this->getNgoIdOrNull();

    // Fetch events belonging to the logged-in NGO
    $eventsResponse = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_events',
        [
            'select' => 'id,name,description,status,date,ngo_id',
            'ngo_id' => $ngoId ? "eq.$ngoId" : null,
            'order' => 'date.desc',
        ]
    );

    if ($eventsResponse->failed()) {
        \Illuminate\Support\Facades\Log::error(
            'Failed to fetch assignment events.',
            ['response' => $eventsResponse->body()]
        );

        abort(500, 'Unable to retrieve events.');
    }

    $events = collect($eventsResponse->json());

    // Fetch volunteer assignments
    $assignmentsResponse = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_assignments',
        [
            'select' => 'account_id,activity_id',
        ]
    );

    if ($assignmentsResponse->failed()) {
        \Illuminate\Support\Facades\Log::error(
            'Failed to fetch volunteer assignments.',
            ['response' => $assignmentsResponse->body()]
        );

        abort(500, 'Unable to retrieve volunteer assignments.');
    }

    $assignments = collect($assignmentsResponse->json());

    // Fetch activities
    $activitiesResponse = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_activities',
        [
            'select' => 'id,volunteer_event_id',
        ]
    );

    if ($activitiesResponse->failed()) {
        \Illuminate\Support\Facades\Log::error(
            'Failed to fetch volunteer activities.',
            ['response' => $activitiesResponse->body()]
        );

        abort(500, 'Unable to retrieve volunteer activities.');
    }

    $activities = collect($activitiesResponse->json());

    // Calculate unique volunteers assigned per event
    $events = $events->map(function ($event) use ($assignments, $activities) {

        $eventId = $event['id'];

        $eventActivityIds = $activities
            ->where('volunteer_event_id', $eventId)
            ->pluck('id');

        $volunteerCount = $assignments
            ->filter(function ($assignment) use ($eventActivityIds) {
                return $eventActivityIds->contains($assignment['activity_id']);
            })
            ->pluck('account_id')
            ->unique()
            ->count();

        $event['volunteer_count'] = $volunteerCount;

        return $event;
    });

    return view('assignments', compact('events'));
}


public function getActivities($eventId)
{
    // First, verify that the event is still upcoming.
    $eventResponse = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_events',
        [
            'select' => 'id,date,status',
            'id' => 'eq.' . $eventId,
            'date' => 'gte.' . now()->toDateString(),
            'status' => 'eq.1',
            'limit' => 1,
        ]
    );

    if ($eventResponse->failed()) {
        return response()->json([
            'success' => false,
            'message' => 'Unable to verify event.',
        ], 500);
    }

    $event = $eventResponse->json()[0] ?? null;

    if (!$event) {
        return response()->json([]);
    }

    // Fetch activities only for upcoming events.
    $activitiesResponse = $this->supabase()->get(
        env('SUPABASE_URL') . '/rest/v1/volunteer_activities',
        [
            'select' => 'id,name,remarks',
            'volunteer_event_id' => 'eq.' . $eventId,
            'order' => 'id.asc',
        ]
    );

    if ($activitiesResponse->failed()) {
        return response()->json([
            'success' => false,
            'message' => 'Unable to fetch activities.',
        ], 500);
    }

    $activities = collect($activitiesResponse->json());

    $assignments = collect(
        $this->supabase()->get(
            env('SUPABASE_URL') . '/rest/v1/volunteer_assignments',
            [
                'select' => 'id,activity_id,account_id,accounts(first_name,last_name,email)',
            ]
        )->json()
    );

    $activities = $activities->map(function ($activity) use ($assignments) {
        $activity['volunteer_assignments'] = $assignments
            ->filter(fn ($assignment) =>
                $assignment['activity_id'] == $activity['id']
            )
            ->values();

        return $activity;
    });

    return response()->json($activities);
}


}