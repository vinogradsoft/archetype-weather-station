<script setup lang="ts">
import { t } from '../i18n'
import { ref } from 'vue'
import { CalendarRange } from '@lucide/vue'
import { calendar, degrees, time } from '../format'
import type { History } from '../types'
import Pager from './Pager.vue'

const props = defineProps<{ data: History | null; from: string; to: string }>()
const emit = defineEmits<{ change: [page: number]; filter: [from: string, to: string] }>()
const start = ref(props.from)
const end = ref(props.to)
function reset() {
  start.value = ''
  end.value = ''
  emit('filter', '', '')
}
</script>

<template>
  <section class="panel">
    <div class="section-title">
      <h2><CalendarRange :size="20" /> {{ t('history.title') }}</h2>
      <form @submit.prevent="emit('filter', start, end)">
        <label
          >{{ t('history.from') }}
          <input v-model="start" type="date" :max="end" :aria-label="t('history.start')"
        /></label>
        <label
          >{{ t('history.to') }} <input v-model="end" type="date" :min="start" :aria-label="t('history.end')"
        /></label>
        <button class="primary">{{ t('history.apply') }}</button>
        <button v-if="start || end || from || to" type="button" class="link" @click="reset">
          {{ t('history.reset') }}
        </button>
      </form>
    </div>
    <template v-if="data">
      <dl>
        <div>
          <dt>{{ t('history.count') }}</dt>
          <dd>{{ data.total }}</dd>
        </div>
        <div>
          <dt>{{ t('history.min') }}</dt>
          <dd>{{ degrees(data.statistics.minimum) }}</dd>
        </div>
        <div>
          <dt>{{ t('history.average') }}</dt>
          <dd>{{ degrees(data.statistics.average) }}</dd>
        </div>
        <div>
          <dt>{{ t('history.max') }}</dt>
          <dd>{{ degrees(data.statistics.maximum) }}</dd>
        </div>
      </dl>
      <table v-if="data.items.length">
        <thead>
          <tr>
            <th>{{ t('history.time') }}</th>
            <th>{{ t('reading.temperature') }}</th>
            <th>{{ t('reading.humidity') }}</th>
            <th>{{ t('reading.pressure') }}</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="item in data.items" :key="item.id">
            <td>
              {{ calendar(item.observedAt) }} <span>{{ time(item.observedAt, true) }}</span>
            </td>
            <td :data-label="t('reading.temperature')">{{ degrees(item.temperature) }}</td>
            <td :data-label="t('reading.humidity')">{{ item.humidity }} %</td>
            <td :data-label="t('reading.pressure')">{{ item.pressure }} {{ t('reading.hpa') }}</td>
          </tr>
        </tbody>
      </table>
      <p v-else class="empty">{{ t('history.empty') }}</p>
      <Pager
        :page="data.page"
        :total="data.total"
        :page-size="data.pageSize"
        @change="emit('change', $event)"
      />
    </template>
    <p v-else class="empty">{{ t('history.loading') }}</p>
  </section>
</template>

<style scoped>
form,
label,
h2 {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 9px;
}
h2 svg {
  color: var(--green);
}
input {
  margin: 0;
  min-width: 134px;
}
form {
  gap: 14px;
}
dl {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 15px;
  padding: 20px 24px;
  margin: 24px 0;
  border-radius: 14px;
  background: #edf5f1;
}
dt {
  font-size: 13px;
  color: var(--secondary);
}
dd {
  font-size: 24px;
  font-weight: 570;
  letter-spacing: -0.04em;
  margin-top: 3px;
}
td span {
  color: var(--secondary);
  margin-left: 6px;
}
th:not(:first-child),
td:not(:first-child) {
  text-align: right;
}
@media (max-width: 660px) {
  dl {
    grid-template-columns: 1fr 1fr;
    padding: 16px;
    margin: 18px 0;
  }
  dd {
    font-size: 21px;
  }
  form {
    gap: 10px;
    width: 100%;
    display: grid;
    grid-template-columns: 1fr 1fr;
  }
  input {
    min-width: 0;
    width: 100%;
    font-size: 13px;
    padding: 6px;
  }
  label {
    gap: 3px;
    min-width: 0;
  }
  thead {
    display: none;
  }
  tr {
    border-top: 1px solid var(--line);
    display: block;
    padding: 12px 0;
  }
  td {
    display: flex;
    align-items: center;
    justify-content: space-between;
    border: none;
    padding: 3px 0;
  }
  td:first-child {
    font-weight: 650;
    margin-bottom: 4px;
  }
  td[data-label]::before {
    content: attr(data-label);
    color: var(--secondary);
  }
}
</style>
