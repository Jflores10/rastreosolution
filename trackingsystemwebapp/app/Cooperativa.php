<?php

namespace App;

use Moloquent;
use Auth;
class Cooperativa extends Moloquent
{
    protected $fillable = [
        'descripcion','multa_tubo','estado' ,'creador_id', 'modificador_id', 'recorrido','cooperativa_id','punto_control_id',
        'taxis', 'ruc', 'despachos_atm', 'email','despachos_job','mascara',
        'importador_despachos', 'finalizacion_automatica', 'finalizar_despacho_anterior',
        'redondear_tiempos_atraso', 'tolerancia_buffer_minutos','pto_bloques','dia_inicial','hora_sync','distancia_haversine','trafico',
        'direcciones_tiempo_real', 'despacho_whatsapp', 'formatos_ticket', 'formato_whatsapp',
        'maneja_grupos', 'ocultar_contador_diario', 'contador_manual', 'valor_punto', 'media_vuelta', 'valor_media_vuelta', 'pasada_marca'
    ];

    // Puntos con "Tomar marca en" Ida o Regreso: pasada (1ª, 2ª, ...) dentro de ese tramo en que se
    // toma la marca. null = la pasada más cercana a la hora esperada (comportamiento anterior).
    const PASADA_MARCA_MAXIMA = 10;

    public static function normalizarPasadaMarca($valor)
    {
        $valor = trim((string) $valor);
        if ($valor === '' || !ctype_digit($valor))
            return null;
        $valor = (int) $valor;
        return ($valor >= 1 && $valor <= self::PASADA_MARCA_MAXIMA) ? $valor : null;
    }

    public function pasadaMarca()
    {
        return self::normalizarPasadaMarca($this->pasada_marca);
    }

    // Caja común: cuánto cuenta un despacho en una ruta de media vuelta, si la cooperativa no lo tiene configurado.
    const VALOR_MEDIA_VUELTA_DEFECTO = 0.5;

    /** Valor de una media vuelta: mayor que 0 y hasta 1 (una vuelta completa); si no, el valor por defecto. */
    public static function normalizarValorMediaVuelta($valor)
    {
        $valor = str_replace(',', '.', trim((string) $valor));
        return is_numeric($valor) && $valor > 0 && $valor <= 1 ? (float) $valor : self::VALOR_MEDIA_VUELTA_DEFECTO;
    }

    public function valorMediaVuelta()
    {
        return self::normalizarValorMediaVuelta($this->valor_media_vuelta);
    }

    // Caja común: valor de cada punto (pasajero) cuando la cooperativa no lo tiene configurado.
    const VALOR_PUNTO_DEFECTO = 0.3;

    public static function normalizarValorPunto($valor)
    {
        $valor = str_replace(',', '.', trim((string) $valor));
        return is_numeric($valor) && $valor >= 0 ? (float) $valor : self::VALOR_PUNTO_DEFECTO;
    }

    public function valorPunto()
    {
        return self::normalizarValorPunto($this->valor_punto);
    }

    // true si la cooperativa tiene marcado "Ocultar contador diario" (mapa principal).
    public static function ocultaContadorDiario($cooperativaId)
    {
        if (empty($cooperativaId))
            return false;
        $cooperativa = self::find($cooperativaId, ['ocultar_contador_diario']);
        return $cooperativa != null && $cooperativa->ocultar_contador_diario === true;
    }

    // Formatos de ticket del botón "Imprimir" (ver public/js/tickets-despacho.js).
    const FORMATOS_TICKET = [1, 2, 3];

    // Normaliza la lista de formatos recibida del formulario; por defecto Formato 1.
    public static function normalizarFormatosTicket($valor)
    {
        $formatos = array_values(array_unique(array_filter(
            array_map('intval', (array) $valor),
            function ($f) { return in_array($f, self::FORMATOS_TICKET, true); }
        )));
        sort($formatos);
        return count($formatos) ? $formatos : [1];
    }

    // Formatos habilitados de esta cooperativa (por defecto Formato 1).
    public function formatosTicket()
    {
        return self::normalizarFormatosTicket($this->formatos_ticket);
    }

    // Mapa { cooperativa_id: [formatos] } para las vistas que imprimen tickets.
    public static function mapaFormatosTicket()
    {
        $mapa = [];
        foreach (self::all(['_id', 'formatos_ticket']) as $cooperativa)
            $mapa[(string) $cooperativa->_id] = $cooperativa->formatosTicket();
        return $mapa;
    }

    // Formato predeterminado para el envío por WhatsApp: debe ser uno de los formatos
    // habilitados; si no lo es (o no está definido), se usa el primero de ellos.
    public static function normalizarFormatoWhatsapp($valor, $formatos)
    {
        $formato = (int) $valor;
        return in_array($formato, $formatos, true) ? $formato : $formatos[0];
    }

    public function formatoWhatsapp()
    {
        return self::normalizarFormatoWhatsapp($this->formato_whatsapp, $this->formatosTicket());
    }

    // Mapa { cooperativa_id: formato } del ticket que se envía por WhatsApp al crear el despacho.
    public static function mapaFormatoWhatsapp()
    {
        $mapa = [];
        foreach (self::all(['_id', 'formatos_ticket', 'formato_whatsapp']) as $cooperativa)
            $mapa[(string) $cooperativa->_id] = $cooperativa->formatoWhatsapp();
        return $mapa;
    }
    public function creador()
    {
        return $this->belongsTo('App\User');
    }
    public function modificador()
    {
        return $this->belongsTo('App\User');
    }

    public function rutas()
    {
    	return $this->hasMany('App\Ruta');
    }


    public function cooperativa()
    {
        return $this->belongsTo('App\Cooperativa');
    }

    public function punto_control()
    {
        return $this->belongsTo('App\PuntoControl');
    }

    public  function fecha_inicial($fecha)
    {
        $date =new MongoDate(strtotime("2015-10-01 00:00:00"));
        return $date;

    }
    public function scopePermitida($query) {
        $user = Auth::user();
        $tipo_usuario = $user->tipo_usuario->valor;
        if ($tipo_usuario != 1)
            $query->where('_id', $user->cooperativa_id);
        return $query;
    }
    public function scopeActiva($query) {
        return $this->where('estado', 'A');
    }
} 
