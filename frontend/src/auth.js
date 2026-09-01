import { reactive } from 'vue'
import { api } from './api'

// Estado do usuario logado
// Fica aqui fora e nao dentro de um componente porque duas partes precisam consultar:
// os componentes (pra mostrar o nome) e o router (pra barrar rota privada)
// Se morasse dentro de um componente, o router nao alcançaria

// reactive é o que faz o Vue redesenhar a tela sozinho quando esse objeto muda

export const auth = reactive({
  user: null,
  carregando: true, // começa true porque no boot ainda nao perguntamos ao backend
})


// Chamado uma vez, na primeira navegação
// O cookie de sessao é HttpOnly, entao o JavaScript nao consegue ler ele
// A unica forma de saber se existe sessao valida é perguntar ao PHP
// Sem isso, dar F5 numa tela logada jogaria o usuario pro login

export async function carregarUsuario() {
  try {
    auth.user = await api.get('/me')
  } catch {
    auth.user = null // 401 aqui é resposta esperada (ninguem logado), nao é falha
  } finally {
    auth.carregando = false
  }
}

export async function entrar(email, password) {
  await api.post('/login', { email, password })

  auth.user = await api.get('/me') // o /login devolve so uma mensagem, entao busco o usuario depois
}

export async function cadastrar(name, email, password) {
  auth.user = await api.post('/register', { name, email, password }) // o /register ja abre a sessao e devolve o usuario
}

export async function sair() {
  await api.post('/logout')
  auth.user = null
}
