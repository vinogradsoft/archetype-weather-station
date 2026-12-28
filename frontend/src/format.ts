import { language, t } from './i18n.ts'
import type { Delivery, Reading, Watch } from './types'

function formatters(locale: string) {
  const clock = (options: Intl.DateTimeFormatOptions) =>
    new Intl.DateTimeFormat(locale, { timeZone: 'Europe/Moscow', ...options })
  return {
    hm: clock({ hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }),
    hms: clock({ hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }),
    day: clock({ day: 'numeric', month: 'long' }),
    calendar: clock({ year: 'numeric', month: '2-digit', day: '2-digit' }),
    number: new Intl.NumberFormat(locale),
    temperature: new Intl.NumberFormat(locale, { maximumFractionDigits: 1 }),
  }
}

const formats = { en: formatters('en-GB'), ru: formatters('ru-RU') }
export const time = (iso: string, seconds = false) =>
  formats[language.value][seconds ? 'hms' : 'hm'].format(new Date(iso))
export const day = (iso: string) => formats[language.value].day.format(new Date(iso))
export const calendar = (iso: string) => formats[language.value].calendar.format(new Date(iso))
export const decimal = (value: number) => formats[language.value].number.format(value)

export function degrees(value: number | null, unit = true): string {
  if (value == null) return '—'
  const sign = value < 0 ? '−' : value > 0 ? '+' : ''
  return sign + formats[language.value].temperature.format(Math.abs(value)) + (unit ? ' °C' : '')
}

export function presets(watch: Watch): number[] {
  return [watch.raiseAt - 1, watch.raiseAt - 2, (watch.raiseAt + watch.clearAt) / 2, watch.clearAt + 1]
}

export function seriesFor(samples: Reading[], range: 'day' | 'hour' | 'recent'): Reading[] {
  if (range === 'recent') return samples.slice(-12)
  if (range === 'day' || !samples.length) return samples
  const start = Date.parse(samples.at(-1)!.observedAt) - 3600000
  return samples.filter((sample) => Date.parse(sample.observedAt) >= start)
}

export function deliveryState(item: Delivery) {
  if (!item.publishedAt) return t(item.publications ? 'delivery.requeued' : 'delivery.outbox')
  if (!item.processedAt) return t('delivery.pending')
  if (item.publications > 1 + (item.duplicates ?? 0)) return t('delivery.replayed')
  if (item.duplicates) return t('delivery.ignored')
  return t('delivery.processed')
}
