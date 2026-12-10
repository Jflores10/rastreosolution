'use strict';
// Ejecutar: node test/contadores.test.js
// Pruebas con datos sintéticos de los contadores GTDAT, GTDTT RSC y GTDTT DGT. Las funciones
// se cargan desde los bloques marcados de trackingsystem.js sin abrir el servidor ni la BD;
// el estado de la unidad es un objeto en memoria que se actualiza como lo hace el parseador.
const assert = require('assert');
const fs = require('fs');
const path = require('path');
const vm = require('vm');

const fuente = fs.readFileSync(path.join(__dirname, '..', 'trackingsystem.js'), 'utf8');
const bloque = (n) => {
  const m = fuente.match(new RegExp('// >>> ' + n + '[^]*?// <<< ' + n));
  if (!m) throw new Error('No se encontró el bloque ' + n + ' en trackingsystem.js');
  return m[0];
};
const toIntegerFuente = fuente.match(/function toInteger\(value\) \{[^]*?\n\}/);
if (!toIntegerFuente) throw new Error('No se encontró toInteger en trackingsystem.js');

// Logs capturados (para verificar los mensajes de REBASE sin ensuciar la salida).
let logs = [];
const consola = { log: (...a) => logs.push(a.join(' ')) };

const GTDTTDGT = 'DGT';
const IMEI = '860000000000001';

function cargarGtdat(isBuffMessage) {
  const ctx = { console: consola, isBuffMessage };
  return vm.runInNewContext(toIntegerFuente[0] + '\n(function () {\n' + bloque('CONTADOR_GTDAT_PURO') +
    '\nreturn { calcularContadorGtdat, gtdatSeGuarda, lecturaContadorInvalida, limiteHardwarePorTag };\n})()', ctx);
}

function cargarGtdtt(message) {
  const data = message.split(',');
  const ctx = { console: consola, message, data, imei: 2, count: 8, GTDTTDGT, isBuffMessage: message.includes('BUFF') };
  return vm.runInNewContext(toIntegerFuente[0] + '\n(function () {\n' + bloque('CONTADOR_GTDTT_PURO') +
    '\nreturn { MAX_COUNT, reinicioManualSensor, resolverSensorGtdtt, parsearLecturasGtdtt };\n})()', ctx);
}

// ---------------------------------------------------------------- GTDAT
const CAMPOS_GTDAT = {
  P1: ['contador_total', 'contador_inicial', 'contador_diario', 'contador_diario_base'],
  P2: ['contador_total_sensor_2', 'contador_inicial_sensor_2', 'contador_diario_sensor_2', 'contador_diario_base_sensor_2'],
  P3: ['contador_total_sensor_3', 'contador_inicial_sensor_3', 'contador_diario_sensor_3', 'contador_diario_base_sensor_3']
};

/** Aplica una trama GTDAT como el parseador (P1/P2/P3 en su sensor; C1/C2 sobre el sensor 1). */
function gtdat(unidad, tag, lectura, opts) {
  const buff = !!(opts && opts.buff);
  const f = cargarGtdat(buff);
  const [cTotal, cInicial, cDiario, cBase] = CAMPOS_GTDAT[tag] || CAMPOS_GTDAT.P1;
  const lecturaInt = typeof lectura === 'number' ? lectura : Number.parseInt(lectura, 10);
  if (f.lecturaContadorInvalida(lecturaInt, tag)) return { guardado: false, motivo: 'INVALIDA' };
  const calc = f.calcularContadorGtdat(lecturaInt, unidad[cInicial], unidad[cTotal], unidad[cDiario], unidad[cBase], IMEI, tag);
  if (!calc) return { guardado: false, motivo: 'DESCARTADA' };
  if (!f.gtdatSeGuarda(calc, unidad[cDiario])) return { guardado: false, motivo: 'NO_GUARDA', calc };
  unidad[cTotal] = lecturaInt;
  unidad[cInicial] = calc.contador_inicial;
  unidad[cDiario] = calc.contador_diario;
  unidad[cBase] = calc.contador_diario_base;
  return { guardado: true, calc };
}

