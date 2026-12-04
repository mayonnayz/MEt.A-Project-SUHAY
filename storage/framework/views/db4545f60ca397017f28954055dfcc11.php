<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Volunteer Dashboard</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        .quick-link:hover .quick-arrow {
            transform: translateX(4px);
        }
    </style>
</head>

<body class="bg-gray-200">

<?php
    $firstName = data_get($user, 'first_name') ?: 'Volunteer';
    $fullName = trim(data_get($user, 'first_name') . ' ' . data_get($user, 'last_name')) ?: 'Volunteer';
    $profilePicture = data_get($user, 'profile_picture');

    $total = (int) ($totalApplications ?? 0);
    $approvedCount = (int) ($approved ?? 0);
    $pendingCount = (int) ($pending ?? 0);
    $otherCount = max($total - $approvedCount - $pendingCount, 0);

    $approvedPercent = $total > 0 ? round($approvedCount / $total * 100) : 0;
    $pendingPercent = $total > 0 ? round($pendingCount / $total * 100) : 0;
    $otherPercent = $total > 0 ? max(100 - $approvedPercent - $pendingPercent, 0) : 0;

    $hour = (int) now('Asia/Manila')->format('G');
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');

    $quickLinks = [
        [
            'title' => 'Browse Events',
            'text' => 'Find volunteer events you can join.',
            'url' => url('/volunteer/events'),
            'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
        ],
        [
            'title' => 'My Applications',
            'text' => 'Track the status of your applications.',
            'url' => url('/volunteer/applications'),
            'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
        ],
        [
            'title' => 'My Assignments',
            'text' => 'See the activities assigned to you.',
            'url' => url('/volunteer/assignments'),
            'icon' => 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
        ],
        [
            'title' => 'Partner NGOs',
            'text' => 'Learn about the organizations you can help.',
            'url' => url('/volunteer/ngos'),
            'icon' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
        ],
        [
            'title' => 'Donation History',
            'text' => 'Review the donations you have made.',
            'url' => url('/Volunteers/donation_history'),
            'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
        ],
        [
            'title' => 'Donate',
            'text' => 'Support a partner NGO with a donation.',
            'url' => url('/donate'),
            'icon' => 'M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z',
        ],
    ];
?>

