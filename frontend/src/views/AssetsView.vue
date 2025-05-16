<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Activos</n-h1>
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
        :data="filteredAssets"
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
      @positive-click="deleteAsset"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ assetToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingAsset ? 'Editar Activo' : 'Nuevo Activo'"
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
          <n-input v-model:value="formValue.name" placeholder="Nombre del activo" />
        </n-form-item>
        <n-form-item label="Descripción" path="description">
          <n-input v-model:value="formValue.description" placeholder="Descripción del activo" />
        </n-form-item>
        <n-form-item label="Categoría" path="category_id">
          <n-select
            v-model:value="formValue.category_id"
            :options="categoryOptions"
            placeholder="Seleccione una categoría"
          />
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
import { useAssetsStore } from '../stores/assets';
import { storeToRefs } from 'pinia';
import { useCompaniesStore } from '../stores/companies';
import { useCategoriesStore } from '../stores/categories';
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

const store = useAssetsStore();
const { assets, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const assetToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingAsset = ref(null);
const companiesStore = useCompaniesStore();
const categoriesStore = useCategoriesStore();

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
  { title: 'Descripción', key: 'description' },
  { title: 'Categoría', key: 'category_id', width: 120 },
  { title: 'Empresa', key: 'company_id', width: 120 },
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

const filteredAssets = computed(() => {
  if (statusFilter.value === 'all') {
    return assets.value;
  } else if (statusFilter.value === 'active') {
    return assets.value.filter(asset => asset.enabled);
  } else {
    return assets.value.filter(asset => !asset.enabled);
  }
});

async function toggleAssetStatus(asset, newValue) {
  const result = store.updateAssetStatus(asset.id, newValue !== undefined ? newValue : !asset.enabled);
  if (result.success) {
    message.success(`Activo ${result.name} ${result.enabled ? 'activado' : 'desactivado'} correctamente`);
  } else {
    message.error('Activo no encontrado');
  }
}

function editAsset(asset) {
  message.info(`Editando ${asset.name} (ID: ${asset.id})`);
}

function openDeleteConfirm(asset) {
  assetToDelete.value = asset;
  showDeleteModal.value = true;
}

function deleteAsset() {
  if (assetToDelete.value) {
    store.assets = store.assets.filter(a => a.id !== assetToDelete.value.id);
    message.success(`Activo ${assetToDelete.value.name} eliminado correctamente`);
    assetToDelete.value = null;
  }
}

function cancelDelete() {
  assetToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  name: '',
  description: '',
  category_id: null,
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
  description: {
    required: true,
    message: 'Por favor ingrese la descripción',
    trigger: 'blur'
  },
  category_id: {
    required: true,
    message: 'Por favor seleccione una categoría',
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
const handleEdit = (asset) => {
  editingAsset.value = asset;
  formValue.value = { ...asset };
  showCreateModal.value = true;
};

const handleDelete = async (asset) => {
  try {
    await store.deleteAsset(asset.id);
    message.success('Activo eliminado correctamente');
  } catch (error) {
    message.error('Error al eliminar el activo');
  }
};

const handleToggle = async (asset, value) => {
  try {
    await store.updateAssetStatus(asset.id, { enabled: value });
    message.success('Estado actualizado correctamente');
  } catch (error) {
    message.error('Error al actualizar el estado');
  }
};

const handleSubmit = async () => {
  try {
    if (editingAsset.value) {
      await store.updateAsset(editingAsset.value.id, formValue.value);
      message.success('Activo actualizado correctamente');
    } else {
      await store.createAsset(formValue.value);
      message.success('Activo creado correctamente');
    }
    showCreateModal.value = false;
    editingAsset.value = null;
    formValue.value = {
      name: '',
      description: '',
      category_id: null,
      company_id: null,
      enabled: true
    };
  } catch (error) {
    message.error('Error al guardar el activo');
  }
};

function openCreateModal() {
  editingAsset.value = null;
  formValue.value = {
    name: '',
    description: '',
    category_id: null,
    company_id: null,
    enabled: true
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    await store.fetchAssets();
    await companiesStore.fetchCompanies();
    await categoriesStore.fetchCategories();
    message.success('Activos cargados correctamente');
  } catch (error) {
    message.error('Error al cargar los activos o empresas');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
