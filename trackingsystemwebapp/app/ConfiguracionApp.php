<?php

namespace App;

use Moloquent as Model;

/**
 * Configuración global de la aplicación móvil (un solo documento).
 *
 * Controla la actualización obligatoria: si el build instalado en el teléfono
 * (número después del "+" en la versión de Flutter, p. ej. 1.0.3+20 → 20) es
 * menor que el build mínimo de su plataforma, la app se bloquea y pide actualizar
 * desde la URL configurada.
 */
class ConfiguracionApp extends Model
{
    const PLATAFORMAS = ['android', 'ios'];

    protected $collection = 'configuracion_app';

    protected $fillable = [
        'android_build_minimo', 'android_url',
        'ios_build_minimo', 'ios_url',
        'mensaje', 'actualizado_por',
    ];

    protected $dates = ['created_at', 'updated_at'];

    /** Documento único de configuración (sin guardar si aún no existe). */
    public static function actual()
    {
        return static::orderBy('created_at', 'asc')->first() ?: new static([
            'android_build_minimo' => 0,
            'android_url' => '',
            'ios_build_minimo' => 0,
            'ios_url' => '',
            'mensaje' => '',
        ]);
    }

    /** Datos que recibe la app para una plataforma ("android" | "ios"). */
    public function paraPlataforma($plataforma)
    {
        return [
            'plataforma' => $plataforma,
            'build_minimo' => (int) ($this->{$plataforma . '_build_minimo'} ?? 0),
            'url' => (string) ($this->{$plataforma . '_url'} ?? ''),
            'mensaje' => (string) ($this->mensaje ?? ''),
        ];
    }
}
