<?php
date_default_timezone_set('Asia/Bangkok');

$host = 'localhost';
$db   = 'shop_db';
$user = 'root';
$pass = ''; // ค่าเริ่มต้นของ XAMPP มักไม่มีรหัสผ่าน
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('เชื่อมต่อฐานข้อมูลไม่สำเร็จ กรุณาตรวจสอบการตั้งค่า MySQL และ database.sql');
}

$prices = [49, 39, 29, 25];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['price'])) {
    $price = (int)$_POST['price'];

    if (in_array($price, $prices, true)) {
        $category = ($price === 25) ? 'น้ำ' : 'ทอด';
        $stmt = $pdo->prepare('INSERT INTO sales (price, category, sale_date) VALUES (?, ?, CURDATE())');
        $stmt->execute([$price, $category]);
        $message = 'บันทึกการขายเรียบร้อยแล้ว';
    } else {
        $message = 'ราคาสินค้าไม่ถูกต้อง';
    }
}

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT category, COUNT(*) AS sale_count, SUM(price) AS income
                       FROM sales WHERE sale_date = ? GROUP BY category");
$stmt->execute([$today]);
$summary = ['ทอด' => ['count' => 0, 'income' => 0], 'น้ำ' => ['count' => 0, 'income' => 0]];
foreach ($stmt->fetchAll() as $row) {
    $summary[$row['category']] = [
        'count' => (int)$row['sale_count'],
        'income' => (float)$row['income']
    ];
}
$totalIncome = $summary['ทอด']['income'] + $summary['น้ำ']['income'];

$stmt = $pdo->prepare('SELECT sale_id, price, category, created_at FROM sales WHERE sale_date = ? ORDER BY sale_id DESC');
$stmt->execute([$today]);
$sales = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ระบบบันทึกยอดขายร้านค้า</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">
    <header>
        <h1>ระบบบันทึกยอดขายร้านค้า</h1>
        <p>วันที่ <?= htmlspecialchars(date('d/m/Y')) ?></p>
    </header>

    <?php if ($message): ?>
        <div class="message"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <section class="card">
        <h2>บันทึกการขาย</h2>
        <p>เลือกสินค้าที่ขาย 1 ครั้ง แล้วกดบันทึก</p>
        <form method="post">
            <label for="price">ราคาสินค้า</label>
            <select name="price" id="price" required>
                <option value="">-- เลือกราคา --</option>
                <?php foreach ($prices as $p): ?>
                    <option value="<?= $p ?>"><?= $p ?> บาท (<?= $p === 25 ? 'น้ำ' : 'ทอด' ?>)</option>
                <?php endforeach; ?>
            </select>
            <button type="submit">บันทึกการขาย</button>
        </form>
    </section>

    <section class="card">
        <h2>สรุปยอดขายวันนี้</h2>
        <div class="summary">
            <div class="box">
                <h3>ประเภททอด</h3>
                <p>ขาย <?= $summary['ทอด']['count'] ?> ครั้ง</p>
                <strong><?= number_format($summary['ทอด']['income'], 2) ?> บาท</strong>
            </div>
            <div class="box">
                <h3>ประเภทน้ำ</h3>
                <p>ขาย <?= $summary['น้ำ']['count'] ?> ครั้ง</p>
                <strong><?= number_format($summary['น้ำ']['income'], 2) ?> บาท</strong>
            </div>
        </div>
        <h2 class="total">รายได้รวมวันนี้: <?= number_format($totalIncome, 2) ?> บาท</h2>
    </section>

    <section class="card">
        <h2>รายการขายวันนี้</h2>
        <?php if (!$sales): ?>
            <p>วันนี้ยังไม่มีรายการขาย</p>
        <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>ลำดับ</th><th>ราคา</th><th>ประเภท</th><th>เวลาขาย</th></tr></thead>
                <tbody>
                <?php foreach ($sales as $sale): ?>
                    <tr>
                        <td><?= (int)$sale['sale_id'] ?></td>
                        <td><?= number_format((float)$sale['price'], 2) ?> บาท</td>
                        <td><?= htmlspecialchars($sale['category']) ?></td>
                        <td><?= htmlspecialchars(date('H:i:s', strtotime($sale['created_at']))) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </section>
</div>
</body>
</html>
