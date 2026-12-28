import test from 'node:test'
import assert from 'node:assert/strict'
import { calendar, day, decimal, degrees, time, presets, seriesFor, deliveryState } from '../src/format.ts'
import { language } from '../src/i18n.ts'

test.afterEach(() => {
  language.value = 'en'
})

test('the locale changes the calendar and decimals, but keeps Moscow time', () => {
  const instant = '2026-12-01T22:03:00Z'
  assert.equal(language.value, 'en')
  assert.equal(time(instant, true), '01:03:00')
  assert.equal(calendar(instant), '02/12/2026')
  assert.equal(day(instant), '2 December')
  assert.equal(degrees(-2.3), '−2.3 °C')
  assert.equal(decimal(0.125), '0.125')
  language.value = 'ru'
  assert.equal(calendar(instant), '02.12.2026')
  assert.equal(day(instant), '2 декабря')
  assert.equal(decimal(0.125), '0,125')
  assert.equal(degrees(0), '0 °C')
  assert.equal(degrees(-2.3), '−2,3 °C')
  assert.equal(degrees(null), '—')
  assert.equal(time(instant), '01:03')
})

test('suggestions follow the selected station thresholds', () => {
  assert.deepEqual(presets({ raiseAt: 0, clearAt: 2 }), [-1, -2, 1, 3])
  assert.deepEqual(presets({ raiseAt: 5, clearAt: 7 }), [4, 3, 6, 8])
})

test('periods are relative to the last sample', () => {
  const samples = Array.from({ length: 24 }, (_, i) => ({ observedAt: new Date(i * 900000).toISOString() }))
  assert.equal(seriesFor(samples, 'day').length, 24)
  assert.equal(seriesFor(samples, 'hour').length, 5)
  assert.equal(seriesFor(samples, 'recent').length, 12)
  assert.deepEqual(seriesFor([], 'hour'), [])
})

test('a republished message is only marked as skipped after the worker confirms it', () => {
  const item = { publishedAt: '12:00', processedAt: '12:01', publications: 2, duplicates: 0 }
  assert.equal(deliveryState(item), 'Replay sent')
  assert.equal(deliveryState({ ...item, duplicates: 1 }), 'Duplicate skipped')
  assert.equal(deliveryState({ ...item, publishedAt: null }), 'Replay in Outbox')
  language.value = 'ru'
  assert.equal(deliveryState(item), 'Повтор отправлен')
  assert.equal(deliveryState({ ...item, duplicates: 1 }), 'Повтор пропущен')
  assert.equal(deliveryState({ ...item, publishedAt: null }), 'Повтор в Outbox')
})
