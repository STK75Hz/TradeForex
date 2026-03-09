<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM trades WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$user_id]);
$trades = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forex Trading - Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://s3.tradingview.com/tv.js"></script>
</head>

<body>
    <div class="header">
        <div class="user-info">
            👋 ยินดีต้อนรับ: <?php echo $_SESSION['username']; ?> |
            💰 เงินคงเหลือ: $<span id="balance"><?php echo number_format($user['balance'], 2); ?></span>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="wallet.php" class="btn-wallet">กระเป๋าเงิน</a>
            <a href="logout.php" class="btn-logout">ออกจากระบบ</a>
        </div>
    </div>

    <div class="container">
        <!-- กราฟ -->
        <div class="chart-container">
            <div class="symbol-selector">
                <select id="symbol-select">
                    <option value="EURUSD">EUR/USD</option>
                    <option value="GBPUSD">GBP/USD</option>
                    <option value="USDJPY">USD/JPY</option>
                    <option value="AUDUSD">AUD/USD</option>
                    <option value="USDCAD">USD/CAD</option>
                </select>
                <select id="timeframe-select">
                    <option value="1">1 นาที</option>
                    <option value="5">5 นาที</option>
                    <option value="15">15 นาที</option>
                    <option value="60">1 ชั่วโมง</option>
                </select>
            </div>
            <div id="tradingview-chart"></div>
        </div>

        <!-- Trading Panel (คู่เงินเลือกไม่ได้) -->
        <div class="trading-panel">
            <div class="current-price" id="current-price">
                ราคาปัจจุบัน: $1.18159
            </div>

            <div class="trade-form">
                <div class="form-group">
                    <label>คู่เงิน</label>
                    <select id="trade-symbol" disabled style="background: #253549; cursor: not-allowed; opacity: 0.8;">
                        <option value="EURUSD">EUR/USD</option>
                        <option value="GBPUSD">GBP/USD</option>
                        <option value="USDJPY">USD/JPY</option>
                        <option value="AUDUSD">AUD/USD</option>
                        <option value="USDCAD">USD/CAD</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>ขนาด Lot</label>
                    <select id="trade-volume">
                        <option value="0.01">0.01 (Micro)</option>
                        <option value="0.1">0.10 (Mini)</option>
                        <option value="1.0">1.00 (Standard)</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Stop Loss</label>
                    <input type="text" id="stop_loss" placeholder="0.00000" value="">
                    <small>ปล่อยว่างถ้าไม่ต้องการ</small>
                </div>

                <div class="form-group">
                    <label>Take Profit</label>
                    <input type="text" id="take_profit" placeholder="0.00000" value="">
                    <small>ปล่อยว่างถ้าไม่ต้องการ</small>
                </div>

                <div class="form-group">
                    <label>ราคาปัจจุบัน</label>
                    <input type="text" id="trade-price" readonly value="1.18159">
                </div>
            </div>
        </div>

        <!-- ปุ่ม BUY/SELL -->
        <div class="action-buttons">
            <button onclick="executeTrade('BUY')" class="btn-buy">ซื้อ (BUY)</button>
            <button onclick="executeTrade('SELL')" class="btn-sell">ขาย (SELL)</button>
        </div>

        <!-- ประวัติการเทรด -->
        <div class="history-panel">
            <h3>📜 ประวัติการเทรด</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>เวลา</th>
                            <th>คู่เงิน</th>
                            <th>ประเภท</th>
                            <th>ขนาด</th>
                            <th>ราคาเข้า</th>
                            <th>SL</th>
                            <th>TP</th>
                            <th>ราคาออก</th>
                            <th>กำไร/ขาดทุน</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trades as $trade): ?>
                            <tr>
                                <td><?php echo date('H:i:s', strtotime($trade['created_at'])); ?></td>
                                <td><?php echo $trade['symbol']; ?></td>
                                <td><span class="<?php echo strtolower($trade['trade_type']); ?>"><?php echo $trade['trade_type']; ?></span></td>
                                <td><?php echo $trade['volume']; ?></td>
                                <td><?php echo number_format($trade['entry_price'], 5); ?></td>
                                <td><?php echo $trade['stop_loss'] ? number_format($trade['stop_loss'], 5) : '-'; ?></td>
                                <td><?php echo $trade['take_profit'] ? number_format($trade['take_profit'], 5) : '-'; ?></td>
                                <td><?php echo $trade['exit_price'] ? number_format($trade['exit_price'], 5) : '-'; ?></td>
                                <td class="<?php
                                            if ($trade['status'] == 'CLOSED') {
                                                echo $trade['profit_loss'] >= 0 ? 'profit' : 'loss';
                                            }
                                            ?>">
                                    <?php
                                    if ($trade['status'] == 'CLOSED' && $trade['profit_loss'] !== null) {
                                        echo ($trade['profit_loss'] >= 0 ? '+' : '') . '$' . number_format($trade['profit_loss'], 2);
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td><span class="status-<?php echo strtolower($trade['status']); ?>"><?php echo $trade['status']; ?></span></td>
                                <td>
                                    <?php if ($trade['status'] == 'OPEN'): ?>
                                        <button onclick="closeTrade(<?php echo $trade['id']; ?>)" class="btn-close">🔚 ปิด</button>
                                    <?php else: ?>
                                        <span class="closed-text">ปิดแล้ว</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        // ราคาเริ่มต้นจาก TradingView
        let currentPrices = {
            EURUSD: 1.18159,
            GBPUSD: 1.26456,
            USDJPY: 148.234,
            AUDUSD: 0.71097,
            USDCAD: 1.34567
        };

        let tvWidget = null;

        function createTradingViewChart(symbol, timeframe) {
            const tvSymbols = {
                'EURUSD': 'FX:EURUSD',
                'GBPUSD': 'FX:GBPUSD',
                'USDJPY': 'FX:USDJPY',
                'AUDUSD': 'FX:AUDUSD',
                'USDCAD': 'FX:USDCAD'
            };

            if (tvWidget) tvWidget.remove();

            tvWidget = new TradingView.widget({
                "autosize": true,
                "symbol": tvSymbols[symbol],
                "interval": timeframe,
                "timezone": "Asia/Bangkok",
                "theme": "dark",
                "style": "1",
                "locale": "th",
                "container_id": "tradingview-chart",
                "studies": ["RSI@tv-basicstudies", "MACD@tv-basicstudies"]
            });
        }

        function updatePrice(symbol) {
            if (currentPrices[symbol]) {
                $('#trade-price').val(currentPrices[symbol].toFixed(5));
                $('#current-price').html(`ราคาปัจจุบัน: $${currentPrices[symbol].toFixed(5)}`);
            }
        }

        $(document).ready(function() {
            // สร้างกราฟเริ่มต้น
            createTradingViewChart('EURUSD', '1');

            // โหลดราคาครั้งแรก
            $.ajax({
                url: 'assets/ajax/get_price_data.php',
                success: function(data) {
                    currentPrices = JSON.parse(data);
                    updatePrice($('#symbol-select').val());
                }
            });

            // เมื่อเปลี่ยนคู่เงินในกราฟเท่านั้น
            $('#symbol-select').on('change', function() {
                const symbol = $(this).val();
                const timeframe = $('#timeframe-select').val();

                // เปลี่ยนกราฟ
                createTradingViewChart(symbol, timeframe);

                // อัพเดทช่องเทรดให้ตรงกับกราฟ (ผู้ใช้เปลี่ยนไม่ได้)
                $('#trade-symbol').val(symbol);

                // อัพเดทราคา
                updatePrice(symbol);
            });

            // เมื่อเปลี่ยน timeframe
            $('#timeframe-select').on('change', function() {
                const symbol = $('#symbol-select').val();
                createTradingViewChart(symbol, $(this).val());
            });

            // ป้องกันไม่ให้ผู้ใช้กดเลือกที่ช่องเทรด (เผื่อไว้)
            $('#trade-symbol').on('mousedown keydown', function(e) {
                e.preventDefault();
                return false;
            });
        });

        function executeTrade(type) {
            const data = {
                symbol: $('#trade-symbol').val(), // ใช้ค่าที่เปลี่ยนตามกราฟ
                type: type,
                volume: $('#trade-volume').val(),
                price: currentPrices[$('#trade-symbol').val()],
                stop_loss: $('#stop_loss').val(),
                take_profit: $('#take_profit').val()
            };

            if (!data.price) {
                alert('⚠️ กรุณารอให้โหลดราคาก่อน');
                return;
            }

            $.post('assets/ajax/execute_trade.php', data, function(response) {
                const result = JSON.parse(response);
                if (result.success) {
                    alert('✅ เทรดสำเร็จ!');
                    location.reload();
                } else {
                    alert('❌ เกิดข้อผิดพลาด: ' + result.message);
                }
            });
        }

        function closeTrade(tradeId) {
            if (!confirm('🔔 ต้องการปิดออเดอร์นี้ใช่หรือไม่?')) return;

            $.post('assets/ajax/close_trade.php', {
                trade_id: tradeId
            }, function(response) {
                const result = JSON.parse(response);
                if (result.success) {
                    const pl = result.profit_loss;
                    alert(`✅ ปิดออเดอร์สำเร็จ!\n💰 กำไร/ขาดทุน: ${pl >= 0 ? '+' : ''}$${pl.toFixed(2)}`);
                    location.reload();
                } else {
                    alert('❌ เกิดข้อผิดพลาด: ' + result.message);
                }
            });
        }

        // อัพเดทราคาทุก 2 วินาที
        setInterval(function() {
            $.get('assets/ajax/get_price_data.php', function(data) {
                currentPrices = JSON.parse(data);
                updatePrice($('#trade-symbol').val());
            });
        }, 2000);

        // ตรวจสอบ SL/TP ทุก 5 วินาที
        setInterval(function() {
            $.get('assets/ajax/check_sl_tp.php', function(response) {
                const result = JSON.parse(response);
                if (result.closed_trades > 0) location.reload();
            });
        }, 5000);
    </script>
</body>

</html>