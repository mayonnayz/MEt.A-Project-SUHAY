
<div
    id="confirmModal"
    class="hidden fixed inset-0 bg-black/50 items-center justify-center z-[10000] p-4"
>
    <div class="bg-white w-[400px] max-w-[90%] rounded-xl p-6 shadow-lg">
        <h2 id="confirmTitle" class="text-lg font-bold mb-2 text-[#0e243a]">
            Confirm Action
        </h2>

        <p id="confirmMessage" class="text-sm text-gray-600 mb-6">
            Are you sure you want to continue?
        </p>

        <div class="flex justify-end gap-3">
            <button
                id="confirmCancelBtn"
                type="button"
                class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-lg text-sm"
                onclick="closeConfirmModal()"
            >
                Cancel
            </button>

            
            <button
                id="confirmYesBtn"
                type="button"
                class="inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#f2c94c] hover:bg-[#e5bb3e] rounded-lg font-semibold text-sm disabled:opacity-70 disabled:cursor-not-allowed transition"
            >
                <svg
                    id="confirmSpinner"
                    class="hidden animate-spin h-4 w-4"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                    ></circle>

                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                    ></path>
                </svg>

                <span id="confirmButtonText">Confirm</span>
            </button>

        </div>
    </div>
</div>
<?php /**PATH D:\Acads\MEt.A-Project-SUHAY\resources\views/components/confirm-modal.blade.php ENDPATH**/ ?>