<?php

namespace App\Commands;

use App\Unidad;
use Illuminate\Console\Command;

/**
 * Misma lógica que el script mongosh:
 * - ahora = fecha/hora actual menos 5 horas (ms desde epoch, como Date en JS)
 * - fechaCorrecta = fecha_gps almacenada menos 10 horas
 * - diferenciaMs = ahora - fechaCorrecta (equivalente a restar dos Date en JS)
 * - Si diferenciaMs >= 30 minutos → estado_movil = NS
 */
class UpdateUnidadCommand extends Command
{
    /** Milisegundos: 5 horas (ajuste "fecha actual" del script) */
    private const MS_5H = 5 * 60 * 60 * 1000;

    /** Milisegundos: 10 horas (ajuste sobre fecha_gps guardada en Mongo) */
    private const MS_10H = 10 * 60 * 60 * 1000;

    /** Milisegundos: 30 minutos (umbral) */
    private const MS_30M = 30 * 60 * 1000;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ts:update-unidad-estado-ns';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Marca estado_movil NS según diferencia (ahora-5h) vs (fecha_gps-10h) >= 30 min (misma lógica que script mongosh)';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            $result = $this->marcarUnidadesSinSenalGps();
            if (is_object($result) && method_exists($result, 'getMatchedCount') && method_exists($result, 'getModifiedCount')) {
                $this->info('Coincidencias: ' . $result->getMatchedCount() . ', modificadas: ' . $result->getModifiedCount() . '.');
            } else {
                $this->info('Actualización NS completada.');
            }
        } catch (\Throwable $e) {
            $this->error('Error: ' . $e->getMessage());

            return 1;
        }

        return 0;
    }

    /**
     * Un solo updateMany con $expr (equivalente al forEach del script; requiere MongoDB con $$NOW en $expr, p. ej. 4.2+).
     *
     * @return mixed|\MongoDB\UpdateResult
     */
    public function marcarUnidadesSinSenalGps()
    {
        $filter = [
            'estado' => 'A',
            'fecha_gps' => [
                '$exists' => true,
                '$ne' => null,
            ],
            'estado_movil' => ['$ne' => 'NS'],
            '$expr' => [
                '$gte' => [
                    [
                        '$subtract' => [
                            [
                                '$subtract' => ['$$NOW', self::MS_5H],
                            ],
                            [
                                '$subtract' => ['$fecha_gps', self::MS_10H],
                            ],
                        ],
                    ],
                    self::MS_30M,
                ],
            ],
        ];

        return Unidad::raw(function ($collection) use ($filter) {
            return $collection->updateMany(
                $filter,
                [
                    '$set' => [
                        'estado_movil' => 'NS',
                    ],
                ]
            );
        });
    }
}
