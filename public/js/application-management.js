
// =========================================================
// CSRF TOKEN
// =========================================================

const csrfToken = document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute('content');


// =========================================================
// APPLICATION FILTERS
// =========================================================

function applyFilters() {
    const status = document.getElementById('statusFilter').value;

    const skill = document
        .getElementById('skillFilter')
        .value
        .toLowerCase();

    const event = document
        .getElementById('eventFilter')
        .value
        .toLowerCase();

    const rows = document.querySelectorAll('tbody tr[data-status]');
    const noResultsRow = document.getElementById('noResultsRow');

    let visibleCount = 0;

    rows.forEach(row => {
        const rowStatus = String(row.dataset.status);

        const rowSkills = (row.dataset.skills || '').toLowerCase();
        const rowEvent = (row.dataset.event || '').toLowerCase();

        const statusMatch = !status || rowStatus === status;
        const skillMatch = !skill || rowSkills.includes(skill);
        const eventMatch = !event || rowEvent === event;

        if (statusMatch && skillMatch && eventMatch) {
            row.classList.remove('hidden');
            visibleCount++;
        } else {
            row.classList.add('hidden');
        }
    });

    if (noResultsRow) {
        noResultsRow.classList.toggle('hidden', visibleCount !== 0);
    }

    renumberRows();
}


// =========================================================
// RENUMBER VISIBLE APPLICATIONS
// =========================================================

function renumberRows() {
    let count = 1;

    document
        .querySelectorAll('tbody tr[data-status]')
        .forEach(row => {

            if (!row.classList.contains('hidden')) {
                const cell = row.querySelector('.row-number');

                if (cell) {
                    cell.innerText = count++;
                }
            }
        });
}


// =========================================================
// DOM CONTENT LOADED
// =========================================================

document.addEventListener('DOMContentLoaded', function () {
    applyFilters();
});


// =========================================================
// OPEN APPLICATION DETAILS MODAL
// =========================================================

function openAppModal(row) {
    let app;

    try {
        app = JSON.parse(row.dataset.app);
    } catch (error) {
        console.error('Invalid application data:', error);
        return;
    }

    const setText = (id, value) => {
        const element = document.getElementById(id);

        if (element) {
            element.innerText =
                value !== null &&
                value !== undefined &&
                value !== ''
                    ? value
                    : '---';
        }
    };

    setText('first_name', app.first_name);
    setText('last_name', app.last_name);
    setText('event_name', app.event_name);
    setText('address', app.address);
    setText('contact', app.contact_number);
    setText('email', app.email);
    setText('dob', app.birth_date);
    setText('application_date', app.application_date);
    setText('skills_text', app.skills);
    setText('remarks_text', app.remarks);

    const eventHistoryButton = document.getElementById('eventHistoryButton');

    if (eventHistoryButton) {
        eventHistoryButton.classList.add('hidden');
    }

    const page1 = document.getElementById('page1');
    const page2 = document.getElementById('page2');

    if (page1) {
        page1.classList.remove('hidden');
    }

    if (page2) {
        page2.classList.add('hidden');
    }

    createModalActions(app);

    const modal = document.getElementById('appModal');
    const box = document.getElementById('modalBox');

    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    if (box) {
        box.classList.remove('scale-95');
        box.classList.add('scale-100');
    }
}


// =========================================================
// CREATE APPLICATION MODAL ACTION BUTTONS
// =========================================================

function createModalActions(app) {
    const actions = document.getElementById('modalActions');

    if (!actions) {
        return;
    }

    actions.innerHTML = '';

    if (app.status == 0) {

        actions.innerHTML = `
            <button
                type="button"
                onclick="updateStatus(${app.id}, 'approve')"
                class="bg-green-500 hover:bg-green-600 text-white px-6 py-2 rounded-full"
            >
                Approve
            </button>

            <button
                type="button"
                onclick="updateStatus(${app.id}, 'reject')"
                class="bg-red-500 hover:bg-red-600 text-white px-6 py-2 rounded-full"
            >
                Reject
            </button>
        `;

    } else if (app.status == 1) {

        actions.innerHTML = `
            <button
                type="button"
                onclick="archiveApplication(${app.id})"
                class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-full"
            >
                Deactivate
            </button>
        `;

    } else if (app.status == 2) {

        actions.innerHTML = `
            <button
                type="button"
                onclick="restoreApplication(${app.id})"
                class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-2 rounded-full"
            >
                Restore
            </button>

            <button
                type="button"
                onclick="archiveApplication(${app.id})"
                class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-full"
            >
                Deactivate
            </button>
        `;

    } else if (app.status == 3) {

        actions.innerHTML = `
            <button
                type="button"
                onclick="restoreApplication(${app.id})"
                class="bg-yellow-500 hover:bg-yellow-600 text-white px-6 py-2 rounded-full"
            >
                Restore
            </button>
        `;
    }
}


