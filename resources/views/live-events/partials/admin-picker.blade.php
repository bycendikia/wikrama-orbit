@php
    $selectedSet = array_map('intval', $selectedIds ?? []);
    $pickerId = $pickerId ?? 'eventAdminPicker';
@endphp
<div id="{{ $pickerId }}" class="space-y-3">
    <input type="hidden" name="admin_ids_submitted" value="1">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
        <div>
            <p class="text-xs font-extrabold text-[#00175c]">Tunjuk Admin / Panitia Event (Dinamis)</p>
            <p class="text-[11px] text-slate-500">Pengurus OSIS-MPR yang dipilih dapat mengelola rundown, bagan, skor, dan jadwal khusus untuk event ini saja.</p>
        </div>
        <span id="{{ $pickerId }}_count" class="px-2.5 py-1 rounded-sm bg-[#00175c] text-white text-[11px] font-bold shrink-0">
            {{ count($selectedSet) }} Dipilih
        </span>
    </div>

    <div class="flex flex-col sm:flex-row gap-2">
        <input type="text"
               placeholder="Cari nama, jabatan, atau divisi (mis. Sekbid 4, MPR)..."
               oninput="filterAdminPicker('{{ $pickerId }}')"
               data-picker-search
               class="form-input text-xs flex-1">
        <select onchange="filterAdminPicker('{{ $pickerId }}')" data-picker-divisi class="form-input text-xs sm:w-48">
            <option value="">Semua Divisi</option>
            <option value="DH">Dewan Harian</option>
            <option value="MPR">MPR</option>
            <option value="koordinator_bidang">Koordinator Bidang</option>
            <option value="SEKBID">Seksi Bidang (1-10)</option>
        </select>
    </div>

    <div class="max-h-56 overflow-y-auto border border-slate-200 rounded bg-slate-50/70 p-2.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2" data-picker-list>
        @foreach($osisMprUsers as $member)
            @php
                $isChecked = in_array((int) $member->id, $selectedSet, true);
                $divisiText = $member->divisi_label;
                $jabatanText = $member->role_label;
                $searchHaystack = strtolower($member->name . ' ' . $jabatanText . ' ' . $divisiText);
                $isKorbid = $member->role === 'koordinator_bidang';
            @endphp
            <label data-picker-item
                   data-search="{{ $searchHaystack }}"
                   data-divisi="{{ $divisiText }}"
                   data-role="{{ $member->role }}"
                   class="flex items-start gap-2 bg-white border {{ $isChecked ? 'border-[#00175c] bg-[#eff4f9]/70' : 'border-slate-200' }} rounded-sm px-2.5 py-2 cursor-pointer hover:border-slate-400 transition-colors text-xs">
                <input type="checkbox"
                       name="admin_ids[]"
                       value="{{ $member->id }}"
                       {{ $isChecked ? 'checked' : '' }}
                       onchange="syncAdminPickerUI('{{ $pickerId }}')"
                       class="mt-0.5 w-3.5 h-3.5 accent-[#00175c] shrink-0">
                <span class="min-w-0 leading-tight">
                    <span class="block font-bold text-slate-900 truncate">{{ $member->name }}</span>
                    <span class="block text-[10px] text-slate-500 truncate mt-0.5">
                        {{ $jabatanText }}{{ $member->bidang > 0 && !$isKorbid ? ' · ' . $divisiText : '' }}
                    </span>
                </span>
            </label>
        @endforeach
    </div>
</div>

@once
    @push('scripts')
    <script>
        function filterAdminPicker(pickerId) {
            var root = document.getElementById(pickerId);
            if (!root) return;
            var q = (root.querySelector('[data-picker-search]')?.value || '').toLowerCase().trim();
            var divFilter = root.querySelector('[data-picker-divisi]')?.value || '';

            root.querySelectorAll('[data-picker-item]').forEach(function (item) {
                var text = item.getAttribute('data-search') || '';
                var div = item.getAttribute('data-divisi') || '';
                var role = item.getAttribute('data-role') || '';

                var matchQ = !q || text.indexOf(q) !== -1;
                var matchDiv = true;
                if (divFilter === 'DH') matchDiv = (div === 'DH');
                else if (divFilter === 'MPR') matchDiv = (div === 'MPR');
                else if (divFilter === 'koordinator_bidang') matchDiv = (role === 'koordinator_bidang');
                else if (divFilter === 'SEKBID') matchDiv = div.indexOf('SEKBID') === 0;

                item.classList.toggle('hidden', !(matchQ && matchDiv));
            });
        }

        function syncAdminPickerUI(pickerId) {
            var root = document.getElementById(pickerId);
            if (!root) return;
            var count = 0;
            root.querySelectorAll('[data-picker-item]').forEach(function (item) {
                var cb = item.querySelector('input[type="checkbox"]');
                var checked = cb && cb.checked;
                if (checked) count++;
                item.classList.toggle('border-[#00175c]', !!checked);
                item.classList.toggle('bg-[#eff4f9]/70', !!checked);
                item.classList.toggle('border-slate-200', !checked);
            });
            var badge = document.getElementById(pickerId + '_count');
            if (badge) badge.textContent = count + ' Dipilih';
        }
    </script>
    @endpush
@endonce
