import { createRouter, createWebHistory } from 'vue-router'
import LoginView from '../views/LoginView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'login', component: LoginView },
    { path: '/register', name: 'register', component: () => import('../views/RegisterView.vue') },
    { path: '/dashboard', name: 'dashboard', component: () => import('../views/DashboardView.vue') },
    { path: '/profile', name: 'profile', component: () => import('../views/ProfileView.vue') },
    { path: '/patients', name: 'patients', component: () => import('../views/PatientsView.vue') },
    { path: '/observations', name: 'observations', component: () => import('../views/ObservationsView.vue') },
    { path: '/recommendations', name: 'recommendations', component: () => import('../views/RecommendationsView.vue') },
    { path: '/journals', name: 'journals', component: () => import('../views/JournalsView.vue') },
    { path: '/progress', name: 'progress', component: () => import('../views/ProgressView.vue') },
    
    // --- RUTE HALAMAN VIP, KONSULTASI, & LAPORAN ---
    { path: '/premium', name: 'premium', component: () => import('../views/PremiumView.vue') },
    { path: '/consultation', name: 'consultation', component: () => import('../views/ConsultationView.vue') },
    { path: '/report', name: 'report', component: () => import('../views/ReportView.vue') },
    
    // --- RUTE KHUSUS ADMIN (5 Use Case) ---
    { path: '/admin', name: 'admin-dashboard', component: () => import('../views/AdminDashboardView.vue') },
    { path: '/admin/caregivers', name: 'admin-caregivers', component: () => import('../views/AdminCaregiversView.vue') },
    { path: '/admin/logs', name: 'admin-logs', component: () => import('../views/AdminLogsView.vue') },
    { path: '/admin/master', name: 'admin-master', component: () => import('../views/AdminMasterView.vue') },
    { path: '/admin/ai', name: 'admin-ai', component: () => import('../views/AdminAIConfigView.vue') },
    
    { path: '/:pathMatch(.*)*', redirect: '/dashboard' }
  ]
})

router.beforeEach((to, from, next) => {
  const isLoggedIn = localStorage.getItem('isLoggedIn')
  const role = localStorage.getItem('role')

  if (to.path.startsWith('/admin') && role !== 'admin') {
    alert("Akses Ditolak! Halaman ini hanya untuk Admin.")
    return next('/dashboard')
  }

  if (isLoggedIn && role === 'admin' && !to.path.startsWith('/admin') && to.path !== '/profile' && to.path !== '/' && to.path !== '/register') {
    return next('/admin')
  }

  if (isLoggedIn && (to.path === '/' || to.path === '/register')) {
    next('/dashboard')
  } else if (!isLoggedIn && to.path !== '/' && to.path !== '/register') {
    next('/')
  } else {
    next()
  }
})

export default router