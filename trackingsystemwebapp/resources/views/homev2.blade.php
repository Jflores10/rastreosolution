@extends('layouts.app')
@section('styles')
<style>

    /* Forzar modal encima de cualquier elemento flotante */
    .modal-backdrop {
        z-index: 9998 !important;
    }

    .modal {
        z-index: 9999 !important;
    }

    /* BUFF blinking marker animation */
    @keyframes blink-marker {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.15; }
    }
    .marker-buff-blink {
        animation: blink-marker 0.65s ease-in-out infinite;
    }

    /* Power ON blinking bolt animation (GTMPN)
       La animación va SOLO en ::before (glifo FA). Si animamos opacity del <i> entero,
       el ::after del tooltip hereda el parpadeo visualmente. */
    @keyframes blink-bolt {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.15; }
    }
    .bolt-power-blink::before {
        animation: blink-bolt 0.65s ease-in-out infinite;
    }

    @keyframes blink-voltaje-valor {
        0%, 100% { opacity: 1; }
        50%       { opacity: 0.15; }
    }
    .unidad-voltaje-disp.voltaje-alerta-blink {
        display: inline-block;
        animation: blink-voltaje-valor 0.65s ease-in-out infinite;
    }

    /* ── Tooltip bolt: se pinta en #pw-bolt-tooltip-floater (body, fixed) porque
       #div-unidad tiene overflow-y:auto y recorta cualquier ::after del <i>. ─ */
    .bolt-tip {
        position: relative;
        display: inline-block;
        cursor: help;
    }
    #pw-bolt-tooltip-floater {
        position: fixed;
        z-index: 2147483646;
        left: 0;
        top: 0;
        transform: translateY(-50%);
        max-width: 380px;
        white-space: normal;
        word-break: break-word;
        background: #1c2133;
        color: #cfe0ff;
        padding: 6px 12px;
        border-radius: 5px;
        font-size: 11px;
        font-family: 'Courier New', monospace;
        letter-spacing: 0.3px;
        line-height: 1.5;
        box-shadow: 0 6px 24px rgba(0,0,0,0.55);
        border: 1px solid rgba(100,150,255,0.25);
        pointer-events: none;
        visibility: hidden;
        opacity: 0;
        transition: opacity 0.12s ease;
    }
    #pw-bolt-tooltip-floater.pw-bolt-tooltip-floater--visible {
        visibility: visible;
        opacity: 1;
    }
    /* ──────────────────────────────────────────────────────────────────────── */

    /* Toasts alertas (esquina superior derecha) */
    #ts-toast-container {
        position: fixed;
        top: 16px;
        right: 16px;
        z-index: 10050;
        display: flex;
        flex-direction: column;
        gap: 10px;
        max-width: 380px;
        pointer-events: none;
    }
    .ts-toast {
        pointer-events: auto;
        background: #1c2133;
        color: #f5f7ff;
        border-left: 4px solid #e53935;
        border-radius: 6px;
        padding: 12px 14px;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
        font-size: 13px;
        line-height: 1.4;
        opacity: 0;
        transform: translateX(24px);
        transition: opacity 0.25s ease, transform 0.25s ease;
    }
    .ts-toast.ts-toast--visible {
        opacity: 1;
        transform: translateX(0);
    }
    .ts-toast__title {
        font-weight: 600;
        margin-bottom: 4px;
        color: #ff8a80;
    }
    .ts-toast__fecha {
        margin-top: 6px;
        font-size: 11px;
        color: #b0bec5;
    }

    /* Ajuste botones */
    .comandos-v .btn{
        margin-bottom:5px;
    }

    /* Responsive */
    @media (max-width:768px){

        #commandModal .modal-dialog{
            width:95%;
            margin:10px auto;
        }

        .btn-group-justified > .btn,
        .btn-group-justified > .btn-group{
            display:block;
            width:100%;
            margin-bottom:5px;
        }

        .comandos-v{
            display:flex;
            flex-direction:column;
            width:100%;
        }

        .comandos-v .btn{
            width:100%;
        }

    }

    /* Barra superior del panel: enlace de versión (dentro del contenedor LI+mapa, no fixed) */
    .home-version-toolbar {
        width: 100%;
        padding: 0px 8px 4px;
        margin: 0;
        line-height: 1;
    }
    .home-version-toolbar:after {
        content: "";
        display: table;
        clear: both;
    }
    .home-version-switch {
        font-size: 11px;
        padding: 3px 10px;
        line-height: 1.35;
        border-radius: 4px;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        border-color: #ccc;
    }
    /* Compactar espacio entre barra de versión y lista/map (Gentelella .x_content trae margin-top) */
    .dashboard-home-wrap .x_panel {
        padding: 4px 8px !important;
    }
    .dashboard-home-wrap .x_content {
        margin-top: 0 !important;
        padding: 0 2px 4px !important;
    }
    .dashboard-home-wrap .home-version-toolbar + .row {
        margin-top: 0 !important;
    }
    .dashboard-home-wrap .home-version-toolbar + .row > [class*="col-"] {
        padding-top: 0px !important;
    }
    /* Select2 de cooperativa con la misma altura que los demás campos */
    #div-cooperativa .select2-container .select2-selection--single { height: 34px; border-color: #ccc; }
    #div-cooperativa .select2-container .select2-selection--single .select2-selection__rendered { line-height: 32px; padding-left: 12px; }
    #div-cooperativa .select2-container .select2-selection--single .select2-selection__arrow { height: 32px; }
    /* Buscadores de rutas en el panel lateral: compactos */
    .rutas-panel { margin-bottom: 6px; }
    .dashboard-home-wrap #div-cooperativa.form-group,
    .dashboard-home-wrap .col-lg-3 .form-group:first-child {
        margin-top: 0 !important;
    }
    @media (max-width: 768px) {
        .home-version-toolbar {
            padding: 0px 8px 4px;
        }
        .home-version-switch {
            float: right !important;
        }
    }

</style>

<style>
.dir-wrap {
    white-space: normal !important;
    word-break: break-word !important;
    overflow-wrap: break-word !important;
    max-width: 150px !important; /* ajusta el ancho máximo del texto */
    display: block !important;
}

.popup-content li {
    max-width: 150px !important;  /* evita que el <li> deforme el modal */
    white-space: normal !important;
}

/* Popup: km de hoy, estado de ignición con su tramo y acumulados del día (como la app). */
.estado-dia { max-width: 170px; margin: 2px 3px 6px; font-size: 11px; }
.estado-dia-fila { display: flex; align-items: center; justify-content: space-between; gap: 4px; margin-bottom: 4px; }
.estado-dia-hoy { color: #666; white-space: nowrap; }
.estado-dia-hoy b { color: #222; }
.estado-dia-ign { display: flex; flex-direction: column; align-items: center; }
.estado-dia-badge { border: 1px solid; border-radius: 10px; padding: 0 6px; font-size: 10px; font-weight: 700; white-space: nowrap; }
.estado-dia-tramo { font-weight: 800; font-variant-numeric: tabular-nums; }
.estado-dia-chip { display: flex; justify-content: space-between; align-items: center; gap: 4px; border: 1px solid transparent; border-radius: 6px; padding: 2px 6px; margin-bottom: 3px; }
.estado-dia-chip span { color: #555; font-size: 10px; white-space: nowrap; }
.estado-dia-chip b { color: #222; font-variant-numeric: tabular-nums; white-space: nowrap; }
.estado-dia-chip.en-vivo { border-color: rgba(0, 0, 0, 0.35); }
.estado-dia-on { background: #B7E3DE; }
.estado-dia-off { background: #FFDDB3; }
.estado-dia-odo { background: #D9CCEC; }
    
/* === Controles del mapa: desplegables "Opciones" y tipo de mapa, y zoom === */
.map-ctrl { margin: 10px; display: flex; gap: 6px; align-items: flex-start; font-family: Roboto, Arial, sans-serif; }
.map-dd { position: relative; }
.map-dd-btn {
    background: #fff; border: 1px solid #dadce0; border-radius: 8px; padding: 0; width: 34px; height: 34px; text-align: center;
    font-size: 15px; font-weight: 600; color: #202124; cursor: pointer; white-space: nowrap;
    box-shadow: 0 2px 6px rgba(0,0,0,0.15);
}
.map-dd-btn:hover { background: #f1f3f4; }
.map-dd.abierto .map-dd-btn { background: #e8f0fe; border-color: #1a73e8; }
.map-dd-panel {
    display: none; position: absolute; top: 100%; right: 0; margin-top: 4px; min-width: 0;
    background: #fff; border-radius: 8px; padding: 4px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); z-index: 5;
}
.map-dd.abierto .map-dd-panel { display: block; }
.map-dd-item { display: block; padding: 6px 10px; border-radius: 6px; color: #202124 !important; font-size: 13px; white-space: nowrap; text-decoration: none !important; }
.map-dd-item:hover { background: #f1f3f4; }
.map-dd-item.activo { background: #e8f0fe; color: #1a73e8 !important; font-weight: 600; }
/* Dentro del desplegable, tráfico y POI se muestran como lista (también en celular) */
#panel_opciones > div { margin: 0 !important; }
#panel_opciones #poi-bar {
    position: static !important; transform: none !important; box-shadow: none !important;
    background: transparent !important; padding: 4px 0 0 !important; gap: 3px !important; flex-direction: column;
}
#panel_opciones #poi-bar[style*="display: none"], #panel_opciones #poi-bar[style*="display:none"] { display: none !important; }
#panel_opciones .poi-btn { width: auto !important; height: auto !important; padding: 3px 8px !important; font-size: 12px !important; border-radius: 6px !important; display: block !important; }
#panel_opciones .poi-btn::after { content: none !important; }
#panel_opciones #trafficText { display: inline !important; }
/* Botón de tráfico compacto, alineado con los demás */
#panel_opciones > div:first-child > div > div { padding: 3px 8px !important; border-radius: 6px !important; box-shadow: none !important; font-size: 12px !important; border-width: 1px !important; transform: none !important; }
#panel_opciones #trafficIcon { font-size: 12px !important; display: inline !important; }
#panel_opciones #trafficIcon svg { width: 14px; height: 14px; vertical-align: middle; }

/* Muñeco de Street View más pequeño */
#map .gm-svpc { transform: scale(0.7); transform-origin: right bottom; }

.map-zoom {
    margin: 10px; display: flex; flex-direction: column; background: #fff; border-radius: 6px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.25); overflow: hidden;
}
.map-zoom button {
    width: 28px; height: 28px; border: 0; border-bottom: 1px solid #e0e0e0; background: #fff;
    font-size: 16px; font-weight: bold; color: #333; cursor: pointer; line-height: 1; padding: 0;
}
.map-zoom button:last-child { border-bottom: 0; }
.map-zoom button:hover { background: #f1f3f4; }

#poi-bar {
    position: absolute;
    top: 180px;
    right: 30px;
    z-index: 9999;
    display: flex;
    flex-direction: column; /* ✅ Vertical */
    background: rgba(255,255,255,0.95);
    padding: 8px;
    border-radius: 10px;
    gap: 8px;
    box-shadow: 0 4px 12px rgba(0,0,0,.15);
    font-family: Arial, sans-serif;
}

.poi-btn {
    padding: 6px 10px;
    border-radius: 8px;
    border: 1px solid #ccc;
    background: #fff;
    cursor: pointer;
    font-size: 12px;
    font-weight: bold;
    white-space: nowrap;
    text-align: left;
    color:black;
}

.poi-btn:hover {
    background: #e6f0ff;
}

/* Activo */
.poi-btn.active {
    background: #B2D0F7;
    color: black;
    border: 2px solid #0022AB;
}

@media(max-width: 768px) {

    #poi-bar {
        top: 63%;                 /* mitad vertical de pantalla */
        transform: translateY(-50%); /* centrar verticalmente */
        right: 30px;               /* pegado al borde derecho */
        padding: 2px;
        gap: 6px;
        background: rgba(255,255,255,0.85);
        border-radius: 10px;
        box-shadow: 0 3px 8px rgba(0,0,0,0.15);
        display: flex !important;
        flex-direction: column;
    }

    .poi-btn {
        width: 30px;              /* Tamaño compacto */
        height: 30px;
        padding: 0;
        border-radius: 8px;
        font-size: 0;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .poi-btn::after {
        font-size: 18px;
        content: attr(data-icon);
    }
}

@media (max-width: 768px) {

   
    #trafficToggle {
        padding: 2px !important;     
        border-radius: 6px !important;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0 !important;
        box-shadow: 0 2px 6px rgba(0,0,0,0.12) !important;
    }

    #trafficText {
        display: none !important;   
    }

    #trafficIcon {
        font-size: 20px !important;  /* ✅ solo icono visible */
        display: block;
    }
}

@media (max-width: 768px) {
    #velocimetro-container {
        bottom: -90px !important; 
        left: 50px !important;    
        width: 80px !important;  
        height: 80px !important;
    }

    #velocimetro {
        width: 80px !important;
        height: 80px !important;
    }
}

</style>

<style>
    /* Ícono de listado por tipo de unidad: reemplaza el glifo fa-bus. La imagen se usa como máscara
       y se rellena con currentColor, así toma el mismo color de estado que el ícono de bus. */
    .fa-bus.icono-tipo-lista
    {
        display: inline-block;
        width: 14px;
        height: 14px;
        vertical-align: middle;
        background-color: currentColor;
        -webkit-mask-image: var(--icono-lista);
        -webkit-mask-size: contain;
        -webkit-mask-repeat: no-repeat;
        -webkit-mask-position: center;
        mask-image: var(--icono-lista);
        mask-size: contain;
        mask-repeat: no-repeat;
        mask-position: center;
        cursor: pointer;
    }
    /* Navegadores sin soporte de máscaras: imagen original con el color de estado como subrayado */
    @supports not ((mask-image: none) or (-webkit-mask-image: none))
    {
        .fa-bus.icono-tipo-lista
        {
            background-color: transparent;
            background-image: var(--icono-lista);
            background-size: contain;
            background-repeat: no-repeat;
            background-position: center;
            border-bottom: 3px solid currentColor;
        }
    }
    .fa-bus.icono-tipo-lista::before
    {
        content: none !important;
    }
    #reloj
    {
        background: linear-gradient(45deg, #FC4439, #FC4439) !important;

    }
    #map
    {
        width : 100%;
        height : 700px;
    }
    .modal-open #velocimetro-container {
        display: none !important;
    }
    
    #div-unidad li i { cursor: pointer; }
    #div-unidad li img { cursor: pointer; }

    /* Grupos de unidades (cooperativas con "Organizar unidades por grupos") */
    #ul_unidades .grupo-header {
        position: sticky; top: 0; z-index: 2;
        padding: 5px 8px; margin-top: 4px;
        background: #f3f5f8; border: 1px solid #dfe3e8; border-left: 4px solid #2A62BC;
        font-weight: bold; font-size: 12px; color: #34495e;
        cursor: pointer; user-select: none;
    }
    #ul_unidades .grupo-header:hover { background: #e9edf2; }
    #ul_unidades .grupo-header .grupo-chevron { width: 12px; transition: transform .15s; }
    #ul_unidades .grupo-header.colapsado .grupo-chevron { transform: rotate(-90deg); }
    #ul_unidades .grupo-header .grupo-dot { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin: 0 4px 0 2px; }
    #ul_unidades .grupo-header .badge { float: right; background: #7a8794; }
    /* Botón "ver en el mapa" (ojo) de cada grupo */
    #ul_unidades .grupo-header .grupo-ver {
        float: right; margin: -2px 0 0 6px; padding: 0 7px; height: 20px; line-height: 18px;
        border: 1px solid #b8c2cc; border-radius: 10px; background: #fff; color: #5b6b7a;
        font-size: 12px; cursor: pointer;
    }
    #ul_unidades .grupo-header .grupo-ver:hover { border-color: #2A62BC; color: #2A62BC; }
    #ul_unidades .grupo-header .grupo-ver.activo {
        background: #2A62BC; border-color: #2A62BC; color: #fff; box-shadow: inset 0 1px 2px rgba(0,0,0,.25);
    }
    #ul_unidades .grupo-header.fuera-mapa .grupo-nombre { opacity: .55; }
    #ul_unidades li.grupo-colapsado { display: none !important; }
    /* Unidades de respaldo: letra R (azul) al inicio de la fila; abre el modal de vínculo. */
    .respaldo-r {
        display: inline-block; min-width: 18px; height: 18px; padding: 0 4px; line-height: 16px;
        border: 1px solid #2A62BC; border-radius: 4px; color: #2A62BC; background: #fff;
        font-weight: 700; font-size: 12px; text-align: center; vertical-align: middle; cursor: pointer;
    }
    .respaldo-r:hover { background: #e8effa; }
    .respaldo-r.vinculada { background: #2A62BC; color: #fff; }
    .respaldo-r.vinculada:hover { background: #1f4c94; }
    .respaldo-r-titulo, .respaldo-r-titulo:hover { cursor: default; background: #fff; color: #2A62BC; }
    #ul_unidades li.unidad-respaldo { background: #f6f9fe; }
    #address {
        background-color: #fff;
        font-family: Roboto;
        font-size: 15px;
        font-weight: 300;
        margin-left: 12px;
        padding: 0 11px 0 13px;
        text-overflow: ellipsis;
        width: 300px;
      }

      #address:focus {
        border-color: #4d90fe;
      }
        /* ===== Campana de notificaciones (barra sobre el mapa) ===== */
        #btn_notificaciones { position: relative; background: #f39c12; border-color: #e08e0b; color: #fff; }
        #btn_notificaciones:hover, #btn_notificaciones:focus { background: #e08e0b; border-color: #c87f0a; color: #fff; }
        #btn_notificaciones .notif-badge {
            position: absolute; top: -6px; right: -6px; z-index: 3;
            min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px;
            background: #d9534f; color: #fff; font-size: 11px; font-weight: bold; line-height: 18px; text-align: center;
            box-shadow: 0 0 0 2px #fff;
        }
        #btn_notificaciones .notif-badge.notif-badge-alerta { animation: notifParpadeo 1s ease-in-out infinite; }
        @keyframes notifParpadeo { 0%, 100% { opacity: 1; transform: scale(1); } 50% { opacity: .35; transform: scale(1.25); } }

        /* ===== Panel lateral de notificaciones (se desliza sobre el mapa) ===== */
        #notif-drawer {
            position: absolute; top: 0; right: 0; bottom: 0; z-index: 10000;
            width: 380px; max-width: 100%;
            display: flex; flex-direction: column;
            background: #f7f7f7; border-left: 1px solid #ddd; box-shadow: -4px 0 16px rgba(0,0,0,.18);
            transform: translateX(105%); visibility: hidden;
            transition: transform .25s ease, visibility 0s linear .25s;
        }
        #notif-drawer.abierto { transform: translateX(0); visibility: visible; transition: transform .25s ease; }
        #notif-drawer .notif-drawer-head {
            display: flex; align-items: center; justify-content: space-between; gap: 6px;
            padding: 10px 12px; background: #eaf1f8; color: #2a3f54; border-bottom: 1px solid #d5e1ec;
        }
        #notif-drawer .notif-drawer-title { font-size: 15px; font-weight: bold; }
        #notif-drawer .notif-drawer-title .fa-bell { color: #f39c12; }
        #notif-drawer .notif-drawer-title .notif-sin-leer { font-weight: normal; font-size: 12px; color: #6b7f93; }
        #notif-drawer .notif-drawer-head .btn-link { color: #3a6ea5; padding: 0 4px; }
        #notif-drawer .notif-drawer-cerrar {
            background: none; border: 0; color: #2a3f54; font-size: 22px; line-height: 1; padding: 0 2px; opacity: .6;
        }
        #notif-drawer .notif-drawer-cerrar:hover { opacity: 1; }
        #notif-drawer .notif-drawer-filtro { padding: 8px 12px 0; border-bottom: 1px solid #e3e3e3; background: #fff; }
        #notif-drawer .notif-drawer-filtro .checkbox { margin-top: 0; }
        #notif-drawer .notif-drawer-body { flex: 1; overflow-y: auto; padding: 10px; }

        /* ===== Tarjetas de notificación (estilo chat) ===== */
        #notificaciones { list-style: none; margin: 0; padding: 0; }
        #notificaciones .notif-item {
            display: flex; gap: 8px; align-items: flex-start;
            padding: 7px 8px; margin-bottom: 6px;
            background: #fff; border: 1px solid #e5e5e5; border-left: 4px solid #ccc; border-radius: 6px;
            font-size: 13px; transition: background-color .6s;
        }
        #notificaciones .notif-item.notif-nueva { background: #fff8e1; }
        #notificaciones .notif-item.notif-panico { background: #fdecea; border-left-color: #d9534f; }
        #notificaciones .notif-icono {
            width: 28px; height: 28px; flex-shrink: 0; border-radius: 50%;
            background: #f3f3f3; display: flex; align-items: center; justify-content: center; font-size: 15px;
        }
        #notificaciones .notif-cuerpo { flex: 1; min-width: 0; }
        #notificaciones .notif-cab { display: flex; justify-content: space-between; gap: 6px; }
        #notificaciones .notif-unidad { font-weight: bold; }
        #notificaciones .notif-hora { color: #888; font-size: 11px; white-space: nowrap; cursor: default; }
        #notificaciones .notif-msg { word-wrap: break-word; color: #333; }
        #notificaciones-vacio { color: #999; text-align: center; padding: 20px 0; font-size: 13px; }

</style>
<style>


footer {
  background: #f8f8f8;
  border-top: 1px solid #ddd;
  padding: 5.7px 20px;
  position: relative;
  bottom: 0;
}

.puerta-delanterapr-crono-expirado {
  opacity: 0.45;
  color: #9e9e9e;
}
</style>
@endsection
@section('title')
Dashboard
@endsection
@section('content')
<link href="css/speedometer.css" rel="stylesheet" type="text/css" />
<div class="clearfix"></div>
<!-- -->
<div class="row dashboard-home-wrap" style="margin:0;">
  <div class="col-md-12" style="padding-left:8px;padding-right:8px;">
    <div class="x_panel" style="padding:4px 8px;">
      <div class="x_content" style="padding:0;margin-top:0;">
        <div class="row" style="margin:0;">
          
          <!-- Panel lateral (buscador y lista de unidades) -->
          <div class="col-lg-3 col-md-4 col-sm-12" style="padding:5px; max-height:80vh;">
            <form name="form_coop" method="GET" action="{{ url('/homeUniCoop2') }}" id="form_coop">
              {{ csrf_field() }}
              <div class="form-group" id="div-cooperativa">
                <select class="form-control" name="cooperativa" id="cooperativa">
                  @if(Auth::user()->tipo_usuario->valor==1)
                    <option value="" disabled selected hidden>Cooperativa...</option>
                  @endif
                  @foreach ($cooperativas as $cooperativa)
                    <option data-bloques="{{ json_encode($cooperativa->pto_bloques)}}" data-trafico="{{ json_encode($cooperativa->trafico)}}" value="{{ $cooperativa->_id }}">
                      {{ $cooperativa->descripcion }}
                    </option>
                  @endforeach
                </select>
              </div>
              @if(Auth::user()->tipo_usuario->valor!=1)
                <i id="i_cooperativa" class="fa fa-globe" style="color:#2a62bc"></i>
                <label>{{ $cooperativa->descripcion }}</label>
              @endif
            </form>

            <div class="form-group">
              <div class="input-group">
                <input type="text" name="consulta" id="consulta" class="form-control" onkeypress="return runScript(event)" placeholder="Buscar unidad">
                <span class="input-group-btn">
                  <button class="btn btn-primary" type="button" onclick="searchUnidad(true);">
                    <i class="fa fa-search"></i>
                  </button>
                </span>
              </div>
            </div>

            <div>
              <label>Cantidad:</label> <span id="cantidad">0</span>&nbsp;
              <i class="fa fa-bus" style="color:#00AA88"></i>:<span id="cantidad_movimiento">0</span>&nbsp;
              <i class="fa fa-bus" style="color:#F44336"></i>:<span id="cantidad_stop">0</span>&nbsp;
              <i class="fa fa-bus" style="color:#f49a16"></i>:<span id="cantidad_e">0</span>&nbsp;
              <i class="fa fa-bus" style="color:#990073"></i>:<span id="cantidad_no">0</span>&nbsp;
              <span class="label label-primary" id="txtBloque"></span>
              @if(Auth::user()->tipo_usuario->valor == 1)
                <button class="btn btn-info btn-xs" type="button" onclick="verLogsTramas();" style="margin-left:5px;">
                  <i class="fa fa-table"></i> Ver tramas
                </button>
              @endif
            </div>

            <!-- Buscadores de rutas (en el panel lateral, debajo de "Cantidad") -->
            <div class="form-group rutas-panel">
              <select class="form-control select2" multiple data-placeholder="Rutas en Despachos" name="ruta" id="ruta">
                @if (isset($rutas))
                  @foreach ($rutas as $ruta)
                    <option value="{{ $ruta->_id }}">{{ $ruta->descripcion }}</option>
                  @endforeach
                @endif
              </select>
            </div>
            <div class="form-group rutas-panel">
              <select class="form-control select2" multiple data-placeholder="Rutas General" name="ruta_general" id="ruta_general">
                @if (isset($rutas))
                  @foreach ($rutas as $ruta)
                    <option value="{{ $ruta->_id }}">{{ $ruta->descripcion }}</option>
                  @endforeach
                @endif
              </select>
            </div>
            @php
              // Grupos de unidades: solo si la cooperativa mostrada tiene "Organizar unidades por grupos".
              // El superadmin la elige (id_coop); el resto ve siempre la suya.
              $__hv2CoopGrupos = isset($id_coop) ? $id_coop
                  : (Auth::user()->tipo_usuario->valor != 1 ? Auth::user()->cooperativa_id : null);
              $__gruposHome = \App\Grupo::datosHome($__hv2CoopGrupos);
            @endphp


            <div id="div-mensaje" class="mt-2"></div>

            <div id="div-unidad" style="height:56vh; overflow-y:auto; margin-top:10px;">
              <ul class="list-group" id="ul_unidades"></ul>
            </div>
          </div>

          <!-- Panel principal (mapa) -->
          <div class="col-lg-9 col-md-8 col-sm-12" style="padding:8px 10px;">
            <div class="row" style="margin-bottom:5px;">
              <div class="col-md-12 text-right">
                <div class="btn-group " role="group" >
                    <button class="btn btn-info" type="button" onclick="$('#progress').modal('show');playClick();"><i class="fa fa-play"></i></button>
                    <button class="btn btn-info" type="button" onclick="pauseClick();"><i class="fa fa-pause"></i></button>
                    <button class="btn btn-info" type="button" onclick="stopClick();"><i class="fa fa-stop"></i></button>
                    <button class="btn btn-info" type="button" onclick="eraseClick();"><i class="fa fa-eraser"></i></button>
                    <button class="btn btn-info" onclick="setOpciones();" data-toggle="modal" data-target="#form"><i class="fa fa-cog"></i></button>
                    <button class="btn btn-info" type="button" onclick="eraseClick();cargarTodasLasUnidades();"><i class="fa fa-spinner"></i></button>
                    <button class="btn btn-info" type="button" onclick="consultarEnLinea();"><i class="fa fa-eye"></i></button>
                    <button class="btn btn-info" type="button" onclick="irEstadisticasContadorDiario();" title="Estadísticas contador diario"><i class="fa fa-bar-chart"></i></button>
                    <button class="btn btn-info" type="button" id="btn_notificaciones" onclick="toggleNotificaciones();" title="Notificaciones">
                        <i class="fa fa-bell"></i><span id="notif_badge" class="notif-badge" style="display:none;">0</span>
                    </button>
                </div>
              </div>
            </div>
            <input class="form-control" type="text" placeholder="Escriba una referencia..." id="address" name="address" style="margin-bottom:8px;" />
            <!-- MAPA -->
            <div id="poi-bar" style="display:none">
                <button class="poi-btn" data-type="police" data-icon="🚓">🚓 Policía</button>
                <button class="poi-btn" data-type="fire_station" data-icon="🚒">🚒 Bomberos</button>
                <button class="poi-btn" data-type="gas_station" data-icon="⛽">⛽ Gasolineras</button>
                <button class="poi-btn" data-type="hospital" data-icon="🏥">🏥 Hospitales</button>
            </div>

            <!-- Controles del mapa (se insertan en el mapa desde initMap) -->
            <div id="map-ctrl-derecha" class="map-ctrl" style="display:none;">
                <div class="map-dd" id="dd_opciones" style="display:none;">
                    <button type="button" class="map-dd-btn" title="Opciones"><i class="fa fa-sliders"></i></button>
                    <div class="map-dd-panel" id="panel_opciones"></div>
                </div>
                <div class="map-dd" id="dd_tipo_mapa">
                    <button type="button" class="map-dd-btn" id="btn_tipo_mapa" title="Tipo de mapa"><i class="fa fa-map"></i></button>
                    <div class="map-dd-panel">
                        <a href="#" class="map-dd-item" data-tipo="roadmap">Mapa</a>
                        <a href="#" class="map-dd-item" data-tipo="satellite">Satélite</a>
                        <a href="#" class="map-dd-item" data-tipo="OSM">OpenStreetMap</a>
                    </div>
                </div>
                <button type="button" class="map-dd-btn" id="btn_pantalla_completa" title="Pantalla completa"><i class="fa fa-expand"></i></button>
            </div>
            <div id="map-ctrl-zoom" class="map-zoom" style="display:none;">
                <button type="button" id="zoom_mas" title="Acercar">+</button>
                <button type="button" id="zoom_menos" title="Alejar">&minus;</button>
            </div>

            <div id="map-wrap" style="position:relative;">
            <div id="map" style="width:100%; height:calc(100vh - 140px); border:1px solid #ccc; position:relative; z-index:1;"></div>

            <!-- Panel lateral de notificaciones (se abre con la campana) -->
            <div id="notif-drawer" aria-hidden="true">
              <div class="notif-drawer-head">
                <span class="notif-drawer-title"><i class="fa fa-bell"></i> Notificaciones <span class="notif-sin-leer" id="notif_sin_leer"></span></span>
                <span>
                  <button type="button" class="btn btn-link btn-xs" onclick="marcarNotificacionesLeidas();" title="Quitar el resaltado de los avisos nuevos">Marcar todo como leído</button>
                  <button type="button" class="notif-drawer-cerrar" onclick="cerrarNotificaciones();" title="Cerrar (Esc)">&times;</button>
                </span>
              </div>
              <div class="notif-drawer-filtro">
                <div class="checkbox">
                  <label for="uSeleccionar"><input onchange="seleccionarTodos(this.checked);" type="checkbox" id="uSeleccionar"/> <span>Todas las unidades</span></label>
                </div>
                <div class="form-group">
                  <select class="form-control" id="uNotificaciones" data-placeholder="Seleccione una o varias unidades..." multiple></select>
                </div>
              </div>
              <div class="notif-drawer-body">
                <div id="notificaciones-vacio">Sin notificaciones</div>
                <ul id="notificaciones"></ul>
              </div>
            </div>
            </div><!-- /#map-wrap -->

            <!-- OVERLAY -->
            <div id="map-overlay" 
                style="position:absolute; top:0; left:0; width:100%; height:calc(100vh - 85px); pointer-events:none; z-index:9999;">

            <label id="lbl_hora_mapa" 
                style="position:absolute; top:70px; right:10px; font-size:13px; 
                        color:white; background:rgba(0,0,0,0.7); ">
            </label>

            <!-- Velocímetro (abajo izquierda) -->
            <div id="velocimetro-container"
                style="position:absolute; bottom:77px; left:20px; width:160px; height:160px; 
                        display:flex; align-items:center; justify-content:center; z-index:10000;">
                <canvas id="velocimetro" width="160" height="160" style="pointer-events:none;"></canvas>
            </div>

            </div>
            
          </div>
        </div>
      </div>
    </div>
  </div>
</div>


<div class="modal fade" id="commandModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Consola de comandos</h4>
      </div>
      <div class="modal-body">
        <input type="hidden"  name="latitudc" id="latitudc"  />
        <input type="hidden"  name="longitudc" id="longitudc" />

        <div class="row">
            <div class="col-lg-12">
                
                <div class="form-group">
                    <label for="commandImei">IMEI</label>
                    <input type="text" readonly name="commandImei" id="commandImei" class="form-control" />
                </div>
                <div class="form-group">
                    <label for="commandMessage">Comando</label>
                    <textarea id="commandMessage" name="commandMessage" class="form-control" rows="3" placeholder="Ingrese el comando a enviar..."></textarea>
                </div>
                 <div class="form-group">
                    <label for="responseMessage">Respuesta</label>
                    <textarea id="responseMessage" name="responseMessage" class="form-control" rows="3" placeholder="Respuesta recibida..."></textarea>
                </div>
                <div class="form-group text-center">
                    <button id="btnEnviar" type="button" class="btn btn-primary" style="margin-bottom: 15px;">
                        <i class="fa fa-paper-plane"></i> Enviar comando
                    </button>
                </div>
                 <div class="btn-group btn-group-justified" role="group" aria-label="Comandos">
                    <a id="btnApagar" class="btn btn-danger" role="button">
                        <i class="fa fa-lock"></i> Bloquear Vehículo
                    </a>
                    <a id="btnEncender" class="btn btn-warning" role="button">
                        <i class="fa fa-unlock"></i> Desbloquear Vehículo
                    </a>
                    <a id="btnReset" class="btn btn-success" role="button">
                        <i class="fa fa-refresh"></i> Reset
                    </a>
                </div>

                <div class="btn-group btn-group-justified">

                    <a id="btnCompartir" class="btn btn-info">
                        <i class="fa fa-map-marker"></i>
                        Compartir Ubicación
                    </a>

                    <a id="btnFoto" class="btn btn-primary">
                        <i class="fa fa-camera"></i>
                        Foto
                    </a>
                    <a id="btnPUbicacion" class="btn btn-success">
                        <i class="fa fa-globe"></i>
                        Petición Ubicación
                    </a>

                </div>

            </div>
        </div>
      </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-default" data-dismiss="modal">
        <i class="fa fa-times"></i> Cerrar
      </button>
    </div>
    </div>
  </div>
</div>


<div class="modal fade" id="logsModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true" style="color: #fff;">&times;</span>
          </button>
          <h4 class="modal-title" id="logsModallLabel">
            <i class="fa fa-list-alt"></i> Logs de tramas
          </h4>
        </div>
        <div class="modal-body" style="background: #f7f7f7;">
          <div class="row mb-3">
            <div class="col-md-9 col-sm-12">
              <input type="text" id="logsContent" name="logsContent" class="form-control" placeholder="Buscar contenido..." />
            </div>
            <div class="col-md-3 col-sm-12">
              <button onclick="getLogsTramas()" type="button" id="btnBuscarLogs" class="btn btn-success btn-block">
                <i class="fa fa-search"></i> Buscar
              </button>
            </div>
          </div>
          <div class="row">
            <div class="col-lg-12">
              <textarea disabled id="logsTramas" name="logsTramas" class="form-control" rows="25" style="background: #222; color: #b9f1c0; font-family: monospace; resize: vertical;"></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer" style="background: #f1f1f1;">
          <button type="button" class="btn btn-default" data-dismiss="modal">
            <i class="fa fa-times"></i> Cerrar
          </button>
        </div>
      </div>
    </div>
  </div>
@if(Auth::user()->tipo_usuario->valor == 1)
<!-- Tramas de una unidad (botón "Tramas" del listado, solo Distribuidor) -->
<div class="modal fade" id="modal-tramas-unidad" tabindex="-1" role="dialog" aria-labelledby="modalTramasUnidadLabel">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
            <span aria-hidden="true" style="color: #fff;">&times;</span>
          </button>
          <h4 class="modal-title" id="modalTramasUnidadLabel">
            <i class="fa fa-list-alt"></i> Tramas de <strong id="tramas-unidad-nombre"></strong> <small id="tramas-unidad-imei" style="color:#fff"></small>
          </h4>
        </div>
        <div class="modal-body" style="background: #f7f7f7;">
          <form id="form-tramas-unidad" class="row">
            <div class="form-group col-md-3 col-sm-6">
              <label for="tramas-unidad-desde">Desde</label>
              <input type="datetime-local" id="tramas-unidad-desde" class="form-control" required />
            </div>
            <div class="form-group col-md-3 col-sm-6">
              <label for="tramas-unidad-hasta">Hasta</label>
              <input type="datetime-local" id="tramas-unidad-hasta" class="form-control" required />
            </div>
            <div class="form-group col-md-6 col-sm-12">
              <label for="tramas-unidad-tipo">Tipo de trama</label>
              <select id="tramas-unidad-tipo" class="form-control">
                <option value="">Todas</option>
                @foreach(\App\Services\TramasUnidadService::TIPOS as $__tipoTrama => $__nombreTrama)
                  <option value="{{ $__tipoTrama }}">{{ $__nombreTrama }}</option>
                @endforeach
              </select>
            </div>
            <div class="form-group col-md-9 col-sm-12">
              <input type="text" id="tramas-unidad-contenido" class="form-control" maxlength="200" placeholder="Buscar contenido..." autocomplete="off" />
            </div>
            <div class="form-group col-md-3 col-sm-12">
              <button type="submit" class="btn btn-success btn-block"><i class="fa fa-search"></i> Buscar</button>
            </div>
          </form>
          <div id="tramas-unidad-estado" class="text-muted" style="margin-bottom:6px" aria-live="polite"></div>
          <textarea readonly id="tramas-unidad-lista" class="form-control" rows="20" aria-label="Tramas" style="background: #222; color: #b9f1c0; font-family: monospace; resize: vertical;"></textarea>
        </div>
        <div class="modal-footer" style="background: #f1f1f1;">
          <button type="button" class="btn btn-success pull-left" id="btn-tramas-unidad-excel" disabled title="Exporta todas las tramas de la búsqueda, no solo las cargadas"><i class="fa fa-file-excel-o"></i> Exportar a Excel</button>
          <button type="button" class="btn btn-info" id="btn-tramas-unidad-mas" style="display:none"><i class="fa fa-plus"></i> Cargar más antiguas</button>
          <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button>
        </div>
      </div>
    </div>
