<?php

namespace App\Http\Controllers;

use App\Cooperativa;
use App\Grupo;
use App\Unidad;
use Auth;
use Illuminate\Http\Request;
use Validator;

/**
 * Grupos de unidades por cooperativa (menú Unidades > Grupos).
 * Lo usan el superadmin (todas las cooperativas) y el administrador (tipo 2, solo la suya).
 * Las unidades de cada grupo se eligen desde el propio grupo; la pertenencia se guarda en
 * unidads.grupo_id, por lo que una unidad solo puede estar en un grupo.
 */
class GrupoController extends Controller
{
    private function tipoUsuario()
    {
        return (string) Auth::user()->tipo_usuario->valor;
    }

    private function puedeGestionar()
    {
        return Auth::user()->estado == 'A' && in_array($this->tipoUsuario(), ['1', '2'], true);
    }

    private function sinPermiso($json = true)
    {
        if ($json)
            return response()->json(['error' => true, 'messages' => ['general' => ['No posee permisos para esta acción.']]], 403);
        $mensaje = Auth::user()->estado == 'A'
            ? 'No posee suficientes permisos para poder ingresar a este sitio.'
            : 'En este momento su usuario se encuentra suspendido.';
        return view('panel.error', ['mensaje_acceso' => $mensaje]);
    }

    // Cooperativa sobre la que puede trabajar el usuario: el superadmin elige, el resto usa la suya.
    private function cooperativaPermitida($cooperativaId)
    {
        if ($this->tipoUsuario() != '1')
            $cooperativaId = Auth::user()->cooperativa_id;
        return empty($cooperativaId) ? null : Cooperativa::find((string) $cooperativaId);
    }

    private function grupoPermitido($id)
    {
        return Grupo::permitido()->where('_id', $id)->first();
    }

    public function index(Request $request)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso(false);

        $cooperativas = Cooperativa::permitida()->where('estado', 'A')->orderBy('descripcion', 'asc')->get();
        $cooperativaId = $this->tipoUsuario() == '1'
            ? (string) $request->input('cooperativa', '')
            : (string) Auth::user()->cooperativa_id;
        $search = trim((string) $request->input('search', ''));

        $query = Grupo::permitido()->orderBy('cooperativa_id')->orderBy('orden', 'asc')->orderBy('nombre', 'asc');
        if ($cooperativaId !== '')
            $query->where('cooperativa_id', $cooperativaId);
        if ($search !== '')
            $query->where('nombre', 'like', '%' . $search . '%');
        $grupos = $query->paginate(15);
        $grupos->appends(['cooperativa' => $cooperativaId, 'search' => $search]);

        // Cantidad de unidades por grupo (una sola consulta para la página)
        $ids = $grupos->getCollection()->map(function ($g) { return (string) $g->_id; })->all();
        $cantidades = array_fill_keys($ids, 0);
        if (count($ids)) {
            foreach (Unidad::whereIn('grupo_id', $ids)->get(['grupo_id']) as $u)
                $cantidades[(string) $u->grupo_id]++;
        }

        $nombresCooperativas = [];
        foreach ($cooperativas as $c)
            $nombresCooperativas[(string) $c->_id] = $c;

