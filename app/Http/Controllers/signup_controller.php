<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class signup_controller extends Controller
{
    public function signup(Request $request)
    {
        $request->merge([
            'first_name' => trim((string) $request->input('first_name')),
            'last_name' => trim((string) $request->input('last_name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'address' => trim((string) $request->input('address')),
            'contact_number' => trim((string) $request->input('contact_number')),
        ]);

        $latestBirthdate = now('Asia/Manila')->subYearsNoOverflow(18)->toDateString();

        $validator = Validator::make(
            $request->all(),
            [
                'first_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-zÑñ\s\'-]+$/u'],
                'last_name' => ['required', 'string', 'max:100', 'regex:/^[A-Za-zÑñ\s\'-]+$/u'],
                'email' => ['required', 'email', 'max:255'],
                'password' => ['required', 'string', 'min:8'],
                'address' => ['required', 'string', 'max:255'],
                'birthdate' => ['required', 'date_format:Y-m-d', 'before_or_equal:' . $latestBirthdate],
                'contact_number' => ['required', 'regex:/^09\d{9}$/'],
            ],
            [
                'first_name.required' => 'Please enter your first name.',
                'first_name.max' => 'First name must not exceed 100 characters.',
                'first_name.regex' => 'First name should contain letters only.',
                'last_name.required' => 'Please enter your last name.',
                'last_name.max' => 'Last name must not exceed 100 characters.',
                'last_name.regex' => 'Last name should contain letters only.',
                'email.required' => 'Please enter your email address.',
                'email.email' => 'Please enter a valid email address.',
                'password.required' => 'Please enter a password.',
                'password.min' => 'Password must be at least 8 characters long.',
                'address.required' => 'Please enter your complete address.',
                'birthdate.required' => 'Please select your birthdate.',
                'birthdate.date_format' => 'Please select a valid birthdate.',
                'birthdate.before_or_equal' => 'You must be at least 18 years old to create an account.',
                'contact_number.required' => 'Please enter your contact number.',
                'contact_number.regex' => 'Contact number must be exactly 11 digits and start with 09, such as 09171234567.',
            ]
        );

        if ($validator->fails()) {
            return back()
                ->withInput($request->except('password'))
                ->with('signup_error', $validator->errors()->first());
        }

        $validated = $validator->validated();

        $headers = [
            'apikey' => env('SUPABASE_SERVICE_KEY'),
            'Authorization' => 'Bearer ' . env('SUPABASE_SERVICE_KEY'),
            'Content-Type' => 'application/json',
        ];

        try {

            $existingUser = Http::withHeaders($headers)
                ->get(env('SUPABASE_URL') . '/rest/v1/accounts', [
                    'select' => 'id',
                    'email' => 'eq.' . $validated['email'],
                ]);

            if ($existingUser->successful() && count($existingUser->json() ?? []) > 0) {
                return back()
                    ->withInput($request->except('password'))
                    ->with('signup_error', 'An account with this email already exists.');
            }

            $response = Http::withHeaders($headers + ['Prefer' => 'return=minimal'])
                ->post(env('SUPABASE_URL') . '/rest/v1/accounts', [
                    'first_name' => $validated['first_name'],
                    'last_name' => $validated['last_name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],

                    'roles' => 3,
                    'status' => 1,
                    'ngo_id' => null,

                    'address' => $validated['address'],
                    'birth_date' => $validated['birthdate'],
                    'contact_number' => $validated['contact_number'],
                ]);

            if (!$response->successful()) {

                Log::error('Account signup failed', [
                    'status' => $response->status(),
                    'response' => $response->body(),
                ]);

                return back()
                    ->withInput($request->except('password'))
                    ->with('signup_error', 'We could not create your account right now. Please try again.');
            }

            return redirect()->route('login.page')
                ->with('signup_success', 'Your account has been created successfully. You can now log in.');

        } catch (\Throwable $e) {

            Log::error('Account signup exception', [
                'message' => $e->getMessage(),
            ]);

            return back()
                ->withInput($request->except('password'))
                ->with('signup_error', 'Something went wrong. Please try again.');
        }
    }
}