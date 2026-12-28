<?php

namespace App\Http\Controllers;

use App\Cooperativa;
use App\Http\Controllers\Concerns\FiltraUnidadesCajaComun;
use App\Services\ControlProduccionService;
use Auth;
use Excel;
use Illuminate\Http\Request;
use PHPExcel_Shared_Date;

/**
 * Despachos > Control de Producción: producción mensual por día (pantalla y Excel), con los
 * mismos datos y permisos de Caja Común.
 */
class ControlProduccionController extends Controller
{
    use FiltraUnidadesCajaComun;

    const MAX_MESES = 12;

    const COLUMNAS = ['DIA', 'FECHA', 'TOTAL DE BUSES LABORADOS', 'TOTAL DE VUELTAS DADAS',
        'TOTAL DE PUNTOS LINEA', 'PROMEDIO DE PRODUCCION DIARIA', 'PROMEDIO POR DIA DE LA SEMANA'];

    public function index(Request $request, ControlProduccionService $servicio)
    {
        $user = Auth::user();
        $tipo = (int) $user->tipo_usuario->valor;
        if (!in_array($tipo, [1, 2, 3, 4, 5]))
            return view('panel.error', ['mensaje_acceso' => 'No posee suficientes permisos para poder ingresar a este sitio.']);

        $query = Cooperativa::orderBy('descripcion', 'asc')->where('estado', 'A');
        if ($tipo != 1)
            $query->where('_id', $user->cooperativa_id);
        $cooperativas = $query->get();

        $texto = function ($campo, $defecto = '') use ($request) {
            $valor = $request->input($campo, $defecto);
            return is_string($valor) ? $valor : $defecto;
        };
        $filtros = [
            'cooperativa' => $texto('cooperativa'),
            'desde' => $texto('desde', date('Y-m')),
            'hasta' => $texto('hasta', date('Y-m')),
            'grupo' => $texto('grupo'),
            'unidades' => array_values(array_filter((array) $request->input('unidades', []), 'is_string')),
            'conductor' => $texto('conductor'),
        ];

        $cooperativa = $cooperativas->first(function ($c) use ($filtros) {
            return (string) $c->_id === $filtros['cooperativa'];
        });
        if ($cooperativa == null && $cooperativas->count() === 1)
            $cooperativa = $cooperativas->first();

        $unidades = collect();
        $conductores = collect();
        $grupos = collect();
        $cuadros = [];
        $error = null;

        if ($cooperativa != null) {
            $filtros['cooperativa'] = (string) $cooperativa->_id;
            $unidades = $this->unidadesPermitidas($cooperativa, $user, $tipo);
            $conductores = $this->conductores($cooperativa);
            $grupos = $this->grupos($cooperativa);

            $error = $this->errorMeses($filtros['desde'], $filtros['hasta']);
            if ($error === null) {
                set_time_limit(0);
                ini_set('memory_limit', '1024M');
                $cuadros = $servicio->generar($cooperativa, $this->filtrarUnidades($unidades, $grupos, $filtros),
                    $grupos, $filtros['desde'], $filtros['hasta'], $filtros);
                if ($request->input('exportar') && count($cuadros))
                    return $this->exportar($cuadros, $cooperativa, $filtros);
            }
        }

        return view('panel.control-produccion', [
            'cooperativas' => $cooperativas,
            'cooperativa' => $cooperativa,
            'unidades' => $unidades->where('estado', 'A'),
            'conductores' => $conductores,
            'grupos' => $grupos,
            'filtros' => $filtros,
            'cuadros' => $cuadros,
            'error' => $error,
        ]);
    }

