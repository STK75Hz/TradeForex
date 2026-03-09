<?php
// ใช้ API ฟรีหลายตัวเผื่อกัน

function getPriceFromAlphaVantage($symbol)
{
    // สมัคร API Key ฟรีที่ https://www.alphavantage.co/support/#api-key
    $apiKey = 'demo'; // เปลี่ยนเป็น API Key จริง

    $from = substr($symbol, 0, 3);
    $to = substr($symbol, 3);

    $url = "https://www.alphavantage.co/query?function=CURRENCY_EXCHANGE_RATE&from_currency={$from}&to_currency={$to}&apikey={$apiKey}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['Realtime Currency Exchange Rate']['5. Exchange Rate'])) {
        return floatval($data['Realtime Currency Exchange Rate']['5. Exchange Rate']);
    }

    return null;
}

function getPriceFromExchangeRateAPI($symbol)
{
    // API ฟรีจาก exchangerate-api.com
    $from = substr($symbol, 0, 3);
    $to = substr($symbol, 3);

    $url = "https://api.exchangerate-api.com/v4/latest/{$from}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['rates'][$to])) {
        return floatval($data['rates'][$to]);
    }

    return null;
}

function getPriceFromFrankfurter($symbol)
{
    // API ฟรีจาก frankfurter.app
    $from = substr($symbol, 0, 3);
    $to = substr($symbol, 3);

    $url = "https://api.frankfurter.app/latest?from={$from}&to={$to}";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['rates'][$to])) {
        return floatval($data['rates'][$to]);
    }

    return null;
}

// ค่าตกหลังเมื่อ API ทั้งหมดล้มเหลว
function getFallbackPrice($symbol)
{
    $prices = [
        'EURUSD' => 1.18159,
        'GBPUSD' => 1.26456,
        'USDJPY' => 148.234,
        'AUDUSD' => 0.71097,
        'USDCAD' => 1.34567
    ];
    return $prices[$symbol];
}

// เรียกใช้งาน
$symbol = $_GET['symbol'] ?? 'AUDUSD';
$price = null;

// ลองเรียก API ทีละตัว
$price = getPriceFromAlphaVantage($symbol);
if (!$price) $price = getPriceFromExchangeRateAPI($symbol);
if (!$price) $price = getPriceFromFrankfurter($symbol);
if (!$price) $price = getFallbackPrice($symbol);

header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'symbol' => $symbol,
    'price' => $price,
    'timestamp' => time()
]);
