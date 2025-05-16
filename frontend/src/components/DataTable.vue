<template>
  <div>
    <n-data-table
      :columns="tableColumns"
      :data="data"
      :pagination="pagination"
      :bordered="false"
      :single-line="false"
    />
  </div>
</template>

<script setup>
import { computed, h } from 'vue';
import { NDataTable, NSwitch, NButton, NSpace, NIcon } from 'naive-ui';
import { EditOutlined, DeleteOutlined } from '@vicons/antd';

const props = defineProps({
  // Datos de la tabla
  data: {
    type: Array,
    required: true
  },
  // Columnas de la tabla
  columns: {
    type: Array,
    required: true
  },
  // Callbacks para acciones
  onEdit: {
    type: Function,
    default: () => {}
  },
  onDelete: {
    type: Function,
    default: () => {}
  },
  onToggle: {
    type: Function,
    default: () => {}
  }
});

// Configuración de paginación
const pagination = {
  pageSize: 10
};

// Transformar las columnas para incluir las acciones
const tableColumns = computed(() => {
  const baseColumns = props.columns.map(column => {
    // Si la columna es de tipo switch
    if (column.type === 'switch') {
      return {
        ...column,
        render: (row) => {
          return h(NSwitch, {
            value: row[column.key],
            onUpdateValue: (value) => props.onToggle(row, value)
          });
        }
      };
    }
    return column;
  });

  // Agregar columna de acciones
  baseColumns.push({
    title: 'Acciones',
    key: 'actions',
    render: (row) => {
      return h(NSpace, { justify: 'center' }, {
        default: () => [
          h(NButton, {
            circle: true,
            type: 'primary',
            onClick: () => props.onEdit(row)
          }, {
            icon: () => h(NIcon, null, { default: () => h(EditOutlined) })
          }),
          h(NButton, {
            circle: true,
            type: 'error',
            onClick: () => props.onDelete(row)
          }, {
            icon: () => h(NIcon, null, { default: () => h(DeleteOutlined) })
          })
        ]
      });
    }
  });

  return baseColumns;
});
</script> 