<?php
// order.php — приём заказа
$items = [1 => 450, 2 => 320, 3 => 890];
$item = filter_input(INPUT_POST, 'item', FILTER_VALIDATE_INT);
if (!$item || !isset($items[$item])) { http_response_code(400); exit("Плохой заказ"); }
$order = [
    'id'     => uniqid('o'),
    'item'   => $item,
    'price'  => $items[$item],
    'ts'     => date('c'),
    'node'   => gethostname(),
];
$fh = fopen('/var/lib/vitrina/orders.jsonl', 'a');
if (!$fh) { http_response_code(500); exit("Не пишется"); }
flock($fh, LOCK_EX);          // очередь записи: два узла не перетрут строки
fwrite($fh, json_encode($order, JSON_UNESCAPED_UNICODE) . "\n");
flock($fh, LOCK_UN);
fclose($fh);
header('Content-Type: text/html; charset=utf-8');
echo "<h1>Заказ принят</h1><p>Номер: {$order['id']}</p>";
