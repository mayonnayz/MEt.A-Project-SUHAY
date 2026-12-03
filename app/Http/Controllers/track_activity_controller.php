<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class track_activity_controller extends Controller
{

public function index()
{
    // Get the logged-in user's NGO ID.
    $ngoId = session('ngo_id');

    // Prevent access if the user has no associated NGO.
    if (!$ngoId) {
        return redirect('/login')
            ->with('error', 'Please log in to access volunteer activities.');
    }

    $headers = [
        'apikey' => env('SUPABASE_SERVICE_KEY'),
        'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
    ];

    $baseUrl = env('SUPABASE_URL');

    // =====================================================
    // 1. FETCH EVENTS BELONGING TO THE LOGGED-IN NGO
    // =====================================================

    $eventsResponse = Http::withHeaders($headers)
        ->get($baseUrl . '/rest/v1/volunteer_events', [
            'select' => 'id,name,date,ngo_id',
            'ngo_id' => 'eq.' . $ngoId,
        ]);

    if ($eventsResponse->failed()) {
        return back()->with('error', 'Failed to fetch NGO events.');
    }

    $events = collect($eventsResponse->json() ?? []);

    // Get only the event IDs belonging to this NGO.
    $eventIds = $events->pluck('id')->all();

    // =====================================================
    // 2. FETCH ACTIVITIES UNDER THOSE EVENTS
    // =====================================================

    $activities = collect();

    if (!empty($eventIds)) {

        $activitiesResponse = Http::withHeaders($headers)
            ->get($baseUrl . '/rest/v1/volunteer_activities', [
                'select' => 'id,name,volunteer_event_id',
                'volunteer_event_id' => 'in.(' . implode(',', $eventIds) . ')',
            ]);

        if ($activitiesResponse->failed()) {
            return back()->with('error', 'Failed to fetch volunteer activities.');
        }

        $activities = collect($activitiesResponse->json() ?? []);
    }

    // =====================================================
    // 3. FETCH ASSIGNMENTS UNDER THOSE ACTIVITIES
    // =====================================================

    $assignments = collect();

    $activityIds = $activities->pluck('id')->all();

    if (!empty($activityIds)) {

        $assignmentsResponse = Http::withHeaders($headers)
            ->get($baseUrl . '/rest/v1/volunteer_assignments', [
                'select' => '*,accounts(id,first_name,last_name)',
                'activity_id' => 'in.(' . implode(',', $activityIds) . ')',
            ]);

        if ($assignmentsResponse->failed()) {
            return back()->with('error', 'Failed to fetch volunteer assignments.');
        }

        $assignments = collect($assignmentsResponse->json() ?? []);
    }

    // =====================================================
    // 4. MAP ACTIVITIES AND EVENTS TO ASSIGNMENTS
    // =====================================================

    $activities = $activities->keyBy('id');
    $events = $events->keyBy('id');

    $assignments = $assignments->map(function ($item) use (
        $activities,
        $events
    ) {

        $activity = $activities->get(
            $item['activity_id'] ?? null
        );

        $event = null;

        if ($activity) {
            $event = $events->get(
                $activity['volunteer_event_id'] ?? null
            );
        }

        $item['activity'] = $activity;
        $item['event'] = $event;

        return $item;
    });

    // =====================================================
    // 5. GET UNIQUE VOLUNTEERS
    // =====================================================

    $volunteers = $assignments
        ->pluck('accounts')
        ->filter()
        ->unique('id')
        ->values()
        ->all();

    // =====================================================
    // 6. RETURN VIEW
    // =====================================================

    return view('track_activity', [

        'assignments' => $assignments,

        'events' => $events
            ->values()
            ->all(),

        'activities' => $activities
            ->values()
            ->all(),

        'volunteers' => $volunteers,

    ]);
}


    private function calculateTotalHours($timeIn, $timeOut)
    {
        if (!$timeIn || !$timeOut) {
            return null;
        }

        $timeInTimestamp = strtotime($timeIn);
        $timeOutTimestamp = strtotime($timeOut);

        if ($timeInTimestamp === false || $timeOutTimestamp === false) {
            return null;
        }
        
        if ($timeOutTimestamp <= $timeInTimestamp) {
            return null;
        }

        $seconds = $timeOutTimestamp - $timeInTimestamp;

    
        return round($seconds / 3600, 2);
    }

    public function store(Request $request)
    {
        
        $validated = $request->validate([
            'account_id' => ['required'],
            'activity_id' => ['required'],
            'time_in' => ['nullable', 'date_format:H:i'],
            'time_out' => [
                'nullable',
                'date_format:H:i',
                'required_with:time_in',
                'after:time_in'
            ],
        ]);

        $headers = [
            'apikey' => env('SUPABASE_SERVICE_KEY'),
            'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
            'Content-Type' => 'application/json',
            'Prefer' => 'return=representation',
        ];

        $baseUrl = env('SUPABASE_URL');

        $timeIn = $request->time_in ?: null;
        $timeOut = $request->time_out ?: null;


        $totalHours = $this->calculateTotalHours(
            $timeIn,
            $timeOut
        );


        $status = $timeOut ? 1 : 0;


        $response = Http::withHeaders($headers)
            ->post(
                $baseUrl . '/rest/v1/volunteer_assignments',
                [
                    'account_id' => $request->account_id,
                    'activity_id' => $request->activity_id,

                    'time_in' => $timeIn,
                    'time_out' => $timeOut,

                    'total_hours' => $totalHours,

                    'status' => $status,
                ]
            );


        if ($response->failed()) {
            return back()->with('error', 'Failed to save activity.');
        }

        return redirect('/track-activity')
            ->with('success', 'Activity successfully recorded.');
    }


    public function update(Request $request)
    {
        $validated = $request->validate([
            'assignment_id' => ['required'],
            'account_id' => ['required'],
            'activity_id' => ['required'],
            'time_in' => ['nullable', 'date_format:H:i'],
            'time_out' => [
                'nullable',
                'date_format:H:i',
                'required_with:time_in',
                'after:time_in'
            ],
        ]);    
    
        $headers = [
            'apikey' => env('SUPABASE_SERVICE_KEY'),
            'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
            'Content-Type' => 'application/json',
            'Prefer' => 'return=representation',
        ];

        $baseUrl = env('SUPABASE_URL');

        $assignmentId = $request->assignment_id;


        $timeIn = $request->time_in ?: null;
        $timeOut = $request->time_out ?: null;


        $totalHours = $this->calculateTotalHours(
            $timeIn,
            $timeOut
        );


        $status = $timeOut ? 1 : 0;



        $response = Http::withHeaders($headers)
            ->patch(
                $baseUrl .
                '/rest/v1/volunteer_assignments?id=eq.' .
                $assignmentId,

                [
                    'account_id' => $request->account_id,
                    'activity_id' => $request->activity_id,

                    'time_in' => $timeIn,
                    'time_out' => $timeOut,

                    'total_hours' => $totalHours,

                    'status' => $status,
                ]
            );


        if ($response->failed()) {
            return back()->with('error', 'Failed to update activity.');
        }


        return redirect('/track-activity')
            ->with('success', 'Activity successfully updated.');
    }
}