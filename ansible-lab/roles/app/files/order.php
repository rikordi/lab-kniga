<?php
// order.php — приём заказа: запись в базу, не в файл (гл. 6)
$db = require __DIR__ . '/db.php';
$item = filter_input(INPUT_POST, 'item', FILTER_VALIDATE_INT);
if (!$item) { http_response_code(400); exit("Плохой заказ"); }

$find = $db->prepare('SELECT id, price FROM items WHERE id = ?');
$find->execute([$item]);
$row = $find->fetch();
if (!$row) { http_response_code(400); exit("Плохой заказ"); }

$put = $db->prepare('INSERT INTO orders (item_id, price, node) VALUES (?, ?, ?)');
$put->execute([$row['id'], $row['price'], gethostname()]);

header('Content-Type: text/html; charset=utf-8');
echo "<h1>Заказ принят</h1><p>Номер: " . $db->lastInsertId() . "</p>";
