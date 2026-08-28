import { createApp } from 'vue'
import App from './App.vue'
import router from './router'

createApp(App) 
  .use(router) // Usado para chamar o router, que vai para ./router/
  .mount('#app')