<?php

namespace App\Http\Controllers;

use App\Cooperativa;
use App\Http\Controllers\Concerns\FiltraUnidadesCajaComun;
use App\Services\DiasTrabajadosService;
use App\Unidad;
use Auth;
use Excel;
use Illuminate\Http\Request;
use PHPExcel_Cell;

/**
 * Despachos > Días Trabajados: días trabajados y no trabajados por unidad (pantalla y Excel).
 */
class DiasTrabajadosController extends Controller
{
    use FiltraUnidadesCajaComun;

    const MAX_DIAS = 93;
    const MINUTOS_DEFECTO = 10;
    const PERIODOS = ['hoy' => 'Hoy', 'ayer' => 'Ayer', '7dias' => 'Últimos 7 días', 'mes' => 'Este mes',
        'mes_anterior' => 'Mes anterior', 'rango' => 'Rango de fechas'];
    const CRITERIOS = [DiasTrabajadosService::DESPACHOS => 'Despachos', DiasTrabajadosService::IGNICION => 'Ignición (ON / OFF)'];
    const MOSTRAR = ['' => 'Todas las unidades', 'con' => 'Con días trabajados', 'sin' => 'Sin ningún día trabajado'];
    const COLORES = ['si' => 'C6EFCE', 'no' => 'FFC7CE', 'nada' => 'EDEDED'];

    public function index(Request $request, DiasTrabajadosService $servicio)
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
        $opcion = function ($campo, array $opciones, $defecto) use ($texto) {
            $valor = $texto($campo, $defecto);
            return isset($opciones[$valor]) ? $valor : $defecto;
        };
        $hoy = date('Y-m-d');
        $filtros = [
            'cooperativa' => $texto('cooperativa'),
            'periodo' => $opcion('periodo', self::PERIODOS, 'hoy'),
            'desde' => $texto('desde', $hoy),
            'hasta' => $texto('hasta', $hoy),
            'criterio' => $opcion('criterio', self::CRITERIOS, DiasTrabajadosService::DESPACHOS),
            'minimo' => max(0, min(1440, (int) $texto('minimo', (string) self::MINUTOS_DEFECTO))),
            'mostrar' => $opcion('mostrar', self::MOSTRAR, ''),
            'grupo' => $texto('grupo'),
            'unidades' => array_values(array_filter((array) $request->input('unidades', []), 'is_string')),
        ];
        list($filtros['desde'], $filtros['hasta']) = $this->fechas($filtros, $hoy);

        $cooperativa = $cooperativas->first(function ($c) use ($filtros) {
            return (string) $c->_id === $filtros['cooperativa'];
        });
        if ($cooperativa == null && $cooperativas->count() === 1)
            $cooperativa = $cooperativas->first();

        $unidades = collect();
        $grupos = collect();
        $reporte = null;
        $error = null;

        if ($cooperativa != null) {
            $filtros['cooperativa'] = (string) $cooperativa->_id;
            $query = Unidad::where('cooperativa_id', $filtros['cooperativa']);
            if ($tipo == 4 || $tipo == 5)
                $query->whereIn('_id', (array) $user->unidades_pertenecientes);
            $unidades = $query->orderBy('descripcion', 'asc')->get(['_id', 'descripcion', 'placa', 'grupo_id', 'estado',
                'created_at', 'ignicionf', 'seg_encendido_dia', 'seg_apagado_dia', 'ignicion_tramo_desde', 'fecha_ignicion_dia']);
            $grupos = $this->grupos($cooperativa);

            $error = $this->errorFechas($filtros['desde'], $filtros['hasta'], $hoy);
            if ($error === null) {
                set_time_limit(0);
                ini_set('memory_limit', '1024M');
                $reporte = $servicio->generar($this->filtrarUnidades($unidades, $grupos, $filtros), $grupos,
                    $filtros['desde'], min($filtros['hasta'], $hoy), $filtros['criterio'], $filtros['minimo'] * 60, $filtros['mostrar']);
                if ($request->input('exportar') && $reporte['unidades'] > 0)
                    return $this->exportar($reporte, $cooperativa, $filtros);
            }
        }

