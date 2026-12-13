<?php

namespace App\Exports;

use App\Models\GdsStudent;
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
        return GdsStudent::with('rayon:id,nama,pembimbing_siswa,no_wa_pembimbing')
            ->orderBy('rombel')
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
            $row->rombel,
            $row->rayon_nama,
            $row->rayon?->pembimbing_siswa ?? '-',
            $row->rayon?->no_wa_pembimbing ?? '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getStyle('A1:H1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '00175C'],
                    ],
                ]);
            },
        ];
    }
}
