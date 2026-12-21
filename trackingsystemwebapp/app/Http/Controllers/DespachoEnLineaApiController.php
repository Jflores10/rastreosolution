<?php

namespace App\Http\Controllers;

use App\Ruta;
use App\Services\DespachoEnLineaService;
use Auth;
use Illuminate\Http\Request;

/**
 * API v2 de "Despachos en línea" para la app: mismos datos que la pantalla web
 * (DespachoEnLineaController@datos con ruta "T"), con autenticación básica.
 *
 * Parámetros: cooperativa_id (obligatorio), rutas[] (opcional, vacío = todas),
 * desde / hasta (Y-m-d, opcionales; sin fechas = hoy).
 */
class DespachoEnLineaApiController extends Controller
{
    public function datos_v2(Request $request, DespachoEnLineaService $servicio)
    {
        set_time_limit(0);
        $user = Auth::user();
        $tipo = (int) $user->tipo_usuario->valor;
        if (!in_array($tipo, [1, 2, 3, 4, 5]))
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Sin permisos.'], 403);

        // Socio / despachador especial: solo sus unidades
        $unidades = ($tipo == 4 || $tipo == 5) ? (array) ($user->unidades_pertenecientes ?? []) : null;

        // Filtro de fechas (Y-m-d); sin fechas = hoy
        $hoy = date('Y-m-d');
        $fechaDesde = (string) $request->input('desde', $hoy);
        $fechaHasta = (string) $request->input('hasta', $fechaDesde);
        foreach ([$fechaDesde, $fechaHasta] as $f) {
            $d = \DateTime::createFromFormat('Y-m-d', $f);
            if (!$d || $d->format('Y-m-d') !== $f)
                return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Fecha inválida.'], 422);
        }
        if ($fechaDesde > $fechaHasta)
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'La fecha desde no puede ser mayor que la fecha hasta.'], 422);
        // Solo el día actual muestra despachos en curso; fechas pasadas / rangos solo culminados
        $soloCulminados = !($fechaDesde === $hoy && $fechaHasta === $hoy);

        $cooperativa = trim((string) $request->input('cooperativa_id'));
        if ($cooperativa === '' || ($tipo != 1 && $cooperativa !== (string) $user->cooperativa_id))
            return response()->json(['error' => true, 'api_version' => 'v2', 'message' => 'Sin permisos.'], 403);

        $query = Ruta::delUsuario(Ruta::orderBy('descripcion'))->where('cooperativa_id', $cooperativa)
            ->where('tipo_ruta', '!=', 'H')->where('estado', 'A');
        // Rutas elegidas en el filtro (sin "rutas" = todas)
        $seleccion = array_filter((array) $request->input('rutas', []));
        if (count($seleccion) > 0)
            $query->whereIn('_id', array_values($seleccion));
        $rutas = $query->get()->sort(function ($a, $b) {
            return strnatcasecmp((string) $a->descripcion, (string) $b->descripcion);
        });

        $bloques = [];
        foreach ($rutas as $objRuta) {
            $bloque = $servicio->datosRuta($objRuta, $unidades, $fechaDesde, $fechaHasta, $soloCulminados);
            $bloque['ruta_id'] = (string) $objRuta->_id;
            $bloques[] = $bloque;
        }

        return response()->json([
            'error' => false,
            'api_version' => 'v2',
            'rutas' => $bloques,
            'actualizado' => date('H:i:s'),
        ]);
    }
}
