<script setup>
import { computed } from 'vue'
import { tema } from '../theme'

const props = defineProps({
  altura: { type: Number, default: 30 },
})

// os arquivos tem nome enganoso: o "White" quer dizer "pra fundo branco",
// nao que o desenho seja branco
// logo.svg / logoText.svg tem traço claro, entao vao no tema escuro
// logoWhite.svg / logoTextWhite.svg tem traço escuro, entao vao no tema claro

const escuro = computed(() => tema.value === 'dark')

const marca = computed(() => (escuro.value ? '/logo.svg' : '/logoWhite.svg'))
const texto = computed(() => (escuro.value ? '/logoText.svg' : '/logoTextWhite.svg'))

// os SVG vem com width e height em 100%, entao se eu deixar o width em auto
// o navegador nao calcula a proporção direito e o desenho corta
// declaro os dois na mao, usando a proporção do viewBox de cada arquivo
const PROPORCAO_MARCA = 204 / 204
const PROPORCAO_TEXTO = 488 / 251

const estiloMarca = computed(() => ({
  height: `${props.altura}px`,
  width: `${props.altura * PROPORCAO_MARCA}px`,
}))

// o texto fica um pouco menor que o personagem pra alinhar melhor
const estiloTexto = computed(() => {
  const altura = props.altura * 0.82
  return { height: `${altura}px`, width: `${altura * PROPORCAO_TEXTO}px` }
})
</script>

<template>
  <span class="logo">
    <img :src="marca" alt="" :style="estiloMarca" />
    <img :src="texto" alt="Tá no Clima?" :style="estiloTexto" />
  </span>
</template>

<style scoped>
.logo {
  display: inline-flex;
  align-items: center;
  gap: 8px;
}

img {
  display: block;
}
</style>
