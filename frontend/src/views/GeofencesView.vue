<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Geocercas</n-h1>
        <n-space>
          <n-space align="center">
            <span>Mostrar:</span>
            <n-select
              v-model:value="statusFilter"
              :options="filterOptions"
              size="small"
              style="width: 120px"
            />
          </n-space>
          <n-button
            type="primary"
            @click="openCreateModal"
            :loading="false"
          >
            <template #icon>
              <n-icon>
                <EditOutlined />
              </n-icon>
            </template>
            Agregar
          </n-button>
        </n-space>
      </n-space>

      <!-- Mensaje de error -->
      <n-alert
        v-if="error"
        type="error"
        title="Error"
        :description="error"
        style="margin-bottom: 16px"
      />

      <!-- Tabla de activos -->
      <DataTable
        :data="filteredGeofences"
        :columns="columns"
        :on-edit="handleEdit"
        :on-delete="handleDelete"
        :on-toggle="handleToggle"
      />
    </n-space>

    <!-- Modal de confirmación de eliminación -->
    <n-modal
      v-model:show="showDeleteModal"
      preset="dialog"
      title="Confirmar eliminación"
      positive-text="Eliminar"
      negative-text="Cancelar"
      @positive-click="deleteGeofence"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ geofenceToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingGeofence ? 'Editar Geocerca' : 'Nueva Geocerca'"
      preset="card"
      style="width: 600px"
    >
      <n-form
        ref="formRef"
        :model="formValue"
        :rules="rules"
        label-placement="left"
        label-width="auto"
        require-mark-placement="right-hanging"
      >
        <n-form-item label="Nombre" path="name">
          <n-input v-model:value="formValue.name" placeholder="Nombre de la geocerca" />
        </n-form-item>
        <n-form-item label="Polígono" path="polygon">
          <n-input v-model:value="formValue.polygon" placeholder="Polígono de la geocerca" />
        </n-form-item>
        <n-form-item label="Tipo" path="type">
          <n-select
            v-model:value="formValue.type"
            :options="typeOptions"
            placeholder="Seleccione un tipo"
          />
        </n-form-item>
        <n-form-item label="Zoom" path="zoom">
          <n-input v-model:value="formValue.zoom" placeholder="Zoom de la geocerca" />
        </n-form-item>
        <n-form-item label="Padre" path="parent_id">
          <n-select
            v-model:value="formValue.parent_id"
            :options="parentOptions"
            placeholder="Seleccione una geocerca padre"
          />
        </n-form-item>
      </n-form>
      <template #footer>
        <n-space justify="end">
          <n-button @click="showCreateModal = false">Cancelar</n-button>
          <n-button type="primary" @click="handleSubmit">Guardar</n-button>
        </n-space>
      </template>
    </n-modal>
  </div>
</template>

<script setup>
import { onMounted, ref, computed, h } from 'vue';
import { useGeofencesStore } from '../stores/geofences';
import { storeToRefs } from 'pinia';
import {
  NSpace,
  NButton,
  NSelect,
  NH1,
  NText,
  NTag,
  NAlert,
  NModal,
  NIcon,
  NSwitch,
  NForm,
  NFormItem,
  NInput,
  useMessage
} from 'naive-ui';
import { EditOutlined, DeleteOutlined } from '@vicons/antd';
import DataTable from '../components/DataTable.vue';

