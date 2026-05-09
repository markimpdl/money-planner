# Changelog

Todas as mudanças notáveis deste projeto serão documentadas aqui.

O formato segue o [Keep a Changelog](https://keepachangelog.com/pt-BR/1.1.0/) e o versionamento adere ao [Semantic Versioning](https://semver.org/lang/pt-BR/).

## [2.1.0] — 2026-05-09

### Adicionado

- **Auditoria** — nova página `Tools → Auditoria` (`/audit.php`) registrando toda inclusão, edição e exclusão feita pelo usuário em receitas, despesas, reservas, patrimônio, cripto, orçamentos, pessoas e perfil. Filtros por período (1/7/30 dias), tipo de ação e módulo. Cada linha permite abrir um modal com o "antes" e "depois" só dos campos que mudaram. Histórico mantido por 30 dias e purgado automaticamente por cron diário.
- **Desfazer (10s)** — após criar, editar ou excluir uma receita/despesa, um toast aparece no canto inferior direito com countdown e botão "Desfazer". Reverte a operação em transação, com janela de 10 segundos validada no servidor.
- **Marcar ações desfeitas no histórico** — quando você desfaz, a ação some da auditoria por padrão; um checkbox "Mostrar desfeitas" traz de volta com selo cinza "Desfeito" e texto riscado, preservando o rastro.
- **Cards do dashboard com breakdown por moeda** — abaixo do total convertido (ex.: 30.097,73 AED), um destaque menor mostra o detalhe na moeda original de cada lançamento (ex.: 5.000 BRL + 25.000 AED).
- **Dashboard contextual** — clicar nos cards de KPI (Receitas, Despesas, Saldo, Acumulado, Reservas, Cripto, Patrimônio, Total) troca o gráfico ao lado para o contexto correspondente (pizza, barras ou waterfall).
- **Receitas e despesas por pessoa no dashboard** — duas pizzas lado a lado mostrando como o mês se distribui entre os participantes.
- **Filtro de mês/ano em Receitas e Despesas** — substitui o antigo botão "exibir passadas", com escape "Ver tudo" para listagem sem filtro.
- **Despesas por categoria no dashboard** — card adicional com seletor de mês/ano (do primeiro lançamento até o mês atual).
- **Composição do patrimônio** — card de donut com Reservas, Cripto, Ativos e Saldo Acumulado, alinhado à fórmula usada nas projeções.
- **Exclusão definitiva de reservas, pessoas, ativos e lançamentos auto-gerados** — com confirmação clara sobre cascatas (movimentações, lançamentos vinculados, etc.).

### Corrigido

- Saldo acumulado no dashboard agora considera todo o histórico do usuário, não apenas o mês corrente.
- Gráfico do contexto "Saldo acumulado" usa waterfall (saldo anterior + mês atual = acumulado), em vez de repetir os números do mês.
- Toast de Desfazer agora aparece corretamente — antes ficava silencioso por carregar antes do Bootstrap JS.
- Validação da janela de 10s do Desfazer agora roda dentro do MySQL, eliminando descompassos de timezone entre PHP e o banco.
- Toast tem fundo branco sólido (não translúcido).
- Tradução do campo "Pessoa (nome)" no diff da auditoria.
- Outputs dinâmicos em moeda no dashboard agora passam por `e()` (segurança de output).

### Mudanças internas

- Documentação funcional (`doc/product/system_functional_documentation.md`) ganhou os módulos de Auditoria e Desfazer.
- Refatorações no dashboard para charts compactos lado a lado e Net Worth alinhado à fórmula das projeções.
- Script de deploy passou a permitir `scripts/cron/*` (mantendo `scripts/deploy/*` como local-only).

### Migrations a aplicar

```bash
mysql -u rumo_money -p rumo_money < database/migrations/015_audit_log.sql
mysql -u rumo_money -p rumo_money < database/migrations/016_audit_log_undone_at.sql
```

### Configuração operacional pós-deploy

- Adicionar cron diário em cPanel para purgar o `audit_log` (linha exata no header de `scripts/cron/purge-audit-log.php`):
  ```
  0 3 * * * /usr/local/bin/php /home/USER/public_html/scripts/cron/purge-audit-log.php >> /home/USER/logs/audit-purge.log 2>&1
  ```

---

## [2.0.0]

Versão base do Money Planner v2 (sem changelog histórico). Inclui dashboard, receitas, despesas, reservas (com rendimentos), cripto multi-ativo, patrimônio, projeções, extrato, orçamentos, consultor IA, autenticação com Remember Me, recuperação de senha, perfil de usuário, planos (Free/Premium), feature gates, conformidade LGPD, GA4 com opt-in/out e onboarding tour.
