const editor = document.querySelector('[data-floor-plan-editor]');

if (editor) {
    const rooms = Array.isArray(window.floorPlanData?.rooms) ? window.floorPlanData.rooms : [];
    const roomSelect = document.getElementById('room-to-mark');
    const imageFrame = document.getElementById('floor-plan-image-frame');
    const image = document.getElementById('floor-plan-image');
    const markerLayer = document.getElementById('floor-plan-markers');
    const message = document.getElementById('floor-plan-message');
    const clearButton = document.getElementById('clear-room-marker');
    const inputs = new Map();

    rooms.forEach((room) => {
        inputs.set(room.id, {
            x: editor.querySelector(`[data-room-coordinate="${room.id}"][data-coordinate-axis="x"]`),
            y: editor.querySelector(`[data-room-coordinate="${room.id}"][data-coordinate-axis="y"]`),
        });
    });

    const coordinate = (value) => {
        if (value === null || value === undefined || value === '') {
            return null;
        }

        const numeric = Number(value);
        return Number.isFinite(numeric) && numeric >= 0 && numeric <= 100 ? numeric : null;
    };

    const selectedRoom = () => rooms.find((room) => room.id === Number(roomSelect.value));

    const renderMarkers = () => {
        markerLayer.replaceChildren();
        const selectedId = Number(roomSelect.value);

        rooms.forEach((room) => {
            const x = coordinate(room.plan_x);
            const y = coordinate(room.plan_y);
            if (x === null || y === null) {
                return;
            }

            const selected = room.id === selectedId;
            const marker = document.createElement('button');
            marker.type = 'button';
            marker.className = selected
                ? 'pointer-events-auto absolute -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-rose-600 px-2 py-1 text-xs font-semibold text-white shadow-lg'
                : 'pointer-events-auto absolute -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white bg-indigo-700 p-1.5 text-transparent shadow';
            marker.textContent = selected ? room.name : '';
            marker.title = room.name;
            marker.setAttribute('aria-label', `Seleccionar ${room.name}`);
            marker.style.left = `${x}%`;
            marker.style.top = `${y}%`;
            marker.addEventListener('click', (event) => {
                event.stopPropagation();
                roomSelect.value = String(room.id);
                message.textContent = `${room.name} seleccionada. Haz clic en el plano para moverla.`;
                renderMarkers();
            });
            markerLayer.append(marker);
        });
    };

    roomSelect.addEventListener('change', () => {
        const room = selectedRoom();
        message.textContent = room
            ? `${room.name} seleccionada. Haz clic en el plano para ubicarla.`
            : '';
        renderMarkers();
    });

    imageFrame.addEventListener('click', (event) => {
        if (event.target.closest('button')) {
            return;
        }

        const room = selectedRoom();
        const bounds = image.getBoundingClientRect();
        if (!room || bounds.width <= 0 || bounds.height <= 0) {
            message.textContent = 'No se pudo determinar la ubicación en la imagen.';
            return;
        }

        const x = Math.min(100, Math.max(0, ((event.clientX - bounds.left) / bounds.width) * 100));
        const y = Math.min(100, Math.max(0, ((event.clientY - bounds.top) / bounds.height) * 100));
        room.plan_x = Number(x.toFixed(2));
        room.plan_y = Number(y.toFixed(2));

        const fields = inputs.get(room.id);
        fields.x.value = room.plan_x.toFixed(2);
        fields.y.value = room.plan_y.toFixed(2);
        message.textContent = `${room.name} ubicada en ${room.plan_x}% × ${room.plan_y}%. Guarda para aplicar los cambios.`;
        renderMarkers();
    });

    clearButton.addEventListener('click', () => {
        const room = selectedRoom();
        if (!room) {
            return;
        }

        room.plan_x = null;
        room.plan_y = null;
        const fields = inputs.get(room.id);
        fields.x.value = '';
        fields.y.value = '';
        message.textContent = `Se quitará el marcador de ${room.name} al guardar.`;
        renderMarkers();
    });

    image.addEventListener('error', () => {
        message.textContent = 'No se pudo cargar el plano para marcar las salas.';
    }, { once: true });

    renderMarkers();
}
