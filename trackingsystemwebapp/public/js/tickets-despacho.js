/*
 * Formatos de ticket de despacho (botón "Imprimir").
 *
 *   Formato 1: ticket genérico (con variantes internas de Nuevo Ecuador y Perla Pacífico).
 *   Formato 2: ticket comparativo bus anterior / unidad / bus siguiente (antes "Albosau").
 *   Formato 3: ticket simple con nombres de puntos de control (antes "Orquídeas").
 *
 * Cada cooperativa define en su configuración (campo formatos_ticket) qué formatos usa.
 * Requiere que la vista defina antes de incluir este archivo:
 *   window.TICKETS_CONFIG = {
 *       urlDespachos: '{{ url('/despachos') }}',
 *       formatos: { "<cooperativa_id>": [1, 2], ... }
 *   };
 */

var TICKET_FORMATOS = {
    1: { nombre: 'Formato 1', imprimir: function (id, destino) { imprimirFormato1(id, destino); } },
    2: { nombre: 'Formato 2', imprimir: function (id, destino) { imprimirFormato2(id, destino); } },
    3: { nombre: 'Formato 3', imprimir: function (id, destino) { imprimirFormato3(id, destino); } }
};

function ticketToFloat(value) {
    return (value == '' || isNaN(value)) ? 0 : parseFloat(value);
}

// Fila "C. Manual" del ticket: solo si en el despacho se ingresó el contador manual
// (cooperativas con "Registrar contador manual al crear despachos").
function ticketFilaContadorManual(data, colspan) {
    if (data == null || data.contador_manual === undefined || data.contador_manual === null || data.contador_manual === '')
        return '';
    return '<tr><td' + (colspan ? ' colspan="' + colspan + '"' : '') + '><strong>C. Manual: ' +
        $('<div>').text(String(data.contador_manual)).html() + '</strong></td></tr>';
}

// Formatos habilitados para la cooperativa (por defecto Formato 1).
function formatosTicketCooperativa(coopId) {
    var mapa = (window.TICKETS_CONFIG && window.TICKETS_CONFIG.formatos) || {};
    var lista = (mapa[coopId] || []).map(function (f) { return parseInt(f, 10); })
        .filter(function (f) { return TICKET_FORMATOS.hasOwnProperty(f); });
    return lista.length ? lista : [1];
}

// Punto de entrada del botón "Imprimir".
// coopId: cooperativa del despacho (si no se envía, se toma la del filtro de búsqueda).
// destino (opcional): ventana de captura (envío por WhatsApp); en ese caso se usa el primer formato sin preguntar.
function construirImpresion(id, destino, coopId) {
    var coop = coopId || $('#cooperativa_search').val() || $('#cooperativa_id').val();
    if (!coop) {
        alert('Seleccione una cooperativa a buscar');
        return;
    }
    var formatos = formatosTicketCooperativa(coop);
    if (destino || formatos.length === 1) {
        TICKET_FORMATOS[formatos[0]].imprimir(id, destino);
        return;
    }
    mostrarSelectorFormatoTicket(id, formatos);
}

// Imprime directamente un formato concreto (botones por formato en la tabla de despachos).
function imprimirFormatoTicket(id, formato) {
    var f = TICKET_FORMATOS[parseInt(formato, 10)] || TICKET_FORMATOS[1];
    f.imprimir(id);
}

// Modal para elegir el formato cuando la cooperativa tiene más de uno.
function mostrarSelectorFormatoTicket(id, formatos) {
    var modal = $('#modal_formato_ticket');
    if (!modal.length) {
        modal = $(
            '<div class="modal fade" id="modal_formato_ticket" tabindex="-1" role="dialog">' +
            '<div class="modal-dialog modal-sm" role="document"><div class="modal-content">' +
            '<div class="modal-header"><button type="button" class="close" data-dismiss="modal">&times;</button>' +
            '<h4 class="modal-title">Elegir formato de impresión</h4></div>' +
            '<div class="modal-body text-center"></div>' +
            '</div></div></div>'
        ).appendTo('body');
    }
    var cuerpo = modal.find('.modal-body').empty();
    formatos.forEach(function (f) {
        $('<button type="button" class="btn btn-default btn-block"><i class="fa fa-print"></i> ' +
            TICKET_FORMATOS[f].nombre + '</button>')
            .on('click', function () {
                modal.modal('hide');
                TICKET_FORMATOS[f].imprimir(id);
            })
            .appendTo(cuerpo);
    });
    modal.modal('show');
}

