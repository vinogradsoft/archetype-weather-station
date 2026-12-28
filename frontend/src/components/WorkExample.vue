<script setup lang="ts">
import { t } from '../i18n'
import { computed, ref } from 'vue'
import { FlaskConical } from '@lucide/vue'
import { request } from '../api'
import type { ResponseData, Station } from '../types'

type Status = Station['status']
interface Snapshot {
  object: Status
  row: Status
}
interface Report extends ResponseData {
  sameInstance: boolean
  initial: Status
  beforeFlush: Snapshot
  afterFlush: Snapshot
  afterRollback: Snapshot
  afterReload: Snapshot
}

const props = defineProps<{ stationId: string }>()
const running = ref(false)
const failed = ref(false)
const report = ref<Report>()
const steps = computed(() => {
  const r = report.value
  if (!r) return []
  return [
    {
      code: r.initial === 'active' ? '$station->suspend()' : '$station->resume()',
      label: t('work.changed'),
      ...r.beforeFlush,
    },
    { code: '$work->flush(…)', label: t('work.flushed'), ...r.afterFlush },
    { code: '$tx->rollBack()', label: t('work.rolledBack'), ...r.afterRollback },
    {
      code: '$work->clearManagedState()',
      label: t('work.reloaded'),
      ...r.afterReload,
    },
  ]
})

async function run() {
  failed.value = false
  running.value = true
  try {
    report.value = await request<Report>('/demo/stations/' + props.stationId + '/unit-of-work', true, {
      method: 'POST',
      body: '{}',
    })
  } catch {
    failed.value = true
  } finally {
    running.value = false
  }
}
</script>

<template>
  <div class="work">
    <h3>{{ t('work.title') }}</h3>
    <p>
      {{ t('work.before') }} <code>flush()</code> {{ t('work.after') }} <code>status</code>
      {{ t('work.connection') }}
    </p>
    <button class="primary" :disabled="running" @click="run">
      <FlaskConical :size="16" /> {{ t(report ? 'work.repeat' : 'work.run') }}
    </button>
    <p v-if="failed" role="alert">{{ t('work.failed') }}</p>
    <div v-if="report" aria-live="polite">
      <div class="identity">
        <code>$stations->find($id) === $station</code>
        <strong>{{ String(report.sameInstance) }}</strong>
      </div>
      <p>
        {{ t('work.identity') }} <code>{{ report.initial }}</code>.
      </p>
      <div class="row heading">
        <span>{{ t('work.step') }}</span
        ><span>PHP</span><span>PostgreSQL</span>
      </div>
      <div v-for="step of steps" :key="step.code" class="row">
        <span
          ><code>{{ step.code }}</code
          ><small>{{ step.label }}</small></span
        >
        <code>{{ step.object }}</code>
        <code :class="{ different: step.object !== step.row }">{{ step.row }}</code>
      </div>
      <p>
        {{ t('work.row') }} <code>{{ report.afterRollback.row }}</code>. {{ t('work.object') }}
        <code>{{ report.afterRollback.object }}</code>. {{ t('work.map') }} <code>find()</code>
        {{ t('work.new') }}
      </p>
      <details>
        <summary>{{ t('work.queries') }} · {{ report.sql?.length }}</summary>
        <pre v-for="(statement, index) of report.sql" :key="index">{{ statement.sql }}</pre>
      </details>
    </div>
  </div>
</template>

<style scoped>
.work {
  margin-top: 24px;
}
h3 {
  font-weight: 600;
  letter-spacing: -0.02em;
  font-size: 17px;
}
p {
  max-width: 760px;
  color: var(--secondary);
  margin: 9px 0 16px;
  line-height: 1.6;
  overflow-wrap: anywhere;
}
.identity {
  display: flex;
  gap: 14px;
  flex-wrap: wrap;
  align-items: center;
  margin-top: 20px;
  padding: 14px 18px;
  background: #eef6f3;
  border-radius: 10px;
  overflow-wrap: anywhere;
}
strong {
  color: var(--green);
}
code {
  font-size: 13px;
}
.row {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr;
  border-bottom: 1px solid var(--line);
  align-items: center;
  gap: 12px;
  overflow-wrap: anywhere;
  padding: 14px 0;
}
.row small {
  display: block;
  margin-top: 4px;
  color: var(--secondary);
}
.heading {
  font-size: 13px;
  color: var(--secondary);
  font-weight: 550;
}
.different {
  color: #9b5a11;
}
summary {
  cursor: pointer;
  font-weight: 520;
  color: var(--green);
}
pre {
  background: #eff5f3;
  padding: 10px 14px;
  border-radius: 8px;
  margin-top: 8px;
  font-size: 12px;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}
@media (max-width: 560px) {
  .row {
    grid-template-columns: 1fr 1fr;
    gap: 7px;
  }
  .row > span:first-child {
    grid-column: 1/-1;
  }
  .heading > span:first-child {
    display: none;
  }
}
</style>
