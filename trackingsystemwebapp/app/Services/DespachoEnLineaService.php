<?php

namespace App\Services;

use App\Conductor;
use App\Despacho;
use App\Helper\FunctionsHelper;
use App\PuntoControl;
use App\Recorrido;
use App\Ruta;
use App\Unidad;
use DateTime;
use DateTimeZone;
use MongoDB\BSON\ObjectID;
use MongoDB\BSON\UTCDateTime;

/**
 * Datos de la pantalla "Despachos en línea" (cumplimiento del día por ruta).
 *
 * - Despachos culminados: usan las marcas guardadas (marca / intervalo).
 * - Despachos en curso: las marcas se calculan en vivo desde los recorridos GPS (GTGEO),
 *   con la misma lógica de resources/views/panel/table-en-linea.blade.php ("Reportes online").
 */
class DespachoEnLineaService
{
    // Rango máximo (minutos) para aceptar una marca, igual que en table-en-linea.
    const TIEMPO_RANGO = 90;

    /**
     * @param string|null $fechaDesde 'Y-m-d' (null = hoy)
     * @param string|null $fechaHasta 'Y-m-d' (null = igual a $fechaDesde)
     * @param bool $soloCulminados true = solo despachos culminados (consultas de días pasados / rangos)
     */
    public function datosRuta(Ruta $objRuta, $unidadesPermitidas = null, $fechaDesde = null, $fechaHasta = null, $soloCulminados = false)
    {
        $rutas = [];
        if ($objRuta->tipo_ruta != 'P') {
            $rutas[] = (string) $objRuta->_id;
        } else {
            foreach (Ruta::where('ruta_padre', $objRuta->_id)->get() as $hija)
                $rutas[] = (string) $hija->_id;
        }

        $puntos = [];
        foreach ((array) $objRuta->puntos_control as $pc) {
            $obj = PuntoControl::find($pc['id']);
            $puntos[] = $obj != null ? $obj->descripcion : '-';
        }

        // Rango de días pedido; por defecto el día actual (misma ventana que HomeController@en_linea)
        $fechaDesde = $fechaDesde ?: date('Y-m-d');
        $fechaHasta = $fechaHasta ?: $fechaDesde;
        $desde = new DateTime($fechaDesde . ' 00:00:00');
        $hasta = new DateTime($fechaHasta . ' 23:59:59');
        date_sub($desde, date_interval_create_from_date_string('5 hours'));
        date_sub($hasta, date_interval_create_from_date_string('5 hours'));

        $query = Despacho::orderBy('fecha', 'asc')
            ->where('fecha', '>=', $desde)->where('fecha', '<=', $hasta)
            ->whereIn('ruta_id', $rutas)
            ->whereIn('estado', $soloCulminados ? ['C'] : ['P', 'C']);
        if ($unidadesPermitidas !== null)
            $query->whereIn('unidad_id', (array) $unidadesPermitidas);
        $despachos = $query->get();

        $unidades = [];
        $conductores = [];
        $filas = [];
        foreach ($despachos as $despacho) {
            $uid = (string) $despacho->unidad_id;
            if (!array_key_exists($uid, $unidades))
                $unidades[$uid] = Unidad::find($uid);
            $unidad = $unidades[$uid];
            $cid = (string) $despacho->conductor_id;
            if (!array_key_exists($cid, $conductores))
                $conductores[$cid] = $cid !== '' ? Conductor::find($cid) : null;

            // addHours modifica $despacho->fecha (igual que antes): marcasEnVivo cuenta con ese ajuste
            $salida = $despacho->fecha->addHours(5);
            $filas[] = [
                'id' => (string) $despacho->_id,
                'fecha' => $salida->format('Y-m-d'),
                'unidad_id' => $uid,
                'unidad' => $unidad != null ? $unidad->descripcion : '-',
                'placa' => $unidad != null ? ($unidad->placa ?? '') : '',
                'conductor' => $conductores[$cid] != null ? trim($conductores[$cid]->nombre) : '',
                'estado' => $despacho->estado,
                // Sentido actual de la unidad (igual que homev2): 'i' = ida, 'r' = retorno
                'sentido' => $unidad != null ? ($unidad->sentido ?? null) : null,
                'salida' => $salida->format('H:i'),
                'puntos' => $this->puntosDespacho($despacho, count($puntos)),
            ];
        }

        return [
            'ruta' => $objRuta->descripcion,
            'puntos' => $puntos,
            'filas' => $filas,
            'actualizado' => date('H:i:s'),
        ];
    }

