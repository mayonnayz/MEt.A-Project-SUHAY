
// =========================================================
// TOAST NOTIFICATION
// =========================================================

function showToast(message, type = 'success') {

    const existingToast = document.getElementById('toastNotification');

    if (existingToast) {
        existingToast.remove();
    }

    const toast = document.createElement('div');
    toast.id = 'toastNotification';

    const isSuccess = type === 'success';

    toast.className = `
        fixed top-5 right-5 z-[9999]
        flex items-center gap-3
        px-5 py-4 rounded-xl shadow-lg
        text-white min-w-[300px] max-w-[90%]
        transition-all duration-300
        ${isSuccess ? 'bg-green-600' : 'bg-red-600'}
    `;

    const iconElement = document.createElement('span');
    iconElement.className = 'text-xl font-bold';
    iconElement.textContent = isSuccess ? '✓' : '!';

    const messageElement = document.createElement('span');
    messageElement.className = 'text-sm font-medium flex-1';
    messageElement.textContent = message;

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'text-white/80 hover:text-white text-xl';
    closeButton.setAttribute('aria-label', 'Close notification');
    closeButton.textContent = '×';

    toast.append(iconElement, messageElement, closeButton);

    document.body.appendChild(toast);

    let removeTimeout;
    let animationTimeout;

    function removeToast() {

        clearTimeout(removeTimeout);
        clearTimeout(animationTimeout);

        toast.classList.add('translate-x-full', 'opacity-0');

        animationTimeout = setTimeout(() => {
            toast.remove();
        }, 300);
    }

    closeButton.addEventListener('click', removeToast);

    removeTimeout = setTimeout(removeToast, 3000);
}


// =========================================================
// EVENT FILTERS
// =========================================================

function filterEventStatus() {
    filterEvents();
}

function clearFilters() {

    document.getElementById("searchInput").value = "";

    const fp = document.getElementById("dateFilter")._flatpickr;

    if (fp) {
        fp.clear();
    }

    document.getElementById("eventStatusFilter").value = "future";

    filterEvents();

    showToast("Filters successfully cleared!", "success");
}


// =========================================================
// DATE PICKER
// =========================================================

flatpickr("#dateFilter", {

    dateFormat: "Y-m-d",

    onDayCreate: function(dObj, dStr, fp, dayElem) {

        const d = dayElem.dateObj;

        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');

        const date = `${year}-${month}-${day}`;

        if (eventDates.includes(date)) {

            dayElem.style.backgroundColor = "#f2c94c";
            dayElem.style.borderRadius = "50%";
            dayElem.style.fontWeight = "bold";
        }
    },

    onChange: function(selectedDates, dateStr) {
        filterEvents();
    }
});

const searchInput = document.getElementById("searchInput");
const dateInput = document.getElementById("dateFilter");

searchInput.addEventListener("input", filterEvents);
dateInput.addEventListener("change", filterEvents);


// =========================================================
// FILTER EVENTS
// =========================================================

function filterEvents() {

    const search = searchInput.value.toLowerCase().trim();

    const date = dateInput.value;

    const statusFilter =
        document.getElementById("eventStatusFilter").value;

    document.querySelectorAll(".event-card").forEach(card => {

        const name = card.dataset.name || "";

        const eventDate = card.dataset.date || "";

        const eventStatus = card.dataset.eventStatus || "";

        const matchSearch = name.includes(search);

        const matchDate = !date || eventDate === date;

        const matchStatus =
            statusFilter === "all" ||
            eventStatus === statusFilter;

        if (matchSearch && matchDate && matchStatus) {

            card.style.display = "flex";

        } else {

            card.style.display = "none";
        }
    });
}


// =========================================================
// GLOBAL VARIABLES
// =========================================================

let currentEventId = null;
let currentEventStatus = "future";
let selectedActivityId = null;
let cachedVolunteers = {};


// =========================================================
// LOGOUT MODAL
// =========================================================