const store = useGeofencesStore();
const { geofences, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const geofenceToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingGeofence = ref(null);

// Opciones para el filtro de estado
const filterOptions = [
  { label: 'Todos', value: 'all', key: 'all' },
  { label: 'Activos', value: 'active', key: 'active' },
  { label: 'Inactivos', value: 'inactive', key: 'inactive' }
];

// Configuración de la tabla
const columns = [
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Nombre', key: 'name' },
  { 
    title: 'Polígono', 
    key: 'polygon',
    render(row) {
      if (!row.polygon) return 'N/A';
      return h('span', { title: row.polygon }, row.polygon.substring(0, 25) + '...');
    }
  },
  { title: 'Tipo', key: 'type' },
  { title: 'Zoom', key: 'zoom' },
  { title: 'Padre', key: 'parent_id' },
];

// Configuración de paginación
const pagination = {
  pageSize: 10,
  showSizePicker: true,
  pageSizes: [10, 20, 50, 100]
};

const filteredGeofences = computed(() => {
  if (statusFilter.value === 'all') {
    return geofences.value;
  } else if (statusFilter.value === 'active') {
    return geofences.value.filter(geofence => geofence.enabled);
  } else {
    return geofences.value.filter(geofence => !geofence.enabled);
  }
});

async function toggleGeofenceStatus(geofence, newValue) {
  const result = store.updateGeofenceStatus(geofence.id, newValue !== undefined ? newValue : !geofence.enabled);
  if (result.success) {
    message.success(`Geocerca ${result.name} ${result.enabled ? 'activada' : 'desactivada'} correctamente`);
  } else {
    message.error('Geocerca no encontrada');
  }
}

function editGeofence(geofence) {
  message.info(`Editando ${geofence.name} (ID: ${geofence.id})`);
}

function openDeleteConfirm(geofence) {
  geofenceToDelete.value = geofence;
  showDeleteModal.value = true;
}

function deleteGeofence() {
  if (geofenceToDelete.value) {
    store.geofences = store.geofences.filter(g => g.id !== geofenceToDelete.value.id);
    message.success(`Geocerca ${geofenceToDelete.value.name} eliminada correctamente`);
    geofenceToDelete.value = null;
  }
}

function cancelDelete() {
  geofenceToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  name: '',
  polygon: '',
  type: null,
  zoom: null,
  parent_id: null,
});

// Reglas de validación
const rules = {
  name: {
    required: true,
    message: 'Por favor ingrese el nombre',
    trigger: 'blur'
  },
  polygon: {
    required: true,
    message: 'Por favor ingrese el polígono',
    trigger: 'blur'
  },
  type: {
    required: true,
    message: 'Por favor seleccione un tipo',
    trigger: 'blur'
  },
  zoom: {
    required: true,
    message: 'Por favor ingrese el zoom',
    trigger: 'blur'
  },
  parent_id: {
    required: false,
    message: 'Por favor seleccione una geocerca padre',
    trigger: 'blur'
  }
};

// Opciones de empresas
const parentOptions = computed(() =>
  geofences.value.map(g => ({ label: g.name, value: g.id }))
);

// Agregar las opciones de tipo que faltan
const typeOptions = [
  { label: 'Polígono', value: 'polygon' },
  { label: 'Círculo', value: 'circle' },
  { label: 'Rectángulo', value: 'rectangle' }
];

// Handlers
const handleEdit = (geofence) => {
  editingGeofence.value = geofence;
  formValue.value = { ...geofence };
  showCreateModal.value = true;
};

const handleDelete = async (geofence) => {
  try {
    await store.deleteGeofence(geofence.id);
    message.success('Geocerca eliminada correctamente');
  } catch (error) {
    message.error('Error al eliminar la geocerca');
  }
};

const handleToggle = async (geofence, value) => {
  try {
    await store.updateGeofenceStatus(geofence.id, { enabled: value });
    message.success('Estado actualizado correctamente');
  } catch (error) {
    message.error('Error al actualizar el estado');
  }
};

const handleSubmit = async () => {
  try {
    if (editingGeofence.value) {
      await store.updateGeofence(editingGeofence.value.id, formValue.value);
      message.success('Geocerca actualizada correctamente');
    } else {
      await store.createGeofence(formValue.value);
      message.success('Geocerca creada correctamente');
    }
    showCreateModal.value = false;
    editingGeofence.value = null;
    formValue.value = {
      name: '',
      polygon: '',
      type: null,
      zoom: null,
      parent_id: null,
    };
  } catch (error) {
    message.error('Error al guardar la geocerca');
  }
};

function openCreateModal() {
  editingGeofence.value = null;
  formValue.value = {
    name: '',
    polygon: '',
    type: null,
    zoom: null,
    parent_id: null,
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    console.log('Iniciando carga de geocercas...');
    await store.fetchGeofences();
    console.log('Geocercas cargadas:', geofences.value);
    message.success('Geocercas cargadas correctamente');
  } catch (error) {
    console.error('Error al cargar geocercas:', error);
    message.error('Error al cargar las geocercas');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
