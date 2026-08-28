import { createRouter, createWebHistory } from 'vue-router'

import SearchView from '../views/SearchView.vue'
import DashboardView from '../views/DashboardView.vue'

const router = createRouter({
  history: createWebHistory(),

  routes: [
    {
      path: '/',
      name: 'search', // Página incial
      component: SearchView
    },
    {
      path: '/weather/:city',
      name: 'weather', // Dashboard pós consulta
      component: DashboardView
    }
  ]
})

export default router