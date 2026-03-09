<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'กรุณาเข้าสู่ระบบ']);
    exit();
}

$user_id = $_SESSION['user_id'];
$trade_id = $_POST['trade_id'] ?? 0;

// ตรวจสอบว่าได้รับ trade_id หรือไม่
if (!$trade_id) {
    echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสออเดอร์']);
    exit();
}

try {
    $pdo->beginTransaction();

    // ดึงข้อมูลออเดอร์
    $stmt = $pdo->prepare("SELECT * FROM trades WHERE id = ? AND user_id = ? AND status = 'OPEN'");
    $stmt->execute([$trade_id, $user_id]);
    $trade = $stmt->fetch();

    if (!$trade) {
        throw new Exception('ไม่พบออเดอร์ที่เปิดอยู่');
    }

    // ราคาปัจจุบันจาก TradingView
    $current_prices = [
        'EURUSD' => 1.18159,
        'GBPUSD' => 1.26456,
        'USDJPY' => 148.234,
        'AUDUSD' => 0.71097,
        'USDCAD' => 1.34567
    ];

    // ตรวจสอบว่าราคามีไหม
    if (!isset($current_prices[$trade['symbol']])) {
        throw new Exception('ไม่พบราคาสำหรับสัญลักษณ์นี้');
    }

    $base_price = $current_prices[$trade['symbol']];

    // เพิ่มความผันผวนเล็กน้อย
    if ($trade['symbol'] == 'USDJPY') {
        $current_price = $base_price + (mt_rand(-3, 3) / 1000);
    } else {
        $current_price = $base_price + (mt_rand(-2, 2) / 10000);
    }

    // คำนวณกำไร/ขาดทุน
    $pip_value = 100000 * $trade['volume'];
    if ($trade['trade_type'] == 'BUY') {
        $profit_loss = ($current_price - $trade['entry_price']) * $pip_value;
    } else {
        $profit_loss = ($trade['entry_price'] - $current_price) * $pip_value;
    }

    // อัพเดทออเดอร์
    $stmt = $pdo->prepare("
        UPDATE trades 
        SET status = 'CLOSED', exit_price = ?, profit_loss = ?, closed_at = NOW() 
        WHERE id = ?
    ");
    $result = $stmt->execute([$current_price, $profit_loss, $trade_id]);

    if (!$result) {
        throw new Exception('ไม่สามารถอัพเดทออเดอร์ได้');
    }

    // คืนเงินหลักประกัน + กำไร
    $margin = $trade['volume'] * 1000;
    $return_amount = $margin + $profit_loss;

    $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
    $stmt->execute([$return_amount, $user_id]);

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'profit_loss' => $profit_loss,
        'exit_price' => $current_price,
        'message' => 'ปิดออเดอร์สำเร็จ'
    ]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
