/* -------------------------------- TIENDA ----------------------------------------*/
/// LOADER
window.addEventListener('load', function() {
    const loader = document.getElementById('app-loader');
        if (loader) {
            loader.classList.add('opacity-0', 'pointer-events-none');
                setTimeout(() => {
                loader.remove(); // Elimina el elemento del DOM tras el desvanecimiento
            }, 500);
        }
});

/// MODAL CONFIRAMCION
 function openLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.remove('hidden');
    }
}
/// Cierra el modal de confirmación
function closeLogoutModal() {
    const modal = document.getElementById('logoutModal');
    if (modal) {
        modal.classList.add('hidden');
    }
}


        let exchangeRate = 775.34;
        let cart = [];
        let favorites = [1, 3];
        let activeSlide = 0;
        let slideTimer = null;


        document.addEventListener('DOMContentLoaded', () => {
            startHeroCarousel();
        });

      

        // 4-Second Auto Banner Slider Carousel Logic
        function startHeroCarousel() {
            if (slideTimer) clearInterval(slideTimer);
            slideTimer = setInterval(() => {
                nextSlide();
            }, 4000);
        }

        function goToSlide(index) {
            const slides = document.querySelectorAll('.carousel-slide');
            const dots = document.querySelectorAll('#carouselIndicators button');

            slides.forEach((slide, idx) => {
                if (idx === index) {
                    slide.classList.remove('opacity-0', 'pointer-events-none');
                    slide.classList.add('opacity-100');
                } else {
                    slide.classList.remove('opacity-100');
                    slide.classList.add('opacity-0', 'pointer-events-none');
                }
            });

            dots.forEach((dot, idx) => {
                if (idx === index) {
                    dot.classList.remove('bg-white/40');
                    dot.classList.add('bg-white', 'w-6');
                } else {
                    dot.classList.remove('bg-white', 'w-6');
                    dot.classList.add('bg-white/40', 'w-3');
                }
            });

            activeSlide = index;
        }

        function nextSlide() {
            let next = (activeSlide + 1) % 4;
            goToSlide(next);
        }

        function prevSlide() {
            let prev = (activeSlide - 1 + 4) % 4;
            goToSlide(prev);
        }

        // Navigation Tabs Handling
        function switchTab(tabName) {
            const tabs = ['inicio', 'productos', 'favoritos', 'pedidos', 'datos', 'ubicacion', 'contacto'];
            tabs.forEach(t => {
                const el = document.getElementById(`view-${t}`);
                if (el) el.classList.add('hidden');

                const deskNav = document.getElementById(`desk-nav-${t}`);
                if (deskNav) deskNav.classList.remove('active', 'text-accent-fuchsia');

                const botNav = document.getElementById(`bot-nav-${t}`);
                if (botNav) botNav.classList.remove('text-accent-fuchsia');
            });

            const activeEl = document.getElementById(`view-${tabName}`);
            if (activeEl) activeEl.classList.remove('hidden');

            const activeDeskNav = document.getElementById(`desk-nav-${tabName}`);
            if (activeDeskNav) activeDeskNav.classList.add('active', 'text-accent-fuchsia');

            const activeBotNav = document.getElementById(`bot-nav-${tabName}`);
            if (activeBotNav) activeBotNav.classList.add('text-accent-fuchsia');

            window.scrollTo({ top: 0, behavior: 'smooth' });

            if (tabName === 'favoritos') renderFavorites();
        }

        function switchTabMobile(tabName) {
            toggleMobileDrawer(false);
            switchTab(tabName);
        }

        function toggleMobileDrawer(open) {
            const drawer = document.getElementById('mobileDrawer');
            const panel = document.getElementById('mobileDrawerPanel');
            if (open) {
                drawer.classList.remove('pointer-events-none', 'opacity-0');
                drawer.classList.add('opacity-100');
                panel.classList.remove('-translate-x-full');
            } else {
                panel.classList.add('-translate-x-full');
                drawer.classList.remove('opacity-100');
                drawer.classList.add('opacity-0', 'pointer-events-none');
            }
        }

        function syncMobileSearch() {
            const q = document.getElementById('searchInputMobile').value;
            document.getElementById('searchInput').value = q;
            filterProducts();
        }

        function toggleCartDrawer(open) {
            const drawer = document.getElementById('cartDrawer');
            const panel = document.getElementById('cartDrawerPanel');
            if (open) {
                drawer.classList.remove('pointer-events-none', 'opacity-0');
                drawer.classList.add('opacity-100');
                panel.classList.remove('translate-x-full');
            } else {
                panel.classList.add('translate-x-full');
                drawer.classList.remove('opacity-100');
                drawer.classList.add('opacity-0', 'pointer-events-none');
            }
        }

