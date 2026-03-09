<?php
require_once 'config.php';
redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC");
$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $amount = floatval($_POST['amount'] ?? 0);

    if ($amount <= 0) {
        $error = "❌ กรุณาระบุจำนวนเงินที่ถูกต้อง";
    } elseif ($action == 'WITHDRAW' && $amount > $user['balance']) {
        $error = "❌ เงินไม่พอสำหรับการถอน";
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("INSERT INTO transactions (user_id, type, amount, status) VALUES (?, ?, ?, 'COMPLETED')");
            $stmt->execute([$user_id, $action, $amount]);

            if ($action == 'DEPOSIT') {
                $stmt = $pdo->prepare("UPDATE users SET balance = balance + ? WHERE id = ?");
                $stmt->execute([$amount, $user_id]);
                $success = "✅ ฝากเงินจำนวน $" . number_format($amount, 2) . " สำเร็จ";
            } else {
                $stmt = $pdo->prepare("UPDATE users SET balance = balance - ? WHERE id = ?");
                $stmt->execute([$amount, $user_id]);
                $success = "✅ ถอนเงินจำนวน $" . number_format($amount, 2) . " สำเร็จ";
            }

            $pdo->commit();

            // รีเฟรชข้อมูล
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user = $stmt->fetch();

            $stmt = $pdo->prepare("SELECT * FROM transactions WHERE user_id = ? ORDER BY transaction_date DESC");
            $stmt->execute([$user_id]);
            $transactions = $stmt->fetchAll();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "❌ เกิดข้อผิดพลาด: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>กระเป๋าเงิน - Forex Trading</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="header">
        <div class="user-info">
            👋 ยินดีต้อนรับ, <?php echo $_SESSION['username']; ?> |
            💰 เงินคงเหลือ: $<?php echo number_format($user['balance'], 2); ?>
        </div>
        <div style="display: flex; gap: 10px;">
            <a href="dashboard.php" class="btn-back">กลับสู่การเทรด</a>
            <a href="logout.php" class="btn-logout">ออกจากระบบ</a>
        </div>
    </div>

    <div class="container" style="grid-template-columns: 1fr;">
        <!-- ฟอร์มฝาก/ถอน -->
        <div class="trading-panel" style="grid-column: 1 / -1; min-height: auto;">
            <h3>ธุรกรรมทางการเงิน</h3>

            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                <!-- ฝากเงิน -->
                <div class="wallet-card deposit">
                    <h4>📥 ฝากเงิน</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="DEPOSIT">
                        <div class="form-group">
                            <label>จำนวนเงิน (USD):</label>
                            <input type="number" name="amount" step="0.01" min="10" placeholder="0" required>
                        </div>
                        <button type="submit" class="btn-deposit">ฝากเงิน</button>
                    </form>
                </div>

                <!-- ถอนเงิน -->
                <div class="wallet-card withdraw">
                    <h4>📤 ถอนเงิน</h4>
                    <form method="POST">
                        <input type="hidden" name="action" value="WITHDRAW">
                        <div class="form-group">
                            <label>จำนวนเงิน (USD):</label>
                            <input type="number" name="amount" step="0.01" min="10" max="<?php echo $user['balance']; ?>" placeholder="0" required>
                        </div>
                        <button type="submit" class="btn-withdraw">ถอนเงิน</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- ประวัติธุรกรรม -->
        <div class="history-panel" style="margin-top: 0;">
            <h3>📜 ประวัติธุรกรรม</h3>
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>วันที่</th>
                            <th>ประเภท</th>
                            <th>จำนวนเงิน</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $trans): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($trans['transaction_date'])); ?></td>
                                <td>
                                    <span class="<?php echo $trans['type'] == 'DEPOSIT' ? 'buy' : 'sell'; ?>">
                                        <?php echo $trans['type'] == 'DEPOSIT' ? 'ฝาก' : 'ถอน'; ?>
                                    </span>
                                </td>
                                <td class="<?php echo $trans['type'] == 'DEPOSIT' ? 'profit' : 'loss'; ?>">
                                    <?php echo ($trans['type'] == 'DEPOSIT' ? '+' : '-'); ?>$<?php echo number_format($trans['amount'], 2); ?>
                                </td>
                                <td>
                                    <span class="status-completed">สำเร็จ</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="4" style="text-align: center; padding: 30px; color: #6A7A94;">
                                    📭 ยังไม่มีประวัติธุรกรรม
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>

</html>