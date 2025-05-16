<template>
  <div>
    <n-space vertical>
      <!-- Cabecera -->
      <n-space justify="space-between" align="center">
        <n-h1 prefix="bar">Usuarios</n-h1>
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
        :data="filteredUsers"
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
      @positive-click="deleteUser"
      @negative-click="cancelDelete"
    >
      <template #default>
        ¿Estás seguro de que deseas eliminar <n-text type="primary" strong>{{ userToDelete?.name }}</n-text>?
        Esta acción no se puede deshacer.
      </template>
    </n-modal>

    <!-- Modal de creación/edición -->
    <n-modal
      v-model:show="showCreateModal"
      :title="editingUser ? 'Editar Usuario' : 'Nuevo Usuario'"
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
          <n-input v-model:value="formValue.name" placeholder="Nombre del usuario" />
        </n-form-item>
        <n-form-item label="Email" path="email">
          <n-input v-model:value="formValue.email" placeholder="Email del usuario" />
        </n-form-item>
        <n-form-item label="Password" path="password">
          <n-input v-model:value="formValue.password" placeholder="Password del usuario" />
        </n-form-item>
        <n-form-item label="Rol" path="role_id">
          <n-select
            v-model:value="formValue.role_id"
            :options="roleOptions"
            placeholder="Seleccione un rol"
          />
        </n-form-item>
        <n-form-item label="Empresa" path="company_id">
          <n-select
            v-model:value="formValue.company_id"
            :options="companyOptions"
            placeholder="Seleccione una empresa"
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
import { useUsersStore } from '../stores/users';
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

const store = useUsersStore();
const { users, loading, error } = storeToRefs(store);
const statusFilter = ref('all');
const showDeleteModal = ref(false);
const userToDelete = ref(null);
const message = useMessage();
const showCreateModal = ref(false);
const editingUser = ref(null);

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
  { title: 'Email', key: 'email' },
  { title: 'Rol', key: 'role_id' },
  { title: 'Empresa', key: 'company_id' },
];

// Configuración de paginación
const pagination = {
  pageSize: 10,
  showSizePicker: true,
  pageSizes: [10, 20, 50, 100]
};

const filteredUsers = computed(() => {
  if (statusFilter.value === 'all') {
    return users.value;
  } else if (statusFilter.value === 'active') {
    return users.value.filter(user => user.enabled);
  } else {
    return users.value.filter(user => !user.enabled);
  }
});

async function toggleUserStatus(user, newValue) {
  const result = store.updateUserStatus(user.id, newValue !== undefined ? newValue : !user.enabled);
  if (result.success) {
    message.success(`Usuario ${result.name} ${result.enabled ? 'activado' : 'desactivado'} correctamente`);
  } else {
    message.error('Usuario no encontrado');
  }
}

function editUser(user) {
  message.info(`Editando ${user.name} (ID: ${user.id})`);
}

function openDeleteConfirm(user) {
  userToDelete.value = user;
  showDeleteModal.value = true;
}

function deleteUser() {
  if (userToDelete.value) {
    store.users = store.users.filter(u => u.id !== userToDelete.value.id);
    message.success(`Usuario ${userToDelete.value.name} eliminado correctamente`);
    userToDelete.value = null;
  }
}

function cancelDelete() {
  userToDelete.value = null;
}

// Formulario
const formRef = ref(null);
const formValue = ref({
  name: '',
  email: '',
  password: '',
  role_id: '',
  company_id: '',
});

// Reglas de validación
const rules = {
  name: {
    required: true,
    message: 'Por favor ingrese el nombre',
    trigger: 'blur'
  },
  email: {
    required: true,
    message: 'Por favor ingrese el email',
    trigger: 'blur'
  },
  password: {
    required: true,
    message: 'Por favor ingrese la contraseña',
    trigger: 'blur'
  },
  role_id: {
    required: true,
    message: 'Por favor seleccione un rol',
    trigger: 'blur'
  },
  company_id: {
    required: true,
    message: 'Por favor seleccione una empresa',
    trigger: 'blur'
  }
};


// Handlers
const handleEdit = (user) => {
  editingUser.value = user;
  formValue.value = { ...user };
  showCreateModal.value = true;
};

const handleDelete = async (user) => {
  try {
    await store.deleteUser(user.id);
    message.success('Usuario eliminado correctamente');
  } catch (error) {
    message.error('Error al eliminar el usuario');
  }
};

const handleToggle = async (user, value) => {
  try {
    await store.updateUserStatus(user.id, { enabled: value });
    message.success('Estado actualizado correctamente');
  } catch (error) {
    message.error('Error al actualizar el estado');
  }
};

const handleSubmit = async () => {
  try {
    if (editingUser.value) {
      await store.updateUser(editingUser.value.id, formValue.value);
      message.success('Usuario actualizado correctamente');
    } else {
      await store.createUser(formValue.value);
      message.success('Usuario creado correctamente');
    }
    showCreateModal.value = false;
    editingUser.value = null;
    formValue.value = {
      name: '',
      email: '',
      password: '',
      role_id: '',
      company_id: '',
    };
  } catch (error) {
    message.error('Error al guardar el usuario');
  }
};

function openCreateModal() {
  editingUser.value = null;
  formValue.value = {
    name: '',
    email: '',
    password: '',
    role_id: '',
    company_id: '',
  };
  showCreateModal.value = true;
}

onMounted(async () => {
  try {
    console.log('Iniciando carga de usuarios...');
    await store.fetchUsers();
    console.log('Usuarios cargados:', users.value);
    message.success('Usuarios cargados correctamente');
  } catch (error) {
    console.error('Error al cargar usuarios:', error);
    message.error('Error al cargar los usuarios');
  }
});
</script>

<style>
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style>
