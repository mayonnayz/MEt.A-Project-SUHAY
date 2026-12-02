<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Pagination\LengthAwarePaginator;

class application_controller extends Controller
{
    // =========================================================
    // SUPABASE REQUEST HELPER
    // =========================================================

    private function supabaseRequest($endpoint, $params = [])
    {
        $baseUrl = rtrim(env('SUPABASE_URL'), '/');
        $serviceKey = env('SUPABASE_SERVICE_KEY');

        if (empty($baseUrl) || empty($serviceKey)) {
            Log::error('Supabase configuration is missing.');

            abort(500, 'Supabase configuration is missing.');
        }

        $response = Http::withHeaders([
            'apikey' => $serviceKey,
            'Authorization' => 'Bearer ' . $serviceKey,
            'Content-Type' => 'application/json',
        ])->get(
            $baseUrl . '/rest/v1/' . $endpoint,
            $params
        );

        if (!$response->successful()) {
            Log::error('Supabase request failed.', [
                'endpoint' => $endpoint,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            abort(502, 'Unable to retrieve data from Supabase.');
        }

        return $response->json() ?? [];
    }


    // =========================================================
    // GET APPLICATIONS
    // =========================================================

    public function applications(Request $request)
    {
        // Get logged-in user's NGO ID
        $ngoId = session('ngo_id');

        if (!$ngoId) {
            abort(403, 'Unauthorized. NGO account not found.');
        }

        // Fetch applications belonging only to this NGO
        $data = $this->supabaseRequest('volunteer_applications', [

            'select' =>
                'id,volunteer_event_id,account_id,application_date,skills,remarks,status,' .
                'accounts!inner(first_name,last_name,email,address,contact_number,birth_date),' .
                'volunteer_events!inner(id,name,date,ngo_id)',

            // Filter by the NGO that owns the event
            'volunteer_events.ngo_id' => 'eq.' . $ngoId,

            'order' => 'application_date.desc',
        ]);

        // Transform application data
        $applications = collect($data)
            ->map(function ($item) {

                $account = $item['accounts'] ?? [];
                $event = $item['volunteer_events'] ?? [];

                return [
                    'id' => $item['id'] ?? null,

                    'volunteer_event_id' =>
                        $item['volunteer_event_id'] ?? null,

                    'event_name' =>
                        $event['name'] ?? '',

                    'event_date' =>
                        $event['date'] ?? '',

                    'account_id' =>
                        $item['account_id'] ?? null,

                    'application_date' =>
                        $item['application_date'] ?? '',

                    'skills' =>
                        $item['skills'] ?? '',

                    'remarks' =>
                        $item['remarks'] ?? '',

                    'status' =>
                        $item['status'] ?? 0,

                    'first_name' =>
                        $account['first_name'] ?? '',

                    'last_name' =>
                        $account['last_name'] ?? '',

                    'email' =>
                        $account['email'] ?? '',

                    'address' =>
                        $account['address'] ?? '',

                    'contact_number' =>
                        $account['contact_number'] ?? '',

                    'birth_date' =>
                        $account['birth_date'] ?? '',
                ];
            });


        // =====================================================
        // SKILLS FILTER
        // =====================================================

        $skills = $applications
            ->pluck('skills')
            ->filter()
            ->flatMap(fn ($item) => explode(',', $item))
            ->map(fn ($skill) => trim($skill))
            ->filter()
            ->unique()
            ->sort()
            ->values();


        // =====================================================
        // EVENTS FILTER
        // =====================================================

        $events = $applications
            ->map(fn ($item) => [
                'id' => $item['volunteer_event_id'],
                'name' => $item['event_name'],
                'event_date' => $item['event_date'],
            ])
            ->filter(fn ($event) => !empty($event['name']))
            ->unique('id')
            ->sortBy('name')
            ->values();


        // =====================================================
        // SORT APPLICATIONS ALPHABETICALLY
        // =====================================================

        $applications = $applications
            ->sortBy(fn ($item) => strtolower(
                ($item['first_name'] ?? '') . ' ' .
                ($item['last_name'] ?? '')
            ))
            ->values();


        // =====================================================
        // PAGINATION
        // =====================================================

        $perPage = 10;

        $currentPage = LengthAwarePaginator::resolveCurrentPage();

        $paginatedApplications = new LengthAwarePaginator(

            $applications
                ->forPage($currentPage, $perPage)
                ->values(),

            $applications->count(),

            $perPage,

            $currentPage,

            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );


        // =====================================================
        // RETURN VIEW
        // =====================================================

        return view('applications', [

            'applications' => $paginatedApplications,

            'skills' => $skills,

            'events' => $events,

        ]);
    }


    // =========================================================
    // APPROVE APPLICATION
    // =========================================================

    public function approveApplication($id)
    {
        return $this->updateStatus($id, 1);
    }


    // =========================================================
    // REJECT APPLICATION
    // =========================================================

    public function rejectApplication($id)
    {
        return $this->updateStatus($id, 2);
    }


    // =========================================================
    // RESTORE APPLICATION
    // =========================================================

    public function restoreApplication($id)
    {
        return $this->updateStatus($id, 0);
    }


    // =========================================================
    // ARCHIVE / DEACTIVATE APPLICATION
    // =========================================================

    public function archiveApplication($id)
    {
        return $this->updateStatus($id, 3);
    }


    // =========================================================
    // UPDATE APPLICATION STATUS
    // =========================================================

    private function updateStatus($id, $status)
    {
        // Get logged-in user's NGO ID
        $ngoId = session('ngo_id');

        if (!$ngoId) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. NGO account not found.',
            ], 403);
        }

