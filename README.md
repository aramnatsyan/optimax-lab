# optimax-lab - my learning lab (PHP 8.3, Symfony 7.4, RabbitMQ, MongoDB, MySQL)

A personal improving project, built for a backend PHP role. It is practice, not production code. Everything runs in Docker; credentials are lab-only defaults (guest/guest, root/root).

## Topics
| Topic | Status | Where |
|---|---|---|
| RabbitMQ with plain php-amqplib (exchange, queue, ack, prefetch, durability, idempotency) | done | `app/lab/` |
| Symfony Messenger over RabbitMQ (retry, failure transport) | done | `app/src/` |
| MongoDB (modelling, indexes, aggregation) | todo | |
| Symfony core (DI, events, voters, Doctrine N+1) | todo | |
| SQL drills (EXPLAIN, indexes, keyset pagination, isolation) | todo | |
| Dirty-code review and refactoring exercises | todo | |
| OOP and SOLID (abstract vs interface, Template Method, dependency injection, a checkout refactored one principle at a time) | done | `app/oop/` |
| Design patterns (Strategy, Factory, Adapter, Decorator, Observer, Repository) | todo | |

## Run
`docker compose up -d`, then `docker compose exec php bash`. RabbitMQ UI: http://localhost:15672 (guest/guest). MySQL from a client: 127.0.0.1:3317 (root/root, database `lab`).

Honest line for the interview: "I built a small Symfony project to learn Messenger with RabbitMQ" - personal practice, not production.

## Lab 1 (done): Messenger + RabbitMQ
- `php bin/console lab:send` dispatches 3 ChargePayment messages: ok-1, flaky-1 (fails twice), bad-1 (always fails).
- `php bin/console messenger:consume async -vv` : retries with 1s, 2s, 4s backoff, then the message goes to the `failed` transport.
- AMQP failed transport cannot be listed with messenger:failed:show (found in the lab). Senior point: use a doctrine:// failure transport so failed messages can be shown, retried and removed; watch the failed queue in the RabbitMQ UI here.
- Explain aloud: message, handler, bus, transport, routing, retry_strategy, failure_transport, why the handler must be idempotent (at-least-once), what happens on worker crash (no ack, redelivery).
- Try next: open the UI and watch queues `messages` and `failed`; kill the worker mid-message; dispatch the same paymentId twice and make the handler idempotent with a unique key in MySQL.

## Lab 2 (todo): MongoDB
Use mongodb/mongodb: insert orders with embedded lines, add a compound index, run explain, an aggregation by customer.

## Lab 3 (todo): Symfony core
A listener on kernel.request, a voter, autowired service with an interface, tagged services, Doctrine entity + N+1 in the profiler.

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
