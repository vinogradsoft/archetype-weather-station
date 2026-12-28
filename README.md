# Archetype Weather Station

[Русский](README_RU.md) · [Architecture guide in Russian](docs/architecture.md) · [BSD-3-Clause](LICENSE)

The apple orchard reports **−1 °C**. The new reading is already on the chart, but the frost alert hasn't appeared yet. What has PostgreSQL saved? What happens if RabbitMQ delivers the event twice?

Explore [Archetype](https://github.com/vinogradsoft/archetype), a SQL-first Data Mapper for PHP, in a working Symfony application. Follow one reading through two bounded contexts. **Observations** records the measurement and **Alerting** evaluates it asynchronously. The Vue dashboard lets you inspect the SQL, pause the worker and replay an event.

The project uses PHP 8.4, Symfony 7.4, PostgreSQL, RabbitMQ and Vue 3. [composer.lock](api/composer.lock) pins the Archetype version.

## Run locally

The commands below use Git, Make and Docker with [Compose 2.23.1 or later](https://docs.docker.com/reference/compose-file/configs/). The first build needs internet access. PHP, Composer and Node.js run in Docker. No `.env` file is required.

```sh
git clone https://github.com/vinogradsoft/archetype-weather-station.git
cd archetype-weather-station
make up
```

Open [Weather Station](http://127.0.0.1:8088). On the first run, the setup service applies migrations and creates 97 sample readings per station covering 24 hours. Give the worker a few seconds to process the events. **Apple Orchard** should show **All clear**.

`make up` also writes Composer dependencies to `api/vendor/` and generated PHP to `api/var/generated/` so you can inspect them in your IDE. Git ignores both directories. If you don't have Make, run `docker compose up -d --build --wait` to keep these files inside the image.

The dashboard opens in English. Choose **RU** in the header to switch to Russian or **EN** to switch back. The browser remembers your choice. All stations use Moscow time (MSK). You can also start [pgAdmin](#pgadmin) to inspect the database.

![Apple Orchard dashboard with a temperature chart, frost thresholds and sensor controls](docs/overview-en.png)

## Three experiments

### 1. See when the ORM writes a change

Choose **Developer Mode → Unit of Work → Run experiment**. The [experiment](api/src/Demo/InspectStation.php) loads the same station twice and checks object identity. It temporarily suspends an active station. At each step, a separate SQL query reads the status on the same connection.

![The Unit of Work experiment compares the object and the database row](docs/unit-of-work-en.png)

| Step | PHP object | PostgreSQL |
| --- | --- | --- |
| `suspend()` | suspended | active |
| `flush()` inside the transaction | suspended | suspended |
| Roll back | suspended | active |
| Clear the Identity Map and reload | active | active |

Rollback restores the row. The original PHP instance still carries the local edit, so the final step clears managed state and reads a fresh instance. Expand **SQL statements executed** and compare the `UPDATE` with [stations.xml](api/mappers/observations/stations.xml). To inspect the generated repository and its SQL, run these commands from the project root.

```sh
cat api/var/generated/App/Observations/Entity/Station/StationRepositoryImpl.php
cat api/var/generated/App/Observations/Entity/Station/StationDataAccess.php
```

### 2. Follow a reading through RabbitMQ

1. Select **Apple Orchard** (MSK-01). Wait for **All clear**. Under **Developer Mode → Event flow**, click **Pause worker** to pause the consumer for all three stations.
2. Click **−1 °C**. The chart updates. **Broker confirmed receipt** means RabbitMQ has confirmed publication. The consumer has yet to evaluate this reading. Expand **Outbox event · JSON**. The stored event contains `temperatureTenths: -10` for −1 °C.
3. Click **Resume worker**. A frost alert opens. Choose **Replay event** to resend the same event. Wait for **Duplicate skipped**. The `eventId` stays the same and the duplicate counter increases. Only one alert is active.
4. Click **Acknowledge**. Send **−2 °C**, then **+1 °C**. The alert stays open. Send **+3 °C** and check the alert history under **Alerts**. Acknowledging an alert records that someone saw it. The temperature has to reach the clear threshold to close it.

![The Outbox event and its delivery through RabbitMQ to Alerting](docs/outbox-en.png)

[ReadingRecordedConverter](api/src/Persistence/ReadingRecordedConverter.php) turns the typed event into JSON and back. Run the following command to see how Archetype binds `message.payload` to the SQL statement.

```sh
docker compose exec -T web php vendor/bin/archetype explain --in mappers/messaging/messages.xml --statement append --dialect pg
```

Each station uses separate thresholds for raising and clearing an alert. This keeps the alert from opening and closing repeatedly as the temperature fluctuates near the lower threshold.

| Station | Raise an alert | Clear the alert |
| --- | ---: | ---: |
| MSK-01 · Apple Orchard | ≤ 0 °C | ≥ +2 °C |
| MSK-02 · Vineyard | ≤ +1 °C | ≥ +3 °C |
| MSK-03 · Greenhouse | ≤ +5 °C | ≥ +7 °C |

To automate the experiment, start **Overnight frost** or **Warming**. Each sends five readings at five-second intervals and then stops. **Real-time simulation** introduces random changes until you stop it.

### 3. Compare the read and write sides of CQRS

With **Developer Mode** on, send a reading and open **SQL**. Compare the statements for the last `RecordReading` command with the queries that populate **Overview**. Switch to **History** and filter by date. Look for the date conditions in both the readings query and the statistics query. The trace hides parameter values.

## Regenerate PHP after an XML change

1. In the `series` query in [dashboard.xml](api/mappers/observations/dashboard.xml), change `ORDER BY sequence` to `ORDER BY sequence ASC`. The order stays the same.
2. Run `make generate` and find `ASC` in `series()` in `api/var/generated/App/Observations/Query/QueryDataAccess.php`. This also works on a fresh clone without starting PostgreSQL, RabbitMQ or the web server.
3. Run `make up` to rebuild the running app and inspect the chart query under **Developer Mode → SQL**. Use `make test` to rebuild and check the result.

Change the XML source and regenerate PHP. In `--managed` mode, Archetype checks the manifest and stops if you have edited the generated files by hand.

Before optimizing SQL, cover domain rules with [entity tests](api/tests/Domain/StationTest.php). Use [PostgreSQL integration tests](api/tests/Integration/WeatherTest.php) to verify the rows, their order and the date boundaries after the change.

## pgAdmin

Run `make pgadmin` or `docker compose up -d --wait pgadmin` after starting the app. To start everything together, run `docker compose --profile tools up -d --build --wait`.

Sign in to [pgAdmin](http://127.0.0.1:8089) with `admin@example.com` and `weather_demo`. The database tables are under **Servers → Weather Station → Databases → weather → Schemas → public → Tables**. Select **weather** and open **Query Tool**.

During the second experiment, pause the worker, send a reading and wait for the broker to confirm receipt. Run this query before and after resuming the worker.

```sql
SELECT r.sequence, r.temperature_tenths * 0.1 AS celsius,
       o.event_id, o.published_at, i.processed_at, i.result, i.duplicates
FROM readings r
JOIN outbox o ON o.event_id = r.id
LEFT JOIN inbox i ON i.event_id = o.event_id
WHERE r.station_id = 'MSK-01'
ORDER BY r.sequence DESC
LIMIT 10;
```

While the worker is paused, the latest reading has a publication time and `processed_at` is `NULL`. After processing, the Inbox row shows the time and the result. Replay the event and run the query again to see `duplicates` increase.

Set `WEATHER_PGADMIN_PORT` to change the port. Set `WEATHER_PGADMIN_PASSWORD` before the first launch to choose a different login password. A separate volume keeps pgAdmin settings. Use `docker compose stop pgadmin` to stop only the panel.

## Switch languages

[Symfony UX Translator](frontend/src/i18n.ts) reads the [English](api/translations/ui.en.json) and [Russian](api/translations/ui.ru.json) catalogues bundled by Vite. Switching languages keeps your current view, filters and inputs. The client sends `Accept-Language` with each API request. [Symfony Translation](api/src/Http/Api.php) translates error messages at the HTTP boundary. The database keeps the original station names.

## Read the code

- **Observations.** The [command handler](api/src/Observations/Command/RecordReading/Handler.php) locks a [Station](api/src/Observations/Entity/Station/Station.php). The aggregate validates the sample, increments its sequence and raises `ReadingRecorded`. The [station](api/mappers/observations/stations.xml) and [reading](api/mappers/observations/readings.xml) mappings contain the SQL. [Flusher](api/src/Flusher.php) commits the station change, the new reading and the outbox entry together.
- **Messaging.** A [publisher](api/src/Messaging/Publisher.php) sends committed events through [Symfony Messenger](api/config/packages/messenger.yaml). If it stops between broker confirmation and saving the publication marker, delivery may repeat. The [listener](api/src/Alerting/Listener/EvaluateOnReadingRecorded.php) claims the event ID in the [inbox](api/mappers/messaging/messages.xml) in the same transaction as the business changes.
- **Alerting.** [FrostWatch](api/src/Alerting/Entity/FrostWatch/FrostWatch.php) has its own thresholds, tracks sequence gaps and raises local events. [Alert](api/src/Alerting/Entity/Alert/Alert.php) handles acknowledgement and resolution. A [version check](api/mappers/alerting/alerts.xml) protects concurrent updates.
- **CQRS.** [QueryController](api/src/Http/QueryController.php) reads DTOs from the same database using [dedicated queries](api/mappers/observations/dashboard.xml). The [Vue dashboard](frontend/src/App.vue) compares the two contexts’ sequence numbers to show how many readings await evaluation.

The [architecture guide in Russian](docs/architecture.md) covers transaction boundaries, generated PHP, HTTP examples and failure scenarios. For a smaller example with one mapper and SQLite, see [archetype-examples](https://github.com/vinogradsoft/archetype-examples).

## Run tests and manage the services

`make test` builds the app, validates configuration and runs the PHP tests against temporary PostgreSQL schemas. The image build runs frontend tests and type checking. `make smoke` exercises the full HTTP and RabbitMQ flow in an isolated Compose project and removes it afterwards.

```sh
docker compose logs -f publisher worker
docker compose --profile tools down
```

`make down` also stops all services, including pgAdmin. Docker volumes retain your readings. Use the same start command to run the app again. If port 8088 is busy, set another port with `WEATHER_PORT=8090 make up`.

Keep both web interfaces on localhost. Compose uses shared demo credentials and the dashboard lets anyone control the worker without signing in. PostgreSQL and RabbitMQ have no published ports. All readings and thresholds are simulated.
