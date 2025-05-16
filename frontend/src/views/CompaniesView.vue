<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Empresas</n-h1>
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

      <!-- Tabla de empresas -->
      <DataTable
        :data="filteredCompanies"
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
      @positive-click="deleteCompany"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ companyToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingCompany ? 'Editar Empresa' : 'Nueva Empresa'"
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
import { useCompaniesStore } from '../stores/companies';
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

const store = useCompaniesStore();
const { companies, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const companyToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingCompany = ref(null);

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
];

// Configuración de paginación
const pagination = {
  pageSize: 10,
  showSizePicker: true,
  pageSizes: [10, 20, 50, 100]
};

const filteredCompanies = computed(() => {
  if (statusFilter.value === 'all') {
    return companies.value;
  } else if (statusFilter.value === 'active') {
    return companies.value.filter(company => company.enabled);
  } else {
    return companies.value.filter(company => !company.enabled);
  }
});

async function toggleCompanyStatus(company, newValue) {
  const result = store.updateCompanyStatus(company.id, newValue !== undefined ? newValue : !company.enabled);
  if (result.success) {
    message.success(`Empresa ${result.name} ${result.enabled ? 'activada' : 'desactivada'} correctamente`);
  } else {
    message.error('Empresa no encontrada');
  }
}

function editCompany(company) {
  message.info(`Editando ${company.name} (ID: ${company.id})`);
}

function openDeleteConfirm(company) {
  companyToDelete.value = company;
  showDeleteModal.value = true;
}

function deleteCompany() {
  if (companyToDelete.value) {
    store.companies = store.companies.filter(c => c.id !== companyToDelete.value.id);
    message.success(`Empresa ${companyToDelete.value.name} eliminada correctamente`);
    companyToDelete.value = null;
  }
}

function cancelDelete() {
  companyToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  name: '',
});

// Reglas de validación
const rules = {
  name: {
    required: true,
    message: 'Por favor ingrese el nombre',
    trigger: 'blur'
  },
};

// Handlers
const handleEdit = (company) => {
  editingCompany.value = company;
  formValue.value = { ...company };
  showCreateModal.value = true;
};

const handleDelete = async (company) => {
  try {
    await store.deleteCompany(company.id);
    message.success('Empresa eliminada correctamente');
  } catch (error) {
    message.error('Error al eliminar la empresa');
  }
};

const handleSubmit = async () => {
  try {
    if (editingCompany.value) {
      await store.updateCompany(editingCompany.value.id, formValue.value);
      message.success('Empresa actualizada correctamente');
    } else {
      await store.createCompany(formValue.value);
      message.success('Empresa creada correctamente');
    }
    showCreateModal.value = false;
    editingCompany.value = null;
    formValue.value = {
      name: '',
    };
  } catch (error) {
    message.error('Error al guardar la empresa');
  }
};

function openCreateModal() {
  editingCompany.value = null;
  formValue.value = {
    name: '',
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    await store.fetchCompanies();
    message.success('Empresas cargadas correctamente');
  } catch (error) {
    message.error('Error al cargar las empresas');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
