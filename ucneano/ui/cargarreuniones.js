function cargarReuniones() {
    const contenedor = document.getElementById('reunionesid');

    if (!contenedor) {
        console.error("No se encontró el contenedor con id='reunionesid'");
        return;
    }

    contenedor.innerHTML = "";

    getAllCitas().then(response => {

        if (response.Validacion !== "Exitoso") return;

        response.data.forEach(cita => {
            const card = crearReunionCard(cita);
            contenedor.appendChild(card);
        });

    });
}

function crearReunionCard(cita) {
    const estado = cita.validacion;
    let iconEstado = "";
    let iconDireccion = "";

    switch (estado) {
        case "Aceptada":
            iconEstado = `<i class="ri-checkbox-circle-line" style="color:var(--green);"></i>`;
            iconDireccion = `<i class="ri-arrow-left-down-line incoming" style="color:var(--chat-sent);"></i>`;
            break;

        case "Pendiente":
            iconEstado = `<i class="ri-time-line" style="color:var(--yellow);"></i>`;
            iconDireccion = `<i class="ri-arrow-left-down-line incoming" style="color:var(--chat-sent);"></i>`;
            break;

        case "Rechazada":
            iconEstado = `<i class="ri-close-circle-line" style="color:var(--red);"></i>`;
            iconDireccion = `<i class="ri-arrow-right-up-line outgoing" style="color:var(--chat-sent);"></i>`;
            break;
    }

    const card = document.createElement("div");
    card.classList.add("reunion-card");

    card.dataset.cita = JSON.stringify(cita);

    card.innerHTML = `
        <div class="reunion-left">
            <img src="https://i.pravatar.cc/150?u=${cita.usuarioIdDestino}">
            <div class="reunion-info">
                <h3>${cita.razon}</h3>
                <small>Destinatario: ${cita.destinatario}</small>
                <small>Inicio: ${formatearFecha(cita.fechaInicio)}</small>
                <small>Fin: ${formatearFecha(cita.fechaFinal)}</small>
                <small>Estado: ${estado}</small>
            </div>
        </div>
        ${iconDireccion}
        ${iconEstado}
    `;

    card.onclick = () => openReunionModal(card);

    return card;
}


function openReunionModal(card) {
    const data = JSON.parse(card.dataset.cita);

    const modal = document.getElementById('modalReunion');
    modal.classList.add("active");

    document.getElementById("reunionIcon").src = `https://i.pravatar.cc/150?u=${data.usuarioIdDestino}`;
    document.getElementById("reunionTitle").innerText = data.razon;
    document.getElementById("reunionDestinatario").innerText = `Destinatario: ${data.destinatario}`;
    document.getElementById("reunionInicio").innerText = `Inicio: ${formatearFecha(data.fechaInicio)}`;
    document.getElementById("reunionFin").innerText = `Fin: ${formatearFecha(data.fechaFinal)}`;
    document.getElementById("reunionEstado").innerText = `Estado: ${data.validacion}`;

    const actions = document.getElementById("reunionActions");
    actions.innerHTML = "";

    if (data.validacion === "Aceptada") {
        actions.innerHTML = "Esta reunión ya fue aceptada.";
        return;
    }

    if (data.validacion === "Rechazada") {
        actions.innerHTML = "Esta reunión fue rechazada";
        return;
    }

    if (data.validacion === "Pendiente") {
        actions.innerHTML = `
            <button id="btnAceptar" style="background:var(--green);"><i class="ri-checkbox-circle-line"></i> Aceptar</button>
            <button id="btnRechazar" style="background:var(--red);"><i class="ri-close-circle-line"></i> Rechazar</button>
        `;

        document.getElementById("btnAceptar").onclick = () => actualizarEstado(data, "Aceptada");
        document.getElementById("btnRechazar").onclick = () => actualizarEstado(data, "Rechazada");
    }
}


function actualizarEstado(data, nuevoEstado) {
    data.validacion = nuevoEstado;

    updateCita(data).then(result => {
        closeReunionModal();
        cargarReuniones();
    });
}


function closeReunionModal() {
    document.getElementById("modalReunion").classList.remove("active");
}

function formatearFecha(fechaIso) {
    const fecha = new Date(fechaIso);
    const dia = fecha.getDate().toString().padStart(2, '0');
    const mes = (fecha.getMonth() + 1).toString().padStart(2, '0');
    const año = fecha.getFullYear();
    return `${dia}/${mes}/${año}`;
}


document.addEventListener("DOMContentLoaded", cargarReuniones);

function limpiarReuniones() {
    const contenedor = document.getElementById("reunionesid");
    if (contenedor) contenedor.innerHTML = "";
}

function refrescarReuniones() {
    limpiarReuniones();
    cargarReuniones();
}

const intervalId = setInterval(() => {
    const step = document.getElementById("step-5");

    if (!step) return;

    if (step.textContent.trim() === "Completado") {
        refrescarReuniones();
        clearInterval(intervalId);
    }
}, 2000);

document.getElementById('reload').addEventListener('click', function () {
 location.reload();
});