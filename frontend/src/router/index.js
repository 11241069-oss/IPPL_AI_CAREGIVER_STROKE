import { createRouter, createWebHistory } from 'vue-router'

import LoginView from '../views/LoginView.vue'
import RegisterView from '../views/RegisterView.vue'
import DashboardView from '../views/DashboardView.vue'
import ProfileView from '../views/ProfileView.vue'
import PatientsView from '../views/PatientsView.vue'
import ObservationsView from '../views/ObservationsView.vue'
import RecommendationsView from '../views/RecommendationsView.vue'
import JournalsView from '../views/JournalsView.vue'
import ProgressView from '../views/ProgressView.vue'

// --- HALAMAN VIP, KONSULTASI, & LAPORAN ---
import PremiumView from '../views/PremiumView.vue'
import ConsultationView from '../views/ConsultationView.vue'
import ReportView from '../views/ReportView.vue'

// --- HALAMAN KHUSUS ADMIN ---
import AdminDashboardView from '../views/AdminDashboardView.vue'
import AdminCaregiversView from '../views/AdminCaregiversView.vue'
import AdminLogsView from '../views/AdminLogsView.vue'
import AdminMasterView from '../views/AdminMasterView.vue'
import AdminAIConfigView from '../views/AdminAIConfigView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    { path: '/', name: 'login', component: LoginView },
    { path: '/register', name: 'register', component: RegisterView },
    { path: '/dashboard', name: 'dashboard', component: DashboardView },
    { path: '/profile', name: 'profile', component: ProfileView },
    { path: '/patients', name: 'patients', component: PatientsView },
    { path: '/observations', name: 'observations', component: ObservationsView },
    { path: '/recommendations', name: 'recommendations', component: RecommendationsView },
    { path: '/journals', name: 'journals', component: JournalsView },
    { path: '/progress', name: 'progress', component: ProgressView },
    
    // --- RUTE HALAMAN VIP, KONSULTASI, & LAPORAN ---
    { path: '/premium', name: 'premium', component: PremiumView },
    { path: '/consultation', name: 'consultation', component: ConsultationView },
    { path: '/report', name: 'report', component: ReportView },
    
    // --- RUTE KHUSUS ADMIN (5 Use Case) ---
    { path: '/admin', name: 'admin-dashboard', component: AdminDashboardView },
    { path: '/admin/caregivers', name: 'admin-caregivers', component: AdminCaregiversView },
    { path: '/admin/logs', name: 'admin-logs', component: AdminLogsView },
    { path: '/admin/master', name: 'admin-master', component: AdminMasterView },
    { path: '/admin/ai', name: 'admin-ai', component: AdminAIConfigView },
    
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