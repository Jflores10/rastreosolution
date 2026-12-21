<?php

namespace App\Http\Controllers;

use App\Cooperativa;
use App\Grupo;
use App\Services\CajaComunService;
use App\Unidad;
use Auth;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Unidades > Pasajeros en línea: contadores de pasajeros por sensor (1, 2 y 3).
 * Misma lógica que "Pasajeros en vivo" de la app (lib/widgets/live_sensor_counters.dart):
 *
 * - Hoy (en vivo): contadores guardados en la unidad (contador_diario*, contador_total*); la
 *   pantalla los actualiza con el SSE de la cooperativa (evento `unidad.contador`).
 * - Ayer / Rango: lecturas del equipo registradas en esos días (CajaComunService).
 * - CM (cooperativas con contador manual): CMH / CMA del sensor 1 y su diferencia.
 * - Pasajeros y costo del periodo: sensor 1 (delantero) x valor del punto de la cooperativa.
 */
class PasajerosEnLineaController extends Controller
{
    const TIPOS = [1, 2, 4, 5];
    const MAX_RANGO_DIAS = 31;

    private function tipoUsuario()
    {
        return (int) Auth::user()->tipo_usuario->valor;
    }

    public function index()
    {
        if (!in_array($this->tipoUsuario(), self::TIPOS))
            return view('panel.error', ['mensaje_acceso' => 'No posee suficientes permisos para poder ingresar a este sitio.']);

        $query = Cooperativa::orderBy('descripcion', 'asc')->where('estado', 'A');
        if ($this->tipoUsuario() != 1)
            $query->where('_id', Auth::user()->cooperativa_id);

        return view('panel.pasajeros-en-linea', [
            'cooperativas' => $query->get(['_id', 'descripcion']),
            'maxRangoDias' => self::MAX_RANGO_DIAS,
        ]);
    }