</div>
@endif
<!-- Unidad de respaldo: vincular / desvincular (se abre con la letra R del listado) -->
<div class="modal fade" id="modal-respaldo" tabindex="-1" role="dialog" aria-labelledby="modalRespaldoLabel">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header bg-primary text-white">
          <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
            <span aria-hidden="true" style="color: #fff;">&times;</span>
          </button>
          <h4 class="modal-title" id="modalRespaldoLabel">
            <span class="respaldo-r respaldo-r-titulo">R</span> Unidad de respaldo <strong id="respaldo-descripcion"></strong>
          </h4>
        </div>
        <div class="modal-body">
          <div id="respaldo-cargando" class="text-center text-muted"><i class="fa fa-spinner fa-spin"></i> Cargando...</div>

          <div id="respaldo-libre" style="display:none">
            <p>Seleccione la unidad cuyo equipo GPS está dañado. Mientras estén vinculadas, todo lo que envíe el GPS de esta unidad de respaldo (posición, recorridos, contadores, alertas) se guardará como si fuera de la unidad seleccionada.</p>
            <div class="form-group">
              <label for="respaldo-unidad">Vincular con la unidad</label>
              <input type="text" id="respaldo-buscar" class="form-control" placeholder="Buscar por disco o placa..." autocomplete="off" />
              <select id="respaldo-unidad" class="form-control" size="8" style="margin-top:6px"></select>
              <span class="help-block" id="respaldo-sin-unidades" style="display:none">No hay unidades disponibles para vincular.</span>
            </div>
          </div>

          <div id="respaldo-vinculada" style="display:none">
            <div class="alert alert-info" style="margin-bottom:0">
              <i class="fa fa-link"></i> Vinculada a la unidad <strong id="respaldo-vinculada-a"></strong>.<br/>
              Los datos del GPS de esta unidad de respaldo se están guardando como los de <strong class="respaldo-vinculada-a-txt"></strong>.
              Al desvincular, cada unidad vuelve a guardar los datos de su propio GPS.
            </div>
          </div>

          <div id="respaldo-mensaje" class="alert alert-danger" style="display:none; margin-top:10px; margin-bottom:0"></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal"><i class="fa fa-times"></i> Cerrar</button>
          <button type="button" class="btn btn-danger" id="btn-respaldo-desvincular" style="display:none" onclick="desvincularRespaldo()"><i class="fa fa-chain-broken"></i> Desvincular</button>
          <button type="button" class="btn btn-primary" id="btn-respaldo-vincular" style="display:none" onclick="vincularRespaldo()"><i class="fa fa-link"></i> Vincular</button>
        </div>
      </div>
    </div>
</div>
<!-- Modal -->
<div class="modal fade" id="form" tabindex="-1" role="dialog" aria-labelledby="modalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="modalLabel">Opciones del reproductor</h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <div class="form-group" id="div-unidades-reproductor">
                            <label>Unidad</label>
                            <select  class="form-control" name="unidad_reproductor" id="unidad_reproductor">
                            </select>
                        </div>
                       <!-- <div class="form-group" id="div-rutas-reproductor">
                            <label>Ruta</label>
                            <select class="form-control" name="ruta_reproductor" id="ruta_reproductor">
                            </select>
                        </div>-->
                        <div class="form-group" id="div-velocidad-reproductor">
                            <label>Velocidad de reproducción</label>
                            <select class="form-control" name="velocidad_reproductor" id="velocidad_reproductor">
                                <option value="L">Lento</option>
                                <option value="N">Normal</option>
                                <option value="R">Rápido</option>
                                <option value="MR">Muy rápido</option>
                            </select>
                        </div>
                        <div class="form-group" id="div-velocidad-reproductor">
                            <label>Auto-centrado</label><br/>
                            <input name="autocentrado"  id="autocentrado_si" type="radio" value="si"/>Si
                            <input name="autocentrado"  id="autocentrado_no" type="radio" value="no" checked/>No
                        </div>
                        <div class="form-group">
                            <label for="evento">Evento</label>
                            <select name="evento" id="evento" class="form-control">
                                <option disabled>Seleccione un evento...</option>
                                <option selected value="T">Todos</option>
                                <option value="GTFRI">Normal (GV300)</option>
                                <option value="GPRMC">Normal (MT2500)</option>
                                <option value="GTGEO">Puntos de control</option>
                                <option value="GTDIS">Puertas</option>
                                <option value="GTSOS">Pánico</option>
                                <option value="GTIGF">Desconexion Dispositivo</option>
                                <option value="GTIGN">Conexion Dispositivo</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-lg-6 col-md-6 col-sm-12">
                        <div class="form-group" id="div-fecha-consulta-reproductor">
                            <label>Fecha de consulta</label>
                            <select class="form-control" name="fecha_consulta_reproductor" id="fecha_consulta_reproductor" onchange="cambioFechas(this.value);">
                                <option value="P">Personalizado</option>
                                <option value="H">Hoy</option>
                                <option value="A">Ayer</option>
                            </select>
                        </div>
                        <div class="form-group" id="div-fecha-inicio-reproductor">
                            <label>Desde</label>
                            <input name="fecha_inicio" autocomplete="off" autocorrect="off" id="fecha_inicio" class="form-control" type="text" />
                        </div>
                        <div class="form-group" id="div-fecha-fin-reproductor">
                            <label>Hasta</label>
                            <input name="fecha_fin" autocomplete="off" autocorrect="off" id="fecha_fin" class="form-control" type="text" />
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
               <button type="button" class="btn btn-primary" data-dismiss="modal"><i class="fa fa-check"></i> Aceptar</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bitacoraModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
        <h4 class="modal-title" id="myModalLabel">Bitacoras</h4>
      </div>
      <div class="modal-body">
        <div class="row">
            <div class="col-lg-12" >
                <div style="max-height:350px;" class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Unidad</th>
                                <th>Descripción</th>
                                <th>Fecha Inicio</th>
                                <th>Tipo</th>
                                <th>Usuario Creador</th>
                                <th>Usuario Modificador </th>
                            </tr>
                        </thead>
                        <tbody id="tbody_bitacora">
                            <tr>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@include('partials.estadisticas-contador-modal')

<div id="ts-toast-container" aria-live="polite" aria-atomic="true"></div>
@endsection

@section('scripts')
<script src="js/speedometer.js"></script>
<script>
let SSE_CONNECTED = false;

@php
    $__hv2Tipo = Auth::user()->tipo_usuario->valor;
    $__hv2Permitidas = null;
    if ($__hv2Tipo == 4 || $__hv2Tipo == 5) {
        $__hv2Permitidas = [];
        $__up = Auth::user()->unidades_pertenecientes;
        if (!empty($__up)) {
            foreach ((array) $__up as $__oid) {
                $__hv2Permitidas[(string) $__oid] = true;
            }
        }
    }
@endphp
// Tipos 4 y 5: igual que getUnidades en store — solo unidades_pertenecientes (SSE va por toda la coop).
// null = sin restricción por usuario (tipos 1–3). Objeto = debe estar en la lista para procesar SSE.
// json_encode: Laravel 5.3 no incluye la directiva Blade @json (5.5+).
var UNIDADES_PERMITIDAS_SSE = {!! json_encode($__hv2Permitidas) !!};

// IDs de unidades devueltas por /historicos cuando hay ruta(s) seleccionada(s).
// null = sin filtro de ruta (pero sigue aplicando UNIDADES_PERMITIDAS_SSE si aplica). Objeto = intersección con ruta.
var unidadesIdsRutaActual = null;

function normalizarUnidadId(uid) {
    if (uid === undefined || uid === null) return null;
    if (typeof uid === 'string' || typeof uid === 'number') {
        var s0 = String(uid).trim();
        return s0 !== '' ? s0 : null;
    }
    if (typeof uid === 'object') {
        if (uid.$oid != null) return String(uid.$oid);
        if (uid._id != null) return normalizarUnidadId(uid._id);
        if (uid.id != null) {
            if (typeof uid.id === 'string' || typeof uid.id === 'number') {
                var s1 = String(uid.id).trim();
                if (s1 !== '') return s1;
            }
            // BSON ObjectId serializado: { id: { type: 'Buffer', data: [...] } }
            if (uid.id && uid.id.data && Array.isArray(uid.id.data)) {
                var hex = uid.id.data.map(function (b) {
                    return ('0' + (b & 0xff).toString(16)).slice(-2);
                }).join('');
                if (hex) return hex;
            }
        }
    }
    var s = String(uid).trim();
    if (s === '' || s === '[object Object]') return null;
    return s;
}

function unidadPerteneceAFiltroRutaActual(uid) {
    var s = normalizarUnidadId(uid);
    if (!s) return false;
    if (UNIDADES_PERMITIDAS_SSE !== null && !UNIDADES_PERMITIDAS_SSE[s]) {
        return false;
    }
    if (unidadesIdsRutaActual === null) return true;
    return !!unidadesIdsRutaActual[s];
}

// =========================
// CONTADOR DIARIO (cooperativas con "Ocultar contador diario": solo se muestra el total)
// =========================
var OCULTAR_CONTADOR_DIARIO = {{ \App\Cooperativa::ocultaContadorDiario(isset($__hv2CoopGrupos) ? $__hv2CoopGrupos : null) ? 'true' : 'false' }};
function sufijoContadorDiario(valor) {
    return OCULTAR_CONTADOR_DIARIO ? '' : ' | ' + valor;
}

// =========================
// CONTADORES EN VIVO (SSE `unidad.contador`)
// =========================
// El parser publica `unidad.contador` justo al guardar una trama de contador (GTDAT, GTDTT RSC,
// GTDTT DGT): es el valor vigente de cada sensor. Las tramas de posición (unidad.updated,
// unidad.location, unidad.power) copian contadores leídos de la BD que pueden ser anteriores, así
// que, dentro del mismo día, no se acepta un diario menor al último recibido por `unidad.contador`.
var PARES_CONTADOR_SENSOR = [
    ['contador_total', 'contador_diario'],
    ['contador_total_sensor_2', 'contador_diario_sensor_2'],
    ['contador_total_sensor_3', 'contador_diario_sensor_3']
];
/** uid -> { dia: 'YYYY-MM-DD' (Ecuador), valores: { campo: número } } */
var contadoresVivos = {};

/** Fecha de hoy en Ecuador (UTC-5 fijo), igual que el corte diario del servidor. */
function diaContadoresHoy() {
    return new Date(Date.now() - 5 * 60 * 60 * 1000).toISOString().slice(0, 10);
}

/** Estado de contadores en vivo de hoy para la unidad; los de otro día se descartan. */
function contadoresVivosHoy(uid, crear) {
    if (!uid) return null;
    var hoy = diaContadoresHoy();
    var st = contadoresVivos[uid];
    if (st && st.dia !== hoy) {
        delete contadoresVivos[uid];
        st = null;
    }
    if (!st && crear) {
        st = { dia: hoy, valores: {} };
        contadoresVivos[uid] = st;
    }
    return st || null;
}

function numeroContadorValido(v) {
    if (v === undefined || v === null || v === '') return null;
    var n = Number(v);
    return isNaN(n) ? null : n;
}

/**
 * Evita que un payload con contadores anteriores haga retroceder lo ya recibido por
 * `unidad.contador` hoy. Si el payload no trae un sensor, lo completa con el valor en vivo.
 * Si trae un diario igual o mayor, lo acepta y lo guarda como el más reciente.
 */
function protegerContadoresVivos(unidad) {
    if (!unidad) return;
    var st = contadoresVivosHoy(normalizarUnidadId(unidad._id || unidad.unidad_id), false);
    if (!st) return;
    PARES_CONTADOR_SENSOR.forEach(function (par) {
        var kT = par[0], kD = par[1];
        var vivoD = st.valores[kD];
        if (vivoD === undefined) return;
        var entranteD = numeroContadorValido(unidad[kD]);
        if (entranteD === null || entranteD < vivoD) {
            unidad[kD] = vivoD;
            if (st.valores[kT] !== undefined) unidad[kT] = st.valores[kT];
        } else {
            st.valores[kD] = entranteD;
            var entranteT = numeroContadorValido(unidad[kT]);
            if (entranteT !== null) st.valores[kT] = entranteT;
        }
    });
}

/** Contador de pasajeros de la lista (sensor 1: total | diario) con id para actualizarlo en vivo. */
function htmlContadorUnidadLi(uid, total, diario) {
    return '<span class="unidad-contador-disp" id="contador_' + uid + '">' + total + sufijoContadorDiario(diario) + '</span>';
}

/** Valor de un contador para la ventana del marcador (vacío: 0 en el sensor 1, '-' en el 2 y 3). */
function textoContadorPopup(campo, valor) {
    var n = numeroContadorValido(valor);
    if (n !== null) return String(n);
    return (campo === 'contador_total' || campo === 'contador_diario') ? '0' : '-';
}

function htmlContadorPopup(uid, campo, valor) {
    return '<span class="popup-contador" data-uid="' + uid + '" data-campo="' + campo + '">' + textoContadorPopup(campo, valor) + '</span>';
}

/** Modelos de la unidad que guarda el front: icono de la lista (#i{id}) y fila (#{id}). */
function modelosUnidadFront(uid) {
    return [document.getElementById('i' + uid), document.getElementById(uid)]
        .filter(function (el) { return el && el.currentU; })
        .map(function (el) { return el.currentU; });
}

/** Valor vigente de un contador: el en vivo de hoy o, si no hay, el del modelo del front. */
function valorContadorActual(uid, campo) {
    var st = contadoresVivosHoy(uid, false);
    if (st && st.valores[campo] !== undefined) return st.valores[campo];
    var modelos = modelosUnidadFront(uid);
    for (var i = 0; i < modelos.length; i++) {
        if (numeroContadorValido(modelos[i][campo]) !== null) return modelos[i][campo];
    }
    return null;
}

/** Actualiza los contadores visibles en la ventana del marcador de la unidad (si está abierta). */
function refrescarContadoresPopup(uid) {
    if (!uid) return;
    document.querySelectorAll('.popup-contador[data-uid="' + uid + '"]').forEach(function (el) {
        var campo = el.getAttribute('data-campo');
        el.textContent = textoContadorPopup(campo, valorContadorActual(uid, campo));
    });
}

/** Aplica un evento `unidad.contador`: estado en vivo, modelos del front, lista y ventana. */
function aplicarEventoContador(uid, data) {
    var vals = {};
    PARES_CONTADOR_SENSOR.forEach(function (par) {
        par.forEach(function (campo) {
            var n = numeroContadorValido(data[campo]);
            if (n !== null) vals[campo] = n;
        });
    });
    if (!Object.keys(vals).length) return;

    var st = contadoresVivosHoy(uid, true);
    Object.assign(st.valores, vals);

    // Modelos guardados (los usa la ventana al hacer clic y los merges de otros eventos).
    modelosUnidadFront(uid).forEach(function (m) { Object.assign(m, vals); });
    var li = document.getElementById(uid);
    if (li && li._pending_update) Object.assign(li._pending_update, vals);

    // Lista: solo el número de pasajeros, sin reconstruir la fila.
    var span = document.getElementById('contador_' + uid);
    if (span) {
        var total = numeroContadorValido(valorContadorActual(uid, 'contador_total'));
        var diario = numeroContadorValido(valorContadorActual(uid, 'contador_diario'));
        span.textContent = (total === null ? 0 : total) + sufijoContadorDiario(diario === null ? 0 : diario);
    }

    refrescarContadoresPopup(uid);
}

/**
 * Aplica los contadores leídos de la BD. Gana la BD salvo que en memoria haya un diario mayor
 * del mismo día (una trama que llegó por SSE después de la lectura): el diario no retrocede.
 */
function aplicarContadoresBD(uid, datos) {
    if (!uid || !datos) return;
    var st = contadoresVivosHoy(uid, false);
    var vals = {};
    PARES_CONTADOR_SENSOR.forEach(function (par) {
        var kT = par[0], kD = par[1];
        var bdD = numeroContadorValido(datos[kD]);
        var vivoD = st ? st.valores[kD] : undefined;
        if (bdD !== null && vivoD !== undefined && vivoD > bdD) return;
        if (bdD !== null) vals[kD] = bdD;
        if (numeroContadorValido(datos[kT]) !== null) vals[kT] = datos[kT];
    });
    aplicarEventoContador(uid, vals);
}

/** Trae de la BD los contadores actuales de las unidades de la lista y los pinta. */
function refrescarContadoresDesdeServidor() {
    var ids = [];
    document.querySelectorAll('#ul_unidades li').forEach(function (li) {
        if (li.id) ids.push(li.id);
    });
    if (!ids.length) return;
    $.post('/historico/unidades-contadores', { unidad_ids: ids }, function (resp) {
        if (!resp) return;
        Object.keys(resp).forEach(function (uid) {
            try { aplicarContadoresBD(normalizarUnidadId(uid), resp[uid]); } catch (e) {}
        });
    }, 'json');
}

// =========================
// GRUPOS DE UNIDADES (cooperativas con "Organizar unidades por grupos")
// =========================
// null = la cooperativa no maneja grupos (lista plana, sin filtro).
// Si no: [{ id, nombre, descripcion, color, unidades: [ids] }] en orden de visualización.
var GRUPOS_HOME = {!! json_encode(isset($__gruposHome) ? $__gruposHome : null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
var SIN_GRUPO = '__sin_grupo__';
var grupoPorUnidad = {};        // unidad_id -> grupo_id
var gruposPorId = {};           // grupo_id -> grupo
var gruposFiltro = null;        // null = todos; objeto { grupo_id: true } con los elegidos
var gruposColapsados = {};      // grupo_id -> true (solo la lista; el mapa no cambia)
(function () {
    if (!GRUPOS_HOME) return;
    GRUPOS_HOME.forEach(function (g) {
        gruposPorId[g.id] = g;
        (g.unidades || []).forEach(function (uid) { grupoPorUnidad[String(uid)] = g.id; });
    });
    gruposPorId[SIN_GRUPO] = { id: SIN_GRUPO, nombre: 'Sin grupo', descripcion: '', color: '#9E9E9E' };
})();

// Unidades de respaldo: siempre al final del listado (con grupos, en su propia sección).
var RESPALDO_GRUPO = '__respaldo__';
var unidadesRespaldo = {};      // unidad_id -> true
gruposPorId[RESPALDO_GRUPO] = { id: RESPALDO_GRUPO, nombre: 'Unidades de respaldo', descripcion: '', color: '#2A62BC' };

function grupoDeUnidad(uid) {
    if (unidadesRespaldo[String(uid)]) return RESPALDO_GRUPO;
    return grupoPorUnidad[String(uid)] || SIN_GRUPO;
}

function unidadEnGrupoFiltro(uid) {
    if (!GRUPOS_HOME || gruposFiltro === null) return true;
    return !!gruposFiltro[grupoDeUnidad(normalizarUnidadId(uid))];
}

function escHtmlGrupo(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
}

// Reordena #ul_unidades en secciones por grupo (orden del grupo; "Sin grupo" al final) con un
// encabezado por sección. Los encabezados son <div> (no <li>) para que el código que recorre
// '#ul_unidades li' siga viendo solo unidades.
function agruparListaUnidades() {
    if (!GRUPOS_HOME) return;
    var ul = document.getElementById('ul_unidades');
    if (!ul) return;
    var viejos = ul.querySelectorAll('.grupo-header');
    for (var k = 0; k < viejos.length; k++) viejos[k].parentNode.removeChild(viejos[k]);

    var porGrupo = {};
    var hijos = Array.prototype.slice.call(ul.children);
    hijos.forEach(function (li) {
        if (li.tagName !== 'LI' || !li.id) return;
        var gid = grupoDeUnidad(li.id);
        (porGrupo[gid] = porGrupo[gid] || []).push(li);
    });

    GRUPOS_HOME.map(function (g) { return g.id; }).concat([SIN_GRUPO, RESPALDO_GRUPO]).forEach(function (gid) {
        var items = porGrupo[gid];
        if (!items || !items.length) return;
        var g = gruposPorId[gid];
        var h = document.createElement('div');
        h.className = 'grupo-header' + (gruposColapsados[gid] ? ' colapsado' : '');
        h.setAttribute('data-grupo', gid);
        h.style.borderLeftColor = g.color;
        h.title = g.descripcion ? g.descripcion : '';
        h.innerHTML = '<i class="fa fa-chevron-down grupo-chevron"></i> ' +
            '<span class="grupo-dot" style="background:' + escHtmlGrupo(g.color) + '"></span>' +
            '<span class="grupo-nombre">' + escHtmlGrupo(g.nombre) + '</span> ' +
            '<button type="button" class="grupo-ver"></button>' +
            '<span class="badge grupo-cant">' + items.length + '</span>';
        pintarBotonVerGrupo(h, gid);
        ul.appendChild(h);
        items.forEach(function (li) {
            li.setAttribute('data-grupo', gid);
            li.classList.toggle('grupo-colapsado', !!gruposColapsados[gid]);
            ul.appendChild(li);
        });
    });
    actualizarConteoGrupos();
}

// Cantidad de unidades visibles (respeta la búsqueda) en el encabezado de cada grupo.
function actualizarConteoGrupos() {
    if (!GRUPOS_HOME) return;
    var ul = document.getElementById('ul_unidades');
    if (!ul) return;
    var headers = ul.querySelectorAll('.grupo-header');
    for (var i = 0; i < headers.length; i++) {
        var gid = headers[i].getAttribute('data-grupo');
        var lis = ul.querySelectorAll('li[data-grupo="' + gid + '"]');
        var n = 0;
        for (var j = 0; j < lis.length; j++) if (lis[j].style.display !== 'none') n++;
        var b = headers[i].querySelector('.grupo-cant');
        if (b) b.textContent = String(n);
        headers[i].style.display = n ? '' : 'none';
    }
}

function toggleGrupoLista(gid) {
    gruposColapsados[gid] = !gruposColapsados[gid];
    var ul = document.getElementById('ul_unidades');
    var h = ul.querySelector('.grupo-header[data-grupo="' + gid + '"]');
    if (h) h.classList.toggle('colapsado', !!gruposColapsados[gid]);
    var lis = ul.querySelectorAll('li[data-grupo="' + gid + '"]');
    for (var i = 0; i < lis.length; i++) lis[i].classList.toggle('grupo-colapsado', !!gruposColapsados[gid]);
}

$(document).on('click', '#ul_unidades .grupo-header', function () {
    toggleGrupoLista(this.getAttribute('data-grupo'));
});

// Botón "ver" (ojo) de cada grupo: los grupos presionados son los únicos que se muestran en el
// mapa; sin ninguno presionado se muestran todas las unidades. La lista no cambia.
function pintarBotonVerGrupo(header, gid) {
    var btn = header.querySelector('.grupo-ver');
    if (!btn) return;
    var hayActivos = gruposFiltro !== null;
    var activo = hayActivos && !!gruposFiltro[gid];
    btn.classList.toggle('activo', activo);
    header.classList.toggle('fuera-mapa', hayActivos && !activo);
    btn.innerHTML = '<i class="fa ' + (hayActivos && !activo ? 'fa-eye-slash' : 'fa-eye') + '"></i>';
    btn.title = activo ? 'Mostrando este grupo en el mapa (clic para quitarlo)'
        : 'Ver solo este grupo en el mapa';
}

function toggleVerGrupo(gid) {
    var sel = gruposFiltro || {};
    if (sel[gid]) delete sel[gid];
    else sel[gid] = true;
    gruposFiltro = Object.keys(sel).length ? sel : null;

    var headers = document.querySelectorAll('#ul_unidades .grupo-header');
    for (var i = 0; i < headers.length; i++)
        pintarBotonVerGrupo(headers[i], headers[i].getAttribute('data-grupo'));

    for (var j = 0; j < array_marcador.length; j++)
        array_marcador[j].setMap(null);
    array_marcador = [];
    // Durante la reproducción setUnidadesOnMap no recarga (y dejaría el "cargando" abierto)
    setUnidadesOnMap('', !estaReproduciendo);
}

$(document).on('click', '#ul_unidades .grupo-header .grupo-ver', function (e) {
    e.stopPropagation(); // no colapsar la sección
    toggleVerGrupo(this.parentNode.getAttribute('data-grupo'));
});

// =========================
// UNIDADES DE RESPALDO
// =========================
// Letra R al inicio de la fila de una unidad de respaldo (vacía si no lo es). Rellena = vinculada.
function htmlRespaldoLi(u) {
    if (!u || u.respaldo !== true) return '';
    var vinc = u.vinculada_a ? (u.vinculada_a_descripcion || '') : '';
    var tip = vinc ? ('Respaldo vinculado a ' + vinc + ' (clic para desvincular)') : 'Unidad de respaldo (clic para vincular)';
    return '<span class="respaldo-r-wrap"><span class="respaldo-r' + (vinc ? ' vinculada' : '') + '" title="' + escHtmlGrupo(tip) + '"' +
        ' onclick="event.stopPropagation(); abrirModalRespaldo(\'' + escHtmlGrupo(String(u._id)) + '\');">R' +
        (vinc ? ' &rarr; ' + escHtmlGrupo(vinc) : '') + '</span>&nbsp;</span>';
}

// Botón "Tramas" de la fila (solo Distribuidor; vacío para el resto).
function htmlBotonTramasLi(u) {
    @if(Auth::user()->tipo_usuario->valor == 1)
    return '&nbsp;&nbsp;<button type="button" class="btn btn-info btn-xs btn-tramas-unidad" title="Ver tramas de esta unidad"' +
        ' data-id="' + escHtmlGrupo(String(u._id)) + '" data-nombre="' + escHtmlGrupo(String(u.descripcion || '')) + '">' +
        '<i class="fa fa-table"></i> Tramas</button>';
    @else
    return '';
    @endif
}

// Marca la fila como respaldo y la deja al final del listado (o en la sección de respaldo).
function ubicarFilaRespaldo(li, u) {
    if (!li || !u) return;
    var uid = String(li.id);
    var es = u.respaldo === true;
    var antes = !!unidadesRespaldo[uid];
    if (es) unidadesRespaldo[uid] = true; else delete unidadesRespaldo[uid];
    li.classList.toggle('unidad-respaldo', es);
    if (GRUPOS_HOME) {
        if (es !== antes) agruparListaUnidades();
        return;
    }
    var ul = document.getElementById('ul_unidades');
    if (!ul) return;
    var sig = li.nextElementSibling;
    if (es && sig && !sig.classList.contains('unidad-respaldo')) {
        ul.appendChild(li);
    } else if (!es && antes) {
        // Dejó de ser respaldo: vuelve antes de las de respaldo
        var primeraResp = ul.querySelector('li.unidad-respaldo');
        if (primeraResp) ul.insertBefore(li, primeraResp);
    }
}

var respaldoActual = null;      // { _id, descripcion, vinculada_a, ... } en el modal
var respaldoVinculables = [];

function csrfTokenHome() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) return meta.getAttribute('content');
    var inp = document.querySelector('input[name="_token"]');
    return inp ? inp.value : '';
}

function mensajeRespaldo(txt) {
    var m = document.getElementById('respaldo-mensaje');
    m.style.display = txt ? '' : 'none';
    m.textContent = txt || '';
}

function abrirModalRespaldo(uid) {
    respaldoActual = null;
    respaldoVinculables = [];
    mensajeRespaldo('');
    $('#respaldo-cargando').show();
    $('#respaldo-libre, #respaldo-vinculada, #btn-respaldo-vincular, #btn-respaldo-desvincular').hide();
    var cuModal = obtenerCurrentUContador(document.getElementById(uid));
    $('#respaldo-descripcion').text(cuModal ? (cuModal.descripcion || '') : '');
    $('#modal-respaldo').modal('show');

    $.get('{{ url('/unidades') }}/' + encodeURIComponent(uid) + '/respaldo', function (data) {
        respaldoActual = data.unidad;
        respaldoVinculables = data.vinculables || [];
        $('#respaldo-cargando').hide();
        $('#respaldo-descripcion').text(respaldoActual.descripcion || '');
        // El estado del servidor manda: corrige la fila si estaba desactualizada
        actualizarFilaRespaldo(respaldoActual);
        if (!respaldoActual.respaldo) {
            mensajeRespaldo('La unidad ya no está marcada como unidad de respaldo.');
        } else if (respaldoActual.vinculada_a) {
            $('#respaldo-vinculada-a, .respaldo-vinculada-a-txt').text(respaldoActual.vinculada_a_descripcion || '');
            $('#respaldo-vinculada, #btn-respaldo-desvincular').show();
        } else {
            $('#respaldo-buscar').val('');
            pintarVinculables('');
            $('#respaldo-libre, #btn-respaldo-vincular').show();
            setTimeout(function () { $('#respaldo-buscar').focus(); }, 300);
        }
    }, 'json').fail(function () {
        $('#respaldo-cargando').hide();
        mensajeRespaldo('No se pudo cargar la unidad de respaldo. Intente de nuevo.');
    });
}

function pintarVinculables(filtro) {
    var sel = document.getElementById('respaldo-unidad');
    var previo = sel.value;
    var f = String(filtro || '').trim().toLowerCase();
    sel.innerHTML = '';
    respaldoVinculables.forEach(function (u) {
        var txt = (u.descripcion || '') + (u.placa ? ' - ' + u.placa : '');
        if (f && txt.toLowerCase().indexOf(f) === -1) return;
        var o = document.createElement('option');
        o.value = u._id;
        o.textContent = txt;
        sel.appendChild(o);
    });
    if (previo) sel.value = previo;
    if (!sel.value && sel.options.length === 1) sel.selectedIndex = 0;
    $('#respaldo-sin-unidades').toggle(respaldoVinculables.length === 0);
}

$(document).on('input', '#respaldo-buscar', function () { pintarVinculables(this.value); });
$(document).on('dblclick', '#respaldo-unidad option', function () { vincularRespaldo(); });
$(document).on('keydown', '#respaldo-buscar', function (e) {
    if (e.keyCode === 13) { e.preventDefault(); vincularRespaldo(); }
});

function postRespaldo(accion, datos, boton) {
    if (!respaldoActual) return;
    mensajeRespaldo('');
    var $b = $(boton).prop('disabled', true);
    datos._token = csrfTokenHome();
    $.post('{{ url('/unidades') }}/' + encodeURIComponent(respaldoActual._id) + '/respaldo/' + accion, datos, function (r) {
        $b.prop('disabled', false);
        if (r.error) { mensajeRespaldo(r.message || 'No se pudo completar la acción.'); return; }
        $('#modal-respaldo').modal('hide');
        if (typeof toastr !== 'undefined') toastr.success(r.message);
        // Refresca la fila de la R con el estado nuevo
        $.get('{{ url('/unidades') }}/' + encodeURIComponent(respaldoActual._id) + '/respaldo', function (d) {
            actualizarFilaRespaldo(d.unidad);
        }, 'json');
    }, 'json').fail(function () {
        $b.prop('disabled', false);
        mensajeRespaldo('No se pudo completar la acción. Intente de nuevo.');
    });
}

function vincularRespaldo() {
    var sel = document.getElementById('respaldo-unidad');
    if (!sel || !sel.value) { mensajeRespaldo('Seleccione la unidad a vincular.'); return; }
    var nombre = sel.options[sel.selectedIndex].textContent;
    if (!confirm('¿Vincular la unidad de respaldo ' + (respaldoActual.descripcion || '') + ' con ' + nombre + '?\n\n' +
        'Los datos de su GPS se guardarán como los de ' + nombre + ' hasta que la desvincule.')) return;
    postRespaldo('vincular', { unidad: sel.value }, '#btn-respaldo-vincular');
}

function desvincularRespaldo() {
    if (!confirm('¿Desvincular la unidad de respaldo ' + (respaldoActual.descripcion || '') + ' de ' +
        (respaldoActual.vinculada_a_descripcion || '') + '?\n\nCada unidad volverá a guardar los datos de su propio GPS.')) return;
    postRespaldo('desvincular', {}, '#btn-respaldo-desvincular');
}

// Actualiza la R de la fila (y los datos guardados de la fila) con el estado del vínculo.
function actualizarFilaRespaldo(u) {
    if (!u || !u._id) return;
    var li = document.getElementById(String(u._id));
    if (!li) return;
    // Los datos de la fila están en el ícono ('i' + id) tras la carga y en el li tras un update
    var cu = obtenerCurrentUContador(li) || {};
    [cu, li.currentU].forEach(function (x) {
        if (!x) return;
        x.respaldo = u.respaldo;
        x.vinculada_a = u.vinculada_a || null;
        x.vinculada_a_descripcion = u.vinculada_a_descripcion || null;
    });
    var wrap = li.querySelector('.respaldo-r-wrap');
    var html = htmlRespaldoLi(Object.assign({}, cu, { _id: u._id }));
    if (wrap) {
        if (html) wrap.outerHTML = html; else wrap.parentNode.removeChild(wrap);
    } else if (html) {
        li.insertAdjacentHTML('afterbegin', html);
    }
    ubicarFilaRespaldo(li, cu);
}

function iniciarSSEGlobal() {
    if (SSE_CONNECTED) return;
    SSE_CONNECTED = true;

    @if(isset($id_coop))
        conectarSSE('{{ $id_coop }}');
    @elseif(Auth::user()->tipo_usuario->valor==2 
        || Auth::user()->tipo_usuario->valor==3 
        || Auth::user()->tipo_usuario->valor==4 
        || Auth::user()->tipo_usuario->valor==5)
        conectarSSE('{{ Auth::user()->cooperativa->_id }}');
    @endif
}

