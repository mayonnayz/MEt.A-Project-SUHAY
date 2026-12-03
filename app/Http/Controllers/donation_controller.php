<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class donation_controller extends Controller
{

    public function index()
    {
        $ngo_id = session('ngo_id');

        if (!$ngo_id) {
            abort(403, 'Unauthorized');
        }

        $supabaseUrl = env('SUPABASE_URL');
        $supabaseKey = env('SUPABASE_SERVICE_KEY');

        $headers = [
            'apikey' => $supabaseKey,
            'Authorization' => 'Bearer ' . $supabaseKey,
        ];

        $donationResponse = Http::withHeaders($headers)
            ->get($supabaseUrl . '/rest/v1/donations_table', [
                'select' => '*',
                'ngo_id' => 'eq.' . $ngo_id,
                'order' => 'id.desc'
            ]);

        if (!$donationResponse->successful()) {

            Log::error('Fetch donations failed', [
                'status' => $donationResponse->status(),
                'body' => $donationResponse->body()
            ]);

            return view('donations', [
                'donations' => [],
                'total_donations' => 0
            ]);
        }

        $donationsRaw = collect($donationResponse->json());

        $accountIds = $donationsRaw
            ->pluck('account_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        $accounts = collect();

        if (!empty($accountIds)) {

            $accountResponse = Http::withHeaders($headers)
                ->get($supabaseUrl . '/rest/v1/accounts', [
                    'select' => 'id,first_name,last_name',
                    'id' => 'in.(' . implode(',', $accountIds) . ')'
                ]);

            if ($accountResponse->successful()) {

                $accounts = collect($accountResponse->json())
                    ->keyBy('id');
            }
        }

        $proofMap = [];

        $donationIds = $donationsRaw
            ->pluck('id')
            ->filter()
            ->values()
            ->all();

        if (!empty($donationIds)) {

            $proofResponse = Http::withHeaders($headers)
                ->get($supabaseUrl . '/rest/v1/media_table', [
                    'select' => 'key_id,path',
                    'type' => 'eq.PROOF_OF_DONATION',
                    'key_id' => 'in.(' . implode(',', $donationIds) . ')',
                    'order' => 'id.desc'
                ]);

            if ($proofResponse->successful()) {

                foreach (($proofResponse->json() ?? []) as $media) {
                    if (isset($media['key_id'], $media['path'])
                        && !isset($proofMap[$media['key_id']])) {
                        $proofMap[$media['key_id']] = $media['path'];
                    }
                }
            } else {

                Log::warning('Fetch proof of payment failed', [
                    'status' => $proofResponse->status(),
                    'body' => $proofResponse->body()
                ]);
            }
        }

$donations = $donationsRaw->map(function ($donation) use ($accounts, $proofMap) {

    $donation = (object) $donation;

    $donorName = '';

    if (!empty($donation->account_id)) {

        $account = $accounts->get($donation->account_id);

        if ($account) {
            $donorName = trim(
                ($account['first_name'] ?? '') . ' ' .
                ($account['last_name'] ?? '')
            );
        }
    }

    if ($donorName === '') {
        $donorName = trim($donation->source ?? '');
    }

    if ($donorName === '') {
        $donorName = 'Unknown';
    }

    $donation->donor_name = $donorName;

    $donation->proof_url = $proofMap[$donation->id ?? null] ?? null;

    return $donation;
});

        $total_donations = $donations->count();

        return view('donations', compact(
            'donations',
            'total_donations'
        ));
    }

    public function history()
    {
        $userId = session('user_id');

        if (!$userId) {

            return redirect()->back()
                ->with('error', 'Unauthorized access');
        }

        $supabaseUrl = env('SUPABASE_URL');
        $supabaseKey = env('SUPABASE_SERVICE_KEY');

        $headers = [
            'apikey' => $supabaseKey,
            'Authorization' => 'Bearer ' . $supabaseKey,
        ];

        $donationResponse = Http::withHeaders($headers)
            ->get($supabaseUrl . '/rest/v1/donations_table', [
                'select' => '*',
                'account_id' => 'eq.' . $userId,
                'order' => 'date.desc'
            ]);

        if (!$donationResponse->successful()) {

            Log::error('Fetch donation history failed', [
                'status' => $donationResponse->status(),
                'body' => $donationResponse->body()
            ]);

            return view('Volunteers.donationhistory', [
                'donations' => []
            ]);
        }

        $donationsRaw = collect($donationResponse->json());

        $ngoResponse = Http::withHeaders($headers)
            ->get($supabaseUrl . '/rest/v1/ngo_profile', [
                'select' => 'id,name'
            ]);

        $ngoMap = collect();

        if ($ngoResponse->successful()) {

            $ngoMap = collect($ngoResponse->json())
                ->keyBy('id');
        }

        $donations = $donationsRaw->map(function ($donation) use ($ngoMap) {

            $donation = (object) $donation;

            $ngo = $ngoMap->get($donation->ngo_id);

            $donation->name = $ngo['name'] ?? 'Unknown NGO';

            return $donation;
        });

        return view(
            'Volunteers.donationhistory',
            compact('donations')
        );
    }

    public function store(Request $request)
    {
        try {

            $userId = session('user_id');

            if (!$userId) {

                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized.'
                ], 401);
            }

            $supabaseUrl = env('SUPABASE_URL');
            $supabaseKey = env('SUPABASE_SERVICE_KEY');

            Log::info('========================================');
            Log::info('DONATION SUBMISSION');
            Log::info('Request data:', $request->all());
            Log::info('Donation type received:', [
                'type' => $request->input('type')
            ]);
            Log::info('========================================');

            $validated = $request->validate([

                'ngo_id' => 'required|integer',

                'type' => 'required|string',

                'description' => 'nullable|string',

                'amount' => 'nullable|numeric',

                'unit' => 'nullable|string',

                'reference_no' => 'nullable|string',

                'date' => 'nullable|date',
            ]);

            $rawType = trim($validated['type']);

            $normalizedType = strtolower($rawType);

            $normalizedType = str_replace(
                [' ', '-'],
                '_',
                $normalizedType
            );

            $typeMap = [

                'monetary' =>
                    'MONETARY',

                'online_monetary' =>
                    'ONLINE_MONETARY',

                'consumable' =>
                    'CONSUMABLE',

                'reusable' =>
                    'REUSABLE',
            ];

            if (!isset($typeMap[$normalizedType])) {

                Log::error('Invalid donation type', [
                    'received' => $rawType,
                    'normalized' => $normalizedType,
                    'request' => $request->all()
                ]);

                return response()->json([

                    'success' => false,

                    'message' =>
                        'Invalid donation type received: ' .
                        $rawType

                ], 422);
            }

            $donationType =
                $typeMap[$normalizedType];

            $accountResponse = Http::withHeaders([

                'apikey' =>
                    $supabaseKey,

                'Authorization' =>
                    'Bearer ' . $supabaseKey,

            ])->get(
                $supabaseUrl . '/rest/v1/accounts',
                [
                    'select' =>
                        'id,first_name,last_name',

                    'id' =>
                        'eq.' . $userId,

                    'limit' =>
                        1
                ]
            );

            if (!$accountResponse->successful()) {

                Log::error(
                    'Fetch donor account failed',
                    [
                        'status' =>
                            $accountResponse->status(),

                        'body' =>
                            $accountResponse->body()
                    ]
                );

                return response()->json([

                    'success' => false,

                    'message' =>
                        'Unable to get donor information.'

                ], 500);
            }

            $accountData = collect(
                $accountResponse->json()
            )->first();

            if (!$accountData) {

                return response()->json([

                    'success' => false,

                    'message' =>
                        'Donor account not found.'

                ], 404);
            }

            $source = trim(

                ($accountData['first_name'] ?? '') .
                ' ' .
                ($accountData['last_name'] ?? '')

            );

            if ($source === '') {

                $source = 'Unknown User';
            }

            $donationData = [

                'ngo_id' =>
                    $validated['ngo_id'],

                'account_id' =>
                    $userId,

                'type' =>
                    $donationType,

                'description' =>
                    $validated['description'] ?? null,

                'amount' =>
                    $validated['amount'] ?? null,

                'unit' =>
                    $validated['unit'] ?? null,

                'source' =>
                    $source,

                'date' =>
                    $validated['date']
                    ?? now()->format('Y-m-d'),

                'status' =>
                    'Pending',
            ];

            if (
                isset($validated['reference_no']) &&
                trim($validated['reference_no']) !== ''
            ) {

                $donationData['reference_no'] =
                    trim($validated['reference_no']);
            }

            Log::info(
                'Final donation data:',
                $donationData
            );

            $response = Http::withHeaders([

                'apikey' =>
                    $supabaseKey,

                'Authorization' =>
                    'Bearer ' . $supabaseKey,

                'Content-Type' =>
                    'application/json',

                'Prefer' =>
                    'return=representation'

            ])->post(

                $supabaseUrl .
                '/rest/v1/donations_table',

                $donationData
            );

            if (!$response->successful()) {

                Log::error(
                    'Donation insert failed',
                    [
                        'status' =>
                            $response->status(),

                        'body' =>
                            $response->body(),

                        'data' =>
                            $donationData
                    ]
                );

                return response()->json([

                    'success' => false,

                    'message' =>
                        'Failed to save donation: ' .
                        $response->body()

                ], 500);
            }

            $savedDonation =
                $response->json();

            Log::info(
                'Donation created successfully',
                [
                    'data' =>
                        $savedDonation
                ]
            );

            return response()->json([

                'success' => true,

                'message' =>
                    'Donation saved successfully!',

                'donation' =>
                    $savedDonation

            ]);

        } catch (ValidationException $e) {

            Log::error(
                'Donation validation failed',
                [
                    'errors' =>
                        $e->errors(),

                    'request' =>
                        $request->all()
                ]
            );

            return response()->json([

                'success' => false,

                'message' =>
                    $e->validator
                        ->errors()
                        ->first(),

                'errors' =>
                    $e->validator->errors()

            ], 422);

        } catch (\Exception $e) {

            Log::error(
                'Donation error',
                [
                    'message' =>
                        $e->getMessage(),

                    'file' =>
                        $e->getFile(),

                    'line' =>
                        $e->getLine()
                ]
            );

            return response()->json([

                'success' => false,

                'message' =>
                    'Server error: ' .
                    $e->getMessage()

            ], 500);
        }
    }

