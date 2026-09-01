<script setup>
import { ref, computed, onMounted } from 'vue'
import { api } from '../api'
import EventCard from '../components/EventCard.vue'

const eventos = ref([])
const carregando = ref(true)
const erro = ref('')

// converte "2026-09-04 19:00" em Date
// preciso do T no lugar do espaço porque o Safari nao aceita o formato com espaço
function paraData(startsAt) {
  return new Date(startsAt.replace(' ', 'T'))
}

// o backend ja devolve ordenado por data, mas aqui eu jogo os encerrados pro fim
// evento que ja passou nao interessa mais, quem importa é o proximo a acontecer
const ordenados = computed(() => {
  const agora = new Date()

  // uso slice() pra copiar antes de ordenar, porque sort() altera o array original
  return eventos.value.slice().sort((a, b) => {
    const dataA = paraData(a.starts_at)
    const dataB = paraData(b.starts_at)

    const passouA = dataA < agora
    const passouB = dataB < agora

    // se um passou e o outro nao, o que passou vai pro fim
    if (passouA !== passouB) return passouA ? 1 : -1

    // entre dois futuros, o mais proximo primeiro
    // entre dois passados, o mais recente primeiro
    return passouA ? dataB - dataA : dataA - dataB
  })
})

// frase de resumo embaixo do titulo
const resumo = computed(() => {
  const total = eventos.value.length
  if (total === 0) return ''

  const agora = new Date()
  const futuros = eventos.value.filter((e) => paraData(e.starts_at) >= agora).length

  const palavra = total === 1 ? 'evento cadastrado' : 'eventos cadastrados'

  return `${total} ${palavra} · ${futuros} ainda por vir`
})

async function carregar() {
  try {
    eventos.value = await api.get('/events')
  } catch {
    erro.value = 'Não foi possível carregar seus eventos'
  } finally {
    carregando.value = false
  }
}

async function excluir(id) {
  if (!confirm('Excluir este evento?')) return

  try {
    await api.del(`/events/${id}`)

    // removo da lista local em vez de buscar tudo de novo
    // uma requisição a menos e a tela nao pisca
    eventos.value = eventos.value.filter((e) => e.id !== id)
  } catch {
    erro.value = 'Não foi possível excluir o evento'
  }
}

onMounted(carregar)
</script>

<template>
  <div class="topo-pagina rise">
    <div>
      <p class="eyebrow">Painel</p>
      <h1 class="titulo">Meus eventos</h1>
      <p v-if="resumo" class="muted resumo">{{ resumo }}</p>
    </div>

    <RouterLink class="btn novo" :to="{ name: 'event-new' }">+ Novo evento</RouterLink>
  </div>

  <p v-if="erro" class="erro">{{ erro }}</p>

  <!-- dois cards falsos enquanto os dados nao chegam -->
  <div v-if="carregando" class="grade">
    <div class="card"><div class="skeleton" style="height: 210px"></div></div>
    <div class="card"><div class="skeleton" style="height: 210px"></div></div>
  </div>

  <div v-else-if="eventos.length === 0" class="vazio rise">
    <h3>Nenhum evento cadastrado</h3>
    <p class="muted">Cadastre um evento para acompanhar a previsão do dia e do local dele.</p>
    <RouterLink class="btn" :to="{ name: 'event-new' }">Cadastrar o primeiro</RouterLink>
  </div>

  <div v-else class="grade">
    <!-- :key ajuda o Vue a saber qual item é qual quando a lista muda,
         pra ele reaproveitar os elementos em vez de redesenhar tudo -->
    <EventCard
      v-for="(evento, i) in ordenados"
      :key="evento.id"
      :evento="evento"
      :indice="i"
      @excluir="excluir"
    />
  </div>
</template>

<style scoped>
.topo-pagina {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 16px;
  flex-wrap: wrap;
  margin-bottom: 24px;
}

.eyebrow,
.resumo {
  margin: 0;
}

.resumo {
  font-size: 14px;
}

.novo {
  text-decoration: none;
  min-height: 44px;
  display: inline-flex;
  align-items: center;
  padding-inline: 22px;
  font-size: 15px;
}

/* auto-fill com minmax deixa o navegador decidir quantas colunas cabem
   em tela grande dá 2 ou 3, no celular vira uma so, sem media query */
.grade {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
  gap: 18px;
}

@media (max-width: 460px) {
  .grade {
    grid-template-columns: 1fr;
  }
}

.vazio {
  padding: 56px 20px;
  text-align: center;
  border-radius: var(--r);
  border: 1px dashed var(--divider);
}

.vazio h3 {
  font-size: 21px;
  margin-bottom: 4px;
}

.vazio p {
  font-size: 14px;
  margin: 0;
}

.vazio a {
  display: inline-block;
  margin-top: 18px;
  text-decoration: none;
}
</style>
