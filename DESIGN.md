---
name: OrtoFin
description: Finanças da família, em qualquer moeda
colors:
  accent: "#00773a"
  accent-hover: "#005f2e"
  accent-soft: "#e2f3e8"
  on-accent: "#ffffff"
  bad: "#c8102e"
  bad-soft: "#fde8eb"
  warn: "#8a5a00"
  ink: "#0f1412"
  ink2: "#2c3631"
  muted: "#55615b"
  ground: "#e8edea"
  bg: "#ffffff"
  card: "#ffffff"
  surface: "#f3f5f4"
  head: "#f4f7f5"
  soft: "#e6ece8"
  hover: "#e6ece8"
  line: "#e1e7e3"
  border: "#c9d3cd"
  dot: "#b7c0bb"
  bar: "#0f1412"
  inv-bg: "#0f1412"
  inv-ink: "#ffffff"
  dark-accent: "#2fbf6b"
  dark-accent-hover: "#4fd486"
  dark-accent-soft: "#143524"
  dark-on-accent: "#06130b"
  dark-bad: "#ff7a7a"
  dark-bad-soft: "#3a1a1d"
  dark-warn: "#f0c062"
  dark-ink: "#eef2ef"
  dark-ink2: "#c6cfca"
  dark-muted: "#98a69e"
  dark-ground: "#0a0e0c"
  dark-bg: "#0d1210"
  dark-card: "#151c18"
  dark-surface: "#18201b"
  dark-head: "#1a221d"
  dark-soft: "#212b25"
  dark-hover: "#26312a"
  dark-line: "#232d27"
  dark-border: "#33413a"
  dark-dot: "#4a564f"
typography:
  display:
    fontFamily: "Hanken Grotesk, system-ui, -apple-system, Segoe UI, sans-serif"
    fontSize: "clamp(44px, 6vw, 92px)"
    fontWeight: 300
    lineHeight: 1.02
    letterSpacing: "-0.035em"
  headline:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "26px"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.015em"
  metric:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "24px"
    fontWeight: 700
    letterSpacing: "-0.01em"
    fontFeature: "tnum"
  title:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "16px"
    fontWeight: 700
    lineHeight: 1.25
  lead:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.45
  body:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "14px"
    fontWeight: 400
    lineHeight: 1.45
  small:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "13px"
    fontWeight: 400
    lineHeight: 1.35
  label:
    fontFamily: "Hanken Grotesk, system-ui, sans-serif"
    fontSize: "12px"
    fontWeight: 600
    letterSpacing: "0.04em"
rounded:
  bar: "3px"
  control: "6px"
  panel: "8px"
  card: "10px"
  chip: "16px"
  round: "50%"
spacing:
  xs: "4px"
  sm: "8px"
  md: "12px"
  lg: "16px"
  xl: "20px"
  2xl: "24px"
  3xl: "32px"
  page-bottom: "64px"
components:
  button-primary:
    backgroundColor: "{colors.accent}"
    textColor: "{colors.on-accent}"
    rounded: "{rounded.control}"
    height: "36px"
    padding: "0 14px"
  button-primary-hover:
    backgroundColor: "{colors.accent-hover}"
  button-secondary:
    backgroundColor: "{colors.card}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    height: "36px"
    padding: "0 14px"
  button-outline:
    backgroundColor: "transparent"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    height: "36px"
    padding: "0 14px"
  button-selected:
    backgroundColor: "{colors.inv-bg}"
    textColor: "{colors.inv-ink}"
  input:
    backgroundColor: "{colors.card}"
    textColor: "{colors.ink}"
    rounded: "{rounded.control}"
    height: "40px"
    padding: "0 10px"
  card:
    backgroundColor: "{colors.card}"
    rounded: "{rounded.card}"
    padding: "20px 24px"
  nav-item:
    textColor: "{colors.ink2}"
    rounded: "{rounded.control}"
    height: "36px"
    padding: "0 10px"
  nav-item-active:
    backgroundColor: "{colors.accent-soft}"
    textColor: "{colors.ink}"
  chip:
    backgroundColor: "{colors.card}"
    textColor: "{colors.ink}"
    rounded: "{rounded.chip}"
    height: "32px"
    padding: "4px 12px"
  table-header:
    backgroundColor: "{colors.head}"
    textColor: "{colors.muted}"
    typography: "{typography.label}"
    padding: "9px 12px"
  toast:
    backgroundColor: "{colors.inv-bg}"
    textColor: "{colors.inv-ink}"
    rounded: "{rounded.panel}"
    padding: "12px 16px"
