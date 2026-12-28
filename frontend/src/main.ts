import { createApp, watch } from 'vue'
import '@fontsource-variable/onest'
import './style.css'
import App from './App.vue'
import { language, t } from './i18n'
import { preference, remember } from './preferences'

language.value = preference('weather.language') === 'ru' ? 'ru' : 'en'
watch(
  language,
  (value, previous) => {
    document.documentElement.lang = value
    document.title = t('app.name') + ' · Archetype'
    if (previous !== undefined) remember('weather.language', value)
  },
  { immediate: true },
)

createApp(App).mount('#app')