    /**
     * Contadores del periodo. Parámetros: cooperativa, periodo (hoy | ayer | rango),
     * desde / hasta (Y-m-d, solo rango; máximo MAX_RANGO_DIAS días).
     */
    public function datos(Request $request, CajaComunService $servicio)
    {
        $user = Auth::user();
        $tipo = $this->tipoUsuario();
        if (!in_array($tipo, self::TIPOS))
            return response()->json(['error' => true, 'message' => 'Sin permisos.'], 403);

        $coopId = trim((string) $request->input('cooperativa'));
        if ($coopId === '' || ($tipo != 1 && $coopId !== (string) $user->cooperativa_id))
            return response()->json(['error' => true, 'message' => 'Sin permisos.'], 403);
        $cooperativa = Cooperativa::find($coopId);
        if ($cooperativa == null)
            return response()->json(['error' => true, 'message' => 'Cooperativa no encontrada.'], 404);

        $hoy = date('Y-m-d');
        $periodo = (string) $request->input('periodo', 'hoy');
        if ($periodo === 'ayer') {
            $desde = $hasta = Carbon::parse($hoy)->subDay()->format('Y-m-d');
        } elseif ($periodo === 'rango') {
            $desde = (string) $request->input('desde');
            $hasta = (string) $request->input('hasta');
            foreach ([$desde, $hasta] as $f) {
                $d = \DateTime::createFromFormat('Y-m-d', $f);
                if (!$d || $d->format('Y-m-d') !== $f)
                    return response()->json(['error' => true, 'message' => 'Fecha inválida.'], 422);
            }
            if ($desde > $hasta)
                return response()->json(['error' => true, 'message' => 'La fecha desde no puede ser mayor que la fecha hasta.'], 422);
            if ($hasta > $hoy)
                return response()->json(['error' => true, 'message' => 'La fecha hasta no puede ser posterior a hoy.'], 422);
            if (Carbon::parse($desde)->diffInDays(Carbon::parse($hasta)) + 1 > self::MAX_RANGO_DIAS)
                return response()->json(['error' => true, 'message' => 'El rango puede tener como máximo ' . self::MAX_RANGO_DIAS . ' días.'], 422);
        } else {
            $periodo = 'hoy';
            $desde = $hasta = $hoy;
        }
        $enVivo = $periodo === 'hoy';

        // Unidades activas de la cooperativa; socio / despachador especial: solo las suyas.
        $query = Unidad::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A');
        if ($tipo == 4 || $tipo == 5)
            $query->whereIn('_id', (array) $user->unidades_pertenecientes);
        $unidades = $query->get(['_id', 'descripcion', 'placa', 'grupo_id',
            'contador_diario', 'contador_diario_sensor_2', 'contador_diario_sensor_3',
            'contador_total', 'contador_total_sensor_2', 'contador_total_sensor_3'])
            ->sort(function ($a, $b) { return strnatcasecmp((string) $a->descripcion, (string) $b->descripcion); })
            ->values();

        set_time_limit(0);
        $ids = $unidades->map(function ($u) { return (string) $u->_id; })->all();
        $contadorManual = $cooperativa->contador_manual === true;

        // CMH / CMA: contador manual del último día del periodo y del día anterior.
        $cmHoy = $cmAyer = [];
        if ($contadorManual && count($ids)) {
            $cmHoy = $servicio->primerManualDia($ids, $hasta);
            $cmAyer = $servicio->primerManualDia($ids, Carbon::parse($hasta)->subDay()->format('Y-m-d'));
        }
        $lecturas = (!$enVivo && count($ids)) ? $servicio->lecturasSensoresRango($ids, $desde, $hasta) : [];

        $grupos = $this->grupos($cooperativa);
        $filas = [];
        foreach ($unidades as $u) {
            $uid = (string) $u->_id;
            if ($enVivo) {
                $diario = [$this->entero($u->contador_diario), $this->entero($u->contador_diario_sensor_2), $this->entero($u->contador_diario_sensor_3)];
                $total = [$this->entero($u->contador_total), $this->entero($u->contador_total_sensor_2), $this->entero($u->contador_total_sensor_3)];
            } else {
                $diario = isset($lecturas[$uid]) ? $lecturas[$uid]['diario'] : [0, 0, 0];
                $total = isset($lecturas[$uid]) ? $lecturas[$uid]['total'] : [0, 0, 0];
            }
            $grupoId = (string) $u->grupo_id;
            $filas[] = [
                'id' => $uid,
                'unidad' => (string) ($u->descripcion ?: ($u->placa ?: 'Unidad')),
                'placa' => (string) $u->placa,
                'grupo_id' => isset($grupos[$grupoId]) ? $grupoId : null,
                'diario' => $diario,
                'total' => $total,
                'cm_hoy' => array_key_exists($uid, $cmHoy) ? $cmHoy[$uid] : null,
                'cm_ayer' => array_key_exists($uid, $cmAyer) ? $cmAyer[$uid] : null,
            ];
        }

        return response()->json([
            'error' => false,
            'periodo' => $periodo,
            'en_vivo' => $enVivo,
            'desde' => $desde,
            'hasta' => $hasta,
            'cooperativa' => [
                'id' => (string) $cooperativa->_id,
                'valor_punto' => $cooperativa->valorPunto(),
                'contador_manual' => $contadorManual,
            ],
            'grupos' => array_values($grupos),
            'unidades' => $filas,
            'actualizado' => date('H:i:s'),
        ]);
    }

    /** Grupos activos de la cooperativa en su orden (vacío si no maneja grupos), por id. */
    private function grupos($cooperativa)
    {
        if ($cooperativa->maneja_grupos !== true)
            return [];
        $grupos = [];
        $lista = Grupo::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get(['_id', 'nombre', 'color']);
        foreach ($lista as $g) {
            $grupos[(string) $g->_id] = [
                'id' => (string) $g->_id,
                'nombre' => (string) $g->nombre,
                'color' => Grupo::normalizarColor($g->color),
            ];
        }
        return $grupos;
    }

    private function entero($v)
    {
        return is_numeric($v) ? (int) $v : 0;
    }
}