$(document).ready(function () {
    $(document).on("click", ".btn-login", function (e) {
        e.preventDefault();
        Swal.fire({
            title: '¡Inicia sesión!',
            text: 'Debes iniciar sesión para realizar esta acción.',
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#3c8b21', 
            cancelButtonColor: '#6b7280',  
            confirmButtonText: '<i class="fa-solid fa-right-to-bracket mr-1"></i> Iniciar sesión',
            cancelButtonText: 'Cancelar',
            customClass: {
                popup: 'rounded-2xl',       
                confirmButton: 'rounded-xl text-sm font-semibold px-4 py-4',
                cancelButton: 'rounded-xl text-sm font-semibold px-4 py-4'
            }
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'Pagina=login'; 
            }
        });
    });
    
    const $btnVolverArriba = $("#btnVolverArriba");
    const $chatbot = $(".bot-widget-container");

    // Mostrar u ocultar el botón según la posición del scroll
    $(window).scroll(function () {
        if ($(this).scrollTop() > 300) {
            $btnVolverArriba.removeClass("hidden").fadeIn(200);
            // Añade la clase cuando el botón se muestra
            $chatbot.addClass("con-btn-arriba");
        } else {
            $btnVolverArriba.fadeOut(500, function() {
                $(this).addClass("hidden");
                // Remueve la clase cuando el botón se oculta
                $chatbot.removeClass("con-btn-arriba");
            });
        }
    });

    // Evento click para subir suavemente al inicio
    $btnVolverArriba.on("click", function (e) {
        e.preventDefault();
        $("html, body").animate({ scrollTop: 0 }, 500); 
    });



});
/* -------------------------------- FIN TIENDA ----------------------------------------*/


window.onload = function() {
    if (window.location.search.includes("busqueda=")) {
        window.history.replaceState({}, document.title, "index.php?pagina=catalogo_producto");
    }
};

document.addEventListener("DOMContentLoaded", () => {
    const checkboxes = document.querySelectorAll('.filtro-checkbox');
    const productos = document.querySelectorAll('.product-item[data-categoria]');

    checkboxes.forEach(cb => {
        cb.addEventListener('change', (e) => {
            const val = e.target.value;
            const isChecked = e.target.checked;

            // Sincronizar el checkbox equivalente 
            checkboxes.forEach(otherCb => {
                if (otherCb.value === val) {
                    otherCb.checked = isChecked;
                    actualizarEstiloLabel(otherCb);
                }
            });

            // categorías activas
            const categoriasSeleccionadas = Array.from(checkboxes)
                .filter(c => c.checked)
                .map(c => c.value);

            // Filtrar los elementos dentro de la rejilla
            productos.forEach(prod => {
                // Si el mismo producto tiene la clase 
                const target = prod.classList.contains('product-item') ? prod : prod.closest('.product-item');
                const categoria = prod.getAttribute('data-categoria');

                if (categoriasSeleccionadas.length === 0 || categoriasSeleccionadas.includes(categoria)) {
                    target.style.display = ''; 
                } else {
                    target.style.display = 'none'; 
                }
            });
        });
    });

    // Función auxiliar para manejar clases
    function actualizarEstiloLabel(checkbox) {
        const label = checkbox.closest('label');
        if (!label) return;

        if (checkbox.checked) {
            label.classList.add('bg-pink-100', 'border-accent-fuchsia', 'text-accent-fuchsia');
            label.classList.remove('bg-pink-50/30');
        } else {
            label.classList.remove('bg-pink-100', 'border-accent-fuchsia', 'text-accent-fuchsia');
            label.classList.add('bg-pink-50/30');
        }
    }
});

let modalImagenes = [];
let modalIndexActual = 0;

