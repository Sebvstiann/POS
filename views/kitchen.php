<?php require 'header.php'; ?>
<script>document.body.classList.add('kitchen');</script>

<div class="kitchen-page">
    <div class="kitchen-header">
        <div class="header-left">
            <h1>Pantalla de Cocina</h1>
        </div>
        <div class="header-actions">
            <div class="sound-toggle">
                <span class="toggle-label">Sonido de notificación</span>
                <button id="soundToggle" class="toggle-btn" onclick="toggleSound()">
                    <span class="toggle-icon">🔊</span>
                </button>
            </div>
            <div class="notification-badge" id="notificationBadge">0</div>
        </div>
    </div>

    <div class="kitchen-content">
        <div class="kitchen-columns">
            <!-- Columna Pendiente -->
            <div class="kitchen-column">
                <div class="column-header">
                    <h2>Pendiente</h2>
                    <div class="order-count" id="pendingCount">0</div>
                </div>
                <div class="column-content" id="pendingOrders">
                    <div class="no-orders">No hay pedidos pendientes</div>
                </div>
            </div>

            <!-- Columna En preparación -->
            <div class="kitchen-column">
                <div class="column-header">
                    <h2>En preparación</h2>
                    <div class="order-count" id="preparingCount">0</div>
                </div>
                <div class="column-content" id="preparingOrders">
                    <div class="no-orders">No hay pedidos en preparación</div>
                </div>
            </div>

            <!-- Columna Listo -->
            <div class="kitchen-column">
                <div class="column-header">
                    <h2>Listo</h2>
                    <div class="order-count" id="readyCount">0</div>
                </div>
                <div class="column-content" id="readyOrders">
                    <div class="no-orders">No hay pedidos listos</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Estado global
let orders = [];
let soundEnabled = false;
let lastOrderCount = 0;

// Cargar órdenes al iniciar
document.addEventListener('DOMContentLoaded', function() {
    loadKitchenOrders();
    
    // Actualizar cada 5 segundos
    setInterval(loadKitchenOrders, 5000);
});

async function loadKitchenOrders() {
    try {
        const response = await fetch('?pos_api=kitchen_orders');
        const data = await response.json();
        
        if (data.success) {
            orders = data.orders;
            console.log('Órdenes cargadas:', orders); // Debug log
            renderKitchenOrders();
            checkForNewOrders();
        } else {
            console.error('Error al cargar órdenes de cocina:', data.message);
        }
    } catch (error) {
        console.error('Error al cargar órdenes de cocina:', error);
    }
}

function renderKitchenOrders() {
    const pendingOrders = orders.filter(order => order.status === 'PENDING');
    const preparingOrders = orders.filter(order => order.status === 'COOKING');
    const readyOrders = orders.filter(order => order.status === 'READY');

    // Actualizar contadores
    document.getElementById('pendingCount').textContent = pendingOrders.length;
    document.getElementById('preparingCount').textContent = preparingOrders.length;
    document.getElementById('readyCount').textContent = readyOrders.length;

    // Renderizar órdenes
    renderOrderColumn('pendingOrders', pendingOrders, 'PENDING');
    renderOrderColumn('preparingOrders', preparingOrders, 'COOKING');
    renderOrderColumn('readyOrders', readyOrders, 'READY');
}

function renderOrderColumn(containerId, orders, currentStatus) {
    const container = document.getElementById(containerId);
    
    if (orders.length === 0) {
        container.innerHTML = '<div class="no-orders">No hay pedidos ' + getStatusText(currentStatus).toLowerCase() + '</div>';
        return;
    }

    container.innerHTML = orders.map(order => `
        <div class="order-card" data-order-id="${order.id}">
            <div class="order-header">
                <div class="order-info">
                    <div class="order-code">#${order.code}</div>
                    <div class="order-time">${formatTime(order.created_at)}</div>
                </div>
                <div class="order-timer">
                    <span class="timer-icon">⏰</span>
                    <span class="timer-text">${calculateElapsedTime(order.created_at)}min</span>
                </div>
            </div>
            
            <div class="order-items">
                ${order.items && order.items.length > 0 ? order.items.map(item => `
                    <div class="order-item">
                        <span class="item-name">${item.name || 'Sin nombre'}</span>
                        <span class="item-qty">${item.qty || 0}x</span>
                    </div>
                `).join('') : '<div class="no-items">Sin productos</div>'}
            </div>
            
            <div class="order-actions">
                ${getActionButton(order.status, order.id)}
            </div>
        </div>
    `).join('');
}

