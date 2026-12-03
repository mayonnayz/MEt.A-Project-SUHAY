<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Volunteer Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>

<body class="bg-gray-200">
<div class="flex">

    @include('components.nav')

    <div class="flex-1 p-8">
       @include('components.header', ['title' => 'Events'])


        <div class="bg-white rounded-3xl border-[10px] border-[#0e243a] p-8">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">

            <div class="bg-white border border-gray-300 rounded-xl px-6 py-5 flex justify-between items-center">
                <p class="text-gray-600 text-sm">
                    Total<br>Applications
                </p>
                <h2 class="text-3xl font-bold text-[#0e243a]">
                    {{ $totalApplications }}
                </h2>
            </div>

            <div class="bg-white border border-gray-300 rounded-xl px-6 py-5 flex justify-between items-center">
                <p class="text-gray-600 text-sm">
                    Approved<br>Applications
                </p>
                <h2 class="text-3xl font-bold text-green-500">
                    {{ $approved }}
                </h2>
            </div>

            <div class="bg-white border border-gray-300 rounded-xl px-6 py-5 flex justify-between items-center">
                <p class="text-gray-600 text-sm">
                    Pending<br>Applications
                </p>
                <h2 class="text-3xl font-bold text-yellow-500">
                    {{ $pending }}
                </h2>
            </div>

        </div>
            <div class="border-t border-gray-400 w-2/3 mx-auto mb-6"></div>

            <div class="bg-white border border-gray-300 rounded-2xl p-8 max-w-2xl mx-auto">

                @if(session('error'))
                    <div class="mb-4 px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-sm">
                        {{ session('error') }}
                    </div>
                @endif

                @if(session('success'))
                    <div class="mb-4 px-4 py-3 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm">
                        {{ session('success') }}
                    </div>
                @endif

                <div class="flex flex-col items-center mb-6">
                    <div class="w-16 h-16 rounded-full border-4 border-[#0e243a] mb-2 overflow-hidden bg-gray-100 flex items-center justify-center">
                        @if(data_get($user, 'profile_picture'))
                            <img 
                                src="{{ data_get($user, 'profile_picture') }}" 
                                alt="Profile Picture"
                                class="w-full h-full object-cover"
                            >
                        @else
                            <span class="text-xl">👤</span>
                        @endif
                    </div>

                    <!-- <form method="POST" action="/volunteer/update-profile-picture" enctype="multipart/form-data">
                    @csrf

                    <div class="flex flex-col items-center mb-6"> -->

                        <!-- {{-- CLICKABLE AVATAR --}}
                        <label for="profile_picture" class="cursor-pointer">
                            <div class="w-16 h-16 rounded-full border-4 border-[#0e243a] mb-2 overflow-hidden bg-gray-100 flex items-center justify-center hover:opacity-80 transition">

                                @if(data_get($user, 'profile_picture'))
                                    <img 
                                        src="{{ data_get($user, 'profile_picture') }}" 
                                        class="w-full h-full object-cover"
                                        alt="Profile Picture"
                                    >
                                @else
                                    <span class="text-xl">👤</span>
                                @endif

                            </div>
                        </label> -->

                        <!-- {{-- HIDDEN FILE INPUT --}}
                        <input 
                            type="file" 
                            id="profile_picture" 
                            name="profile_picture"
                            class="hidden"
                            accept="image/*"
                            onchange="this.form.submit()"
                        >

                        <h2 class="font-bold text-[#0e243a]">ACCOUNT DETAILS</h2>
                    </div> -->
                </form>
                    <h2 class="font-bold text-[#0e243a]">ACCOUNT DETAILS</h2>
                </div>

                <form method="POST"
                    action="/volunteer/update-account"
                    id="updateAccountForm"
                    onsubmit="return confirmUpdateAccount(event)">

                    @csrf

                    <div class="grid grid-cols-2 text-sm">

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            First Name
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            {{ data_get($user, 'first_name') }}
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Last Name
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            {{ data_get($user, 'last_name') }}
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Email
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            <input type="email"
                                name="email"
                                value="{{ data_get($user, 'email') }}"
                                required
                                class="w-full bg-transparent outline-none">
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Password
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            <input type="password"
                                name="password"
                                placeholder="Leave blank to keep current password"
                                class="w-full bg-transparent outline-none">
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Contact Number
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            <input type="text"
                                name="contact_number"
                                value="{{ data_get($user, 'contact_number') }}"
                                maxlength="11"
                                pattern="[0-9]{11}"
                                class="w-full bg-transparent outline-none">
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Address
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            <input type="text"
                                name="address"
                                value="{{ data_get($user, 'address') }}"
                                class="w-full bg-transparent outline-none">
                        </div>

                        <div class="bg-[#0e243a] text-white px-3 py-2 border">
                            Birth Date
                        </div>
                        <div class="px-3 py-2 border bg-gray-50">
                            {{ data_get($user, 'birth_date') }}
                        </div>

                    </div>

                    <div class="flex justify-center gap-4 mt-6">

                        <button type="submit"
                                class="bg-green-400 text-white px-4 py-2 rounded-full hover:bg-green-500 transition">
                            Save Changes
                        </button>

                    </div>

                </form>
            </div>
        </div>
    </div>
<!-- PROFILE TOAST -->
<div id="profileToast"
     class="fixed top-5 right-5 z-[200000] hidden
            items-center gap-3 px-5 py-4 rounded-xl shadow-xl
            min-w-[300px] max-w-md transition-all duration-300">

    <div id="profileToastIcon"
         class="w-9 h-9 rounded-full flex items-center justify-center
                text-white font-bold">
        ✓
    </div>

    <div class="flex-1">
        <p id="profileToastTitle" class="font-semibold text-sm"></p>
        <p id="profileToastMessage" class="text-xs mt-1"></p>
    </div>

    <button type="button"
            onclick="hideProfileToast()"
            class="text-lg opacity-70 hover:opacity-100">
        &times;
    </button>
</div>
</div>

<script>
    function openLogoutModal() {
        document.getElementById('logoutModal').classList.remove('hidden');
        document.getElementById('logoutModal').classList.add('flex');
    }

    function closeLogoutModal() {
        document.getElementById('logoutModal').classList.add('hidden');
    }

    // Confirm Volunteer Account Update
window.confirmUpdateAccount = function(event) {

    event.preventDefault();

    const form = document.getElementById('updateAccountForm');

    if (!form) {
        console.error('Account form not found.');
        return false;
    }

    // Validate inputs before showing confirmation.
    if (!form.reportValidity()) {
        return false;
    }

    window.showConfirmModal({
        title: 'Save Account Changes',
        message: 'Are you sure you want to save your updated account details?',
        confirmText: 'Yes, Save Changes',
        cancelText: 'Cancel',

        onConfirm: async () => {

            await new Promise(resolve => {
                requestAnimationFrame(() => {
                    setTimeout(resolve, 200);
                });
            });

            // Submit the account update form.
            form.submit();

            return true;
        }
    });

    return false;
};
</script>

    @include('components.confirm-modal')
    @include('components.confirm-modal-script')
    @include('components.logout-modal')
</body>
</html>