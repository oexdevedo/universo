# Guia de Implementação — API de Integração Tutu ↔ HumHub

Este documento acompanha a especificação [openapi-tutu-integration.yaml](./openapi-tutu-integration.yaml) e descreve o contrato técnico mínimo que o backend do **Tutu** precisa expor para sincronizar usuários, **Conta Pessoal** e **Conta Empreendedor** com o HumHub.

---

## 1. Visão Geral da Arquitetura

A integração opera em três fluxos complementares (todos **server-to-server**):

1. **Pull (Sincronização sob demanda / agendada):** o HumHub consulta `GET /users?updated_since=...` para importar usuários novos e atualizar contas pessoais/empreendedor.
2. **Push (Webhooks em tempo real):** o Tutu dispara `POST /tutu/webhook` no HumHub quando um usuário é criado, atualizado, desativado ou ativa a Conta Empreendedor.
3. **SSO (Opcional — Login Único):** o usuário clica em *"Abrir Comunidade"* no Tutu, que gera um `code` temporário (60s, uso único) e redireciona para `/tutu/sso?code=...`; o HumHub troca esse `code` em `POST /sso/exchange` e inicia a sessão automaticamente.

---

## 2. Autenticação e Segurança

### 2.1 Chamadas HumHub → Tutu
- Todas as rotas sob `/api/v1/integrations/humhub/*` exigem:
  ```http
  Authorization: Bearer <TUTU_API_TOKEN>
  Accept: application/json
  ```
- O token deve ter escopo restrito **somente leitura** dos dados de perfil/conta descritos no OpenAPI e de troca de código SSO.

### 2.2 Webhooks Tutu → HumHub (`POST /tutu/webhook`)
Cada requisição enviada pelo Tutu deve incluir:
- `X-Tutu-Timestamp`: timestamp Unix em segundos (ex.: `1795810000`)
- `X-Tutu-Signature`: `sha256=<hex>` calculado sobre `"{timestamp}.{raw_json_body}"`

Exemplo de geração da assinatura (Node.js / PHP):

```js
// Node.js (lado Tutu)
const crypto = require('crypto');
const timestamp = Math.floor(Date.now() / 1000).toString();
const rawBody = JSON.stringify(payload);
const sig = crypto
  .createHmac('sha256', process.env.HUMHUB_WEBHOOK_SECRET)
  .update(`${timestamp}.${rawBody}`)
  .digest('hex');

// Headers:
// X-Tutu-Timestamp: timestamp
// X-Tutu-Signature: `sha256=${sig}`
```

```php
// PHP (validação no HumHub)
$expected = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
$isValid = hash_equals($expected, $receivedSignature);
```

- O HumHub rejeita eventos com diferença superior a **300 segundos** (proteção contra replay) e ignora `event_id` já processados (idempotência).

---

## 3. Mapeamento de Dados no HumHub

| Origem no Tutu | Destino no HumHub | Uso prático |
|---|---|---|
| `id` | `tutu_account.tutu_user_id` | Chave imutável de vínculo (não depender apenas do e-mail) |
| `name`, `first_name`, `last_name`, `email` | `user` + `profile` | Criação/atualização do usuário e perfil |
| `status` (`inactive`/`blocked`) | `user.status` | Desabilita acesso automaticamente se bloqueado no Tutu |
| `account_types` (`personal`, `business`) | `tutu_account.has_personal`, `has_business` + Grupos | Separa permissões/grupos entre Conta Pessoal e Conta Empreendedor |
| `personal_account.*` | `tutu_account.personal_json` | Exibição do plano/status pessoal no perfil/painel |
| `business_account.trade_name`, `logo_url`, `bio`, `whatsapp`, `instagram`, `website` | `tutu_account.business_json` | Preenchimento automático em **Landing Pages** (`/landing`) e **Links & QR Code** (`/links`) |
| `business_account.payment_links[]` | `tutu_account.business_json` | Lista pronta de links de pagamento/checkout para inserir em 1 clique nas Landing Pages e QR Codes |

---

## 4. Boas Práticas de LGPD e Escopo Mínimo

- **Nunca trafegar** nesta integração: senhas, extratos bancários, saldos, números de cartão, tokens bancários ou CPF/CNPJ completos sem necessidade (use `document_masked` quando for apenas exibição).
- Em `payment_links`, enviar apenas URLs públicas de checkout criadas pelo próprio empreendedor.
- Usar sempre HTTPS em produção e rotacionar `TUTU_API_TOKEN` e `TUTU_WEBHOOK_SECRET` periodicamente.

---

## 5. Checklist de Homologação para o Time do Tutu

- [ ] Expor `GET /api/v1/integrations/humhub/health` validando `Authorization: Bearer`.
- [ ] Expor `GET /api/v1/integrations/humhub/users` com paginação e filtro `updated_since`.
- [ ] Expor `GET /api/v1/integrations/humhub/users/{tutuUserId}` retornando `personal_account` e `business_account`.
- [ ] *(Opcional)* Expor `POST /api/v1/integrations/humhub/sso/exchange` com códigos de uso único (TTL 60s).
- [ ] *(Opcional)* Configurar disparo de webhook assinado para `POST https://<dominio-humhub>/tutu/webhook`.
- [ ] Importar `openapi-tutu-integration.yaml` no Swagger/Postman e validar os schemas de resposta.
