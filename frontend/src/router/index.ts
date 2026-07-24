import { createRouter, createWebHistory } from 'vue-router'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  scrollBehavior(to, _from, saved) {
    if (saved) return saved
    if (to.hash) return { el: to.hash, behavior: 'smooth' }
    return { top: 0 }
  },
  routes: [
    {
      path: '/',
      name: 'home',
      component: () => import('@/pages/HomePage.vue'),
      meta: { title: 'Аренда коммерческой недвижимости' },
    },
    {
      path: '/catalog',
      name: 'catalog',
      component: () => import('@/pages/CatalogPage.vue'),
      meta: { title: 'Каталог объектов' },
    },
    {
      path: '/property/:slug',
      name: 'property',
      component: () => import('@/pages/PropertyPage.vue'),
      meta: { title: 'Объект' },
    },
    {
      path: '/news',
      name: 'news',
      component: () => import('@/pages/NewsListPage.vue'),
      meta: { title: 'Новости' },
    },
    {
      path: '/news/:slug',
      name: 'news-detail',
      component: () => import('@/pages/NewsDetailPage.vue'),
      meta: { title: 'Новость' },
    },
    {
      path: '/about',
      name: 'about',
      component: () => import('@/pages/AboutPage.vue'),
      meta: { title: 'О компании' },
    },
    {
      path: '/contacts',
      name: 'contacts',
      component: () => import('@/pages/ContactsPage.vue'),
      meta: { title: 'Контакты' },
    },
    {
      path: '/privacy',
      name: 'privacy',
      component: () => import('@/pages/PrivacyPage.vue'),
      meta: { title: 'Политика конфиденциальности' },
    },
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/pages/NotFoundPage.vue'),
      meta: { title: 'Страница не найдена' },
    },
  ],
})

router.afterEach((to) => {
  if (to.name === 'not-found') return
})

export default router
