@extends('layouts.app')
@section('title', 'Laporan Keuangan OSIS')

@section('content')
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-12">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Keuangan Kas OSIS</h1>
            <p class="text-sm text-slate-600 mt-1">Catatan pemasukan dan pengeluaran kas.</p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('keuangan.export-excel') }}" class="btn-secondary">Export Excel</a>
            <a href="{{ route('keuangan.export-pdf') }}" class="btn-secondary">Export PDF</a>
            <button type="button" onclick="openWoModal('modalTambahTransaksi')" class="btn-primary">Catat Transaksi</button>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-8 py-6 border-y border-slate-200">
        <div>
            <p class="text-xs font-medium text-slate-500">Total pemasukan</p>
            <p class="text-2xl font-bold text-emerald-700 mt-2">Rp {{ number_format($total_masuk, 0, ',', '.') }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Total pengeluaran</p>
            <p class="text-2xl font-bold text-red-600 mt-2">Rp {{ number_format($total_keluar, 0, ',', '.') }}</p>
        </div>
        <div>
            <p class="text-xs font-medium text-slate-500">Saldo kas</p>
            <p class="text-2xl font-bold {{ $saldo >= 0 ? 'text-slate-900' : 'text-red-700' }} mt-2">
                Rp {{ number_format($saldo, 0, ',', '.') }}
            </p>
            @if($saldo < 0)
                <p class="text-xs text-red-600 mt-1">Defisit kas</p>
            @endif
        </div>
    </div>

    <div class="space-y-4">
        <h2 class="text-sm font-semibold text-slate-900">Ringkasan arus kas dan kategori</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="h-56">
                <canvas id="keuanganFlowChart"></canvas>
            </div>
            <div class="h-56">
                <canvas id="keuanganCategoryChart"></canvas>
            </div>
        </div>
    </div>

    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold text-slate-900">Riwayat Transaksi</h2>
            <span class="text-xs text-slate-500">{{ $records->total() }} catatan</span>
        </div>

        @if($records->count() > 0)
            <div class="overflow-x-auto border-t border-slate-200">
                <table class="w-full text-sm text-left">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-600 text-xs font-semibold">
                            <th class="py-3.5 pr-4">Tanggal</th>
                            <th class="py-3.5 px-4">Kegiatan / Keperluan</th>
                            <th class="py-3.5 px-4">Kategori</th>
                            <th class="py-3.5 px-4">Jenis</th>
                            <th class="py-3.5 px-4 text-right">Nominal</th>
                            <th class="py-3.5 px-4">Dicatat oleh</th>
                            <th class="py-3.5 pl-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($records as $rec)
                            <tr>
                                <td class="py-4 pr-4 text-xs text-slate-500 whitespace-nowrap">
                                    {{ \Carbon\Carbon::parse($rec->created_at)->format('d M Y, H:i') }}
                                </td>
                                <td class="py-4 px-4 font-semibold text-slate-900">
                                    {{ $rec->judul_kegiatan }}
                                    @if($rec->kegiatan)
                                        <span class="block text-xs font-normal text-slate-500 mt-0.5">Proker: {{ $rec->kegiatan->title }}</span>
                                    @endif
                                    @if($rec->keterangan)
                                        <span class="block text-xs font-normal text-slate-500 mt-0.5">{{ $rec->keterangan }}</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-700">{{ $rec->kategori }}</td>
                                <td class="py-4 px-4 text-xs font-medium {{ $rec->jenis === 'pemasukan' ? 'text-emerald-700' : 'text-red-600' }}">
                                    {{ $rec->jenis === 'pemasukan' ? 'Pemasukan' : 'Pengeluaran' }}
                                </td>
                                <td class="py-4 px-4 text-right font-semibold {{ $rec->jenis === 'pemasukan' ? 'text-emerald-700' : 'text-red-600' }} whitespace-nowrap">
                                    {{ $rec->jenis === 'pemasukan' ? '+' : '-' }} Rp {{ number_format($rec->jumlah, 0, ',', '.') }}
                                </td>
                                <td class="py-4 px-4 text-xs text-slate-600 whitespace-nowrap">
                                    {{ $rec->dicatat_oleh ?? '-' }}
                                </td>
                                <td class="py-4 pl-4 text-center whitespace-nowrap">
                                    <form method="POST" action="/keuangan/{{ $rec->id }}" onsubmit="return confirm('Hapus transaksi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                aria-label="Hapus transaksi {{ $rec->judul_kegiatan }}"
                                                class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center text-red-600 hover:text-red-800">
                                            <svg class="w-4 h-4" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="pt-4">
                {{ $records->links() }}
            </div>
        @else
            <div class="py-12 text-center space-y-3 border-t border-slate-200">
                <p class="text-sm text-slate-600">Belum ada transaksi tercatat.</p>
                <button type="button" onclick="openWoModal('modalTambahTransaksi')" class="btn-primary">Catat Transaksi</button>
            </div>
        @endif
    </div>

</div>

<div id="modalTambahTransaksi" role="dialog" aria-modal="true" aria-labelledby="modalKeuanganTitle" class="hidden fixed inset-0 z-50 flex items-center justify-center px-4">
    <div class="absolute inset-0 bg-slate-900/40" onclick="closeWoModal('modalTambahTransaksi')"></div>
    <div class="relative bg-white border border-slate-200 rounded-xl w-full max-w-lg p-6 max-h-[90vh] overflow-y-auto">
        <div class="flex items-center justify-between mb-5">
            <h2 id="modalKeuanganTitle" class="text-base font-bold text-slate-900">Catat Transaksi</h2>
            <button type="button"
                    onclick="closeWoModal('modalTambahTransaksi')"
                    aria-label="Tutup modal catat transaksi"
                    class="min-w-[44px] min-h-[44px] flex items-center justify-center text-slate-500 hover:text-slate-900">
                <svg class="w-5 h-5" aria-hidden="true" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <form method="POST" action="/keuangan" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div>
                <label class="form-label" for="kegiatan_id">Program kerja terkait (opsional)</label>
                <select id="kegiatan_id" name="kegiatan_id" class="form-input">
                    <option value="">Kas umum</option>
                    @foreach($kegiatanList ?? [] as $keg)
                        <option value="{{ $keg->id }}">{{ $keg->title }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="form-label" for="judul_kegiatan">Judul keperluan</label>
                <input id="judul_kegiatan" name="judul_kegiatan" type="text" class="form-input" placeholder="Contoh: Konsumsi rapat" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="form-label" for="jenis">Jenis</label>
                    <select id="jenis" name="jenis" class="form-input" required>
                        <option value="pemasukan">Pemasukan</option>
                        <option value="pengeluaran" selected>Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label class="form-label" for="kategori">Kategori</label>
                    <select id="kategori" name="kategori" class="form-input" required>
                        <option value="Konsumsi">Konsumsi</option>
                        <option value="Perlengkapan">Perlengkapan</option>
                        <option value="Transportasi">Transportasi</option>
                        <option value="Iuran Kas">Iuran Kas</option>
                        <option value="Sponsorship">Sponsorship</option>
                        <option value="Lain-lain">Lain-lain</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="form-label" for="jumlah">Nominal (Rp)</label>
                <input id="jumlah" name="jumlah" type="number" min="100" class="form-input" placeholder="50000" required>
            </div>

            <div>
                <label class="form-label" for="keterangan">Keterangan</label>
                <textarea id="keterangan" name="keterangan" rows="3" class="form-input" placeholder="Rincian atau nomor nota" required></textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-200">
                <button type="button" onclick="closeWoModal('modalTambahTransaksi')" class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const flowCtx = document.getElementById('keuanganFlowChart');
        if (flowCtx) {
            new Chart(flowCtx, {
                type: 'bar',
                data: {
                    labels: ['Pemasukan', 'Pengeluaran', 'Saldo'],
                    datasets: [{
                        label: 'Nominal (Rp)',
                        data: [{{ (int) $total_masuk }}, {{ (int) $total_keluar }}, {{ (int) $saldo }}],
                        backgroundColor: ['#059669', '#dc2626', '#00175c'],
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        }

        const catCtx = document.getElementById('keuanganCategoryChart');
        if (catCtx) {
            const catLabels = @json(($kategoriBreakdown ?? collect())->pluck('kategori')->values());
            const catValues = @json(($kategoriBreakdown ?? collect())->pluck('total')->values());
            new Chart(catCtx, {
                type: 'doughnut',
                data: {
                    labels: catLabels,
                    datasets: [{
                        data: catValues,
                        backgroundColor: ['#00175c', '#6194d3', '#059669', '#f59e0b', '#ef4444', '#8b5cf6']
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        }
    });
</script>
@endpush
