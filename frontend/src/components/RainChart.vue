<script setup>
import { hora, chance } from '../clima'

const props = defineProps({
  blocos: { type: Array, required: true },
  destaqueDt: { type: Number, default: null },
})

// aqui as barras sao div com altura em porcentagem, nao SVG
// como a escala ja é de 0 a 100%, o valor vira altura direto
// e div acompanha o tamanho da tela sozinha, sem eu calcular nada

function cor(bloco) {
  const p = chance(bloco)

  if (p >= 60) return 'var(--danger)'
  if (p >= 30) return 'var(--warn)'

  return 'var(--accent)'
}
</script>

<template>
  <div class="gr">
    <div class="barras">
      <div v-for="bloco in props.blocos" :key="bloco.dt" class="coluna">
        <span class="valor" :class="{ zero: chance(bloco) === 0 }">{{ chance(bloco) }}%</span>

        <div class="trilho">
          <!-- altura minima de 2px pra barra de 0% ainda aparecer como um traço -->
          <div
            class="barra"
            :class="{ destaque: bloco.dt === props.destaqueDt }"
            :style="{
              height: `max(2px, ${chance(bloco)}%)`,
              background: cor(bloco),
            }"
          ></div>
        </div>

        <span class="muted hora">{{ hora(bloco) }}</span>
      </div>
    </div>
  </div>
</template>

<style scoped>
.barras {
  display: flex;
  gap: 6px;
  align-items: flex-end;
}

.coluna {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 5px;
}

.valor {
  font-size: 11.5px;
  font-weight: 600;
}

.zero {
  opacity: .35;
}

/* o trilho tem altura fixa e a barra cresce de baixo pra cima dentro dele
   sem isso cada coluna teria uma altura diferente e o eixo ficaria torto */
.trilho {
  width: 100%;
  height: 110px;
  display: flex;
  align-items: flex-end;
  border-radius: 6px;
  background: color-mix(in srgb, var(--text) 5%, transparent);
  overflow: hidden;
}

.barra {
  width: 100%;
  border-radius: 6px 6px 0 0;
  transition: height .3s ease;
}

.barra.destaque {
  outline: 2px solid var(--text);
  outline-offset: -2px;
}

.hora {
  font-size: 12px;
}
</style>
