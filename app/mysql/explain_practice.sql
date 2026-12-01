-- run: docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" lab -t' < app/mysql/explain_practice.sql
-- indexes now: PRIMARY(id), idx_created(created_at), idx_status_created(status, created_at)
SELECT 'Q1' q; EXPLAIN SELECT * FROM orders_demo WHERE id = 500000;
SELECT 'Q2' q; EXPLAIN SELECT * FROM orders_demo WHERE customer_id = 5 AND status = 'paid';
SELECT 'Q3' q; EXPLAIN SELECT * FROM orders_demo WHERE status = 'paid' AND created_at >= '2026-04-01' ORDER BY created_at LIMIT 10;
SELECT 'Q4' q; EXPLAIN SELECT * FROM orders_demo WHERE YEAR(created_at) = 2026;
SELECT 'Q5' q; EXPLAIN SELECT * FROM orders_demo ORDER BY total_cents DESC LIMIT 10;
SELECT 'Q6' q; EXPLAIN SELECT status, COUNT(*) FROM orders_demo GROUP BY status;
SELECT 'Q7' q; EXPLAIN SELECT * FROM orders_demo WHERE status = 'paid' OR customer_id = 5;
