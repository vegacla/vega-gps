import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useCompaniesStore = defineStore('companies', () => {
  const companies = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchCompanies() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/companies');
      companies.value = res.data.data;
      return { success: true };
    } catch (err) {
      companies.value = [];
      error.value = err.message || 'Error al cargar las empresas';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateCompanyStatus(companyId, enabled) {
    const index = companies.value.findIndex(c => c.id === companyId);
    if (index !== -1) {
      companies.value[index] = {
        ...companies.value[index],
        enabled
      };
      return { success: true, name: companies.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createCompany(companyData) {
    try {
      const res = await axios.post('/api/companies', companyData);
      if (res.data && res.data.data) {
        companies.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear la empresa' };
    }
  }

  async function updateCompany(companyId, companyData) {
    try {
      const res = await axios.put(`/api/companies/${companyId}`, companyData);
      if (res.data && res.data.data) {
        const idx = companies.value.findIndex(c => c.id === companyId);
        if (idx !== -1) {
          companies.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar la empresa' };
    }
  }

  async function deleteCompany(companyId) {
    try {
      await axios.delete(`/api/companies/${companyId}`);
      companies.value = companies.value.filter(c => c.id !== companyId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar la empresa' };
    }
  }

  return {
    companies,
    loading,
    error,
    fetchCompanies,
    updateCompanyStatus,
    createCompany,
    updateCompany,
    deleteCompany
  };
}); 