// ---------------------------------------------------------------- GTDTT
function tramaRsc(s1, s2, s3, opts) {
  const pad = (v) => String(v).padStart(7, '0');
  const tipo = (opts && opts.evento) != null ? opts.evento : 0;
  const cab = (opts && opts.buff) ? '+BUFF:GTDTT' : '+RESP:GTDTT';
  const campo = (opts && opts.campo) != null ? opts.campo : 'RSC' + pad(s1) + pad(s2) + (s3 == null ? '' : pad(s3));
  return `${cab},6E0100,${IMEI},GV300,,,,${tipo},${campo},20261210120000,0001$`;
}
function tramaDgt(s1, s2, opts) {
  const tipo = (opts && opts.evento) != null ? opts.evento : 0;
  const cab = (opts && opts.buff) ? '+BUFF:GTDTT' : '+RESP:GTDTT';
  const campo = (opts && opts.campo) != null ? opts.campo : String(s1).padStart(8, '0') + '000' + String(s2).padStart(5, '0');
  return `${cab},6E0100,${IMEI},GV300,,,,${tipo},DGT,${campo},20261210120000,0001$`;
}

const CAMPOS_GTDTT = [
  ['contador_total', 'contador_inicial', 'contador_diario', 'contador_diario_base'],
  ['contador_total_sensor_2', 'contador_inicial_sensor_2', 'contador_diario_sensor_2', 'contador_diario_base_sensor_2'],
  ['contador_total_sensor_3', 'contador_inicial_sensor_3', 'contador_diario_sensor_3', 'contador_diario_base_sensor_3']
];

/** Aplica una trama GTDTT como el parseador (evento 17, parseo, BUFF y resolución por sensor). */
function gtdtt(unidad, message) {
  const data = message.split(',');
  if (Number.parseInt(data[7], 10) === 17) return { guardado: false, motivo: 'EVENTO_17' };
  const f = cargarGtdtt(message);
  const lecturas = f.parsearLecturasGtdtt();
  if (!lecturas) return { guardado: false, motivo: 'MALFORMADA' };
  if (message.includes('BUFF')) return { guardado: false, motivo: 'BUFF' };
  const valores = [lecturas.s1, lecturas.s2, lecturas.s3];
  const res = CAMPOS_GTDTT.map(([cT, cI, cD, cB], i) => {
    const manual = f.reinicioManualSensor(unidad[cT], unidad[cI], unidad[cD]);
    return f.resolverSensorGtdtt(valores[i], unidad[cT], unidad[cI], unidad[cD], manual, unidad[cB], 'S' + (i + 1));
  });
  CAMPOS_GTDTT.forEach(([cT, cI, cD, cB], i) => {
    unidad[cT] = res[i].total; unidad[cI] = res[i].inicial; unidad[cD] = res[i].diario; unidad[cB] = res[i].base;
  });
  return { guardado: true, res };
}

/** Unidad con estado previo en el sensor indicado (0, 1 o 2). */
function unidadGtdtt(sensor, total, inicial, diario, base) {
  const u = {};
  CAMPOS_GTDTT.forEach(([cT, cI, cD, cB]) => { u[cT] = 0; u[cI] = 0; u[cD] = 0; u[cB] = 0; });
  const [cT, cI, cD, cB] = CAMPOS_GTDTT[sensor];
  u[cT] = total; u[cI] = inicial; u[cD] = diario; u[cB] = base || 0;
  return u;
}
const estado = (u, sensor) => {
  const [cT, cI, cD, cB] = CAMPOS_GTDTT[sensor];
  return { total: u[cT], inicial: u[cI], diario: u[cD], base: u[cB] };
};

// ---------------------------------------------------------------- runner
let fallos = 0;
let total = 0;
function caso(nombre, fn) {
  total++;
  logs = [];
  try { fn(); console.log('  OK    ' + nombre); } catch (e) {
    fallos++;
    console.log('  FALLA ' + nombre + '\n        ' + e.message);
    if (logs.length) console.log('        logs:\n          ' + logs.join('\n          '));
  }
}
const logRebase = (protocolo, sensor) => logs.find((l) => l.includes('REBASE') && l.includes('protocolo=' + protocolo) && l.includes('sensor=' + sensor));

// ======================================================================
console.log('GTDTT RSC');

caso('caso observado: total 6.132.800, lectura 1.463.249, diario 0 -> guarda total nuevo y sigue sumando', () => {
  const u = unidadGtdtt(0, 6132800, 6132800, 0, 0);
  gtdtt(u, tramaRsc(1463249, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 1463249, inicial: 1463249, diario: 0, base: 0 });
  const l = logRebase('GTDTT RSC', 'S1');
  assert.ok(l, 'falta log de REBASE');
  assert.ok(l.includes('total_anterior=6132800') && l.includes('lectura_nueva=1463249') && l.includes('diario_conservado=0'), l);
  gtdtt(u, tramaRsc(1463255, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 1463255, inicial: 1463249, diario: 6, base: 0 });
  gtdtt(u, tramaRsc(1463270, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 1463270, inicial: 1463249, diario: 21, base: 0 });
});

