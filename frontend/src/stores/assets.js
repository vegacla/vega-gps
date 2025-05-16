import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useAssetsStore = defineStore('assets', () => {
  const assets = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchAssets() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/assets');
      assets.value = res.data.data;
      return { success: true };
    } catch (err) {
      assets.value = [];
      error.value = err.message || 'Error al cargar los activos';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateAssetStatus(assetId, enabled) {
    const index = assets.value.findIndex(a => a.id === assetId);
    if (index !== -1) {
      assets.value[index] = {
        ...assets.value[index],
        enabled
      };
      return { success: true, name: assets.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createAsset(assetData) {
    try {
      const res = await axios.post('/api/assets', assetData);
      if (res.data && res.data.data) {
        assets.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear el activo' };
    }
  }

  async function updateAsset(assetId, assetData) {
    try {
      const res = await axios.put(`/api/assets/${assetId}`, assetData);
      if (res.data && res.data.data) {
        const idx = assets.value.findIndex(a => a.id === assetId);
        if (idx !== -1) {
          assets.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar el activo' };
    }
  }

  async function deleteAsset(assetId) {
    try {
      await axios.delete(`/api/assets/${assetId}`);
      assets.value = assets.value.filter(a => a.id !== assetId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar el activo' };
    }
  }

  return {
    assets,
    loading,
    error,
    fetchAssets,
    updateAssetStatus,
    createAsset,
    updateAsset,
    deleteAsset
  };
}); 