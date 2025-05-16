import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useUsersStore = defineStore('users', () => {
  const users = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchUsers() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/users');
      users.value = res.data.data;
      return { success: true };
    } catch (err) {
      users.value = [];
      error.value = err.message || 'Error al cargar los usuarios';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateUserStatus(userId, enabled) {
    const index = users.value.findIndex(u => u.id === userId);
    if (index !== -1) {
      users.value[index] = {
        ...users.value[index],
        enabled
      };
      return { success: true, name: users.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createUser(userData) {
    try {
      const res = await axios.post('/api/users', userData);
      if (res.data && res.data.data) {
        users.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear el usuario' };
    }
  }

  async function updateUser(userId, userData) {
    try {
      const res = await axios.put(`/api/users/${userId}`, userData);
      if (res.data && res.data.data) {
        const idx = users.value.findIndex(u => u.id === userId);
        if (idx !== -1) {
          users.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar el usuario' };
    }
  }

  async function deleteUser(userId) {
    try {
      await axios.delete(`/api/users/${userId}`);
      users.value = users.value.filter(u => u.id !== userId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar el usuario' };
    }
  }

  return {
    users,
    loading,
    error,
    fetchUsers,
    updateUserStatus,
    createUser,
    updateUser,
    deleteUser
  };
}); 