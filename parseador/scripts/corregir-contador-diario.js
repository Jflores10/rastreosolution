'use strict';
/**
 * Corrige el contador diario (sensor 1) de las unidades a las que una lectura máxima errónea
 * (GTDTT 9999999 / 99999999) les sumó millones al diario.
 *
 * Simulación (no escribe):  MONGO_URI='...' node scripts/corregir-contador-diario.js
 * Aplicar:                  MONGO_URI='...' node scripts/corregir-contador-diario.js --aplicar
 *
 * Ejecutar con el parseador ya corregido y reiniciado, el mismo día y antes del reinicio diario.
 * Compatible con Node 12.
 */
const fs = require('fs');
const path = require('path');

const MAXIMOS = [9999999, 99999999];
const DIARIO_MAXIMO = 5000;
const OFFSET_ECUADOR_MS = 5 * 3600 * 1000; // UTC-5, sin horario de verano
const DIA_MS = 24 * 3600 * 1000;
// Solo se buscan lecturas de estos días anteriores al reinicio, para no recorrer todo el histórico.
const DIAS_BUSQUEDA = 7;

/** Hora del reinicio diario, tomada de las constantes de trackingsystem.js. */
function leerHoraReinicio() {
  const fuente = fs.readFileSync(path.join(__dirname, '..', 'trackingsystem.js'), 'utf8');
  return ['restartHour', 'restartMinute', 'restartSecond'].map(function (nombre) {
    const m = new RegExp('\\b' + nombre + '\\s*=\\s*(\\d+)').exec(fuente);
    if (!m) throw new Error('No se encontró la constante ' + nombre + ' en trackingsystem.js');
    return Number(m[1]);
  });
}

/** Instante del último reinicio diario anterior a "ahora", en hora de Ecuador. */
function ultimoReinicio(ahora, hora) {
  const ec = new Date(ahora.getTime() - OFFSET_ECUADOR_MS);
  let t = Date.UTC(ec.getUTCFullYear(), ec.getUTCMonth(), ec.getUTCDate(), hora[0], hora[1], hora[2]) + OFFSET_ECUADOR_MS;
  if (t > ahora.getTime()) t -= DIA_MS;
  return new Date(t);
}

function horaEcuador(fecha) {
  return new Date(fecha.getTime() - OFFSET_ECUADOR_MS).toISOString().slice(0, 19).replace('T', ' ');
}

/** Última lectura GTDTT válida, recibida en tiempo real antes del reinicio. */
async function buscarLecturaInicial(db, unidad, reinicio) {
  const desde = new Date(reinicio.getTime() - DIAS_BUSQUEDA * DIA_MS);
  const filas = await db.collection('recorridos').find({
    imei: unidad.imei,
    unidad_id: unidad._id,
    fecha_gps: { $gte: desde }, // acota la búsqueda
    // "fecha" es la hora de recepción del servidor; fecha_gps no es fiable por su desfase horario.
    fecha: { $gte: desde, $lt: reinicio },
    trama: /^\+RESP:GTDTT/,
    contador_total: { $gt: 0, $nin: MAXIMOS }
  }).sort({ fecha: -1 }).limit(1).maxTimeMS(60000).toArray();
  return filas.length ? filas[0] : null;
}

async function corregir(db, opciones) {
  const aplicar = opciones.aplicar;
  const log = opciones.log;
  const reinicio = ultimoReinicio(opciones.ahora, leerHoraReinicio());
  const resumen = { corregibles: 0, aplicadas: 0, omitidas: 0, sinCoincidir: 0, errores: 0 };

  log((aplicar ? '*** APLICANDO CAMBIOS ***' : '*** SIMULACIÓN: no se escribe nada ***')
    + ' | último reinicio diario: ' + horaEcuador(reinicio) + ' (Ecuador)');

  const unidades = await db.collection('unidads').find({
    estado: 'A',
    contador_diario_base: { $gt: 0 },
    contador_diario: { $gt: DIARIO_MAXIMO }
  }).toArray();
  log('Unidades seleccionadas: ' + unidades.length);

  for (const u of unidades) {
    const nombre = u.imei + ' | ' + u.descripcion;
    const omitir = function (motivo) {
      resumen.omitidas++;
      log('OMITIDA   ' + nombre + ' | total=' + u.contador_total + ' inicial=' + u.contador_inicial
        + ' diario=' + u.contador_diario + ' | ' + motivo);
    };

    try {
      if (!Number.isFinite(u.contador_total) || MAXIMOS.indexOf(u.contador_total) !== -1) {
        omitir('contador_total no válido o en el máximo');
        continue;
      }
      const lectura = await buscarLecturaInicial(db, u, reinicio);
      if (!lectura) {
        omitir('sin lectura GTDTT válida en los ' + DIAS_BUSQUEDA + ' días anteriores al reinicio');
        continue;
      }
      const inicial = lectura.contador_total;
      const diario = u.contador_total - inicial;
      if (!(diario >= 0 && diario <= DIARIO_MAXIMO)) {
        omitir('diario calculado fuera de rango: ' + diario + ' (inicial ' + inicial + ')');
        continue;
      }

      resumen.corregibles++;
      log('CORREGIR  ' + nombre + ' | total=' + u.contador_total
        + ' | inicial ' + u.contador_inicial + ' -> ' + inicial
        + ' | diario ' + u.contador_diario + ' -> ' + diario
        + ' | base ' + u.contador_diario_base + ' -> 0'
        + ' | lectura del ' + horaEcuador(lectura.fecha));
      if (!aplicar) continue;

      // El servicio sigue activo: solo se escribe si la unidad no cambió desde que se leyó.
      const r = await db.collection('unidads').updateOne({
        _id: u._id,
        contador_total: u.contador_total,
        contador_inicial: u.contador_inicial,
        contador_diario: u.contador_diario
      }, {
        $set: { contador_inicial: inicial, contador_diario: diario, contador_diario_base: 0 }
      });
      if (r.matchedCount === 0) {
        resumen.sinCoincidir++;
        log('  NO APLICADA ' + nombre + ': la unidad cambió mientras se procesaba; vuelva a ejecutar el script');
      } else {
        resumen.aplicadas++;
        log('  APLICADA ' + nombre);
      }
    } catch (e) {
      resumen.errores++;
      log('ERROR     ' + nombre + ': ' + e.message);
    }
  }

  log('Resumen: ' + JSON.stringify(resumen));
  return resumen;
}

async function main() {
  const uri = process.env.MONGO_URI;
  if (!uri) throw new Error('Falta la variable de entorno MONGO_URI');
  const MongoClient = require('mongodb').MongoClient;
  const client = await MongoClient.connect(uri, { useUnifiedTopology: true });
  try {
    const resumen = await corregir(client.db('dbtrackingsystem'), {
      aplicar: process.argv.indexOf('--aplicar') !== -1,
      ahora: new Date(),
      log: console.log
    });
    if (resumen.errores || resumen.sinCoincidir) process.exitCode = 1;
  } finally {
    await client.close();
  }
}

if (require.main === module) {
  main().catch(function (e) {
    console.error('ERROR: ' + e.message);
    process.exit(1);
  });
}

module.exports = { corregir, ultimoReinicio, leerHoraReinicio };
