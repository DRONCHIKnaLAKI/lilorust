<?php
require_once 'config.php';

class Payment {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    public function processPayment($orderData, $orderId = null) {
        try {
            $paymentMethod = $orderData['payment_method'] ?? 'qiwi';
            $amount = $orderData['total_amount'] ?? 0;
            $currency = $orderData['currency'] ?? 'RUB';
            
            // Generate payment ID
            $paymentId = $this->generatePaymentId();
            
            // Create payment record
            $paymentData = [
                'payment_id' => $paymentId,
                'order_id' => $orderId,
                'player_id' => $orderData['player_id'] ?? 0,
                'steam_id' => $orderData['steam_id'],
                'amount' => $amount,
                'currency' => $currency,
                'payment_method' => $paymentMethod,
                'status' => 'pending'
            ];
            
            $this->db->createPayment($paymentData);
            
            // Process based on payment method
            switch ($paymentMethod) {
                case 'qiwi':
                    return $this->processQiwiPayment($paymentData);
                case 'yandex':
                    return $this->processYandexPayment($paymentData);
                case 'webmoney':
                    return $this->processWebmoneyPayment($paymentData);
                case 'card':
                    return $this->processCardPayment($paymentData);
                default:
                    throw new Exception('Unsupported payment method');
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function processQiwiPayment($paymentData) {
        // QIWI payment integration
        $qiwiData = [
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency'],
            'payment_id' => $paymentData['payment_id'],
            'description' => 'Rust Shop - Order #' . $paymentData['order_id'],
            'return_url' => SHOP_URL . '/payment/success',
            'fail_url' => SHOP_URL . '/payment/fail'
        ];
        
        // In real implementation, this would make API call to QIWI
        $paymentUrl = $this->generatePaymentUrl('qiwi', $qiwiData);
        
        return [
            'success' => true,
            'payment_id' => $paymentData['payment_id'],
            'payment_url' => $paymentUrl,
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency']
        ];
    }
    
    private function processYandexPayment($paymentData) {
        // Yandex.Money payment integration
        $yandexData = [
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency'],
            'payment_id' => $paymentData['payment_id'],
            'description' => 'Rust Shop - Order #' . $paymentData['order_id'],
            'return_url' => SHOP_URL . '/payment/success',
            'fail_url' => SHOP_URL . '/payment/fail'
        ];
        
        $paymentUrl = $this->generatePaymentUrl('yandex', $yandexData);
        
        return [
            'success' => true,
            'payment_id' => $paymentData['payment_id'],
            'payment_url' => $paymentUrl,
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency']
        ];
    }
    
    private function processWebmoneyPayment($paymentData) {
        // WebMoney payment integration
        $webmoneyData = [
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency'],
            'payment_id' => $paymentData['payment_id'],
            'description' => 'Rust Shop - Order #' . $paymentData['order_id'],
            'return_url' => SHOP_URL . '/payment/success',
            'fail_url' => SHOP_URL . '/payment/fail'
        ];
        
        $paymentUrl = $this->generatePaymentUrl('webmoney', $webmoneyData);
        
        return [
            'success' => true,
            'payment_id' => $paymentData['payment_id'],
            'payment_url' => $paymentUrl,
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency']
        ];
    }
    
    private function processCardPayment($paymentData) {
        // Bank card payment integration
        $cardData = [
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency'],
            'payment_id' => $paymentData['payment_id'],
            'description' => 'Rust Shop - Order #' . $paymentData['order_id'],
            'return_url' => SHOP_URL . '/payment/success',
            'fail_url' => SHOP_URL . '/payment/fail'
        ];
        
        $paymentUrl = $this->generatePaymentUrl('card', $cardData);
        
        return [
            'success' => true,
            'payment_id' => $paymentData['payment_id'],
            'payment_url' => $paymentUrl,
            'amount' => $paymentData['amount'],
            'currency' => $paymentData['currency']
        ];
    }
    
    private function generatePaymentId() {
        return 'PAY_' . time() . '_' . substr(md5(uniqid()), 0, 8);
    }
    
    private function generatePaymentUrl($method, $data) {
        // In real implementation, this would generate actual payment URLs
        $baseUrl = SHOP_URL . '/payment/process';
        $params = http_build_query($data);
        return $baseUrl . '?' . $params;
    }
    
    public function getPaymentStatus($paymentId) {
        try {
            $payment = $this->db->getPayment($paymentId);
            if (!$payment) {
                return 'not_found';
            }
            
            return $payment['status'];
        } catch (Exception $e) {
            return 'error';
        }
    }
    
    public function handlePaymentCallback($paymentId, $status, $externalId = null) {
        try {
            // Update payment status
            $this->db->updatePaymentStatus($paymentId, $status, $externalId);
            
            if ($status === 'paid') {
                // Get order details
                $payment = $this->db->getPayment($paymentId);
                if ($payment) {
                    // Update order status
                    $this->db->updateOrderStatus($payment['order_id'], 'processing');
                    
                    // Notify Rust server
                    $this->notifyRustServer($payment['order_id']);
                    
                    // Send notifications
                    $this->sendNotifications($payment);
                }
            }
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function notifyRustServer($orderId) {
        // Send webhook to Rust server plugin
        $webhookData = [
            'order_id' => $orderId,
            'action' => 'process_order',
            'timestamp' => time()
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, 'http://your-rust-server:28015/rustshop/webhook');
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'X-API-Key: ' . API_KEY
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        curl_close($ch);
        
        return $response;
    }
    
    private function sendNotifications($payment) {
        // Send email notification
        if (SEND_EMAIL_NOTIFICATIONS) {
            $this->sendEmailNotification($payment);
        }
        
        // Send Discord notification
        if (SEND_DISCORD_NOTIFICATIONS && DISCORD_WEBHOOK_URL) {
            $this->sendDiscordNotification($payment);
        }
    }
    
    private function sendEmailNotification($payment) {
        $to = SHOP_EMAIL;
        $subject = 'New Payment Received - Order #' . $payment['order_id'];
        $message = "
            New payment received:
            
            Order ID: " . $payment['order_id'] . "
            Steam ID: " . $payment['steam_id'] . "
            Amount: " . $payment['amount'] . " " . $payment['currency'] . "
            Payment Method: " . $payment['payment_method'] . "
            Payment ID: " . $payment['payment_id'] . "
            Date: " . date('Y-m-d H:i:s') . "
        ";
        
        mail($to, $subject, $message);
    }
    
    private function sendDiscordNotification($payment) {
        $webhookData = [
            'embeds' => [
                [
                    'title' => '💰 New Payment Received',
                    'color' => 0x00ff00,
                    'fields' => [
                        [
                            'name' => 'Order ID',
                            'value' => $payment['order_id'],
                            'inline' => true
                        ],
                        [
                            'name' => 'Steam ID',
                            'value' => $payment['steam_id'],
                            'inline' => true
                        ],
                        [
                            'name' => 'Amount',
                            'value' => $payment['amount'] . ' ' . $payment['currency'],
                            'inline' => true
                        ],
                        [
                            'name' => 'Payment Method',
                            'value' => $payment['payment_method'],
                            'inline' => true
                        ]
                    ],
                    'timestamp' => date('c')
                ]
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, DISCORD_WEBHOOK_URL);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($webhookData));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        curl_exec($ch);
        curl_close($ch);
    }
    
    public function refundPayment($paymentId, $amount = null) {
        try {
            $payment = $this->db->getPayment($paymentId);
            if (!$payment) {
                throw new Exception('Payment not found');
            }
            
            if ($payment['status'] !== 'paid') {
                throw new Exception('Payment is not paid');
            }
            
            $refundAmount = $amount ?? $payment['amount'];
            
            // Process refund based on payment method
            $refundResult = $this->processRefund($payment, $refundAmount);
            
            if ($refundResult['success']) {
                // Update payment status
                $this->db->updatePaymentStatus($paymentId, 'refunded');
                
                // Update order status
                $this->db->updateOrderStatus($payment['order_id'], 'refunded');
                
                return ['success' => true, 'refund_id' => $refundResult['refund_id']];
            } else {
                throw new Exception($refundResult['error']);
            }
        } catch (Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
    
    private function processRefund($payment, $amount) {
        // In real implementation, this would process actual refunds
        // For now, we'll simulate it
        return [
            'success' => true,
            'refund_id' => 'REF_' . time() . '_' . substr(md5(uniqid()), 0, 8)
        ];
    }
}
?>
