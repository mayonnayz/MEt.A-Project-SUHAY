<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class member_profile_controller extends Controller
{

    private function supabaseUrl()
    {
        return rtrim(env('SUPABASE_URL'), '/');
    }

    private function supabaseHeaders()
    {
        $key = env('SUPABASE_SERVICE_KEY');

        return [
            'apikey' => $key,
            'Authorization' => 'Bearer ' . $key,
            'Accept' => 'application/json',
        ];
    }

    private function accountId()
    {
        return session('user_id') ?? session('account_id');
    }

    public function show()
    {
        try {
            $accountId = $this->accountId();

            if (!$accountId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session expired. Please log in again.'
                ], 401);
            }

            $response = Http::withHeaders($this->supabaseHeaders())
                ->get($this->supabaseUrl() . '/rest/v1/accounts', [
                    'id' => 'eq.' . $accountId,
                    'select' => 'id,first_name,last_name,email,address,birth_date,contact_number',
                    'limit' => 1
                ]);

            if (!$response->successful()) {
                throw new \Exception('Unable to retrieve account information.');
            }

            $account = $response->json()[0] ?? null;

            if (!$account) {
                return response()->json([
                    'success' => false,
                    'message' => 'Account not found.'
                ], 404);
            }

            $pictureResponse = Http::withHeaders($this->supabaseHeaders())
                ->get($this->supabaseUrl() . '/rest/v1/media_table', [
                    'key_id' => 'eq.' . $accountId,
                    'type' => 'eq.PROFILE_PICTURE',
                    'select' => 'path',
                    'limit' => 1
                ]);

            if (!$pictureResponse->successful()) {
                throw new \Exception('Unable to retrieve profile picture.');
            }

            $account['profile_picture'] =
                $pictureResponse->json()[0]['path'] ?? null;

            return response()->json([
                'success' => true,
                'account' => $account
            ]);

        } catch (\Throwable $e) {

            Log::error('Profile retrieval failed.', [
                'message' => $e->getMessage()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Unable to retrieve profile.'
            ], 500);
        }
    }

    public function update(Request $request)
    {
        try {
            $accountId = $this->accountId();

            if (!$accountId) {
                return back()->with(
                    'error',
                    'Your session has expired. Please log in again.'
                );
            }

            $validated = $request->validate(
                [
                    'first_name' => 'required|string|max:100',
                    'last_name' => 'required|string|max:100',
                    'email' => 'required|email|max:255',
                    'address' => 'nullable|string|max:500',
                    'birth_date' => [
                        'nullable',
                        'date',
                        'before_or_equal:' . now('Asia/Manila')->subYearsNoOverflow(18)->toDateString(),
                    ],
                    'contact_number' => 'nullable|string|max:30',
                    'profile_picture' => 'nullable|file|image|mimes:jpg,jpeg,png|mimetypes:image/jpeg,image/png|max:2048',
                ],
                [
                    'birth_date.before_or_equal' =>
                        'You must be at least 18 years old.',
                    'profile_picture.file' => 'Only image files (JPG, JPEG, or PNG) can be uploaded as a profile picture.',
                    'profile_picture.image' => 'Only image files (JPG, JPEG, or PNG) can be uploaded as a profile picture.',
                    'profile_picture.mimes' => 'Only image files (JPG, JPEG, or PNG) can be uploaded as a profile picture.',
                    'profile_picture.mimetypes' => 'Only image files (JPG, JPEG, or PNG) can be uploaded as a profile picture.',
                    'profile_picture.max' => 'The profile picture must not be larger than 2MB.',
                    'profile_picture.uploaded' => 'The profile picture failed to upload. Please use a JPG, JPEG, or PNG image under 2MB.',
                ]
            );

            $emailCheck = Http::withHeaders($this->supabaseHeaders())
                ->get($this->supabaseUrl() . '/rest/v1/accounts', [
                    'email' => 'eq.' . $validated['email'],
                    'id' => 'neq.' . $accountId,
                    'select' => 'id',
                    'limit' => 1
                ]);

            if (!$emailCheck->successful()) {
                Log::error('Profile email check failed.', [
                    'status' => $emailCheck->status(),
                    'response' => $emailCheck->body(),
                ]);

                throw new \RuntimeException('Your email address could not be checked. Please try again.');
            }

            if (!empty($emailCheck->json())) {
                return back()
                    ->withErrors([
                        'email' => 'This email address is already in use.'
                    ])
                    ->withInput()
                    ->with('error', 'This email address is already in use.');
            }

            $accountData = [
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'],
                'address' => $validated['address'] ?? null,
                'birth_date' => $validated['birth_date'] ?? null,
                'contact_number' => $validated['contact_number'] ?? null,
            ];

            $accountResponse = Http::withHeaders(
                array_merge($this->supabaseHeaders(), [
                    'Prefer' => 'return=representation'
                ])
            )->patch(
                $this->supabaseUrl() .
                '/rest/v1/accounts?id=eq.' . urlencode($accountId),
                $accountData
            );

            if (!$accountResponse->successful()) {
                Log::error('Account update failed.', [
                    'account_id' => $accountId,
                    'status' => $accountResponse->status(),
                    'response' => $accountResponse->body(),
                ]);

                throw new \RuntimeException('Your account details could not be saved. Please try again.');
            }

            if (empty($accountResponse->json())) {
                throw new \RuntimeException('Your account could not be found. Please log in again.');
            }

            $profilePictureUrl = session('profile_picture');

            if ($request->hasFile('profile_picture')) {

                $file = $request->file('profile_picture');

                $extension = $file->extension() === 'png' ? 'png' : 'jpg';

                $filename = $accountId . '_' .
                    time() . '_' .
                    Str::random(8) . '.' . $extension;

                $bucket = 'profile-pictures';
                $storagePath = 'profiles/' . $filename;

                $uploadResponse = Http::withHeaders(
                    array_merge($this->supabaseHeaders(), [
                        'Content-Type' => $file->getMimeType(),
                        'x-upsert' => 'true',
                    ])
                )->withBody(
                    file_get_contents($file->getRealPath()),
                    $file->getMimeType()
                )->post(
                    $this->supabaseUrl() .
                    '/storage/v1/object/' .
                    $bucket . '/' . $storagePath
                );

                if (!$uploadResponse->successful()) {
                    Log::error('Profile picture upload failed.', [
                        'account_id' => $accountId,
                        'bucket' => $bucket,
                        'status' => $uploadResponse->status(),
                        'response' => $uploadResponse->body(),
                    ]);

                    throw new \RuntimeException(
                        'Your details were saved, but the profile picture could not be uploaded. Please try again.'
                    );
                }

                $profilePictureUrl = $this->supabaseUrl() .
                    '/storage/v1/object/public/' .
                    $bucket . '/' . $storagePath;

                $mediaResponse = Http::withHeaders($this->supabaseHeaders())
                    ->get($this->supabaseUrl() . '/rest/v1/media_table', [
                        'key_id' => 'eq.' . $accountId,
                        'type' => 'eq.PROFILE_PICTURE',
                        'select' => 'id',
                        'limit' => 1
                    ]);

                if (!$mediaResponse->successful()) {
                    Log::error('Profile picture media lookup failed.', [
                        'account_id' => $accountId,
                        'status' => $mediaResponse->status(),
                        'response' => $mediaResponse->body(),
                    ]);

                    throw new \RuntimeException(
                        'Your details were saved, but the profile picture could not be saved. Please try again.'
                    );
                }

                $existingMedia = $mediaResponse->json()[0] ?? null;

                if ($existingMedia) {

                    $saveMediaResponse = Http::withHeaders(
                        array_merge($this->supabaseHeaders(), [
                            'Prefer' => 'return=minimal'
                        ])
                    )->patch(
                        $this->supabaseUrl() .
                        '/rest/v1/media_table?id=eq.' .
                        urlencode($existingMedia['id']),
                        [
                            'path' => $profilePictureUrl
                        ]
                    );

                } else {

                    $saveMediaResponse = Http::withHeaders(
                        array_merge($this->supabaseHeaders(), [
                            'Prefer' => 'return=minimal'
                        ])
                    )->post(
                        $this->supabaseUrl() . '/rest/v1/media_table',
                        [
                            'key_id' => $accountId,
                            'type' => 'PROFILE_PICTURE',
                            'path' => $profilePictureUrl
                        ]
                    );
                }

                if (!$saveMediaResponse->successful()) {
                    Log::error('Media record update failed.', [
                        'account_id' => $accountId,
                        'status' => $saveMediaResponse->status(),
                        'response' => $saveMediaResponse->body(),
                    ]);

                    throw new \RuntimeException(
                        'Your details were saved, but the profile picture could not be saved. Please try again.'
                    );
                }
            }

            $fullName = trim(
                $validated['first_name'] . ' ' . $validated['last_name']
            );

            session([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'user_name' => $fullName,
                'user_email' => $validated['email'],
                'address' => $validated['address'] ?? '',
                'birth_date' => $validated['birth_date'] ?? '',
                'contact_number' => $validated['contact_number'] ?? '',
                'profile_picture' => $profilePictureUrl,
            ]);

            return back()->with(
                'success',
                'Your profile has been updated successfully.'
            );

        } catch (ValidationException $e) {

            return back()
                ->withErrors($e->errors())
                ->withInput()
                ->with('error', collect($e->errors())->flatten()->first());

        } catch (\RuntimeException $e) {

            Log::error('Profile update failed.', [
                'account_id' => $accountId ?? null,
                'message' => $e->getMessage()
            ]);

            return back()->withInput()->with('error', $e->getMessage());

        } catch (\Throwable $e) {

            Log::error('Profile update failed.', [
                'account_id' => $accountId ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);

            return back()->withInput()->with(
                'error',
                'Something went wrong while updating your profile. Please try again.'
            );
        }
    }

    public function changePassword(Request $request)
    {
        try {

            $accountId = $this->accountId();

            if (!$accountId) {
                return back()->with(
                    'error',
                    'Your session has expired. Please log in again.'
                );
            }

            $validated = $request->validate([
                'current_password' => [
                    'required',
                    'string'
                ],

                'new_password' => [
                    'required',
                    'string',
                    'confirmed',
                    'different:current_password',
                    Password::min(12)
                        ->mixedCase()
                        ->numbers()
                        ->symbols(),
                ],
            ], [
                'new_password.confirmed' =>
                    'The new password confirmation does not match.',

                'new_password.different' =>
                    'Your new password must be different from your current password.',

                'new_password.min' =>
                    'Your new password must contain at least 12 characters.',
            ]);

            $accountResponse = Http::withHeaders($this->supabaseHeaders())
                ->get($this->supabaseUrl() . '/rest/v1/accounts', [
                    'id' => 'eq.' . $accountId,
                    'select' => 'id,password',
                    'limit' => 1
                ]);

            if (!$accountResponse->successful()) {
                throw new \Exception('Unable to retrieve account information.');
            }

            $account = $accountResponse->json()[0] ?? null;

            if (!$account || !isset($account['password'])) {
                return back()->with(
                    'error',
                    'Account not found or password information is unavailable.'
                );
            }

            $storedPassword = (string) $account['password'];
            $submittedPassword = $validated['current_password'];

            $isValidPassword = false;

            try {
                $isValidPassword = Hash::check(
                    $submittedPassword,
                    $storedPassword
                );
            } catch (\Throwable $e) {
                $isValidPassword = false;
            }

            if (!$isValidPassword) {
                $isValidPassword = hash_equals(
                    $storedPassword,
                    $submittedPassword
                );
            }

            if (!$isValidPassword) {
                return back()
                    ->withErrors([
                        'current_password' =>
                            'Your current password is incorrect.'
                    ])
                    ->with('error', 'Your current password is incorrect.');
            }

            $newPassword = $validated['new_password'];

            $updateResponse = Http::withHeaders(
                array_merge($this->supabaseHeaders(), [
                    'Prefer' => 'return=representation'
                ])
            )->patch(
                $this->supabaseUrl() .
                '/rest/v1/accounts?id=eq.' .
                urlencode($accountId) .
                '&select=id',
                [
                    'password' => $newPassword
                ]
            );

            if (!$updateResponse->successful()) {

                Log::error('Password update failed.', [
                    'account_id' => $accountId,
                    'status' => $updateResponse->status()
                ]);

                throw new \Exception('Unable to update password.');
            }

            $updatedAccounts = $updateResponse->json();

            if (empty($updatedAccounts)) {
                throw new \Exception('No matching account was updated.');
            }

            $request->session()->regenerate();

            return back()
                ->with('password_success', 'Your password has been changed successfully.')
                ->with('success', 'Your password has been changed successfully.');

        } catch (ValidationException $e) {

            return back()
                ->withErrors($e->errors())
                ->with('error', collect($e->errors())->flatten()->first());

        } catch (\Throwable $e) {

            Log::error('Change password failed.', [
                'account_id' => $accountId ?? null,
                'exception' => get_class($e),
                'message' => $e->getMessage()
            ]);

            return back()->with(
                'error',
                'Unable to change your password. Please try again.'
            );
        }
    }
}