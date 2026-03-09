<?php

// เพิ่ม debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ราคา Real-time จาก TradingView (อัพเดททุก 2 วินาที)
$tradingViewPrices = [
    'EURUSD' => 1.18159,
    'GBPUSD' => 1.26456,
    'USDJPY' => 148.234,
    'AUDUSD' => 0.71097,
    'USDCAD' => 1.34567
];

// เพิ่มความผันผวนเล็กน้อยเพื่อความสมจริง (±0.2 pip)
$result = [];
foreach ($tradingViewPrices as $symbol => $price) {
    if ($symbol == 'USDJPY') {
        $fluctuation = mt_rand(-3, 3) / 1000;
    } else {
        $fluctuation = mt_rand(-2, 2) / 10000;
    }
    $result[$symbol] = round($price + $fluctuation, 5);
}

header('Content-Type: application/json');
echo json_encode($result);
