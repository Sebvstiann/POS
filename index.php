<?php
session_start();

// Autocargador de clases
spl_autoload_register(function ($class) {
    $base_dir = __DIR__ . '/';
    $file = $base_dir . str_replace('\\', '/', $class) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

use Controllers\UserController;
use Models\Database;

// Endpoints para configuración del sistema (al inicio para evitar conflictos)
if (isset($_GET['admin_api']) && $_GET['admin_api'] === 'settings') {
    header('Content-Type: application/json; charset=utf-8');
    
    try {
        $db = (new Models\Database())->getConnection();
        $stmt = $db->query("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ('business_name', 'tax_rate')");
        
        $settings = [
            'business_name' => 'Mi Restaurante',
            'tax_rate' => '19'
        ];
        
        while ($row = $stmt->fetch()) {
            if ($row['setting_key'] === 'business_name') {
                $settings['business_name'] = $row['setting_value'] ?: 'Mi Restaurante';
            } elseif ($row['setting_key'] === 'tax_rate') {
                $settings['tax_rate'] = $row['setting_value'] ?: '19';
            }
        }
        
        echo json_encode([
            'success' => true, 
            'settings' => $settings
        ]);
    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Error cargando configuración: ' . $e->getMessage()
        ]);
    }
    exit;
}

if (isset($_POST['admin_action']) && $_POST['admin_action'] === 'update_settings') {
    header('Content-Type: application/json; charset=utf-8');
    
    $businessName = trim($_POST['business_name'] ?? '');
    $taxRate = floatval($_POST['tax_rate'] ?? 19);
    
    if (empty($businessName)) {
        echo json_encode(['success' => false, 'message' => 'El nombre del negocio es requerido']);
        exit;
    }
    
    try {
        $db = (new Models\Database())->getConnection();
        
        // Actualizar nombre del negocio
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('business_name', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$businessName, $businessName]);
        
        // Actualizar tasa de IVA
        $stmt = $db->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('tax_rate', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmt->execute([$taxRate, $taxRate]);
        
        echo json_encode(['success' => true, 'message' => 'Configuración actualizada exitosamente']);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Error guardando configuración: ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint mínimo para la UI POS (categorías y productos activos)
if (isset($_GET['pos_api']) && $_GET['pos_api'] === 'bootstrap') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        $cats = $db->query("SELECT id, name FROM categories WHERE active = 1 ORDER BY position, name")->fetchAll();
        $prods = $db->query("SELECT id, category_id, name, description, image_url, price_clp, stock, active FROM products WHERE active = 1 ORDER BY id DESC")->fetchAll();
        echo json_encode(['categories' => $cats, 'products' => $prods], JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'bootstrap_failed']);
    }
    exit;
}

