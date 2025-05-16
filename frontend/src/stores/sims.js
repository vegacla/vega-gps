import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useSimsStore = defineStore('sims', () => {
  const sims = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchSims() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/sims');
      sims.value = res.data.data;
      return { success: true };
    } catch (err) {
      sims.value = [];
      error.value = err.message || 'Error al cargar las sims';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateSimStatus(simId, enabled) {
    const index = sims.value.findIndex(s => s.id === simId);
    if (index !== -1) {
      sims.value[index] = {
        ...sims.value[index],
        enabled
      };
      return { success: true, name: sims.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createSim(simData) {
    try {
      const res = await axios.post('/api/sims', simData);
      if (res.data && res.data.data) {
        sims.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear la sim' };
    }
  }

  async function updateSim(simId, simData) {
    try {
      const res = await axios.put(`/api/sims/${simId}`, simData);
      if (res.data && res.data.data) {
        const idx = sims.value.findIndex(s => s.id === simId);
        if (idx !== -1) {
          sims.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar la sim' };
    }
  }

  async function deleteSim(simId) {
    try {
      await axios.delete(`/api/sims/${simId}`);
      sims.value = sims.value.filter(s => s.id !== simId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar la sim' };
    }
  }

  return {
    sims,
    loading,
    error,
    fetchSims,
    updateSimStatus,
    createSim,
    updateSim,
    deleteSim
  };
}); 