function openModal(element) {
    const e = window.event;
    if (e && e.target instanceof Element) {
        if (e.target.closest('.btn-favorito') || e.target.closest('a[href*="pagina=login"]') || e.target.closest('.btn-login')) {
            return; 
        }
    }

    const id = element.dataset.id;
    const nombre = element.dataset.nombre;
    const precio = element.dataset.precio;
    const marca = element.dataset.marca || 'LoveMakeup';
    const descripcion = element.dataset.descripcion || 'Sin descripción disponible.';
    const cantidadMayor = element.dataset.cantidadMayor || '0';
    const precioMayor = element.dataset.precioMayor || '0.00';
    const stockDisponible = element.dataset.stockDisponible || '0';
    
    try {
        modalImagenes = JSON.parse(element.dataset.imagenes || '[]');
    } catch (e) {
        modalImagenes = [];
    }

    modalIndexActual = 0;

    // Insertar datos en el modal
    document.getElementById('modal-title').textContent = nombre;
    document.getElementById('modal-precio').textContent = "$" + parseFloat(precio).toFixed(2);
    document.getElementById('modal-marca').textContent = marca;
    document.getElementById('modal-descripcion').textContent = descripcion;
    document.getElementById('modal-cantidad-mayor').textContent = cantidadMayor;
    document.getElementById('modal-precio-mayor').textContent = "$" + parseFloat(precioMayor).toFixed(2);
    document.getElementById('modal-stock-disponible').textContent = stockDisponible;

    const marcaBadge = document.getElementById('modal-marca-badge');
    if (marcaBadge) marcaBadge.textContent = marca;

    // Galería
    const sliderInner = document.getElementById('modal-slider-inner');
    const mainImg = document.getElementById('modal-main-image');
    const btnPrev = document.getElementById('modal-prev-btn');
    const btnNext = document.getElementById('modal-next-btn');

    sliderInner.innerHTML = '';
    const placeholder = 'https://placehold.co/800x800/fdf2f8/d81b60?text=LoveMakeup';

    if (modalImagenes.length > 0) {
        if (mainImg) mainImg.src = modalImagenes[0].url_imagen || placeholder;

        modalImagenes.forEach((img, index) => {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `w-14 h-14 rounded-xl border-2 ${index === 0 ? 'border-accent-fuchsia' : 'border-pink-100'} overflow-hidden p-1 bg-pink-50 flex-shrink-0 transition-all modal-thumb-btn`;
            
            const image = document.createElement('img');
            image.src = img.url_imagen;
            image.className = 'w-full h-full object-contain pointer-events-none';
            image.onerror = function() { this.src = placeholder; };

            btn.appendChild(image);
            btn.onclick = function() { seleccionarImagenModal(index); };
            sliderInner.appendChild(btn);
        });

        // Mostrar flechas
        if (modalImagenes.length > 1) {
            if (btnPrev) btnPrev.classList.remove('hidden');
            if (btnNext) btnNext.classList.remove('hidden');
        } else {
            if (btnPrev) btnPrev.classList.add('hidden');
            if (btnNext) btnNext.classList.add('hidden');
        }
    } else {
        if (mainImg) mainImg.src = placeholder;
        if (btnPrev) btnPrev.classList.add('hidden');
        if (btnNext) btnNext.classList.add('hidden');
    }

    // Datos del formulario
    document.getElementById('form-id').value = id;
    document.getElementById('form-nombre').value = nombre;
    document.getElementById('form-precio-detal').value = precio;
    document.getElementById('form-precio-mayor').value = precioMayor;
    document.getElementById('form-cantidad-mayor').value = cantidadMayor;
    document.getElementById('form-imagen').value = modalImagenes.length ? modalImagenes[0].url_imagen : '';
    document.getElementById('form-stock-disponible').value = stockDisponible;

    // MOSTRAR  MODAL
    const modal = document.getElementById('productDetailModal');
    const content = document.getElementById('productModalContent');
    
    if (modal && content) {
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            content.classList.remove('opacity-0', 'scale-95');
            content.classList.add('opacity-100', 'scale-100');
        }, 10);
    }
}

// Función para cerrar el modal
function closeProductModal() {
    const modal = document.getElementById('productDetailModal');
    const content = document.getElementById('productModalContent');

    if (modal && content) {
        modal.classList.add('opacity-0');
        content.classList.remove('opacity-100', 'scale-100');
        content.classList.add('opacity-0', 'scale-95');

        setTimeout(() => {
            modal.classList.add('hidden');
        }, 300); 
    }
}

// Cierre al pulsar fuera del modal
function cierremodalfuera(e) {
    if (e.target.id === 'productDetailModal') {
        closeProductModal();
    }
}

function cambiarImagenModal(direccion) {
    if (modalImagenes.length <= 1) return;
    modalIndexActual += direccion;

    if (modalIndexActual < 0) {
        modalIndexActual = modalImagenes.length - 1;
    } else if (modalIndexActual >= modalImagenes.length) {
        modalIndexActual = 0;
    }

    seleccionarImagenModal(modalIndexActual);
}


function seleccionarImagenModal(index) {
    modalIndexActual = index;
    const mainImg = document.getElementById('modal-main-image');
    const placeholder = 'https://placehold.co/800x800/fdf2f8/d81b60?text=LoveMakeup';

    if (mainImg && modalImagenes[index]) {
        mainImg.src = modalImagenes[index].url_imagen || placeholder;
    }

    const thumbs = document.querySelectorAll('.modal-thumb-btn');
    thumbs.forEach((b, idx) => {
        if (idx === index) {
            b.classList.remove('border-pink-100');
            b.classList.add('border-accent-fuchsia');
        } else {
            b.classList.remove('border-accent-fuchsia');
            b.classList.add('border-pink-100');
        }
    });
}

/* Cierra el modal de detalle */
function closeProductModal() {
    const modal = document.getElementById('productDetailModal');
    if (modal) modal.classList.add('hidden');
}

/**
 * Maneja el envío del formulario del modal
 */
function handleModalSubmit(event) {
    event.preventDefault();
    openAddQuantityModal(document.getElementById('form-carrito'));
    closeProductModal();
}