// Endpoint para obtener pedidos
if (isset($_GET['pos_api']) && $_GET['pos_api'] === 'orders') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        // Obtener pedidos con información básica
        $stmt = $db->prepare("
            SELECT 
                o.id,
                o.code,
                o.folio,
                o.customer_name,
                o.table_ref,
                o.subtotal_clp,
                o.tax_clp,
                o.total_clp,
                o.status,
                o.created_at,
                p.method as payment_method
            FROM orders o
            LEFT JOIN payments p ON o.id = p.order_id
            ORDER BY o.created_at DESC
            LIMIT 50
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll();
        
        // Calcular total de ventas
        $totalSales = 0;
        foreach ($orders as $order) {
            $totalSales += $order['total_clp'];
        }
        
        echo json_encode([
            'success' => true, 
            'orders' => $orders,
            'total_sales' => $totalSales
        ], JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al cargar pedidos: ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint para obtener órdenes de cocina
if (isset($_GET['pos_api']) && $_GET['pos_api'] === 'kitchen_orders') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        // Obtener órdenes con items para cocina
        $stmt = $db->prepare("
            SELECT 
                o.id,
                o.code,
                o.customer_name,
                o.table_ref,
                o.status,
                o.created_at,
                COALESCE(
                    GROUP_CONCAT(
                        CONCAT(oi.name, '|', oi.qty) 
                        SEPARATOR '||'
                    ), 
                    ''
                ) as items
            FROM orders o
            LEFT JOIN order_items oi ON o.id = oi.order_id
            WHERE o.status IN ('PENDING', 'COOKING', 'READY')
            GROUP BY o.id, o.code, o.customer_name, o.table_ref, o.status, o.created_at
            ORDER BY o.created_at ASC
        ");
        $stmt->execute();
        $orders = $stmt->fetchAll();
        
        // Procesar items para cada orden
        foreach ($orders as &$order) {
            $items = [];
            if (!empty($order['items'])) {
                $itemStrings = explode('||', $order['items']);
                foreach ($itemStrings as $itemString) {
                    if (!empty(trim($itemString))) {
                        $parts = explode('|', $itemString);
                        if (count($parts) >= 2) {
                            $items[] = [
                                'name' => $parts[0],
                                'qty' => $parts[1]
                            ];
                        }
                    }
                }
            }
            $order['items'] = $items;
        }
        
        echo json_encode(['success' => true, 'orders' => $orders], JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al cargar órdenes de cocina: ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint para actualizar estado de orden
if (isset($_POST['pos_action']) && $_POST['pos_action'] === 'update_order_status') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        $orderId = $_POST['order_id'] ?? null;
        $newStatus = $_POST['status'] ?? null;
        
        if (!$orderId || !$newStatus) {
            echo json_encode(['success' => false, 'message' => 'Faltan parámetros requeridos']);
            exit;
        }
        
        // Verificar que el estado sea válido
        $validStatuses = ['PENDING', 'COOKING', 'READY', 'DELIVERED', 'CANCELLED'];
        if (!in_array($newStatus, $validStatuses)) {
            echo json_encode(['success' => false, 'message' => 'Estado no válido']);
            exit;
        }
        
        $stmt = $db->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $result = $stmt->execute([$newStatus, $orderId]);
        
        if ($result && $stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Estado actualizado correctamente']);
        } else {
            echo json_encode(['success' => false, 'message' => 'No se encontró la orden o no se pudo actualizar']);
        }
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al actualizar estado: ' . $e->getMessage()]);
    }
    exit;
}

// Endpoints para administración
if (isset($_GET['admin_api'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        if ($_GET['admin_api'] === 'categories') {
            $cats = $db->query("SELECT id, name, active, position FROM categories ORDER BY position, name")->fetchAll();
            echo json_encode(['categories' => $cats], JSON_UNESCAPED_UNICODE);
        } elseif ($_GET['admin_api'] === 'products') {
            $prods = $db->query("SELECT p.id, p.name, p.description, p.image_url, p.price_clp, p.active, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
            echo json_encode(['products' => $prods], JSON_UNESCAPED_UNICODE);
        } elseif ($_GET['admin_api'] === 'users') {
            $users = $db->query("SELECT id, username, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();
            echo json_encode(['users' => $users], JSON_UNESCAPED_UNICODE);
        }
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['error' => 'admin_api_failed']);
    }
    exit;
}

// Endpoints para operaciones de usuarios
if (isset($_POST['user_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        if ($_POST['user_action'] === 'create') {
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $role = $_POST['role'];
            
            // Verificar si el usuario ya existe
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El usuario o email ya existe']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$username, $email, $password, $role]);
            echo json_encode(['success' => true, 'message' => 'Usuario creado exitosamente']);
            
        } elseif ($_POST['user_action'] === 'update') {
            $id = $_POST['id'];
            $username = trim($_POST['username']);
            $email = trim($_POST['email']);
            $role = $_POST['role'];
            
            // Verificar si el usuario ya existe (excluyendo el actual)
            $stmt = $db->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?");
            $stmt->execute([$username, $email, $id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'El usuario o email ya existe']);
                exit;
            }
            
            $sql = "UPDATE users SET username = ?, email = ?, role = ?";
            $params = [$username, $email, $role];
            
            // Actualizar contraseña solo si se proporciona
            if (!empty($_POST['password'])) {
                $sql .= ", password = ?";
                $params[] = password_hash($_POST['password'], PASSWORD_DEFAULT);
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $id;
            
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'message' => 'Usuario actualizado exitosamente']);
            
        } elseif ($_POST['user_action'] === 'delete') {
            $id = $_POST['id'];
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Usuario eliminado exitosamente']);
        }
        
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error en la operación: ' . $e->getMessage()]);
    }
    exit;
}

// Endpoints para operaciones de administración
if (isset($_POST['admin_action'])) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        if ($_POST['admin_action'] === 'delete_category') {
            $id = intval($_POST['id']);
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID de categoría inválido']);
                exit;
            }
            
            // Verificar si la categoría existe
            $stmt = $db->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'La categoría no existe']);
                exit;
            }
            
            // Verificar si hay productos usando esta categoría
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM products WHERE category_id = ?");
            $stmt->execute([$id]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                echo json_encode(['success' => false, 'message' => 'No se puede eliminar la categoría porque tiene ' . $result['count'] . ' producto(s) asociado(s). Elimine primero los productos o cámbielos de categoría.']);
                exit;
            }
            
            // Eliminar la categoría
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['success' => true, 'message' => 'Categoría eliminada exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'delete_product') {
            $id = $_POST['id'];
            $force = isset($_POST['force']) && $_POST['force'] === 'true';
            
            if ($force) {
                // Eliminación forzada: eliminar primero los items de pedidos relacionados
                $stmt = $db->prepare("DELETE FROM order_items WHERE product_id = ?");
                $stmt->execute([$id]);
                
                // Luego eliminar el producto
                $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
                $stmt->execute([$id]);
                echo json_encode(['success' => true, 'message' => 'Producto eliminado exitosamente (incluyendo referencias en pedidos)']);
            } else {
                // Verificar si el producto está siendo usado en pedidos
                $stmt = $db->prepare("SELECT COUNT(*) as count FROM order_items WHERE product_id = ?");
                $stmt->execute([$id]);
                $result = $stmt->fetch();
                
                if ($result['count'] > 0) {
                    echo json_encode(['success' => false, 'message' => 'No se puede eliminar el producto porque está siendo usado en ' . $result['count'] . ' pedido(s). Use "Eliminar forzadamente" para eliminar también las referencias en pedidos.']);
                } else {
                    // Eliminar físicamente el producto
                    $stmt = $db->prepare("DELETE FROM products WHERE id = ?");
                    $stmt->execute([$id]);
                    echo json_encode(['success' => true, 'message' => 'Producto eliminado exitosamente']);
                }
            }
        } elseif ($_POST['admin_action'] === 'create_product') {
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $category_id = $_POST['category_id'];
            $price_clp = intval($_POST['price_clp']);
            $stock = intval($_POST['stock']);
            $image_url = trim($_POST['image_url']);
            
            // Validar datos requeridos
            if (empty($name) || empty($category_id) || $price_clp <= 0) {
                echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO products (name, description, category_id, price_clp, stock, image_url, active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute([$name, $description, $category_id, $price_clp, $stock, $image_url]);
            echo json_encode(['success' => true, 'message' => 'Producto creado exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'update_product') {
            $id = $_POST['id'];
            $name = trim($_POST['name']);
            $description = trim($_POST['description']);
            $category_id = $_POST['category_id'];
            $price_clp = intval($_POST['price_clp']);
            $stock = intval($_POST['stock']);
            $image_url = trim($_POST['image_url']);
            
            // Validar datos requeridos
            if (empty($name) || empty($category_id) || $price_clp <= 0) {
                echo json_encode(['success' => false, 'message' => 'Faltan datos requeridos']);
                exit;
            }
            
            $stmt = $db->prepare("UPDATE products SET name = ?, description = ?, category_id = ?, price_clp = ?, stock = ?, image_url = ? WHERE id = ?");
            $stmt->execute([$name, $description, $category_id, $price_clp, $stock, $image_url, $id]);
            echo json_encode(['success' => true, 'message' => 'Producto actualizado exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'update_product_status') {
            $id = $_POST['id'];
            $active = $_POST['active'] === '1' ? 1 : 0;
            
            $stmt = $db->prepare("UPDATE products SET active = ? WHERE id = ?");
            $stmt->execute([$active, $id]);
            echo json_encode(['success' => true, 'message' => 'Estado del producto actualizado exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'update_category_status') {
            $id = $_POST['id'];
            $active = $_POST['active'] === '1' ? 1 : 0;
            
            $stmt = $db->prepare("UPDATE categories SET active = ? WHERE id = ?");
            $stmt->execute([$active, $id]);
            echo json_encode(['success' => true, 'message' => 'Estado de la categoría actualizado exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'create_category') {
            $name = trim($_POST['name']);
            $position = intval($_POST['position']);
            
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'El nombre de la categoría es requerido']);
                exit;
            }
            
            if ($position <= 0) {
                $position = 1;
            }
            
            // Verificar si ya existe una categoría con el mismo nombre
            $stmt = $db->prepare("SELECT id FROM categories WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Ya existe una categoría con ese nombre']);
                exit;
            }
            
            // Verificar si ya existe una categoría con la misma posición
            $stmt = $db->prepare("SELECT id FROM categories WHERE position = ?");
            $stmt->execute([$position]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Ya existe una categoría en la posición ' . $position . '. Use una posición diferente.']);
                exit;
            }
            
            $stmt = $db->prepare("INSERT INTO categories (name, position, active) VALUES (?, ?, 1)");
            $stmt->execute([$name, $position]);
            echo json_encode(['success' => true, 'message' => 'Categoría creada exitosamente']);
            
        } elseif ($_POST['admin_action'] === 'update_category') {
            $id = intval($_POST['id']);
            $name = trim($_POST['name']);
            $position = intval($_POST['position']);
            
            if ($id <= 0) {
                echo json_encode(['success' => false, 'message' => 'ID de categoría inválido']);
                exit;
            }
            
            if (empty($name)) {
                echo json_encode(['success' => false, 'message' => 'El nombre de la categoría es requerido']);
                exit;
            }
            
            if ($position <= 0) {
                $position = 1;
            }
            
            // Verificar si la categoría existe
            $stmt = $db->prepare("SELECT id FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'La categoría no existe']);
                exit;
            }
            
            // Verificar si ya existe otra categoría con el mismo nombre
            $stmt = $db->prepare("SELECT id FROM categories WHERE name = ? AND id != ?");
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Ya existe otra categoría con ese nombre']);
                exit;
            }
            
            // Verificar si ya existe otra categoría con la misma posición
            $stmt = $db->prepare("SELECT id FROM categories WHERE position = ? AND id != ?");
            $stmt->execute([$position, $id]);
            if ($stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'Ya existe otra categoría en la posición ' . $position . '. Use una posición diferente.']);
                exit;
            }
            
            $stmt = $db->prepare("UPDATE categories SET name = ?, position = ? WHERE id = ?");
            $stmt->execute([$name, $position, $id]);
            echo json_encode(['success' => true, 'message' => 'Categoría actualizada exitosamente']);
        }
        
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error en la operación: ' . $e->getMessage()]);
    }
    exit;
}


// Endpoint para procesar venta
if (isset($_POST['pos_action']) && $_POST['pos_action'] === 'process_sale') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $db = (new Database())->getConnection();
        
        // Obtener datos del pedido
        $customerName = $_POST['customer_name'] ?? '';
        $tableRef = $_POST['table_ref'] ?? '';
        $orderNotes = $_POST['order_notes'] ?? '';
        $paymentMethod = $_POST['payment_method'] ?? 'CASH';
        $items = json_decode($_POST['items'], true);
        
        // Obtener tasa de IVA de la configuración
        $taxRate = 19; // Valor por defecto
        try {
            $stmt = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'tax_rate'");
            $stmt->execute();
            $result = $stmt->fetch();
            if ($result) {
                $taxRate = floatval($result['setting_value']) ?: 19;
            }
        } catch (Exception $e) {
            // Usar valor por defecto si hay error
        }
        
        // Calcular totales
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $tax = $subtotal * ($taxRate / 100); // IVA configurable (solo informativo)
        $total = $subtotal; // El total es igual al subtotal (precios ya incluyen IVA)
        
        // Generar código de pedido
        $orderCode = 'ORD' . strtoupper(substr(uniqid(), -6));
        $folio = date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Obtener ID del usuario actual (asumiendo que es admin por ahora)
        $userId = 1; // TODO: Obtener del session
        
        // Insertar pedido (usando estructura real de la BD)
        $stmt = $db->prepare("INSERT INTO orders (code, folio, customer_name, table_ref, notes, subtotal_clp, tax_clp, total_clp, status, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'PENDING', ?)");
        $stmt->execute([$orderCode, $folio, $customerName, $tableRef, $orderNotes, $subtotal, $tax, $total, $userId]);
        $orderId = $db->lastInsertId();
        
        // Insertar items del pedido (usando estructura real de la BD)
        $stmt = $db->prepare("INSERT INTO order_items (order_id, product_id, name, unit_price_clp, qty, line_total_clp) VALUES (?, ?, ?, ?, ?, ?)");
        foreach ($items as $item) {
            $lineTotal = $item['price'] * $item['quantity'];
            $stmt->execute([$orderId, $item['id'], $item['name'], $item['price'], $item['quantity'], $lineTotal]);
        }
        
        // Insertar pago
        $stmt = $db->prepare("INSERT INTO payments (order_id, method, amount_clp) VALUES (?, ?, ?)");
        $paymentMethodDB = $paymentMethod === 'CASH' ? 'EFECTIVO' : 'TARJETA';
        $stmt->execute([$orderId, $paymentMethodDB, $total]);
        
        echo json_encode([
            'success' => true, 
            'order_code' => $orderCode,
            'folio' => $folio,
            'total' => $total,
            'receipt_url' => '?action=receipt&code=' . $orderCode
        ]);
        
    } catch (\Throwable $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Error al procesar la venta: ' . $e->getMessage()]);
    }
    exit;
}

$controller = new UserController();

$action = isset($_GET['action']) ? $_GET['action'] : 'login';

switch ($action) {
    case 'register':
        $controller->register();
        break;
    case 'login':
        $controller->login();
        break;
    case 'dashboard':
        $controller->dashboard();
        break;
        case 'admin':
            $controller->admin();
            break;
        case 'receipt':
            $controller->receipt();
            break;
        case 'orders':
            $controller->orders();
            break;
        case 'kitchen':
            $controller->kitchen();
            break;
    case 'logout':
        $controller->logout();
        break;
    default:
        $controller->login();
        break;
}
?>