caso('re-base conserva un diario previo distinto de cero y luego sigue aumentando (S1, S2, S3)', () => {
  for (let s = 0; s < 3; s++) {
    const u = unidadGtdtt(s, 6132800, 6132000, 800, 0);
    const lect = [0, 0, 0]; lect[s] = 1463249;
    gtdtt(u, tramaRsc(lect[0], lect[1], lect[2]));
    assert.deepStrictEqual(estado(u, s), { total: 1463249, inicial: 1463249, diario: 800, base: 800 }, 'sensor ' + (s + 1));
    assert.ok(logRebase('GTDTT RSC', 'S' + (s + 1)).includes('diario_conservado=800'));
    lect[s] = 1463260;
    gtdtt(u, tramaRsc(lect[0], lect[1], lect[2]));
    assert.deepStrictEqual(estado(u, s), { total: 1463260, inicial: 1463249, diario: 811, base: 800 }, 'sensor ' + (s + 1));
  }
});

caso('lecturas normales crecientes', () => {
  const u = unidadGtdtt(0, 1000, 1000, 0, 0);
  [1005, 1010, 1050, 1100].forEach((v) => gtdtt(u, tramaRsc(v, 0, 0)));
  assert.deepStrictEqual(estado(u, 0), { total: 1100, inicial: 1000, diario: 100, base: 0 });
  assert.strictEqual(logs.filter((l) => l.includes('REBASE')).length, 0);
});

caso('lectura anómala (reinicio a 12), recuperación con la lectura anterior y sigue sumando', () => {
  const u = unidadGtdtt(0, 5000000, 4999800, 200, 0);
  gtdtt(u, tramaRsc(12, 0, 0)); // reinicio / lectura anómala baja
  assert.deepStrictEqual(estado(u, 0), { total: 12, inicial: 12, diario: 200, base: 200 });
  gtdtt(u, tramaRsc(5000005, 0, 0)); // vuelve al valor de antes: salto imposible -> re-basa
  assert.deepStrictEqual(estado(u, 0), { total: 5000005, inicial: 5000005, diario: 200, base: 200 });
  assert.ok(logs.some((l) => l.includes('motivo=SALTO_IMPOSIBLE')));
  gtdtt(u, tramaRsc(5000015, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 5000015, inicial: 5000005, diario: 210, base: 200 });
});

caso('reinicio real del contador: sigue sumando desde la nueva línea base', () => {
  const u = unidadGtdtt(1, 300000, 299950, 50, 0);
  [0, 4, 9].forEach((v) => gtdtt(u, tramaRsc(0, v, 0)));
  assert.deepStrictEqual(estado(u, 1), { total: 9, inicial: 0, diario: 59, base: 50 });
});

caso('salto imposible ya no pone el diario en 0', () => {
  const u = unidadGtdtt(0, 1000, 900, 100, 0);
  gtdtt(u, tramaRsc(5000, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 5000, inicial: 5000, diario: 100, base: 100 });
  gtdtt(u, tramaRsc(5003, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 5003, inicial: 5000, diario: 103, base: 100 });
});

caso('rollover: llega al máximo 9.999.999 y la trama siguiente vuelve a 0 (resultado sin cambios)', () => {
  const u = unidadGtdtt(0, 9999998, 9999898, 100, 0);
  gtdtt(u, tramaRsc(9999999, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 9999999, inicial: 0, diario: 101, base: 101 });
  gtdtt(u, tramaRsc(0, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 0, inicial: 0, diario: 102, base: 102 });
  gtdtt(u, tramaRsc(3, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 3, inicial: 0, diario: 105, base: 102 });
  assert.strictEqual(logs.filter((l) => l.includes('REBASE')).length, 0);
});

caso('rollover sin trama de máximo (respaldo) y falsa vuelta: sin cambios', () => {
  const u = unidadGtdtt(0, 9999500, 9999490, 10, 0);
  gtdtt(u, tramaRsc(5, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 5, inicial: 0, diario: 515, base: 510 });
  const v = unidadGtdtt(0, 9999500, 9999490, 10, 0);
  gtdtt(v, tramaRsc(4000000, 0, 0));
  assert.deepStrictEqual(estado(v, 0), { total: 4000000, inicial: 4000000, diario: 10, base: 10 });
});