        return view('panel.lista-grupos', [
            'grupos' => $grupos,
            'cooperativas' => $cooperativas,
            'nombresCooperativas' => $nombresCooperativas,
            'cantidades' => $cantidades,
            'cooperativaId' => $cooperativaId,
            'search' => $search,
            'esSuperadmin' => $this->tipoUsuario() == '1',
        ]);
    }

    public function show($id)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso();
        $grupo = $this->grupoPermitido($id);
        if ($grupo == null)
            abort(404);

        $datos = $grupo->toArray();
        $datos['unidades'] = Unidad::where('grupo_id', (string) $grupo->_id)->get(['_id'])
            ->map(function ($u) { return (string) $u->_id; })->values()->all();
        return response()->json($datos);
    }

    // Unidades activas de una cooperativa, con el grupo al que pertenecen (para el selector del modal).
    public function unidades($cooperativa)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso();
        $coop = $this->cooperativaPermitida($cooperativa);
        if ($coop == null)
            return response()->json([]);

        $grupos = [];
        foreach (Grupo::where('cooperativa_id', (string) $coop->_id)->get(['_id', 'nombre']) as $g)
            $grupos[(string) $g->_id] = $g->nombre;

        $unidades = Unidad::where('cooperativa_id', (string) $coop->_id)->where('estado', 'A')
            ->orderBy('descripcion', 'asc')->get(['_id', 'descripcion', 'placa', 'grupo_id']);

        return response()->json($unidades->map(function ($u) use ($grupos) {
            $grupoId = $u->grupo_id ? (string) $u->grupo_id : null;
            return [
                '_id' => (string) $u->_id,
                'descripcion' => $u->descripcion,
                'placa' => $u->placa,
                'grupo_id' => $grupoId,
                'grupo_nombre' => ($grupoId && isset($grupos[$grupoId])) ? $grupos[$grupoId] : null,
            ];
        })->values());
    }

    private function validar(Request $request, $cooperativa, $grupoId = null)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|max:100',
            'descripcion' => 'nullable|max:255',
            'orden' => 'nullable|integer|min:0|max:9999',
            'unidades' => 'nullable|array',
        ], [
            'nombre.required' => 'El nombre es obligatorio.',
            'nombre.max' => 'El nombre no debe superar los 100 caracteres.',
            'descripcion.max' => 'La descripción no debe superar los 255 caracteres.',
            'orden.integer' => 'El orden debe ser un número entero.',
            'orden.min' => 'El orden no puede ser negativo.',
        ]);
        $validator->after(function ($validator) use ($request, $cooperativa, $grupoId) {
            if ($cooperativa == null) {
                $validator->errors()->add('cooperativa_id', 'Seleccione una cooperativa.');
                return;
            }
            // Nombre único dentro de la cooperativa
            $repetido = Grupo::where('cooperativa_id', (string) $cooperativa->_id)
                ->where('nombre', trim((string) $request->input('nombre')));
            if ($grupoId)
                $repetido->where('_id', '!=', $grupoId);
            if ($repetido->first() != null)
                $validator->errors()->add('nombre', 'Ya existe un grupo con ese nombre en la cooperativa.');
        });
        return $validator;
    }

    private function llenar(Grupo $grupo, Request $request, Cooperativa $cooperativa)
    {
        $grupo->nombre = trim((string) $request->input('nombre'));
        $grupo->descripcion = trim((string) $request->input('descripcion', ''));
        $grupo->color = Grupo::normalizarColor($request->input('color'));
        $grupo->orden = (int) $request->input('orden', 0);
        $grupo->cooperativa_id = (string) $cooperativa->_id;
        $grupo->estado = $request->input('estado') === 'I' ? 'I' : 'A';
        $grupo->modificador_id = Auth::user()->_id;
    }

    // Deja en el grupo exactamente las unidades indicadas (solo de su cooperativa).
    // Una unidad que estaba en otro grupo se mueve a este.
    private function asignarUnidades(Grupo $grupo, $ids)
    {
        $grupoId = (string) $grupo->_id;
        $ids = array_values(array_unique(array_filter(array_map('strval', (array) $ids))));
        $validas = count($ids)
            ? Unidad::where('cooperativa_id', (string) $grupo->cooperativa_id)->whereIn('_id', $ids)->get(['_id'])
                ->map(function ($u) { return (string) $u->_id; })->all()
            : [];

        $salen = Unidad::where('grupo_id', $grupoId);
        if (count($validas))
            $salen->whereNotIn('_id', $validas);
        $salen->unset('grupo_id');

        if (count($validas))
            Unidad::whereIn('_id', $validas)->update(['grupo_id' => $grupoId]);
    }

    public function store(Request $request)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso();
        $cooperativa = $this->cooperativaPermitida($request->input('cooperativa_id'));
        $validator = $this->validar($request, $cooperativa);
        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);

        $grupo = new Grupo();
        $this->llenar($grupo, $request, $cooperativa);
        $grupo->creador_id = Auth::user()->_id;
        $grupo->save();
        $this->asignarUnidades($grupo, $request->input('unidades', []));
        return response()->json(['error' => false, 'grupo' => $grupo]);
    }

    public function update(Request $request, $id)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso();
        $grupo = $this->grupoPermitido($id);
        if ($grupo == null)
            abort(404);
        $cooperativa = $this->cooperativaPermitida($request->input('cooperativa_id'));
        $validator = $this->validar($request, $cooperativa, $grupo->_id);
        if ($validator->fails())
            return response()->json(['error' => true, 'messages' => $validator->errors()]);

        $this->llenar($grupo, $request, $cooperativa);
        $grupo->save();
        $this->asignarUnidades($grupo, $request->input('unidades', []));
        return response()->json(['error' => false, 'grupo' => $grupo]);
    }

    // Elimina el grupo; sus unidades quedan sin grupo.
    public function destroy($id)
    {
        if (!$this->puedeGestionar())
            return $this->sinPermiso();
        $grupo = $this->grupoPermitido($id);
        if ($grupo == null)
            abort(404);
        Unidad::where('grupo_id', (string) $grupo->_id)->unset('grupo_id');
        $grupo->delete();
        return response()->json(['error' => false]);
    }
}
