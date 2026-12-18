<?php
// healthz.php — здоровье приложения
$ok = is_writable('/var/lib/vitrina') && function_exists('flock');
header('Content-Type: text/plain; charset=utf-8');
echo $ok ? "OK" : "DEGRADED";
http_response_code($ok ? 200 : 503);
