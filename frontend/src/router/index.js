import { createRouter, createWebHistory } from 'vue-router'
import { auth, carregarUsuario } from '../auth'

import AuthenticationView from '../views/AuthenticationView.vue'
import EventsView from '../views/EventsView.vue'
import EventFormView from '../views/EventFormView.vue'
import EventDetailView from '../views/EventDetailView.vue'

const router = createRouter({
  history: createWebHistory(),

  routes: [
    {
      path: '/entrar',
      name: 'auth',
      component: AuthenticationView,
    },
    {
      // meta é um espaço livre pra guardar o que eu quiser sobre a rota
      // uso privada pra marcar quais exigem login, e leio isso no guard la embaixo
      path: '/',
      name: 'events',
      component: EventsView,
      meta: { privada: true },
    },
    {
      path: '/eventos/novo',
      name: 'event-new',
      component: EventFormView,
      meta: { privada: true },
    },
    {
      // deixo essa depois da /eventos/novo de proposito
      // o vue-router ja da prioridade pra rota com trecho fixo, mas manter
      // a ordem legivel evita alguem trocar depois e o "novo" virar um id
      path: '/eventos/:id',
      name: 'event-detail',
      component: EventDetailView,
      meta: { privada: true },
    },
    {
      // o :id vira parametro de rota, igual ao {id} do router do backend
      // criar e editar usam a mesma tela: se tem id, é edição
      path: '/eventos/:id/editar',
      name: 'event-edit',
      component: EventFormView,
      meta: { privada: true },
    },
  ],
})


// Guard, roda antes de toda navegação
// Retornar um objeto de rota redireciona, nao retornar nada deixa passar

router.beforeEach(async (to) => {
  // na primeira navegação ainda nao sabemos se tem sessao, perguntamos uma vez so
  if (auth.carregando) {
    await carregarUsuario()
  }

  if (to.meta.privada && !auth.user) {
    return { name: 'auth' }
  }

  // quem ja esta logado nao tem o que fazer na tela de login
  if (to.name === 'auth' && auth.user) {
    return { name: 'events' }
  }
})

export default router
