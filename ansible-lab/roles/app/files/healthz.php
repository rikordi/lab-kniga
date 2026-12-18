<?php
// healthz.php — здоровье: база и Redis (гл. 8)
$ok = true;
try {
    $cfg = require '/etc/vitrina/db.php';
    $db = new PDO($cfg['dsn'], $cfg['user'], $cfg['pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $ok = $ok && (bool) $db->query('SELECT 1');
} catch (PDOException $e) { $ok = false; }
try {
    $rc = require '/etc/vitrina/redis.php';
    $r = new Redis();
    $r->connect($rc['host'], 6379, 2);
    if ($rc['pass'] !== '') { $r->auth($rc['pass']); }
    $r->ping();
} catch (RedisException $e) { $ok = false; }
header('Content-Type: text/plain; charset=utf-8');
echo $ok ? "OK" : "DEGRADED";
http_response_code($ok ? 200 : 503);
