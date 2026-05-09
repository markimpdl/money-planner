# Spec — Resiliência de modelos LLM (fallback + observabilidade)

**Status:** ⏸️ Rascunho — a refinar antes de quebrar em stories
**Módulo pai:** OpenRouter integration · `services/OpenRouterService.php`
**Dependência de:** [Consultant Actions](./consultant_actions.md) — esta spec viabiliza a resiliência daquela
**Depende de:** Épico Admin (ADM-01, ADM-02) — precisa de `is_admin` e `require_admin()`
**Data:** 2026-04-21

---

## Problema

Hoje o `OpenRouterService` usa **um único modelo** configurado via `OPENROUTER_MODEL` no `.env`. Se esse modelo:

- Cair (HTTP 5xx recorrente)
- Estourar rate limit (HTTP 429)
- Sair do catálogo gratuito (HTTP 404 / 400)
- Retornar resposta quebrada (JSON inválido)

… o Consultor IA **fica totalmente indisponível** até o admin trocar manualmente o `.env` e fazer novo deploy. Pra uma feature voltada ao usuário final (Consultor chat + actions), isso é inaceitável.

Quando a v2 da Consultor Actions subir (criação de despesas via chat), o problema piora: ações são inerentemente mais sensíveis à qualidade do modelo que conversas livres.

---

## Proposta

Migrar de "1 modelo fixo" pra uma **lista ordenada de modelos** gerenciada no painel admin, com:

- Tentativa em ordem de prioridade, fallback automático em caso de erro
- Registro de cada falha no banco com contador diário
- Dashboard admin mostrando status de cada modelo (online/erros hoje/última verificação)
- Teste de conexão sob demanda (ao cadastrar + botão "testar")
- Teste automático ao abrir o painel admin (status atualizado na abertura)
- Cronjob diário resetando contador de "erros hoje"
- Alerta visual no dashboard admin quando **todos** os modelos falham simultaneamente
- Alerta por e-mail pro administrador quando todos os modelos falham

---

## Data model

### Tabela `llm_configs`

Modelos cadastrados pelo admin, ordenados por `priority ASC`.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | INT UNSIGNED AUTO_INCREMENT | PK |
| `provider` | VARCHAR(50) NOT NULL DEFAULT 'openrouter' | Prepara pra outros providers no futuro |
| `model` | VARCHAR(120) NOT NULL | Ex.: `google/gemma-4-31b-it:free` |
| `priority` | INT UNSIGNED NOT NULL DEFAULT 100 | Menor = tentado primeiro |
| `error_limit` | INT UNSIGNED NOT NULL DEFAULT 10 | Quando `errors_today` atinge isso, modelo é marcado "em fallback" e pulado |
| `active` | TINYINT(1) NOT NULL DEFAULT 1 | Permite desativar sem deletar |
| `errors_today` | INT UNSIGNED NOT NULL DEFAULT 0 | Reset diário via cron |
| `errors_total` | INT UNSIGNED NOT NULL DEFAULT 0 | Histórico cumulativo |
| `last_status_code` | INT NULL | Último código HTTP retornado (200 = ok, 4xx/5xx = erro) |
| `last_tested_at` | DATETIME NULL | Quando foi o último teste de conexão |
| `created_at` | DATETIME DEFAULT CURRENT_TIMESTAMP | |
| `updated_at` | DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP | |

**Índices:** `UNIQUE(provider, model)`, `INDEX(active, priority)`.

### Tabela `llm_error_log`

Uma linha por falha de chamada.

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `llm_config_id` | INT UNSIGNED NOT NULL | FK → `llm_configs(id)` ON DELETE CASCADE |
| `feature` | VARCHAR(30) NOT NULL | `consultant_chat`, `consultant_actions`, etc. |
| `status_code` | INT NOT NULL DEFAULT 0 | 0 = erro de rede / timeout |
| `error_detail` | TEXT NULL | Truncado a 1000 chars |
| `created_at` | DATETIME DEFAULT CURRENT_TIMESTAMP | |

**Índices:** `INDEX(llm_config_id)`, `INDEX(created_at)`.

**Retenção:** cronjob apaga registros com mais de 30 dias (barato e evita crescimento descontrolado).

### Tabela `llm_alerts_sent`

