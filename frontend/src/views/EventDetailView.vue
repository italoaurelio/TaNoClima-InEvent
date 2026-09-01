<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '../api'
import TempChart from '../components/TempChart.vue'
import RainChart from '../components/RainChart.vue'
import {
  iconeUrl,
  hora,
  graus,
  chance,
  agruparPorDia,
  blocoMaisProximo,
  faixaTemperatura,
  veredito,
  dataBonita,
  diaCurto,
} from '../clima'

const route = useRoute()
const eventoId = Number(route.params.id)

const evento = ref(null)
const clima = ref(null)
const carregando = ref(true)
const erro = ref('')

const diaSelecionado = ref(null)

// as duas chamadas nao dependem uma da outra, entao mando as duas juntas
// com Promise.all e espero as duas, em vez de uma depois da outra
// na pratica a tela carrega quase na metade do tempo
onMounted(async () => {
  try {
    const [dadosEvento, dadosClima] = await Promise.all([
      api.get(`/events/${eventoId}`),
      api.get(`/events/${eventoId}/weather`),
    ])

    evento.value = dadosEvento
    clima.value = dadosClima

    // abre ja no dia do evento se ele estiver na previsão, senao no primeiro dia
    const dias = agruparPorDia(dadosClima.forecast?.list || [])
    const diaDoEvento = dadosEvento.starts_at.slice(0, 10)

    diaSelecionado.value = dias.some((d) => d.dia === diaDoEvento)
      ? diaDoEvento
      : dias[0]?.dia || null
  } catch (e) {
    erro.value = e.status === 404 ? 'Evento não encontrado' : 'Não foi possível carregar o evento'
  } finally {
    carregando.value = false
  }
})

const dias = computed(() => agruparPorDia(clima.value?.forecast?.list || []))

const blocosDoDia = computed(() => {
  return dias.value.find((d) => d.dia === diaSelecionado.value)?.blocos || []
})

const horaDoEvento = computed(() => Number(evento.value?.starts_at.slice(11, 13) ?? 12))

const destaque = computed(() => blocoMaisProximo(blocosDoDia.value, horaDoEvento.value))

// so marco o ponto no grafico se o dia aberto for o dia do evento,
// nos outros dias nao existe "hora do evento" pra destacar
const destaqueDt = computed(() => {
  const ehDiaDoEvento = diaSelecionado.value === evento.value?.starts_at.slice(0, 10)
  return ehDiaDoEvento ? destaque.value?.dt ?? null : null
})

const faixa = computed(() => faixaTemperatura(blocosDoDia.value))
const vered = computed(() => veredito(blocosDoDia.value))

// resumo dos 5 dias, pra tabela do fim da tela
const resumoDias = computed(() =>
  dias.value.map(({ dia, blocos }) => ({
    dia,
    rotulo: diaCurto(dia),
    faixa: faixaTemperatura(blocos),
    veredito: veredito(blocos),
    // pego o bloco do meio-dia porque é o que melhor representa o dia num icone so
    icone: blocoMaisProximo(blocos, 12),
    ehDoEvento: dia === evento.value?.starts_at.slice(0, 10),
  }))
)

function dataHoraBonita(startsAt) {
  const [data, h] = startsAt.split(' ')
  return `${dataBonita(data)} às ${h}`
}
</script>