caso('máximo erróneo (lejos del total) se ignora sin cambios', () => {
  const u = unidadGtdtt(0, 5000, 4900, 100, 0);
  gtdtt(u, tramaRsc(9999999, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 5000, inicial: 4900, diario: 100, base: 0 });
});

caso('tramas malformadas o no numéricas no sobrescriben el estado', () => {
  const u = unidadGtdtt(0, 5000, 4900, 100, 0);
  const antes = JSON.stringify(u);
  assert.strictEqual(gtdtt(u, tramaRsc(0, 0, 0, { campo: 'RSC123' })).motivo, 'MALFORMADA');
  assert.strictEqual(gtdtt(u, tramaRsc(0, 0, 0, { campo: 'RSC00050-100000000' })).motivo, 'MALFORMADA');
  assert.strictEqual(gtdtt(u, tramaRsc(0, 0, 0, { campo: 'RSC0005A0010000000' })).motivo, 'MALFORMADA');
  assert.strictEqual(JSON.stringify(u), antes);
});

caso('BUFF y evento 17 no actualizan contadores', () => {
  const u = unidadGtdtt(0, 6132800, 6132800, 0, 0);
  const antes = JSON.stringify(u);
  assert.strictEqual(gtdtt(u, tramaRsc(1463249, 0, 0, { buff: true })).motivo, 'BUFF');
  assert.strictEqual(gtdtt(u, tramaRsc(1463249, 0, 0, { evento: 17 })).motivo, 'EVENTO_17');
  assert.strictEqual(JSON.stringify(u), antes);
});

caso('lectura negativa o mayor al rango no sobrescribe el sensor (resolver)', () => {
  const f = cargarGtdtt(tramaRsc(0, 0, 0));
  assert.deepStrictEqual(JSON.parse(JSON.stringify(f.resolverSensorGtdtt(-5, 5000, 4900, 100, false, 0, 'S1'))), { total: 5000, inicial: 4900, diario: 100, base: 0 });
  assert.deepStrictEqual(JSON.parse(JSON.stringify(f.resolverSensorGtdtt(10000000, 5000, 4900, 100, false, 0, 'S1'))), { total: 5000, inicial: 4900, diario: 100, base: 0 });
  assert.deepStrictEqual(JSON.parse(JSON.stringify(f.resolverSensorGtdtt(NaN, 5000, 4900, 100, false, 0, 'S1'))), { total: 5000, inicial: 4900, diario: 100, base: 0 });
});

caso('reinicio manual desde el panel: diario en 0 (sin cambios)', () => {
  const u = unidadGtdtt(0, 0, 0, 0, 0);
  gtdtt(u, tramaRsc(4000000, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 4000000, inicial: 4000000, diario: 0, base: 0 });
  gtdtt(u, tramaRsc(4000020, 0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 4000020, inicial: 4000000, diario: 20, base: 0 });
});

// ======================================================================
console.log('GTDTT DGT');

caso('lectura menor al total: re-basa S1 y S2 conservando el diario y sigue sumando', () => {
  for (let s = 0; s < 2; s++) {
    const u = unidadGtdtt(s, s === 0 ? 61328000 : 61328, s === 0 ? 61327700 : 61028, 300, 0);
    const lect = [0, 0]; lect[s] = s === 0 ? 14632490 : 14632;
    gtdtt(u, tramaDgt(lect[0], lect[1]));
    assert.deepStrictEqual(estado(u, s), { total: lect[s], inicial: lect[s], diario: 300, base: 300 }, 'sensor ' + (s + 1));
    assert.ok(logRebase('GTDTT DGT', 'S' + (s + 1)), 'falta log REBASE DGT sensor ' + (s + 1));
    lect[s] += 7;
    gtdtt(u, tramaDgt(lect[0], lect[1]));
    assert.deepStrictEqual(estado(u, s), { total: lect[s], inicial: lect[s] - 7, diario: 307, base: 300 }, 'sensor ' + (s + 1));
  }
});

caso('lecturas normales crecientes', () => {
  const u = unidadGtdtt(0, 20000000, 20000000, 0, 0);
  [20000003, 20000010, 20000040].forEach((v) => gtdtt(u, tramaDgt(v, 0)));
  assert.deepStrictEqual(estado(u, 0), { total: 20000040, inicial: 20000000, diario: 40, base: 0 });
});

