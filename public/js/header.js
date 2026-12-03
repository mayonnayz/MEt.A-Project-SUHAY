
/* =========================================================
   CHANGE PASSWORD MODAL
========================================================= */

(function () {

    function initializeChangePasswordModal() {

        const modal = document.getElementById('changePasswordModal');
        const profileModal = document.getElementById('profileModal');

        const openButton = document.getElementById('openChangePasswordModal');
        const closeButton = document.getElementById('closeChangePasswordModal');
        const cancelButton = document.getElementById('cancelChangePasswordModal');

        if (!modal || !openButton || !closeButton || !cancelButton) {
            return;
        }

        if (modal.dataset.initialized === 'true') return;
        modal.dataset.initialized = 'true';

        function openModal(event) {

            event.preventDefault();

            // Close the profile modal first.
            if (profileModal) {
                profileModal.classList.add('hidden');
                profileModal.classList.remove('flex');
            }

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            document.body.classList.add('overflow-hidden');
        }

        function closeModal() {

            modal.classList.add('hidden');
            modal.classList.remove('flex');

            document.body.classList.remove('overflow-hidden');
        }

        openButton.addEventListener('click', openModal);

        closeButton.addEventListener('click', closeModal);
        cancelButton.addEventListener('click', closeModal);

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        document.addEventListener('keydown', function (event) {

            if (
                event.key === 'Escape' &&
                !modal.classList.contains('hidden')
            ) {
                closeModal();
            }

        });

    }

    if (document.readyState === 'loading') {
        document.addEventListener(
            'DOMContentLoaded',
            initializeChangePasswordModal,
            { once: true }
        );
    } else {
        initializeChangePasswordModal();
    }

})();

/* =========================================================
   PROFILE MODAL
========================================================= */

(function () {

    function initializeProfileModal() {

        const modal = document.getElementById('profileModal');
        const openButton = document.getElementById('openProfileModal');
        const closeButton = document.getElementById('closeProfileModal');
        const cancelButton = document.getElementById('cancelProfileModal');

        const pictureInput = document.getElementById('profilePictureInput');
        const preview = document.getElementById('profilePreview');

        const firstName = document.getElementById('profileFirstName');
        const lastName = document.getElementById('profileLastName');
        const email = document.getElementById('profileEmail');
        const contactNumber = document.getElementById('profileContactNumber');
        const birthDate = document.getElementById('profileBirthDate');
        const address = document.getElementById('profileAddress');

        const headerPicture = openButton?.querySelector('img');
        const headerName = openButton?.querySelector('p');

        if (!modal || !openButton || !closeButton || !cancelButton) {
            return;
        }

        if (modal.dataset.initialized === 'true') return;
        modal.dataset.initialized = 'true';

        const profileUrl = modal.dataset.profileUrl;
        const defaultPicture = preview?.src || '';

        // =====================================================
        // LOAD PROFILE FROM SUPABASE
        // =====================================================

        async function loadProfile() {

            try {

                const response = await fetch(profileUrl, {
                    method: 'GET',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                const data = await response.json();

                if (!response.ok || !data.success) {
                    throw new Error(
                        data.message || 'Unable to retrieve profile.'
                    );
                }

                const account = data.account;

                firstName.value = account.first_name || '';
                lastName.value = account.last_name || '';
                email.value = account.email || '';
                contactNumber.value = account.contact_number || '';
                birthDate.value = account.birth_date || '';
                address.value = account.address || '';

                const picture = account.profile_picture || defaultPicture;

                if (preview) {
                    preview.src = picture;
                }

                if (headerPicture) {
                    headerPicture.src = picture;
                }

                if (headerName) {
                    headerName.textContent =
                        `${account.first_name || ''} ${account.last_name || ''}`.trim()
                        || 'Guest';
                }

            } catch (error) {

                console.error('Profile loading error:', error);

                window.alert(
                    error.message || 'Unable to load your profile.'
                );

            }
        }

        // =====================================================
        // OPEN MODAL
        // =====================================================

        openButton.addEventListener('click', async function () {

            modal.classList.remove('hidden');
            modal.classList.add('flex');

            document.body.classList.add('overflow-hidden');

            await loadProfile();

        });

        // =====================================================
        // CLOSE MODAL
        // =====================================================

        function closeProfileModal() {

            modal.classList.add('hidden');
            modal.classList.remove('flex');

            document.body.classList.remove('overflow-hidden');

            if (pictureInput) {
                pictureInput.value = '';
            }

            if (preview) {
                preview.src = defaultPicture;
            }
        }

        closeButton.addEventListener('click', closeProfileModal);
        cancelButton.addEventListener('click', closeProfileModal);

        modal.addEventListener('click', function (event) {

            if (event.target === modal) {
                closeProfileModal();
            }

        });

        document.addEventListener('keydown', function (event) {

            if (
                event.key === 'Escape' &&
                !modal.classList.contains('hidden')
            ) {
                closeProfileModal();
            }

        });

        // =====================================================
        // PROFILE PICTURE PREVIEW
        // =====================================================

        if (pictureInput && preview) {

            pictureInput.addEventListener('change', function () {

                const file = this.files[0];

                if (!file) return;

                const allowedTypes = [
                    'image/jpeg',
                    'image/png',
                    'image/webp'
                ];

                if (!allowedTypes.includes(file.type)) {

                    window.alert('Please upload a JPG, PNG, or WEBP image.');

                    this.value = '';
                    return;
                }

                if (file.size > 2 * 1024 * 1024) {

                    window.alert('Profile picture must not exceed 2MB.');

                    this.value = '';
                    return;
                }

                const reader = new FileReader();

                reader.onload = function (event) {
                    preview.src = event.target.result;
                };

                reader.readAsDataURL(file);

            });

        }

    }

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initializeProfileModal,
            { once: true }
        );

    } else {

        initializeProfileModal();

    }

})();
