# Cotrijuc Logística — PHP + MySQL

Sistema de gerenciamento logístico agrícola, convertido de Node.js/Express para **PHP 8+ nativo com MySQL real** (PDO).

---

## Requisitos

- PHP 8.1+
- MySQL 8.0+ (ou MariaDB 10.6+)
- Apache com `mod_rewrite` ativado (ou Nginx — veja abaixo)
- Extensão PHP: `pdo_mysql`

---

## Instalação rápida

### 1. Banco de dados

```bash
mysql -u root -p < schema.sql
```

Isso cria o banco `cotrijuc`, todas as tabelas e insere os dados de exemplo (motoristas, caminhões, cargas).

### 2. Configurar conexão

Edite `src/includes/db.php` ou use variáveis de ambiente:

```
DB_HOST=localhost
DB_PORT=3306
DB_NAME=cotrijuc
DB_USER=root
DB_PASS=sua_senha
```

### 3. Servidor de desenvolvimento (PHP built-in)

```bash
cd public
php -S localhost:8080
```

Acesse: http://localhost:8080

### 4. Apache (produção)

Aponte o `DocumentRoot` para a pasta `public/` e habilite `mod_rewrite`:

```apache
<VirtualHost *:80>
    DocumentRoot /var/www/cotrijuc-php/public
    AllowOverride All
</VirtualHost>
```

```bash
a2enmod rewrite
systemctl restart apache2
```

### 5. Nginx (alternativa)

```nginx
server {
    root /var/www/cotrijuc-php/public;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

---

## Estrutura

```
cotrijuc-php/
├── schema.sql                  # DDL + seed MySQL
├── public/                     # DocumentRoot do Apache/Nginx
│   ├── index.php               # Dashboard
│   ├── .htaccess               # mod_rewrite
│   ├── css/style.css
│   ├── js/main.js
│   ├── cargas/
│   │   ├── index.php           # Lista de cargas
│   │   ├── nova.php            # Cadastrar carga
│   │   └── detalhe.php        # Detalhes + ações (notificar, aceitar, entregar)
│   ├── caminhoes/
│   │   ├── index.php           # Lista + filtro por raio
│   │   ├── novo.php            # Cadastrar / Editar
│   │   └── excluir.php
│   ├── motoristas/
│   │   ├── index.php           # Lista
│   │   ├── cadastro.php        # Cadastro web e mobile
│   │   ├── status.php          # Toggle online/offline
│   │   └── excluir.php
│   └── api/
│       └── stats.php           # JSON com estatísticas
└── src/
    └── includes/
        ├── db.php              # Conexão PDO
        ├── helpers.php         # Flash, redirect, h(), statusBadge()
        └── layout.php          # Layout HTML compartilhado
```

---

## Funcionalidades

| Módulo       | Funcionalidade                                             |
|--------------|------------------------------------------------------------|
| Dashboard    | Métricas em tempo real, cargas ativas, histórico recente  |
| Cargas       | CRUD, filtro por status, notificar motoristas, aceitar, entregar, cancelar |
| Caminhões    | CRUD, filtro por raio de distância e status                |
| Motoristas   | CRUD, cadastro mobile responsivo, toggle online/offline    |
| API JSON     | `GET /api/stats.php` — estatísticas para integrações       |

---

## Link de cadastro mobile para motoristas

Abra em qualquer celular:
```
http://seu-servidor/motoristas/cadastro.php?mobile=1
```

Página responsiva sem barra lateral, otimizada para uso em campo.

---

## Banco de dados (tabelas)

| Tabela         | Descrição                              |
|----------------|----------------------------------------|
| `motoristas`   | Cadastro de motoristas                 |
| `caminhoes`    | Frota (própria + terceirizada)         |
| `cargas`       | Ordens de transporte                   |
| `notificacoes` | Registro de notificações enviadas      |
| `historico`    | Log de ações do sistema                |
