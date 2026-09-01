<script setup>
import { ref, watch, onBeforeUnmount } from 'vue'
import { api } from '../api'

const props = defineProps({
  // local ja escolhido, usado quando a tela esta editando um evento existente
  selecionado: { type: String, default: '' },
})

const emit = defineEmits(['selecionar'])

const termo = ref('')
const resultados = ref([])
const buscando = ref(false)
const buscou = ref(false) // pra so mostrar nada encontrado depois de uma busca de verdade

const ESPERA = 450 // ms sem digitar antes de chamar a API
const MINIMO = 2   // nao busca com uma letra so, ia trazer o mundo inteiro

let timer = null

async function buscar() {
  buscando.value = true
  buscou.value = true

  try {
    resultados.value = await api.get(`/locations/search?q=${encodeURIComponent(termo.value)}`)
    // encodeURIComponent escapa espaço e acento, sem ele "São Paulo" quebra a URL
  } catch {
    resultados.value = []
  } finally {
    buscando.value = false
  }
}

// debounce: em vez de chamar a API a cada tecla, espero a pessoa parar de digitar
// a cada mudança eu cancelo o timer anterior e marco um novo
// so quando passa o tempo sem nenhuma tecla nova é que a busca acontece
// sem isso, digitar "Recife" dispararia 6 requisições

watch(termo, (valor) => {
  clearTimeout(timer)

  if (valor.trim().length < MINIMO) {
    resultados.value = []
    buscou.value = false
    return
  }

  timer = setTimeout(buscar, ESPERA)
})

// se o componente sair da tela com um timer pendente, a busca dispararia
// depois de ele nao existir mais, entao limpo na saida
onBeforeUnmount(() => clearTimeout(timer))

// monta o texto que fica salvo no evento, tipo "Recife, Pernambuco, BR"
// o estado nem sempre vem na resposta da API, por isso o filter tira o vazio

function rotulo(local) {
  return [local.name, local.state, local.country].filter(Boolean).join(', ')
}

function escolher(local) {
  emit('selecionar', {
    location_name: rotulo(local),
    lat: local.lat,
    lon: local.lon,
  })

  clearTimeout(timer)
  resultados.value = []
  termo.value = ''
  buscou.value = false
}
</script>

<template>
  <div class="campo">
    <label for="cidade">Local</label>

    <!-- ja tem local escolhido, mostra e oferece trocar -->
    <div v-if="props.selecionado" class="escolhido">
      <span>{{ props.selecionado }}</span>
      <button type="button" class="btn btn-ghost btn-sm" @click="emit('selecionar', null)">
        Trocar
      </button>
    </div>

    <template v-else>
      <div class="entrada">
        <input
          id="cidade"
          v-model="termo"
          type="text"
          autocomplete="off"
          placeholder="Comece a digitar a cidade"
        />
        <span v-if="buscando" class="girando" aria-hidden="true"></span>
      </div>

      <ul v-if="resultados.length" class="resultados">
        <li v-for="local in resultados" :key="`${local.lat},${local.lon}`">
          <button type="button" @click="escolher(local)">
            <span>{{ rotulo(local) }}</span>
            <span class="muted coord">{{ local.lat.toFixed(2) }}, {{ local.lon.toFixed(2) }}</span>
          </button>
        </li>
      </ul>

      <p v-else-if="buscou && !buscando" class="muted nada">
        Nenhuma cidade encontrada com esse nome.
      </p>
      <p v-else class="muted nada">
        A busca acontece sozinha quando você parar de digitar.
      </p>
    </template>
  </div>
</template>

<style scoped>
.entrada {
  position: relative;
}

/* indicador de carregamento dentro do input, no canto direito */
.girando {
  position: absolute;
  right: 12px;
  top: 50%;
  width: 15px;
  height: 15px;
  margin-top: -8px;
  border: 2px solid var(--divider);
  border-top-color: var(--accent);
  border-radius: 999px;
  animation: girar .7s linear infinite;
}

@keyframes girar {
  to { transform: rotate(360deg); }
}

@media (prefers-reduced-motion: reduce) {
  .girando { animation: none; }
}

.escolhido {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 9px 9px 9px 13px;
  border: 1px solid var(--divider);
  border-radius: var(--r-sm);
  min-height: 42px;
}

.resultados {
  list-style: none;
  margin: 8px 0 0;
  padding: 0;
  border: 1px solid var(--divider);
  border-radius: var(--r-sm);
  overflow: hidden;
}

.resultados li + li {
  border-top: 1px solid var(--divider);
}

.resultados button {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  padding: 10px 13px;
  background: none;
  border: none;
  font: inherit;
  color: inherit;
  text-align: left;
  cursor: pointer;
}

.resultados button:hover {
  background: color-mix(in srgb, var(--text) 6%, transparent);
}

.coord {
  font-size: 12px;
  white-space: nowrap;
}

.nada {
  font-size: 12.5px;
  margin: 6px 0 0;
}
</style>
