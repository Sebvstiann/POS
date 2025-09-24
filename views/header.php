<!-- views/header.php -->
<!DOCTYPE html>
<html lang="es">
<head>
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta charset="UTF-8">
<title>Sistema POS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/styles.css">
<link rel="stylesheet" href="assets/css/login.css">
<link rel="stylesheet" href="assets/css/pos.css">
</head>
<body>

<?php
// Detectar la página actual para marcar el enlace activo
$current_page = $_GET['action'] ?? 'dashboard';
?>

<?php if ($current_page !== 'login' && $current_page !== 'register'): ?>
<header class="pos-header">
    <div class="brand">Sistema POS</div>
    <nav class="topnav">
        <?php 
        $user_role = $_SESSION['user_role'] ?? 'ADMIN';
        
        // Mostrar opciones según el rol específico
        if ($user_role === 'KITCHEN'): ?>
            <!-- Solo cocina -->
            <a href="?action=kitchen" class="<?php echo $current_page === 'kitchen' ? 'active' : ''; ?>">Cocina</a>
        <?php elseif ($user_role === 'CASHIER'): ?>
            <!-- Cajero: POS y Pedidos -->
            <a href="?action=dashboard" class="<?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">POS</a>
            <a href="?action=orders" class="<?php echo $current_page === 'orders' ? 'active' : ''; ?>">Pedidos</a>
        <?php else: ?>
            <!-- Administrador: Todo -->
            <a href="?action=dashboard" class="<?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">POS</a>
            <a href="?action=orders" class="<?php echo $current_page === 'orders' ? 'active' : ''; ?>">Pedidos</a>
            <a href="?action=kitchen" class="<?php echo $current_page === 'kitchen' ? 'active' : ''; ?>">Cocina</a>
            <a href="?action=admin" class="<?php echo $current_page === 'admin' ? 'active' : ''; ?>">Administración</a>
        <?php endif; ?>
    </nav>
    <div class="top-actions">
        <?php 
        $role_names = [
            'ADMIN' => 'Administrador',
            'CASHIER' => 'Cajero',
            'KITCHEN' => 'Cocina'
        ];
        $role_display = $role_names[$user_role] ?? 'Usuario';
        ?>
        <span class="greet">Hola, <?php echo isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Usuario'; ?> (<?php echo $role_display; ?>)</span>
        <a class="logout" href="?action=logout">Salir</a>
    </div>
</header>
<?php endif; ?>
