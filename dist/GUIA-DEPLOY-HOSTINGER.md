# Guia de Hospedagem na Hostinger — Sistema HumHub

Este pacote contém o sistema completo e atualizado (**Tema Modern**, **Sites + Formulários de Leads**, **CRM**, **Chat Interno + WhatsApp/Suporte Humano**, **Cursos/LMS com vídeos**, **Drive/Arquivos**, **E-mail multi-contas**, **Tarefas/Kanban**, **Agenda**, **Blog**, **Landing Pages** e **Agregador de Links/QR Code**).

---

## Arquivos gerados em `dist/`

| Arquivo | Para qual plano da Hostinger |
| :--- | :--- |
| `hostinger-hpanel-public_html.zip` | **Hospedagem Compartilhada / Cloud / Business (hPanel)** — extrair direto em `public_html/` |
| `humhub-hostinger.sql.gz` (ou `.sql`) | **Banco de dados atualizado** (compatível com MariaDB 10.11 do hPanel e MySQL 8.0) |
| `hostinger-vps-docker.zip` | **Hostinger VPS (Ubuntu + Docker)** — pacote completo com HTTPS automático (Let's Encrypt) |

---

## Opção A — Hostinger hPanel (Hospedagem Compartilhada ou Cloud)

### 1. Configurar PHP no hPanel
1. Acesse **hPanel → Avançado → Configuração PHP**.
2. Selecione **PHP 8.3** (ou **8.2**).
3. Na aba **Extensões PHP**, confirme que estão marcadas: `pdo_mysql`, `gd`, `intl`, `zip`, `exif`, `mbstring`, `openssl`, `curl`, `fileinfo`.
4. Na aba **Opções PHP**, recomenda-se ajustar:
   - `memory_limit`: `512M`
   - `upload_max_filesize`: `256M`
   - `post_max_size`: `256M` (ou `264M`)
   - `max_execution_time`: `300`
   *(O pacote já inclui `.user.ini` configurado com esses limites.)*

### 2. Criar e importar o banco de dados
1. Acesse **hPanel → Bancos de Dados → Gerenciamento**.
2. Crie um novo banco MySQL (ex.: `u123456789_humhub`), um usuário e uma senha forte — anote os 3 valores.
3. Clique em **Entrar no phpMyAdmin** ao lado do banco criado.
4. Clique na aba **Importar**, selecione **`humhub-hostinger.sql.gz`** (mais rápido; ou `humhub-hostinger.sql`) e clique em **Importar**.
5. Ainda no phpMyAdmin, abra a aba **SQL** e rode o comando abaixo trocando pelo seu domínio real:
   ```sql
   UPDATE setting
   SET value = 'https://seudominio.com.br'
   WHERE module_id = 'base' AND name = 'baseUrl';
   ```

### 3. Enviar os arquivos para `public_html/`
1. Acesse **hPanel → Arquivos → Gerenciador de Arquivos** e entre na pasta **`public_html/`**.
2. Se houver um `default.php` padrão da Hostinger, apague-o.
3. Faça upload do arquivo **`hostinger-hpanel-public_html.zip`** e clique com o botão direito → **Extrair** diretamente em `public_html/` (certifique-se de que `index.php`, `.htaccess` e `.env` fiquem diretamente dentro de `public_html/`).
4. Apague o arquivo `.zip` após extrair.

### 4. Configurar o arquivo `.env`
1. No Gerenciador de Arquivos (ative a visualização de arquivos ocultos se necessário), abra **`public_html/.env`** para edição.
2. Substitua os 3 valores do banco de dados pelos dados criados no passo 2:
   ```ini
   HUMHUB_CONFIG__COMPONENTS__DB__DSN="mysql:host=localhost;port=3306;dbname=u123456789_humhub"
   HUMHUB_CONFIG__COMPONENTS__DB__USERNAME="u123456789_admin"
   HUMHUB_CONFIG__COMPONENTS__DB__PASSWORD="SUA_SENHA_DO_BANCO_AQUI"
   ```
3. Salve o arquivo.
4. *(Opcional, recomendado)* Após ativar o SSL gratuito em **hPanel → Segurança → SSL**, descomente as 3 linhas de redirecionamento HTTPS em `public_html/.htaccess`.

### 5. Configurar Cron Jobs (fila e notificações)
1. Acesse **hPanel → Avançado → Cron Jobs → Personalizado**.
2. Adicione **2 tarefas** rodando **a cada minuto** (`* * * * *`) — ajuste `u123456789` e o domínio conforme o caminho real exibido no hPanel:
   ```bash
   /usr/bin/php /home/u123456789/domains/seudominio.com.br/public_html/protected/yii queue/run >/dev/null 2>&1
   ```
   ```bash
   /usr/bin/php /home/u123456789/domains/seudominio.com.br/public_html/protected/yii cron/run >/dev/null 2>&1
   ```

### 6. Primeiro acesso e verificação
- Acesse `https://seudominio.com.br` (a primeira carga leva alguns segundos enquanto o HumHub gera a pasta `assets/`).
- Login inicial: usuário **`admin`** / senha **`HumHub@2026`** — **altere a senha imediatamente** em *Meu Perfil → Configurações*.
- Se usar webhook do **Chatwoot (WhatsApp)**, atualize a URL do webhook no Chatwoot para `https://seudominio.com.br/chat/chatwoot/webhook`.

---

## Opção B — Hostinger VPS (Ubuntu + Docker com HTTPS Automático)

Ideal se você contratou um plano **VPS KVM** na Hostinger (suporta uploads de vídeos grandes sem limites de hospedagem compartilhada e emite SSL automático via Let's Encrypt).

### 1. Apontar o DNS
No painel de DNS do seu domínio, crie um registro **Tipo A** apontando `@` (ou subdomínio, ex.: `app`) para o **IP da sua VPS**.

### 2. Enviar e subir o pacote na VPS
Conecte via SSH na VPS (`ssh root@SEU_IP_VPS`) e execute:

```bash
# Instale Docker se ainda não estiver instalado
curl -fsSL https://get.docker.com | sh

# Crie a pasta do sistema e envie o arquivo hostinger-vps-docker.zip para /opt/sistema-humhub
mkdir -p /opt/sistema-humhub && cd /opt/sistema-humhub
# (No seu Mac, envie via SCP:)
# scp dist/hostinger-vps-docker.zip root@SEU_IP_VPS:/opt/sistema-humhub/

# Descompacte na VPS
apt-get update && apt-get install -y unzip
unzip hostinger-vps-docker.zip

# Configure domínio e senhas do MySQL
cp .env.vps.example .env
nano .env

# Inicie o sistema em produção (importa o banco, ajusta baseUrl e ativa HTTPS automático)
chmod +x deploy-vps.sh
./deploy-vps.sh
```

---

## Como gerar um novo pacote atualizado no futuro
Sempre que fizer alterações locais no projeto, execute na raiz do projeto:

```bash
./empacotar-hostinger.sh
```

O script exporta o banco de dados atualizado (já compatível com MariaDB e MySQL) e regenera todos os arquivos em `dist/`.