        // Supabase configuration
        $supabaseUrl = rtrim(env('SUPABASE_URL'), '/');
        $serviceKey = env('SUPABASE_SERVICE_KEY');

        if (empty($supabaseUrl) || empty($serviceKey)) {

            Log::error('Supabase configuration is missing.');

            return response()->json([
                'success' => false,
                'message' => 'Supabase configuration is missing.',
            ], 500);
        }

        $baseUrl = $supabaseUrl . '/rest/v1/';

        $supabase = Http::withHeaders([
            'apikey' => $serviceKey,
            'Authorization' => 'Bearer ' . $serviceKey,
            'Content-Type' => 'application/json',
        ]);


        // =====================================================
        // VERIFY APPLICATION OWNERSHIP
        // =====================================================

        $applicationResponse = $supabase->get(
            $baseUrl . 'volunteer_applications',
            [
                'select' =>
                    'id,account_id,volunteer_event_id,volunteer_events!inner(name,ngo_id)',

                'id' => 'eq.' . (int) $id,

                // Ensure the application belongs to this NGO
                'volunteer_events.ngo_id' => 'eq.' . $ngoId,

                'limit' => 1,
            ]
        );


        if (!$applicationResponse->successful()) {

            Log::error('Application lookup failed.', [
                'application_id' => $id,
                'ngo_id' => $ngoId,
                'status' => $applicationResponse->status(),
                'body' => $applicationResponse->body(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve the application.',
            ], 500);
        }


        $application = $applicationResponse->json()[0] ?? null;


        // Application does not exist or belongs to another NGO
        if (!$application) {

            return response()->json([
                'success' => false,
                'message' => 'Application not found or you do not have permission to modify it.',
            ], 404);
        }


        $accountId = $application['account_id'] ?? null;

        if (!$accountId) {

            return response()->json([
                'success' => false,
                'message' => 'Applicant account not found.',
            ], 422);
        }


        // =====================================================
        // UPDATE APPLICATION STATUS
        // =====================================================

        $updateResponse = $supabase->patch(

            $baseUrl . 'volunteer_applications?id=eq.' . (int) $id,

            [
                'status' => (int) $status,
            ]
        );


        if (!$updateResponse->successful()) {

            Log::error('Application status update failed.', [
                'application_id' => $id,
                'ngo_id' => $ngoId,
                'status' => $updateResponse->status(),
                'body' => $updateResponse->body(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update application status.',
            ], 500);
        }


        // =====================================================
        // STATUS HANDLING
        // =====================================================

        // Pending = 0
        // Approved = 1
        // Rejected = 2
        // Archived = 3

        // Only approval and rejection generate notifications

        if (!in_array((int) $status, [1, 2], true)) {

            return response()->json([
                'success' => true,
                'notification_sent' => false,
                'message' => 'Application status updated successfully.',
            ]);
        }


        // =====================================================
        // CREATE NOTIFICATION
        // =====================================================

        $eventName = $application['volunteer_events']['name']
            ?? 'the event';


        if ((int) $status === 1) {

            $title = 'Volunteer Application Approved';

            $message = "Your application for {$eventName} has been approved.";

        } else {

            $title = 'Volunteer Application Rejected';

            $message = "Your application for {$eventName} has been rejected.";
        }


        $notificationResponse = $supabase
            ->withHeaders([
                'Prefer' => 'return=representation',
            ])
            ->post($baseUrl . 'notifications', [

                'title' => $title,

                'message' => $message,

                'type' => 'Volunteer Application',

                'reference_id' => (int) $id,

                'created_at' => now()->toIso8601String(),

                'related_id' => null,

            ]);


        if (!$notificationResponse->successful()) {

            Log::error('Failed to insert application notification.', [

                'application_id' => $id,

                'account_id' => $accountId,

                'payload' => [
                    'title' => $title,
                    'message' => $message,
                    'type' => 'Volunteer Application',
                    'reference_id' => (int) $id,
                    'related_id' => null,
                ],

                'http_status' => $notificationResponse->status(),

                'response_body' => $notificationResponse->body(),

            ]);

            return response()->json([
                'success' => false,
                'application_updated' => true,
                'notification_sent' => false,
                'message' => 'Application status updated, but notification creation failed.',
            ], 500);
        }


        // =====================================================
        // GET NOTIFICATION ID
        // =====================================================

        $notificationData = $notificationResponse->json();

        $notificationId = $notificationData[0]['id']
            ?? $notificationData['id']
            ?? null;


        if (!$notificationId) {

            Log::error('Notification ID missing from Supabase response.', [

                'application_id' => $id,

                'response_body' => $notificationResponse->body(),

            ]);

            return response()->json([
                'success' => false,
                'application_updated' => true,
                'notification_sent' => false,
                'message' => 'Notification creation could not be confirmed.',
            ], 500);
        }


        // =====================================================
        // LINK NOTIFICATION TO APPLICANT
        // =====================================================

        $statusResponse = $supabase
            ->withHeaders([
                'Prefer' => 'return=representation',
            ])
            ->post($baseUrl . 'notification_status', [

                'user_id' => (int) $accountId,

                'notification_id' => (int) $notificationId,

                'is_read' => 0,

            ]);


        if (!$statusResponse->successful()) {

            Log::error('Failed to associate notification with applicant.', [

                'notification_id' => $notificationId,

                'account_id' => $accountId,

                'http_status' => $statusResponse->status(),

                'response_body' => $statusResponse->body(),

            ]);

            return response()->json([
                'success' => false,
                'application_updated' => true,
                'notification_created' => true,
                'notification_sent' => false,
                'message' => 'Notification was created, but linking it to the applicant failed.',
            ], 500);
        }


        // =====================================================
        // SUCCESS
        // =====================================================

        Log::info('Application notification created successfully.', [

            'application_id' => $id,

            'account_id' => $accountId,

            'ngo_id' => $ngoId,

            'notification_id' => $notificationId,

            'decision' => (int) $status,

        ]);


        return response()->json([
            'success' => true,
            'notification_sent' => true,
            'notification_id' => (int) $notificationId,
            'message' => 'Application status updated and applicant notified.',
        ]);
    }
}
