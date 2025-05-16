import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useGeofencesStore = defineStore('geofences', () => {
  const geofences = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchGeofences() {
    loading.value = true;
    error.value = null;
    try {
      console.log('Enviando solicitud a /api/geofences');
      const res = await axios.get('/api/geofences');
      console.log('Respuesta recibida:', res);
      geofences.value = res.data.data;
      return { success: true };
    } catch (err) {
      console.error('Error al cargar geocercas:', err);
      geofences.value = [];
      error.value = err.message || 'Error al cargar las geofences';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateGeofenceStatus(geofenceId, enabled) {
    const index = geofences.value.findIndex(g => g.id === geofenceId);
    if (index !== -1) {
      geofences.value[index] = {
        ...geofences.value[index],
        enabled
      };
      return { success: true, name: geofences.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createGeofence(geofenceData) {
    try {
      const res = await axios.post('/api/geofences', geofenceData);
      if (res.data && res.data.data) {
        geofences.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear la geofence' };
    }
  }

  async function updateGeofence(geofenceId, geofenceData) {
    try {
      const res = await axios.put(`/api/geofences/${geofenceId}`, geofenceData);
      if (res.data && res.data.data) {
        const idx = geofences.value.findIndex(g => g.id === geofenceId);
        if (idx !== -1) {
          geofences.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar la geofence' };
    }
  }

  async function deleteGeofence(geofenceId) {
    try {
      await axios.delete(`/api/geofences/${geofenceId}`);
      geofences.value = geofences.value.filter(g => g.id !== geofenceId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar la geofence' };
    }
  }

  return {
    geofences,
    loading,
    error,
    fetchGeofences,
    updateGeofenceStatus,
    createGeofence,
    updateGeofence,
    deleteGeofence
  };
}); 