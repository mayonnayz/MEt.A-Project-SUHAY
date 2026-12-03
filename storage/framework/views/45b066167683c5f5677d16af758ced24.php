
<script>
(() => {
    let confirmCallback = null;
    let confirmBusy = false;

    // Show confirmation modal
    function showConfirmModal({
        title = 'Confirm Action',
        message = 'Are you sure you want to continue?',
        confirmText = 'Confirm',
        cancelText = 'Cancel',
        showCancel = true,
        onConfirm = null
    } = {}) {

        const modal = document.getElementById('confirmModal');
        const titleElement = document.getElementById('confirmTitle');
        const messageElement = document.getElementById('confirmMessage');
        const yesButton = document.getElementById('confirmYesBtn');
        const cancelButton = document.getElementById('confirmCancelBtn');

        if (!modal || !titleElement || !messageElement ||
            !yesButton || !cancelButton) {
            console.error('Confirmation modal elements are missing.');
            return;
        }

        if (confirmBusy) return;

        confirmCallback = onConfirm;

        titleElement.textContent = title;
        messageElement.textContent = message;
        cancelButton.textContent = cancelText;

        cancelButton.classList.toggle('hidden', !showCancel);

        resetConfirmButton(confirmText);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    // Reset confirm button
    function resetConfirmButton(text = 'Confirm') {
        const yesButton = document.getElementById('confirmYesBtn');
        const spinner = document.getElementById('confirmSpinner');
        const buttonText = document.getElementById('confirmButtonText');

        if (!yesButton) return;

        yesButton.disabled = false;
        yesButton.classList.remove('opacity-70', 'cursor-not-allowed');

        spinner?.classList.add('hidden');

        if (buttonText) {
            buttonText.textContent = text;
        } else {
            yesButton.textContent = text;
        }
    }

    // Show loading state
    function setConfirmLoading() {
        const yesButton = document.getElementById('confirmYesBtn');
        const spinner = document.getElementById('confirmSpinner');
        const buttonText = document.getElementById('confirmButtonText');

        if (!yesButton) return;

        yesButton.disabled = true;
        yesButton.classList.add('opacity-70', 'cursor-not-allowed');

        spinner?.classList.remove('hidden');

        if (buttonText) {
            buttonText.textContent = 'Processing...';
        } else {
            yesButton.textContent = 'Processing...';
        }
    }

    // Close modal
    function closeConfirmModal() {
        if (confirmBusy) return;

        const modal = document.getElementById('confirmModal');

        modal?.classList.add('hidden');
        modal?.classList.remove('flex');

        confirmCallback = null;

        resetConfirmButton();
    }

    // Handle confirmation button
    document.addEventListener('DOMContentLoaded', function () {

        const yesButton = document.getElementById('confirmYesBtn');

        if (!yesButton) {
            console.error('confirmYesBtn not found.');
            return;
        }

        yesButton.addEventListener('click', async function () {

            if (!confirmCallback || confirmBusy) return;

            const callback = confirmCallback;

            confirmBusy = true;
            setConfirmLoading();

            try {
                const result = await callback();

                    if (result === true || result?.success === true) {

                        confirmBusy = false;
                        closeConfirmModal();

                    } else {

                        confirmBusy = false;

                        if (result?.title) {
                            document.getElementById('confirmTitle').textContent =
                                result.title;
                        }

                        if (result?.message) {
                            document.getElementById('confirmMessage').textContent =
                                result.message;
                        }

                        resetConfirmButton('Try Again');
                    }

            } catch (error) {

                console.error('Confirmation action failed:', error);

                confirmBusy = false;
                resetConfirmButton('Try Again');

                const titleElement = document.getElementById('confirmTitle');
                const messageElement = document.getElementById('confirmMessage');

                if (titleElement) {
                    titleElement.textContent = 'Something Went Wrong';
                }

                if (messageElement) {
                    messageElement.textContent =
                        'The action could not be completed. Please try again.';
                }
            }
        });
    });

    // Make functions globally accessible
    window.showConfirmModal = showConfirmModal;
    window.closeConfirmModal = closeConfirmModal;

})();


// Handle NGO Update Post actions
window.confirmUpdatePostAction = function (button) {

    const form = button.closest('form');

    if (!form) {
        console.error('Form not found.');
        return;
    }

    window.showConfirmModal({
        title: form.dataset.confirmTitle || 'Confirm Action',
        message: form.dataset.confirmMessage || 'Are you sure?',
        confirmText: form.dataset.confirmText || 'Confirm',

        onConfirm: async () => {

            // Give the browser time to display the spinner
            await new Promise(resolve => {
                requestAnimationFrame(() => {
                    setTimeout(resolve, 200);
                });
            });

            // Submit Laravel form
            form.submit();

            // Tell the modal handler that submission was triggered.
            // It will remain visible until the page navigates.
            return true;
        }
    });
};

</script>
<?php /**PATH D:\Acads\MEt.A-Project-SUHAY\resources\views/components/confirm-modal-script.blade.php ENDPATH**/ ?>