
// =========================================================
// CONFIRM SAVE ACTIVITY
// =========================================================
function confirmLogActivity(event) {

    event.preventDefault();

    const form = document.getElementById("logActivityForm");

    if (!form) {
        console.error("Log Activity form not found.");
        return false;
    }

    // Validate before showing the confirmation modal.
    if (!form.reportValidity()) {
        return false;
    }

    showConfirmModal({
        title: "Save Activity",
        message: "Are you sure you want to save this volunteer activity record?",
        confirmText: "Yes, Save",
        cancelText: "Cancel",

        onConfirm: async () => {
            HTMLFormElement.prototype.submit.call(form);
            return true;
        }
    });

    return false;
}


// =========================================================
// TRACK ACTIVITY
// =========================================================
document.addEventListener("DOMContentLoaded", function () {

    // =====================================================
    // ELEMENT REFERENCES
    // =====================================================

    const modal = document.getElementById("logActivityModal");
    const form = document.getElementById("logActivityForm");

    const modalTitle = document.getElementById("logActivityModalTitle");
    const submitButton = document.getElementById("logActivitySubmitButton");
    const removeButton = document.getElementById("removeAssignmentButton");

    const assignmentId = document.getElementById("activityAssignmentId");
    const volunteerSelect = document.getElementById("activityVolunteer");
    const activitySelect = document.getElementById("activitySelect");

    const timeInInput = document.getElementById("activityTimeIn");
    const timeOutInput = document.getElementById("activityTimeOut");

    const statusSelect = document.getElementById("activityStatus");

    const eventFilter = document.getElementById("activityFilter");
    const searchInput = document.getElementById("searchInput");

    const eventInput = document.getElementById("activityEvent");


    // =====================================================
    // TOAST NOTIFICATION
    // =====================================================

    function showTrackActivityToast(message, type = "success") {

        const toast = document.createElement("div");

        toast.className = `
            fixed top-5 right-5 z-[200]
            px-6 py-3 rounded-xl shadow-lg
            text-white font-semibold
            transition-opacity duration-500
            ${type === "success" ? "bg-green-500" : "bg-red-500"}
        `;

        toast.textContent = message;

        document.body.appendChild(toast);

        setTimeout(() => {

            toast.style.opacity = "0";

            setTimeout(() => {
                toast.remove();
            }, 500);

        }, 3000);
    }


    // =====================================================
    // OPEN ADD ACTIVITY MODAL
    // =====================================================

    window.openLogActivityModal = function () {

        if (!form || !modal) {
            console.error("Log Activity modal or form not found.");
            return;
        }

        form.reset();

        assignmentId.value = "";

        modalTitle.textContent = "Log Volunteer Activity";
        submitButton.textContent = "Save";

        form.dataset.mode = "add";
        form.action = "/track-activity/store";

        if (removeButton) {
            removeButton.classList.add("hidden");
        }

        if (eventInput) {
            eventInput.value = "";
        }

        timeInInput.disabled = true;
        timeOutInput.disabled = true;

        timeInInput.value = "";
        timeOutInput.value = "";

        const message = document.getElementById("timeDisabledMessage");

        if (message) {
            message.textContent =
                "Time In and Time Out will be available on the event date.";
        }

        modal.classList.remove("hidden");
        modal.classList.add("flex");
    };


    // =====================================================
    // OPEN EDIT ACTIVITY MODAL
    // =====================================================

    window.openEditActivityModal = function (row) {

        if (!row || !form || !modal) {
            console.error("Unable to open Edit Activity modal.");
            return;
        }

        const rowAssignmentId = row.dataset.assignmentId;
        const rowAccountId = row.dataset.accountId;
        const rowActivityId = row.dataset.activityId;

        const rowEvent = row.dataset.event;
        const rowEventDate = row.dataset.eventDate;

        const rowTimeIn = row.dataset.timeIn;
        const rowTimeOut = row.dataset.timeOut;

        const rowStatus = row.dataset.status;

        assignmentId.value = rowAssignmentId || "";

        volunteerSelect.value = rowAccountId || "";
        activitySelect.value = rowActivityId || "";

        if (eventInput) {
            eventInput.value = rowEvent || "";
        }

        timeInInput.value = formatTimeForInput(rowTimeIn);
        timeOutInput.value = formatTimeForInput(rowTimeOut);

        statusSelect.value = rowStatus || "0";

        updateTimeInputs(rowEventDate);

        modalTitle.textContent = "Edit Volunteer Activity";
        submitButton.textContent = "Update";

        form.dataset.mode = "edit";
        form.action = "/track-activity/update";

        if (removeButton) {

            if (rowAssignmentId && rowStatus !== "1") {
                removeButton.classList.remove("hidden");
            } else {
                removeButton.classList.add("hidden");
            }

        }

        modal.classList.remove("hidden");
        modal.classList.add("flex");
    };


    // =====================================================
    // CLOSE ACTIVITY MODAL
    // =====================================================

    window.closeLogActivityModal = function () {

        if (!modal) return;

        modal.classList.add("hidden");
        modal.classList.remove("flex");
    };


    // =====================================================
    // FORMAT TIME
    // =====================================================

    function formatTimeForInput(value) {

        if (!value) {
            return "";
        }

        return value.substring(0, 5);
    }


    // =====================================================
    // ENABLE / DISABLE TIME INPUTS
    // =====================================================

    function updateTimeInputs(eventDate) {

        const message = document.getElementById("timeDisabledMessage");

        if (!eventDate) {

            timeInInput.disabled = true;
            timeOutInput.disabled = true;

            if (message) {
                message.textContent =
                    "Time In and Time Out will be available on the event date.";
            }

            return;
        }

        const today = new Date();

        const todayString =
            today.getFullYear() + "-" +
            String(today.getMonth() + 1).padStart(2, "0") + "-" +
            String(today.getDate()).padStart(2, "0");

        if (eventDate <= todayString) {

            timeInInput.disabled = false;
            timeOutInput.disabled = false;

            if (message) {
                message.textContent =
                    "Time In and Time Out are available.";
            }

        } else {

            timeInInput.disabled = true;
            timeOutInput.disabled = true;

            timeInInput.value = "";
            timeOutInput.value = "";

            if (message) {
                message.textContent =
                    "Time In and Time Out will be available on the event date.";
            }

        }
    }


    // =====================================================
    // ACTIVITY ROW CLICK EVENTS
    // =====================================================

    document.querySelectorAll(".activity-row").forEach(function (row) {

        row.addEventListener("click", function () {
            window.openEditActivityModal(row);
        });

    });


    // =====================================================
    // FILTER ACTIVITY TABLE
    // =====================================================

    function filterTable() {

        const event = eventFilter
            ? eventFilter.value.toLowerCase()
            : "";

        const search = searchInput
            ? searchInput.value.toLowerCase().trim()
            : "";

        document.querySelectorAll(".activity-row").forEach(function (row) {

            const rowEvent = (row.dataset.event || "").toLowerCase();
            const rowName = (row.dataset.name || "").toLowerCase();

            const matchEvent =
                event === "" || rowEvent === event;

            const matchSearch =
                search === "" || rowName.includes(search);

            row.style.display =
                (matchEvent && matchSearch) ? "" : "none";

        });
    }


    if (eventFilter) {
        eventFilter.addEventListener("change", filterTable);
    }

    if (searchInput) {
        searchInput.addEventListener("input", filterTable);
    }


    // =====================================================
    // REMOVE VOLUNTEER ASSIGNMENT
    // =====================================================

    async function removeAssignment(assignmentIdValue, event) {

        if (event) {
            event.stopPropagation();
        }

        if (!assignmentIdValue) {

            showTrackActivityToast(
                "No assignment selected.",
                "error"
            );

            return;
        }

        // Use the custom confirmation modal.
        // No native browser confirm() is used.
        showConfirmModal({

            title: "Remove Assignment",

            message:
                "Are you sure you want to remove this volunteer from this activity? This action cannot be undone.",

            confirmText: "Yes, Remove",
            cancelText: "Cancel",

            onConfirm: async () => {

                try {

                    const csrfToken = document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute("content");

                    if (!csrfToken) {
                        throw new Error("CSRF token not found.");
                    }

                    const res = await fetch(
                        `/remove-assignment/${encodeURIComponent(assignmentIdValue)}`,
                        {
                            method: "DELETE",

                            headers: {
                                "X-CSRF-TOKEN": csrfToken,
                                "Accept": "application/json"
                            }
                        }
                    );

                    const data = await res.json().catch(() => ({}));

                    if (!res.ok) {
                        throw new Error(
                            data.message || "Failed to remove assignment."
                        );
                    }

                    // Remove the corresponding table row.
                    document.querySelectorAll(".activity-row").forEach(function (row) {

                        if (
                            String(row.dataset.assignmentId) ===
                            String(assignmentIdValue)
                        ) {
                            row.remove();
                        }

                    });

                    // Close the edit modal.
                    window.closeLogActivityModal();

                    // Show success toast without reloading the page.
                    showTrackActivityToast(
                        data.message || "Assignment successfully removed!",
                        "success"
                    );

                    return true;

                } catch (error) {

                    console.error("Remove assignment error:", error);

                    showTrackActivityToast(
                        error.message || "Failed to remove assignment.",
                        "error"
                    );

                    return false;
                }

            }

        });

    }


    // =====================================================
    // REMOVE BUTTON EVENT
    // =====================================================

    if (removeButton) {

        removeButton.addEventListener("click", function (event) {

            const currentAssignmentId = assignmentId.value;

            removeAssignment(currentAssignmentId, event);

        });

    }


    // =====================================================
    // LOGOUT MODAL
    // =====================================================

    window.openLogoutModal = function () {

        const logoutModal = document.getElementById("logoutModal");

        if (logoutModal) {

            logoutModal.classList.remove("hidden");
            logoutModal.classList.add("flex");

        }

    };


    window.closeLogoutModal = function () {

        const logoutModal = document.getElementById("logoutModal");

        if (logoutModal) {

            logoutModal.classList.add("hidden");
            logoutModal.classList.remove("flex");

        }

    };

});
