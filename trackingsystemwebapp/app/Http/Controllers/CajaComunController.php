<?php

namespace App\Http\Controllers;

use App\Conductor;
use App\Cooperativa;
use App\Grupo;
use App\Services\CajaComunService;
use App\Unidad;
use Auth;
use Excel;
use Illuminate\Http\Request;
use PHPExcel_Shared_Date;

/**
 * Despachos > Caja Común: producción diaria por unidad (pantalla y Excel).
 */
class CajaComunController extends Controller
{
    const COLUMNAS = ['FECHA', 'RUTA Y PLACA', 'NOMBRE CONDUCTOR', 'VUELTAS', 'SENSOR INICIAL DELANTERO',
        'SENSOR FINAL DELANTERO', 'PUNTO', 'VALOR PRODUCCION', 'SENSOR INICIAL POSTERIOR 2',
        'SENSOR FINAL POSTERIOR 2', 'PUNTOS PUERTA POSTERIOR 2', 'SENSOR INICIAL POSTERIOR 3',
        'SENSOR FINAL POSTERIOR 3', 'PUNTOS PUERTA POSTERIOR 3'];

    public function index(Request $request, CajaComunService $servicio)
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
            'desde' => $texto('desde', date('Y-m-d')),
            'hasta' => $texto('hasta', date('Y-m-d')),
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
        $dias = [];
        $error = null;

        if ($cooperativa != null) {
            $filtros['cooperativa'] = (string) $cooperativa->_id;
            $unidades = $this->unidadesPermitidas($cooperativa, $user, $tipo);
            $conductores = $this->conductores($cooperativa);
            $grupos = $this->grupos($cooperativa);

            $error = $this->errorFechas($filtros['desde'], $filtros['hasta']);
            if ($error === null) {
                set_time_limit(0);
                ini_set('memory_limit', '1024M');   // rangos de varios meses
                $dias = $servicio->generar($cooperativa, $this->filtrarUnidades($unidades, $grupos, $filtros),
                    $filtros['desde'], $filtros['hasta'], $filtros);
                if ($request->input('exportar') && count($dias))
                    return $this->exportar($dias, $cooperativa, $filtros);
            }
        }

