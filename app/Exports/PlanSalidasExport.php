<?php

namespace PractiCampoUD\Exports;

use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithTitle;

use Carbon\Carbon;
use DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PlanSalidasExport implements ShouldAutoSize, WithTitle, FromArray, WithStyles, WithDrawings, WithColumnWidths
{
    use Exportable;

    protected $fecha_inicial;
    protected $fecha_final;

    public function __construct($fecha_inicial, $fecha_final)
    {
        $this->fecha_inicial = $fecha_inicial;
        $this->fecha_final = $fecha_final;
    }

    public function title(): string
    {
        $titleSheet = "Plan salidas de campo";
        return $titleSheet;
    }

    public function array(): array
    {
        $datos = [
            [""],
            ["", "", "FORMATO: PLAN DE SALIDAS DE CAMPO", "", "", "", "", "", "Código: GD-PR-010-FR-45", "", "", "", ""],
            ["", "", "Macroproceso: Gestión Académica", "", "", "", "", "", "Versión: 001", "", "", "", ""],
            ["", "", "Proceso: Gestión de Docencia", "", "", "", "", "", "Fecha de Aprobación: 2026/09/17", "", "", "", ""],
            [""],
            ["", "FACULTAD", "MEDIO AMBIENTE Y RECURSOS NATURALES"],
            ["", "VIGENCIA", ""],
            [""],
            ["", "APROBACIÓN CONSEJO DE FACULTAD", "NÚMERO DE ACTA:", "", "", "", "", "FECHA DE APROBACIÓN:", "", ""],
            [""],
            ["", "PLAN DE SALIDAS DE CAMPO"],
            [""],
            [
                "",
                "PROGRAMA ACADÉMICO",
                "ESPACIO ACADÉMICO",
                "RUTA DESARROLLO SALIDA DE CAMPO",
                "PERIODO ACADÉMICO",
                "MES TENTATIVO",
                "NÚMERO DE DÍAS",
                "NÚMERO ESTUDIANTES",
                "NÚMERO DOCENTES",
                "VALOR APROXIMADO DEL TRANSPORTE",
                "VALOR AUXILIOS ECONÓMICOS",
                "PRIORIZACIÓN",
                "OBSERVACIONES"
            ],
            [""],
        ];

        $fecha_inicial = Carbon::parse($this->fecha_inicial)->format('Y-m-d');
        $fecha_final = Carbon::parse($this->fecha_final)->format('Y-m-d');

        $programaciones = DB::table('programacion_practica as p')
            ->select(
                'pa.programa_academico',
                'ea.espacio_academico',
                'p.destino_rp',
                DB::raw("CONCAT(p.anio_periodo, '-', p.id_periodo_academico) as periodo_academico"),
                'p.fecha_salida_aprox_rp',
                'p.duracion_num_dias_rp',
                DB::raw("COALESCE(p.num_estudiantes_aprox, 0) AS numero_estudiantes"),
                DB::raw("COALESCE(dp.num_docentes_apoyo, 0) + COALESCE(pi.cant_espa_aca, 0) + 1 AS numero_docentes"),
                DB::raw("
                    COALESCE(cp.viaticos_docente_rp, 0) +
                    COALESCE(cp.viaticos_estudiantes_rp, 0) +
                    COALESCE(cp.costo_total_transporte_menor_rp, 0) +
                    COALESCE(cp.vlr_guias_baquianos_rp, 0) +
                    COALESCE(cp.vlr_otros_boletas_rp, 0) AS valor_auxilios_economicos
                ")
            )
            ->leftJoin('docentes_practica as dp', 'dp.id', '=', 'p.id')
            ->join('practicas_integradas as pi', 'pi.id', '=', 'p.id')
            ->join('users as u', 'u.id', '=', 'p.id_docente_responsable')
            ->join('programa_academico as pa', 'pa.id', '=', 'p.id_programa_academico')
            ->join('espacio_academico as ea', 'ea.id', '=', 'p.id_espacio_academico')
            ->join('costos_programacion as cp', 'cp.id', '=', 'p.id')
            //->where('p.aprobacion_decano', '=', 7)
            //->where('p.aprobacion_consejo_facultad', '=', 3)
            ->where('p.aprobacion_coordinador', '=', 7)
            ->where('p.confirm_coord', '=', 1)
            ->whereBetween('p.fecha_salida_aprox_rp', [$fecha_inicial, $fecha_final])
            ->orderBy('pa.programa_academico', 'ASC')
            ->get();

        foreach ($programaciones as $p) {
            $datos[] = [
                "",
                $p->programa_academico,
                $p->espacio_academico,
                $p->destino_rp,
                $p->periodo_academico,
                $p->fecha_salida_aprox_rp ? \Illuminate\Support\Carbon::parse($p->fecha_salida_aprox_rp)->locale('es')->translatedFormat('F') : "",
                $p->duracion_num_dias_rp,
                $p->numero_estudiantes,
                $p->numero_docentes,
                "", // VALOR APROXIMADO DEL TRANSPORTE (vacío)
                $p->valor_auxilios_economicos, // VALOR AUXILIOS ECONÓMICOS
                "", // PRIORIZACIÓN
                ""  // OBSERVACIONES
            ];
        }

        return $datos;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();

        $sheet->mergeCells('B2:B4');
        $sheet->mergeCells('C2:H2');
        $sheet->mergeCells('C3:H3');
        $sheet->mergeCells('C4:H4');
        $sheet->mergeCells('I2:J2');
        $sheet->mergeCells('I3:J3');
        $sheet->mergeCells('I4:J4');
        $sheet->mergeCells('K2:M4');
        $sheet->mergeCells('C6:M6');
        $sheet->mergeCells('C7:M7');
        $sheet->mergeCells('D9:G9');
        $sheet->mergeCells('I9:M9');
        $sheet->mergeCells('B11:M11');

        $columnas = range('B', 'M');
        foreach ($columnas as $col) {
            $sheet->mergeCells("{$col}13:{$col}14");
        }

        $sheet->getStyle("A1:N{$lastRow}")->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => 'FFFFFF']
            ],
        ]);

        $rangosAmarillos = ['I2:J2', 'C3:J4'];
        foreach ($rangosAmarillos as $rango) {
            $sheet->getStyle($rango)->applyFromArray([
                'fill' => [
                    'fillType' => 'solid',
                    'color' => ['rgb' => 'FFFF00']
                ],
            ]);
        }

        $celdasNegrita = ['C2', 'B11'];
        foreach ($celdasNegrita as $celda) {
            $sheet->getStyle($celda)->applyFromArray([
                'font' => ['bold' => true]
            ]);
        }

        $rangosGrises = ['B6', 'B7', 'C9', 'H9', 'B11:M11', 'B13:M13'];
        foreach ($rangosGrises as $rango) {
            $sheet->getStyle($rango)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => 'solid',
                    'color' => ['rgb' => 'D9D9D9']
                ],
                'alignment' => [
                    'wrapText' => true,
                    'vertical' => 'center',
                    'horizontal' => 'center',
                ],
            ]);
        }

        $sheet->getStyle('B9')->applyFromArray([
            'fill' => [
                'fillType' => 'solid',
                'color' => ['rgb' => 'F2F2F2']
            ],
        ]);

        $sheet->getStyle('B1:M13')->applyFromArray([
            'alignment' => ['horizontal' => 'center', 'vertical' => 'center'],
        ]);

        $sheet->getStyle('B2:M4')->applyFromArray([
            'font' => [
                'size' => 16,
            ]
        ]);

        $sheet->getStyle("B6:M{$lastRow}")->applyFromArray([
            'font' => [
                'size' => 14,
            ]
        ]);

        $sheet->getStyle("A1:N{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_NONE
                ]
            ]
        ]);

        $ranges = [
            'B2:M4',
            'B6:M7',
            'B9:M9',
            'B11:M11',
            "B13:M{$lastRow}"
        ];

        foreach ($ranges as $range) {
            $sheet->getStyle($range)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
        }

        $sheet->getStyle('J:K')->applyFromArray([
            'numberFormat' => [
                'formatCode' => '$ #,##0',
            ],
        ]);

        $filas = [2, 3, 4, 6, 7, 9, 11];
        foreach ($filas as $fila) {
            $sheet->getRowDimension($fila)->setRowHeight(40);
        }

        for ($i = 13; $i <= $lastRow; $i++) {
            $sheet->getRowDimension($i)->setRowHeight(40);
        }

        $sheet->getPageSetup()->setOrientation(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_LETTER);
        $sheet->getPageMargins()->setTop(0.5);
        $sheet->getPageMargins()->setRight(0.5);
        $sheet->getPageMargins()->setLeft(0.5);
        $sheet->getPageMargins()->setBottom(0.5);
        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
    }

    public function drawings()
    {
        // LOGO UD
        $logo1 = new Drawing();
        $logo1->setName('Logo UD');
        $logo1->setPath(public_path('img/logo_ud.png'));
        $logo1->setHeight(100);
        $logo1->setWidth(160);
        $logo1->setCoordinates('B2');
        $logo1->setOffsetX(85);
        $logo1->setOffsetY(0);

        // LOGO SIGUD
        $logo2 = new Drawing();
        $logo2->setName('Logo SIGUD');
        $logo2->setPath(public_path('img/sigud2.jpg'));
        $logo2->setHeight(150);
        $logo2->setWidth(240);
        $logo2->setCoordinates('K2');
        $logo2->setOffsetX(160);
        $logo2->setOffsetY(55);

        return [$logo1, $logo2];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 2.41,
            'B' => 45.52,
            'C' => 45.52,
            'D' => 55.60,
            'E' => 15,
            'F' => 15,
            'G' => 30,
            'H' => 30,
            'I' => 25,
            'J' => 30,
            'K' => 30,
            'L' => 25,
            'M' => 25,
        ];
    }
}