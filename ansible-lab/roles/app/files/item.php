<?php
// item.php — карточка товара
$items = [
    1 => ['name' => 'Кружка «Термо»',   'price' => 450],
    2 => ['name' => 'Держатель для книг', 'price' => 320],
    3 => ['name' => 'Фонарь кемпинговый', 'price' => 890],
];
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || !isset($items[$id])) { http_response_code(404); exit("Товар не найден"); }
$it = $items[$id];
header('Content-Type: text/html; charset=utf-8');
echo "<h1>" . htmlspecialchars($it['name']) . "</h1><p>{$it['price']} руб.</p>"
   . "<form method=\"post\" action=\"/order.php\"><input type=\"hidden\" name=\"item\" value=\"{$id}\">"
   . "<input type=\"submit\" value=\"Купить\"></form>";