function openLogoutModal() {

    const modal = document.getElementById('logoutModal');

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeLogoutModal() {

    const modal = document.getElementById('logoutModal');

    modal.classList.add('hidden');
    modal.classList.remove('flex');
}


// =========================================================
// OPEN ACTIVITIES MODAL
// =========================================================

function openActivities(eventId, eventName, eventStatus) {

    currentEventId = eventId;
    currentEventStatus = eventStatus;

    document.getElementById('modalTitle').innerText = eventName;

    document.getElementById('activityList').innerHTML = 'Loading...';

    const modal = document.getElementById('activityModal');

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    loadActivities();
}


// =========================================================
// LOAD ACTIVITIES
// =========================================================

function loadActivities() {

    if (!currentEventId) {
        return;
    }

    fetch(`/events/${currentEventId}/activities`)

        .then(res => {

            if (!res.ok) {
                throw new Error("Failed to load activities.");
            }

            return res.json();
        })

        .then(data => {

            renderActivities(data);

        })

        .catch(err => {

            console.error(err);

            document.getElementById('activityList').innerHTML =
                '<p class="text-red-500">Failed to load activities.</p>';

            showToast("Failed to load activities.", "error");
        });
}


// =========================================================
// RENDER ACTIVITIES
// =========================================================

function renderActivities(data) {

    let html = '';

    if (!data || data.length === 0) {

        html = '<p class="text-gray-600">No activities found.</p>';

    } else {

        data.forEach(act => {

            let volunteersHTML = '';

            html += `

                <div
                    class="border p-3 rounded-lg flex justify-between items-start"
                >

                    <div class="flex-1">

                        <p class="font-semibold">
                            ${escapeHTML(act.name)}
                        </p>

                        <p class="text-sm text-gray-500">
                            ${escapeHTML(act.remarks ?? '')}
                        </p>

                        ${volunteersHTML}

                    </div>

                    ${
                        currentEventStatus !== "done"
                            ? `
                                <button
                                    type="button"
                                    onclick="assignVolunteer(${act.id})"
                                    class="bg-green-500 text-white px-3 py-1 rounded hover:bg-green-600 ml-3"
                                >
                                    Assign
                                </button>
                            `
                            : ''
                    }

                </div>

            `;
        });
    }

    document.getElementById('activityList').innerHTML = html;
}


// =========================================================
// REFRESH ACTIVITIES
// =========================================================

async function refreshActivities(showError = true) {

    if (!currentEventId) {
        return false;
    }

    document.getElementById('activityList').innerHTML = 'Refreshing...';

    try {

        const res = await fetch(
            `/events/${currentEventId}/activities`
        );

        if (!res.ok) {
            throw new Error("Failed to refresh activities.");
        }

        const data = await res.json();

        renderActivities(data);

        return true;

    } catch (err) {

        console.error(err);

        document.getElementById('activityList').innerHTML =
            '<p class="text-red-500">Failed to refresh activities.</p>';

        if (showError) {
            showToast("Failed to refresh activities.", "error");
        }

        return false;
    }
}


// =========================================================
// CLOSE ACTIVITIES MODAL
// =========================================================

function closeModal() {

    const modal = document.getElementById('activityModal');

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    document.getElementById('activityList').innerHTML = '';
}


// =========================================================
// ASSIGN VOLUNTEER
// =========================================================

function assignVolunteer(activityId) {

    if (currentEventStatus === "done") {

        showToast(
            "Volunteers cannot be assigned to completed events.",
            "error"
        );

        return;
    }

    selectedActivityId = activityId;

    const modal = document.getElementById('volunteerModal');

    modal.classList.remove('hidden');
    modal.classList.add('flex');

    document.getElementById('volunteerList').innerHTML = 'Loading...';

    // Use cached volunteers if available
    if (cachedVolunteers[currentEventId]) {

        renderVolunteers(cachedVolunteers[currentEventId]);

        return;
    }

    fetch(`/api/volunteers?event_id=${currentEventId}`)

        .then(res => {

            if (!res.ok) {
                throw new Error("Failed to load volunteers.");
            }

            return res.json();
        })

        .then(data => {

            cachedVolunteers[currentEventId] = data;

            renderVolunteers(data);
        })

        .catch(err => {

            console.error(err);

            document.getElementById('volunteerList').innerHTML =
                '<p class="text-red-500">Failed to load volunteers.</p>';

            showToast("Failed to load volunteers.", "error");
        });
}


// =========================================================
// RENDER VOLUNTEERS
// =========================================================

function renderVolunteers(data) {

    let html = "";

    if (!data || data.length === 0) {

        html = `
            <p class="text-gray-500">
                No volunteers applied for this event.
            </p>
        `;

    } else {

        data.forEach(vol => {

            html += `

                <div class="border p-3 rounded-lg flex justify-between items-center">

                    <div>
                        <p class="font-semibold">
                            ${escapeHTML(vol.name)}
                        </p>

                        <p class="text-sm text-gray-500">
                            ${escapeHTML(vol.email)}
                        </p>
                    </div>

                    <button
                        type="button"
                        class="assign-btn bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600"
                        data-id="${escapeHTML(String(vol.id))}"
                    >
                        Select
                    </button>

                </div>

            `;
        });
    }

    document.getElementById("volunteerList").innerHTML = html;

    document.querySelectorAll(".assign-btn").forEach(btn => {

        btn.addEventListener("click", function(e) {

            e.stopPropagation();

            const volunteerId = this.dataset.id;

            const volunteer = data.find(
                vol => String(vol.id) === String(volunteerId)
            );

            if (!volunteer) {
                return;
            }

            window.showConfirmModal({

                title: "Confirm Volunteer Assignment",

                message: `Are you sure you want to assign ${volunteer.name} to this activity?`,

                confirmText: "Confirm Assignment",

                cancelText: "Cancel",

                onConfirm: async () => {
                    return await confirmAssign(volunteerId);
                }

            });
        });
    });
}


// =========================================================
// ESCAPE HTML
// =========================================================

function escapeHTML(value) {

    return String(value ?? "").replace(/[&<>"']/g, char => ({

        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"

    })[char]);
}


