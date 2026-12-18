

var actual_id = null;

function editarCooperativa(url)
{
    cleanForm();
    var descripcion = document.getElementById('descripcion');
    var multa_tubo = document.getElementById('multa_tubo');
    var tolerancia_buffer_minutos = document.getElementById('tolerancia_buffer_minutos');
    var taxis = document.getElementById('taxis');
    var ruc = document.getElementById('ruc');
    var despachos_atm = document.getElementById('despachos_atm');
    var despachos_job = document.getElementById('despachos_job');
    var mascara = document.getElementById('mascara');
    let importador_despachos = document.getElementById('importador_despachos');
    let finalizacion_automatica = document.getElementById('finalizacion_automatica');
    let redondear_tiempos_atraso = document.getElementById('redondear_tiempos_atraso');
    let pto_bloques = document.getElementById('pto_bloques');
    let distancia_haversine = document.getElementById('distancia_haversine');
    let trafico = document.getElementById('trafico');
    let direcciones_tiempo_real = document.getElementById('direcciones_tiempo_real');
    let maneja_grupos = document.getElementById('maneja_grupos');
    let ocultar_contador_diario = document.getElementById('ocultar_contador_diario');
    let contador_manual = document.getElementById('contador_manual');
    let media_vuelta = document.getElementById('media_vuelta');
    let despacho_whatsapp = document.getElementById('despacho_whatsapp');
    let dia_inicial = document.getElementById('dia_inicial');
    let hora_sync = document.getElementById('hora_sync');


    $.get(url, function ( data ) {
        actual_id = data._id;
        descripcion.value = data.descripcion;
        multa_tubo.value = data.multa_tubo;
        tolerancia_buffer_minutos.value = data.tolerancia_buffer_minutos??'';
        mascara.checked = (data.mascara == 'S');
        taxis.checked = data.taxis;
        ruc.value = data.ruc;
        despachos_atm.checked = (data.despachos_atm == 'S');
        despachos_job.checked=(data.despachos_job == 'S');
        importador_despachos.checked = data.importador_despachos??false;
        finalizacion_automatica.checked = data.finalizacion_automatica??false;
        document.getElementById('finalizar_despacho_anterior').checked = data.finalizar_despacho_anterior === true;
        redondear_tiempos_atraso.checked = data.redondear_tiempos_atraso??false;
        pto_bloques.checked = data.pto_bloques??false;
        distancia_haversine.checked = data.distancia_haversine??false;
        trafico.checked = data.trafico??false;
        direcciones_tiempo_real.checked = data.direcciones_tiempo_real??false;
        maneja_grupos.checked = data.maneja_grupos??false;
        ocultar_contador_diario.checked = data.ocultar_contador_diario??false;
        contador_manual.checked = data.contador_manual??false;
        media_vuelta.checked = data.media_vuelta??false;
        document.getElementById('valor_punto').value = data.valor_punto??0.3;
        document.getElementById('valor_media_vuelta').value = data.valor_media_vuelta??0.5;
        document.getElementById('pasada_marca').value = data.pasada_marca ? String(data.pasada_marca) : '';
        despacho_whatsapp.checked = data.despacho_whatsapp??false;
        setFormatosTicket(data.formatos_ticket);
        setFormatoWhatsapp(data.formato_whatsapp);


        dia_inicial.value = data.dia_inicial;
        hora_sync.value = data.hora_sync;

        

        document.getElementById('email').value = (data.email != undefined)?data.email:'';
    }, "json");
}
function crearCooperativa(url)
{
    var descripcion = document.getElementById('descripcion');
    var ruc = document.getElementById('ruc');
    var div_ruc = document.getElementById('div_ruc');
    var despachos_atm = document.getElementById('despachos_atm');
    var despachos_job = document.getElementById('despachos_job');
    var mascara = document.getElementById('mascara');
    var span_ruc = document.getElementById('span_ruc');
    var multa_tubo = document.getElementById('multa_tubo');
    var tolerancia_buffer_minutos = document.getElementById('tolerancia_buffer_minutos');
    var taxis = document.getElementById('taxis');
    var div_descripcion = document.getElementById('div-descripcion');
    var div_multa_tubo = document.getElementById('div-multa-tubo');
    var span_descripcion = document.getElementById('span_descripcion');
    var span_multa_tubo = document.getElementById('span_multa_tubo');
    var email = document.getElementById('email').value;
    let importador_despachos = document.getElementById('importador_despachos');
    let finalizacion_automatica = document.getElementById('finalizacion_automatica');
    let redondear_tiempos_atraso = document.getElementById('redondear_tiempos_atraso');
    let pto_bloques = document.getElementById('pto_bloques');
    let distancia_haversine = document.getElementById('distancia_haversine');
    let trafico = document.getElementById('trafico');
    let direcciones_tiempo_real = document.getElementById('direcciones_tiempo_real');
    let maneja_grupos = document.getElementById('maneja_grupos');
    let ocultar_contador_diario = document.getElementById('ocultar_contador_diario');
    let contador_manual = document.getElementById('contador_manual');
    let media_vuelta = document.getElementById('media_vuelta');
    let despacho_whatsapp = document.getElementById('despacho_whatsapp');


    let dia_inicial = document.getElementById('dia_inicial');
    let hora_sync = document.getElementById('hora_sync');



    div_descripcion.classList.remove('has-error');
    div_multa_tubo.classList.remove('has-error');

    var params = {
        descripcion : descripcion.value,
        multa_tubo : multa_tubo.value,
        tolerancia_buffer_minutos : tolerancia_buffer_minutos.value,
        taxis : (taxis.checked)?1:0,
        estado : "A",
        mascara : (mascara.checked)?'S':'N',
        ruc : ruc.value,
        despachos_atm : (despachos_atm.checked)?'S':'N',
        despachos_job : (despachos_job.checked)?'S':'N',
        email : email,
        importador_despachos: importador_despachos.checked,
        finalizacion_automatica: finalizacion_automatica.checked,
        finalizar_despacho_anterior: document.getElementById('finalizar_despacho_anterior').checked,
        redondear_tiempos_atraso: redondear_tiempos_atraso.checked,
        pto_bloques: pto_bloques.checked,
        distancia_haversine: distancia_haversine.checked,
        trafico: trafico.checked,
        direcciones_tiempo_real: direcciones_tiempo_real.checked,
        maneja_grupos: maneja_grupos.checked,
        ocultar_contador_diario: ocultar_contador_diario.checked,
        contador_manual: contador_manual.checked,
        media_vuelta: media_vuelta.checked,
        valor_punto: document.getElementById('valor_punto').value,
        valor_media_vuelta: document.getElementById('valor_media_vuelta').value,
        pasada_marca: document.getElementById('pasada_marca').value,
        despacho_whatsapp: despacho_whatsapp.checked,
        formatos_ticket: getFormatosTicket(),
        formato_whatsapp: $('#formato_whatsapp').val(),

        dia_inicial: dia_inicial.value,
        hora_sync: hora_sync.value

    };

    $.post(url , params ,function( data ) {
        if (data.error == false)
            location.reload(true);
        else
            mensajesError(data,div_descripcion,span_descripcion,div_multa_tubo,span_multa_tubo, div_ruc, span_ruc);

    }, "json");
}


