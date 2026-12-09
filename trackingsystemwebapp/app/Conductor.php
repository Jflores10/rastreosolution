<?php

namespace App;

use Moloquent;
use Auth;
class Conductor extends Moloquent
{
    protected $fillable = [
        'cedula','nombre','estado' ,'creador_id', 'modificador_id', 'cooperativa_id',
        'direccion', 'operadora', 'telefono', 'celular', 'email','tipo_licencia',
        'exportado_atm','fecha_exportacion', 'codigo', 'fecha_caducidad_licencia'
    ];

    // "nombre_mostrar" viaja también en el JSON (pantallas que arman el ticket/reporte en JS).
    protected $appends = ['nombre_mostrar'];

    /**
     * Texto con el que se muestra al conductor en homev2, despachos y reportes:
     * el código del conductor si está ingresado; si no, su nombre.
     */
    public function getNombreMostrarAttribute()
    {
        $codigo = trim((string) ($this->attributes['codigo'] ?? ''));
        return $codigo !== '' ? $codigo : ($this->attributes['nombre'] ?? '');
    }

    // Código normalizado (sin espacios a los lados; vacío = null).
    public static function normalizarCodigo($codigo)
    {
        $codigo = trim((string) $codigo);
        return $codigo === '' ? null : $codigo;
    }

    // ¿Otro conductor de la misma cooperativa ya usa este código? (sin distinguir mayúsculas)
    public static function codigoRepetido($codigo, $cooperativaId, $exceptoId = null)
    {
        if ($codigo === null) return false;
        $query = self::where('cooperativa_id', $cooperativaId)
            ->where('codigo', 'regexp', '/^' . preg_quote($codigo, '/') . '$/i');
        if ($exceptoId) $query->where('_id', '!=', $exceptoId);
        return $query->count() > 0;
    }
    public function creador()
    {
        return $this->belongsTo('App\User');
    }
    public function modificador()
    {
        return $this->belongsTo('App\User');
    }
    public function cooperativa()
    {
        return $this->belongsTo('App\Cooperativa');
    }
    public function scopePermitido($query, $cooperativa = null) {
        $user = Auth::user();
        $tipo_usuario = $user->tipo_usuario->valor;
        if ($tipo_usuario != 1)
        {
            $query->where('cooperativa_id', $user->cooperativa_id);
            if ($tipo_usuario == 4) 
                $query->whereIn('_id', $user->unidades_pertenecientes);
        }
        else if ($cooperativa != null)
            $query->where('cooperativa_id', $cooperativa);
        return $query;
    }
}
