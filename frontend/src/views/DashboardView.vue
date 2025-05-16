<template>
  <div>
    <n-space vertical>
      <n-h1 prefix="bar">Dashboard</n-h1>
      <n-card>
        <n-space vertical>
          <n-statistic label="Total de Dispositivos" :value="42">
            <template #prefix>
              <n-icon>
                <devices-icon />
              </n-icon>
            </template>
          </n-statistic>
        </n-space>
      </n-card>
    </n-space>
  </div>
</template>

<script setup>
import { h } from 'vue';
import { NSpace, NH1, NCard, NStatistic, NIcon } from 'naive-ui';

function DevicesIcon() {
  return h('svg', { viewBox: '0 0 24 24', fill: 'none', stroke: 'currentColor' }, [
    h('rect', { x: '5', y: '2', width: '14', height: '20', rx: '2', ry: '2' }),
    h('line', { x1: '12', y1: '18', x2: '12', y2: '18.01' })
  ]);
}
</script> 