function actualizarCooperativa(url)
{
    var descripcion = document.getElementById('descripcion');
    var multa_tubo = document.getElementById('multa_tubo');
    var tolerancia_buffer_minutos = document.getElementById('tolerancia_buffer_minutos');
    var taxis = document.getElementById('taxis');
    var div_descripcion = document.getElementById('div-descripcion');
    var div_multa_tubo = document.getElementById('div-multa-tubo');
    var span_descripcion = document.getElementById('span_descripcion');
    var span_multa_tubo = document.getElementById('span_multa_tubo');
    var ruc = document.getElementById('ruc');
    var mascara = document.getElementById('mascara');
    var div_ruc = document.getElementById('div_ruc');
    var despachos_job = document.getElementById('despachos_job');
    var despachos_atm = document.getElementById('despachos_atm');
    var span_ruc = document.getElementById('span_ruc');
    var email = document.getElementById('email').value;
    let importador_despachos = document.getElementById('importador_despachos');
    let finalizacion_automatica = document.getElementById('finalizacion_automatica');
    let redondear_tiempos_atraso = document.getElementById('redondear_tiempos_atraso');
    let pto_bloques = document.getElementById('pto_bloques');
    let distancia_haversine = document.getElementById('distancia_haversine');
    let trafico = document.getElementById('trafico');
    let direcciones_tiempo_real = document.getElementById('direcciones_tiempo_real');
    let maneja_grupos = document.getElementById('maneja_grupos');
    let ocultar_contador_diario = document.getElementById('ocultar_contador_diario');
    let contador_manual = document.getElementById('contador_manual');
    let media_vuelta = document.getElementById('media_vuelta');
    let despacho_whatsapp = document.getElementById('despacho_whatsapp');

    let dia_inicial = document.getElementById('dia_inicial');
    let hora_sync = document.getElementById('hora_sync');



    div_descripcion.classList.remove('has-error');
    div_multa_tubo.classList.remove('has-error');

    $.post(url, { 
        descripcion : descripcion.value, 
        multa_tubo : multa_tubo.value, 
        tolerancia_buffer_minutos : tolerancia_buffer_minutos.value,
        taxis : (taxis.checked)?1:0,
        _method : 'PUT', ruc : ruc.value, 
        despachos_atm : (despachos_atm.checked)?'S':'N',
        mascara : (mascara.checked)?'S':'N',
        despachos_job: (despachos_job.checked)?'S':'N', 
        email : email,
        importador_despachos: importador_despachos.checked,
        finalizacion_automatica: finalizacion_automatica.checked,
        finalizar_despacho_anterior: document.getElementById('finalizar_despacho_anterior').checked,
        redondear_tiempos_atraso: redondear_tiempos_atraso.checked,
        pto_bloques: pto_bloques.checked,
        distancia_haversine: distancia_haversine.checked,
        trafico: trafico.checked,
        direcciones_tiempo_real: direcciones_tiempo_real.checked,
        maneja_grupos: maneja_grupos.checked,
        ocultar_contador_diario: ocultar_contador_diario.checked,
        contador_manual: contador_manual.checked,
        media_vuelta: media_vuelta.checked,
        valor_punto: document.getElementById('valor_punto').value,
        valor_media_vuelta: document.getElementById('valor_media_vuelta').value,
        pasada_marca: document.getElementById('pasada_marca').value,
        despacho_whatsapp: despacho_whatsapp.checked,
        formatos_ticket: getFormatosTicket(),
        formato_whatsapp: $('#formato_whatsapp').val(),


        dia_inicial: dia_inicial.value,
        hora_sync: hora_sync.value

        
    }, function( data ) {
        if (data.error == false)
            location.reload(true);
        else
            mensajesError(data,div_descripcion,span_descripcion,div_multa_tubo,span_multa_tubo, div_ruc, span_ruc);

    }, "json");
}