function muestraMensaje(icono, tiempo, titulo, mensaje) {
    Swal.fire({
        icon: icono,
        timer: tiempo,
        title: titulo,
        html: mensaje,
        showConfirmButton: false,
    });
  }

let formularioCantidadPendiente = null;
let cantidadMaximaDisponible = 0;

function openAddQuantityModal(formulario) {
    if (!formulario) return;

    const datosProducto = new FormData(formulario);
    const idProducto = String(datosProducto.get('id') || '');
    const stockDisponible = Number.parseInt(datosProducto.get('stockDisponible'), 10);
    const cantidadEnCarrito = Array.from(document.querySelectorAll('.carrito-dropdown [data-id]'))
        .find(item => item.getAttribute('data-id') === idProducto)
        ?.querySelector('.cantidad-texto')?.textContent.match(/^(\d+)/);
    const cantidadActual = cantidadEnCarrito ? Number.parseInt(cantidadEnCarrito[1], 10) : 0;

    if (!Number.isFinite(stockDisponible) || stockDisponible <= cantidadActual) {
        muestraMensaje('error', 1800, 'Sin stock disponible', 'No hay más unidades disponibles para este producto.');
        return;
    }

    formularioCantidadPendiente = formulario;
    cantidadMaximaDisponible = stockDisponible - cantidadActual;
    const nombreProducto = datosProducto.get('nombre') || '';
    const imagenProducto = document.getElementById('addQuantityProductImage');
    const urlImagen = datosProducto.get('imagen');

    document.getElementById('addQuantityProductName').textContent = nombreProducto;
    document.getElementById('cantidadSeleccionadaCarrito').textContent = '1';
    document.getElementById('addQuantityError').classList.add('hidden');
    imagenProducto.alt = nombreProducto;
    imagenProducto.onerror = () => imagenProducto.classList.add('hidden');
    if (urlImagen) {
        imagenProducto.src = urlImagen;
        imagenProducto.classList.remove('hidden');
    } else {
        imagenProducto.removeAttribute('src');
        imagenProducto.classList.add('hidden');
    }

    const modal = document.getElementById('addQuantityModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeAddQuantityModal() {
    const modal = document.getElementById('addQuantityModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    formularioCantidadPendiente = null;
}

function showAddQuantityError(message) {
    const error = document.getElementById('addQuantityError');
    error.textContent = message;
    error.classList.remove('hidden');
}

function updateCartDrawer(producto, total) {
    const lista = document.querySelector('.carrito-dropdown');
    if (!lista) return;

    const id = String(producto.id);
    let fila = Array.from(lista.children).find(item => item.getAttribute('data-id') === id);

    if (!fila) {
        Array.from(lista.children)
            .filter(item => !item.hasAttribute('data-id'))
            .forEach(item => item.remove());

        fila = document.createElement('div');
        fila.className = 'flex items-center justify-between p-3 bg-gray-50 rounded-xl border border-gray-100';
        fila.setAttribute('data-id', id);

        const info = document.createElement('div');
        info.className = 'pr-2';
        const nombre = document.createElement('h6');
        nombre.className = 'text-sm font-semibold text-gray-800 leading-snug';
        const cantidadTexto = document.createElement('span');
        cantidadTexto.className = 'text-xs text-gray-500 cantidad-texto';
        info.append(nombre, cantidadTexto);

        const acciones = document.createElement('div');
        acciones.className = 'text-end flex flex-col items-end gap-1';
        const subtotalTexto = document.createElement('span');
        subtotalTexto.className = 'text-sm font-bold text-gray-900 subtotal-texto';
        const eliminar = document.createElement('button');
        eliminar.className = 'btn-eliminar text-xs text-red-500 hover:text-red-700 hover:bg-red-50 p-1 rounded-md transition-colors';
        eliminar.setAttribute('data-id', id);
        eliminar.setAttribute('title', 'Eliminar producto');
        eliminar.innerHTML = '<i class="fa-solid fa-trash-can"></i> Quitar';
        acciones.append(subtotalTexto, eliminar);
        fila.append(info, acciones);
        lista.appendChild(fila);
        nombre.textContent = producto.nombre;
    }

    fila.querySelector('.cantidad-texto').textContent = `${producto.cantidad} x $${producto.precio_unitario}`;
    fila.querySelector('.subtotal-texto').textContent = `$${producto.subtotal}`;

    actualizarContadorGlobal();

    const subtotalGeneral = document.getElementById('cartSubtotalUSD');
    if (subtotalGeneral) subtotalGeneral.textContent = `$${Number(total).toFixed(2)}`;

    const verCarrito = document.getElementById('carritover');
    if (verCarrito) verCarrito.classList.remove('opacity-50', 'pointer-events-none');
}

function agregarCantidadAlCarrito() {
    if (!formularioCantidadPendiente) return;

    const boton = document.getElementById('confirmarCantidadCarrito');
    const cantidad = Number.parseInt(document.getElementById('cantidadSeleccionadaCarrito').textContent, 10);
    const datos = new FormData(formularioCantidadPendiente);
    datos.set('cantidad', String(cantidad));
    boton.disabled = true;

    fetch('controlador/carrito.php', { method: 'POST', body: datos })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                showAddQuantityError(data.mensaje || 'No se pudo agregar el producto.');
                return;
            }

            updateCartDrawer(data.producto, data.total_general);
            closeAddQuantityModal();
            muestraMensaje('success', 1200, '¡Agregado!', 'El producto se agregó al carrito.');
        })
        .catch(error => {
            console.error('Error al agregar el producto al carrito:', error);
            showAddQuantityError('No se pudo completar la solicitud. Inténtalo de nuevo.');
        })
        .finally(() => {
            boton.disabled = false;
        });
}