// ---------------------------------------------------------------------
// Formato 1
// ---------------------------------------------------------------------
function imprimirFormato1(id, destino) {
    var desc1 = 0;
    var desc2 = 0;
    var url = TICKETS_CONFIG.urlDespachos + '/' + id;
    var w = destino || window.open("", "Imprimir", "width=250,height=400");
    $.get(url, function(data) {
        var tabla = [];
        tabla.push('<!DOCTYPE html>');
        tabla.push('<html>');
        tabla.push('<head>');
        tabla.push('<style>');
        tabla.push('@media print {input : { visibility:hidden !important; }}');
        tabla.push('@page {size: auto;margin: 1;padding:1;}');
        if (data.unidad.cooperativa_id == '63e58b552243df4233755082') {
            tabla.push('td {font-size: 25px;}');
            tabla.push('.leftborder {border-left: 1px solid; border-width: 0 0 1px 1px;}');
            tabla.push('.topbottom {border-bottom: 1px solid; border-width: 0 0 1px 1px;}');
        }
        tabla.push('</style>')
        tabla.push('</head>');
        tabla.push('<body style="display:block;overflow:auto;">');
        tabla.push('<div>');
        tabla.push('<input type="button" value="Imprimir" onclick="window.print();" />');
        tabla.push('<table style="width:100%;">');
        if (data.unidad.cooperativa_id != '63e58b552243df4233755082') { //perla pacifico
            tabla.push('<tr>');
            tabla.push('<td>' + (data.conductor.nombre_mostrar || data.conductor.nombre) + '</td>');
            tabla.push('<td>' + new Date(data.fecha).format('d/m/Y') + '</td>');
            tabla.push('</tr>');
        } else {
            tabla.push('<tr>');
            tabla.push('<td>' + new Date(data.fecha).format('d/m/Y') + '</td>');
            tabla.push('</tr>');
        }
        tabla.push('<tr>');
        // tabla.push('<td>' + ((data.ruta.tipo_ruta==='H')?data.ruta.rutapadre.descripcion:data.ruta.descripcion) + '</td>');
        tabla.push('<td>' + data.ruta.descripcion + '</td>');
        tabla.push('<td>' + data.unidad.descripcion + '</td>');
        tabla.push('</tr>');
        if (data.unidad.cooperativa_id != '63e58b552243df4233755082') { //perla pacifico
            tabla.push('<tr>');
            var fechaImpresion = new Date(data.created_at);
            tabla.push('<td>' + fechaImpresion.format('H:i') + '</td>');
            tabla.push('<td>' + ((data.finalayer != null) ? data.finalayer.contador_final : '-') +
                '/' + ((data.unidad.contador_inicial != null) ? data.unidad
                    .contador_inicial : '-') + '</td>');
            // tabla.push('<td>' + ((data.unidad.contador_inicial != null) ? data.unidad
            // .contador_inicial : '-') + '/' + ((data.primero != null) ? data.primero
            // .contador_inicial : '-') + '</td>');
            tabla.push('</tr>');
        }
        tabla.push(ticketFilaContadorManual(data, 2));
        tabla.push('</table>');
        tabla.push('<table style="width:100%; text-align:center;">');
        if (data.unidad.cooperativa_id == '5829c7407aea9111257dd831') //NUEVO ECUADOR
            tabla.push('<th>M</th><th>A-|A+</th><th>Desc</th><th>H</th><th>Pt.</th>');
        else
        if (data.unidad.cooperativa_id == '63e58b552243df4233755082') //perla pacifico
            tabla.push(
                '<th class="topbottom"></th><th class="topbottom"></th><th class="topbottom"></th>'
            );
        else
            tabla.push('<th>M</th><th>A-|A+</th><th>H</th><th>Pt.</th>');
        let rutaId = (data.ruta.rutapadre == null) ? data.ruta._id : data.ruta.rutapadre._id;
        const ruta44 = '5edb924c2243df11d23c9e62';
        const ruta46 = '5ec4619c2243df3c3074fd32'; 
        for (var i = 0; i < data.puntos_control.length; i++) {
            tabla.push('<tr style="line-height : 0.7;">');
            if (data.anterior != null) {
                if (data.anterior.puntos_control[i] != null && data.anterior.puntos_control[i]
                    .marca != null) {
                    var horaAnterior = new Date(data.anterior.puntos_control[i].marca);
                    tabla.push('<td> ' + horaAnterior.format('H:i') + '</td>');
                    var tt=(data.anterior.puntos_control[i].intervalo>0)?"+"+data.anterior.puntos_control[i].intervalo:data.anterior.puntos_control[i].intervalo;

                    tabla.push('<td>' + tt + '</td>');
                    if (data.unidad.cooperativa_id == '5829c7407aea9111257dd831') { //NUEVO ECUADOR
                        var intervalo = (data.anterior.puntos_control[i].intervalo != null && data
                                .anterior.puntos_control[i].intervalo != undefined) ? data.anterior
                            .puntos_control[i].intervalo : 0;
                        var atraso = (data.anterior.puntos_control[i].atraso != null && data
                                .anterior.puntos_control[i].atraso != undefined) ? data.anterior
                            .puntos_control[i].atraso : 0;
                        var adelanto = (data.anterior.puntos_control[i].adelanto != null && data
                                .anterior.puntos_control[i].adelanto != undefined) ? data.anterior
                            .puntos_control[i].adelanto : 0;
                        var desc = 0;
                        if (data.anterior.puntos_control[i].tiempo_atraso != null && data.anterior
                            .puntos_control[i].tiempo_atraso != undefined) {
                            desc = intervalo * atraso;
                        } else {
                            desc = intervalo * adelanto;
                        }
                        tabla.push('<td>' + ticketToFloat(desc).toFixed(2) + '</td>');
                        if (rutaId == ruta44) {
                            if(i<4)
                                desc1+=ticketToFloat(desc);
                            else if (i >= 4 && i < 6)
                                desc2+=ticketToFloat(desc);
                        }
                        else if (rutaId == ruta46) {
                            if(i<4)
                                desc1+=ticketToFloat(desc);
                            else if (i >= 5 && i < 9)
                                desc2+=ticketToFloat(desc);
                        }
                    }
                } else {
                    tabla.push('<td>-</td>');
                    tabla.push('<td>-</td>');
                    if (data.unidad.cooperativa_id == '5829c7407aea9111257dd831') { //NUEVO ECUADOR
                        tabla.push('<td>-</td>');
                    }
                }
            } else {
                tabla.push('<td>-</td>');
                tabla.push('<td>-</td>');
                if (data.unidad.cooperativa_id != '63e58b552243df4233755082')
                    tabla.push('<td>-</td>');
            }
            var horaPeruano = new Date(data.puntos_control[i].tiempo_esperado.date);
            horaPeruano.setHours(horaPeruano.getHours() + 10);
            tabla.push('<td class="leftborder">' + new Date(horaPeruano).format('H:i') + '</td>');
            if (data.unidad.cooperativa_id != '63e58b552243df4233755082') { //perla pacifico
                tabla.push('<td>' + ((data.ruta.puntos_control[i] != null) ? data.ruta
                    .puntos_control[i].secuencia : '-') + '</td>');
            }
            tabla.push('</tr>');
        }
        tabla.push('</table><br/>');
        if (data.unidad.cooperativa_id != '63e58b552243df4233755082') {
            tabla.push('<table style="width:100%; text-align:center;">');
            tabla.push('<tr>');
            if (data.anterior != null) {
                tabla.push('<td>' + data.anterior.contador_inicial + '/' + data.anterior
                    .contador_final + '</td>');
            } else
                tabla.push('<td>-/-</td>');
            tabla.push('<td>' + data.contador_inicial + '</td>');
            tabla.push('</tr>');
            tabla.push('</table>');
        }
        if (data.unidad.cooperativa_id == '5829c7407aea9111257dd831') {
            tabla.push('<b>Descuento 1: $ ' + desc1.toFixed(2) + '</b><br/>');
            tabla.push('<b>Descuento 2: $ ' + desc2.toFixed(2) + '</b><br/>');
            let descuentoTotal = desc1 + desc2;
            tabla.push('<b>Total: $ ' + descuentoTotal.toFixed(2) + '</b><br/>');
        }
        else {
            tabla.push('<b>Descuento Total: $ ' + ((data.anterior == null) ? '-' : ticketToFloat(data.anterior
                .multa).toFixed(2)) + '</b><br/>');
            tabla.push('<b>Corte de tubo: ' + ((data.anterior == null) ? '-' : data.anterior
                .corte_tubo) + '</b><br/>');
        }
        tabla.push('</div>');
        tabla.push('</body>');
        tabla.push('</html>');
        var html = tabla.join('');
        w.document.body.innerHTML = html;
    }, 'json');
}

