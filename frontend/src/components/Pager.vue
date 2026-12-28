<script setup lang="ts">
import { t } from '../i18n'
import { computed } from 'vue'
import { ChevronLeft, ChevronRight } from '@lucide/vue'
const props = defineProps<{ page: number; total: number; pageSize: number }>()
defineEmits<{ change: [page: number] }>()
const last = computed(() => Math.max(1, Math.ceil(props.total / props.pageSize)))
</script>

<template>
  <div v-if="last > 1" class="pager">
    <span>{{ t('pager.page', { '%page%': page, '%last%': last }) }}</span>
    <button
      class="secondary"
      :aria-label="t('pager.previous')"
      :disabled="page <= 1"
      @click="$emit('change', page - 1)"
    >
      <ChevronLeft :size="17" />
    </button>
    <button
      class="secondary"
      :aria-label="t('pager.next')"
      :disabled="page >= last"
      @click="$emit('change', page + 1)"
    >
      <ChevronRight :size="17" />
    </button>
  </div>
</template>

<style scoped>
.pager {
  display: flex;
  gap: 7px;
  align-items: center;
  justify-content: flex-end;
  margin-top: 16px;
  color: var(--secondary);
  font-size: 13px;
}
.pager span {
  margin-right: 8px;
}
.pager button {
  padding: 10px;
  min-height: 38px;
}
</style>
