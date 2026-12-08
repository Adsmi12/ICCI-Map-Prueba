<div id="asistente-widget" style="position: fixed; bottom: 20px; right: 20px; z-index: 9999; width: 350px; font-family: system-ui, sans-serif; box-shadow: 0 10px 25px rgba(0,0,0,0.18); border-radius: 12px;">
    <div style="background: #1e293b; color: #fff; padding: 12px 16px; border-radius: 12px 12px 0 0; font-weight: 600; display: flex; justify-content: space-between; align-items: center;">
        <span>Asistente Virtual Campus UTA</span>
        <button type="button" id="asistente-toggle" style="background: transparent; border: none; color: #cbd5e1; cursor: pointer; font-size: 16px;">—</button>
    </div>

    <div id="asistente-cuerpo">
        <div id="asistente-mensajes" style="background: #fff; border-left: 1px solid #cbd5e1; border-right: 1px solid #cbd5e1; height: 290px; overflow-y: auto; padding: 12px; display: flex; flex-direction: column; gap: 8px;">
            <div style="background: #f1f5f9; color: #0f172a; padding: 8px 12px; border-radius: 8px; font-size: 14px;">
                Hola, consúltame ubicaciones, horarios o pídeme que te lleve a algún lugar del campus.
            </div>
        </div>

        <form id="asistente-form" style="display: flex; border: 1px solid #cbd5e1; border-radius: 0 0 12px 12px; overflow: hidden; background: #fff;">
            <input id="asistente-input" type="text" placeholder="Ej: ¿Dónde está jefatura?" required
                   style="flex: 1; border: none; padding: 10px 12px; outline: none; font-size: 14px;">
            <button type="submit" style="background: #2563eb; color: #fff; border: none; padding: 0 16px; cursor: pointer; font-weight: 500;">
                Enviar
            </button>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('asistente-form');
    const input = document.getElementById('asistente-input');
    const caja = document.getElementById('asistente-mensajes');
    const cuerpo = document.getElementById('asistente-cuerpo');
    const toggle = document.getElementById('asistente-toggle');

    toggle.addEventListener('click', () => {
        const oculto = cuerpo.style.display === 'none';
        cuerpo.style.display = oculto ? 'block' : 'none';
        toggle.textContent = oculto ? '—' : '+';
    });

    function agregarBurbuja(texto, esUsuario = false, extraHtml = '') {
        const div = document.createElement('div');
        div.style.cssText = esUsuario
            ? 'background:#2563eb; color:#fff; padding:8px 12px; border-radius:8px; align-self:flex-end; max-width:85%; font-size:14px;'
            : 'background:#f1f5f9; color:#0f172a; padding:8px 12px; border-radius:8px; align-self:flex-start; max-width:92%; font-size:14px;';
        div.innerHTML = `<p style="margin:0; line-height:1.4;">${texto}</p>${extraHtml}`;
        caja.appendChild(div);
        caja.scrollTop = caja.scrollHeight;
    }

    async function enviarConsulta(texto) {
        agregarBurbuja(texto, true);

        try {
            const res = await fetch('/asistente/consultar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify({
                    mensaje: texto,
                    ubicacion: window.ubicacionActualUsuario || null
                })
            });

            const data = await res.json();
            let extra = '';

            if (data.aviso_sistema) {
                extra += `<small style="display:block; color:#b45309; margin-top:6px; font-size:11px;">${data.aviso_sistema}</small>`;
            }

            if (data.tipo === 'ambiguedad' && Array.isArray(data.opciones)) {
                extra += '<div style="display:flex; flex-direction:column; gap:5px; margin-top:8px;">';
                data.opciones.forEach(op => {
                    extra += `<button type="button" class="btn-opcion-asistente" data-query="${op.consulta_sugerida}"
                                style="text-align:left; background:#fff; border:1px solid #94a3b8; border-radius:6px; padding:6px 8px; cursor:pointer; font-size:12px;">
                                <strong>${op.nombre}</strong><br><span style="color:#475569;">${op.detalle}</span>
                              </button>`;
                });
                extra += '</div>';
            }

            agregarBurbuja(data.mensaje || 'No pude procesar tu solicitud.', false, extra);

            if (data.accion) {
                window.dispatchEvent(new CustomEvent('asistente:accion', { detail: data.accion }));
            }
        } catch (err) {
            agregarBurbuja('Error de conexión con el servidor.', false);
        }
    }

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        const texto = input.value.trim();
        if (!texto) return;
        input.value = '';
        enviarConsulta(texto);
    });

    caja.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-opcion-asistente');
        if (btn) enviarConsulta(btn.dataset.query);
    });
});
</script>