<?php
require_once '../../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

$user_id = $_SESSION['user_id'];
$symbol = $_POST['symbol'] ?? '';
$type = $_POST['type'] ?? '';
$volume = floatval($_POST['volume'] ?? 0);
$price = floatval($_POST['price'] ?? 0);
$stop_loss = isset($_POST['stop_loss']) && $_POST['stop_loss'] !== '' ? floatval($_POST['stop_loss']) : null;
$take_profit = isset($_POST['take_profit']) && $_POST['take_profit'] !== '' ? floatval($_POST['take_profit']) : null;

try {
    $pdo->beginTransaction();

    // ตรวจสอบเงินคงเหลือ
    $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = ? FOR UPDATE");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch();

    $margin = $volume * 1000; // $1000 ต่อ 1 lot

    if ($user['balance'] < $margin) {
        throw new Exception('เงินไม่พอสำหรับการวางหลักประกัน');
    }

    // ตรวจสอบความถูกต้องของ SL/TP
    if ($stop_loss !== null) {
        if ($type == 'BUY' && $stop_loss >= $price) {
            throw new Exception('Stop Loss สำหรับ BUY ต้องต่ำกว่าราคาปัจจุบัน');
        }
        if ($type == 'SELL' && $stop_loss <= $price) {
            throw new Exception('Stop Loss สำหรับ SELL ต้องสูงกว่าราคาปัจจุบัน');
        }
    }

    if ($take_profit !== null) {
        if ($type == 'BUY' && $take_profit <= $price) {
            throw new Exception('Take Profit สำหรับ BUY ต้องสูงกว่าราคาปัจจุบัน');
        }
        if ($type == 'SELL' && $take_profit >= $price) {
            throw new Exception('Take Profit สำหรับ SELL ต้องต่ำกว่าราคาปัจจุบัน');
        }
    }

    // บันทึกการเทรด
    $stmt = $pdo->prepare("
        INSERT INTO trades (user_id, symbol, trade_type, volume, entry_price, stop_loss, take_profit, status) 
        VALUES (?, ?, ?, ?, ?, ?, ?, 'OPEN')
    ");
    $stmt->execute([$user_id, $symbol, $type, $volume, $price, $stop_loss, $take_profit]);

    // หักเงิน
    $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
    $stmt->execute([$margin, $user_id]);

    $pdo->commit();

    echo json_encode(['success' => true, 'trade_id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
