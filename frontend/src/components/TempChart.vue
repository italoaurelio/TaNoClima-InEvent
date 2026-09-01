<script setup>
import { computed } from 'vue'
import { hora, graus } from '../clima'

const props = defineProps({
  blocos: { type: Array, required: true },
  destaqueDt: { type: Number, default: null }, // dt do bloco a marcar com a guia vertical
})

// desenho o grafico na mao em vez de usar biblioteca
// sao 8 pontos, nao compensa carregar uma dependencia inteira

// uso um viewBox de 100x40 e deixo o SVG esticar pra largura disponivel
// com preserveAspectRatio="none", que distorce de proposito pra acompanhar a tela
// como a distorção horizontal é bem maior que a vertical, qualquer circulo
// desenhado aqui dentro viraria elipse, entao a marcação fica em HTML por cima

const L = 100
const A = 40

const grafico = computed(() => {
  const temps = props.blocos.map((b) => b.main.temp)
  if (temps.length < 2) return null

  const min = Math.min(...temps)
  const max = Math.max(...temps)
  const faixa = max - min || 1 // se o dia todo tiver a mesma temperatura, evito dividir por zero

  const passo = L / (temps.length - 1)

  // 4 unidades de folga em cima e embaixo pra linha nao encostar na borda
  const pontos = props.blocos.map(
    (bloco, i) => `${(i * passo).toFixed(2)},${(4 + (A - 8) * (1 - (bloco.main.temp - min) / faixa)).toFixed(2)}`
  )

  const d = pontos.join(' L ')

  return { linha: `M ${d}`, area: `M ${d} L ${L},${A} L 0,${A} Z` }
})

// posição da guia em porcentagem, pra ela acompanhar a largura junto com o SVG
const marcador = computed(() => {
  if (props.destaqueDt === null || props.blocos.length < 2) return null

  const i = props.blocos.findIndex((b) => b.dt === props.destaqueDt)
  if (i === -1) return null

  return { esquerda: `${(i / (props.blocos.length - 1)) * 100}%`, bloco: props.blocos[i] }
})
</script>

<template>
  <div v-if="grafico" class="gr">
    <div class="area-grafico">
      <svg class="desenho" :viewBox="`0 0 ${L} ${A}`" preserveAspectRatio="none">
        <path :d="grafico.area" fill="color-mix(in srgb, var(--accent) 14%, transparent)" />
        <path
          :d="grafico.linha"
          fill="none"
          stroke="var(--accent)"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          vector-effect="non-scaling-stroke"
        />
      </svg>

      <!-- guia da hora do evento, em HTML pra nao sofrer a distorção do SVG -->
      <div v-if="marcador" class="guia" :style="{ left: marcador.esquerda }">
        <span class="guia-etiqueta">{{ hora(marcador.bloco) }}</span>
      </div>
    </div>

    <!-- os rotulos ficam em HTML e nao dentro do SVG, senao o preserveAspectRatio
         esticaria as letras junto com o desenho -->
    <div class="rotulos">
      <div v-for="bloco in props.blocos" :key="bloco.dt" class="rotulo">
        <strong :class="{ forte: bloco.dt === props.destaqueDt }">{{ graus(bloco.main.temp) }}</strong>
        <span class="muted">{{ hora(bloco) }}</span>
      </div>
    </div>
  </div>

  <p v-else class="muted">Sem dados suficientes para o gráfico.</p>
</template>

<style scoped>
.area-grafico {
  position: relative;
  /* os rotulos embaixo sao centralizados em cada coluna, entao o desenho
     precisa da mesma folga nas laterais pra guia bater com o rotulo certo */
  margin: 0 calc(100% / 16);
}

.desenho {
  width: 100%;
  height: 130px;
  display: block;
}

.guia {
  position: absolute;
  top: -6px;
  bottom: 0;
  width: 1px;
  background: var(--accent);
  opacity: .55;
}

.guia-etiqueta {
  position: absolute;
  top: -10px;
  left: 50%;
  transform: translateX(-50%);
  padding: 2px 8px;
  border-radius: 999px;
  background: var(--accent);
  color: var(--bg);
  font-size: 11px;
  font-weight: 700;
  white-space: nowrap;
}

.rotulos {
  display: flex;
  margin-top: 8px;
}

.rotulo {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  font-size: 12px;
}

.forte {
  color: var(--accent);
}
</style>
