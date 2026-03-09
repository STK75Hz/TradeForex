<?php
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $email = trim($_POST['email'] ?? '');

    $errors = [];

    if (strlen($username) < 3) {
        $errors[] = "ชื่อผู้ใช้ต้องมีอย่างน้อย 3 ตัวอักษร";
    }

    if (strlen($password) < 4) {
        $errors[] = "รหัสผ่านต้องมีอย่างน้อย 4 ตัวอักษร";
    }

    if ($password != $confirm_password) {
        $errors[] = "รหัสผ่านไม่ตรงกัน";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "อีเมลไม่ถูกต้อง";
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $errors[] = "ชื่อผู้ใช้นี้มีคนใช้แล้ว";
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "อีเมลนี้มีคนใช้แล้ว";
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("INSERT INTO users (username, password, email, balance) VALUES (?, ?, ?, 10000.00)");
        if ($stmt->execute([$username, $password, $email])) {
            header('Location: index.php?register=success');
            exit();
        } else {
            $errors[] = "เกิดข้อผิดพลาด กรุณาลองใหม่";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก - Forex Trading</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <div class="login-container">
        <h2>สมัครสมาชิก</h2>

        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label>ชื่อผู้ใช้:</label>
                <input type="text" name="username" required>
            </div>
            <div class="form-group">
                <label>อีเมล:</label>
                <input type="email" name="email" required>
            </div>
            <div class="form-group">
                <label>รหัสผ่าน:</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group">
                <label>ยืนยันรหัสผ่าน:</label>
                <input type="password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn-login">สมัครสมาชิก</button>
        </form>

        <p class="demo-accounts">
            <a href="index.php">มีบัญชีอยู่แล้ว? เข้าสู่ระบบ</a>
        </p>
    </div>
</body>

</html>