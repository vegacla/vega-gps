import { defineStore } from 'pinia';
import { ref } from 'vue';
import axios from 'axios';

export const useDevicesStore = defineStore('devices', () => {
  const devices = ref([]);
  const loading = ref(false);
  const error = ref(null);

  async function fetchDevices() {
    loading.value = true;
    error.value = null;
    try {
      const res = await axios.get('/api/devices');
      devices.value = res.data.data;
      return { success: true };
    } catch (err) {
      devices.value = [];
      error.value = err.message || 'Error al cargar los dispositivos';
      return { success: false, error: error.value };
    } finally {
      loading.value = false;
    }
  }

  function updateDeviceStatus(deviceId, enabled) {
    const index = devices.value.findIndex(d => d.id === deviceId);
    if (index !== -1) {
      devices.value[index] = {
        ...devices.value[index],
        enabled
      };
      return { success: true, name: devices.value[index].name, enabled };
    } else {
      return { success: false };
    }
  }

  async function createDevice(deviceData) {
    try {
      const res = await axios.post('/api/devices', deviceData);
      if (res.data && res.data.data) {
        devices.value.push(res.data.data);
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al crear el dispositivo' };
    }
  }

  async function updateDevice(deviceId, deviceData) {
    try {
      const res = await axios.put(`/api/devices/${deviceId}`, deviceData);
      if (res.data && res.data.data) {
        const idx = devices.value.findIndex(d => d.id === deviceId);
        if (idx !== -1) {
          devices.value[idx] = res.data.data;
        }
      }
      return { success: true, data: res.data.data };
    } catch (err) {
      return { success: false, error: err.message || 'Error al actualizar el dispositivo' };
    }
  }

  async function deleteDevice(deviceId) {
    try {
      await axios.delete(`/api/devices/${deviceId}`);
      devices.value = devices.value.filter(d => d.id !== deviceId);
      return { success: true };
    } catch (err) {
      return { success: false, error: err.message || 'Error al eliminar el dispositivo' };
    }
  }

  return {
    devices,
    loading,
    error,
    fetchDevices,
    updateDeviceStatus,
    createDevice,
    updateDevice,
    deleteDevice
  };
});
