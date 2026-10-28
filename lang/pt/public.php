<?php
// =============================================================
// OrtoFin — textos das páginas públicas (landing, entrar, criar conta, legal)
// =============================================================
return [
    // Navegação pública
    'pub.nav_label'        => 'Principal',
    'pub.nav_orto'         => 'Orto',
    'pub.nav_features'     => 'Recursos',
    'pub.nav_faq'          => 'Dúvidas',
    'pub.have_account'     => 'Já tenho conta',
    'pub.tagline'          => 'Finanças da família, em qualquer moeda',

    // Landing — hero
    'landing.h1_1'         => 'Gastou? Fala.',
    'landing.h1_2'         => 'O Orto anota.',
    'landing.intro'        => 'OrtoFin organiza as finanças da família em real, dirham, dólar, euro, libra e rupia. Você conta ao Orto o que entrou ou saiu, ele registra, converte pela cotação do dia e diz quanto sobrou.',
    'landing.see_orto'     => 'Ver o Orto funcionando',

    // Landing — demo
    'landing.demo_h'       => 'Experimente o Orto',
    'landing.demo_sub'     => 'Escolha a moeda: a conversa inteira muda junto.',
    'landing.demo_badge'   => 'Demonstração com valores de exemplo',
    'landing.demo_time'    => '· hoje, 09:14',
    'landing.demo_msg1'    => 'gastei 240 dirhams no Carrefour',
    'landing.demo_card'    => 'Nova despesa · confere?',
    'landing.demo_cat'     => 'Alimentação',
    'landing.lbl_value'    => 'Valor',
    'landing.lbl_desc'     => 'Descrição',
    'landing.demo_in_cur'  => 'Em :cur',
    'landing.demo_ok'      => 'Confirmado',
    'landing.demo_msg2'    => 'quanto sobrou este mês?',
    'landing.demo_answer'  => 'Outubro até agora, em :cur: entraram :in, saíram :out e sobraram :left.',
    'landing.demo_pick'    => 'Sobra de outubro em',
    'landing.demo_group'   => 'Moeda da conversa',
    'landing.demo_rates'   => 'Cotações de exemplo, só para esta demonstração. No app, cotações do dia, atualizadas automaticamente.',

    // Landing — como funciona
    'landing.how_h'        => 'Como funciona',
    'landing.how1'         => 'Primeiro, conte o gasto do seu jeito.',
    'landing.how1_msg'     => 'paguei 45 euros',
    'landing.how1_reply'   => 'Entendi uma despesa de :amount. Com o quê e em qual categoria?',
    'landing.cat_transport'=> 'Transporte',
    'landing.cat_leisure'  => 'Lazer',
    'landing.how2'         => 'Depois, complete o que faltar.',
    'landing.how2_msg'     => 'metrô em Lisboa, transporte',
    'landing.how2_desc'    => 'Metrô em Lisboa',
    'landing.confirm'      => 'Confirmar',
    'landing.cancel'       => 'Cancelar',
    'landing.how3'         => 'No fim do mês, pergunte.',
    'landing.how3_msg'     => 'como fechou outubro?',
    'landing.close_head'   => 'Fechamento de outubro · Família Andrade · em AED',
    'landing.close_left'   => 'Sobraram :amount, :pct do que entrou.',
    'landing.close_by_cur' => 'Gastos por moeda',
    'landing.close_orig'   => 'Na moeda',
    'landing.close_aed'    => 'Em AED',
    'landing.close_r1'     => 'Dirham · Dubai',
    'landing.close_r2'     => 'Real · São Paulo',
    'landing.close_r3'     => 'Euro · viagem a Lisboa',

    // Landing — recursos
    'landing.feat_h'       => 'Tudo o que vem junto',
    'landing.g1'           => 'O Orto',
    'landing.g2'           => 'O mês',
    'landing.g3'           => 'As moedas',
    'landing.f1_1'         => 'Orto por mensagem',      'landing.f1_1d' => 'Gastei, recebi, paguei: ele entende e registra.',
    'landing.f1_2'         => 'Confirma antes',         'landing.f1_2d' => 'Mostra o que entendeu e só salva quando você confirma.',
    'landing.f1_3'         => 'Pergunta o que falta',   'landing.f1_3d' => 'Sem valor ou categoria? Ele pergunta, não inventa.',
    'landing.f1_4'         => 'Desfazer',               'landing.f1_4d' => 'Um toque e o lançamento sai do mês.',
    'landing.f1_5'         => 'Saldo na hora',          'landing.f1_5d' => '"Quanto sobrou?" e a resposta vem convertida.',
    'landing.f2_1'         => 'Receitas e despesas',    'landing.f2_1d' => 'Fixas ou variáveis, de cada pessoa da família.',
    'landing.f2_2'         => 'Orçamentos',             'landing.f2_2d' => 'Um teto por categoria, com aviso antes de estourar.',
    'landing.f2_3'         => 'Contas recorrentes',     'landing.f2_3d' => 'Aluguel, escola e financiamento entram sozinhos.',
    'landing.f2_4'         => 'Pessoas',                'landing.f2_4d' => 'Cônjuge, filhos e pais, cada um com seus lançamentos.',
    'landing.f2_5'         => 'Extrato',                'landing.f2_5d' => 'O mês fechado, na moeda que você escolher.',
    'landing.f3_1'         => 'Seis moedas',            'landing.f3_1d' => 'Real, dirham, dólar, euro, libra e rupia.',
    'landing.f3_2'         => 'Moeda de exibição',      'landing.f3_2d' => 'Veja o painel inteiro na moeda que quiser.',
    'landing.f3_3'         => 'Cotação do dia',         'landing.f3_3d' => 'Moedas e cripto atualizadas todo dia.',
    'landing.f3_4'         => 'Bitcoin',                'landing.f3_4d' => 'Cotação do CoinGecko, atualizada todo dia.',
    'landing.f3_5'         => 'Patrimônio total',       'landing.f3_5d' => 'Reservas, cripto e imóveis somados numa moeda só.',

    // Landing — integrações
    'landing.integr_label' => 'Integrações',
    'landing.integr_from'  => 'Cotações e índices de',

    // Landing — dúvidas
    'landing.faq_h'        => 'Dúvidas frequentes',
    'landing.q1' => 'O Orto salva sozinho?',         'landing.a1' => 'Não. Ele mostra o que entendeu, pergunta o que faltar e só registra quando você confirma. Depois, ainda dá para desfazer.',
    'landing.q2' => 'Quais moedas ele entende?',     'landing.a2' => 'Real, dirham, dólar, euro, libra e rupia, escritas do jeito que você fala: "240 dirhams", "R$ 6.500", "45 euros".',
    'landing.q3' => 'De onde vêm as cotações?',      'landing.a3' => 'Da ExchangeRate-API para as moedas e do CoinGecko para as criptomoedas, atualizadas todo dia.',
    'landing.q4' => 'E se o Orto entender errado?',  'landing.a4' => 'Você vê tudo antes de salvar e pode corrigir ou cancelar. Depois de salvo, um toque em Desfazer tira o lançamento do mês.',
    'landing.q5' => 'Meus dados ficam seguros?',     'landing.a5' => 'Senhas guardadas com bcrypt, e cada consulta enxerga só os dados da sua família. Você pode desligar a análise de uso quando quiser, no Perfil.',
    'landing.q6' => 'A família toda pode usar?',     'landing.a6' => 'Cadastre cônjuge, filhos e pais e atribua cada lançamento a quem ele pertence.',
    'landing.q7' => 'Funciona em outro idioma?',     'landing.a7' => 'Sim. O app está em português e inglês, e você troca no perfil.',

    // Landing — CTA
    'landing.cta'          => 'Mande para o Orto o primeiro gasto de hoje, na moeda que for.',

    // Entrar / criar conta
    'auth.login_h'         => 'Entrar',
    'auth.login_sub'       => 'Bom te ver de novo. O Orto guardou tudo.',
    'auth.register_h'      => 'Crie sua conta',
    'auth.register_sub'    => 'Em seguida, mande ao Orto o primeiro gasto do dia.',
    'auth.sso_continue'    => 'Continuar com :provider',
    'auth.or_email'        => 'ou com e-mail',
    'auth.name_orto'       => 'Como o Orto deve te chamar',
    'auth.main_currency'   => 'Moeda principal do painel',
    'auth.main_currency_hint' => 'Você lança em qualquer moeda; esta é a que soma tudo.',
    'auth.email_ph'        => 'voce@exemplo.com',
    'auth.start'           => 'Começar',
    'auth.forgot_h'        => 'Esqueceu a senha?',

    // Legal
    'legal.doc_tabs'       => 'Documento',
    'legal.toc'            => 'Nesta página',
    'legal.toc_terms'      => 'Seções dos Termos',
    'legal.toc_privacy'    => 'Seções da Política',
];
