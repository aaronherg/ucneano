let etapaIdentificacion = false;
let etapaRazon = false;
let etapaFechaInicio = false;
let etapaFechaFinal = false;
let etapaConfirmacion = false;

function actualizarEtapas(etapaIA, estadoIA) {
  etapaIdentificacion = etapaRazon = etapaFechaInicio = etapaFechaFinal = etapaConfirmacion = false;

  switch(etapaIA) {
    case 'Identificacion':
      etapaIdentificacion = true;
      break;
    case 'Razon':
      etapaIdentificacion = true;
      etapaRazon = true;
      break;
    case 'FechaInicio':
      etapaIdentificacion = etapaRazon = etapaFechaInicio = true;
      break;
    case 'FechaFinal':
      etapaIdentificacion = etapaRazon = etapaFechaInicio = etapaFechaFinal = true;
      break;
    case 'Confirmacion':
    case 'Completado':
      etapaIdentificacion = etapaRazon = etapaFechaInicio = etapaFechaFinal = etapaConfirmacion = true;
      break;
  }

  actualizarInfografia(etapaIA, estadoIA);
}


function enviarMensaje() {
  const chat = document.getElementById('chat');
  const texto = document.getElementById("messageInput").value.trim();
  document.getElementById("messageInput").value = "";

  if (!texto) return;

  const msg = document.createElement('div');
  msg.className = 'message sent';
  msg.textContent = texto;
  chat.appendChild(msg);

  const xhr = new XMLHttpRequest();
  xhr.open('POST', '../AI/ucneano.php', true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

  xhr.onload = function () {
    if (xhr.status === 200) {
      try {
        const response = JSON.parse(xhr.responseText);
        let personas = [];
        try {
          const posibleJSON = JSON.parse(response.mensaje);
          if (Array.isArray(posibleJSON)) {
            personas = posibleJSON.map(p => ({
              usuarioId: p.usuarioId,
              nombre: p.nombre,
              apellido: p.apellido,
              nombreRol: p.nombreRol,
              nombreDepartamento: p.nombreDepartamento
            }));
          }
        } catch (e) {}

        if (personas.length > 0) {
          const msgIA = document.createElement('div');
          msgIA.className = 'message received no-padding';
          chat.appendChild(msgIA);

          mostrarEncuestaPersonas(personas, msgIA);

        } else {
          const msgIA = document.createElement('div');
          msgIA.className = 'message received';
          msgIA.textContent = response.mensaje || xhr.responseText;
          chat.appendChild(msgIA);
        }

        if (response.etapa && response.estado) {
          actualizarEtapas(response.etapa, response.estado);
        }

      } catch (e) {
        const msgIA = document.createElement('div');
        msgIA.className = 'message received';
        msgIA.textContent = 'Error al procesar la respuesta de la IA';
        chat.appendChild(msgIA);
        console.error(e);
      }
    } else {
      const msgIA = document.createElement('div');
      msgIA.className = 'message received';
      msgIA.textContent = 'Error en la solicitud.';
      chat.appendChild(msgIA);
    }

    chat.scrollTop = chat.scrollHeight;
  };

  xhr.send('mensaje=' + encodeURIComponent(texto));
}


document.getElementById('messageInput').addEventListener('keydown', function(e){
  if(e.key === 'Enter'){
    const texto = this.value.trim();
    if(texto !== '') enviarMensaje();
    this.value = '';
  }
});

function actualizarInfografia(etapaIA, estadoIA) {
  const steps = document.querySelectorAll('.infographic .step');
  steps.forEach(step => {
    const stepNum = parseInt(step.getAttribute('data-step'));
    let claseEstado = 'pending';

    if(stepNum === 1 && etapaIdentificacion) claseEstado = (etapaIA == 'Identificacion' && estadoIA == 'curso') ? 'progress' : 'completed';
    if(stepNum === 2 && etapaRazon) claseEstado = (etapaIA == 'Razon' && estadoIA == 'curso') ? 'progress' : 'completed';
    if(stepNum === 3 && etapaFechaInicio) claseEstado = (etapaIA == 'FechaInicio' && estadoIA == 'curso') ? 'progress' : 'completed';
    if(stepNum === 4 && etapaFechaFinal) claseEstado = (etapaIA == 'FechaFinal' && estadoIA == 'curso') ? 'progress' : 'completed';
    if(stepNum === 5 && etapaConfirmacion) claseEstado = (etapaIA == 'Confirmacion' && estadoIA == 'curso') ? 'progress' : 'completed';

    step.querySelector('.step-status').className = 'step-status ' + claseEstado;
    step.querySelector('.step-status-text').textContent = (claseEstado === 'completed') ? 'Completado' : (claseEstado === 'progress' ? 'En curso' : 'Pendiente');
  });
}

document.querySelectorAll('.sidebar .reunion-card').forEach(card => {
  card.addEventListener('click', () => openReunionModal(card));
});


function openMenu() {
  closeReunionModal(); 
  const modal = document.getElementById('modalMenu');
  const modalReuniones = document.getElementById('modalReuniones');
  
  modalReuniones.innerHTML = '';
  const reuniones = document.querySelectorAll('.sidebar .reunion-card');
  reuniones.forEach(reunion => {
    const clone = reunion.cloneNode(true);
    clone.classList.remove('reunion-card');
    clone.classList.add('reunion');
    clone.addEventListener('click', () => openReunionModal(reunion));
    modalReuniones.appendChild(clone);
  });

  modal.classList.add('active');
}

function closeMenu() { document.getElementById('modalMenu').classList.remove('active'); }

function openReunionModal(reunionCard){
  closeMenu();
  const modal=document.getElementById('modalReunion');
  modal.classList.add('active');

  const iconImg = document.getElementById('reunionIcon');
  iconImg.src = reunionCard.querySelector('img').src;

  document.getElementById('reunionTitle').textContent = reunionCard.querySelector('h3').textContent;
  const smalls = reunionCard.querySelectorAll('small');
  document.getElementById('reunionDestinatario').textContent = smalls[0].textContent;
  document.getElementById('reunionInicio').textContent = smalls[1].textContent;
  document.getElementById('reunionFin').textContent = smalls[2].textContent;

  let estado = smalls[3].textContent.replace('Estado: ','');
  document.getElementById('reunionEstado').textContent = 'Estado: '+estado;

  const actions = document.getElementById('reunionActions');
  actions.innerHTML = '';

  const icon = reunionCard.querySelector('i');
 if(estado==='Pendiente'){
  iconImg.src = 'https://i.pravatar.cc/150?img=7'; 
  const aceptar = document.createElement('button');
  aceptar.innerHTML = '<i class="ri-checkbox-circle-line"></i> Aceptar';
  aceptar.style.background='var(--green)';
  aceptar.onclick = () => updateReunion(reunionCard,'Aceptada');

  const rechazar = document.createElement('button');
  rechazar.innerHTML = '<i class="ri-close-circle-line"></i> Rechazar';
  rechazar.style.background='var(--red)';
  rechazar.onclick = () => updateReunion(reunionCard,'Rechazada');

  actions.appendChild(aceptar);
  actions.appendChild(rechazar);
} 
else if(estado==='Aceptada'){
    actions.textContent='Esta reunión ya fue aceptada';
} 
else if(estado==='Rechazada'){
    actions.textContent='Esta reunión fue rechazada';
}
}


function closeReunionModal(){ document.getElementById('modalReunion').classList.remove('active'); }

function updateReunion(card,nuevoEstado){
  const smalls = card.querySelectorAll('small');
  smalls[3].textContent = 'Estado: '+nuevoEstado;

  const icon = card.querySelector('i');
  if(nuevoEstado==='Aceptada'){
    icon.className='ri-checkbox-circle-line';
    icon.style.color='var(--green)';
  } else if(nuevoEstado==='Rechazada'){
    icon.className='ri-close-circle-line';
    icon.style.color='var(--red)';
  }
  closeReunionModal();
}

if (performance.navigation.type === performance.navigation.TYPE_RELOAD) {
  fetch('../AI/ucneano.php?reset=1');
}


let encuestaSeleccionada = false; 

function mostrarEncuestaPersonas(personas, contenedor) {
  contenedor.classList.add('no-padding');

  const surveyTerminal = document.createElement('div');
  surveyTerminal.className = 'survey-terminal';
  
  const terminalHeader = document.createElement('div');
  terminalHeader.className = 'survey-terminal-header';
  const macButtons = document.createElement('div');
  macButtons.className = 'mac-buttons';
  ['red','yellow','green'].forEach(color=>{
    const btn = document.createElement('div');
    btn.className = `mac-btn ${color}`;
    macButtons.appendChild(btn);
  });
  terminalHeader.appendChild(macButtons);
  surveyTerminal.appendChild(terminalHeader);

  const terminalBody = document.createElement('div');
  terminalBody.className = 'survey-terminal-body';

  const title = document.createElement('h3');
  title.textContent = '¿A quién te refieres?';
  terminalBody.appendChild(title);

  personas.forEach(persona => {
    const option = document.createElement('div');
    option.className = 'person-option';

    const img = document.createElement('img');
    img.src = `https://i.pravatar.cc/150?img=${Math.floor(Math.random()*70)+1}`;
    img.alt = `${persona.nombre} ${persona.apellido}`;
    option.appendChild(img);

    const info = document.createElement('div');
    info.className = 'person-info';
    info.innerHTML = `<strong>${persona.nombre} ${persona.apellido}</strong>
                      <small>${persona.nombreRol}</small>
                      <small>${persona.nombreDepartamento}</small>`;
    option.appendChild(info);

    const radio = document.createElement('div');
    radio.className = 'person-radio';
    radio.onclick = () => seleccionarPersonaRadio(persona, radio, terminalBody);
    option.appendChild(radio);

    terminalBody.appendChild(option);
  });

  surveyTerminal.appendChild(terminalBody);
  contenedor.appendChild(surveyTerminal);
}

function seleccionarPersonaRadio(persona, radio, container) {
  if(encuestaSeleccionada) return; 
  encuestaSeleccionada = true; 

  const radios = container.querySelectorAll('.person-radio');
  radios.forEach(r => {
    if(r === radio){
      r.classList.add('selected');
      r.classList.remove('not-selected');
      r.classList.add('disabled');
    } else {
      r.classList.add('not-selected');
      r.classList.remove('selected');
      r.classList.add('disabled');
    }
  });

  const options = container.querySelectorAll('.person-option');
  options.forEach(opt => {
    opt.style.pointerEvents = 'none';
    opt.style.opacity = '0.9';
  });

  const chat = document.getElementById('chat');
  const msg = document.createElement('div');
  msg.className = 'message sent';
  msg.textContent = `Me gustaría agentar con ${persona.nombre} ${persona.apellido}`;
  chat.appendChild(msg);
  chat.scrollTop = chat.scrollHeight;


  const texto = "usuarioId: " + persona.usuarioId;
  console.log(texto)

  const xhr = new XMLHttpRequest();
  xhr.open('POST', '../AI/ucneano.php', true);
  xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

  xhr.onload = function () {
    if (xhr.status === 200) {
      try {
        const response = JSON.parse(xhr.responseText);

        const msgIA = document.createElement('div');
        msgIA.className = 'message received';
        msgIA.textContent = response.mensaje;
        chat.appendChild(msgIA);
        
        if (response.etapa && response.estado) {
          actualizarEtapas(response.etapa, response.estado);
        }

      } catch (e) {
        const msgIA = document.createElement('div');
        msgIA.className = 'message received';
        msgIA.textContent = 'Error al procesar la respuesta de la IA';
        chat.appendChild(msgIA);
        console.error(e);
      }
    } else {
      const msgIA = document.createElement('div');
      msgIA.className = 'message received';
      msgIA.textContent = 'Error en la solicitud.';
      chat.appendChild(msgIA);
    }

    chat.scrollTop = chat.scrollHeight;
  };

  xhr.send('mensaje=' + encodeURIComponent(texto));
}
