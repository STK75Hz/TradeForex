-- ลบตารางเดิมถ้ามี
DROP TABLE IF EXISTS transactions;
DROP TABLE IF EXISTS trades;
DROP TABLE IF EXISTS users;

-- สร้างตาราง users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100),
    balance DECIMAL(15,2) DEFAULT 10000.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- สร้างตาราง trades พร้อม SL/TP
CREATE TABLE trades (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    symbol VARCHAR(20) NOT NULL,
    trade_type ENUM('BUY','SELL') NOT NULL,
    volume DECIMAL(10,2) NOT NULL,
    entry_price DECIMAL(15,5) NOT NULL,
    stop_loss DECIMAL(15,5) NULL,
    take_profit DECIMAL(15,5) NULL,
    exit_price DECIMAL(15,5),
    profit_loss DECIMAL(15,2),
    status ENUM('OPEN','CLOSED') DEFAULT 'OPEN',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    closed_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- สร้างตาราง transactions
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('DEPOSIT','WITHDRAW') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('PENDING','COMPLETED','CANCELLED') DEFAULT 'PENDING',
    payment_method VARCHAR(50),
    transaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_date TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- เพิ่มข้อมูลตัวอย่าง
INSERT INTO users (username, password, email, balance) VALUES 
('demo1', '1234', 'demo1@email.com', 10000.00),
('demo2', '1234', 'demo2@email.com', 10000.00);

-- เพิ่มข้อมูลการเทรดตัวอย่าง
INSERT INTO trades (user_id, symbol, trade_type, volume, entry_price, status) VALUES
(1, 'EURUSD', 'BUY', 0.1, 1.18159, 'OPEN'),
(1, 'GBPUSD', 'SELL', 0.2, 1.26456, 'OPEN'),
(2, 'USDJPY', 'BUY', 0.5, 148.234, 'CLOSED');