<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>FORM GDS-01 Berita Acara Pelanggaran - SMK Wikrama Bogor</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #0f172a; margin: 0; }
        .kop { border-bottom: 3px double #00175c; padding-bottom: 8px; margin-bottom: 12px; display: flex; justify-content: space-between; align-items: flex-end; }
        .kop-title { text-align: center; width: 100%; }
        .kop-title p.yayasan { margin: 0; font-size: 10px; font-weight: bold; letter-spacing: 0.5px; color: #334155; }
        .kop-title h1 { margin: 2px 0; font-size: 16px; color: #00175c; }
        .kop-title p.alamat { margin: 0; font-size: 9px; color: #475569; }
        .form-code { text-align: right; font-size: 9px; font-weight: bold; color: #00175c; margin-bottom: 4px; }
        .doc-title { text-align: center; font-size: 12px; font-weight: bold; text-decoration: underline; margin: 8px 0 10px; }
        .meta-table { width: 100%; margin-bottom: 10px; border-collapse: collapse; }
        .meta-table td { padding: 2px 6px; font-size: 10px; border: none; }
        table.rekap { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.rekap th, table.rekap td { border: 1px solid #94a3b8; padding: 5px 6px; text-align: left; vertical-align: top; }
        table.rekap th { background-color: #00175c; color: #ffffff; font-size: 9px; }
        .ttd-grid { width: 100%; margin-top: 22px; border-collapse: collapse; }
        .ttd-grid td { width: 33.33%; text-align: center; vertical-align: top; border: none; padding: 4px 10px; font-size: 10px; }
        .ttd-space { height: 54px; }
        .print-bar { background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 10px 16px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: center; }
        .print-btn { background: #00175c; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 12px; }
        @media print {
            .print-bar { display: none !important; }
        }
    </style>
</head>
<body>
    @if(!empty($is_print_mode))
    <div class="print-bar">
        <span style="font-weight:bold;color:#00175c;">Pratinjau Cetak FORM GDS-01 (A4)</span>
        <div>
            <button type="button" class="print-btn" onclick="window.print()">Cetak Sekarang</button>
        </div>
    </div>
    @endif

    <div class="form-code">FORM GDS-01</div>

    <div class="kop">
        <div class="kop-title">
            <p class="yayasan">YAYASAN PRAWITAMA - GERAKAN DISIPLIN SEKOLAH (GDS)</p>
            <h1>SMK WIKRAMA BOGOR</h1>
            <p class="alamat">Jl. Raya Wangun, Kel. Sindangsari, Kec. Bogor Timur, Kota Bogor 16146 | Telp. (0251) 8242411</p>
        </div>
    </div>

    <div class="doc-title">BERITA ACARA &amp; REKAPITULASI PELANGGARAN SISWA</div>

    <table class="meta-table">
        <tr>
            <td style="width:15%;"><strong>Tanggal / Periode</strong></td>
            <td style="width:35%;">: {{ $periode_label ?? ($filter_tanggal ?: 'Semua Tanggal') }}</td>
            <td style="width:15%;"><strong>Jumlah Siswa</strong></td>
            <td style="width:35%;">: {{ $pelanggaran->count() }} siswa</td>
        </tr>
        <tr>
            <td><strong>Filter Rayon</strong></td>
            <td>: {{ $filter_rayon ?: 'Semua Rayon' }}</td>
            <td><strong>Total Keterlambatan</strong></td>
            <td>: {{ $pelanggaran->sum('menit_keterlambatan') }} menit</td>
        </tr>
    </table>

    <table class="rekap">
        <thead>
            <tr>
                <th style="width:28px;">No</th>
                <th style="width:68px;">Tanggal</th>
                <th style="width:45px;">Waktu</th>
                <th style="width:65px;">NIS</th>
                <th>Nama Siswa</th>
                <th style="width:75px;">Rombel</th>
                <th style="width:75px;">Rayon</th>
                <th>Kategori &amp; Jenis Pelanggaran</th>
                <th style="width:55px;">Terlambat</th>
                <th style="width:75px;">Status</th>
                <th>Petugas / Catatan</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pelanggaran as $i => $p)
                <tr>
                    <td style="text-align:center;">{{ $i + 1 }}</td>
                    <td>{{ $p->tanggal?->format('d/m/Y') }}</td>
                    <td>{{ $p->jam ? substr($p->jam, 0, 5) : '-' }}</td>
                    <td>{{ $p->murid?->nis ?? '-' }}</td>
                    <td><strong>{{ $p->murid?->nama ?? '-' }}</strong></td>
                    <td>{{ $p->murid?->rombel?->nama ?? '-' }}</td>
                    <td>{{ $p->murid?->rayon?->nama ?? '-' }}</td>
                    <td>
                        @if($p->kategori)
                            <div style="font-size:8px;color:#475569;">{{ $p->kategori }}</div>
                        @endif
                        {{ $p->jenis_pelanggaran }}
                    </td>
                    <td style="text-align:center;">{{ ($p->menit_keterlambatan ?? 0) > 0 ? $p->menit_keterlambatan . ' mnt' : '-' }}</td>
                    <td>{{ $p->status ?? 'Menunggu' }}</td>
                    <td>
                        <div>{{ $p->dicatatOleh?->name ?? '-' }}</div>
                        @if($p->catatan_kesiswaan)
                            <div style="font-size:8px;color:#334155;">PS: {{ $p->catatan_kesiswaan }}</div>
                        @elseif($p->keterangan_tambahan)
                            <div style="font-size:8px;color:#475569;">{{ $p->keterangan_tambahan }}</div>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="11" style="text-align:center;padding:16px;">Tidak ada data pelanggaran pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="ttd-grid">
        <tr>
            <td>
                Mengetahui,<br>
                <strong>Waka Bidang Kesiswaan</strong>
                <div class="ttd-space"></div>
                <u>( ........................................ )</u>
            </td>
            <td>
                Diterima oleh,<br>
                <strong>Pembimbing Siswa (PS)</strong>
                <div class="ttd-space"></div>
                <u>( ........................................ )</u>
            </td>
            <td>
                Bogor, {{ now()->format('d F Y') }}<br>
                <strong>Koordinator GDS OSIS-MPR</strong>
                <div class="ttd-space"></div>
                <u>( ........................................ )</u>
            </td>
        </tr>
    </table>
</body>
</html>
