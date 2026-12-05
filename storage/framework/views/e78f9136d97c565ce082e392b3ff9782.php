<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login - Suhay</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&display=swap"
        rel="stylesheet">

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css"
    >

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }

        .auth-container {
            position: relative;
            width: 100%;
            height: calc(100vh - 96px);
            overflow: hidden;
        }

        .panel {
            position: absolute;
            top: 0;
            height: 100%;
            transition:
                transform 0.8s ease-in-out,
                opacity 0.8s ease-in-out;
        }

        .login-panel {
            left: 0;
            width: 50%;
            transform: translateX(0);
            z-index: 2;
        }

        .image-panel {
            left: 50%;
            width: 50%;
            transform: translateX(0);
            z-index: 1;

            opacity: 1;
            transition:
                transform 0.8s ease-in-out,
                opacity 0.4s ease-in-out;
        }

        .image-fade-out {
            opacity: 0 !important;
            transition: opacity 0.3s ease-in-out !important;
        }

        .image-fade-in {
            opacity: 1 !important;
            transition: opacity 0.8s ease-in-out !important;
        }

        .auth-container.signup-active .image-panel {
            transform: translateX(-100%);
        }

        .auth-container.signup-active .login-panel {
            transform: translateX(100%);
        }

        .auth-container.signup-active .image-panel {
            transform: translateX(-100%);
        }

        .form-content {
            transition:
                opacity 0.5s ease,
                transform 0.7s ease;
        }

        .signup-content {
            opacity: 0;
            transform: translateX(60px);
            pointer-events: none;
        }

        .login-content {
            opacity: 1;
            transform: translateX(0);
        }

        .signup-active .login-content {
            opacity: 0;
            transform: translateX(-60px);
            pointer-events: none;
        }

        .signup-active .signup-content {
            opacity: 1;
            transform: translateX(0);
            pointer-events: auto;
        }

        .signup-field {
            transition:
                transform 0.5s ease,
                opacity 0.5s ease;
        }

        .signup-field:nth-child(1) {
            transition-delay: 0.1s;
        }

        .signup-field:nth-child(2) {
            transition-delay: 0.15s;
        }

        .signup-field:nth-child(3) {
            transition-delay: 0.2s;
        }

        .signup-field:nth-child(4) {
            transition-delay: 0.25s;
        }

        .signup-field:nth-child(5) {
            transition-delay: 0.3s;
        }

        .signup-field:nth-child(6) {
            transition-delay: 0.35s;
        }

        .signup-field:nth-child(7) {
            transition-delay: 0.4s;
        }

        .success-pop {
            animation: successPop 0.35s ease-out;
        }

        @keyframes successPop {
            0% {
                opacity: 0;
                transform: scale(0.85);
            }

            100% {
                opacity: 1;
                transform: scale(1);
            }
        }

        .flatpickr-calendar {
            font-family: 'Poppins', sans-serif;
            width: 340px;
            padding: 12px 10px 14px;
            border-radius: 18px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 12px 32px rgba(14, 36, 58, 0.18);
            background: #ffffff;
        }
        .flatpickr-calendar:before,
        .flatpickr-calendar:after { display: none; }

        .flatpickr-months { align-items: center; margin-bottom: 6px; }
        .flatpickr-months .flatpickr-month {
            height: 44px;
            color: #0e243a;
            fill: #0e243a;
        }
        .flatpickr-current-month {
            font-size: 22px;
            font-weight: 500;
            padding-top: 6px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 22px;
            color: #0e243a;
            background: transparent;
            border-radius: 8px;
            padding: 2px 4px;
        }
        .flatpickr-current-month .flatpickr-monthDropdown-months:hover { background: #f3f4f6; }
        .flatpickr-current-month .flatpickr-monthDropdown-months .flatpickr-monthDropdown-month {
            background: #ffffff;
            color: #0e243a;
            font-size: 14px;
        }
        .flatpickr-current-month input.cur-year {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 22px;
            color: #0e243a;
        }
        .numInputWrapper:hover { background: transparent; }
        .numInputWrapper span { display: none; }
        .flatpickr-current-month .numInputWrapper { display: none; }

        .flatpickr-current-month .flatpickr-yearDropdown {
            font-family: 'Poppins', sans-serif;
            font-weight: 500;
            font-size: 22px;
            color: #0e243a;
            background: transparent;
            border: none;
            border-radius: 8px;
            padding: 2px 4px;
            cursor: pointer;
            outline: none;
        }
        .flatpickr-current-month .flatpickr-yearDropdown:hover { background: #f3f4f6; }
        .flatpickr-current-month .flatpickr-yearDropdown option {
            background: #ffffff;
            color: #0e243a;
            font-size: 14px;
        }

        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            top: 8px;
            padding: 8px 12px;
            color: #0e243a;
            fill: #0e243a;
        }
        .flatpickr-months .flatpickr-prev-month:hover svg,
        .flatpickr-months .flatpickr-next-month:hover svg { fill: #d39a11; }
        .flatpickr-months .flatpickr-prev-month.flatpickr-disabled,
        .flatpickr-months .flatpickr-next-month.flatpickr-disabled { display: none; }

        .flatpickr-weekdays { height: 34px; margin-bottom: 2px; }
        span.flatpickr-weekday {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 13px;
            color: #6b7280;
            background: transparent;
        }

        .flatpickr-innerContainer,
        .flatpickr-rContainer,
        .flatpickr-days,
        .dayContainer {
            width: 100%;
            min-width: 100%;
            max-width: 100%;
        }
        .flatpickr-day {
            font-family: 'Poppins', sans-serif;
            font-weight: 400;
            font-size: 15px;
            color: #1f2937;
            max-width: none;
            width: 14.2857%;
            flex-basis: 14.2857%;
            height: 44px;
            line-height: 42px;
            margin: 1px 0;
            border-radius: 9999px;
            border: 1px solid transparent;
        }
        .flatpickr-day:hover,
        .flatpickr-day:focus {
            background: #fdf3cf;
            border-color: #fdf3cf;
        }

        .flatpickr-day.prevMonthDay,
        .flatpickr-day.nextMonthDay {
            color: #d1d5db;
        }
        .flatpickr-day.prevMonthDay:hover,
        .flatpickr-day.nextMonthDay:hover {
            background: #f9fafb;
            border-color: #f9fafb;
        }

        .flatpickr-day.today {
            border-color: #6b7280;
            background: transparent;
        }
        .flatpickr-day.today:hover {
            background: #fdf3cf;
            border-color: #6b7280;
            color: #1f2937;
        }

        .flatpickr-day.selected,
        .flatpickr-day.selected:hover,
        .flatpickr-day.selected.prevMonthDay,
        .flatpickr-day.selected.nextMonthDay {
            background: #f2c94c;
            border-color: #f2c94c;
            color: #0e243a;
            font-weight: 700;
        }

        .flatpickr-day.flatpickr-disabled,
        .flatpickr-day.flatpickr-disabled:hover {
            color: #e5e7eb;
            background: transparent;
            border-color: transparent;
            cursor: not-allowed;
        }
    </style>
</head>

<body class="bg-gray-100 overflow-hidden">

    <?php echo $__env->make('components.navbar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>

    <section id="authContainer" class="auth-container">


        <div class="panel login-panel bg-gray-100 flex justify-center items-center">

            <div class="login-content form-content text-center w-full max-w-lg">

                <img src="<?php echo e(asset('images/suhayLogo.png')); ?>"
                    class="h-24 mx-auto mb-6">

                <h1 class="text-5xl font-extrabold text-[#0e243a] mb-3 whitespace-nowrap">
                    WELCOME TO SUHAY!
                </h1>

                <p class="text-gray-600 text-lg mb-10">
                    Please enter your details.
                </p>

                <form method="POST" action="/login"
                    class="space-y-6 flex flex-col items-center">

                    <?php echo csrf_field(); ?>

                    <?php if(session('error')): ?>
                        <p class="text-red-500 text-sm">
                            <?php echo e(session('error')); ?>

                        </p>
                    <?php endif; ?>

                    <div
                        class="flex items-center border rounded-full px-6 py-4 bg-white shadow-sm w-[550px]">

                        <img src="<?php echo e(asset('images/LoginIcons/user.png')); ?>"
                            class="w-7 h-7 mr-3 opacity-60">

                        <input type="email"
                            name="email"
                            placeholder="Email Address"
                            class="w-full outline-none text-lg"
                            required>
                    </div>

                    <div
                        class="flex items-center border rounded-full px-6 py-4 bg-white shadow-sm w-[550px]">

                        <img src="<?php echo e(asset('images/LoginIcons/lock.png')); ?>"
                            class="w-7 h-7 mr-3 opacity-60">

                        <input id="passwordField"
                            type="password"
                            name="password"
                            placeholder="Password"
                            class="w-full outline-none text-lg"
                            required>

                        <img id="toggleEye"
                            src="<?php echo e(asset('images/LoginIcons/eyeClose.png')); ?>"
                            class="w-7 h-7 ml-3 cursor-pointer opacity-60">
                    </div>

                    <div class="flex gap-4 w-[550px] max-w-full">
                        <button type="submit"
                            class="flex-1 bg-[#0e243a] text-yellow-400 py-4 rounded-full font-bold text-lg hover:opacity-90 transition">
                            LOGIN
                        </button>

                        <button id="showSignup"
                            type="button"
                            class="flex-1 bg-[#f2c94c] text-[#0e243a] py-4 rounded-full font-bold text-lg hover:opacity-90 transition">
                            SIGN UP
                        </button>
                    </div>

                </form>

            </div>



            <div class="signup-content form-content text-center w-full max-w-2xl absolute">

                <img src="<?php echo e(asset('images/suhayLogo.png')); ?>"
                    class="h-20 mx-auto mb-3">

                <h1 class="text-4xl font-extrabold text-[#0e243a] mb-2">
                    CREATE YOUR ACCOUNT
                </h1>

                <p class="text-gray-600 mb-5">
                    Please enter your information.
                </p>


                <form method="POST"
                    id="signupForm"
                    action="/register"
                    class="flex flex-col items-center">

                    <?php echo csrf_field(); ?>


                    <div class="flex gap-4 w-[650px] mb-3">

                        <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-1/2">
                            <input type="text"
                                id="firstName"
                                name="first_name"
                                value="<?php echo e(old('first_name')); ?>"
                                placeholder="First Name (max 100 characters)"
                                maxlength="100"
                                autocomplete="given-name"
                                class="w-full outline-none"
                                required>
                        </div>


                        <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-1/2">
                            <input type="text"
                                id="lastName"
                                name="last_name"
                                value="<?php echo e(old('last_name')); ?>"
                                placeholder="Last Name (max 100 characters)"
                                maxlength="100"
                                autocomplete="family-name"
                                class="w-full outline-none"
                                required>
                        </div>

                    </div>



                    <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-[650px] mb-3">
                        <input type="email"
                            id="signupEmail"
                            name="email"
                            value="<?php echo e(old('email')); ?>"
                            placeholder="Email Address"
                            class="w-full outline-none"
                            required>
                    </div>

                    <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-[650px] mb-3">
                        <input id="signupPassword"
                            type="password"
                            name="password"
                            placeholder="Password"
                            class="w-full outline-none"
                            required>

                        <img id="signupToggleEye"
                            src="<?php echo e(asset('images/LoginIcons/eyeClose.png')); ?>"
                            class="w-6 h-6 ml-3 cursor-pointer opacity-60">
                    </div>


                    <div class="signup-field w-[650px] mb-3">
                        <div class="flex items-center border rounded-full px-5 py-3 bg-white shadow-sm">
                            <input type="text"
                                id="address"
                                name="address"
                                value="<?php echo e(old('address')); ?>"
                                placeholder="Enter Complete Address"
                                autocomplete="street-address"
                                class="w-full outline-none"
                                required>
                        </div>

                        <p class="text-xs text-gray-400 text-left pl-5 mt-1">
                            (House/Unit No., Street, Barangay, City/Municipality, Province, ZIP Code)
                        </p>
                    </div>



                    <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-[650px] mb-3">
                        <label id="birthdateLabel"
                            class="text-gray-400 whitespace-nowrap pr-3 mr-3 border-r border-gray-300 cursor-pointer select-none">
                            Birthday
                        </label>

                        <input type="text"
                            id="birthdate"
                            name="birthdate"
                            value="<?php echo e(old('birthdate')); ?>"
                            placeholder="mm/dd/yyyy"
                            autocomplete="off"
                            class="w-full outline-none text-gray-500 bg-transparent"
                            required>

                        <svg id="birthdateIcon"
                            class="w-5 h-5 ml-3 text-gray-400 cursor-pointer flex-shrink-0"
                            viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="16" rx="2"/>
                            <path d="M8 3v4M16 3v4M3 10h18"/>
                        </svg>
                    </div>


                    <div class="signup-field flex items-center border rounded-full px-5 py-3 bg-white shadow-sm w-[650px] mb-5">
                        <input type="tel"
                            id="contactNumber"
                            name="contact_number"
                            value="<?php echo e(old('contact_number')); ?>"
                            placeholder="Contact Number (e.g. 09171234567)"
                            maxlength="11"
                            inputmode="numeric"
                            pattern="09[0-9]{9}"
                            autocomplete="tel"
                            class="w-full outline-none"
                            required>
                    </div>


                    <div class="flex gap-4 w-[650px] max-w-full mb-3">
                        <button type="submit"
                            class="flex-1 bg-[#0e243a] text-yellow-400 py-4 rounded-full font-bold text-lg hover:opacity-90 transition">
                            SIGN UP
                        </button>

                        <button id="showLogin"
                            type="button"
                            class="flex-1 bg-[#f2c94c] text-[#0e243a] py-4 rounded-full font-bold text-lg hover:opacity-90 transition">
                            LOGIN
                        </button>
                    </div>

                    </form>

            </div>
        </div>


        <div class="panel image-panel relative">

            <img src="<?php echo e(asset('images/loginBG.jpg')); ?>"
                class="w-full h-full object-cover">

            <div id="imageGradient"
                class="absolute inset-0 bg-gradient-to-l from-transparent to-gray-100">
            </div>

        </div>

    </section>


    <div id="errorModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-[9999] hidden">

        <div class="bg-white rounded-2xl shadow-2xl w-[400px] p-8 text-center">
            <div class="text-red-500 text-5xl mb-4">
                !
            </div>

            <h2 class="text-2xl font-bold text-[#0e243a] mb-3">
                Please check your information
            </h2>

            <p id="errorMessage" class="text-gray-600 mb-6">
            </p>

            <button id="closeErrorModal"
                type="button"
                class="bg-[#f2c94c] text-[#0e243a] px-8 py-3 rounded-full font-bold hover:opacity-90 transition">
                OK
            </button>
        </div>
    </div>

    <?php
        $signupSuccess = session('signup_success');
    ?>

    <div id="successModal"
        class="fixed inset-0 bg-black/50 flex items-center justify-center z-[9999] <?php echo e($signupSuccess ? '' : 'hidden'); ?>">

        <div class="success-pop bg-white rounded-3xl shadow-2xl w-[420px] max-w-[92vw] overflow-hidden text-center">

            <div class="h-2 bg-[#f2c94c]"></div>

            <div class="p-8">

                <div class="mx-auto mb-5 w-20 h-20 rounded-full bg-[#0e243a] flex items-center justify-center">
                    <svg class="w-10 h-10 text-[#f2c94c]" viewBox="0 0 24 24" fill="none"
                        stroke="currentColor" stroke-width="2.8"
                        stroke-linecap="round" stroke-linejoin="round">
                        <path d="M5 12.5l4.5 4.5L19 7.5"/>
                    </svg>
                </div>

                <h2 class="text-2xl font-extrabold text-[#0e243a] mb-2">
                    ACCOUNT CREATED!
                </h2>

                <p class="text-gray-600 mb-7">
                    <?php echo e(is_string($signupSuccess) ? $signupSuccess : 'Your account has been created successfully. You can now log in.'); ?>

                </p>

                <button id="closeSuccessModal"
                    type="button"
                    class="w-full bg-[#0e243a] text-yellow-400 py-3 rounded-full font-bold text-lg hover:opacity-90 transition">
                    OK
                </button>

            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>

    <script>
        const authContainer = document.getElementById('authContainer');

        const showSignup = document.getElementById('showSignup');
        const showLogin = document.getElementById('showLogin');

        const imagePanel = document.querySelector('.image-panel');
        const imageGradient = document.getElementById('imageGradient');

        showSignup.addEventListener('click', function () {
            imagePanel.classList.remove('image-fade-in');
            imagePanel.classList.add('image-fade-out');

            setTimeout(() => {
                authContainer.classList.add('signup-active');

                imageGradient.classList.remove('bg-gradient-to-l');
                imageGradient.classList.add('bg-gradient-to-r');

            }, 350);

            setTimeout(() => {

                imagePanel.classList.remove('image-fade-out');
                imagePanel.classList.add('image-fade-in');

            }, 850);

        });


        showLogin.addEventListener('click', function () {

            imagePanel.classList.remove('image-fade-in');
            imagePanel.classList.add('image-fade-out');

            setTimeout(() => {
                authContainer.classList.remove('signup-active');

                imageGradient.classList.remove('bg-gradient-to-r');
                imageGradient.classList.add('bg-gradient-to-l');
            }, 350);

            setTimeout(() => {
                imagePanel.classList.remove('image-fade-out');
                imagePanel.classList.add('image-fade-in');
            }, 850);

        });

        const toggleEye = document.getElementById('toggleEye');
        const passwordField = document.getElementById('passwordField');

        let isVisible = false;

        toggleEye.addEventListener('click', () => {

            if (isVisible) {
                passwordField.type = 'password';
                toggleEye.src =
                    "<?php echo e(asset('images/LoginIcons/eyeClose.png')); ?>";
            } else {
                passwordField.type = 'text';
                toggleEye.src = "<?php echo e(asset('images/LoginIcons/eyeOpen.png')); ?>";
            }

            isVisible = !isVisible;
        });


        const signupToggleEye =
            document.getElementById('signupToggleEye');

        const signupPassword =
            document.getElementById('signupPassword');

        let signupPasswordVisible = false;

        signupToggleEye.addEventListener('click', () => {

            if (signupPasswordVisible) {
                signupPassword.type = 'password';
                signupToggleEye.src =
                    "<?php echo e(asset('images/LoginIcons/eyeClose.png')); ?>";
            } else {
                signupPassword.type = 'text';
                signupToggleEye.src =
                    "<?php echo e(asset('images/LoginIcons/eyeOpen.png')); ?>";
            }

            signupPasswordVisible = !signupPasswordVisible;

        });


        function restrictNameInput(input) {
            input.addEventListener('input', function () {
                const cleaned = this.value
                    .replace(/[^A-Za-zÑñ\s'-]/g, '')
                    .slice(0, 100);

                if (cleaned !== this.value) {
                    const removed = this.value.length - cleaned.length;
                    const cursor = Math.max(0, this.selectionStart - removed);

                    this.value = cleaned;
                    this.setSelectionRange(cursor, cursor);
                }
            });
        }

        restrictNameInput(document.getElementById('firstName'));
        restrictNameInput(document.getElementById('lastName'));


        const contactInput = document.getElementById('contactNumber');

        contactInput.addEventListener('input', function () {
            const cleaned = this.value.replace(/\D/g, '').slice(0, 11);

            if (cleaned !== this.value) {
                const removed = this.value.length - cleaned.length;
                const cursor = Math.max(0, this.selectionStart - removed);

                this.value = cleaned;
                this.setSelectionRange(cursor, cursor);
            }
        });


        function getLatestAllowedBirthdate() {
            const today = new Date();
            const year = today.getFullYear() - 18;
            const month = today.getMonth();
            let latest = new Date(year, month, today.getDate());

            if (latest.getMonth() !== month) {
                latest = new Date(year, month + 1, 0);
            }

            return latest;
        }

        function formatYmd(date) {
            return date.getFullYear() + '-'
                + String(date.getMonth() + 1).padStart(2, '0') + '-'
                + String(date.getDate()).padStart(2, '0');
        }

        const latestBirthdate = getLatestAllowedBirthdate();
        const earliestBirthdate = new Date(latestBirthdate.getFullYear() - 100, 0, 1);

        function addYearDropdown(instance) {
            const wrapper = instance.currentYearElement.parentNode;
            const select = document.createElement('select');

            select.className = 'flatpickr-yearDropdown';
            select.setAttribute('aria-label', 'Year');

            for (let year = latestBirthdate.getFullYear(); year >= earliestBirthdate.getFullYear(); year--) {
                const option = document.createElement('option');
                option.value = year;
                option.textContent = year;
                select.appendChild(option);
            }

            select.addEventListener('change', function () {
                instance.changeYear(parseInt(this.value, 10));
            });

            wrapper.parentNode.insertBefore(select, wrapper.nextSibling);
            instance.yearDropdown = select;
            syncYearDropdown(instance);
        }

        function syncYearDropdown(instance) {
            if (instance.yearDropdown) {
                instance.yearDropdown.value = instance.currentYear;
            }
        }

        let birthPicker = null;

        if (window.flatpickr) {
            birthPicker = flatpickr('#birthdate', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'm/d/Y',
                altInputClass: 'w-full outline-none bg-transparent text-[#0e243a] placeholder-gray-400 cursor-pointer',
                minDate: earliestBirthdate,
                maxDate: latestBirthdate,
                disableMobile: true,
                allowInput: false,
                monthSelectorType: 'dropdown',
                onReady: function (selectedDates, dateStr, instance) {
                    addYearDropdown(instance);
                },
                onOpen: function (selectedDates, dateStr, instance) {
                    if (selectedDates.length === 0) {
                        instance.jumpToDate(latestBirthdate);
                    }

                    syncYearDropdown(instance);
                },
                onYearChange: function (selectedDates, dateStr, instance) {
                    syncYearDropdown(instance);
                },
                onMonthChange: function (selectedDates, dateStr, instance) {
                    syncYearDropdown(instance);
                }
            });

            const openBirthPicker = () => birthPicker.open();

            document.getElementById('birthdateLabel').addEventListener('click', openBirthPicker);
            document.getElementById('birthdateIcon').addEventListener('click', openBirthPicker);
        }


        const successModal = document.getElementById('successModal');

        document.getElementById('closeSuccessModal').addEventListener('click', function () {
            successModal.classList.add('hidden');

            if (authContainer.classList.contains('signup-active')) {
                showLogin.click();
            }

            const loginEmail = document.querySelector('form[action="/login"] input[name="email"]');

            if (loginEmail) {
                loginEmail.focus();
            }
        });


        const signupForm = document.getElementById('signupForm');

        const errorModal = document.getElementById('errorModal');
        const errorMessage = document.getElementById('errorMessage');
        const closeErrorModal = document.getElementById('closeErrorModal');

        function showError(message) {
            errorMessage.textContent = message;
            errorModal.classList.remove('hidden');
        }

        closeErrorModal.addEventListener('click', function () {
            errorModal.classList.add('hidden');
        });

        <?php if(session('signup_error')): ?>
            authContainer.classList.add('signup-active');
            imageGradient.classList.remove('bg-gradient-to-l');
            imageGradient.classList.add('bg-gradient-to-r');
            showError(<?php echo json_encode(session('signup_error'), 15, 512) ?>);
        <?php endif; ?>

        signupForm.addEventListener('submit', function (event) {

            const firstName = document.getElementById('firstName').value.trim();
            const lastName = document.getElementById('lastName').value.trim();
            const email = document.getElementById('signupEmail').value.trim();
            const password = document.getElementById('signupPassword').value;
            const address = document.getElementById('address').value.trim();
            const birthdate = document.getElementById('birthdate').value;
            const contactNumber = document.getElementById('contactNumber').value.trim();

            const nameRegex = /^[A-Za-zÑñ\s'-]+$/;

            if (firstName === '') {
                event.preventDefault();
                showError('Please enter your first name.');
                return;
            }

            if (!nameRegex.test(firstName)) {
                event.preventDefault();
                showError('First name should contain letters only.');
                return;
            }

            if (firstName.length > 100) {
                event.preventDefault();
                showError('First name must not exceed 100 characters.');
                return;
            }

            if (lastName === '') {
                event.preventDefault();
                showError('Please enter your last name.');
                return;
            }

            if (!nameRegex.test(lastName)) {
                event.preventDefault();
                showError('Last name should contain letters only.');
                return;
            }

            if (lastName.length > 100) {
                event.preventDefault();
                showError('Last name must not exceed 100 characters.');
                return;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

            if (email === '') {
                event.preventDefault();
                showError('Please enter your email address.');
                return;
            }

            if (!emailRegex.test(email)) {
                event.preventDefault();
                showError('Please enter a valid email address.');
                return;
            }

            if (password === '') {
                event.preventDefault();
                showError('Please enter a password.');
                return;
            }

            if (password.length < 8) {
                event.preventDefault();
                showError('Password must be at least 8 characters long.');
                return;
            }

            if (address === '') {
                event.preventDefault();
                showError('Please enter your complete address.');
                return;
            }

            if (birthdate === '') {
                event.preventDefault();
                showError('Please select your birthdate.');
                return;
            }

            if (birthdate > formatYmd(latestBirthdate)) {
                event.preventDefault();
                showError('You must be at least 18 years old to create an account.');
                return;
            }

            const phoneRegex = /^09\d{9}$/;

            if (contactNumber === '') {
                event.preventDefault();
                showError('Please enter your contact number.');
                return;
            }

            if (!phoneRegex.test(contactNumber)) {
                event.preventDefault();
                showError(
                    'Contact number must be exactly 11 digits and start with 09, such as 09171234567.'
                );
                return;
            }

        });

    </script>



</body>
</html><?php /**PATH D:\Acads\MEt.A-Project-SUHAY\resources\views/login.blade.php ENDPATH**/ ?>