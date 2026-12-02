<div id="donationModal"
     class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">

    <div class="bg-white w-[420px] max-w-full max-h-[90vh] overflow-y-auto rounded-2xl shadow-xl p-6 relative">

        <div class="flex justify-center">
            <img src="/images/suhayLogo.png" class="h-20" alt="Logo">
        </div>

        <h2 class="text-center font-bold text-lg mt-2">
            Donation Details
        </h2>

        <p id="modalDate" class="text-center text-sm text-gray-600">
            Date:
        </p>

        <p id="modalName" class="text-center text-sm font-medium">
            Donor:
        </p>

        <hr class="my-4">

        <div class="space-y-4 text-sm">

            <div class="flex justify-between items-center gap-4">
                <span class="font-medium">Donation Type</span>
                <span id="modalType"
                      class="px-4 py-1 rounded-full border text-gray-700"></span>
            </div>

            <div>
                <label class="font-medium block mb-1">Description</label>
                <div id="modalDescription"
                     class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-700"></div>
            </div>

            <div class="flex justify-between items-center">
                <span class="font-medium">Amount</span>
                <span id="modalAmount" class="text-gray-700 font-semibold"></span>
            </div>

            <div class="flex justify-between items-center">
                <span class="font-medium">Unit</span>
                <span id="modalUnit" class="text-gray-700"></span>
            </div>

            <div>
                <label class="font-medium block mb-1">Source</label>
                <div id="modalSource"
                     class="w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-700"></div>
            </div>

            <div id="modalProofSection" class="hidden">
                <label class="font-medium block mb-1">Proof of Payment</label>

                <a id="modalProofLink"
                   href="#"
                   target="_blank"
                   rel="noopener"
                   class="hidden block border rounded-lg overflow-hidden bg-gray-100 hover:opacity-90 transition">
                    <img id="modalProofImage"
                         alt="Proof of payment"
                         class="w-full max-h-64 object-contain">
                </a>

                <a id="modalProofFile"
                   href="#"
                   target="_blank"
                   rel="noopener"
                   class="hidden w-full text-center border rounded-lg px-3 py-2 bg-gray-100 text-[#0e243a] font-semibold hover:bg-gray-200 transition">
                    View Attached File
                </a>

                <p id="modalProofEmpty"
                   class="hidden w-full border rounded-lg px-3 py-2 bg-gray-100 text-gray-500 italic">
                    No proof of payment uploaded.
                </p>

                <p class="text-xs text-gray-400 mt-1">
                    Click the image to view it in full size.
                </p>
            </div>

            <div class="flex justify-between items-center">
                <span class="font-medium">Status</span>
                <span id="modalStatus"
                      class="px-4 py-1 rounded-full border text-gray-700"></span>
            </div>

        </div>

        <p id="donationActionMessage"
           class="hidden mt-3 text-center text-sm"
           role="status"></p>

        <div class="flex justify-center gap-3 mt-6">

            <button
                id="confirmDonationButton"
                type="button"
                onclick="confirmDonation()"
                class="px-7 py-3 rounded-xl font-bold
                    bg-green-500 text-white
                    hover:bg-green-600 transition">
                Confirm
            </button>

            <button
                type="button"
                onclick="closeModal()"
                class="px-7 py-3 rounded-xl font-bold
                    bg-[#f2c94c] text-[#0e243a]
                    hover:bg-[#e6bd43] transition">
                Close
            </button>

        </div>

    </div>
</div>