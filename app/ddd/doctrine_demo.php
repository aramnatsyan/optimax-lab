<?php
use App\Entity\DOrder;
use App\Kernel;
require dirname(__DIR__) . '/vendor/autoload.php';
(new Symfony\Component\Dotenv\Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
$k = new Kernel('dev', true); $k->boot();
$em = $k->getContainer()->get('doctrine')->getManager();
$c = $em->getConnection();
$sel = fn() => (int) $c->fetchAssociative("SHOW SESSION STATUS LIKE 'Com_select'")['Value'];
$c->executeStatement('DELETE FROM d_order_lines'); $c->executeStatement('DELETE FROM d_orders');

for ($i = 1; $i <= 5; $i++) { $o = new DOrder(); $o->addLine("book$i", 1); $o->addLine("pen$i", 2); $o->addLine("mug$i", 1); $em->persist($o); }
$n = $c->fetchOne('SELECT COUNT(*) FROM d_orders');
echo "1. after persist, before flush: rows in DB = $n\n";
$em->flush();
echo "   after flush: orders = ", $c->fetchOne('SELECT COUNT(*) FROM d_orders'), ", lines = ", $c->fetchOne('SELECT COUNT(*) FROM d_order_lines'), "\n";
$em->clear();

$s = $sel();
foreach ($em->getRepository(DOrder::class)->findAll() as $o) { count($o->getLines()->toArray()); }
echo "2. lazy loop (N+1): SELECT queries = ", $sel() - $s, "\n";
$em->clear();

$s = $sel();
$orders = $em->createQuery('SELECT o, l FROM App\Entity\DOrder o LEFT JOIN o.lines l')->getResult();
foreach ($orders as $o) { count($o->getLines()->toArray()); }
echo "3. join fetch:      SELECT queries = ", $sel() - $s, "\n";
$em->clear();

$o = $em->getRepository(DOrder::class)->findOneBy([]);
$id = $o->getId(); $o->pay();
echo "4. paid in memory, before flush, DB says: ", $c->fetchOne('SELECT status FROM d_orders WHERE id=?', [$id]), "\n";
$em->flush();
echo "   after flush (no persist call), DB says: ", $c->fetchOne('SELECT status FROM d_orders WHERE id=?', [$id]), "\n";
