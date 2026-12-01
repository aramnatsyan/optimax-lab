<?php
// minimal Redis client over a socket (RESP protocol), so no extension is needed
function redis(array $cmd) {
    static $s; $s ??= stream_socket_client('tcp://redis:6379');
    $out = '*' . count($cmd) . "\r\n";
    foreach ($cmd as $a) $out .= '$' . strlen($a) . "\r\n" . $a . "\r\n";
    fwrite($s, $out);
    $l = fgets($s); $t = $l[0]; $v = trim(substr($l, 1));
    if ($t === '$') return $v < 0 ? null : substr(fread($s, $v + 2), 0, (int)$v);
    return $t === ':' ? (int)$v : $v;
}
$pdo = new PDO('mysql:host=mysql;dbname=lab', 'root', 'root');

function stats(PDO $pdo): array {
    $key = 'stats:orders';
    $hit = redis(['GET', $key]);
    if ($hit !== null) return [json_decode($hit, true), 'HIT'];
    $rows = $pdo->query("SELECT status, COUNT(*) c, SUM(total_cents) s FROM orders_demo GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
    redis(['SET', $key, json_encode($rows), 'EX', '10']); // TTL 10 s
    return [$rows, 'MISS'];
}

redis(['DEL', 'stats:orders']);
foreach ([1, 2, 3] as $i) {
    $t = microtime(true);
    [, $r] = stats($pdo);
    printf("call %d: %s  %.1f ms\n", $i, $r, (microtime(true) - $t) * 1000);
}
sleep(11);
$t = microtime(true); [, $r] = stats($pdo);
printf("after TTL: %s  %.1f ms\n", $r, (microtime(true) - $t) * 1000);