<div class="flex">

    <?php echo $__env->make('components.nav', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <div class="flex-1 p-8 min-w-0">

        <?php echo $__env->make('components.header', ['title' => 'Dashboard'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

        <?php if(session('error')): ?>
            <div class="mb-6 px-5 py-4 rounded-2xl bg-red-50 border border-red-200 text-red-600 text-sm flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-red-100 flex items-center justify-center font-bold flex-shrink-0">!</span>
                <?php echo e(session('error')); ?>

            </div>
        <?php endif; ?>

        <?php if(session('success')): ?>
            <div class="mb-6 px-5 py-4 rounded-2xl bg-green-50 border border-green-200 text-green-700 text-sm flex items-center gap-3">
                <span class="w-7 h-7 rounded-full bg-green-100 flex items-center justify-center font-bold flex-shrink-0">✓</span>
                <?php echo e(session('success')); ?>

            </div>
        <?php endif; ?>

        <div class="relative overflow-hidden bg-[#0e243a] text-white rounded-2xl p-6 md:p-8 mb-6">

            <div class="absolute -right-10 -top-10 w-48 h-48 rounded-full bg-[#f2c94c]/10"></div>
            <div class="absolute right-24 -bottom-16 w-40 h-40 rounded-full bg-[#f2c94c]/5"></div>

            <div class="relative flex flex-col md:flex-row md:items-center gap-6">

                <div class="w-20 h-20 rounded-full border-4 border-[#f2c94c] overflow-hidden bg-white/10 flex items-center justify-center flex-shrink-0">
                    <?php if($profilePicture): ?>
                        <img
                            src="<?php echo e($profilePicture); ?>"
                            alt="Profile Picture"
                            class="w-full h-full object-cover"
                            onerror="this.remove();"
                        >
                    <?php else: ?>
                        <span class="text-3xl font-bold text-[#f2c94c]">
                            <?php echo e(strtoupper(mb_substr($firstName, 0, 1))); ?>

                        </span>
                    <?php endif; ?>
                </div>

                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-300">
                        <?php echo e($greeting); ?>,
                    </p>

                    <h2 class="text-2xl md:text-3xl font-bold mt-1 truncate">
                        <?php echo e($fullName); ?>!
                    </h2>

                    <p class="text-sm text-gray-300 mt-2">
                        Thank you for lending a hand. Here's a quick look at your volunteering journey.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <a
                        href="<?php echo e(url('/volunteer/events')); ?>"
                        class="px-5 py-2.5 rounded-full bg-[#f2c94c] text-[#0e243a] text-sm font-bold hover:opacity-90 transition"
                    >
                        Find Events
                    </a>

                    <button
                        type="button"
                        onclick="openMyProfile()"
                        class="px-5 py-2.5 rounded-full border border-white/40 text-white text-sm font-semibold hover:bg-white/10 transition"
                    >
                        Edit Profile
                    </button>
                </div>

            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-6">

            <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-[#0e243a]/10 text-[#0e243a] flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Total Applications</p>
                    <h3 class="text-3xl font-bold text-[#0e243a] leading-tight"><?php echo e($total); ?></h3>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-green-100 text-green-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Approved</p>
                    <h3 class="text-3xl font-bold text-green-600 leading-tight"><?php echo e($approvedCount); ?></h3>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm p-5 flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-yellow-100 text-yellow-600 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>

                <div>
                    <p class="text-sm text-gray-500">Pending</p>
                    <h3 class="text-3xl font-bold text-yellow-500 leading-tight"><?php echo e($pendingCount); ?></h3>
                </div>
            </div>

        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="bg-white rounded-2xl shadow-sm p-6">

                <div class="flex justify-between items-start mb-5">
                    <div>
                        <h2 class="text-lg font-bold text-[#0e243a]">Application Overview</h2>
                        <p class="text-sm text-gray-400">How your applications are doing</p>
                    </div>

                    <a href="<?php echo e(url('/volunteer/applications')); ?>" class="text-sm text-[#d39a11] hover:underline">
                        View
                    </a>
                </div>

                <?php if($total > 0): ?>

                    <div class="flex w-full h-3 rounded-full overflow-hidden bg-gray-100 mb-6">
                        <div class="bg-green-500 h-3" style="width: <?php echo e($approvedPercent); ?>%"></div>
                        <div class="bg-yellow-400 h-3" style="width: <?php echo e($pendingPercent); ?>%"></div>
                        <div class="bg-gray-300 h-3" style="width: <?php echo e($otherPercent); ?>%"></div>
                    </div>

                    <div class="space-y-4 text-sm">
                        <div class="flex justify-between items-center">
                            <span class="flex items-center gap-2 text-gray-600">
                                <span class="w-3 h-3 rounded-full bg-green-500"></span>
                                Approved
                            </span>
                            <span class="font-semibold text-[#0e243a]"><?php echo e($approvedCount); ?> · <?php echo e($approvedPercent); ?>%</span>
                        </div>

                        <div class="flex justify-between items-center">
                            <span class="flex items-center gap-2 text-gray-600">
                                <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                Pending
                            </span>
                            <span class="font-semibold text-[#0e243a]"><?php echo e($pendingCount); ?> · <?php echo e($pendingPercent); ?>%</span>
                        </div>

                        <div class="flex justify-between items-center">
                            <span class="flex items-center gap-2 text-gray-600">
                                <span class="w-3 h-3 rounded-full bg-gray-300"></span>
                                Others
                            </span>
                            <span class="font-semibold text-[#0e243a]"><?php echo e($otherCount); ?> · <?php echo e($otherPercent); ?>%</span>
                        </div>
                    </div>

                <?php else: ?>

                    <div class="text-center py-6">
                        <div class="mx-auto mb-3 w-14 h-14 rounded-full bg-yellow-50 text-[#d39a11] flex items-center justify-center">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                            </svg>
                        </div>

                        <p class="font-semibold text-[#0e243a]">No applications yet</p>
                        <p class="text-sm text-gray-400 mt-1 mb-5">Your first volunteer event is just a click away.</p>

                        <a
                            href="<?php echo e(url('/volunteer/events')); ?>"
                            class="inline-block px-5 py-2.5 rounded-full bg-[#0e243a] text-yellow-400 text-sm font-semibold hover:opacity-90 transition"
                        >
                            Browse Events
                        </a>
                    </div>

                <?php endif; ?>

            </div>

            <div class="bg-white rounded-2xl shadow-sm p-6 lg:col-span-2">

                <div class="mb-5">
                    <h2 class="text-lg font-bold text-[#0e243a]">Quick Links</h2>
                    <p class="text-sm text-gray-400">Jump to what you need</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">

                    <?php $__currentLoopData = $quickLinks; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $link): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                        <a
                            href="<?php echo e($link['url']); ?>"
                            class="quick-link group flex items-center gap-4 rounded-xl border border-gray-100 p-4 hover:border-[#f2c94c] hover:bg-[#fffbeb] transition"
                        >
                            <div class="w-11 h-11 rounded-xl bg-[#0e243a] text-[#f2c94c] flex items-center justify-center flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="<?php echo e($link['icon']); ?>"/>
                                </svg>
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="font-semibold text-[#0e243a]"><?php echo e($link['title']); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5"><?php echo e($link['text']); ?></p>
                            </div>

                            <svg class="quick-arrow w-4 h-4 text-gray-400 group-hover:text-[#d39a11] transition-transform flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                    <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>

                </div>

            </div>

        </div>

    </div>

    <div id="profileToast"
         class="fixed top-5 right-5 z-[200000] hidden
                items-center gap-3 px-5 py-4 rounded-xl shadow-xl
                min-w-[300px] max-w-md transition-all duration-300">

        <div id="profileToastIcon"
             class="w-9 h-9 rounded-full flex items-center justify-center
                    text-white font-bold">
            ✓
        </div>

        <div class="flex-1">
            <p id="profileToastTitle" class="font-semibold text-sm"></p>
            <p id="profileToastMessage" class="text-xs mt-1"></p>
        </div>

        <button type="button"
                onclick="hideProfileToast()"
                class="text-lg opacity-70 hover:opacity-100">
            &times;
        </button>
    </div>
</div>

<script>
    function openLogoutModal() {
        document.getElementById('logoutModal').classList.remove('hidden');
        document.getElementById('logoutModal').classList.add('flex');
    }

    function closeLogoutModal() {
        document.getElementById('logoutModal').classList.add('hidden');
    }

    function openMyProfile() {
        if (typeof window.openProfileModal === 'function') {
            window.openProfileModal();
            return;
        }

        const trigger = document.querySelector('[data-open-profile], #openProfileModal, #profileButton');

        if (trigger) {
            trigger.click();
            return;
        }

        const modal = document.getElementById('profileModal');

        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }
</script>

    <?php echo $__env->make('components.confirm-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('components.confirm-modal-script', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
    <?php echo $__env->make('components.logout-modal', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
</body>
</html><?php /**PATH C:\Sysands\MEt.A-Project-SUHAY\resources\views/Volunteers/dashboard.blade.php ENDPATH**/ ?>