Rate-limit dos alertas por e-mail (1/hora por feature pra não spam).

| Coluna | Tipo | Observação |
|---|---|---|
| `id` | BIGINT UNSIGNED AUTO_INCREMENT | PK |
| `feature` | VARCHAR(30) NOT NULL | `consultant_chat`, etc. |
| `sent_at` | DATETIME DEFAULT CURRENT_TIMESTAMP | |

**Índices:** `INDEX(feature, sent_at)`.

---

## Fluxo de chamada

```
OpenRouterService::ask(systemPrompt, userContent, feature)
│
├─ SELECT FROM llm_configs
│  WHERE active = 1 AND errors_today < error_limit
│  ORDER BY priority ASC
│
├─ Pra cada modelo:
│  │
│  ├─ Tenta chamada via cURL (timeout 30s)
│  │
│  ├─ Sucesso (HTTP 200)
│  │   └─ Retorna conteúdo
│  │
│  └─ Falha (4xx/5xx/network)
│      ├─ INSERT INTO llm_error_log
│      ├─ UPDATE llm_configs SET errors_today++, errors_total++, last_status_code=X
│      └─ Tenta próximo modelo
│
├─ Todos falharam
│   ├─ Verifica se já foi enviado alerta de email pra essa feature na última hora
│   │   Se NÃO: envia email + registra em llm_alerts_sent
│   └─ Lança RuntimeException('service_unavailable') com HTTP code 503
│
└─ Caller (ConsultantController) captura 503 e exibe mensagem amigável
```

---

## UI no painel admin (`/admin/llm`)

### Listagem

- Tabela DataTables com colunas: Modelo, Provider, Prioridade, Ativo, Status último teste, Erros hoje, Erros totais, Ações
- Badge de status:
  - 🟢 Verde: `errors_today = 0` e `last_status_code = 200`
  - 🟡 Amarelo: `errors_today > 0 && errors_today < error_limit`
  - 🔴 Vermelho: `errors_today >= error_limit` (em fallback)
  - ⚫ Cinza: inativo
- Ações por linha: Editar, Testar agora, Subir/descer prioridade, Ativar/desativar
- Botão global "Testar todos agora"

### Formulário criar/editar

- Campos: `provider` (dropdown, só `openrouter` inicialmente), `model` (string livre — usuário cola o slug da OpenRouter), `priority` (número), `error_limit` (número, default 10), `active` (toggle)
- Botão "Testar conexão" antes de salvar — envia prompt dummy e mostra status code + tempo de resposta
- Bloqueia salvar se nome do modelo estiver vazio ou formato inválido

### Teste de conexão

- Botão "Testar" (ícone de raio) em cada linha da listagem — POST síncrono com CSRF
- Ao submeter, chama `OpenRouter::probe($model)`, atualiza `last_status_code` + `last_tested_at`, grava flash message ("OK — HTTP 200" / "Falhou — HTTP 503" / "Falha de rede") e redireciona
- Sem auto-teste ao abrir o painel — a listagem mostra o `last_tested_at` salvo com timestamp relativo ("há 3h"). Admin testa quando quiser.

### Alerta visual no dashboard admin

- Card vermelho no topo de `/admin/dashboard` **apenas quando**: todos os modelos ativos têm `errors_today >= error_limit` OU todos falharam no último teste
- Mensagem: "⚠️ Consultor IA em manutenção: todos os modelos configurados falharam. Verifique `/admin/llm`."

---

## Cronjob diário

Script `cron/reset_llm_errors_daily.php` (chamado pelo cron da hospedagem 1x por dia, tipo 00:05):

```php
UPDATE llm_configs SET errors_today = 0;
DELETE FROM llm_error_log WHERE created_at < NOW() - INTERVAL 30 DAY;
DELETE FROM llm_alerts_sent WHERE sent_at < NOW() - INTERVAL 7 DAY;
```

Instrução no admin panel mostra o comando de cron pra configurar no cPanel/Plesk:

```
5 0 * * * php /home/rumo_money/public_html/cron/reset_llm_errors_daily.php
```

---

## E-mail de alerta

Quando todos os modelos falharem, dispara e-mail via PHPMailer (infra já existente em `services/MailService.php`) pra endereço configurado em `.env`:

