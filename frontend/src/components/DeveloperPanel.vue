<script setup lang="ts">
import { t } from '../i18n'
import { computed, ref, watch } from 'vue'
import WorkExample from './WorkExample.vue'
import {
  ArrowRight,
  Braces,
  Check,
  ChevronDown,
  CodeXml,
  Database,
  Pause,
  Play,
  Repeat2,
  Workflow,
} from '@lucide/vue'
import type { Action, Dashboard, RecordedAction, Statement } from '../types'
import { decimal, degrees, deliveryState, time } from '../format'

const props = defineProps<{
  data: Dashboard
  stationId: string
  busy: boolean
  lastAction: RecordedAction | null
  queries: Statement[]
}>()
const emit = defineEmits<{ action: [command: Action] }>()
const tab = ref<'path' | 'sql' | 'work'>('path')
const chosen = ref('')
const current = computed(
  () => props.data.deliveries.find((item) => item.id === chosen.value) || props.data.deliveries[0],
)
// The trace keeps the eight most recent events of the selected station.
watch(current, (item) => {
  if (chosen.value && item?.id !== chosen.value) chosen.value = ''
})

function pause() {
  emit('action', {
    label: props.data.workerPaused ? 'ResumeWorker' : 'PauseWorker',
    method: 'PUT',
    path: '/demo/worker',
    body: { paused: !props.data.workerPaused },
  })
}
function replay() {
  emit('action', { label: 'ReplayEvent', path: '/demo/events/' + current.value.id + '/replay' })
}
</script>

<template>
  <section class="panel developer" :aria-label="t('app.developer')">
    <div class="section-title">
      <h2><CodeXml /> {{ t('app.developer') }}</h2>
      <div class="segments">
        <button :aria-pressed="tab === 'path'" @click="tab = 'path'">
          <Workflow :size="15" />{{ t('event.path') }}
        </button>
        <button :aria-pressed="tab === 'work'" @click="tab = 'work'">Unit of Work</button>
        <button :aria-pressed="tab === 'sql'" @click="tab = 'sql'"><Database :size="15" />SQL</button>
      </div>
    </div>
    <WorkExample v-if="tab === 'work'" :station-id="stationId" />
    <template v-else-if="tab === 'path' && current">
      <div class="event-select">
        <select v-model="chosen" :aria-label="t('event.select')">
          <option value="">{{ t('reading.latest') }}</option>
          <option v-for="event of data.deliveries" :key="event.id" :value="event.id">
            {{ t('reading.number', { '%sequence%': event.sequence }) }} ·
            {{ time(event.payload.observedAt, true) }} ·
            {{ degrees(event.temperature) }}
          </option>
        </select>
        <code>{{ current.id }}</code>
      </div>
      <div class="flow" aria-live="polite">
        <div>
          <h3>Observations</h3>
          <code>RecordReading</code>
          <span
            >{{ t('event.reading', { '%sequence%': current.sequence }) }} ·
            {{ degrees(current.temperature) }}</span
          >
          <small>Outbox · {{ time(current.recordedAt, true) }}</small>
        </div>
        <ArrowRight />
        <div>
          <h3>RabbitMQ</h3>
          <code>ReadingRecorded</code>
          <span>{{ t(current.publishedAt ? 'event.confirmed' : 'event.publishing') }}</span>
          <small
            >{{ t('event.publications', { '%count%': current.publications })
            }}<template v-if="current.publishedAt"> · {{ time(current.publishedAt, true) }}</template></small
          >
        </div>
        <ArrowRight />
        <div>
          <h3>Alerting</h3>
          <code>{{ current.result || 'EvaluateReading' }}</code>
          <span>{{ current.result ? t(`event.result.${current.result}`) : t('event.processing') }}</span>
          <small v-if="current.processedAt"
            >Inbox · {{ time(current.processedAt, true) }} ·
            {{ t('event.duplicates', { '%count%': current.duplicates ?? 0 }) }}</small
          >
          <small v-else>{{ t('event.noInbox') }}</small>
        </div>
      </div>
      <div class="dev-actions">
        <button class="secondary" :disabled="busy" @click="pause">
          <component :is="data.workerPaused ? Play : Pause" :size="15" />
          {{ t(data.workerPaused ? 'event.resume' : 'event.pause') }}
        </button>
        <button
          class="secondary"
          :disabled="busy || !current.processedAt || !current.publishedAt"
          @click="replay"
        >
          <Repeat2 :size="16" /> {{ t('event.replay') }}
        </button>
        <span class="state"><Check v-if="current.processedAt" :size="16" />{{ deliveryState(current) }}</span>
      </div>
      <p class="note">{{ t('event.note') }}</p>
      <details class="payload">
        <summary><Braces :size="17" /> {{ t('event.payload') }} <ChevronDown :size="16" /></summary>
        <div class="payload-content">
          <pre>{{ JSON.stringify(current.payload, null, 2) }}</pre>
          <div>
            <h3>{{ t('event.received') }}</h3>
            <p>
              {{ t('event.encoded', { '%value%': degrees(current.temperature) }) }}
              <code
                >temperatureTenths = <strong>{{ current.payload.temperatureTenths }}</strong></code
              >.
            </p>
            <p><code>eventId</code> {{ t('event.identity') }} <code>sequence</code> {{ t('event.order') }}</p>
          </div>
        </div>
      </details>
    </template>
    <div v-else-if="tab === 'sql'" class="sql">
      <div
        v-for="set in [
          ...(lastAction
            ? [
                {
                  key: 'command',
                  title: t('sql.command', { '%name%': lastAction.label }),
                  rows: lastAction.sql,
                },
              ]
            : []),
          { key: 'current', title: t('sql.current'), rows: queries },
        ]"
        :key="set.key"
      >
        <h3>{{ set.title }}</h3>
        <details v-for="(entry, i) in set.rows" :key="i + entry.sql">
          <summary>
            <Braces :size="15" />
            <code>{{ entry.sql }}</code>
            <span>{{ decimal(entry.ms) }} {{ t('sql.ms') }}</span>
          </summary>
          <pre>{{ entry.sql }}</pre>
        </details>
      </div>
      <p class="note">{{ t('sql.note') }}</p>
    </div>
  </section>
