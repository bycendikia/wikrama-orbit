<?php

namespace App\Exports;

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

        return PelanggaranGds::with(['murid.rombel.jurusan', 'murid.rayon.pembimbingSiswa', 'dicatatOleh'])
            ->when(!empty($f['tanggal_mulai']), fn ($q) => $q->whereDate('tanggal', '>=', $f['tanggal_mulai']))
            ->when(!empty($f['tanggal_selesai']), fn ($q) => $q->whereDate('tanggal', '<=', $f['tanggal_selesai']))
            ->when(!empty($f['rayon']), fn ($q) => $q->whereHas('murid.rayon', fn ($sub) => $sub->where('nama', $f['rayon'])))
            ->when(!empty($f['kategori']), fn ($q) => $q->where('kategori', 'like', '%' . $f['kategori'] . '%'))
            ->when(!empty($f['status']), fn ($q) => $q->where('status', $f['status']))
            ->when(!empty($f['search']), function ($q) use ($f) {
                $s = '%' . $f['search'] . '%';
                $q->whereHas('murid', function ($sub) use ($s) {
                    $sub->where('nama', 'like', $s)
                        ->orWhere('nis', 'like', $s)
                        ->orWhereHas('rombel', fn ($r) => $r->where('nama', 'like', $s));
                });
            })
            ->orderBy('tanggal', 'desc')
            ->orderBy('jam', 'desc');
    }
}

class PelanggaranGdsDetailSheet implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle, WithEvents
{
    private int $index = 0;

    public function __construct(private Collection $rows) {}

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
            'Nama Murid',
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

        return [
            $this->index,
            $row->tanggal?->format('d-m-Y') ?? '-',
            $row->jam ?? '-',
            $row->murid?->nis ?? '-',
            $row->murid?->nama ?? '-',
            $row->murid?->rombel?->nama ?? '-',
            $row->murid?->rayon?->nama ?? '-',
            $row->kategori ?? '-',
            $row->jenis_pelanggaran,
            (int) ($row->menit_keterlambatan ?? 0),
            strtoupper($row->tingkat_keparahan ?? 'ringan'),
            $row->foto_bukti ? 'Ada' : 'Tidak',
            $row->keterangan_tambahan ?? '-',
            $row->dicatatOleh?->name ?? '-',
            $row->status ?? 'Menunggu',
            $row->catatan_kesiswaan ?? '-',
            $row->murid?->rayon?->pembimbingSiswa?->nama ?? '-',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getStyle('A1:Q1')->applyFromArray([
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

class PelanggaranGdsSummarySheet implements FromArray, WithHeadings, WithTitle, ShouldAutoSize, WithEvents
{
    public function __construct(private Collection $rows) {}

    public function title(): string
    {
        return 'Ringkasan per Rayon';
    }

    public function headings(): array
    {
        return ['Rayon', 'Total Pelanggaran', 'Terlambat', 'Ringan', 'Sedang', 'Berat'];
    }

    public function array(): array
    {
        $grouped = $this->rows->groupBy(fn ($r) => $r->murid?->rayon?->nama ?: 'Tanpa Rayon');
        $out = [];
        foreach ($grouped as $rayon => $items) {
            $out[] = [
                $rayon,
                $items->count(),
                $items->filter(fn ($r) => (int) $r->menit_keterlambatan > 0 || str_contains((string) $r->kategori, 'Keterlambatan'))->count(),
                $items->where('tingkat_keparahan', 'ringan')->count(),
                $items->where('tingkat_keparahan', 'sedang')->count(),
                $items->where('tingkat_keparahan', 'berat')->count(),
            ];
        }
        return $out;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->freezePane('A2');
                $sheet->getStyle('A1:F1')->applyFromArray([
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
