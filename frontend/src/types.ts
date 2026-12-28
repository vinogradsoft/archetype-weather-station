export type Page = 'overview' | 'history' | 'alerts'
export type Scenario = 'manual' | 'frost' | 'warming' | 'live'

export interface Sample {
  temperature: number
  humidity: number
  pressure: number
}

export interface Reading extends Sample {
  id: string
  observedAt: string
  sequence: number
}

export interface Station extends Reading {
  name: string
  latitude: number
  longitude: number
  status: 'active' | 'suspended'
}

export interface Watch {
  raiseAt: number
  clearAt: number
  lastSequence: number
  activeAlertId: string | null
}

export interface FrostAlert {
  id: string
  stationId: string
  raisedAt: string
  raisedTemperature: number
  acknowledgedAt: string | null
  resolvedAt: string | null
  resolvedTemperature: number | null
}

export interface ReadingRecorded {
  eventId: string
  stationId: string
  sequence: number
  observedAt: string
  temperatureTenths: number
}

export interface Delivery {
  id: string
  payload: ReadingRecorded
  sequence: number
  temperature: number
  recordedAt: string
  publishedAt: string | null
  publications: number
  processedAt: string | null
  result: 'FrostAlertRaised' | 'FrostAlertResolved' | 'Checked' | null
  duplicates: number | null
}

export interface Statement {
  kind: string
  sql: string
  ms: number
}

export interface ResponseData {
  sql?: Statement[]
}

export interface Dashboard extends ResponseData {
  stations: Station[]
  watch: Watch
  latestAlert: FrostAlert | null
  series: Reading[]
  scenario: Scenario
  workerPaused: boolean
  deliveries: Delivery[]
}

export interface Listing<T> extends ResponseData {
  items: T[]
  total: number
  page: number
  pageSize: number
}

export interface History extends Listing<Reading> {
  statistics: {
    count: number
    minimum: number | null
    average: number | null
    maximum: number | null
  }
}

export interface Action {
  label: string
  path: string
  body?: Record<string, unknown>
  method?: 'PUT' | 'POST'
}

export interface RecordedAction {
  label: string
  sql: Statement[]
}
