<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '../api'
import CitySearch from '../components/CitySearch.vue'

const route = useRoute()
const router = useRouter()

// criar e editar usam esta mesma tela
// se a rota trouxe um id é edição, se nao trouxe é criação
// o id vem como string da URL, entao converto pra numero

const eventoId = route.params.id ? Number(route.params.id) : null
const editando = eventoId !== null

const name = ref('')
const local = ref(null) // { location_name, lat, lon }, preenchido pelo CitySearch
const startsAt = ref('') // formato do input datetime-local, 2026-09-04T19:00

const errors = ref({})
const erroGeral = ref('')
const salvando = ref(false)
const carregando = ref(editando) // so precisa carregar se estiver editando

onMounted(async () => {
  if (!editando) return

  try {
    const evento = await api.get(`/events/${eventoId}`)

    name.value = evento.name
    local.value = {
      location_name: evento.location_name,
      lat: evento.lat,
      lon: evento.lon,
    }

    // o banco guarda 2026-09-04 19:00 e o input exige 2026-09-04T19:00
    // a diferença é so o T no lugar do espaço
    startsAt.value = evento.starts_at.replace(' ', 'T')
  } catch {
    erroGeral.value = 'Não foi possível carregar o evento'
  } finally {
    carregando.value = false
  }
})

function aoSelecionarLocal(escolha) {
  local.value = escolha // vem null quando o usuário clica em Trocar
}

async function salvar() {
  errors.value = {}
  erroGeral.value = ''

  // validação de local aqui no front porque o backend recebe lat/lon
  // e sem escolher uma cidade eu nao teria o que mandar
  if (!local.value) {
    errors.value.city = 'Busque e selecione um local'
    return
  }

  salvando.value = true

  const corpo = {
    name: name.value,
    city: local.value.location_name,
    lat: local.value.lat,
    lon: local.value.lon,
    starts_at: startsAt.value.replace('T', ' '), // desfaz a troca feita la em cima
  }

  try {
    if (editando) {
      await api.put(`/events/${eventoId}`, corpo)
    } else {
      await api.post('/events', corpo)
    }

    router.push({ name: 'events' })
  } catch (e) {
    if (e.data?.errors) {
      errors.value = e.data.errors
    } else {
      erroGeral.value = e.data?.error || 'Não foi possível salvar o evento'
    }
  } finally {
    salvando.value = false
  }
}
</script>

<template>
  <div class="tela rise">
    <RouterLink class="voltar muted" :to="{ name: 'events' }">← Voltar aos eventos</RouterLink>

    <p class="eyebrow">{{ editando ? 'Edição' : 'Cadastro' }}</p>
    <h1 class="titulo">{{ editando ? 'Editar evento' : 'Novo evento' }}</h1>

    <div v-if="carregando" class="card">
      <div class="skeleton" style="height: 240px"></div>
    </div>

    <form v-else class="card" @submit.prevent="salvar">
      <div class="campo">
        <label for="nome">Nome do evento</label>
        <input id="nome" v-model="name" type="text" placeholder="Ex: Congresso InEvent 2026" />
        <p v-if="errors.name" class="erro">{{ errors.name }}</p>
      </div>

      <CitySearch :selecionado="local?.location_name || ''" @selecionar="aoSelecionarLocal" />
      <p v-if="errors.city" class="erro">{{ errors.city }}</p>
      <p v-if="errors.latitude" class="erro">{{ errors.latitude }}</p>

      <div class="campo">
        <label for="data">Data e hora de início</label>
        <input id="data" v-model="startsAt" type="datetime-local" />
        <p v-if="errors.date" class="erro">{{ errors.date }}</p>
      </div>

      <p v-if="erroGeral" class="erro">{{ erroGeral }}</p>

      <div class="acoes">
        <button class="btn" type="submit" :disabled="salvando">
          {{ salvando ? 'Salvando...' : 'Salvar evento' }}
        </button>
        <RouterLink class="btn btn-ghost" :to="{ name: 'events' }">Cancelar</RouterLink>
      </div>
    </form>
  </div>
</template>

<style scoped>
.tela {
  max-width: 640px;
  margin: 0 auto; /* centraliza o formulario, que é mais estreito que o container */
}

.voltar {
  display: inline-block;
  font-size: 13px;
  text-decoration: none;
  margin-bottom: 14px;
}

.eyebrow {
  margin: 0;
}

.titulo {
  margin: 2px 0 22px;
}

.card {
  padding: 26px;
}

.acoes {
  display: flex;
  gap: 8px;
  margin-top: 22px;
}

.acoes a {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
}
</style>
