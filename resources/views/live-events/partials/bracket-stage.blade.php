@php
    $canManage = $canManageEvent ?? (Auth::check() && Auth::user()->canManageEvent($event));
@endphp

{{-- 1. KLASEMEN & JADWAL LIGA (ROUND ROBIN) --}}
@if($bracketFormat === 'round_robin')
    <div class="space-y-6">
        <div class="border border-slate-200 rounded overflow-hidden">
            <div class="bg-[#00175c] text-white px-4 py-2.5 flex items-center justify-between">
                <span class="text-xs font-extrabold uppercase tracking-wider">Klasemen Liga / Round Robin</span>
                <span class="text-[11px] text-blue-200">Menang 3 Poin &bull; Seri 1 Poin</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3 w-10">#</th>
                            <th class="py-2.5 px-3">Tim / Peserta</th>
                            <th class="py-2.5 px-2 text-center">M</th>
                            <th class="py-2.5 px-2 text-center">Mng</th>
                            <th class="py-2.5 px-2 text-center">S</th>
                            <th class="py-2.5 px-2 text-center">K</th>
                            <th class="py-2.5 px-2 text-center">GM:GK</th>
                            <th class="py-2.5 px-2 text-center">SG</th>
                            <th class="py-2.5 px-3 text-center">Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($leagueStandings as $row)
                            <tr class="{{ $loop->first ? 'bg-[#eff4f9]/70 font-bold' : '' }}">
                                <td class="py-2.5 px-3 font-mono font-bold text-[#00175c]">{{ $loop->iteration }}</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $row['team'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-600">{{ $row['played'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-700">{{ $row['won'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-500">{{ $row['drawn'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-500">{{ $row['lost'] }}</td>
                                <td class="py-2.5 px-2 text-center font-mono text-slate-600">{{ $row['gf'] }}:{{ $row['ga'] }}</td>
                                <td class="py-2.5 px-2 text-center font-mono {{ $row['gd'] > 0 ? 'text-[#00175c] font-bold' : 'text-slate-500' }}">
                                    {{ $row['gd'] > 0 ? '+' . $row['gd'] : $row['gd'] }}
                                </td>
                                <td class="py-2.5 px-3 text-center font-mono font-extrabold text-[#00175c] text-sm">{{ $row['points'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#00175c]">Jadwal &amp; Hasil Pertandingan Per Pekan</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($leagueRounds as $roundNo => $matches)
                    <div class="bg-[#f8fafc] border border-slate-200 rounded p-3 space-y-2.5">
                        <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#00175c] border-b border-slate-200 pb-1.5">
                            Pekan {{ $roundNo }}
                        </p>
                        <div class="space-y-2.5">
                            @foreach($matches as $m)
                                @include('live-events.partials.match-card', ['m' => $m, 'hideConnectors' => true])
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

{{-- 2. SISTEM SWISS --}}
@elseif($bracketFormat === 'swiss')
    <div class="space-y-6">
        <div class="border border-slate-200 rounded overflow-hidden">
            <div class="bg-[#00175c] text-white px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
                <span class="text-xs font-extrabold uppercase tracking-wider">Klasemen Sementara Sistem Swiss</span>
                <span class="text-[11px] text-blue-200">Tiebreaker: Poin &rarr; Selisih Skor &rarr; Buchholz</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                        <tr>
                            <th class="py-2.5 px-3 w-10">#</th>
                            <th class="py-2.5 px-3">Tim / Peserta</th>
                            <th class="py-2.5 px-2 text-center">Main</th>
                            <th class="py-2.5 px-2 text-center">Mng</th>
                            <th class="py-2.5 px-2 text-center">S</th>
                            <th class="py-2.5 px-2 text-center">K</th>
                            <th class="py-2.5 px-2 text-center">Buchholz</th>
                            <th class="py-2.5 px-3 text-center">Poin</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach($swissStandings as $row)
                            <tr class="{{ $loop->iteration <= 2 ? 'bg-[#eff4f9]/60' : '' }}">
                                <td class="py-2.5 px-3 font-mono font-bold text-[#00175c]">{{ $loop->iteration }}</td>
                                <td class="py-2.5 px-3 font-bold text-slate-900">{{ $row['team'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-600">{{ $row['played'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-700">{{ $row['won'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-500">{{ $row['drawn'] }}</td>
                                <td class="py-2.5 px-2 text-center text-slate-500">{{ $row['lost'] }}</td>
                                <td class="py-2.5 px-2 text-center font-mono text-slate-600">{{ $row['buchholz'] }}</td>
                                <td class="py-2.5 px-3 text-center font-mono font-extrabold text-[#00175c] text-sm">{{ $row['points'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#00175c]">Pairing Ronde Swiss</h3>
            @if($canManage)
                <form method="POST" action="{{ route('live-events.bagan.next-swiss', $event->id) }}">
                    @csrf
                    <button type="submit" class="px-3.5 py-2 rounded-sm bg-[#00175c] text-white text-xs font-bold hover:bg-[#0f348c] transition-colors">
                        + Generate Ronde Swiss Berikutnya
                    </button>
                </form>
            @endif
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($swissRounds as $roundNo => $matches)
                <div class="bg-[#f8fafc] border border-slate-200 rounded p-3 space-y-2.5">
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#00175c] border-b border-slate-200 pb-1.5">
                        Ronde Swiss {{ $roundNo }}
                    </p>
                    <div class="space-y-2.5">
                        @foreach($matches as $m)
                            @include('live-events.partials.match-card', ['m' => $m, 'hideConnectors' => true])
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </div>

{{-- 3. FASE GRUP + GUGUR, SINGLE ELIMINATION, DOUBLE ELIMINATION (POHON BAGAN ASLI + GARIS KONEKTOR SVG) --}}
@else
    <div class="space-y-8">
        {{-- FASE GRUP (JIKA ADA) --}}
        @if($bracketFormat === 'group_knockout' && $groupStages->isNotEmpty())
            <div class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#00175c]">Tahap 1: Penyisihan Fase Grup</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Peringkat teratas tiap grup melaju otomatis ke bagan babak gugur di bawah.</p>
                    </div>
                    @if($canManage)
                        <form method="POST" action="{{ route('live-events.bagan.sync-groups', $event->id) }}">
                            @csrf
                            <button type="submit" class="px-3.5 py-2 rounded-sm bg-[#00175c] text-white text-xs font-bold hover:bg-[#0f348c] transition-colors">
                                Sinkronkan Klasemen Grup ke Babak Gugur &rarr;
                            </button>
                        </form>
                    @endif
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    @foreach($groupStages as $grp)
                        <div class="bg-[#f8fafc] border border-slate-200 rounded p-4 space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="px-2.5 py-1 rounded-sm bg-[#00175c] text-white text-xs font-extrabold">{{ $grp['label'] }}</span>
                                <span class="text-[11px] text-slate-500">Top {{ $event->bagan_config['advance_per_group'] ?? 2 }} Lolos</span>
                            </div>

                            <div class="bg-white border border-slate-200 rounded overflow-hidden">
                                <table class="w-full text-[11px] text-left">
                                    <thead class="bg-slate-50 text-slate-500 uppercase text-[10px] border-b border-slate-200">
                                        <tr>
                                            <th class="py-2 px-2.5">#</th>
                                            <th class="py-2 px-2.5">Tim</th>
                                            <th class="py-2 px-1.5 text-center">M</th>
                                            <th class="py-2 px-1.5 text-center">Mng</th>
                                            <th class="py-2 px-1.5 text-center">SG</th>
                                            <th class="py-2 px-2.5 text-center">Poin</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @php $advLimit = (int) ($event->bagan_config['advance_per_group'] ?? 2); @endphp
                                        @foreach($grp['standings'] as $row)
                                            <tr class="{{ $loop->iteration <= $advLimit ? 'bg-[#eff4f9]/70 font-bold' : '' }}">
                                                <td class="py-2 px-2.5 font-mono text-[#00175c]">{{ $loop->iteration }}</td>
                                                <td class="py-2 px-2.5 text-slate-900">{{ $row['team'] }}</td>
                                                <td class="py-2 px-1.5 text-center text-slate-600">{{ $row['played'] }}</td>
                                                <td class="py-2 px-1.5 text-center text-slate-700">{{ $row['won'] }}</td>
                                                <td class="py-2 px-1.5 text-center font-mono text-slate-600">{{ $row['gd'] > 0 ? '+' . $row['gd'] : $row['gd'] }}</td>
                                                <td class="py-2 px-2.5 text-center font-mono font-extrabold text-[#00175c]">{{ $row['points'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <div class="space-y-2">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Pertandingan {{ $grp['label'] }}</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    @foreach($grp['rounds']->flatten() as $gm)
                                        @include('live-events.partials.match-card', ['m' => $gm, 'hideConnectors' => true])
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- VISUAL TREE BRACKET (POHON TURNAMAEN DENGAN GARIS PENGHUBUNG SVG NYATA) --}}
        @if($upperRounds->isNotEmpty())
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-[#00175c]">
                            @if($bracketFormat === 'group_knockout')
                                Tahap 2: Bagan Babak Gugur (Knockout Bracket)
                            @elseif($bracketFormat === 'double_elimination')
                                Bagan Gugur Ganda (Upper Bracket &rarr; Lower Bracket &rarr; Grand Final)
                            @else
                                Bagan Sistem Gugur (Championship Bracket)
                            @endif
                        </h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">Geser ke kanan/kiri bila diperlukan untuk menelusuri seluruh alur pertandingan hingga Final.</p>
                    </div>
                </div>

                @php
                    $firstUpperCount = $upperRounds->first() ? $upperRounds->first()->count() : 1;
                    $upperStageMinH = max(140, $firstUpperCount * 118);
                @endphp

                <div class="bracket-tree-stage bg-[#f4f7fb] border border-slate-200 rounded p-5 overflow-x-auto">
                    <div class="bracket-canvas relative inline-flex items-center gap-12 min-w-full">
                        <svg class="bracket-connectors pointer-events-none absolute top-0 left-0 z-0" aria-hidden="true"></svg>

                        {{-- Jalur Upper Bracket + Lower Bracket --}}
                        <div class="relative z-10 space-y-10">
                            {{-- UPPER / MAIN BRACKET LANES --}}
                            <div class="space-y-2">
                                @if($bracketFormat === 'double_elimination')
                                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-sm bg-[#00175c] text-white text-[10px] font-extrabold uppercase tracking-wider">
                                        Upper Bracket (Jalur Pemenang)
                                    </div>
                                @endif
                                <div class="flex items-stretch gap-12">
                                    @foreach($upperRounds as $roundNo => $matches)
                                        @php $roundTitle = $matches->first()->babak_atau_kategori ?? "Babak {$roundNo}"; @endphp
                                        <div class="flex flex-col shrink-0">
                                            <div class="mb-3 px-3 py-1.5 rounded-sm bg-[#00175c] text-white text-[11px] font-extrabold uppercase tracking-wider text-center">
                                                {{ $roundTitle }}
                                            </div>
                                            <div class="flex-1 flex flex-col justify-around gap-5" style="min-height: {{ $upperStageMinH }}px;">
                                                @foreach($matches as $m)
                                                    @include('live-events.partials.match-card', ['m' => $m])
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- LOWER BRACKET (KHUSUS DOUBLE ELIMINATION) --}}
                            @if($lowerRounds->isNotEmpty())
                                @php
                                    $firstLowerCount = $lowerRounds->first() ? $lowerRounds->first()->count() : 1;
                                    $lowerStageMinH = max(125, $firstLowerCount * 116);
                                @endphp
                                <div class="pt-5 border-t border-dashed border-slate-300 space-y-2">
                                    <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-sm bg-slate-700 text-white text-[10px] font-extrabold uppercase tracking-wider">
                                        Lower Bracket (Kesempatan Kedua)
                                    </div>
                                    <div class="flex items-stretch gap-12">
                                        @foreach($lowerRounds as $roundNo => $matches)
                                            @php $lbTitle = $matches->first()->babak_atau_kategori ?? "LB Ronde {$roundNo}"; @endphp
                                            <div class="flex flex-col shrink-0">
                                                <div class="mb-3 px-3 py-1.5 rounded-sm bg-slate-700 text-white text-[11px] font-extrabold uppercase tracking-wider text-center">
                                                    {{ $lbTitle }}
                                                </div>
                                                <div class="flex-1 flex flex-col justify-around gap-5" style="min-height: {{ $lowerStageMinH }}px;">
                                                    @foreach($matches as $m)
                                                        @include('live-events.partials.match-card', ['m' => $m, 'compact' => true])
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>

                        {{-- GRAND FINAL (KHUSUS DOUBLE ELIMINATION) --}}
                        @if($grandFinalMatch)
                            <div class="relative z-10 flex flex-col items-center justify-center shrink-0">
                                <div class="mb-3 px-4 py-1.5 rounded-sm bg-[#00175c] text-white text-[11px] font-extrabold uppercase tracking-wider text-center">
                                    Grand Final
                                </div>
                                @include('live-events.partials.match-card', ['m' => $grandFinalMatch])
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        {{-- PEREBUTAN JUARA 3 (JIKA DIAKTIFKAN) --}}
        @if($thirdPlaceMatch)
            <div class="bg-[#f8fafc] border border-slate-200 rounded p-4 inline-flex flex-col gap-2.5">
                <div class="flex items-center justify-between gap-3">
                    <span class="px-2.5 py-1 rounded-sm bg-slate-700 text-white text-[11px] font-extrabold uppercase tracking-wider">Perebutan Juara 3</span>
                    <span class="text-[11px] text-slate-500">Kalah Semifinal 1 vs Kalah Semifinal 2</span>
                </div>
                @include('live-events.partials.match-card', ['m' => $thirdPlaceMatch, 'hideConnectors' => true])
            </div>
        @endif
    </div>
@endif

@push('scripts')
<script>
(function () {
    function drawBracketLinesForStage(stage) {
        var canvas = stage.querySelector('.bracket-canvas');
        var svg = stage.querySelector('svg.bracket-connectors');
        if (!canvas || !svg) return;

        while (svg.firstChild) {
            svg.removeChild(svg.firstChild);
        }

        var canvasRect = canvas.getBoundingClientRect();
        var w = Math.ceil(canvas.scrollWidth);
        var h = Math.ceil(canvas.scrollHeight);
        svg.setAttribute('width', String(w));
        svg.setAttribute('height', String(h));
        svg.setAttribute('viewBox', '0 0 ' + w + ' ' + h);

        var nodeMap = {};
        canvas.querySelectorAll('[data-match-id]').forEach(function (el) {
            nodeMap[el.dataset.matchId] = el;
        });

        Object.keys(nodeMap).forEach(function (id) {
            var src = nodeMap[id];
            var nextId = src.dataset.nextMatch;
            if (!nextId || !nodeMap[nextId]) return;

            var dst = nodeMap[nextId];
            var slot = src.dataset.nextSlot === '2' ? '2' : '1';
            var dstSlotRow = dst.querySelector('[data-slot-row="' + slot + '"]');

            var sr = src.getBoundingClientRect();
            var dr = (dstSlotRow || dst).getBoundingClientRect();

            var x1 = sr.right - canvasRect.left;
            var y1 = sr.top + sr.height / 2 - canvasRect.top;
            var x2 = dr.left - canvasRect.left;
            var y2 = dr.top + dr.height / 2 - canvasRect.top;
            var midX = x1 + Math.max(18, (x2 - x1) * 0.5);

            var path = document.createElementNS('http://www.w3.org/2000/svg', 'path');
            path.setAttribute('d', 'M ' + x1.toFixed(1) + ' ' + y1.toFixed(1) + ' H ' + midX.toFixed(1) + ' V ' + y2.toFixed(1) + ' H ' + x2.toFixed(1));
            path.setAttribute('fill', 'none');
            var decided = src.dataset.decided === '1';
            path.setAttribute('stroke', decided ? '#00175c' : '#cbd5e1');
            path.setAttribute('stroke-width', decided ? '2.2' : '1.6');
            path.setAttribute('stroke-linejoin', 'round');
            svg.appendChild(path);
        });
    }

    function renderAllBrackets() {
        document.querySelectorAll('.bracket-tree-stage').forEach(drawBracketLinesForStage);
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderAllBrackets();
        setTimeout(renderAllBrackets, 120);
        setTimeout(renderAllBrackets, 420);
    });
    window.addEventListener('resize', renderAllBrackets);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(renderAllBrackets);
    }
})();
</script>
@endpush
