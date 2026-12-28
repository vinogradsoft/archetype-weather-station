<script setup lang="ts">
import { watch } from 'vue'
import { Bell, CodeXml, History, LayoutDashboard, LoaderCircle, RefreshCw, X } from '@lucide/vue'
import StationBanner from './components/StationBanner.vue'
import Conditions from './components/Conditions.vue'
import FrostPanel from './components/FrostPanel.vue'
import Simulator from './components/Simulator.vue'
import DeveloperPanel from './components/DeveloperPanel.vue'
import HistoryView from './components/HistoryView.vue'
import AlertsView from './components/AlertsView.vue'
import { useWeather } from './useWeather'
import { language, t } from './i18n'

const tabs = [
  { key: 'overview', icon: LayoutDashboard },
  { key: 'history', icon: History },
  { key: 'alerts', icon: Bell },
] as const
const {
  dashboard,
  station,
  view,
  developer,
  queries,
  lastAction,
  history,
  alerts,
  page,
  from,
  to,
  busy,
  load,
  execute,
  navigate,
  selectStation,
  acknowledge,
  filter,
  problem,
  offline,
} = useWeather()

let revealDeveloper = false
function toggleDeveloper() {
  developer.value = !developer.value
  revealDeveloper = developer.value
}
watch(
  dashboard,
  () => {
    if (revealDeveloper) {
      revealDeveloper = false
      document.getElementById('developer')?.scrollIntoView({ block: 'nearest' })
    }
  },
  { flush: 'post' },
)
</script>

<template>
  <header class="app-header">
    <div class="wrap navbar">
      <button class="brand" @click="navigate('overview')">
        <img src="/favicon.svg" width="37" height="37" alt="" />
        {{ t('app.name') }}
      </button>
      <nav :aria-label="t('app.navigation')">
        <button
          v-for="tab in tabs"
          :key="tab.key"
          :aria-label="t(`nav.${tab.key}`)"
          :aria-current="tab.key === view ? 'page' : undefined"
          @click="navigate(tab.key)"
        >
          <component :is="tab.icon" :size="17" />
          {{ t(`nav.${tab.key}`) }}
          <span
            v-if="tab.key === 'alerts' && dashboard?.watch.activeAlertId"
            class="indicator"
            aria-hidden="true"
          ></span>
        </button>
      </nav>
      <div class="header-actions">
        <button
          role="switch"
          class="switch"
          :aria-checked="developer"
          :aria-label="t('app.developer')"
          :title="t('app.developer')"
          @click="toggleDeveloper"
        >
          <CodeXml :size="18" /><span>{{ t('app.developer') }}</span
          ><i aria-hidden="true"></i>
        </button>
        <div class="segments languages" role="group" :aria-label="t('app.language')">
          <button
            lang="en"
            aria-label="English"
            title="English"
            :aria-pressed="language === 'en'"
            @click="language = 'en'"
          >
            EN
          </button>
          <button
            lang="ru"
            aria-label="Русский"
            title="Русский"
            :aria-pressed="language === 'ru'"
            @click="language = 'ru'"
          >
            RU
          </button>
        </div>
      </div>
    </div>
  </header>

  <main class="wrap">
    <div v-if="offline" role="alert" class="notice">
      {{ t('app.offline') }}
      <button class="link" @click="load"><RefreshCw :size="16" /> {{ t('app.retry') }}</button>
    </div>
    <div v-if="problem" class="notice" role="alert">
      {{ problem }}
      <button :aria-label="t('app.dismiss')" @click="problem = ''"><X :size="18" /></button>
    </div>
    <template v-if="dashboard && station">
      <StationBanner
        :station="station"
        :stations="dashboard.stations"
        :disabled="busy"
        @select="selectStation"
      />
      <div v-if="dashboard.workerPaused" class="notice">
        {{ t('app.paused') }}
        <button
          class="link"
          :disabled="busy"
          @click="
            execute({ label: 'ResumeWorker', method: 'PUT', path: '/demo/worker', body: { paused: false } })
          "
        >
          {{ t('app.resume') }}
        </button>
      </div>

      <template v-if="view === 'overview'">
        <div class="overview">
          <Conditions
            :key="station.id"
            :station="station"
            :watch="dashboard.watch"
            :series="dashboard.series"
          />
          <FrostPanel
            :station="station"
            :watch="dashboard.watch"
            :alert="dashboard.latestAlert"
            :busy="busy"
            @acknowledge="acknowledge"
            @history="navigate('alerts')"
          />
        </div>
        <Simulator
          :key="station.id"
          :station="station"
          :watch="dashboard.watch"
          :scenario="dashboard.scenario"
          :busy="busy"
          @action="execute"
        />
      </template>
      <HistoryView
        v-else-if="view === 'history'"
        :data="history"
        :from="from"
        :to="to"
        @change="page = $event"
        @filter="filter"
      />
      <AlertsView v-else :data="alerts" :busy="busy" @change="page = $event" @acknowledge="acknowledge" />

      <DeveloperPanel
        id="developer"
        v-if="developer"
        :key="station.id"
        :station-id="station.id"
        :data="dashboard"
        :last-action="lastAction"
        :busy="busy"
        :queries="queries"
        @action="execute"
      />
    </template>
    <p v-else-if="!offline" class="loading" aria-live="polite">
      <LoaderCircle :size="20" /> {{ t('app.loading') }}
    </p>
  </main>

  <footer class="wrap">
    <span>Archetype <span class="muted">/</span> Weather Station</span>
    <span>{{ t('app.footer') }}</span>
  </footer>
</template>