    /**
     * Por cada punto de la ruta: reloj (H:i), marca (H:i:s o null) y minutos con signo
     * (+ atraso, - adelanto, 0 a tiempo, null sin marca).
     */
    private function puntosDespacho($despacho, $totalPuntos)
    {
        $puntosDespacho = array_values((array) $despacho->puntos_control);
        $enVivo = null;
        $resultado = [];

        for ($i = 0; $i < $totalPuntos; $i++) {
            $pc = isset($puntosDespacho[$i]) ? $puntosDespacho[$i] : null;
            if ($pc == null) {
                $resultado[] = ['reloj' => null, 'marca' => null, 'min' => null];
                continue;
            }
            $reloj = $pc['tiempo_esperado']->toDateTime()->format('H:i');

            if (isset($pc['marca'])) {
                // Marca guardada (despacho culminado o recalculado)
                $resultado[] = [
                    'reloj' => $reloj,
                    'marca' => DateTime::createFromFormat('Y-m-d H:i:s', $pc['marca'])->format('H:i:s'),
                    'min' => (int) ($pc['intervalo'] ?? 0),
                ];
                continue;
            }

            if ($despacho->estado == 'P') {
                if ($enVivo === null)
                    $enVivo = $this->marcasEnVivo($despacho);
                if (isset($enVivo[$i])) {
                    $resultado[] = ['reloj' => $reloj] + $enVivo[$i];
                    continue;
                }
            }
            $resultado[] = ['reloj' => $reloj, 'marca' => null, 'min' => null];
        }
        return $resultado;
    }

