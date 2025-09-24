<?php require 'header.php'; ?>
<script>document.body.classList.add('orders');</script>

<div class="orders-page">
    <div class="orders-header">
        <div class="header-left">
            <h1>Registro de Pedidos</h1>
            <div class="sales-summary">
                <div class="summary-item">
                    <span class="summary-label">Total de Ventas:</span>
                    <span class="summary-value" id="totalSales">$0</span>
                </div>
                <div class="summary-item">
                    <span class="summary-label">Pedidos:</span>
                    <span class="summary-value" id="totalOrders">0</span>
                </div>
            </div>
        </div>
        <div class="header-actions">
            <button onclick="refreshOrders()" class="btn-refresh">
                <span class="btn-icon">🔄</span>
                Actualizar
            </button>
        </div>
    </div>

    <div class="orders-content">
        <div class="orders-filters">
            <select id="statusFilter" class="filter-select">
                <option value="">Todos los estados</option>
                <option value="PENDING">Pendiente</option>
                <option value="COOKING">En preparación</option>
                <option value="READY">Listo</option>
                <option value="DELIVERED">Entregado</option>
                <option value="CANCELLED">Cancelado</option>
            </select>
            <input type="date" id="dateFilter" class="filter-input" placeholder="Filtrar por fecha">
            <button onclick="applyFilters()" class="btn-filter">Filtrar</button>
        </div>

        <div id="ordersList" class="orders-list">
            <!-- Los pedidos se cargarán aquí -->
        </div>
    </div>
</div>

<script>
// Estado global
let allOrders = [];
let filteredOrders = [];

// Cargar pedidos al iniciar
document.addEventListener('DOMContentLoaded', function() {
    loadOrders();
    
    // Event listeners para filtros
    document.getElementById('statusFilter').addEventListener('change', applyFilters);
    document.getElementById('dateFilter').addEventListener('change', applyFilters);
});

async function loadOrders() {
    try {
        const response = await fetch('?pos_api=orders');
        const data = await response.json();
        
        if (data.success) {
            allOrders = data.orders;
            filteredOrders = [...allOrders];
            renderOrders();
            updateSalesSummary();
        } else {
            console.error('Error al cargar pedidos:', data.message);
            showError('Error al cargar los pedidos');
        }
    } catch (error) {
        console.error('Error al cargar pedidos:', error);
        showError('Error de conexión al cargar los pedidos');
    }
}

function renderOrders() {
    const ordersList = document.getElementById('ordersList');
    
    if (filteredOrders.length === 0) {
        ordersList.innerHTML = '<div class="no-orders">No hay pedidos registrados</div>';
        return;
    }

    ordersList.innerHTML = filteredOrders.map(order => `
        <div class="order-item">
            <div class="order-header">
                <div class="order-info">
                    <div class="order-code">#${order.code}</div>
                    <div class="order-date">${formatDate(order.created_at)}</div>
                </div>
                <div class="order-status status-${order.status.toLowerCase()}">${getStatusText(order.status)}</div>
            </div>
            <div class="order-details">
                <div class="order-detail">
                    <div class="order-detail-label">Cliente</div>
                    <div class="order-detail-value">${order.customer_name || 'Sin nombre'}</div>
                </div>
                <div class="order-detail">
                    <div class="order-detail-label">Mesa/Ref</div>
                    <div class="order-detail-value">${order.table_ref || 'N/A'}</div>
                </div>
                <div class="order-detail">
                    <div class="order-detail-label">Pago</div>
                    <div class="order-detail-value">${order.payment_method === 'EFECTIVO' ? 'Efectivo' : 'Tarjeta'}</div>
                </div>
            </div>
            <div class="order-total">Total: $${order.total_clp.toLocaleString()}</div>
            <div class="order-actions">
                <button class="btn-action btn-view" onclick="viewOrder('${order.code}')">Ver Detalle</button>
                <button class="btn-action btn-print" onclick="printOrder('${order.code}')">Imprimir</button>
                ${order.status === 'PENDING' ? 
                    `<button class="btn-action btn-cancel" onclick="cancelOrder('${order.code}', ${order.id})">Cancelar</button>` : 
                    ''
                }
            </div>
        </div>
    `).join('');
}

function applyFilters() {
    const statusFilter = document.getElementById('statusFilter').value;
    const dateFilter = document.getElementById('dateFilter').value;
    
    filteredOrders = allOrders.filter(order => {
        const statusMatch = !statusFilter || order.status === statusFilter;
        const dateMatch = !dateFilter || order.created_at.startsWith(dateFilter);
        return statusMatch && dateMatch;
    });
    
    renderOrders();
    updateSalesSummary(); // Actualizar totales después de filtrar
}

function refreshOrders() {
    loadOrders();
}

function viewOrder(orderCode) {
    // Abrir el comprobante del pedido en nueva ventana
    window.open(`?action=receipt&code=${orderCode}`, '_blank');
}

function printOrder(orderCode) {
    // Crear ventana de impresión para el pedido
    const printWindow = window.open(`?action=receipt&code=${orderCode}`, '_blank');
    if (printWindow) {
        printWindow.onload = function() {
            printWindow.print();
        };
    }
}

async function cancelOrder(orderCode, orderId) {
    // Confirmar cancelación
    if (!confirm(`¿Estás seguro de que quieres cancelar el pedido #${orderCode}?`)) {
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('pos_action', 'update_order_status');
        formData.append('order_id', orderId);
        formData.append('status', 'CANCELLED');
        
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Actualizar la orden localmente
            const order = allOrders.find(o => o.id == orderId);
            if (order) {
                order.status = 'CANCELLED';
                applyFilters(); // Re-renderizar la lista y actualizar totales
            }
            alert('Pedido cancelado correctamente');
        } else {
            console.error('Error del servidor:', data.message);
            alert('Error al cancelar el pedido: ' + data.message);
        }
    } catch (error) {
        console.error('Error al cancelar pedido:', error);
        alert('Error de conexión al cancelar el pedido');
    }
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-ES', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}

function getStatusText(status) {
    const statusMap = {
        'PENDING': 'Pendiente',
        'COOKING': 'En preparación',
        'READY': 'Listo',
        'DELIVERED': 'Entregado',
        'CANCELLED': 'Cancelado'
    };
    return statusMap[status] || status;
}

function updateSalesSummary() {
    // Calcular totales basados en pedidos filtrados (excluyendo cancelados)
    const validOrders = filteredOrders.filter(order => order.status !== 'CANCELLED');
    const totalSales = validOrders.reduce((sum, order) => sum + (order.total_clp || 0), 0);
    const totalOrders = validOrders.length;
    
    document.getElementById('totalSales').textContent = '$' + totalSales.toLocaleString();
    document.getElementById('totalOrders').textContent = totalOrders;
}

function showError(message) {
    const ordersList = document.getElementById('ordersList');
    ordersList.innerHTML = `<div class="error-message">${message}</div>`;
}
</script>

<?php require 'footer.php'; ?>