</template>

<style scoped>
h2,
.dev-actions,
.event-select,
.state,
summary {
  display: flex;
  align-items: center;
  gap: 10px;
}
h2 svg,
.flow > svg {
  color: var(--green);
}
h3 {
  font-weight: 620;
  font-size: 15px;
}
.event-select,
.dev-actions {
  flex-wrap: wrap;
  margin-top: 18px;
}
.event-select code {
  font-size: 12px;
  color: var(--secondary);
  overflow-wrap: anywhere;
}
.segments {
  max-width: 100%;
  flex-wrap: wrap;
}
.state {
  font-size: 13px;
  color: var(--green);
  margin-left: auto;
  gap: 5px;
}
.flow {
  display: grid;
  grid-template-columns: 1fr auto 1fr auto 1fr;
  align-items: center;
  gap: 15px;
  margin-top: 18px;
}
.flow > div {
  display: grid;
  gap: 7px;
  min-width: 0;
  padding: 18px;
  border-radius: 13px;
  background: #eef6f3;
}
.flow code {
  font-size: 13px;
  color: #10594c;
  overflow-wrap: anywhere;
}
.flow small,
.note {
  color: var(--secondary);
  font-size: 12px;
}
.note {
  margin-top: 13px;
}
.payload {
  margin-top: 18px;
}
.payload summary {
  color: var(--green);
  font-weight: 550;
  padding-bottom: 0;
}
.payload summary svg:last-child {
  margin-left: auto;
}
.payload[open] summary svg:last-child {
  transform: rotate(180deg);
}
.payload-content {
  display: grid;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr);
  gap: 24px;
  align-items: center;
  margin-top: 14px;
}
.payload-content p {
  font-size: 13px;
  line-height: 1.6;
  color: var(--secondary);
  margin-top: 8px;
  overflow-wrap: anywhere;
}
.payload-content code {
  display: inline-block;
  color: var(--green);
}
.sql {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 18px;
  margin-top: 20px;
}
.sql h3 {
  margin-bottom: 10px;
}
summary {
  font-size: 13px;
  border-top: 1px solid var(--line);
  padding: 11px 0;
  cursor: pointer;
}
summary code {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
summary span {
  color: var(--secondary);
  white-space: nowrap;
}
summary::-webkit-details-marker {
  display: none;
}
pre {
  font-size: 13px;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  background: #193831;
  color: #edf7ef;
  border-radius: 10px;
  padding: 16px;
  line-height: 1.65;
}
@media (max-width: 860px) {
  .flow {
    gap: 7px;
  }
  .flow > div {
    padding: 14px;
  }
  .flow > svg {
    width: 17px;
  }
}
@media (max-width: 420px) {
  .segments svg {
    display: none;
  }
  .segments button {
    padding-inline: 6px;
  }
}
@media (max-width: 740px) {
  .payload-content {
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
  }
  .payload pre {
    font-size: 12px;
    padding: 12px;
  }
  .flow {
    grid-template-columns: 1fr;
  }
  .flow > svg {
    display: none;
  }
  .state {
    margin: 0;
  }
  .dev-actions {
    gap: 8px;
  }
  .event-select {
    align-items: flex-start;
  }
  .flow > div {
    gap: 4px;
  }
  .event-select code {
    max-width: 100%;
  }
}
</style>