// Formatos de impresión del despacho (Formato 1, 2, 3). Sin marcar = Formato 1.
function getFormatosTicket() {
    return $('.formato_ticket:checked').map(function () { return this.value; }).get();
}

function setFormatosTicket(formatos) {
    formatos = (formatos && formatos.length) ? formatos.map(String) : ['1'];
    $('.formato_ticket').each(function () {
        this.checked = formatos.indexOf(this.value) !== -1;
    });
    actualizarOpcionesFormatoWhatsapp();
}

// Formato predeterminado para WhatsApp: solo se puede elegir entre los formatos marcados.
function actualizarOpcionesFormatoWhatsapp() {
    var select = $('#formato_whatsapp');
    var actual = select.val();
    var formatos = getFormatosTicket();
    if (!formatos.length) formatos = ['1'];
    select.empty();
    formatos.forEach(function (f) {
        select.append($('<option>', { value: f, text: 'Formato ' + f }));
    });
    select.val(formatos.indexOf(actual) !== -1 ? actual : formatos[0]);
}

function setFormatoWhatsapp(formato) {
    actualizarOpcionesFormatoWhatsapp();
    var select = $('#formato_whatsapp');
    if (formato != null && select.find('option[value="' + formato + '"]').length)
        select.val(String(formato));
}

$(document).on('change', '.formato_ticket', actualizarOpcionesFormatoWhatsapp);
$(function () { actualizarOpcionesFormatoWhatsapp(); });

