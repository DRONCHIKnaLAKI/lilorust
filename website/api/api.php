<?php
require_once 'config.php';
require_once 'database.php';
require_once 'auth.php';
require_once 'payment.php';

class RustShopAPI {
    private $db;
    private $auth;
    private $payment;
    
    public function __construct() {
        $this->db = new Database();
        $this->auth = new Auth();
        $this->payment = new Payment();
    }
    
    public function handleRequest() {
        $method = $_SERVER['REQUEST_METHOD'];
        $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
        $path = str_replace('/api/', '', $path);
        
        // Verify API key
        if (!$this->verifyApiKey()) {
            $this->sendResponse(['error' => 'Invalid API key'], 401);
            return;
        }
        
        try {
            switch ($path) {
                case 'items':
                    $this->handleItems($method);
                    break;
                case 'orders':
                    $this->handleOrders($method);
                    break;
                case 'players':
                    $this->handlePlayers($method);
                    break;
                case 'payments':
                    $this->handlePayments($method);
                    break;
                case 'vip':
                    $this->handleVip($method);
                    break;
                case 'server':
                    $this->handleServer($method);
                    break;
                default:
                    $this->sendResponse(['error' => 'Endpoint not found'], 404);
            }
        } catch (Exception $e) {
            $this->sendResponse(['error' => $e->getMessage()], 500);
        }
    }
    
    private function verifyApiKey() {
        $headers = getallheaders();
        $apiKey = $headers['X-API-Key'] ?? $_GET['api_key'] ?? '';
        return $apiKey === API_KEY;
    }
    
