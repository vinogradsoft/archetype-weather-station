<script setup lang="ts">
import { t } from '../i18n'
import { defineAsyncComponent } from 'vue'
import { Thermometer, Droplets, Gauge } from '@lucide/vue'
import { degrees } from '../format'
import type { Station, Watch, Reading } from '../types'
const WeatherChart = defineAsyncComponent(() => import('./WeatherChart.vue'))
defineProps<{ station: Station; watch: Watch; series: Reading[] }>()
</script>

<template>
  <section class="panel conditions" :aria-label="t('reading.latest')">
    <div class="metrics">
      <div class="metric current">
        <h2><Thermometer />{{ t('reading.temperature') }}</h2>
        <strong>{{ degrees(station.temperature, false) }}<span> °C</span></strong>
      </div>
      <div class="metric">
        <h2><Droplets />{{ t('reading.humidity') }}</h2>
        <strong>{{ station.humidity }}<span> %</span></strong>
      </div>
      <div class="metric">
        <h2><Gauge />{{ t('reading.pressure') }}</h2>
        <strong
          >{{ station.pressure }}<span>&nbsp;{{ t('reading.hpa') }}</span></strong
        >
      </div>
    </div>
    <WeatherChart :series="series" :threshold="watch.raiseAt" />
  </section>
</template>

<style scoped>
.conditions {
  min-width: 0;
  min-height: 380px;
}
.metrics {
  display: grid;
  grid-template-columns: 1.15fr 1fr 1fr;
  align-items: center;
}
.metric {
  min-width: 0;
}
.metric + .metric {
  border-left: 1px solid var(--line);
  padding-left: clamp(15px, 3vw, 38px);
}
.metric h2 {
  display: flex;
  gap: 7px;
  align-items: center;
  font-weight: 480;
  font-size: 14px;
  letter-spacing: -0.015em;
  color: var(--secondary);
}
.metric svg {
  height: 17px;
  width: 17px;
  stroke-width: 1.9;
  color: #568276;
}
.current svg {
  color: var(--green);
}
.metric strong {
  display: block;
  font-weight: 570;
  line-height: 1.1;
  font-size: clamp(28px, 2.65vw, 34px);
  letter-spacing: -0.05em;
  margin-top: 11px;
  white-space: nowrap;
}
.metric strong span {
  font-size: 0.6em;
  font-weight: 460;
  letter-spacing: -0.025em;
}
.current strong {
  font-size: clamp(36px, 4vw, 48px);
  color: var(--green);
  margin-top: 5px;
}
.current strong span {
  font-size: 0.63em;
}
@media (max-width: 920px) {
  .metric + .metric {
    padding-left: 15px;
  }
  .metric h2 {
    font-size: 13px;
  }
}
@media (max-width: 750px) {
  .conditions {
    min-height: 320px;
  }
}
@media (max-width: 500px) {
  .metric + .metric {
    padding-left: 10px;
  }
  .metric svg {
    display: none;
  }
  .metric strong {
    font-size: clamp(20px, 5.4vw, 26px);
    margin-top: 9px;
  }
  .current strong {
    font-size: clamp(22px, 6.45vw, 32px);
  }
  .metrics {
    grid-template-columns: 1.16fr 0.95fr 1fr;
  }
  .metric h2 {
    font-size: clamp(10px, 2.9vw, 13px);
  }
}
</style>
