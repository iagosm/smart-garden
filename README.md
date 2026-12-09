# SmartGarden

Monitoramento de plantas: cadastre as faixas ideais de temperatura, umidade e luminosidade de cada espécie e acompanhe as condições do ambiente.

| Parte | Tecnologia |
|---|---|
| API | Laravel 13 (PHP 8.4), SQLite |
| Interface | Vue 3, Vite, PrimeVue 4 |
| Ambiente (opcional) | Docker Compose |

---

## Como rodar

Há duas formas: a forma padrão, com PHP e Node instalados na máquina, ou com Docker, sem precisar instalar nada além dele. Escolha uma.

### Opção 1: forma padrão (PHP + Node)

Requisitos: **PHP 8.4**, **Composer** e **Node 22+**.

**Backend**, num terminal:

```bash
cd backend
composer setup
php artisan serve
```

O `composer setup` instala as dependências, cria o `.env`, gera a chave da aplicação, cria o banco SQLite e cadastra 5 plantas de exemplo. Só é preciso rodar na primeira vez. Nas próximas, basta o `php artisan serve`.

A API fica em `http://localhost:8000/api`.

**Frontend**, em **outro** terminal:

```bash
cd frontend
npm install
npm run dev
```

Abra **http://localhost:5173**. O Vite repassa as chamadas de `/api` para o backend na porta 8000.

### Opção 2: Docker

Requisito: **Docker Desktop** instalado e **aberto**: https://www.docker.com/products/docker-desktop/

Na pasta raiz do projeto (onde está o `compose.yaml`):

```bash
docker compose up --build
```

Abra **http://localhost:8080**. O banco é criado sozinho, já com as 5 plantas de exemplo.

Na primeira vez o comando demora alguns minutos, porque baixa as imagens e instala as dependências. Para desligar, aperte **Ctrl+C** ou rode `docker compose down`.

| Comando | Para quê |
|---|---|
| `docker compose up -d --build` | Ligar em segundo plano. |
| `docker compose ps` | Ver se os containers estão rodando. |
| `docker compose logs -f backend` | Acompanhar os logs da API. |
| `docker compose exec backend php artisan test` | Rodar os testes. |
| `docker compose down` | Desligar, mantendo os dados. |
| `docker compose down -v` | Desligar e apagar o banco (volta às plantas de exemplo). |

Se a porta 8080 estiver ocupada, escolha outra:

```powershell
# PowerShell
$env:APP_PORT = "9090"; docker compose up --build
```

```bash
# Linux / macOS / Git Bash
APP_PORT=9090 docker compose up --build
```

---

## Testes

```bash
cd backend
php artisan test
```

Com Docker: `docker compose exec backend php artisan test`.

---

## Testar a API pelo Bruno

A pasta `bruno/` tem uma collection com as requisições prontas: listar, buscar, cadastrar, editar e excluir plantas, além dos casos de erro (campos ausentes, valores inválidos e planta inexistente).

1. Instale o [Bruno](https://www.usebruno.com/).
2. Clique em **Open Collection** e selecione a pasta `bruno/` do projeto.
3. No canto superior direito, escolha o ambiente:
   - **local**: `http://localhost:8000/api` (forma padrão)
   - **docker**: `http://localhost:8080/api` (Docker)
4. Abra uma requisição e clique em enviar (ou **Ctrl+Enter**).

Se aparecer o erro `getaddrinfo ENOTFOUND {{baseUrl}}`, nenhum ambiente foi selecionado (passo 3).

---

## Portas

| Porta | O que roda | Quando |
|---|---|---|
| 8000 | API Laravel | Forma padrão |
| 5173 | Interface Vue | Forma padrão |
| 8080 | Interface + API | Docker |

No Docker só a 8080 é aberta. A API é acessada pelo Nginx em `/api`, então as duas formas podem rodar ao mesmo tempo sem conflito.

---

## Problemas comuns

| Sintoma | Solução |
|---|---|
| A tela mostra "Não foi possível conectar à API" | Forma padrão: confira se o `php artisan serve` está rodando. Docker: rode `docker compose ps` e veja se o backend está `healthy`. |
| `failed to connect to the docker API` | O Docker Desktop não está aberto. Abra e espere aparecer "Engine running". |
| `port is already allocated` | A porta 8080 está em uso. Veja como trocar a porta na seção do Docker. |
| Quero começar com o banco limpo | Forma padrão: `php artisan migrate:fresh --seed`. Docker: `docker compose down -v` e suba de novo. |