// ⚡ Conectar SSE apenas el DOM esté listo
document.addEventListener('DOMContentLoaded', () => {
    iniciarSSEGlobal();
});
</script>
<script>
// =========================
// ÍCONOS POR TIPO DE UNIDAD (listado lateral y mapa)
// =========================
// tipo_unidad_id -> { icono_lista_url, icono_mapa_url } (solo tipos con algún ícono)
var ICONOS_TIPOS_UNIDAD = {!! json_encode((object) (isset($iconos_tipos_unidad) ? $iconos_tipos_unidad : []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!};
var tipoUnidadPorUnidad = {};   // unidad_id -> tipo_unidad_id (los payloads SSE pueden no traerlo)
var iconosListaEstado = {};     // icono_lista_url -> 'cargando' | 'ok' | 'error'
var iconosListaMascara = {};    // icono_lista_url -> data URL de la silueta (para pintarla con el color de estado)

function registrarTipoDeUnidad(unidad) {
    if (!unidad) return null;
    var uid = unidad._id || unidad.unidad_id;
    if (!uid) return null;
    uid = String(uid);
    if (unidad.tipo_unidad_id) tipoUnidadPorUnidad[uid] = String(unidad.tipo_unidad_id);
    return uid;
}

function getIconosTipoDeUnidad(uid) {
    var tipo = tipoUnidadPorUnidad[String(uid)];
    return (tipo && ICONOS_TIPOS_UNIDAD.hasOwnProperty(tipo)) ? ICONOS_TIPOS_UNIDAD[tipo] : null;
}

// el: el <i class="fa fa-bus"> del listado. Se conserva el elemento (id, clase fa-bus y color
// los usa otro código); la clase icono-tipo-lista oculta el glifo y muestra la silueta de la
// imagen pintada con el color de estado (currentColor). Mientras se genera la silueta se ve el bus.
function aplicarIconoListaUnidad(el, unidad) {
    var uid = registrarTipoDeUnidad(unidad);
    if (!el || !uid) return;
    var iconos = getIconosTipoDeUnidad(uid);
    var url = (iconos && iconos.icono_lista_url) ? iconos.icono_lista_url : null;
    if (url && iconosListaEstado[url] !== 'error') {
        el.setAttribute('data-icono-lista', url);
        if (iconosListaMascara[url])
            mostrarMascaraIconoLista(el, iconosListaMascara[url]);
        else
            precargarIconoLista(url);
    } else {
        quitarIconoLista(el);
    }
}

function mostrarMascaraIconoLista(el, mascara) {
    el.classList.add('icono-tipo-lista');
    el.style.setProperty('--icono-lista', 'url("' + mascara + '")');
}

function quitarIconoLista(el) {
    el.classList.remove('icono-tipo-lista');
    el.style.removeProperty('--icono-lista');
    el.removeAttribute('data-icono-lista');
}

function elementosConIconoLista(url) {
    var res = [];
    var els = document.querySelectorAll('[data-icono-lista]');
    for (var i = 0; i < els.length; i++)
        if (els[i].getAttribute('data-icono-lista') === url) res.push(els[i]);
    return res;
}

// Genera una silueta (PNG con transparencia) a partir de la imagen subida: el color de fondo,
// tomado de las esquinas, se vuelve transparente y el resto queda opaco. Así una imagen con fondo
// blanco (u otro color sólido) se puede pintar con el color de estado sin verse como un cuadrado.
function generarMascaraIconoLista(img) {
    var tam = 64;
    var canvas = document.createElement('canvas');
    canvas.width = tam;
    canvas.height = tam;
    var ctx = canvas.getContext('2d');
    var escala = Math.min(tam / img.naturalWidth, tam / img.naturalHeight);
    var w = img.naturalWidth * escala, h = img.naturalHeight * escala;
    ctx.drawImage(img, (tam - w) / 2, (tam - h) / 2, w, h);

    var datos = ctx.getImageData(0, 0, tam, tam);   // lanza excepción si la imagen es de otro origen
    var p = datos.data;

    // Color de fondo: promedio de las esquinas opacas del ÁREA OPACA de la imagen
    // (1 px hacia adentro para no caer en el borde antialiasado). No se usan las esquinas
    // del rectángulo dibujado: al subir el ícono, GD lo guarda como cuadrado con bandas
    // transparentes (si no era cuadrado) y un borde semitransparente, así que esas esquinas
    // caían fuera del fondo real y una imagen con fondo blanco quedaba como un cuadrado lleno.
    var ox0 = tam, oy0 = tam, ox1 = -1, oy1 = -1;
    for (var oy = 0; oy < tam; oy++) {
        for (var ox = 0; ox < tam; ox++) {
            if (p[(oy * tam + ox) * 4 + 3] > 200) {
                if (ox < ox0) ox0 = ox;
                if (ox > ox1) ox1 = ox;
                if (oy < oy0) oy0 = oy;
                if (oy > oy1) oy1 = oy;
            }
        }
    }
    var esquinas = [];
    if (ox1 >= 0) {
        var x0 = Math.min(ox1, ox0 + 1), y0 = Math.min(oy1, oy0 + 1);
        var x1 = Math.max(ox0, ox1 - 1), y1 = Math.max(oy0, oy1 - 1);
        esquinas = [[x0, y0], [x1, y0], [x0, y1], [x1, y1]];
    }
    var fr = 0, fg = 0, fb = 0, n = 0;
    esquinas.forEach(function (c) {
        var k = (c[1] * tam + c[0]) * 4;
        if (p[k + 3] > 200) { fr += p[k]; fg += p[k + 1]; fb += p[k + 2]; n++; }
    });
    var hayFondo = n >= 3;
    if (hayFondo) { fr /= n; fg /= n; fb /= n; }

    for (var i = 0; i < p.length; i += 4) {
        var alfa = p[i + 3];
        if (hayFondo) {
            // Distancia al color de fondo: hasta 40 => transparente, desde 120 => opaco (borde suave).
            var dr = p[i] - fr, dg = p[i + 1] - fg, db = p[i + 2] - fb;
            var dist = Math.sqrt(dr * dr + dg * dg + db * db);
            var factor = Math.max(0, Math.min(1, (dist - 40) / 80));
            alfa = Math.round(alfa * factor);
        }
        p[i] = 0; p[i + 1] = 0; p[i + 2] = 0;
        p[i + 3] = alfa;
    }
    ctx.putImageData(datos, 0, 0);

    // Recorta al contenido visible para que el margen de la imagen no achique la silueta.
    var minX = tam, minY = tam, maxX = -1, maxY = -1;
    for (var y = 0; y < tam; y++) {
        for (var x = 0; x < tam; x++) {
            if (p[(y * tam + x) * 4 + 3] > 20) {
                if (x < minX) minX = x;
                if (x > maxX) maxX = x;
                if (y < minY) minY = y;
                if (y > maxY) maxY = y;
            }
        }
    }
    if (maxX < 0) return canvas.toDataURL('image/png');
    var bw = maxX - minX + 1, bh = maxY - minY + 1;
    var recorte = document.createElement('canvas');
    recorte.width = tam;
    recorte.height = tam;
    var esc2 = Math.min(tam / bw, tam / bh);
    var rw = bw * esc2, rh = bh * esc2;
    recorte.getContext('2d').drawImage(canvas, minX, minY, bw, bh, (tam - rw) / 2, (tam - rh) / 2, rw, rh);
    return recorte.toDataURL('image/png');
}

// Carga la imagen una vez por URL y genera su silueta. Si falla, queda el ícono de bus.
function precargarIconoLista(url) {
    if (iconosListaEstado[url]) return;
    iconosListaEstado[url] = 'cargando';
    var img = new Image();
    img.onload = function () {
        var mascara;
        try {
            mascara = generarMascaraIconoLista(img);
        } catch (e) {
            mascara = url;   // sin acceso a los píxeles: se usa la imagen tal cual como máscara
        }
        iconosListaMascara[url] = mascara;
        iconosListaEstado[url] = 'ok';
        elementosConIconoLista(url).forEach(function (el) { mostrarMascaraIconoLista(el, mascara); });
    };
    img.onerror = function () {
        iconosListaEstado[url] = 'error';
        elementosConIconoLista(url).forEach(quitarIconoLista);
    };
    img.src = url;
}

let ws = null;
// Ajustes horarios para fechas que vienen del servidor:
// Según HistoricoController: fecha_gps => restar 10 horas, fecha (servidor) => restar 5 horas
const GPS_HOUR_OFFSET = -5; // restar 10 horas a fecha_gps
const SERVER_HOUR_OFFSET = -5; // restar 5 horas a fecha (servidor)

let sse = null;

// Meta cache: stores { data: {...}, ts: <ms> } per unidad id
var unidadesMetaCache = {};
const META_TTL_MS = 30000; // 30s cache TTL for batch refresh
// ensure we only fetch server meta once per unidad when SSE first arrives
var unidadesMetaFetchedOnce = {};

/** Una lectura de #ruta; misma lógica que antes en fetch y en refresh (evita duplicar try/catch). */
function getRutaSelectSnapshot() {
    try {
        var rv = $('#ruta').val();
        var ids = [];
        if ($.isArray(rv)) {
            ids = rv.filter(function (v) {
                return v != null && String(v).trim() !== '';
            });
        } else if (rv != null && rv !== '' && String(rv).trim() !== '') {
            ids = [rv];
        }
        var hay = ids.length > 0;
        return {
            hay: hay,
            rutas_ids: hay ? ids : null
        };
    } catch (e) {
        return { hay: false, rutas_ids: null };
    }
}

/** Equivalente a Object.keys(meta).some(...) para el objeto meta fijo de SSE (sin alloc de keys). */
function metaTieneCamposVisibles(meta) {
    return !!(meta && (
        (meta.ruta_actual && meta.ruta_actual !== '') ||
        (meta.ruta_fecha && meta.ruta_fecha !== '') ||
        (meta.ruta_conductor && meta.ruta_conductor !== '') ||
        (meta.ruta_hora_fin && meta.ruta_hora_fin !== '') ||
        (meta.tipo_bitacora && meta.tipo_bitacora !== '') ||
        (meta.bitacora && meta.bitacora !== '') ||
        (meta.numvuelta != null)
    ));
}

/** Badge de vuelta: numvuelta > 0. Se muestra también sin ruta_actual (p. ej. ya cerró despachos del día y aún no hay otro P). */
function htmlBadgeNumVuelta(n, rutaActual) {
    var v = parseInt(n, 10);
    if (!isFinite(v) || v <= 0) return '';
    var r = rutaActual != null ? String(rutaActual).trim() : '';
    var title = 'Vuelta ' + v ;
    return '<span class="homev2-num-vuelta" title="' + title + '" style="display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;min-width:13px;height:13px;padding:0 3px;margin-right:2px;border-radius:999px;background:#1565C0;color:#fff;font-size:8px;font-weight:400;line-height:13px;vertical-align:middle;">' + v + '</span>';
}

/** Badge contador de aperturas puerta delantera PR (contpdabierta > 0). */
function htmlBadgeContPdAbierta(n) {
    var v = parseInt(n, 10);
    if (!isFinite(v) || v <= 0) return '';
    var title = 'Aperturas puerta PR: ' + v;
    return '<span class="homev2-cont-pd-abierta" title="' + title + '" style="display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;min-width:13px;height:13px;padding:0 3px;margin-right:2px;border-radius:999px;background:#E65100;color:#fff;font-size:8px;font-weight:400;line-height:13px;vertical-align:middle;">' + v + '</span>';
}

/** Conductor en lista: primera palabra + espacio + solo la primera letra de la segunda (resto de palabras se omiten). */
function formatRutaConductorDisplay(rc) {
    if (rc == null || rc === '') return '';
    var s = String(rc).trim();
    if (!s) return '';
    var arr = s.split(/\s+/).filter(function (w) { return w.length > 0; });
    if (arr.length === 0) return '';
    if (arr.length === 1) return arr[0];
    var ini = arr[1].charAt(0);
    return ini ? (arr[0] + ' ' + ini) : arr[0];
}

function applyMetaToLi(uid, meta, source) {
    try {
        var li = document.getElementById(uid);
        if (!li) return;
        if (!li.currentU) li.currentU = {};

        // Ruta de despacho: meta batch (/unidades-meta) siempre trae ruta_* (vacíos si el despacho ya no está P)
        if (source !== 'sse' && Object.prototype.hasOwnProperty.call(meta, 'ruta_actual')) {
            li.currentU.ruta_actual = meta.ruta_actual != null ? String(meta.ruta_actual) : '';
            li.currentU.ruta_fecha = meta.ruta_fecha != null ? String(meta.ruta_fecha) : '';
            li.currentU.ruta_conductor = formatRutaConductorDisplay(meta.ruta_conductor != null ? String(meta.ruta_conductor) : '');
            li.currentU.ruta_hora_fin = meta.ruta_hora_fin != null ? String(meta.ruta_hora_fin) : '';
            try {
                var _icR = document.getElementById('i' + uid);
                if (_icR && _icR.currentU) {
                    _icR.currentU.ruta_actual = li.currentU.ruta_actual;
                    _icR.currentU.ruta_fecha = li.currentU.ruta_fecha;
                    _icR.currentU.ruta_conductor = li.currentU.ruta_conductor;
                    _icR.currentU.ruta_hora_fin = li.currentU.ruta_hora_fin;
                }
            } catch (eR) {}
        } else if (meta.ruta_actual && meta.ruta_actual !== '') {
            if (!li.currentU.ruta_actual || li.currentU.ruta_actual === '' || source === 'sse') {
                li.currentU.ruta_actual = meta.ruta_actual;
                li.currentU.ruta_fecha = meta.ruta_fecha || li.currentU.ruta_fecha;
                li.currentU.ruta_conductor = formatRutaConductorDisplay(meta.ruta_conductor || li.currentU.ruta_conductor || '');
                li.currentU.ruta_hora_fin = meta.ruta_hora_fin || li.currentU.ruta_hora_fin;
            }
        }

        if (source !== 'sse' && meta.numvuelta != null) {
            var _nvMeta = parseInt(meta.numvuelta, 10);
            li.currentU.numvuelta = (isFinite(_nvMeta) && _nvMeta >= 0) ? _nvMeta : 0;
            try {
                var _icNv = document.getElementById('i' + uid);
                if (_icNv && _icNv.currentU) {
                    _icNv.currentU.numvuelta = li.currentU.numvuelta;
                }
            } catch (eNv) {}
        }

        // Other meta (tipo_bitacora / bitacora): update when provided
        if (meta.tipo_bitacora && meta.tipo_bitacora !== '') {
            li.currentU.tipo_bitacora = meta.tipo_bitacora;
        }
        if (meta.bitacora && meta.bitacora !== '') {
            li.currentU.bitacora = meta.bitacora;
        }

        // ignicionf: persist into currentU and inject/update icon surgically without a full re-render.
        // This is the authoritative value from the DB on initial load (or periodic refresh).
        // Only update if the meta provides it AND there is no more-recent SSE value already applied.
        if (meta.ignicionf === 'on' || meta.ignicionf === 'off') {
            // Never overwrite an ignicionf that arrived via a live SSE event (unidad.ignicion).
            // We detect that by checking li._ignicion_from_sse flag set in the SSE listener.
            if (!li._ignicion_from_sse) {
                li.currentU.ignicionf = meta.ignicionf;
                // Inject or replace the ignicion icon in the LI
                try {
                    var _iconId  = 'ignicion_' + uid;
                    var _iconEl  = document.getElementById(_iconId);
                    var _iconHtml = (meta.ignicionf === 'on')
                        ? '<i id="' + _iconId + '" class="fa fa-dot-circle-o" title="IG ON"  style="color:green; pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;'
                        : '<i id="' + _iconId + '" class="fa fa-dot-circle-o" title="IG OFF" style="color:red;   pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;';
                    if (_iconEl) {
                        var _tmp = document.createElement('span');
                        _tmp.innerHTML = _iconHtml;
                        _iconEl.parentNode.replaceChild(_tmp.firstChild, _iconEl);
                    } else {
                        var _tmp2 = document.createElement('span');
                        _tmp2.innerHTML = _iconHtml;
                        var _busEl = li.querySelector('.fa-bus');
                        if (_busEl) {
                            _busEl.parentNode.insertBefore(_tmp2.firstChild, _busEl);
                        } else {
                            li.insertBefore(_tmp2.firstChild, li.firstChild);
                        }
                    }
                } catch(e) {}
            }
        }

        // mark where meta came from and timestamp
        li._meta_from_sse = (source === 'sse');
        li._meta_ts = Date.now();

        // puerta delantera PR: meta batch (/unidades-meta) — solo cronómetro, sin re-render de la fila
        if (source !== 'sse') {
            if (meta.puerta_delanterapr) {
                li.currentU.puerta_delanterapr = meta.puerta_delanterapr;
            }
            if (meta.fecha_puerta_abierta_delanterapr) {
                li.currentU.fecha_puerta_abierta_delanterapr = meta.fecha_puerta_abierta_delanterapr;
            }
            if (meta.fecha_puerta_cerrada_delanterapr) {
                li.currentU.fecha_puerta_cerrada_delanterapr = meta.fecha_puerta_cerrada_delanterapr;
            }
            if (meta.contpdabierta != null) {
                var _cpaMeta = parseInt(meta.contpdabierta, 10);
                li.currentU.contpdabierta = (isFinite(_cpaMeta) && _cpaMeta >= 0) ? _cpaMeta : 0;
            }
            try {
                syncPuertaDelanteraprCronometroLi(li, {
                    _id: uid,
                    puerta_delanterapr: li.currentU.puerta_delanterapr,
                    fecha_puerta_abierta_delanterapr: li.currentU.fecha_puerta_abierta_delanterapr,
                    fecha_puerta_cerrada_delanterapr: li.currentU.fecha_puerta_cerrada_delanterapr
                });
            } catch (ePuertaMeta) {}
        }

        // tiempo_power / bolt_activo: aplicar desde meta batch (getUnidadesMeta)
        // Misma lógica que ruta_actual: se guarda en currentU para que updateUnidadInList
        // lo lea directamente, igual que lee ruta_actual desde currentU.
        if (source !== 'sse' && meta.bolt_activo !== undefined) {
            var _tpMeta  = (meta.tiempo_power != null) ? parseFloat(meta.tiempo_power) : 0;
            var _tpuMeta = (meta.tiempo_power_update != null) ? meta.tiempo_power_update : null;

            // Aplicar si:
            //  a) currentU no tiene tiempo_power aún (recarga de página / primera carga)
            //  b) bolt_activo es false → el servidor dice que ya expiró, siempre limpiar
            var _noTienePower = !li.currentU.tiempo_power || !li.currentU.tiempo_power_update;
            var _debeApagar   = !meta.bolt_activo;
            if (_noTienePower || _debeApagar) {
                // Guardar en currentU exactamente igual que ruta_actual
                li.currentU.tiempo_power        = _tpMeta;
                li.currentU.tiempo_power_update = _tpuMeta;
                // Mantener también en el LI para el timer periódico (60s)
                li._tiempo_power        = _tpMeta;
                li._tiempo_power_update = _tpuMeta ? new Date(_tpuMeta) : null;
                li._is_power_blink      = !!meta.bolt_activo;
            }
        }

        // tiempo_voltaje / voltaje_activo: parpadeo del valor voltaje por 24h (11,10,9,8)
        if (source !== 'sse' && meta.voltaje_activo !== undefined) {
            var _tvMeta  = (meta.tiempo_voltaje != null) ? parseFloat(meta.tiempo_voltaje) : 0;
            var _tvuMeta = (meta.tiempo_voltaje_update != null) ? meta.tiempo_voltaje_update : null;

            var _noTieneVoltaje = !li.currentU.tiempo_voltaje || !li.currentU.tiempo_voltaje_update;
            var _debeApagarV    = !meta.voltaje_activo;
            if (_noTieneVoltaje || _debeApagarV) {
                li.currentU.tiempo_voltaje        = _tvMeta;
                li.currentU.tiempo_voltaje_update = _tvuMeta;
                li._tiempo_voltaje        = _tvMeta;
                li._tiempo_voltaje_update = _tvuMeta ? new Date(_tvuMeta) : null;
                li._is_voltaje_blink      = !!meta.voltaje_activo;
            }
        }

        updateUnidadInList(li.currentU);
    } catch (e) {
        console.warn('applyMetaToLi failed', e);
    }
}

function fetchUnidadesMeta(ids) {
    return new Promise((resolve) => {
        if (!ids || ids.length === 0) return resolve({});

        var payload = { unidad_ids: ids };

        // Adjuntar rutas seleccionadas solo si hay alguna elegida
        var snap = getRutaSelectSnapshot();
        if (snap.hay && snap.rutas_ids) {
            payload.rutas_ids = snap.rutas_ids;
            var coopEl = document.getElementById('cooperativa');
            if (coopEl && coopEl.value) {
                payload.cooperativa_id = coopEl.value;
            }
        }

        $.post('/historico/unidades-meta', payload, function (data) {
            resolve(data || {});
        }, 'json').fail(function () {
            resolve({});
        });
    });
}

function refreshVisibleUnidadesMeta() {
    try {
        var lis = document.querySelectorAll('#ul_unidades li');
        var len = lis.length;
        var now = Date.now();
        var toFetch = [];
        var i, li, uid, cache;
        for (i = 0; i < len; i++) {
            li = lis[i];
            uid = li.id;
            cache = unidadesMetaCache[uid];
            if (!cache || (now - cache.ts) > META_TTL_MS) {
                toFetch.push(uid);
            }
        }

        if (toFetch.length === 0) return;

        fetchUnidadesMeta(toFetch).then(function (resp) {
            // ── Filtrado por ruta usando unidades_activas_ruta ────────────────
            // Si hay ruta(s) seleccionada(s) y el servidor devolvió el listado,
            // actualizamos unidadesIdsRutaActual y eliminamos del DOM los LIs
            // de unidades cuyo despacho ya no está activo en esa ruta.
            var hayRuta = getRutaSelectSnapshot().hay;

            if (hayRuta && Array.isArray(resp.unidades_activas_ruta)) {
                var nuevoFiltro = {};
                var uar = resp.unidades_activas_ruta;
                var u, ulen = uar.length;
                for (u = 0; u < ulen; u++) {
                    nuevoFiltro[String(uar[u])] = true;
                }

                // Actualizar filtro SSE
                unidadesIdsRutaActual = nuevoFiltro;

                // Remover LIs (y marcadores) de unidades ya sin despacho activo
                for (i = 0; i < len; i++) {
                    li = lis[i];
                    if (!li.id || nuevoFiltro[String(li.id)]) continue;
                    try {
                        var marker = getMarcadorUnidad(li.id);
                        if (marker) marker.setMap(null);
                    } catch (e) {}
                    if (li.parentNode) li.parentNode.removeChild(li);
                }
            } else if (!hayRuta) {
                unidadesIdsRutaActual = null;
            }
            // ─────────────────────────────────────────────────────────────────

            // Aplicar meta individual a cada LI
            var keys = Object.keys(resp);
            var ki, m;
            for (ki = 0; ki < keys.length; ki++) {
                uid = keys[ki];
                if (uid === 'unidades_activas_ruta') continue;
                m = resp[uid];
                if (!m) continue;
                unidadesMetaCache[uid] = { data: m, ts: Date.now() };
                applyMetaToLi(uid, m, 'batch');
            }
        });
    } catch (e) {
        console.warn('refreshVisibleUnidadesMeta failed', e);
    }
}

// Refresco periódico del meta (ruta, bolt, etc.); el batch aplica ruta_* explícitas (vacías = sin despacho P)
setInterval(refreshVisibleUnidadesMeta, 20000);

function irEstadisticasContadorDiario() {
    var coopEl = document.getElementById('cooperativa');
    var coopId = (coopEl && coopEl.value) ? String(coopEl.value) : '';
    var ids = [];
    try {
        var lis = document.querySelectorAll('#ul_unidades li');
        var i;
        for (i = 0; i < lis.length; i++) {
            if (lis[i].id) ids.push(lis[i].id);
        }
    } catch (e) {}
    statsContextoHome = {
        cooperativa_id: coopId,
        unidades: ids
    };
    $('#estadisticasContadorModal').modal('show');
}

/**
 * En móviles / pestaña en segundo plano el navegador suspende timers y SSE.
 * Al volver al frente: invalidar meta y lanzar el POST al instante (sin esperas artificiales),
 * luego reconectar SSE en el mismo tick para no añadir ~1s de retraso percibido.
 */
var __homeV2PageWasHidden = false;
var __homeV2ResyncTimer = null;

function sincronizarUnidadesAlVolverAlFrente() {
    try {
        if (document.visibilityState !== 'visible') return;

        var _lisSync = document.querySelectorAll('#ul_unidades li');
        var _si, _slen = _lisSync.length;
        for (_si = 0; _si < _slen; _si++) {
            if (_lisSync[_si].id) delete unidadesMetaCache[_lisSync[_si].id];
        }

        /* 0) Si el SSE estuvo cerrado se perdieron tramas de contador: pedirlos a la BD (no bloquea) */
        if (typeof sse === 'undefined' || !sse) {
            try {
                refrescarContadoresDesdeServidor();
            } catch (e3) {}
        }

        /* 1) Pedir meta al servidor de inmediato (lo más visible para el usuario) */
        try {
            refreshVisibleUnidadesMeta();
        } catch (e2) {}

        /* 2) Reconectar SSE sin bloquear la petición anterior */
        try {
            if (typeof sse !== 'undefined' && sse) {
                sse.close();
                sse = null;
            }
            SSE_CONNECTED = false;
            if (typeof iniciarSSEGlobal === 'function') {
                iniciarSSEGlobal();
            }
        } catch (e) {
            console.warn('resync SSE', e);
        }
    } catch (e) {
        console.warn('sincronizarUnidadesAlVolverAlFrente', e);
    }
}

function programarResyncTrasSegundoPlano() {
    clearTimeout(__homeV2ResyncTimer);
    /* setTimeout(0): mismo ciclo de eventos tras visibilitychange, sin debounce de cientos de ms */
    __homeV2ResyncTimer = setTimeout(sincronizarUnidadesAlVolverAlFrente, 0);
}

// Pestaña oculta: tras un margen se cierra el SSE para no retener un proceso de Apache
// (el margen evita reconexiones al alternar pestañas rápido). Al volver,
// sincronizarUnidadesAlVolverAlFrente() refresca la meta y reconecta.
var SSE_CIERRE_OCULTA_MS = 30000;
var __sseCierreOcultaTimer = null;

function cerrarSSE() {
    clearTimeout(__sseReintentoTimer);
    __sseReintentoTimer = null;
    if (sse) {
        try { sse.close(); } catch (e) {}
        sse = null;
    }
    SSE_CONNECTED = false;
}

document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') {
        __homeV2PageWasHidden = true;
        clearTimeout(__sseCierreOcultaTimer);
        __sseCierreOcultaTimer = setTimeout(cerrarSSE, SSE_CIERRE_OCULTA_MS);
        return;
    }
    clearTimeout(__sseCierreOcultaTimer);
    __sseCierreOcultaTimer = null;
    if (document.visibilityState === 'visible' && __homeV2PageWasHidden) {
        programarResyncTrasSegundoPlano();
    }
});

// pagehide (no beforeunload, que impide la bfcache). Si la página vuelve desde la bfcache,
// el pageshow de abajo reconecta.
window.addEventListener('pagehide', function () {
    __homeV2PageWasHidden = true;
    cerrarSSE();
});

window.addEventListener('pageshow', function (ev) {
    if (ev.persisted && __homeV2PageWasHidden) {
        programarResyncTrasSegundoPlano();
    }
});

// Timer periódico: cada 60 s verifica si algún bolt con tiempo_power activo ya expiró
// y detiene el parpadeo automáticamente. Igual para tiempo_voltaje.
setInterval(function () {
    var _lisBolt = document.querySelectorAll('#ul_unidades li');
    var _bi, _blen = _lisBolt.length;
    for (_bi = 0; _bi < _blen; _bi++) {
        var _li = _lisBolt[_bi];
        if (_li._is_power_blink) {
            if (!_li._tiempo_power_update || !_li._tiempo_power) {
                _li._is_power_blink = false;
                var _boltOff = _li.querySelector('.fa-bolt');
                if (_boltOff) _boltOff.classList.remove('bolt-power-blink');
            } else {
                var _horasRest = _li._tiempo_power - ((Date.now() - new Date(_li._tiempo_power_update).getTime()) / 3600000);
                if (_horasRest <= 0) {
                    _li._is_power_blink = false;
                    var _boltEl = _li.querySelector('.fa-bolt');
                    if (_boltEl) _boltEl.classList.remove('bolt-power-blink');
                }
            }
        }
        if (_li._is_voltaje_blink) {
            if (!_li._tiempo_voltaje_update || !_li._tiempo_voltaje) {
                _li._is_voltaje_blink = false;
                var _voltOff = _li.querySelector('.unidad-voltaje-disp');
                if (_voltOff) _voltOff.classList.remove('voltaje-alerta-blink');
            } else {
                var _horasRestV = _li._tiempo_voltaje - ((Date.now() - new Date(_li._tiempo_voltaje_update).getTime()) / 3600000);
                if (_horasRestV <= 0) {
                    _li._is_voltaje_blink = false;
                    var _voltEl = _li.querySelector('.unidad-voltaje-disp');
                    if (_voltEl) _voltEl.classList.remove('voltaje-alerta-blink');
                }
            }
        }
    }
}, 60000);

// Cronómetro puerta delantera PR: incrementa cada segundo según fecha abierta/cerrada
setInterval(tickPuertaDelanteraprCronometros, 1000);

/**
 * Activa o desactiva el parpadeo del fa-map-marker en el LI de una unidad.
 * isBuff=true  → agrega .marker-buff-blink al ícono y marca li._is_buff=true
 * isBuff=false → remueve la clase y marca li._is_buff=false
 */
function setBuffBlink(uid, isBuff) {
    try {
        const sid = normalizarUnidadId(uid);
        if (!sid) return;
        const li = document.getElementById(sid);
        if (!li) return;
        li._is_buff = !!isBuff;
        const markerEl = document.getElementById('g' + sid);
        if (!markerEl) return;
        if (isBuff) {
            markerEl.classList.add('marker-buff-blink');
        } else {
            markerEl.classList.remove('marker-buff-blink');
        }
    } catch (e) { /* silencioso */ }
}

/**
 * Durante play del reproductor (playing=true), el SSE no debe mover/actualizar marcadores en el mapa.
 * El listado lateral sigue actualizándose con updateUnidadInList en cada handler.
 */
function puedeActualizarMarcadorMapaPorSSE() {
    return typeof playing === 'undefined' || !playing;
}

/** Formato fecha_gps para toasts (mismo offset que el listado). */
function formatFechaGpsToast(fg) {
    const d = fechaGpsInstante(fg);
    if (!d) return '';
    const dAdj = new Date(d.getTime());
    dAdj.setHours(dAdj.getHours() + GPS_HOUR_OFFSET);
    return dAdj.toLocaleString('es-EC', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });
}

/**
 * Toast de alerta en esquina superior derecha (botón pánico, etc.).
 * fechaGps opcional; si el 3er argumento es número, se usa como duracionMs.
 */
function mostrarToastAlerta(titulo, mensaje, fechaGps, duracionMs) {
    const container = document.getElementById('ts-toast-container');
    if (!container) return;
    if (typeof fechaGps === 'number') {
        duracionMs = fechaGps;
        fechaGps = null;
    }
    const dur = (typeof duracionMs === 'number' && duracionMs > 0) ? duracionMs : 8000;
    const el = document.createElement('div');
    el.className = 'ts-toast';
    const titleEl = document.createElement('div');
    titleEl.className = 'ts-toast__title';
    titleEl.textContent = titulo || 'Alerta';
    const bodyEl = document.createElement('div');
    bodyEl.className = 'ts-toast__body';
    bodyEl.textContent = mensaje || '';
    el.appendChild(titleEl);
    el.appendChild(bodyEl);
    const fechaTxt = formatFechaGpsToast(fechaGps);
    if (fechaTxt) {
        const fechaEl = document.createElement('div');
        fechaEl.className = 'ts-toast__fecha';
        fechaEl.textContent = fechaTxt;
        el.appendChild(fechaEl);
    }
    container.appendChild(el);
    requestAnimationFrame(function () {
        el.classList.add('ts-toast--visible');
    });
    setTimeout(function () {
        el.classList.remove('ts-toast--visible');
        setTimeout(function () {
            if (el.parentNode) el.parentNode.removeChild(el);
        }, 300);
    }, dur);
}

var __sseReintentoTimer = null;
var __sseReintentoMs = 0;

// Solo cuando el EventSource quedó CLOSED (p. ej. 502/503 del proxy, el navegador ya no reintenta):
// reintento con espera creciente de 5 s a 60 s más jitter. No se reintenta con la pestaña oculta.
function programarReconexionSSE(coopId) {
    if (__sseReintentoTimer || document.visibilityState === 'hidden') return;
    __sseReintentoMs = Math.min(60000, __sseReintentoMs ? __sseReintentoMs * 2 : 5000);
    __sseReintentoTimer = setTimeout(function () {
        __sseReintentoTimer = null;
        conectarSSE(coopId);
    }, __sseReintentoMs + Math.floor(Math.random() * 2000));
}

function conectarSSE(coopId) {

    // Una sola conexión por pestaña: si hay una viva (OPEN o CONNECTING) se reutiliza; si no, se cierra.
    if (sse) {
        if (sse.readyState !== EventSource.CLOSED) {
            console.log('ℹ️ SSE ya conectado');
            return;
        }
        try { sse.close(); } catch (e) {}
        sse = null;
    }

    const url = `/sse?coop=${encodeURIComponent(String(coopId).trim())}`;
    console.log('🔌 Conectando SSE:', url);

    sse = new EventSource(url);
    const esActual = sse;

    sse.addEventListener('open', () => {
        console.log('🟢 SSE CONECTADO');
        __sseReintentoMs = 0;
    });

    sse.addEventListener('unidad.updated', (evt) => {
        try {
            const data = JSON.parse(evt.data);
            const uid = normalizarUnidadId(data && data._id ? data._id : (data ? data.unidad_id : null));
            if (!uid) return;
            data._id = uid;
            if (!unidadPerteneceAFiltroRutaActual(uid)) return;

            // Si es BUFF: solo parpadear, NO actualizar nada en el front
            if (data.is_buff) {
                setBuffBlink(uid, true);
                return;
            }

            // RESP: detener parpadeo (si estaba activo) y procesar normalmente
            setBuffBlink(uid, false);

            // Mapa: solo si no hay reproducción activa (lista se actualiza después igualmente).
            if (puedeActualizarMarcadorMapaPorSSE()) {
                actualizarUnidadRealtime(data);
            }

            // If the LI has an active temp lock (set by unidad.location), defer the list update
            const li = document.getElementById(uid);
            const now = Date.now();

            if (li && li._temp_lock_until && now < li._temp_lock_until) {
                // simply store latest pending update; removal of the icon will apply it
                try {
                    li._pending_update = data;
                } catch (e) { console.warn('failed to set pending update', e); }
                return;
            }

            // No lock: apply immediately (merge meta + update list)
            try {
                const meta = {
                    ruta_actual: data.ruta_actual || '',
                    ruta_fecha: data.ruta_fecha || '',
                    ruta_conductor: formatRutaConductorDisplay(data.ruta_conductor || ''),
                    ruta_hora_fin: data.ruta_hora_fin || '',
                    tipo_bitacora: data.tipo_bitacora || '',
                    bitacora: data.bitacora || ''
                };

                if (metaTieneCamposVisibles(meta)) {
                    unidadesMetaCache[uid] = { data: meta, ts: Date.now() };
                    applyMetaToLi(uid, meta, 'sse');
                }
                updateUnidadInList(data);

                if (!unidadesMetaFetchedOnce[uid]) {
                    unidadesMetaFetchedOnce[uid] = true;
                    fetchUnidadesMeta([uid]).then(function(resp) {
                        try {
                            var serverMeta = resp && resp[uid] ? resp[uid] : null;
                            if (serverMeta) {
                                unidadesMetaCache[uid] = { data: serverMeta, ts: Date.now() };
                                applyMetaToLi(uid, serverMeta, 'sse');
                            }
                        } catch (e) { console.warn('apply server meta after sse failed', e); }
                    }).catch(function(e){ /* ignore */ });
                }
            } catch (e) { console.warn('apply unidad.updated failed', e); }

        } catch (e) {
            console.error('❌ parse unidad.updated', e);
        }
    });

    sse.addEventListener('unidad.sentido.changed', (evt) => {
        try {
            const data = JSON.parse(evt.data);
            const uidSentido = normalizarUnidadId(data && data.unidad_id ? data.unidad_id : data._id);
            if (!uidSentido || !unidadPerteneceAFiltroRutaActual(uidSentido)) return;
            data.unidad_id = uidSentido;

            // Si es BUFF: solo parpadear, NO actualizar sentido ni lista
            if (data.is_buff) {
                setBuffBlink(data.unidad_id, true);
                return;
            }

            const li = document.getElementById(data.unidad_id);
            if (li && li.currentU) {
                setBuffBlink(data.unidad_id, false);
                li.currentU.sentido = data.nuevo_sentido;
                updateUnidadInList(li.currentU);
            }
            // Color de la flecha del marcador: verde IDA, azul RETORNO, rojo sin despacho.
            const mkSentido = getMarkerById(data.unidad_id);
            if (mkSentido) {
                mkSentido.sentido = data.nuevo_sentido;
                mkSentido.setIcon(iconoMarcadorUnidad(mkSentido.getTitle(), mkSentido.sentido, mkSentido.angulo));
            }
        } catch (e) {}
    });

    sse.addEventListener('unidad.alerta.puerta', (evt) => {
        try {
            const msg = JSON.parse(evt.data);
            const uidPuerta = normalizarUnidadId(msg && msg.unidad_id ? msg.unidad_id : msg._id);
            if (!uidPuerta || !unidadPerteneceAFiltroRutaActual(uidPuerta)) return;
            msg.unidad_id = uidPuerta;

            // BUFF: solo parpadear (igual que unidad.updated), sin exigir currentU
            if (msg.is_buff) {
                setBuffBlink(msg.unidad_id, true);
                return;
            }

            const li = document.getElementById(msg.unidad_id);
            if (!li || !li.currentU) return;

            setBuffBlink(msg.unidad_id, false);

            if (msg.puerta !== 'DELANTERAPR') return;

            li.currentU.puerta_delanterapr = msg.estado;
            if (msg.fecha) {
                if (msg.estado === 'PUERTA ABIERTA (DELANTERAPR)') {
                    li.currentU.fecha_puerta_abierta_delanterapr = msg.fecha;
                } else if (msg.estado === 'PUERTA CERRADA (DELANTERAPR)') {
                    li.currentU.fecha_puerta_cerrada_delanterapr = msg.fecha;
                }
            }
            if (msg.contpdabierta != null) {
                var _cpaSse = parseInt(msg.contpdabierta, 10);
                if (isFinite(_cpaSse) && _cpaSse >= 0) li.currentU.contpdabierta = _cpaSse;
            }
            updateUnidadInList(li.currentU);
        } catch (e) {}
    });

    sse.addEventListener('unidad.alerta.bpanico', (evt) => {
        try {
            const msg = JSON.parse(evt.data);
            const uid = normalizarUnidadId(msg && (msg.unidad_id || msg._id));
            if (!uid || !unidadPerteneceAFiltroRutaActual(uid)) return;
            if (msg.is_buff) return;

            const texto = String(msg.mensaje || 'Botón de pánico').trim();
            const fechaGps = msg.fecha_gps != null ? msg.fecha_gps : msg.fecha;
            mostrarToastAlerta('🚨 Botón de pánico', texto, fechaGps);

            setBuffBlink(uid, true);
            setTimeout(function () { setBuffBlink(uid, false); }, 12000);
        } catch (e) { console.warn('parse unidad.alerta.bpanico', e); }
    });

    sse.addEventListener('unidad.location', (evt) => {
        try {
            const msg = JSON.parse(evt.data);
            const _uidLoc = normalizarUnidadId(msg._id || msg.unidad_id);
            if (!_uidLoc || !unidadPerteneceAFiltroRutaActual(_uidLoc)) return;
            msg._id = _uidLoc;
            msg.unidad_id = _uidLoc;

            // BUFF: solo parpadear, sin tocar fecha, posición, lista ni marcador temporal
            if (msg.is_buff) { setBuffBlink(_uidLoc, true); return; }
            setBuffBlink(_uidLoc, false);

            if (puedeActualizarMarcadorMapaPorSSE()) {
                zoomUnidad=true;
                zoomUnidadID=msg._id || msg.unidad_id;
                map.setZoom(30);
                // 1) Place marker on map using existing helper
                try {
                    // actualizarUnidadRealtime already validates lat/lng and calls setMarcadorUnidad
                    actualizarUnidadRealtime(msg);
                } catch (e) { console.warn('failed to place marker from unidad.location', e); }
            }

            // 1b) Also update the LI so its displayed time (and other transient fields)
            // reflect the newest location immediately.
            try {
                updateUnidadInList(msg);
            } catch (e) { console.warn('failed to update LI from unidad.location', e); }

            // 2) Show temporary marker icon in the LI for 60 seconds and set a lock
            try {
                const uid = msg._id || msg.unidad_id;
                if (uid) {
                    const li = document.getElementById(uid);
                    if (li) {
                        // avoid duplicate temp markers
                        if (!li.querySelector('.temp-marker')) {
                            var markerEl = document.createElement('span');
                            markerEl.className = 'temp-marker fa fa-globe';
                            markerEl.style.color = '#FF4444';
                            markerEl.style.fontSize = '15px';
                            markerEl.style.marginRight = '6px';

                            // prepend marker to li content for visibility
                            li.insertBefore(markerEl, li.firstChild);

                            // set lock until timestamp (ms)
                            try { li._temp_lock_until = Date.now() + 60000; } catch (e) {}

                            // remove after 60s, clear lock and apply pending update if any
                            setTimeout(function () {
                                try {
                                    const t = li.querySelector('.temp-marker'); if (t) t.remove();
                                } catch (e) {}
                                try {
                                    // clear lock
                                    li._temp_lock_until = 0;
                                    // if there was a pending update received while locked, apply it now
                                    if (li._pending_update) {
                                        try {
                                            const pending = li._pending_update;
                                            li._pending_update = null;
                                            // apply same logic as unidad.updated immediate path
                                            const meta = {
                                                ruta_actual: pending.ruta_actual || '',
                                                ruta_fecha: pending.ruta_fecha || '',
                                                ruta_conductor: formatRutaConductorDisplay(pending.ruta_conductor || ''),
                                                ruta_hora_fin: pending.ruta_hora_fin || '',
                                                tipo_bitacora: pending.tipo_bitacora || '',
                                                bitacora: pending.bitacora || ''
                                            };
                                            if (metaTieneCamposVisibles(meta)) {
                                                unidadesMetaCache[pending._id] = { data: meta, ts: Date.now() };
                                                applyMetaToLi(pending._id, meta, 'sse');
                                            }
                                            updateUnidadInList(pending);
                                        } catch (e) { console.warn('apply pending update on unlock failed', e); }
                                    }
                                } catch (e) { console.warn('cleanup after temp marker failed', e); }
                            }, 60000);
                        }
                    }
                }
            } catch (e) { console.warn('failed to add temporary LI marker', e); }

        } catch (e) { console.warn('parse unidad.location', e); }
    });

    // ================== unidad.ignicion (GTIGN / GTIGF) ==================
    // Solo actualiza el icono de ignición. No toca mapa, no re-renderiza el LI completo.
    // El único origen de ignicionf es este evento SSE.
    sse.addEventListener('unidad.ignicion', (evt) => {
        try {
            const msg = JSON.parse(evt.data);
            const uid = normalizarUnidadId(msg && (msg._id || msg.unidad_id));
            if (!uid) return;
            if (!unidadPerteneceAFiltroRutaActual(uid)) return;
            msg._id = uid;

            // BUFF: solo parpadear el marcador (como unidad.updated)
            if (msg.is_buff) {
                setBuffBlink(uid, true);
                return;
            }
            setBuffBlink(uid, false);
            // Estado y acumulados del día para el popup del marcador (Encendido/Apagado Hoy).
            mergeEstadoDiaUnidad(uid, msg);

            const li = document.getElementById(uid);
            if (!li) return;

            // Mark that this unit's ignicionf was set by a live SSE event.
            // applyMetaToLi will not overwrite this with a stale DB value.
            li._ignicion_from_sse = true;

            // Persist into currentU so future full re-renders include the last known value
            if (li.currentU) {
                li.currentU.ignicionf = msg.ignicionf;
            }

            // Surgical icon swap — only replace the ignicion icon element
            const iconId = 'ignicion_' + uid;
            const iconEl = document.getElementById(iconId);
            const newHtml = (msg.ignicionf === 'on')
                ? '<i id="' + iconId + '" class="fa fa-dot-circle-o" title="IG ON"  style="color:green; pointer-events:none; cursor:default;"></i>&nbsp&nbsp'
                : '<i id="' + iconId + '" class="fa fa-dot-circle-o" title="IG OFF" style="color:red; pointer-events:none; cursor:default;"></i>&nbsp&nbsp';

            if (iconEl) {
                const tmp = document.createElement('span');
                tmp.innerHTML = newHtml;
                iconEl.parentNode.replaceChild(tmp.firstChild, iconEl);
            } else {
                // Icon not in DOM yet — insert before fa-bus so position is correct
                const tmp = document.createElement('span');
                tmp.innerHTML = newHtml;
                const busEl = li.querySelector('.fa-bus');
                if (busEl) {
                    busEl.parentNode.insertBefore(tmp.firstChild, busEl);
                } else {
                    li.insertBefore(tmp.firstChild, li.firstChild);
                }
            }

        } catch (e) { console.warn('parse unidad.ignicion', e); }
    });

    // ================== unidad.power (GTMPN / GTMPF) ==================
    // Cada GTMPN/GTMPF acumula 24h en tiempo_power (descontando tiempo transcurrido).
    // El bolt parpadea mientras queden horas restantes en tiempo_power.
    sse.addEventListener('unidad.power', (evt) => {
        try {
            const msg = JSON.parse(evt.data);
            const uid = normalizarUnidadId(msg && (msg._id || msg.unidad_id));
            if (!uid) return;
            if (!unidadPerteneceAFiltroRutaActual(uid)) return;
            msg._id = uid;
            // BUFF (evento atrasado): solo parpadear; no cambia power, fecha ni posición
            if (msg.is_buff) { setBuffBlink(uid, true); return; }
            setBuffBlink(uid, false);

            const li = document.getElementById(uid);
            if (!li) return;

            // Persistir en currentU y en las banderas del LI
            if (li.currentU) {
                li.currentU.power               = msg.power;
                li.currentU.tiempo_power        = msg.tiempo_power        != null ? msg.tiempo_power        : li.currentU.tiempo_power;
                li.currentU.tiempo_power_update = msg.tiempo_power_update != null ? msg.tiempo_power_update : li.currentU.tiempo_power_update;
                li.currentU.latitud             = msg.latitud   || li.currentU.latitud;
                li.currentU.longitud            = msg.longitud  || li.currentU.longitud;
                li.currentU.fecha_gps           = msg.fecha_gps || li.currentU.fecha_gps;
                li.currentU.fecha               = msg.fecha     || li.currentU.fecha;
                li.currentU.velocidad_actual    = msg.velocidad_actual != null ? msg.velocidad_actual : li.currentU.velocidad_actual;
                li.currentU.angulo              = msg.angulo    != null ? msg.angulo : li.currentU.angulo;
            }

            // Guardar datos de tiempo_power en el LI para que el timer periódico y
            // el bloque post-render puedan evaluarlos sin tener que leer currentU.
            li._tiempo_power        = (msg.tiempo_power != null) ? parseFloat(msg.tiempo_power) : 0;
            li._tiempo_power_update = msg.tiempo_power_update ? new Date(msg.tiempo_power_update) : new Date();

            // Calcular horas restantes al momento de recibir el evento
            const _horasRestantes = li._tiempo_power - ((Date.now() - li._tiempo_power_update.getTime()) / 3600000);
            li._is_power_blink = _horasRestantes > 0;

            const boltEl = document.getElementById('bolt_' + uid);
            if (li._is_power_blink) {
                if (boltEl) boltEl.classList.add('bolt-power-blink');
            } else {
                if (boltEl) boltEl.classList.remove('bolt-power-blink');
            }

            // Mapa: respetar reproducción; LI siempre se refresca abajo.
            if (puedeActualizarMarcadorMapaPorSSE()) {
                try { actualizarUnidadRealtime(msg); } catch(e) {}
            }
            try { updateUnidadInList(li.currentU); } catch(e) {}

        } catch (e) { console.warn('parse unidad.power', e); }
    });


    // Contadores en vivo: el parser lo publica al guardar GTDAT (un sensor) o GTDTT RSC/DGT (los 3).
    // Solo actualiza los números (lista y ventana del marcador), sin tocar posición, estado ni fila.
    sse.addEventListener('unidad.contador', (evt) => {
        try {
            const data = JSON.parse(evt.data);
            const uid = normalizarUnidadId(data && (data._id || data.unidad_id));
            if (!uid || data.is_buff) return;
            aplicarEventoContador(uid, data);
        } catch (e) { console.warn('parse unidad.contador', e); }
    });

    // fallback
    sse.onmessage = (evt) => {
        try {
            const data = JSON.parse(evt.data);
            const uidFallback = normalizarUnidadId(data && (data._id || data.unidad_id));
            if (data && uidFallback && unidadPerteneceAFiltroRutaActual(uidFallback)) {
                data._id = uidFallback;
                if (data.is_buff) {
                    setBuffBlink(uidFallback, true);
                    return;
                }
                setBuffBlink(uidFallback, false);
                if (puedeActualizarMarcadorMapaPorSSE()) {
                    actualizarUnidadRealtime(data);
                }
                updateUnidadInList(data);
            }
        } catch (e) {}
    };

    sse.onerror = (e) => {
        // Una instancia ya reemplazada o cerrada a propósito no debe disparar reintentos.
        if (esActual !== sse) return;
        if (esActual.readyState === EventSource.CONNECTING) {
            // Reconexión nativa del navegador (retry: 3000 enviado por el servidor); es normal.
            console.warn('🟡 SSE reconectando...');
        } else if (esActual.readyState === EventSource.CLOSED) {
            console.error('🔴 SSE cerrado, reintento programado');
            programarReconexionSSE(coopId);
        }
    };
}




