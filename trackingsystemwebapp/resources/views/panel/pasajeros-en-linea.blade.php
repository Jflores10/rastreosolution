@extends('layouts.app')
@section('title')
    Pasajeros en línea
@endsection
@section('styles')
<style>
    #reloj { display: none !important; }
    #ui-datepicker-div { z-index: 1050 !important; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,.25); }

    .pel-head { display: flex; align-items: center; flex-wrap: wrap; gap: 10px; }
    .pel-head h3 { margin: 0; }
    .pel-badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 11px; border-radius: 20px; font-size: 11px;
        font-weight: 800; letter-spacing: .6px; border: 1px solid; }
    .pel-badge .dot { width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
    .pel-badge.vivo { color: #1e8e3e; background: rgba(30,142,62,.1); border-color: rgba(30,142,62,.35); }
    .pel-badge.vivo .dot { animation: pel-pulso 1.2s ease-in-out infinite; }
    .pel-badge.conectando { color: #c77700; background: rgba(199,119,0,.1); border-color: rgba(199,119,0,.35); }
    .pel-badge.pausado, .pel-badge.historico { color: #6b7280; background: rgba(107,114,128,.1); border-color: rgba(107,114,128,.35); }
    .pel-badge.error { color: #d93025; background: rgba(217,48,37,.08); border-color: rgba(217,48,37,.35); }
    @keyframes pel-pulso { 0%, 100% { opacity: 1; } 50% { opacity: .25; } }
    .pel-sub { color: #6b7280; font-size: 12px; }

    .pel-filtros { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px 18px; }
    .pel-filtros .grp > label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .4px; color: #6b7280; margin-bottom: 4px; }
    .pel-filtros .btn-group .btn { margin: 0; }
    .pel-filtros .btn { margin-bottom: 0; }
    #pel_rango_div input { width: 110px; display: inline-block; }

    .pel-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin: 4px 0 16px; }
    .pel-kpi { background: #fff; border: 1px solid #e3e6ea; border-radius: 10px; padding: 14px 16px; display: flex; align-items: center; gap: 12px; }
    .pel-kpi .ico { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 19px; flex-shrink: 0; }
    .pel-kpi .lbl { font-size: 12px; color: #6b7280; white-space: nowrap; }
    .pel-kpi .val { font-size: 24px; font-weight: 800; letter-spacing: -.4px; color: #1f2937; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .pel-kpi .det { font-size: 11px; color: #9ca3af; }
    .pel-c1 .ico { color: #2A62BC; background: rgba(42,98,188,.12); }
    .pel-c2 .ico { color: #F39C12; background: rgba(243,156,18,.12); }
    .pel-c3 .ico { color: #7E57C2; background: rgba(126,87,194,.12); }
    .pel-cd .ico { color: #1e8e3e; background: rgba(30,142,62,.12); }
    .pel-cu .ico { color: #4b5563; background: rgba(75,85,99,.12); }
    .pel-kpi.pel-cd .val { color: #1e8e3e; }

    .pel-toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 10px; }
    .pel-toolbar .buscar { position: relative; }
    .pel-toolbar .buscar i { position: absolute; left: 10px; top: 9px; color: #9ca3af; }
    .pel-toolbar .buscar input { padding-left: 30px; width: 230px; }
    .pel-toolbar .spacer { flex: 1; }

    .pel-wrap { max-height: calc(100vh - 330px); min-height: 200px; overflow: auto; border: 1px solid #e3e6ea; border-radius: 8px; background: #fff; }
    .pel-tabla { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
    .pel-tabla th { position: sticky; top: 0; z-index: 2; background: #f6f7f9; color: #4b5563; font-size: 11px; text-transform: uppercase;
        letter-spacing: .4px; font-weight: 700; padding: 9px 12px; border-bottom: 1px solid #e3e6ea; white-space: nowrap; }
    .pel-tabla th.ord { cursor: pointer; user-select: none; }
    .pel-tabla th.ord:hover { color: #1f2937; }
    .pel-tabla th .fa-sort, .pel-tabla th .fa-sort-asc, .pel-tabla th .fa-sort-desc { margin-left: 4px; opacity: .6; }
    .pel-tabla td { padding: 8px 12px; border-bottom: 1px solid #eef0f3; vertical-align: middle; }
    .pel-tabla tbody tr:hover td { background: #fafbfc; }
    .pel-tabla tfoot td { position: sticky; bottom: 0; background: #f6f7f9; font-weight: 800; border-top: 2px solid #e3e6ea; padding: 9px 12px; }
    .pel-tabla .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    .pel-tabla .unidad { font-weight: 700; color: #1f2937; }
    .pel-tabla .placa { color: #9ca3af; font-size: 11px; margin-left: 6px; }
    .pel-tabla .grupo-dot { display: inline-block; width: 9px; height: 9px; border-radius: 3px; margin-right: 6px; vertical-align: 0; }
    .pel-tabla .diario { font-size: 15px; font-weight: 800; color: #1f2937; }
    .pel-tabla .diario.cero { color: #c0c4cc; font-weight: 600; }
    .pel-tabla .ca { display: block; font-size: 11px; color: #9ca3af; }
    .pel-tabla .costo { font-weight: 800; color: #1e8e3e; }
    .pel-tabla .s1 { border-left: 3px solid rgba(42,98,188,.25); }
    .pel-cm { display: inline-block; padding: 1px 7px; margin: 1px 2px 1px 0; border-radius: 6px; font-size: 11px; font-weight: 800;
        color: #2A62BC; background: rgba(42,98,188,.08); border: 1px solid rgba(42,98,188,.25); white-space: nowrap; }
    .pel-cm.d { color: #1e8e3e; background: rgba(30,142,62,.08); border-color: rgba(30,142,62,.3); }
    .pel-cm.neg { color: #d93025; background: rgba(217,48,37,.08); border-color: rgba(217,48,37,.3); }
    @keyframes pel-flash { from { background: rgba(255,193,7,.45); } to { background: transparent; } }
    .pel-tabla td.flash { animation: pel-flash 2s ease-out; }
    .pel-vacio { padding: 40px 15px; text-align: center; color: #9ca3af; }
    .pel-vacio i { font-size: 30px; display: block; margin-bottom: 8px; }
</style>
@endsection
@section('content')
    <div class="page-title">
        <div class="title_left" style="width: 100%;">
            <div class="pel-head">
                <h3>Pasajeros en línea</h3>
                <span class="pel-badge conectando" id="pel_badge"><span class="dot"></span><span id="pel_badge_txt">CARGANDO</span></span>
                <span class="pel-sub" id="pel_estado"></span>
            </div>
        </div>
    </div>
    <div class="clearfix"></div>

    <div class="row">
        <div class="col-sm-12">
            <div class="x_panel">
                <div class="x_content">
                    <div class="pel-filtros">
                        <div class="grp" {!! $cooperativas->count() === 1 ? 'style="display:none;"' : '' !!}>
                            <label for="pel_cooperativa">Cooperativa</label>
                            <select class="form-control input-sm" id="pel_cooperativa" style="min-width: 240px;">
                                <option value="" disabled {{ $cooperativas->count() > 1 ? 'selected' : '' }}>Seleccione una cooperativa...</option>
                                @foreach($cooperativas as $c)
                                    <option value="{{ $c->_id }}" {{ $cooperativas->count() === 1 ? 'selected' : '' }}>{{ $c->descripcion }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grp">
                            <label>Periodo</label>
                            <div class="btn-group" id="pel_periodo">
                                <button type="button" class="btn btn-primary btn-sm" data-periodo="hoy"><i class="fa fa-bolt"></i> Hoy</button>
                                <button type="button" class="btn btn-default btn-sm" data-periodo="ayer"><i class="fa fa-history"></i> Ayer</button>
                                <button type="button" class="btn btn-default btn-sm" data-periodo="rango"><i class="fa fa-calendar"></i> Rango</button>
                            </div>
                        </div>
                        <div class="grp" id="pel_rango_div" style="display: none;">
                            <label>Rango (máx. {{ $maxRangoDias }} días)</label>
                            <input type="text" class="form-control input-sm" id="pel_desde" placeholder="Desde" autocomplete="off" />
                            <input type="text" class="form-control input-sm" id="pel_hasta" placeholder="Hasta" autocomplete="off" />
                            <button type="button" class="btn btn-primary btn-sm" id="pel_consultar"><i class="fa fa-search"></i> Consultar</button>
                        </div>
                        <div class="grp" id="pel_grupo_div" style="display: none;">
                            <label for="pel_grupo">Grupo</label>
                            <select class="form-control input-sm" id="pel_grupo" style="min-width: 170px;"></select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pel-kpis">
                <div class="pel-kpi pel-c1">
                    <div class="ico"><i class="fa fa-users"></i></div>
                    <div><div class="lbl" id="kpi_pasajeros_lbl">Pasajeros hoy</div><div class="val" id="kpi_pasajeros">0</div><div class="det">Sensor 1 (delantero)</div></div>
                </div>
                <div class="pel-kpi pel-cd">
                    <div class="ico"><i class="fa fa-money"></i></div>
                    <div><div class="lbl" id="kpi_costo_lbl">Costo del día</div><div class="val" id="kpi_costo">$0,00</div><div class="det" id="kpi_costo_det">&nbsp;</div></div>
                </div>
                <div class="pel-kpi pel-c2">
                    <div class="ico"><i class="fa fa-sign-in"></i></div>
                    <div><div class="lbl">Sensor 2</div><div class="val" id="kpi_s2">0</div><div class="det">Puerta posterior</div></div>
                </div>
                <div class="pel-kpi pel-c3">
                    <div class="ico"><i class="fa fa-sign-in"></i></div>
                    <div><div class="lbl">Sensor 3</div><div class="val" id="kpi_s3">0</div><div class="det">Puerta posterior 3</div></div>
                </div>
                <div class="pel-kpi pel-cu">
                    <div class="ico"><i class="fa fa-bus"></i></div>
                    <div><div class="lbl">Unidades con pasajeros</div><div class="val" id="kpi_unidades">0 / 0</div><div class="det">Sensor 1 mayor a 0</div></div>
                </div>
            </div>

            <div class="x_panel">
                <div class="x_content">
                    <div class="pel-toolbar">
                        <div class="buscar"><i class="fa fa-search"></i><input type="text" class="form-control input-sm" id="pel_buscar" placeholder="Buscar unidad o placa..." /></div>
                        <span class="pel-sub" id="pel_conteo"></span>
                        <span class="spacer"></span>
                        <button type="button" class="btn btn-default btn-sm" id="pel_actualizar" title="Actualizar ahora"><i class="fa fa-refresh"></i> Actualizar</button>
                        <button type="button" class="btn btn-default btn-sm" id="pel_exportar" title="Descargar CSV"><i class="fa fa-download"></i> Exportar</button>
                    </div>
                    <div class="pel-wrap" id="pel_wrap">
                        <div class="pel-vacio"><i class="fa fa-spinner fa-spin"></i>Cargando...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    var URL_DATOS = '{{ url('pasajeros-en-linea/datos') }}';
    var MAX_RANGO_DIAS = {{ (int) $maxRangoDias }};
    var EVENTO_CONTADOR = 'unidad.contador';
    var RECARGA_CM_MS = 5 * 60 * 1000;   // el contador manual cambia al crear despachos (no llega por SSE)
    var DIARIO = ['contador_diario', 'contador_diario_sensor_2', 'contador_diario_sensor_3'];
    var TOTAL = ['contador_total', 'contador_total_sensor_2', 'contador_total_sensor_3'];

    var periodo = 'hoy';
    var rango = null;                  // {desde, hasta} aplicado con "Consultar"
    var datos = null;                  // última respuesta del servidor
    var porId = {};                    // id -> fila (se actualiza en vivo)
    var orden = { campo: 'unidad', dir: 1 };
    var peticion = 0;
    var cargando = false;
    var sse = null, sseReintento = null, sseReintentoMs = 0, sseAbierto = false, sseYaAbrio = false;
    var timerCm = null, timerRender = null;
    var cambiados = {};                // id -> índices de sensor que cambiaron (para resaltar)

    // ---------------------------------------------------------------- utilidades
    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }
    function num(n) { return Number(n || 0).toLocaleString('es-EC'); }
    function dinero(v) { v = Number(v) || 0; return '$' + v.toFixed(2).replace('.', ','); }
    function entero(v) { if (v === null || v === undefined || v === '') return null; var n = Number(v); return isNaN(n) ? null : Math.trunc(n); }
    function ymd(d) { var m = d.getMonth() + 1, x = d.getDate(); return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (x < 10 ? '0' : '') + x; }
    function dm(t) { var p = String(t).split('-'); return p.length === 3 ? p[2] + '/' + p[1] : t; }
    /** Día de hoy en Ecuador (UTC-5), igual que el corte diario del servidor. */
    function hoyEcuador() { return new Date(Date.now() - 5 * 3600 * 1000).toISOString().slice(0, 10); }
    function fechaValida(t) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(t || '')) return false;
        var p = t.split('-'); return ymd(new Date(+p[0], +p[1] - 1, +p[2])) === t;
    }
    function coop() { return $('#pel_cooperativa').val(); }

    function badge(clase, texto, detalle) {
        $('#pel_badge').attr('class', 'pel-badge ' + clase);
        $('#pel_badge_txt').text(texto);
        if (detalle !== undefined) $('#pel_estado').text(detalle);
    }
    function estadoVivo() {
        if (periodo !== 'hoy') return;
        var act = datos ? ' · actualizado ' + datos.actualizado : '';
        if (document.hidden) badge('pausado', 'PAUSADO', 'Pestaña oculta' + act);
        else if (sseAbierto) badge('vivo', 'EN VIVO', 'Se actualiza con cada lectura de los sensores' + act);
        else badge('conectando', 'CONECTANDO', 'Conectando al tiempo real...' + act);
    }

    /** Animación de un número de los indicadores. */
    function animar(el, valor, formato) {
        var $el = $(el), desde = Number($el.data('v') || 0), t0 = null, dur = 600;
        $el.data('v', valor);
        if (desde === valor) { $el.text(formato(valor)); return; }
        function paso(ts) {
            if (t0 === null) t0 = ts;
            var k = Math.min(1, (ts - t0) / dur), e = 1 - Math.pow(1 - k, 3);
            $el.text(formato(desde + (valor - desde) * e));
            if (k < 1) requestAnimationFrame(paso);
        }
        requestAnimationFrame(paso);
    }

    // ---------------------------------------------------------------- carga
    function parametros() {
        var p = { cooperativa: coop(), periodo: periodo };
        if (periodo === 'rango') {
            if (!rango) return null;
            p.desde = rango.desde; p.hasta = rango.hasta;
        }
        return p.cooperativa ? p : null;
    }

    /** [silencioso]: conserva lo que se muestra mientras consulta (refresco). */
    function cargar(silencioso) {
        var params = parametros();
        if (!params) return;
        var id = ++peticion;
        var clave = JSON.stringify(params);
        cargando = true;
        if (!silencioso) {
            datos = null; porId = {};
            $('#pel_wrap').html('<div class="pel-vacio"><i class="fa fa-spinner fa-spin"></i>Cargando contadores...</div>');
            if (periodo !== 'hoy') badge('historico', 'HISTÓRICO', 'Consultando...');
        }
        $.get(URL_DATOS, params, function (r) {
            if (id !== peticion || clave !== JSON.stringify(parametros())) return;
            var previo = porId, mismoDia = datos && datos.en_vivo && r.en_vivo && datos.hasta === r.hasta;
            porId = {};
            r.unidades.forEach(function (u) {
                // Un `unidad.contador` llegado durante la consulta puede ser más nuevo que la BD:
                // dentro del mismo día el diario no retrocede.
                var p = previo[u.id];
                if (mismoDia && p) {
                    for (var i = 0; i < 3; i++) {
                        if (p.diario[i] > u.diario[i]) { u.diario[i] = p.diario[i]; u.total[i] = p.total[i]; }
                    }
                }
                porId[u.id] = u;
            });
            datos = r;
            actualizarGrupos(r.grupos);
            render();
            if (r.en_vivo) { conectarSSE(); estadoVivo(); programarCm(); }
            else {
                desconectarSSE();
                var txt = r.desde === r.hasta ? (periodo === 'ayer' ? 'ayer (' + dm(r.desde) + ')' : 'el ' + dm(r.desde)) : 'del ' + dm(r.desde) + ' al ' + dm(r.hasta);
                badge('historico', 'HISTÓRICO', 'Lecturas registradas de ' + txt + ' · ' + r.actualizado);
            }
        }, 'json').fail(function (xhr) {
            if (id !== peticion) return;
            var msg = (xhr.responseJSON && xhr.responseJSON.message) || 'No se pudieron cargar los contadores.';
            if (!silencioso || !datos)
                $('#pel_wrap').html('<div class="pel-vacio"><i class="fa fa-exclamation-triangle"></i>' + esc(msg) +
                    '<br/><button type="button" class="btn btn-default btn-sm" style="margin-top:10px;" id="pel_reintentar">Reintentar</button></div>');
            badge('error', 'ERROR', msg);
        }).always(function () { if (id === peticion) cargando = false; });
    }

    function programarCm() {
        if (timerCm) clearInterval(timerCm);
        timerCm = null;
        if (datos && datos.en_vivo && datos.cooperativa.contador_manual)
            timerCm = setInterval(function () { if (!document.hidden && periodo === 'hoy') cargar(true); }, RECARGA_CM_MS);
    }

    function actualizarGrupos(grupos) {
        var sel = $('#pel_grupo'), actual = sel.val() || '';
        $('#pel_grupo_div').toggle(grupos.length > 0);
        var opciones = '<option value="">Todos</option>' + grupos.map(function (g) {
            return '<option value="' + esc(g.id) + '">' + esc(g.nombre) + '</option>';
        }).join('') + '<option value="SIN">Sin grupo</option>';
        if (sel.data('html') !== opciones) { sel.html(opciones).data('html', opciones); }
        sel.val(sel.find('option[value="' + actual + '"]').length ? actual : '');
    }

    // ---------------------------------------------------------------- tiempo real
    function conectarSSE() {
        if (sse || document.hidden || !coop()) return;
        sseAbierto = false; sseYaAbrio = false;
        var actual = sse = new EventSource('/sse?coop=' + encodeURIComponent(String(coop()).trim()));
        actual.addEventListener('open', function () {
            if (actual !== sse) return;
            sseAbierto = true; sseReintentoMs = 0;
            // Reconexión (el servidor cierra cada cierto tiempo): pudieron perderse eventos.
            if (sseYaAbrio && periodo === 'hoy') cargar(true);
            sseYaAbrio = true;
            estadoVivo();
        });
        actual.addEventListener(EVENTO_CONTADOR, function (evt) {
            if (actual !== sse) return;
            try { aplicarContador(JSON.parse(evt.data)); } catch (e) {}
        });
        actual.onerror = function () {
            if (actual !== sse) return;
            sseAbierto = false;
            estadoVivo();
            if (actual.readyState === EventSource.CLOSED) {
                // El navegador ya no reintenta (p. ej. 502 del proxy): espera creciente de 5 s a 60 s.
                try { actual.close(); } catch (e) {}
                sse = null;
                sseReintentoMs = Math.min(60000, sseReintentoMs ? sseReintentoMs * 2 : 5000);
                clearTimeout(sseReintento);
                sseReintento = setTimeout(function () { if (periodo === 'hoy') cargar(true); }, sseReintentoMs + Math.random() * 2000);
            }
        };
    }

    function desconectarSSE() {
        clearTimeout(sseReintento);
        if (sse) { try { sse.close(); } catch (e) {} }
        sse = null; sseAbierto = false;
    }

    /** Evento `unidad.contador`: el parser lo publica al guardar una lectura (valor vigente del sensor). */
    function aplicarContador(d) {
        if (!d || d.is_buff || periodo !== 'hoy' || !datos || !datos.en_vivo) return;
        // Cambió el día con la pantalla abierta: el servidor reinicia los diarios.
        if (datos.hasta !== hoyEcuador()) { cargar(true); return; }
        var uid = String(d._id || d.unidad_id || '');
        var u = porId[uid];
        if (!u) return;
        var cambio = false;
        for (var i = 0; i < 3; i++) {
            var di = entero(d[DIARIO[i]]), to = entero(d[TOTAL[i]]);
            if (di !== null && di !== u.diario[i]) { u.diario[i] = di; cambio = true; (cambiados[uid] = cambiados[uid] || {})[i] = true; }
            if (to !== null && to !== u.total[i]) { u.total[i] = to; cambio = true; }
        }
        // Varias unidades pueden llegar seguidas: un solo redibujado.
        if (cambio && !timerRender) timerRender = setTimeout(function () { timerRender = null; render(); }, 300);
    }

    // ---------------------------------------------------------------- vista
    function filas() {
        if (!datos) return [];
        var q = $.trim($('#pel_buscar').val() || '').toLowerCase();
        var g = $('#pel_grupo').val() || '';
        var lista = datos.unidades.map(function (u) { return porId[u.id] || u; }).filter(function (u) {
            if (g === 'SIN' && u.grupo_id) return false;
            if (g && g !== 'SIN' && u.grupo_id !== g) return false;
            return !q || (u.unidad + ' ' + u.placa).toLowerCase().indexOf(q) >= 0;
        });
        var vp = datos.cooperativa.valor_punto;
        var porNombre = function (a, b) {
            return String(a.unidad).localeCompare(String(b.unidad), undefined, { numeric: true, sensitivity: 'base' });
        };
        lista.sort(function (a, b) {
            if (orden.campo === 'unidad') return porNombre(a, b) * orden.dir;
            var i = orden.campo === 'costo' ? 0 : +orden.campo;   // el costo sigue al sensor 1
            return ((a.diario[i] - b.diario[i]) * orden.dir) || porNombre(a, b);
        });
        return lista;
    }

    function etiquetas() {
        if (periodo === 'ayer') return ['Pasajeros ayer', 'Costo de ayer'];
        if (periodo === 'rango') return ['Pasajeros del rango', 'Costo del rango'];
        return ['Pasajeros hoy', 'Costo del día'];
    }

    function thOrden(campo, texto, clase) {
        var ico = orden.campo === String(campo) ? (orden.dir > 0 ? 'fa-sort-asc' : 'fa-sort-desc') : 'fa-sort';
        return '<th class="ord ' + (clase || '') + '" data-campo="' + campo + '">' + texto + '<i class="fa ' + ico + '"></i></th>';
    }

    function render() {
        if (!datos) return;
        var vp = datos.cooperativa.valor_punto, manual = datos.cooperativa.contador_manual;
        var lista = filas();
        var grupos = {};
        datos.grupos.forEach(function (g) { grupos[g.id] = g; });
        var tot = [0, 0, 0], conPasajeros = 0;
        lista.forEach(function (u) { for (var i = 0; i < 3; i++) tot[i] += u.diario[i]; if (u.diario[0] > 0) conPasajeros++; });

        // Indicadores
        var et = etiquetas();
        $('#kpi_pasajeros_lbl').text(et[0]);
        $('#kpi_costo_lbl').text(et[1]);
        $('#kpi_costo_det').text('Valor del punto: ' + dinero(vp));
        animar('#kpi_pasajeros', tot[0], function (v) { return num(Math.round(v)); });
        animar('#kpi_costo', tot[0] * vp, dinero);
        animar('#kpi_s2', tot[1], function (v) { return num(Math.round(v)); });
        animar('#kpi_s3', tot[2], function (v) { return num(Math.round(v)); });
        $('#kpi_unidades').text(conPasajeros + ' / ' + lista.length);
        $('#pel_conteo').text(lista.length + (lista.length === 1 ? ' unidad' : ' unidades') +
            (lista.length !== datos.unidades.length ? ' de ' + datos.unidades.length : ''));

        var wrap = $('#pel_wrap');
        if (!datos.unidades.length) {
            wrap.html('<div class="pel-vacio"><i class="fa fa-bus"></i>No hay unidades activas para mostrar contadores.</div>');
            cambiados = {};
            return;
        }
        var caTitulo = periodo === 'hoy' ? 'Contador acumulado del equipo' : 'Última lectura acumulada del periodo';
        var h = ['<table class="pel-tabla"><thead><tr>', thOrden('unidad', 'Unidad')];
        if (manual) h.push('<th title="Contador manual (sensor 1): CMH hoy, CMA día anterior, D diferencia">Contador manual</th>');
        h.push(thOrden(0, 'Sensor 1', 'num s1'), thOrden(1, 'Sensor 2', 'num'), thOrden(2, 'Sensor 3', 'num'),
            thOrden('costo', 'Costo', 'num'), '</tr></thead><tbody>');

        lista.forEach(function (u) {
            var cam = cambiados[u.id] || {};
            var g = u.grupo_id ? grupos[u.grupo_id] : null;
            h.push('<tr><td>' + (g ? '<span class="grupo-dot" style="background:' + esc(g.color) + '" title="' + esc(g.nombre) + '"></span>' : '') +
                '<span class="unidad">' + esc(u.unidad) + '</span>' + (u.placa && u.placa !== u.unidad ? '<span class="placa">' + esc(u.placa) + '</span>' : '') + '</td>');
            if (manual) h.push('<td>' + chipCm('CMH', u.cm_hoy) + chipCm('CMA', u.cm_ayer) +
                chipCm('D', (u.cm_hoy !== null && u.cm_ayer !== null) ? u.cm_hoy - u.cm_ayer : null, 'd') + '</td>');
            for (var i = 0; i < 3; i++) {
                h.push('<td class="num' + (i === 0 ? ' s1' : '') + (cam[i] ? ' flash' : '') + '"><span class="diario' + (u.diario[i] ? '' : ' cero') + '">' +
                    num(u.diario[i]) + '</span><span class="ca" title="' + caTitulo + '">CA ' + num(u.total[i]) + '</span></td>');
            }
            h.push('<td class="num costo' + (cam[0] ? ' flash' : '') + '">' + dinero(u.diario[0] * vp) + '</td></tr>');
        });
        if (!lista.length)
            h.push('<tr><td colspan="' + (manual ? 6 : 5) + '" class="pel-vacio">Ninguna unidad coincide con el filtro.</td></tr>');
        h.push('</tbody><tfoot><tr><td>Total</td>' + (manual ? '<td></td>' : '') +
            '<td class="num s1">' + num(tot[0]) + '</td><td class="num">' + num(tot[1]) + '</td><td class="num">' + num(tot[2]) + '</td>' +
            '<td class="num costo">' + dinero(tot[0] * vp) + '</td></tr></tfoot></table>');

        var top = wrap.scrollTop(), left = wrap.scrollLeft();
        wrap.html(h.join(''));
        wrap.scrollTop(top).scrollLeft(left);
        cambiados = {};
    }

    /** «CMH: 123»; «—» sin dato; rojo si es negativo. */
    function chipCm(lbl, v, clase) {
        var neg = v !== null && v !== undefined && v < 0;
        return '<span class="pel-cm ' + (neg ? 'neg' : (clase || '')) + '">' + lbl + ': ' + (v === null || v === undefined ? '—' : num(v)) + '</span>';
    }

    function exportar() {
        if (!datos) return;
        var vp = datos.cooperativa.valor_punto, manual = datos.cooperativa.contador_manual;
        var cab = ['Unidad', 'Placa'];
        if (manual) cab.push('CMH', 'CMA', 'D');
        cab.push('Sensor 1', 'CA Sensor 1', 'Sensor 2', 'CA Sensor 2', 'Sensor 3', 'CA Sensor 3', 'Costo');
        var lineas = [cab];
        filas().forEach(function (u) {
            var f = [u.unidad, u.placa];
            if (manual) f.push(u.cm_hoy, u.cm_ayer, (u.cm_hoy !== null && u.cm_ayer !== null) ? u.cm_hoy - u.cm_ayer : '');
            for (var i = 0; i < 3; i++) f.push(u.diario[i], u.total[i]);
            f.push((u.diario[0] * vp).toFixed(2));
            lineas.push(f);
        });
        var csv = lineas.map(function (l) {
            return l.map(function (c) { c = c === null || c === undefined ? '' : String(c); return /[";\n]/.test(c) ? '"' + c.replace(/"/g, '""') + '"' : c; }).join(';');
        }).join('\r\n');
        var nombre = 'pasajeros_' + (datos.desde === datos.hasta ? datos.desde : datos.desde + '_a_' + datos.hasta) + '.csv';
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8' }));
        a.download = nombre;
        document.body.appendChild(a); a.click(); a.remove();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 1000);
    }

    // ---------------------------------------------------------------- eventos
    function iniciar() {
        desconectarSSE();
        if (timerCm) { clearInterval(timerCm); timerCm = null; }
        if (!coop()) {
            $('#pel_wrap').html('<div class="pel-vacio"><i class="fa fa-building"></i>Seleccione una cooperativa.</div>');
            badge('pausado', 'SIN DATOS', '');
            return;
        }
        if (periodo === 'rango' && !rango) {
            $('#pel_wrap').html('<div class="pel-vacio"><i class="fa fa-calendar"></i>Seleccione el rango de fechas y presione Consultar.</div>');
            badge('historico', 'HISTÓRICO', '');
            return;
        }
        if (periodo === 'hoy') badge('conectando', 'CARGANDO', '');
        cargar(false);
    }

    function leerRango() {
        var desde = $('#pel_desde').val(), hasta = $('#pel_hasta').val(), hoy = ymd(new Date());
        if (!fechaValida(desde) || !fechaValida(hasta)) return 'Fechas inválidas (formato aaaa-mm-dd).';
        if (desde > hasta) return 'La fecha desde no puede ser mayor que la fecha hasta.';
        if (hasta > hoy) return 'La fecha hasta no puede ser posterior a hoy.';
        var p1 = desde.split('-'), p2 = hasta.split('-');
        var dias = Math.round((new Date(+p2[0], +p2[1] - 1, +p2[2]) - new Date(+p1[0], +p1[1] - 1, +p1[2])) / 86400000) + 1;
        if (dias > MAX_RANGO_DIAS) return 'El rango puede tener como máximo ' + MAX_RANGO_DIAS + ' días.';
        return { desde: desde, hasta: hasta };
    }

    $('#pel_periodo').on('click', 'button', function () {
        var p = $(this).attr('data-periodo');
        $('#pel_periodo button').removeClass('btn-primary').addClass('btn-default');
        $(this).removeClass('btn-default').addClass('btn-primary');
        $('#pel_rango_div').toggle(p === 'rango');
        if (p === periodo && p !== 'rango') return;
        periodo = p;
        if (p === 'rango') {
            var hoy = new Date(), ini = new Date(); ini.setDate(ini.getDate() - 6);
            if (!$('#pel_desde').val()) $('#pel_desde').val(ymd(ini));
            if (!$('#pel_hasta').val()) $('#pel_hasta').val(ymd(hoy));
            var r = leerRango();
            rango = typeof r === 'string' ? null : r;
        }
        iniciar();
    });
    $('#pel_desde, #pel_hasta').datepicker({ dateFormat: 'yy-mm-dd', maxDate: 0 });
    $('#pel_consultar').on('click', function () {
        var r = leerRango();
        if (typeof r === 'string') { badge('error', 'RANGO', r); return; }
        rango = r;
        iniciar();
    });
    $('#pel_desde, #pel_hasta').on('keydown', function (e) { if (e.which === 13) $('#pel_consultar').click(); });

    $('#pel_cooperativa').on('change', function () {
        localStorage.setItem('pel_cooperativa', this.value);
        $('#pel_grupo').val('');
        iniciar();
    });
    $('#pel_grupo').on('change', render);
    $('#pel_buscar').on('input', render);
    $('#pel_actualizar').on('click', function () { if (!cargando) cargar(true); });
    $('#pel_exportar').on('click', exportar);
    $('#pel_wrap').on('click', '#pel_reintentar', function () { cargar(false); });
    $('#pel_wrap').on('click', 'th.ord', function () {
        var campo = String($(this).attr('data-campo'));
        if (orden.campo === campo) orden.dir = -orden.dir;
        else { orden.campo = campo; orden.dir = campo === 'unidad' ? 1 : -1; }   // números: de mayor a menor
        render();
    });

    // Pestaña oculta: sin conexión abierta; al volver se recarga (pudieron perderse lecturas).
    document.addEventListener('visibilitychange', function () {
        if (periodo !== 'hoy' || !datos) return;
        if (document.hidden) { desconectarSSE(); estadoVivo(); }
        else cargar(true);
    });
    window.addEventListener('beforeunload', desconectarSSE);

    $(function () {
        var sel = $('#pel_cooperativa'), guardada = localStorage.getItem('pel_cooperativa');
        if (!sel.val() && guardada && sel.find('option[value="' + guardada + '"]').length) sel.val(guardada);
        iniciar();
    });
})();
</script>
@endsection