function getActionButton(status, orderId) {
    switch(status) {
        case 'PENDING':
            return `<button class="action-btn start-btn" onclick="changeOrderStatus(${orderId}, 'COOKING')">
                <span class="btn-icon">▶️</span>
                Iniciar preparación
            </button>`;
        case 'COOKING':
            return `<button class="action-btn ready-btn" onclick="changeOrderStatus(${orderId}, 'READY')">
                <span class="btn-icon">✅</span>
                Marcar como listo
            </button>`;
        case 'READY':
            return `<button class="action-btn delivered-btn" onclick="changeOrderStatus(${orderId}, 'DELIVERED')">
                <span class="btn-icon">🍽️</span>
                Entregado
            </button>`;
        default:
            return '';
    }
}

async function changeOrderStatus(orderId, newStatus) {
    try {
        const formData = new FormData();
        formData.append('pos_action', 'update_order_status');
        formData.append('order_id', orderId);
        formData.append('status', newStatus);
        
        const response = await fetch('', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        console.log('Respuesta del servidor:', data);
        
        if (data.success) {
            // Actualizar la orden localmente
            const order = orders.find(o => o.id == orderId);
            if (order) {
                order.status = newStatus;
                renderKitchenOrders();
                console.log('Estado actualizado correctamente');
            }
        } else {
            console.error('Error del servidor:', data.message);
            alert('Error al actualizar el estado: ' + data.message);
        }
    } catch (error) {
        console.error('Error al actualizar estado:', error);
        alert('Error de conexión al actualizar el estado');
    }
}

function checkForNewOrders() {
    const currentOrderCount = orders.length;
    if (currentOrderCount > lastOrderCount && soundEnabled) {
        playNotificationSound();
    }
    lastOrderCount = currentOrderCount;
}

function toggleSound() {
    soundEnabled = !soundEnabled;
    const toggleBtn = document.getElementById('soundToggle');
    const icon = toggleBtn.querySelector('.toggle-icon');
    
    if (soundEnabled) {
        icon.textContent = '🔊';
        toggleBtn.classList.add('active');
    } else {
        icon.textContent = '🔇';
        toggleBtn.classList.remove('active');
    }
}

function playNotificationSound() {
    // Crear un sonido de notificación simple
    const audio = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdJivrJBhNjVgodDbq2EcBj+a2/LDciUFLIHO8tiJNwgZaLvt559NEAxQp+PwtmMcBjiR1/LMeSwFJHfH8N2QQAoUXrTp66hVFApGn+DyvmwhBSuBzvLZiTYIG2m98OScTgwOUarm7blmGgU5k9n1unEiBS13yO/eizEIHWq+8+OWT');
    audio.play().catch(e => console.log('No se pudo reproducir el sonido'));
}

function formatTime(dateString) {
    const date = new Date(dateString);
    return date.toLocaleTimeString('es-ES', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
}

function calculateElapsedTime(dateString) {
    const now = new Date();
    const orderTime = new Date(dateString);
    const diffMs = now - orderTime;
    const diffMins = Math.floor(diffMs / 60000);
    return Math.max(0, diffMins);
}

function getStatusText(status) {
    const statusMap = {
        'PENDING': 'pendientes',
        'COOKING': 'en preparación',
        'READY': 'listos',
        'DELIVERED': 'entregados'
    };
    return statusMap[status] || status;
}
</script>

<?php require 'footer.php'; ?>
