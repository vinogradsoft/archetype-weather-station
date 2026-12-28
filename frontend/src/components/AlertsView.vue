<script setup lang="ts">
import { t } from '../i18n'
import { Bell, Check } from '@lucide/vue'
import { day, degrees, time } from '../format'
import type { FrostAlert, Listing } from '../types'
import Pager from './Pager.vue'

defineProps<{ data: Listing<FrostAlert> | null; busy: boolean }>()
defineEmits<{ change: [page: number]; acknowledge: [id: string] }>()
</script>

<template>
  <section class="panel">
    <h2><Bell :size="21" /> {{ t('alerts.history') }}</h2>
    <template v-if="data">
      <div v-for="entry of data.items" :key="entry.id" class="entry">
        <div>
          <span class="state" :class="{ open: !entry.resolvedAt }">{{
            t(entry.resolvedAt ? 'alerts.cleared' : 'alerts.active')
          }}</span>
          <h3>{{ t('alerts.frost') }}</h3>
        </div>
        <div>
          <p>{{ t('alerts.raisedAt', { '%value%': degrees(entry.raisedTemperature) }) }}</p>
          <strong>{{ day(entry.raisedAt) }}, {{ time(entry.raisedAt, true) }}</strong>
        </div>
        <div v-if="entry.resolvedAt">
          <p>{{ t('alerts.clearedAt', { '%value%': degrees(entry.resolvedTemperature) }) }}</p>
          <strong>{{ day(entry.resolvedAt) }}, {{ time(entry.resolvedAt, true) }}</strong>
        </div>
        <div v-else>
          <p>{{ t('alerts.clearCondition') }}</p>
          <strong>{{ t('alerts.waiting') }}</strong>
        </div>
        <div v-if="entry.acknowledgedAt">
          <p><Check :size="15" /> {{ t('alerts.acknowledged') }}</p>
          <strong>{{ day(entry.acknowledgedAt) }}, {{ time(entry.acknowledgedAt, true) }}</strong>
        </div>
        <button
          v-else-if="!entry.resolvedAt"
          class="primary"
          :disabled="busy"
          @click="$emit('acknowledge', entry.id)"
        >
          {{ t('alerts.acknowledge') }}
        </button>
        <p v-else>{{ t('alerts.unacknowledged') }}</p>
      </div>
      <p v-if="!data.items.length" class="empty">{{ t('alerts.none') }}</p>
      <Pager
        :page="data.page"
        :total="data.total"
        :page-size="data.pageSize"
        @change="$emit('change', $event)"
      />
    </template>
    <p v-else class="empty">{{ t('alerts.loading') }}</p>
  </section>
</template>

<style scoped>
h2,
p {
  display: flex;
  align-items: center;
  gap: 7px;
}
h2 {
  margin-bottom: 19px;
}
h2 svg,
p svg {
  color: var(--green);
}
.entry {
  display: grid;
  grid-template-columns: 0.8fr 1fr 1fr 1.1fr;
  gap: 18px;
  border-top: 1px solid var(--line);
  padding: 22px 0;
  align-items: center;
}
.entry:last-child {
  padding-bottom: 3px;
}
p,
.state {
  font-size: 13px;
  color: var(--secondary);
}
.state {
  display: inline-block;
  background: #edf5ef;
  border-radius: 6px;
  padding: 4px 9px;
  color: #206149;
  font-weight: 540;
  font-size: 12px;
}
.state.open {
  background: #eaf1ff;
  color: #20548b;
}
strong,
h3 {
  font-size: 14px;
  font-weight: 550;
  display: block;
  margin-top: 6px;
}
@media (max-width: 880px) {
  .entry {
    grid-template-columns: 1fr 1fr;
  }
}
@media (max-width: 550px) {
  .entry {
    grid-template-columns: 1fr;
    gap: 13px;
  }
  .entry > div:first-child {
    display: flex;
    gap: 8px;
    align-items: center;
  }
  h3 {
    margin-top: 0;
  }
  strong {
    margin-top: 3px;
  }
}
</style>