function actualizarUnidadRealtime(unidad) {

    if (
        !unidad ||
        unidad.latitud === undefined ||
        unidad.longitud === undefined ||
        isNaN(parseFloat(unidad.latitud)) ||
        isNaN(parseFloat(unidad.longitud))
    ) {
        return;
    }
    var uidRt = normalizarUnidadId(unidad._id || unidad.unidad_id);
    if (!uidRt || !unidadPerteneceAFiltroRutaActual(uidRt)) {
        return;
    }
    // Grupos con el botón "ver" activo: en el mapa solo sus unidades (la lista no cambia).
    if (!unidadEnGrupoFiltro(uidRt)) {
        return;
    }
    unidad._id = uidRt;

    // Durante reproducción (play del recorrido), no mover/actualizar marcadores en el mapa por SSE;
    // también validado explícitamente en unidad.updated, unidad.location, unidad.power y onmessage.
    if (!puedeActualizarMarcadorMapaPorSSE()) {
        return;
    }

    const fakeFecha = {
        fecha_gps: unidad.fecha_gps ?? null,
        fecha_servidor: unidad.fecha ?? null,
        diferencia: unidad.diferencia ?? null,
        fecha_puerta_abierta: null,
        fecha_puerta_cerrada: null
    };
    setMarcadorUnidad(completarUnidadRealtime(unidad, uidRt), fakeFecha, fakeFecha, 0);
}

/**
 * Copia del evento con los campos fijos que no trae (p. ej. GTGEO sin GTFRI previa)
 * tomados de lo que la unidad ya tiene en el front. Nunca pisa datos que sí trae el evento.
 */
function completarUnidadRealtime(unidad, uid) {
    // Primero el icono ('i' + id), luego el elemento de la lista (id)
    var previas = [document.getElementById('i' + uid), document.getElementById(uid)]
        .filter(function (el) { return el && el.currentU; })
        .map(function (el) { return el.currentU; });
    if (!previas.length) return unidad;
    var vacio = function (v) { return v === undefined || v === null || v === ''; };
    var copia = Object.assign({}, unidad);
    ['descripcion', 'placa', 'imei', 'orden', 'voltaje',
        'contador_total', 'contador_diario',
        'contador_total_sensor_2', 'contador_diario_sensor_2',
        'contador_total_sensor_3', 'contador_diario_sensor_3'].forEach(function (campo) {
        if (!vacio(copia[campo])) return;
        for (var i = 0; i < previas.length; i++) {
            if (!vacio(previas[i][campo])) { copia[campo] = previas[i][campo]; break; }
        }
    });
    return copia;
}

/** Instantáneo real de fecha_gps (sin restar horas): para antigüedad vs ahora. */
function fechaGpsInstante(fg) {
    if (fg == null || fg === '') return null;
    var raw = fg;
    if (typeof fg === 'object') {
        if (fg.$date != null) raw = fg.$date;
        else if (fg.date != null) raw = fg.date;
        else return null;
    }
    var d = new Date(raw);
    if (isNaN(d.getTime())) return null;
    return d;
}


function excedeLimiteSinTrama30Min(unidad) {
    if (!unidad) return true;
    var d = fechaGpsInstante(unidad.fecha_gps);
    if (!d) return true;
    var ahora = Date.now();
    var diffMs = ahora - d.getTime();

    return diffMs > (30 * 60 * 1000);
}

/**
 * Misma secuencia que el bucle de appendUnidades (estado → velocidad → diferencia → fecha_gps en array_fechas).
 */
function estadoVistaListaUnidad(u) {

    if (!u) return 'no_envia_trama';
    if (excedeLimiteSinTrama30Min(u)) return 'no_envia_trama';
    var estado = String(u.estado_movil || '').trim().toUpperCase();
    if (estado === 'NS' || estado === 'NO_ENVIA_TRAMA') return 'no_envia_trama';
    if (estado === 'M' || estado === 'D' || estado === 'E') return estado;
    return 'no_envia_trama';
}

/** currentU del bus: en carga vive en #i{id}; el <li> puede no tenerlo o tener un modelo sin fecha tras SSE. */
function obtenerCurrentUContador(row) {
    if (!row || !row.id) return null;
    var ic = document.getElementById('i' + row.id);
    if (ic && ic.currentU) return ic.currentU;
    return row.currentU || null;
}

/** Misma normalización que updateUnidadInList → contador_diario_disp en la lista lateral. */
function contadorDiarioDispDesdeUnidad(unidad) {
    var contador_diario_disp = Number(unidad && unidad.contador_diario);
    if (isNaN(contador_diario_disp)) contador_diario_disp = 0;
    return contador_diario_disp;
}

/** contador_img en unidad = fotos marcadas hoy (PhotoUnidad marcada + fecha_marca del día actual). */
function contadorImgDispDesdeUnidad(unidad) {
    var n = Number(unidad && unidad.contador_img);
    if (isNaN(n) || n < 0) n = 0;
    return n;
}

function htmlContadorImgUnidadLi(estado, contadorImgOrUnidad) {
    var n = (contadorImgOrUnidad && typeof contadorImgOrUnidad === 'object')
        ? contadorImgDispDesdeUnidad(contadorImgOrUnidad)
        : Number(contadorImgOrUnidad);
    if (isNaN(n)) n = 0;
    return '&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<i class="fa fa-camera" style="color:#00BCD4"></i>&nbsp' + n;
}

/** Puerta delantera PR (GTDIS 10/11): misma conversión de fecha que fecha_gps de la unidad. */
function convertirFechaPuertaDelanterapr(raw) {
    if (raw == null || raw === '' || raw === '--') return null;
    try {
        var fechaRaw = raw;
        if (typeof raw === 'object') {
            if (raw.$date !== undefined && raw.$date !== null) {
                fechaRaw = raw.$date;
            } else if (raw.date !== undefined && raw.date !== null) {
                fechaRaw = raw.date;
            } else if (typeof raw.getTime === 'function') {
                fechaRaw = raw;
            }
        }
        var d = (typeof fechaRaw === 'object' && typeof fechaRaw.getTime === 'function')
            ? new Date(fechaRaw.getTime())
            : new Date(fechaRaw);
        if (isNaN(d.getTime())) return null;
        d.setHours(d.getHours() + GPS_HOUR_OFFSET);
        return d;
    } catch (e) {
        return null;
    }
}

function formatCronometroPuerta(totalSegundos) {
    if (totalSegundos == null || isNaN(totalSegundos) || totalSegundos < 0) return '--:--:--';
    var h = Math.floor(totalSegundos / 3600);
    var m = Math.floor((totalSegundos % 3600) / 60);
    var s = Math.floor(totalSegundos % 60);
    var pad = function (n) { return n < 10 ? '0' + n : String(n); };
    return pad(h) + ':' + pad(m) + ':' + pad(s);
}

function getPuertaDelanteraprCronometroBase(unidad) {
    if (!unidad || !unidad.puerta_delanterapr) return null;
    if (unidad.puerta_delanterapr === 'PUERTA ABIERTA (DELANTERAPR)') {
        return convertirFechaPuertaDelanterapr(unidad.fecha_puerta_abierta_delanterapr);
    }
    if (unidad.puerta_delanterapr === 'PUERTA CERRADA (DELANTERAPR)') {
        return convertirFechaPuertaDelanterapr(unidad.fecha_puerta_cerrada_delanterapr);
    }
    return null;
}

function calcularSegundosCronometroPuerta(baseDate) {
    if (!baseDate) return null;
    var diff = Math.floor((Date.now() - baseDate.getTime()) / 1000);
    if (diff < 0) return 0;
    if (diff >= 86400) return 0; // tope 24 h → 00:00:00
    return diff;
}

function cronometroPuertaDelanteraprExpirado(baseDate) {
    if (!baseDate) return false;
    var diff = Math.floor((Date.now() - baseDate.getTime()) / 1000);
    return diff >= 86400;
}

function aplicarEstiloCronometroPuertaExpirado(el, expirado) {
    if (!el) return;
    if (expirado) {
        el.classList.add('puerta-delanterapr-crono-expirado');
    } else {
        el.classList.remove('puerta-delanterapr-crono-expirado');
    }
}

function syncPuertaDelanteraprCronometroLi(li, unidad) {
    if (!li || !unidad) return;
    var uid = normalizarUnidadId(unidad._id || li.id);
    if (!uid) return;
    var base = getPuertaDelanteraprCronometroBase(unidad);
    li._puerta_delanterapr_base_ms = base ? base.getTime() : null;
    var el = document.getElementById('puerta_delanterapr_crono_' + uid);
    if (!el) return;
    var seg = calcularSegundosCronometroPuerta(base);
    el.textContent = (seg == null) ? '--:--:--' : formatCronometroPuerta(seg);
    aplicarEstiloCronometroPuertaExpirado(el, cronometroPuertaDelanteraprExpirado(base));
}

function tickPuertaDelanteraprCronometros() {
    var lis = document.querySelectorAll('#ul_unidades li');
    var i, li, el, seg, base;
    for (i = 0; i < lis.length; i++) {
        li = lis[i];
        if (!li.id || li._puerta_delanterapr_base_ms == null) continue;
        el = document.getElementById('puerta_delanterapr_crono_' + li.id);
        if (!el) continue;
        base = new Date(li._puerta_delanterapr_base_ms);
        seg = calcularSegundosCronometroPuerta(base);
        if (seg == null) continue;
        el.textContent = formatCronometroPuerta(seg);
        aplicarEstiloCronometroPuertaExpirado(el, cronometroPuertaDelanteraprExpirado(base));
    }
}

function voltajeDisplayUnidad(voltajeRaw) {
    if (voltajeRaw == null || voltajeRaw === '') return '--';
    return String(voltajeRaw).substring(0, 2);
}

function htmlVoltajeUnidadLi(unidadId, voltajeDisp) {
    var uid = normalizarUnidadId(unidadId);
    if (!uid) return String(voltajeDisp);
    return '<span id="voltaje_' + uid + '" class="unidad-voltaje-disp">' + voltajeDisp + '</span>';
}

function aplicarTitileoVoltajeUnidad(unidadId, unidad) {
    var uid = normalizarUnidadId(unidadId);
    if (!uid) return;
    var li = document.getElementById(uid);
    var el = document.getElementById('voltaje_' + uid);
    if (!el && li) el = li.querySelector('.unidad-voltaje-disp');
    if (!el) return;

    var _tv  = (unidad && unidad.tiempo_voltaje != null) ? parseFloat(unidad.tiempo_voltaje) : (li && li._tiempo_voltaje || 0);
    var _tvu = (unidad && unidad.tiempo_voltaje_update) || (li && li._tiempo_voltaje_update ? new Date(li._tiempo_voltaje_update).toISOString() : null);
    var _voltajeActivo = false;
    if (_tv > 0 && _tvu) {
        var _horasRestV = _tv - ((Date.now() - new Date(_tvu).getTime()) / 3600000);
        _voltajeActivo = _horasRestV > 0;
    }
    if (li) {
        li._tiempo_voltaje        = _tv;
        li._tiempo_voltaje_update = _tvu ? new Date(_tvu) : null;
        li._is_voltaje_blink      = _voltajeActivo;
    }
    if (_voltajeActivo) {
        el.classList.add('voltaje-alerta-blink');
    } else {
        el.classList.remove('voltaje-alerta-blink');
    }
}

function htmlPuertaDelanteraprLi(unidad, fechaAbiertaPr, fechaCerradaPr) {
    var p = unidad && unidad.puerta_delanterapr;
    var uid = normalizarUnidadId(unidad && unidad._id) || '';
    var cronoHtml = uid
        ? '<span id="puerta_delanterapr_crono_' + uid + '" class="puerta-delanterapr-crono">--:--:--</span>'
        : '<span class="puerta-delanterapr-crono">--:--:--</span>';
    return (p ? ((p === 'PUERTA ABIERTA (DELANTERAPR)') ? '<img src="../images/opendoor.png" height="20" width="20">' + cronoHtml
        : ((p === 'PUERTA CERRADA (DELANTERAPR)') ? '<img src="../images/closedoor.png" height="20" width="20">' + cronoHtml
            : '<font color="red"><strong>---</strong></font>')) : '<font color="red"><strong>---</strong></font>');
}

function computeEstadoMovilParaContador(unidad) {
    return estadoVistaListaUnidad(unidad);
}

/** Actualiza #cantidad y desglose (verde / rojo / naranja / violeta) según currentU de cada fila — usado tras SSE (no reemplaza el conteo inicial de appendUnidades). */
function refreshContadoresEstadoUnidades() {
    var ul = document.getElementById('ul_unidades');

    if (!ul) return;
    var children = ul.children;
    var nM = 0, nD = 0, nE = 0, nNo = 0;
    for (var i = 0; i < children.length; i++) {
        var row = children[i];
        // Con búsqueda en #consulta, updateUnidadInList oculta filas que no coinciden (display:none); no contarlas
        if (row.style && row.style.display === 'none') continue;
        var uRow = obtenerCurrentUContador(row);
        if (!uRow) continue;
        var est = computeEstadoMovilParaContador(uRow);
        if (est === 'M') nM++;
        else if (est === 'D') nD++;
        else if (est === 'E') nE++;
        else nNo++;
    }
    var total = nM + nD + nE + nNo;
    var elTot = document.getElementById('cantidad');
    if (elTot) elTot.textContent = String(total);
    var em = document.getElementById('cantidad_movimiento');
    if (em) em.textContent = String(nM);
    var es = document.getElementById('cantidad_stop');
    if (es) es.textContent = String(nD);
    var ee = document.getElementById('cantidad_e');
    if (ee) ee.textContent = String(nE);
    var en = document.getElementById('cantidad_no');
    if (en) en.textContent = String(nNo);
    actualizarConteoGrupos();
}

