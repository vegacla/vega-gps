<template>
  <n-loading-bar-provider>
    <n-dialog-provider>
      <n-notification-provider>
        <n-message-provider>
          <AppLayout>
            <router-view />
          </AppLayout>
        </n-message-provider>
      </n-notification-provider>
    </n-dialog-provider>
  </n-loading-bar-provider>
</template>

<script setup>
import { onMounted, nextTick } from 'vue';
import AppLayout from './components/AppLayout.vue';
import { 
  NLoadingBarProvider, 
  NDialogProvider, 
  NNotificationProvider, 
  NMessageProvider,
  useMessage,
  useDialog,
  useNotification,
  useLoadingBar 
} from 'naive-ui';

// Crear una función para inicializar las APIs globales
const initGlobalApis = () => {
  window.$message = useMessage();
  window.$dialog = useDialog();
  window.$notification = useNotification();
  window.$loadingBar = useLoadingBar();
};

// Exponer las APIs de los componentes de UI para uso global
onMounted(() => {
  // Asegurarnos de que se ejecute después de que el componente esté montado
  nextTick(() => {
    initGlobalApis();
  });
});
</script>

<style>
/* Podemos usar las variables de colores de Naive UI */
:root {
  --primary-color: var(--n-primary-color);
  --text-color: var(--n-text-color);
}

body {
  margin: 0;
  font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Oxygen,
    Ubuntu, Cantarell, "Open Sans", "Helvetica Neue", sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
}
</style>
