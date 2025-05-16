<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Dispositivos</n-h1>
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

      <!-- Tabla de dispositivos -->
      <DataTable
        :data="filteredDevices"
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
      @positive-click="deleteDevice"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ deviceToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingDevice ? 'Editar Dispositivo' : 'Nuevo Dispositivo'"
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
          <n-input v-model:value="formValue.name" placeholder="Nombre del dispositivo" />
        </n-form-item>
        <n-form-item label="Número" path="number">
          <n-input v-model:value="formValue.number" placeholder="Número del dispositivo" />
        </n-form-item>
        <n-form-item label="Modelo" path="model">
          <n-input v-model:value="formValue.model" placeholder="Modelo del dispositivo" />
        </n-form-item>
        <n-form-item label="Empresa" path="company_id">
          <n-select
            v-model:value="formValue.company_id"
            :options="companyOptions"
            placeholder="Seleccione una empresa"
          />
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
import { useDevicesStore } from '../stores/devices';
import { storeToRefs } from 'pinia';
import { useCompaniesStore } from '../stores/companies';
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

const store = useDevicesStore();
const { devices, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const deviceToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingDevice = ref(null);
const companiesStore = useCompaniesStore();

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
  { title: 'ID/IMEI', key: 'number' },
  { title: 'Modelo', key: 'model' },
  { title: 'ID Empresa', key: 'company_id', width: 120 },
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

const filteredDevices = computed(() => {
  if (statusFilter.value === 'all') {
    return devices.value;
  } else if (statusFilter.value === 'active') {
    return devices.value.filter(device => device.enabled);
  } else {
    return devices.value.filter(device => !device.enabled);
  }
});

async function toggleDeviceStatus(device, newValue) {
  const result = store.updateDeviceStatus(device.id, newValue !== undefined ? newValue : !device.enabled);
  if (result.success) {
    message.success(`Dispositivo ${result.name} ${result.enabled ? 'activado' : 'desactivado'} correctamente`);
  } else {
    message.error('Dispositivo no encontrado');
  }
}

function editDevice(device) {
  message.info(`Editando ${device.name} (ID: ${device.id})`);
}

function openDeleteConfirm(device) {
  deviceToDelete.value = device;
  showDeleteModal.value = true;
}

function deleteDevice() {
  if (deviceToDelete.value) {
    store.devices = store.devices.filter(d => d.id !== deviceToDelete.value.id);
    message.success(`Dispositivo ${deviceToDelete.value.name} eliminado correctamente`);
    deviceToDelete.value = null;
  }
}

function cancelDelete() {
  deviceToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  name: '',
  number: '',
  model: '',
  company_id: null,
  enabled: true
});

// Reglas de validación
const rules = {
  name: {
    required: true,
    message: 'Por favor ingrese el nombre',
    trigger: 'blur'
  },
  number: {
    required: true,
    message: 'Por favor ingrese el número',
    trigger: 'blur'
  },
  model: {
    required: true,
    message: 'Por favor ingrese el modelo',
    trigger: 'blur'
  },
  company_id: {
    required: true,
    message: 'Por favor seleccione una empresa',
    trigger: 'blur'
  }
};

// Opciones de empresas
const companyOptions = computed(() =>
  companiesStore.companies.map(c => ({ label: c.name, value: c.id }))
);

// Handlers
const handleEdit = (device) => {
  editingDevice.value = device;
  formValue.value = { ...device };
  showCreateModal.value = true;
};

const handleDelete = async (device) => {
  try {
    await store.deleteDevice(device.id);
    message.success('Dispositivo eliminado correctamente');
  } catch (error) {
    message.error('Error al eliminar el dispositivo');
  }
};

const handleToggle = async (device, value) => {
  try {
    await store.updateDeviceStatus(device.id, { enabled: value });
    message.success('Estado actualizado correctamente');
  } catch (error) {
    message.error('Error al actualizar el estado');
  }
};

const handleSubmit = async () => {
  try {
    if (editingDevice.value) {
      await store.updateDevice(editingDevice.value.id, formValue.value);
      message.success('Dispositivo actualizado correctamente');
    } else {
      await store.createDevice(formValue.value);
      message.success('Dispositivo creado correctamente');
    }
    showCreateModal.value = false;
    editingDevice.value = null;
    formValue.value = {
      name: '',
      number: '',
      model: '',
      company_id: null,
      enabled: true
    };
  } catch (error) {
    message.error('Error al guardar el dispositivo');
  }
};

function openCreateModal() {
  editingDevice.value = null;
  formValue.value = {
    name: '',
    number: '',
    model: '',
    company_id: null,
    enabled: true
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    await store.fetchDevices();
    await companiesStore.fetchCompanies();
    message.success('Dispositivos cargados correctamente');
  } catch (error) {
    message.error('Error al cargar los dispositivos o empresas');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
