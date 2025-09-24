<?php require 'header.php'; ?>
<script>document.body.classList.add('receipt');</script>

<div class="receipt-page">
    <div class="receipt-container">
        <div class="receipt" id="receipt">
            <div class="receipt-header">
                <div class="business-name">Mi Restaurante</div>
            </div>
            
            <div class="receipt-info">
                <div class="info-row">
                    <span>Fecha:</span>
                    <span><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
                <div class="info-row">
                    <span>Pedido:</span>
                    <span>#<?php echo htmlspecialchars($order['code']); ?></span>
                </div>
            </div>
            
            <div class="receipt-items">
                <div class="items-header">
                    <span class="col-qty">Cant</span>
                    <span class="col-desc">Descripción</span>
                    <span class="col-unit">P.Unit</span>
                    <span class="col-total">Total</span>
                </div>
                
                <?php foreach ($order['items'] as $item): ?>
                <div class="item-row">
                    <span class="col-qty"><?php echo $item['quantity']; ?></span>
                    <span class="col-desc"><?php echo htmlspecialchars($item['product_name']); ?></span>
                    <span class="col-unit">$<?php echo number_format($item['unit_price'], 0, ',', '.'); ?></span>
                    <span class="col-total">$<?php echo number_format($item['total_price'], 0, ',', '.'); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="receipt-totals">
                <div class="total-row">
                    <span>Subtotal:</span>
                    <span>$<?php echo number_format($order['subtotal_clp'], 0, ',', '.'); ?></span>
                </div>
                <div class="total-row">
                    <span>IVA (19%):</span>
                    <span>$<?php echo number_format($order['tax_clp'], 0, ',', '.'); ?></span>
                </div>
                <div class="total-row final-total">
                    <span>TOTAL:</span>
                    <span>$<?php echo number_format($order['total_clp'], 0, ',', '.'); ?></span>
                </div>
            </div>
            
            <div class="receipt-payment">
                <div class="payment-info">
                    <span>Método de pago: <?php echo $order['payment_method'] === 'EFECTIVO' ? 'Efectivo' : 'Tarjeta'; ?></span>
                </div>
                <div class="payment-date">
                    <span>Pagado el <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></span>
                </div>
            </div>
            
            <div class="receipt-footer">
                <div class="thank-you">¡Gracias por su compra!</div>
                <div class="come-back">Vuelva pronto</div>
            </div>
        </div>
    </div>
</div>


<?php require 'footer.php'; ?>