function sync_bloques(dia) {
    $.ajax({
        url: '/puntos-de-control/sync',  
        type: 'POST',
        data: {
            diaInicio:dia , 
        },                
        dataType: 'json',           
        success: function(response) {
           alert(response.msj)
        },
        error: function(xhr, status, error) {
            console.log("Error en la petición:", error);
            alert("Error al sincronizar. Intente nuevamente.");
        }
    });
}


function estadoCooperativa(url,check)
{
    if(!check)
        $confirmation = confirm('¿Está seguro que desea inactivar esta cooperativa?');
    else
        $confirmation = confirm('¿Está seguro que desea activar esta cooperativa?');

    if ($confirmation == true)
    {
        $.post(url, {
            _method : 'DELETE'

        } ,function(data) {
            if(!check)
            {

                if(data.estado=='I')
                    alert('La cooperativa ha sido inactivada con éxito.');
                else
                    alert('No se puede inactivar esta cooperativa.');
            }
            else
                alert('La cooperativa ha sido activada con éxito.');

            location.reload(true);
        }, "json");
    }
    else
        location.reload(true);
}

function mensajesError(data,div_descripcion,span_descripcion,div_multa_tubo,span_multa_tubo, div_ruc, span_ruc)
{

    if (data.messages.hasOwnProperty('descripcion')){
        div_descripcion.classList.add('has-error');
        span_descripcion.innerHTML = '<strong>' + data.messages.descripcion + '</strong>';
    }

    if (data.messages.hasOwnProperty('multa_tubo')){
        div_multa_tubo.classList.add('has-error');
        span_multa_tubo.innerHTML = '<strong>' + data.messages.multa_tubo + '</strong>';
    }

    if (data.messages.hasOwnProperty('ruc')) {
        div_ruc.classList.add('has-error');
        span_ruc.innerHTML = '<strong>' + data.messages.ruc + '</strong>';
    }
}

function cleanForm() {

    document.getElementById('span_descripcion').innerHTML = '<strong>' + '' + '</strong>';
    document.getElementById('span_multa_tubo').innerHTML = '<strong>' + '' + '</strong>';
    document.getElementById('span_ruc').innerHTML = '<strong>' + '' + '</strong>';

    document.getElementById('descripcion').value='';
    document.getElementById('multa_tubo').value='';
    document.getElementById('tolerancia_buffer_minutos').value='';
    document.getElementById('taxis').checked = false;
    document.getElementById('despachos_atm').checked = false;
    document.getElementById('ruc').value = '';

    document.getElementById('div-descripcion').classList.remove('has-error');
    document.getElementById('div-multa-tubo').classList.remove('has-error');
    document.getElementById('div_ruc').classList.remove('has-error');
    document.getElementById('email').value = '';

    document.getElementById('despachos_job').checked = false;
    document.getElementById('mascara').checked = false;
    document.getElementById('importador_despachos').checked = false;
    document.getElementById('finalizacion_automatica').checked = false;
    document.getElementById('finalizar_despacho_anterior').checked = false;
    document.getElementById('redondear_tiempos_atraso').checked = false;
    document.getElementById('pto_bloques').checked = false;
    document.getElementById('direcciones_tiempo_real').checked = false;
    document.getElementById('maneja_grupos').checked = false;
    document.getElementById('ocultar_contador_diario').checked = false;
    document.getElementById('contador_manual').checked = false;
    document.getElementById('media_vuelta').checked = false;
    document.getElementById('valor_punto').value = '0.3';
    document.getElementById('valor_media_vuelta').value = '0.5';
    document.getElementById('pasada_marca').value = '';
    document.getElementById('despacho_whatsapp').checked = false;
    setFormatosTicket([1]);
    setFormatoWhatsapp(1);

    document.getElementById('dia_inicial').value = '';
    document.getElementById('hora_sync').value = '';

    
    actual_id=null;
}

$.fn.bootstrapSwitch.defaults.onText = 'Activo';
$.fn.bootstrapSwitch.defaults.offText = 'Inactivo';
$("[name='chk_estado']").bootstrapSwitch();

/**
 * Created by José Daniel on 04/09/2016.
 */
