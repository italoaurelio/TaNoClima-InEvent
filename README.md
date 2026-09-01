<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="./docs/logo-dark.svg">
    <img src="./docs/logo-light.svg" alt="Tá no Clima" height="88">
  </picture>
</p>

<h1 align="center">TaNoClima</h1>

<p align="center">Sistema de previsão do tempo para eventos.</p>

![Lista de Eventos](./docs/TelaEventos.png)
*Figura 1 - Tela inicial do TaNoClima*

---

## Sumário

- [Como surgiu](#como-surgiu)
- [Stack](#stack)
- [Pré-requisitos](#pré-requisitos)
- [Como rodar](#como-rodar)
- [Declaração sobre o uso de IA](#declaração-sobre-o-uso-de-ia)
- [Estrutura](#estrutura)
- [API](#api)
- [Validação](#validação)
- [Decisões técnicas](#decisões-técnicas)
- [O que ficou de fora](#o-que-ficou-de-fora)
- [Mais telas](#mais-telas)

---

## Como surgiu

O projeto surge com um desafio técnico da InEvent baseado na api do OpenWeather, uma api com algumas rotas grátis que trazem dados meteorológicos. Escolhi trabalhar com eventos para seguir o mesmo ramo da empresa, com a intenção de juntar os dois mundos. A ideia é criar uma forma fácil de prever como vai ser o dia de um evento, sem precisar conferir local a local numa plataforma de previsão do tempo convencional.

---

## Stack

O projeto foi feito em um único repositório, por conta do prazo e para facilitar o envio, mas funciona separado caso necessário. O backend está na pasta `./backend`, e foi feito usando **PHP 8.2+, SQLite via PDO, vlucas/phpdotenv e cURL**, já o front, que se encontra em `./frontend`, foi feito usando **VUE 3.5, VUE Router, Vite 8, CSS**.

---

## Pré-requisitos

| Requisito | Versão |
|---|---|
| PHP | 8.2 ou superior, com `curl`, `mbstring` e `pdo_sqlite` |
| Composer | 2.x |
| Node | 22.18+ ou 24.12+ |
| Chave da OpenWeather | gratuita, em [openweathermap.org/api](https://openweathermap.org/api) |

> **A chave da OpenWeather leva de 10 minutos a 2 horas para ativar** após o
> cadastro. Se a API responder `401`, a chave ainda não está válida — aguarde e
> tente de novo.

Para conferir as extensões do PHP:

```bash
php -m | grep -E 'curl|mbstring|pdo_sqlite'
```

## Como rodar

### 1. Backend

```bash
cd backend
composer install
cp .env.example .env
```

Abra o `.env` e preencha `OPEN_WEATHER_KEY` com sua chave. As demais
variáveis já vêm com valores funcionais.

```bash
composer migrate    # cria as tabelas
composer seed       # popula com dados de demonstração
composer serve      # sobe em http://localhost:8000
```

### 2. Frontend

Em outro terminal:

```bash
cd frontend
npm install
npm run dev
```

Abra **http://localhost:5173**.

> O front chama a API por caminho relativo (`/api/...`) e o proxy do Vite
> encaminha para o backend. Por isso as duas portas se comportam como uma só
> origem, sem necessidade de configurar CORS.

### 3. Acesso de demonstração

| E-mail | Senha |
|---|---|
| `inevent@tanoclima.com` | `SenhaDescartavel123` |

O `composer seed` cria esse usuário com eventos em datas **relativas ao dia em
que for executado**, cobrindo os três estados que o sistema trata: previsão
disponível, fora da janela de 5 dias, e evento encerrado.

Ele pode ser executado quantas vezes quiser — sempre limpa antes de inserir.

### Recomeçar do zero

```bash
rm backend/storage/database.sqlite
composer migrate && composer seed
```

---

## Declaração sobre o uso de IA

Como dito na entrevista o uso de IA era aceito, mas com cautela, pois o projeto precisava ser entendido, portanto, escolhi usar IA apenas como uma consultora das documentações das linguagens e tecnologias usadas no projeto, como uma forma de encurtar meu caminho até a informação.

E, como foi dito no anúncio da vaga, que era desejável conhecimento em **PHP** e **VUE**, foi o que eu decidi usar, mesmo nunca tendo usado **VUE**, sempre usei **React** e **Next.js**, e apenas usar **Laravel** no dia a dia para backend. 

Ai onde a IA me ajudou, a traduzir conhecimentos, por exemplo, eu sei usar **useState()** no **React** para criar uma variável, no **VUE** se usa o **ref()**, já no laravel, coisas como autenticação vêm prontas com os módulos, esse em questão sendo o Sanctum, no **PHP** puro não: a autenticação, sessões, validações de senha, são todas feitas de outra forma, e separadas.

Foi aqui onde se tornou possível fazer o projeto usando tecnologias que eu não tinha proficiência, mas que agora consigo me virar e criar em cima.

---

## Estrutura

```
.
├── backend
│   ├── config
│   │   ├── app.php
│   │   └── database.php
│   ├── public
│   │   └── index.php
│   ├── src
│   │   ├── Clients
│   │   ├── Controllers
│   │   ├── Database
│   │   ├── Http
│   │   ├── Repositories
│   │   ├── Routes
│   │   └── Services
│   ├── bootstrap.php
│   ├── composer.json
│   ├── composer.lock
│   ├── cookies.txt
│   └── smoke.sh
├── frontend
│   ├── public
│   │   ├── favicon.ico
│   │   ├── logo.svg
│   │   ├── logoText.png
│   │   ├── logoText.svg
│   │   ├── logoTextWhite.png
│   │   ├── logoTextWhite.svg
│   │   └── logoWhite.svg
│   ├── src
│   │   ├── components
│   │   ├── router
│   │   ├── views
│   │   ├── api.js
│   │   ├── App.vue
│   │   ├── auth.js
│   │   ├── clima.js
│   │   ├── main.js
│   │   ├── style.css
│   │   └── theme.js
│   ├── index.html
│   ├── jsconfig.json
│   ├── package-lock.json
│   ├── package.json
│   └── vite.config.js
└── README.md
```

---

## API

Todas as rotas têm o prefixo `/api`. As respostas são sempre JSON.

Exceto `POST /register` e `POST /login`, todas exigem sessão autenticada e
respondem `401` sem ela.

| Método | Rota | Descrição |
|---|---|---|
| `POST` | `/register` | Cria conta e já autentica |
| `POST` | `/login` | Autentica |
| `POST` | `/logout` | Encerra a sessão |
| `GET` | `/me` | Dados do usuário autenticado |
| `GET` | `/events` | Lista os eventos do usuário, por data |
| `POST` | `/events` | Cria evento |
| `GET` | `/events/{id}` | Detalhe de um evento |
| `PUT` | `/events/{id}` | Atualiza evento |
| `DELETE` | `/events/{id}` | Remove evento |
| `GET` | `/events/{id}/weather` | Previsão para o evento |
| `GET` | `/locations/search?q=` | Busca cidades (geocoding) |

### Códigos de status

| Código | Quando |
|---|---|
| `200` | Sucesso |
| `201` | Recurso criado |
| `401` | Sem sessão, ou credenciais inválidas |
| `404` | Recurso inexistente — ou pertencente a outro usuário |
| `409` | E-mail já cadastrado |
| `422` | Falha de validação |
| `500` | Erro interno (a mensagem real vai para o log, não para o cliente) |

> O `404` cobre tanto "não existe" quanto "não é seu", de propósito: distinguir
> os dois revelaria a existência de eventos de outros usuários.

### Criar evento

```http
POST /api/events
```

```json
{
  "name": "Festival de Verão",
  "city": "Recife, Pernambuco, BR",
  "lat": -8.05,
  "lon": -34.88,
  "starts_at": "2026-09-03 19:00"
}
```

O `starts_at` é hora **local do evento**, no formato `Y-m-d H:i`.
O `lat`/`lon` vêm da busca de cidades — o front resolve o local antes de criar,
então o cadastro não faz chamada externa.

### Buscar cidades

```http
GET /api/locations/search?q=São Paulo
```

```json
[
  { "name": "São Paulo", "state": "São Paulo", "country": "BR", "lat": -23.55, "lon": -46.63 },
  { "name": "São Paulo", "state": "Luanda Province", "country": "AO", "lat": -8.81, "lon": 13.25 }
]
```

Retorna até 5 resultados. A resposta da OpenWeather é filtrada aqui — ela traz
o nome da cidade traduzido em ~40 idiomas, que não chega ao navegador.

### Previsão do evento

```http
GET /api/events/{id}/weather
```

A resposta tem sempre um campo `status`, e o restante varia conforme ele:

| `status` | Significado |
|---|---|
| `Disponivel` | O evento está dentro da janela de 5 dias — acompanha `forecast` |
| `ForaDaJanela` | Longe demais — acompanha `days_until` e `available_from` |
| `Encerrado` | Já aconteceu — sem dados |

```json
{
  "status": "ForaDaJanela",
  "days_until": 25,
  "available_from": "2026-09-21"
}
```

Nos dois últimos casos a API externa não é chamada: a verificação de data
acontece antes, para não consumir cota à toa.

<details>
<summary>Exemplo com <code>status: "Disponivel"</code></summary>

```json
{
  "status": "Disponivel",
  "forecast": {
    "city": { "name": "Recife", "timezone": -10800 },
    "list": [
      {
        "dt": 1788274800,
        "dt_txt": "2026-09-03 18:00:00",
        "main": { "temp": 27.1, "feels_like": 30.2, "humidity": 68 },
        "weather": [{ "description": "chuva leve", "icon": "10d" }],
        "wind": { "speed": 3.1 },
        "pop": 0.2
      }
    ]
  }
}
```

O `forecast` é a resposta da OpenWeather repassada como veio — 40 blocos de 3
em 3 horas. O front agrupa por dia e escolhe o mais próximo do horário do evento.

</details>

### Erros de validação

```json
{
  "errors": {
    "name": "Nome é obrigatório!",
    "starts_at": "Data mal formatada ou inválida"
  }
}
```

As chaves são os nomes dos campos, para o formulário exibir cada mensagem
junto do input correspondente.

---

## Validação

Toda a validação e testes do app foram feitas com um único arquivo, o `./backend/smoke.sh`, a fim de economizar no tempo de entrega do desafio. Ele busca testar todas as rotas de backend, assim como suas respostas, de uma forma mais geral, apenas para conferir o progresso, e evitar confusões na hora de desenvolver o front.

---

## Decisões técnicas

### Por que um sistema de eventos

O desafio pedia um sistema usando a API da OpenWeather, sem dizer qual. Eu
podia fazer mais um app de previsão do tempo, mas achei mais interessante
resolver um problema que a InEvent tem: quem organiza um evento precisa saber
como vai estar o tempo naquele dia, naquele lugar.

Isso muda o produto inteiro. Não é "qual a temperatura agora em Recife", é
"vai chover no meu festival quinta às 19h". A pergunta é diferente e a resposta
também.

### A janela de 5 dias

Essa foi a decisão mais difícil do projeto.

O plano gratuito da OpenWeather cobre 5 dias de previsão. Só que o caso de uso
mais natural do meu app é justamente o contrário: cadastrar um evento que ainda
vai acontecer, daqui a semanas. Ou seja, para a maioria dos eventos a API
simplesmente não tem resposta.

Podia deixar a tela vazia ou dar erro. Preferi tratar isso como parte do
domínio. Todo evento tem um de três estados, calculado a partir da data:

- **Encerrado** — já aconteceu, não há previsão a mostrar
- **Fora da janela** — falta mais de 5 dias, e eu informo em que data a
  previsão vai abrir
- **Disponível** — está dentro da janela, mostro os dados

O usuário nunca fica sem resposta. Quando não há previsão, ele entende por quê
e sabe quando voltar.

Os dois primeiros estados são verificados **antes** de qualquer chamada à API.
Um evento marcado para novembro não consome requisição nenhuma.

### A chave da API nunca chega no navegador

O Vue não fala com a OpenWeather. Ele fala com o meu backend, e o backend fala
com a OpenWeather.

Se o front chamasse a API direto, a chave iria dentro do bundle JavaScript e
qualquer pessoa leria no DevTools. Ela fica só no `.env` do servidor, e o
`.env` está no `.gitignore`.

Esse proxy também é o que me dá o lugar natural para o cache.

### Sessão em vez de JWT

Usei sessão nativa do PHP com cookie `HttpOnly`, e `password_hash` para as
senhas.

JWT resolve um problema que eu não tenho: escala horizontal, onde a requisição
pode cair em qualquer servidor. Aqui é um servidor só. E sessão é mais segura
neste caso, porque o cookie `HttpOnly` não é acessível por JavaScript. Um token
no `localStorage` seria lido por qualquer XSS.

Se o sistema crescesse para mais de uma instância, eu moveria a sessão para
Redis antes de partir para JWT.

### Cache das respostas no SQLite

Previsão do tempo não muda a cada segundo, e a própria OpenWeather atualiza os
dados a cada 3 horas. Guardo cada resposta com TTL de 3 horas.

Dois detalhes que fizeram diferença:

A chave do cache usa latitude e longitude **arredondadas em duas casas**. Sem
isso, dois eventos a poucos metros de distância gerariam entradas separadas
para a mesma previsão e o cache nunca acertaria.

O cache é por local, não por usuário. Dois usuários com eventos em Recife
compartilham a mesma entrada.

### As camadas

Não usei framework. Organizei em camadas com responsabilidade única:

- **Controller** — fronteira HTTP. Lê a requisição, valida, devolve JSON e
  status. Não sabe SQL.
- **Service** — regra de negócio. É onde vive a lógica da janela de previsão e
  do cache. Não sabe que existe HTTP nem banco.
- **Repository** — acesso a dados. Conhece as tabelas. Não sabe que existe HTTP.
- **Client** — adapter da API externa. Só faz a chamada e devolve o JSON cru.

O teste que uso para saber se está certo: se eu trocasse o SQLite por MySQL,
mudaria só o repository. Se trocasse a OpenWeather por outra API, só o client.

Repare que **autenticação não tem service**. Validar, gerar o hash e inserir
cabe no controller sem deixá-lo gordo. Criei camada onde havia comportamento
para colocar nela, não por simetria.

As dependências são injetadas por construtor e montadas em um lugar só, o
`public/index.php`. Isso deixa os repositories testáveis contra um SQLite em
memória, sem tocar o banco real.

### Autorização em toda consulta de evento

Todo acesso a evento filtra por dono: `WHERE id = ? AND user_id = ?`. Vale para
ler, atualizar e deletar.

Quando o evento não é do usuário, respondo `404`, não `403`. É de propósito:
`403` confirmaria que aquele evento existe e pertence a outra pessoa. O `404`
não diz nada.

### Migrations com transação

Escrevi um runner que registra quais migrations já rodaram, então ele é
idempotente: rodar duas vezes não quebra nada.

Cada migration roda dentro de uma transação junto com o registro dela. Ou as
duas coisas acontecem, ou nenhuma. Sem isso, um erro no meio deixaria a tabela
criada mas não registrada, e a próxima execução tentaria criar de novo.

Isso funciona de verdade porque escolhi SQLite: ele faz rollback de DDL. No
MySQL, `CREATE TABLE` faz commit implícito e a transação não protegeria o
schema.

O seed é um comando separado, e de propósito. Migration é versionada e roda uma
vez; seed é idempotente e existe para ser rodado quantas vezes eu quiser. As
datas dos eventos de exemplo são relativas ao dia da execução, então os dados
de demonstração nunca vencem.

### O bloco mais próximo do horário do evento

A API devolve a previsão em blocos de 3 em 3 horas. Eu podia mostrar a média do
dia, mas isso responde a pergunta errada.

Um festival às 19h não se importa com a máxima das 15h. Então escolho o bloco
mais próximo do horário cadastrado e é ele que vira o destaque, com os demais
blocos do dia em volta para dar contexto.

Também dei destaque à chance de chuva (`pop`) em vez da temperatura. Para quem
organiza evento ao ar livre, é o número que decide se contrata cobertura.

### Desambiguação de cidade

Existe São Paulo em Angola. Existem cinco Recifes no Brasil, dois deles em
Pernambuco.

Por isso o cadastro não aceita um nome digitado: a busca consulta o geocoding
da OpenWeather, mostra até 5 opções com estado e país, e o usuário escolhe.
A partir daí eu guardo latitude e longitude no evento.

Isso resolve a ambiguidade na origem e evita geocodificar de novo a cada
consulta de clima.

### Outros cuidados

- `COLLATE NOCASE` no e-mail. Sem isso o `UNIQUE` do SQLite é case-sensitive e
  `joao@x.com` e `Joao@x.com` viram duas contas.
- `PRAGMA foreign_keys = ON` na conexão. O SQLite não aplica chave estrangeira
  por padrão, e sem isso o `ON DELETE CASCADE` seria decorativo.
- `session_regenerate_id()` no login, contra session fixation.
- Login responde a mesma mensagem para e-mail inexistente e senha errada.
  Diferenciar revelaria quais e-mails têm conta no sistema.
- A resposta do `/me` monta os campos explicitamente. O hash da senha nunca sai
  na rede, mesmo que uma coluna nova apareça na tabela depois.
- Handler global de exceção: o cliente recebe um JSON genérico com `500`, e a
  mensagem real vai para o log. Nada de stack trace expondo caminho de arquivo.
- O fuso do local não é armazenado. Ele vem junto da resposta da API, porque
  horário de verão muda e um offset gravado envelheceria.
- Proxy do Vite em desenvolvimento: front e back ficam na mesma origem para o
  navegador, então não precisei escrever nada de CORS.
- Três dependências no projeto inteiro: `phpdotenv` no backend, `vue` e
  `vue-router` no front. Os gráficos são SVG escrito à mão e o estado de
  autenticação é um objeto reativo, sem Pinia.



---

## O que ficou de fora

O desafio tinha prazo de três dias úteis. Preferi entregar poucas coisas
funcionando bem a muitas pela metade. Abaixo o que ficou de fora e por quê.

### Testes automatizados

É a ausência que mais me incomoda.

Não escrevi testes por tempo. Se tivesse mais um dia, começaria pelo
`WeatherService`: é onde está a regra de negócio de verdade, a decisão dos três
estados e a lógica do cache. Depois viriam os repositories.

A arquitetura já está preparada para isso. Os repositories recebem o PDO por
construtor, então dá para testar contra um SQLite em memória sem tocar o banco
real. E o `WeatherService` recebe o client por injeção, então dá para verificar
"cache vazio chama a API uma vez, cache cheio não chama nenhuma" sem depender
de internet.

No lugar dos testes, validei a API com um script de smoke test que cobre os
fluxos principais e os casos de erro, incluindo tentativa de acesso sem sessão.
Não substitui teste unitário, mas garante que a API não regrediu.

### Ajuste fino de fuso horário

A previsão vem com o horário em UTC, e a data do evento eu guardo como hora
local do lugar onde ele acontece. Para agrupar os blocos por dia, comparo os
dois diretamente.

Nos fusos do Brasil isso pode deslocar um bloco de 3 horas nas pontas do dia —
o bloco da meia-noite pode cair no dia anterior, por exemplo. No meio do dia,
que é onde a maioria dos eventos acontece, não faz diferença.

A correção é usar o timestamp Unix somado ao offset que a própria API devolve,
em vez do texto. Sei como fazer, mas preferi não mexer nisso perto da entrega:
é o tipo de erro que não estoura, só entrega um número errado sem avisar.

### Eventos com duração

Hoje um evento é um instante. Congressos duram dias, e uma feira de três dias
deveria mostrar a previsão dos três.

A coluna seria fácil de adicionar, mas a tela não: em vez de escolher um bloco,
eu precisaria agregar mínimas e máximas por dia e repensar a apresentação.
Como a maior parte do valor está em acertar o dia principal, deixei para depois.

### Preferências do usuário

Cheguei a modelar unidade de temperatura, idioma e tema no banco. Removi.

Sem tela para editar, seriam três colunas sem uso, e coluna que existe e não
faz nada é pior que coluna que não existe. O tema claro e escuro acabou ficando,
mas resolvido no navegador, que é onde preferência de apresentação deveria
morar mesmo.

### Internacionalização

A InEvent opera nos Estados Unidos, então suportar inglês faria sentido.

A parte barata seria trocar o parâmetro `lang` da OpenWeather, que já devolve
as descrições traduzidas. A cara é a interface inteira: cada rótulo, mensagem
de erro e formato de data. Não cabia no prazo, e entregar meio traduzido seria
pior que não traduzir.

### O resto

| Item | Por quê |
|---|---|
| Qualidade do ar | Mais um endpoint da OpenWeather, útil para evento ao ar livre. Exigiria service, cache e tela próprios. |
| Soft delete e lixeira | Sem tela de restauração, seria invisível para quem usa. E obrigaria a filtrar registros apagados em toda consulta, com risco de esquecer em uma. |
| Exclusão de conta | Decisão consciente: em uma demonstração, apagar a conta esvazia o sistema e esconde o resto do trabalho. |
| Payload enxuto na previsão | A rota devolve os 40 blocos porque a tela de detalhe usa todos. Faria sentido aceitar um parâmetro para devolver só o dia do evento. |
| Limpeza do cache vencido | As entradas expiram, mas continuam na tabela. Uma rotina de purga resolveria. |
| Rate limiting na busca de cidades | A rota consome cota da OpenWeather. Está protegida por autenticação, mas um usuário logado ainda pode abusar. |
| Docker | Com PHP e SQLite, `composer serve` já sobe o projeto sem dependência externa. Container traria mais setup do que economia. |
| Deploy | Fora do escopo pedido. |

### Se eu tivesse mais um dia

Nesta ordem: testes do `WeatherService`, correção do fuso, e duração de eventos.

Os dois primeiros são dívida técnica. O terceiro é o que mais aproximaria o
sistema de um uso real por quem organiza eventos de verdade.

---

## Mais telas

![Tela do Evento](./docs/TelaEvento.png)
*Figura 2 - Tela de Evento*

![](./docs/EdicaoEvento.png)
*Figura 3 - Edição de Eventos*