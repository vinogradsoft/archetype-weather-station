import test from 'node:test'
import assert from 'node:assert/strict'
import { computed } from 'vue'
import { language, stationName, t } from '../src/i18n.ts'
import en from '../../api/translations/ui.en.json' with { type: 'json' }
import ru from '../../api/translations/ui.ru.json' with { type: 'json' }

test.afterEach(() => {
  language.value = 'en'
})

test('each English UI message has a Russian translation with the same placeholders', () => {
  const placeholders = (text: string) => [...new Set(text.match(/%[a-z]+%/g))].sort()
  assert.deepEqual(Object.keys(en).sort(), Object.keys(ru).sort())
  for (const [id, message] of Object.entries(en)) {
    assert.ok(message.trim() && ru[id].trim(), id)
    assert.doesNotMatch(message, /[а-яё]/i, id)
    assert.deepEqual(placeholders(message), placeholders(ru[id]), id)
  }
})

test('switching language updates translated values in place', () => {
  const label = computed(() => t('pager.page', { '%page%': 2, '%last%': 7 }))
  assert.equal(label.value, 'Page 2 of 7')
  assert.equal(t('event.duplicates', { '%count%': 1 }), '1 duplicate')
  assert.equal(t('event.duplicates', { '%count%': 2 }), '2 duplicates')
  language.value = 'ru'
  assert.equal(label.value, 'Страница 2 из 7')
  assert.equal(t('event.duplicates', { '%count%': 2 }), 'Повторов 2')
})

test('only seed names are translated, including on databases created before the language switch', () => {
  const orchard = { id: 'MSK-01', name: 'Яблоневый сад' }
  assert.equal(stationName(orchard), 'Apple Orchard')
  assert.equal(stationName({ ...orchard, name: 'South block' }), 'South block')
  assert.equal(stationName({ id: 'TST-01', name: 'Сад' }), 'Сад')
  language.value = 'ru'
  assert.equal(stationName(orchard), 'Яблоневый сад')
})
