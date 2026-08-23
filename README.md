# BookApi 📚✨

Uma API REST desenvolvida em **Laravel** para registro e acompanhamento de leituras, integração com redes sociais literárias, gamificação e recomendação de livros. O projeto serve como a espinha dorsal (backend) para uma plataforma literária completa, ajudando leitores a organizar suas leituras, interagir com outros leitores e descobrir novas obras.

---

## 🚀 Funcionalidades Principais

### 📖 Registro de Leituras
* **Estante Virtual:** Adicione livros à sua biblioteca e acompanhe o status (Quero ler, Lendo, Lido, Abandonado).
* **Progresso de Leitura:** Atualize o número de páginas lidas de forma dinâmica.
* **Integração com Google Books:** Os livros utilizam a estrutura de identificadores únicos do Google Books para consulta rápida de dados ricos (capa, autores, descrição, ISBN-10/13).

### 👥 Rede Social Literária
* **Postagens e Atualizações:** Compartilhe seus pensamentos e o progresso da sua leitura na timeline.
* **Filtro de Spoiler:** Suporte nativo para marcar posts que contêm spoilers, protegendo a experiência de outros usuários.
* **Sistema de Conexões:** Siga outros leitores e acompanhe a atividade deles.
* **Curtidas e Comentários Encadeados:** Interaja com as publicações dos seus amigos com curtidas e comentários estruturados em tópicos/respostas recursivas.

### 🏆 Gamificação (Em Desenvolvimento)
* Mecanismos e mecânicas projetados para engajar e incentivar a leitura diária.
* Metas de leitura personalizadas, conquistas/badges para marcos alcançados e estatísticas detalhadas de progresso.

### 🧠 Recomendação Personalizada (Em Desenvolvimento)
* Um sistema inteligente para sugerir novas leituras com base no seu histórico de livros lidos, autores preferidos, avaliações e gêneros favoritos.

---

## 🏗️ Arquitetura do Projeto

O projeto adota uma arquitetura baseada no framework **Laravel** configurado estritamente como uma **REST API** sem estado (stateless).

### 🛡️ Autenticação
* **Laravel Sanctum:** Para autenticação segura e leve via tokens de API.
* **OAuth com Google:** Autenticação unificada integrada de forma stateless com o Next.js, onde a API valida o token ID do Google usando o **Laravel Socialite** e emite um token local do Sanctum.

### 🗄️ Modelagem de Banco de Dados & Relações Eloquent
* **`User`**: Entidade central de usuário com suporte a login local e Google ID. Possui relações de:
  * Seguidores (`followers`) e Seguindo (`following`) do tipo muitos para muitos.
  * Livros na biblioteca (`books`) através da tabela pivot `book_user`.
  * Postagens (`Post`), comentários (`Comment`), avaliações (`Review`) e curtidas (`Like`).
* **`Book`**: Guarda metadados enriquecidos dos livros locais, identificados de forma única por `google_book_id` (string).
* **`BookUser`**: Gerencia a relação pivot entre o usuário e o livro lido. Registra as informações dinâmicas do usuário como o `status` da leitura e o progresso em páginas (`reading_progress`).
* **`Post`**: Publicações associadas a um livro, permitindo definir se contém `spoiler`, qual a página atual (`progress_page`) e o texto.
* **`Comment`**: Suporta respostas diretas a comentários (respostas encadeadas) via autorrelacionamento `parent_id`.
* **`Review`**: Contém nota (`rating`) e resenha (`review_text`) escrita por um usuário para um livro específico.

---

## 🛠️ Tecnologias e Dependências

* **PHP 8.2+**
* **Laravel 11** (Framework Core)
* **Laravel Sanctum** (Autenticação de API)
* **Laravel Socialite** (Integração Google OAuth)
* **PHPUnit** (Testes automatizados)

---

## ⚙️ Instalação e Execução

### Pré-requisitos
* PHP instalado (>= 8.2)
* Composer
* Banco de dados (SQLite, MySQL ou PostgreSQL)

### Passo a Passo

1. **Clonar o Repositório:**
   ```bash
   git clone https://github.com/JoaoMeirinho/BookApi.git
   cd BookApi
   ```

2. **Instalar Dependências:**
   ```bash
   composer install
   ```

3. **Configurar as Variáveis de Ambiente:**
   ```bash
   cp .env.example .env
   ```
   *Edite o arquivo `.env` para configurar as credenciais do seu banco de dados e as credenciais do Google Client ID se for utilizar o login social.*

4. **Gerar a Chave da Aplicação:**
   ```bash
   php artisan key:generate
   ```

5. **Executar as Migrações:**
   ```bash
   php artisan migrate
   ```

6. **Iniciar o Servidor de Desenvolvimento:**
   ```bash
   php artisan serve
   ```
   *A API estará acessível em `http://localhost:8000`.*

---

## 🧪 Testes Automatizados

O projeto conta com uma suíte de testes de integração e unitários cobrindo o fluxo de reviews, comentários, conexões (follow) e regras de negócio.

Para rodar os testes:
```bash
php artisan test
```

---

## 🌐 Endpoints da API

Abaixo estão listados os principais prefixos de rotas disponíveis:

| Método | Rota | Descrição | Requer Auth |
| :--- | :--- | :--- | :---: |
| **POST** | `/api/auth/register` | Registrar novo usuário local | Não |
| **POST** | `/api/auth/login` | Login com e-mail/senha local | Não |
| **POST** | `/api/auth/google` | Autenticação via Google Token | Não |
| **GET** | `/api/books` | Listar livros catalogados | Não |
| **GET** | `/api/books/{id}` | Buscar detalhes de um livro | Não |
| **POST** | `/api/books` | Adicionar livro à estante | Sim |
| **GET** | `/api/library` | Obter estante de leitura do usuário logado | Sim |
| **POST** | `/api/review` | Criar nova avaliação/resenha | Sim |
| **PUT** | `/api/review/{review}`| Editar resenha existente | Sim |
| **DELETE**| `/api/review/{review}`| Remover resenha | Sim |
| **POST** | `/api/follow/{user}` | Seguir ou parar de seguir um usuário | Sim |
| **GET** | `/api/follow/{user}/followers` | Listar seguidores de um usuário | Sim |
| **POST** | `/api/comment` | Publicar um comentário em um post | Sim |
| **GET** | `/api/comment/post/{postId}/all` | Obter comentários de um post | Sim |
