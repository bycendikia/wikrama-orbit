@php
    $isOverdue = $item->target_selesai < now() && $item->status == 0;
    $progressVal = $item->persentase_selesai ?? ($item->status ? 100 : 0);
    $currentKanban = ($item->status == 1) ? 'done' : ($item->kanban_status ?? 'todo');
    $prioColors = [
        'kritis' => 'bg-[#b91c1c] text-white',
        'tinggi' => 'bg-[#d97706] text-white',
        'normal' => 'bg-[#00175c] text-white',
        'rendah' => 'bg-slate-600 text-white',
    ];
    $prioKey = strtolower($item->prioritas ?? 'normal');
    $prioClass = $prioColors[$prioKey] ?? $prioColors['normal'];
@endphp

<div role="button"
     tabindex="0"
     onclick="openKanbanDetailModal(this)"
     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openKanbanDetailModal(this);}"
     data-id="{{ $item->id }}"
     data-title="{{ $item->title }}"
     data-kategori="{{ $item->kategori }}"
     data-prioritas="{{ ucfirst($item->prioritas ?? 'normal') }}"
     data-bidang="{{ $item->seksiBidang ? 'Sekbid ' . $item->seksiBidang->nomor : 'Umum' }}"
     data-pic="{{ $item->penanggung_jawab }}"
     data-ketupel="{{ $item->ketuaPelaksana ? $item->ketuaPelaksana->name . ' (' . $item->ketuaPelaksana->divisi_label . ')' : '-' }}"
     data-target="{{ \Carbon\Carbon::parse($item->target_selesai)->format('d M Y, H:i') }} WIB"
     data-overdue="{{ $isOverdue ? '1' : '0' }}"
     data-progress="{{ $progressVal }}"
     data-kanban-status="{{ $currentKanban }}"
     data-jenis="{{ ucfirst($item->jenis_pengajuan ?? 'proker') }}"
     data-masukan-pembina="{{ $item->masukan_pembina ?? '' }}"
     data-masukan-penasihat="{{ $item->masukan_penasihat ?? '' }}"
     data-catatan="{{ $item->catatan_evaluasi ?: 'Belum ada catatan evaluasi.' }}"
     class="group bg-white rounded p-4 hover:bg-[#f8fbff] transition-colors cursor-pointer space-y-2.5 text-left">

    <div class="flex items-center justify-between gap-2 text-[11px]">
        <span class="px-2 py-0.5 rounded-sm font-bold uppercase tracking-wide {{ $prioClass }}">
            {{ ucfirst($item->prioritas ?? 'normal') }}
        </span>
        @if($item->seksiBidang)
            <span class="font-bold text-[#00175c] bg-[#e2eaf6] px-2 py-0.5 rounded-sm">
                Sekbid {{ $item->seksiBidang->nomor }}
            </span>
        @endif
    </div>

    <h4 class="text-sm font-extrabold text-[#00175c] leading-snug group-hover:text-[#1d4ed8] transition-colors {{ $item->status ? 'line-through text-slate-400' : '' }}">
        {{ $item->title }}
    </h4>

    <div class="text-xs {{ $isOverdue ? 'text-[#b91c1c] font-bold' : 'text-slate-600 font-medium' }}">
        {{ \Carbon\Carbon::parse($item->target_selesai)->format('d M, H:i') }}
        @if($isOverdue)
            (Lewat tenggat)
        @endif
    </div>

    <p class="text-xs text-slate-700 line-clamp-2">
        PIC: {{ $item->penanggung_jawab }}
        @if($item->ketuaPelaksana)
            &bull; Ketupel: {{ $item->ketuaPelaksana->name }}
        @endif
    </p>

    <div class="space-y-1">
        <div class="flex items-center justify-between text-xs font-bold text-slate-700">
            <span>Progress</span>
            <span class="text-[#00175c]">{{ $progressVal }}%</span>
        </div>
        <div class="w-full h-1.5 bg-slate-200 rounded-sm overflow-hidden">
            <div class="h-full transition-all"
                 style="width: {{ $progressVal }}%; background-color: {{ $currentKanban === 'done' ? '#047857' : ($currentKanban === 'blocked' ? '#b91c1c' : ($currentKanban === 'on_review' ? '#d97706' : '#00175c')) }};"></div>
        </div>
    </div>

    <div class="pt-2 flex items-center justify-between text-[11px] font-bold text-[#00175c]">
        <span>Detail &amp; Aksi</span>
        <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
    </div>
</div>
