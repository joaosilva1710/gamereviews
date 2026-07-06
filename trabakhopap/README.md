# GameReviews — Instruções de Instalação

Trabalho escolar — Plataforma de avaliação de jogos em PHP + MySQL.

---

## Estrutura de Ficheiros

```
gamereviews/
├── index.php               → Página inicial
├── login.php               → Login
├── registo.php             → Registo de conta
├── logout.php              → Terminar sessão
├── jogos.php               → Lista de jogos
├── jogo.php                → Detalhe de jogo + avaliações
├── publicar_jogo.php       → Publicar novo jogo
├── noticias.php            → Lista de notícias
├── noticia.php             → Detalhe de notícia
├── publicar_noticia.php    → Publicar nova notícia
├── database.sql            → Script SQL para o phpMyAdmin
├── includes/
│   ├── config.php          → Ligação à base de dados
│   ├── sessao.php          → Funções de autenticação
│   ├── header.php          → Cabeçalho HTML
│   └── footer.php          → Rodapé HTML
├── assets/
│   └── css/
│       └── estilo.css      → Estilos do site
└── uploads/
    ├── games/              → Imagens dos jogos
    └── news/               → Imagens das notícias
```

---

## Passo 1 — Base de Dados (phpMyAdmin)

1. Abre o **phpMyAdmin** (`http://localhost/phpmyadmin`)
2. Clica em **"Importar"** (no topo)
3. Seleciona o ficheiro `database.sql`
4. Clica em **"Executar"**

Isto cria a base de dados `gamereviews` com todas as tabelas.

---

## Passo 2 — Configurar a Ligação

Abre `includes/config.php` e ajusta se necessário:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');   // ← utilizador MySQL
define('DB_PASS', '');        // ← password MySQL (XAMPP = vazia)
define('DB_NAME', 'gamereviews');
```

---

## Passo 3 — Colocar na pasta do servidor

Copia a pasta `gamereviews/` para:
- **XAMPP:** `C:\xampp\htdocs\gamereviews\`
- **WAMP:** `C:\wamp64\www\gamereviews\`

---

## Passo 4 — Criar conta admin

O script SQL inclui um utilizador admin de exemplo, mas a password está como hash de "password".

**Para criar o teu próprio admin:**
1. Regista uma conta normal no site
2. No phpMyAdmin, vai à tabela `utilizadores`
3. Edita o teu utilizador e muda `tipo` para `admin`

---

## Passo 5 — Aceder ao site

Abre o browser em: `http://localhost/gamereviews`

---

## Funcionalidades

| Funcionalidade         | Utilizador | Empresa | Admin |
|------------------------|:---:|:---:|:---:|
| Ver jogos e notícias   | ✅ | ✅ | ✅ |
| Avaliar jogos          | ✅ | ✅ | ✅ |
| Publicar jogos         | ❌ | ✅ | ✅ |
| Publicar notícias      | ❌ | ✅ | ✅ |

---

## Tecnologias

- **PHP** (puro, sem frameworks)
- **MySQL** via **phpMyAdmin**
- **HTML5 + CSS3** (tema escuro, design moderno)
- Sem dependências externas (exceto fonte Google Fonts)