document.addEventListener('click', event => {
    const botonAgregar = event.target.closest('.btn-agregar-carrito-exterior, #btn-agregar-carrito');
    if (botonAgregar) {
        event.preventDefault();
        event.stopImmediatePropagation();
        openAddQuantityModal(botonAgregar.closest('form'));
        return;
    }

    if (event.target.closest('.btn-cerrar-cantidad') || event.target.id === 'addQuantityModal') {
        closeAddQuantityModal();
        return;
    }

    if (event.target.closest('#restarCantidadCarrito')) {
        const cantidad = document.getElementById('cantidadSeleccionadaCarrito');
        cantidad.textContent = String(Math.max(1, Number.parseInt(cantidad.textContent, 10) - 1));
        return;
    }

    if (event.target.closest('#sumarCantidadCarrito')) {
        const cantidad = document.getElementById('cantidadSeleccionadaCarrito');
        const siguiente = Number.parseInt(cantidad.textContent, 10) + 1;
        if (siguiente <= cantidadMaximaDisponible) cantidad.textContent = String(siguiente);
        return;
    }

    if (event.target.closest('#confirmarCantidadCarrito')) {
        agregarCantidadAlCarrito();
    }
}, true);

document.addEventListener('submit', event => {
    if (event.target.matches('#form-carrito, .form-carrito-exterior')) {
        event.preventDefault();
        event.stopImmediatePropagation();
        openAddQuantityModal(event.target);
    }
}, true);

document.addEventListener('keydown', event => {
    if (event.key === 'Escape') closeAddQuantityModal();
});

document.addEventListener("DOMContentLoaded", () => {
    const formCarrito = document.getElementById("form-carrito");
    const btnAgregarCarrito = document.getElementById("btn-agregar-carrito");

    if (btnAgregarCarrito && formCarrito) {
        btnAgregarCarrito.addEventListener("click", (e) => {
            e.preventDefault();

            const formData = new FormData(formCarrito);

            const stockDisponible = parseInt(formData.get("stockDisponible"));
            const idProducto = formData.get("id");
            console.log(stockDisponible)
            console.log(idProducto)

            const itemExistente = document.querySelector(`li[data-id="${idProducto}"]`);
            let cantidadActual = 0;
            if (itemExistente) {
             const textoCantidad = itemExistente.querySelector('.cantidad-texto')?.textContent;
             const match = textoCantidad.match(/^(\d+)/);
              if (match) {
               cantidadActual = parseInt(match[1]);
             }
            }

      if(stockDisponible === 0){
            muestraMensaje('error', 1000, 'Sin stock', 'Este producto no está disponible actualmente.');
        return;
            }
      if (cantidadActual >= stockDisponible) {
             muestraMensaje('error', 1000, 'Stock limitado', 'Ya has agregado el máximo permitido.');
                  return;
      } 

      

            fetch("controlador/carrito.php", {
                method: "POST",
                body: formData,
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    muestraMensaje('success', 1000, '¡Agregado!', 'El producto se agregó al carrito.');
                    const ulCarrito = document.querySelector('.carrito-dropdown');
                    if (!ulCarrito) {
                        console.error("No se encontró el <ul> del carrito en el HTML.");
                        return;
                    }
                      

                    const liVacio = ulCarrito.querySelector('li.text-center');
                    if (liVacio) {
                        liVacio.remove();
                    }

                    const id = data.producto.id;
                    let itemExistente = ulCarrito.querySelector(`li[data-id="${id}"]`);

                    if (!itemExistente) {
                       
                        const item = document.createElement('li');
                        item.className = 'list-group-item d-flex justify-content-between lh-sm';
                        item.setAttribute('data-id', id);

                        item.innerHTML = `
                            <div>
                                <h6 class="fs-5 fw-normal my-0">${data.producto.nombre}</h6>
                                <small class="text-muted cantidad-texto">${data.producto.cantidad} x $${data.producto.precio_unitario}</small>
                            </div>
                            <div class="text-end">
                                <span class="text-body-secondary subtotal-texto">$${data.producto.subtotal}</span><br>
                                <button class="btn-eliminar btn btn-sm btn-outline-danger mt-1" data-id="${id}">
                                    <i class="fa-solid fa-x"></i>
                                </button>
                            </div>
                        `;

                        ulCarrito.insertBefore(item, ulCarrito.lastElementChild); 

                      
                        item.querySelector('.btn-eliminar').addEventListener('click', function (e) {
                            e.preventDefault();
                            eliminarProducto(id);
                        });

                        muestraMensaje('success',1000,'¡Agregado!', 'El producto se agregó al carrito.');

                        setTimeout(() => location.reload(), 500);
                    } else {
                      
                        itemExistente.querySelector('small.cantidad-texto').textContent = `${data.producto.cantidad} x $${data.producto.precio_unitario}`;
                        itemExistente.querySelector('span.subtotal-texto').textContent = `$${data.producto.subtotal}`;
                    }

                    // Actualizar contador
                    const contador = document.querySelector('.contador');
                    if (contador) {
                       
                        if (!itemExistente) {
                            contador.textContent = parseInt(contador.textContent) + 1;
                        }
                    }

                    const totalGeneral = document.getElementById('total-general');
                    if (totalGeneral) {
                        totalGeneral.textContent = data.total_general; 
                    }
                } else {
                    alert("Error: " + data.mensaje);
                }
            })
            .catch(error => console.error("Error al procesar la solicitud:", error));
        });
    }
});


