<?php 
require 'header.php';

// Obtener configuración del negocio
$businessName = 'Mi Restaurante';
$taxRate = 19;

try {
    $db = (new Database())->getConnection();
    $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('business_name', 'tax_rate')");
    while ($row = $stmt->fetch()) {
        if ($row['setting_key'] === 'business_name') {
            $businessName = $row['setting_value'] ?: 'Mi Restaurante';
        } elseif ($row['setting_key'] === 'tax_rate') {
            $taxRate = floatval($row['setting_value']) ?: 19;
        }
    }
} catch (Exception $e) {
    // Usar valores por defecto si hay error
}
?>
<script>document.body.classList.add('receipt');</script>

<div class="receipt-page">
    <div class="receipt-container">
        <div class="receipt" id="receipt">
            <div class="receipt-header">
                <div class="business-name"><?php echo htmlspecialchars($businessName); ?></div>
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
                <?php if (!empty($order['customer_name'])): ?>
                <div class="info-row">
                    <span>Cliente:</span>
                    <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                </div>
                <?php endif; ?>
                <?php if (!empty($order['table_ref'])): ?>
                <div class="info-row">
                    <span>Mesa:</span>
                    <span><?php echo htmlspecialchars($order['table_ref']); ?></span>
                </div>
                <?php endif; ?>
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
                    <span>IVA (<?php echo $taxRate; ?>%):</span>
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