caso('rollover en 99.999.999 y trama siguiente (sin cambios)', () => {
  const u = unidadGtdtt(0, 99999998, 99999898, 100, 0);
  gtdtt(u, tramaDgt(99999999, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 99999999, inicial: 0, diario: 101, base: 101 });
  gtdtt(u, tramaDgt(0, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 0, inicial: 0, diario: 102, base: 102 });
  gtdtt(u, tramaDgt(2, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 2, inicial: 0, diario: 104, base: 102 });
  // 9.999.999 no es el máximo en DGT: sigue el cálculo normal.
  const v = unidadGtdtt(0, 9999990, 9999900, 90, 0);
  gtdtt(v, tramaDgt(9999999, 0));
  assert.deepStrictEqual(estado(v, 0), { total: 9999999, inicial: 9999900, diario: 99, base: 0 });
});

caso('anomalía y recuperación', () => {
  const u = unidadGtdtt(0, 50000000, 49999950, 50, 0);
  gtdtt(u, tramaDgt(3, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 3, inicial: 3, diario: 50, base: 50 });
  gtdtt(u, tramaDgt(8, 0));
  assert.deepStrictEqual(estado(u, 0), { total: 8, inicial: 3, diario: 55, base: 50 });
});

caso('trama DGT malformada no sobrescribe el estado', () => {
  const u = unidadGtdtt(0, 5000, 4900, 100, 0);
  const antes = JSON.stringify(u);
  assert.strictEqual(gtdtt(u, tramaDgt(0, 0, { campo: '1234' })).motivo, 'MALFORMADA');
  assert.strictEqual(gtdtt(u, tramaDgt(0, 0, { campo: '0000500A00000100' })).motivo, 'MALFORMADA');
  assert.strictEqual(JSON.stringify(u), antes);
});

// ======================================================================
console.log('GTDAT');

const unidadGtdat = (tag, total, inicial, diario, base) => {
  const [cT, cI, cD, cB] = CAMPOS_GTDAT[tag];
  return { [cT]: total, [cI]: inicial, [cD]: diario, [cB]: base || 0 };
};
const estadoGtdat = (u, tag) => {
  const [cT, cI, cD, cB] = CAMPOS_GTDAT[tag];
  return { total: u[cT], inicial: u[cI], diario: u[cD], base: u[cB] };
};

caso('lectura menor al total (P1, P2, P3): re-basa, guarda y sigue sumando', () => {
  [['P1', 40000, 12000], ['P2', 600000, 145000], ['P3', 600000, 1]].forEach(([tag, totalPrev, lectura]) => {
    const u = unidadGtdat(tag, totalPrev, totalPrev - 100, 100, 0);
    const r = gtdat(u, tag, lectura);
    assert.ok(r.guardado, tag + ' no guardó');
    assert.deepStrictEqual(estadoGtdat(u, tag), { total: lectura, inicial: lectura, diario: 100, base: 100 }, tag);
    const l = logRebase('GTDAT', tag);
    assert.ok(l && l.includes('total_anterior=' + totalPrev) && l.includes('lectura_nueva=' + lectura) && l.includes('diario_conservado=100'), tag + ': ' + l);
    gtdat(u, tag, lectura + 4);
    assert.deepStrictEqual(estadoGtdat(u, tag), { total: lectura + 4, inicial: lectura, diario: 104, base: 100 }, tag);
  });
});

caso('caso con diario previo 0 (equivalente al observado) no queda congelado', () => {
  const u = unidadGtdat('P2', 613280, 613280, 0, 0);
  assert.ok(gtdat(u, 'P2', 146324).guardado);
  assert.deepStrictEqual(estadoGtdat(u, 'P2'), { total: 146324, inicial: 146324, diario: 0, base: 0 });
  gtdat(u, 'P2', 146330);
  gtdat(u, 'P2', 146340);
  assert.deepStrictEqual(estadoGtdat(u, 'P2'), { total: 146340, inicial: 146324, diario: 16, base: 0 });
});

caso('lectura menor a la línea base pero mayor al total incoherente: re-basa en vez de descartar', () => {
  // inicial > total (estado incoherente): antes devolvía null y el contador quedaba congelado.
  const u = unidadGtdat('P1', 1000, 5000, 30, 0);
  assert.ok(gtdat(u, 'P1', 1200).guardado);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 1200, inicial: 1200, diario: 30, base: 30 });
  assert.ok(logs.some((l) => l.includes('motivo=DIARIO_FUERA_DE_RANGO')));
});

