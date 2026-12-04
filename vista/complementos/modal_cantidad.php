<div id="addQuantityModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-gray-900/50 px-4" role="dialog" aria-modal="true" aria-labelledby="addQuantityTitle">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 shadow-2xl">
        <div class="mb-5 flex items-start justify-between gap-4">
            <div>
                <h3 id="addQuantityTitle" class="text-lg font-extrabold text-gray-900">Indica la cantidad</h3>
                <p id="addQuantityProductName" class="mt-1 text-sm text-gray-500"></p>
            </div>
            <button type="button" class="btn-cerrar-cantidad flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100" aria-label="Cerrar">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <img id="addQuantityProductImage" class="mx-auto mb-5 hidden h-32 w-32 rounded-xl bg-gray-50 object-contain p-2" alt="">

        <div class="mb-5 flex items-center justify-center gap-8 rounded-xl border border-pink-100 bg-pink-50/50 p-3">
            <button type="button" id="restarCantidadCarrito" class="flex h-9 w-9 items-center justify-center rounded-lg bg-pink-700 text-white hover:bg-pink-800" aria-label="Restar una unidad">
                <i class="fa-solid fa-minus"></i>
            </button>
            <span id="cantidadSeleccionadaCarrito" class="min-w-8 text-center text-xl font-bold text-pink-700">1</span>
            <button type="button" id="sumarCantidadCarrito" class="flex h-9 w-9 items-center justify-center rounded-lg bg-pink-700 text-white hover:bg-pink-800" aria-label="Sumar una unidad">
                <i class="fa-solid fa-plus"></i>
            </button>
        </div>

        <p id="addQuantityError" class="mb-4 hidden text-center text-sm font-medium text-red-600" role="alert"></p>
        <div class="flex gap-3">
            <button type="button" class="btn-cerrar-cantidad flex-1 rounded-xl border border-gray-200 px-4 py-3 text-sm font-bold text-gray-600 hover:bg-gray-50">Cancelar</button>
            <button type="button" id="confirmarCantidadCarrito" class="flex-1 rounded-xl bg-accent-fuchsia px-4 py-3 text-sm font-bold text-white hover:bg-pink-700">
                Añadir al carrito
            </button>
        </div>
    </div>
</div>
