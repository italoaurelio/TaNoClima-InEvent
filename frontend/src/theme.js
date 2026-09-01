import { ref, watch } from 'vue'

const CHAVE = 'tanoclima:tema'

// tema fica so no navegador, no localStorage
// nao mandei pro backend de proposito, é preferencia de aparencia
// e nao faz sentido gastar tabela e endpoint com isso

function temaInicial() {
  const salvo = localStorage.getItem(CHAVE)
  if (salvo) return salvo

  // primeira visita, respeito o que o sistema operacional ja usa
  return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

export const tema = ref(temaInicial())

// watch roda toda vez que o tema muda, e o immediate faz rodar tambem na carga
// escrevo o data-theme no <html> porque é la que o style.css procura
watch(tema, (valor) => {
  document.documentElement.dataset.theme = valor
  localStorage.setItem(CHAVE, valor)
}, { immediate: true })

export function alternarTema() {
  tema.value = tema.value === 'dark' ? 'light' : 'dark'
}
