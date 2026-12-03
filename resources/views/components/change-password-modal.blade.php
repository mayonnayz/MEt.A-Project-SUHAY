
<div
    id="changePasswordModal"
    class="hidden fixed inset-0 bg-black/50 z-[100001]
           items-center justify-center p-4"
>
    <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl overflow-hidden">

        <div class="flex justify-between items-center px-6 py-5 border-b">
            <div>
                <h2 class="text-xl font-bold text-[#0e243a]">
                    Change Password
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Keep your account secure.
                </p>
            </div>

            <button
                type="button"
                id="closeChangePasswordModal"
                class="text-gray-400 hover:text-gray-700 text-2xl"
            >
                &times;
            </button>
        </div>

        <form
            action="{{ route('profile.change-password') }}"
            method="POST"
        >
            @csrf
            @method('PUT')

            <div class="p-6 space-y-4">

                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">
                        Current Password
                    </label>

                    <input
                        type="password"
                        name="current_password"
                        autocomplete="current-password"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2.5"
                    >

                    @error('current_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">
                        New Password
                    </label>

                    <input
                        type="password"
                        name="new_password"
                        autocomplete="new-password"
                        minlength="12"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2.5"
                    >

                    @error('new_password')
                        <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
                    @enderror

                    <p class="text-xs text-gray-400 mt-2">
                        At least 12 characters, including uppercase,
                        lowercase, numbers, and symbols.
                    </p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">
                        Confirm New Password
                    </label>

                    <input
                        type="password"
                        name="new_password_confirmation"
                        autocomplete="new-password"
                        minlength="12"
                        required
                        class="w-full border border-gray-300 rounded-lg px-4 py-2.5"
                    >
                </div>

            </div>

            <div class="flex justify-end gap-3 px-6 py-4 bg-gray-50 border-t">

                <button
                    type="button"
                    id="cancelChangePasswordModal"
                    class="px-5 py-2.5 rounded-lg border border-gray-300
                           text-gray-600 hover:bg-gray-100"
                >
                    Cancel
                </button>

                <button
                    type="submit"
                    class="px-5 py-2.5 rounded-lg bg-[#0e243a]
                           text-white hover:bg-[#193b5a]"
                >
                    Update Password
                </button>

            </div>
        </form>

    </div>
</div>
