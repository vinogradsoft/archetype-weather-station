<script setup lang="ts">
import { t } from '../i18n'
import { computed } from 'vue'
import { ArrowRight, Check, CircleCheck, CircleDashed, Snowflake } from '@lucide/vue'
import type { FrostAlert, Watch, Station } from '../types'
import { degrees, day, time } from '../format'

const props = defineProps<{ station: Station; watch: Watch; alert: FrostAlert | null; busy: boolean }>()
defineEmits<{ acknowledge: [id: string]; history: [] }>()
const active = computed(() => (props.alert && !props.alert.resolvedAt ? props.alert : null))
const pending = computed(() => props.station.sequence - props.watch.lastSequence)
</script>

<template>
  <section class="panel frost">
    <h2><Snowflake :size="21" /> {{ t('frost.title') }}</h2>
    <div class="condition" :class="{ warning: active, pending: !active && pending }" aria-live="polite">
      <h3>
        <Snowflake v-if="active" />
        <CircleDashed v-else-if="pending" />
        <CircleCheck v-else />
        {{ t(active ? 'frost.warning' : pending ? 'frost.pending' : 'frost.clear') }}
      </h3>
      <p v-if="active">
        {{ t('frost.since', { '%time%': time(active.raisedAt) }) }} · {{ day(active.raisedAt) }} ·
        {{ degrees(active.raisedTemperature) }}
      </p>
      <p v-if="pending" data-testid="lag">
        {{ t('frost.lag', { '%last%': watch.lastSequence, '%pending%': pending }) }}
      </p>
      <p v-else-if="!active">{{ t('frost.checked', { '%time%': time(station.observedAt, true) }) }}</p>
      <button
        v-if="active && !active.acknowledgedAt"
        class="ack"
        :disabled="busy"
        @click="$emit('acknowledge', active.id)"
      >
        {{ t('alerts.acknowledge') }}
      </button>
      <p v-if="active?.acknowledgedAt" class="confirmed">
        <Check :size="15" /> {{ t('alerts.acknowledged') }}
      </p>
    </div>
    <dl>
      <div>
        <dt>{{ t('frost.raise') }}</dt>
        <dd>≤ {{ degrees(watch.raiseAt) }}</dd>
      </div>
      <div>
        <dt>{{ t('frost.clearAt') }}</dt>
        <dd>≥ {{ degrees(watch.clearAt) }}</dd>
      </div>
    </dl>
    <button class="link" @click="$emit('history')">
      {{ t('alerts.history') }} <ArrowRight :size="17" />
    </button>
  </section>
</template>

<style scoped>
.frost {
  display: flex;
  flex-direction: column;
  min-width: 0;
}
h2,
h3,
.confirmed {
  display: flex;
  gap: 9px;
  align-items: center;
}
h2 svg {
  color: #6086a6;
}
.condition {
  background: #eaf6ef;
  color: #155d48;
  padding: 19px;
  margin-top: 20px;
  border-radius: 15px;
  min-height: 99px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.condition.warning {
  background: #eaf3ff;
  color: #215794;
}
.condition.pending {
  background: #fff4d9;
  color: #815912;
}
h3 {
  font-size: 21px;
  line-height: 1.24;
  font-weight: 620;
  letter-spacing: -0.03em;
}
h3 svg {
  width: 23px;
  height: 23px;
  flex-shrink: 0;
}
p {
  font-size: 13px;
  margin-top: 6px;
}
.ack {
  border-radius: 9px;
  background: #265e9d;
  padding: 9px 12px;
  color: white;
  font-size: 13px;
  margin-top: 12px;
  align-self: flex-start;
}
.ack:hover {
  background: #1c4e86;
}
dl {
  margin: 22px 0;
  display: grid;
  gap: 13px;
  font-size: 14px;
}
dl div {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 12px;
}
dt {
  color: var(--secondary);
}
dd {
  font-weight: 600;
}
.link {
  margin-top: auto;
  border-top: 1px solid var(--line);
  padding-top: 17px;
  justify-content: space-between;
}
@media (max-width: 970px) {
  .condition {
    padding: 15px;
  }
  h3 {
    font-size: 18px;
  }
}
@media (max-width: 750px) {
  .condition {
    padding: 16px;
    margin-top: 14px;
    min-height: auto;
  }
  dl {
    margin: 16px 0;
    gap: 9px;
  }
  .link {
    padding-top: 14px;
  }
}
</style>