<template>
  <div class="tela">
    <RouterLink class="voltar muted" :to="{ name: 'events' }">← Voltar aos eventos</RouterLink>

    <div v-if="carregando">
      <div class="skeleton" style="height: 46px; width: 60%"></div>
      <div class="card" style="margin-top: 18px"><div class="skeleton" style="height: 300px"></div></div>
    </div>

    <p v-else-if="erro" class="erro">{{ erro }}</p>

    <template v-else>
      <p class="eyebrow">Evento</p>
      <h1 class="titulo">{{ evento.name }}</h1>
      <p class="muted subtitulo">
        {{ evento.location_name }} · {{ dataHoraBonita(evento.starts_at) }}
      </p>

      <!-- os estados que nao tem previsão param aqui mesmo -->
      <div v-if="clima.status === 'Encerrado'" class="card aviso rise">
        <span class="selo selo-neutro">Evento encerrado</span>
        <p class="muted">
          Este evento já passou. A OpenWeather não fornece histórico no plano gratuito,
          então não há dados a exibir.
        </p>
      </div>

      <div v-else-if="clima.status === 'ForaDaJanela'" class="card aviso rise">
        <span class="selo selo-warn">Aguardando janela de previsão</span>
        <p class="muted">
          Faltam {{ clima.days_until }} dias. A previsão gratuita cobre 5 dias,
          então os dados deste evento abrem em {{ dataBonita(clima.available_from) }}.
        </p>
      </div>

      <template v-else-if="destaque">
        <!-- seletor de dia, os que a previsão cobre (uns 5 dias e meio a partir de agora) -->
        <div class="dias rise">
          <button
            v-for="d in resumoDias"
            :key="d.dia"
            type="button"
            class="chip"
            :class="{ ativo: d.dia === diaSelecionado }"
            @click="diaSelecionado = d.dia"
          >
            <span class="chip-semana">{{ d.rotulo.semana }}</span>
            <span class="chip-data">{{ d.rotulo.data }}</span>
            <span v-if="d.ehDoEvento" class="ponto" title="dia do evento"></span>
          </button>
        </div>

        <div class="card destaque rise">
          <div class="agora">
            <img :src="iconeUrl(destaque)" :alt="destaque.weather[0].description" width="76" height="76" />
            <div>
              <strong class="temp">{{ graus(destaque.main.temp) }}</strong>
              <p class="descricao muted">{{ destaque.weather[0].description }}</p>
            </div>
            <span v-if="vered" class="selo" :class="vered.classe">{{ vered.texto }}</span>
          </div>

          <dl class="metricas">
            <div>
              <dt class="muted">Sensação</dt>
              <dd>{{ graus(destaque.main.feels_like) }}</dd>
            </div>
            <div>
              <dt class="muted">Chance de chuva</dt>
              <dd>{{ chance(destaque) }}%</dd>
            </div>
            <div>
              <dt class="muted">Umidade</dt>
              <dd>{{ destaque.main.humidity }}%</dd>
            </div>
            <div>
              <dt class="muted">Vento</dt>
              <dd>{{ Math.round(destaque.wind.speed) }} m/s</dd>
            </div>
            <div v-if="faixa">
              <dt class="muted">Mín / Máx</dt>
              <dd>{{ faixa.min }}° / {{ faixa.max }}°</dd>
            </div>
            <div>
              <dt class="muted">Nuvens</dt>
              <dd>{{ destaque.clouds.all }}%</dd>
            </div>
          </dl>
        </div>

        <div class="card rise">
          <h2>Temperatura ao longo do dia</h2>
          <p class="muted legenda">De 3 em 3 horas</p>
          <TempChart :blocos="blocosDoDia" :destaque-dt="destaqueDt" />
        </div>

        <div class="card rise">
          <h2>Chuva por faixa de horário</h2>
          <p class="muted legenda">Probabilidade de precipitação</p>
          <RainChart :blocos="blocosDoDia" :destaque-dt="destaqueDt" />
        </div>

        <div class="card rise">
          <h2>Resumo dos dias</h2>
          <p class="muted legenda">Todos os dias cobertos pela previsão gratuita</p>

          <ul class="resumo">
            <li v-for="d in resumoDias" :key="d.dia" :class="{ doEvento: d.ehDoEvento }">
              <span class="resumo-dia">
                {{ d.rotulo.semana }} {{ d.rotulo.data }}
                <span v-if="d.ehDoEvento" class="selo selo-neutro marcador">seu evento</span>
              </span>
              <img v-if="d.icone" :src="iconeUrl(d.icone)" :alt="d.icone.weather[0].description" width="34" height="34" />
              <span v-if="d.faixa" class="resumo-temp">{{ d.faixa.min }}° / {{ d.faixa.max }}°</span>
              <span v-if="d.veredito" class="selo" :class="d.veredito.classe">{{ d.veredito.texto }}</span>
            </li>
          </ul>
        </div>
      </template>
    </template>
  </div>
