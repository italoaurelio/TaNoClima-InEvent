<script setup>
import { ref, computed, onMounted } from 'vue'
import { api } from '../api'
import {
  iconeUrl,
  hora,
  graus,
  chance,
  diaDoBloco,
  blocoMaisProximo,
  faixaTemperatura,
  veredito,
  dataBonita,
} from '../clima'

// defineProps declara o que este componente recebe de quem o usa
// aqui: o id do evento (pra buscar o clima) e a data/hora dele (pra escolher
// qual bloco da previsão mostrar)

const props = defineProps({
  eventId: { type: Number, required: true },
  startsAt: { type: String, required: true },
})

// aviso o card de fora qual foi o estado, pra ele esmaecer evento encerrado
const emit = defineEmits(['estado'])

const clima = ref(null)
const carregando = ref(true)
const erro = ref('')

// onMounted roda depois que o componente aparece na tela
// é onde se faz busca de dados: se eu chamasse direto no corpo do script,
// a tela ficaria travada esperando a resposta antes de desenhar qualquer coisa

onMounted(async () => {
  try {
    clima.value = await api.get(`/events/${props.eventId}/weather`)
    emit('estado', clima.value.status)
  } catch {
    erro.value = 'Não foi possível carregar a previsão'
  } finally {
    carregando.value = false
  }
})

// computed é um valor derivado de outros, o Vue recalcula sozinho quando
// algo que ele usa muda, e guarda em cache enquanto nada mudar

// a API devolve 40 blocos de 3 em 3 horas cobrindo 5 dias, aqui filtro so os do dia do evento
// o dt_txt vem em UTC e o starts_at é hora local do lugar, entao nas pontas do dia
// isso pode deslocar um bloco, o ajuste fino por fuso ficou como proximo passo (ta no README)

const blocosDoDia = computed(() => {
  if (clima.value?.status !== 'Disponivel') return []

  const dia = props.startsAt.slice(0, 10) // "2026-09-04 19:00" -> "2026-09-04"

  return clima.value.forecast.list.filter((b) => diaDoBloco(b) === dia)
})

// o bloco mais proximo do horario do evento vira o destaque
// nao interessa a media do dia e sim como vai estar na hora em que as pessoas chegam
const destaque = computed(() =>
  blocoMaisProximo(blocosDoDia.value, Number(props.startsAt.slice(11, 13)))
)

const faixa = computed(() => faixaTemperatura(blocosDoDia.value))
const vered = computed(() => veredito(blocosDoDia.value))

// desenho o sparkline na mao em vez de usar biblioteca de grafico
// sao 8 pontos, nao compensa carregar uma dependencia inteira pra isso
// a ideia: normalizo cada temperatura entre 0 e 1 dentro da faixa do dia,
// e transformo isso em coordenada Y invertida, porque em SVG o Y cresce pra baixo

const LARGURA = 150
const ALTURA = 42

const spark = computed(() => {
  const temps = blocosDoDia.value.map((b) => b.main.temp)
  if (temps.length < 2) return null

  const min = Math.min(...temps)
  const max = Math.max(...temps)
  const escala = max - min || 1 // se o dia todo tiver a mesma temperatura, evito dividir por zero

  const passo = LARGURA / (temps.length - 1)

  const pontos = temps.map((t, i) => {
    const x = i * passo
    const y = ALTURA - ((t - min) / escala) * ALTURA
    return `${x.toFixed(1)},${y.toFixed(1)}`
  })

  return {
    linha: `M ${pontos.join(' L ')}`,
    area: `M ${pontos.join(' L ')} L ${LARGURA},${ALTURA} L 0,${ALTURA} Z`,
  }
})
</script>

