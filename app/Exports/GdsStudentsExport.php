<?php

namespace App\Exports;

use App\Models\Murid;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class GdsStudentsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithEvents
{
    private int $index = 0;

    public function collection(): Collection
    {
        return Murid::with(['rombel.jurusan', 'rayon.pembimbingSiswa'])
            ->orderBy('nama')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'Nama Lengkap',
            'JK',
            'Rombel',
            'Jurusan',
            'Rayon',
            'Pembimbing Siswa (PS)',
            'No. WA Pembimbing',
        ];
    }

    public function map(mixed $row): array
    {
        $this->index++;

        return [
            $this->index,
            $row->nis,
            $row->nama,
            $row->jk,
            $row->rombel?->nama ?? '-',
            $row->rombel?->jurusan?->kode ?? '-',
            $row->rayon?->nama ?? '-',
            $row->rayon?->pembimbingSiswa?->nama ?? '-',
            $row->rayon?->pembimbingSiswa?->no_wa ?? '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getStyle('A1:I1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '00175C'],
                    ],
                ]);
            },
        ];
    }
}
