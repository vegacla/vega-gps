<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Categorías</n-h1>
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

      <!-- Tabla de categorías -->
      <DataTable
        :data="filteredCategories"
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
      @positive-click="deleteCategory"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ categoryToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingCategory ? 'Editar Categoría' : 'Nueva Categoría'"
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
          <n-input v-model:value="formValue.name" placeholder="Nombre de la categoría" />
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
import { useCategoriesStore } from '../stores/categories';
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

const store = useCategoriesStore();
const { categories, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const categoryToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingCategory = ref(null);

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

const filteredCategories = computed(() => {
  if (statusFilter.value === 'all') {
    return categories.value;
  } else if (statusFilter.value === 'active') {
    return categories.value.filter(category => category.enabled);
  } else {
    return categories.value.filter(category => !category.enabled);
  }
});

async function toggleCategoryStatus(category, newValue) {
  const result = store.updateCategoryStatus(category.id, newValue !== undefined ? newValue : !category.enabled);
  if (result.success) {
    message.success(`Categoría ${result.name} ${result.enabled ? 'activada' : 'desactivada'} correctamente`);
  } else {
    message.error('Categoría no encontrada');
  }
}

function editCategory(category) {
  message.info(`Editando ${category.name} (ID: ${category.id})`);
}

function openDeleteConfirm(category) {
  categoryToDelete.value = category;
  showDeleteModal.value = true;
}

function deleteCategory() {
  if (categoryToDelete.value) {
    store.categories = store.categories.filter(c => c.id !== categoryToDelete.value.id);
    message.success(`Categoría ${categoryToDelete.value.name} eliminada correctamente`);
    categoryToDelete.value = null;
  }
}

function cancelDelete() {
   categoryToDelete.value = null;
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
const handleEdit = (category) => {
  editingCategory.value = category;
  formValue.value = { ...category };
  showCreateModal.value = true;
};

const handleDelete = async (category) => {
  try {
    await store.deleteCategory(category.id);
    message.success('Categoría eliminada correctamente');
  } catch (error) {
    message.error('Error al eliminar la categoría');
  }
};

const handleSubmit = async () => {
  try {
    if (editingCategory.value) {
      await store.updateCategory(editingCategory.value.id, formValue.value);
      message.success('Categoría actualizada correctamente');
    } else {
      await store.createCategory(formValue.value);
      message.success('Categoría creada correctamente');
    }
    showCreateModal.value = false;
    editingCategory.value = null;
    formValue.value = {
      name: '',
    };
  } catch (error) {
    message.error('Error al guardar la categoría');
  }
};

function openCreateModal() {
  editingCategory.value = null;
  formValue.value = {
    name: '',
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    await store.fetchCategories();
    message.success('Categorías cargadas correctamente');
  } catch (error) {
    message.error('Error al cargar las categorías');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
