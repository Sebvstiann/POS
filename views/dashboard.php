<?php require 'header.php'; ?>
<script>document.body.classList.add('pos');</script>
<main class="pos-app">
    <aside class="sidebar">
        <div class="label">Buscar productos</div>
        <div class="search-bar">
            <input id="search" type="text" placeholder="Buscar...">
        </div>
        <div class="label">Categorías</div>
        <ul id="categoryLinks" class="cat-list"></ul>
    </aside>

    <section class="content">
        <div class="grid" id="productGrid"></div>
    </section>

    <aside class="cart">
        <div class="cart-header"><div class="cart-title">Ticket de Venta</div></div>
        <div class="cart-body">
            <input id="customerName" class="cart-input" placeholder="Nombre del cliente (Opcional)">
            <input id="tableRef" class="cart-input" placeholder="Mesa #1, Delivery, etc.">
            <textarea id="orderNotes" class="cart-input textarea-dark" placeholder="Notas del pedido..."></textarea>
            <div id="cartEmpty" class="cart-empty">Selecciona productos para agregar al ticket</div>
            <div id="cartItems" class="cart-items"></div>
        </div>
        <div class="totals">
            <div class="totals-row"><span>Subtotal:</span><span id="subtotalCLP">$0</span></div>
            <div class="totals-row"><span>IVA (19%):</span><span id="taxCLP">$0</span></div>
            <div class="totals-row grand"><span>Total:</span><span id="totalCLP">$0</span></div>
            <div class="form-inline">
                <label for="paymentMethod">Método de pago</label>
                <select id="paymentMethod" class="select-dark">
                    <option value="CASH">Efectivo</option>
                    <option value="CARD">Tarjeta</option>
                </select>
            </div>
        </div>
        <div class="checkout">
            <button id="confirmSale" class="btn-primary">Procesar Pedido</button>
            <button id="clearCart" class="btn-secondary" type="button">Vaciar Carrito</button>
        </div>
    </aside>
</main>


<?php require 'footer.php'; ?>

