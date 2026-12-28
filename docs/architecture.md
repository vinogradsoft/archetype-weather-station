# От показания датчика до предупреждения

[Вернуться к запуску](../README_RU.md#запуск) · [English](../README.md)

У приложения один код и одна база PostgreSQL. Границу между двумя контекстами задают разные модели, правила и контракт события. Так переход от синхронной команды к асинхронной реакции можно изучить в одном репозитории.

| Контекст | За что отвечает | Что хранит |
| --- | --- | --- |
| **Observations** | Принимает ли станция данные? Какой у замера номер? | `stations`, `readings` |
| **Alerting** | Нужно ли открыть или снять предупреждение? Видел ли его оператор? | `frost_watches`, `alerts` |

У [Station](../api/src/Observations/Entity/Station/Station.php) есть координаты, статус, номер и время последнего замера. Собрать всю историю в памяти для записи одного показания было бы дорого. Поэтому `recordReading()` возвращает новый неизменяемый [Reading](../api/src/Observations/Entity/Reading/Reading.php) и регистрирует [ReadingRecorded](../api/src/Observations/Event/ReadingRecorded.php).

В другом контексте [FrostWatch](../api/src/Alerting/Entity/FrostWatch/FrostWatch.php) знает код станции, свои пороги, номер обработанного замера и идентификатор открытого предупреждения. Он получает температуру в десятых долях градуса. Объекты `Station` и `Reading` через границу не передаются. Симулятор, панель разработчика и начальные данные вынесены в [Demo](../api/src/Demo).

## Один замер и две бизнес-транзакции

```mermaid
sequenceDiagram
    participant B as Vue
    participant O as Observations
    participant P as PostgreSQL
    participant R as Publisher
    participant Q as RabbitMQ
    participant A as Alerting
    B->>O: RecordReading
    O->>P: BEGIN, блокировка станции
    O->>P: Outbox, Reading, изменение Station
    O->>P: COMMIT
    O-->>B: 201 Created
    R->>P: Выбрать запись Outbox FOR UPDATE
    R->>Q: ReadingRecorded
    Q-->>R: Подтверждение публикации
    R->>P: Отметить публикацию и завершить транзакцию
    Q->>A: ReadingRecorded
    A->>P: BEGIN, попытка занять event_id в Inbox
    alt Первое получение
        A->>P: Изменить FrostWatch и при необходимости Alert
    else Повтор
        A->>P: Увеличить счётчик повторов
    end
    A->>P: COMMIT
    A-->>Q: ACK
```

1. [HTTP-контроллер](../api/src/Http/CommandController.php) и [симулятор](../api/src/Demo/Simulator.php) вызывают один [обработчик команды](../api/src/Observations/Command/RecordReading/Handler.php). `SELECT … FOR UPDATE` сериализует запись для одной станции. Время нового замера должно строго возрастать. Повтор команды с тем же идентификатором и данными возвращает уже достигнутый результат.
2. **Transactional Outbox.** Обработчик добавляет `Reading` в Unit of Work и записывает событие в `outbox` на том же соединении. [Flusher](../api/src/Flusher.php) завершает транзакцию через Archetype. Если вставка замера при `flush` не удалась, запись Outbox тоже откатится.
3. [Publisher](../api/src/Messaging/Publisher.php) в отдельном процессе выбирает самую раннюю неопубликованную запись. [Symfony Messenger](../api/config/packages/messenger.yaml) отправляет JSON в обменник `weather.observations`. После подтверждения от RabbitMQ издатель отмечает публикацию в своей транзакции. Доставка воркеру и сохранение этой отметки могут произойти в разном порядке.
4. **Идемпотентный потребитель с Inbox.** [Слушатель](../api/src/Alerting/Listener/EvaluateOnReadingRecorded.php) пытается вставить `event_id` в `inbox`. При первой доставке он вызывает [EvaluateReading](../api/src/Alerting/Command/EvaluateReading/Handler.php). Изменения модели и отметка Inbox фиксируются вместе. После успешного возврата из обработчика Messenger подтверждает получение брокеру.

Издатель может остановиться между подтверждением брокера и фиксацией `published_at`. Тогда он опубликует то же событие ещё раз. При повторной доставке [запрос claim](../api/mappers/messaging/messages.xml) вернёт `0`, вырастет только счётчик повторов. Это доставка *at least once* с защитой от повторного бизнес-эффекта. Здесь у замера одно событие и один подписчик, поэтому достаточно общего идентификатора. При нескольких независимых подписчиках Inbox должен различать их.

### Что передаётся в сообщении

![Доставка замера из яблоневого сада и JSON из Outbox](outbox.png)

Откройте **Режим разработчика → Путь события**, выберите замер и раскройте **Событие в Outbox · JSON**. Панель показывает содержимое `outbox.payload` без служебных заголовков Messenger. Например, `temperatureTenths` со значением `-10` соответствует −1 °C. Влажность и давление остаются в Observations. Для оценки заморозков получателю достаточно температуры, времени, номера и идентификаторов.

[ReadingRecordedConverter](../api/src/Persistence/ReadingRecordedConverter.php) преобразует событие в JSON для записи в PostgreSQL. При чтении издатель и панель разработчика получают объект того же типа. Оба направления описаны в [messages.xml](../api/mappers/messaging/messages.xml) через `propertyMap` и `resultMap`. Посмотрите, откуда берётся параметр `:message__payload` и где вызывается конвертер.

```sh
docker compose exec -T web php vendor/bin/archetype explain --in mappers/messaging/messages.xml --statement append --dialect pg
```

## Что именно делает Archetype

[StationRepository](../api/src/Observations/Entity/Station/StationRepository.php) задаёт контракт. [stations.xml](../api/mappers/observations/stations.xml) задаёт SQL, типы и преобразования. В доменной модели нет зависимостей от Symfony и ORM.

| Механизм | Где его увидеть |
| --- | --- |
| `resultMap` и `writeMap` | [Координаты](../api/mappers/observations/stations.xml) хранятся в двух столбцах и собираются в один объект `Coordinates`. |
| Конвертеры | [TemperatureConverter](../api/src/Persistence/TemperatureConverter.php) связывает `Temperature` с целым `temperature_tenths`. [StatusConverter](../api/src/Persistence/StatusConverter.php) преобразует строку в enum. |
| Identity Map и Unit of Work | [Database](../api/src/Persistence/Database.php) и [контейнер Symfony](../api/config/services.yaml) дают мапперам общий `SessionContext`. Изменения загруженных сущностей определяются по снимкам. Новые объекты регистрируются через `add()`. |
| Оптимистическая блокировка | [Обновление Alert](../api/mappers/alerting/alerts.xml) проверяет исходную версию и увеличивает её. Конфликт между подтверждением и снятием предупреждения не затрёт чужое изменение. |
| Динамический SQL | [История и статистика](../api/mappers/observations/dashboard.xml) включают общий фрагмент `period`. Условия `<if>` зависят от переданных дат. Значения `#{...}` передаются как параметры. |

### Посмотреть сгенерированный PHP

В корне проекта выполните `make generate`. Одноразовый контейнер `generate` подключает `api/` к `/app` и работает с правами вашего пользователя. Composer устанавливает зависимости из [composer.lock](../api/composer.lock) в `api/vendor/`, используя архивы из сборки образа. Затем `composer check-mappings` проверяет маппинги, а `composer generate` создаёт PHP в `api/var/generated/`. Отдельный репозиторий ORM не нужен.

```sh
cat api/var/generated/App/Observations/Entity/Station/StationRepositoryImpl.php
cat api/var/generated/App/Observations/Entity/Station/StationDataAccess.php
```

Найдите `updateStation()` и сопоставьте параметры SQL с полями объекта. После правки XML повторите `make generate`. Флаг `--managed` включает проверку файлов по манифесту `.archetype-codegen.json`. Если вы правили сгенерированный PHP вручную, сохраните свои изменения и перенесите весь каталог `api/var/generated/` за пределы проекта перед повторной генерацией.

Веб-сервер и воркеры используют собственную копию кода из [образа приложения](../docker/Dockerfile). Команда `make up` обновляет файлы на диске и пересобирает приложение. Команда `make test` дополнительно сравнивает манифесты на диске и в контейнере `web`, затем запускает проверки приложения.

### Почему после отката нужно повторное чтение

![Опыт с объектом в PHP и строкой PostgreSQL до записи, после flush и после отката](unit-of-work.png)

[InspectStation](../api/src/Demo/InspectStation.php) вызывает `lock()`, затем `find()`. Оба запроса возвращают один экземпляр станции. Для независимой проверки строки служит `storedStatus()`, возвращающий скаляр. `flush(FlushOptions::joinExisting())` выполняет UPDATE в открытой транзакции. На этом соединении новое значение уже видно. Откат восстанавливает строку, а старый PHP-объект сохраняет локальные изменения. Поэтому перед повторным чтением вызывается `clearManagedState()`. В долгоживущем воркере [Flusher](../api/src/Flusher.php) делает это после каждой обработки, включая ошибки.

## Чтение и CQRS

Команды вызывают методы модели. Для экрана [QueryController](../api/src/Http/QueryController.php) получает готовые DTO через два интерфейса [Observations Query](../api/src/Observations/Query/Fetcher.php) и [Alerting Query](../api/src/Alerting/Query/Fetcher.php). Они читают те же таблицы. Несколько запросов одного ответа видят единый снимок PostgreSQL благодаря `REPEATABLE READ, READ ONLY`.

Разница между `stations.last_sequence` и `frost_watches.last_sequence` показывает, сколько замеров ещё ждут обработки. Это видно в интерфейсе даже при остановке брокера. График отсчитывает сутки от последнего замера. История учитывает обе выбранные даты целиком по Москве.

## Язык интерфейса

При первом входе выбран английский. Переключатель **EN / RU** сохраняет выбор в браузере под ключом `weather.language`. Vue использует [Symfony UX Translator](../frontend/src/i18n.ts). Vite включает оба словаря, [английский](../api/translations/ui.en.json) и [русский](../api/translations/ui.ru.json), в сборку. Смена языка не повторяет последнюю команду. Даты и числа форматируются в браузере, часовой пояс остаётся `Europe/Moscow`.

Клиент передаёт `Accept-Language` в API. В [HTTP-слое](../api/src/Http/Api.php) Symfony Translation переводит исходные сообщения исключений с помощью [словаря ошибок](../api/translations/errors.en.json). Доменным объектам переводчик не нужен. Названия трёх демостанций переводятся только для отображения. Если переименовать станцию в базе, интерфейс покажет новое имя на обоих языках.

## Попробовать через HTTP

Выполните запрос дважды. Первый ответ будет `201`, второй — `200` с `created: false`. Изменение параметров с тем же `id` вернёт `422`. Для следующего замера выберите новый идентификатор длиной от 8 до 64 символов из латинских букв, цифр, дефиса и подчёркивания.

```sh
curl -i http://127.0.0.1:8088/api/stations/MSK-01/readings \
  -H 'Content-Type: application/json' \
  -d '{"id":"sample-01","temperature":-1,"humidity":85,"pressure":1012}'

curl -sS http://127.0.0.1:8088/api/stations/MSK-01 -H 'X-Developer-Mode: 1'
curl -sS 'http://127.0.0.1:8088/api/stations/MSK-01/readings?page=1'
curl -sS http://127.0.0.1:8088/api/stations/MSK-01/alerts
```

Заголовок `X-Developer-Mode: 1` добавляет SQL, а на экране станции ещё и восемь последних доставок. Время в `recordedAt` обозначает добавление в Outbox, `observedAt` — момент замера. Для начальных исторических данных они различаются.

## Проверить сбои

На локальном стенде остановите RabbitMQ, передайте замер через интерфейс и посмотрите «Путь события». Он останется в Outbox. Верните брокер, дождитесь обработки и проверьте очередь.

```sh
docker compose stop rabbitmq
# Передайте замер в браузере
docker compose start rabbitmq
docker compose logs --tail 20 publisher worker
docker compose exec -T rabbitmq rabbitmqctl list_queues name messages_ready messages_unacknowledged
```

Для проверки очереди отдельно можно приостановить воркер в интерфейсе. В этом режиме процесс перестаёт забирать новые сообщения, издатель продолжает работать. Пауза хранится в PostgreSQL и сохраняется при перезапуске. Снять её можно кнопкой «Возобновить обработку».

`FrostWatch` принимает только следующий номер замера. Пропуск мог бы скрыть заморозок, поэтому при нарушении порядка обработчик откатывает транзакцию вместе с записью Inbox. Messenger повторяет попытку до восьми раз, затем отправляет сообщение в `weather.failed`. Для исследования ошибки смотрите `docker compose logs worker`. Этот учебный пример использует по одному издателю и воркеру.

[Интеграционные тесты](../api/tests/Integration/WeatherTest.php) создают временные схемы PostgreSQL. [Сквозной тест](../tests/smoke.sh) поднимает изолированный стенд и проверяет [сценарий с настоящим брокером](../api/tests/smoke.php).
