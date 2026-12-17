<?php

namespace App\Exports;

use App\Models\Keuangan;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class KeuanganExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    public function collection(): Enumerable
    {
        return Keuangan::with(['kegiatan:id,title', 'user'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'ID',
            'Tanggal',
            'Judul Kegiatan / Proker',
            'Jenis',
            'Kategori',
            'Nominal (Rp)',
            'Keterangan',
            'Dicatat Oleh',
        ];
    }

    public function map(mixed $row): array
    {
        return [
            $row->id,
            $row->created_at?->format('d-m-Y H:i'),
            $row->kegiatan?->title ?? $row->judul_kegiatan,
            strtoupper($row->jenis),
            $row->kategori,
            $row->jumlah,
            $row->keterangan,
            $row->user?->name ?? '-',
        ];
    }
}