        return view('panel.dias-trabajados', [
            'cooperativas' => $cooperativas,
            'cooperativa' => $cooperativa,
            'unidades' => $unidades->where('estado', 'A'),
            'grupos' => $grupos,
            'filtros' => $filtros,
            'reporte' => $reporte,
            'error' => $error,
            'hoy' => $hoy,
        ]);
    }

    /** [desde, hasta] del período elegido; en "rango", las fechas ingresadas. */
    private function fechas(array $filtros, $hoy)
    {
        $dia = function ($texto) use ($hoy) { return date('Y-m-d', strtotime($texto, strtotime($hoy))); };
        switch ($filtros['periodo']) {
            case 'hoy': return [$hoy, $hoy];
            case 'ayer': return [$dia('-1 day'), $dia('-1 day')];
            case '7dias': return [$dia('-6 days'), $hoy];
            case 'mes': return [$dia('first day of this month'), $hoy];
            case 'mes_anterior': return [$dia('first day of last month'), $dia('last day of last month')];
        }
        return [$filtros['desde'], $filtros['hasta']];
    }

    private function errorFechas($desde, $hasta, $hoy)
    {
        foreach ([$desde, $hasta] as $fecha) {
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha)
                return 'Ingrese fechas válidas.';
        }
        if ($desde > $hasta)
            return 'La fecha desde no puede ser mayor que la fecha hasta.';
        if ($desde > $hoy)
            return 'La fecha desde no puede ser posterior a hoy.';
        if ((new \DateTime($desde))->diff(new \DateTime(min($hasta, $hoy)))->days + 1 > self::MAX_DIAS)
            return 'El rango no puede superar ' . self::MAX_DIAS . ' días.';
        return null;
    }

    private function exportar(array $reporte, $cooperativa, array $filtros)
    {
        $archivo = 'Dias_Trabajados_' . preg_replace('/[^A-Za-z0-9]+/', '_', $cooperativa->descripcion) . '_' .
            $reporte['dias'][0] . '_' . end($reporte['dias']);

        return Excel::create($archivo, function ($excel) use ($reporte, $cooperativa, $filtros) {
            $excel->sheet('DIAS TRABAJADOS', function ($sheet) use ($reporte, $cooperativa, $filtros) {
                $this->escribirHoja($sheet, $reporte, $cooperativa, $filtros);
            });
        })->download('xlsx');
    }

    /** Una fila por unidad y una columna por día (SI / NO), con los totales como fórmulas. */
    private function escribirHoja($sheet, array $reporte, $cooperativa, array $filtros)
    {
        $dias = $reporte['dias'];
        $col = function ($i) { return PHPExcel_Cell::stringFromColumnIndex($i); };
        $n = count($dias);
        $primerDia = $col(1);
        $ultimoDia = $col($n);
        list($cSi, $cNo, $cPorcentaje) = [$col($n + 1), $col($n + 2), $col($n + 3)];

        $sheet->setAutoSize(false);
        $sheet->getColumnDimension('A')->setWidth(26);
        for ($i = 1; $i <= $n; $i++)
            $sheet->getColumnDimension($col($i))->setWidth(6.5);
        foreach ([$cSi, $cNo, $cPorcentaje] as $c)
            $sheet->getColumnDimension($c)->setWidth(13);
        $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);

        $estilo = function ($rango, $negrita, $color = null) use ($sheet) {
            $datos = [
                'font' => ['name' => 'Calibri', 'size' => 10, 'bold' => $negrita],
                'alignment' => ['horizontal' => 'center', 'vertical' => 'center', 'wrap' => true],
                'borders' => ['allborders' => ['style' => 'thin', 'color' => ['rgb' => 'BFBFBF']]],
            ];
            if ($color !== null)
                $datos['fill'] = ['type' => 'solid', 'color' => ['rgb' => $color]];
            $sheet->getStyle($rango)->applyFromArray($datos);
        };

        $criterio = self::CRITERIOS[$filtros['criterio']];
        if ($filtros['criterio'] === DiasTrabajadosService::IGNICION)
            $criterio .= ', mínimo ' . $filtros['minimo'] . ' min encendida';
        $sheet->setCellValueExplicit('A1', mb_strtoupper('Días trabajados - ' . $cooperativa->descripcion, 'UTF-8'), 's');
        $sheet->getStyle('A1')->applyFromArray(['font' => ['name' => 'Calibri', 'size' => 14, 'bold' => true]]);
        $sheet->setCellValueExplicit('A2', 'Del ' . date('d/m/Y', strtotime($dias[0])) . ' al ' .
            date('d/m/Y', strtotime(end($dias))) . ' - Criterio: ' . $criterio, 's');

        $f = 4;
        foreach ($reporte['grupos'] as $grupo) {
            if ($grupo['nombre'] !== null) {
                $sheet->setCellValueExplicit("A$f", $grupo['nombre'], 's');
                $sheet->getStyle("A$f")->applyFromArray(['font' => ['name' => 'Calibri', 'size' => 12, 'bold' => true]]);
                $f++;
            }
            $sheet->setCellValueExplicit("A$f", 'UNIDAD', 's');
            foreach ($dias as $i => $dia)
                $sheet->setCellValueExplicit($col($i + 1) . $f, date('d/m', strtotime($dia)), 's');
            $sheet->setCellValueExplicit($cSi . $f, 'TRABAJADOS', 's');
            $sheet->setCellValueExplicit($cNo . $f, 'NO TRABAJADOS', 's');
            $sheet->setCellValueExplicit($cPorcentaje . $f, '% TRABAJADO', 's');
            $sheet->getRowDimension($f)->setRowHeight(30);
            $estilo("A$f:$cPorcentaje$f", true, 'D9E2F3');
            $f++;

            $primera = $f;
            $porcentaje = function ($f) use ($sheet, $cSi, $cNo, $cPorcentaje) {
                $sheet->setCellValue($cPorcentaje . $f, "=IF($cSi$f+$cNo$f=0,\"\",$cSi$f/($cSi$f+$cNo$f))");
            };
            foreach ($grupo['filas'] as $fila) {
                $estilo("A$f:$cPorcentaje$f", false);
                $sheet->setCellValueExplicit("A$f", $fila['unidad'], 's');
                $i = 0;
                $inicio = 1;
                $previo = null;
                foreach ($fila['celdas'] as $celda) {
                    $i++;
                    $estado = $celda['trabajo'] === null ? 'nada' : ($celda['trabajo'] ? 'si' : 'no');
                    if ($estado !== 'nada')
                        $sheet->setCellValueExplicit($col($i) . $f, strtoupper($estado), 's');
                    // El relleno se aplica por tramos seguidos del mismo estado.
                    if ($previo !== null && $estado !== $previo) {
                        $this->rellenar($sheet, $col($inicio) . $f . ':' . $col($i - 1) . $f, $previo);
                        $inicio = $i;
                    }
                    $previo = $estado;
                }
                $this->rellenar($sheet, $col($inicio) . $f . ':' . $col($i) . $f, $previo);
                $sheet->setCellValue($cSi . $f, "=COUNTIF($primerDia$f:$ultimoDia$f,\"SI\")");
                $sheet->setCellValue($cNo . $f, "=COUNTIF($primerDia$f:$ultimoDia$f,\"NO\")");
                $porcentaje($f);
                $f++;
            }
            $ultima = $f - 1;
            $sheet->setCellValueExplicit("A$f", 'UNIDADES QUE TRABAJARON', 's');
            for ($i = 1; $i <= $n; $i++)
                $sheet->setCellValue($col($i) . $f, '=COUNTIF(' . $col($i) . "$primera:" . $col($i) . "$ultima,\"SI\")");
            foreach ([$cSi, $cNo] as $c)
                $sheet->setCellValue($c . $f, "=SUM($c$primera:$c$ultima)");
            $porcentaje($f);
            $estilo("A$f:$cPorcentaje$f", true, 'F2F2F2');
            $sheet->getStyle("A$primera:A$f")->getAlignment()->setHorizontal('left');
            $sheet->getStyle("$cPorcentaje$primera:$cPorcentaje$f")->getNumberFormat()->setFormatCode('0%');
            $f += 2;
        }
        $sheet->setCellValueExplicit("A$f", 'SI: trabajó.  NO: no trabajó.  Vacío: sin datos (no cuenta en los totales).', 's');
    }

    private function rellenar($sheet, $rango, $estado)
    {
        $sheet->getStyle($rango)->applyFromArray(['fill' => ['type' => 'solid', 'color' => ['rgb' => self::COLORES[$estado]]]]);
    }
}
