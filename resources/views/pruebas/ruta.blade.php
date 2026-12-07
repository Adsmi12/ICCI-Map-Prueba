<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Prueba de rutas · Campus UTA</title>
    @vite(['resources/js/pruebas/ruta.js'])
    <style>
        html, body { height: 100%; margin: 0; font-family: system-ui, sans-serif; font-size: 14px; }
        body { display: flex; }
        #panel { width: 340px; padding: 12px; overflow-y: auto; box-sizing: border-box; border-right: 1px solid #ddd; }
        #mapa { flex: 1; height: 100%; }
        fieldset { margin: 0 0 12px; padding: 8px; border: 1px solid #ccc; border-radius: 6px; }
        select, button { width: 100%; margin-top: 6px; padding: 6px; box-sizing: border-box; }
        [data-testid="p5-mensaje"][data-tipo="error"] { color: #b91c1c; }
        [data-testid="p5-mensaje"][data-tipo="info"] { color: #1d4ed8; }
        [data-testid="p5-detalle-edificio"] { margin-top: 8px; padding: 8px; background: #fef3c7; border-radius: 6px; }
    </style>
</head>
<body>
<div id="panel">
    <h3>Prueba de rutas</h3>

    <fieldset>
        <legend>1 · ¿Dónde estás? (HU-04)</legend>
        <button type="button" data-testid="p4-usar-gps">Usar mi ubicación (GPS)</button>
        <select data-testid="p4-origen-select" aria-label="Estoy en"></select>
        <div data-testid="p4-origen-actual">Sin origen</div>
        <div data-testid="p4-mensaje" role="status" hidden></div>
    </fieldset>

    <fieldset>
        <legend>2 · ¿A dónde vas? (HU-05)</legend>
        <select data-testid="p5-destino-select" aria-label="Destino"></select>
        <label><input type="checkbox" data-testid="p9-sin-escaleras"> Sin escaleras (HU-09)</label>
        <button type="button" data-testid="p5-ir">Cómo llegar</button>
    </fieldset>

    <fieldset>
        <legend>Ruta</legend>
        <div data-testid="p5-mensaje" role="status" hidden></div>
        <div data-testid="p5-resumen" hidden>
            <div>Distancia: <strong data-testid="p5-distancia"></strong></div>
            <div>Tiempo: <strong data-testid="p5-tiempo"></strong></div>
            <div data-testid="p5-destino"></div>
            <ul data-testid="p6-avisos" hidden></ul>
            <button type="button" data-testid="p5-ver-detalle" hidden>Ver detalle del edificio</button>
        </div>
        <div data-testid="p5-detalle-edificio" hidden></div>
    </fieldset>
</div>
<div id="mapa" data-testid="mapa"></div>
</body>
</html>
