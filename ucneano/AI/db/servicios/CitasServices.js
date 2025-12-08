function updateCita(citaData) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', controllers.controllersCitas, true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        const data = `metodo=Update&` +
            `citaId=${encodeURIComponent(citaData.citaId)}&` +
            `fechaInicio=${encodeURIComponent(citaData.fechaInicio)}&` +
            `fechaFinal=${encodeURIComponent(citaData.fechaFinal)}&` +
            `razon=${encodeURIComponent(citaData.razon || '')}&` +
            `usuarioIdDestino=${encodeURIComponent(citaData.usuarioIdDestino)}&` +
            `usuarioIdOrigen=${encodeURIComponent(citaData.usuarioIdOrigen)}&` +
            `validacion=${encodeURIComponent(citaData.validacion || '')}`;

        xhr.onload = function() {
            if (xhr.status === 200) {
                resolve(JSON.parse(xhr.responseText));
            } else {
                getAllConfiguracion(config.configuracionId).then(result => {
                    notificacion("Advertencia", "Ups! no hemos podido actualizar estos datos.", result.locutora, "Advertencia");
                });
            }
        };
        
        xhr.onerror = function() {
            getAllConfiguracion(config.configuracionId).then(result => {
                notificacion("Error", "Ups! ha ocurrido un error con el servidor.", result.locutora, "Error");
            }); 
        };
        
        xhr.send(data);
    });
}

function getAllCitas() {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('GET', controllers.controllersCitas + '?metodo=getAll', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
        
        xhr.onload = function() {
            if (xhr.status === 200) {
                resolve(JSON.parse(xhr.responseText));
            } else {
                
            }
        };
        
        xhr.onerror = function() {
            getAllConfiguracion(config.configuracionId).then(result => {
                notificacion("Error", "Ups! ha ocurrido un error con el servidor.", result.locutora, "Error");
            }); 
        };
        
        xhr.send();
    });
}