document.querySelectorAll(".btn-agregar-carrito-exterior").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      const formCarrito = btn.closest(".form-carrito-exterior"); // form asociado a ese botón
      manejarCarrito(formCarrito);
    });
  });

  // 🔹 Función común para procesar el carrito
  function manejarCarrito(formCarrito) {
    const formData = new FormData(formCarrito);

    const stockDisponible = parseInt(formData.get("stockDisponible"));
    const idProducto = formData.get("id");
    console.log("Stock:", stockDisponible);
    console.log("Producto:", idProducto);

    // Verificar si ya existe en carrito
    const itemExistente = document.querySelector(`li[data-id="${idProducto}"]`);
    let cantidadActual = 0;
    if (itemExistente) {
      const textoCantidad = itemExistente.querySelector(".cantidad-texto")?.textContent;
      const match = textoCantidad.match(/^(\d+)/);
      if (match) {
        cantidadActual = parseInt(match[1]);
      }
    }

    if (stockDisponible === 0) {
      muestraMensaje("error", 1000, "Sin stock", "Este producto no está disponible actualmente.");
      return;
    }
    if (cantidadActual >= stockDisponible) {
      muestraMensaje("error", 1000, "Stock limitado", "Ya has agregado el máximo permitido.");
      return;
    }

    // Fetch al backend
    fetch("controlador/carrito.php", {
      method: "POST",
      body: formData,
    })
      .then((response) => response.json())
      .then((data) => {
        if (data.success) {
          muestraMensaje("success", 1000, "¡Agregado!", "El producto se agregó al carrito.");
          const ulCarrito = document.querySelector(".carrito-dropdown");
          if (!ulCarrito) {
            console.error("No se encontró el <ul> del carrito en el HTML.");
            return;
          }

          const liVacio = ulCarrito.querySelector("li.text-center");
          if (liVacio) {
            liVacio.remove();
          }

          const id = data.producto.id;
          let itemExistente = ulCarrito.querySelector(`li[data-id="${id}"]`);

          if (!itemExistente) {
            const item = document.createElement("li");
            item.className = "list-group-item d-flex justify-content-between lh-sm";
            item.setAttribute("data-id", id);

            item.innerHTML = `
              <div>
                <h6 class="fs-5 fw-normal my-0">${data.producto.nombre}</h6>
                <small class="text-muted cantidad-texto">${data.producto.cantidad} x $${data.producto.precio_unitario}</small>
              </div>
              <div class="text-end">
                <span class="text-body-secondary subtotal-texto">$${data.producto.subtotal}</span><br>
                <button class="btn-eliminar btn btn-sm btn-outline-danger mt-1" data-id="${id}">
                  <i class="fa-solid fa-x"></i>
                </button>
              </div>
            `;

            ulCarrito.insertBefore(item, ulCarrito.lastElementChild);

            item.querySelector(".btn-eliminar").addEventListener("click", function (e) {
              e.preventDefault();
              eliminarProducto(id);
            });

            muestraMensaje("success", 1000, "¡Agregado!", "El producto se agregó al carrito.");
            setTimeout(() => location.reload(), 500);
          } else {
            itemExistente.querySelector("small.cantidad-texto").textContent = `${data.producto.cantidad} x $${data.producto.precio_unitario}`;
            itemExistente.querySelector("span.subtotal-texto").textContent = `$${data.producto.subtotal}`;
          }

          // Actualizar contador
          const contador = document.querySelector(".contador");
          if (contador && !itemExistente) {
            contador.textContent = parseInt(contador.textContent) + 1;
          }

          const totalGeneral = document.getElementById("total-general");
          if (totalGeneral) {
            totalGeneral.textContent = data.total_general;
          }
        } else {
          alert("Error: " + data.mensaje);
        }
      })
      .catch((error) => console.error("Error al procesar la solicitud:", error));
  }



