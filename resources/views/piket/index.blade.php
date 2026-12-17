@extends('layouts.app')
@section('title', 'Jadwal Piket GDS')

@section('content')
<div class="w-full px-4 sm:px-6 py-6 space-y-5">

    {{-- Sub-navigasi modul GDS --}}
    <div class="flex border-b border-slate-200 gap-2 overflow-x-auto">
        <a href="/piket" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-[#00175c] text-[#00175c] font-semibold text-sm shrink-0">Lihat Jadwal GDS</a>
        @if($canManagePiket)
            <a href="/piket/manage" class="inline-flex items-center min-h-[42px] px-4 border-b-2 border-transparent text-slate-600 hover:text-slate-900 font-medium text-sm shrink-0">Buat Jadwal GDS</a>
        @endif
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
            <h1 class="text-xl font-bold text-slate-900">Jadwal Piket GDS</h1>
            <p class="text-xs text-slate-600 mt-0.5">
                @if($isDailyMode)
                    @php $d = $displayDays->first(); @endphp
                    Jadwal Harian: <strong>{{ $indoDayNames[$d->dayOfWeek] ?? $d->isoFormat('dddd') }}, {{ $d->format('j') }} {{ $indoShortMonths[$d->month] ?? $d->format('M') }} {{ $d->format('Y') }}</strong>
                @else
                    Jadwal Mingguan: {{ $weekStart->format('j') }} {{ $indoShortMonths[$weekStart->month] ?? $weekStart->format('M') }} – {{ $weekStart->copy()->addDays(4)->format('j') }} {{ $indoShortMonths[$weekStart->copy()->addDays(4)->month] ?? $weekStart->copy()->addDays(4)->format('M') }} {{ $weekStart->format('Y') }}
                @endif
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="/piket/my-schedule" class="inline-flex items-center px-3 py-1.5 border border-slate-300 text-slate-700 hover:bg-slate-50 font-semibold text-xs">
                Jadwal Piketku
            </a>
            @if($canManagePiket)
                <a href="/piket/manage?date={{ $weekStart->toDateString() }}" class="inline-flex items-center px-3 py-1.5 bg-[#00175c] hover:bg-[#001246] text-white font-semibold text-xs">
                    Buat / Atur Jadwal
                </a>
            @endif
        </div>
    </div>

    {{-- Filter Jadwal --}}
    <div class="bg-white border border-slate-300 p-3 space-y-2.5">
        <div class="flex flex-wrap items-center gap-1.5">
            <a href="/piket?{{ http_build_query(array_merge(request()->except('date'), ['date' => $weekStart->copy()->subWeek()->toDateString()])) }}"
               class="px-2.5 py-1 text-xs font-semibold border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100">
                &larr; Minggu Lalu
            </a>
            <a href="/piket?{{ http_build_query(array_merge(request()->except('date'), ['date' => $today->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->toDateString()])) }}"
               class="px-2.5 py-1 text-xs font-semibold border border-slate-400 bg-slate-100 text-slate-800">
                Minggu Ini
            </a>
            <a href="/piket?{{ http_build_query(array_merge(request()->except('date'), ['date' => $weekStart->copy()->addWeek()->toDateString()])) }}"
               class="px-2.5 py-1 text-xs font-semibold border border-slate-300 bg-slate-50 text-slate-700 hover:bg-slate-100">
                Minggu Depan &rarr;
            </a>
        </div>

        <form method="GET" action="/piket" class="grid grid-cols-2 sm:grid-cols-5 gap-2 pt-2 border-t border-slate-200">
            <input type="hidden" name="date" value="{{ $weekStart->toDateString() }}">

            <select name="day" onchange="this.form.submit()" class="w-full px-2 py-1.5 text-xs border border-slate-300 bg-white">
                <option value="all" {{ $dayFilter === 'all' ? 'selected' : '' }}>Semua Hari (Mingguan)</option>
                @foreach($allWeekDays as $d)
                    <option value="{{ $d->toDateString() }}" {{ $dayFilter === $d->toDateString() ? 'selected' : '' }}>
                        {{ $indoDayNames[$d->dayOfWeek] ?? $d->isoFormat('dddd') }} ({{ $d->format('j') }} {{ $indoShortMonths[$d->month] ?? $d->format('M') }})
                    </option>
                @endforeach
            </select>

            <select name="angkatan" onchange="this.form.submit()" class="w-full px-2 py-1.5 text-xs border border-slate-300 bg-white">
                <option value="all" {{ $angkatanFilter === 'all' ? 'selected' : '' }}>Semua Angkatan</option>
                @foreach($angkatanOptions as $angk)
                    <option value="{{ $angk->nomor }}" {{ (string)$angkatanFilter === (string)$angk->nomor ? 'selected' : '' }}>Angkatan {{ $angk->nomor }}</option>
                @endforeach
            </select>

            <select name="jobdesk" onchange="this.form.submit()" class="w-full px-2 py-1.5 text-xs border border-slate-300 bg-white">
                <option value="all" {{ $jobdeskFilter === 'all' ? 'selected' : '' }}>Semua Jobdesk</option>
                @foreach($jobdeskOptions as $jd)
                    <option value="{{ $jd }}" {{ $jobdeskFilter === $jd ? 'selected' : '' }}>{{ $jd }}</option>
                @endforeach
            </select>

            <input type="text" name="q" value="{{ $searchFilter }}" placeholder="Cari nama / divisi..."
                   class="w-full px-2 py-1.5 text-xs border border-slate-300 bg-white">

            <div class="flex items-center gap-1.5">
                <button type="submit" class="px-3 py-1.5 text-xs font-semibold bg-slate-800 text-white hover:bg-slate-900">
                    Filter
                </button>
                @if($isFiltered || $dayFilter !== 'all')
                    <a href="/piket?date={{ $weekStart->toDateString() }}" class="px-2.5 py-1.5 text-xs font-semibold bg-slate-100 border border-slate-300 text-slate-700 hover:bg-slate-200">
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    @if($isDailyMode)
        {{-- MODE HARIAN: 2 TABEL (GERBANG DEPAN di atas, GERBANG BELAKANG di bawah) dengan kolom: No | Jobdesk | Nama --}}
        <div class="space-y-2">
            <h2 class="text-sm font-bold text-slate-800">1. Gerbang Depan &amp; Parkiran ({{ $dailyFrontRows->count() }} Petugas)</h2>
            <table class="w-full table-fixed border-collapse border border-slate-300 text-xs text-left bg-white">
                <thead>
                    <tr class="bg-slate-100 text-slate-800">
                        <th class="w-10 py-2 px-2 text-center border border-slate-300 font-bold">No</th>
                        <th class="w-[42%] py-2 px-3 border border-slate-300 font-bold">Jobdesk</th>
                        <th class="py-2 px-3 border border-slate-300 font-bold">Nama</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailyFrontRows as $i => $row)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-2 text-center text-slate-600 border border-slate-300">{{ $i + 1 }}</td>
                            <td class="py-2 px-3 border border-slate-300 bg-slate-100/70 font-semibold text-slate-800">
                                {{ $row->jobdesk }}
                                @if($row->penempatan === 'Parkiran')
                                    <span class="text-[11px] font-normal text-slate-500">(Parkiran)</span>
                                @endif
                            </td>
                            <td class="py-2 px-3 border border-slate-300 text-slate-900 font-medium">
                                {{ $row->user?->name ?? '-' }}
                                <span class="text-[11px] text-slate-500">({{ $row->user?->divisi_label ?? 'OSIS' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-slate-500 border border-slate-300">Belum ada petugas Gerbang Depan pada hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="space-y-2">
            <h2 class="text-sm font-bold text-slate-800">2. Gerbang Belakang ({{ $dailyBackRows->count() }} Petugas)</h2>
            <table class="w-full table-fixed border-collapse border border-slate-300 text-xs text-left bg-white">
                <thead>
                    <tr class="bg-slate-100 text-slate-800">
                        <th class="w-10 py-2 px-2 text-center border border-slate-300 font-bold">No</th>
                        <th class="w-[42%] py-2 px-3 border border-slate-300 font-bold">Jobdesk</th>
                        <th class="py-2 px-3 border border-slate-300 font-bold">Nama</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailyBackRows as $i => $row)
                        <tr class="hover:bg-slate-50">
                            <td class="py-2 px-2 text-center text-slate-600 border border-slate-300">{{ $i + 1 }}</td>
                            <td class="py-2 px-3 border border-slate-300 bg-slate-100/70 font-semibold text-slate-800">{{ $row->jobdesk }}</td>
                            <td class="py-2 px-3 border border-slate-300 text-slate-900 font-medium">
                                {{ $row->user?->name ?? '-' }}
                                <span class="text-[11px] text-slate-500">({{ $row->user?->divisi_label ?? 'OSIS' }})</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="py-6 text-center text-slate-500 border border-slate-300">Belum ada petugas Gerbang Belakang pada hari ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

    @else
        {{-- MODE MINGGUAN: 2 TABEL (GERBANG DEPAN di atas, GERBANG BELAKANG di bawah) --}}
        @php
            $sections = [
                ['title' => '1. Gerbang Depan & Parkiran', 'members' => $frontMembers, 'places' => ['Gerbang Depan', 'Parkiran']],
                ['title' => '2. Gerbang Belakang', 'members' => $backMembers, 'places' => ['Gerbang Belakang']],
            ];
        @endphp

        @foreach($sections as $sec)
            <div class="space-y-2">
                <h2 class="text-sm font-bold text-slate-800">{{ $sec['title'] }} ({{ $sec['members']->count() }} Petugas Minggu Ini)</h2>
                <table class="w-full table-fixed border-collapse border border-slate-300 text-[11px] text-left bg-white">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800">
                            <th class="w-9 py-2 px-1.5 text-center border border-slate-300 font-bold">No</th>
                            <th class="w-[175px] py-2 px-2 border border-slate-300 font-bold">Nama</th>
                            @foreach($displayDays as $day)
                                <th class="py-1.5 px-1.5 text-center border border-slate-300">
                                    <div class="font-bold text-slate-900 leading-tight">
                                        {{ $indoDayNames[$day->dayOfWeek] ?? $day->isoFormat('dddd') }}
                                    </div>
                                    <div class="text-[10.5px] font-normal text-slate-600 leading-tight mt-0.5">
                                        {{ $day->format('j') }} {{ $indoShortMonths[$day->month] ?? $day->format('M') }}
                                    </div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sec['members'] as $idx => $member)
                            <tr>
                                <td class="py-1.5 px-1 text-center text-slate-500 border border-slate-300">{{ $idx + 1 }}</td>
                                <td class="py-1.5 px-2 border border-slate-300 truncate" title="{{ $member->name }}">
                                    <div class="font-semibold text-slate-900 truncate">{{ $member->name }}</div>
                                    <div class="text-[10px] text-slate-500 truncate">
                                        {{ $member->divisi_label }}{{ $member->angkatan ? ' · Angk. ' . $member->angkatan->nomor : '' }}
                                    </div>
                                </td>
                                @foreach($displayDays as $day)
                                    @php
                                        $dStr = $day->toDateString();
                                        $defs = $daySlotDefs[$dStr] ?? [];
                                        $selectedKey = $memberAssignments[(int) $member->id][$dStr] ?? '';
                                        $selectedDef = $selectedKey ? collect($defs)->firstWhere('key', $selectedKey) : null;
                                        $showCell = $selectedDef && in_array($selectedDef['penempatan'], $sec['places'], true);
                                        if ($showCell && $jobdeskFilter !== 'all' && $jobdeskFilter !== 'scheduled' && $selectedDef['jobdesk'] !== $jobdeskFilter) {
                                            $showCell = false;
                                        }
                                    @endphp
                                    <td class="py-1.5 px-1.5 border border-slate-300 align-middle {{ $showCell ? 'bg-slate-100 text-slate-800' : 'bg-white' }}">
                                        @if($showCell)
                                            <div class="font-semibold text-slate-800 truncate leading-tight" title="{{ $selectedDef['jobdesk'] }}">
                                                {{ $selectedDef['jobdesk'] }}
                                            </div>
                                            @if($selectedDef['penempatan'] === 'Parkiran')
                                                <div class="text-[9.5px] text-slate-500 leading-tight">Parkiran</div>
                                            @endif
                                        @else
                                            <span class="text-slate-300 block text-center">-</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 2 + $displayDays->count() }}" class="py-6 text-center text-slate-500 border border-slate-300">
                                    Belum ada jadwal untuk bagian ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
</div>
@endsection
