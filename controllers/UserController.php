<?php
namespace Controllers;

use Models\Database;
use Models\User;

class UserController {
    private $db;
    private $userModel;

    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
        $this->userModel = new User($this->db);
    }

    public function register() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            $username = filter_var(trim($_POST['username']), FILTER_SANITIZE_STRING);
            $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
            $password = $_POST['password'];

            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result = $this->userModel->create($username, $email, $password);
                if ($result === true) {
                    $message = "Registration successful.";
                } elseif ($result === 'duplicate') {
                    $message = "Username or email already exists.";
                } else {
                    $message = "Registration error.";
                }
            } else {
                $message = "Invalid email format.";
            }
            require 'views/register.php';
        } else {
            require 'views/register.php';
        }
    }

    public function login() {
        if ($_SERVER["REQUEST_METHOD"] == "POST") {
            if (isset($_POST['email']) && isset($_POST['password'])) {
                $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
                $password = $_POST['password'];
                
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $user = $this->userModel->findByEmail($email);
                    
                    if ($user && password_verify($password, $user['password'])) {
                        $_SESSION['username'] = $user['username'];
                        $_SESSION['user_role'] = $user['role'];
                        $_SESSION['user_id'] = $user['id'];
                        
                        // Redirigir según el rol
                        if ($user['role'] === 'KITCHEN') {
                            header('Location: ?action=kitchen');
                        } elseif ($user['role'] === 'CASHIER') {
                            header('Location: ?action=dashboard');
                        } else {
                            header('Location: ?action=dashboard');
                        }
                        exit;
                    } else {
                        $message = "Correo o contraseña incorrectos.";
                    }
                } else {
                    $message = "Formato de correo inválido.";
                }
            } else {
                $message = "Por favor, completa todos los campos.";
            }
            require 'views/login.php';
        } else {
            require 'views/login.php';
        }
    }

    public function dashboard() {
        if (isset($_SESSION['username'])) {
            // Solo administradores y cajeros pueden acceder al POS
            if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'ADMIN' && $_SESSION['user_role'] !== 'CASHIER')) {
                header('Location: ?action=kitchen');
                exit;
            }
            $username = $_SESSION['username'];
            require 'views/dashboard.php';
        } else {
            header('Location: ?action=login');
        }
    }

    public function admin() {
        if (isset($_SESSION['username'])) {
            // Solo administradores pueden acceder
            if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'ADMIN') {
                header('Location: ?action=dashboard');
                exit;
            }
            require 'views/administracion.php';
        } else {
            header('Location: ?action=login');
        }
    }

    public function receipt() {
        if (isset($_GET['code'])) {
            $orderCode = $_GET['code'];
            $order = $this->getOrderByCode($orderCode);
            if (!$order) {
                // Si no se encuentra la orden, mostrar un recibo de prueba
                $order = $this->createTestReceipt($orderCode);
            }
            require 'views/receipt_basic.php';
        } else {
            header('Location: ?action=dashboard');
        }
    }
    
    private function createTestReceipt($orderCode) {
        return [
            'code' => $orderCode,
            'folio' => date('Ymd') . '-0001',
            'customer_name' => 'Cliente de Prueba',
            'table_ref' => 'Mesa 1',
            'notes' => 'Pedido de prueba',
            'subtotal_clp' => 5000,
            'tax_clp' => 950,
            'total_clp' => 5000,
            'status' => 'PENDING',
            'created_at' => date('Y-m-d H:i:s'),
            'payment_method' => 'EFECTIVO',
            'items' => [
                [
                    'product_name' => 'Producto de Prueba',
                    'quantity' => 2,
                    'unit_price' => 2500,
                    'total_price' => 5000
                ]
            ]
        ];
    }

    public function orders() {
        if (isset($_SESSION['username'])) {
            // Solo administradores y cajeros pueden acceder a pedidos
            if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'ADMIN' && $_SESSION['user_role'] !== 'CASHIER')) {
                header('Location: ?action=kitchen');
                exit;
            }
            require 'views/orders.php';
        } else {
            header('Location: ?action=login');
        }
    }

    public function kitchen() {
        if (isset($_SESSION['username'])) {
            // Solo usuarios de cocina y administradores pueden acceder
            if (!isset($_SESSION['user_role']) || ($_SESSION['user_role'] !== 'KITCHEN' && $_SESSION['user_role'] !== 'ADMIN')) {
                header('Location: ?action=dashboard');
                exit;
            }
            require 'views/kitchen.php';
        } else {
            header('Location: ?action=login');
        }
    }

    private function getOrderByCode($orderCode) {
        $sql = "SELECT o.*, oi.name as product_name, oi.qty as quantity, oi.unit_price_clp as unit_price, oi.line_total_clp as total_price, p.method as payment_method
                FROM orders o 
                LEFT JOIN order_items oi ON o.id = oi.order_id 
                LEFT JOIN payments p ON o.id = p.order_id
                WHERE o.code = ? 
                ORDER BY oi.id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$orderCode]);
        $rows = $stmt->fetchAll();
        
        if (empty($rows)) return null;
        
        $order = $rows[0];
        $order['items'] = $rows;
        $order['order_code'] = $order['code']; // Para compatibilidad
        $order['subtotal'] = $order['subtotal_clp'];
        $order['tax'] = $order['tax_clp'];
        $order['total'] = $order['total_clp'];
        return $order;
    }

    public function logout() {
        session_destroy();
        header('Location: ?action=login');
    }
}
?>
