import { createApp } from 'vue'
import PrimeVue from 'primevue/config'
import ToastService from 'primevue/toastservice'
import ConfirmationService from 'primevue/confirmationservice'

import App from './App.vue'
import router from './router'
import theme from './theme'

import 'primeicons/primeicons.css'
import './assets/main.css'

const app = createApp(App)

app.use(router)
app.use(PrimeVue, {
  theme: {
    preset: theme,
    options: { darkModeSelector: false },
  },
  locale: {
    accept: 'Sim',
    reject: 'Não',
    emptyMessage: 'Nenhuma opção disponível',
  },
})
app.use(ToastService)
app.use(ConfirmationService)

app.mount('#app')