```
ALERT_EMAIL=marco@exemplo.com
```

Assunto: `[Money Planner] Alerta: Consultor IA indisponível`

Corpo inclui:
- Feature afetada
- Horário
- Último erro de cada modelo (pegando da `llm_error_log`)
- Link pro `/admin/llm`

**Rate limit:** máximo 1 e-mail por feature por hora (tabela `llm_alerts_sent`).

---

## Migração

Migration numerada em `database/migrations/NNN_llm_resilience.sql`:

1. Cria as 3 tabelas
2. **Seed**: cria um primeiro modelo a partir do `OPENROUTER_MODEL` atual do `.env`, com prioridade 10 — preserva comportamento existente
3. Adiciona `ALERT_EMAIL` em `.env.example`

**Atenção:** após migration, o valor de `OPENROUTER_MODEL` no `.env` **deixa de ser lido** — o `.env` mantém só `OPENROUTER_API_KEY`. Modelos passam a vir 100% do banco via admin.

---

## Impacto em código existente

- `services/OpenRouterService.php` — refatoração grande: método `ask()` passa a iterar `llm_configs`, logar falhas, tentar fallback. Interface pública (`ask(systemPrompt, userContent, feature)`) mantém retrocompatibilidade.
- `services/ConsultantDataService.php` — sem mudança
- `controllers/ConsultantController.php` — trata nova exceção `service_unavailable` com mensagem amigável i18n
- `services/MailService.php` — adiciona método `sendAdminAlert(subject, body)` que usa `ALERT_EMAIL` do `.env`
- `controllers/AdminController.php` (novo ou existente de ADM-03) — ganha seção LLM

---

## Dependências e ordem sugerida

Esta épica **depende** de:

1. **ADM-01** — coluna `is_admin` em users + script de promoção
2. **ADM-02** — middleware `require_admin()` + entry `/admin`
3. (não depende de ADM-03 — o dashboard admin pode ficar para depois, mas faz sentido fazer juntos)

**Ordem sugerida no backlog:**

1. ADM-01 (is_admin + script)
2. ADM-02 (middleware + /admin entry)
3. LLM-01 a LLM-06 (este épico) — ver breakdown abaixo
4. ADM-03 (admin dashboard geral, incorpora card do status LLM)
5. **Só depois** começar Consultant Actions (INFRA-01 etc.)

---

## Stories potenciais (pra futuro breakdown)

- **LLM-01** — Migration: `llm_configs`, `llm_error_log`, `llm_alerts_sent` + seed do modelo atual
- **LLM-02** — `OpenRouter::probe()` (side-effect-free) + refactor `OpenRouterService::ask` pra iterar `llm_configs` com fallback e timeouts escalonados (30s/20s/10s)
- **LLM-03** — Registro de erros + incremento de `errors_today` + truncamento em `llm_error_log`
- **LLM-04** — Admin UI: listagem `/admin/llm` com DataTables + badges de status (derivado de `active`/`errors_today`/`last_status_code`)
- **LLM-05** — Admin UI: formulário criar/editar + botão "Testar conexão" (POST síncrono) + ação "Testar" por linha na listagem
- **LLM-06** — Alerta visual no admin dashboard + e-mail com rate limit (1/hora/feature) + cenário "todos tentados falharam" vs "nenhum tentado"
- **LLM-07** — Cronjob de reset diário + retenção de logs + doc pro admin configurar

Estimativa bruta: ~1-2 P, 4-5 M — épico de médio porte. Uma sessão focada por story.

---

## Decisões fechadas (2026-04-21)

- **Timeout escalonado:** 1º modelo `30s`, 2º `20s`, 3º em diante `10s`. Motivo: primeira tentativa tem mais paciência (modelo preferido), demais são fallback e podem ser mais agressivas. Worst case com 3 modelos ativos = 60s — dentro do limite de web request típico.
- **Prompt de teste (probe):** `system: "ping"`, `user: "ping"`, `max_tokens: 5`. Barato, rápido, funciona em qualquer modelo. Sem `json_mode`.
- **Providers:** só **OpenRouter** por ora. O campo `provider` fica na tabela por design (migrations abrem a porta pra multi-provider depois sem schema change), mas o `OpenRouterService::ask` não precisa tratar múltiplos providers em v1.

