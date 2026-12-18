<?php
// index.php — каталог; сессия — в Redis (гл. 8), товары — в базе (гл. 6)
session_start();
$db = require __DIR__ . '/db.php';
if (!isset($_SESSION['seen_by'])) {
    $_SESSION['seen_by'] = gethostname();   // вас встретил этот узел — один раз
}
header('Content-Type: text/html; charset=utf-8');
echo "<h1>Витрина</h1><p>Вас встретил {$_SESSION['seen_by']}, "
   . "сейчас обслуживает " . gethostname() . "</p><ul>";
foreach ($db->query('SELECT id, name, price FROM items ORDER BY id') as $it) {
    echo "<li><a href=\"/item.php?id={$it['id']}\">" . htmlspecialchars($it['name'])
       . "</a> — {$it['price']} руб.</li>";
}
echo "</ul>";
