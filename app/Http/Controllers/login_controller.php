<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\Password;

class login_controller extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | SUPABASE HELPERS
    |--------------------------------------------------------------------------
    */

    private function supabaseUrl()
    {
        return rtrim(env('SUPABASE_URL'), '/') . '/rest/v1/';
    }

    private function supabaseHeaders()
    {
        $key = env('SUPABASE_SERVICE_KEY');

        return [
            'apikey' => $key,
            'Authorization' => 'Bearer ' . $key,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SIGNUP
    |--------------------------------------------------------------------------
    */

    public function signup(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => [
                'required',
                'string',
                Password::min(12)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
            'address' => 'required|string|max:255',
            'birthdate' => 'required|date_format:Y-m-d',
            'contact_number' => 'required|string|max:20',
        ]);

        try {

            /*
            |--------------------------------------------------------------------------
            | CHECK EXISTING EMAIL
            |--------------------------------------------------------------------------
            */

            $existingUser = Http::withHeaders($this->supabaseHeaders())
                ->get($this->supabaseUrl() . 'accounts', [
                    'email' => 'eq.' . $validated['email'],
                    'select' => 'id',
                    'limit' => 1
                ]);

            if (!$existingUser->successful()) {
                throw new \Exception('Unable to check existing email.');
            }

            if (!empty($existingUser->json())) {
                return back()
                    ->withInput()
                    ->with(
                        'error',
                        'This email is already registered. Please use a different email.'
                    );
            }

            /*
            |--------------------------------------------------------------------------
            | CREATE ACCOUNT
            |--------------------------------------------------------------------------
            */

            $response = Http::withHeaders(
                array_merge($this->supabaseHeaders(), [
                    'Prefer' => 'return=minimal'
                ])
            )->post(
                $this->supabaseUrl() . 'accounts',
                [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],

                    // Always store a hashed password.
                    'password' => Hash::make($validated['password']),

                    // Correct database column is roles, not role.
                    'roles' => 3,

                    'status' => 1,
                    'ngo_id' => null,
                    'address' => $validated['address'],
                    'birth_date' => $validated['birthdate'],
                    'contact_number' => $validated['contact_number'],
                ]
            );

            if (!$response->successful()) {

                Log::error('Signup failed.', [
                    'status' => $response->status()
                ]);

                throw new \Exception('Unable to create account.');
            }

            return redirect('/login-page')
                ->with(
                    'success',
                    'Account created successfully. You can now log in.'
                );

        } catch (ValidationException $e) {

            throw $e;

        } catch (\Throwable $e) {

            Log::error('Signup error.', [
                'message' => $e->getMessage()
            ]);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Something went wrong while creating your account. Please try again.'
                );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        try {

            $baseUrl = $this->supabaseUrl();
            $headers = $this->supabaseHeaders();

            /*
            |--------------------------------------------------------------------------
            | RETRIEVE ACCOUNT
            |--------------------------------------------------------------------------
            */

            $response = Http::withHeaders($headers)->get(
                $baseUrl . 'accounts',
                [
                    'select' => '*',
                    'email' => 'eq.' . $request->email,
                    'limit' => 1
                ]
            );

            if (!$response->successful()) {

                Log::error('Login account retrieval failed.', [
                    'status' => $response->status()
                ]);

                return back()->with(
                    'error',
                    'Unable to connect to the server. Please try again.'
                );
            }

            $users = $response->json();
            $user = $users[0] ?? null;

            if (!$user || !isset($user['password'])) {
                return back()->with(
                    'error',
                    'Wrong credentials. Please try again.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | VERIFY PASSWORD
            |--------------------------------------------------------------------------
            */

            $storedPassword = (string) $user['password'];
            $submittedPassword = $request->password;

            $isValidPassword = false;
            $isLegacyPassword = false;

            // Verify Laravel hashed passwords first.
            try {
                $isValidPassword = Hash::check(
                    $submittedPassword,
                    $storedPassword
                );
            } catch (\Throwable $e) {
                $isValidPassword = false;
            }

            // Temporary compatibility for existing plaintext accounts.
            if (!$isValidPassword) {

                $isLegacyPassword = hash_equals(
                    $storedPassword,
                    $submittedPassword
                );

                $isValidPassword = $isLegacyPassword;
            }

            if (!$isValidPassword) {
                return back()->with(
                    'error',
                    'Wrong credentials. Please try again.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | CHECK ACCOUNT STATUS
            |--------------------------------------------------------------------------
            */

            if ((int) ($user['status'] ?? 0) !== 1) {
                return back()->with(
                    'error',
                    'Your account is inactive. Please contact admin.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | AUTOMATICALLY UPGRADE LEGACY PLAINTEXT PASSWORD
            |--------------------------------------------------------------------------
            */

            if ($isLegacyPassword) {

                $newHash = Hash::make($submittedPassword);

                $upgradeResponse = Http::withHeaders(
                    array_merge($headers, [
                        'Prefer' => 'return=minimal'
                    ])
                )->patch(
                    $baseUrl . 'accounts?id=eq.' .
                    urlencode($user['id']),
                    [
                        'password' => $newHash
                    ]
                );

                if (!$upgradeResponse->successful()) {

                    Log::error('Legacy password upgrade failed.', [
                        'account_id' => $user['id'],
                        'status' => $upgradeResponse->status()
                    ]);
                }
            }

            /*
            |--------------------------------------------------------------------------
            | GET ACCOUNT INFORMATION
            |--------------------------------------------------------------------------
            */

            $accountId = $user['id'];
            $ngoId = $user['ngo_id'] ?? null;

            /*
            |--------------------------------------------------------------------------
            | GET PROFILE PICTURE
            |--------------------------------------------------------------------------
            */

            $profilePicture = null;

            $profileResponse = Http::withHeaders($headers)->get(
                $baseUrl . 'media_table',
                [
                    'select' => 'path',
                    'key_id' => 'eq.' . $accountId,
                    'type' => 'eq.PROFILE_PICTURE',
                    'limit' => 1
                ]
            );

            if ($profileResponse->successful()) {
                $profileMedia = $profileResponse->json();
                $profilePicture = $profileMedia[0]['path'] ?? null;
            }

            /*
            |--------------------------------------------------------------------------
            | GET NGO LOGO
            |--------------------------------------------------------------------------
            */

            $ngoLogoUrl = null;

            if ($ngoId !== null) {

                $ngoResponse = Http::withHeaders($headers)->get(
                    $baseUrl . 'ngo_profile',
                    [
                        'select' => 'logo',
                        'id' => 'eq.' . $ngoId,
                        'limit' => 1
                    ]
                );

                if ($ngoResponse->successful()) {

                    $ngoData = $ngoResponse->json();
                    $logoId = $ngoData[0]['logo'] ?? null;

                    if ($logoId !== null) {

                        $mediaResponse = Http::withHeaders($headers)->get(
                            $baseUrl . 'media_table',
                            [
                                'select' => 'path',
                                'id' => 'eq.' . $logoId,
                                'type' => 'eq.NGO_LOGO',
                                'limit' => 1
                            ]
                        );

                        if ($mediaResponse->successful()) {
                            $mediaData = $mediaResponse->json();
                            $ngoLogoUrl = $mediaData[0]['path'] ?? null;
                        }
                    }
                }
            }

            /*
            |--------------------------------------------------------------------------
            | REGENERATE SESSION AND SAVE ACCOUNT DATA
            |--------------------------------------------------------------------------
            */

            $request->session()->regenerate();

            session([
                'user_id' => $accountId,
                'user_name' => $user['first_name'] . ' ' . $user['last_name'],
                'user_email' => $user['email'],
                'role' => $user['roles'],
                'ngo_id' => $ngoId,
                'ngo_logo' => $ngoLogoUrl,
                'profile_picture' => $profilePicture,
            ]);

            /*
            |--------------------------------------------------------------------------
            | REDIRECT BASED ON ROLE
            |--------------------------------------------------------------------------
            */

            return match ((int) $user['roles']) {
                0, 1, 2 => redirect()->route('sm.dashboard'),
                3 => redirect('/volunteer/dashboard'),

                default => redirect()->route('login.page')
                    ->with('error', 'Invalid account role.'),
            };

        } catch (\Throwable $e) {

            Log::error('Login error.', [
                'message' => $e->getMessage()
            ]);

            return back()->with(
                'error',
                'Something went wrong. Please try again.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login-page');
    }
}
