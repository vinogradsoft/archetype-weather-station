# Метеопост · Archetype Weather Station

[English](README.md) · [Устройство приложения](docs/architecture.md) · [BSD-3-Clause](LICENSE)

В яблоневом саду **−1 °C**. Показание уже на графике, а предупреждение ещё не появилось. Что сохранилось в базе и что произойдёт, если очередь доставит событие дважды?

«Метеопост» — учебное приложение на [Archetype](https://github.com/vinogradsoft/archetype), PHP 8.4, Symfony 7.4, PostgreSQL, RabbitMQ и Vue 3. В браузере можно пройти путь одного замера от метода агрегата до SQL и увидеть, как второй контекст реагирует на событие.

## Запуск

Понадобятся Git и Docker с [Compose 2.23.1 или новее](https://docs.docker.com/reference/compose-file/configs/). Для работы с кодом в IDE удобнее запускать проект через Make. PHP, Composer и Node.js работают в Docker. Для первой сборки нужен доступ к сети. Создавать файл `.env` не нужно. Версию Archetype фиксирует [composer.lock](api/composer.lock).

```sh
git clone https://github.com/vinogradsoft/archetype-weather-station.git
cd archetype-weather-station
make up
```

После `make up` в проекте появятся зависимости Composer в `api/vendor/` и PHP-классы Archetype в `api/var/generated/`. Обе папки исключены из Git. Без Make можно запустить приложение командой `docker compose up -d --build --wait`. В этом случае файлы останутся внутри образа.

Откройте [Метеопост](http://127.0.0.1:8088). При первом посещении интерфейс на английском. Выберите **RU** в шапке, чтобы пройти примеры ниже на русском. Переключатель **EN / RU** работает без перезагрузки и запоминает выбор в браузере. Все станции показывают московское время.

Для просмотра таблиц можно отдельно запустить [pgAdmin](#pgadmin). При первом запуске `setup` применяет миграции и записывает по 97 замеров за сутки для трёх станций. Воркер обрабатывает эти события через RabbitMQ. Дождитесь, пока у яблоневого сада появится «Всё спокойно».

![Обзор яблоневого сада с графиком температуры, порогами предупреждений и симулятором](docs/overview.png)

## Три опыта

### 1. Что сохраняет ORM

Выберите **Режим разработчика → Unit of Work → Провести опыт**. Приложение дважды загружает станцию, меняет её статус и сравнивает состояние объекта с отдельным SQL-запросом к PostgreSQL.

| Шаг для активной станции | Объект PHP | Строка на том же соединении |
| --- | --- | --- |
| Вызвали `suspend()` | `suspended` | `active` |
| Выполнили `flush()` | `suspended` | `suspended` |
| Откатили транзакцию | `suspended` | `active` |
| Очистили Identity Map и загрузили станцию заново | `active` | `active` |

Разверните выполненные запросы. Найдите `UPDATE stations` и сравните его с [описанием маппинга](api/mappers/observations/stations.xml). [Код опыта](api/src/Demo/InspectStation.php) оставляет данные станции в исходном состоянии.

### 2. Как замер становится предупреждением

1. На станции **Яблоневый сад** откройте **Режим разработчика → Путь события** и нажмите **Приостановить воркер**. Пауза действует на все станции.
2. Передайте **−1 °C** в симуляторе. График уже изменился. Дождитесь отметки «Брокер подтвердил приём». В `Alerting` ещё нет записи Inbox для этого события. Раскройте **Событие в Outbox · JSON**. При −1 °C поле `temperatureTenths` равно `-10`.
3. Нажмите **Возобновить воркер**. Появится предупреждение. Нажмите **Повторить доставку** и дождитесь «Повтор пропущен». Сравните `eventId` до и после повтора. Идентификатор сохранится, счётчик повторов вырастет, предупреждение останется одно.
4. Подтвердите получение, передайте **−2 °C**, затем **+1 °C**. Предупреждение всё ещё открыто. Передайте **+3 °C** и проверьте журнал.

Разные пороги открытия и снятия защищают от частых переключений около нуля. Подтверждение означает, что оператор увидел предупреждение. Закрывает его следующий достаточно тёплый замер.

| Станция | Открытие | Снятие |
| --- | ---: | ---: |
| MSK-01 · Яблоневый сад | ≤ 0 °C | ≥ +2 °C |
| MSK-02 · Виноградник | ≤ +1 °C | ≥ +3 °C |
| MSK-03 · Теплица | ≤ +5 °C | ≥ +7 °C |

Можно также запустить «Ночной заморозок» или «Потепление». Симулятор передаст пять замеров с интервалом в пять секунд и остановится. Режим «Погода в реальном времени» генерирует случайные изменения до ручной остановки. Все показания и пороги учебные.

### 3. Как CQRS меняет запросы

Оставьте режим разработчика включённым. Отправьте замер и откройте **SQL**. Сравните запросы команды `RecordReading` с чтением обзора. Перейдите в **Историю**, выберите период и посмотрите, как условие появляется в запросах списка и статистики. Вкладка показывает SQL текущего HTTP-запроса и последней команды без значений параметров.

## Как изменить SQL и посмотреть сгенерированный PHP

1. В [dashboard.xml](api/mappers/observations/dashboard.xml) найдите запрос `series`. Для первого опыта замените `ORDER BY sequence` на `ORDER BY sequence ASC`. Порядок точек останется прежним.
2. Выполните `make generate`. В `api/var/generated/App/Observations/Query/QueryDataAccess.php` откройте метод `series()` и найдите добавленный `ASC`. Команда работает и сразу после клонирования, без запуска базы, очереди и веб-сервера.
3. Выполните `make up`, чтобы пересобрать приложение с новым SQL. На вкладке **Режим разработчика → SQL** проверьте запрос графика. Для запуска с проверками используйте `make test`.

Правьте исходный XML. В режиме `--managed` Archetype сверяет сгенерированные файлы с манифестом и остановится, если вы изменили их вручную. [Подробнее о генерации](docs/architecture.md#посмотреть-сгенерированный-php).

Перед оптимизацией SQL нужны и [тесты сущностей](api/tests/Domain/StationTest.php), и [интеграционные тесты с PostgreSQL](api/tests/Integration/WeatherTest.php). Первые проверяют правила предметной области, вторые — какие данные вернул изменённый запрос, в каком порядке и на границах периода.

## pgAdmin

После запуска приложения выполните `make pgadmin` или `docker compose up -d --wait pgadmin`. Чтобы сразу поднять весь стенд с панелью, используйте `docker compose --profile tools up -d --build --wait`.

Откройте [pgAdmin](http://127.0.0.1:8089) и войдите с адресом `admin@example.com` и паролем `weather_demo`. Подключение к PostgreSQL уже настроено. В дереве **Servers → Weather Station → Databases → weather → Schemas → public → Tables** видны таблицы обоих контекстов.

Выберите базу **weather**, откройте **Query Tool** и выполните запрос во время второго опыта. Пока воркер на паузе, у нового замера после публикации уже заполнено `published_at`, а в `processed_at` ещё стоит `NULL`. Возобновите обработку и выполните запрос снова. После повторной доставки вырастет `duplicates`.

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

Порт панели можно изменить через `WEATHER_PGADMIN_PORT`, пароль для первого входа — через `WEATHER_PGADMIN_PASSWORD` до первого запуска. pgAdmin хранит настройки в отдельном томе. Команда `docker compose stop pgadmin` останавливает только панель.

## Где читать код

| Вопрос | Точка входа |
| --- | --- |
| Где станция проверяет замер и создаёт событие? | [Station](api/src/Observations/Entity/Station/Station.php) → [RecordReading](api/src/Observations/Command/RecordReading/Handler.php) |
| Как сохраняются объекты и значения? | [Маппинг Station](api/mappers/observations/stations.xml) · [Маппинг Reading](api/mappers/observations/readings.xml) · [Flusher](api/src/Flusher.php) |
| Как событие проходит через RabbitMQ? | [Outbox и Inbox](api/mappers/messaging/messages.xml) → [Publisher](api/src/Messaging/Publisher.php) → [Listener](api/src/Alerting/Listener/EvaluateOnReadingRecorded.php) |
| Кто принимает решение о заморозке? | [FrostWatch](api/src/Alerting/Entity/FrostWatch/FrostWatch.php) · [Alert](api/src/Alerting/Entity/Alert/Alert.php) |
| Как экран получает данные? | [QueryController](api/src/Http/QueryController.php) · [SQL проекций](api/mappers/observations/dashboard.xml) · [Vue](frontend/src/App.vue) |

[Разбор архитектуры](docs/architecture.md) показывает границы транзакций, сгенерированный PHP, HTTP-запросы и поведение при сбоях. Для знакомства с одним маппером подойдёт и [небольшой пример на SQLite](https://github.com/vinogradsoft/archetype-examples).

## Управление и проверка

```sh
docker compose logs -f publisher worker
docker compose --profile tools down
```

`make down` выполняет ту же команду остановки всех сервисов, включая pgAdmin. Данные в томах сохраняются. Для повторного запуска используйте ту же команду `up`. Если порт занят, укажите другой через `WEATHER_PORT=8090 docker compose up -d --build --wait`.

При наличии Make запустите `make test` для сборки, проверки конфигурации Symfony, маппингов и запуска PHPUnit. Сборка также выполняет тесты фронтенда и проверку TypeScript. `make smoke` проверяет весь путь через HTTP, PostgreSQL и RabbitMQ в отдельном проекте Compose и удаляет его после проверки.

Метеопост позволяет управлять воркером без авторизации. В Compose заданы общие учебные пароли. Оба веб-интерфейса доступны только на `127.0.0.1`, порты PostgreSQL и RabbitMQ остаются внутри Compose. Оставляйте доступ локальным.
