import { computed, onUnmounted, ref, shallowRef, watch } from 'vue'
import type {
  Action,
  Dashboard,
  FrostAlert,
  History,
  Listing,
  Page,
  RecordedAction,
  ResponseData,
} from './types'
import { ApiError, request } from './api'
import { language, t } from './i18n'
import { preference, remember } from './preferences'

export function useWeather() {
  const stationId = ref(preference('weather.station') || 'MSK-01')
  const developer = ref(preference('weather.developer') === 'on')
  const view = ref<Page>('overview')
  const page = ref(1)
  const from = ref('')
  const to = ref('')
  const dashboard = shallowRef<Dashboard | null>(null)
  const history = shallowRef<History | null>(null)
  const alerts = shallowRef<Listing<FrostAlert> | null>(null)
  const lastAction = shallowRef<RecordedAction | null>(null)
  const busy = ref(false)
  const problem = ref('')
  const offline = ref(false)
  const station = computed(() => dashboard.value?.stations.find((s) => s.id === stationId.value))
  const queries = computed(() => {
    if (view.value === 'history') return history.value?.sql ?? []
    if (view.value === 'alerts') return alerts.value?.sql ?? []
    return dashboard.value?.sql ?? []
  })
  let timer: ReturnType<typeof setTimeout>
  let pending: AbortController | undefined

  function cancelLoad() {
    clearTimeout(timer)
    pending?.abort()
  }

  async function load() {
    cancelLoad()
    const abort = new AbortController()
    pending = abort
    const path = '/stations/' + encodeURIComponent(stationId.value)
    const get = <T>(url: string) => request<T>(url, developer.value, { signal: abort.signal })
    try {
      const filter = new URLSearchParams({ page: String(page.value) })
      if (from.value) filter.set('from', from.value)
      if (to.value) filter.set('to', to.value)
      const [data, records, events] = await Promise.all([
        get<Dashboard>(path),
        view.value === 'history' ? get<History>(path + '/readings?' + filter) : null,
        view.value === 'alerts' ? get<Listing<FrostAlert>>(path + '/alerts?page=' + page.value) : null,
      ])
      if (abort.signal.aborted) return
      dashboard.value = data
      history.value = records
      alerts.value = events
      offline.value = false
    } catch {
      if (!abort.signal.aborted) offline.value = true
    } finally {
      if (!abort.signal.aborted) {
        const waiting =
          station.value && dashboard.value && station.value.sequence > dashboard.value.watch.lastSequence
        const quick = !offline.value && waiting && !dashboard.value?.workerPaused
        timer = setTimeout(load, document.hidden ? 12000 : quick ? 550 : 3000)
      }
    }
  }

  async function execute(command: Action) {
    if (busy.value) return
    cancelLoad()
    busy.value = true
    problem.value = ''
    try {
      const data = await request<ResponseData>(command.path, developer.value, {
        method: command.method || 'POST',
        body: JSON.stringify(command.body || {}),
      })
      if (developer.value && data.sql) lastAction.value = { label: command.label, sql: data.sql }
    } catch (error) {
      problem.value = error instanceof ApiError ? error.message : t('app.sendFailed')
    } finally {
      await load()
      busy.value = false
    }
  }

  function selectStation(id: string) {
    if (id === stationId.value) return
    remember('weather.station', id)
    lastAction.value = null
    problem.value = ''
    page.value = 1
    stationId.value = id
  }

  function navigate(newView: Page) {
    page.value = 1
    view.value = newView
    problem.value = ''
  }

  function filter(start: string, end: string) {
    from.value = start
    to.value = end
    page.value = 1
  }

  function acknowledge(id: string) {
    return execute({ label: 'AcknowledgeAlert', path: '/alerts/' + id + '/acknowledge' })
  }

  watch(language, () => {
    problem.value = ''
  })
  watch(developer, (enabled) => {
    remember('weather.developer', enabled ? 'on' : 'off')
    if (!enabled) lastAction.value = null
  })
  watch(
    [view, page, from, to, stationId, developer],
    () => {
      history.value = null
      alerts.value = null
      void load()
    },
    { immediate: true },
  )
  onUnmounted(cancelLoad)

  return {
    developer,
    station,
    view,
    page,
    from,
    to,
    dashboard,
    history,
    alerts,
    busy,
    problem,
    offline,
    queries,
    lastAction,
    load,
    navigate,
    filter,
    selectStation,
    acknowledge,
    execute,
  }
}
