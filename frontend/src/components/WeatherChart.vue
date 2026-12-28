<script setup lang="ts">
import { language, t } from '../i18n'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { init, use, graphic, type ECharts } from 'echarts/core'
import { LineChart } from 'echarts/charts'
import { GridComponent, TooltipComponent, MarkLineComponent } from 'echarts/components'
import { SVGRenderer } from 'echarts/renderers'
import { degrees, seriesFor, time, day } from '../format'
import type { Reading } from '../types'

use([LineChart, GridComponent, TooltipComponent, MarkLineComponent, SVGRenderer])

const props = defineProps<{ series: Reading[]; threshold: number }>()
const ranges = ['day', 'hour', 'recent'] as const
const range = ref<(typeof ranges)[number]>('day')
const points = computed(() => seriesFor(props.series, range.value))
const container = ref<HTMLDivElement>()
let chart: ECharts | undefined
let resize: ResizeObserver | undefined

function render() {
  if (!chart || !container.value || !points.value.length) return
  const compact = container.value.clientWidth < 500
  const data = points.value
  const values = data.map((p) => p.temperature)
  const high = values.reduce((a, b) => Math.max(a, b), props.threshold)
  const low = values.reduce((a, b) => Math.min(a, b), props.threshold)
  const interval = [0.5, 1, 2, 5, 10, 20, 30].find((x) => x * 5 >= high - low) || 30
  const minimum = Math.floor((low - interval * 0.15) / interval) * interval
  const maximum = Math.ceil((high + interval * 0.15) / interval) * interval
  const recent = range.value === 'recent'
  const shortTimes = recent && new Set(data.map((d) => time(d.observedAt))).size < data.length

  chart.setOption(
    {
      animation: false,
      textStyle: { fontFamily: '"Onest Variable", Arial, sans-serif', fontSize: 12 },
      grid: {
        top: 12,
        bottom: 31,
        left: compact ? 36 : 40,
        right: compact ? 18 : 23,
        outerBoundsMode: 'none',
      },
      tooltip: {
        trigger: 'axis',
        confine: true,
        renderMode: 'richText',
        padding: [10, 14],
        borderWidth: 0,
        backgroundColor: '#153e36',
        textStyle: { color: '#fff', lineHeight: 18 },
        axisPointer: { lineStyle: { type: 'dotted', color: '#62877c' } },
        formatter: (items: { dataIndex: number }[]) => {
          const reading = data[items[0].dataIndex]
          return [
            day(reading.observedAt) + ' · ' + time(reading.observedAt, true),
            `${degrees(reading.temperature)}   ${reading.humidity} %   ${reading.pressure} ${t('reading.hpa')}`,
          ].join('\n')
        },
      },
      xAxis: {
        type: recent ? 'category' : 'time',
        boundaryGap: false,
        axisTick: { show: false },
        axisLine: { show: false },
        data: recent ? data.map((d) => d.sequence) : undefined,
        min: 'dataMin',
        max: 'dataMax',
        splitNumber: compact ? 4 : 7,
        axisLabel: {
          color: '#61736f',
          fontSize: 11,
          margin: 14,
          hideOverlap: true,
          formatter: (v: number, i: number) =>
            recent
              ? shortTimes
                ? t('reading.number', { '%sequence%': data[i].sequence })
                : time(data[i].observedAt)
              : time(new Date(v).toISOString()),
        },
      },
      yAxis: {
        type: 'value',
        min: minimum,
        max: maximum,
        interval,
        axisLabel: {
          color: '#61736f',
          fontSize: 11,
          margin: 10,
          formatter: (v: number) => degrees(v, false) + '°',
        },
        splitLine: { lineStyle: { color: '#e6eeeb' } },
      },
      series: [
        {
          name: t('reading.temperature'),
          type: 'line',
          smooth: false,
          symbol: 'circle',
          showAllSymbol: true,
          symbolSize: (_: unknown, item: { dataIndex: number }) =>
            item.dataIndex === data.length - 1 ? 10 : data.length <= 16 ? 6 : 0,
          data: data.map((d) => (recent ? d.temperature : [Date.parse(d.observedAt), d.temperature])),
          lineStyle: { width: 2.5, color: '#0d836b', cap: 'round', join: 'round' },
          itemStyle: { color: '#0d836b', borderWidth: 2, borderColor: 'white' },
          areaStyle: {
            color: new graphic.LinearGradient(0, 0, 0, 1, [
              { offset: 0, color: 'rgba(42,170,129,.32)' },
              { offset: 1, color: 'rgba(42,170,129,.015)' },
            ]),
          },
          markLine: {
            silent: true,
            symbol: 'none',
            label: { show: false },
            lineStyle: { type: [5, 4], color: '#7a9ec6', width: 1.4 },
            data: [{ yAxis: props.threshold }],
          },
        },
      ],
    },
    true,
  )
}

onMounted(() => {
  chart = init(container.value!, undefined, { renderer: 'svg' })
  resize = new ResizeObserver(() => {
    chart?.resize()
    render()
  })
  resize.observe(container.value!)
  render()
})
onUnmounted(() => {
  resize?.disconnect()
  chart?.dispose()
})
watch([language, range, () => props.series.at(-1)?.id, () => props.threshold], render)
</script>

<template>
  <div class="chart-head">
    <div class="chart-label"><span></span>{{ t('chart.threshold', { '%value%': degrees(threshold) }) }}</div>
    <div class="segments" role="group" :aria-label="t('chart.period')">
      <button v-for="opt in ranges" :key="opt" :aria-pressed="range === opt" @click="range = opt">
        {{ t(`chart.${opt}`) }}
      </button>
    </div>
  </div>
  <div
    ref="container"
    class="chart"
    role="img"
    :aria-label="t('chart.description', { '%count%': points.length, '%value%': degrees(threshold) })"
  ></div>
</template>

<style scoped>
.chart-head,
.chart-label {
  display: flex;
  align-items: center;
}
.chart-head {
  justify-content: space-between;
  gap: 6px;
  margin: 23px 0 12px;
  flex-wrap: wrap;
}
.chart-label {
  gap: 7px;
  color: var(--secondary);
  font-size: 12px;
}
.chart-label span {
  width: 18px;
  border-top: 2px dashed #7a9ec6;
}
.chart {
  height: 198px;
}
@media (max-width: 750px) {
  .chart {
    height: 177px;
  }
  .chart-head {
    margin: 16px 0 10px;
  }
}
@media (max-width: 450px) {
  .chart-label {
    font-size: 11px;
  }
  .chart-label span {
    width: 11px;
  }
}
</style>