caso('lecturas normales crecientes (sin re-base)', () => {
  const u = unidadGtdat('P1', 100, 100, 0, 0);
  [101, 110, 150].forEach((v) => gtdat(u, 'P1', v));
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 150, inicial: 100, diario: 50, base: 0 });
  assert.strictEqual(logs.filter((l) => l.includes('REBASE')).length, 0);
});

caso('rollover P1 65535: 65534 d100 -> 65535 d101 -> 0 d102 -> 3 d105 (sin cambios)', () => {
  const u = unidadGtdat('P1', 65534, 65434, 100, 0);
  gtdat(u, 'P1', 65535);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 65535, inicial: 0, diario: 101, base: 101 });
  gtdat(u, 'P1', 0);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 0, inicial: 0, diario: 102, base: 102 });
  gtdat(u, 'P1', 3);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 3, inicial: 0, diario: 105, base: 102 });
  assert.strictEqual(logs.filter((l) => l.includes('REBASE')).length, 0);
});

caso('rollover P2/P3 999999 y respaldo sin trama de máximo (sin cambios)', () => {
  ['P2', 'P3'].forEach((tag) => {
    const u = unidadGtdat(tag, 999998, 999900, 98, 0);
    gtdat(u, tag, 999999);
    assert.deepStrictEqual(estadoGtdat(u, tag), { total: 999999, inicial: 0, diario: 99, base: 99 }, tag);
    gtdat(u, tag, 2);
    assert.deepStrictEqual(estadoGtdat(u, tag), { total: 2, inicial: 0, diario: 102, base: 100 }, tag);
    const v = unidadGtdat(tag, 999500, 999490, 10, 0);
    gtdat(v, tag, 5);
    assert.deepStrictEqual(estadoGtdat(v, tag), { total: 5, inicial: 0, diario: 515, base: 510 }, tag);
  });
  // C1 usa el máximo 65535 y escribe sobre el sensor 1.
  const c = unidadGtdat('P1', 65000, 64990, 10, 0);
  gtdat(c, 'C1', 100);
  assert.deepStrictEqual(estadoGtdat(c, 'P1'), { total: 100, inicial: 0, diario: 646, base: 546 });
});

caso('falsa vuelta y máximo erróneo (sin cambios)', () => {
  const u = unidadGtdat('P1', 65000, 64900, 100, 0);
  gtdat(u, 'P1', 30000);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 30000, inicial: 30000, diario: 100, base: 100 });
  const v = unidadGtdat('P1', 1000, 900, 100, 0);
  assert.strictEqual(gtdat(v, 'P1', 65535).motivo, 'DESCARTADA');
  assert.deepStrictEqual(estadoGtdat(v, 'P1'), { total: 1000, inicial: 900, diario: 100, base: 0 });
});

caso('lectura negativa, no numérica o mayor al límite físico no sobrescribe el estado', () => {
  const u = unidadGtdat('P1', 1000, 900, 100, 0);
  const antes = JSON.stringify(u);
  assert.strictEqual(gtdat(u, 'P1', -1).motivo, 'INVALIDA');
  assert.strictEqual(gtdat(u, 'P1', 65536).motivo, 'INVALIDA');
  assert.strictEqual(gtdat(u, 'P1', 'abc').motivo, 'INVALIDA');
  const w = unidadGtdat('P2', 1000, 900, 100, 0);
  assert.strictEqual(gtdat(w, 'P2', 1000000).motivo, 'INVALIDA');
  assert.strictEqual(JSON.stringify(u), antes);
  assert.deepStrictEqual(estadoGtdat(w, 'P2'), { total: 1000, inicial: 900, diario: 100, base: 0 });
});

caso('BUFF no guarda en la unidad (ni siquiera un re-base)', () => {
  const u = unidadGtdat('P1', 40000, 39900, 100, 0);
  const r = gtdat(u, 'P1', 12000, { buff: true });
  assert.strictEqual(r.motivo, 'NO_GUARDA');
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 40000, inicial: 39900, diario: 100, base: 0 });
  assert.strictEqual(logs.filter((l) => l.includes('REBASE')).length, 0, 'BUFF no debe registrar REBASE');
});

caso('diario anterior ausente en la unidad no bloquea el guardado', () => {
  const u = { contador_total: 500, contador_inicial: 400 };
  assert.ok(gtdat(u, 'P1', 510).guardado);
  assert.deepStrictEqual(estadoGtdat(u, 'P1'), { total: 510, inicial: 400, diario: 110, base: 0 });
});

console.log(`\n${total - fallos}/${total} casos OK`);
if (fallos) { console.log(fallos + ' caso(s) fallaron'); process.exit(1); }
