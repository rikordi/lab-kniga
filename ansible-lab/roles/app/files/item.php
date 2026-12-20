<?php
// item.php — карточка товара: кэш чтения в Redis (гл. 8)
$cfg = require '/etc/vitrina/db.php';
$rc  = require '/etc/vitrina/redis.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(400); exit("Плохой товар"); }

$row = null;
try {
    $r = new Redis();
    $r->connect($rc['host'], 6379, 2);      // VIP db-пары; таймаут — 2 секунды
    if ($rc['pass'] !== '') { $r->auth($rc['pass']); }
    $hit = $r->get('item:' . $id);
    if ($hit === false) {
        $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $q = $db->prepare('SELECT id, name, price FROM items WHERE id = ?');
        $q->execute([$id]);
        $row = $q->fetch();
        if ($row) { $r->setex('item:' . $id, 60, json_encode($row)); }
    } else {
        $row = json_decode($hit, true);
    }
} catch (RedisException $e) {
    // Кэш умирает — витрина не умирает (правило п. 5): читаем из базы напрямую
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
    $q = $db->prepare('SELECT id, name, price FROM items WHERE id = ?');
    $q->execute([$id]);
    $row = $q->fetch();
}
if (!$row) { http_response_code(404); exit("Товар не найден"); }
header('Content-Type: text/html; charset=utf-8');
echo "<h1>" . htmlspecialchars($row['name']) . "</h1><p>{$row['price']} руб.</p>"
   . "<form method=\"post\" action=\"/order.php\"><input type=\"hidden\" name=\"item\" value=\"{$row['id']}\">"
   . "<input type=\"submit\" value=\"Купить\"></form>";
