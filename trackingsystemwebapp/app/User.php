<?php

namespace App;

use Illuminate\Notifications\Notifiable;
use Jenssegers\Mongodb\Auth\User as Authenticatable;
use Auth;
class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'name', 'email', 'password','tipo_usuario_id','correo', 'operadora', 'telefono',
        'creador_id', 'modificador_id','estado', 'cooperativa_id', 'unidades_id',
        'unidades_pertenecientes','rutas_pertenecientes','ip','activar_ips','sesion_unica','equipo_autorizado'
    ];

    protected $hidden = [
        'password', 'remember_token', 'sesion_token', 'sesion_id',
    ];

    private $rutasPermitidas = false;

    /**
     * Rutas a las que está limitado el usuario: null = todas. Solo el Despachador Especial
     * (tipo 5) con rutas asignadas tiene límite. Una ruta padre incluye sus rutas hijas.
     */
    public function rutasPermitidas()
    {
        if ($this->rutasPermitidas === false) {
            $this->rutasPermitidas = null;
            $ids = array_values(array_filter(array_map('strval', (array) $this->rutas_pertenecientes)));
            if (count($ids) && $this->tipo_usuario != null && $this->tipo_usuario->valor == 5) {
                $hijas = Ruta::whereIn('ruta_padre', $ids)->pluck('_id')
                    ->map(function ($id) { return (string) $id; })->all();
                $this->rutasPermitidas = array_values(array_unique(array_merge($ids, $hijas)));
            }
        }
        return $this->rutasPermitidas;
    }

    public function tipo_usuario()
    {
        return $this->belongsTo('App\TipoUsuario');
    }

    public function cooperativa()
    {
        return $this->belongsTo('App\Cooperativa');
    }

    public function unidad()
    {
        return $this->belongsTo('App\Unidad');
    }

    public function device_tokens()
    {
        return $this->hasMany('App\DeviceToken', 'user_id', '_id');
    }

    public function user_notification_settings()
    {
        return $this->hasMany('App\UserNotificationSetting', 'user_id', '_id');
    }

    public function creador()
    {
        return $this->belongsTo('App\User');
    }

    public function modificador()
    {
        return $this->belongsTo('App\User');
    }

    public function scopePermitido($query, $cooperativa = null) {
        $user = Auth::user();
        $tipo_usuario = $user->tipo_usuario->valor;
        if ($tipo_usuario != 1)
            $query->where('cooperativa_id', $user->cooperativa_id);
        else if ($cooperativa != null)
            $query->where('cooperativa_id', $cooperativa);
        return $query;
    }
}