## Detalhes de implementação (tirados do projeto de referência `binance/painelweb`)

### 1. Método `probe` separado do `ask` — sem efeitos colaterais

O teste de conexão **não** incrementa `errors_today`, **não** escreve em `llm_error_log`. Só retorna o status HTTP. Quem atualiza `last_status_code` e `last_tested_at` é o caller (o controller admin).

```php
/**
 * Teste pontual sem efeitos em llm_error_log/counters.
 * Retorna o status HTTP (200 em sucesso, 0 em falha de rede / API key ausente).
 */
public static function probe(string $model): int
{
    $apiKey = getenv('OPENROUTER_API_KEY');
    if (!$apiKey) {
        return 0;
    }

    try {
        self::callModel($model, $apiKey, 'ping', 'ping', ['max_tokens' => 5]);
        return 200;
    } catch (Throwable $e) {
        return (int) $e->getCode();
    }
}
```

**Por que separar:** permite rodar teste manual quantas vezes quiser sem "queimar" o error_limit do dia. E mantém `ask()` focado só no fluxo produtivo.

### 2. Lógica de teste no admin

No controller admin (ação `test`):

```php
$status = OpenRouter::probe($model);
$pdo->prepare(
    'UPDATE llm_configs SET last_status_code = ?, last_tested_at = NOW() WHERE id = ?'
)->execute([$status, $id]);

// Flash message conforme resultado
if ($status === 0) flash('warning', 'Falha de rede ou API key ausente.');
elseif ($status >= 200 && $status < 300) flash('success', "Teste OK — HTTP $status.");
else flash('danger', "Teste falhou — HTTP $status.");
```

### 3. Badge de status derivado

Função pura que traduz o estado do modelo em badge Bootstrap:

```php
$computeStatus = function(array $row): array {
    if (!$row['active'])                                           return ['color' => 'secondary', 'label' => 'Inativo'];
    if ($row['errors_today'] >= $row['error_limit'])               return ['color' => 'danger',    'label' => 'Bloqueado'];
    if ($row['last_tested_at'] === null)                           return ['color' => 'warning',   'label' => 'Não testado'];
    $code = (int) $row['last_status_code'];
    if ($code >= 200 && $code < 300)                               return ['color' => 'success',   'label' => "OK ($code)"];
    return ['color' => 'danger', 'label' => "Falhou ($code)"];
};
```

### 4. Alerta por e-mail com distinção de cenário

Quando todos falham, o e-mail deve **diferenciar**:

- **Cenário A:** nenhum modelo foi tentado (todos exauriram `error_limit`) — "reset de contadores ou desbloqueio manual necessário"
- **Cenário B:** modelos foram tentados e todos falharam — "problema real com os modelos; verificar provider"

```php
$scenario = $anyTried
    ? 'Todos os modelos tentados falharam'
    : 'Nenhum modelo ativo disponível (todos atingiram error_limit)';
```

### 5. Teste de conexão — POST síncrono por linha (padrão binance/painelweb)

**Decisão:** mesma abordagem do projeto de referência.

- **Sem auto-teste** ao abrir o painel — a página carrega instantaneamente mostrando `last_tested_at` e `last_status_code` salvos
- Cada linha tem um botão "Testar" que faz **POST síncrono** com CSRF
- O handler chama `OpenRouter::probe($model)`, atualiza `last_status_code` + `last_tested_at` no banco, grava flash message com o resultado e redireciona de volta pra listagem
- Ao **criar/editar** modelo, botão "Testar conexão" no formulário antes de salvar

**Vantagens:**

- Código muito mais simples (sem JS além do DataTables)
- Comportamento idêntico ao que você já validou no projeto binance
- Admin tem controle explícito — testa quando quiser
- Sem risco de estourar timeout do Apache em testes paralelos

**Se no futuro a lista de modelos crescer e clicar 1 a 1 virar chato**, dá pra adicionar um botão "Testar todos agora" que itera sequencialmente no backend e redireciona ao final — sem precisar de AJAX.

---

## Status

- [x] Rascunho inicial
- [x] Todas as decisões fechadas (seguindo padrão do projeto `binance/painelweb`)
- [ ] Revisado pelo PO nesta versão
- [ ] Aprovado para story breakdown
