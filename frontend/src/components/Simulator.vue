<script setup lang="ts">
import { t } from '../i18n'
import { computed, ref } from 'vue'
import { ChevronDown, Pause, Play, Radio, SlidersHorizontal, Square } from '@lucide/vue'
import { degrees, presets } from '../format'
import type { Action, Sample, Scenario, Station, Watch } from '../types'

const props = defineProps<{ station: Station; watch: Watch; scenario: Scenario; busy: boolean }>()
const emit = defineEmits<{ action: [command: Action] }>()
const manual = ref(false)
const sample = ref<Sample>({ ...current() })
const suspended = computed(() => props.station.status === 'suspended')
const automated = computed(() => props.scenario !== 'manual')
const selected = ref<Scenario>('frost')
const scenarios = ['frost', 'warming', 'live'] as const
const endpoint = computed(() => '/stations/' + props.station.id)

function current(): Sample {
  const { temperature, humidity, pressure } = props.station
  return { temperature, humidity, pressure }
}

function toggleManual() {
  manual.value = !manual.value
  if (manual.value) sample.value = current()
}

function send(values: Sample) {
  const id = Array.from(crypto.getRandomValues(new Uint8Array(16)), (n) =>
    n.toString(16).padStart(2, '0'),
  ).join('')
  emit('action', { label: 'RecordReading', path: endpoint.value + '/readings', body: { id, ...values } })
}

function changeScenario() {
  manual.value = false
  emit('action', {
    label: 'SetScenario',
    method: 'PUT',
    path: endpoint.value + '/simulation',
    body: { scenario: automated.value ? 'manual' : selected.value },
  })
}

function toggleStation() {
  emit('action', {
    label: suspended.value ? 'ResumeStation' : 'SuspendStation',
    method: 'PUT',
    path: endpoint.value + '/state',
    body: { active: suspended.value },
  })
}
</script>

<template>
  <section class="panel simulator">
    <div class="section-title">
      <h2><Radio />{{ t('simulator.title') }}</h2>
      <button class="link quiet" :disabled="busy" @click="toggleStation">
        <component :is="suspended ? Play : Pause" :size="14" />
        {{ t(suspended ? 'simulator.resume' : 'simulator.pause') }}
      </button>
    </div>
    <div v-if="suspended" class="paused">
      {{ t('simulator.paused') }}
    </div>
    <div v-else class="sim-content">
      <div class="quick">
        <span class="label">{{ t('simulator.sendReading') }}</span>
        <div class="controls">
          <button
            v-for="(value, i) of presets(watch)"
            :key="value"
            :disabled="busy || automated"
            class="degree"
            :class="{ cool: i < 2 }"
            @click="send({ ...current(), temperature: value })"
          >
            {{ degrees(value) }}
          </button>
          <button
            class="secondary settings"
            :aria-expanded="manual"
            :disabled="automated || busy"
            :aria-label="t('simulator.custom')"
            :title="t('simulator.custom')"
            @click="toggleManual"
          >
            <SlidersHorizontal :size="17" />
          </button>
        </div>
      </div>
      <div class="auto">
        <span class="label"
          >{{ t('simulator.scenario') }}
          <span v-if="automated" class="active-run">· {{ t('simulator.interval') }}</span></span
        >
        <div class="controls">
          <div class="select-wrap">
            <select
              :aria-label="t('simulator.scenario')"
              :value="automated ? scenario : selected"
              :disabled="automated || busy"
              @change="selected = ($event.target as HTMLSelectElement).value as Scenario"
            >
              <option v-for="key in scenarios" :key="key" :value="key">{{ t(`simulator.${key}`) }}</option>
            </select>
            <ChevronDown :size="16" />
          </div>
          <button class="primary" :disabled="busy" @click="changeScenario">
            <component :is="automated ? Square : Play" :size="15" />
            {{ t(automated ? 'simulator.stop' : 'simulator.start') }}
          </button>
        </div>
      </div>
    </div>
    <form v-if="manual && !suspended" class="custom" @submit.prevent="send(sample)">
      <label
        >{{ t('reading.temperature') }}, °C<input
          v-model.number="sample.temperature"
          type="number"
          step="0.1"
          min="-60"
          max="60"
          required
      /></label>
      <label
        >{{ t('reading.humidity') }}, %<input
          v-model.number="sample.humidity"
          type="number"
          min="0"
          max="100"
          required
      /></label>
      <label
        >{{ t('reading.pressure') }}, {{ t('reading.hpa')
        }}<input v-model.number="sample.pressure" type="number" min="800" max="1100" required
      /></label>
      <button class="primary" :disabled="busy">{{ t('simulator.send') }}</button>
    </form>
  </section>
</template>

<style scoped>
h2 {
  display: flex;
  gap: 10px;
  align-items: center;
}
h2 svg {
  width: 21px;
  color: var(--green);
}
.quiet {
  font-size: 13px;
}
.sim-content {
  display: grid;
  grid-template-columns: 1fr 1fr;
  margin-top: 20px;
  align-items: end;
}
.controls {
  display: flex;
  align-items: center;
  gap: 9px;
}
.quick {
  padding-right: clamp(18px, 3vw, 40px);
  border-right: 1px solid var(--line);
}
.auto {
  padding-left: clamp(18px, 3vw, 40px);
}
.active-run {
  color: var(--green);
}
.degree {
  flex: 1;
  min-height: 42px;
  padding: 8px 6px;
  font-weight: 600;
  background: #ebf5f1;
  color: #11634f;
  border-radius: 10px;
  font-size: 15px;
  letter-spacing: -0.02em;
  white-space: nowrap;
}
.degree.cool {
  background: #edf4fe;
  color: #285c95;
}
.degree:not(:disabled):hover,
.settings[aria-expanded='true'] {
  box-shadow: inset 0 0 0 1.3px currentColor;
}
.degree:not(:disabled):active {
  transform: translateY(1px);
}
.settings {
  padding-inline: 12px;
}
.label {
  font-size: 13px;
  display: block;
  color: var(--secondary);
  margin-bottom: 8px;
}
.select-wrap {
  position: relative;
  flex: 1;
  min-width: 0;
}
.select-wrap svg {
  position: absolute;
  right: 14px;
  top: 13px;
  pointer-events: none;
}
select {
  width: 100%;
  appearance: none;
  padding-right: 34px;
  text-overflow: ellipsis;
}
.custom {
  border-top: 1px solid var(--line);
  margin-top: 20px;
  padding-top: 20px;
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr)) auto;
  gap: 16px;
  align-items: end;
}
.custom input {
  min-width: 0;
  width: 100%;
}
.paused {
  margin-top: 20px;
  color: var(--secondary);
}
@media (max-width: 900px) {
  .sim-content {
    grid-template-columns: 1fr;
    gap: 18px;
  }
  .controls {
    gap: 8px;
  }
  .quick,
  .auto {
    border: 0;
    padding: 0;
  }
}
@media (max-width: 620px) {
  .custom {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .quiet {
    font-size: 12px;
  }
  .degree {
    font-size: 14px;
  }
  .settings {
    padding: 10px;
  }
  .controls {
    gap: 6px;
  }
  .auto .primary {
    padding-inline: 12px;
  }
  .select-wrap select {
    font-size: 13px;
  }
}
@media (max-width: 414px) {
  .auto .controls {
    flex-direction: column;
    align-items: stretch;
  }
  .settings {
    padding: 8px;
    min-width: 34px;
  }
  .degree {
    font-size: 13px;
    padding-inline: 2px;
  }
  .custom {
    grid-template-columns: 1fr;
  }
}
</style>
