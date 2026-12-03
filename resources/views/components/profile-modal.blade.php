
<div
    id="profileModal"
    data-profile-url="{{ route('profile.show') }}"
    class="hidden fixed inset-0 bg-black/50 z-[9999]
           items-center justify-center p-4"
>
    <div
        class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl
               max-h-[90vh] flex flex-col overflow-hidden"
    >

        <!-- HEADER -->
        <div class="flex justify-between items-center px-6 py-5 border-b border-gray-100 shrink-0">
            <div>
                <h2 class="text-xl font-bold text-[#0e243a]">
                    My Profile
                </h2>
                <p class="text-sm text-gray-500 mt-1">
                    Manage your personal information and account security.
                </p>
            </div>

            <button
                type="button"
                id="closeProfileModal"
                class="w-9 h-9 flex items-center justify-center rounded-full
                       text-gray-400 hover:text-gray-700 hover:bg-gray-100
                       text-2xl transition"
                aria-label="Close profile modal"
            >
                &times;
            </button>
        </div>

        <!-- SCROLLABLE CONTENT -->
        <div class="overflow-y-auto flex-1">

            <!-- PROFILE FORM -->
            <form
                id="profileForm"
                action="{{ route('profile.update') }}"
                method="POST"
                enctype="multipart/form-data"
                onsubmit="return confirmProfileUpdate(event)"
            >
                @csrf
                @method('PUT')

                <div class="p-6">

                    <!-- PROFILE PICTURE -->
                    <div class="flex flex-col items-center mb-8">

                        <div class="relative">
                            <img
                                id="profilePreview"
                                src="{{ session('profile_picture') ?: asset('images/LoginIcons/user.png') }}"
                                class="w-28 h-28 rounded-full object-cover
                                       border-4 border-gray-100 shadow-sm"
                                alt="Profile Picture"
                                onerror="this.onerror=null; this.src='{{ asset('images/LoginIcons/user.png') }}';"
                            >

                            <label
                                for="profilePictureInput"
                                class="absolute bottom-0 right-0 bg-[#0e243a]
                                       text-white w-9 h-9 flex items-center
                                       justify-center rounded-full cursor-pointer
                                       hover:bg-[#193b5a] transition shadow-md"
                                title="Change profile picture"
                            >
                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="w-4 h-4"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M15.232 5.232l3.536 3.536M4 20h4l10.5-10.5a2.121 2.121 0 00-3-3L5 17v3z"
                                    />
                                </svg>
                            </label>
                        </div>

                        <input
                            type="file"
                            id="profilePictureInput"
                            name="profile_picture"
                            accept="image/png,image/jpeg,image/webp"
                            class="hidden"
                        >

                        <p class="text-xs text-gray-400 mt-3">
                            JPG, PNG, or WEBP · Maximum 2MB
                        </p>
                    </div>

                    <!-- PERSONAL INFORMATION -->
                    <div class="mb-2">

                        <div class="mb-5">
                            <h3 class="font-semibold text-[#0e243a]">
                                Personal Information
                            </h3>
                            <p class="text-sm text-gray-500 mt-1">
                                Keep your personal details up to date.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-5 gap-y-5">

                            <!-- FIRST NAME -->
                            <div>
                                <label
                                    for="profileFirstName"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    First Name
                                </label>

                                <input
                                    type="text"
                                    id="profileFirstName"
                                    name="first_name"
                                    value="{{ old('first_name', session('first_name', '')) }}"
                                    required
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                            <!-- LAST NAME -->
                            <div>
                                <label
                                    for="profileLastName"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Last Name
                                </label>

                                <input
                                    type="text"
                                    id="profileLastName"
                                    name="last_name"
                                    value="{{ old('last_name', session('last_name', '')) }}"
                                    required
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                            <!-- EMAIL -->
                            <div>
                                <label
                                    for="profileEmail"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Email Address
                                </label>

                                <input
                                    type="email"
                                    id="profileEmail"
                                    name="email"
                                    value="{{ old('email', session('user_email', '')) }}"
                                    required
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                            <!-- CONTACT NUMBER -->
                            <div>
                                <label
                                    for="profileContactNumber"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Contact Number
                                </label>

                                <input
                                    type="text"
                                    id="profileContactNumber"
                                    name="contact_number"
                                    value="{{ old('contact_number', session('contact_number', '')) }}"
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                            <!-- BIRTH DATE -->
                            <div>
                                <label
                                    for="profileBirthDate"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Birth Date
                                </label>

                                <input
                                    type="date"
                                    id="profileBirthDate"
                                    name="birth_date"
                                    max="{{ now()->subYears(18)->format('Y-m-d') }}"
                                    value="{{ old('birth_date', session('birth_date', '')) }}"
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                            <!-- ADDRESS -->
                            <div>
                                <label
                                    for="profileAddress"
                                    class="block text-sm font-medium text-gray-700 mb-2"
                                >
                                    Address
                                </label>

                                <input
                                    type="text"
                                    id="profileAddress"
                                    name="address"
                                    value="{{ old('address', session('address', '')) }}"
                                    placeholder="Enter your complete address"
                                    class="w-full border border-gray-300 rounded-lg
                                           px-4 py-3 text-sm text-gray-700
                                           outline-none transition
                                           focus:border-[#0e243a] focus:ring-2
                                           focus:ring-[#0e243a]/10"
                                >
                            </div>

                        </div>
                    </div>
                </div>

                <!-- PROFILE FORM FOOTER -->
                <div class="flex justify-end gap-3 px-6 py-4
                            bg-gray-50 border-t border-gray-100">

                    <button
                        type="button"
                        id="cancelProfileModal"
                        class="px-5 py-2.5 rounded-lg border border-gray-300
                               text-sm font-medium text-gray-600
                               hover:bg-gray-100 transition"
                    >
                        Cancel
                    </button>

                    <button
                        type="submit"
                        id="saveProfileButton"
                        class="px-5 py-2.5 rounded-lg bg-[#0e243a]
                               text-sm font-medium text-white
                               hover:bg-[#193b5a] transition shadow-sm"
                    >
                        Save Changes
                    </button>

                </div>
            </form>

            <!-- ACCOUNT SECURITY -->
            <div class="px-6 py-6">

                <div class="rounded-xl border border-gray-200 bg-gray-50 p-5">

                    <div class="flex flex-col sm:flex-row
                                sm:items-center sm:justify-between gap-4">

                        <div class="flex items-start gap-3">

                            <div class="w-10 h-10 shrink-0 rounded-lg
                                        bg-[#0e243a]/10 flex items-center
                                        justify-center text-[#0e243a]">

                                <svg
                                    xmlns="http://www.w3.org/2000/svg"
                                    class="w-5 h-5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="1.8"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-7a2 2 0 00-2-2H6a2 2 0 00-2 2v7a2 2 0 002 2zm10-11V7a4 4 0 00-8 0v4h8z"
                                    />
                                </svg>

                            </div>

                            <div>
                                <h3 class="font-semibold text-[#0e243a]">
                                    Account Security
                                </h3>

                                <p class="text-sm text-gray-500 mt-1">
                                    Update your password to keep your account secure.
                                </p>
                            </div>

                        </div>

                        <button
                            type="button"
                            id="openChangePasswordModal"
                            class="shrink-0 px-4 py-2.5 rounded-lg
                                   border border-[#0e243a] text-[#0e243a]
                                   text-sm font-medium hover:bg-white
                                   transition"
                        >
                            Change Password
                        </button>

                    </div>

                </div>

            </div>

        </div>
    </div>
    
</div>
