<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProgramacionTurnoExport implements FromArray, WithHeadings, WithStyles, WithEvents
{
    /**
     * @param array $rows          Filas de datos (array asociativo).
     * @param array $highlightRows Índices 0-based de filas que tienen permiso activo.
     */
    public function __construct(
        private array $rows,
        private array $highlightRows = [],
    ) {}

    public function headings(): array
    {
        return array_keys($this->rows[0] ?? []);
    }

    public function array(): array
    {
        return array_map('array_values', $this->rows);
    }

    public function styles(Worksheet $sheet): array
    {
        // Fila 1 = encabezado
        $styles = [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2E75B6']],
            ],
        ];

        // Filas con permiso → fondo rosado (igual al panel web)
        foreach ($this->highlightRows as $index) {
            $excelRow = $index + 2; // +1 por header, +1 porque es 0-based
            $styles[$excelRow] = [
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFD0D0']],
            ];
        }

        return $styles;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $ws = $event->sheet->getDelegate();
                foreach (range('A', 'O') as $col) {
                    $ws->getColumnDimension($col)->setAutoSize(true);
                }
                $ws->freezePane('A2');
            },
        ];
    }
}
