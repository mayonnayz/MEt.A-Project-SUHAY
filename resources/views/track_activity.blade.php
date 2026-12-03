<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
        <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Activity</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body { font-family: 'Poppins', sans-serif; }
    </style>
</head>

    @if ($errors->any())
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('error'))
        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-xl mb-4">
            {{ session('error') }}
        </div>
    @endif

    @if (session('success'))
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-xl mb-4">
            {{ session('success') }}
        </div>
    @endif

    

<body class="bg-gray-200">
    <!-- SUCCESS TOAST -->
@if(session('success'))
    <div id="toastSuccess"
         class="fixed top-5 right-5 z-[100] bg-green-500 text-white px-6 py-3 rounded-xl shadow-lg">
        <div class="flex items-center gap-2">
            <span class="font-bold">✓</span>
            <span>{{ session('success') }}</span>
        </div>
    </div>
@endif

<!-- ERROR TOAST -->
@if(session('error'))
    <div id="toastError"
         class="fixed top-5 right-5 z-[100] bg-red-500 text-white px-6 py-3 rounded-xl shadow-lg">
        <div class="flex items-center gap-2">
            <span class="font-bold">!</span>
            <span>{{ session('error') }}</span>
        </div>
    </div>
@endif
<div class="flex">

    
    @include('components.nav')

    <div class="flex-1 p-8">

        @include('components.header', ['title' => 'Volunteer Management'])

        <!-- Tabs -->
        <div class="bg-[#0e243a] p-4 rounded-2xl flex gap-4 mb-6 flex-wrap">
          
            <a href="/applications" class="bg-[#f2c94c] px-6 py-2 rounded-full font-semibold">Applications</a>
            <a href="/assignments" class="bg-[#f2c94c] px-6 py-2 rounded-full font-semibold">Assignments</a>
            <a href="/events" class="bg-[#f2c94c] px-6 py-2 rounded-full font-semibold">Events</a>
            <a href="/track-activity" class="bg-gray-200 text-[#0e243a] px-6 py-2 rounded-full font-semibold">Track Activity</a>
        </div>

        <!-- Filters -->
        <div class="bg-gray-200 p-4 rounded-2xl flex items-center justify-between mb-6">
            <div class="flex gap-4 w-full">

                <select id="activityFilter" class="px-4 py-2 rounded-xl border w-64">
                    <option value="">All Events</option>

                    @foreach ($events as $event)
                        <option value="{{ strtolower($event['name']) }}">
                            {{ $event['name'] }}
                        </option>
                    @endforeach
                </select>

                <input id="searchInput" type="text" placeholder="Search Volunteer"
                    class="px-4 py-2 rounded-xl border flex-1">

            </div>

            <button onclick="openLogActivityModal()"
                class="ml-4 bg-[#f2c94c] px-6 py-2 rounded-full font-semibold">
                + Log Activity
            </button>
        </div>

<!-- Table -->
<div class="bg-[#0e243a] p-4 rounded-2xl">
    <div class="bg-gray-200 rounded-2xl overflow-hidden">

        <table class="w-full">

            <thead class="bg-gray-300 text-left">
                <tr>
                    <th class="p-4">#</th>
                    <th class="p-4">Volunteer</th>
                    <th class="p-4">Activity</th>
                    <th class="p-4">Event</th>
                    <th class="p-4">Time In</th>
                    <th class="p-4">Time Out</th>
                    <th class="p-4">Hours</th>
                    <th class="p-4">Status</th>
                </tr>
            </thead>

            <tbody>

                @forelse ($assignments as $item)

            <tr
                class="border-t activity-row cursor-pointer hover:bg-gray-300 transition"
                data-assignment-id="{{ $item['id'] ?? '' }}"
                data-event="{{ $item['event']['name'] ?? '' }}"
                data-name="{{ strtolower(
                    ($item['accounts']['first_name'] ?? '') . ' ' .
                    ($item['accounts']['last_name'] ?? '')
                ) }}"
                data-account-id="{{ $item['account_id'] ?? '' }}"
                data-activity-id="{{ $item['activity_id'] ?? '' }}"
                data-event-date="{{ $item['event']['date'] ?? '' }}"
                data-time-in="{{ $item['time_in'] ?? '' }}"
                data-time-out="{{ $item['time_out'] ?? '' }}"
                data-status="{{ $item['status'] ?? 0 }}"
            >
                    <!-- Number -->
                    <td class="p-4">
                        {{ $loop->iteration }}
                    </td>


                    <!-- Volunteer -->
                    <td class="p-4">
                        {{ $item['accounts']['first_name'] ?? '' }}
                        {{ $item['accounts']['last_name'] ?? '' }}
                    </td>


                    <!-- Activity -->
                    <td class="p-4">
                        {{ $item['activity']['name'] ?? 'N/A' }}
                    </td>


                    <!-- Event -->
                    <td class="p-4">
                        {{ $item['event']['name'] ?? 'N/A' }}
                    </td>


                    <!-- Time In -->
                    <td class="p-4">
                        {{ $item['time_in'] ?? '-' }}
                    </td>


                    <!-- Time Out -->
                    <td class="p-4">
                        {{ $item['time_out'] ?? '-' }}
                    </td>


                    <!-- Hours -->
                    <td class="p-4">
                        {{ $item['total_hours'] ?? '-' }}
                    </td>


                    <!-- Status -->
                    <td
                        class="p-4 font-semibold
                        {{ ($item['status'] ?? 0) == 1
                            ? 'text-green-600'
                            : 'text-yellow-500' }}"
                    >
                        {{ ($item['status'] ?? 0) == 1
                            ? 'Completed'
                            : 'On Going' }}
                    </td>

                </tr>

                @empty

                <tr>
                    <td
                        colspan="8"
                        class="p-4 text-center text-gray-500"
                    >
                        No activity records found
                    </td>
                </tr>

                @endforelse

            </tbody>

        </table>

    </div>
</div>

    </div>
</div>
@include('components.confirm-modal-script')
@include('components.confirm-modal')
@include('components.log-activity-modal')
@include('components.logout-modal')


<script src="{{ asset('js/track-activity.js') }}"></script>


</body>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const successToast = document.getElementById('toastSuccess');
    const errorToast = document.getElementById('toastError');

    [successToast, errorToast].forEach(toast => {
        if (toast) {
            setTimeout(() => {
                toast.style.transition = 'opacity 0.5s ease';
                toast.style.opacity = '0';

                setTimeout(() => toast.remove(), 500);
            }, 3000);
        }
    });

});
</script>
</html>