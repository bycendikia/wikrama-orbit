<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan OSIS-MPR - WIKRAMA-ORBIT</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; }
        .header { text-align: center; border-bottom: 2px solid #00175c; padding-bottom: 8px; margin-bottom: 14px; }
        .header h2 { margin: 0; color: #00175c; font-size: 15px; }
        .header p { margin: 3px 0 0; font-size: 10px; color: #475569; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px; text-align: left; }
        th { background-color: #00175c; color: #ffffff; font-size: 10px; }
        .text-right { text-align: right; }
        .summary { margin-top: 14px; padding: 8px; background: #f8fafc; border: 1px solid #cbd5e1; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <h2>LAPORAN KEUANGAN KAS OSIS-MPR (WIKRAMA-ORBIT)</h2>
        <p>SMK Wikrama Bogor &bull; Dicetak pada {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Tanggal</th>
                <th>Kegiatan / Proker</th>
                <th>Jenis</th>
                <th>Kategori</th>
                <th class="text-right">Nominal (Rp)</th>
                <th>Keterangan</th>
                <th>Dicatat Oleh</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $item->created_at?->format('d/m/Y') }}</td>
                    <td>{{ $item->kegiatan?->title ?? $item->judul_kegiatan }}</td>
                    <td>{{ ucfirst($item->jenis) }}</td>
                    <td>{{ $item->kategori }}</td>
                    <td class="text-right">{{ number_format($item->jumlah, 0, ',', '.') }}</td>
                    <td>{{ $item->keterangan }}</td>
                    <td>{{ $item->user?->name ?? '-' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;">Belum ada data transaksi.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        Total Pemasukan: Rp {{ number_format($total_masuk, 0, ',', '.') }} &nbsp;|&nbsp;
        Total Pengeluaran: Rp {{ number_format($total_keluar, 0, ',', '.') }} &nbsp;|&nbsp;
        Saldo Akhir: Rp {{ number_format($saldo, 0, ',', '.') }}
    </div>
</body>
</html>
