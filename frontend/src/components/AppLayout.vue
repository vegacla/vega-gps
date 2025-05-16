<template>
  <n-config-provider>
    <n-layout has-sider>
      <!-- Sidebar -->
      <n-layout-sider
        collapse-mode="width"
        :collapsed-width="64"
        :width="240"
        :collapsed="collapsed"
        show-trigger
        @update:collapsed="collapsed = $event"
        bordered
      >
        <div class="sidebar-logo">
          <n-icon size="36" color="#2080f0">
            <LogoIcon />
          </n-icon>
          <span v-if="!collapsed" class="app-name">Vega GPS</span>
        </div>
        <n-menu
          :collapsed="collapsed"
          :collapsed-width="64"
          :collapsed-icon-size="22"
          :options="menuOptions"
          :value="activeKey"
          @update:value="handleMenuUpdate"
        />
      </n-layout-sider>

      <n-layout>
        <!-- Header -->
        <n-layout-header bordered>
          <div class="header-content">
            <n-space>
              <n-button text @click="collapsed = !collapsed">
                <n-icon size="24">
                  <MenuIcon />
                </n-icon>
              </n-button>
              <n-breadcrumb>
                <n-breadcrumb-item>Vega GPS</n-breadcrumb-item>
                <n-breadcrumb-item>{{ currentRoute }}</n-breadcrumb-item>
              </n-breadcrumb>
            </n-space>
            <n-space>
              <n-dropdown trigger="click" :options="userMenuOptions" @select="handleUserMenuSelect">
                <n-button text>
                  <n-avatar round size="small">
                    <n-icon>
                      <UserIcon />
                    </n-icon>
                  </n-avatar>
                  <span v-if="!collapsed" style="margin-left: 8px">Admin</span>
                </n-button>
              </n-dropdown>
            </n-space>
          </div>
        </n-layout-header>

        <!-- Main content -->
        <n-layout-content content-style="padding: 24px;">
          <n-card>
            <slot />
          </n-card>
        </n-layout-content>

        <!-- Footer -->
        <n-layout-footer bordered>
          <div class="footer-content">
            Vega GPS © 2025
          </div>
        </n-layout-footer>
      </n-layout>
    </n-layout>
  </n-config-provider>
</template>

<script setup>
import { ref, computed, h } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import {
  NConfigProvider,
  NLayout,
  NLayoutSider,
  NLayoutHeader, 
  NLayoutContent,
  NLayoutFooter,
  NMenu,
  NIcon,
  NButton,
  NSpace,
  NBreadcrumb,
  NBreadcrumbItem,
  NDropdown,
  NAvatar,
  NCard
} from 'naive-ui';
import { 
  LogoIcon, 
  MenuIcon, 
  UserIcon, 
  DashboardIcon, 
  DevicesIcon, 
  AssetsIcon,
  CategoriesIcon,
  CompaniesIcon,
  GeocercasIcon,
  SimsIcon,
  UsersIcon
} from '../icons';

const router = useRouter();
const route = useRoute();
const collapsed = ref(false);

// Opciones del menú
const menuOptions = [
  {
    label: 'Inicio',
    key: 'dashboard',
    icon: renderIcon(DashboardIcon)
  },
  {
    label: 'Activos',
    key: 'assets',
    icon: renderIcon(AssetsIcon)
  },
  {
    label: 'Categorías',
    key: 'categories',
    icon: renderIcon(CategoriesIcon)
  },
  {
    label: 'Dispositivos',
    key: 'devices',
    icon: renderIcon(DevicesIcon)
  },
  {
    label: 'Empresas',
    key: 'companies',
    icon: renderIcon(CompaniesIcon)
  },
  {
    label: 'Geocercas',
    key: 'geofences',
    icon: renderIcon(GeocercasIcon)
  },
  {
    label: 'Sims',
    key: 'sims',
    icon: renderIcon(SimsIcon)
  },
  {
    label: 'Usuarios',
    key: 'users',
    icon: renderIcon(UsersIcon)
  },

];

// Opciones del menú de usuario
const userMenuOptions = [
  {
    label: 'Cerrar sesión',
    key: 'logout'
  }
];

// Ruta actual mostrada en breadcrumb
const currentRoute = computed(() => {
  const path = route.path.split('/')[1];
  return path.charAt(0).toUpperCase() + path.slice(1) || 'Inicio';
});

// Key activa basada en la ruta actual
const activeKey = computed(() => {
  const path = route.path.split('/')[1];
  return path || 'dashboard';
});

// Helper para renderizar iconos
function renderIcon(icon) {
  return () => h(NIcon, null, { default: () => h(icon) });
}

// Handlers
function handleMenuUpdate(key) {
  router.push(`/${key}`);
}

function handleUserMenuSelect(key) {
  if (key === 'logout') {
    // TODO: Implementar cierre de sesión
    console.log('Cerrar sesión');
  }
}
</script>

<style scoped>
.sidebar-logo {
  height: 64px;
  padding: 12px;
  display: flex;
  align-items: center;
  gap: 12px;
}

.app-name {
  font-size: 18px;
  font-weight: 500;
}

.header-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0 16px;
  height: 64px;
}

.footer-content {
  text-align: center;
  padding: 12px;
  color: #909399;
}
</style>
