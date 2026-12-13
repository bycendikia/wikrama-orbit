<?php

namespace App\Exports;

use App\Models\GdsRayon;
use App\Models\PelanggaranGds;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class PelanggaranGdsExport implements Export, WithMultipleSheets
{
    public function __construct(
        private array|string|null $filters = null
    ) {
        if (is_string($this->filters)) {
            $this->filters = ['tanggal_mulai' => $this->filters, 'tanggal_selesai' => $this->filters, 'include_summary' => true];
        } elseif ($this->filters === null) {
            $this->filters = ['include_summary' => true];
        }
    }

    public function sheets(): array
    {
        $rows = $this->buildQuery()->get();
        $sheets = [
            new PelanggaranGdsDetailSheet($rows),
        ];

        if (($this->filters['include_summary'] ?? true) !== false) {
            $sheets[] = new PelanggaranGdsSummarySheet($rows);
        }

        return $sheets;
    }

    private function buildQuery()
    {
        $f = $this->filters;

        return PelanggaranGds::query()
            ->when(!empty($f['tanggal_mulai']), fn ($q) => $q->whereDate('tanggal', '>=', $f['tanggal_mulai']))
            ->when(!empty($f['tanggal_selesai']), fn ($q) => $q->whereDate('tanggal', '<=', $f['tanggal_selesai']))
            ->when(!empty($f['rayon']), fn ($q) => $q->where('rayon', $f['rayon']))
            ->when(!empty($f['kategori']), fn ($q) => $q->where('kategori', 'like', '%' . $f['kategori'] . '%'))
            ->when(!empty($f['status']), fn ($q) => $q->where('status', $f['status']))
            ->when(!empty($f['search']), function ($q) use ($f) {
                $s = '%' . $f['search'] . '%';
                $q->where(function ($sub) use ($s) {
                    $sub->where('nama_siswa', 'like', $s)
                        ->orWhere('nis', 'like', $s)
                        ->orWhere('rombel', 'like', $s)
                        ->orWhere('kelas', 'like', $s);
                });
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc');
    }
}

class PelanggaranGdsDetailSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle, WithEvents
{
    private int $index = 0;
    private array $rayonPsMap = [];

    public function __construct(private Collection $rows)
    {
        $this->rayonPsMap = GdsRayon::pluck('pembimbing_siswa', 'nama')->toArray();
    }

    public function title(): string
    {
        return 'Rekap Pelanggaran GDS';
    }

    public function collection(): Collection
    {
        return $this->rows;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal',
            'Waktu',
            'NIS',
            'Nama Siswa',
            'Rombel',
            'Rayon',
            'Kategori',
            'Jenis Pelanggaran',
            'Menit Terlambat',
            'Tingkat',
            'Foto Bukti',
            'Catatan Piket OSIS',
            'Petugas OSIS',
            'Status Pembinaan',
            'Catatan Kesiswaan / PS',
            'Pembimbing Siswa (PS)',
        ];
    }

    public function map(mixed $row): array
    {
        $this->index++;
        $rayon = $row->rayon ?? '-';

        return [
            $this->index,
            $row->tanggal?->format('d-m-Y') ?? '-',
            $row->jam ?? '-',
            $row->nis ?? '-',
            $row->nama_siswa,
            $row->rombel ?: $row->kelas,
            $rayon,
            $row->kategori ?? '-',
            $row->jenis_pelanggaran,
            (int) ($row->menit_keterlambatan ?? 0),
            strtoupper($row->tingkat_keparahan ?? 'ringan'),
            $row->foto_bukti ? 'Ada' : 'Tidak',
            $row->keterangan_tambahan ?? '-',
            $row->petugas_osis ?: $row->dicatat_oleh,
            $row->status ?? 'Menunggu',
            $row->catatan_kesiswaan ?? '-',
            $this->rayonPsMap[$rayon] ?? '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastRow = $this->rows->count() + 1;

                $sheet->freezePane('A2');
                $sheet->setAutoFilter("A1:Q{$lastRow}");
                $sheet->getStyle('A1:Q1')->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '00175C'],
                    ],
                ]);

                $totalRow = $lastRow + 1;
                $totalMenit = $this->rows->sum('menit_keterlambatan');
                $sheet->setCellValue("A{$totalRow}", 'TOTAL');
                $sheet->setCellValue("E{$totalRow}", $this->rows->count() . ' pelanggaran');
                $sheet->setCellValue("J{$totalRow}", $totalMenit . ' menit');
                $sheet->getStyle("A{$totalRow}:Q{$totalRow}")->getFont()->setBold(true);
            },
        ];
    }
}

class PelanggaranGdsSummarySheet implements FromArray, ShouldAutoSize, WithTitle, WithEvents
{
    public function __construct(private Collection $rows)
    {
    }

    public function title(): string
    {
        return 'Ringkasan & Statistik';
    }

    public function array(): array
    {
        $data = [
            ['RINGKASAN PELANGGARAN GDS SMK WIKRAMA BOGOR'],
            ['Total Catatan', $this->rows->count()],
            ['Total Menit Terlambat', $this->rows->sum('menit_keterlambatan') . ' menit'],
            [''],
            ['REKAP PER RAYON', 'Jumlah Pelanggaran', 'Total Menit Terlambat'],
        ];

        $byRayon = $this->rows->groupBy(fn ($r) => $r->rayon ?: 'Tanpa Rayon');
        foreach ($byRayon as $rayon => $items) {
            $data[] = [$rayon, $items->count(), $items->sum('menit_keterlambatan')];
        }

        $data[] = [''];
        $data[] = ['REKAP PER KATEGORI', 'Jumlah'];
        $byKategori = $this->rows->groupBy(fn ($r) => $r->kategori ?: 'Umum');
        foreach ($byKategori as $kat => $items) {
            $data[] = [$kat, $items->count()];
        }

        $data[] = [''];
        $data[] = ['REKAP PER STATUS PEMBINAAN', 'Jumlah'];
        $byStatus = $this->rows->groupBy(fn ($r) => $r->status ?: 'Menunggu');
        foreach ($byStatus as $st => $items) {
            $data[] = [$st, $items->count()];
        }

        return $data;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
                $sheet->getStyle('A5:C5')->getFont()->setBold(true);
            },
        ];
    }
}
