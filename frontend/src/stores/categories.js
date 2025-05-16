import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useCategoriesStore = defineStore('categories', () => {
  const categories = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchCategories() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/categories');
      categories.value = res.data.data;
      return { success: true };
    } catch (err) {
      categories.value = [];
      error.value = err.message || 'Error al cargar las categorías';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateCategoryStatus(categoryId, enabled) {
    const index = categories.value.findIndex(c => c.id === categoryId);
    if (index !== -1) {
      categories.value[index] = {
        ...categories.value[index],
        enabled
      };
      return { success: true, name: categories.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createCategory(categoryData) {
    try {
      const res = await axios.post('/api/categories', categoryData);
      if (res.data && res.data.data) {
        categories.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear la categoría' };
    }
  }

  async function updateCategory(categoryId, categoryData) {
    try {
      const res = await axios.put(`/api/categories/${categoryId}`, categoryData);
      if (res.data && res.data.data) {
        const idx = categories.value.findIndex(c => c.id === categoryId);
        if (idx !== -1) {
          categories.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar la categoría' };
    }
  }

  async function deleteCategory(categoryId) {
    try {
      await axios.delete(`/api/categories/${categoryId}`);
      categories.value = categories.value.filter(c => c.id !== categoryId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar la categoría' };
    }
  }

  return {
    categories,
    loading,
    error,
    fetchCategories,
    updateCategoryStatus,
    createCategory,
    updateCategory,
    deleteCategory
  };
}); 