<?php

namespace App;

use Moloquent;
use Auth;

/**
 * Grupo de unidades dentro de una cooperativa (solo se usa si la cooperativa tiene
 * "maneja_grupos"). La pertenencia se guarda en la unidad (unidads.grupo_id), así una
 * unidad solo puede estar en un grupo a la vez.
 */
class Grupo extends Moloquent
{
    protected $fillable = [
        'nombre', 'descripcion', 'color', 'orden', 'cooperativa_id', 'estado',
        'creador_id', 'modificador_id'
    ];

    // Color por defecto del encabezado del grupo en homev2.
    const COLOR_DEFECTO = '#2A62BC';

    public function cooperativa()
    {
        return $this->belongsTo('App\Cooperativa');
    }

    public function creador()
    {
        return $this->belongsTo('App\User');
    }

    public function modificador()
    {
        return $this->belongsTo('App\User');
    }

    public function unidades()
    {
        return $this->hasMany('App\Unidad');
    }

    // Tipo 1 (superadmin) ve todos; el resto solo los de su cooperativa.
    public function scopePermitido($query)
    {
        $user = Auth::user();
        if ($user->tipo_usuario->valor != 1)
            $query->where('cooperativa_id', (string) $user->cooperativa_id);
        return $query;
    }

    public static function normalizarColor($color)
    {
        $color = trim((string) $color);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? strtoupper($color) : self::COLOR_DEFECTO;
    }

    /**
     * Datos para agrupar la lista de unidades de homev2. null si la cooperativa no
     * maneja grupos. Si los maneja: [ ['id','nombre','descripcion','color','unidades' => [ids]], ... ]
     * en el orden en que se muestran.
     */
    public static function datosHome($cooperativaId)
    {
        if (empty($cooperativaId))
            return null;
        $cooperativa = Cooperativa::find((string) $cooperativaId);
        if ($cooperativa == null || $cooperativa->maneja_grupos !== true)
            return null;

        $grupos = self::where('cooperativa_id', (string) $cooperativa->_id)->where('estado', 'A')
            ->orderBy('orden', 'asc')->orderBy('nombre', 'asc')->get();

        $porGrupo = [];
        foreach ($grupos as $grupo)
            $porGrupo[(string) $grupo->_id] = [];

        $unidades = Unidad::where('cooperativa_id', (string) $cooperativa->_id)
            ->whereIn('grupo_id', array_keys($porGrupo))->get(['_id', 'grupo_id']);
        foreach ($unidades as $unidad)
            $porGrupo[(string) $unidad->grupo_id][] = (string) $unidad->_id;

        $datos = [];
        foreach ($grupos as $grupo) {
            $datos[] = [
                'id' => (string) $grupo->_id,
                'nombre' => $grupo->nombre,
                'descripcion' => $grupo->descripcion,
                'color' => self::normalizarColor($grupo->color),
                'unidades' => $porGrupo[(string) $grupo->_id],
            ];
        }
        return $datos;
    }

    /**
     * Filas (con 'grupo_id') en bloques ['nombre','color','filas'], en el orden de los grupos y al
     * final las que no tienen grupo; un solo bloque con nombre null si $grupos está vacío.
     */
    public static function separarFilas(array $filas, $grupos)
    {
        if (!count($filas))
            return [];
        if (!count($grupos))
            return [['nombre' => null, 'color' => null, 'filas' => $filas]];

        $bloques = [];
        foreach ($grupos as $grupo)
            $bloques[(string) $grupo->_id] = ['nombre' => $grupo->nombre,
                'color' => self::normalizarColor($grupo->color), 'filas' => []];
        $bloques['sin_grupo'] = ['nombre' => 'Sin grupo', 'color' => '#777777', 'filas' => []];
        foreach ($filas as $fila)
            $bloques[isset($bloques[$fila['grupo_id']]) ? $fila['grupo_id'] : 'sin_grupo']['filas'][] = $fila;
        return array_values(array_filter($bloques, function ($b) { return count($b['filas']) > 0; }));
    }
}