document.addEventListener("DOMContentLoaded", () => {
    const btnCart = document.querySelectorAll("button[href='?pagina=login']");

    btnCart.forEach((btnCart) =>{
        btnCart.addEventListener("click", (event) => {
            event.preventDefault();
            
            Swal.fire({
                title: "Registro requerido",
                text: "Necesitas registrarte para realizar esta accion. ¿Deseas continuar?",
                icon: "warning",
                showCancelButton: true,
                confirmButtonText: "Sí, continuar",
                cancelButtonText: "Cancelar"
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = "?pagina=login"; 
                }
            }); 
        });
    }
)});

$('#btnAyuda').on("click", function () {
    const currentURL = window.location.href;
    const driver = window.driver.js.driver;

    let steps = [
        { element: '#search-form', popover: { title: 'Buscador', description: 'Aquí puedes buscar cualquier producto de nuestro catálogo', side: "left" }},
        { element: '.help-carrito', popover: { title: 'Carrito de compras', description: 'Haz clic aquí para ver los productos que has agregado al carrito.', side: "left", align: 'start' }},
        { element: '.help-login', popover: { title: 'Cerrar sesión', description: 'Este botón te permite cerrar sesión en tu cuenta.', side: "left", align: 'start' }},
        { element: '.heplp-productotop', popover: { title:'Productos más vendidos', description: 'Un listado de nuestros 10 productos más vendidos.', side: "top", align: 'start' }},
        { element: '.product-item', popover: { title: 'Productos', description: 'Estas son las cartas de nuestros productos. Puedes dar clic en la imagen para ver más detalles del producto.', side: "left", align: 'start' }},
        { element: '.categorias', popover: { title: 'Filtrado por categoría', description: 'Aquí podrás seleccionar las categorías y te saldrán los productos asociados', side: "left", align: 'start' }},
        { popover: { title: 'Eso es todo', description: 'Este es el fin de la guía, espero que hayas entendido' }}
    ];

    // Si la URL contiene "catalogo_producto", modificar ciertos pasos
    if (currentURL.includes("catalogo_producto")) {
        steps = steps.map(step => {
            if (step.element === '.section-title') {
                step.popover.title = 'Lista de productos';
                step.popover.description = 'Nuestra selección completa de productos';
            }
            return step;
        });
        steps = steps.map(step => {
            if (step.element === '#Botonlado') {
                step.popover.title = 'Ir hacia el carrito';
                step.popover.description = 'Este botón te llevará a tu carrito de compras.';
            }
            return step;
        });
    }

    // Si la URL contiene "ver_carrito", mostrar solo los primeros 3 pasos y agregar uno con ".table-light"
    if (currentURL.includes("vercarrito")) {
        steps = [
            { element: '.orden', popover: { title: 'Lista del carrito', description: 'Aquí puedes ver los productos que has añadido al carrito.', side: "left", align: 'start' }},
            
        ];
    }
    if (currentURL.includes("verpedidoweb")) {
        steps = [
            { element: '#formPedido', popover: { title: 'Datos del pago', description: 'Aquí colocaras los datos del pago movil realizado y despues esperaras a la confirmacion', side: "left", align: 'start' }},
            { element: '.Enlacecarrito', popover: { title: 'Lista del carrito', description: 'Aquí puedes ver los productos que has añadido al carrito.', side: "top", align: 'start' }},
            { element: '.header2', popover: { title: 'Tu resumen de pedido', description: 'Aqui ves el resumen de compra de los productos con su total y detalles', side: "top", align: 'start' }},
            { element: '.btn-rp', popover: { title: 'Listo para comprar', description: 'Una vez completado el rellenado', side: "left", align: 'start' }}
        ];
    }

    const driverObj = new driver({
        nextBtnText: 'Siguiente',
        prevBtnText: 'Anterior',
        doneBtnText: 'Listo',
        popoverClass: 'driverjs-theme',
        modal: true,
        closeBtn: false,
        steps: steps
    });

    // Iniciar el tour con los pasos actualizados
    driverObj.drive();
});

