# Product

<!-- impeccable:product-schema 1 -->

<!-- Escrito a partir do código, das traduções e das decisões já tomadas pelo Marco nas conversas de entrega. Itens marcados (inferido) ainda não foram confirmados por ele. -->

## Platform

web

O site é responsivo e instalável como PWA (manifest, service worker que guarda só o shell, página offline). Não existe app nativo.

## Users

- **Usuário principal:** família brasileira que mora fora do Brasil, hoje nos Emirados Árabes Unidos. Recebe e gasta em mais de uma moeda (dirham, real, dólar, euro, libra, rupia) e quer saber quanto entrou, quanto saiu e quanto sobrou no mês, somando tudo numa moeda só.
- **Quem lança:** um adulto da casa, muitas vezes pelo celular, logo depois de gastar. O Orto (o chat) existe para esse momento: "gastei 240 dirhams no Carrefour".
- **Quem acompanha:** o mesmo adulto ou o casal, no computador, olhando o painel, o extrato do mês, as projeções e as reservas.
- **Administrador:** o Marco, dono da plataforma, que usa o painel `/admin/` para contas, planos, cobrança e IA.
- **Estágio:** em teste com amigos em https://money.rumo.info, sem lançamento oficial.

## Product Purpose

Organizar as finanças da família em qualquer moeda, com o mínimo de digitação. Sucesso é a pessoa registrar o gasto em segundos (de preferência falando com o Orto) e, no fim do mês, confiar no número de "Sobrou" sem planilha.

## Positioning

- Multimoeda de verdade: todo valor é guardado na moeda original e convertido para a base AED pela cotação do dia. A tela mostra tudo na moeda que a pessoa escolher.
- Registro em linguagem natural pelo Orto, sempre com um cartão de confirmação antes de gravar e com botão de desfazer depois.
- Feito para a família: lançamentos ligados a cada pessoa da casa, com relatório por membro.

## Operating Context

- Lançamentos únicos ou recorrentes (a cada N meses ou semanas), com categoria, natureza fixa/variável e pessoa.
- Rotina mensal: extrato do mês com saldo corrido, orçamentos por categoria (só despesas variáveis), projeção dos próximos meses.
- Patrimônio: reservas com rendimento estimado (taxa fixa, CDI, SELIC, IPCA+), cripto, imóveis e bens.
- Dívidas a pagar e a receber, à parte do saldo, com parcelas, comprovantes e extrato para imprimir.
- Cotações vêm da ExchangeRate-API, CoinGecko e Banco Central. Os textos não falam em PTAX.

## Capabilities and Constraints

- **Planos:**
  - **Grátis:** painel, receitas, despesas, extrato, orçamentos, reservas, imóveis e bens, projeções de 12 meses e o Orto (limite diário de mensagens configurável no admin).
  - **Premium:** cripto, controle de dívidas, cadastro de membros da família, relatório por membro, exportação em PDF e CSV e projeções de 24 e 36 meses.
  - O que cada plano libera é editável no admin, sem publicar código.
- **Assinatura:** pelo Asaas, preço em reais.
  - No Brasil: Pix Automático ou cartão, com CPF.
  - Fora do Brasil: cartão internacional, sem CPF. A tela mostra uma conversão aproximada na moeda de exibição.
- **Idiomas:** português (padrão) e inglês. Toda string visível passa por `__t()`.
- **Tema:** claro, escuro ou do sistema, escolhido pela pessoa.
- **Técnica:** PHP 8.3 sem framework, MySQL 8, hospedagem cPanel com deploy por FTP. Sem build de front-end, sem framework de CSS, JavaScript puro. Chart.js só em gráficos.
- **Termos do produto:** Visão geral, Extrato, Receitas, Despesas, Orçamentos, Dívidas, Reservas, Cripto, Imóveis e bens, Projeções, Pessoas, Histórico, Cotações, Orto, Premium. No resumo do mês, "Entrou / Saiu / Sobrou".
- **Em aberto:** ainda não decidido se o Orto vai ganhar restrições no Grátis além do limite diário de mensagens.

## Brand Commitments

- **Nome:** OrtoFin (antes Money Planner). O assistente se chama **Orto**.
- **Marca:** wordmark e símbolo em `assets/brand/` (versões claro e escuro). O símbolo usa as cores dos Emirados.
- **Voz:** português do dia a dia, frases curtas, sem jargão financeiro quando existe palavra comum ("Entrou / Saiu / Sobrou", "Gastou? Fala. O Orto anota."). Fala com a pessoa, em segunda pessoa, sem exagero nem ponto de exclamação. Erros dizem o que aconteceu e o que fazer, sem detalhe técnico. (inferido das traduções em `lang/pt/`)
- **Textos para o usuário final** passam pelo humanizer antes de entrar (regra do Marco).

## Evidence on Hand

- Não há clientes pagantes, depoimentos, números de uso nem imprensa. Não inventar nenhum.
- A demonstração da landing usa valores de exemplo e diz isso na tela.
- Revisão de design de 2026-11-17 (nota 29/40) com as propostas priorizadas. Fica fora do repositório, no scratchpad da sessão.

## Product Principles

1. **Confirmar antes de gravar.** Nada que a IA entende vira lançamento sem um cartão de confirmação, e toda gravação pode ser desfeita.
2. **Um número em que dá para confiar.** O mesmo valor precisa bater em todas as telas: painel, extrato, projeção e Orto usam a mesma regra e a mesma moeda de exibição.
3. **Moeda original sempre visível.** A conversão ajuda a somar, mas o valor original nunca some.
4. **Pouca digitação.** O caminho mais curto (Orto, recorrência, valores pré-preenchidos) vem primeiro; formulários completos ficam para quem quer.
5. **Os dados são da família.** Isolamento por conta em toda consulta, comprovantes privados, cancelar a assinatura não apaga nada.

## Accessibility & Inclusion

- Foco visível em todo controle, link de "pular para o conteúdo", `aria-current` na navegação, tabelas que viram lista no celular.
- Cor nunca é o único sinal: situação e valores negativos também vêm em texto. (inferido do código atual)
