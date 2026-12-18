<?php
// index.php — каталог
$items = [
    1 => ['name' => 'Кружка «Термо»',   'price' => 450],
    2 => ['name' => 'Держатель для книг', 'price' => 320],
    3 => ['name' => 'Фонарь кемпинговый', 'price' => 890],
];
header('Content-Type: text/html; charset=utf-8');
echo "<h1>Витрина</h1><ul>";
foreach ($items as $id => $it) {
    echo "<li><a href=\"/item.php?id={$id}\">" . htmlspecialchars($it['name'])
       . "</a> — {$it['price']} руб.</li>";
}
echo "</ul>";
