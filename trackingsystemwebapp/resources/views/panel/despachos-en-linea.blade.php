@extends('layouts.app')
@section('title')
    Despachos en línea
@endsection
@section('styles')
<style>
    /* Ocultar el reloj del encabezado (layout) en esta pantalla */
    #reloj { display: none !important; }
    .del-filtros .form-group { margin-right: 12px; }
    /* Calendario del filtro de fechas por encima de los encabezados fijos de la tabla */
    #ui-datepicker-div { z-index: 1050 !important; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,.25); }
    .del-estado { margin-left: 10px; color: #666; font-size: 12px; font-weight: normal; }
    .del-estado .punto-vivo { display: inline-block; width: 9px; height: 9px; border-radius: 50%; background: #4caf50; margin-right: 4px; }
    .del-estado.pausado .punto-vivo { background: #bbb; }
    .del-estado.error .punto-vivo { background: #e53935; }
    .del-leyenda span { display: inline-block; padding: 1px 8px; margin-right: 6px; font-size: 11px; font-weight: bold; }

    .del-wrap { max-height: calc(100vh - 230px); overflow: auto; border: 1px solid #ccc; background: #fff; }
    .del-tabla { border-collapse: separate; border-spacing: 0; font-size: 11px; }
    .del-tabla th, .del-tabla td { padding: 2px 4px; white-space: nowrap; vertical-align: middle;
        border-right: 1px solid #d6d6d6; border-bottom: 1px solid #d6d6d6; background: #fff; line-height: 1.25; }
    .del-tabla thead th { position: sticky; top: 0; z-index: 2; background: #f0f0f0; text-align: center; font-weight: bold; }
    .del-tabla thead tr.sub th { font-weight: normal; font-size: 10px; }
    .del-tabla .fija { position: sticky; left: 0; z-index: 1; background: #fafafa; border-right: 2px solid #999; text-align: left; }
    .del-tabla thead th.fija { z-index: 3; background: #e6e6e6; }
    .del-tabla .unidad { font-weight: bold; font-size: 12px; }
    .del-tabla td.ver-recorrido .unidad { cursor: pointer !important; }
    .del-tabla td.ver-recorrido .unidad:hover { text-decoration: underline; }
    .del-tooltip { position: fixed; z-index: 1060; display: none; pointer-events: none; padding: 5px 9px; border-radius: 4px;
        background: #333; color: #fff; font-size: 12px; white-space: nowrap; box-shadow: 0 2px 8px rgba(0,0,0,.3); }
    .del-tabla .fecha-fila { color: #777; font-size: 10px; margin-left: 4px; }
    .del-tabla .estado { display: inline-block; width: 8px; height: 8px; border-radius: 50%; margin-right: 4px; }
    .del-tabla .estado.P { background: #4caf50; }
    .del-tabla .estado.C { background: #9e9e9e; }
    .del-tabla .estado.P.R { background: #0022AB; }
    .del-tabla td.hora { text-align: left; border-left: 2px solid #999; }
    .del-tabla td.hora .marca { color: #555; }
    .del-tabla td.min { text-align: center; font-weight: bold; min-width: 26px; }
    .del-tabla td.atraso, .del-leyenda .atraso { background: #f28b82; }
    .del-tabla td.adelanto, .del-leyenda .adelanto { background: #8bc34a; }
    .del-tabla td.atiempo, .del-leyenda .atiempo { background: #4fc3f7; }
    .del-tabla td.sinmarca, .del-leyenda .sinmarca { background: #eee; color: #999; font-weight: normal; }
    .del-tabla td.total { text-align: center; border-left: 2px solid #999; }
    .del-tabla tbody tr:hover td.hora, .del-tabla tbody tr:hover td.fija, .del-tabla tbody tr:hover td.total { background: #fffbe0; }
    .del-tabla tr.culminado td.fija .unidad { color: #777; }
    @keyframes del-cambio { from { box-shadow: inset 0 0 0 2px #ff9800; } to { box-shadow: inset 0 0 0 2px transparent; } }
    .del-tabla td.cambio { animation: del-cambio 3s ease-out; }
</style>
@endsection
@section('content')
    <div class="page-title">
        <div class="title_left">
            <h3>Despachos en línea <button type="button" class="btn btn-default btn-sm" id="del_actualizar" title="Actualizar ahora" style="margin: 0 0 0 8px; vertical-align: middle;"><i class="fa fa-refresh"></i></button><span class="del-estado pausado" id="del_estado" style="vertical-align: middle;"><span class="punto-vivo"></span><span id="del_estado_txt">Seleccione una ruta</span></span></h3>
        </div>
    </div>
    <div class="clearfix"></div>
    <div class="row">
        <div class="col-sm-12">
            <div class="x_panel">
                <div class="x_content">
                    <div class="form-inline del-filtros">
                        <div class="form-group" {!! ($cooperativas->count() === 1) ? 'style="display:none;"' : '' !!}>
                            <label for="del_cooperativa">Cooperativa</label>
                            <select class="form-control input-sm" id="del_cooperativa">
                                <option value="" disabled {{ ($cooperativas->count() > 1) ? 'selected' : '' }}>Seleccione una cooperativa...</option>
                                @foreach($cooperativas as $cooperativa)
                                    <option value="{{ $cooperativa->_id }}" {{ ($cooperativas->count() === 1) ? 'selected' : '' }}>{{ $cooperativa->descripcion }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Fecha</label>
                            <div class="btn-group" id="del_modo_fecha" style="margin: 0 0 0 4px;">
                                <button type="button" class="btn btn-primary btn-sm" data-modo="hoy" style="margin: 0;">Hoy</button>
                                <button type="button" class="btn btn-default btn-sm" data-modo="ayer" style="margin: 0;">Ayer</button>
                                <button type="button" class="btn btn-default btn-sm" data-modo="rango" style="margin: 0;"><i class="fa fa-calendar"></i> Personalizado</button>
                            </div>
                            <span id="del_rango_div" style="display: none; margin-left: 6px;">
                                <input type="text" class="form-control input-sm" id="del_desde" placeholder="Desde (aaaa-mm-dd)" autocomplete="off" style="width: 110px;" />
                                <input type="text" class="form-control input-sm" id="del_hasta" placeholder="Hasta (aaaa-mm-dd)" autocomplete="off" style="width: 110px;" />
                                <button type="button" class="btn btn-primary btn-sm" id="del_buscar" style="margin: 0;"><i class="fa fa-search"></i> Buscar</button>
                            </span>
                        </div>
                        <div class="form-group">
                            <label>Rutas</label>
                            <label style="font-weight: normal; margin-left: 4px;"><input type="checkbox" id="del_todas_rutas" checked /> Todas</label>
                            <span id="del_rutas_div" style="display: none;">
                                <select multiple class="form-control input-sm" id="del_rutas" style="min-width: 220px;"></select>
                            </span>
                        </div>
                        <div class="form-group">
                            <label>Unidades</label>
                            <label style="font-weight: normal; margin-left: 4px;"><input type="checkbox" id="del_todas_unidades" checked /> Todas</label>
                            <span id="del_unidades_div" style="display: none;">
                                <select multiple class="form-control input-sm" id="del_unidades" style="min-width: 220px;"></select>
                            </span>
                        </div>
                        <div class="form-group">
                            <label>Orden</label>
                            <button type="button" class="btn btn-default btn-sm" id="del_orden" data-orden="asc" title="Orden por hora de salida" style="margin: 0 0 0 4px;"><i class="fa fa-sort-amount-asc"></i> <span>Ascendente</span></button>
                        </div>
                        <div class="form-group">
                            <label><input type="checkbox" id="del_culminados" checked /> Mostrar culminados</label>
                        </div>                    </div>
                    <div class="del-leyenda" style="margin: 8px 0;">
                        <span class="atraso">+ Atraso</span><span class="adelanto">- Adelanto</span><span class="atiempo">0 A tiempo</span><span class="sinmarca">-- Sin marca</span>
                    </div>
                    <div class="del-wrap" id="del_wrap">
                        <div style="padding: 15px; color: #777;">Seleccione una ruta para ver los despachos del día.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
<script>
(function () {
    var INTERVALO_MS = 15000;          // frecuencia de actualización
    var URL_RUTAS = '{{ url('rutas') }}';
    var URL_DATOS = '{{ url('despachos-en-linea') }}';

    var temporizador = null;
    var cargando = false;
    var ultimoDato = null;             // para resaltar celdas que cambian
    var peticion = 0;
    var modoFecha = 'hoy';             // 'hoy' (en vivo) | 'ayer' | 'rango' (sin actualización automática)
    var rangoAplicado = null;          // rango confirmado con "Buscar" en modo 'rango'

    function ymd(d) {
        var m = d.getMonth() + 1, dia = d.getDate();
        return d.getFullYear() + '-' + (m < 10 ? '0' : '') + m + '-' + (dia < 10 ? '0' : '') + dia;
    }

    function fechaValida(t) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(t || '')) return false;
        var p = t.split('-'), d = new Date(+p[0], +p[1] - 1, +p[2]);
        return ymd(d) === t;
    }

    // Fechas a consultar según el modo; null = rango incompleto o inválido
    function fechas() {
        var d = new Date();
        if (modoFecha === 'hoy') return { desde: ymd(d), hasta: ymd(d) };
        if (modoFecha === 'ayer') { d.setDate(d.getDate() - 1); return { desde: ymd(d), hasta: ymd(d) }; }
        return rangoAplicado;
    }

    // Valida el rango escrito en los campos; devuelve {desde, hasta} o null (mostrando el error)
    function leerRango() {
        var desde = $('#del_desde').val(), hasta = $('#del_hasta').val();
        if (!fechaValida(desde) || !fechaValida(hasta)) { estado('Fechas inválidas (formato aaaa-mm-dd)', 'error'); return null; }
        if (desde > hasta) { estado('La fecha desde no puede ser mayor que la fecha hasta', 'error'); return null; }
        return { desde: desde, hasta: hasta };
    }

    function enVivo() { return modoFecha === 'hoy'; }

    function textoPeriodo() {
        if (modoFecha === 'hoy') return 'hoy';
        if (modoFecha === 'ayer') return 'ayer';
        var f = fechas();
        return f ? (f.desde === f.hasta ? 'el ' + f.desde : 'el rango ' + f.desde + ' a ' + f.hasta) : 'el rango';
    }

    // Parámetros completos de la consulta (rutas + fechas); null = falta algún filtro
    function parametros() {
        var p = filtroRutas(), f = fechas();
        if (!p || !f) return null;
        p.desde = f.desde;
        p.hasta = f.hasta;
        return p;
    }

    function esc(t) {
        return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
            return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
        });
    }

    function estado(texto, clase) {
        $('#del_estado').removeClass('pausado error').addClass(clase || '');
        $('#del_estado_txt').text(texto);
    }

    // Filtro de rutas (igual que el de unidades): "Todas" por defecto; al desmarcar se eligen las rutas
    function cargarRutas(coop) {
        $.get(URL_RUTAS + '/' + coop + '/listar', function (data) {
            data.sort(function (a, b) {
                return String(a.descripcion).localeCompare(String(b.descripcion), undefined, { numeric: true, sensitivity: 'base' });
            });
            var select = $('#del_rutas').empty();
            for (var i = 0; i < data.length; i++)
                select.append($('<option>', { value: data[i]._id, text: data[i].descripcion }));
            select.trigger('change.select2');
            iniciar();
        }, 'json');
    }

    // Parámetros de la consulta según el filtro de rutas; null = no hay rutas elegidas
    function filtroRutas() {
        var coop = $('#del_cooperativa').val();
        if (!coop) return null;
        if ($('#del_todas_rutas').is(':checked')) return { cooperativa: coop };
        var rutas = $('#del_rutas').val() || [];
        return rutas.length ? { cooperativa: coop, rutas: rutas } : null;
    }

    function claseMinutos(min) {
        if (min === null || min === undefined) return ['sinmarca', '--'];
        if (min > 0) return ['atraso', '+' + min];
        if (min < 0) return ['adelanto', String(min)];
        return ['atiempo', '0'];
    }

    // Una ruta = un bloque; con "Todas las rutas" llegan varios bloques
    function bloquesDe(data) {
        return data ? (data.rutas || [data]) : [];
    }

    // Orden por hora de salida (H:i); a igual hora, por unidad (numérico: 2 antes que 10).
    // El botón "Orden" alterna ascendente / descendente.
    function compararFilas(a, b) {
        var signo = $('#del_orden').attr('data-orden') === 'desc' ? -1 : 1;
        var c = String(a.fecha || '').localeCompare(String(b.fecha || ''));
        if (c === 0) c = String(a.salida || '').localeCompare(String(b.salida || ''));
        if (c === 0) c = String(a.unidad).localeCompare(String(b.unidad), undefined, { numeric: true, sensitivity: 'base' });
        return c * signo;
    }

    // Filtro de unidades: null = todas
    function unidadesFiltro() {
        if ($('#del_todas_unidades').is(':checked')) return null;
        var sel = {};
        ($('#del_unidades').val() || []).forEach(function (id) { sel[id] = true; });
        return sel;
    }

    // Opciones del filtro de unidades: las unidades con despachos hoy (orden ascendente), conservando la selección
    function actualizarOpcionesUnidades(data) {
        var mapa = {};
        bloquesDe(data).forEach(function (b) { b.filas.forEach(function (f) { mapa[f.unidad_id] = f.unidad; }); });
        var select = $('#del_unidades');
        var seleccion = select.val() || [];
        seleccion.forEach(function (id) {
            if (!mapa[id]) mapa[id] = select.find('option[value="' + id + '"]').text() || id;
        });
        var ids = Object.keys(mapa).sort(function (a, b) {
            return String(mapa[a]).localeCompare(String(mapa[b]), undefined, { numeric: true, sensitivity: 'base' });
        });
        var actuales = select.find('option').map(function () { return this.value + '|' + this.text; }).get().join(',');
        var nuevas = ids.map(function (id) { return id + '|' + mapa[id]; }).join(',');
        if (actuales === nuevas) return;
        select.empty();
        ids.forEach(function (id) { select.append($('<option>', { value: id, text: mapa[id] })); });
        select.val(seleccion).trigger('change.select2');
    }

    function render(data) {
        var anterior = {};
        bloquesDe(ultimoDato).forEach(function (b) { b.filas.forEach(function (f) { anterior[f.id] = f; }); });

        var verCulminados = $('#del_culminados').is(':checked');
        var filtro = unidadesFiltro();
        var varias = !!data.rutas;
        var h = [];
        var tablas = 0;

        bloquesDe(data).forEach(function (bloque) {
            var filas = bloque.filas.filter(function (f) {
                if (!verCulminados && f.estado === 'C') return false;
                return !filtro || filtro[f.unidad_id];
            }).sort(compararFilas);
            if (varias && !filas.length) return;   // con "Todas las rutas" se omiten las rutas sin despachos
            tablas++;
            if (varias)
                h.push('<div style="padding: 6px 4px 3px; font-weight: bold; font-size: 13px;">' + esc(bloque.ruta) + '</div>');
            h.push(tablaRuta(bloque, filas, anterior));
        });
        if (!tablas)
            h.push('<div style="padding: 15px; color: #777;">No hay despachos para ' + esc(textoPeriodo()) + (filtro ? ' con las unidades seleccionadas' : '') + '.</div>');

        var wrap = $('#del_wrap');
        var scrollTop = wrap.scrollTop(), scrollLeft = wrap.scrollLeft();
        tooltip.hide();   // la fila bajo el cursor se vuelve a crear
        wrap.html(h.join(''));
        // La segunda fila del encabezado queda fija justo debajo de la primera
        // (se mide una celda de una sola fila: "Unidad" ocupa las dos filas y daría un alto mayor)
        wrap.find('table.del-tabla').each(function () {
            var alto = $(this).find('thead tr:first-child th:not([rowspan])').first().outerHeight();
            $(this).find('thead tr.sub th').css('top', (alto - 1) + 'px');
        });
        wrap.scrollTop(scrollTop).scrollLeft(scrollLeft);
    }

    function tablaRuta(data, filas, anterior) {
        var h = [];
        h.push('<table class="del-tabla"><thead><tr>');
        h.push('<th class="fija" rowspan="2">Unidad</th>');
        data.puntos.forEach(function (p) { h.push('<th colspan="2" style="border-left:2px solid #999;">' + esc(p) + '</th>'); });
        h.push('<th colspan="2" style="border-left:2px solid #999;">Total min.</th></tr><tr class="sub">');
        data.puntos.forEach(function () { h.push('<th style="border-left:2px solid #999;">Reloj / Marca</th><th>AT/AD</th>'); });
        h.push('<th style="border-left:2px solid #999;">AT</th><th>AD</th></tr></thead><tbody>');

        var visibles = 0;
        var f0 = fechas();
        var varios = f0 && f0.desde !== f0.hasta;   // con varios días se muestra la fecha de cada despacho
        filas.forEach(function (f) {
            visibles++;
            var prev = anterior[f.id];
            var at = 0, ad = 0;
            h.push('<tr class="' + (f.estado === 'C' ? 'culminado' : '') + '">');
            // Verde = ida, azul = retorno (sentido de la unidad, igual que homev2), gris = culminado
            var retorno = f.estado !== 'C' && f.sentido === 'r';
            var tituloEstado = f.estado === 'C' ? 'Culminado' : (retorno ? 'En curso · Retorno' : 'En curso · Ida');
            h.push('<td class="fija ver-recorrido" data-despacho="' + esc(f.id) + '"><span class="estado ' + esc(f.estado) + (retorno ? ' R' : '') + '" title="' + tituloEstado + '"></span>' +
                '<span class="unidad" data-conductor="' + esc(f.conductor || 'Sin conductor') + '">' + esc(f.unidad) + '</span>' +
                (varios ? '<span class="fecha-fila">' + esc(f.fecha) + '</span>' : '') + '</td>');
            f.puntos.forEach(function (p, i) {
                var cm = claseMinutos(p.min);
                if (p.min > 0) at += p.min; else if (p.min < 0) ad += -p.min;
                var cambio = prev && prev.puntos[i] && (prev.puntos[i].marca !== p.marca || prev.puntos[i].min !== p.min) ? ' cambio' : '';
                h.push('<td class="hora' + cambio + '">' + esc(p.reloj || '--') + '<br/><span class="marca">' + esc(p.marca || '--') + '</span></td>');
                h.push('<td class="min ' + cm[0] + cambio + '">' + cm[1] + '</td>');
            });
            h.push('<td class="total">' + at + '</td><td class="total" style="border-left:0;">' + ad + '</td></tr>');
        });
        if (!visibles)
            h.push('<tr><td class="fija" colspan="' + (data.puntos.length * 2 + 3) + '">No hay despachos para ' + esc(textoPeriodo()) + ' en esta ruta.</td></tr>');
        h.push('</tbody></table>');
        return h.join('');
    }

    // Tooltip con el conductor del despacho al pasar el cursor por la celda de la unidad. Va en el body:
    // dentro de la tabla lo cortaría el scroll.
    var tooltip = $('<div class="del-tooltip"></div>').appendTo('body');
    $('#del_wrap').on('mouseenter', 'td.ver-recorrido', function () {
        var r = this.getBoundingClientRect();
        tooltip.empty().append('<i class="fa fa-user"></i> ').append(document.createTextNode($(this).find('.unidad').attr('data-conductor')))
            .css({ left: r.right + 8, top: r.top - 5 }).show();
    }).on('mouseleave', 'td.ver-recorrido', function () {
        tooltip.hide();
    }).on('scroll', function () {
        tooltip.hide();
    });

    // Clic en la unidad: reproduce el recorrido del despacho (igual que "Ver recorrido" de Reportes)
    $('#del_wrap').on('click', 'td.ver-recorrido', function () {
        window.open('{{ url('reproductor') }}/' + $(this).attr('data-despacho'), '_blank');
    });

    function rerender() {
        if (ultimoDato) { var d = ultimoDato; ultimoDato = null; render(d); ultimoDato = d; }
    }

    function actualizar() {
        var params = parametros();
        if (!params || cargando) return;
        var vivo = enVivo();
        if (vivo && document.hidden) { estado('En pausa (pestaña oculta)', 'pausado'); return; }
        cargando = true;
        var id = ++peticion;
        var clave = JSON.stringify(params);
        estado(vivo ? 'Actualizando...' : 'Consultando...');
        $.get(URL_DATOS + '/T/datos', params, function (data) {
            if (id !== peticion || clave !== JSON.stringify(parametros())) return;
            actualizarOpcionesUnidades(data);
            render(data);
            ultimoDato = data;
            if (vivo)
                estado('En línea · actualizado ' + data.actualizado + ' · cada ' + (INTERVALO_MS / 1000) + ' s');
            else
                estado('Consulta de ' + textoPeriodo() + ' · ' + data.actualizado + ' · sin actualización automática', 'pausado');
        }, 'json').fail(function (xhr) {
            if (id !== peticion) return;
            var msg = xhr.responseJSON && xhr.responseJSON.message;
            estado((msg || 'Error al consultar') + (vivo ? ', se reintentará' : ''), 'error');
        }).always(function () {
            cargando = false;
        });
    }

    function iniciar() {
        if (temporizador) clearInterval(temporizador);
        temporizador = null;
        ultimoDato = null;
        peticion++;            // descarta respuestas de un filtro anterior
        cargando = false;
        if (!filtroRutas()) {
            $('#del_wrap').html('<div style="padding: 15px; color: #777;">Seleccione una o más rutas para ver los despachos.</div>');
            estado('Seleccione una ruta', 'pausado');
            return;
        }
        if (!fechas()) {
            $('#del_wrap').html('<div style="padding: 15px; color: #777;">Seleccione un rango de fechas válido (desde ≤ hasta) y presione Buscar.</div>');
            if (!$('#del_estado').hasClass('error')) estado('Seleccione el rango de fechas', 'pausado');
            return;
        }
        $('#del_wrap').html('<div style="padding: 15px; color: #777;">Cargando...</div>');
        actualizar();
        // Solo "Hoy" se actualiza en tiempo real; Ayer / Rango son consultas puntuales
        if (enVivo())
            temporizador = setInterval(actualizar, INTERVALO_MS);
    }

    // Filtro de fecha: Hoy (en vivo, por defecto) / Ayer / Rango
    $('#del_modo_fecha').on('click', 'button', function () {
        var modo = $(this).attr('data-modo');
        $('#del_modo_fecha button').removeClass('btn-primary').addClass('btn-default');
        $(this).removeClass('btn-default').addClass('btn-primary');
        modoFecha = modo;
        $('#del_rango_div').toggle(modo === 'rango');
        if (modo === 'rango') {
            // Valores iniciales: hoy
            if (!$('#del_desde').val()) $('#del_desde').val(ymd(new Date()));
            if (!$('#del_hasta').val()) $('#del_hasta').val(ymd(new Date()));
            rangoAplicado = leerRango();
        }
        iniciar();
    });
    $('#del_desde, #del_hasta').datepicker({ dateFormat: 'yy-mm-dd', maxDate: 0 });
    $('#del_buscar').on('click', function () {
        var r = leerRango();
        if (!r) return;
        rangoAplicado = r;
        iniciar();
    });
    $('#del_desde, #del_hasta').on('keydown', function (e) { if (e.which === 13) $('#del_buscar').click(); });

    $('#del_cooperativa').on('change', function () {
        localStorage.setItem('del_cooperativa', this.value);
        $('#del_unidades').empty().trigger('change.select2');
        cargarRutas(this.value);
    });
    $('#del_rutas').select2({ width: '260px', placeholder: 'Seleccione rutas...' });
    $('#del_todas_rutas').on('change', function () {
        $('#del_rutas_div').toggle(!this.checked);
        iniciar();
    });
    $('#del_rutas').on('change', iniciar);
    $('#del_culminados').on('change', rerender);
    $('#del_orden').on('click', function () {
        var desc = $(this).attr('data-orden') !== 'desc';
        $(this).attr('data-orden', desc ? 'desc' : 'asc');
        $(this).find('i').attr('class', desc ? 'fa fa-sort-amount-desc' : 'fa fa-sort-amount-asc');
        $(this).find('span').text(desc ? 'Descendente' : 'Ascendente');
        rerender();
    });
    // Filtro de unidades: por defecto "Todas"; al desmarcar se eligen las unidades a mostrar
    $('#del_unidades').select2({ width: '260px', placeholder: 'Seleccione unidades...' });
    $('#del_todas_unidades').on('change', function () {
        $('#del_unidades_div').toggle(!this.checked);
        rerender();
    });
    $('#del_unidades').on('change', rerender);
    $('#del_actualizar').on('click', actualizar);
    document.addEventListener('visibilitychange', function () { if (!document.hidden && enVivo()) actualizar(); });

    $(function () {
        $('#menu_toggle').trigger('click');   // más espacio para la tabla
        var sel = $('#del_cooperativa');
        var guardada = localStorage.getItem('del_cooperativa');
        if (!sel.val() && guardada && sel.find('option[value="' + guardada + '"]').length) sel.val(guardada);
        if (sel.val()) sel.trigger('change');
    });
})();
</script>
@endsection
