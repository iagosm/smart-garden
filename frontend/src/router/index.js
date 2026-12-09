import { createRouter, createWebHistory } from 'vue-router'
import PlantsView from '@/views/PlantsView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', redirect: { name: 'plants' } },
    {
      path: '/plantas',
      name: 'plants',
      component: PlantsView,
      meta: { title: 'Plantas' },
    },
    {
      path: '/analise',
      name: 'analysis',
      component: () => import('@/views/AnalysisView.vue'),
      meta: { title: 'Nova análise' },
    },
    {
      path: '/historico',
      name: 'history',
      component: () => import('@/views/HistoryView.vue'),
      meta: { title: 'Histórico' },
    },
    { path: '/:pathMatch(.*)*', redirect: { name: 'plants' } },
  ],
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · SmartGarden` : 'SmartGarden'
})

export default router