// ---------------------------------------------------------------------
// Formato 2
// ---------------------------------------------------------------------
function imprimirFormato2(id, destino) {
    var url = TICKETS_CONFIG.urlDespachos + '/ticketalbosao' + '/' + id;
    $('#progress').modal('show');
    var w = destino || window.open("", "Imprimir", "width=257,height=400");
    $.get(url, function(data) {
        // console.log(data);
        $('#progress').modal('hide');
        var tabla = [];
        tabla.push('<!DOCTYPE html>');
        tabla.push('<html>');
        tabla.push('<head>');
        tabla.push('<style>');
        tabla.push('@media print {input : { visibility:hidden !important; }}');
        tabla.push('@page {size: auto;margin: 0mm;padding:1;}');
        tabla.push('#info, #info tr, #info td, #info th { border: 1px solid black; }');
        tabla.push('#info, #info tr { border-left: 0px; border-right: 0px; }');
        tabla.push('#info .left { border-left: 0px; }');
        tabla.push('#info .right { border-right: 0px; }');
        tabla.push('#info { border-collapse: collapse; }');
        tabla.push('</style>')
        tabla.push('</head>');
        tabla.push('<body style="display:block;overflow:auto;">');
        tabla.push('<div>');
        tabla.push(
            '<input type="button" id="btImprimirTicket" value="Imprimir" onclick="imprimirTicket();" />'
        );
        tabla.push('<table style="width:100%;">');
        tabla.push('<tbody>');
        tabla.push('<tr>');
        tabla.push('<td  colspan="2">' + (data.conductor ? (data.conductor.nombre_mostrar || data.conductor.nombre) : '-') + '</td>');
        if (data.anterior != null) {
            tabla.push('<td>' + data.anterior.contador_inicial + '/' + data.anterior.contador_final +
                '</td>');
        }
        tabla.push('</tr>');
        tabla.push('<tr>');
        tabla.push('<td>' + ((data.ruta.rutapadre == null) ? data.ruta.descripcion : data.ruta.rutapadre
            .descripcion) + '</td>');
        tabla.push('<td>' + new Date(data.fecha).format('d/m/Y') + '</td>');
        tabla.push('<td><strong>' + data.unidad.descripcion + '</strong></td>');
        tabla.push('</tr>');
        tabla.push(ticketFilaContadorManual(data, 3));
        tabla.push('</tbody>');
        tabla.push('</table>');

        tabla.push('<table id="info" style="width:100%; text-align:center;">');
        if (data.hasOwnProperty('siguiente')) {
            tabla.push('<thead>');
            tabla.push('<tr>');
            if (data.unidad.cooperativa_id != '63e58b552243df4233755082') {
                tabla.push('<th class="left">P</th>');
            }
            tabla.push('<th colspan="2">');
            if (data.anterior != null) {
                tabla.push(data.anterior.unidad.descripcion + '<br/>');
                if (data.anterior.ruta != null)
                    tabla.push((data.anterior.ruta.rutapadre == null) ? data.anterior.ruta.descripcion :
                        data.anterior.ruta.rutapadre.descripcion);
            } else
                tabla.push('-');
            tabla.push('</th>');
            tabla.push('<th colspan="2">');
            tabla.push(data.unidad.descripcion);
            tabla.push('</th>');
            tabla.push('<th colspan="2">');
            if (data.siguiente_bus != null) {
                tabla.push(data.siguiente_bus.unidad.descripcion + '<br/>');
                if (data.siguiente_bus.ruta != null)
                    tabla.push((data.siguiente_bus.ruta.rutapadre == null) ? data.siguiente_bus.ruta
                        .descripcion : data.siguiente_bus.ruta.rutapadre.descripcion);
            } else
                tabla.push('-');
            tabla.push('</th>');
            tabla.push('<th class="right">');
            tabla.push('<strong>' + data.unidad.descripcion + '</strong>');
            tabla.push('</th>');
            tabla.push('</tr>');
            tabla.push('</thead>');
        }
        //CUANDO LA VUELTA ANTERIOR TIENE MAS PUNTOS QUE LA QUE SE VA A REALIZAR SE DEBE RECORRER APARTE EL DATA.ANTERIOR.PUNTOS_CONTROL PARA CON ESTO LUEGO HACER UN APPEND LA TABLA, 
        let recorrido_puntos = data.puntos_control.length;
        if (data.anterior)
            if (data.anterior.puntos_control != null && data.anterior.puntos_control != undefined) {
                if (recorrido_puntos < data.anterior.puntos_control.length)
                    recorrido_puntos = data.anterior.puntos_control.length;
            }

        var siguienteBusAT = 0;
        var siguienteBusAD = 0;
        var anteriorBusAT = 0;
        var anteriorBusAD = 0;
        var actualBusAD = 0;
        var actualBusAT = 0;

        for (var i = 0; i < recorrido_puntos; i++) {
            tabla.push('<tr style="line-height : 0.7;">');
            if (data.hasOwnProperty('siguiente'))
                if (data.unidad.cooperativa_id != '63e58b552243df4233755082') {
                    tabla.push('<td class="left">' + ((data.puntos_control[i] != null) ? data
                        .puntos_control[i]
                        .descripcion : '-') + '</td>');
                }
            if (data.anterior != null) {
                if (data.anterior.puntos_control[i] != null) {
                    if (data.anterior.puntos_control[i].tiempo_esperado != null && data.anterior
                        .puntos_control[i].tiempo_esperado != undefined) {
                        var horaAnterior = new Date(parseInt(data.anterior.puntos_control[i].tiempo_esperado
                            .$date.$numberLong));
                        horaAnterior.setHours(horaAnterior.getHours() + 5);
                        tabla.push('<td> ' + ((i === 0 && data.hasOwnProperty('siguiente')) ? horaAnterior
                            .format('H:i') : horaAnterior.format('i')) + '</td>');
                        if (data.anterior.puntos_control[i].marca != null) {
                            var tt=(data.anterior.puntos_control[i].intervalo>0)?"+"+data.anterior.puntos_control[i].intervalo:data.anterior.puntos_control[i].intervalo;

                            tabla.push('<td>' + tt + '</td>');
                            if (data.anterior.puntos_control[i].intervalo > 0)
                                anteriorBusAT += data.anterior.puntos_control[i].intervalo;
                            else
                                anteriorBusAD += data.anterior.puntos_control[i].intervalo * -1;
                        } else
                            tabla.push('<td>-</td>');
                    } else {
                        tabla.push('<td>-</td>');
                        tabla.push('<td>-</td>');
                    }
                } else {
                    tabla.push('<td>-</td>');
                    tabla.push('<td>-</td>');
                }
            } else {
                tabla.push('<td>-</td>');
                tabla.push('<td>-</td>');
            }

            if (data.siguiente != null) {
                if (data.siguiente.puntos_control[i] != null && data.siguiente.puntos_control[i] !=
                    undefined) {
                    let sig = new Date(parseInt(data.siguiente.puntos_control[i].tiempo_esperado.$date
                        .$numberLong));
                    sig.setHours(sig.getHours() + 5);
                    tabla.push('<td>' + ((i === 0) ? sig.format('H:i') : sig.format('i')) + '</td>');
                    tabla.push('<td>' + ((data.siguiente.puntos_control[i] != null && data.siguiente
                            .puntos_control[i].intervalo != null) ? data.siguiente.puntos_control[i]
                        .intervalo : '-') + '</td>');
                    if ((data.siguiente.puntos_control[i] != null && data.siguiente.puntos_control[i]
                            .intervalo != null)) {
                        if (data.siguiente.puntos_control[i].intervalo > 0)
                            actualBusAT += data.siguiente.puntos_control[i].intervalo;
                        else
                            actualBusAD += data.siguiente.puntos_control[i].intervalo * -1;
                    }
                } else {
                    tabla.push('<td>-</td>');
                    tabla.push('<td>-</td>');
                }
            } else {
                tabla.push('<td>-</td>');
                tabla.push('<td>-</td>');
            }
            if (data.siguiente_bus != null && data.siguiente_bus.puntos_control[i] != null) {
                if (data.siguiente_bus.puntos_control[i] != null && data.siguiente_bus.puntos_control[i] !=
                    undefined) {
                    var horaUltima = new Date(parseInt(data.siguiente_bus.puntos_control[i].tiempo_esperado
                        .$date.$numberLong));
                    horaUltima.setHours(horaUltima.getHours() + 5);
                    tabla.push('<td> ' + ((i === 0) ? horaUltima.format('H:i') : horaUltima.format('i')) +
                        '</td>');
                    if (data.siguiente_bus.puntos_control[i].marca != null) {
                        var tt=(data.siguiente_bus.puntos_control[i].intervalo>0)?"+"+data.siguiente_bus.puntos_control[i].intervalo:data.siguiente_bus.puntos_control[i].intervalo;

                        tabla.push('<td>' + tt + '</td>');
                        if (data.siguiente_bus.puntos_control[i].intervalo > 0)
                            siguienteBusAT += data.siguiente_bus.puntos_control[i].intervalo;
                        else
                            siguienteBusAD += data.siguiente_bus.puntos_control[i].intervalo * -1;
                    } else
                        tabla.push('<td>-</td>');
                } else {
                    tabla.push('<td>-</td>');
                    tabla.push('<td>-</td>');
                }
            } else if (data.hasOwnProperty('siguiente')) {
                tabla.push('<td>-</td>');
                tabla.push('<td>-</td>');
            }
            if (data.hasOwnProperty('siguiente')) {
                if (data.puntos_control[i] != null) {
                    var hora = new Date(data.puntos_control[i].tiempo_esperado.date);
                    hora.setHours(hora.getHours() + 10);
                    tabla.push('<td class="right"><strong  style="font-size: 20px;">' + ((i === 0) ? hora
                        .format('H:i') : hora.format(
                            'i')) + '</strong></td>');
                } else {
                    tabla.push('<td>-</td>');
                }
            }
            tabla.push('</tr>');
        }
        tabla.push('</table>');

        tabla.push('<table style="width:100%; text-align:center;">');
        tabla.push('<tr>');
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        if (data.unidad.cooperativa_id == '63e58b552243df4233755082') {
            tabla.push('<td>' + actualBusAT + '</td>')
        } else {
            if (data.siguiente != null) {
                tabla.push('<td>' + data.siguiente.contador_inicial + '/' + data.siguiente.contador_final +
                    '</td>');
            } else {
                tabla.push('<td>-/-</td>')
            }
        }
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')
        tabla.push('<td></td>')

        if (data.unidad.cooperativa_id == '63e58b552243df4233755082') {
            if (data.siguiente != null) {
                if (data.siguiente.multa != null) {
                    tabla.push('<td><b> $ ' + ticketToFloat(data.siguiente
                        .multa).toFixed(2) + '</b></td>');
                } else {
                    tabla.push('<td>-</td>')
                }
            } else {
                tabla.push('<td>-</td>')
            }
        } else {
            tabla.push('<td><b>' + data.contador_inicial + '</b></td>');
        }
        tabla.push('</tr>');
        tabla.push('</table><br/>');

        tabla.push('<table style="width:100%; text-align:center;">');
        tabla.push('<tr>');
        tabla.push('<td >' + new Date().format('d/m/Y H:i:s') + '</td>');
        tabla.push('</tr>');
        tabla.push('</table>');
        //tabla.push('<b>Descuento: $ ' + ((data.multa == null)?'-':data.multa.toFixed(2)) + '</b><br/>');
        tabla.push('<b>Corte de tubo:' + ((data.anterior == null) ? '-' : data.anterior.corte_tubo) +
            '</b><br/>');
        if (data.unidad.cooperativa_id != '63e58b552243df4233755082') {
            if (data.siguiente_bus != null) {
                tabla.push('<b>Total AD ant.:' + anteriorBusAD + '</b>&nbsp&nbsp&nbsp&nbsp');
                tabla.push('<b>Total AT ant.:' + anteriorBusAT + '</b><br/>');
                tabla.push('<b>Total AD uni.:' + actualBusAD + '</b>&nbsp&nbsp&nbsp&nbsp');
                tabla.push('<b>Total AT uni.:' + actualBusAT + '</b><br/>');
                tabla.push('<b>Total AD sig.:' + siguienteBusAD + '</b>&nbsp&nbsp&nbsp&nbsp');
                tabla.push('<b>Total AT sig.:' + siguienteBusAT + '</b><br/>');
            }
        }
        tabla.push('</div>');
        tabla.push('</body>');
        tabla.push('<script>');
        tabla.push('function imprimirTicket()');
        tabla.push('{');
        tabla.push('var doc=document.getElementById("btImprimirTicket");');
        tabla.push('doc.setAttribute("style","display:none");');
        tabla.push('window.print();');
        tabla.push('}');
        tabla.push('<\/script>');
        tabla.push('</html>');
        var html = tabla.join('');
        w.document.write(html);
        w.document.close();
    }, 'json');
}

