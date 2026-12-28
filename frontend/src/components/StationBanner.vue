<script setup lang="ts">
import { stationName, t } from '../i18n'
import { ChevronDown, Clock3, MapPin } from '@lucide/vue'
import Landscape from './Landscape.vue'
import { day, decimal, degrees, time } from '../format'
import type { Station } from '../types'

defineProps<{ station: Station; stations: Station[]; disabled: boolean }>()
defineEmits<{ select: [id: string] }>()
</script>

<template>
  <section class="banner" :class="{ paused: station.status === 'suspended' }">
    <Landscape :station="station.id" :running="station.status === 'active'" />
    <div class="station-copy">
      <div class="eyebrow">
        <span class="signal-dot"></span>
        {{ t(station.status === 'active' ? 'station.active' : 'station.paused') }}
        <span class="divider"></span>
        <span class="code">{{ station.id }}</span>
      </div>
      <h1>
        {{ stationName(station) }} <ChevronDown :size="23" stroke-width="2.2" />
        <select
          :value="station.id"
          :disabled="disabled"
          :aria-label="t('station.select')"
          @change="$emit('select', ($event.target as HTMLSelectElement).value)"
        >
          <option v-for="place in stations" :key="place.id" :value="place.id">
            {{ stationName(place) }} · {{ degrees(place.temperature) }}
          </option>
        </select>
      </h1>
      <div class="location">
        <span
          ><Clock3 :size="15" /> {{ day(station.observedAt) }}, {{ time(station.observedAt, true) }}
          {{ t('station.timezone') }}</span
        >
        <span
          ><MapPin :size="15" /> {{ decimal(station.latitude) }}° N &nbsp;{{ decimal(station.longitude) }}°
          E</span
        >
      </div>
    </div>
  </section>
</template>

<style scoped>
.banner {
  background: #e8f3ee;
  position: relative;
  border-radius: 22px;
  padding: 30px 34px;
  min-height: 174px;
  display: flex;
  align-items: center;
  overflow: hidden;
}
.station-copy {
  position: relative;
}
.eyebrow,
.location,
.location span,
h1 {
  display: flex;
  align-items: center;
}
.eyebrow {
  gap: 9px;
  font-size: 13px;
  line-height: 20px;
  font-weight: 550;
  color: #176b55;
}
.signal-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #218665;
  box-shadow: 0 0 0 4px #d1ecde;
  margin-left: 3px;
}
.paused .eyebrow {
  color: #856125;
}
.paused .signal-dot {
  background: #b17c25;
  box-shadow: 0 0 0 4px #f4e6c6;
}
.divider {
  width: 1px;
  height: 13px;
  margin: 0 4px;
  background: #bed2cb;
}
.code {
  color: #50685f;
  letter-spacing: 0.04em;
  font-size: 12px;
}
h1 {
  position: relative;
  gap: 10px;
  font-size: clamp(29px, 3.2vw, 40px);
  letter-spacing: -0.047em;
  line-height: 1.16;
  font-weight: 650;
  width: fit-content;
  margin: 11px 0 15px;
  color: #143d34;
}
h1 select {
  position: absolute;
  inset: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  font-size: 16px;
}
h1:focus-within {
  outline: 3px solid #438c79;
  outline-offset: 4px;
  border-radius: 5px;
}
.location {
  color: #506d63;
  gap: 16px;
  font-size: 13px;
}
.location span {
  gap: 6px;
}
@media (max-width: 900px) {
  .location span:last-child {
    display: none;
  }
  .banner {
    padding: 22px 26px;
    min-height: 146px;
  }
}
@media (max-width: 630px) {
  .banner {
    padding: 20px 21px;
    align-items: flex-start;
    min-height: 160px;
  }
  h1 {
    margin: 7px 0 10px;
    font-size: 26px;
  }
  .location {
    font-size: 12px;
  }
  .eyebrow {
    font-size: 12px;
  }
}
@media (max-width: 530px) {
  .banner {
    min-height: 207px;
  }
}
@media (max-width: 380px) {
  .banner {
    min-height: 190px;
  }
  h1 {
    font-size: 24px;
  }
}
</style>
