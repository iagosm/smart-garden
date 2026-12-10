# SmartGarden

Aplicação full stack que cadastra plantas, analisa as condições do ambiente e gera prescrições de cuidados com IA.

**As regras do backend decidem o que está errado; a IA só explica e recomenda.** Toda resposta da IA é validada antes de chegar ao usuário. Se a IA falhar ou contradisser os dados, o sistema usa recomendações padrão e registra o motivo.

![Análise com IA](docs/images/analise-ia.png)

**Sumário:** [Telas](#telas) · [Tecnologias](#tecnologias) · [Como rodar](#como-rodar) · [Variáveis de ambiente](#variáveis-de-ambiente) · [Testes](#testes) · [API](#api) · [Documentação da API](#documentação-interativa-swaggeropenapi) · [Arquitetura](#arquitetura) · [Severidade](#critérios-de-severidade) · [Cenário especial](#cenário-especial-recomendação-que-contradiz-os-dados) · [Decisões](#decisões-técnicas) · [Limitações](#limitações-conhecidas) · [Roteiro de demonstração](#roteiro-de-demonstração)

---

## O que a solução faz

1. **Plantas:** CRUD com as faixas ideais de temperatura, umidade e luminosidade. Vem com 5 plantas de exemplo (`backend/database/data/plants.json`).
2. **Análise:** o usuário informa as condições. O motor de regras do backend detecta as violações e a severidade de cada uma. Só se houver violação a IA é chamada, para escrever o diagnóstico e uma recomendação por violação.
3. **Validação da IA:** o backend confere a estrutura da resposta e a coerência de cada recomendação com as violações. O que contradiz os dados é descartado, com o motivo.
4. **Fallback:** se a IA estiver desligada, fora do ar, demorar ou responder algo inválido, a análise é salva mesmo assim, com recomendações padrão, e o status diz o que aconteceu.
5. **Histórico:** cada análise guarda uma cópia dos dados da planta daquele momento. Mesmo que a planta seja editada ou excluída depois, o histórico continua mostrando o que foi realmente analisado.
6. **Documentação da API (Swagger/OpenAPI):** gerada a partir do código pelo Scramble, em **http://localhost:8080/docs/api**. Dá para testar cada rota direto no navegador. Veja [Documentação interativa](#documentação-interativa-swaggeropenapi).

---

## Telas

| Plantas | Validação do formulário |
|---|---|
| ![Plantas](docs/images/plantas.png) | ![Validação](docs/images/planta-validacao.png) |

| Cenário especial (15 °C, faixa 18–28 °C) | Sem IA (fallback) |
|---|---|
| ![Cenário especial](docs/images/analise-cenario-especial.png) | ![Fallback](docs/images/analise-fallback.png) |

| Condições normais (a IA não é chamada) | Histórico |
|---|---|
| ![Condições normais](docs/images/analise-normal.png) | ![Histórico](docs/images/historico.png) |

| Detalhe de uma análise no histórico | Celular |
|---|---|
| ![Detalhe](docs/images/historico-detalhe.png) | <img src="docs/images/celular.png" alt="Celular" width="260"> |

---

## Tecnologias

| Parte | Escolha | Por quê |
|---|---|---|
| API | **Laravel 13** (PHP 8.4) | Validação de entrada (Form Requests), cliente HTTP com timeout e retry, e `Http::fake` para simular a IA nos testes, tudo nativo. |
| Banco | **SQLite** | Nenhuma instalação: o banco é um arquivo. O histórico persiste entre reinícios (no Docker, num volume). Trocar por PostgreSQL é só mudar o `.env`. |
| Interface | **Vue 3 + Vite + PrimeVue 4.5** | Componentes prontos e acessíveis (tabela, diálogo, select, toast), o que deixou o tempo para a lógica. A versão 5 do PrimeVue exige licença paga. |
| IA | **Qualquer provedor com API compatível com a OpenAI** (testado com Gemini e Groq) | O cliente fala o protocolo `/chat/completions`, então trocar de provedor ou de modelo é só mudar o `.env`, sem mexer no código. Gemini e Groq têm plano gratuito e respondem em ~2 s. |
| Documentação | **Scramble** (OpenAPI) | Gera a documentação lendo as rotas, os Form Requests e os Resources. Não há anotação escrita à mão para ficar desatualizada, como no L5-Swagger. |
| Testes | PHPUnit, Vitest, Playwright | Backend, regras do front e fluxos de ponta a ponta no navegador. |
| Ambiente | Docker Compose | Um comando sobe tudo. |

---

## Como rodar

```bash
git clone https://github.com/iagosm/smart-garden.git
cd smart-garden
```

### Opção 1: Docker (recomendado)

Requisito: [Docker Desktop](https://www.docker.com/products/docker-desktop/) instalado e aberto. Não precisa de PHP nem de Node na máquina.

```bash
docker compose up -d --build
```

O primeiro build leva alguns minutos. Depois, abra:

- **http://localhost:8080**: a aplicação. O banco é criado sozinho, já com as 5 plantas de exemplo.
- **http://localhost:8080/docs/api**: a documentação da API.

**Para ligar a IA**, crie o `backend/.env` a partir do exemplo, preencha as variáveis `LLM_*` ([veja abaixo](#variáveis-de-ambiente)) e suba de novo:

```bash
cp backend/.env.example backend/.env     # PowerShell: Copy-Item backend/.env.example backend/.env
docker compose up -d --build
```

Sem o `backend/.env`, a aplicação funciona normalmente com as recomendações padrão (status `FALLBACK_LLM_DISABLED`).

| Comando | Para quê |
|---|---|
| `docker compose up -d --build` | Ligar. Use `--build` sempre que mudar o código. |
| `docker compose logs -f backend` | Acompanhar os logs da API. |
| `docker compose exec backend php artisan test` | Rodar os testes do backend. |
| `docker compose down` | Desligar, mantendo os dados. |
| `docker compose down -v` | Desligar e apagar o banco (volta às plantas de exemplo). |

Se a porta 8080 estiver ocupada: `APP_PORT=9090 docker compose up -d` (PowerShell: `$env:APP_PORT="9090"; docker compose up -d`).

### Opção 2: forma padrão (PHP + Node)

Requisitos: PHP 8.4, Composer e Node 22+.

```bash
# Terminal 1: API em http://localhost:8000/api
cd backend
composer setup        # instala dependências, cria .env e banco, cadastra as plantas de exemplo
php artisan serve

# Terminal 2: interface em http://localhost:5173
cd frontend
npm install
npm run dev
```

O `composer setup` só é necessário na primeira vez. Para ligar a IA, preencha as variáveis `LLM_*` no `backend/.env` criado por ele.

---

## Variáveis de ambiente

Ficam em `backend/.env` (modelo: [`backend/.env.example`](backend/.env.example)). A chave da IA fica só no backend, nunca chega ao navegador.

| Variável | Exemplo | Para quê |
|---|---|---|
| `LLM_BASE_URL` | `https://generativelanguage.googleapis.com/v1beta/openai` | Endereço da API compatível com OpenAI. **Vazio desliga a IA.** |
| `LLM_API_KEY` | `sua-chave` | Chave do provedor. |
| `LLM_MODEL` | `gemini-3.5-flash-lite` | Modelo usado. |
| `LLM_TIMEOUT` | `15` | Segundos de espera pela resposta antes de cair no fallback. |
| `LLM_TEMPERATURE` | vazio | Criatividade (0 a 2). Vazio usa o padrão do modelo. |
| `LLM_MAX_CALLS_PER_MINUTE` | `10` | Máximo de chamadas à IA por minuto, somando todos os usuários. Acima disso a análise usa as recomendações padrão. `0` = sem limite. |
| `LLM_MAX_TOKENS_PER_DAY` | `200000` | Máximo de tokens por dia (~200 análises com IA). Acima disso, mesmo comportamento. `0` = sem limite. |
| `LLM_CACHE_TTL` | `60` | Minutos em que uma resposta válida é reaproveitada para a mesma planta com as mesmas condições. `0` = sem cache. |
| `API_RATE_LIMIT` | `120` | Máximo de requisições por minuto de cada IP na API. Acima disso: erro 429. |

Provedores, só trocando o `.env`:

| Provedor | `LLM_BASE_URL` | `LLM_MODEL` (exemplo) | Chave |
|---|---|---|---|
| Gemini (testado) | `https://generativelanguage.googleapis.com/v1beta/openai` | `gemini-3.5-flash-lite` | https://aistudio.google.com/apikey |
| Groq (testado) | `https://api.groq.com/openai/v1` | `openai/gpt-oss-120b` | https://console.groq.com/keys |
| OpenAI | `https://api.openai.com/v1` | `gpt-4o-mini` | https://platform.openai.com/api-keys |
| Ollama (local) | `http://localhost:11434/v1` (no Docker: `http://host.docker.internal:11434/v1`) | `llama3.1` | não precisa |

---

## Testes

**113 testes automatizados**, em três camadas. Nenhum deles depende de chamar a IA de verdade: no backend ela é simulada com `Http::fake`.

| Camada | Comando | O que cobre |
|---|---|---|
| Backend: 67 testes (PHPUnit) | `php artisan test` (na pasta `backend`) ou, sem PHP na máquina, `docker compose exec backend php artisan test` | o que roda no servidor: regras e severidade, cliente da IA, validação da resposta da IA, fallback, tokens, cache, limites de requisição, API e documentação |
| Front: 20 testes (Vitest) | `npm test` (na pasta `frontend`) | as regras de validação dos formulários, sem abrir navegador |
| E2E: 26 testes (Playwright) | `npm run test:e2e` (na pasta `frontend`) | a aplicação inteira no ar: as 3 telas usadas num navegador de verdade e todas as rotas da API |

Os testes que o case pede, e onde estão:

| Cenário | Testes |
|---|---|
| Condições dentro dos parâmetros | `ConditionAnalyzerTest` (inclui valores exatamente no limite), `AnalysisApiTest`, E2E |
| Violações ambientais | `ConditionAnalyzerTest` (cada direção e cada faixa de severidade) |
| Entradas inválidas | `PlantApiTest`, `AnalysisApiTest`, `validation.test.js`, E2E |
| Respostas inválidas da IA | `LlmResponseValidatorTest` (14 casos: JSON quebrado, campos faltando, ação contraditória, parâmetro inventado...), `AnalysisServiceTest` |
| Falhas na integração com a IA | `LlmClientTest` (timeout, erro 5xx, retry), `AnalysisServiceTest` (cada caminho de fallback) |

**Rodando o E2E:** o E2E usa a aplicação já no ar (por padrão, o Docker em `:8080`) e precisa do Node na máquina. Na primeira vez, instale as dependências e o navegador:

```bash
cd frontend
npm install
npx playwright install chromium
npm run test:e2e        # sem abrir o navegador
npm run test:e2e:ver    # abre o navegador e mostra cada ação
```

Para usar a forma padrão (Vite em `:5173`), defina `E2E_BASE_URL=http://localhost:5173`.

Os testes criam e apagam as próprias plantas, sem mexer nas de exemplo. Passam com ou sem IA: em vez do texto da IA, que muda a cada vez, eles conferem os campos estruturados (ação, prioridade e status). Uma execução faz ~60 requisições (com a IA ligada, ~5 delas chamam a IA). Rodar várias vezes no mesmo minuto pode esbarrar no limite de 120 por minuto (erro 429): espere um minuto ou aumente o `API_RATE_LIMIT`.

---

## API

Base: `http://localhost:8080/api` (Docker) ou `http://localhost:8000/api`.

### Documentação interativa (Swagger/OpenAPI)

Abra **http://localhost:8080/docs/api** (Docker) ou **http://localhost:8000/docs/api** (forma padrão).

A documentação é gerada automaticamente pelo [Scramble](https://scramble.dedoc.co/) a partir do próprio código: rotas, regras de validação (Form Requests) e formato das respostas (Resources). Não há arquivo escrito à mão que possa ficar desatualizado. A página mostra cada rota com os campos, os tipos, os limites, os erros possíveis e um exemplo pronto. O botão **Send API Request** executa a requisição ali mesmo; na análise, o exemplo é o do case (Samambaia, 32 °C e 35 %). O arquivo OpenAPI fica em `/docs/api.json`.

![Documentação da API](docs/images/docs-api.png)

### Rotas

| Método | Rota | Descrição |
|---|---|---|
| `GET` | `/health` | Verificação de saúde. |
| `GET` | `/plants` | Lista as plantas. |
| `GET` | `/plants/{id}` | Busca uma planta (404 se não existe). |
| `POST` | `/plants` | Cadastra (201) ou devolve 422 com os erros por campo. |
| `PUT` | `/plants/{id}` | Edita. |
| `DELETE` | `/plants/{id}` | Exclui (204). O histórico da planta é mantido. |
| `POST` | `/analyses` | Analisa as condições e devolve a análise completa (201). |
| `GET` | `/analyses?plantId=&processing=&page=` | Histórico paginado (15 por página), do mais recente para o mais antigo. `processing`: `completed`, `fallback` ou `not_required`. |

Todas as rotas aceitam até 120 requisições por minuto por IP (configurável). Acima disso a resposta é `429` com o cabeçalho `Retry-After`.

<details>
<summary>Exemplo: <code>POST /api/analyses</code> com o exemplo do case</summary>

```json
{ "plantId": 1, "environment": { "temperature": 32, "humidity": 35, "luminosity": "DIRECT" } }
```

Resposta (resumida):

```json
{
  "data": {
    "id": 1,
    "plantId": 1,
    "plant": { "name": "Samambaia", "species": "Nephrolepis exaltata", "parameters": { "...": "cópia da planta neste momento" } },
    "environment": { "temperature": 32, "humidity": 35, "luminosity": "DIRECT" },
    "status": "ATTENTION",
    "violations": [
      { "parameter": "temperature", "expectedMin": 18, "expectedMax": 28, "actual": 32, "direction": "ABOVE", "deviation": 4, "severity": "HIGH" },
      { "parameter": "humidity", "expectedMin": 50, "expectedMax": 80, "actual": 35, "direction": "BELOW", "deviation": 15, "severity": "MEDIUM" },
      { "parameter": "luminosity", "expected": "INDIRECT", "actual": "DIRECT", "direction": "ABOVE", "deviation": 1, "severity": "MEDIUM" }
    ],
    "processingStatus": "COMPLETED",
    "diagnosis": "A sua Samambaia está sofrendo com o calor excessivo, ar muito seco e luz solar direta...",
    "recommendations": [
      { "parameter": "temperature", "action": "DECREASE", "priority": "HIGH", "description": "Mude o vaso para um cômodo mais fresco e ventilado.", "justification": "...", "source": "LLM" }
    ],
    "llm": {
      "model": "gemini-3.5-flash-lite", "promptVersion": "v1", "latencyMs": 1612,
      "tokens": { "prompt": 663, "completion": 266, "total": 929 }, "cached": false, "discarded": []
    },
    "createdAt": "2026-12-10T03:05:00.000000Z"
  }
}
```

</details>

Além da documentação, a pasta [`bruno/`](bruno/) tem uma collection do [Bruno](https://www.usebruno.com/) com requisições prontas para cada cenário: casos de erro, cenário especial e filtros. Abra a pasta no Bruno e escolha o ambiente **docker** ou **local** no canto superior direito.

---

## Arquitetura

```mermaid
flowchart LR
    UI["Vue<br/>(valida o básico)"] -->|POST /api/analyses| REQ["AnalysisRequest<br/>(valida tudo)"]
    REQ --> SVC[AnalysisService]
    SVC --> RULES["ConditionAnalyzer<br/>violações + severidade"]
    RULES -->|nenhuma violação| SAVE
    RULES -->|violações| CACHE{"LlmResponseCache<br/>já respondida?"}
    CACHE -->|sim| VAL
    CACHE -->|não| LIM{"LlmUsageLimiter<br/>chamadas/min e tokens/dia"}
    LIM -->|limite atingido| FB
    LIM --> LLM["LlmClient<br/>timeout + retry"]
    LLM -->|falhou| FB[FallbackRecommendations]
    LLM -->|resposta| VAL["LlmResponseValidator<br/>estrutura + coerência"]
    VAL -->|inválida ou tudo descartado| FB
    VAL -->|recomendações aceitas| FB
    FB -->|completa as violações sem recomendação| SAVE[("SQLite<br/>analyses")]
```

| Pasta | Responsabilidade |
|---|---|
| `backend/app/Http` | Controllers finos, Form Requests (validação) e Resources (formato do JSON). |
| `backend/app/Services` | `ConditionAnalyzer` (regras), `AnalysisService` (orquestra), `FallbackRecommendations`. |
| `backend/app/Services/Llm` | `LlmClient` (HTTP), `AnalysisPrompt` (prompt versionado), `LlmResponseValidator`, `LlmResponseCache` e `LlmUsageLimiter` (consumo). |
| `backend/app/Data` | Objetos imutáveis que circulam entre as camadas (`Violation`, `Recommendation`...). |
| `backend/app/Enums` | Valores fechados: parâmetro, direção, severidade, ação, status. |
| `frontend/src/views` | As 3 telas: Plantas, Análise e Histórico. |
| `frontend/src/components` | Resultado da análise, formulário de planta e tags. |
| `frontend/src/api` | Chamadas HTTP e tratamento de erros. |

As regras de negócio (`ConditionAnalyzer`) não sabem que a IA existe, e a IA nunca decide se algo está fora da faixa.

---

## Critérios de severidade

O **desvio** é o quanto o valor passou do limite: `atual − máximo` acima da faixa, ou `mínimo − atual` abaixo dela. Valores exatamente no limite estão dentro da faixa.

| Parâmetro | LOW | MEDIUM | HIGH |
|---|---|---|---|
| Temperatura | desvio < 2 °C | 2 a 4 °C | ≥ 4 °C |
| Umidade | desvio < 10 pp | 10 a 20 pp | ≥ 20 pp |
| Luminosidade | não existe | 1 nível de diferença | 2 níveis |

A luminosidade é medida em níveis: sombra (`LOW`) < indireta (`INDIRECT`) < direta (`DIRECT`). Por exemplo, uma planta de sombra recebendo luz direta está a 2 níveis do ideal.

**Status geral da análise:** `OK` sem violações, `ATTENTION` com pelo menos uma.

**Por que esses números:**
- Unidades absolutas (°C e pontos percentuais) são fáceis de explicar: "4 °C acima do máximo".
- A temperatura tem faixas mais apertadas porque a planta sofre mais rápido com calor ou frio do que com ar seco.
- Luz errada nunca é um detalhe, por isso a luminosidade não tem LOW.
- Os limites foram calibrados para o exemplo do case dar as severidades do case: 32 °C é HIGH e 35% é MEDIUM.

---

## Cenário especial: recomendação que contradiz os dados

**O caso do PDF:** a faixa é de 18–28 °C, o ambiente está a 15 °C, e a IA sugere *"Reduza a temperatura"*.

A IA não devolve só texto. Cada recomendação vem com um campo estruturado `action` (`INCREASE` ou `DECREASE`). O backend já sabe a direção certa pela violação que ele mesmo calculou: abaixo do mínimo, a ação correta é `INCREASE`. Uma recomendação cuja ação contradiz essa direção **é descartada**, com o motivo registrado.

| Camada | Como | Onde |
|---|---|---|
| Prevenir | O prompt recebe as violações já calculadas, com a direção, e a regra "BELOW → INCREASE, ABOVE → DECREASE". | `AnalysisPrompt` |
| Detectar | Cada recomendação é conferida: campos obrigatórios, parâmetro com violação real, sem repetição, ação e prioridade válidas e **ação na direção que corrige a violação**. | `LlmResponseValidator`, `Direction::correctiveAction()` |
| Substituir | A violação que ficou sem recomendação válida recebe a recomendação padrão, coerente por construção. Se todas forem descartadas, o status vira `FALLBACK_INVALID_RESPONSE`. | `FallbackRecommendations` |
| Mostrar | A tela informa a origem de cada recomendação e lista as descartadas com o motivo. | `AnalysisResult.vue` |

O teste `LlmResponseValidatorTest` reproduz exatamente esse caso, e o E2E confere que, com a IA real, a análise de 15 °C sempre sai com `INCREASE`.

**Limite da estratégia:** o backend confere os campos estruturados (`action`, `priority`, `parameter`), não o texto livre. Uma IA que mande `action: INCREASE` com a descrição "reduza a temperatura" passaria. Veja em [Como evoluiria](#como-evoluiria).

---

## Status do processamento

| Status | Quando |
|---|---|
| `COMPLETED` | A IA respondeu e pelo menos uma recomendação dela foi aceita. As violações sem recomendação válida são completadas com a recomendação padrão. |
| `NOT_REQUIRED` | Nenhuma violação, então a IA não é chamada. |
| `FALLBACK_LLM_DISABLED` | A IA não está configurada. |
| `FALLBACK_LLM_UNAVAILABLE` | Timeout, erro de conexão ou erro do provedor (após uma nova tentativa em 5xx e 429). |
| `FALLBACK_INVALID_RESPONSE` | A resposta não é o JSON esperado, ou todas as recomendações foram descartadas. |
| `FALLBACK_LLM_RATE_LIMITED` | O limite de uso da IA foi atingido (chamadas por minuto ou tokens por dia). A IA nem é chamada. |

Em todos os casos a análise é salva e o usuário recebe uma prescrição. Falha da IA nunca vira erro 500.

---

## Decisões técnicas

- **As regras decidem, a IA explica.** É o que o case pede, e regra determinística é testável. *Custo:* as regras são fixas e iguais para todas as espécies.
- **Validação da resposta em dois níveis.** Estrutura errada rejeita a resposta inteira; uma recomendação incoerente descarta só ela. Assim, uma recomendação ruim não joga fora as boas.
- **Fallback em vez de erro.** A análise é sempre salva, e o status diz se houve IA e por que não. *Custo:* as recomendações padrão são genéricas por parâmetro e direção.
- **Dois limites de requisição, com papéis diferentes.**
  - Por IP, em toda a API (120 por minuto, erro 429): barra rajadas de requisições.
  - Global, só nas chamadas à IA (10 por minuto e 200 mil tokens por dia): protege a cota, que é uma só para a aplicação inteira. Um limite por IP não bastaria, porque vários IPs somados ainda esgotariam a cota.
  - Estourar o limite da IA não dá erro: a análise sai pelo fallback, como em qualquer outra falha da IA.
- **Timeout e retry.** A conexão tem 5 s, a resposta tem 15 s (configurável) e há uma nova tentativa só em 5xx ou 429, porque repetir um 400 não adianta.
- **Snapshot da planta em cada análise.** O histórico continua fiel aos dados usados, mesmo que a planta seja editada ou excluída. *Custo:* dados repetidos no banco.
- **Métricas e versão do prompt.** Cada análise grava no campo `llm` o modelo, a versão do prompt (`v1`), a latência, os **tokens** (entrada, saída e total) e as recomendações descartadas. Isso permite comparar custo e qualidade se o prompt mudar.
- **Controle de consumo.** `LlmUsageLimiter` soma os tokens do dia e barra novas chamadas acima de `LLM_MAX_TOKENS_PER_DAY` (e de `LLM_MAX_CALLS_PER_MINUTE`). Acima do limite, a análise sai pelo fallback.
- **Cache de respostas.** `LlmResponseCache` guarda por 60 min (configurável) cada resposta **válida**, com uma chave que junta o modelo, a versão do prompt e o contexto enviado (planta, condições e violações). Uma análise idêntica reaproveita a resposta, sem chamar a IA nem gastar tokens, e grava `cached: true`. Respostas inválidas nunca entram no cache. *Custo:* análises idênticas repetem o mesmo texto dentro desse período.
- **JSON obrigatório.** O backend pede `response_format: json_object` e ainda remove um eventual bloco ```` ```json ```` em volta da resposta.
- **Cliente compatível com OpenAI.** Não prende a solução a um provedor.
- **Validação nos dois lados.** O front valida o básico para dar resposta imediata, no mesmo padrão de mensagens da API. O backend valida tudo, porque é a fonte da verdade.
- **Análise síncrona.** É mais simples, e a IA responde em ~2 s. *Custo:* com a IA lenta, o usuário espera até o timeout.

---

## Limitações conhecidas

- Não há autenticação: qualquer pessoa com acesso à URL usa a API.
- Os limites de requisição guardam a contagem no cache em arquivo, que não é atômico. Sob muitas requisições simultâneas, passam algumas a mais que o limite (num teste com 300 em paralelo, passaram 124 de 120). Com Redis a contagem seria exata.
- O texto livre da IA não é verificado, só os campos estruturados.
- Os limites de severidade são os mesmos para todas as espécies.
- SQLite atende bem a demonstração, mas não muitos usuários simultâneos.
- Modelos menores (como o flash-lite) às vezes variam o estilo do texto.
- Os planos gratuitos (Gemini, Groq) têm limite por minuto; acima dele a análise cai no fallback.
- O cache e os contadores ficam no cache em arquivo do Laravel. Com mais de um servidor, seria preciso um cache compartilhado (Redis).
- A documentação (`/docs/api`) é pública, como a própria API, e carrega a interface de uma CDN, então precisa de internet.
- O container do backend usa o servidor embutido do PHP (`artisan serve`). É adequado para avaliação, não para produção.

---

## O que foi entregue

Todos os requisitos obrigatórios do case e todos os diferenciais: Docker Compose, testes de integração e E2E, documentação OpenAPI (Scramble), métricas das chamadas à IA (latência e tokens), versionamento do prompt, fallback, controle de consumo de tokens, cache de respostas e interface responsiva.

## Como evoluiria

- Autenticação, com plantas e limites por usuário.
- Um painel de consumo (tokens e custo por dia, taxa de cache e de fallback) a partir das métricas já gravadas.
- Conferir também o texto livre, por palavras-chave ou com uma segunda chamada de IA como "juíza".
- Limites de severidade por espécie.
- Análise em fila, com a tela acompanhando o status.
- CI rodando os testes a cada push.
- Leituras de sensores (IoT) em vez de digitação manual.

---

## Roteiro de demonstração

Com o banco novo (`docker compose down -v` e `docker compose up -d --build`), a Samambaia é a planta 1 (faixa de 18–28 °C, 50–80 % e luz indireta).

| Cenário | Na tela de Análise | Resultado esperado |
|---|---|---|
| Condições normais | Samambaia, 22 °C, 65 %, Indireta | "Dentro da faixa ideal", IA não consultada |
| Exemplo do case | Samambaia, 32 °C, 35 %, Direta | 3 violações (Alta, Média, Média) e 3 recomendações |
| Cenário especial | Samambaia, 15 °C, 65 %, Indireta | 1 violação (−3 °C) e recomendação de **aquecer** |
| Entrada inválida | deixe a temperatura vazia ou use umidade 150 | erro embaixo do campo, sem chamar a API |
| Sem IA | deixe `LLM_BASE_URL` vazio e suba de novo | status "Fallback · IA desativada" e recomendações padrão |
| Histórico | aba Histórico | filtros por planta e status, e "Ver" com os dados usados |

---

## Portas e problemas comuns

| Porta | O que roda |
|---|---|
| 8080 | Docker: interface, API e documentação (o Nginx repassa `/api` e `/docs` para o Laravel) |
| 8000 / 5173 | Forma padrão: API / interface |

| Sintoma | Solução |
|---|---|
| A tela mostra "Não foi possível conectar à API" | Forma padrão: o `php artisan serve` está rodando? Docker: `docker compose ps` deve mostrar o backend `healthy`. |
| Mudei o código e nada mudou no Docker | Rode `docker compose up -d --build`, porque a imagem guarda uma cópia do código. |
| Toda análise sai com "Fallback · IA desativada" | O `backend/.env` não existe ou o `LLM_BASE_URL` está vazio. |
| Bruno mostra `ENOTFOUND {{baseUrl}}` | Escolha o ambiente (docker ou local) no canto superior direito. |
| `port is already allocated` | Use outra porta: `APP_PORT=9090 docker compose up -d`. |
