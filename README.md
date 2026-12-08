# API de Gerenciamento de Projetos e Tarefas

API RESTful desenvolvida com **PHP / Laravel** para o Desafio Técnico da UFPA (PROEG). Usuários gerenciam seus próprios projetos e, dentro deles, criam e acompanham tarefas com status, prioridade e prazo. As categorias funcionam como etiquetas reutilizáveis, e uma tabela pivô permite vincular várias categorias à mesma tarefa.

## Sumário

- [Tecnologias](#tecnologias)
- [Modelo de dados](#modelo-de-dados)
- [Como rodar sem Docker](#como-rodar-sem-docker)
- [Como rodar com Docker](#como-rodar-com-docker)
- [Como rodar os testes](#como-rodar-os-testes)
- [Como testar os endpoints](#como-testar-os-endpoints)
- [Referência dos endpoints](#referência-dos-endpoints)
- [Regras de negócio e decisões de projeto](#regras-de-negócio-e-decisões-de-projeto)

## Tecnologias

- PHP 8.2 ou superior
- Laravel (Eloquent ORM)
- Laravel Sanctum (autenticação por token)
- SQLite (padrão do Laravel, sem instalação extra)
- PHPUnit (testes automatizados)

## Modelo de dados

```
users ──1:N── projects ──1:N── tasks ──N:N── categories
                                      (pivô: category_task)
```

| Tabela | Colunas principais |
|---|---|
| `users` | id, name, email (único), password, timestamps |
| `projects` | id, user_id (FK, cascade), title, description (opcional), timestamps |
| `tasks` | id, project_id (FK, cascade), title, description (opcional), status, priority, due_date (opcional), timestamps |
| `categories` | id, description (única), timestamps |
| `category_task` | id, category_id (FK, cascade), task_id (FK, cascade), par único (category_id, task_id) |

Valores aceitos:

- `status`: `pendente` (padrão), `em_andamento`, `concluida`
- `priority`: `baixa`, `media` (padrão), `alta`

## Como rodar sem Docker

### Requisitos

- PHP 8.2+ e [Composer](https://getcomposer.org/)
- Git

No Windows, o [Laravel Herd](https://herd.laravel.com/windows) instala PHP e Composer de uma vez.

### Passo a passo

1. Clone o repositório e entre na pasta:

```bash
git clone https://github.com/furtadoasaph/api-projetos.git
cd api-projetos
```

2. Instale as dependências:

```bash
composer install
```

3. Crie o arquivo de ambiente a partir do exemplo:

```bash
# Linux / macOS / Git Bash
cp .env.example .env

# Windows (PowerShell)
Copy-Item .env.example .env
```

4. Gere a chave da aplicação:

```bash
php artisan key:generate
```

5. Crie o arquivo do banco SQLite:

```bash
# Linux / macOS / Git Bash
touch database/database.sqlite

# Windows (PowerShell)
New-Item database/database.sqlite -ItemType File
```

6. Crie as tabelas:

```bash
php artisan migrate
```

7. Inicie o servidor:

```bash
php artisan serve
```

A API fica disponível em `http://127.0.0.1:8000/api`.

> Usando o Laravel Herd com o projeto dentro da pasta `Herd`, o endereço é `http://api-projetos.test/api`, sem precisar do `php artisan serve`.

## Como rodar com Docker

> **Em construção.** Esta seção será preenchida quando a configuração do Docker estiver pronta e testada.

## Como rodar os testes

Os testes usam um banco SQLite temporário em memória (configurado no `phpunit.xml`), então não afetam o banco de desenvolvimento.

```bash
php artisan test
```

A suíte cobre:

- cadastro e login (incluindo e-mail repetido e senha errada);
- CRUD de projetos, validação do título e isolamento entre usuários (403 ao acessar projeto de outro);
- criação de tarefas com categorias, validação de status inválido, bloqueio em projeto de outro usuário, atualização e remoção.

## Como testar os endpoints

Pode-se usar o Postman, o Insomnia ou o `curl`. Em **todas** as requisições envie o header:

```
Accept: application/json
```

Sem ele, os erros de validação não voltam em JSON.

### Fluxo básico

1. **Cadastre um usuário** com `POST /api/register`:

```json
{
  "name": "Maria",
  "email": "maria@email.com",
  "password": "12345678"
}
```

2. A resposta traz um `token`. Para entrar depois, use `POST /api/login` com `email` e `password`.

3. Nas demais rotas, envie o token no header:

```
Authorization: Bearer SEU_TOKEN
```

No Postman, use a aba **Authorization**, tipo **Bearer Token**.

4. Crie um projeto com `POST /api/projects`:

```json
{
  "title": "TCC",
  "description": "Trabalho final"
}
```

5. Crie uma categoria com `POST /api/categories`:

```json
{ "description": "Estudo" }
```

6. Crie uma tarefa no projeto com `POST /api/projects/{id_do_projeto}/tasks`:

```json
{
  "title": "Escrever introdução",
  "priority": "alta",
  "due_date": "2026-12-15",
  "category_ids": [1]
}
```

### Exemplo com curl

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"maria@email.com","password":"12345678"}'
```

## Referência dos endpoints

Prefixo de todas as rotas: `/api`.

### Públicas

| Método | Rota | Descrição |
|---|---|---|
| POST | `/register` | Cadastra um usuário e devolve um token |
| POST | `/login` | Autentica e devolve um token |

### Protegidas (exigem `Authorization: Bearer TOKEN`)

| Método | Rota | Descrição |
|---|---|---|
| GET | `/me` | Dados do usuário logado |
| GET | `/projects` | Lista os projetos do usuário logado |
| POST | `/projects` | Cria um projeto |
| GET | `/projects/{id}` | Mostra um projeto com suas tarefas |
| PUT/PATCH | `/projects/{id}` | Edita um projeto |
| DELETE | `/projects/{id}` | Apaga o projeto (e suas tarefas) |
| GET | `/projects/{id}/tasks` | Lista as tarefas de um projeto |
| POST | `/projects/{id}/tasks` | Cria uma tarefa no projeto |
| GET | `/tasks/{id}` | Mostra uma tarefa com suas categorias |
| PUT/PATCH | `/tasks/{id}` | Edita uma tarefa |
| DELETE | `/tasks/{id}` | Apaga uma tarefa |
| GET | `/categories` | Lista as categorias |
| POST | `/categories` | Cria uma categoria |
| GET | `/categories/{id}` | Mostra uma categoria |
| PUT/PATCH | `/categories/{id}` | Edita uma categoria |
| DELETE | `/categories/{id}` | Apaga uma categoria |

### Campos e validações

**Projeto**

| Campo | Regra |
|---|---|
| `title` | obrigatório, texto, até 255 caracteres |
| `description` | opcional, texto, até 255 caracteres |

**Tarefa**

| Campo | Regra |
|---|---|
| `title` | obrigatório, texto, até 255 caracteres |
| `description` | opcional, texto, até 255 caracteres |
| `status` | opcional: `pendente`, `em_andamento` ou `concluida` |
| `priority` | opcional: `baixa`, `media` ou `alta` |
| `due_date` | opcional, data válida (ex.: `2026-12-15`) |
| `category_ids` | opcional, lista de ids de categorias existentes |

**Categoria**

| Campo | Regra |
|---|---|
| `description` | obrigatório, texto, até 255 caracteres, único |

### Códigos de resposta

| Código | Quando acontece |
|---|---|
| 200 | Leitura ou edição com sucesso |
| 201 | Recurso criado |
| 204 | Recurso apagado (sem corpo) |
| 401 | Token ausente, inválido ou credenciais erradas no login |
| 403 | O recurso pertence a outro usuário |
| 404 | Recurso não encontrado |
| 422 | Dados inválidos (o corpo traz o campo `errors` com os detalhes) |

## Regras de negócio e decisões de projeto

- **Isolamento entre usuários:** cada usuário só lista, vê, edita e apaga os próprios projetos e as tarefas deles. O acesso ao recurso de outra pessoa devolve **403**. O `user_id` nunca é aceito no corpo da requisição: ele vem sempre do usuário autenticado.
- **Relação tarefa–categoria:** o diagrama do enunciado liga cada tarefa a uma única categoria, mas o texto descreve uma tabela pivô que permite **várias categorias por tarefa**. Foi seguido o texto: a tabela `category_task` implementa uma relação muitos-para-muitos, e o par `(category_id, task_id)` é único para evitar duplicidade.
- **Categorias compartilhadas:** as categorias são etiquetas reutilizáveis, então são comuns a todos os usuários autenticados, e a descrição é única.
- **Exclusão em cascata:** apagar um usuário apaga seus projetos, e apagar um projeto apaga suas tarefas. Apagar uma tarefa ou categoria remove os vínculos da tabela pivô.
- **Valores controlados:** `status` e `priority` só aceitam os valores definidos no enunciado, tanto na validação quanto no banco (colunas `enum`).
- **Campos de data:** além de `created_at`, as tabelas têm `updated_at`, padrão do Laravel.
- **Senhas:** nunca são guardadas em texto puro; o Laravel as grava com hash.
- **Proteção contra atribuição em massa:** cada model declara explicitamente os campos aceitos (`$fillable`).
