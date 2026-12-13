
document.addEventListener('DOMContentLoaded', () => {

    const formulario = document.querySelector('.formulario-premium');
    const mensajeEstado = document.getElementById('mensajeEstado');

    if (!formulario || !mensajeEstado) {
        return;
    }

    // Mostrar notificaciones dentro del formulario.
    function mostrarMensaje(mensaje, tipo) {

        mensajeEstado.textContent = mensaje;

        mensajeEstado.className = `alert alert-${tipo} mt-3`;
    }

    formulario.addEventListener('submit', async (evento) => {

        evento.preventDefault();

        const nombre = document.getElementById('nombre').value.trim();
        const correo = document.getElementById('correo').value.trim();
        const mensaje = document.getElementById('mensaje').value.trim();
        const sitioWeb = document.getElementById('sitioWeb').value.trim();

        // Detectar posibles envíos automatizados.
        if (sitioWeb !== '') {
            formulario.reset();
            return;
        }

        // Validar los campos obligatorios.
        if (!nombre || !correo || !mensaje) {

            mostrarMensaje(
                'Por favor, completa todos los campos.',
                'warning'
            );

            return;
        }

        const botonEnviar = formulario.querySelector(
            'button[type="submit"]'
        );

        botonEnviar.disabled = true;
        botonEnviar.textContent = 'Enviando...';

        // Ocultar notificaciones anteriores.
        mensajeEstado.className = 'alert d-none mt-3';

        try {

            const respuesta = await apiRequest('contacto', {
                metodo: 'POST',
                datos: {
                    nombre,
                    correo,
                    mensaje,
                    sitio_web: sitioWeb
                }
            });

            if (respuesta.estado) {

                mostrarMensaje(
                    respuesta.mensaje,
                    'success'
                );

                formulario.reset();

            } else {

                mostrarMensaje(
                    respuesta.mensaje || 'No fue posible enviar el mensaje.',
                    'danger'
                );
            }

        } catch (error) {

            console.error('Error al enviar el contacto:', error);

            mostrarMensaje(
                error.message ||
                'Ocurrió un error al enviar el mensaje. Inténtalo nuevamente.',
                'danger'
            );

        } finally {

            botonEnviar.disabled = false;
            botonEnviar.textContent = 'Enviar';

        }

    });

});
