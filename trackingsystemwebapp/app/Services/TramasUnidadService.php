<?php

namespace App\Services;

use App\Trama;
use Carbon\Carbon;
use Excel;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\Regex;
use MongoDB\BSON\UTCDateTime;
use PHPExcel_Shared_Date;

/**
 * Tramas crudas de una unidad. La colección "tramas" solo guarda el texto y la hora de recepción:
 * la unidad y el tipo se reconocen por el contenido (+RESP:GTFRI,versión,IMEI,...).
 */
class TramasUnidadService
{
    const ZONA = 'America/Guayaquil';
    const LIMITE = 300;
    const LIMITE_EXCEL = 20000;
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
     * Las más recientes primero, de $limite en $limite.
     *
     * @param Carbon $hasta incluye el minuto completo
     * @param string $antes _id de la última trama ya mostrada ('' = desde el inicio)
     * @return array ['tramas' => [['id', 'fecha', 'contenido']], 'hay_mas' => bool]
     */
    public function buscar($imei, Carbon $desde, Carbon $hasta, $tipo = '', $contenido = '', $antes = '', $limite = self::LIMITE)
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

        $documentos = Trama::raw(function ($coleccion) use ($filtro, $limite) {
            return $coleccion->find($filtro, [
                'projection' => ['contenido' => 1, 'created_at' => 1],
                'sort' => ['_id' => -1],
                'limit' => $limite + 1,
                'maxTimeMS' => self::TIEMPO_MAXIMO_MS,
            ])->toArray();
        });

        $zona = new \DateTimeZone(self::ZONA);
        $tramas = [];
        foreach (array_slice($documentos, 0, $limite) as $doc)
            $tramas[] = [
                'id' => (string) $doc['_id'],
                'fecha' => $doc['created_at']->toDateTime()->setTimezone($zona)->format('Y-m-d H:i:s'),
                'contenido' => trim($doc['contenido']),
            ];
        return ['tramas' => $tramas, 'hay_mas' => count($documentos) > $limite];
    }

    /** Contenido del archivo .xlsx con las tramas de buscar(). */
    public function excel(array $tramas)
    {
        return Excel::create('Tramas', function ($excel) use ($tramas) {
            $excel->sheet('Tramas', function ($sheet) use ($tramas) {
                $sheet->setAutoSize(false);
                foreach (['A' => 20, 'B' => 12, 'C' => 150] as $columna => $ancho)
                    $sheet->getColumnDimension($columna)->setWidth($ancho);
                foreach (['A1' => 'FECHA RECEPCIÓN', 'B1' => 'TIPO', 'C1' => 'TRAMA'] as $celda => $titulo)
                    $sheet->setCellValueExplicit($celda, $titulo, 's');
                $sheet->getStyle('A1:C1')->getFont()->setBold(true);

                $f = 2;
                foreach ($tramas as $trama) {
                    list($anio, $mes, $dia, $hora, $min, $seg) = array_map('intval', preg_split('/[-: ]/', $trama['fecha']));
                    $sheet->setCellValue("A$f", PHPExcel_Shared_Date::FormattedPHPToExcel($anio, $mes, $dia, $hora, $min, $seg));
                    $sheet->setCellValueExplicit("B$f", self::tipoDe($trama['contenido']), 's');
                    // Como texto: empiezan con "+" y Excel las tomaría como fórmula. Máximo de una celda: 32767.
                    $sheet->setCellValueExplicit("C$f", mb_substr($trama['contenido'], 0, 32767, 'UTF-8'), 's');
                    $f++;
                }
                $sheet->getStyle('A2:A' . ($f - 1))->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm:ss');
                $sheet->freezePane('A2');
            });
        })->string('xlsx');
    }

    /** "GTFRI", "GPRMC", "ADMIN", "ACK GTOUT"... según el texto de la trama. */
    public static function tipoDe($contenido)
    {
        if (preg_match('/\+(\w+):(\w+),/', $contenido, $m))
            return ($m[1] === 'ACK' && $m[2] !== 'GTHBD' ? 'ACK ' : '') . $m[2];
        return preg_match('/ADMIN|GPRMC/', $contenido, $m) ? $m[0] : '';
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
