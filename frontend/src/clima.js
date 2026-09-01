// funções que leem o payload da OpenWeather
// ficam aqui fora porque o card da lista e a tela de detalhe usam as mesmas
// se eu deixasse dentro de um componente, o outro teria que copiar

export function iconeUrl(bloco) {
  return `https://openweathermap.org/img/wn/${bloco.weather[0].icon}@2x.png`
}

export function hora(bloco) {
  return bloco.dt_txt.slice(11, 16) // "2026-09-04 15:00:00" -> "15:00"
}

export function diaDoBloco(bloco) {
  return bloco.dt_txt.slice(0, 10) // "2026-09-04"
}

export function graus(valor) {
  return `${Math.round(valor)}°`
}

export function chance(bloco) {
  return Math.round(bloco.pop * 100) // pop vem de 0 a 1
}

// agrupa os 40 blocos em uma lista de dias
// uso Map em vez de objeto comum porque o Map preserva a ordem de inserção,
// entao os dias ja saem na ordem cronologica em que vieram da API
export function agruparPorDia(lista) {
  const mapa = new Map()

  for (const bloco of lista) {
    const dia = diaDoBloco(bloco)

    if (!mapa.has(dia)) mapa.set(dia, [])
    mapa.get(dia).push(bloco)
  }

  return [...mapa.entries()].map(([dia, blocos]) => ({ dia, blocos }))
}

// entre os blocos de um dia, o mais proximo de uma hora especifica
// é o que faz o app responder "como vai estar no horario do evento"
// em vez de dar uma media do dia inteiro
export function blocoMaisProximo(blocos, horaAlvo) {
  if (blocos.length === 0) return null

  return blocos.reduce((maisProximo, bloco) => {
    const diff = Math.abs(Number(hora(bloco).slice(0, 2)) - horaAlvo)
    const diffAtual = Math.abs(Number(hora(maisProximo).slice(0, 2)) - horaAlvo)

    return diff < diffAtual ? bloco : maisProximo
  })
}

export function faixaTemperatura(blocos) {
  const temps = blocos.map((b) => b.main.temp)
  if (temps.length === 0) return null

  return { min: Math.round(Math.min(...temps)), max: Math.round(Math.max(...temps)) }
}

// veredito em linguagem de organizador de evento
// é o que a pessoa quer saber, mais que o numero da temperatura
export function veredito(blocos) {
  if (blocos.length === 0) return null

  const maior = Math.max(...blocos.map((b) => b.pop))

  if (maior >= 0.6) return { texto: 'Alto risco de chuva', classe: 'selo-danger' }
  if (maior >= 0.3) return { texto: 'Chuva possível', classe: 'selo-warn' }

  return { texto: 'Tempo favorável', classe: 'selo-ok' }
}

export function dataBonita(iso) {
  const [ano, mes, dia] = iso.split('-')
  return `${dia}/${mes}/${ano}`
}

export function diaCurto(iso) {
  // o T e o Z fazem o JS interpretar como UTC, senao ele aplica o fuso
  // do navegador e a data pode voltar um dia
  const data = new Date(`${iso}T12:00:00Z`)

  const semana = data.toLocaleDateString('pt-BR', { weekday: 'short', timeZone: 'UTC' })
  const [, mes, dia] = iso.split('-')

  return { semana: semana.replace('.', ''), data: `${dia}/${mes}` }
}
