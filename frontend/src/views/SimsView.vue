<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Sims</n-h1>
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
        :data="filteredSims"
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
      @positive-click="deleteSim"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ simToDelete?.number }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingSim ? 'Editar Sim' : 'Nueva Sim'"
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
        <n-form-item label="Número" path="number">
          <n-input v-model:value="formValue.number" placeholder="Número de la sim" />
        </n-form-item>
        <n-form-item label="Proveedor" path="provider">
          <n-input v-model:value="formValue.provider" placeholder="Proveedor de la sim" />
        </n-form-item>
        <n-form-item label="IMEI" path="imei">
          <n-input v-model:value="formValue.imei" placeholder="IMEI de la sim" />
        </n-form-item>
        <n-form-item label="PIN" path="pin">
          <n-input v-model:value="formValue.pin" placeholder="PIN de la sim" />
        </n-form-item>
        <n-form-item label="PUK" path="puk">
          <n-input v-model:value="formValue.puk" placeholder="PUK de la sim" />
        </n-form-item>
        <n-form-item label="Estado" path="enabled">
          <n-switch v-model:value="formValue.enabled" />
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
import { useSimsStore } from '../stores/sims';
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

const store = useSimsStore();
const { sims, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const simToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingSim = ref(null);

// Opciones para el filtro de estado
const filterOptions = [
  { label: 'Todos', value: 'all', key: 'all' },
  { label: 'Activos', value: 'active', key: 'active' },
  { label: 'Inactivos', value: 'inactive', key: 'inactive' }
];

// Configuración de la tabla
const columns = [
  { title: 'ID', key: 'id', width: 80 },
  { title: 'Número', key: 'number' },
  { title: 'Proveedor', key: 'provider' },
  { title: 'IMEI', key: 'imei' },
  { title: 'PIN', key: 'pin' },
  { title: 'PUK', key: 'puk' },
  { 
    title: 'Activo', 
    key: 'enabled', 
    width: 100,
    type: 'switch'
  }
];

// Configuración de paginación
const pagination = {
  pageSize: 10,
  showSizePicker: true,
  pageSizes: [10, 20, 50, 100]
};

const filteredSims = computed(() => {
  if (statusFilter.value === 'all') {
    return sims.value;
  } else if (statusFilter.value === 'active') {
    return sims.value.filter(sim => sim.enabled);
  } else {
    return sims.value.filter(sim => !sim.enabled);
  }
});

async function toggleSimStatus(sim, newValue) {
  const result = store.updateSimStatus(sim.id, newValue !== undefined ? newValue : !sim.enabled);
  if (result.success) {
    message.success(`Sim ${result.number} ${result.enabled ? 'activada' : 'desactivada'} correctamente`);
  } else {
    message.error('Sim no encontrada');
  }
}

function editSim(sim) {
  message.info(`Editando ${sim.number} (ID: ${sim.id})`);
}

function openDeleteConfirm(sim) {
  simToDelete.value = sim;
  showDeleteModal.value = true;
}

function deleteSim() {
  if (simToDelete.value) {
    store.sims = store.sims.filter(s => s.id !== simToDelete.value.id);
    message.success(`Sim ${simToDelete.value.number} eliminada correctamente`);
    simToDelete.value = null;
  }
}

function cancelDelete() {
  simToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  number: '',
  provider: '',
  imei: '',
  pin: '',
  puk: '',
  enabled: false,
});

// Reglas de validación
const rules = {
  number: {
    required: true,
    message: 'Por favor ingrese el número',
    trigger: 'blur'
  },
  provider: {
    required: true,
    message: 'Por favor ingrese el proveedor',
    trigger: 'blur'
  },
  imei: {
    required: true,
    message: 'Por favor ingrese el IMEI',
    trigger: 'blur'
  },
  pin: {
    required: false,
    message: 'Por favor ingrese el PIN',
    trigger: 'blur'
  },
  puk: {
    required: false,
    message: 'Por favor ingrese el PUK',
    trigger: 'blur'
  }
};


// Handlers
const handleEdit = (sim) => {
  editingSim.value = sim;
  formValue.value = { ...sim };
  showCreateModal.value = true;
};

const handleDelete = async (sim) => {
  try {
    await store.deleteSim(sim.id);
    message.success('Sim eliminada correctamente');
  } catch (error) {
    message.error('Error al eliminar la sim');
  }
};

const handleToggle = async (sim, value) => {
  try {
    await store.updateSimStatus(sim.id, { enabled: value });
    message.success('Estado actualizado correctamente');
  } catch (error) {
    message.error('Error al actualizar el estado');
  }
};

const handleSubmit = async () => {
  try {
    if (editingSim.value) {
      await store.updateSim(editingSim.value.id, formValue.value);
      message.success('Sim actualizada correctamente');
    } else {
      await store.createSim(formValue.value);
      message.success('Sim creada correctamente');
    }
    showCreateModal.value = false;
    editingSim.value = null;
    formValue.value = {
      number: '',
      provider: '',
      imei: '',
      pin: '',
      puk: '',
      enabled: false,
    };
  } catch (error) {
    message.error('Error al guardar la sim');
  }
};

function openCreateModal() {
  editingSim.value = null;
  formValue.value = {
    number: '',
    provider: '',
    imei: '',
    pin: '',
    puk: '',
    enabled: false,
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    console.log('Iniciando carga de sims...');
    await store.fetchSims();
    console.log('Sims cargadas:', sims.value);
    message.success('Sims cargadas correctamente');
  } catch (error) {
    console.error('Error al cargar sims:', error);
    message.error('Error al cargar las sims');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
