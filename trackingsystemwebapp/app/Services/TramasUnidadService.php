<?php

namespace App\Services;

use App\Trama;
use Carbon\Carbon;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;

/**
 * Tramas crudas de una unidad. La colección "tramas" solo guarda el texto y la hora de recepción:
 * la unidad y el tipo se reconocen por el contenido (+RESP:GTFRI,versión,IMEI,...).
 */
class TramasUnidadService
{
    const ZONA = 'America/Guayaquil';
    const LIMITE = 300;
    const TIEMPO_MAXIMO_MS = 60000;

    /** Tipos que reconoce el parseador (parseador/trackingsystem.js). */
    const TIPOS = [
        'GTFRI' => 'GTFRI - Posición',
        'GTGEO' => 'GTGEO - Geocerca / punto de control',
        'GTGIN' => 'GTGIN - Entrada a geocerca',
        'GTGOT' => 'GTGOT - Salida de geocerca',
        'GTDAT' => 'GTDAT - Contador',
        'GTDTT' => 'GTDTT - Contador (todas)',
        'GTDTT_RSC' => 'GTDTT RSC - Contador',
        'GTDTT_DGT' => 'GTDTT DGT - Contador',
        'GTDIS' => 'GTDIS - Entradas digitales / puertas',
        'GTIGN' => 'GTIGN - Ignición encendida',
        'GTIGF' => 'GTIGF - Ignición apagada',
        'GTMPN' => 'GTMPN - Energía conectada',
        'GTMPF' => 'GTMPF - Energía desconectada',
        'GTSPD' => 'GTSPD - Exceso de velocidad',
        'GTRTL' => 'GTRTL - Posición solicitada',
        'GTPHL' => 'GTPHL - Foto (cabecera)',
        'GTPHD' => 'GTPHD - Foto (datos)',
        'GTHBD' => 'GTHBD - Heartbeat',
        'GTALC' => 'GTALC - Configuración',
        'GPRMC' => 'GPRMC - Posición NMEA',
        'ACK' => 'ACK - Respuesta a comandos',
        'ADMIN' => 'ADMIN - Comandos enviados',
        'OTRAS' => 'Otros tipos',
    ];

    /** "2026-12-30T08:15" (hora de Ecuador) => Carbon, o null si no es válida. */
    public function fecha($texto)
    {
        $d = \DateTime::createFromFormat('!Y-m-d\TH:i', $texto, new \DateTimeZone(self::ZONA));
        return $d && $d->format('Y-m-d\TH:i') === $texto ? Carbon::instance($d) : null;
    }

    /**
     * Las más recientes primero, de LIMITE en LIMITE.
     *
     * @param Carbon $hasta incluye el minuto completo
     * @param string $antes _id de la última trama ya mostrada ('' = desde el inicio)
     * @return array ['tramas' => [['id', 'fecha', 'contenido']], 'hay_mas' => bool]
     */
    public function buscar($imei, Carbon $desde, Carbon $hasta, $tipo = '', $contenido = '', $antes = '')
    {
        $fin = $hasta->copy()->addMinute();
        // Se acota por _id (lleva la hora de inserción y siempre tiene índice) porque created_at no
        // está indexado. El parseador inserta poco después de recibir: de ahí el margen al final.
        $filtro = [
            '_id' => [
                '$gte' => $this->idDesde($desde->getTimestamp()),
                '$lt' => $antes !== '' ? new ObjectID($antes) : $this->idDesde($fin->getTimestamp() + 600),
            ],
            'created_at' => [
                '$gte' => new UTCDateTime($desde->getTimestamp() * 1000),
                '$lt' => new UTCDateTime($fin->getTimestamp() * 1000),
            ],
            '$and' => [['contenido' => new Regex(self::patron($imei, $tipo), '')]],
        ];
        if ($contenido !== '')
            $filtro['$and'][] = ['contenido' => new Regex(preg_quote($contenido), 'i')];

        $documentos = Trama::raw(function ($coleccion) use ($filtro) {
            return $coleccion->find($filtro, [
                'projection' => ['contenido' => 1, 'created_at' => 1],
                'sort' => ['_id' => -1],
                'limit' => self::LIMITE + 1,
                'maxTimeMS' => self::TIEMPO_MAXIMO_MS,
            ])->toArray();
        });

        $zona = new \DateTimeZone(self::ZONA);
        $tramas = [];
        foreach (array_slice($documentos, 0, self::LIMITE) as $doc)
            $tramas[] = [
                'id' => (string) $doc['_id'],
                'fecha' => $doc['created_at']->toDateTime()->setTimezone($zona)->format('Y-m-d H:i:s'),
                'contenido' => trim($doc['contenido']),
            ];
        return ['tramas' => $tramas, 'hay_mas' => count($documentos) > self::LIMITE];
    }

    /** Expresión regular de las tramas del IMEI, de un tipo o de todos (''). */
    public static function patron($imei, $tipo = '')
    {
        $imei = preg_quote($imei);
        $cola = ',[^,]*,' . $imei . ',';
        switch ($tipo) {
            case '':
                return '[,; ]' . $imei . '([,; \r\n]|$)';
            case 'GTDTT_RSC':
            case 'GTDTT_DGT':
                return '(?<!\+ACK):GTDTT' . $cola . '[^$]*' . substr($tipo, 6);
            case 'GTHBD': // el heartbeat llega como +ACK:GTHBD
                return ':GTHBD' . $cola;
            case 'GPRMC':
                return 'GPRMC[\s\S]* ' . $imei . '(\s|$)';
            case 'ACK':
                return '\+ACK:GT(?!HBD)\w+' . $cola;
            case 'ADMIN':
                return 'ADMIN;' . $imei . ';';
            case 'OTRAS':
                $conocidos = array_filter(array_keys(self::TIPOS), function ($t) { return preg_match('/^GT[A-Z]{3}$/', $t); });
                return '(?<!\+ACK):(?!' . implode('|', $conocidos) . ')\w+' . $cola;
            default:
                return '(?<!\+ACK):' . $tipo . $cola;
        }
    }

    private function idDesde($segundos)
    {
        return new ObjectID(sprintf('%08x', $segundos) . '0000000000000000');
    }
}