---

# Design System: OrtoFin

<!-- Documenta o sistema como ele está implementado em assets/css/ortofin.css e assets/css/pages/*.css (novembro de 2026). Não define direção nova. Fonte da verdade: o CSS; se divergir deste arquivo, corrija este arquivo. -->

## Overview

**Creative North Star: "O livro-caixa da família"**

O OrtoFin é uma ferramenta de operação: a pessoa abre para lançar um gasto ou conferir quanto sobrou, e fecha. O visual segue um livro-caixa bem cuidado. Fundo verde-acinzentado bem claro, cartões brancos com sombra leve, números alinhados em algarismos tabulares e um único verde de destaque, que marca ação e dinheiro que entrou. O vermelho é reservado para o que pede atenção.

A densidade é de painel de controle: muitos números por tela, organizados em cartões, faixas de KPI e tabelas listradas. O tema escuro troca a família inteira de tokens. Não existem gradientes (a única exceção técnica é o divisor da barra lateral, um `linear-gradient` de cores sólidas) nem imagens decorativas no app. A personalidade fica nos detalhes: o traço verde nos títulos de cartão, a frase-resumo no cabeçalho de cada tela ("Entrou X e saiu Y no mês"), a pílula verde do botão "Registrar com o Orto".

A área pública (landing, login, checkout) usa o mesmo sistema, com uma diferença: os títulos grandes em peso 300 (estilo display) e fundo branco puro em vez do fundo do app.

**Key Characteristics:**
- Um acento só (verde `accent`), usado em ação primária, item ativo, valores positivos e foco.
- Cartões brancos sobre fundo `ground`, com borda fina e sombra curta.
- Números sempre tabulares; valores à direita nas tabelas.
- Tabelas que viram lista de duas colunas no celular.
- Tema claro e escuro completos, com escolha da pessoa ou do sistema.
- Hanken Grotesk em todo o app, de 12px (rótulos) a 26px (título da tela).

## Colors

Paleta neutra verde-acinzentada com um verde de destaque e um vermelho de alerta. As cores são variáveis CSS em `:root` / `.t-light` e `.t-dark`, aplicadas por classe no `<html>`. Os valores do frontmatter sem prefixo são do tema claro; os com prefixo `dark-` são do escuro.

### Primary
- **Verde Orto** (`accent`; escuro `dark-accent`): botão primário, item ativo do menu (no fundo `accent-soft`), traço dos títulos de cartão, links, valores que entraram (`.pos`), contorno de foco, barra de progresso positiva. No hover, `accent-hover`.
- **Verde Orto suave** (`accent-soft`): fundo do item ativo do menu e de selos de situação "em dia".

### Secondary
- **Vermelho de alerta** (`bad`; fundo `bad-soft`): valores negativos (`.neg`), erros de formulário, botão destrutivo (`.bdanger`, só o texto fica vermelho), parcela atrasada, flash de erro.
- **Âmbar de aviso** (`warn`): borda do flash de aviso e cor de cripto no gráfico de composição do patrimônio. Uso raro.

### Neutral
- **Tinta** (`ink`): texto principal, linha de total das tabelas (borda 2px), fundo invertido (`inv-bg`) de toasts e de botões selecionados.
- **Tinta 2** (`ink2`): texto dos itens do menu.
- **Cinza-verde** (`muted`): textos de apoio, rótulos, cabeçalho de tabela, hints.
- **Chão** (`ground`): fundo da área logada, atrás dos cartões.
- **Papel** (`card`, `bg`): cartões, barra lateral, campos; `bg` é o fundo das páginas públicas.
- **Superfícies** (`surface`, `head`, `soft`, `hover`): faixa de pré-visualização, linha par e cabeçalho de tabela, fundo de aviso (`.notice`) e trilho de barras, hover de linhas e botões.
- **Linhas** (`line`, `border`, `dot`): divisórias e borda de cartão; borda de botões secundários e campos; trilho do interruptor desligado.

### Named Rules
**A regra do verde único.** O verde é o único acento do app. Ação primária, "entrou" e "ativo" usam a mesma cor. Não se cria outro acento por tela.

**A regra do vermelho que avisa.** Vermelho significa negativo, erro ou atraso. Ele não serve para decorar categorias nem para marcar "gasto" comum. Hoje isso é descumprido nas barras de categoria do painel (ver Known gaps).

**A regra do texto junto da cor.** Situação nunca é só cor: o selo diz "Atrasada", o valor negativo leva o sinal "−".

## Typography

**Fonte:** Hanken Grotesk (Google Fonts, pesos 300 a 700), com `system-ui, -apple-system, 'Segoe UI', sans-serif` de reserva. Uma família só no produto inteiro.

**Caráter:** grotesca neutra e legível em tamanho pequeno. Os números ganham peso 600–700 e algarismos tabulares (`font-variant-numeric: tabular-nums`, classe `.num`) para que colunas de valores alinhem.

### Hierarchy
- **Display** (300, `clamp(44px, 6vw, 92px)` na landing; `clamp(36px, 3.6vw, 52px)` no checkout; 32px/400 no login): só na área pública, títulos de abertura.
- **Headline** (700, 26px, -0.015em): título da tela (`.ph h1`), um por página.
- **Metric** (700, 24px, tabular): valor dos KPIs (`.kpis .v`). Em telas específicas aparece em 22px (cartões de reserva, KPIs de dívidas).
- **Title** (700, 16px): título de cartão (`.card h2`), sempre com o traço verde à esquerda.
- **Lead** (400, 15px): frase-resumo abaixo do título da tela (`.ph .lead`), com o número principal em negrito.
- **Body** (400, 14px, line-height 1.45): texto corrido, células de tabela, botões, campos.
- **Small** (400, 13px): hints de formulário, subtítulos de célula (`.sub`), metadados, rodapés.
- **Label** (600, 12px, 0.04em, MAIÚSCULAS): rótulo de KPI (`.kpis .k`) e cabeçalho de tabela (`.tbl th`). Rótulo de grupo do menu usa 12px/600 sem maiúsculas.

### Named Rules
**A regra do número tabular.** Todo valor monetário, contagem ou data em coluna usa algarismos tabulares e alinhamento à direita.

**A regra da caixa de frase.** Títulos e botões em caixa de frase ("Nova dívida", "Registrar pagamento"). Title Case é exceção a corrigir (ver Known gaps).

## Layout

- **Área logada:** barra lateral fixa de 248px (`.sb`, sticky, altura da janela) + conteúdo (`.ct`, padding `32px clamp(16px, 2.5vw, 40px) 64px`). O conteúdo fica numa coluna de no máximo 1120px (`.page`), com 16px entre blocos.
- **Cabeçalho de tela (`.ph`):** título e frase-resumo à esquerda; ações à direita (botão de tema sempre presente, depois navegação de mês, exportar e ação primária). Quebra em linhas quando falta espaço.
- **Grades:** `.grid2`, `.grid3`, `.grid4` com 16px de vão; faixa de KPIs (`.kpis`) em 4 colunas divididas por linhas verticais; formulários em grade de 4 colunas (`.form-grid`, com `span2`, `span3`, `full`).
- **Ritmo:** múltiplos de 4: 8px entre controles, 12px dentro de listas, 16px entre blocos, 20–24px de padding de cartão, 32px no topo da página.
- **Breakpoint 860px:** a barra lateral vira uma faixa horizontal rolável no topo (some logo, grupos, rodapé e o botão do Orto); `grid2/grid3` viram uma coluna; KPIs e formulários em 2 colunas.
- **Breakpoint 640px:** tabelas viram lista (ver Components); formulários em 1 coluna; padding de cartão cai para 16px; toast ocupa a largura.
- **Área pública:** coluna de até 1200px, padding lateral `clamp(16px, 3vw, 40px)`, cabeçalho com logo e rodapé com linha fina.
- **Impressão:** some barra lateral, ações do cabeçalho, flashes e tudo com `.no-print`; fundo branco, cartões sem borda nem sombra. Extrato, relatório por membro e extrato de dívida foram feitos para sair bem em PDF pelo navegador.

## Elevation & Depth

Sistema quase plano, com uma sombra só. Os cartões se destacam do chão por contraste (`card` branco sobre `ground` verde-acinzentado), borda de 1px (`line`) e uma sombra curta. Nada flutua além disso: diálogos usam o backdrop nativo escurecido, e toasts e a folha de instalação usam cor invertida ou posição fixa, não sombra.

### Shadow Vocabulary
- **Sombra de cartão** (`box-shadow: 0 1px 2px rgba(15,20,18,.07), 0 4px 12px rgba(15,20,18,.05)`; escuro `0 1px 2px rgba(0,0,0,.4), 0 4px 12px rgba(0,0,0,.25)`): todo `.card`. Some na impressão.
- **Backdrop de diálogo** (`rgba(0,0,0,.45)`): fundo do `<dialog>` de confirmação.

### Named Rules
**A regra da sombra única.** Só cartões têm sombra, sempre a mesma variável `--shadow`. Hover não levanta elementos; ele troca o fundo para `hover`.

## Shapes

Cantos suavemente arredondados, crescendo com o tamanho da peça:
- **3px:** barras de progresso.
- **6px:** botões, campos, itens do menu, botões de ícone quadrados.
- **8px:** flashes, avisos, diálogo, convite Premium, botão "Registrar com o Orto".
- **10px:** cartões.
- **16px:** chips (atalhos do Orto) e topo da folha inferior do PWA.
- **50%:** avatar e botão de ícone redondo (troca de tema).
- **999px:** selos de situação em pílula, por enquanto só nas dívidas (`.debt-st`).

Bordas de 1px em toda peça interativa; linha de total de tabela com 2px na cor `ink`. O único traço decorativo é a barra vertical verde de 4×15px antes do título de cartão.

## Components

### Buttons
- **Forma:** 36px de altura, padding `0 14px`, cantos de 6px, 14px de texto, ícone opcional com 6px de vão. Variantes de tamanho: `.bsm` (30px, 13px) e `.blg` (44px, 15px); `.bwide` ocupa a largura.
- **Primário (`.bp`):** fundo verde, texto branco em 600. Um por área de ação.
- **Secundário (`.bs`):** fundo papel, borda `border`, texto tinta. Ações comuns (mês anterior, exportar, cancelar).
- **Contorno (`.bo`):** fundo transparente com borda; ações de manutenção no rodapé de um item (editar, encerrar, excluir).
- **Selecionado (`.bsel`):** fundo invertido (tinta), usado em segmentados como o seletor de moeda e o período das projeções.
- **Destrutivo (`.bdanger`):** combina com `.bs`/`.bo`/`.ib`; só o texto fica vermelho.
- **Link (`.blink`):** botão com cara de link sublinhado.
- **Ícone (`.ib`):** 36×36, redondo com borda; `.ib.sq` é quadrado sem borda (ações de linha de tabela).
- **Hover:** troca de fundo (`accent-hover` no primário, `hover` nos demais), sem movimento. **Foco:** contorno de 2px verde com 2px de afastamento. **Desabilitado:** opacidade 0.55.

### Cards / Containers
- **Cartão (`.card`):** papel, borda `line`, cantos de 10px, sombra única. `.card.pad` com padding de 20×24px para conteúdo livre; `.card.list` com 16×24px para tabelas.
- **Título de cartão:** 16px/700 com o traço verde; subtítulo opcional em 13px `muted` logo abaixo.
- **Faixa de KPIs (`.card.kpis`):** 4 colunas (2 no celular) separadas por linha vertical; rótulo em Label, valor em Metric, descrição em Small.
- **Linha chave-valor (`.kv`):** rótulo `muted` à esquerda, valor tabular à direita, divisória entre linhas.
- **Convite Premium (`.invite` e partial `premium_invite`):** cartão com borda verde, título, texto, preço e botão primário "Assinar o Premium".

### Inputs / Fields
- **Campo (`.fld`):** rótulo em 13px/500 acima, campo de 40px, borda `border`, cantos de 6px, fundo papel. Textarea com 96px mínimos.
- **Hint:** 13px `muted` abaixo. **Erro:** borda e texto em `bad`, e o bloco `.errors` no topo do formulário lista os problemas.
- **Foco:** contorno verde de 2px.
- **Checkbox e rádio:** 18px com `accent-color` verde, dentro de `.chk`.
- **Interruptor (`.sw`):** trilho 44×26px, cinza `dot` desligado e verde ligado, botão branco de 20px.
- **Grade:** `.form-grid` de 4 colunas, ações em `.form-acts` (primário primeiro, depois cancelar).

### Navigation
- **Barra lateral (`.sb`):** logo no topo, botão "Registrar com o Orto" (pílula verde de 40px), itens agrupados ("Patrimônio", "Família e conta", "Administração") com rótulo de grupo em 12px `muted`. Item com ícone de 18px e 14px de texto; hover com fundo `hover`; ativo com fundo `accent-soft`, texto em 600, ícone verde e traço verde de 3px à esquerda.
- **Recurso Premium bloqueado:** o item mostra o selo "Premium" (12px/600, verde, alinhado à direita).
- **Rodapé da barra:** avatar, nome, idioma, termos e sair.
- **Celular (≤860px):** faixa horizontal rolável no topo, só com os itens.
- **Abas (`.tabs`):** texto `muted` com sublinhado verde de 2px no item ativo. **Segmentado (`.seg`):** botões `.bs`/`.bsm` lado a lado, o escolhido em `.bsel`.

### Tables / Lists
- **Tabela (`.tbl`):** cabeçalho em Label sobre `head`, linhas listradas (pares em `head`), hover em `hover`, divisórias `line`, valores à direita e tabulares, linha de total com borda superior de 2px em `ink`.
- **Classes de célula:** `c-main` (descrição), `c-amt` (valor), `c-meta` (dados secundários), `data-k` (rótulo exibido no celular), `.sub` (segunda linha em 13px `muted`), `.acts` (ações da linha).
- **Celular (≤640px):** cada linha vira um bloco de duas colunas, com descrição e valor na primeira linha e os metadados embaixo, prefixados pelo rótulo de `data-k`. O cabeçalho some.
- **Vazio (`.empty`):** texto `muted` com 24px de respiro e, quando cabe, um link para criar o primeiro item.

### Feedback
- **Flash (`.flash`):** caixa em papel com borda colorida pela situação (`accent`, `bad` ou `warn`) e botão de fechar.
- **Aviso (`.notice`):** bloco de texto sobre `soft`, para explicações dentro de cartões.
- **Toast (`.toast`):** fundo invertido no canto inferior direito, com ação "Desfazer" em link.
- **Diálogo de confirmação:** `<dialog>` nativo aberto pelo `app.js` para todo `form[data-confirm]`. Não se usa `confirm()` do navegador.
- **Selo de texto (`.tag`):** 12px/600 `muted`, com variantes `.acc` (verde) e `.bad` (vermelho).
- **Barra de progresso (`.bar`):** trilho de 6px em `soft`, preenchimento em `bar` (tinta), `.acc` ou `.bad`.

### Chips
- **Atalhos do Orto (`.chip`):** pílula de 32px, borda `border`, fundo papel, 13px; hover em `hover`.

### Theme toggle
Botão de ícone redondo (`theme_toggle()`) com um círculo meio preenchido, sempre como primeira ação do cabeçalho da tela. Alterna claro e escuro e guarda a preferência; "sistema" segue `prefers-color-scheme`. O logo tem versões para os dois temas (`.lg-l` / `.lg-d`).

## Do's and Don'ts

### Do:
- **Do** usar só as variáveis de cor (`var(--accent)`, `var(--line)`…) em CSS novo, para os dois temas funcionarem sem regra extra.
- **Do** colocar CSS de uma tela em `assets/css/pages/<tela>.css`, carregado por `$pageCss`, reaproveitando as classes de `ortofin.css` antes de criar outras.
- **Do** abrir toda tela com `.ph`: título, frase-resumo com o número principal e `theme_toggle()` nas ações.
- **Do** montar listas com `.card.list` + `.tbl` e as classes `c-main`/`c-amt`/`c-meta`/`data-k`, para virarem lista no celular.
- **Do** usar `.num` (algarismos tabulares) e alinhar valores à direita.
- **Do** marcar recurso Premium bloqueado com o selo "Premium" e levar para `/plans`, sem esconder o recurso.
- **Do** confirmar ações destrutivas com `form[data-confirm]` e oferecer "Desfazer" quando possível.
- **Do** testar cada tela nova em 1440px e 390px, nos dois temas e na impressão quando houver exportação.

### Don't:
- **Don't** adicionar Bootstrap, Tailwind, jQuery ou bibliotecas de componentes; o sistema é CSS próprio.
- **Don't** criar uma segunda cor de destaque nem usar gradiente em superfícies.
- **Don't** pintar de vermelho o que não é negativo, erro ou atraso.
- **Don't** usar sombra fora de `.card` nem elevar elementos no hover.
- **Don't** escrever cor fixa (hex) em CSS de tela; a exceção existente é o branco do botão do interruptor.
- **Don't** usar `confirm()`/`alert()` do navegador.

## Known gaps

Inconsistências encontradas na revisão de design de 2026-11-17. Ficam registradas aqui para não virarem padrão. Mudar o visual depende de decisão do Marco.

- **Menu no celular:** a faixa rolável esconde a maioria dos 15 itens e mantém o traço vertical do item ativo.
- **Cabeçalho no celular:** tema, seis botões de moeda e ação primária ocupam três linhas antes dos números.
- **Campos com 14px no celular:** o iOS dá zoom ao focar. Só o checkout usa 16px.
- **Botão "Registrar com o Orto" na barra lateral:** encolhe quando o menu passa da altura da janela, porque os itens não têm `flex-shrink:0`.
- **Dois seletores de moeda:** painel e projeções usam estilo e ordem diferentes.
- **Barras de categoria vermelhas** no painel, contra a regra do vermelho que avisa.
- **Traço lateral verde em três lugares:** item ativo do menu, KPIs de Entrou/Saiu/Sobrou e títulos de cartão. O detector do Impeccable sinaliza isso como padrão repetido.
- **Títulos do checkout e da landing em peso 300,** enquanto o app usa 700. A separação é intencional entre público e app, mas o checkout fica no meio do caminho.
- **Corpo de 14px** é pequeno para leitura longa no desktop. Hints de 13px estão no limite.
- **Title Case** em alguns títulos e rótulos antigos ("Nova Despesa", "Data de Início").
- **Listas de lançamentos no celular** repetem rótulos (`data-k`) e ocupam até sete linhas por item.
- **Selos em pílula de 999px** apareceram só nas dívidas (`.debt-st`). Se forem reaproveitados, devem migrar para `ortofin.css`.
