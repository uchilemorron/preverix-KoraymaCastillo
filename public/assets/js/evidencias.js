const formularioEvidencia = document.querySelector('[data-formulario-evidencia]');
const fuenteEvidencia = formularioEvidencia.elements.fuente_id;
const vigenciaEvidencia = formularioEvidencia.elements.estado_vigencia;
const notaVigencia = document.getElementById('vigencia-nota');

function ajustarVigencia() {
    const sinFecha = fuenteEvidencia.selectedOptions[0]?.dataset.sinFecha === '1';
    if (sinFecha) {
        vigenciaEvidencia.value = 'pendiente';
    }
    for (const opcion of vigenciaEvidencia.options) {
        opcion.disabled = sinFecha && opcion.value !== 'pendiente';
    }
    notaVigencia.textContent = sinFecha
        ? 'La fuente seleccionada no tiene fecha del dato. La vigencia queda pendiente.'
        : 'Las fuentes sin fecha del dato se guardan con vigencia pendiente.';
}

fuenteEvidencia.addEventListener('change', ajustarVigencia);
ajustarVigencia();