</template>

<style scoped>
.tela {
  max-width: 820px;
  margin: 0 auto;
}

.voltar {
  display: inline-block;
  font-size: 13px;
  text-decoration: none;
  margin-bottom: 14px;
}

.eyebrow,
.subtitulo {
  margin: 0;
}

.titulo {
  margin: 2px 0;
}

.subtitulo {
  font-size: 14px;
  margin-bottom: 22px;
}

.card + .card {
  margin-top: 16px;
}

h2 {
  font-size: 18px;
}

.legenda {
  font-size: 13px;
  margin: 2px 0 18px;
}

.aviso {
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 10px;
}

.aviso p {
  margin: 0;
  font-size: 14px;
}

/* ---------- seletor de dias ---------- */

.dias {
  display: flex;
  gap: 8px;
  overflow-x: auto;
  padding-bottom: 4px;
  margin-bottom: 16px;
}

.chip {
  position: relative;
  flex: 1;
  min-width: 84px;
  padding: 9px 12px;
  border: 1px solid var(--divider);
  border-radius: 999px;
  background: var(--surface);
  color: var(--text);
  font: inherit;
  cursor: pointer;
  transition: all .22s ease;
}

.chip:hover {
  border-color: var(--accent);
}

.chip.ativo {
  background: var(--accent);
  color: var(--bg);
  border-color: var(--accent);
}

.chip-semana {
  display: block;
  font-size: 11.5px;
  text-transform: uppercase;
  opacity: .75;
}

.chip-data {
  display: block;
  font-family: var(--font-heading);
  font-weight: 600;
  font-size: 14px;
}

/* bolinha que marca qual dos dias é o do evento */
.ponto {
  position: absolute;
  top: 7px;
  right: 10px;
  width: 6px;
  height: 6px;
  border-radius: 999px;
  background: var(--warn);
}

/* ---------- destaque ---------- */

.agora {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}

.temp {
  font-family: var(--font-heading);
  font-size: 56px;
  font-weight: 600;
  line-height: 1;
  letter-spacing: -.03em;
}

.descricao {
  margin: 4px 0 0;
  font-size: 14px;
}

.descricao::first-letter {
  text-transform: uppercase;
}

.agora .selo {
  margin-left: auto;
}

/* dl é a tag certa pra par nome/valor, e o grid se ajusta sozinho
   a quantas colunas couberem */
.metricas {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(110px, 1fr));
  gap: 14px;
  margin: 22px 0 0;
  padding-top: 18px;
  border-top: 1px solid var(--divider);
}

.metricas dt {
  font-size: 12.5px;
}

.metricas dd {
  margin: 2px 0 0;
  font-family: var(--font-heading);
  font-size: 19px;
  font-weight: 600;
}

/* ---------- resumo dos dias ---------- */

.resumo {
  list-style: none;
  margin: 0;
  padding: 0;
}

.resumo li {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 10px 0;
  font-size: 14px;
}

.resumo li + li {
  border-top: 1px solid var(--divider);
}

.resumo-dia {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  text-transform: capitalize;
}

.marcador {
  text-transform: none;
}

.resumo-temp {
  font-family: var(--font-heading);
  font-weight: 600;
  white-space: nowrap;
}

.doEvento {
  font-weight: 600;
}

@media (max-width: 560px) {
  .resumo li {
    flex-wrap: wrap;
  }
}
</style>