$('#btnAyuda1').on("click", function () {
    const currentURL = window.location.href;
    const driver = window.driver.js.driver;

    let steps = [
        { element: '#search-form', popover: { title: 'Buscador', description: 'Aquí puedes buscar cualquier producto de nuestro catálogo', side: "left" }},
        { element: '.help-carrito', popover: { title: 'Carrito de compras', description: 'Haz clic aquí para ver los productos que has agregado al carrito.', side: "left", align: 'start' }},
        { element: '.help-login', popover: { title: 'Cerrar sesión', description: 'Este botón te permite cerrar sesión en tu cuenta.', side: "left", align: 'start' }},
        { element: '.heplp-productotop', popover: { title:'Productos más vendidos', description: 'Un listado de nuestros 10 productos más vendidos.', side: "top", align: 'start' }},
        { element: '.product-item', popover: { title: 'Productos', description: 'Estas son las cartas de nuestros productos. Puedes dar clic en la imagen para ver más detalles del producto.', side: "left", align: 'start' }},
        { element: '.categorias', popover: { title: 'Filtrado por categoría', description: 'Aquí podrás seleccionar las categorías y te saldrán los productos asociados', side: "left", align: 'start' }},
        { popover: { title: 'Eso es todo', description: 'Este es el fin de la guía, espero que hayas entendido' }}
    ];

    // Si la URL contiene "catalogo_producto", modificar ciertos pasos
    if (currentURL.includes("catalogo_producto")) {
        steps = steps.map(step => {
            if (step.element === '.section-title') {
                step.popover.title = 'Lista de productos';
                step.popover.description = 'Nuestra selección completa de productos';
            }
            return step;
        });
        steps = steps.map(step => {
            if (step.element === '#Botonlado') {
                step.popover.title = 'Ir hacia el carrito';
                step.popover.description = 'Este botón te llevará a tu carrito de compras.';
            }
            return step;
        });
    }

    // Si la URL contiene "ver_carrito", mostrar solo los primeros 3 pasos y agregar uno con ".table-light"
    if (currentURL.includes("vercarrito")) {
        steps = [
            { element: '.orden', popover: { title: 'Lista del carrito', description: 'Aquí puedes ver los productos que has añadido al carrito.', side: "left", align: 'start' }},
            
        ];
    }
    if (currentURL.includes("verpedidoweb")) {
        steps = [
            { element: '#formPedido', popover: { title: 'Datos del pago', description: 'Aquí colocaras los datos del pago movil realizado y despues esperaras a la confirmacion', side: "left", align: 'start' }},
            { element: '.Enlacecarrito', popover: { title: 'Lista del carrito', description: 'Aquí puedes ver los productos que has añadido al carrito.', side: "top", align: 'start' }},
            { element: '.header2', popover: { title: 'Tu resumen de pedido', description: 'Aqui ves el resumen de compra de los productos con su total y detalles', side: "top", align: 'start' }},
            { element: '.btn-rp', popover: { title: 'Listo para comprar', description: 'Una vez completado el rellenado', side: "left", align: 'start' }}
        ];
    }

    const driverObj = new driver({
        nextBtnText: 'Siguiente',
        prevBtnText: 'Anterior',
        doneBtnText: 'Listo',
        popoverClass: 'driverjs-theme',
        modal: true,
        closeBtn: false,
        steps: steps
    });

    // Iniciar el tour con los pasos actualizados
    driverObj.drive();
});

document.addEventListener('DOMContentLoaded', () => {
  const parametros = new URLSearchParams(window.location.search);
  const productoAngel = parametros.get('angelProducto');
  if (productoAngel) {
    const tarjeta = Array.from(document.querySelectorAll('.product-item[data-id]'))
      .find((elemento) => elemento.dataset.id === productoAngel);
    if (tarjeta && document.getElementById('productDetailModal')) {
      openModal(tarjeta);
    }

    parametros.delete('angelProducto');
    const busqueda = parametros.toString();
    window.history.replaceState(
      {},
      document.title,
      `${window.location.pathname}${busqueda ? `?${busqueda}` : ''}${window.location.hash}`
    );
  }

  document.body.addEventListener('click', e => {
    const btn = e.target.closest('.btn-favorito');
    if (!btn) return;

    const idProducto = btn.dataset.id;
    if (!idProducto) {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'ID de producto no válido',
        timer: 1500,
        showConfirmButton: false,
        willClose: () => location.reload()
      });
      return;
    }

    fetch('?pagina=listadeseo', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: 'accion=agregar&id_producto=' + encodeURIComponent(idProducto)
    })
    .then(res => res.json())
    .then(data => {
      let icon = 'error';
      let title = 'Error';
      let text = data.message || 'No se pudo agregar.';

      if (data.status === 'success') {
        icon = 'success';
        title = '¡Agregado!';
        text = 'Producto añadido a tu lista de deseos.';
      } else if (data.status === 'exists') {
        icon = 'info';
        title = 'Aviso';
        text = 'Este producto ya está en tu lista.';
      }

      Swal.fire({
        icon,
        title,
        text,
        timer: 1500,
        showConfirmButton: false,
        willClose: () => location.reload()
      });
    })
    .catch(() => {
      Swal.fire({
        icon: 'error',
        title: 'Error',
        text: 'Error al procesar la solicitud.',
        timer: 1500,
        showConfirmButton: false,
        willClose: () => location.reload()
      });
    });
  });
});

  