// ---------------------------------------------------------------------
// Formato 3
// ---------------------------------------------------------------------
function imprimirFormato3(id, destino) {
    var url = TICKETS_CONFIG.urlDespachos + '/' + id;
    var w = destino || window.open("", "Imprimir", "width=250,height=400");
    $.get(url, function(data) {
        var tabla = [];
        tabla.push('<!DOCTYPE html>');
        tabla.push('<html>');
        tabla.push('<head>');
        tabla.push('<style>');
        tabla.push('@media print {input : { visibility:hidden !important; }}');
        tabla.push('@page {size: auto;margin: 1;padding:1;}');
        tabla.push('</style>')
        tabla.push('</head>');
        tabla.push('<body style="display:block;overflow:auto;">');
        tabla.push('<div>');
        tabla.push('<input type="button" value="Imprimir" onclick="window.print();" />');
        tabla.push('<table style="width:100%;">');
        tabla.push('<tr>');
        tabla.push('<td> Conductor: ' + (data.conductor.nombre_mostrar || data.conductor.nombre) + '</td>');
        tabla.push('</tr>');
        tabla.push('<tr>');
        tabla.push('<td> Fecha: ' + new Date(data.fecha).format('d/m/Y') + '</td>');
        tabla.push('</tr>');
        tabla.push('<tr>');
        tabla.push('<td> Unidad: ' + data.unidad.descripcion + '</td>');
        tabla.push('</tr>');
        tabla.push('<tr>');
        tabla.push('<td> Ruta: ' + data.ruta.descripcion + '</td>');
        tabla.push('</tr>');
        tabla.push('<tr>');
        var horainicio = new Date(data.fecha);
        horainicio.setHours(horainicio.getHours() + 5);
        tabla.push('<td> Hora inicio: ' + new Date(horainicio).format('H:i') + '</td>');
        tabla.push('</tr>');
        // tabla.push('<tr>');
        // tabla.push('<td>Contador: ' + ((data.unidad.contador_inicial != null) ? data.unidad
        //     .contador_inicial : '-') + '/' + ((data.primero != null) ? data.primero
        //     .contador_inicial : '-') + '</td>');
        // tabla.push('</tr>');
        tabla.push(ticketFilaContadorManual(data));
        tabla.push('<tr>');
        tabla.push('</tr>');
        tabla.push('</table>');
        tabla.push('<table style="width:100%; text-align:center;">');
        tabla.push('<th></th><th></th><th></th>');
        for (var i = 0; i < data.puntos_control.length; i++) {
            tabla.push('<tr style="line-height : 0.7;">');
            tabla.push('<td>' + (i + 1) + '</td>');
            var horaPeruano = new Date(data.puntos_control[i].tiempo_esperado.date);
            horaPeruano.setHours(horaPeruano.getHours() + 10);
            tabla.push('<td style="font-size: 14px;">' + data.ruta.puntos[i].puntoControl.descripcion +
                '</td>');
            tabla.push('<td class="leftborder">' + new Date(horaPeruano).format('H:i') + '</td>');
            tabla.push('</tr>');
            tabla.push('<tr>');
            tabla.push('</tr>');
            tabla.push('<tr>');
            tabla.push('</tr>');
        }
        tabla.push('</table><br/>');
        tabla.push('</div>');
        tabla.push('</body>');
        tabla.push('</html>');
        var html = tabla.join('');
        w.document.body.innerHTML = html;
    }, 'json');
}
