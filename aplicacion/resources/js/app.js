import Carousel from 'bootstrap/js/dist/carousel';

// Carruseles de las tarjetas de habitaciones.

document.querySelectorAll('.galeria-habitacion').forEach((elemento) => {
    new Carousel(elemento, {
        interval: false,
        ride: false,
        touch: true,
    });
});

// Visor de fotografías ampliadas.

const visor = document.getElementById('visor-fotografias');

if (visor) {
    const carrusel = document.getElementById('carrusel-visor');
    const contenedor = document.getElementById('imagenes-visor');
    const titulo = document.getElementById('titulo-visor');
    const contador = document.getElementById('contador-fotografias');

    const cerrar = document.getElementById('cerrar-visor');
    const anterior = document.getElementById('foto-anterior');
    const siguiente = document.getElementById('foto-siguiente');

    const movimientoReducido = window.matchMedia(
        '(prefers-reduced-motion: reduce)'
    );

    let totalFotografias = 0;
    let cerrando = false;

    const carruselVisor = new Carousel(carrusel, {
        interval: false,
        ride: false,
        touch: true,
        keyboard: false,
        wrap: true,
    });

    // Actualizar el contador de fotografías.

    function actualizarContador(posicion) {
        contador.textContent =
            `${posicion + 1} de ${totalFotografias}`;
    }

    // Preparar las fotografías de la habitación seleccionada.

    function abrirVisor(boton) {
        const galeria = boton.closest('.galeria-habitacion');

        const fotografias = Array.from(
            galeria.querySelectorAll('.foto-habitacion')
        );

        const posicionInicial = fotografias.indexOf(
            boton.querySelector('img')
        );

        totalFotografias = fotografias.length;

        contenedor.replaceChildren();

        fotografias.forEach((fotografia, indice) => {
            const elemento = document.createElement('div');

            elemento.classList.add('carousel-item');

            if (indice === posicionInicial) {
                elemento.classList.add('active');
            }

            const imagen = document.createElement('img');

            imagen.src = fotografia.src;
            imagen.alt = fotografia.alt;
            imagen.className = 'foto-ampliada';
            imagen.draggable = false;

            elemento.appendChild(imagen);
            contenedor.appendChild(elemento);
        });

        titulo.textContent = `Habitación ${boton.dataset.habitacion}`;

        anterior.hidden = totalFotografias < 2;
        siguiente.hidden = totalFotografias < 2;

        actualizarContador(posicionInicial);

        visor.showModal();
    }

    // Cierre animado del visor.

    async function cerrarVisor() {
        if (cerrando || !visor.open) {
            return;
        }

        cerrando = true;

        if (!movimientoReducido.matches) {
            const animacion = visor.animate(
                [
                    {
                        opacity: 1,
                        transform: 'scale(1)',
                    },
                    {
                        opacity: 0,
                        transform: 'scale(0.90)',
                    },
                ],
                {
                    duration: 250,
                    easing: 'ease-in',
                    fill: 'forwards',
                }
            );

            try {
                await animacion.finished;
            } catch {
                // La animación puede interrumpirse.
            }

            visor.close();
            animacion.cancel();
        } else {
            visor.close();
        }

        cerrando = false;
    }

    // Apertura desde las tarjetas.

    document.querySelectorAll('.btn-ampliar-foto').forEach((boton) => {
        boton.addEventListener('click', () => {
            abrirVisor(boton);
        });
    });

    // Controles del carrusel ampliado.

    anterior.addEventListener('click', () => {
        carruselVisor.prev();
    });

    siguiente.addEventListener('click', () => {
        carruselVisor.next();
    });

    carrusel.addEventListener('slid.bs.carousel', (evento) => {
        actualizarContador(evento.to);
    });

    // Navegación mediante teclado.

    visor.addEventListener('keydown', (evento) => {
        if (totalFotografias < 2 || cerrando) {
            return;
        }

        if (evento.key === 'ArrowLeft') {
            evento.preventDefault();
            carruselVisor.prev();
        }

        if (evento.key === 'ArrowRight') {
            evento.preventDefault();
            carruselVisor.next();
        }
    });

    // Cierre mediante el botón.

    cerrar.addEventListener('click', cerrarVisor);

    // Cierre mediante la tecla Escape.

    visor.addEventListener('cancel', (evento) => {
        evento.preventDefault();
        cerrarVisor();
    });

    // Cierre al pulsar fuera del visor.

    visor.addEventListener('click', (evento) => {
        if (evento.target !== visor) {
            return;
        }

        const limites = visor.getBoundingClientRect();

        if (
            evento.clientX < limites.left ||
            evento.clientX > limites.right ||
            evento.clientY < limites.top ||
            evento.clientY > limites.bottom
        ) {
            cerrarVisor();
        }
    });
}