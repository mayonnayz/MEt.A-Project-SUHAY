@php
    $toneScreen = [
        'red'    => 'text-red-600 font-semibold',
        'green'  => 'text-green-600 font-semibold',
        'orange' => 'text-orange-500 font-semibold',
        'gray'   => 'text-gray-500 font-semibold',
    ];

    $tonePdf = [
        'red'    => '#dc2626',
        'green'  => '#16a34a',
        'orange' => '#ea580c',
        'gray'   => '#6b7280',
    ];

    $dateQuery = array_filter(['from' => $from, 'to' => $to]);

    $logoPath = public_path('images/suhayLogo.png');
    $logoData = (($useLogo ?? true) && extension_loaded('gd') && file_exists($logoPath))
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
        : null;
@endphp

@if($isPdf)
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>SUHAY - {{ $report['sections'][0]['title'] }}</title>

    <style>
        @@page { margin: 40px 36px 55px 36px; }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10px;
            color: #1f2937;
        }

        table { width: 100%; border-collapse: collapse; }

        .brand { margin-bottom: 10px; }
        .brand td { vertical-align: middle; }
        .brand .logo-cell { width: 120px; padding-right: 16px; }
        .brand .logo-cell img { width: 110px; height: auto; }
        .brand .text-cell {
            border-left: 1px solid #9ca3af;
            padding-left: 18px;
        }
        .brand .reports {
            font-size: 24px;
            font-weight: bold;
            letter-spacing: 5px;
            color: #0e243a;
        }
        .brand .tagline {
            font-size: 8.5px;
            color: #6b7280;
            margin-top: 3px;
        }
        .brand-rule {
            border-top: 2px solid #d39a11;
            margin: 6px 0 12px 0;
        }

        .info-title { font-size: 16px; font-weight: bold; color: #0e243a; }
        .info-ngo   { font-size: 11px; font-weight: bold; color: #d39a11; margin-top: 2px; }
        .info-meta  { font-size: 8.5px; color: #6b7280; margin-top: 5px; }

        .chips { margin-top: 12px; }
        .chips td {
            border: 1px solid #e5e7eb;
            background: #f9fafb;
            padding: 7px 10px;
        }
        .chips .label { font-size: 8.5px; color: #6b7280; }
        .chips .value { font-size: 13px; font-weight: bold; color: #0e243a; margin-top: 2px; }

        .sub { font-size: 8.5px; color: #9ca3af; margin: 8px 0 0 0; }

        .data { margin-top: 10px; }
        .data th {
            background: #0e243a;
            color: #ffffff;
            font-size: 9px;
            text-align: left;
            padding: 5px 6px;
        }
        .data td {
            padding: 5px 6px;
            border-bottom: 1px solid #e5e7eb;
            font-size: 9px;
        }
        .data tr:nth-child(even) td { background: #f9fafb; }
        .data thead { display: table-header-group; }
        .data tr    { page-break-inside: avoid; }

        .right { text-align: right; }
        .empty { text-align: center; color: #9ca3af; padding: 10px; }

        .footer {
            position: fixed;
            bottom: -35px;
            left: 0;
            right: 0;
            font-size: 8px;
            color: #9ca3af;
            text-align: center;
            border-top: 1px solid #e5e7eb;
            padding-top: 5px;
        }
    </style>
</head>
<body>

    @php $section = $report['sections'][0]; @endphp

    <div class="footer">
        SUHAY · {{ $ngoName }} · {{ $section['title'] }} · Generated {{ $generatedAt }}
    </div>

    <table class="brand">
        <tr>
            <td class="logo-cell">
                @if($logoData)
                    <img src="{{ $logoData }}" alt="SUHAY">
                @else
                    <div style="font-size:20px; font-weight:bold; color:#0e243a;">SUHAY</div>
                @endif
            </td>
            <td class="text-cell">
                <div class="reports">REPORTS</div>
                <div class="tagline">{{ $roleLabel }}</div>
            </td>
        </tr>
    </table>

    <div class="brand-rule"></div>

    <div class="info-title">{{ $section['title'] }}</div>
    <div class="info-ngo">{{ $ngoName }}</div>
    <div class="info-meta">
        Period: {{ $periodLabel }} &nbsp;|&nbsp;
        Prepared by: {{ $userName }} &nbsp;|&nbsp;
        Generated: {{ $generatedAt }}
    </div>

    @if(!empty($section['stats']))
        <table class="chips">
            <tr>
                @foreach($section['stats'] as $stat)
                    <td>
                        <div class="label">{{ $stat[0] }}</div>
                        <div class="value">{{ $stat[1] }}</div>
                    </td>
                @endforeach
            </tr>
        </table>
    @endif

    @if(!empty($section['subtitle']))
        <div class="sub">{{ $section['subtitle'] }}</div>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach($section['columns'] as $i => $col)
                    <th class="{{ in_array($i, $section['right']) ? 'right' : '' }}">{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($section['rows'] as $row)
                <tr>
                    @foreach($row as $i => $cell)
                        @php
                            $text = is_array($cell) ? $cell['text'] : $cell;
                            $tone = is_array($cell) ? ($cell['tone'] ?? null) : null;
                        @endphp
                        <td class="{{ in_array($i, $section['right']) ? 'right' : '' }}"
                            @if($tone) style="color: {{ $tonePdf[$tone] }}; font-weight: bold;" @endif>
                            {{ $text }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="empty" colspan="{{ count($section['columns']) }}">
                        No data for this period.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

</body>
</html>

@else
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>SUHAY - Reports</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css"
    >

    <script src="https://cdn.tailwindcss.com"></script>

    <style>
        body { font-family: 'Poppins', sans-serif; }

        .report-scroll::-webkit-scrollbar { width: 8px; height: 8px; }
        .report-scroll::-webkit-scrollbar-thumb { background: #d1d5db; border-radius: 9999px; }

        .toast {
            transition: opacity 0.3s ease, transform 0.3s ease;
        }
        .toast-hidden {
            opacity: 0;
            transform: translateY(12px);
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

        .flatpickr-months .flatpickr-prev-month,
        .flatpickr-months .flatpickr-next-month {
            top: 8px;
            padding: 8px 12px;
            color: #0e243a;
            fill: #0e243a;
        }
        .flatpickr-months .flatpickr-prev-month:hover svg,
        .flatpickr-months .flatpickr-next-month:hover svg { fill: #d39a11; }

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

        .date-input {
            width: 11rem;
            background: #ffffff;
            cursor: pointer;
        }
    </style>
</head>

<body class="bg-gray-200">

<div class="flex">

    @include('components.nav')

    <div class="flex-1 p-8 min-w-0">

        @include('components.header', ['title' => 'Reports'])

        <div class="bg-[#0e243a] text-white rounded-2xl p-6 mb-6">
            <p class="text-sm text-gray-300">{{ $roleLabel }} Report</p>
            <h2 class="text-2xl font-bold mt-1">{{ $report['title'] }}</h2>
            <p class="text-sm text-gray-300 mt-2">{{ $report['subtitle'] }}</p>
            <p class="text-xs text-[#f2c94c] mt-3">
                {{ $ngoName }} · Period: <span id="periodLabel">{{ $periodLabel }}</span>
            </p>
        </div>

        @if($showFilter)
            <form
                id="reportFilter"
                method="GET"
                action="{{ url('/sm-reports') }}"
                class="bg-white rounded-2xl shadow-sm p-5 mb-6 flex flex-wrap items-end gap-4"
            >
                <div>
                    <label class="block text-xs text-gray-500 mb-1">From</label>
                    <input
                        type="text" id="fromDate" name="from" value="{{ $from }}"
                        placeholder="mm/dd/yyyy" autocomplete="off"
                    >
                </div>

                <div>
                    <label class="block text-xs text-gray-500 mb-1">To</label>
                    <input
                        type="text" id="toDate" name="to" value="{{ $to }}"
                        placeholder="mm/dd/yyyy" autocomplete="off"
                    >
                </div>

                <button
                    type="submit"
                    class="px-6 py-2 bg-[#0e243a] text-yellow-400
                           rounded-full text-sm font-semibold hover:opacity-90"
                >
                    Apply
                </button>

                <button
                    type="button"
                    id="resetBtn"
                    class="px-6 py-2 bg-gray-300 rounded-full
                           text-sm font-semibold hover:bg-gray-400"
                >
                    Reset
                </button>
            </form>
        @endif

        <div id="reportCards" class="grid grid-cols-1 xl:grid-cols-2 gap-6">

            @foreach($report['sections'] as $section)
                <div class="bg-white rounded-2xl shadow-sm p-6 flex flex-col
                            {{ $loop->last && $loop->count % 2 === 1 ? 'xl:col-span-2' : '' }}">

                    <div class="flex justify-between items-start gap-4">
                        <div>
                            <h2 class="text-lg font-bold text-[#0e243a]">{{ $section['title'] }}</h2>

                            @if(!empty($section['subtitle']))
                                <p class="text-sm text-gray-400">{{ $section['subtitle'] }}</p>
                            @endif
                        </div>

                        <div class="flex flex-shrink-0 flex-wrap justify-end gap-2">
                            <a
                                href="{{ url('/sm-reports/download') . '?' . http_build_query($dateQuery + ['section' => $section['key']]) }}"
                                data-label="PDF"
                                class="download-btn px-5 py-2 bg-[#d39a11] text-white
                                       rounded-full text-sm font-semibold hover:opacity-90"
                            >
                                Download PDF
                            </a>

                            <a
                                href="{{ url('/sm-reports/download-excel') . '?' . http_build_query($dateQuery + ['section' => $section['key']]) }}"
                                data-label="Excel"
                                class="download-btn px-5 py-2 bg-green-700 text-white
                                       rounded-full text-sm font-semibold hover:opacity-90"
                            >
                                Download Excel
                            </a>
                        </div>
                    </div>

                    @if(!empty($section['stats']))
                        <div class="flex flex-wrap gap-3 mt-4">
                            @foreach($section['stats'] as $stat)
                                <div class="bg-gray-100 rounded-xl px-4 py-2">
                                    <p class="text-[11px] text-gray-500">{{ $stat[0] }}</p>
                                    <p class="text-base font-bold text-[#0e243a]">{{ $stat[1] }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="report-scroll overflow-auto max-h-80 mt-4 border border-gray-100 rounded-xl">
                        <table class="w-full text-sm">
                            <thead class="sticky top-0 bg-[#0e243a] text-white">
                                <tr>
                                    @foreach($section['columns'] as $i => $col)
                                        <th class="py-2 px-3 font-semibold whitespace-nowrap
                                            {{ in_array($i, $section['right']) ? 'text-right' : 'text-left' }}">
                                            {{ $col }}
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>

                            <tbody>
                                @forelse($section['rows'] as $row)
                                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                                        @foreach($row as $i => $cell)
                                            @php
                                                $text = is_array($cell) ? $cell['text'] : $cell;
                                                $tone = is_array($cell) ? ($cell['tone'] ?? null) : null;
                                            @endphp
                                            <td class="py-2 px-3 text-[#0e243a]
                                                {{ in_array($i, $section['right']) ? 'text-right whitespace-nowrap' : '' }}
                                                {{ $tone ? $toneScreen[$tone] : '' }}">
                                                {{ $text }}
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr>
                                        <td
                                            colspan="{{ count($section['columns']) }}"
                                            class="py-8 text-center text-gray-400"
                                        >
                                            No data for this period.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <p class="text-xs text-gray-400 mt-3">
                        {{ count($section['rows']) }} record(s)
                    </p>

                </div>
            @endforeach

        </div>

    </div>

</div>

<div id="loadingModal"
     class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-3xl p-12 w-[480px] max-w-[92vw] text-center shadow-lg">
        <div class="mx-auto mb-6 w-24 h-24 rounded-full border-[6px] border-gray-200
                    border-t-[#d39a11] animate-spin"></div>
        <h2 class="text-2xl font-bold text-[#0e243a]">Loading report...</h2>
        <p class="text-base text-gray-500 mt-3">Applying your date range, please wait.</p>
    </div>
</div>

<div id="toastContainer"
     class="fixed bottom-6 right-6 z-50 flex flex-col gap-3 pointer-events-none"></div>

@include('components.logout-modal')

<script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js"></script>

<script>
    (function () {
        const baseUrl       = "{{ url('/sm-reports') }}";
        const loadingModal   = document.getElementById('loadingModal');
        const toastContainer = document.getElementById('toastContainer');

        function show(modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function hide(modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));

        const form = document.getElementById('reportFilter');
        let fromPicker = null;
        let toPicker   = null;

        if (form && window.flatpickr) {
            const common = {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'm/d/Y',
                altInputClass: 'date-input border border-gray-300 rounded-lg px-3 py-2 text-sm',
                disableMobile: true,
                allowInput: false,
                monthSelectorType: 'dropdown'
            };

            fromPicker = flatpickr('#fromDate', {
                ...common,
                onChange: function (selectedDates) {
                    toPicker.set('minDate', selectedDates[0] || null);
                }
            });

            toPicker = flatpickr('#toDate', {
                ...common,
                onChange: function (selectedDates) {
                    fromPicker.set('maxDate', selectedDates[0] || null);
                }
            });

            const fromVal = document.getElementById('fromDate').value;
            const toVal   = document.getElementById('toDate').value;
            if (fromVal) toPicker.set('minDate', fromVal);
            if (toVal)   fromPicker.set('maxDate', toVal);
        }

        async function loadReport(url) {
            show(loadingModal);

            try {
                const [res] = await Promise.all([
                    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }),
                    sleep(900)
                ]);

                if (!res.ok) throw new Error('Request failed');

                const html = await res.text();
                const doc  = new DOMParser().parseFromString(html, 'text/html');

                document.getElementById('reportCards').innerHTML =
                    doc.getElementById('reportCards').innerHTML;

                document.getElementById('periodLabel').textContent =
                    doc.getElementById('periodLabel').textContent;

                history.replaceState(null, '', url);
            } catch (e) {
                alert('Something went wrong while loading the report. Please try again.');
            } finally {
                hide(loadingModal);
            }
        }

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();

                const from = document.getElementById('fromDate').value;
                const to   = document.getElementById('toDate').value;

                if (from && to && from > to) {
                    alert('"From" date must not be later than "To" date.');
                    return;
                }

                const params = new URLSearchParams();
                if (from) params.set('from', from);
                if (to)   params.set('to', to);

                const qs = params.toString();
                loadReport(qs ? baseUrl + '?' + qs : baseUrl);
            });

            document.getElementById('resetBtn').addEventListener('click', function () {
                if (fromPicker) {
                    fromPicker.clear();
                    fromPicker.set('maxDate', null);
                }
                if (toPicker) {
                    toPicker.clear();
                    toPicker.set('minDate', null);
                }
                loadReport(baseUrl);
            });
        }

        function showToast(title, message, isError = false) {
            const toast = document.createElement('div');
            toast.className =
                'toast toast-hidden pointer-events-auto flex items-start gap-3 bg-white rounded-2xl shadow-lg ' +
                'border-l-4 px-5 py-4 w-[340px] max-w-[90vw] ' +
                (isError ? 'border-red-500' : 'border-[#d39a11]');

            const icon = document.createElement('div');
            icon.className =
                'flex-shrink-0 w-9 h-9 rounded-full flex items-center justify-center ' +
                (isError ? 'bg-red-100 text-red-600' : 'bg-[#0e243a] text-[#f2c94c]');
            icon.innerHTML = isError
                ? '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><path d="M12 7v6"/><path d="M12 17h.01"/></svg>'
                : '<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v11"/><path d="M7 10l5 5 5-5"/><path d="M4 19h16"/></svg>';

            const text = document.createElement('div');

            const titleEl = document.createElement('p');
            titleEl.className = 'text-sm font-bold text-[#0e243a]';
            titleEl.textContent = title;

            const messageEl = document.createElement('p');
            messageEl.className = 'text-xs text-gray-500 mt-1';
            messageEl.textContent = message;

            text.appendChild(titleEl);
            text.appendChild(messageEl);
            toast.appendChild(icon);
            toast.appendChild(text);
            toastContainer.appendChild(toast);

            requestAnimationFrame(() => toast.classList.remove('toast-hidden'));

            setTimeout(() => {
                toast.classList.add('toast-hidden');
                setTimeout(() => toast.remove(), 300);
            }, isError ? 5000 : 2500);
        }

        document.addEventListener('click', async function (e) {
            const btn = e.target.closest('.download-btn');
            if (!btn) return;

            e.preventDefault();
            if (btn.dataset.busy === '1') return;
            btn.dataset.busy = '1';
            btn.classList.add('opacity-60', 'cursor-wait');

            const label   = btn.dataset.label || 'PDF';
            const isExcel = label === 'Excel';

            showToast(
                'Downloading ' + label + '...',
                'Your report is being prepared. You can keep using the page.'
            );

            try {
                const res = await fetch(btn.href, { credentials: 'same-origin' });

                const type = res.headers.get('Content-Type') || '';
                const typeOk = isExcel ? type.includes('spreadsheetml') : type.includes('pdf');

                if (!res.ok || !typeOk) {
                    const body = await res.text();
                    console.error(label + ' download failed:', res.status, body.slice(0, 1500));
                    throw new Error('Server responded with status ' + res.status + ' (' + type + ')');
                }

                const blob = await res.blob();

                let fileName = isExcel ? 'SUHAY-report.xlsx' : 'SUHAY-report.pdf';
                const disposition = res.headers.get('Content-Disposition') || '';
                const match = disposition.match(/filename="?([^";]+)"?/i);
                if (match) {
                    try { fileName = decodeURIComponent(match[1]); } catch (_) { fileName = match[1]; }
                }

                const blobUrl = URL.createObjectURL(blob);
                const link    = document.createElement('a');
                link.href     = blobUrl;
                link.download = fileName;
                document.body.appendChild(link);
                link.click();
                link.remove();
                setTimeout(() => URL.revokeObjectURL(blobUrl), 1000);
            } catch (err) {
                showToast(
                    'Could not download the ' + label + ' file',
                    'Please try again. ' + err.message,
                    true
                );
            } finally {
                btn.dataset.busy = '';
                btn.classList.remove('opacity-60', 'cursor-wait');
            }
        });
    })();
</script>

</body>
</html>
@endif