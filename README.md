# optimax-lab - my learning lab (PHP 8.3, Symfony 7.4, RabbitMQ, MongoDB, MySQL)

A personal improving project, built for a backend PHP role. It is practice, not production code. Everything runs in Docker; credentials are lab-only defaults (guest/guest, root/root).

## Topics
| Topic | Status | Where |
|---|---|---|
| RabbitMQ with plain php-amqplib (exchange, queue, ack, prefetch, durability, idempotency) | done | `app/lab/` |
| Symfony Messenger over RabbitMQ (retry, failure transport) | done | `app/src/` |
| MongoDB (embed vs reference, indexes, explain) | done | `app/mongo/`, `mongo-export/` |
| Doctrine: persist/flush, Unit of Work, N+1 vs join fetch | done | `app/src/Entity/`, `app/ddd/doctrine_demo.php` |
| Symfony core (DI container, request lifecycle, voters) | studied, no code yet | |
| MySQL indexes, composite indexes, EXPLAIN (1M-row table) | done | `app/mysql/` |
| Redis: cache-aside with TTL | done | `app/redis/` |
| DDD: value object, aggregate root, domain event | done | `app/ddd/order_aggregate.php`, `app/src/Domain/` |
| PHPUnit unit tests for the domain model | done | `app/tests/` |
| Dirty-code review and refactoring exercises | todo | |
| OOP and SOLID (abstract vs interface, Template Method, dependency injection, a checkout refactored one principle at a time) | done | `app/oop/` |
| Design patterns (Strategy, Factory, Adapter, Decorator, Observer, Repository) | todo | |

## Run
`docker compose up -d`, then `docker compose exec php bash`. RabbitMQ UI: http://localhost:15672 (guest/guest). MySQL from a client: 127.0.0.1:3317 (root/root, database `lab`).


## Lab 1 (done): Messenger + RabbitMQ
- `php bin/console lab:send` dispatches 3 ChargePayment messages: ok-1, flaky-1 (fails twice), bad-1 (always fails).
- `php bin/console messenger:consume async -vv` : retries with 1s, 2s, 4s backoff, then the message goes to the `failed` transport.
- AMQP failed transport cannot be listed with messenger:failed:show (found in the lab). Senior point: use a doctrine:// failure transport so failed messages can be shown, retried and removed; watch the failed queue in the RabbitMQ UI here.
- Explain aloud: message, handler, bus, transport, routing, retry_strategy, failure_transport, why the handler must be idempotent (at-least-once), what happens on worker crash (no ack, redelivery).
- Try next: open the UI and watch queues `messages` and `failed`; kill the worker mid-message; dispatch the same paymentId twice and make the handler idempotent with a unique key in MySQL.

## More labs (done)
- **MongoDB** (`app/mongo/`): embedded vs referenced documents, indexes and `explain`. Sample data in `mongo-export/`.
- **MySQL** (`app/mysql/explain_practice.sql`): 7 EXPLAIN exercises on a 1M-row table; composite index order, covering index, no function on an indexed column.
- **Redis** (`app/redis/cache_aside.php`): cache-aside with a 10 s TTL, MISS about 1100 ms, HIT about 0.1 ms.
- **DDD** (`app/ddd/order_aggregate.php`): `Money` value object, `Order` aggregate root that protects its rules, a domain event, a paid order refuses new lines.
- **Doctrine** (`app/ddd/doctrine_demo.php`): persist does not write, flush does in one transaction; lazy loop gives 6 queries for 5 orders, join fetch gives 1.
- **Tests**: `docker compose exec php vendor/bin/phpunit tests/Unit --testdox` runs 5 tests on the domain model.

## Lab 1a (done): plain RabbitMQ with php-amqplib (no Symfony)
Scripts in `app/lab/`: `producer.php [n]` and `consumer.php [crashOnOrder]`.
- Topic exchange `orders`, durable queue `emails` bound to `email.*`; persistent messages; publisher confirms; prefetch 1; manual ack.
- Run: `docker compose exec php php lab/producer.php 5`, then `docker compose exec php php lab/consumer.php 3` (dies before the ack on order 3), then `docker compose exec php php lab/consumer.php`.
- Result seen: order 3 comes back with the REDELIVERED flag, orders 4 and 5 follow. Crash before ack = redelivery, no message lost. The same crash with auto-ack would lose order 3.
- Next experiments: (1) switch to auto-ack and repeat the crash; (2) two consumers with prefetch 1 vs 10; (3) a fanout exchange with two queues; (4) idempotent consumer with a unique key in MySQL; (5) delayed retry with a TTL queue and a dead-letter exchange.

## Lab 1b-1e (done): more RabbitMQ with plain php-amqplib (`app/lab/`)
- `consumer_idem.php`: idempotent consumer. `message_id` + a MySQL table with a PRIMARY KEY, inside a transaction; a redelivered duplicate is skipped and acked.
- `worker.php`: prefetch experiment. Two workers, one slow job: prefetch 4 leaves fast jobs stuck behind the slow one, prefetch 1 shares the work fairly.
- `producer.php N transient`: non-persistent messages are lost on a broker restart; persistent ones in a durable queue survive.
- `jobs_producer.php` / `jobs_consumer.php`: retry pattern. A failed job goes to `jobs.retry` (TTL 3 s, dead-letters back to `jobs`), the attempt count is a header, and after 3 retries the job is parked in `jobs.dead`.

## OOP and SOLID (done, `app/oop/`)
- `abstract_demo.php`, `broken_child.php`: an abstract class cannot be instantiated; a child that skips an abstract method is a fatal error.
- `template_method.php`: the base class runs the shared steps and the child's `deliver()` runs inside; the service depends on an interface and receives the notifier from outside.
- `solid/00_messy.php` vs `solid/01_solid.php`: one checkout, before and after. S (one job per class), O (new discount = new class), L (every gateway answers Paid, Pending or Failed), I (report can only read), D (fake gateway in tests). Run with `docker compose exec php php oop/solid/01_solid.php`.
