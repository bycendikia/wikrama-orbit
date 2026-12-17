@php
    $canManage = $canManageEvent ?? (Auth::check() && isset($event) ? Auth::user()->canManageEvent($event) : (Auth::check() && Auth::user()->canManageLiveEvents()));
    $isDecided = in_array($m->match_status, ['selesai', 'bye'], true) && $m->winner_side !== null && (int) $m->winner_side > 0;
    $isLiveMatch = $m->match_status === 'berlangsung';
    $isByeMatch = $m->is_bye || $m->match_status === 'bye';
    $compact = $compact ?? false;
    $cardWidth = $compact ? 'w-[228px]' : 'w-[244px]';
    $hideConnectors = $hideConnectors ?? false;
@endphp
<div
    @if(!$hideConnectors)
        data-match-id="{{ $m->id }}"
        @if($m->next_match_id)
            data-next-match="{{ $m->next_match_id }}"
            data-next-slot="{{ $m->next_slot ?? 1 }}"
        @endif
        data-decided="{{ $isDecided ? '1' : '0' }}"
    @endif
    class="bracket-match-card {{ $hideConnectors ? 'w-full' : $cardWidth }} bg-white border {{ $isLiveMatch ? 'border-[#00175c] ring-1 ring-[#00175c]/20' : ($isDecided ? 'border-slate-300' : 'border-slate-200') }} rounded text-xs overflow-hidden transition-shadow hover:shadow-md">

    {{-- Header Mini Pertandingan --}}
    <div class="px-2.5 py-1.5 bg-slate-50 border-b border-slate-100 flex items-center justify-between gap-1.5 text-[10px]">
        <div class="flex items-center gap-1.5 min-w-0">
            <span class="font-mono font-extrabold text-[#00175c]">#{{ $m->match_number }}</span>
            <span class="text-slate-400 truncate">{{ $m->jadwal_bagan ?: ($isByeMatch ? 'Otomatis BYE' : 'Jadwal menyusul') }}</span>
        </div>
        <div class="flex items-center gap-1.5 shrink-0">
            @if($isLiveMatch)
                <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded bg-[#00175c] text-white font-bold text-[9px] uppercase">
                    <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span>
                    Live
                </span>
            @elseif($isByeMatch)
                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 font-bold text-[9px]">BYE</span>
            @endif

            @if($canManage && !$isByeMatch)
                <button type="button"
                        onclick="openBracketScoreModal({{ \Illuminate\Support\Js::from([
                            'id' => $m->id,
                            'match_number' => $m->match_number,
                            'babak' => $m->babak_atau_kategori,
                            'pihak_1' => $m->pihak_1,
                            'pihak_2' => $m->pihak_2 ?? '-',
                            'skor_1' => $m->skor_1 ?? '',
                            'skor_2' => $m->skor_2 ?? '',
                            'winner_side' => $m->winner_side,
                            'match_status' => $m->match_status ?? 'pending',
                            'jadwal_bagan' => $m->jadwal_bagan ?? '',
                            'pemenang_atau_status' => $m->pemenang_atau_status ?? '',
                            'is_knockout' => $m->next_match_id !== null || in_array($m->bracket_group, ['main', 'upper', 'lower', 'grand_final', 'third_place', 'knockout'], true),
                        ]) }})"
                        class="px-1.5 py-0.5 rounded bg-[#00175c]/10 text-[#00175c] hover:bg-[#00175c] hover:text-white font-bold text-[10px] transition-colors">
                    Skor
                </button>
            @endif
        </div>
    </div>

    {{-- Baris Tim 1 & Tim 2 --}}
    <div class="divide-y divide-slate-100">
        @php
            $p1Won = (int) $m->winner_side === 1 && in_array($m->match_status, ['selesai', 'bye'], true);
            $p2Won = (int) $m->winner_side === 2 && in_array($m->match_status, ['selesai', 'bye'], true);
            $p1Muted = $m->pihak_1 === 'BYE' || str_starts_with((string) $m->pihak_1, 'Pemenang #') || str_starts_with((string) $m->pihak_1, 'Menunggu ') || str_starts_with((string) $m->pihak_1, 'Kalah ') || str_starts_with((string) $m->pihak_1, 'Juara ') || str_starts_with((string) $m->pihak_1, 'Runner-up ');
            $p2Muted = !$m->pihak_2 || $m->pihak_2 === 'BYE' || str_starts_with((string) $m->pihak_2, 'Pemenang #') || str_starts_with((string) $m->pihak_2, 'Menunggu ') || str_starts_with((string) $m->pihak_2, 'Kalah ') || str_starts_with((string) $m->pihak_2, 'Juara ') || str_starts_with((string) $m->pihak_2, 'Runner-up ');
        @endphp

        <div data-slot-row="1" class="flex items-center justify-between gap-2 px-2.5 py-2 {{ $p1Won ? 'bg-[#eff4f9]' : '' }}">
            <span class="truncate {{ $p1Won ? 'font-extrabold text-[#00175c]' : ($p1Muted ? 'font-medium text-slate-400 italic' : 'font-semibold text-slate-800') }}">
                {{ $m->pihak_1 }}
            </span>
            <span class="font-mono text-[11px] font-extrabold px-1.5 py-0.5 rounded min-w-[24px] text-center {{ $p1Won ? 'bg-[#00175c] text-white' : 'bg-slate-100 text-slate-700' }}">
                {{ $m->skor_1 !== null && $m->skor_1 !== '' ? $m->skor_1 : ($isByeMatch && $p1Won ? 'W' : '-') }}
            </span>
        </div>

        <div data-slot-row="2" class="flex items-center justify-between gap-2 px-2.5 py-2 {{ $p2Won ? 'bg-[#eff4f9]' : '' }}">
            <span class="truncate {{ $p2Won ? 'font-extrabold text-[#00175c]' : ($p2Muted ? 'font-medium text-slate-400 italic' : 'font-semibold text-slate-800') }}">
                {{ $m->pihak_2 ?? '-' }}
            </span>
            <span class="font-mono text-[11px] font-extrabold px-1.5 py-0.5 rounded min-w-[24px] text-center {{ $p2Won ? 'bg-[#00175c] text-white' : 'bg-slate-100 text-slate-700' }}">
                {{ $m->skor_2 !== null && $m->skor_2 !== '' ? $m->skor_2 : ($isByeMatch && $p2Won ? 'W' : '-') }}
            </span>
        </div>
    </div>

    @if($m->loser_next_match_id || ($m->pemenang_atau_status && !in_array($m->pemenang_atau_status, ['Terjadwal', 'Menunggu Fase Grup'], true)))
        <div class="px-2.5 py-1 bg-slate-50/70 border-t border-slate-100 flex items-center justify-between gap-2 text-[10px] text-slate-500">
            <span class="truncate">{{ $m->pemenang_atau_status }}</span>
            @if($m->loser_next_match_id && $m->loserNextMatch)
                <span class="shrink-0 text-slate-400">Kalah &rarr; #{{ $m->loserNextMatch->match_number }}</span>
            @endif
        </div>
    @endif
</div>
