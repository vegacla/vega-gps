import { createRouter, createWebHistory } from 'vue-router';
import DevicesView from '../views/DevicesView.vue';
import AssetsView from '../views/AssetsView.vue';
import CompaniesView from '../views/CompaniesView.vue';
import DashboardView from '../views/DashboardView.vue';
import GeofencesView from '../views/GeofencesView.vue';
import CategoriesView from '../views/CategoriesView.vue';
import SimsView from '../views/SimsView.vue';
import UsersView from '../views/UsersView.vue';

const routes = [
  {
    path: '/',
    name: 'dashboard',
    component: DashboardView,
  },
  {
    path: '/devices',
    name: 'devices',
    component: DevicesView,
  },
  {
    path: '/assets',
    name: 'assets',
    component: AssetsView,
  },
  {
    path: '/companies',
    name: 'companies',
    component: CompaniesView,
  },
  {
    path: '/geofences',
    name: 'geofences',
    component: GeofencesView,
  },
  {
    path: '/categories',
    name: 'categories',
    component: CategoriesView,
  },
  {
    path: '/sims',
    name: 'sims',
    component: SimsView,
  },
  {
    path: '/users',
    name: 'users',
    component: UsersView,
  },
];

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
});

export default router;