        return view('panel.caja-comun', [
            'cooperativas' => $cooperativas,
            'cooperativa' => $cooperativa,
            'unidades' => $unidades->where('estado', 'A'),
            'conductores' => $conductores,
            'grupos' => $grupos,
            'filtros' => $filtros,
            'dias' => $dias,
            'error' => $error,
        ]);
    }

    /** Grupos, unidades y conductores de la cooperativa elegida en el filtro. */
    public function filtros($id)
    {
        $user = Auth::user();
        $tipo = (int) $user->tipo_usuario->valor;
        if (!in_array($tipo, [1, 2, 3, 4, 5]) || ($tipo != 1 && $id !== (string) $user->cooperativa_id))
            return response()->json(['error' => true], 403);
        $cooperativa = Cooperativa::findOrFail($id);

        $opciones = function ($lista, $texto) {
            return $lista->map(function ($item) use ($texto) {
                return ['id' => (string) $item->_id, 'texto' => trim($texto($item))];
            })->values();
        };
        $nombre = function ($item) { return $item->nombre; };
        return response()->json([
            'grupos' => $opciones($this->grupos($cooperativa), $nombre),
            'unidades' => $opciones($this->unidadesPermitidas($cooperativa, $user, $tipo)->where('estado', 'A'),
                function ($u) { return $u->descripcion . ' ' . $u->placa; }),
            'conductores' => $opciones($this->conductores($cooperativa), $nombre),
        ]);
    }

    private function conductores($cooperativa)
    {
        return Conductor::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('nombre', 'asc')->get(['_id', 'nombre']);
    }

    /** Grupos activos; vacío si la cooperativa no maneja grupos. */
    private function grupos($cooperativa)
    {
        if ($cooperativa->maneja_grupos !== true)
            return collect();
        return Grupo::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();
    }

    /** Todas las unidades de la cooperativa (también inactivas, por el histórico); tipos 4 y 5, solo las suyas. */
    private function unidadesPermitidas($cooperativa, $user, $tipo)
    {
        $query = Unidad::where('cooperativa_id', (string) $cooperativa->_id);
        if ($tipo == 4 || $tipo == 5)
            $query->whereIn('_id', (array) $user->unidades_pertenecientes);
        return $query->orderBy('descripcion', 'asc')->get(['_id', 'descripcion', 'placa', 'grupo_id', 'estado',
            'contador_total_sensor_2', 'contador_total_sensor_3']);
    }

    private function filtrarUnidades($unidades, $grupos, array $filtros)
    {
        $activos = $grupos->map(function ($g) { return (string) $g->_id; })->all();
        return $unidades->filter(function ($unidad) use ($filtros, $activos) {
            if (count($filtros['unidades']) && !in_array((string) $unidad->_id, $filtros['unidades'], true))
                return false;
            if (!count($activos) || $filtros['grupo'] === '')
                return true;
            if ($filtros['grupo'] === 'SIN')
                return !in_array((string) $unidad->grupo_id, $activos, true);
            return (string) $unidad->grupo_id === $filtros['grupo'];
        });
    }

    private function errorFechas($desde, $hasta)
    {
        foreach ([$desde, $hasta] as $fecha) {
            $d = \DateTime::createFromFormat('Y-m-d', $fecha);
            if (!$d || $d->format('Y-m-d') !== $fecha)
                return 'Ingrese fechas válidas.';
        }
        if ($desde > $hasta)
            return 'La fecha desde no puede ser mayor que la fecha hasta.';
        return null;
    }

    /** Excel con el modelo de "CAJA COMUN": una hoja por mes y, en ella, un bloque por día y grupo. */
    private function exportar(array $dias, $cooperativa, array $filtros)
    {
        $porMes = [];
        foreach ($dias as $dia)
            $porMes['CAJA COMUN ' . CajaComunService::nombreMes($dia['dia']) . ' ' . substr($dia['dia'], 0, 4)][] = $dia;
        $valorPunto = $cooperativa->valorPunto();
        $archivo = 'Caja_Comun_' . preg_replace('/[^A-Za-z0-9]+/', '_', $cooperativa->descripcion) . '_' .
            $filtros['desde'] . '_' . $filtros['hasta'];

        return Excel::create($archivo, function ($excel) use ($porMes, $valorPunto) {
            foreach ($porMes as $nombre => $diasMes)
                $excel->sheet($nombre, function ($sheet) use ($diasMes, $valorPunto) {
                    $this->escribirHoja($sheet, $diasMes, $valorPunto);
                });
            $excel->setActiveSheetIndex(0);
        })->download('xlsx');
    }

    private function escribirHoja($sheet, array $dias, $valorPunto)
    {
        $sheet->setAutoSize(false);
        $anchos = [11, 16, 36, 10.5, 10.5, 10.5, 8, 12, 10.5, 10.5, 10.5, 10.5, 10.5, 10.5];
        foreach ($anchos as $i => $ancho)
            $sheet->getColumnDimension(chr(65 + $i))->setWidth($ancho);
        $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);

        $fuente = function ($tamano, $negrita) {
            return ['name' => 'Calibri', 'size' => $tamano, 'bold' => $negrita];
        };
        $relleno = function ($rgb) {
            return ['type' => 'solid', 'color' => ['rgb' => $rgb]];
        };
        $centro = ['horizontal' => 'center', 'vertical' => 'center', 'wrap' => true];
        $titulo = function ($f, $texto, $alto, $tamano, $color) use ($sheet, $fuente, $relleno, $centro) {
            $sheet->mergeCells("A$f:N$f");
            $sheet->setCellValueExplicit("A$f", $texto, 's');
            $sheet->getRowDimension($f)->setRowHeight($alto);
            $sheet->getStyle("A$f:N$f")->applyFromArray(['font' => $fuente($tamano, true), 'fill' => $relleno($color),
                'alignment' => $centro, 'borders' => ['outline' => ['style' => 'medium']]]);
        };

        $f = 1;
        foreach ($dias as $dia) {
            $titulo($f++, $dia['titulo'], 24, 18, 'FFFF00');
            foreach ($dia['grupos'] as $grupo) {
                if ($grupo['nombre'] !== null)
                    $titulo($f++, mb_strtoupper($grupo['nombre'], 'UTF-8'), 18, 12, 'D9D9D9');

                $inicio = $f;
                foreach (self::COLUMNAS as $i => $columna)
                    $sheet->setCellValueExplicit(chr(65 + $i) . $f, $columna, 's');
                $sheet->getRowDimension($f)->setRowHeight(36);
                $sheet->getStyle("A$f:N$f")->applyFromArray(['font' => $fuente(8, true),
                    'fill' => $relleno('B4C6E7'), 'alignment' => $centro]);
                $f++;

                $primera = $f;
                foreach ($grupo['filas'] as $fila) {
                    list($anio, $mes, $d) = explode('-', $fila['dia']);
                    $sheet->setCellValue("A$f", PHPExcel_Shared_Date::FormattedPHPToExcel((int) $anio, (int) $mes, (int) $d));
                    $sheet->setCellValueExplicit("B$f", $fila['unidad'], 's');
                    $sheet->setCellValueExplicit("C$f", $fila['conductor'], 's');
                    $sheet->setCellValue("D$f", $fila['vueltas']);
                    if ($fila['inicial'] !== null)
                        $sheet->setCellValue("E$f", $fila['inicial']);
                    if ($fila['puntos'] !== null) {
                        $sheet->setCellValue("F$f", $fila['final']);
                        $sheet->setCellValue("G$f", "=F$f-E$f");
                        $sheet->setCellValue("H$f", "=G$f*" . $valorPunto);
                    }
                    $sheet->setCellValue("I$f", $fila['inicial_2']);
                    $sheet->setCellValue("J$f", $fila['final_2']);
                    $sheet->setCellValue("K$f", "=J$f-I$f");
                    $sheet->setCellValue("L$f", $fila['inicial_3']);
                    $sheet->setCellValue("M$f", $fila['final_3']);
                    $sheet->setCellValue("N$f", "=M$f-L$f");
                    $f++;
                }
                $ultima = $f - 1;
                $sheet->getStyle("A$primera:N$ultima")->applyFromArray(['font' => $fuente(10, false),
                    'alignment' => ['vertical' => 'center', 'wrap' => true]]);
                $sheet->getStyle("A$primera:A$ultima")->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $sheet->getStyle("H$primera:H$ultima")->getNumberFormat()->setFormatCode('0.00');
                $sheet->getStyle("D$primera:D$ultima")->getAlignment()->setHorizontal('center');
                $sheet->getStyle("A$inicio:N$ultima")->applyFromArray(['borders' => [
                    'allborders' => ['style' => 'thin'], 'outline' => ['style' => 'medium']]]);
            }
            $f += 2;
        }
    }
}
