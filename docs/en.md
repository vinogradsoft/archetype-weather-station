# Archetype Weather Station

[Русский](../README.md) · [BSD-3-Clause](../LICENSE)

A sample from the apple orchard reads **−1 °C**. The dashboard updates immediately. What has PostgreSQL saved, and when does the frost warning appear?

This example uses [Archetype](https://github.com/vinogradsoft/archetype), PHP 8.4, Symfony 7.4, PostgreSQL, RabbitMQ and Vue 3. The dashboard opens in English. Choose **RU** in the header to switch to Russian or **EN** to switch back. The browser remembers your choice. All stations use Moscow time (MSK).

## Run locally

Use Docker with [Compose 2.23.1 or later](https://docs.docker.com/reference/compose-file/configs/). Use Make to inspect the code in your IDE. PHP, Composer and Node.js run in Docker. The first build needs internet access. [composer.lock](../api/composer.lock) pins the Archetype version.

```sh
git clone https://github.com/vinogradsoft/archetype-weather-station.git
cd archetype-weather-station
make up
```

`make up` writes Composer dependencies to `api/vendor/` and generated PHP to `api/var/generated/`. Git ignores both directories. Without Make, run `docker compose up -d --build --wait` to keep those files inside the image.

Open [the dashboard](http://127.0.0.1:8088). Each station starts with 97 synthetic observations covering 24 hours. Allow a few seconds for the worker to process the initial events. Optionally start [pgAdmin](#pgadmin) to inspect the database. Use `make down` or `docker compose --profile tools down` to stop all services and keep your readings. For a different port, set `WEATHER_PORT=8090` when running Compose.

![Orchard dashboard, frost warning thresholds and sensor controls](overview-en.png)

## Inspect the ORM

Choose **Developer Mode → Unit of Work → Run experiment**. The [experiment](../api/src/Demo/InspectStation.php) loads the same station twice and checks object identity. It temporarily suspends an active station. A scalar SQL query on the same connection reads the actual row at each step.

![The Unit of Work experiment compares the object and the database row](unit-of-work-en.png)

| Step | PHP object | PostgreSQL |
| --- | --- | --- |
| `suspend()` | suspended | active |
| `flush()` inside the transaction | suspended | suspended |
| Roll back | suspended | active |
| Clear the Identity Map and reload | active | active |

Rollback restores the row. The original PHP instance still carries the local edit, so the final step clears managed state and reads a fresh instance. Expand the SQL and compare the UPDATE with [stations.xml](../api/mappers/observations/stations.xml). To inspect the generated repository and its SQL, run these commands from the project root.

```sh
cat api/var/generated/App/Observations/Entity/Station/StationRepositoryImpl.php
cat api/var/generated/App/Observations/Entity/Station/StationDataAccess.php
```

## Regenerate PHP after an XML change

1. In the `series` query in [dashboard.xml](../api/mappers/observations/dashboard.xml), change `ORDER BY sequence` to `ORDER BY sequence ASC`. The order stays the same.
2. Run `make generate` and find `ASC` in `series()` in `api/var/generated/App/Observations/Query/QueryDataAccess.php`. This also works on a fresh clone without starting PostgreSQL, RabbitMQ or the web server.
3. Run `make up` to rebuild the running app and inspect the graph query under **Developer Mode → SQL**. Use `make test` to rebuild and check the result.

Edit the XML source. Managed generation checks the manifest and stops if you have manually edited generated files. Before optimizing SQL, cover domain rules with [entity tests](../api/tests/Domain/StationTest.php) and verify the returned data, order and date boundaries with [PostgreSQL integration tests](../api/tests/Integration/WeatherTest.php).

## Follow one event

1. Select **Apple Orchard** (MSK-01). Wait for **All clear**. Under **Developer Mode → Event flow**, click **Pause worker** to pause consumption for all three stations.
2. Click **−1 °C**. The chart updates. **Broker confirmed receipt** means RabbitMQ has confirmed publication. The consumer has yet to evaluate this reading. Expand **Outbox event · JSON**. The stored event contains `temperatureTenths: -10` for −1 °C.
3. Click **Resume worker**. A frost alert opens. Choose **Replay event** to resend the same event. Check that `eventId` stays the same, the duplicate counter increments and there is still one active alert.
4. Click **Acknowledge**. Send **−2 °C**, then **+1 °C**. The alert stays open. Send **+3 °C** and check the alert history under **Alerts**. The orchard raises an alert at or below 0 °C and clears it at or above +2 °C.
5. Open the **SQL** tab, then switch to **History** and filter by date. Compare the command statements with the queries that return the history and statistics. Dates use Moscow time.

![The Outbox event and its delivery through RabbitMQ to Alerting](outbox-en.png)

The [converter](../api/src/Persistence/ReadingRecordedConverter.php) turns the typed event into JSON and back. Run this command to see the SQL binding for `message.payload` and its converter.

```sh
docker compose exec -T web php vendor/bin/archetype explain --in mappers/messaging/messages.xml --statement append --dialect pg
```

## pgAdmin

Run `make pgadmin` or `docker compose up -d --wait pgadmin` after starting the app. To start everything together, run `docker compose --profile tools up -d --build --wait`.

Sign in to [pgAdmin](http://127.0.0.1:8089) with `admin@example.com` and `weather_demo`. The connection is ready under **Servers → Weather Station → Databases → weather → Schemas → public → Tables**. Select **weather**, open **Query Tool** and run the [sample SQL](../README.md#pgadmin). Pause the worker, send a reading and compare `published_at` and `processed_at`. Resume the worker and replay the event to see `duplicates` increase.

Set `WEATHER_PGADMIN_PORT` to change the port. Set `WEATHER_PGADMIN_PASSWORD` before the first launch to choose a different login password. A separate volume keeps pgAdmin settings. Use `docker compose stop pgadmin` to stop only the panel.

## Switch languages

[Symfony UX Translator](../frontend/src/i18n.ts) reads the [English](../api/translations/ui.en.json) and [Russian](../api/translations/ui.ru.json) catalogues bundled by Vite. Switching languages keeps your current view, filters and inputs. The client sends `Accept-Language` with each API request. [Symfony Translation](../api/src/Http/Api.php) translates error messages at the HTTP boundary. The database keeps the original station names.

## Read the code

- **Observations.** The [command handler](../api/src/Observations/Command/RecordReading/Handler.php) locks a [Station](../api/src/Observations/Entity/Station/Station.php). The aggregate validates the sample, increments its sequence and raises `ReadingRecorded`. [Flusher](../api/src/Flusher.php) commits the station change, the new reading and the outbox entry together.
- **Messaging.** A [publisher](../api/src/Messaging/Publisher.php) sends committed events through [Symfony Messenger](../api/config/packages/messenger.yaml). If it stops between broker confirmation and saving the publication marker, delivery may repeat. The [listener](../api/src/Alerting/Listener/EvaluateOnReadingRecorded.php) claims the event ID in the [inbox](../api/mappers/messaging/messages.xml) in the same transaction as the business changes.
- **Alerting.** [FrostWatch](../api/src/Alerting/Entity/FrostWatch/FrostWatch.php) has its own thresholds, tracks sequence gaps and raises local events. [Alert](../api/src/Alerting/Entity/Alert/Alert.php) handles acknowledgement and resolution. A [version check](../api/mappers/alerting/alerts.xml) protects concurrent updates.
- **CQRS.** [QueryController](../api/src/Http/QueryController.php) reads DTOs from the same database using [dedicated queries](../api/mappers/observations/dashboard.xml). The difference between the two contexts' sequence numbers tells the UI how many observations await evaluation.

`make test` builds the app, validates configuration and runs the PHP tests against temporary PostgreSQL schemas. The image build runs frontend tests and type checking. `make smoke` exercises the full HTTP and RabbitMQ flow in an isolated Compose project and removes it afterwards.

Keep both web interfaces on localhost. Compose uses shared demo credentials and the dashboard lets anyone control the worker without signing in. PostgreSQL and RabbitMQ have no published ports. The data and thresholds are fictional.