// =========================================================
// CLOSE APPLICATION MODAL
// =========================================================

function closeModal() {
    const modal = document.getElementById('appModal');
    const box = document.getElementById('modalBox');

    if (box) {
        box.classList.remove('scale-100');
        box.classList.add('scale-95');
    }

    setTimeout(() => {
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }, 150);
}


// =========================================================
// SEND API REQUEST
// =========================================================

async function sendRequest(url) {
    const response = await fetch(url, {
        method: 'PATCH',

        credentials: 'same-origin',

        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'Content-Type': 'application/json',
            'Accept': 'application/json'
        },

        body: JSON.stringify({})
    });

    const contentType = response.headers.get('content-type') || '';

    let data;

    if (contentType.includes('application/json')) {
        data = await response.json();
    } else {
        const responseText = await response.text();

        throw new Error(
            responseText ||
            `Request failed with status ${response.status}`
        );
    }

    if (!response.ok) {
        throw new Error(
            data.message || 'Request failed.'
        );
    }

    return data;
}


// =========================================================
// REUSABLE APPLICATION ACTION HANDLER
// =========================================================

async function processApplicationAction(url, successMessage) {
    const data = await sendRequest(url);

    if (!data.success) {
        throw new Error(
            data.message || 'Failed to process application.'
        );
    }

    // Close application details modal
    closeModal();

    // Close confirmation modal if it is still open
    if (typeof closeConfirmModal === 'function') {
        closeConfirmModal();
    }

    // Reload after successful action
    window.location.reload();

    return true;
}


// =========================================================
// APPROVE / REJECT APPLICATION
// =========================================================

function updateStatus(id, action) {
    const isApprove = action === 'approve';

    showConfirmModal({
        title: isApprove
            ? 'Approve Application'
            : 'Reject Application',

        message: isApprove
            ? 'Are you sure you want to approve this application?'
            : 'Are you sure you want to reject this application?',

        confirmText: isApprove
            ? 'Approve'
            : 'Reject',

        cancelText: 'Cancel',

        onConfirm: async () => {
            const url = isApprove
                ? `/applications/approve/${id}`
                : `/applications/reject/${id}`;

            await processApplicationAction(
                url,
                isApprove
                    ? 'Application approved successfully.'
                    : 'Application rejected successfully.'
            );

            return true;
        }
    });
}


// =========================================================
// DEACTIVATE APPLICATION
// =========================================================

function archiveApplication(id) {
    showConfirmModal({
        title: 'Deactivate Application',

        message: 'Are you sure you want to deactivate this application?',

        confirmText: 'Deactivate',

        cancelText: 'Cancel',

        onConfirm: async () => {
            await processApplicationAction(
                `/applications/archive/${id}`,
                'Application deactivated successfully.'
            );

            return true;
        }
    });
}


// =========================================================
// RESTORE APPLICATION
// =========================================================

function restoreApplication(id) {
    showConfirmModal({
        title: 'Restore Application',

        message: 'Are you sure you want to restore this application back to Pending?',

        confirmText: 'Restore',

        cancelText: 'Cancel',

        onConfirm: async () => {
            await processApplicationAction(
                `/applications/restore/${id}`,
                'Application restored successfully.'
            );

            return true;
        }
    });
}


// =========================================================
// LOGOUT MODAL
// =========================================================

function openLogoutModal() {
    const modal = document.getElementById('logoutModal');

    if (!modal) {
        return;
    }

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}


function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');

    if (!modal) {
        return;
    }

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
