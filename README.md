# Universo — Plataforma Integrada (HumHub + Tema Modern)

Repositório oficial: `https://github.com/oexdevedo/universo.git`

## Módulos incluídos
- **Sites da Empresa** (`/sites` e `/site/<slug>`): Sites Externos, Intranet Interna, definição como Home, 3 templates visuais prontos e **Formulários de Captura de Leads → CRM** (`/form/<slug>`).
- **CRM** (`/crm`): Pipeline Kanban, gestão de clientes, timeline de interações e recebimento automático de leads dos formulários de Sites.
- **Chat** (`/chat`): Chat Interno + WhatsApp (Chatwoot), anexos do computador/Drive/URL externa e aba dinâmica **Suporte Humano**.
- **E-mail** (`/email`): Cliente Webmail multi-contas com IMAP/SMTP nativo (Hostinger, Gmail, Outlook, Apple iCloud, Yahoo, Zoho, Locaweb, UOL e personalizado) com senhas criptografadas.
- **Drive / Arquivos** (`/drive`): Compartilhamento de arquivos entre equipe e biblioteca de mídia integrada a Cursos, Sites, Chat e E-mail.
- **Cursos / LMS** (`/lms`): Interface estilo Studio com aulas em vídeo (upload direto, YouTube/Vimeo/Drive), módulos e quizzes.
- **Agenda** (`/calendar`), **Tarefas / Kanban** (`/tasks`), **Blog** (`/blog`), **Landing Pages** (`/landing`) e **Agregador de Links & QR Code** (`/links`).

---

## Deploy na Hostinger via Git

### Opção 1 — Hostinger hPanel (Hospedagem Compartilhada / Cloud) com Git
1. No **hPanel → Avançado → Configuração PHP**, selecione **PHP 8.3** (ou 8.2) e habilite `pdo_mysql`, `gd`, `intl`, `zip`, `exif`, `mbstring`, `openssl`, `curl`, `fileinfo`.
2. Em **hPanel → Bancos de Dados → Gerenciamento**, crie um banco MySQL/MariaDB e importe `database/humhub.sql` pelo phpMyAdmin.
3. Ainda no phpMyAdmin (aba **SQL**), atualize o domínio base:
   ```sql
   UPDATE setting SET value = 'https://seudominio.com.br' WHERE module_id = 'base' AND name = 'baseUrl';
   ```
4. Em **hPanel → Avançado → GIT**:
   - Repositório: `https://github.com/oexdevedo/universo.git`
   - Branch: `main`
   - Diretório de instalação: deixe em branco (instala direto em `public_html/`; o `.htaccess` na raiz já roteia automaticamente para `app/`).
   - Clique em **Criar** e depois em **Implementar (Deploy)**.
5. No **Gerenciador de Arquivos**, crie `public_html/app/.env` copiando `deploy-hostinger/.env.hostinger` e preencha os 3 dados do banco de dados (`DB__DSN`, `DB__USERNAME`, `DB__PASSWORD`) + uma chave aleatória em `COOKIE_VALIDATION_KEY`.
6. Em **hPanel → Avançado → Cron Jobs**, configure `queue/run` e `cron/run` a cada minuto (detalhes em `dist/GUIA-DEPLOY-HOSTINGER.md`).

### Opção 2 — Hostinger VPS (Docker + HTTPS automático)
```bash
git clone https://github.com/oexdevedo/universo.git /opt/universo
cd /opt/universo
cp .env.vps.example .env
nano .env        # configure APP_DOMAIN, MYSQL_PASSWORD, MYSQL_ROOT_PASSWORD e COOKIE_VALIDATION_KEY
./deploy-vps.sh
```

> **Observação de segurança:** por segurança, o token da API do Chatwoot foi removido do `database/humhub.sql` versionado no Git. Após o deploy, informe o token novamente em **Chat → Configurar WhatsApp** (`/chat/chatwoot`), e altere a senha padrão do usuário `admin`.
