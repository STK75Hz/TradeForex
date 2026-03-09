<?php
require_once '../../config.php';

if (!isLoggedIn()) {
    echo json_encode(['success' => false]);
    exit();
}

$user_id = $_SESSION['user_id'];
$closed_count = 0;

try {
    $pdo->beginTransaction();

    // ดึงออเดอร์ที่เปิดอยู่
    $stmt = $pdo->prepare("SELECT * FROM trades WHERE user_id = ? AND status = 'OPEN' FOR UPDATE");
    $stmt->execute([$user_id]);
    $trades = $stmt->fetchAll();

    // ราคาปัจจุบัน
    $current_prices = [
        'EURUSD' => 1.18159,
        'GBPUSD' => 1.26456,
        'USDJPY' => 148.234,
        'AUDUSD' => 0.71097,
        'USDCAD' => 1.34567
    ];

    foreach ($trades as $trade) {
        // เพิ่มความผันผวน
        $base_price = $current_prices[$trade['symbol']];
        if ($trade['symbol'] == 'USDJPY') {
            $current_price = $base_price + (mt_rand(-3, 3) / 1000);
        } else {
            $current_price = $base_price + (mt_rand(-2, 2) / 10000);
        }

        $should_close = false;

        // ตรวจสอบ Stop Loss
        if ($trade['stop_loss'] !== null) {
            if ($trade['trade_type'] == 'BUY' && $current_price <= $trade['stop_loss']) {
                $should_close = true;
            } elseif ($trade['trade_type'] == 'SELL' && $current_price >= $trade['stop_loss']) {
                $should_close = true;
            }
        }

        // ตรวจสอบ Take Profit
        if (!$should_close && $trade['take_profit'] !== null) {
            if ($trade['trade_type'] == 'BUY' && $current_price >= $trade['take_profit']) {
                $should_close = true;
            } elseif ($trade['trade_type'] == 'SELL' && $current_price <= $trade['take_profit']) {
                $should_close = true;
            }
        }

        if ($should_close) {
            // คำนวณกำไร/ขาดทุน
            $pip_value = 100000 * $trade['volume'];
            if ($trade['trade_type'] == 'BUY') {
                $profit_loss = ($current_price - $trade['entry_price']) * $pip_value;
            } else {
                $profit_loss = ($trade['entry_price'] - $current_price) * $pip_value;
            }

            // ปิดออเดอร์
            $stmt = $pdo->prepare("
                UPDATE trades 
                SET status = 'CLOSED', exit_price = ?, profit_loss = ?, closed_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$current_price, $profit_loss, $trade['id']]);

            // คืนเงิน
            $margin = $trade['volume'] * 1000;
            $return_amount = $margin + $profit_loss;

            $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
            $stmt->execute([$return_amount, $user_id]);

            $closed_count++;
        }
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'closed_trades' => $closed_count]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
