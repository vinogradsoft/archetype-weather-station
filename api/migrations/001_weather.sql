-- Observations owns the station and its append-only time series.
CREATE TABLE stations (
    id varchar(6) PRIMARY KEY,
    name varchar(60) NOT NULL,
    latitude double precision NOT NULL CHECK (latitude BETWEEN -90 AND 90),
    longitude double precision NOT NULL CHECK (longitude BETWEEN -180 AND 180),
    status varchar(10) NOT NULL CHECK (status IN ('active', 'suspended')),
    last_sequence integer NOT NULL DEFAULT 0,
    last_observed_at timestamptz
);

CREATE TABLE readings (
    id varchar(64) PRIMARY KEY,
    station_id varchar(6) NOT NULL REFERENCES stations,
    sequence integer NOT NULL CHECK (sequence > 0),
    observed_at timestamptz NOT NULL,
    temperature_tenths smallint NOT NULL CHECK (temperature_tenths BETWEEN -600 AND 600),
    humidity smallint NOT NULL CHECK (humidity BETWEEN 0 AND 100),
    pressure smallint NOT NULL CHECK (pressure BETWEEN 800 AND 1100),
    UNIQUE (station_id, sequence),
    UNIQUE (station_id, observed_at)
);

-- Alerting only needs the station identifier from Observations.
CREATE TABLE frost_watches (
    station_id varchar(6) PRIMARY KEY,
    raise_at smallint NOT NULL,
    clear_at smallint NOT NULL,
    last_sequence integer NOT NULL DEFAULT 0,
    active_alert_id varchar(64),
    version integer NOT NULL DEFAULT 1,
    CHECK (raise_at < clear_at)
);

CREATE TABLE alerts (
    id varchar(64) PRIMARY KEY,
    station_id varchar(6) NOT NULL REFERENCES frost_watches,
    raised_at timestamptz NOT NULL,
    raised_temperature smallint NOT NULL,
    acknowledged_at timestamptz,
    resolved_at timestamptz,
    resolved_temperature smallint,
    version integer NOT NULL DEFAULT 1,
    CHECK (resolved_at >= raised_at),
    CHECK ((resolved_at IS NULL) = (resolved_temperature IS NULL))
);
CREATE UNIQUE INDEX one_open_alert_per_station ON alerts (station_id) WHERE resolved_at IS NULL;
CREATE INDEX alerts_by_time ON alerts (station_id, raised_at DESC);

-- A reading and its sole integration event share the same stable id.
CREATE TABLE outbox (
    position bigint GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    event_id varchar(64) UNIQUE NOT NULL,
    station_id varchar(6) NOT NULL,
    payload jsonb NOT NULL,
    recorded_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    published_at timestamptz,
    publications integer NOT NULL DEFAULT 0
);
CREATE INDEX pending_events ON outbox (position) WHERE published_at IS NULL;
CREATE INDEX events_by_station ON outbox (station_id, position DESC);

-- One subscription in this demo. More subscriptions would also key by subscriber.
CREATE TABLE inbox (
    event_id varchar(64) PRIMARY KEY,
    result text NOT NULL DEFAULT 'Checked',
    processed_at timestamptz NOT NULL DEFAULT clock_timestamp(),
    duplicates integer NOT NULL DEFAULT 0
);

-- Demo controls are isolated from the two business models.
CREATE TABLE simulator (
    station_id varchar(6) PRIMARY KEY REFERENCES stations,
    scenario text NOT NULL DEFAULT 'manual' CHECK (scenario IN ('manual', 'frost', 'warming', 'live')),
    step integer NOT NULL DEFAULT 0,
    next_at timestamptz NOT NULL DEFAULT now()
);
CREATE TABLE worker_control (
    id integer PRIMARY KEY CHECK (id = 1),
    paused boolean NOT NULL DEFAULT false
);
INSERT INTO worker_control (id) VALUES (1);
