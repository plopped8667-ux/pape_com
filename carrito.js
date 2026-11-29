document.addEventListener('DOMContentLoaded', function () {
    const entradasCantidad = document.querySelectorAll('.entrada-cantidad');
    const etiquetaTotal = document.getElementById('total-general');
    const etiquetaArticulos = document.getElementById('total-articulos');
    const formularioVaciar = document.getElementById('formulario-vaciar');

    function formatearMoneda(monto) {
        return '$' + monto.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + ' MXN';
    }

    function recalcularTotales() {
        let sumaTotal = 0;
        let sumaPiezas = 0;

        entradasCantidad.forEach(function (entrada) {
            const precio = parseFloat(entrada.dataset.precio) || 0;
            let cantidad = parseInt(entrada.value, 10);

            if (isNaN(cantidad) || cantidad < 1) {
                cantidad = 1;
            } else if (cantidad > 99) {
                cantidad = 99;
                entrada.value = 99;
            }

            const subtotal = precio * cantidad;
            const fila = entrada.closest('.fila-carrito');

            if (fila) {
                const celdaSubtotal = fila.querySelector('.subtotal-fila');
                if (celdaSubtotal) {
                    celdaSubtotal.textContent = formatearMoneda(subtotal);
                }
            }

            sumaTotal += subtotal;
            sumaPiezas += cantidad;
        });

        if (etiquetaTotal) {
            etiquetaTotal.textContent = formatearMoneda(sumaTotal);
        }
        if (etiquetaArticulos) {
            etiquetaArticulos.textContent = sumaPiezas;
        }
    }

    entradasCantidad.forEach(function (entrada) {
        entrada.addEventListener('input', recalcularTotales);
        entrada.addEventListener('change', recalcularTotales);
    });

    if (formularioVaciar) {
        formularioVaciar.addEventListener('submit', function (evento) {
            const confirmado = confirm('¿Seguro que deseas vaciar todo tu carrito?');
            if (!confirmado) {
                evento.preventDefault();
            }
        });
    }
});