    /**
     * Marcas en vivo de un despacho en curso. Lógica tomada sin cambios de
     * resources/views/panel/table-en-linea.blade.php. Devuelve [indice => ['marca' => 'H:i:s', 'min' => int]].
     */
    private function marcasEnVivo($despacho)
    {
        $marcas = [];
        $index = 0;
        $tiempoRango1 = self::TIEMPO_RANGO;
        $primerpunto = true;
        $despacho_tmp = $despacho;
        $hasta = $despacho->puntos_control[count($despacho->puntos_control) - 1]['tiempo_esperado']->toDateTime();
        $desde = $despacho->fecha;
        date_add($desde, date_interval_create_from_date_string('570 minutes'));
        date_add($hasta, date_interval_create_from_date_string('700 minutes'));
        $desde = new UTCDateTime(($desde->getTimestamp() * 1000));
        $hasta = new UTCDateTime(($hasta->getTimestamp() * 1000));

        // Check Ida / Regreso de cada punto, tomado de la ruta (el despacho pudo crearse antes
        // de marcarlo; solo en memoria, no se guarda) y hora real de ingreso al punto de retorno
        if ($despacho->ruta) {
            FunctionsHelper::update_pto_control_despacho($despacho->ruta, $despacho);
        }
        $sentidosMarca = FunctionsHelper::sentidosMarcaPuntos($despacho->puntos_control);
        $retornoGPSSentido = FunctionsHelper::tieneSentidoMarca($despacho->puntos_control)
            ? FunctionsHelper::horaRetornoGTGEO($despacho->puntos_control, $despacho->unidad_id, $desde, $hasta)
            : null;
        $pasadaMarca = FunctionsHelper::pasadaMarcaDespacho($despacho);
        $desdeSentido = $desde;

        $total_puntoscontrol = count($despacho->puntos_control);
        $_total_pc = 1;

        // "Ahora" en la escala de fecha_gps (tiempo_esperado + 10 h). Los puntos cuya hora
        // esperada está más allá del rango máximo aún no pueden tener marca: no se consultan.
        $ahoraGps = new DateTime(date('Y-m-d H:i:s'), new DateTimeZone('UTC'));
        date_add($ahoraGps, date_interval_create_from_date_string('10 hours'));

        foreach (array_values((array) $despacho->puntos_control) as $posicion => $punto_control) {
            $puntoControlEsperado = null;
            $intervalo = null;
            $sentidoMarca = isset($sentidosMarca[$posicion]) ? $sentidosMarca[$posicion] : '';

            $limite = $punto_control['tiempo_esperado']->toDateTime();
            date_add($limite, date_interval_create_from_date_string((10 * 60 - $tiempoRango1) . ' minutes'));
            if ($limite > $ahoraGps) {
                $_total_pc++;
                continue;
            }

            $puntoControlObj = PuntoControl::find($punto_control['id']);

            if (isset($puntoControlObj)) {
                $tiempoEsperado = $punto_control['tiempo_esperado']->toDateTime();
                $consulta_1 = $punto_control['tiempo_esperado']->toDateTime();
                date_add($tiempoEsperado, date_interval_create_from_date_string('10 hours'));
                date_add($consulta_1, date_interval_create_from_date_string('10 hours'));

                if ($index == 0) {
                    $consulta = $punto_control['tiempo_esperado']->toDateTime();
                    date_add($consulta, date_interval_create_from_date_string('10 hours'));
                }

                if ($sentidoMarca !== '') {
                    // Check Ida / Regreso: se busca solo en el tramo indicado
                    $puntoControlEsperado = FunctionsHelper::buscarGTGEOPorSentido(
                        $despacho->unidad_id,
                        (int) $puntoControlObj->pdi,
                        'E',
                        $sentidoMarca,
                        $desdeSentido,
                        new UTCDateTime($tiempoEsperado->getTimestamp() * 1000),
                        $hasta,
                        $retornoGPSSentido,
                        $pasadaMarca
                    );
                    if (isset($puntoControlEsperado)) {
                        $distanciaSentido = abs($puntoControlEsperado->fecha_gps->toDateTime()->getTimestamp() - $tiempoEsperado->getTimestamp()) / 60;
                        if ($distanciaSentido > $tiempoRango1) {
                            $puntoControlEsperado = null;
                        }
                    }
                } else { // proceso normal (sin check Ida / Regreso)

                if ($primerpunto) {
                    $puntoControlEsperado_inicio = Recorrido::orderBy('fecha_gps', 'desc')->where('tipo',
                    'GTGEO')->where('fecha_gps', '>=', $desde)
                    ->where('fecha_gps', '<=', $consulta_1)
                    ->where('unidad_id', new ObjectID($despacho->unidad_id))
                    ->where('pdi', (int) $puntoControlObj->pdi)->first();

                    if (isset($puntoControlEsperado_inicio)) {
                        $fechaGPS_ = $puntoControlEsperado_inicio->fecha_gps->toDateTime();
                        $diff_ = $tiempoEsperado->diff($fechaGPS_);
                        $distancia_ = (($diff_->i) + (($diff_->h) * 60));

                        $puntoControlEsperado_salida = Recorrido::orderBy('fecha_gps')->where('tipo',
                        'GTGEO')->where('fecha_gps', '<=', $hasta)
                        ->where('fecha_gps', '>=', $consulta)
                        ->where('entrada', '!=', 1)
                        ->where('unidad_id', new ObjectID($despacho->unidad_id))
                        ->where('pdi', (int) $puntoControlObj->pdi)->first();

                        if (isset($puntoControlEsperado_salida)) {
                            $fechaGPS = $puntoControlEsperado_salida->fecha_gps->toDateTime();
                            $diff = $tiempoEsperado->diff($fechaGPS);
                            $intervalo = $diff->format('%h:%i:%s');
                            $distancia = (($diff->i) + (($diff->h) * 60));
                            if ($distancia > $tiempoRango1) {
                                $puntoControlEsperado = $puntoControlEsperado_inicio;
                            } else {
                                if ($distancia_ > $distancia) {
                                    $puntoControlEsperado = $puntoControlEsperado_salida;
                                } else {
                                    if ($distancia_ < $tiempoRango1) {
                                        $puntoControlEsperado = $puntoControlEsperado_inicio;
                                    } else {
                                        $puntoControlEsperado = null;
                                    }
                                }
                            }
                        } else {
                            $puntoControlEsperado = $puntoControlEsperado_inicio;
                        }
                    } else {
                        $puntoControlEsperado_salida = Recorrido::orderBy('fecha_gps')->where('tipo',
                        'GTGEO')->where('fecha_gps', '<=', $hasta)
                        ->where('fecha_gps', '>=', $consulta)
                        ->where('entrada', '!=', 1)
                        ->where('unidad_id', new ObjectID($despacho->unidad_id))
                        ->where('pdi', (int) $puntoControlObj->pdi)->first();

                        if (!isset($puntoControlEsperado_salida)) {
                            $puntoControlEsperado = null;

                            $puntoControlEsperado_inicio = Recorrido::orderBy('fecha_gps', 'desc')->where('tipo',
                            'GTGEO')->where('fecha_gps', '>=', $desde)
                            ->where('fecha_gps', '<=', $consulta_1)
                            ->where('unidad_id', new ObjectID($despacho->unidad_id))
                            ->where('pdi', (int) $puntoControlObj->pdi)->first();
                            if (isset($puntoControlEsperado_inicio)) {
                                $fechaGPS_ = $puntoControlEsperado_inicio->fecha_gps->toDateTime();
                                $diff_ = $tiempoEsperado->diff($fechaGPS_);
                                $distancia_ = (($diff_->i) + (($diff_->h) * 60));

                                $puntoControlEsperado_salida = Recorrido::orderBy('fecha_gps')->where('tipo',
                                'GTGEO')->where('fecha_gps', '<=', $hasta)
                                ->where('fecha_gps', '>=', $consulta)
                                ->where('unidad_id', new ObjectID($despacho->unidad_id))
                                ->where('pdi', (int) $puntoControlObj->pdi)->first();

                                if (isset($puntoControlEsperado_salida)) {
                                    $fechaGPS = $puntoControlEsperado_salida->fecha_gps->toDateTime();
                                    $diff = $tiempoEsperado->diff($fechaGPS);
                                    $intervalo = $diff->format('%h:%i:%s');
                                    $distancia = (($diff->i) + (($diff->h) * 60));
                                    if ($distancia_ < $tiempoRango1) {
                                        $puntoControlEsperado = $puntoControlEsperado_inicio;
                                    } else {
                                        if ($distancia < $tiempoRango1) {
                                            $puntoControlEsperado = $puntoControlEsperado_salida;
                                        } else {
                                            $puntoControlEsperado = null;
                                        }
                                    }
                                } else {
                                    $puntoControlEsperado = $puntoControlEsperado_inicio;
                                }
                            } else {
                                $puntoControlEsperado = null;
                            }
                        } else {
                            $puntoControlEsperado = $puntoControlEsperado_salida;
                        }
                    }
                } else {
                    $puntoControlEsperado = Recorrido::orderBy('fecha_gps')->orderBy('fecha_gps', 'desc')->where('tipo',
                    'GTGEO')->where('fecha_gps', '>', $desde)
                    ->where('fecha_gps', '<=', $tiempoEsperado)
                    ->where('entrada', 1)
                    ->where('unidad_id', new ObjectID($despacho->unidad_id))
                    ->where('pdi', (int) $puntoControlObj->pdi)->first();
                }

                if (isset($puntoControlEsperado)) {
                    $fechaGPS = $puntoControlEsperado->fecha_gps->toDateTime();
                    $diff = $tiempoEsperado->diff($fechaGPS);
                    $intervalo = $diff->format('%h:%i:%s');
                    $distancia = (($diff->i) + (($diff->h) * 60));

                    $puntoControlEsperado_tmp = Recorrido::orderBy('fecha_gps')->where('tipo',
                    'GTGEO')->where('fecha_gps', '<=', $hasta)
                    ->where('fecha_gps', '>=', $tiempoEsperado)
                    ->where('entrada', 1)
                    ->where('unidad_id', new ObjectID($despacho->unidad_id))
                    ->where('pdi', (int) $puntoControlObj->pdi)->first();

                    if (isset($puntoControlEsperado_tmp)) {
                        $fechaGPS = $puntoControlEsperado_tmp->fecha_gps->toDateTime();
                        $diff = $tiempoEsperado->diff($fechaGPS);
                        $intervalo = $diff->format('%h:%i:%s');
                        $distancia_tmp = (($diff->i) + (($diff->h) * 60));
                        if ($distancia > $distancia_tmp) {
                            $puntoControlEsperado = $puntoControlEsperado_tmp;
                            $distancia = $distancia_tmp;
                        }
                    }

                    if ($distancia > $tiempoRango1) {
                        $puntoControlEsperado = null;
                        $intervalo = null;
                    }
                }

                if (!isset($puntoControlEsperado)) {
                    $puntoControlEsperado = Recorrido::orderBy('fecha_gps')->where('tipo',
                    'GTGEO')->where('fecha_gps', '<=', $hasta)
                    ->where('fecha_gps', '>=', $tiempoEsperado)
                    ->where('entrada', 1)
                    ->where('unidad_id', new ObjectID($despacho->unidad_id))
                    ->where('pdi', (int) $puntoControlObj->pdi)->first();

                    if (!isset($puntoControlEsperado)) {
                        $puntoControlEsperado = Recorrido::orderBy('fecha_gps')->where('tipo',
                        'GTGEO')->where('fecha_gps', '<=', $hasta)
                        ->where('fecha_gps', '>=', $tiempoEsperado)
                        ->where('entrada', 0)
                        ->where('unidad_id', new ObjectID($despacho->unidad_id))
                        ->where('pdi', (int) $puntoControlObj->pdi)->first();
                    }

                    if (isset($puntoControlEsperado)) {
                        $fechaGPS = $puntoControlEsperado->fecha_gps->toDateTime();
                        $diff = $tiempoEsperado->diff($fechaGPS);
                        $intervalo = $diff->format('%h:%i:%s');
                        $distancia = (($diff->i) + (($diff->h) * 60));

                        if ($primerpunto) {
                            if ($distancia > $tiempoRango1) {
                                $puntoControlEsperado = null;
                                $intervalo = null;
                            }
                        } else {
                            if ($punto_control['id'] == new ObjectID("5983ce813ebdfd42792a9982")
                            || $punto_control['id'] == new ObjectID("582a62087aea9118d059b081")) {
                                if ($distancia > $tiempoRango1) {
                                    $puntoControlEsperado = null;
                                    $intervalo = null;
                                }
                            } else {
                                if ($total_puntoscontrol != $_total_pc) {
                                    foreach ($despacho_tmp->puntos_control as $punto_control_tmp) {
                                        $puntoControlEsperado_tmp = null;

                                        $tiempoEsperado_tmp = $punto_control_tmp['tiempo_esperado']->toDateTime();
                                        date_add($tiempoEsperado_tmp, date_interval_create_from_date_string('10 hours'));

                                        if ($tiempoEsperado_tmp > $tiempoEsperado) {
                                            $tiempoEsperado_tmp = $punto_control_tmp['tiempo_esperado']->toDateTime();
                                            date_add($tiempoEsperado_tmp, date_interval_create_from_date_string('10 hours'));
                                            $puntoControlObj_tmp = PuntoControl::find($punto_control_tmp['id']);

                                            $puntoControlEsperado_tmp = Recorrido::orderBy('fecha_gps', 'desc')->where('tipo',
                                            'GTGEO')->where('fecha_gps', '>', $desde)
                                            ->where('entrada', 1)
                                            ->where('fecha_gps', '<=', $tiempoEsperado_tmp)
                                            ->where('unidad_id', new ObjectID($despacho_tmp->unidad_id))
                                            ->where('pdi', (int) $puntoControlObj_tmp->pdi)->first();

                                            if (isset($puntoControlEsperado_tmp)) {
                                                $fechaGPS_tmp = $puntoControlEsperado_tmp->fecha_gps->toDateTime();
                                                if ($fechaGPS > $fechaGPS_tmp) {
                                                    $puntoControlEsperado = null;
                                                    break;
                                                } else {
                                                    $puntoControlEsperado_tmp = Recorrido::orderBy('fecha_gps')->where('tipo',
                                                    'GTGEO')->where('fecha_gps', '<=', $hasta)
                                                    ->where('fecha_gps', '>=', $tiempoEsperado_tmp)
                                                    ->where('unidad_id', new ObjectID($despacho_tmp->unidad_id))
                                                    ->where('pdi', (int) $puntoControlObj_tmp->pdi)->first();

                                                    if (isset($puntoControlEsperado_tmp)) {
                                                        $fechaGPS_tmp = $puntoControlEsperado_tmp->fecha_gps->toDateTime();
                                                        if ($fechaGPS > $fechaGPS_tmp) {
                                                            $puntoControlEsperado = null;
                                                            break;
                                                        }
                                                    } else {
                                                        if ($distancia > $tiempoRango1) {
                                                            $puntoControlEsperado = null;
                                                            $intervalo = null;
                                                        }
                                                    }
                                                }
                                            } else {
                                                $puntoControlEsperado_tmp = Recorrido::orderBy('fecha_gps')->where('tipo',
                                                'GTGEO')->where('fecha_gps', '<=', $hasta)
                                                ->where('fecha_gps', '>=', $tiempoEsperado_tmp)
                                                ->where('unidad_id', new ObjectID($despacho_tmp->unidad_id))
                                                ->where('pdi', (int) $puntoControlObj_tmp->pdi)->first();

                                                if (isset($puntoControlEsperado_tmp)) {
                                                    $fechaGPS_tmp = $puntoControlEsperado_tmp->fecha_gps->toDateTime();
                                                    if ($fechaGPS > $fechaGPS_tmp) {
                                                        $puntoControlEsperado = null;
                                                        break;
                                                    }
                                                } else {
                                                    if ($distancia > $tiempoRango1) {
                                                        $puntoControlEsperado = null;
                                                        $intervalo = null;
                                                    }
                                                }
                                            }
                                            break;
                                        }
                                    }
                                } else {
                                    if ($distancia > $tiempoRango1) {
                                        $puntoControlEsperado = null;
                                        $intervalo = null;
                                    }
                                }
                            }
                        }
                    }
                }

                } // fin proceso normal (sin check Ida / Regreso)

                $primerpunto = false;
            }

            if (isset($puntoControlEsperado)) {
                $fechaGPS = $puntoControlEsperado->fecha_gps->toDateTime();
                $fechaGPS_ = $puntoControlEsperado->fecha_gps->toDateTime();

                // Minutos con signo: + atraso, - adelanto
                $segundos = $fechaGPS->getTimestamp() - $tiempoEsperado->getTimestamp();
                $minutos = (int) ($segundos / 60);

                date_sub($fechaGPS, date_interval_create_from_date_string('10 hours'));
                // Los puntos con check Ida / Regreso no avanzan el inicio de búsqueda
                if ($sentidoMarca === '') {
                    $desde = new UTCDateTime(($fechaGPS_->getTimestamp() * 1000));
                    $consulta = $fechaGPS_;
                }

                $marcas[$posicion] = ['marca' => $fechaGPS->format('H:i:s'), 'min' => $minutos];
                $index++;
            }

            $_total_pc++;
        }
        return $marcas;
    }
}
