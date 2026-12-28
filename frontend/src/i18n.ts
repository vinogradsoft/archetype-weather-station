import { ref } from 'vue'
import { createTranslator, type Messages } from '@symfony/ux-translator'
import en from '../../api/translations/ui.en.json' with { type: 'json' }
import ru from '../../api/translations/ui.ru.json' with { type: 'json' }

export type Language = 'en' | 'ru'
export type MessageId = keyof typeof en
export const language = ref<Language>('en')

// The Vite build reads the same JSON catalogues as Symfony, without a second HTTP request.
const messages: Messages = {}
for (const id of Object.keys(en) as MessageId[]) {
  messages[id] = { translations: { ui: { en: en[id], ru: ru[id] } } }
}
const translator = createTranslator({ messages, defaultLocale: 'en', localeFallbacks: { ru: 'en' } })

export function t(id: MessageId, parameters: Record<string, string | number> = {}): string {
  return translator.trans(id, parameters, 'ui', language.value)
}

export function stationName(station: { id: string; name: string }): string {
  const key = `station.${station.id}` as MessageId
  // Translate the seeded labels only. A name edited by the user belongs to the station.
  return station.name === ru[key] ? t(key) : station.name
}
