@extends('layouts.app')
@section('title', 'Buat Jadwal Piket GDS')

@section('content')
<div class="w-full px-4 sm:px-6 py-6 space-y-4">

    {{-- Sub-navigasi modul GDS --}}
    <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <a href="/piket" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Lihat Jadwal GDS</a>
        <a href="/piket/manage" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-[#00175c] text-[#00175c] font-semibold text-sm shrink-0">Buat Jadwal GDS</a>
        @if(Auth::user()->canWriteAbsensiGds())
            <a href="/piket/absensi" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Absensi GDS</a>
        @endif
        @if(Auth::user()->canWritePelanggaranGds())
            <a href="/piket/pelanggaran" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Pelanggaran Siswa</a>
        @endif
    </div>

    {{-- Header --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Pembuatan Jadwal Piket GDS</h1>
            <p class="text-xs text-slate-600 mt-0.5">
                Minggu {{ $weekStart->format('d M Y') }} – {{ $weekStart->copy()->addDays(4)->format('d M Y') }} &bull;
                Pilih dropdown pada kolom hari atau klik <strong>Randomize Jadwal</strong>. (Pak Rizal &amp; akun nonaktif dikecualikan)
            </p>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            <a href="/piket/manage?date={{ $weekStart->copy()->subWeek()->toDateString() }}"
               class="px-2.5 py-1.5 text-xs font-semibold border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100">
                &larr; Minggu Lalu
            </a>
            <a href="/piket/manage?date={{ $today->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString() }}"
               class="px-2.5 py-1.5 text-xs font-semibold border border-[#00175c] bg-[#00175c]/5 text-[#00175c]">
                Minggu Ini
            </a>
            <a href="/piket/manage?date={{ $weekStart->copy()->addWeek()->toDateString() }}"
               class="px-2.5 py-1.5 text-xs font-semibold border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100">
                Minggu Depan &rarr;
            </a>
        </div>
    </div>

    {{-- Form Matriks Jadwal GDS --}}
    <form method="POST" action="/piket/matrix" id="matrixForm" class="space-y-3">
        @csrf
        <input type="hidden" name="week_start" value="{{ $weekStart->toDateString() }}">
        <input type="hidden" name="is_filtered" value="0">
        <input type="hidden" name="matrix_json" id="matrixJsonInput" value="">
        <input type="hidden" name="visible_user_ids_json" value="{{ $activeMembers->pluck('id')->values()->toJson() }}">

        @foreach($allWeekDays as $d)
            <input type="hidden" name="dates[]" value="{{ $d->toDateString() }}">
        @endforeach

        {{-- Action Bar + Kuota Per Hari --}}
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 bg-slate-50 border border-slate-300 p-3">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-1.5" id="dailyCounters">
                    @foreach($allWeekDays as $d)
                        @php
                            $dStr = $d->toDateString();
                            $target = $d->dayOfWeek === \Carbon\Carbon::TUESDAY ? 23 : 36;
                        @endphp
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-white border border-slate-300 text-[11px]"
                              data-day-counter="{{ $dStr }}" data-target="{{ $target }}">
                            <strong>{{ $d->isoFormat('ddd') }}:</strong>
                            <span class="counter-val font-bold text-[#00175c]">0</span>/{{ $target }}
                        </span>
                    @endforeach
                </div>
                <p class="text-[11px] text-amber-800">
                    <strong>Selasa:</strong> khusus Tas, Pengawas Tas, &amp; Pencatat Tas (atribut ditangani DA).
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <button type="button" onclick="randomizeMatrix()"
                        class="px-3 py-1.5 text-xs font-semibold bg-blue-600 text-white hover:bg-blue-700">
                    Randomize Jadwal
                </button>
                <button type="button" onclick="clearMatrix()"
                        class="px-3 py-1.5 text-xs font-semibold bg-slate-200 border border-slate-300 text-slate-700 hover:bg-slate-300">
                    Kosongkan
                </button>
                <button type="submit"
                        class="px-4 py-1.5 text-xs font-semibold bg-[#00175c] text-white hover:bg-[#001246]">
                    Simpan Jadwal
                </button>
            </div>
        </div>

        {{-- Tabel Matriks Kotak Pas Layar --}}
        <div class="bg-white">
            <table class="w-full table-fixed border-collapse border border-slate-300 text-[11px] text-left">
                <thead>
                    <tr class="bg-slate-100 text-slate-800">
                        <th class="w-9 py-2 px-1.5 text-center border border-slate-300 font-bold">No</th>
                        <th class="w-[175px] py-2 px-2 border border-slate-300 font-bold">Nama Anggota</th>
                        @foreach($allWeekDays as $day)
                            @php $isTue = $day->dayOfWeek === \Carbon\Carbon::TUESDAY; @endphp
                            <th class="py-1.5 px-1.5 text-center border border-slate-300">
                                <div class="font-bold text-slate-900 leading-tight">
                                    {{ $indoDayNames[$day->dayOfWeek] ?? $day->isoFormat('dddd') }}
                                    @if($isTue)
                                        <span class="ml-1 px-1 py-0.5 text-[9px] bg-amber-200 text-amber-900 font-bold">Tas+DA</span>
                                    @endif
                                </div>
                                <div class="text-[10.5px] font-normal text-slate-600 leading-tight mt-0.5">
                                    {{ $day->format('j') }} {{ $indoShortMonths[$day->month] ?? $day->format('M') }}
                                </div>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($activeMembers as $idx => $member)
                        <tr class="hover:bg-slate-50">
                            <td class="py-1.5 px-1 text-center text-slate-500 border border-slate-300">{{ $idx + 1 }}</td>
                            <td class="py-1.5 px-2 border border-slate-300 truncate" title="{{ $member->name }}">
                                <div class="font-semibold text-slate-900 truncate">{{ $member->name }}</div>
                                <div class="text-[10px] text-slate-500 truncate">
                                    {{ $member->divisi_label }}{{ $member->jenis_kelamin ? ' · ' . $member->jenis_kelamin : '' }}
                                </div>
                            </td>

                            @foreach($allWeekDays as $day)
                                @php
                                    $dStr = $day->toDateString();
                                    $defs = $daySlotDefs[$dStr] ?? [];
                                    $selectedKey = $memberAssignments[(int) $member->id][$dStr] ?? '';
                                @endphp
                                <td class="p-1 border border-slate-300 align-middle">
                                    <select data-date="{{ $dStr }}"
                                            data-user-id="{{ $member->id }}"
                                            data-bidang="{{ (int) $member->bidang }}"
                                            data-jk="{{ $member->jenis_kelamin ?? '' }}"
                                            onchange="onSlotChange(this)"
                                            class="matrix-select w-full px-1 py-1 text-[10.5px] border transition-colors {{ $selectedKey ? 'border-[#00175c] bg-[#00175c]/5 font-semibold text-[#00175c]' : 'border-slate-200 bg-white text-slate-500' }}">
                                        <option value="">-</option>
                                        @foreach($defs as $def)
                                            @php
                                                $eligible = match ($def['pool']) {
                                                    'sekbid5' => (int) $member->bidang === 5,
                                                    'sekbid2' => (int) $member->bidang === 2,
                                                    'pria'    => $member->jenis_kelamin === 'L',
                                                    'wanita'  => $member->jenis_kelamin === 'P',
                                                    default   => true,
                                                };
                                            @endphp
                                            @if($eligible)
                                                <option value="{{ $def['key'] }}" {{ $selectedKey === $def['key'] ? 'selected' : '' }}>
                                                    {{ $def['jobdesk'] }} ({{ $def['penempatan'] === 'Gerbang Depan' ? 'Depan' : ($def['penempatan'] === 'Gerbang Belakang' ? 'Belakang' : $def['penempatan']) }})
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>
</div>

<script>
const daySlotDefs = @json($daySlotDefs);

function onSlotChange(selectEl) {
    if (selectEl.value) {
        selectEl.classList.remove('border-slate-200', 'bg-white', 'text-slate-500');
        selectEl.classList.add('border-[#00175c]', 'bg-[#00175c]/5', 'font-semibold', 'text-[#00175c]');
    } else {
        selectEl.classList.remove('border-[#00175c]', 'bg-[#00175c]/5', 'font-semibold', 'text-[#00175c]');
        selectEl.classList.add('border-slate-200', 'bg-white', 'text-slate-500');
    }
    updateDailyCounters();
}

function updateDailyCounters() {
    document.querySelectorAll('[data-day-counter]').forEach(badge => {
        const dateStr = badge.dataset.dayCounter;
        const selects = document.querySelectorAll(`.matrix-select[data-date="${dateStr}"]`);
        let count = 0;
        selects.forEach(s => { if (s.value) count++; });
        const valEl = badge.querySelector('.counter-val');
        if (valEl) valEl.textContent = count;
    });
}

function clearMatrix() {
    document.querySelectorAll('.matrix-select').forEach(sel => {
        sel.value = '';
        onSlotChange(sel);
    });
}

function shuffleArray(arr) {
    const copy = arr.slice();
    for (let i = copy.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [copy[i], copy[j]] = [copy[j], copy[i]];
    }
    return copy;
}

function randomizeMatrix() {
    const dates = [...new Set(Array.from(document.querySelectorAll('.matrix-select')).map(s => s.dataset.date))];

    dates.forEach(dateStr => {
        const selects = Array.from(document.querySelectorAll(`.matrix-select[data-date="${dateStr}"]`));
        selects.forEach(s => { s.value = ''; onSlotChange(s); });

        const defs = daySlotDefs[dateStr] || [];
        const priorityOrder = { sekbid5: 1, sekbid2: 2, pria: 3, wanita: 4, all: 5 };
        const orderedDefs = defs.slice().sort((a, b) => (priorityOrder[a.pool] || 9) - (priorityOrder[b.pool] || 9));

        const assignedUsers = new Set();

        orderedDefs.forEach(def => {
            const eligibleSelects = shuffleArray(selects.filter(sel => {
                if (assignedUsers.has(sel.dataset.userId)) return false;
                return Array.from(sel.options).some(opt => opt.value === def.key);
            }));

            let filled = 0;
            for (const sel of eligibleSelects) {
                if (filled >= def.count) break;
                sel.value = def.key;
                assignedUsers.add(sel.dataset.userId);
                onSlotChange(sel);
                filled++;
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    updateDailyCounters();
    const form = document.getElementById('matrixForm');
    if (form) {
        form.addEventListener('submit', () => {
            const payload = {};
            document.querySelectorAll('.matrix-select').forEach(sel => {
                if (sel.value) {
                    const d = sel.dataset.date;
                    const uid = sel.dataset.userId;
                    if (!payload[d]) payload[d] = {};
                    payload[d][uid] = sel.value;
                }
            });
            document.getElementById('matrixJsonInput').value = JSON.stringify(payload);
        });
    }
});
</script>
@endsection
