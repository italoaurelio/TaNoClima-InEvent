<script setup>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { entrar, cadastrar } from '../auth'
import { tema, alternarTema } from '../theme'
import AppLogo from '../components/AppLogo.vue'

const router = useRouter()

// ref cria uma variavel reativa, quando o valor muda o Vue redesenha o que usa ela
// no script preciso acessar com .value, no template o Vue desembrulha sozinho

const modoCadastro = ref(false) // false = tela de entrar, true = tela de criar conta

const name = ref('')
const email = ref('')
const password = ref('')

const errors = ref({})   // mapa {campo: mensagem}, vem igualzinho do 422 da API
const erroGeral = ref('') // pro 401, que devolve {error: "..."} em vez de {errors: {...}}
const enviando = ref(false)

// os erros de campo eu mostro embaixo do input certo
// qualquer outra chave que a API mandar cai aqui e aparece no fim do formulario
// se eu procurasse chave por chave, uma que eu nao previsse sumiria sem aviso
const CAMPOS = ['name', 'email', 'password']

const outrosErros = computed(() =>
  Object.entries(errors.value)
    .filter(([campo]) => !CAMPOS.includes(campo))
    .map(([, mensagem]) => mensagem)
)

function irPara(cadastro) {
  modoCadastro.value = cadastro
  errors.value = {}
  erroGeral.value = ''
}

async function enviar() {
  enviando.value = true
  errors.value = {}
  erroGeral.value = ''

  try {
    if (modoCadastro.value) {
      await cadastrar(name.value, email.value, password.value)
    } else {
      await entrar(email.value, password.value)
    }

    router.push({ name: 'events' })
  } catch (e) {
    // o api.js lança um objeto com status e data quando a resposta nao é 2xx
    if (e.data?.errors) {
      errors.value = e.data.errors
    } else {
      erroGeral.value = e.data?.error || 'Não foi possível completar a operação'
    }
  } finally {
    enviando.value = false // no finally pra destravar o botao mesmo se der erro
  }
}
</script>

<template>
  <!-- o header so aparece depois de logar, entao o toggle de tema fica solto aqui -->
  <button
    class="btn-icone flutuante"
    type="button"
    :title="tema === 'dark' ? 'Usar tema claro' : 'Usar tema escuro'"
    @click="alternarTema"
  >
    {{ tema === 'dark' ? '☀' : '☾' }}
  </button>

  <div class="tela rise">
    <div class="marca">
      <AppLogo :altura="46" />
    </div>

    <div class="card">
      <!-- alternador em pilula, no lugar de duas telas separadas -->
      <div class="alternador">
        <button
          type="button"
          :class="{ ativo: !modoCadastro }"
          @click="irPara(false)"
        >
          Entrar
        </button>
        <button
          type="button"
          :class="{ ativo: modoCadastro }"
          @click="irPara(true)"
        >
          Criar conta
        </button>
      </div>

      <form @submit.prevent="enviar">
        <!-- .prevent evita o comportamento padrao do formulario, que é recarregar a pagina -->

        <div v-if="modoCadastro" class="campo rise">
          <label for="name">Nome completo</label>
          <input
            id="name"
            v-model="name"
            type="text"
            autocomplete="name"
            placeholder="Como devemos te chamar"
          />
          <p v-if="errors.name" class="erro">{{ errors.name }}</p>
        </div>

        <div class="campo">
          <label for="email">E-mail</label>
          <!-- v-model liga o input a variavel nos dois sentidos:
               digitou, a variavel muda, mudou a variavel, o input muda -->
          <input
            id="email"
            v-model="email"
            type="email"
            autocomplete="email"
            placeholder="voce@empresa.com.br"
          />
          <p v-if="errors.email" class="erro">{{ errors.email }}</p>
        </div>

        <div class="campo">
          <label for="password">Senha</label>
          <input
            id="password"
            v-model="password"
            type="password"
            placeholder="••••••••"
            :autocomplete="modoCadastro ? 'new-password' : 'current-password'"
          />
          <p v-if="errors.password" class="erro">{{ errors.password }}</p>
        </div>

        <p v-for="(mensagem, i) in outrosErros" :key="i" class="erro">{{ mensagem }}</p>
        <p v-if="erroGeral" class="erro">{{ erroGeral }}</p>

        <button class="btn btn-block enviar" type="submit" :disabled="enviando">
          {{ enviando ? 'Enviando...' : (modoCadastro ? 'Criar conta' : 'Entrar') }}
        </button>
      </form>
    </div>

    <p class="rodape muted">Previsão hora a hora para o dia do seu evento</p>
  </div>
</template>

<style scoped>
.flutuante {
  position: absolute;
  top: 20px;
  right: 20px;
}

.tela {
  max-width: 404px;
  margin: 6vh auto 0;
}

.marca {
  display: flex;
  justify-content: center;
  margin-bottom: 26px;
}

.card {
  padding: 28px 26px;
}

/* fundo levemente contrastado com o botao ativo por cima, tipo abas em pilula */
.alternador {
  display: flex;
  gap: 4px;
  padding: 4px;
  margin-bottom: 22px;
  background: color-mix(in srgb, var(--text) 5%, transparent);
  border-radius: 999px;
}

.alternador button {
  flex: 1;
  padding: 9px 0;
  border: 0;
  border-radius: 999px;
  cursor: pointer;
  background: transparent;
  color: color-mix(in srgb, var(--text) 60%, transparent);
  font-family: var(--font-heading);
  font-size: 14.5px;
  font-weight: 600;
  transition: all .22s ease;
}

.alternador button.ativo {
  background: var(--surface);
  color: var(--text);
  box-shadow: var(--sh);
}

.enviar {
  margin-top: 18px;
}

.rodape {
  text-align: center;
  margin-top: 18px;
  font-size: 13px;
}
</style>
