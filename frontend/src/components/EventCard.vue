<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import WeatherPanel from './WeatherPanel.vue'

const props = defineProps({
  evento: { type: Object, required: true },
  indice: { type: Number, default: 0 }, // posição na lista, usada pra escalonar a animação
})

// defineEmits declara os eventos que este componente dispara pra quem o usa
// o card nao deleta nada sozinho: ele avisa "clicaram em excluir" e a tela de
// lista decide o que fazer, componente filho nao deve mexer em dado que nao é dele

const emit = defineEmits(['excluir'])

const router = useRouter()

// so uso pra esmaecer o card de evento encerrado
const estado = ref(null)

function abrir() {
  router.push({ name: 'event-detail', params: { id: props.evento.id } })
}

function dataBonita(startsAt) {
  const [data, hora] = startsAt.split(' ')
  const [ano, mes, dia] = data.split('-')

  return `${dia}/${mes}/${ano} às ${hora}`
}
</script>

<template>
  <!-- o card todo abre o detalhe
       os botoes de dentro tem @click.stop pra o clique deles nao subir ate aqui,
       senao clicar em Excluir tambem navegaria -->
  <article
    class="card evento rise"
    :class="{ encerrado: estado === 'Encerrado' }"
    :style="{ animationDelay: `${props.indice * 60}ms` }"
    @click="abrir"
  >
    <div class="cabecalho">
      <div class="identificacao">
        <span class="selo selo-neutro">{{ dataBonita(props.evento.starts_at) }}</span>
        <h3>{{ props.evento.name }}</h3>
        <p class="muted cidade">{{ props.evento.location_name }}</p>
      </div>

      <div class="acoes" @click.stop>
        <RouterLink
          class="btn btn-ghost btn-sm"
          :to="{ name: 'event-detail', params: { id: props.evento.id } }"
        >
          Detalhes
        </RouterLink>
        <RouterLink
          class="btn btn-ghost btn-sm"
          :to="{ name: 'event-edit', params: { id: props.evento.id } }"
        >
          Editar
        </RouterLink>
        <button
          class="btn btn-danger btn-sm"
          type="button"
          @click="emit('excluir', props.evento.id)"
        >
          Excluir
        </button>
      </div>
    </div>

    <WeatherPanel
      :event-id="props.evento.id"
      :starts-at="props.evento.starts_at"
      @estado="estado = $event"
    />
  </article>
</template>

<style scoped>
.evento {
  display: flex;
  flex-direction: column;
  cursor: pointer;
  transition: transform .25s cubic-bezier(.2, .7, .3, 1), box-shadow .25s ease, border-color .25s ease;
}

.evento:hover {
  transform: translateY(-4px);
  border-color: color-mix(in srgb, var(--accent) 45%, var(--divider));
  box-shadow: 0 14px 34px -18px rgba(0, 0, 0, .45);
}

/* evento encerrado fica esmaecido, sem sumir de vez */
.encerrado .identificacao {
  opacity: .6;
}

.cabecalho {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 12px;
  flex-wrap: wrap;
}

h3 {
  font-size: 23px;
  margin: 8px 0 1px;
}

.cidade {
  margin: 0;
  font-size: 13.5px;
}

.acoes {
  display: flex;
  gap: 6px;
  cursor: default;
}

/* RouterLink vira uma tag <a>, entao preciso tirar o sublinhado
   e alinhar a altura com o botao do lado */
.acoes a {
  text-decoration: none;
  display: inline-flex;
  align-items: center;
}
</style>