public function updateStatus(Request $request, $id)
{
    $ngoId = session('ngo_id');

    if (empty($ngoId)) {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. Please log in again.',
        ], 401);
    }

    $validated = $request->validate([
        'status' => 'required|in:Confirmed,Rejected',
    ]);

    $supabaseUrl = rtrim(env('SUPABASE_URL', ''), '/');
    $supabaseKey = env('SUPABASE_SERVICE_KEY');

    if (empty($supabaseUrl) || empty($supabaseKey)) {
        Log::error('Supabase configuration missing.');

        return response()->json([
            'success' => false,
            'message' => 'Supabase configuration is missing.',
        ], 500);
    }

    $headers = [
        'apikey' => $supabaseKey,
        'Authorization' => 'Bearer ' . $supabaseKey,
        'Accept' => 'application/json',
        'Prefer' => 'return=representation',
    ];

    try {
        $response = Http::withHeaders($headers)
            ->get($supabaseUrl . '/rest/v1/donations_table', [
                'select' => 'id,ngo_id,account_id,type,amount,unit,description,status',
                'id' => 'eq.' . $id,
                'ngo_id' => 'eq.' . $ngoId,
                'limit' => 1,
            ]);

        if (!$response->successful()) {
            Log::error('Failed to retrieve donation.', [
                'donation_id' => $id,
                'response' => $response->body(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve the donation.',
            ], 500);
        }

        $donation = collect($response->json())->first();

        if (!$donation) {
            return response()->json([
                'success' => false,
                'message' => 'Donation not found or it does not belong to your NGO.',
            ], 404);
        }

        $alreadyConfirmed = ($donation['status'] ?? '') === 'Confirmed';

        $updateResponse = Http::withHeaders($headers)
            ->withQueryParameters([
                'id' => 'eq.' . $id,
                'ngo_id' => 'eq.' . $ngoId,
                'select' => 'id,ngo_id,account_id,type,amount,unit,description,status',
            ])
            ->patch(
                $supabaseUrl . '/rest/v1/donations_table',
                ['status' => $validated['status']]
            );

        if (!$updateResponse->successful()) {
            Log::error('Donation status update failed.', [
                'donation_id' => $id,
                'response' => $updateResponse->body(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update donation status.',
            ], 500);
        }

        $updatedDonation = collect($updateResponse->json())->first();

        if (!$updatedDonation) {
            return response()->json([
                'success' => false,
                'message' => 'No donation was updated.',
            ], 404);
        }

        if ($validated['status'] !== 'Confirmed') {
            return response()->json([
                'success' => true,
                'notification_created' => false,
                'message' => 'Donation status updated successfully.',
                'donation' => $updatedDonation,
            ]);
        }

        if ($alreadyConfirmed) {
            return response()->json([
                'success' => true,
                'notification_created' => false,
                'message' => 'Donation is already confirmed. No duplicate notification was created.',
                'donation' => $updatedDonation,
            ]);
        }

        $donorUserId = $updatedDonation['account_id'] ?? null;

        if (empty($donorUserId)) {
            Log::info('Donation confirmed without a donor account; notification skipped.', [
                'donation_id' => $id,
            ]);

            return response()->json([
                'success' => true,
                'notification_created' => false,
                'message' => 'Donation confirmed.',
                'donation' => $updatedDonation,
            ]);
        }

        $description = trim($updatedDonation['description'] ?? '');
        $amount = $updatedDonation['amount'] ?? null;
        $unit = trim($updatedDonation['unit'] ?? '');

        $message = 'Your donation has been confirmed and received.';

        if ($description !== '') {
            $message .= ' Donation: ' . $description . '.';
        }

        if ($amount !== null) {
            $message .= ' Amount: ' . $amount;

            if ($unit !== '') {
                $message .= ' ' . $unit;
            }

            $message .= '.';
        }

        $notificationResponse = Http::withHeaders(array_merge(
            $headers,
            [
                'Content-Type' => 'application/json',
                'Prefer' => 'return=representation',
            ]
        ))->post(
            $supabaseUrl . '/rest/v1/notifications',
            [
                'user_id' => (int) $donorUserId,
                'title' => 'Donation Received',
                'message' => $message,
                'type' => 'Donation',
                'reference_id' => $updatedDonation['id'],
                'related_id' => null,
                'created_at' => now()->toIso8601String(),
            ]
        );

        if (!$notificationResponse->successful()) {
            Log::error('Donation notification creation failed.', [
                'donation_id' => $id,
                'donor_user_id' => $donorUserId,
                'http_status' => $notificationResponse->status(),
                'response' => $notificationResponse->body(),
            ]);

            return response()->json([
                'success' => true,
                'notification_created' => false,
                'message' => 'Donation confirmed, but the notification could not be created. Check the Laravel log.',
                'donation' => $updatedDonation,
            ]);
        }

        $createdNotification = collect(
            $notificationResponse->json()
        )->first();

        $notificationId = $createdNotification['id'] ?? null;

        if (empty($notificationId)) {
            Log::error('Notification ID missing after insertion.', [
                'donation_id' => $id,
                'response' => $notificationResponse->body(),
            ]);

            return response()->json([
                'success' => true,
                'notification_created' => false,
                'message' => 'Donation confirmed, but the notification ID could not be retrieved.',
                'donation' => $updatedDonation,
            ]);
        }

        $statusResponse = Http::withHeaders($headers)
            ->post(
                $supabaseUrl . '/rest/v1/notification_status',
                [
                    'user_id' => $donorUserId,
                    'notification_id' => $notificationId,
                    'is_read' => 0,
                ]
            );

        if (!$statusResponse->successful()) {
            Log::error('Donation notification status creation failed.', [
                'notification_id' => $notificationId,
                'donor_user_id' => $donorUserId,
                'http_status' => $statusResponse->status(),
                'response' => $statusResponse->body(),
            ]);

            return response()->json([
                'success' => true,
                'notification_created' => true,
                'notification_status_created' => false,
                'message' => 'Donation confirmed and notification created, but the donor unread status could not be saved.',
                'donation' => $updatedDonation,
            ]);
        }

        return response()->json([
            'success' => true,
            'notification_created' => true,
            'notification_status_created' => true,
            'message' => 'Donation confirmed.',
            'donation' => $updatedDonation,
        ]);

    } catch (\Throwable $e) {
        Log::error('Donation status update exception.', [
            'donation_id' => $id,
            'ngo_id' => $ngoId,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'A server error occurred while updating the donation.',
        ], 500);
    }
}

}