<template>
  <!-- enquanto carrega, blocos cinza no tamanho do conteudo final
       assim a tela nao pula quando os dados chegam -->
  <div v-if="carregando" class="painel">
    <div class="skeleton" style="height: 56px"></div>
    <div class="skeleton" style="height: 62px; margin-top: 12px"></div>
  </div>

  <p v-else-if="erro" class="erro">{{ erro }}</p>

  <!-- evento ja aconteceu -->
  <div v-else-if="clima.status === 'Encerrado'" class="painel aviso">
    <span class="selo selo-neutro">Evento encerrado</span>
    <p class="muted nota">Este evento já passou, não há previsão a exibir.</p>
  </div>

  <!-- evento longe demais, o plano gratuito da OpenWeather so alcança 5 dias -->
  <div v-else-if="clima.status === 'ForaDaJanela'" class="painel aviso">
    <span class="selo selo-warn">Aguardando janela</span>
    <p class="muted nota">
      Faltam {{ clima.days_until }} dias. A previsão abre em
      {{ dataBonita(clima.available_from) }}.
    </p>
  </div>

  <!-- caso feliz, tem previsao -->
  <div v-else-if="destaque" class="painel">
    <div class="resumo">
      <div class="agora">
        <img :src="iconeUrl(destaque)" :alt="destaque.weather[0].description" width="52" height="52" />
        <div>
          <strong class="temp">{{ graus(destaque.main.temp) }}</strong>
          <p class="descricao muted">{{ destaque.weather[0].description }}</p>
        </div>
      </div>

      <!-- preserveAspectRatio none deixa o grafico esticar pra largura disponivel
           sem manter proporção, que é o que eu quero num sparkline -->
      <svg v-if="spark" class="spark" :viewBox="`0 0 ${LARGURA} ${ALTURA}`" preserveAspectRatio="none">
        <path :d="spark.area" fill="color-mix(in srgb, var(--accent) 14%, transparent)" />
        <path
          :d="spark.linha"
          fill="none"
          stroke="var(--accent)"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          vector-effect="non-scaling-stroke"
        />
      </svg>
    </div>

    <ul class="medidas muted">
      <li><strong>{{ chance(destaque) }}%</strong> de chuva na hora do evento</li>
      <li v-if="faixa">Mín {{ faixa.min }}° · Máx {{ faixa.max }}°</li>
      <li>Umidade {{ destaque.main.humidity }}% · Vento {{ Math.round(destaque.wind.speed) }} m/s</li>
    </ul>

    <!-- os demais blocos de 3h do mesmo dia -->
    <div class="faixa">
      <div
        v-for="bloco in blocosDoDia"
        :key="bloco.dt"
        class="bloco"
        :class="{ 'bloco-destaque': bloco.dt === destaque.dt }"
      >
        <span class="muted">{{ hora(bloco) }}</span>
        <img :src="iconeUrl(bloco)" :alt="bloco.weather[0].description" width="32" height="32" />
        <strong>{{ graus(bloco.main.temp) }}</strong>
        <span class="muted chuva">{{ chance(bloco) }}%</span>
      </div>
    </div>

    <div v-if="vered" class="rodape">
      <span class="muted periodo">Previsão para {{ hora(destaque) }}</span>
      <span class="selo" :class="vered.classe">{{ vered.texto }}</span>
    </div>
  </div>

  <!-- dentro da janela mas sem bloco naquele dia, acontece na borda dos 5 dias -->
  <div v-else class="painel aviso">
    <span class="selo selo-warn">Aguardando janela</span>
    <p class="muted nota">A previsão ainda não cobre a data deste evento.</p>
  </div>
</template>

<style scoped>
.painel {
  border-top: 1px solid var(--divider);
  margin-top: 16px;
  padding-top: 16px;
}

.aviso {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
}

.nota {
  font-size: 13px;
  margin: 0;
}

.resumo {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  gap: 12px;
}

.agora {
  display: flex;
  align-items: center;
  gap: 10px;
}

.temp {
  font-family: var(--font-heading);
  font-size: 44px;
  font-weight: 600;
  line-height: 1;
  letter-spacing: -.03em;
}

.descricao {
  margin: 2px 0 0;
  font-size: 13.5px;
}

/* a API devolve a descrição toda minuscula, tipo chuva leve
   uso first-letter porque capitalize deixaria Chuva Leve, com as duas maiusculas */
.descricao::first-letter {
  text-transform: uppercase;
}

.spark {
  width: 150px;
  height: 42px;
  flex-shrink: 0;
}

.medidas {
  list-style: none;
  margin: 14px 0 0;
  padding: 0;
  font-size: 13px;
}

.faixa {
  display: flex;
  gap: 6px;
  margin-top: 14px;
  overflow-x: auto; /* em tela pequena rola na horizontal em vez de estourar o card */
  padding-bottom: 4px;
}

.bloco {
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 58px;
  padding: 7px 4px;
  border: 1px solid var(--divider);
  border-radius: var(--r-sm);
  font-size: 12.5px;
}

.bloco-destaque {
  border-color: var(--accent);
  background: color-mix(in srgb, var(--accent) 8%, transparent);
}

.chuva {
  font-size: 11px;
}

.rodape {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 10px;
  margin-top: 14px;
  padding-top: 13px;
  border-top: 1px solid var(--divider);
}

.periodo {
  font-size: 12.5px;
}
</style>
