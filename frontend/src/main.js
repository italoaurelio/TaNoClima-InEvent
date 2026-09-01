import { createApp } from 'vue'
import App from './App.vue'
import router from './router'
import './style.css' // CSS global — tokens, botões, formulário, skeleton

createApp(App)
  .use(router) // Usado para chamar o router, que vai para ./router/
  .mount('#app')
