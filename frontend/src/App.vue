<script setup>
// script setup é a forma curta da Composition API do Vue 3
// tudo que eu declaro aqui ja fica disponivel no template, sem precisar exportar nada

import { computed } from 'vue'
import { RouterView, useRouter } from 'vue-router'
import { auth, sair } from './auth'
import { tema, alternarTema } from './theme'
import AppLogo from './components/AppLogo.vue'

const router = useRouter()

// iniciais do usuario pro circulo do canto, tipo "IA" de Italo Aurelio
const iniciais = computed(() => {
  if (!auth.user) return ''

  return auth.user.name
    .trim()
    .split(' ')
    .filter(Boolean)
    .slice(0, 2)
    .map((parte) => parte[0].toUpperCase())
    .join('')
})

async function logout() {
  await sair()
  router.push({ name: 'auth' })
}
</script>

<template>
  <!-- o cabeçalho so existe quando tem alguem logado -->
  <header v-if="auth.user" class="topo">
    <div class="topo-conteudo">
      <RouterLink :to="{ name: 'events' }" class="marca">
        <AppLogo :altura="30" />
      </RouterLink>

      <div class="acoes">
        <button
          class="btn-icone"
          type="button"
          :title="tema === 'dark' ? 'Usar tema claro' : 'Usar tema escuro'"
          @click="alternarTema"
        >
          {{ tema === 'dark' ? '☀' : '☾' }}
        </button>

        <span class="avatar" :title="auth.user.name">{{ iniciais }}</span>

        <button class="btn btn-ghost btn-sm" type="button" @click="logout">Sair</button>
      </div>
    </div>
  </header>

  <main class="container">
    <!-- aqui o router encaixa a tela da rota atual -->
    <RouterView />
  </main>
</template>

<style scoped>
/* scoped faz o Vue aplicar esse CSS so neste componente
   ele poe um atributo unico em cada elemento e usa isso no seletor,
   entao uma classe .topo aqui nao vaza pra outro arquivo */

/* sticky + blur deixa o header colado no topo com o conteudo passando por baixo
   o color-mix com transparent é o que permite ver o fundo desfocado */
.topo {
  position: sticky;
  top: 0;
  z-index: 20;
  backdrop-filter: blur(14px);
  background: color-mix(in srgb, var(--bg) 82%, transparent);
  border-bottom: 1px solid var(--divider);
}

.topo-conteudo {
  max-width: 1180px;
  margin: 0 auto;
  padding: 12px 20px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
}

.marca {
  display: inline-flex;
  text-decoration: none;
}

.acoes {
  display: flex;
  align-items: center;
  gap: 8px;
}

.avatar {
  width: 38px;
  height: 38px;
  border-radius: 999px;
  display: grid;
  place-items: center;
  background: var(--accent);
  color: var(--bg);
  font-family: var(--font-heading);
  font-weight: 700;
  font-size: 14px;
}
</style>
