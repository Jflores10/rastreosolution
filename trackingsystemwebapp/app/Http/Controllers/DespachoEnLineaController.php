<?php

namespace App\Http\Controllers;

use App\Cooperativa;
use App\Ruta;
use App\Services\DespachoEnLineaService;
use Auth;

/**
 * Pantalla "Despachos en línea": cumplimiento del día por ruta (formato tipo tarjeta),
 * actualizado automáticamente.
 */
class DespachoEnLineaController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    private function tipoUsuario()
    {
        return (int) Auth::user()->tipo_usuario->valor;
    }

    public function index()
    {
        if (!in_array($this->tipoUsuario(), [1, 2, 3, 4, 5]))
            return view('panel.error', ['mensaje_acceso' => 'No posee suficientes permisos para poder ingresar a este sitio.']);

        // Mismo filtro que el scope "permitida" (se aplica directo: el scope encadenado falla con count(null) en este entorno)
        $query = Cooperativa::orderBy('descripcion', 'asc')->where('estado', 'A');
        if ($this->tipoUsuario() != 1)
            $query->where('_id', Auth::user()->cooperativa_id);
        $cooperativas = $query->get();
        return view('panel.despachos-en-linea', ['cooperativas' => $cooperativas]);
    }

    public function datos($ruta, DespachoEnLineaService $servicio)
    {
        set_time_limit(0);
        $tipo = $this->tipoUsuario();
        if (!in_array($tipo, [1, 2, 3, 4, 5]))
            return response()->json(['error' => true, 'message' => 'Sin permisos.'], 403);

        $user = Auth::user();
        // Socio / despachador especial: solo sus unidades
        $unidades = ($tipo == 4 || $tipo == 5) ? (array) ($user->unidades_pertenecientes ?? []) : null;

        // Filtro de fechas (Y-m-d); sin fechas = hoy
        $hoy = date('Y-m-d');
        $fechaDesde = (string) request()->input('desde', $hoy);
        $fechaHasta = (string) request()->input('hasta', $fechaDesde);
        foreach ([$fechaDesde, $fechaHasta] as $f) {
            $d = \DateTime::createFromFormat('Y-m-d', $f);
            if (!$d || $d->format('Y-m-d') !== $f)
                return response()->json(['error' => true, 'message' => 'Fecha inválida.'], 422);
        }
        if ($fechaDesde > $fechaHasta)
            return response()->json(['error' => true, 'message' => 'La fecha desde no puede ser mayor que la fecha hasta.'], 422);
        // Solo el día actual muestra despachos en curso; para fechas pasadas / rangos se muestran
        // únicamente los culminados (igual que el módulo Reportes)
        $soloCulminados = !($fechaDesde === $hoy && $fechaHasta === $hoy);

        // "T" = todas las rutas de la cooperativa
        if ($ruta === 'T') {
            $cooperativa = (string) request()->input('cooperativa');
            if ($cooperativa === '' || ($tipo != 1 && $cooperativa !== (string) $user->cooperativa_id))
                return response()->json(['error' => true, 'message' => 'Sin permisos.'], 403);

            $bloques = [];
            $query = Ruta::delUsuario(Ruta::orderBy('descripcion'))->where('cooperativa_id', $cooperativa)
                ->where('tipo_ruta', '!=', 'H')->where('estado', 'A');
            // Rutas elegidas en el filtro (sin "rutas" = todas)
            $seleccion = array_filter((array) request()->input('rutas', []));
            if (count($seleccion) > 0)
                $query->whereIn('_id', array_values($seleccion));
            $rutas = $query->get()->sort(function ($a, $b) {
                return strnatcasecmp((string) $a->descripcion, (string) $b->descripcion);
            });
            foreach ($rutas as $objRuta)
                $bloques[] = $servicio->datosRuta($objRuta, $unidades, $fechaDesde, $fechaHasta, $soloCulminados);
            return response()->json(['rutas' => $bloques, 'actualizado' => date('H:i:s')]);
        }

        $objRuta = Ruta::findOrFail($ruta);
        if (($tipo != 1 && (string) $objRuta->cooperativa_id !== (string) $user->cooperativa_id)
            || !Ruta::permitidaAlUsuario($objRuta->_id))
            return response()->json(['error' => true, 'message' => 'Sin permisos.'], 403);

        return response()->json($servicio->datosRuta($objRuta, $unidades, $fechaDesde, $fechaHasta, $soloCulminados));
    }
}