// Buscar el <li> de la unidad en la lista lateral y actualizar sus campos.
// opts.skipContadores: true evita recalcular contadores (útil en lotes periódicos).
function updateUnidadInList(unidad, opts) {
    if (!unidad) return;
    var uidList = normalizarUnidadId(unidad._id || unidad.unidad_id);
    if (!uidList) return;
    unidad._id = uidList;
    if (!unidadPerteneceAFiltroRutaActual(uidList)) return;

    // Preserve previously-fetched meta (from unidades-meta) so WS updates that lack
    // ruta_* or bitacora do not wipe the values. If there is an existing LI with
    // saved meta, copy those values into the incoming unidad when missing.
    try {
        var existingLiForMerge = document.getElementById(uidList);
        if (existingLiForMerge && existingLiForMerge.currentU) {
            var prev = existingLiForMerge.currentU;
            if ((!unidad.ruta_actual || unidad.ruta_actual === '') && prev.ruta_actual) unidad.ruta_actual = prev.ruta_actual;
            if ((!unidad.ruta_fecha || unidad.ruta_fecha === '') && prev.ruta_fecha) unidad.ruta_fecha = prev.ruta_fecha;
            if ((!unidad.ruta_conductor || unidad.ruta_conductor === '') && prev.ruta_conductor) unidad.ruta_conductor = prev.ruta_conductor;
            if ((!unidad.ruta_hora_fin || unidad.ruta_hora_fin === '') && (prev.ruta_hora_fin || prev.ruta_hora_fin === '')) unidad.ruta_hora_fin = prev.ruta_hora_fin;
            if ((!unidad.bitacora || unidad.bitacora === '') && prev.bitacora) unidad.bitacora = prev.bitacora;
            // Preserve ignicionf: never lose it when GTFRI payload arrives without it
            if (!unidad.ignicionf && prev.ignicionf) unidad.ignicionf = prev.ignicionf;
            // Preserve tiempo_power: igual que ruta_actual, se mantiene en currentU entre updates
            if ((unidad.tiempo_power == null || unidad.tiempo_power === 0) && prev.tiempo_power) unidad.tiempo_power = prev.tiempo_power;
            if (!unidad.tiempo_power_update && prev.tiempo_power_update) unidad.tiempo_power_update = prev.tiempo_power_update;
            // tiempo_voltaje: solo preservar si el payload no trae el campo (GTFRI siempre envía 0 o 24)
            if (unidad.tiempo_voltaje == null && prev.tiempo_voltaje != null) unidad.tiempo_voltaje = prev.tiempo_voltaje;
            if (!unidad.tiempo_voltaje_update && prev.tiempo_voltaje_update) unidad.tiempo_voltaje_update = prev.tiempo_voltaje_update;
            if (unidad.voltaje == null && prev.voltaje != null) unidad.voltaje = prev.voltaje;
            if (!unidad.puerta_delanterapr && prev.puerta_delanterapr) unidad.puerta_delanterapr = prev.puerta_delanterapr;
            if (!unidad.fecha_puerta_abierta_delanterapr && prev.fecha_puerta_abierta_delanterapr) unidad.fecha_puerta_abierta_delanterapr = prev.fecha_puerta_abierta_delanterapr;
            if (!unidad.fecha_puerta_cerrada_delanterapr && prev.fecha_puerta_cerrada_delanterapr) unidad.fecha_puerta_cerrada_delanterapr = prev.fecha_puerta_cerrada_delanterapr;
            if (typeof unidad.contpdabierta === 'undefined' && typeof prev.contpdabierta !== 'undefined') unidad.contpdabierta = prev.contpdabierta;
            if ((unidad.fecha_gps == null || unidad.fecha_gps === '') && prev.fecha_gps) unidad.fecha_gps = prev.fecha_gps;
            if (unidad.diferencia == null && prev.diferencia != null) unidad.diferencia = prev.diferencia;
            if (unidad.contador_total === undefined && prev.contador_total != null) unidad.contador_total = prev.contador_total;
            if (unidad.contador_diario === undefined && prev.contador_diario != null) unidad.contador_diario = prev.contador_diario;
            if (unidad.contador_img === undefined && prev.contador_img != null) unidad.contador_img = prev.contador_img;
            if (typeof unidad.numvuelta === 'undefined' && typeof prev.numvuelta !== 'undefined') unidad.numvuelta = prev.numvuelta;
            // Respaldo: un payload sin el campo `respaldo` no trae el documento completo; se conserva el vínculo.
            if (typeof unidad.respaldo === 'undefined' && typeof prev.respaldo !== 'undefined') {
                unidad.respaldo = prev.respaldo;
                unidad.vinculada_a = prev.vinculada_a;
                unidad.vinculada_a_descripcion = prev.vinculada_a_descripcion;
            }

            // Preserve sentido (direction) if incoming payload lacks it
            //if ((!unidad.sentido || unidad.sentido === '') && prev.sentido) unidad.sentido = prev.sentido;
        }
        var iconForMerge = document.getElementById('i' + uidList);
        if (iconForMerge && iconForMerge.currentU) {
            var pIcon = iconForMerge.currentU;
            if ((unidad.fecha_gps == null || unidad.fecha_gps === '') && pIcon.fecha_gps) unidad.fecha_gps = pIcon.fecha_gps;
            if (unidad.diferencia == null && pIcon.diferencia != null) unidad.diferencia = pIcon.diferencia;
            if (unidad.contador_total === undefined && pIcon.contador_total != null) unidad.contador_total = pIcon.contador_total;
            if (unidad.contador_diario === undefined && pIcon.contador_diario != null) unidad.contador_diario = pIcon.contador_diario;
            if (unidad.contador_img === undefined && pIcon.contador_img != null) unidad.contador_img = pIcon.contador_img;
            if (typeof unidad.numvuelta === 'undefined' && typeof pIcon.numvuelta !== 'undefined') unidad.numvuelta = pIcon.numvuelta;
            if (typeof unidad.respaldo === 'undefined' && typeof pIcon.respaldo !== 'undefined') {
                unidad.respaldo = pIcon.respaldo;
                unidad.vinculada_a = pIcon.vinculada_a;
                unidad.vinculada_a_descripcion = pIcon.vinculada_a_descripcion;
            }
        }
    } catch (e) {
        console.warn('Merge existing meta failed', e);
    }

    // Contadores en vivo: no retroceder a un valor anterior al último `unidad.contador` de hoy.
    try { protegerContadoresVivos(unidad); } catch (e) {}

    // Construir campos paralelos a los usados en appendUnidades
    var fecha_gps = unidad.fecha_gps || null;
    var fecha_gps_marker = '-';
    var fecha_gps_marker_c = '-';
    var fechaServidorOverride = unidad._fecha_servidor_override || null;
    var fechaGpsMarkerOverride = unidad._fecha_gps_marker_override || null;
    var fechaGpsMarkerCOverride = unidad._fecha_gps_marker_c_override || null;

    // Preferir la marca de tiempo de recepción (_ts_sent) si está disponible
    try {
        if (fechaGpsMarkerOverride) {
            fecha_gps_marker = fechaGpsMarkerOverride;
        } else if (fecha_gps) {
            const fecha_gpsDate = new Date(fecha_gps);
            if (!isNaN(fecha_gpsDate.getTime())) {
                fecha_gpsDate.setHours(fecha_gpsDate.getHours() + GPS_HOUR_OFFSET);
                fecha_gps_marker = fecha_gpsDate.toLocaleTimeString('es-EC', {
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });
                
            }
        }
    } catch (e) {
        fecha_gps_marker = '-';
    }

     try {
        if (fechaGpsMarkerCOverride) {
            fecha_gps_marker_c = fechaGpsMarkerCOverride;
        } else if (fecha_gps) {
            const fecha_gpsDatec = new Date(fecha_gps);
            if (!isNaN(fecha_gpsDatec.getTime())) {
                fecha_gpsDatec.setHours(fecha_gpsDatec.getHours() + GPS_HOUR_OFFSET);
                fecha_gps_marker_c = fecha_gpsDatec.toLocaleString('es-EC', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false
                });

                
            }
        }
    } catch (e) {
        fecha_gps_marker_c = '-';
    }
    
    var fecha_srv = unidad.fecha || null;
    var fecha_servidor = '-';
    if (fechaServidorOverride) {
        fecha_servidor = fechaServidorOverride;
        fecha_srv = null;
    }
    try {
    if (fecha_srv) {
        const d2 = new Date(fecha_srv);
        if (!isNaN(d2.getTime())) {

            d2.setHours(d2.getHours());

            fecha_servidor = d2.toLocaleString('es-EC', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            });
        } 
    }
    } catch (e) {
        fecha_servidor =  '-';
    }


    var voltaje = (unidad.voltaje != null) ? String(unidad.voltaje).substring(0,2) : '--';
    var velocidad_num = Number(unidad.velocidad_actual) || 0;
    var contador_total_disp = Number(unidad.contador_total);
    if (isNaN(contador_total_disp)) contador_total_disp = 0;
    var contador_diario_disp = contadorDiarioDispDesdeUnidad(unidad);
    unidad.contador_total = contador_total_disp;
    unidad.contador_diario = contador_diario_disp;

    var estado = estadoVistaListaUnidad(unidad);

    var iId = 'i' + unidad._id;
    var gId = 'g' + unidad._id;
    var bId = 'i' + unidad._id;
  
    var vueltaHtml = htmlBadgeNumVuelta(unidad.numvuelta, unidad.ruta_actual);
    var contPdAbiertaHtml = htmlBadgeContPdAbierta(unidad.contpdabierta);
    var sentido = '';
    if (unidad.sentido){
        if (unidad.sentido == 'i') sentido = '<i class="fa fa-arrow-circle-right" title="IDA" style="color:green"></i>&nbsp&nbsp';
        else if (unidad.sentido == 'r') sentido = '<i class="fa fa-arrow-circle-left" title="RETORNO" style="color:#001672"></i>&nbsp&nbsp';
    }

    // Campos auxiliares que pueden venir en el payload
    var ruta_actual = unidad.ruta_actual || '';
    var ruta_fecha = unidad.ruta_fecha || '';
    var ruta_conductor = formatRutaConductorDisplay(unidad.ruta_conductor || '');
    var ruta_hora_fin = unidad.ruta_hora_fin || '';

    var fecha_puerta_abierta_delanterapr = unidad.fecha_puerta_abierta_delanterapr || null;
    var fecha_puerta_cerrada_delanterapr = unidad.fecha_puerta_cerrada_delanterapr || null;
    /*
    var fecha_puerta_abierta = unidad.fecha_puerta_abierta || '';
    var fecha_puerta_cerrada = unidad.fecha_puerta_cerrada || '';
    var fecha_puerta_abierta_trasera = unidad.fecha_puerta_abierta_trasera || '';
    var fecha_puerta_cerrada_trasera = unidad.fecha_puerta_cerrada_trasera || '';

    // Normalizar/formatear fechas de puertas según HistoricoController: restar 10 horas y mostrar 'd-m-Y H:i:s'
    function formatDoorDate(raw) {
        if (!raw) return '';
        try {
            let d = new Date(raw);
            if (!isNaN(d.getTime())) {
                // aplicar offset igual que en servidor (restar 10 horas)
                d.setHours(d.getHours() + GPS_HOUR_OFFSET);
                if (typeof d.format === 'function') return d.format('d-m-Y H:i:s');
                // fallback legible
                return d.toISOString().replace('T', ' ').split('.')[0];
            }
            return raw;
        } catch (e) {
            return raw;
        }
    }

    fecha_puerta_abierta = formatDoorDate(fecha_puerta_abierta);
    fecha_puerta_cerrada = formatDoorDate(fecha_puerta_cerrada);
    fecha_puerta_abierta_trasera = formatDoorDate(fecha_puerta_abierta_trasera);
    fecha_puerta_cerrada_trasera = formatDoorDate(fecha_puerta_cerrada_trasera);
    */
    var html = '';

    // Icono de ignición (se incluye directamente en el HTML antes del fa-bus)
    var ignIconId = 'ignicion_' + unidad._id;
    var ignicionHtml = '';
    if (unidad.ignicionf === 'on' || unidad.ignicionf === 'off') {
        ignicionHtml = (unidad.ignicionf === 'on')
            ? '<i id="' + ignIconId + '" class="fa fa-dot-circle-o" title="IG ON"  style="color:green; pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;'
            : '<i id="' + ignIconId + '" class="fa fa-dot-circle-o" title="IG OFF" style="color:red;   pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;';
    }

    // Tooltip profesional del bolt (siempre presente en todos los LI)
    var boltTipText = 'Sin datos';
    try {
        var _tpuRaw = unidad.tiempo_power_update ||
                      (li._tiempo_power_update ? li._tiempo_power_update.toISOString() : null);
        if (_tpuRaw) {
            var _tpuD = new Date(_tpuRaw);
            if (!isNaN(_tpuD.getTime())) {
                var _p = function(n) { return n < 10 ? '0' + n : String(n); };
                var _fechaFmt = _p(_tpuD.getDate()) + '-' + _p(_tpuD.getMonth() + 1) + '-' + _tpuD.getFullYear() +
                                ' ' + _p(_tpuD.getHours()) + ':' + _p(_tpuD.getMinutes());
                boltTipText = 'C/D:' + _fechaFmt;
            }
        }
    } catch (e) {}
    var boltTitleAttr = ' class="fa fa-bolt bolt-tip" data-pw-tip="' + boltTipText + '"';

    // Generar exactamente el HTML con el mismo look según estado
    switch (estado) {
        case 'D':
            html += htmlRespaldoLi(unidad) +
                ((unidad.climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                ((unidad.rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                vueltaHtml + sentido + ignicionHtml + '<i id="' + iId + '" onclick="velocimetro_change('+ (unidad.velocidad_actual || 0) +');" class="fa fa-bus" style="color:#F44336"></i>&nbsp' +
                (unidad.descripcion || '') + '&nbsp&nbsp <i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ (unidad.latitud||'') +'\',\''+ (unidad.longitud||'') +'\');" class="fa fa-map-marker" style="color:#F44336"></i>&nbsp' + (fecha_gps_marker || '-') + '  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp' + Math.round(velocidad_num) + '' +
                '&nbsp&nbsp&nbsp<i id="bolt_' + unidad._id + '"' + boltTitleAttr + ' style="color:#F44336"></i>&nbsp' + htmlVoltajeUnidadLi(unidad._id, voltaje, unidad.voltaje) + '&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#F44336"></i>&nbsp' + htmlContadorUnidadLi(unidad._id, contador_total_disp, contador_diario_disp) +
                '&nbsp&nbsp&nbsp' + ((unidad.is_atm !== undefined && unidad.is_atm===1)?'<font color="green"><strong>ATM</strong></font>':'') +
                '&nbsp&nbsp&nbsp|&nbsp&nbsp';

            html += contPdAbiertaHtml + htmlPuertaDelanteraprLi(unidad, fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr);

            html += '&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">' + ruta_actual + '</font>' + '&nbsp&nbsp<font color="black">(' + ruta_fecha + ')</font>-<font color="red">(' + ruta_hora_fin + ')</font>&nbsp&nbsp<font color="black">' + ruta_conductor + '</font>';

            if (unidad.bitacora && unidad.bitacora != "") {
                var img = (unidad.bitacora=="R")?'/images/police.png':((unidad.bitacora=="M")?'/images/mantenimiento.png':'/images/other.png');
                html += '&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ unidad._id + '\');" width="20" height="20" src="'+ img + '"/>';
            }
            break;

        case 'E':
            html += htmlRespaldoLi(unidad) +
                ((unidad.climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                ((unidad.rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                vueltaHtml + ignicionHtml + '<i id="' + iId + '" onclick="velocimetro_change('+ (unidad.velocidad_actual || 0) +');" class="fa fa-bus" style="color:#f49a16"></i>&nbsp' + (unidad.descripcion||'') +
                '&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ (unidad.latitud||'') +'\',\''+ (unidad.longitud||'') +'\');" class="fa fa-map-marker" style="color:#f49a16"></i>&nbsp' + (fecha_gps_marker || '-') + '  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp' + Math.round(velocidad_num) + '' +
                '&nbsp&nbsp&nbsp<i id="bolt_' + unidad._id + '"' + boltTitleAttr + ' style="color:#f49a16"></i>&nbsp' + htmlVoltajeUnidadLi(unidad._id, voltaje, unidad.voltaje) + '&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#f49a16"></i>&nbsp' + htmlContadorUnidadLi(unidad._id, contador_total_disp, contador_diario_disp) +
                '&nbsp&nbsp&nbsp|&nbsp&nbsp';

            html += contPdAbiertaHtml + htmlPuertaDelanteraprLi(unidad, fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr);

            html += '&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">' + ruta_actual + '</font>' + '&nbsp&nbsp<font color="black">(' + ruta_fecha + ')</font>-<font color="red">(' + ruta_hora_fin + ')</font>&nbsp&nbsp<font color="black">' + ruta_conductor + '</font>';

            if (unidad.bitacora && unidad.bitacora != "") {
                var img2 = (unidad.bitacora=="R")?'/images/police.png':((unidad.bitacora=="M")?'/images/mantenimiento.png':'/images/other.png');
                html += '&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ unidad._id + '\');" width="20" height="20" src="'+ img2 + '"/>';
            }
            break;

        case 'M':
            html += htmlRespaldoLi(unidad) +
                ((unidad.climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                ((unidad.rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                vueltaHtml + sentido + ignicionHtml + '<i id="' + iId + '" onclick="velocimetro_change('+ (unidad.velocidad_actual || 0) +');" class="fa fa-bus" style="color:#00AA88"></i>&nbsp' + (unidad.descripcion||'') +
                '&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ (unidad.latitud||'') +'\',\''+ (unidad.longitud||'') +'\');" class="fa fa-map-marker" style="color:#00AA88"></i>&nbsp' + (fecha_gps_marker || '-') + '  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp' + Math.round(velocidad_num) + '' +
                '&nbsp&nbsp&nbsp<i id="bolt_' + unidad._id + '"' + boltTitleAttr + ' style="color:#00AA88"></i>&nbsp' + htmlVoltajeUnidadLi(unidad._id, voltaje, unidad.voltaje) + '&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#00AA88"></i>&nbsp' + htmlContadorUnidadLi(unidad._id, contador_total_disp, contador_diario_disp) +
                '&nbsp&nbsp&nbsp|&nbsp&nbsp';

            html += contPdAbiertaHtml + htmlPuertaDelanteraprLi(unidad, fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr);

            html += '&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">' + ruta_actual + '</font>' + '&nbsp&nbsp<font color="black">(' + ruta_fecha + ')</font>-<font color="red">(' + ruta_hora_fin + ')</font>&nbsp&nbsp<font color="black">' + ruta_conductor + '</font>';

            if (unidad.bitacora && unidad.bitacora != "") {
                var img3 = (unidad.bitacora=="R")?'/images/police.png':((unidad.bitacora=="M")?'/images/mantenimiento.png':'/images/other.png');
                html += '&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ unidad._id + '\');" width="20" height="20" src="'+ img3 + '"/>';
            }
            break;

        default:
            html += htmlRespaldoLi(unidad) +
                ((unidad.climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                ((unidad.rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                vueltaHtml + ignicionHtml + '<i id="' + iId + '" onclick="velocimetro_change('+ (unidad.velocidad_actual || 0) +');" class="fa fa-bus" style="color:#990073"></i>&nbsp' + (unidad.descripcion||'') +
                '&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ (unidad.latitud||'') +'\',\''+ (unidad.longitud||'') +'\');" class="fa fa-map-marker" style="color:#990073"></i>&nbsp' + (fecha_gps_marker || '-') + '  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp' + Math.round(velocidad_num) + '' +
                '&nbsp&nbsp&nbsp<i id="bolt_' + unidad._id + '"' + boltTitleAttr + ' style="color:#990073"></i>&nbsp' + htmlVoltajeUnidadLi(unidad._id, voltaje, unidad.voltaje) + '&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#990073"></i>&nbsp' + htmlContadorUnidadLi(unidad._id, contador_total_disp, contador_diario_disp) +
                '&nbsp&nbsp&nbsp|&nbsp&nbsp';

            html += contPdAbiertaHtml + htmlPuertaDelanteraprLi(unidad, fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr);

            html += '&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">' + ruta_actual + '</font>' + '&nbsp&nbsp<font color="black">(' + ruta_fecha + ')</font>-<font color="red">(' + ruta_hora_fin + ')</font>&nbsp&nbsp<font color="black">' + ruta_conductor + '</font>';

            if (unidad.bitacora && unidad.bitacora != "") {
                var img4 = (unidad.bitacora=="R")?'/images/police.png':((unidad.bitacora=="M")?'/images/mantenimiento.png':'/images/other.png');
                html += '&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ unidad._id + '\');" width="20" height="20" src="'+ img4 + '"/>';
            }
            break;
    }

    html += htmlContadorImgUnidadLi(estado, contadorImgDispDesdeUnidad(unidad));
    // Dirección en tiempo real (solo cooperativas con la opción activa).
    if (typeof dirTr !== 'undefined') html += dirTr.listaHtml(unidad);
    html += htmlBotonTramasLi(unidad);

    // Insertar o actualizar el LI sin alterar la interfaz externa
    var li = document.getElementById(unidad._id);
    if (!li) {
        var ul = document.getElementById('ul_unidades');
        if (!ul) return;
        li = document.createElement('li');
        li.className = 'list-group-item';
        li.id = unidad._id;
        ul.prepend(li);
        // Con grupos: la fila nueva va a la sección de su grupo
        if (GRUPOS_HOME) agruparListaUnidades();
    }

    li.innerHTML = html;
    ubicarFilaRespaldo(li, unidad);
    aplicarIconoListaUnidad(document.getElementById(iId), unidad);
    // Si la unidad está en modo BUFF, re-aplicar la clase de parpadeo
    // (li.innerHTML la borra al reconstruir el contenido)
    if (li._is_buff) {
        try {
            var bEl = document.getElementById('g' + unidad._id);
            if (bEl) bEl.classList.add('marker-buff-blink');
        } catch (e) {}
    }
    // Evaluar bolt-power-blink leyendo tiempo_power desde currentU (igual que ruta_actual),
    // con fallback a las propiedades del LI (establecidas por el SSE unidad.power).
    try {
        var _tp  = (unidad.tiempo_power != null) ? parseFloat(unidad.tiempo_power) : (li._tiempo_power || 0);
        var _tpu = unidad.tiempo_power_update || (li._tiempo_power_update ? new Date(li._tiempo_power_update).toISOString() : null);
        var _boltActivo = false;
        if (_tp > 0 && _tpu) {
            var _horasRest = _tp - ((Date.now() - new Date(_tpu).getTime()) / 3600000);
            _boltActivo = _horasRest > 0;
        }
        // Sincronizar las propiedades del LI con lo que tenemos en currentU
        li._tiempo_power        = _tp;
        li._tiempo_power_update = _tpu ? new Date(_tpu) : null;
        li._is_power_blink      = _boltActivo;
        var boltEl = document.getElementById('bolt_' + unidad._id);
        if (boltEl) {
            if (_boltActivo) {
                boltEl.classList.add('bolt-power-blink');
            } else {
                boltEl.classList.remove('bolt-power-blink');
            }
        }
    } catch (e) {}
    // Evaluar voltaje-alerta-blink leyendo tiempo_voltaje desde currentU (igual que bolt-power-blink).
    try {
        var _tv  = (unidad.tiempo_voltaje != null) ? parseFloat(unidad.tiempo_voltaje) : (li._tiempo_voltaje || 0);
        var _tvu = unidad.tiempo_voltaje_update || (li._tiempo_voltaje_update ? new Date(li._tiempo_voltaje_update).toISOString() : null);
        var _voltajeActivo = false;
        if (_tv > 0 && _tvu) {
            var _horasRestV = _tv - ((Date.now() - new Date(_tvu).getTime()) / 3600000);
            _voltajeActivo = _horasRestV > 0;
        }
        li._tiempo_voltaje        = _tv;
        li._tiempo_voltaje_update = _tvu ? new Date(_tvu) : null;
        li._is_voltaje_blink      = _voltajeActivo;
        var voltajeEl = document.getElementById('voltaje_' + unidad._id);
        if (!voltajeEl) voltajeEl = li.querySelector('.unidad-voltaje-disp');
        if (voltajeEl) {
            if (_voltajeActivo) {
                voltajeEl.classList.add('voltaje-alerta-blink');
            } else {
                voltajeEl.classList.remove('voltaje-alerta-blink');
            }
        }
    } catch (e) {}
    li.currentU = unidad;
    li.currentFechagps = fecha_gps_marker;
    li.currentFechagpsC = fecha_gps_marker_c;

    li.currentFecha = fecha_servidor;
    li._estado_vista = estado;

    // Aplicar filtro de búsqueda activo: si hay texto en #consulta,
    // mostrar sólo las unidades cuyo imei o descripcion coincidan.
    try {
        var _consulta = (document.getElementById('consulta').value || '').trim().toLowerCase();
        if (_consulta !== '') {
            var _imei = String(unidad.imei || '').toLowerCase();
            var _desc = String(unidad.descripcion || '').toLowerCase();
            var _match = _imei.indexOf(_consulta) !== -1 || _desc.indexOf(_consulta) !== -1;
            li.style.display = _match ? '' : 'none';
        } else {
            li.style.display = '';
        }
    } catch (e) {}

    li.onclick = function () {
        selectUnidad(this.currentU,this.currentFechagpsC,this.currentFecha,1); 
    };

    try { syncPuertaDelanteraprCronometroLi(li, unidad); } catch (e) {}

    if (!opts || !opts.skipContadores) {
        try { refreshContadoresEstadoUnidades(); } catch (e) {}
    }
}

var _timerNoEnviaTrama = null;
var _noEnviaTramaTickRunning = false;
var NO_ENVIA_TRAMA_CHECK_MS = 120000;
var NO_ENVIA_TRAMA_BATCH = 12;

function extraerFechaGpsDesdeTexto(raw) {
    if (raw == null || raw === '') return null;
    if (typeof raw !== 'string') return null;
    var s = raw.trim();
    // Soporta:
    // 1) YYYY-MM-DD HH:mm:ss(.uuuuuu)
    // 2) DD-MM-YYYY HH:mm(:ss)
    var m = s.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?(?:\.\d+)?$/);
    var yyyy, mm, dd, hh, mi, ss;
    if (m) {
        yyyy = m[1]; mm = m[2]; dd = m[3];
        hh = m[4]; mi = m[5]; ss = m[6] || '00';
    } else {
        m = s.match(/^(\d{2})-(\d{2})-(\d{4})[ T](\d{2}):(\d{2})(?::(\d{2}))?$/);
        if (!m) return null;
        dd = m[1]; mm = m[2]; yyyy = m[3];
        hh = m[4]; mi = m[5]; ss = m[6] || '00';
    }
    return {
        hhmmss: hh + ':' + mi + ':' + ss,
        ddmmyyyy_hhmmss: dd + '-' + mm + '-' + yyyy + ' ' + hh + ':' + mi + ':' + ss
    };
}

function _aplicarColaNoEnviaTrama(cola, idx) {
    var end = Math.min(idx + NO_ENVIA_TRAMA_BATCH, cola.length);
    for (var j = idx; j < end; j++) {
        try {
            var unidadTick = Object.assign({}, cola[j]);
            var fgTxt = extraerFechaGpsDesdeTexto(unidadTick.fecha_gps);
            if (fgTxt) {
                unidadTick._fecha_gps_marker_override = fgTxt.hhmmss;
                unidadTick._fecha_gps_marker_c_override = fgTxt.ddmmyyyy_hhmmss;
            }
            var fsTxt = extraerFechaGpsDesdeTexto(unidadTick.fecha);
            if (fsTxt) {
                unidadTick._fecha_servidor_override = fsTxt.ddmmyyyy_hhmmss;
            }
            updateUnidadInList(unidadTick, { skipContadores: true });
        } catch (e) {}
    }
    if (end < cola.length) {
        requestAnimationFrame(function () { _aplicarColaNoEnviaTrama(cola, end); });
    } else {
        try { refreshContadoresEstadoUnidades(); } catch (e) {}
        _noEnviaTramaTickRunning = false;
    }
}

function ejecutarTickVerificadorNoEnviaTrama() {
    if (document.hidden) return;
    if (_noEnviaTramaTickRunning) return;
    var ul = document.getElementById('ul_unidades');
    if (!ul) return;
    var children = ul.children;
    var cola = [];
    for (var i = 0; i < children.length; i++) {
        var row = children[i];
        if (!row || !row.id) continue;
        if (row.style && row.style.display === 'none') continue;
        var unidad = obtenerCurrentUContador(row);
        if (!unidad) continue;
        var estadoNuevo = estadoVistaListaUnidad(unidad);
        var estadoActual = row._estado_vista != null ? row._estado_vista : null;
        if (estadoActual === estadoNuevo) continue;
        cola.push(unidad);
    }
    if (cola.length === 0) {
        try { refreshContadoresEstadoUnidades(); } catch (e) {}
        return;
    }
    _noEnviaTramaTickRunning = true;
    console.log(cola);
    _aplicarColaNoEnviaTrama(cola, 0);
}

function iniciarVerificadorNoEnviaTrama() {
    if (_timerNoEnviaTrama) return;
    _timerNoEnviaTrama = setInterval(function () {
        try { ejecutarTickVerificadorNoEnviaTrama(); } catch (e) {}
    }, NO_ENVIA_TRAMA_CHECK_MS);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) {
            try { ejecutarTickVerificadorNoEnviaTrama(); } catch (e) {}
        }
    });
}

</script>


<script>

    $(document).ready(function() {
        iniciarVerificadorNoEnviaTrama();
        // Cooperativa: select2 con buscador (útil cuando la lista es extensa)
        $('#cooperativa').select2({
            width: '100%',
            placeholder: 'Cooperativa...',
            language: { noResults: function () { return 'Sin resultados'; } }
        });
        // Solo la elección del usuario envía el formulario. Va como handler de jQuery (y no como
        // onchange en el HTML) para que el refresco interno 'change.select2' no lo dispare:
        // un onchange en línea se ejecuta con cualquier trigger y recargaba la página en bucle.
        $('#cooperativa').on('change', function () { this.form.submit(); });

        $('#ruta_general').select2({
            width: '100%',
        });

        $('#ruta').select2({
            width: '100%',
        });

        /* Tooltip bolt: capa en body (no lo recorta #div-unidad overflow) */
        (function () {
            var floater = null;
            function getFloater() {
                if (!floater) {
                    floater = document.createElement('div');
                    floater.id = 'pw-bolt-tooltip-floater';
                    floater.setAttribute('role', 'tooltip');
                    document.body.appendChild(floater);
                }
                return floater;
            }
            function hideBoltTooltipFloater() {
                if (floater) floater.classList.remove('pw-bolt-tooltip-floater--visible');
            }
            function showBoltTooltipFloater(anchor) {
                var txt = (anchor.getAttribute('data-pw-tip') || '').trim();
                var el = getFloater();
                if (!txt) { hideBoltTooltipFloater(); return; }
                el.textContent = txt;
                var r = anchor.getBoundingClientRect();
                var gap = 8;
                el.style.transform = 'translateY(-50%)';
                el.style.top = Math.round(r.top + r.height / 2) + 'px';
                el.style.left = Math.round(r.right + gap) + 'px';
                el.classList.add('pw-bolt-tooltip-floater--visible');
                /* Ajustar si se sale por la derecha o abajo */
                requestAnimationFrame(function () {
                    var fr = el.getBoundingClientRect();
                    var vw = window.innerWidth || document.documentElement.clientWidth;
                    var vh = window.innerHeight || document.documentElement.clientHeight;
                    if (fr.right > vw - 6) {
                        el.style.left = Math.max(6, Math.round(r.left - fr.width - gap)) + 'px';
                    }
                    if (fr.bottom > vh - 6) {
                        el.style.top = Math.max(6, Math.round(vh - fr.height - 6)) + 'px';
                        el.style.transform = 'translateY(0)';
                    }
                    if (fr.top < 6) {
                        el.style.top = '6px';
                        el.style.transform = 'translateY(0)';
                    }
                });
            }
            $(document).on('mouseenter', '#ul_unidades .bolt-tip', function () {
                showBoltTooltipFloater(this);
            });
            $(document).on('mouseleave', '#ul_unidades .bolt-tip', function () {
                hideBoltTooltipFloater();
            });
        })();
    });

    function seleccionarTodos(seleccionar) {
        let check = seleccionar;
        let unidades = $('#uNotificaciones');
        unidades.children().each(function (index, el) {
            el.selected = check;
        });
        unidades.trigger('chosen:updated');
        unidades.trigger('change');

        if(check)
            $('#uNotificaciones_chosen').hide();
        else
            $('#uNotificaciones_chosen').show();
    }

    var nuevasNotificaciones = 0;
    var panelAbierto = false;
    var hayPanicoSinVer = false;      // hace parpadear la campana hasta que se abra el panel
    var timerQuitarResaltado = null;

    // Campana: número de avisos sin ver (oculto si es 0) y parpadeo si hay pánico.
    // Cabecera del panel: cuántos avisos siguen resaltados como nuevos.
    function actualizarIndicadoresNotificaciones() {
        let badge = $('#notif_badge');
        badge.text(nuevasNotificaciones > 99 ? '99+' : nuevasNotificaciones)
             .toggle(nuevasNotificaciones > 0)
             .toggleClass('notif-badge-alerta', hayPanicoSinVer);
        let resaltados = $('#notificaciones .notif-nueva').length;
        $('#notif_sin_leer').text(resaltados > 0 ? '(' + resaltados + (resaltados === 1 ? ' nueva)' : ' nuevas)') : '');
    }

    function abrirNotificaciones() {
        panelAbierto = true;
        nuevasNotificaciones = 0;
        hayPanicoSinVer = false;
        $('#notif-drawer').addClass('abierto').attr('aria-hidden', 'false');
        actualizarIndicadoresNotificaciones();
        // Los avisos nuevos quedan resaltados unos segundos para que se identifiquen
        clearTimeout(timerQuitarResaltado);
        timerQuitarResaltado = setTimeout(marcarNotificacionesLeidas, 5000);
    }

    function cerrarNotificaciones() {
        panelAbierto = false;
        clearTimeout(timerQuitarResaltado);
        $('#notif-drawer').removeClass('abierto').attr('aria-hidden', 'true');
    }

    function toggleNotificaciones() {
        if (panelAbierto) cerrarNotificaciones();
        else abrirNotificaciones();
    }

    function marcarNotificacionesLeidas() {
        $('#notificaciones .notif-nueva').removeClass('notif-nueva');
        actualizarIndicadoresNotificaciones();
    }

    // Cerrar con Esc
    $(document).on('keydown', function (e) {
        if (panelAbierto && (e.key === 'Escape' || e.keyCode === 27)) cerrarNotificaciones();
    });
    // Cerrar con clic fuera del panel. Los clics sobre el mapa no lo cierran,
    // para poder seguir usando el mapa con el panel abierto.
    $(document).on('click', function (e) {
        if (!panelAbierto) return;
        if ($(e.target).closest('#notif-drawer, #btn_notificaciones, #map, #map-wrap, .modal, .pac-container').length) return;
        if (!document.body.contains(e.target)) return; // elementos que se quitaron al hacer clic (p. ej. opciones de chosen)
        cerrarNotificaciones();
    });

    $('#uNotificaciones').chosen({
        width : '100%'
    }).change(aplicarFiltroNotificaciones);

    // Muestra solo los avisos de las unidades seleccionadas (ninguna seleccionada = todas)
    function aplicarFiltroNotificaciones() {
        let ids = $('#uNotificaciones').val() || [];
        $('#notificaciones > li').each(function () {
            $(this).toggle(ids.length === 0 || ids.indexOf($(this).attr('data-unidad')) !== -1);
        });
        // (no se usa :visible porque con el panel minimizado nada es visible)
        let mostrados = $('#notificaciones > li').filter(function () { return this.style.display !== 'none'; }).length;
        $('#notificaciones-vacio').toggle(mostrados === 0);
    }
</script>
    <script>

$("#velocimetro").myfunc({divFact:10});
    /*window.onload = function () { 
        $('#menu_toggle').trigger('click');
    }*/

    function velocimetro_change(velocidad){
        //console.log(velocidad);
        var velo = document.getElementById('velocimetro');
        velo.value=velocidad;
        $('#velocimetro').trigger('change');
    }

    function consultarEnLinea()
    {
        var win = window.open('{{ url('en-linea') }}', '_blank');
        win.focus();
    }
    var unidad_cargada=false;
    var line;
    var line_2;
    var polyline;
    var polyline2;
    var polyline_general;
    var polyline2_general;
    var map;
    var circleMap=[];
    var icon;

    var rutas_ids=[];

    function tieneFiltroRutaActivo() {
        if (typeof rutas_ids !== 'undefined' && $.isArray(rutas_ids)) {
            var rutasIdsLimpias = rutas_ids.filter(function (v) {
                return v != null && String(v).trim() !== '';
            });
            if (rutasIdsLimpias.length > 0) return true;
        }
        try {
            var rv = $('#ruta').val();
            if ($.isArray(rv)) {
                return rv.some(function (v) {
                    return v != null && String(v).trim() !== '';
                });
            }
            return rv != null && rv !== '' && String(rv).trim() !== '';
        } catch (e) {
            return false;
        }
    }

    function syncUnidadesIdsRutaActualDesdeHistorico(data) {
        if (tieneFiltroRutaActivo()) {
            unidadesIdsRutaActual = {};
            if (data && data.unidades && data.unidades.length > 0) {
                for (var _ix = 0; _ix < data.unidades.length; _ix++) {
                    var _idU = data.unidades[_ix]._id;
                    if (_idU != null && _idU !== undefined) {
                        unidadesIdsRutaActual[String(_idU)] = true;
                    }
                }
            }
        } else {
            unidadesIdsRutaActual = null;
        }
    }
    var playing = false;
    var currentIndex = 0;
    var processes = [];
    var estaReproduciendo=false;
    var array_marcas=[];
    var array_marcas_buff=[]; // puntito central de las flechas BUFF, indexado igual que array_marcas
    var array_tiposMarcas=[];   
    var zoomUnidad=false;    
    var zoomUnidadID;

    function cambioFechas(opcion)
    {
        var div_inicio = document.getElementById('div-fecha-inicio-reproductor');
        var div_fin = document.getElementById('div-fecha-fin-reproductor');

        if(opcion == 'P')
        {
            div_inicio.style="";
            div_fin.style="";
        }
        else
        {
            div_inicio.style="display:none;";
            div_fin.style="display:none;";
        }
    }
    
    function getRuta(ruta_id)
    {
        var cooperativa_id=document.getElementById('cooperativa').value;
        var url='{{url('/historicos')}}';
        var array_path=[];
        $.post(url, {
            ruta_id:ruta_id,
            opcion:'getRuta',
            cooperativa_id:cooperativa_id
        }, function( data ) {
            if(data.error==false)
            {
                line.setMap(null);
                line_2.setMap(null);

                for(var a=0; a<circleMap.length ; a++)
                {
                    circleMap[a].setMap(null);
                }
                //  circleMap=[];
                for(var i=0; i<data.ruta.recorrido.length ; i++)
                {
                    array_path.push({lat:parseFloat(data.ruta.recorrido[i].lat),
                        lng:parseFloat(data.ruta.recorrido[i].lng)});
                }
                for(var j=0; j<data.ruta.puntos_control.length ; j++)
                {
                    for(var x=0; x<data.puntos_control.length ; x++)
                    {
                        if(data.ruta.puntos_control[j].id==data.puntos_control[x]["_id"])
                        {
                            circleMap[j]=new google.maps.Circle({
                                strokeColor: '#00942b',
                                strokeOpacity: 0.8,
                                strokeWeight: 2,
                                fillColor: '#50ff88',
                                fillOpacity: 0.35,
                                map: map
                            });
                            circleMap[j].setCenter({lat:parseFloat(data.puntos_control[x].latitud),
                                lng:parseFloat(data.puntos_control[x].longitud)});
                            circleMap[j].setRadius(parseFloat(data.puntos_control[x].radio));
                        }
                    }
                }

                dibujarRuta(array_path);
            }
        }, "json");
    }
    
    function getHistoricoUnidad(unidad_id)
    {
        var opcion_fecha = document.getElementById('fecha_consulta_reproductor').value;
        var fecha_inicio = document.getElementById('fecha_inicio').value;
        var fecha_fin = document.getElementById('fecha_fin').value;
        var evento = document.getElementById('evento').value;
        var autocentrado_si =document.getElementById('autocentrado_si');
        var velocidad_reproductor = document.getElementById('velocidad_reproductor').value;
        var autocentrado;

        if(autocentrado_si.checked==true)
            autocentrado=true;
        else
            autocentrado=false;

        var url='{{url('/historicos')}}';

        var param={
            unidad_id:unidad_id,
            fecha_inicio:fecha_inicio,
            fecha_fin:fecha_fin,
            evento:evento,
            opcion_fecha:opcion_fecha,
            opcion:'getHistoricoReproductor'
        };
        $.post(url, param,
            function( data ) {
            if(data.error==false)
            {
                sortJsonArrayByProperty(data.recorrido,'fecha');
                reproducir_recorrido(data.recorrido,autocentrado,velocidad_reproductor);
            }
            else {
                alert('Error al reproducir recorrido. Verifique que las fechas esten ingresadas correctamente.');
                playing = false;
            }
            $('#progress').modal('hide');  
        }, "json");
    }
    function reproducir_recorrido(recorrido,autocentrado,velocidad_reproductor)
    {
        var posicion;
        var velocidad;

        switch(velocidad_reproductor)
        {
            case 'L':velocidad=1500;break;
            case 'N':velocidad=750;break;
            case 'R':velocidad=335;break;
            case 'MR':velocidad=100;break;
            default:velocidad=750;break;
        }
        if(recorrido.length>0)
        {
            estaReproduciendo=true;
            
            for(var i=0;i<array_marcador.length;i++)
            {
                array_marcador[i].setMap(null);
            }

            if(autocentrado==true)
            {
                map.setZoom(15);
            }
            else
            {
                map.setZoom(13);

                for(var j=0;j<recorrido.length;j++)
                {
                    posicion={ lat: parseFloat(recorrido[j].lat), lng : parseFloat(recorrido[j].lng) };
                    if(!isNaN(posicion.lat) && !isNaN(posicion.lng))
                    {
                            map.setCenter(posicion);
                            break;
                    }
                }
                
            }

            for(var i=currentIndex;i<recorrido.length;i++)
            {
                posicion={ lat: parseFloat(recorrido[i].lat), lng : parseFloat(recorrido[i].lng) };
                                    
                    if(i==0 &&  recorrido[i].angulo=='-')
                    {
                        recorrido[i].angulo=0;
                    }
                    else
                    {
                        if( recorrido[i].angulo=='-')
                        {
                            recorrido[i].angulo=recorrido[i-1].angulo;
                        }
                    }
                    addMarkerWithTimeout(posicion, velocidad * (i - currentIndex), recorrido[i].angulo, autocentrado, recorrido[i].velocidad, i,recorrido[i].fecha, recorrido[i]);
                    velocimetro_change(recorrido[i].velocidad);
            }
            
        }
        else {
            alert("No se encontró ningún recorrido.");
            playing = false;
        }
    }

    function addMarkerWithTimeout(posicion, timeout, angulo, autocentrado, velocidad, index, fecha, recorrido)
    {
        processes.push(setTimeout(function() {
            currentIndex = index;
            if(index==0)
                $('#progress').modal('hide');                    
            $("#lbl_hora_mapa").text(fecha);
            if(velocidad==0.0 || velocidad=='-')
            {
                icon = {
                    url: '{{url("/images/stop.png")}}',
                    scale: 1,
                    strokeColor:'red'
                };
            }
            else
            {
                if(recorrido.tipo != "GTGEO"){
                    icon = {
                        path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
                            scale: 2,
                            strokeColor: 'blue',
                            strokeOpacity: 2.0,
                            strokeWeight: 4,
                            rotation:angulo
                    }
                }else{
                    //console.log(recorrido);
                    icon = {
                        path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
                            scale: 2,
                            strokeColor: 'green',
                            strokeOpacity: 2.0,
                            strokeWeight: 4,
                            rotation:angulo
                    }
                }
            }

            var estado;
            switch(recorrido.estado_movil)
            {
                case "M":estado="En movimiento";break;
                case "D":estado="Detenido";break;
                case "E":estado="Pérdida de GPS";break;
                default:estado="-";break;
            }

            if( estado =="-")
            {
                if(parseFloat(recorrido.velocidad_actual)==0)
                    estado="Detenido";
                else
                    estado="En movimiento";
            }

            if(velocidad=='-')
            {
                velocidad=0.0;
            }
            var html =
                    '<div class="panel-body popup-content"  style="height:12em;overflow: auto;margin: 2px; padding: 2px; ">'+
                    '<ul  style="list-style-type: none; margin: 3px; padding: 3px;overflow: auto;width=100px;overflow-y: hidden;">'+
                    '<li><strong>Disco:</strong>&nbsp'+(recorrido.disco || '-')+' </li>' +
                    '<li><strong>Placa:</strong>&nbsp'+(recorrido.placa || '-')+' </li>' +
                    '<li><strong>Tipo:</strong>&nbsp'+recorrido.tipo+' </li>' +
                    '<li><strong>Velocidad:</strong>&nbsp'+velocidad+' km/h'+'</li>' +
                    '<li><strong>Voltaje:</strong>&nbsp'+recorrido.voltaje+' v'+'</li>' +
                    '<li><strong>C. Total:</strong>&nbsp'+recorrido.contador_total+'</li>' +
                    (OCULTAR_CONTADOR_DIARIO ? '' : '<li><strong>C. Diario:</strong>&nbsp'+recorrido.contador_diario+'</li>') +
                    '<li><strong>Estado:</strong>&nbsp'+estado+'</li>' +
                    '<li><strong>Fecha de servidor:</strong>&nbsp'+'<br/>'+recorrido.fecha_servidor+'</li>' +
                    '<li><strong>Fecha de GPS:</strong>&nbsp'+'<br/>'+recorrido.fecha+'</li>' +
                    '<li id="li_dir_actual2" style="display:none"><strong>Dirección Actual:</strong>&nbsp'+'<br/><span class="dir-wrap" id="dir_actual_marca2"></span></li>' +
                    '</ul>'+
                    '<button class="btn btn-info btn-block" onclick="ver_direccion(\'' 
                    + recorrido.lat + '\', \'' 
                    + recorrido.lng + '\', \'#dir_actual_marca2\', \'#li_dir_actual2\')">Ver Dirección</button>'+

                    '</div>';
            var infoWindow = new google.maps.InfoWindow({
            content : html
                });
            if(!isNaN(posicion.lat) && !isNaN(posicion.lng))
            {
                if(autocentrado)
                    map.setCenter(posicion);
            }  
                

            array_marcas.push(
                new google.maps.Marker({
                    position : posicion ,
                    map : map,
                    icon: icon
                }));

            // Registro BUFF (dato atrasado): puntito en el centro de la flecha
            if(recorrido.isbuff === 1 && icon.path === google.maps.SymbolPath.FORWARD_CLOSED_ARROW)
            {
                array_marcas_buff[index] = new google.maps.Marker({
                    position : posicion,
                    map : map,
                    zIndex : google.maps.Marker.MAX_ZINDEX,
                    icon: {
                        path: google.maps.SymbolPath.CIRCLE,
                        scale: 2.5,
                        fillColor: 'yellow',
                        fillOpacity: 1,
                        strokeColor: 'black',
                        strokeWeight: 1
                    }
                });
                array_marcas_buff[index].addListener('click', function () {
                    infoWindow.open(map, array_marcas[index]);
                    velocimetro_change(recorrido.velocidad);
                });
            }

            array_tiposMarcas.push(recorrido.tipo+"-"+recorrido.entrada);

            if(index>0)  
            {
                icon2=array_marcas[index-1].getIcon();
                if(array_tiposMarcas[index-1] == 'GTGEO-1'){
                    icon2.strokeColor='red';
                }else{ 
                    if(array_tiposMarcas[index-1] == 'GTGEO-0'){
                        icon2.strokeColor='black';
                    }
                    else
                        icon2.strokeColor='green';
                }
                array_marcas[index-1].setIcon(icon2);
            }             

            velocimetro_change(recorrido.velocidad);

            array_marcas[index].addListener('click', function () {
                infoWindow.open(map, array_marcas[index]);
                velocimetro_change(recorrido.velocidad);
            });
        }, timeout));
    }        

    function eraseClick()
    {
        zoomUnidad=false;
        zoomUnidadID=null;

        for (var i = 0; i < unidadRecorridos.length; i++)
            unidadRecorridos[i].setMap(null);
        for(var i=currentIndex;i>=0;i--)
        {
            if (array_marcas[i] != null)
                array_marcas[i].setMap(null);
            if (array_marcas_buff[i] != null)
                array_marcas_buff[i].setMap(null);
        }
    }
    function playClick()
    {
        var unidad_id = document.getElementById('unidad_reproductor').value;
        var fecha_inicio = document.getElementById('fecha_inicio').value;
        var fecha_fin = document.getElementById('fecha_fin').value;fecha_consulta_reproductor
        var fecha_consulta_reproductor = document.getElementById('fecha_consulta_reproductor').value;

        
        //var ruta_id = document.getElementById('ruta_reproductor').value;
        playing = true;
        if(unidad_id != '' && fecha_consulta_reproductor =='P'){
            if(unidad_id != ''  && fecha_inicio != ''  && fecha_fin != '')
            {
                getHistoricoUnidad(unidad_id);
            }else{
                $('#progress').modal('hide');  
                alert('Configure la consulta de recorrido a buscar');
                playing = false;
            }
        }else{
            if(unidad_id != '')
            {
                getHistoricoUnidad(unidad_id);
            }else{
                $('#progress').modal('hide');  
                alert('Configure la consulta de recorrido a buscar');
                playing = false;
            }
        }   
    }

    function pauseClick()
    {
        playing = false;
        clearProcesses();
    }
    
    function stopClick()
    {
        playing = false;
        eraseClick();
        currentIndex = 0;
        clearProcesses();            
        array_marcas=[];
        array_marcas_buff=[];
        array_tiposMarcas=[];         
        //playClick();
    }

    function clearProcesses()
    {
        for (var j = 0; j < processes.length; j++)
                clearTimeout(processes[j]);
    }
    function dibujarRuta(path)
    {
        if (path.length > 0)
        {
            line.setMap(map);
            line_2.setMap(map);
            line.setPath(path);
            line_2.setPath(path);
            map.setCenter(path[0]);
            map.setZoom(13);
        }
    }
    function setOpciones()
    {
        if(!unidad_cargada)
        {
            llenarUnidadesReproductor();
            //llenarRutaReproductor();
            unidad_cargada=true;
        }
    }
    function llenarUnidadesReproductor()
    {
        var url='{{url('/historicos')}}';
        var cooperativa_id_actual=document.getElementById('cooperativa').value;

        var div_unidad=  $('#div-unidades-reproductor');
        div_unidad.empty();

        $.post(url, {
            cooperativa_id:cooperativa_id_actual,
            opcion:'getUnidades'
        }, function( data ) {
            div_unidad.append(
                    '<label for="unidad_reproductor">Unidad</label>'+
                    '<select class="form-control" id="unidad_reproductor" name="unidad_reproductor">'+
                    '<option value="" disabled selected hidden>Seleccione...</option>'+
                    '</select>'+
                    '<span class="help-block" id="span_unidad_reproductor"></span>'
            );
            var select=$('#unidad_reproductor');
            for (var i = 0, len = data.unidades.length; i < len; i++)
                select.append('<option  value=\''+ data.unidades[i]._id + '\'> '+  data.unidades[i].descripcion +'</option>');
            $('#unidad_reproductor').chosen({ width : '100%' });
        }, "json");
    }

    async function loadOSMRadars() {
    const res = await fetch('/radares');
    const radars = await res.json();

    radars.forEach(r => {
        new google.maps.Marker({
            map: map,
            position: {lat: r.lat, lng: r.lng},
            icon: {
                url: "/images/placeholder.png",
                scaledSize: new google.maps.Size(26, 26)
            },
            title: "Radar de velocidad"
        });
    });
}


    function sortJsonArrayByProperty(objArray, prop, direction){
        if (arguments.length<2) throw new Error("sortJsonArrayByProp requires 2 arguments");
        var direct = arguments.length>2 ? arguments[2] : 1; //Default to ascending

        if (objArray && objArray.constructor===Array){
            var propPath = (prop.constructor===Array) ? prop : prop.split(".");
            objArray.sort(function(a,b){
                for (var p in propPath){
                    if (a[propPath[p]] && b[propPath[p]]){
                        a = a[propPath[p]];
                        b = b[propPath[p]];
                    }
                }
                return ( (a < b) ? -1*direct : ((a > b) ? 1*direct : 0) );
            });
        }
    }

    let poiMarkers = {
        police: [],
        fire_station: [],
        gas_station: [],
        hospital: []
    };

    const poiIcons = {
    police:       "https://img.icons8.com/color/96/policeman-male.png",     // Policía
    fire_station: "https://img.icons8.com/color/96/fire-truck.png",     // Bomberos
    gas_station:  "https://img.icons8.com/color/96/gas-station.png",    // Gasolinera
    hospital:     "https://img.icons8.com/color/96/hospital-3.png"      // Hospital
    };


    async function loadPOI(type) {
        const center = map.getCenter();
        const lat = center.lat();
        const lng = center.lng();

        const resp = await fetch(`/poi?lat=${lat}&lng=${lng}&type=${type}`);
        const data = await resp.json();

        if (!data.places) return;

        data.places.forEach(place => {
        
        const name = place.displayName?.text || place.displayName || "Sitio";
        const address = place.formattedAddress?.text || place.formattedAddress || "Dirección no disponible";

        const marker = new google.maps.Marker({
            map,
            position: {
                lat: place.location.latitude,
                lng: place.location.longitude
            },
            title: String(name),
            icon: {
                url: poiIcons[type],
                scaledSize: new google.maps.Size(26, 26), 
                anchor: new google.maps.Point(12, 12) 
            }
        });

        const infowindow = new google.maps.InfoWindow({
            content: `<b>${name}</b>`
        });

        marker.addListener("click", () => infowindow.open(map, marker));
            // Guardar en tu array para limpieza
            poiMarkers[type].push(marker);
        });
    }

    function clearPOI(type) {
        poiMarkers[type].forEach(m => m.setMap(null));
        poiMarkers[type] = [];
    }

    async function loadPuntosImaginarios(cooperativa_id) {
        try {
            const resp = await fetch(`puntos-de-control/list-imaginarios/${cooperativa_id}`);
            const data = await resp.json();

            if (!data.data || data.data.length === 0) {
                console.warn("No hay puntos imaginarios.");
                return;
            }
            data.data.forEach(p => {
                const name = p.descripcion || "Punto Imaginario";
                const lat = parseFloat(p.latitud);
                const lng = parseFloat(p.longitud);

                // Imagen subida en el punto de control (cuadrado normalizado en el servidor);
                // sin imagen se usa el ícono de siempre.
                const icon = p.imagen_url
                    ? {
                        url: p.imagen_url,
                        scaledSize: new google.maps.Size(36, 36),
                        anchor: new google.maps.Point(18, 18)
                    }
                    : {
                        url: "https://cdn.jsdelivr.net/gh/twitter/twemoji@latest/assets/svg/1f4cd.svg", // Ícono externo no circular
                        scaledSize: new google.maps.Size(30, 30),
                        anchor: new google.maps.Point(12, 32)
                    };

                const marker = new google.maps.Marker({
                    map,
                    position: { lat, lng },
                    title: String(name),
                    icon
                });

                // Si el servidor no tiene GD la imagen se guarda sin normalizar:
                // se ajusta a 36px por el lado mayor conservando la proporción.
                if (p.imagen_url) {
                    const img = new Image();
                    img.onload = () => {
                        if (!img.width || !img.height || img.width === img.height) return;
                        const s = 36 / Math.max(img.width, img.height);
                        const w = Math.round(img.width * s), h = Math.round(img.height * s);
                        marker.setIcon({
                            url: p.imagen_url,
                            scaledSize: new google.maps.Size(w, h),
                            anchor: new google.maps.Point(w / 2, h / 2)
                        });
                    };
                    img.src = p.imagen_url;
                }

                const infowindow = new google.maps.InfoWindow({
                    content: `
                        <div>
                            <b>${name}</b><br>
                        </div>
                    `
                });

                marker.addListener("click", () => infowindow.open(map, marker));

                // Guardar para limpieza si manejas arrays globales
                markersPuntosImaginarios.push(marker);
            });

        } catch (error) {
            console.error("Error cargando puntos imaginarios:", error);
        }
    }
    
    let markersPuntosImaginarios = [];
    function clearPuntosImaginarios() {
        markersPuntosImaginarios.forEach(marker => marker.setMap(null));
        markersPuntosImaginarios = [];
    }


    var array_marcador=[];
    var array_marcador_angulos=[];

    var guayaquil = {lat: -2.1775151734461176, lng: -79.91094589233398};

    /** Límites aproximados de Ecuador (continental + Galápagos). Solo centrado inicial. */
    var ECUADOR_LAT_MIN = -5.02;
    var ECUADOR_LAT_MAX = 1.46;
    var ECUADOR_LNG_MIN = -92.01;
    var ECUADOR_LNG_MAX = -75.18;

    /** Solo para centrado del mapa al cargar todas las unidades (carga inicial). */
    function coordenadasValidasParaCentradoInicial(latRaw, lngRaw) {
        if (latRaw === null || latRaw === undefined || lngRaw === null || lngRaw === undefined) return null;
        if (typeof latRaw === 'string' && latRaw.trim() === '') return null;
        if (typeof lngRaw === 'string' && lngRaw.trim() === '') return null;
        var lat = parseFloat(latRaw);
        var lng = parseFloat(lngRaw);
        if (!isFinite(lat) || !isFinite(lng)) return null;
        if (Math.abs(lat) > 90 || Math.abs(lng) > 180) return null;
        if (lat === 0 && lng === 0) return null;
        if (lat < ECUADOR_LAT_MIN || lat > ECUADOR_LAT_MAX
            || lng < ECUADOR_LNG_MIN || lng > ECUADOR_LNG_MAX) {
            return null;
        }
        return { lat: lat, lng: lng };
    }

    function centrarMapaCargaInicialUnidades(unidades) {
        if (!map) return;
        var bounds = new google.maps.LatLngBounds();
        var count = 0;
        if (unidades && unidades.length) {
            for (var i = 0; i < unidades.length; i++) {
                var c = coordenadasValidasParaCentradoInicial(unidades[i].latitud, unidades[i].longitud);
                if (c) {
                    bounds.extend(c);
                    count++;
                }
            }
        }
        if (count === 0) {
            map.setCenter(guayaquil);
            map.setZoom(13);
            return;
        }
        if (count === 1) {
            map.setCenter(bounds.getCenter());
            map.setZoom(13);
            return;
        }
        map.fitBounds(bounds);
        google.maps.event.addListenerOnce(map, 'bounds_changed', function () {
            if (map.getZoom() > 15) map.setZoom(15);
        });
    }

    function initMap() {
        // === Mapa base de Google (ROADMAP) ===
        map = new google.maps.Map(document.getElementById('map'), {
            center: guayaquil,
            scrollwheel: true,
            zoom: 13,
            mapTypeId: google.maps.MapTypeId.ROADMAP,
            // Tipo de mapa y zoom se manejan con controles propios (ver configurarControlesMapa)
            mapTypeControl: false,
            zoomControl: false,
            cameraControl: false,
            fullscreenControl: false,
            streetViewControl: true,
            // Abajo a la derecha; los botones + / − van debajo (ver configurarControlesMapa)
            streetViewControlOptions: { position: google.maps.ControlPosition.RIGHT_BOTTOM }
        });
        map.setMapTypeId("OSM");

        // === Agregar OpenStreetMap como tipo adicional ===
        map.mapTypes.set("OSM", new google.maps.ImageMapType({
            getTileUrl: function(coord, zoom) {
                var tilesPerGlobe = 1 << zoom;
                var x = coord.x % tilesPerGlobe;
                if (x < 0) x = tilesPerGlobe + x;
                return "https://tile.openstreetmap.org/" + zoom + "/" + x + "/" + coord.y + ".png";
            },
            tileSize: new google.maps.Size(256, 256),
            name: "OpenStreetMap",
            maxZoom: 19
        }));

        map.setOptions({
            mapTypeControlOptions: {
                mapTypeIds: [
                    google.maps.MapTypeId.ROADMAP,
                    google.maps.MapTypeId.SATELLITE,
                    google.maps.MapTypeId.HYBRID,
                    "OSM"
                ]
            }
        });

        //TRAFICO
        var trafficLayer = new google.maps.TrafficLayer();
        var trafficVisible = false;

        var trafficControlDiv = document.createElement("div");
        trafficControlDiv.style.margin = "10px";
        trafficControlDiv.style.display = "none"; // Oculto por defecto

        var trafficButton = document.createElement("div");
        trafficButton.innerHTML = `
            <div style="
                display:flex;
                align-items:center;
                gap:6px;
                background:#ffffff;
                color:#202124;
                padding:10px 14px;
                border-radius:12px;
                box-shadow:0 4px 10px rgba(0,0,0,0.15);
                cursor:pointer;
                font-family:'Roboto', Arial, sans-serif;
                font-size:13px;
                font-weight:600;
                transition:all .25s ease;
                border:1px solid #dadce0;
            ">
                <span id="trafficIcon">🚦</span>
                <span id="trafficText">Ver tráfico</span>
            </div>
        `;
        var btn = trafficButton.firstElementChild;

        btn.onmouseover = () => { btn.style.boxShadow = "0 6px 14px rgba(0,0,0,0.25)"; btn.style.transform="translateY(-2px)"; };
        btn.onmouseout = () => { btn.style.boxShadow = "0 4px 10px rgba(0,0,0,0.15)"; btn.style.transform="translateY(0)"; };

        btn.onclick = () => {
            trafficVisible = !trafficVisible;
            var icon = document.getElementById("trafficIcon");
            var text = document.getElementById("trafficText");

            if (trafficVisible) {
                map.setMapTypeId(google.maps.MapTypeId.ROADMAP);
                trafficLayer.setMap(map);
                const trafficOnSVG = `
                <svg width="18" height="18" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
                <!-- Marco activo -->
                <rect width="48" height="48" rx="10" fill="#e0f2f1" stroke="#00838f" stroke-width="3"/>

                <!-- Fondo gris ciudad -->
                <rect x="4" y="4" width="40" height="40" rx="8" fill="#b0bec5"/>

                <!-- Calle horizontal gris -->
                <rect x="4" y="21" width="40" height="6" rx="3" fill="#eceff1"/>

                <!-- Calle vertical gris -->
                <rect x="21" y="4" width="6" height="40" rx="3" fill="#eceff1"/>

                <!-- Verde -->
                <rect x="22" y="4" width="4" height="15" rx="2" fill="#00c853"/>

                <!-- Amarillo -->
                <rect x="22" y="19" width="4" height="10" rx="2" fill="#ffea00"/>

                <!-- Rojo -->
                <rect x="22" y="29" width="4" height="15" rx="2" fill="#d50000"/>
                </svg>
                `;
                icon.innerHTML  = trafficOnSVG;   
                text.textContent = "Vista tráfico";
                btn.style.background = "#fce8e6";
                btn.style.color = "#d93025";
                btn.style.border = "3px solid #f28b82";
                
            } else {
                trafficLayer.setMap(null);
                map.setMapTypeId("OSM");

                icon.textContent = "🚦";
                text.textContent = "Ver tráfico";
                btn.style.background = "#ffffff";
                btn.style.color = "#202124";
                btn.style.border = "1px solid #dadce0";
            }
        };

        trafficControlDiv.appendChild(trafficButton);
        window.trafficControlDiv = trafficControlDiv;
        // Tráfico y POI van dentro del desplegable "Opciones"
        configurarControlesMapa(trafficControlDiv);


      // === Buscador de direcciones ===
        var searchBox = new google.maps.places.SearchBox(address);
        map.controls[google.maps.ControlPosition.TOP_LEFT].push(address);

        let searchMarker = null; // marcador único
        let bounds = new google.maps.LatLngBounds();

        searchBox.addListener('places_changed', function() {

            var places = searchBox.getPlaces();
            if (!places || places.length === 0) return;

            // limpiar marcador anterior
            if (searchMarker) {
                searchMarker.setMap(null);
            }

            // Limpiar bounds si quieres resetear
            bounds = new google.maps.LatLngBounds();

            places.forEach(function(place) {
                if (!place.geometry || !place.geometry.location) return;

                // Crear marcador como Google Maps hace normalmente
                searchMarker = new google.maps.Marker({
                    map: map,
                    position: place.geometry.location,
                    title: place.name,
                    animation: google.maps.Animation.DROP
                });

                // Ajustar mapa al lugar encontrado
                if (place.geometry.viewport) {
                    bounds.union(place.geometry.viewport);
                } else {
                    bounds.extend(place.geometry.location);
                }
            });

            map.fitBounds(bounds);
            map.setZoom(16); // puedes ajustar o quitar
        });


        // === Líneas base ===
        line = new google.maps.Polyline({
            geodesic: true,
            strokeColor: '#2ecc71',
            strokeOpacity: 1.0,
            strokeWeight: 4
        });
        line.setMap(map);

        line_2 = new google.maps.Polyline({
            geodesic: true,
            strokeColor: '#FFF',
            strokeOpacity: 1.0,
            strokeWeight: 2
        });
        line_2.setMap(map);

        var label_hora_mapa = document.getElementById("lbl_hora_mapa");
        map.controls[google.maps.ControlPosition.TOP_RIGHT].push(label_hora_mapa);
        $("#lbl_hora_mapa").text("");

        // === Configuración según tipo de usuario ===
        @if(isset($id_coop))
            document.getElementById('cooperativa').value = '{{$id_coop}}';
            $('#cooperativa').trigger('change.select2'); // refleja la selección en el select2
            //conectarSSE('{{$id_coop}}');
            setUnidadesOnMap('{{$id_coop}}', true);

            //setInterval(setUnidadesOnMap, 30000, '{{$id_coop}}');
        @endif

        @if(Auth::user()->tipo_usuario->valor==2 || Auth::user()->tipo_usuario->valor==3 || Auth::user()->tipo_usuario->valor==4
            || Auth::user()->tipo_usuario->valor==5)
            //conectarSSE('*');
            setUnidadesOnMap('', true);

            //setInterval(setUnidadesOnMap, 30000, null);
        @endif

        @if(Auth::user()->tipo_usuario->valor != 1)
            document.getElementById('div-cooperativa').style = "display:none;";
        @endif

        // === Polilíneas de rutas ===
        polyline = new google.maps.Polyline({
            path: path,
            geodesic: true,
            strokeColor: '#2ecc71',
            strokeOpacity: 1.0,
            strokeWeight: 4
        });
        polyline2 = new google.maps.Polyline({
            path: path,
            geodesic: true,
            strokeColor: '#fff',
            strokeOpacity: 1.0,
            strokeWeight: 2
        });

        polyline_general = new google.maps.Polyline({
            path: path,
            geodesic: true,
            strokeColor: '#2ecc71',
            strokeOpacity: 1.0,
            strokeWeight: 4
        });
        polyline2_general = new google.maps.Polyline({
            path: path,
            geodesic: true,
            strokeColor: '#fff',
            strokeOpacity: 1.0,
            strokeWeight: 2
        });

        map.addListener('zoom_changed', function() {
            // Cada unidad conserva su ícono configurado y se reescala al nuevo zoom.
            refrescarIconosUnidades();

            if (map.getZoom() >= 15 && map.getZoom() < 18) {
                polyline.setOptions({ strokeWeight: 13 });
                polyline2.setOptions({ strokeWeight: 2 });
                for (i = 0; i < arrayPoly.length; i++) {
                    arrayPoly[i].setOptions({ strokeWeight: 13 });
                    arrayPoly2[i].setOptions({ strokeWeight: 2 });
                }
            } else if (map.getZoom() >= 18) {
                if (map.getZoom() > 18) {
                    polyline.setOptions({ strokeWeight: 20 });
                    polyline2.setOptions({ strokeWeight: 3 });
                    for (i = 0; i < arrayPoly.length; i++) {
                        arrayPoly[i].setOptions({ strokeWeight: 20 });
                        arrayPoly2[i].setOptions({ strokeWeight: 3 });
                    }
                }
            }
        });
        //loadOSMRadars();
        $('#menu_toggle').trigger('click');

         // === BOTONES DE POI ===
        document.querySelectorAll("#poi-bar .poi-btn").forEach(btn => {
            btn.addEventListener("click", () => {
                const type = btn.getAttribute("data-type");

                if (btn.classList.contains("active")) {
                    clearPOI(type);
                    btn.classList.remove("active");
                } else {    
                    loadPOI(type);
                    btn.classList.add("active");
                }
            });
        });

    }

    // === Controles propios del mapa ===
    // - Desplegable "Opciones": botón de tráfico + Policía, Bomberos, Gasolineras, Hospitales.
    // - Desplegable de tipo de mapa: Mapa, Satélite, Híbrido, OpenStreetMap.
    // - Zoom (+ / − / norte) en lugar del control de cámara de Google.
    var NOMBRES_TIPO_MAPA = { roadmap: 'Mapa', satellite: 'Satélite', OSM: 'OpenStreetMap' };

    function configurarControlesMapa(trafficControlDiv) {
        var panel = document.getElementById('panel_opciones');
        trafficControlDiv.style.display = 'none';
        panel.appendChild(trafficControlDiv);
        panel.appendChild(document.getElementById('poi-bar'));

        var derecha = document.getElementById('map-ctrl-derecha');
        derecha.style.display = '';
        map.controls[google.maps.ControlPosition.TOP_RIGHT].push(derecha);

        var zoom = document.getElementById('map-ctrl-zoom');
        zoom.style.display = '';
        // Debajo del muñeco de Street View: en RIGHT_BOTTOM los controles se apilan de abajo
        // hacia arriba y un índice negativo coloca este control antes que los de Google.
        zoom.index = -1;
        map.controls[google.maps.ControlPosition.RIGHT_BOTTOM].push(zoom);

        // Abrir/cerrar desplegables (solo uno abierto a la vez; clic fuera los cierra)
        $(derecha).on('click', '.map-dd-btn', function (e) {
            e.stopPropagation();
            var dd = $(this).closest('.map-dd');
            var abrir = !dd.hasClass('abierto');
            $(derecha).find('.map-dd').removeClass('abierto');
            dd.toggleClass('abierto', abrir);
        });
        $(derecha).on('click', '.map-dd-panel', function (e) { e.stopPropagation(); });
        $(document).on('click', function () { $(derecha).find('.map-dd').removeClass('abierto'); });
        map.addListener('click', function () { $(derecha).find('.map-dd').removeClass('abierto'); });

        // Tipo de mapa
        $(derecha).on('click', '.map-dd-item', function (e) {
            e.preventDefault();
            map.setMapTypeId($(this).data('tipo'));
            $(this).closest('.map-dd').removeClass('abierto');
        });
        function marcarTipoMapa() {
            var tipo = map.getMapTypeId();
            $('#btn_tipo_mapa').attr('title', 'Tipo de mapa: ' + (NOMBRES_TIPO_MAPA[tipo] || 'Mapa'));
            $(derecha).find('.map-dd-item').each(function () {
                $(this).toggleClass('activo', $(this).data('tipo') === tipo);
            });
        }
        map.addListener('maptypeid_changed', marcarTipoMapa);
        marcarTipoMapa();

        // Zoom
        $('#zoom_mas').on('click', function () { map.setZoom(map.getZoom() + 1); });
        $('#zoom_menos').on('click', function () { map.setZoom(map.getZoom() - 1); });

        // Pantalla completa del mapa (los controles propios van dentro del mapa, así que siguen visibles)
        var contenedorMapa = document.getElementById('map');
        $('#btn_pantalla_completa').on('click', function () {
            var activo = document.fullscreenElement || document.webkitFullscreenElement;
            if (activo) (document.exitFullscreen || document.webkitExitFullscreen).call(document);
            else (contenedorMapa.requestFullscreen || contenedorMapa.webkitRequestFullscreen).call(contenedorMapa);
        });
        $(document).on('fullscreenchange webkitfullscreenchange', function () {
            var activo = !!(document.fullscreenElement || document.webkitFullscreenElement);
            $('#btn_pantalla_completa').attr('title', activo ? 'Salir de pantalla completa' : 'Pantalla completa')
                .find('i').toggleClass('fa-expand', !activo).toggleClass('fa-compress', activo);
        });
    }

    // "Opciones" solo se muestra si tiene algo que desplegar (tráfico o POI habilitados)
    function actualizarDesplegableOpciones() {
        var traficoVisible = window.trafficControlDiv && window.trafficControlDiv.style.display !== 'none';
        var poiVisible = document.getElementById('poi-bar').style.display !== 'none';
        var dd = document.getElementById('dd_opciones');
        if (!dd) return;
        dd.style.display = (traficoVisible || poiVisible) ? '' : 'none';
        if (dd.style.display === 'none') dd.classList.remove('abierto');
    }

    function mostrarBotonTrafico() {
        if (window.trafficControlDiv) {
            window.trafficControlDiv.style.display = "block";
        }
        actualizarDesplegableOpciones();
    }

    function ocultarBotonTrafico() {
        if (window.trafficControlDiv) {
            window.trafficControlDiv.style.display = "none";
        }
        actualizarDesplegableOpciones();
    }

    function mostrarPoiBar() {
        document.getElementById("poi-bar").style.display = "flex";
        actualizarDesplegableOpciones();
    }

    function ocultarPoiBar() {
        document.getElementById("poi-bar").style.display = "none";
        actualizarDesplegableOpciones();
    }

    function ver_direccion(lat, lon, label, li){
        $(li).show();
        $(label).text('Buscando...');
        $.ajax({
            url: '/get_address', 
            type: 'POST',
            data: {lat: lat, lon: lon},
            dataType: 'json',
            success: function(response) {
                if(response.success){
                    $(label).text(response.ubicacion);
                }
            },
            error: function(xhr, status, error) {
                $(label).text('');
                console.log("Ocurrió un error  al obtener la dirección");
            }
        });
      
    }




    function verifyGoogleMSG(){
        var googlemaps=document.getElementById('map');
        // console.log(googlemaps.innerHTML);
        if(googlemaps != null && googlemaps != undefined){
            var googlemapmsg=googlemaps.getElementsByTagName('div');
            if(googlemapmsg[googlemapmsg.length-3]!= null && googlemapmsg[googlemapmsg.length-3] != undefined )
                googlemapmsg[googlemapmsg.length-3].style="";
        }
    }

    setInterval(verifyGoogleMSG,100,null);

    // =========================
    // HOY / ENCENDIDO HOY / APAGADO HOY / ODÓMETRO (mismo cálculo que la app móvil)
    // =========================
    // El servidor guarda los segundos de los tramos cerrados del día (seg_encendido_dia /
    // seg_apagado_dia), el inicio del tramo en curso (ignicion_tramo_desde) y el día de
    // esos contadores (fecha_ignicion_dia, corte a las 23:59 America/Guayaquil).
    var estadoDiaUnidades = {};
    var ESTADO_DIA_OFFSET_MS = 5 * 60 * 60 * 1000; // America/Guayaquil (UTC-5 fijo)
    var ESTADO_DIA_CAMPOS_IGN = ['ignicionf', 'seg_encendido_dia', 'seg_apagado_dia', 'ignicion_tramo_desde',
        'fecha_ignicion_dia', 'fecha_ignicion_on', 'fecha_ignicion_off'];
    var ESTADO_DIA_CAMPOS_FECHA = ['ignicion_tramo_desde', 'fecha_ignicion_on', 'fecha_ignicion_off'];

    /** Instante (ms) de una fecha del documento o del SSE: ISO, número, {date} o {$date}. */
    function estadoDiaFecha(raw) {
        if (raw == null || raw === '') return null;
        var v = raw;
        if (typeof v === 'object') {
            if (v.$date != null) v = v.$date;
            else if (v.date != null) v = v.date;
            if (v && typeof v === 'object' && v.$numberLong != null) v = Number(v.$numberLong);
        }
        var t = new Date(v).getTime();
        return isNaN(t) ? null : t;
    }

    /** Acepta número o texto ("125,430.5"); el parseador puede guardar cualquiera. */
    function estadoDiaNumero(v) {
        if (v == null) return null;
        if (typeof v === 'number') return isFinite(v) ? v : null;
        var s = String(v).trim().replace(/,/g, '');
        if (s === '' || s.toLowerCase() === 'null') return null;
        var n = Number(s);
        return isFinite(n) ? n : null;
    }

    /** Fecha local 'yyyy-mm-dd' en Guayaquil; con corte de 23:59 si conCorte. */
    function estadoDiaDia(ahoraMs, conCorte) {
        return new Date(ahoraMs - ESTADO_DIA_OFFSET_MS + (conCorte ? 60000 : 0)).toISOString().slice(0, 10);
    }

    /** Instante del corte (23:59:00 local del día anterior) en que empieza el día `dia`. */
    function estadoDiaInicioDia(dia) {
        return Date.parse(dia + 'T00:00:00Z') + ESTADO_DIA_OFFSET_MS - 60000;
    }

    /** Guarda los campos de ignición, km de hoy y odómetro que traiga el payload. */
    function mergeEstadoDiaUnidad(uid, data) {
        if (!uid || !data || data.is_buff) return;
        var st = estadoDiaUnidades[uid] || (estadoDiaUnidades[uid] = {});
        // Un tramo de ignición más viejo que el conocido no revierte el estado.
        var tramo = estadoDiaFecha(data.ignicion_tramo_desde);
        if (!(tramo != null && st.ignicion_tramo_desde != null && tramo < st.ignicion_tramo_desde)) {
            var on = data.ignicionf === 'on' || data.ignicionf === 'off' ? data.ignicionf === 'on' : null;
            var previo = st.ignicionf === 'on' || st.ignicionf === 'off' ? st.ignicionf : null;
            ESTADO_DIA_CAMPOS_IGN.forEach(function (k) {
                if (data[k] === undefined || k === 'ignicionf') return;
                st[k] = ESTADO_DIA_CAMPOS_FECHA.indexOf(k) >= 0 ? estadoDiaFecha(data[k]) : data[k];
            });
            if (on !== null) {
                st.ignicionf = data.ignicionf;
                // Sin la hora del cambio (payload sin fecha) y con cambio real: hora de llegada.
                var campoDesde = on ? 'fecha_ignicion_on' : 'fecha_ignicion_off';
                if (data[campoDesde] == null && previo !== null && previo !== data.ignicionf) st[campoDesde] = Date.now();
            }
        }
        if (data.km_diario !== undefined) st.km_diario = estadoDiaNumero(data.km_diario);
        if (data.fecha_km_diario !== undefined) st.fecha_km_diario = data.fecha_km_diario ? String(data.fecha_km_diario) : null;
        if (data.odometro !== undefined) st.odometro = estadoDiaNumero(data.odometro);
    }

    /** Acumulado encendido/apagado del día (segundos) y cuál corre en vivo. */
    function estadoDiaTiempos(st, ahoraMs) {
        var ign = st.ignicionf === 'on' ? true : st.ignicionf === 'off' ? false : null;
        if (st.seg_encendido_dia == null && st.seg_apagado_dia == null && st.ignicion_tramo_desde == null) {
            return { on: null, off: null, onVivo: false, offVivo: false };
        }
        var dia = estadoDiaDia(ahoraMs, true);
        var on = estadoDiaNumero(st.seg_encendido_dia) || 0;
        var off = estadoDiaNumero(st.seg_apagado_dia) || 0;
        var desde = st.ignicion_tramo_desde;
        // Contadores de un día anterior: en 0 y el tramo en curso cuenta desde las 23:59.
        if (st.fecha_ignicion_dia !== dia) {
            on = 0;
            off = 0;
            var inicio = estadoDiaInicioDia(dia);
            if (desde == null || desde < inicio) desde = inicio;
        }
        var vivo = desde == null ? 0 : Math.max(0, Math.floor((ahoraMs - desde) / 1000));
        if (ign === true) on += vivo;
        if (ign === false) off += vivo;
        return { on: Math.round(on), off: Math.round(off), onVivo: ign === true && desde != null, offVivo: ign === false && desde != null };
    }

    /** `HH:mm:ss` con horas totales; sin dato `--:--:--`. */
    function estadoDiaHms(seg) {
        if (seg == null) return '--:--:--';
        var two = function (v) { return (v < 10 ? '0' : '') + v; };
        return two(Math.floor(seg / 3600)) + ':' + two(Math.floor(seg / 60) % 60) + ':' + two(seg % 60);
    }

    function estadoDiaValores(uid, ahoraMs) {
        var st = estadoDiaUnidades[uid] || {};
        var t = estadoDiaTiempos(st, ahoraMs);
        // Tramo actual: desde el último encendido o apagado (se reinicia en cada cambio).
        var desdeTramo = st.ignicionf === 'on' ? st.fecha_ignicion_on : st.ignicionf === 'off' ? st.fecha_ignicion_off : null;
        var km = st.fecha_km_diario === estadoDiaDia(ahoraMs, false) && st.km_diario > 0 ? st.km_diario : 0;
        var odo = st.odometro;
        return {
            ignicionf: st.ignicionf === 'on' || st.ignicionf === 'off' ? st.ignicionf : null,
            hoy: km.toLocaleString('en-US', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + ' km',
            tramo: estadoDiaHms(desdeTramo == null ? null : Math.max(0, Math.floor((ahoraMs - desdeTramo) / 1000))),
            on: estadoDiaHms(t.on),
            off: estadoDiaHms(t.off),
            onVivo: t.onVivo,
            offVivo: t.offVivo,
            odometro: (odo == null || odo < 0) ? 'N/A' : odo.toLocaleString('en-US', { maximumFractionDigits: 1 }) + ' km'
        };
    }

    function estadoDiaIgnHtml(ignicionf) {
        if (!ignicionf) return '';
        var color = ignicionf === 'on' ? '#2E7D32' : '#C62828';
        return '<span class="estado-dia-badge" style="color:' + color + ';border-color:' + color + ';background:' + color + '1F">' +
            '<i class="fa fa-power-off"></i> ' + (ignicionf === 'on' ? 'Encendido' : 'Apagado') + '</span>';
    }

    /** Bloque del popup; el reloj de abajo lo mantiene al día mientras esté abierto. */
    function estadoDiaPopupHtml(uid) {
        var v = estadoDiaValores(uid, Date.now());
        var color = v.ignicionf === 'on' ? '#2E7D32' : '#C62828';
        return '<div class="estado-dia" data-uid="' + uid + '">' +
            '<div class="estado-dia-fila">' +
                '<span class="estado-dia-hoy"><i class="fa fa-road"></i> Hoy: <b data-k="hoy">' + v.hoy + '</b></span>' +
                '<span class="estado-dia-ign" data-k="ign"' + (v.ignicionf ? '' : ' style="display:none"') + '>' +
                    '<span data-k="badge">' + estadoDiaIgnHtml(v.ignicionf) + '</span>' +
                    '<span class="estado-dia-tramo" data-k="tramo" style="color:' + color + '">' + v.tramo + '</span>' +
                '</span>' +
            '</div>' +
            '<div class="estado-dia-chip estado-dia-on' + (v.onVivo ? ' en-vivo' : '') + '" data-k="chip-on"><span><i class="fa fa-power-off"></i> Encendido Hoy</span><b data-k="on">' + v.on + '</b></div>' +
            '<div class="estado-dia-chip estado-dia-off' + (v.offVivo ? ' en-vivo' : '') + '" data-k="chip-off"><span><i class="fa fa-stop-circle-o"></i> Apagado Hoy</span><b data-k="off">' + v.off + '</b></div>' +
            '<div class="estado-dia-chip estado-dia-odo"><span><i class="fa fa-tachometer"></i> Odómetro</span><b data-k="odometro">' + v.odometro + '</b></div>' +
            '</div>';
    }

    // Un solo reloj para los popups abiertos (los cerrados no están en el DOM).
    setInterval(function () {
        var bloques = document.getElementsByClassName('estado-dia');
        if (!bloques.length) return;
        var ahora = Date.now();
        for (var i = 0; i < bloques.length; i++) {
            var el = bloques[i];
            var v = estadoDiaValores(el.getAttribute('data-uid'), ahora);
            var q = function (k) { return el.querySelector('[data-k="' + k + '"]'); };
            q('hoy').textContent = v.hoy;
            q('on').textContent = v.on;
            q('off').textContent = v.off;
            q('odometro').textContent = v.odometro;
            q('chip-on').classList.toggle('en-vivo', v.onVivo);
            q('chip-off').classList.toggle('en-vivo', v.offVivo);
            q('ign').style.display = v.ignicionf ? '' : 'none';
            if (q('badge').getAttribute('data-ign') !== String(v.ignicionf)) {
                q('badge').setAttribute('data-ign', String(v.ignicionf));
                q('badge').innerHTML = estadoDiaIgnHtml(v.ignicionf);
            }
            q('tramo').textContent = v.tramo;
            q('tramo').style.color = v.ignicionf === 'on' ? '#2E7D32' : '#C62828';
        }
    }, 1000);

    // =========================
    // DIRECCIÓN EN TIEMPO REAL (cooperativas con "Mostrar direcciones en tiempo real")
    // =========================
    // Misma lógica que UnitAddressService de la app. Para no afectar el SSE ni gastar
    // LocationIQ: con cada trama solo se guarda la posición (sin red); la dirección se
    // muestra en la fila de cada unidad del listado y solo se piden a la red las de las
    // filas visibles (las demás muestran la última conocida); una dirección sirve mientras la
    // unidad no se aleje más de 20 m, celdas de ~11 m compartidas, máximo 2 peticiones
    // a la vez espaciadas 600 ms y con tiempo límite. El servidor usa primero geocache.
    @php
        $dirTrCoops = array();
        foreach (($cooperativas ?? array()) as $c) {
            if ($c->direcciones_tiempo_real === true) $dirTrCoops[] = (string) $c->_id;
        }
    @endphp
    var dirTr = (function () {
        var COOPS = {!! json_encode($dirTrCoops) !!};
        var URL = '{{ url("/unidades/direccion-tiempo-real") }}';
        var RADIO_M = 20, REINTENTO_MS = 10000, TIEMPO_LIMITE_MS = 12000, ESPACIADO_MS = 600, MAX_SIMULTANEAS = 2;
        var cache = {}, fallidas = {}, ultima = {}, posicion = {}, enCurso = {}, pendientes = [], esperadas = {};
        // Color del ícono según el origen: azul = geocache, rojo = LocationIQ.
        var COLOR_FUENTE = { geocache: '#1565C0', locationiq: '#C62828' };
        function colorFuente(f) { return COLOR_FUENTE[f] || COLOR_FUENTE.geocache; }
        var activas = 0, ultimoInicio = 0, espera = null;

        function key(lat, lng) { return lat.toFixed(4) + ',' + lng.toFixed(4); }

        function distancia(lat1, lng1, lat2, lng2) {
            var r = 6371000, rad = Math.PI / 180;
            var dLat = (lat2 - lat1) * rad, dLng = (lng2 - lng1) * rad;
            var a = Math.pow(Math.sin(dLat / 2), 2) + Math.cos(lat1 * rad) * Math.cos(lat2 * rad) * Math.pow(Math.sin(dLng / 2), 2);
            return 2 * r * Math.asin(Math.sqrt(a));
        }

        function activa(unidad) {
            if (!COOPS.length) return false;
            var coopEl = document.getElementById('cooperativa');
            var c = unidad.cooperativa_id || (coopEl ? coopEl.value : '');
            return !!c && COOPS.indexOf(String(c)) >= 0;
        }

        /** Con cada trama: solo guarda la posición (sin peticiones). */
        function registrar(uid, unidad) {
            if (!uid || !activa(unidad)) return false;
            var lat = parseFloat(unidad.latitud), lng = parseFloat(unidad.longitud);
            if (isNaN(lat) || isNaN(lng)) return false;
            posicion[uid] = { lat: lat, lng: lng };
            var s = unidad.direccion_texto != null ? String(unidad.direccion_texto).trim() : '';
            // direccion_texto viene ya guardada con la unidad (no de LocationIQ en esta petición).
            if (s && s !== 'null') ultima[uid] = { lat: lat, lng: lng, texto: s, fuente: 'geocache' };
            return true;
        }

        function vigente(uid, lat, lng) {
            var u = ultima[uid];
            if (u && distancia(u.lat, u.lng, lat, lng) <= RADIO_M) return u.texto;
            var c = cache[key(lat, lng)];
            if (c != null) { ultima[uid] = { lat: lat, lng: lng, texto: c.texto, fuente: c.fuente }; return c.texto; }
            return null;
        }

        function fuenteDe(uid) { return ultima[uid] ? ultima[uid].fuente : null; }

        function textoInicial(uid) {
            var p = posicion[uid];
            var v = p ? vigente(uid, p.lat, p.lng) : null;
            return v || (ultima[uid] && ultima[uid].texto) || 'Buscando dirección…';
        }

        /**
         * Línea de dirección para la fila de la unidad en el listado ('' si la
         * cooperativa no tiene activas las direcciones en tiempo real).
         */
        function listaHtml(unidad) {
            if (!unidad) return '';
            var uid = normalizarUnidadId(unidad._id || unidad.unidad_id);
            if (!registrar(uid, unidad)) return '';
            var span = document.createElement('span');
            span.textContent = textoInicial(uid);
            return '<div class="dir-tr" data-uid="' + uid + '" style="margin-top:4px;color:#555;font-size:12px;">' +
                '<i class="fa fa-map-signs" data-k="ico" title="Dirección" style="color:' + colorFuente(fuenteDe(uid)) + '"></i>&nbsp;' +
                '<span data-k="dir">' + span.innerHTML + '</span></div>';
        }

        /** Fila visible en el listado (no oculta por filtro ni fuera del área con scroll). */
        var scrollLista = null;
        function visible(el) {
            var r = el.getBoundingClientRect();
            if (!r.height) return false;
            var margen = 150;
            if (r.bottom < -margen || r.top > window.innerHeight + margen) return false;
            if (scrollLista === null) {
                scrollLista = false;
                var p = document.getElementById('ul_unidades');
                while (p && p !== document.body) {
                    var oy = window.getComputedStyle(p).overflowY;
                    if (oy === 'auto' || oy === 'scroll') { scrollLista = p; break; }
                    p = p.parentElement;
                }
            }
            if (scrollLista) {
                var c = scrollLista.getBoundingClientRect();
                if (r.bottom < c.top - margen || r.top > c.bottom + margen) return false;
            }
            return true;
        }

        function pedir(uid, lat, lng) {
            var k = key(lat, lng);
            var falla = fallidas[k];
            if (falla && Date.now() - falla < REINTENTO_MS) return;
            var p = enCurso[k];
            if (!p) {
                p = { key: k, uid: uid, lat: lat, lng: lng, prioritario: false };
                enCurso[k] = p;
                pendientes.push(p);
            }
            if (!ultima[uid]) p.prioritario = true;
            bombear();
        }

        function siguiente() {
            // Descarta pedidos de celdas que ya ningún popup abierto espera.
            pendientes = pendientes.filter(function (p) {
                if (esperadas[p.key]) return true;
                delete enCurso[p.key];
                return false;
            });
            if (!pendientes.length) return null;
            var i = -1;
            for (var j = 0; j < pendientes.length; j++) { if (pendientes[j].prioritario) { i = j; break; } }
            return pendientes.splice(i < 0 ? 0 : i, 1)[0];
        }

        function bombear() {
            if (espera) return;
            while (activas < MAX_SIMULTANEAS) {
                var p = siguiente();
                if (!p) return;
                var falta = ESPACIADO_MS - (Date.now() - ultimoInicio);
                if (falta > 0) {
                    pendientes.unshift(p);
                    espera = setTimeout(function () { espera = null; bombear(); }, falta);
                    return;
                }
                ultimoInicio = Date.now();
                activas++;
                ejecutar(p);
            }
        }

        function ejecutar(p) {
            var meta = document.querySelector('meta[name="csrf-token"]');
            $.ajax({
                url: URL,
                type: 'POST',
                dataType: 'json',
                timeout: TIEMPO_LIMITE_MS,
                headers: meta ? { 'X-CSRF-TOKEN': meta.getAttribute('content') } : {},
                data: { _id: p.uid, latitud: p.lat, longitud: p.lng }
            }).done(function (r) {
                var dir = r && !r.error && r.direccion ? String(r.direccion) : null;
                if (dir) {
                    cache[p.key] = { texto: dir, fuente: r.fuente === 'locationiq' ? 'locationiq' : 'geocache' };
                    delete fallidas[p.key];
                }
                else fallidas[p.key] = Date.now();
            }).fail(function () {
                fallidas[p.key] = Date.now();
            }).always(function () {
                delete enCurso[p.key];
                activas--;
                tick();
                bombear();
            });
        }

        /**
         * Actualiza la dirección de cada fila del listado con la posición más reciente.
         * Solo las filas visibles piden a la red; las demás muestran lo ya conocido.
         */
        function tick() {
            var filas = document.getElementsByClassName('dir-tr');
            esperadas = {};
            for (var i = 0; i < filas.length; i++) {
                var el = filas[i];
                var uid = el.getAttribute('data-uid');
                var pos = posicion[uid];
                var span = el.querySelector('[data-k="dir"]');
                if (!pos || !span) continue;
                var v = vigente(uid, pos.lat, pos.lng);
                var texto;
                if (v) {
                    texto = v;
                } else if (!visible(el)) {
                    texto = (ultima[uid] && ultima[uid].texto) || 'Buscando dirección…';
                } else {
                    var k = key(pos.lat, pos.lng);
                    esperadas[k] = true;
                    pedir(uid, pos.lat, pos.lng);
                    var falla = fallidas[k] && !enCurso[k];
                    texto = (ultima[uid] && ultima[uid].texto) || (falla ? 'Dirección no disponible' : 'Buscando dirección…');
                }
                if (span.textContent !== texto) span.textContent = texto;
                var ico = el.querySelector('[data-k="ico"]');
                var color = colorFuente(fuenteDe(uid));
                if (ico && ico.getAttribute('data-color') !== color) {
                    ico.setAttribute('data-color', color);
                    ico.style.color = color;
                    ico.title = color === COLOR_FUENTE.locationiq ? 'Dirección (LocationIQ)' : 'Dirección (geocache)';
                }
            }
        }

        if (COOPS.length) setInterval(tick, 1000);

        return { registrar: registrar, listaHtml: listaHtml, tick: tick };
    })();

    function setMarcadorUnidad(unidad, fecha_gps_, fecha_servidor_, _is) {
        // Contadores en vivo: la ventana no muestra un valor anterior al último `unidad.contador` de hoy.
        try { protegerContadoresVivos(unidad); } catch (e) {}
        registrarIconoUnidad(unidad);
        var uidEstadoDia = normalizarUnidadId(unidad._id || unidad.unidad_id);
        mergeEstadoDiaUnidad(uidEstadoDia, unidad);
        // Solo guarda la posición para la dirección del listado (sin red).
        dirTr.registrar(uidEstadoDia, unidad);

        // =========================
        // ESTADO
        // =========================
        let estado = '-';
        switch (unidad.estado_movil) {
            case 'M': estado = 'En movimiento'; break;
            case 'D': estado = 'Detenido'; break;
            case 'E': estado = 'Pérdida de GPS'; break;
        }

        if (estado === '-') {
            estado = (parseFloat(unidad.velocidad_actual) === 0)
                ? 'Detenido'
                : 'En movimiento';
        }

        if (estado === 'En movimiento' && (Number(unidad.velocidad_actual) || 0) === 0) {
            estado = 'Detenido';
        }

        // =========================
        // FECHAS (SEGURAS)
        // =========================
        let fecha = '-';
        let fecha_gps = '-';

        try {
            function toValidDateFromAny(raw) {
                if (raw == null) return null;
                var candidate = raw;
                // Soportar {date: "..."} y {$date: "..."} que llegan desde Mongo serializado.
                if (typeof candidate === 'object') {
                    if (candidate.date != null) candidate = candidate.date;
                    else if (candidate.$date != null) candidate = candidate.$date;
                }
                var d = new Date(candidate);
                return isNaN(d.getTime()) ? null : d;
            }

            if (_is === 0 && fecha_gps_?.fecha_gps) {
                    const dGps = toValidDateFromAny(fecha_gps_.fecha_gps);
                if (dGps) {
                    dGps.setHours(dGps.getHours() + GPS_HOUR_OFFSET);
                    fecha_gps = dGps.toLocaleString('es-EC', {
                        timeZone: 'America/Guayaquil',
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    });
                }
            }
            if (_is === 0 && fecha_servidor_?.fecha_servidor) {
                const dSrv = toValidDateFromAny(fecha_servidor_.fecha_servidor);
                if (dSrv) {
                    fecha = dSrv.toLocaleString('es-EC', {
                        timeZone: 'America/Guayaquil',
                        day: '2-digit',
                        month: '2-digit',
                        year: 'numeric',
                        hour: '2-digit',
                        minute: '2-digit',
                        second: '2-digit',
                        hour12: false
                    });
                }
            }
            if (_is === 1) {
                fecha = fecha_servidor_;
                fecha_gps = fecha_gps_;
            }
        } catch (e) {}

        // =========================
        // SOLO CREAR POPUP SI ES UNIDAD ACTUAL
        // =========================
        let popupHtml = null;

        if (currentUnidad === null || currentUnidad === unidad._id) {
            popupHtml =
                '<div class="panel-body popup-content" style="height:12em;overflow:auto;margin:2px;padding:2px;">' +
                '<ul style="list-style:none;margin:3px;padding:3px;">' +
                `<li><strong>Disco:</strong> ${unidad.descripcion || '-'}</li>` +
                `<li><strong>Placa:</strong> ${unidad.placa || '-'}</li>` +
                `<li><strong>Velocidad:</strong> ${unidad.velocidad_actual || 0} km/h</li>` +
                `<li><strong>Voltaje:</strong> ${unidad.voltaje || '-'} v</li>` +
                // Contadores con data-uid/data-campo: `unidad.contador` los actualiza en vivo.
                '<li><strong>C. Total:</strong> ' + htmlContadorPopup(uidEstadoDia, 'contador_total', unidad.contador_total) + '</li>' +
                (OCULTAR_CONTADOR_DIARIO ? "" : '<li><strong>C. Diario:</strong> ' + htmlContadorPopup(uidEstadoDia, 'contador_diario', unidad.contador_diario) + '</li>') +
                '<li><strong>C. Total 2:</strong>&nbsp' + htmlContadorPopup(uidEstadoDia, 'contador_total_sensor_2', unidad.contador_total_sensor_2) + '</li>' +
                (OCULTAR_CONTADOR_DIARIO ? '' : '<li><strong>C. Diario 2:</strong>&nbsp' + htmlContadorPopup(uidEstadoDia, 'contador_diario_sensor_2', unidad.contador_diario_sensor_2) + '</li>') +
                '<li><strong>C. Total 3:</strong>&nbsp' + htmlContadorPopup(uidEstadoDia, 'contador_total_sensor_3', unidad.contador_total_sensor_3) + '</li>' +
                (OCULTAR_CONTADOR_DIARIO ? '' : '<li><strong>C. Diario 3:</strong>&nbsp' + htmlContadorPopup(uidEstadoDia, 'contador_diario_sensor_3', unidad.contador_diario_sensor_3) + '</li>') +
                `<li><strong>Estado:</strong> ${estado}</li>` +
                `<li><strong>Fecha de servidor:</strong><br>${fecha}</li>` +
                `<li><strong>Fecha de GPS:</strong><br>${fecha_gps}</li>` +
                '<li id="li_dir_actual" style="display:none"><strong>Dirección Actual:</strong><br>' +
                '<span class="dir-wrap" id="dir_actual_marca"></span></li>' +
                '</ul>' +
                estadoDiaPopupHtml(uidEstadoDia) +
                '<div class="form-group">' +
                `<button class="btn btn-info btn-block" onclick="ver_direccion('${unidad.latitud}','${unidad.longitud}','#dir_actual_marca','#li_dir_actual')">Ver Dirección</button>` +
                `<button class="btn btn-primary btn-block" onclick="openCommandForm('${unidad.imei}','${unidad.latitud}','${unidad.longitud}');velocimetro_change(${unidad.velocidad_actual || 0});">Consola de comando</button>` +
                '</div>' +
                '</div>';
        }

        // =========================
        // MOVER / ACTUALIZAR MARKER
        // =========================
        if (
            unidad.latitud !== undefined &&
            unidad.longitud !== undefined &&
            !isNaN(parseFloat(unidad.latitud)) &&
            !isNaN(parseFloat(unidad.longitud))
        ) {
            
            const uid1 = unidad._id || unidad.unidad_id;
            addMarker(
                popupHtml,
                unidad.latitud,
                unidad.longitud,
                uid1,
                unidad.angulo,
                (unidad.orden != null)
                    ? `${unidad.descripcion} (${unidad.orden})`
                    : unidad.descripcion,
                unidad.velocidad_actual,
                unidad.sentido
            );
        }
    }
    function openCommandForm(imei, lat, long)
    {
      $('#commandModal').modal('show');
      $('#commandImei').val(imei);
      $('#latitudc').val(lat);
      $('#longitudc').val(long);

    }

    @if(Auth::user()->tipo_usuario->valor == 1)
    // Tramas de una unidad: filtros por fecha/hora (hoy por defecto), tipo y contenido.
    (function () {
        var unidadId = null, filtros = null, ultimoId = '', total = 0, peticion = null, exportando = false;

        function cancelar() {
            var anterior = peticion;
            peticion = null; // su respuesta ya no se muestra
            if (anterior) anterior.abort();
        }

        function cargar(mas) {
            cancelar();
            if (!mas) {
                filtros = {
                    desde: $('#tramas-unidad-desde').val(),
                    hasta: $('#tramas-unidad-hasta').val(),
                    tipo: $('#tramas-unidad-tipo').val(),
                    contenido: $('#tramas-unidad-contenido').val()
                };
                ultimoId = '';
                total = 0;
                $('#tramas-unidad-lista').val('');
            }
            $('#btn-tramas-unidad-mas').hide();
            if (!mas) $('#btn-tramas-unidad-excel').prop('disabled', true);
            $('#tramas-unidad-estado').html('<i class="fa fa-spinner fa-spin"></i> Cargando...');

            var actual = $.ajax({
                url: '{{ url('/unidades') }}/' + encodeURIComponent(unidadId) + '/tramas',
                type: 'GET',
                dataType: 'json',
                data: $.extend({ antes: ultimoId }, filtros)
            });
            peticion = actual;
            actual.done(function (data) {
                if (peticion !== actual) return;
                var lista = document.getElementById('tramas-unidad-lista');
                var texto = data.tramas.map(function (t) { return t.fecha + ': ' + t.contenido; }).join('\n');
                var scroll = lista.scrollTop;
                lista.value = mas && texto ? lista.value + '\n' + texto : (mas ? lista.value : texto);
                lista.scrollTop = mas ? scroll : 0;
                total += data.tramas.length;
                if (data.tramas.length) ultimoId = data.tramas[data.tramas.length - 1].id;
                $('#tramas-unidad-imei').text('IMEI ' + data.imei);
                $('#tramas-unidad-estado').text(total
                    ? total + ' tramas, de la más reciente a la más antigua' + (data.hay_mas ? ' (hay más)' : '')
                    : 'No hay tramas con estos filtros.');
                $('#btn-tramas-unidad-mas').toggle(data.hay_mas);
                $('#btn-tramas-unidad-excel').prop('disabled', total === 0 || exportando);
            }).fail(function (xhr) {
                if (peticion !== actual) return;
                var r = xhr.responseJSON;
                $('#tramas-unidad-estado').text(r && r.message ? r.message : 'No se pudieron cargar las tramas.');
                $('#btn-tramas-unidad-mas').toggle(!!mas);
            });
        }

        // Excel con los filtros de la última búsqueda (lo que se ve en el modal).
        function exportar() {
            if (exportando || !filtros) return;
            exportando = true;
            var boton = $('#btn-tramas-unidad-excel'), html = boton.html(), nombre = 'Tramas.xlsx';
            boton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Exportando...');
            fetch('{{ url('/unidades') }}/' + encodeURIComponent(unidadId) + '/tramas/excel?' + $.param(filtros), {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (r) {
                if (!r.ok) return r.json().catch(function () { return {}; }).then(function (e) { throw e; });
                var m = /filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '');
                if (!m) throw {}; // p. ej. sesión vencida: responde el login, no un Excel
                nombre = m[1];
                if (r.headers.get('X-Tramas-Hay-Mas') === '1')
                    alert('El Excel incluye solo las ' + r.headers.get('X-Tramas-Total') + ' tramas más recientes. Reduzca el rango para exportar el resto.');
                return r.blob();
            }).then(function (blob) {
                var a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = nombre;
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(function () { URL.revokeObjectURL(a.href); }, 60000);
            }).catch(function (e) {
                alert(e && e.message && !(e instanceof Error) ? e.message : 'No se pudo exportar a Excel.');
            }).then(function () {
                exportando = false;
                boton.html(html).prop('disabled', total === 0);
            });
        }

        $('#btn-tramas-unidad-excel').on('click', exportar);
        $(document).on('click', '.btn-tramas-unidad', function (e) {
            e.stopPropagation();
            unidadId = this.getAttribute('data-id');
            // Día actual en Ecuador ("sv-SE" da AAAA-MM-DD)
            var hoy = new Date().toLocaleDateString('sv-SE', { timeZone: 'America/Guayaquil' });
            $('#tramas-unidad-nombre').text(this.getAttribute('data-nombre'));
            $('#tramas-unidad-imei').text('');
            $('#tramas-unidad-desde').val(hoy + 'T00:00');
            $('#tramas-unidad-hasta').val(hoy + 'T23:59');
            $('#tramas-unidad-tipo').val('');
            $('#tramas-unidad-contenido').val('');
            $('#modal-tramas-unidad').modal('show');
            cargar(false);
        });
        $('#form-tramas-unidad').on('submit', function (e) { e.preventDefault(); cargar(false); });
        $('#btn-tramas-unidad-mas').on('click', function () { cargar(true); });
        $('#modal-tramas-unidad').on('hidden.bs.modal', cancelar);
    })();
    @endif

    let logTramasInterval = null;
    let logsRequest = null;
    let lastRenderedLogs = '';
    let isFetchingLogs = false;

    function getLogsTramas() {
        if (isFetchingLogs) {
            return;
        }

        let urlLogs = '{{ url('/api/command/read-logs') }}';
        let logsContent = $('#logsContent').val();

        // cancelar request anterior si sigue viva
        if (logsRequest && logsRequest.readyState !== 4) {
            logsRequest.abort();
        }

        isFetchingLogs = true;

        logsRequest = $.ajax({
            url: urlLogs,
            type: 'GET',
            data: { content: logsContent },
            dataType: 'json',
            success: function (data) {
                if (!data || !data.tramas) {
                    return;
                }

                let stringTramas = data.tramas.map(function (item) {
                    return item.created_at + ': ' + item.contenido;
                }).join('\n');

                // solo actualizar si cambió
                if (stringTramas !== lastRenderedLogs) {
                    $('#logsTramas').text(stringTramas);
                    lastRenderedLogs = stringTramas;
                }
            },
            error: function (xhr, status) {
                if (status !== 'abort') {
                    console.error('Error al obtener logs');
                }
            },
            complete: function () {
                isFetchingLogs = false;
            }
        });
    }

    function verLogsTramas() {
        getLogsTramas();

        if (logTramasInterval !== null) {
            clearInterval(logTramasInterval);
        }

        logTramasInterval = setInterval(function () {
            getLogsTramas();
        }, 10000);

        $('#logsModal').modal('show');
    }

    // detener al cerrar modal
    $('#logsModal').on('hidden.bs.modal', function () {
        if (logTramasInterval !== null) {
            clearInterval(logTramasInterval);
            logTramasInterval = null;
        }

        if (logsRequest && logsRequest.readyState !== 4) {
            logsRequest.abort();
        }
    });

    
    var unidadRecorridos = [];
    var currentUnidad = null;

    function selectUnidad(u,fecha_gps_,fecha_servidor,_is)
    {
        currentUnidad = u._id;
        zoomUnidad=true;
        zoomUnidadID=u._id;
        velocimetro_change(u.velocidad_actual);
        setMarcadorUnidad(u,fecha_gps_,fecha_servidor,_is);
    }

    function selectUnidad_GEOCODE(latitud,longitud)
    {
        var url="{{ url("/geocoding/reverse") }}?lat="+latitud+"&lon="+longitud;
			$.get(url, function (data) {
                $('#progress').modal('hide');
				alert(data.display_name);
			});
    }

    function selectUnidad_Bitacora(unidad_id){
       
        var url='{{ url("/bitacora/unidades") }}';

        param={
            unidad_id : unidad_id
        };
        $.post(url, param, function( data ) {

            var tbody=$('#tbody_bitacora');
            tbody.empty();
        
            for(var i=0;i<data.length;i++)
			{
                let url='';
                let fechaIni=new Date(data[i].fechaInicio).addHours(5);
                let tcreador='';
                if(data[i].creador!=null){
                    let tcreador=data[i].creador.name;

                }
                

                if(data[i].tipo_bitacora=='M')
                    url='/images/mantenimiento.png';
                else
                    if(data[i].tipo_bitacora=='R')
                        url='/images/police.png';
                    else   
                        url='/images/other.png';
                    
                tbody.append(
                    '<tr>'+
                    '<td>'+data[i].unidad.descripcion+'</td>'+
                    '<td>'+data[i].descripcion+'</td>'+
                    '<td>'+fechaIni.format('d-m-Y H:i:s')+'</td>'+
                    '<td><img width="30" height="30" src="'+url+'"/></td>'+
                    '<td>'+tcreador+'</td>'+
                    '<td>'+((data[i].modificador==null)?'--':data[i].modificador.name)+'</td>'+
                    '</tr>'
                );
            }

            $('#bitacoraModal').modal('show');
            $('#progress').modal('hide');
        },"json");
    }

    function setUnidadConteo(unidad_id){
       
       var url='{{ url("/unidad/conteo") }}';
       $('#progress').modal('show');
       param={
           unidad_id : unidad_id
       };
       $.post(url, param, function( data ) {
           $('#progress').modal('hide');
       },"json");
   }

    function runScript(e) {
        if (e.keyCode == 13) {
            searchUnidad(true);
            return false;
        }
    }

    function searchUnidad(modalLoad)
    {
        if(modalLoad)
            $('#progress').modal('show');
        var url = '{{url('/homev2')}}';
        var cooperativa_id=document.getElementById('cooperativa').value;

        var consulta=document.getElementById('consulta').value;
       /* var div_unidad=  $('#div-unidad');

        div_unidad.empty();*/

        $.post(url, {
            cooperativa:cooperativa_id,
            consulta:consulta
        }, function( data ) {
            if(modalLoad)
                $('#progress').modal('hide');
            appendUnidades(data);
        }, "json");
    }

    function llenarUnidades(opc)
    {
        
        if(opc==1)
        {
            for(var i=0;i<array_marcador.length;i++)
            {
                array_marcador[i].setMap(null);
            }
        }
        var id_cooperativa = document.getElementById('cooperativa').value;

        if(id_cooperativa!='')
        {
            var url = '{{url('/historicos')}}';
            var rutas = $('#ruta').val();
            var hayRutas = (rutas != null)?true:null;
            $.post(url, {
                cooperativa_id:id_cooperativa,
                opcion:'getUnidades',
                rutas_ids : rutas,
                hay_rutas : hayRutas
            }, function( data ) {
                appendUnidades(data);
            }, "json");
        }
    }
	function getMarkerById(id)
	{
		for(var i=0;i<array_marcador.length;i++)
		{
			if (array_marcador[i].getTitle() == id)
				return array_marcador[i];
		}
		return null;
	}
    function setUnidadesOnMap(coop,load)
    {
        if(load)
            $('#progress').modal('show');

		if(estaReproduciendo==false)
		{
			var id_cooperativa = document.getElementById('cooperativa').value;
			var url = '{{url('/historicos')}}';
             var param; 
            if(rutas_ids.length==0) 
            { 
                param={ 
                    cooperativa_id:id_cooperativa,
                    opcion:'getUnidades' 
                 }; 
            } 
            else 
            { 
                param={ 
                    cooperativa_id:id_cooperativa, 
                    opcion:'getUnidades', 
                    rutas_ids:rutas_ids, 
                    hay_rutas:true 
                }; 
            } 

            /*param={ 
                cooperativa_id:id_cooperativa, 
                opcion:'getUnidades' 
            }; */
            
			$.post(url, param, function( data ) {
                syncUnidadesIdsRutaActualDesdeHistorico(data);
                let consulta=$("#consulta").val();
                if(consulta =='')
                    appendUnidades(data);
                else
                    searchUnidad(false);

                if(load)
                 $('#progress').modal('hide');
				for(var j=0;j<data.unidades.length;j++)
				{
                    // Grupos con el botón "ver" activo: en el mapa solo sus unidades
                    if (!unidadEnGrupoFiltro(data.unidades[j]._id)) continue;
					if(data.unidades[j].latitud!=null && data.unidades[j].longitud!=null
                        && data.unidades[j].latitud!=undefined && data.unidades[j].longitud!=undefined){
						setMarcadorUnidad(data.unidades[j],data.array_fechas[j],data.array_fechas[j],0);
                    }
				}
                if (load) {
                    centrarMapaCargaInicialUnidades(data.unidades.filter(function (u) { return unidadEnGrupoFiltro(u._id); }));
                }

			}, "json");
		}
    }

    // ===================== NOTIFICACIONES =====================
    var NOTIF_MAX = 200;              // máximo de avisos en el panel (los más viejos se descartan)
    var notifClaves = {};             // avisos ya procesados (se conservan aunque se recorten de la lista)
    var notifPrimeraCarga = true;     // los avisos de la primera carga son historial, no "nuevos"

    // Tipos de aviso que llegan en data.notificaciones[i]
    var NOTIF_TIPOS = [
        { clave: 'ack', fecha: 'ack_gtdat_fecha', msg: 'ack_gtdat_message', requiere: 'ack_gtdat_trama',
          icono: function () { return '<i class="fa fa-info-circle" style="color:#31b0d5"></i>'; } },
        { clave: 'velocidad', fecha: 'alerta_velocidad_fecha', msg: 'alerta_velocidad_message',
          icono: function () { return '<i class="fa fa-tachometer" style="color:#FF4545"></i>'; } },
        { clave: 'puerta', fecha: 'alerta_puerta_fecha', msg: 'alerta_puerta_message',
          icono: function (m) { return '<img src="../images/' + (m == 'PUERTA ABIERTA (DELANTERA)' ? 'opendoor' : 'closedoor') + '.png" height="20" width="20">'; } },
        { clave: 'puerta_trasera', fecha: 'alerta_puerta_fecha_trasera', msg: 'alerta_puerta_message_trasera',
          icono: function (m) { return '<img src="../images/' + (m == 'PUERTA ABIERTA (TRASERA)' ? 'opendoor' : 'closedoor') + '.png" height="20" width="20">'; } },
        { clave: 'desconx', fecha: 'alerta_desconx_fecha', msg: 'alerta_desconx_message',
          icono: function (m) { return '<i class="fa fa-plug" style="color:' + (String(m).includes('encendid') ? '#28F82B' : '#FF0000') + '"></i>'; } },
        { clave: 'gtgeo', fecha: 'alerta_gtgeo_fecha', msg: 'alerta_gtgeo_message',
          icono: function () { return '<i class="fa fa-compass" style="color:#F821D7"></i>'; } },
        { clave: 'panico_gv300', fecha: 'alerta_panico_fecha_message', msg: 'alerta_panico_message', panico: true,
          icono: function () { return '<i class="fa fa-exclamation-circle" style="color:#ff0000"></i>'; } },
        { clave: 'cortetubo', fecha: 'alerta_fecha_cortetubo', msg: 'alerta_cortetubo',
          icono: function () { return '<i class="fa fa-exclamation" style="color:#0000FF"></i>'; } }
    ];

    function notifEscapar(texto) {
        return $('<div>').text(texto == null ? '' : String(texto)).html();
    }

    // El backend envía 'd-m-Y H:i:s' (velocidad, puertas, desconexión, geocerca)
    // y 'Y-m-d H:i:s' (pánico, corte de tubo). Se interpretan ambos como hora local.
    function notifParsearFecha(texto) {
        if (texto == null) return null;
        let m = String(texto).match(/^(\d{1,4})[-\/](\d{1,2})[-\/](\d{1,4})[ T](\d{1,2}):(\d{2})(?::(\d{2}))?/);
        if (!m) {
            let d = new Date(texto);
            return isNaN(d.getTime()) ? null : d;
        }
        let anio, mes, dia;
        if (m[1].length === 4) { anio = +m[1]; mes = +m[2]; dia = +m[3]; }
        else { dia = +m[1]; mes = +m[2]; anio = +m[3]; }
        return new Date(anio, mes - 1, dia, +m[4], +m[5], +(m[6] || 0));
    }

    function notifDosDigitos(n) { return (n < 10 ? '0' : '') + n; }

    function notifFormatearFecha(d) {
        return notifDosDigitos(d.getDate()) + '/' + notifDosDigitos(d.getMonth() + 1) + '/' + d.getFullYear() + ' ' +
            notifDosDigitos(d.getHours()) + ':' + notifDosDigitos(d.getMinutes()) + ':' + notifDosDigitos(d.getSeconds());
    }

    function notifHoraRelativa(d) {
        let seg = Math.floor((Date.now() - d.getTime()) / 1000);
        if (seg < 60) return 'hace un momento';
        if (seg < 3600) return 'hace ' + Math.floor(seg / 60) + ' min';
        if (seg < 86400) return 'hace ' + Math.floor(seg / 3600) + ' h';
        return notifDosDigitos(d.getDate()) + '/' + notifDosDigitos(d.getMonth() + 1) + ' ' +
            notifDosDigitos(d.getHours()) + ':' + notifDosDigitos(d.getMinutes());
    }

    // Inserta el aviso en su posición por fecha (más reciente arriba)
    function notifInsertarOrdenado(lista, li, ts) {
        let siguiente = null;
        lista.children('li').each(function () {
            if (+$(this).attr('data-ts') < ts) { siguiente = this; return false; }
        });
        if (siguiente) li.insertBefore(siguiente);
        else lista.append(li);
    }

    function llenarNotificaciones(unidades) {
        let uNotificaciones = $('#uNotificaciones');
        let listaNotificaciones = $('#notificaciones');
        let oldIds = uNotificaciones.val();
        uNotificaciones.empty();
        let hayNuevas = false;

        for (let i = 0; i < unidades.unidades.length; i++)
        {
            let unidad = unidades.unidades[i];
            uNotificaciones.append($('<option>').val(unidad._id).text(unidad.descripcion));
            let notificacion = unidades.notificaciones ? unidades.notificaciones[i] : null;
            if (notificacion == null) continue;

            NOTIF_TIPOS.forEach(function (tipo) {
                let fechaTexto = notificacion[tipo.fecha];
                let mensaje = notificacion[tipo.msg];
                if (fechaTexto == null || mensaje == null) return;
                if (tipo.requiere && notificacion[tipo.requiere] == null) return;

                let clave = fechaTexto + '|' + unidad._id + '|' + tipo.clave;
                if (notifClaves[clave]) return;
                notifClaves[clave] = true;

                let fecha = notifParsearFecha(fechaTexto);
                let ts = fecha ? fecha.getTime() : 0;

                // Pánico reciente (últimos 15 min): alerta emergente, como antes
                if (tipo.panico && fecha && fecha.getTime() + 15 * 60000 >= Date.now())
                    alert('ALERTA ' + unidad.descripcion + ' BOTÓN PÁNICO ' + fechaTexto + ' ' + mensaje);

                let li = $('<li class="notif-item"></li>')
                    .attr('data-unidad', unidad._id)
                    .attr('data-ts', ts)
                    .toggleClass('notif-panico', !!tipo.panico)
                    .html(
                        '<div class="notif-icono">' + tipo.icono(mensaje) + '</div>' +
                        '<div class="notif-cuerpo">' +
                            '<div class="notif-cab">' +
                                '<span class="notif-unidad">' + notifEscapar(unidad.descripcion) + '</span>' +
                                '<span class="notif-hora" title="' + notifEscapar(fecha ? notifFormatearFecha(fecha) : fechaTexto) + '">' +
                                    notifEscapar(fecha ? notifHoraRelativa(fecha) : fechaTexto) + '</span>' +
                            '</div>' +
                            '<div class="notif-msg">' + notifEscapar(mensaje) + '</div>' +
                        '</div>'
                    );

                if (!notifPrimeraCarga) {
                    li.addClass('notif-nueva');
                    hayNuevas = true;
                    if (!panelAbierto) {
                        nuevasNotificaciones++;
                        if (tipo.panico) hayPanicoSinVer = true;
                    }
                    else setTimeout(function () { li.removeClass('notif-nueva'); actualizarIndicadoresNotificaciones(); }, 8000);
                }
                notifInsertarOrdenado(listaNotificaciones, li, ts);
            });
        }

        // Recortar: se quitan los más antiguos (están al final)
        listaNotificaciones.children('li').slice(NOTIF_MAX).remove();

        notifPrimeraCarga = false;
        if (hayNuevas) actualizarIndicadoresNotificaciones();

        uNotificaciones.val(oldIds);
        uNotificaciones.trigger('chosen:updated');
        uNotificaciones.trigger('change'); // aplica el filtro por unidad y el estado "Sin notificaciones"
    }

    // Mantener actualizadas las horas relativas ("hace 5 min")
    setInterval(function () {
        $('#notificaciones .notif-item').each(function () {
            let ts = +$(this).attr('data-ts');
            if (ts) $(this).find('.notif-hora').text(notifHoraRelativa(new Date(ts)));
        });
    }, 60000);

    function appendUnidades(data)
    {
        syncUnidadesIdsRutaActualDesdeHistorico(data);
        clearPuntosImaginarios();
        var div_unidad=  $('#div-unidad');
        var div_mensaje=  $('#div-mensaje');
        var unidad_movimiento = 0;
        var unidad_stop = 0;
        var unidad_no = 0;
        var unidad_e = 0;
        var ul=$('#ul_unidades');
        let bloques = $('#cooperativa').find("option:selected").data("bloques");
        let trafico = $('#cooperativa').find("option:selected").data("trafico");

        if (trafico) {
            mostrarBotonTrafico();
            mostrarPoiBar();
        } else {
            ocultarBotonTrafico();
            ocultarPoiBar();

        }

        if(trafico){
            let cooperativa = $('#cooperativa').find("option:selected");
            loadPuntosImaginarios(cooperativa.val());
        }
        else{
            clearPuntosImaginarios();
        }
      
        

        if(data.unidades.length==0)
        {
            ul.empty();
            div_mensaje.empty();
            div_mensaje.append('<div class="alert alert-info"> <strong>No se encontraron resultados.</strong> </div>');
            $('#cantidad').text(0);
            $('#cantidad_no').text(0);
            $('#cantidad_movimiento').text(0);
            $('#cantidad_e').text(0);
            $('#cantidad_stop').text(0);
            $('#txtBloque').val('');
        }
        else
        {

          llenarNotificaciones(data);
          div_mensaje.empty();
          if (bloques === true) {
            $('#txtBloque').text("Activo: Bloque "+data.bloque);
          }
          else{
            $('#txtBloque').val('');

          }

          $('#cantidad').text(data.unidades.length);

            
            ul.empty();

            var geocoder = new google.maps.Geocoder;
            var ubication;           
            
            var fecha_gps;
            var fecha_puerta_abierta_delanterapr;
            var fecha_puerta_cerrada_delanterapr;
            var voltaje;
            var estado;  
            var fecha_gps_marker;
            var fecha_servidor;
            var ruta_actual,ruta_fecha,ruta_conductor;      
            
            for (var i = 0, len = data.unidades.length; i < len; i++)
            {
                fecha_gps=' - ';
                voltaje=' - ';
                var fechaGpsRawUnidad = null;

                if(data.array_fechas[i].fecha_gps!=null){
                    fechaGpsRawUnidad = data.array_fechas[i].fecha_gps.date;
                    fecha_gps =new Date(fechaGpsRawUnidad).format('H:i:s');
                    fecha_gps_marker=new Date(fechaGpsRawUnidad).format('d-m-Y H:i:s');;
                }else{
                    fecha_gps_marker='-';
                }

                estado = estadoVistaListaUnidad({
                    estado_movil: data.unidades[i].estado_movil,
                    fecha_gps: fechaGpsRawUnidad
                });

                if(data.array_fechas[i].fecha_servidor!=null){
                    fecha_servidor =new Date(data.array_fechas[i].fecha_servidor.date).format('d-m-Y H:i:s');
                }else{
                    fecha_servidor='-';
                }


                fecha_puerta_abierta_delanterapr = data.unidades[i].fecha_puerta_abierta_delanterapr || null;
                fecha_puerta_cerrada_delanterapr = data.unidades[i].fecha_puerta_cerrada_delanterapr || null;

                ruta_actual='';
                ruta_actual=data.array_rutas[i].ruta_actual;
                ruta_fecha='';
                ruta_fecha=data.array_rutas[i].ruta_fecha;
                ruta_conductor = formatRutaConductorDisplay(data.array_rutas[i].ruta_conductor);
                
                ruta_hora_fin=data.array_rutas[i].ruta_hora_fin;

                if(data.array_formatted_address[i].formatted_address!=null)
                    ubication=data.array_formatted_address[i].formatted_address;
                
                if(data.unidades[i].voltaje!=null)
                    voltaje= data.unidades[i].voltaje;

                    voltaje=voltaje.toString().substring(0,2);

                var iId = 'i' + data.unidades[i]._id; 
                var gId = 'g' + data.unidades[i]._id; 
                var bId = 'i' + data.unidades[i]._id; 
                console.log(data.unidades[i].climatizada);

                var _nvInit = data.unidades[i].numvuelta;
                if (_nvInit == null || _nvInit === '') {
                    _nvInit = (data.array_rutas[i] && data.array_rutas[i].numvuelta != null) ? data.array_rutas[i].numvuelta : 0;
                }
                var vueltaHtmlI = htmlBadgeNumVuelta(_nvInit, ruta_actual);
                var contPdAbiertaHtmlI = htmlBadgeContPdAbierta(data.unidades[i].contpdabierta);

                sentido='';

                if(data.unidades[i].sentido){
                    if(data.unidades[i].sentido=='i'){
                        sentido='<i class="fa fa-arrow-circle-right" title="IDA" style="color:green"></i>&nbsp&nbsp';
                    }
                    else if(data.unidades[i].sentido=='r'){
                        sentido='<i class="fa fa-arrow-circle-left" title="RETORNO" style="color:#001672"></i>&nbsp&nbsp';
                    }
                }

                // Icono de ignición — se incluye directamente en el HTML antes del fa-bus
                var _ignIconIdI = 'ignicion_' + data.unidades[i]._id;
                var ignicionHtmlI = '';
                var _ignfI = data.unidades[i].ignicionf;
                if (_ignfI === 'on' || _ignfI === 'off') {
                    ignicionHtmlI = (_ignfI === 'on')
                        ? '<i id="' + _ignIconIdI + '" class="fa fa-dot-circle-o" title="IG ON"  style="color:green; pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;'
                        : '<i id="' + _ignIconIdI + '" class="fa fa-dot-circle-o" title="IG OFF" style="color:red;   pointer-events:none; cursor:default;"></i>&nbsp;&nbsp;';
                }

                switch(estado)
                {
                    case 'D':
                        unidad_stop++;
                        ul.append(
                                '<li class="list-group-item" id=\''+ data.unidades[i]._id + '\'>'+
                                htmlRespaldoLi(data.unidades[i]) +
                                    ((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                    ((data.unidades[i].rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                vueltaHtmlI+sentido+ignicionHtmlI+'<i id="' + iId + '" onclick="velocimetro_change('+data.unidades[i].velocidad_actual+');$(\'#progress\').modal(\'show\');selectUnidad(\''+ data.unidades[i]._id+'\',\''+fecha_gps_marker+'\',\''+fecha_servidor+'\',1);" class="fa fa-bus" style="color:#F44336"></i>&nbsp'+ 
                                data.unidades[i].descripcion+'&nbsp&nbsp <i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ data.unidades[i].latitud+'\',\''+ data.unidades[i].longitud+'\');" class="fa fa-map-marker" style="color:#F44336"></i>&nbsp'+fecha_gps+'  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp'+  Math.round(data.unidades[i].velocidad_actual)+''+'&nbsp&nbsp&nbsp<i class="fa fa-bolt" style="color:#F44336"></i>&nbsp'+htmlVoltajeUnidadLi(data.unidades[i]._id, voltaje, data.unidades[i].voltaje)
                                +'&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#F44336"></i>&nbsp'+htmlContadorUnidadLi(data.unidades[i]._id, data.unidades[i].contador_total, data.unidades[i].contador_diario)
                                +'&nbsp&nbsp&nbsp'+((data.unidades[i].is_atm !== "undefined")?((data.unidades[i].is_atm===0)?'':((data.unidades[i].is_atm===1)?'<font color="green"><strong>ATM</strong></font>':'')):'')
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp'
                                + contPdAbiertaHtmlI + htmlPuertaDelanteraprLi(data.unidades[i], fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr)
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">'+ruta_actual+'</font>'
                                +'&nbsp&nbsp<font color="black">('+ruta_fecha+')</font>-<font color="red">('+ruta_hora_fin+')</font>&nbsp&nbsp<font color="black">'+ruta_conductor+'</font>'
                                +((data.array_bitacora[i].bitacora !="")?('&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ data.unidades[i]._id+'\');" width="20" height="20" src="'+((data.array_bitacora[i].bitacora=="R")?'/images/police.png"':((data.array_bitacora[i].bitacora=="M")?'/images/mantenimiento.png"':((data.array_bitacora[i].bitacora=="O")?'/images/other.png"':'#"')))+'/>'):'&nbsp&nbsp&nbsp')
                                + htmlContadorImgUnidadLi('D', data.unidades[i])
                                + ((typeof dirTr !== 'undefined') ? dirTr.listaHtml(data.unidades[i]) : '')
                                + htmlBotonTramasLi(data.unidades[i])
                                +'</li>'
                        );
                        break;

                            
                    case 'E':
                        unidad_e++;
                        ul.append(
                                '<li class="list-group-item" id=\''+ data.unidades[i]._id + '\'>'+
                                htmlRespaldoLi(data.unidades[i]) +
                                    ((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                    ((data.unidades[i].rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                vueltaHtmlI+ignicionHtmlI+'<i id="' + iId + '" onclick="velocimetro_change('+data.unidades[i].velocidad_actual+');$(\'#progress\').modal(\'show\');selectUnidad(\''+ data.unidades[i]._id+'\',\''+fecha_gps_marker+'\',\''+fecha_servidor+'\',1);" class="fa fa-bus" style="color:#f49a16"></i>&nbsp'+ data.unidades[i].descripcion
                                +'&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ data.unidades[i].latitud+'\',\''+ data.unidades[i].longitud+'\');" class="fa fa-map-marker" style="color:#f49a16"></i>&nbsp'+fecha_gps+'  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp'+ Math.round(data.unidades[i].velocidad_actual)+''+'&nbsp&nbsp&nbsp<i class="fa fa-bolt" style="color:#f49a16"></i>&nbsp'+htmlVoltajeUnidadLi(data.unidades[i]._id, voltaje, data.unidades[i].voltaje)
                                +'&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#f49a16"></i>&nbsp'+htmlContadorUnidadLi(data.unidades[i]._id, data.unidades[i].contador_total, data.unidades[i].contador_diario)
                                +'&nbsp&nbsp&nbsp'+((data.unidades[i].is_atm !== "undefined")?((data.unidades[i].is_atm===0)?'':((data.unidades[i].is_atm===1)?'<font color="green"><strong>ATM</strong></font>':'')):'')
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp'
                                + contPdAbiertaHtmlI + htmlPuertaDelanteraprLi(data.unidades[i], fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr)
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">'+ruta_actual+'</font>'
                                // +((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">':'')
                                +'&nbsp&nbsp<font color="black">('+ruta_fecha+')</font>-<font color="red">('+ruta_hora_fin+')</font>&nbsp&nbsp<font color="black">'+ruta_conductor+'</font>'
                                +((data.array_bitacora[i].bitacora !="")?('&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ data.unidades[i]._id+'\');" width="20" height="20" src="'+((data.array_bitacora[i].bitacora=="R")?'/images/police.png"':((data.array_bitacora[i].bitacora=="M")?'/images/mantenimiento.png"':((data.array_bitacora[i].bitacora=="O")?'/images/other.png"':'#"')))+'/>'):'&nbsp&nbsp&nbsp')
                                + htmlContadorImgUnidadLi('E', data.unidades[i])
                                + ((typeof dirTr !== 'undefined') ? dirTr.listaHtml(data.unidades[i]) : '')
                                + htmlBotonTramasLi(data.unidades[i])
                                +'</li>'
                        );
                        break;

                    case 'M':
                        unidad_movimiento++;
                        ul.append(
                                '<li class="list-group-item" id=\''+ data.unidades[i]._id + '\'>'+
                                htmlRespaldoLi(data.unidades[i]) +
                                    ((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                    ((data.unidades[i].rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                vueltaHtmlI+sentido+ignicionHtmlI+'<i id="' + iId + '" onclick="velocimetro_change('+data.unidades[i].velocidad_actual+');$(\'#progress\').modal(\'show\');selectUnidad(\''+ data.unidades[i]._id+'\',\''+fecha_gps_marker+'\',\''+fecha_servidor+'\',1);" class="fa fa-bus" style="color:#00AA88"></i>&nbsp'+ data.unidades[i].descripcion
                                +'&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ data.unidades[i].latitud+'\',\''+ data.unidades[i].longitud+'\');" class="fa fa-map-marker" style="color:#00AA88"></i>&nbsp'+fecha_gps+'  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp'+ Math.round(data.unidades[i].velocidad_actual)+''+'&nbsp&nbsp&nbsp<i class="fa fa-bolt" style="color:#00AA88"></i>&nbsp'+htmlVoltajeUnidadLi(data.unidades[i]._id, voltaje, data.unidades[i].voltaje)+'&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#00AA88"></i>&nbsp'
                                +htmlContadorUnidadLi(data.unidades[i]._id, data.unidades[i].contador_total, data.unidades[i].contador_diario)
                                +'&nbsp&nbsp&nbsp'+((data.unidades[i].is_atm !== "undefined")?((data.unidades[i].is_atm===0)?'':((data.unidades[i].is_atm===1)?'<font color="green"><strong>ATM</strong></font>':'')):'')
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp'
                                + contPdAbiertaHtmlI + htmlPuertaDelanteraprLi(data.unidades[i], fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr)
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">'+ruta_actual+'</font>'
                                // +((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">':'')
                                +'&nbsp&nbsp<font color="black">('+ruta_fecha+')</font>-<font color="red">('+ruta_hora_fin+')</font>&nbsp&nbsp<font color="black">'+ruta_conductor+'</font>'
                                +((data.array_bitacora[i].bitacora !="")?('&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ data.unidades[i]._id+'\');" width="20" height="20" src="'+((data.array_bitacora[i].bitacora=="R")?'/images/police.png"':((data.array_bitacora[i].bitacora=="M")?'/images/mantenimiento.png"':((data.array_bitacora[i].bitacora=="O")?'/images/other.png"':'#"')))+'/>'):'&nbsp&nbsp&nbsp')
                                + htmlContadorImgUnidadLi('M', data.unidades[i])
                                + ((typeof dirTr !== 'undefined') ? dirTr.listaHtml(data.unidades[i]) : '')
                                + htmlBotonTramasLi(data.unidades[i])
                                +'</li>'
                        );
                        break;



                    default:
                        unidad_no++;
                        ul.append(
                                '<li class="list-group-item" id=\'' + data.unidades[i]._id + '\'>' +
                                htmlRespaldoLi(data.unidades[i]) +
                                ((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                ((data.unidades[i].rampa==true)?'<img src="../images/disabled.png" height="20" width="20">&nbsp&nbsp':'&nbsp&nbsp')+
                                vueltaHtmlI+ignicionHtmlI+'<i id="' + iId + '" onclick="velocimetro_change('+data.unidades[i].velocidad_actual+');$(\'#progress\').modal(\'show\');selectUnidad(\''+ data.unidades[i]._id+'\',\''+fecha_gps_marker+'\',\''+fecha_servidor+'\',1);" class="fa fa-bus" style="color:#990073"></i>&nbsp' + data.unidades[i].descripcion 
                                + '&nbsp&nbsp<i id="' + gId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_GEOCODE(\''+ data.unidades[i].latitud+'\',\''+ data.unidades[i].longitud+'\');" class="fa fa-map-marker" style="color:#990073"></i>&nbsp' + fecha_gps + '  <i class="fa fa-tachometer" style="color:#000E4C"></i>&nbsp' + Math.round(data.unidades[i].velocidad_actual) + '' + '&nbsp&nbsp&nbsp<i class="fa fa-bolt" style="color:#990073"></i>&nbsp' + htmlVoltajeUnidadLi(data.unidades[i]._id, voltaje, data.unidades[i].voltaje) + '&nbsp&nbsp&nbsp<i class="fa fa-users" style="color:#990073"></i>&nbsp'
                                + htmlContadorUnidadLi(data.unidades[i]._id, data.unidades[i].contador_total, data.unidades[i].contador_diario)
                                +'&nbsp&nbsp&nbsp'+((data.unidades[i].is_atm !== "undefined")?((data.unidades[i].is_atm===0)?'':((data.unidades[i].is_atm===1)?'<font color="green"><strong>ATM</strong></font>':'')):'')
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp'
                                + contPdAbiertaHtmlI + htmlPuertaDelanteraprLi(data.unidades[i], fecha_puerta_abierta_delanterapr, fecha_puerta_cerrada_delanterapr)
                                +'&nbsp&nbsp&nbsp|&nbsp&nbsp&nbsp<font color="black">'+ruta_actual+'</font>'
                                // +((data.unidades[i].climatizada==true)?'<img src="../images/snowflake.png" height="20" width="20">':'')
                                +'&nbsp&nbsp<font color="black">('+ruta_fecha+')</font>-<font color="red">('+ruta_hora_fin+')</font>&nbsp&nbsp<font color="black">'+ruta_conductor+'</font>'
                                +((data.array_bitacora[i].bitacora !="")?('&nbsp&nbsp&nbsp|&nbsp&nbsp <img id="' + bId + '" onclick="$(\'#progress\').modal(\'show\');selectUnidad_Bitacora(\''+ data.unidades[i]._id+'\');" width="20" height="20" src="'+((data.array_bitacora[i].bitacora=="R")?'/images/police.png"':((data.array_bitacora[i].bitacora=="M")?'/images/mantenimiento.png"':((data.array_bitacora[i].bitacora=="O")?'/images/other.png"':'#"')))+'/>'):'&nbsp&nbsp&nbsp')
                                + htmlContadorImgUnidadLi(estado, data.unidades[i])
                                + ((typeof dirTr !== 'undefined') ? dirTr.listaHtml(data.unidades[i]) : '')
                                + htmlBotonTramasLi(data.unidades[i])
                                +'</li>'
                        );
                        break;
                }

                var currentLi = document.getElementById(iId);
                aplicarIconoListaUnidad(currentLi, data.unidades[i]);
                var currentU = data.unidades[i];
                try {
                    var _afU = data.array_fechas[i];
                    if (_afU) {
                        currentU.diferencia = _afU.diferencia;
                        if (_afU.fecha_gps != null) {
                            currentU.fecha_gps = (typeof _afU.fecha_gps === 'object' && _afU.fecha_gps.date !== undefined && _afU.fecha_gps.date !== null)
                                ? _afU.fecha_gps.date : _afU.fecha_gps;
                        } else {
                            currentU.fecha_gps = null;
                        }
                    }
                } catch (eUaf) {}
                currentU.estado_movil = (estado === 'no_envia_trama') ? 'NS' : estado;
                var currentFechagps = fecha_gps_marker;
                var currentFecha = fecha_servidor;
                if (currentLi != null && currentLi != undefined)
                {
                    currentLi.currentU = currentU;
                    currentLi.currentFechagps = currentFechagps;
                    currentLi.currentFecha = currentFecha;
                    currentLi.onclick = function () {
                        selectUnidad(this.currentU,this.currentFechagps,this.currentFecha,1);
                    };
                    // Establecer estado inicial del bolt blink según tiempo_power guardado en BD
                    var _tp  = (currentU.tiempo_power != null) ? parseFloat(currentU.tiempo_power) : 0;
                    var _tpuRaw = currentU.tiempo_power_update;
                    // tiempo_power_update puede llegar como string ISO, objeto {$date:...} de MongoDB, o null
                    var _tpu = null;
                    if (_tpuRaw) {
                        try {
                            // MongoDB extended JSON: {"$date": "..."} o {"$date": <ms>}
                            if (typeof _tpuRaw === 'object' && _tpuRaw.$date) {
                                _tpu = new Date(_tpuRaw.$date);
                            } else {
                                _tpu = new Date(_tpuRaw);
                            }
                            if (isNaN(_tpu.getTime())) _tpu = null;
                        } catch(e) { _tpu = null; }
                    }
                    if (_tp > 0 && _tpu) {
                        var _horasRestI = _tp - ((Date.now() - _tpu.getTime()) / 3600000);
                        if (_horasRestI > 0) {
                            currentLi._is_power_blink        = true;
                            currentLi._tiempo_power          = _tp;
                            currentLi._tiempo_power_update   = _tpu;
                            var _boltElI = currentLi.querySelector('.fa-bolt');
                            if (_boltElI) _boltElI.classList.add('bolt-power-blink');
                        }
                    }
                    // Estado inicial voltaje blink según tiempo_voltaje guardado en BD
                    var _tv  = (currentU.tiempo_voltaje != null) ? parseFloat(currentU.tiempo_voltaje) : 0;
                    var _tvuRaw = currentU.tiempo_voltaje_update;
                    var _tvu = null;
                    if (_tvuRaw) {
                        try {
                            if (typeof _tvuRaw === 'object' && _tvuRaw.$date) {
                                _tvu = new Date(_tvuRaw.$date);
                            } else {
                                _tvu = new Date(_tvuRaw);
                            }
                            if (isNaN(_tvu.getTime())) _tvu = null;
                        } catch(eTv) { _tvu = null; }
                    }
                    if (_tv > 0 && _tvu) {
                        var _horasRestVI = _tv - ((Date.now() - _tvu.getTime()) / 3600000);
                        if (_horasRestVI > 0) {
                            currentLi._is_voltaje_blink        = true;
                            currentLi._tiempo_voltaje          = _tv;
                            currentLi._tiempo_voltaje_update   = _tvu;
                            var _voltElI = currentLi.querySelector('.unidad-voltaje-disp');
                            if (_voltElI) _voltElI.classList.add('voltaje-alerta-blink');
                        }
                    }
                }
                var _rowEstadoVista = document.getElementById(data.unidades[i]._id);
                if (_rowEstadoVista) {
                    _rowEstadoVista._estado_vista = (estado === 'no_envia_trama') ? 'no_envia_trama' : estado;
                }
                var _rowPuerta = document.getElementById(data.unidades[i]._id);
                if (_rowPuerta) {
                    try { syncPuertaDelanteraprCronometroLi(_rowPuerta, currentU); } catch (ePuerta) {}
                }
                try { aplicarTitileoVoltajeUnidad(data.unidades[i]._id, data.unidades[i]); } catch (eVolt) {}
            }

            // Unidades de respaldo: siempre al final del listado (con grupos, en su propia sección)
            unidadesRespaldo = {};
            var _ulResp = document.getElementById('ul_unidades');
            for (var _r = 0; _r < data.unidades.length; _r++) {
                if (data.unidades[_r].respaldo !== true) continue;
                var _liResp = document.getElementById(data.unidades[_r]._id);
                if (!_liResp) continue;
                unidadesRespaldo[String(data.unidades[_r]._id)] = true;
                _liResp.classList.add('unidad-respaldo');
                if (!GRUPOS_HOME && _ulResp) _ulResp.appendChild(_liResp);
            }

            $('#cantidad_no').text(unidad_no);
            $('#cantidad_movimiento').text(unidad_movimiento);
            $('#cantidad_e').text(unidad_e);
            $('#cantidad_stop').text(unidad_stop);

            if (GRUPOS_HOME) {
                // Total solo de las unidades listadas (con filtro por grupo puede ser menor)
                var _totalVisibles = unidad_no + unidad_movimiento + unidad_e + unidad_stop;
                $('#cantidad').text(_totalVisibles);
                if (_totalVisibles === 0)
                    div_mensaje.append('<div class="alert alert-info"> <strong>No hay unidades en los grupos seleccionados.</strong> </div>');
                agruparListaUnidades();
            }

            // Forzar fetch inmediato de meta (tiempo_power, bolt_activo, ruta, etc.)
            // limpiando la caché de las unidades recién pintadas para ignorar el TTL.
            setTimeout(function () {
                for (var _j = 0; _j < data.unidades.length; _j++) {
                    delete unidadesMetaCache[data.unidades[_j]._id];
                }
                refreshVisibleUnidadesMeta();
            }, 0);
        }

    }
	function cargarTodasLasUnidades()
	{
		currentUnidad = null;
        @if(isset($id_coop))
		    setUnidadesOnMap('{{$id_coop}}',true);
        @endif
	}


    // =========================
    // ÍCONO DE MAPA POR TIPO DE UNIDAD
    // Se muestra en todos los niveles de zoom, con tamaño según el zoom y una
    // flecha de rumbo al frente: verde IDA, azul RETORNO, roja sin despacho.
    // Las unidades sin ícono configurado conservan el bus / flecha clásicos.
    // =========================
    var ICONO_BUS_PX = 32; // autobu.png mide 24 px; se muestra un poco más grande
    var COLOR_SENTIDO_IDA = '#1E9E4A';
    var COLOR_SENTIDO_RETORNO = '#1565C0';
    var COLOR_SIN_DESPACHO = '#D32F2F';
    var iconosMapaCache = {};  // icono_mapa_url -> HTMLImageElement | 'cargando' | 'error'
    var iconosUnidadCompuestos = {}; // url|px|color|ángulo -> objeto icon de Google Maps
    var iconosUnidadCompuestosTotal = 0;
    var iconoBusDefault = null;

    function colorSentidoUnidad(sentido) {
        var s = (sentido == null || sentido === false) ? '' : String(sentido).trim().toLowerCase();
        if (s === 'i' || s.indexOf('ida') === 0) return COLOR_SENTIDO_IDA;
        if (s === 'r' || s.indexOf('ret') === 0) return COLOR_SENTIDO_RETORNO;
        return COLOR_SIN_DESPACHO;
    }

    // Rumbo en grados (0 = norte, horario) redondeado a 5° para reutilizar íconos; null si no hay.
    function normalizarAnguloUnidad(angulo) {
        var a = parseFloat(angulo);
        if (isNaN(a)) return null;
        a = Math.round(a / 5) * 5 % 360;
        return a < 0 ? a + 360 : a;
    }

    // Tamaño (px) del contenido del ícono según el zoom. Tabla afinada a mano: discreto
    // en la vista de ciudad y legible a nivel de calle, sin tapar las calles.
    var TAM_ICONO_POR_ZOOM = { 10: 22, 11: 24, 12: 26, 13: 28, 14: 30, 15: 34, 16: 38, 17: 42, 18: 46, 19: 48, 20: 50 };
    function tamIconoUnidadPorZoom() {
        var z = (map && map.getZoom) ? Math.round(map.getZoom()) : 13;
        if (z == null || isNaN(z)) z = 13;
        if (z < 10) return 20;
        if (z > 20) return 52;
        return TAM_ICONO_POR_ZOOM[z];
    }

    // Silueta de la imagen: recuadro de la parte visible (alfa > 0) y una muestra de
    // sus píxeles opacos, relativos al centro de ese recuadro (en px de la imagen).
    // Sirve para pegar la flecha al contorno real del vehículo y no a su cuadro.
    var SILUETA_MAX_LADO = 64;
    function siluetaImagen(img) {
        if (img._silueta) return img._silueta;
        var iw = img.naturalWidth || img.width || 1;
        var ih = img.naturalHeight || img.height || 1;
        var sil = { x: 0, y: 0, w: iw, h: ih, puntos: null };
        try {
            var f = Math.min(1, SILUETA_MAX_LADO / Math.max(iw, ih));
            var mw = Math.max(1, Math.round(iw * f)), mh = Math.max(1, Math.round(ih * f));
            var cv = document.createElement('canvas');
            cv.width = mw;
            cv.height = mh;
            var cx = cv.getContext('2d');
            cx.drawImage(img, 0, 0, mw, mh);
            var data = cx.getImageData(0, 0, mw, mh).data;
            var opacos = [];
            var minX = mw, minY = mh, maxX = -1, maxY = -1;
            for (var y = 0; y < mh; y++) {
                for (var x = 0; x < mw; x++) {
                    if (data[(y * mw + x) * 4 + 3] > 40) {
                        opacos.push(x, y);
                        if (x < minX) minX = x;
                        if (x > maxX) maxX = x;
                        if (y < minY) minY = y;
                        if (y > maxY) maxY = y;
                    }
                }
            }
            if (maxX >= minX && maxY >= minY) {
                var sx = iw / mw, sy = ih / mh;
                sil.x = minX * sx;
                sil.y = minY * sy;
                sil.w = (maxX - minX + 1) * sx;
                sil.h = (maxY - minY + 1) * sy;
                var ccx = sil.x + sil.w / 2, ccy = sil.y + sil.h / 2;
                sil.puntos = [];
                for (var i = 0; i < opacos.length; i += 2) {
                    // Centro del píxel de la máscara, en px de la imagen.
                    sil.puntos.push((opacos[i] + 0.5) * sx - ccx, (opacos[i + 1] + 0.5) * sy - ccy);
                }
            }
        } catch (e) { /* imagen de otro origen: se usa el cuadro completo */ }
        img._silueta = sil;
        return sil;
    }

    // Hasta dónde llega la silueta en la dirección (ux, uy) dentro de una franja de
    // ±media de ancho, en px de pantalla (k = escala imagen → pantalla).
    function alcanceSilueta(sil, k, ux, uy, media) {
        if (sil.puntos && sil.puntos.length) {
            var mejor = -Infinity, p = sil.puntos;
            for (var i = 0; i < p.length; i += 2) {
                var px = p[i] * k, py = p[i + 1] * k;
                if (Math.abs(px * -uy + py * ux) > media) continue;
                var d = px * ux + py * uy;
                if (d > mejor) mejor = d;
            }
            if (mejor > -Infinity) return mejor;
        }
        var mw = sil.w * k / 2, mh = sil.h * k / 2;
        var ax = Math.abs(ux), ay = Math.abs(uy);
        return Math.min(ax > 1e-6 ? mw / ax : Infinity, ay > 1e-6 ? mh / ay : Infinity);
    }

    // Dibuja el ícono como en la app: el vehículo (vista lateral, frente a la derecha
    // en la imagen) gira según el rumbo y lleva una flecha en su frente que indica
    // hacia dónde avanza. Al ir hacia el oeste se refleja para no quedar de cabeza.
    // La flecha se pinta por debajo y su base queda oculta tras el vehículo, así se
    // ve como parte del mismo ícono. Se cachea por imagen, tamaño, color y rumbo (5°).
    function iconoUnidadCompuesto(img, url, sentido, angulo) {
        var px = tamIconoUnidadPorZoom();
        var color = colorSentidoUnidad(sentido);
        var ang = normalizarAnguloUnidad(angulo);
        var key = url + '|' + px + '|' + color + '|' + (ang === null ? 'x' : ang);
        if (iconosUnidadCompuestos[key]) return iconosUnidadCompuestos[key];

        var sil = siluetaImagen(img);
        var iw = img.naturalWidth || img.width || sil.w;
        var ih = img.naturalHeight || img.height || sil.h;
        var k = px / Math.max(sil.w, sil.h);
        var mw = sil.w * k / 2, mh = sil.h * k / 2;   // medio ancho / medio alto visibles

        var largoFlecha = Math.max(9, Math.round(px * 0.40));
        var media = Math.min(largoFlecha * 0.60, Math.max(4, mh * 1.05)); // media base
        var visible = largoFlecha * 0.70;             // parte de la flecha delante del frente
        var S = Math.ceil(2 * (Math.sqrt(mw * mw + mh * mh) + visible + 3));
        var dpr = Math.min(Math.max(window.devicePixelRatio || 1, 1), 3);
        var canvas = document.createElement('canvas');
        canvas.width = Math.ceil(S * dpr);
        canvas.height = Math.ceil(S * dpr);
        var ctx = canvas.getContext('2d');
        if (!ctx) return null;
        ctx.scale(dpr, dpr);
        ctx.imageSmoothingEnabled = true;
        ctx.imageSmoothingQuality = 'high';
        var c = S / 2;

        var giro = 0; // radianes; 0 = la imagen tal cual (frente al este)
        ctx.translate(c, c);
        if (ang !== null) {
            giro = (ang - 90) * Math.PI / 180;
            ctx.rotate(giro);
            if (ang > 180) ctx.scale(1, -1);
            // 1) Flecha (debajo), en el frente del vehículo (eje +x de la imagen).
            var frente = alcanceSilueta(sil, k, 1, 0, media);
            var punta = frente + visible;
            var base = punta - largoFlecha;
            ctx.beginPath();
            ctx.moveTo(punta, 0);
            ctx.lineTo(base, -media);
            ctx.lineTo(base, media);
            ctx.closePath();
            ctx.lineJoin = 'round';
            ctx.fillStyle = color;
            ctx.fill();
            ctx.lineWidth = Math.max(1.2, px / 30);
            ctx.strokeStyle = '#FFFFFF';
            ctx.stroke();
        }

        // 2) Vehículo encima, con sombra suave para despegarlo del mapa.
        ctx.save();
        ctx.shadowColor = 'rgba(0,0,0,0.30)';
        ctx.shadowBlur = 3;
        ctx.shadowOffsetY = 1;
        ctx.drawImage(img, -(sil.x + sil.w / 2) * k, -(sil.y + sil.h / 2) * k, iw * k, ih * k);
        ctx.restore();

        // Hasta dónde llega el dibujo bajo el centro, para colocar la placa debajo.
        var abajo = Math.abs(mw * Math.sin(giro)) + Math.abs(mh * Math.cos(giro));
        if (ang !== null) {
            var haciaAbajo = -Math.cos(ang * Math.PI / 180); // componente vertical del rumbo (pantalla)
            if (haciaAbajo > 0) abajo = Math.max(abajo, (mw + visible) * haciaAbajo);
        }

        var dataUrl;
        try {
            dataUrl = canvas.toDataURL('image/png');
        } catch (e) {
            return null; // imagen de otro origen sin CORS: se usa el ícono simple
        }
        // Evita crecer sin límite en sesiones largas.
        if (iconosUnidadCompuestosTotal > 3000) {
            iconosUnidadCompuestos = {};
            iconosUnidadCompuestosTotal = 0;
        }
        var icono = {
            url: dataUrl,
            scaledSize: new google.maps.Size(S, S),
            anchor: new google.maps.Point(S / 2, S / 2),
            labelOrigin: new google.maps.Point(S / 2, S / 2 + abajo + 8)
        };
        iconosUnidadCompuestos[key] = icono;
        iconosUnidadCompuestosTotal++;
        return icono;
    }

    // ---- Bus por defecto (unidades sin ícono configurado): el mismo autobu.png de la
    // vista general, tratado igual que un ícono configurado (escala con el zoom, gira
    // según el rumbo y lleva la flecha del sentido en su frente).
    var URL_ICONO_BUS_DEFAULT = '{{url("/images/autobu.png")}}';
    var imagenBusDefault = null; // HTMLImageElement | 'cargando' | 'error'

    function precargarImagenBus() {
        if (imagenBusDefault) return;
        imagenBusDefault = 'cargando';
        var img = new Image();
        img.onload = function () {
            imagenBusDefault = img;
            refrescarIconosUnidades();
        };
        img.onerror = function () { imagenBusDefault = 'error'; };
        img.src = URL_ICONO_BUS_DEFAULT;
    }

    // Flecha clásica: solo si la imagen del bus no se pudo cargar.
    function iconoFlechaUnidad(sentido, angulo) {
        return {
            path: google.maps.SymbolPath.FORWARD_CLOSED_ARROW,
            scale: 3,
            fillColor: colorSentidoUnidad(sentido),
            fillOpacity: 1.0,
            strokeColor: '#000000',
            strokeOpacity: 1.0,
            strokeWeight: 1.0,
            rotation: parseFloat(angulo) || 0,
            labelOrigin: new google.maps.Point(1, 10)
        };
    }

    // Ícono del marcador de una unidad para el zoom actual.
    function iconoMarcadorUnidad(id, sentido, angulo) {
        var url = urlIconoMapaUnidad(id);
        if (url) {
            precargarIconoUnidad(url);
            var img = iconosMapaCache[url];
            if (img && typeof img === 'object') {
                var compuesto = iconoUnidadCompuesto(img, url, sentido, angulo);
                if (compuesto) return compuesto;
                var px = tamIconoUnidadPorZoom();
                return {
                    url: url,
                    scaledSize: new google.maps.Size(px, px),
                    anchor: new google.maps.Point(px / 2, px / 2),
                    labelOrigin: new google.maps.Point(px / 2, px + 10)
                };
            }
        }
        // Sin ícono configurado, o mientras carga / si falló: el bus por defecto.
        precargarImagenBus();
        if (imagenBusDefault && typeof imagenBusDefault === 'object') {
            var bus = iconoUnidadCompuesto(imagenBusDefault, URL_ICONO_BUS_DEFAULT, sentido, angulo);
            if (bus) return bus;
            return getIconoBusDefault();
        }
        return imagenBusDefault === 'error' ? iconoFlechaUnidad(sentido, angulo) : getIconoBusDefault();
    }

    function refrescarIconosUnidades(soloUrl) {
        for (var i = 0; i < array_marcador.length; i++) {
            var mk = array_marcador[i];
            if (soloUrl && urlIconoMapaUnidad(mk.getTitle()) !== soloUrl) continue;
            mk.setIcon(iconoMarcadorUnidad(mk.getTitle(), mk.sentido, mk.angulo));
        }
    }

    function getIconoBusDefault() {
        if (iconoBusDefault === null) {
            iconoBusDefault = {
                url: '{{url("/images/autobu.png")}}',
                scaledSize: new google.maps.Size(ICONO_BUS_PX, ICONO_BUS_PX),
                labelOrigin: new google.maps.Point(5, ICONO_BUS_PX + 1)
            };
        }
        return iconoBusDefault;
    }

    function urlIconoMapaUnidad(uid) {
        var iconos = getIconosTipoDeUnidad(uid);
        return (iconos && iconos.icono_mapa_url) ? iconos.icono_mapa_url : null;
    }

    function registrarIconoUnidad(unidad) {
        var uid = registrarTipoDeUnidad(unidad);
        var url = uid ? urlIconoMapaUnidad(uid) : null;
        if (url) precargarIconoUnidad(url);
    }

    // Precarga la imagen una sola vez por URL; mientras carga (o si falla) se usa el bus.
    function precargarIconoUnidad(url) {
        if (iconosMapaCache[url]) return;
        iconosMapaCache[url] = 'cargando';
        var img = new Image();
        img.onload = function () {
            iconosMapaCache[url] = img;
            refrescarIconosUnidades(url);
        };
        img.onerror = function () {
            iconosMapaCache[url] = 'error';
        };
        img.src = url;
    }

    function addMarker(html, latitude, longitude, id, angulo, placa,velocidad, sentido = false)
    {
        var icon;
        var mk;
        if (zoomUnidad)
        {
            if(id == zoomUnidadID){
                for(var i=0;i<array_marcador.length;i++)
                {
                    array_marcador[i].setMap(null);
                }
                
                icon = iconoMarcadorUnidad(id, sentido, angulo);

               mk = new google.maps.Marker({
                    position : { lat: parseFloat(latitude), lng : parseFloat(longitude) },
                    map : map,
                    icon:icon,
                    label : {text : placa},
                    title : id,
                    animation : google.maps.Animation.DROP
                });
                mk.sentido = sentido;
                mk.angulo = angulo;

                array_marcador.push(mk);

                console.log('se puso el marcador');

                google.maps.event.clearInstanceListeners(mk);
                var indice_actual=array_marcador.length-1;
                array_marcador_angulos[indice_actual]={rotacion:angulo,indice:indice_actual};
                var infoWindow = new google.maps.InfoWindow({
                    content : html
                });
                // Al abrirse, los contadores toman el valor en vivo (`unidad.contador`).
                google.maps.event.addListener(infoWindow, 'domready', function () { refrescarContadoresPopup(normalizarUnidadId(id)); });
            
                mk.addListener('click', function () {
                    infoWindow.open(map, mk);
                    velocimetro_change(velocidad);
                });
                if (currentUnidad != null)
                {
                    map.setCenter(mk.getPosition());
                    map.setZoom(20);
                    currentUnidad=null;
                }
                return mk;
                
            }
        }else{

            mk = getMarkerById(id);
            icon = iconoMarcadorUnidad(id, sentido, angulo);
            if (mk != null)
            {
                mk.setPosition({ lat: parseFloat(latitude), lng: parseFloat(longitude)});
                mk.setIcon(icon);
                mk.setMap(map);
            }
            else 
            {
                mk = new google.maps.Marker({
                    position : { lat: parseFloat(latitude), lng : parseFloat(longitude) },
                    map : map,
                    icon:icon,
                    label : {text : placa},
                    title : id,
                    animation : google.maps.Animation.DROP
                });
                array_marcador.push(mk);
            }
            // El zoom vuelve a dibujar el ícono con estos datos.
            mk.sentido = sentido;
            mk.angulo = angulo;

            google.maps.event.clearInstanceListeners(mk);
            var indice_actual=array_marcador.length-1;
            array_marcador_angulos[indice_actual]={rotacion:angulo,indice:indice_actual};
            var infoWindow = new google.maps.InfoWindow({
                content : html
            });
            // Al abrirse, los contadores toman el valor en vivo (`unidad.contador`).
            google.maps.event.addListener(infoWindow, 'domready', function () { refrescarContadoresPopup(normalizarUnidadId(id)); });
        
            mk.addListener('click', function () {
                infoWindow.open(map, mk);
                velocimetro_change(velocidad);
            });
            if (currentUnidad != null)
            {
                map.setCenter(mk.getPosition());
                map.setZoom(20);
                currentUnidad=null;
            }
            return mk;
        }
        
       
    }





    $('#fecha_inicio').datetimepicker();
    $('#fecha_fin').datetimepicker();
    var path = [];

    var marcadoresRutas = [];
    var marcadoresRutas_general = [];
    var arrayPoly=[];
    var arrayPoly2=[];

	$(function(){
        $('#btnEnviar').click(function () {
            var imei = $('#commandImei').val();
            var message = $('#commandMessage').val();
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error){
                    alert('There was an error executing the command.');
                }
                else{
                    alert('The command was successfully executed.');
                    $('#responseMessage').val(data.respuesta)
                }
            }, 'json');
        });

        $('#btnApagar').click(function () {
            var imei = $('#commandImei').val();
            var message = 'AT+GTOUT=gv300,1,,,0,0,0,0,0,0,0,,0,0,,,,FFFF$';
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error)
                alert('There was an error executing the command.');
                else
                alert('The command was successfully executed.');
            }, 'json');
        });

        $('#btnEncender').click(function () {
            var imei = $('#commandImei').val();
            var message = 'AT+GTOUT=gv300,0,,,0,0,0,0,0,0,0,,0,0,,,,FFFF$';
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error)
                alert('There was an error executing the command.');
                else
                alert('The command was successfully executed.');
            }, 'json');
        });

        $('#btnReset').click(function () {
            var imei = $('#commandImei').val();
            var message = 'AT+GTRTO=gv300,3,,,,,,FFFF$';
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error)
                alert('Hubo un error al ejecutar el comando.');
                else
                alert('Comando ejecutado exitosamente.');
            }, 'json');
        });

         $('#btnCompartir').click(function (e) {
            e.preventDefault(); 
            var lat = document.getElementById('latitudc').value.trim();
            var lng = document.getElementById('longitudc').value.trim();

            if (!lat || !lng || isNaN(lat) || isNaN(lng)) {
                alert(" No existen coordenadas válidas para compartir.");
                return;
            }

            var url = `https://www.google.com/maps?q=${lat},${lng}`;
            window.open(url, '_blank');
        });

        $('#btnFoto').click(function (e) {
            var imei = $('#commandImei').val();
            var message = 'AT+GTTAP=gv300,0,,,2,,,,,FFFF$';
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error)
                alert('Hubo un error al ejecutar el comando.');
                else
                alert('Comando ejecutado exitosamente.');
            }, 'json');
        });

        $('#btnPUbicacion').click(function (e) {
            var imei = $('#commandImei').val();
            var message = 'AT+GTRTO=gv300,1,,,,,,FFFF$';
            $.post('{{ url("/api/command") }}', {
                imei : imei,
                message : message
            }, function (data) {
                if (data.error) {
                    alert('Hubo un error al ejecutar el comando.');
                } else {
                    $('#commandModal').modal('hide');
                    alert('Comando ejecutado exitosamente.');
                    // Cerrar modal
                }

            }, 'json');
        });

        

        $('#ruta').change(function () {
            $('#progress').modal('show');
            $.get('{{ url("/puntos") }}', { rutas : $('#ruta').val() }, function (data) {
                var puntos = data.puntos;

                // Limpiar rutas y marcadores previos
                if (polyline != null) polyline.setPath([]);
                if (polyline2 != null) polyline2.setPath([]);
                for (var i = 0; i < marcadoresRutas.length; i++)
                    marcadoresRutas[i].setMap(null);
                marcadoresRutas = [];

                if (!puntos) puntos = [];
                var path = [];

                // 🔸 Dibujar banderas
                for (var i = 0; i < puntos.length; i++) {
                    for (var j = 0; j < puntos[i].length; j++) {
                        const punto = puntos[i][j];
                        let markerPosition = null;

                        // tipo_mar == 1 → bandera normal
                        if (punto.tipo_mar == 1 && punto.latitud && punto.longitud) {
                            markerPosition = {
                                lat: parseFloat(punto.latitud),
                                lng: parseFloat(punto.longitud)
                            };
                        }
                        // tipo_mar == 2 → bandera en el centro del polígono
                        else if (punto.tipo_mar == 2 && punto.poligono) {
                            try {
                                var polyCoords = (typeof punto.poligono === "string")
                                    ? JSON.parse(punto.poligono)
                                    : punto.poligono;

                                var sumLat = 0, sumLng = 0, valid = 0;
                                polyCoords.forEach(function (p) {
                                    var lat = parseFloat(p.lat),
                                        lng = parseFloat(p.lng);
                                    if (!isNaN(lat) && !isNaN(lng)) {
                                        sumLat += lat;
                                        sumLng += lng;
                                        valid++;
                                    }
                                });
                                if (valid > 0) {
                                    markerPosition = {
                                        lat: sumLat / valid,
                                        lng: sumLng / valid
                                    };
                                }
                            } catch (e) {
                                console.log(" Error al calcular centroide:", e);
                            }
                        }

                        // Crear bandera si hay posición válida
                        if (markerPosition) {
                            var icon = {
                                url: '{{url("/images/flag.png")}}',
                                scaledSize: new google.maps.Size(25, 25),
                                labelOrigin: new google.maps.Point(4, 25)
                            };
                            var marker = new google.maps.Marker({
                                map: map,
                                position: markerPosition,
                                icon: icon,
                                label: punto.descripcion
                            });
                            marcadoresRutas.push(marker);
                        }
                    }
                }

                //  Dibujar rutas
                var rutas = data.rutas || [];
                for (var i = 0; i < rutas.length; i++) {
                    var recorrido = rutas[i].recorrido;
                    for (var j = 0; j < recorrido.length; j++) {
                        path.push({
                            lat: parseFloat(recorrido[j].lat),
                            lng: parseFloat(recorrido[j].lng)
                        });
                    }
                }

                polyline = new google.maps.Polyline({
                    path: path,
                    geodesic: true,
                    strokeColor: '#2ecc71',
                    strokeOpacity: 1.0,
                    strokeWeight: 4
                });
                polyline2 = new google.maps.Polyline({
                    path: path,
                    geodesic: true,
                    strokeColor: '#fff',
                    strokeOpacity: 1.0,
                    strokeWeight: 2
                });

                polyline.setMap(map);
                polyline2.setMap(map);

                rutas_ids = [];
                if (data.rutas != null) {
                    for (var i = 0; i < data.rutas.length; i++)
                        rutas_ids.push(data.rutas[i]._id);
                }

                for (var i = 0; i < array_marcador.length; i++)
                    array_marcador[i].setMap(null);
                array_marcador = [];

                $('#progress').modal('hide');
                setUnidadesOnMap();
            }, 'json');
        });


        $('#ruta_atm').chosen({ witdh : '100%'}).change(function () {
            $.get('{{ url("/puntos-atm") }}', { rutas : $('#ruta_atm').val() }, function (data) {
                var puntos = data.puntos;

                // Limpiar rutas y marcadores previos
                if (polyline != null) polyline.setPath([]);
                if (polyline2 != null) polyline2.setPath([]);
                for (var i = 0; i < marcadoresRutas.length; i++)
                    marcadoresRutas[i].setMap(null);
                marcadoresRutas = [];
                var path = [];

                if (!puntos) puntos = [];

                //  Dibujar banderas
                for (var i = 0; i < puntos.length; i++) {
                    for (var j = 0; j < puntos[i].length; j++) {
                        const punto = puntos[i][j];
                        let markerPosition = null;

                        // tipo_mar == 1 → bandera normal
                        if (punto.tipo_mar == 1 && punto.latitud && punto.longitud) {
                            markerPosition = {
                                lat: parseFloat(punto.latitud),
                                lng: parseFloat(punto.longitud)
                            };
                        }
                        // tipo_mar == 2 → bandera en el centro del polígono
                        else if (punto.tipo_mar == 2 && punto.poligono) {
                            try {
                                var polyCoords = (typeof punto.poligono === "string")
                                    ? JSON.parse(punto.poligono)
                                    : punto.poligono;

                                var sumLat = 0, sumLng = 0, valid = 0;
                                polyCoords.forEach(function (p) {
                                    var lat = parseFloat(p.lat),
                                        lng = parseFloat(p.lng);
                                    if (!isNaN(lat) && !isNaN(lng)) {
                                        sumLat += lat;
                                        sumLng += lng;
                                        valid++;
                                    }
                                });
                                if (valid > 0) {
                                    markerPosition = {
                                        lat: sumLat / valid,
                                        lng: sumLng / valid
                                    };
                                }
                            } catch (e) {
                                console.log(" Error al calcular centroide:", e);
                            }
                        }

                        // Crear bandera si hay posición válida
                        if (markerPosition) {
                            var icon = {
                                url: '{{url("/images/flag.png")}}',
                                scaledSize: new google.maps.Size(25, 25),
                                labelOrigin: new google.maps.Point(4, 25)
                            };
                            var marker = new google.maps.Marker({
                                map: map,
                                position: markerPosition,
                                icon: icon,
                                label: punto.descripcion
                            });
                            marcadoresRutas.push(marker);
                        }
                    }
                }

                //  Dibujar rutas
                var rutas = data.rutas || [];
                for (var i = 0; i < rutas.length; i++) {
                    var recorrido = rutas[i].recorrido;
                    for (var j = 0; j < recorrido.length; j++) {
                        path.push({
                            lat: parseFloat(recorrido[j].lat),
                            lng: parseFloat(recorrido[j].lng)
                        });
                    }
                }

                polyline = new google.maps.Polyline({
                    path: path,
                    geodesic: true,
                    strokeColor: '#2ecc71',
                    strokeOpacity: 1.0,
                    strokeWeight: 4
                });
                polyline2 = new google.maps.Polyline({
                    path: path,
                    geodesic: true,
                    strokeColor: '#fff',
                    strokeOpacity: 1.0,
                    strokeWeight: 2
                });

                polyline.setMap(map);
                polyline2.setMap(map);

                for (var i = 0; i < array_marcador.length; i++)
                    array_marcador[i].setMap(null);
                array_marcador = [];

                setUnidadesOnMap();
            }, 'json');
        });


        $('#ruta_general').change(function () {
            $('#progress').modal('show');
            $.get('{{ url("/puntos") }}', {
                rutas : $('#ruta_general').val()
            }, function (data) {

                //  Limpiar rutas anteriores
                for (i = 0; i < arrayPoly.length; i++) {
                    arrayPoly[i].setPath([]);
                    arrayPoly2[i].setPath([]);
                }

                var puntos = data.puntos;
                var path = [];

                //  Limpiar marcadores previos
                for (var i = 0; i < marcadoresRutas_general.length; i++)
                    marcadoresRutas_general[i].setMap(null);
                marcadoresRutas_general = [];

                if (!puntos) puntos = [];

                for (var i = 0; i < puntos.length; i++) {
                    for (var j = 0; j < puntos[i].length; j++) {
                        const punto = puntos[i][j];
                        let markerPosition = null;

                        //  tipo_mar == 1 → coordenada normal
                        if (punto.tipo_mar == 1 && punto.latitud && punto.longitud) {
                            markerPosition = {
                                lat: parseFloat(punto.latitud),
                                lng: parseFloat(punto.longitud)
                            };
                        }
                        //  tipo_mar == 2 → centro del polígono
                        else if (punto.tipo_mar == 2 && punto.poligono) {
                            try {
                                var polyCoords = (typeof punto.poligono === "string")
                                    ? JSON.parse(punto.poligono)
                                    : punto.poligono;

                                var sumLat = 0, sumLng = 0, valid = 0;
                                polyCoords.forEach(function (p) {
                                    var lat = parseFloat(p.lat),
                                        lng = parseFloat(p.lng);
                                    if (!isNaN(lat) && !isNaN(lng)) {
                                        sumLat += lat;
                                        sumLng += lng;
                                        valid++;
                                    }
                                });
                                if (valid > 0) {
                                    markerPosition = {
                                        lat: sumLat / valid,
                                        lng: sumLng / valid
                                    };
                                }
                            } catch (e) {
                                console.log(" Error al calcular centroide:", e);
                            }
                        }

                        //  Crear bandera si hay posición válida
                        if (markerPosition) {
                            var icon = {
                                url: '{{url("/images/flag.png")}}',
                                scaledSize: new google.maps.Size(25, 25),
                                labelOrigin: new google.maps.Point(4, 25)
                            };

                            var marker = new google.maps.Marker({
                                map: map,
                                position: markerPosition,
                                icon: icon,
                                label: punto.descripcion
                            });

                            marcadoresRutas_general.push(marker);
                        }
                    }
                }

                var rutas = data.rutas;
                if (!rutas) rutas = [];

                for (var i = 0; i < rutas.length; i++) {
                    path = [];
                    var recorrido = rutas[i].recorrido;
                    for (var j = 0; j < recorrido.length; j++) {
                        path.push({
                            lat: parseFloat(recorrido[j].lat),
                            lng: parseFloat(recorrido[j].lng)
                        });
                    }

                    var color = "#2ECC70";
                    if (rutas[i].color == 'A') color = '#0048D8';
                    if (rutas[i].color == 'V') color = '#2ECC70';
                    if (rutas[i].color == 'C') color = '#715050';
                    if (rutas[i].color == 'M') color = '#922BA0';
                    if (rutas[i].color == 'R') color = '#CC2E2E';
                    if (rutas[i].color == 'N') color = '#000000';

                    var polyline_general = new google.maps.Polyline({
                        path: path,
                        geodesic: true,
                        strokeColor: color,
                        strokeOpacity: 1.0,
                        strokeWeight: 4
                    });

                    var polyline2_general = new google.maps.Polyline({
                        path: path,
                        geodesic: true,
                        strokeColor: '#fff',
                        strokeOpacity: 1.0,
                        strokeWeight: 2
                    });

                    polyline_general.setMap(map);
                    polyline2_general.setMap(map);

                    arrayPoly.push(polyline_general);
                    arrayPoly2.push(polyline2_general);
                }

                $('#progress').modal('hide');
            }, 'json');
        });

	});

</script>

@include('partials.estadisticas-contador-modal-scripts')


<script src="https://developers.google.com/maps/documentation/javascript/examples/markerclusterer/markerclusterer.js">
    </script>
<script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyDfiiN9arSm8MnKyU4ELDSZoj9QV19bMCg&libraries=places,geometry&callback=initMap"
    async defer></script>
@endsection