// =========================================================
// CONFIRM VOLUNTEER ASSIGNMENT
// =========================================================

async function confirmAssign(volunteerId) {

    if (currentEventStatus === "done") {

        showToast(
            "Cannot assign volunteers to completed events.",
            "error"
        );

        return {
            success: false,
            title: "Assignment Not Allowed",
            message: "Volunteers cannot be assigned to completed events."
        };
    }

    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute("content");

    if (!csrfToken) {

        showToast(
            "CSRF token not found. Please refresh the page.",
            "error"
        );

        return {
            success: false,
            title: "Request Failed",
            message: "CSRF token not found. Please refresh the page."
        };
    }

    try {

        const res = await fetch("/assign-volunteer", {

            method: "POST",

            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": csrfToken,
                "Accept": "application/json"
            },

            body: JSON.stringify({

                activity_id: selectedActivityId,
                account_id: volunteerId,
                event_id: currentEventId,
                status: 0

            })
        });

        const data = await res.json().catch(() => ({}));

        // Already assigned
        if (res.status === 409) {

            showToast(
                data.message || "This volunteer is already assigned.",
                "error"
            );

            return {
                success: false,
                title: "Already Assigned",
                message: data.message ||
                    "This volunteer is already assigned to this activity."
            };
        }

        // Other request errors
        if (!res.ok || !data.success) {

            showToast(
                data.message || "Volunteer assignment failed.",
                "error"
            );

            return {
                success: false,
                title: "Assignment Failed",
                message: data.message ||
                    "The assignment could not be completed. Please try again."
            };
        }

        // Close volunteer selection modal
        closeVolunteerModal();

        // Clear cached volunteer data
        delete cachedVolunteers[currentEventId];

        // Refresh activities without replacing the success toast
        await refreshActivities(false);

        // Refresh assigned volunteer count
        await refreshEventAssignmentCount(currentEventId, false);

        // Show success notification
        showToast(
            "Volunteer successfully assigned!",
            "success"
        );

        // Tell confirmation modal the operation succeeded
        return true;

    } catch (err) {

        console.error("Assignment request failed:", err);

        showToast(
            "Unable to complete the assignment. Please check your connection.",
            "error"
        );

        return {
            success: false,
            title: "Request Failed",
            message: "Unable to complete the request. Please check your connection and try again."
        };
    }
}


// =========================================================
// REFRESH EVENT ASSIGNMENT COUNT
// =========================================================

async function refreshEventAssignmentCount(eventId, showError = true) {

    if (!eventId) {
        return false;
    }

    try {

        const res = await fetch(
            `/events/${eventId}/assigned-count`
        );

        if (!res.ok) {
            throw new Error("Failed to refresh assignment count.");
        }

        const data = await res.json();

        const countElements = document.querySelectorAll(
            `[data-event-id="${eventId}"] [data-assigned-count]`
        );

        countElements.forEach(element => {

            element.textContent = data.count;

        });

        return true;

    } catch (err) {

        console.error("Failed to refresh assignment count:", err);

        if (showError) {
            showToast("Failed to update assignment count.", "error");
        }

        return false;
    }
}


// =========================================================
// CLOSE VOLUNTEER MODAL
// =========================================================

function closeVolunteerModal() {

    const modal = document.getElementById('volunteerModal');

    modal.classList.add('hidden');
    modal.classList.remove('flex');

    document.getElementById('volunteerList').innerHTML = '';
}



window.showToast = showToast;

window.openActivities = openActivities;

window.closeModal = closeModal;

window.assignVolunteer = assignVolunteer;

window.confirmAssign = confirmAssign;

window.closeVolunteerModal = closeVolunteerModal;

window.openLogoutModal = openLogoutModal;

window.closeLogoutModal = closeLogoutModal;

window.filterEventStatus = filterEventStatus;

window.filterEvents = filterEvents;

window.clearFilters = clearFilters;