    private function errorMeses($desde, $hasta)
    {
        foreach ([$desde, $hasta] as $mes)
            if (!preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/D', $mes))
                return 'Ingrese meses válidos (año-mes, por ejemplo ' . date('Y-m') . ').';
        if ($desde > $hasta)
            return 'El mes desde no puede ser mayor que el mes hasta.';
        $meses = (substr($hasta, 0, 4) - substr($desde, 0, 4)) * 12 + substr($hasta, 5) - substr($desde, 5) + 1;
        if ($meses > self::MAX_MESES)
            return 'El rango no puede superar ' . self::MAX_MESES . ' meses.';
        return null;
    }

    /** Excel con el modelo de "CONTROL DE PRODUCCION": un cuadro debajo de otro por mes y grupo. */
    private function exportar(array $cuadros, $cooperativa, array $filtros)
    {
        $archivo = 'Control_Produccion_' . preg_replace('/[^A-Za-z0-9]+/', '_', $cooperativa->descripcion) . '_' .
            $filtros['desde'] . '_' . $filtros['hasta'];

        return Excel::create($archivo, function ($excel) use ($cuadros, $cooperativa) {
            $excel->sheet('CONTROL DE PRODUCCION', function ($sheet) use ($cuadros, $cooperativa) {
                $this->escribirHoja($sheet, $cuadros, $cooperativa);
            });
        })->download('xlsx');
    }

    private function escribirHoja($sheet, array $cuadros, $cooperativa)
    {
        $sheet->setAutoSize(false);
        foreach ([18, 13, 14, 14, 15, 17, 17] as $i => $ancho)
            $sheet->getColumnDimension(chr(65 + $i))->setWidth($ancho);
        $sheet->getPageSetup()->setOrientation('portrait')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);

        $estilo = function ($rango, $tamano, $negrita, $color = null, $borde = 'thin') use ($sheet) {
            $datos = [
                'font' => ['name' => 'Calibri', 'size' => $tamano, 'bold' => $negrita],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrap' => true],
                'borders' => ['allborders' => ['style' => $borde]],
            ];
            if ($color !== null)
                $datos['fill'] = ['type' => 'solid', 'color' => ['rgb' => $color]];
            $sheet->getStyle($rango)->applyFromArray($datos);
        };

        $f = 1;
        foreach ($cuadros as $n => $cuadro) {
            if ($n > 0)
                $sheet->setBreak('A' . ($f - 1), \PHPExcel_Worksheet::BREAK_ROW);

            $titulo = 'PRODUCCION MENSUAL ' . $cuadro['titulo'] . ' - ' . $cooperativa->descripcion .
                ($cuadro['nombre'] !== null ? ' - ' . $cuadro['nombre'] : '');
            $sheet->mergeCells("A$f:G$f");
            $sheet->setCellValueExplicit("A$f", mb_strtoupper($titulo, 'UTF-8'), 's');
            $sheet->getRowDimension($f)->setRowHeight(36);
            $estilo("A$f:G$f", 14, true, null, 'medium');
            $f++;

            foreach (self::COLUMNAS as $i => $columna)
                $sheet->setCellValueExplicit(chr(65 + $i) . $f, $columna, 's');
            $sheet->getRowDimension($f)->setRowHeight(36);
            $estilo("A$f:G$f", 9, true, 'D9E2F3');
            $f++;

            $primera = $f;
            $celdas = [];       // [día de la semana => celdas con su promedio diario]
            $sinPuntos = '';    // buses de los días sin puntos: no entran en el promedio mensual
            foreach ($cuadro['dias'] as $dia) {
                list($anio, $mes, $d) = explode('-', $dia['dia']);
                $sheet->setCellValueExplicit("A$f", $dia['nombre'], 's');
                $sheet->setCellValue("B$f", PHPExcel_Shared_Date::FormattedPHPToExcel((int) $anio, (int) $mes, (int) $d));
                if ($dia['buses'] > 0) {
                    $sheet->setCellValue("C$f", $dia['buses']);
                    $sheet->setCellValue("D$f", $dia['vueltas']);
                }
                if ($dia['puntos'] !== null) {
                    $sheet->setCellValue("E$f", $dia['puntos']);
                    $sheet->setCellValue("F$f", "=E$f/C$f");
                    $celdas[$dia['semana']][] = "F$f";
                    if ($dia['promedio_semana'] !== null)
                        $sheet->setCellValue("G$f", $this->formulaPromedio($celdas[$dia['semana']]));
                } elseif ($dia['buses'] > 0) {
                    $sinPuntos .= "-C$f";
                }
                $estilo("A$f:G$f", 10, false, $dia['semana'] % 2 ? 'D9DCE1' : null);
                $f++;
            }
            $ultima = $f - 1;
            $sheet->getStyle("A$primera:A$ultima")->getAlignment()->setHorizontal('left');
            $sheet->getStyle("B$primera:B$ultima")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
            $sheet->getStyle("F$primera:G$ultima")->getNumberFormat()->setFormatCode('0');

            $sheet->mergeCells("A$f:B$f");
            $sheet->setCellValueExplicit("A$f", 'PROMEDIO DE PRODUCCION MENSUAL', 's');
            foreach (['C', 'D', 'E'] as $columna)
                $sheet->setCellValue($columna . $f, "=SUM($columna$primera:$columna$ultima)");
            $sheet->mergeCells("F$f:G$f");
            if ($cuadro['totales']['promedio'] !== null)
                $sheet->setCellValue("F$f", $sinPuntos === '' ? "=E$f/C$f" : "=E$f/(C$f$sinPuntos)");
            $sheet->getRowDimension($f)->setRowHeight(28);
            $estilo("A$f:G$f", 12, true, null, 'medium');
            $sheet->getStyle("F$f:G$f")->applyFromArray(['fill' => ['type' => 'solid', 'color' => ['rgb' => 'FFFF00']]]);
            $sheet->getStyle("F$f")->getNumberFormat()->setFormatCode('0');
            $f += 2;

            $inicio = $f;
            $sheet->setCellValueExplicit("A$f", 'DIA', 's');
            $sheet->setCellValueExplicit("C$f", 'PROMEDIO POR DIA', 's');
            foreach ($cuadro['semana'] as $semana => $resumen) {
                $f++;
                $sheet->setCellValueExplicit("A$f", $resumen['nombre'], 's');
                if (isset($celdas[$semana]))
                    $sheet->setCellValue("C$f", $this->formulaPromedio($celdas[$semana]));
            }
            for ($i = $inicio; $i <= $f; $i++) {
                $sheet->mergeCells("A$i:B$i");
                $sheet->mergeCells("C$i:G$i");
            }
            $estilo("A$inicio:G$f", 11, false);
            $estilo("A$inicio:G$inicio", 11, true, 'D9E2F3');
            $sheet->getStyle("C$inicio:C$f")->getNumberFormat()->setFormatCode('0');
            $f += 3;
        }
    }

    /** "=(F4+F11)/2" */
    private function formulaPromedio(array $celdas)
    {
        return '=(' . implode('+', $celdas) . ')/' . count($celdas);
    }
}
