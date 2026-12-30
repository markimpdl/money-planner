# Histórico mês a mês (`/history`)

Aprovado por Marco em 2026-12-29.

**Objetivo:** ver receitas, despesas, saldo e acumulado de cada mês, do primeiro lançamento até hoje.

- Começa no mês do lançamento mais antigo (receita ou despesa). Mês sem movimento aparece zerado.
- O mês corrente conta só até hoje; lançamentos futuros não entram.
- Só lançamentos cadastrados: sem orçamento e sem patrimônio (o app não guarda o valor antigo de bens e cripto).
- Conversão pela cotação de hoje, como no Extrato, com aviso na tela.
- Tabela do mês mais recente para o mais antigo; gráfico da esquerda para a direita. Cada mês abre o Extrato.
- Filtro por ano (`?year=`): o acumulado continua desde o início, com o saldo anterior em linha própria.
- Todos os planos. O antigo "Histórico" (`/audit`) passa a se chamar "Alterações".

**Abordagem:** rota própria + `ProjectionService::history()`, com a mesma regra de recorrência. Descartadas: aba em Projeções (não seria um item de menu) e adaptar `generate()` (mistura orçamento e patrimônio).