    private function handleItems($method) {
        switch ($method) {
            case 'GET':
                $this->getItems();
                break;
            case 'POST':
                $this->createItem();
                break;
            case 'PUT':
                $this->updateItem();
                break;
            case 'DELETE':
                $this->deleteItem();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function getItems() {
        $category = $_GET['category'] ?? '';
        $search = $_GET['search'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        
        $items = $this->db->getItems($category, $search, $page, $limit);
        $total = $this->db->getItemsCount($category, $search);
        
        $this->sendResponse([
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    private function createItem() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['name', 'category', 'price', 'description'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                $this->sendResponse(['error' => "Missing required field: $field"], 400);
                return;
            }
        }
        
        $itemId = $this->db->createItem($data);
        $this->sendResponse(['id' => $itemId, 'message' => 'Item created successfully']);
    }
    
    private function handleOrders($method) {
        switch ($method) {
            case 'GET':
                $this->getOrders();
                break;
            case 'POST':
                $this->createOrder();
                break;
            case 'PUT':
                $this->updateOrder();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function getOrders() {
        $steamId = $_GET['steam_id'] ?? '';
        $status = $_GET['status'] ?? '';
        $page = (int)($_GET['page'] ?? 1);
        $limit = (int)($_GET['limit'] ?? 20);
        
        $orders = $this->db->getOrders($steamId, $status, $page, $limit);
        $total = $this->db->getOrdersCount($steamId, $status);
        
        $this->sendResponse([
            'orders' => $orders,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]);
    }
    
    private function createOrder() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['steam_id', 'items', 'total_amount'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                $this->sendResponse(['error' => "Missing required field: $field"], 400);
                return;
            }
        }
        
        // Validate items
        foreach ($data['items'] as $item) {
            if (!isset($item['id']) || !isset($item['quantity'])) {
                $this->sendResponse(['error' => 'Invalid item data'], 400);
                return;
            }
        }
        
        $orderId = $this->db->createOrder($data);
        
        // Process payment
        $paymentResult = $this->payment->processPayment($data, $orderId);
        
        if ($paymentResult['success']) {
            $this->sendResponse([
                'order_id' => $orderId,
                'payment_url' => $paymentResult['payment_url'],
                'message' => 'Order created successfully'
            ]);
        } else {
            $this->sendResponse(['error' => $paymentResult['error']], 400);
        }
    }
    
    private function updateOrder() {
        $data = json_decode(file_get_contents('php://input'), true);
        $orderId = $data['order_id'] ?? '';
        
        if (!$orderId) {
            $this->sendResponse(['error' => 'Order ID required'], 400);
            return;
        }
        
        $this->db->updateOrder($orderId, $data);
        $this->sendResponse(['message' => 'Order updated successfully']);
    }
    
    private function handlePlayers($method) {
        switch ($method) {
            case 'GET':
                $this->getPlayer();
                break;
            case 'POST':
                $this->createPlayer();
                break;
            case 'PUT':
                $this->updatePlayer();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function getPlayer() {
        $steamId = $_GET['steam_id'] ?? '';
        
        if (!$steamId) {
            $this->sendResponse(['error' => 'Steam ID required'], 400);
            return;
        }
        
        $player = $this->db->getPlayer($steamId);
        if (!$player) {
            $this->sendResponse(['error' => 'Player not found'], 404);
            return;
        }
        
        $this->sendResponse(['player' => $player]);
    }
    
    private function createPlayer() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['steam_id', 'display_name'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                $this->sendResponse(['error' => "Missing required field: $field"], 400);
                return;
            }
        }
        
        $playerId = $this->db->createPlayer($data);
        $this->sendResponse(['id' => $playerId, 'message' => 'Player created successfully']);
    }
    
    private function handlePayments($method) {
        switch ($method) {
            case 'POST':
                $this->processPayment();
                break;
            case 'GET':
                $this->getPaymentStatus();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function processPayment() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $result = $this->payment->processPayment($data);
        $this->sendResponse($result);
    }
    
    private function getPaymentStatus() {
        $paymentId = $_GET['payment_id'] ?? '';
        
        if (!$paymentId) {
            $this->sendResponse(['error' => 'Payment ID required'], 400);
            return;
        }
        
        $status = $this->payment->getPaymentStatus($paymentId);
        $this->sendResponse(['status' => $status]);
    }
    
    private function handleVip($method) {
        switch ($method) {
            case 'GET':
                $this->getVipStatus();
                break;
            case 'POST':
                $this->setVipStatus();
                break;
            case 'DELETE':
                $this->removeVipStatus();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function getVipStatus() {
        $steamId = $_GET['steam_id'] ?? '';
        
        if (!$steamId) {
            $this->sendResponse(['error' => 'Steam ID required'], 400);
            return;
        }
        
        $vip = $this->db->getVipStatus($steamId);
        $this->sendResponse(['vip' => $vip]);
    }
    
    private function setVipStatus() {
        $data = json_decode(file_get_contents('php://input'), true);
        
        $required = ['steam_id', 'vip_type', 'days'];
        foreach ($required as $field) {
            if (!isset($data[$field])) {
                $this->sendResponse(['error' => "Missing required field: $field"], 400);
                return;
            }
        }
        
        $this->db->setVipStatus($data);
        $this->sendResponse(['message' => 'VIP status set successfully']);
    }
    
    private function handleServer($method) {
        switch ($method) {
            case 'GET':
                $this->getServerInfo();
                break;
            default:
                $this->sendResponse(['error' => 'Method not allowed'], 405);
        }
    }
    
    private function getServerInfo() {
        // This would typically connect to your Rust server to get real-time info
        $serverInfo = [
            'name' => RUST_SERVER_NAME,
            'ip' => RUST_SERVER_IP,
            'online' => 86,
            'max_players' => 110,
            'map_size' => 3650,
            'mode' => 'PVP',
            'rates' => 'x2',
            'green_zone' => 32,
            'last_wipe' => '2024-09-18 17:00:00'
        ];
        
        $this->sendResponse(['server' => $serverInfo]);
    }
    
    private function sendResponse($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit();
    }
}

// Handle the request
$api = new RustShopAPI();
$api->handleRequest();
?>
