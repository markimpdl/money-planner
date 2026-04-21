<?php
// =============================================================
// Money Planner v2 — Traduções: Português (pt)
// =============================================================

return [

    // =========================================================
    // Navegação
    // =========================================================
    'nav.dashboard'   => 'Painel',
    'nav.people'      => 'Pessoas',
    'nav.incomes'     => 'Receitas',
    'nav.expenses'    => 'Despesas',
    'nav.budgets'     => 'Orçamentos',
    'nav.reserves'    => 'Reservas',
    'nav.btc'         => 'BTC',
    'nav.assets'      => 'Patrimônio',
    'nav.rates'       => 'Cotações',
    'nav.projections' => 'Projeções',
    'nav.statement'   => 'Extrato',
    'nav.logout'      => 'Sair',
    'nav.toggle_lang' => 'English',
    'nav.tools'       => 'Ferramentas',
    'nav.consultant'  => 'Consultor',

    // =========================================================
    // Consultor Financeiro
    // =========================================================
    'consultant.title'              => 'Consultor Financeiro',
    'consultant.subtitle'           => 'Análises financeiras e dúvidas sobre o Money Planner',
    'consultant.welcome'            => 'Olá! Sou seu consultor financeiro. Tenho acesso aos seus dados e posso analisar seu orçamento, responder dúvidas sobre finanças e ajudar com o Money Planner. Como posso ajudar?',
    'consultant.placeholder'        => 'Digite sua dúvida...',
    'consultant.send'               => 'Enviar',
    'consultant.clear'              => 'Nova conversa',
    'consultant.scope_hint'         => 'O consultor responde sobre finanças, seus dados e o Money Planner.',
    'consultant.off_topic'          => 'Só posso responder sobre finanças e o Money Planner.',
    'consultant.api_error'          => 'Não foi possível obter uma resposta agora. Tente novamente.',
    'consultant.api_not_configured' => 'O consultor ainda não está configurado. Contate o administrador.',
    'consultant.network_error'      => 'Erro de conexão. Tente novamente.',

    // =========================================================
    // Autenticação
    // =========================================================
    'auth.login'               => 'Entrar',
    'auth.register'            => 'Criar conta',
    'auth.logout'              => 'Sair',
    'auth.forgot_password'     => 'Esqueci minha senha',
    'auth.reset_password'      => 'Redefinir senha',
    'auth.email'               => 'E-mail',
    'auth.password'            => 'Senha',
    'auth.confirm_password'    => 'Confirmar senha',
    'auth.name'                => 'Nome completo',
    'auth.phone'               => 'Celular',
    'auth.language'            => 'Idioma',
    'auth.consent_label'       => 'Li e aceito a :privacy e os :terms.',
    'auth.no_account'          => 'Ainda não tem conta?',
    'auth.have_account'        => 'Já tem conta?',
    'auth.remember_password'   => 'Lembrou a senha?',
    'auth.send_reset_link'     => 'Enviar link de recuperação',
    'auth.reset_your_password' => 'Crie uma nova senha',
    'auth.new_password'        => 'Nova senha',
    'auth.confirm_new_password'=> 'Confirmar nova senha',
    'auth.save_password'       => 'Salvar nova senha',
    'auth.subtitle'            => 'Controle financeiro pessoal',
    'auth.password_hint'       => 'Mínimo 8 caracteres.',
    'auth.phone_optional'      => '(opcional)',
    'auth.forgot_hint'         => 'Informe seu e-mail para receber o link de recuperação.',
    'auth.lang_pt'             => '🇧🇷 Português',
    'auth.lang_en'             => '🇺🇸 English',
    'auth.remember_me'         => 'Manter conectado',
    'auth.login_required'      => 'Faça login para continuar.',

    // =========================================================
    // Validação
    // =========================================================
    'validation.required'            => 'O campo :field é obrigatório.',
    'validation.email'               => 'Informe um e-mail válido.',
    'validation.password_min'        => 'A senha deve ter pelo menos 8 caracteres.',
    'validation.password_confirm'    => 'As senhas não conferem.',
    'validation.consent_required'    => 'Para criar sua conta, você precisa ler e aceitar a Política de Privacidade e os Termos de Uso.',
    'validation.email_taken'         => 'Este e-mail já está cadastrado.',
    'validation.invalid_credentials' => 'E-mail ou senha incorretos.',
    'validation.account_inactive'    => 'Conta inativa. Entre em contato com o suporte.',
    'validation.token_invalid'       => 'Link inválido ou expirado. Solicite um novo.',

    // =========================================================
    // Mensagens auth
    // =========================================================
    'msg.registered'          => 'Conta criada com sucesso! Faça login.',
    'msg.password_reset_sent' => 'Se o e-mail estiver cadastrado, você receberá um link em breve.',
    'msg.password_reset_ok'   => 'Senha redefinida com sucesso! Faça login.',
    'msg.logged_out'          => 'Você saiu com sucesso.',
    'msg.lang_changed'        => 'Idioma alterado com sucesso.',

    // =========================================================
    // Elementos comuns (botões, labels, status)
    // =========================================================
    'btn.save'        => 'Salvar Alterações',
    'btn.create'      => 'Cadastrar',
    'btn.cancel'      => 'Cancelar',
    'btn.edit'        => 'Editar',
    'btn.delete'      => 'Excluir',
    'btn.deactivate'  => 'Inativar',
    'btn.reactivate'  => 'Reativar',
    'btn.refresh'     => 'Atualizar',
    'btn.confirm'     => 'Confirmar',

    'status.active'   => 'Ativo',
    'status.inactive' => 'Inativo',
    'status.active_f' => 'Ativa',
    'status.inactive_f' => 'Inativa',

    'lbl.id'          => '#',
    'lbl.name'        => 'Nome',
    'lbl.description' => 'Descrição',
    'lbl.amount'      => 'Valor',
    'lbl.currency'    => 'Moeda',
    'lbl.type'        => 'Tipo',
    'lbl.status'      => 'Status',
    'lbl.actions'     => 'Ações',
    'lbl.created'     => 'Cadastro',
    'lbl.date'        => 'Data',
    'lbl.start_date'  => 'Data de Início',
    'lbl.end_date'    => 'Data de Término',
    'lbl.notes'       => 'Observação',
    'lbl.optional'    => '(opcional)',
    'lbl.equiv_aed'   => 'Equiv. AED',
    'lbl.total_aed'   => 'Total em AED (ativos)',
    'lbl.rate_used'   => 'Cotação utilizada',
    'lbl.none'        => '— Nenhum —',
    'lbl.none_f'      => '— Nenhuma —',
    'lbl.origin'      => 'Origem',
    'lbl.variation'   => 'Variação',
    'lbl.show_auto'   => 'Mostrar automáticos',
    'lbl.hide_auto'   => 'Ocultar automáticos',
    'lbl.show_past'   => 'Exibir passadas',
    'lbl.hide_past'   => 'Ocultar passadas',
    'lbl.auto_badge'  => 'Automático',

    'confirm.deactivate' => 'Inativar ":name"?',
    'confirm.delete'     => 'Excluir ":name"?',
    'empty.first'        => 'Cadastre o primeiro.',
    'empty.first_f'      => 'Cadastre a primeira.',

    // =========================================================
    // Pessoas
    // =========================================================
    'people.title'           => 'Pessoas',
    'people.subtitle'        => 'Gerencie as pessoas vinculadas às receitas e despesas',
    'people.new'             => 'Nova Pessoa',
    'people.edit'            => 'Editar Pessoa',
    'people.empty'           => 'Nenhuma pessoa cadastrada.',
    'people.name_placeholder'=> 'Nome completo',
    'people.name_hint'       => 'Máximo 100 caracteres.',

    'flash.person.created'    => 'Pessoa cadastrada.',
    'flash.person.updated'    => 'Pessoa atualizada.',
    'flash.person.deactivated'=> 'Pessoa inativada.',
    'flash.person.reactivated'=> 'Pessoa reativada.',
    'flash.person.not_found'  => 'Pessoa não encontrada.',

    'err.person.name_required' => 'O nome é obrigatório.',
    'err.person.name_max'      => 'O nome deve ter no máximo 100 caracteres.',

    // =========================================================
    // Receitas
    // =========================================================
    'income.title'            => 'Receitas',
    'income.subtitle'         => 'Receitas únicas e recorrentes',
    'income.new'              => 'Nova Receita',
    'income.edit'             => 'Editar Receita',
    'income.empty'            => 'Nenhuma receita cadastrada.',
    'income.col_person'       => 'Pessoa',
    'income.col_type'         => 'Tipo',
    'income.col_start'        => 'Início',
    'income.col_end'          => 'Término',
    'income.person_label'     => 'Pessoa',
    'income.entry_type'       => 'Tipo de Lançamento',
    'income.type_unique'      => 'Única',
    'income.type_recurring'   => 'Recorrente (mensal)',
    'income.end_hint'         => 'Somente para receitas recorrentes.',
    'income.no_people'        => 'Nenhuma pessoa ativa encontrada.',
    'income.no_people_link'   => 'Cadastre uma pessoa',
    'income.no_people_suffix' => 'antes de adicionar receitas.',
    'income.desc_placeholder' => 'Ex: Salário, Freelance, Aluguel...',

    'flash.income.created'       => 'Receita cadastrada.',
    'flash.income.updated'       => 'Receita atualizada.',
    'flash.income.deleted'       => 'Receita excluída.',
    'flash.income.not_found'     => 'Receita não encontrada.',
    'flash.income.auto_generated'=> 'Receitas geradas automaticamente não podem ser editadas.',
    'flash.income.cannot_delete' => 'Não é possível excluir esta receita.',

    'err.income.person_invalid'  => 'Pessoa inválida.',
    'err.income.desc_required'   => 'A descrição é obrigatória.',
    'err.income.desc_max'        => 'A descrição deve ter no máximo 255 caracteres.',
    'err.income.amount_invalid'  => 'O valor deve ser um número positivo.',
    'err.income.currency_invalid'=> 'Moeda inválida.',
    'err.income.start_required'  => 'A data de início é obrigatória.',
    'err.income.end_required'    => 'A data de término é obrigatória para receitas recorrentes.',
    'err.income.end_invalid'     => 'A data de término deve ser igual ou posterior ao início.',

    // =========================================================
    // Despesas
    // =========================================================
    'expense.title'           => 'Despesas',
    'expense.subtitle'        => 'Despesas únicas e recorrentes',
    'expense.new'             => 'Nova Despesa',
    'expense.edit'            => 'Editar Despesa',
    'expense.empty'           => 'Nenhuma despesa cadastrada.',
    'expense.col_category'    => 'Categoria',
    'expense.col_nature'      => 'Natureza',
    'expense.col_type'        => 'Tipo',
    'expense.col_start'       => 'Início',
    'expense.col_end'         => 'Término',
    'expense.category_label'  => 'Categoria',
    'expense.nature_label'    => 'Natureza',
    'expense.nature_fixed'    => 'Fixa',
    'expense.nature_variable' => 'Variável',
    'expense.entry_type'      => 'Tipo de Lançamento',
    'expense.type_unique'     => 'Única',
    'expense.type_recurring'  => 'Recorrente',
    'expense.recurrence_label'        => 'Repetir a cada',
    'expense.recurrence_months'       => 'Mês(es)',
    'expense.recurrence_weeks'        => 'Semana(s)',
    'expense.recurrence_monthly'      => 'Todo mês',
    'expense.recurrence_weekly'       => 'Toda semana',
    'expense.recurrence_every_months' => 'A cada :n meses',
    'expense.recurrence_every_weeks'  => 'A cada :n semanas',
    'expense.end_hint'        => 'Somente para despesas recorrentes.',
    'expense.desc_placeholder'=> 'Ex: Aluguel, Supermercado, Academia...',

    'expense.cat.housing'        => 'Moradia',
    'expense.cat.food'           => 'Alimentação',
    'expense.cat.transport'      => 'Transporte',
    'expense.cat.health'         => 'Saúde',
    'expense.cat.education'      => 'Educação',
    'expense.cat.leisure'        => 'Lazer',
    'expense.cat.clothing'       => 'Vestuário',
    'expense.cat.utilities'      => 'Utilidades',
    'expense.cat.insurance'      => 'Seguros',
    'expense.cat.credit_card'    => 'Cartão de Crédito',
    'expense.cat.family_support' => 'Suporte Familiar',
    'expense.cat.other'          => 'Outros',

    'flash.expense.created'       => 'Despesa cadastrada.',
    'flash.expense.updated'       => 'Despesa atualizada.',
    'flash.expense.deleted'       => 'Despesa excluída.',
    'flash.expense.not_found'     => 'Despesa não encontrada.',
    'flash.expense.auto_generated'=> 'Despesas geradas automaticamente não podem ser editadas.',
    'flash.expense.cannot_delete' => 'Não é possível excluir esta despesa.',

    'err.expense.person_invalid'   => 'Pessoa inválida.',
    'err.expense.desc_required'    => 'A descrição é obrigatória.',
    'err.expense.desc_max'         => 'A descrição deve ter no máximo 255 caracteres.',
    'err.expense.cat_invalid'      => 'Categoria inválida.',
    'err.expense.amount_invalid'   => 'O valor deve ser um número positivo.',
    'err.expense.currency_invalid' => 'Moeda inválida.',
    'err.expense.start_required'   => 'A data de início é obrigatória.',
    'err.expense.end_required'     => 'A data de término é obrigatória para despesas recorrentes.',
    'err.expense.end_invalid'      => 'A data de término deve ser igual ou posterior ao início.',
    'err.expense.interval_invalid' => 'O intervalo de repetição deve ser entre 1 e 52.',

    // =========================================================
    // Orçamentos (Budgets)
    // =========================================================
    'budget.title'           => 'Orçamentos',
    'budget.subtitle'        => 'Planejamento mensal de gastos variáveis por categoria',
    'budget.new'             => 'Novo Orçamento',
    'budget.edit'            => 'Editar Orçamento',
    'budget.empty'           => 'Nenhum orçamento cadastrado.',
    'budget.add_another'     => 'Adicionar outra categoria',
    'budget.all_used'        => 'Todas as categorias já possuem orçamento cadastrado.',
    'budget.col_category'    => 'Categoria',
    'budget.col_amount'      => 'Orçamento Mensal',
    'budget.col_actual'      => 'Gasto este mês (AED)',
    'budget.col_usage'       => 'Uso',
    'budget.category_label'  => 'Categoria',
    'budget.category_fixed'  => 'não pode ser alterada',
    'budget.amount_label'    => 'Valor mensal planejado',
    'budget.projection_note' => 'Orçamentos são usados nas projeções como baseline para categorias variáveis sem despesa recorrente cadastrada. Não representam gastos reais.',
    'budget.form_hint'       => 'O orçamento substitui a despesa recorrente variável na projeção quando não há nenhuma despesa cadastrada para a categoria no mês.',

    'flash.budget.created'   => 'Orçamento cadastrado.',
    'flash.budget.updated'   => 'Orçamento atualizado.',
    'flash.budget.deleted'   => 'Orçamento excluído.',
    'flash.budget.not_found' => 'Orçamento não encontrado.',

    'err.budget.category_invalid' => 'Categoria inválida.',
    'err.budget.category_exists'  => 'Já existe um orçamento para esta categoria.',
    'err.budget.amount_invalid'   => 'O valor deve ser um número positivo.',
    'err.budget.currency_invalid' => 'Moeda inválida.',

    'dashboard.budget_title'  => 'Orçamento do Mês',
    'dashboard.budget_manage' => 'Gerenciar',

    // =========================================================
    // Reservas
    // =========================================================
    'reserve.title'              => 'Reservas',
    'reserve.subtitle'           => 'Saldo atual de suas reservas financeiras',
    'reserve.new'                => 'Nova Reserva',
    'reserve.edit'               => 'Editar Reserva',
    'reserve.empty'              => 'Nenhuma reserva cadastrada.',
    'reserve.col_original'       => 'Saldo Original',
    'reserve.col_current'        => 'Saldo Atual',
    'reserve.col_origin'         => 'Origem',
    'reserve.balance_label'      => 'Saldo inicial',
    'reserve.balance_hint'       => 'Valor disponível no momento do cadastro.',
    'reserve.from_balance_title' => 'Origem do saldo inicial',
    'reserve.from_balance_no'    => 'Depósito extra',
    'reserve.from_balance_no_hint'  => '(recurso novo)',
    'reserve.from_balance_yes'   => 'Do saldo corrente',
    'reserve.from_balance_yes_hint' => '(apartado do saldo)',
    'reserve.from_balance_hint'  => 'Indica se o saldo inicial veio de receitas já existentes.',
    'reserve.edit_balance_info'  => 'O saldo é gerido pelas :link. Para alterar o saldo, registre um depósito ou retirada.',
    'reserve.edit_balance_link'  => 'movimentações',
    'reserve.origin_balance'     => 'Do saldo',
    'reserve.origin_extra'       => 'Extra',

    'reserve.type.emergency'  => 'Emergência',
    'reserve.type.savings'    => 'Poupança',
    'reserve.type.investment' => 'Investimento',
    'reserve.type.travel'     => 'Viagem',
    'reserve.type.other'      => 'Outro',

    'flash.reserve.created'    => 'Reserva cadastrada.',
    'flash.reserve.updated'    => 'Reserva atualizada.',
    'flash.reserve.deactivated'=> 'Reserva inativada.',
    'flash.reserve.reactivated'=> 'Reserva reativada.',
    'flash.reserve.not_found'  => 'Reserva não encontrada.',
    'flash.reserve.inactive'   => 'Reserva não encontrada ou inativa.',

    'err.reserve.name_required'  => 'O nome é obrigatório.',
    'err.reserve.name_max'       => 'O nome deve ter no máximo 100 caracteres.',
    'err.reserve.type_invalid'   => 'Tipo de reserva inválido.',
    'err.reserve.currency_invalid'=> 'Moeda inválida.',
    'err.reserve.balance_invalid' => 'O saldo deve ser um número maior ou igual a zero.',

    // =========================================================
    // Movimentações de Reserva
    // =========================================================
    'movement.title'           => 'Movimentações — :name',
    'movement.col_date'        => 'Data',
    'movement.col_type'        => 'Tipo',
    'movement.col_amount'      => 'Valor',
    'movement.col_link'        => 'Vínculo',
    'movement.col_notes'       => 'Observação',
    'movement.empty'           => 'Nenhuma movimentação registrada.',
    'movement.available'       => 'Disponível: :amount :currency',

    'movement.btn_deposit'  => 'Depósito',
    'movement.btn_withdraw' => 'Retirar para saldo',
    'movement.btn_pay'      => 'Pagar com reserva',

    'movement.type.deposit'             => 'Depósito',
    'movement.type.withdraw_to_balance' => 'Retirada para saldo',
    'movement.type.pay_with_reserve'    => 'Pagamento com reserva',

    'movement.deposit.title'          => 'Registrar Depósito',
    'movement.deposit.confirm'        => 'Confirmar Depósito',
    'movement.deposit.source_label'   => 'Origem do depósito',
    'movement.deposit.source_extra'   => 'Depósito extra (não afeta o saldo corrente)',
    'movement.deposit.source_balance' => 'Do saldo corrente (cria uma despesa automaticamente)',
    'movement.deposit.transfer_desc'  => 'Transferência para reserva: :name',
    'movement.withdraw.title'   => 'Retirar para Saldo',
    'movement.withdraw.confirm' => 'Confirmar Retirada',
    'movement.withdraw.warning' => 'Uma <strong>receita</strong> será criada automaticamente no valor retirado.',
    'movement.pay.title'        => 'Pagar com Reserva',
    'movement.pay.confirm'      => 'Confirmar Pagamento',
    'movement.pay.warning'      => 'Uma <strong>despesa</strong> será criada automaticamente no valor do pagamento. O saldo da reserva será abatido.',
    'movement.pay.desc_label'   => 'Descrição do pagamento',
    'movement.pay.desc_placeholder' => 'Ex: Passagem aérea, conserto do carro...',

    'flash.movement.deposit_ok'  => 'Depósito registrado com sucesso.',
    'flash.movement.withdraw_ok' => 'Retirada registrada. Receita criada automaticamente.',
    'flash.movement.pay_ok'      => 'Pagamento registrado. Despesa criada automaticamente.',
    'flash.movement.amount_zero' => 'O valor deve ser maior que zero.',
    'flash.movement.insufficient'=> 'Saldo insuficiente na reserva.',
    'flash.movement.desc_req'    => 'A descrição do pagamento é obrigatória.',
    'flash.movement.error'       => 'Erro ao registrar operação.',

    // =========================================================
    // Cripto (antes BTC)
    // =========================================================
    'nav.crypto'            => 'Cripto',

    'crypto.title'          => 'Portfólio Cripto',
    'crypto.subtitle'       => 'Suas criptomoedas e valorização em tempo real',
    'crypto.new'            => 'Novo Registro',
    'crypto.total'          => 'Total Criptos',
    'crypto.empty'          => 'Nenhum registro de cripto.',
    'crypto.col_symbol'     => 'Cripto',
    'crypto.col_qty'        => 'Quantidade',
    'crypto.col_current_usd'=> 'Valor atual (USD)',
    'crypto.rate'           => 'Cotação',

    // btc.* mantidos para retrocompatibilidade
    'btc.title'           => 'Portfólio Cripto',
    'btc.subtitle'        => 'Suas criptomoedas e valorização em tempo real',
    'btc.new'             => 'Novo Registro',
    'btc.edit'            => 'Editar Registro Cripto',
    'btc.form_new'        => 'Novo Registro Cripto',
    'btc.empty'           => 'Nenhum registro de cripto.',
    'btc.add_first'       => 'Adicione o primeiro.',
    'btc.col_notes'       => 'Notas',
    'btc.col_qty'         => 'Quantidade',
    'btc.col_buy_price'   => 'Preço compra (USD)',
    'btc.col_current_usd' => 'Valor atual (USD)',
    'btc.col_current_aed' => 'Valor atual (AED)',
    'btc.col_buy_date'    => 'Data compra',
    'btc.amount_label'    => 'Quantidade',
    'btc.amount_hint'     => 'Use até 8 casas decimais.',
    'btc.buy_price_label' => 'Preço de compra em USD (unitário)',
    'btc.buy_price_hint'  => 'Preço unitário no momento da compra.',
    'btc.buy_date_label'  => 'Data de compra',
    'btc.notes_placeholder'=> 'Ex: Binance, Cold Wallet, Compra mensal...',
    'btc.confirm_delete'  => 'Excluir este registro de cripto?',

    'flash.btc.created'   => 'Registro cadastrado.',
    'flash.btc.updated'   => 'Registro atualizado.',
    'flash.btc.deleted'   => 'Registro excluído.',
    'flash.btc.not_found' => 'Registro não encontrado.',

    'err.btc.symbol_invalid' => 'Criptomoeda inválida selecionada.',
    'err.btc.qty_invalid'    => 'A quantidade deve ser um número positivo.',
    'err.btc.price_invalid'  => 'O preço de compra deve ser um número maior ou igual a zero.',
    'err.btc.date_required'  => 'A data de compra é obrigatória.',

    'dashboard.crypto'      => 'Criptos',

    // =========================================================
    // Patrimônio (Assets)
    // =========================================================
    'asset.title'           => 'Patrimônio',
    'asset.subtitle'        => 'Bens e ativos cadastrados',
    'asset.new'             => 'Novo Bem',
    'asset.edit'            => 'Editar Patrimônio',
    'asset.form_new'        => 'Novo Patrimônio',
    'asset.empty'           => 'Nenhum patrimônio cadastrado.',
    'asset.col_value'       => 'Valor',
    'asset.col_description' => 'Descrição',
    'asset.value_label'     => 'Valor',
    'asset.value_hint'      => 'Valor de mercado estimado atual.',
    'asset.name_placeholder'=> 'Ex: Apartamento Dubai, Honda Civic...',
    'asset.desc_placeholder'=> 'Detalhes adicionais sobre o bem...',

    'asset.type.imovel'    => 'Imóvel',
    'asset.type.automovel' => 'Automóvel',
    'asset.type.outro'     => 'Outro',

    'flash.asset.created'    => 'Patrimônio cadastrado.',
    'flash.asset.updated'    => 'Patrimônio atualizado.',
    'flash.asset.deactivated'=> 'Patrimônio inativado.',
    'flash.asset.reactivated'=> 'Patrimônio reativado.',
    'flash.asset.not_found'  => 'Patrimônio não encontrado.',

    'err.asset.name_required'   => 'O nome é obrigatório.',
    'err.asset.name_max'        => 'O nome deve ter no máximo 100 caracteres.',
    'err.asset.type_invalid'    => 'Tipo de patrimônio inválido.',
    'err.asset.amount_invalid'  => 'O valor deve ser um número maior ou igual a zero.',
    'err.asset.currency_invalid'=> 'Moeda inválida.',

    // =========================================================
    // Dashboard
    // =========================================================
    'dashboard.title'         => 'Painel',
    'dashboard.welcome'       => 'Bem-vindo, :name!',
    'dashboard.stage1'        => 'Autenticação configurada. Próximas funcionalidades em breve.',
    'dashboard.month_income'  => 'Receitas do mês',
    'dashboard.month_expense' => 'Despesas do mês',
    'dashboard.month_balance' => 'Saldo do mês',
    'dashboard.accumulated_title' => 'Saldo acumulado',
    'dashboard.accumulated_hint'  => 'Receitas − despesas projetadas até o fim do mês (fiat). Não inclui reservas, cripto ou patrimônio.',
    'dashboard.reserves'      => 'Reservas',
    'dashboard.btc'           => 'Criptos',
    'dashboard.assets'        => 'Patrimônio',
    'dashboard.assets_hint'   => 'Imóveis, veículos e outros',
    'dashboard.total'         => 'Total Consolidado',
    'dashboard.total_hint'    => 'Reservas + BTC + Patrimônio',
    'dashboard.rates_title'   => 'Cotações do dia',
    'dashboard.rates_history' => 'Ver histórico',
    'dashboard.rates_empty'   => 'Sem cotação registrada.',
    'dashboard.rates_fetch'   => 'Buscar agora',
    'dashboard.chart_title'   => 'Visão geral do mês',
    'dashboard.quick_links'   => 'Atalhos rápidos',
    'dashboard.new_income'    => 'Nova Receita',
    'dashboard.new_expense'   => 'Nova Despesa',
    'dashboard.new_reserve'   => 'Nova Reserva',
    'dashboard.new_asset'     => 'Novo Patrimônio',
    'dashboard.see_projections'=> 'Ver Projeções',

    // =========================================================
    // Projeções
    // =========================================================
    'display.currency'           => 'Moeda de Exibição',

    'projection.title'          => 'Projeções Financeiras',
    'projection.subtitle'       => 'Tudo em :currency · Cotação de :date',
    'projection.subtitle_nodate'=> 'Tudo em :currency',
    'projection.period'         => ':months meses',
    'projection.total_income'   => 'Total Receitas',
    'projection.total_expense'  => 'Total Despesas',
    'projection.total_balance'  => 'Saldo Acumulado',
    'projection.final_patrimony'=> 'Patrimônio Final',
    'projection.final_hint'     => 'saldo + reservas + BTC + patrimônio',
    'projection.in_months'      => 'em :months meses',
    'projection.at_end'         => 'ao final de :months meses',
    'projection.col_month'      => 'Mês',
    'projection.col_income'     => 'Receitas',
    'projection.col_expense'    => 'Despesas',
    'projection.col_saldo'      => 'Saldo Mês',
    'projection.col_accumulated'=> 'Saldo Acum.',
    'projection.col_reserves'   => 'Reservas',
    'projection.col_btc'        => 'BTC',
    'projection.col_assets'     => 'Patrimônio',
    'projection.col_total'      => 'Total Geral',
    'projection.evolution'      => 'Evolução :months meses',
    'projection.table_title'    => 'Fluxo Mensal (:currency)',
    'projection.wealth_title'   => 'Patrimônio Atual',
    'projection.wealth_note'    => 'Saldos atuais em AED. Variam conforme reservas, cotações e ativos são atualizados.',
    'projection.values_aed'     => 'Valores em AED',
    'projection.values_in'      => 'Valores em :currency',
    'projection.chart_y1'       => 'Receitas / Despesas (:currency)',
    'projection.chart_y2'       => 'Acumulado / Patrimônio (:currency)',
    'projection.chart_income'   => 'Receitas',
    'projection.chart_expense'  => 'Despesas',
    'projection.chart_accum'    => 'Saldo Acumulado',
    'projection.chart_total'    => 'Patrimônio Total',

    // =========================================================
    // Cotações
    // =========================================================
    'rates.title'      => 'Cotações do Dia',
    'rates.subtitle'   => 'Taxas de câmbio utilizadas nas projeções',
    'rates.update'     => 'Atualizar Cotações',
    'rates.no_rates'   => 'Nenhuma cotação encontrada.',
    'rates.fetch_now'  => 'Clique aqui para buscar as cotações agora.',
    'rates.history'    => 'Histórico Recente',
    'rates.date'       => 'Cotação do dia:',
    'rates.saved'      => 'Salva em:',
    'rates.col_date'   => 'Data',
    'rates.fetch_ok'           => 'Cotações atualizadas com sucesso em :datetime.',
    'rates.fetch_error'        => 'Não foi possível buscar as cotações. Verifique a conexão ou tente novamente.',
    'rates.indexes_title'      => 'Índices Financeiros Brasileiros',
    'rates.index_cdi'          => 'CDI',
    'rates.index_selic'        => 'SELIC',
    'rates.index_ipca'         => 'IPCA',
    'rates.index_updated'      => 'Atualizado: :date',
    'rates.index_period_annual'=> 'Referência anual',
    'rates.indexes_note'       => 'Valores de referência anuais usados apenas para estimativa de rendimento em reservas. Atualizados automaticamente junto com as cotações.',

    'reserve.movements_btn' => 'Movimentações',
    'movement.history'      => 'Histórico de movimentações',

    // =========================================================
    // Projeção de Rendimento
    // =========================================================
    'yield.enabled_label'        => 'Projetar rendimento para esta reserva',
    'yield.enabled_hint'         => 'Quando habilitado, o sistema estima o rendimento com base na taxa configurada. Trata-se apenas de uma estimativa.',
    'yield.type_label'           => 'Tipo de Rendimento',
    'yield.type.fixed'           => 'Taxa Fixa',
    'yield.type.cdi'             => '% do CDI (Somente Brasil)',
    'yield.type.selic'           => '% da SELIC (Somente Brasil)',
    'yield.type.ipca_plus'       => 'IPCA + Taxa (Somente Brasil)',
    'yield.rate_value_label'     => 'Valor da Taxa',
    'yield.frequency_label'      => 'Frequência da Taxa',
    'yield.frequency.monthly'    => 'Mensal',
    'yield.frequency.annual'     => 'Anual',
    'yield.cdi_pct_label'        => 'Percentual do CDI',
    'yield.selic_pct_label'      => 'Percentual da SELIC',
    'yield.ipca_rate_label'      => 'Spread Adicional sobre o IPCA',
    'yield.start_date_label'     => 'Data de Início do Rendimento',
    'yield.start_date_hint'      => 'Deixe em branco para usar a data de criação da reserva.',
    'yield.mode_compound_note'   => 'Modo de cálculo: Juros compostos (ciclo mensal).',
    'yield.brazil_only_badge'    => 'Somente Brasil',
    'yield.index_current'        => ':name atual: :value% a.a.',
    'yield.example.cdi'          => 'Ex: 110 = 110% do CDI',
    'yield.example.selic'        => 'Ex: 100 = 100% da SELIC',
    'yield.example.ipca'         => 'Ex: 6 = IPCA + 6% a.a.',
    'yield.example.fixed_monthly'=> 'Ex: 1 = 1% ao mês',
    'yield.example.fixed_annual' => 'Ex: 12 = 12% ao ano',

    'yield.summary_title'        => 'Projeção de Rendimento',
    'yield.principal_label'      => 'Saldo Principal',
    'yield.estimated_label'      => 'Rendimento Estimado',
    'yield.projected_label'      => 'Total Projetado',
    'yield.per_year'             => 'a.a.',
    'yield.since'                => 'Desde :date',
    'yield.type_badge.fixed'     => 'Taxa Fixa',
    'yield.type_badge.cdi'       => 'CDI',
    'yield.type_badge.selic'     => 'SELIC',
    'yield.type_badge.ipca_plus' => 'IPCA+',
    'yield.col_yield'            => 'Rendimento',
    'yield.badge_tooltip'        => 'Projeção de rendimento habilitada',
    'yield.disclaimer'           => 'Os valores projetados são estimativas e podem diferir dos cálculos reais aplicados por instituições financeiras.',

    'err.yield.type_invalid'       => 'Tipo de rendimento inválido.',
    'err.yield.rate_invalid'       => 'O valor da taxa deve ser um número positivo.',
    'err.yield.frequency_invalid'  => 'Frequência da taxa inválida.',
    'err.yield.start_date_invalid' => 'A data de início deve ser uma data válida.',

    // =========================================================
    // Meses (abreviações)
    // =========================================================
    'month.short.1'  => 'Jan',
    'month.short.2'  => 'Fev',
    'month.short.3'  => 'Mar',
    'month.short.4'  => 'Abr',
    'month.short.5'  => 'Mai',
    'month.short.6'  => 'Jun',
    'month.short.7'  => 'Jul',
    'month.short.8'  => 'Ago',
    'month.short.9'  => 'Set',
    'month.short.10' => 'Out',
    'month.short.11' => 'Nov',
    'month.short.12' => 'Dez',

    // =========================================================
    // Extrato Financeiro
    // =========================================================
    'statement.title'          => 'Extrato Financeiro',
    'statement.subtitle'       => 'Visão detalhada de receitas e despesas por período',
    'statement.period'         => 'Período',
    'statement.currency'       => 'Moeda',
    'statement.rate_date'      => 'Data da cotação',
    'statement.opening'        => 'Saldo Inicial',
    'statement.opening_hint'   => 'Saldo antes deste mês',
    'statement.total_in'       => 'Total de Receitas',
    'statement.total_in_hint'  => 'Entradas no mês',
    'statement.total_out'      => 'Total de Despesas',
    'statement.total_out_hint' => 'Saídas no mês',
    'statement.closing'        => 'Saldo Final',
    'statement.closing_hint'   => 'Saldo ao final do mês',
    'statement.col_date'       => 'Data',
    'statement.col_type'       => 'Tipo',
    'statement.col_desc'       => 'Descrição',
    'statement.col_cat'        => 'Categoria',
    'statement.col_dir'        => 'Direção',
    'statement.col_amount'     => 'Valor',
    'statement.col_balance'    => 'Saldo',
    'statement.dir_in'         => 'Entrada',
    'statement.dir_out'        => 'Saída',
    'statement.type_income'    => 'Receita',
    'statement.type_expense'   => 'Despesa',
    'statement.footer_total'   => 'Totais do mês',
    'statement.empty'          => 'Nenhuma movimentação financeira foi encontrada para o mês selecionado.',
    'statement.btn_print'      => 'Imprimir / Salvar como PDF',
    'statement.filter_month'   => 'Mês',
    'statement.filter_year'    => 'Ano',
    'statement.filter_apply'   => 'Aplicar',
    'statement.currency_note'  => 'Valores convertidos para :currency usando a cotação de :date. Os valores originais estão armazenados em suas respectivas moedas.',

    // =========================================================
    // Tour de Onboarding
    // =========================================================
    'onboarding.btn_show_guide'  => 'Mostrar Guia',
    'onboarding.btn_next'        => 'Próximo',
    'onboarding.btn_prev'        => 'Anterior',
    'onboarding.btn_done'        => 'Concluir',
    'onboarding.btn_skip'        => 'Pular',

    'onboarding.step_welcome_title'     => 'Bem-vindo ao Money Planner!',
    'onboarding.step_welcome_body'      => 'Este guia rápido mostra as principais funcionalidades. Você pode pular e reabrir pelo botão <strong>Mostrar Guia</strong>.',
    'onboarding.step_month_title'       => 'Resumo do Mês',
    'onboarding.step_month_body'        => 'Veja o mês atual de forma rápida: total de receitas, despesas e saldo mensal.',
    'onboarding.step_patrimony_title'   => 'Patrimônio Total',
    'onboarding.step_patrimony_body'    => 'Acompanhe seus ativos: reservas, criptos e outros patrimônios — convertidos para a moeda de exibição.',
    'onboarding.step_incomes_title'     => 'Receitas',
    'onboarding.step_incomes_body'      => 'Cadastre suas receitas aqui. Suporta lançamentos únicos e recorrentes.',
    'onboarding.step_expenses_title'    => 'Despesas',
    'onboarding.step_expenses_body'     => 'Registre despesas por categoria. Marque como fixas ou variáveis e configure recorrências.',
    'onboarding.step_budgets_title'     => 'Orçamentos',
    'onboarding.step_budgets_body'      => 'Defina um limite mensal por categoria e acompanhe o progresso em tempo real.',
    'onboarding.step_reserves_title'    => 'Reservas',
    'onboarding.step_reserves_body'     => 'Gerencie suas reservas financeiras — fundo de emergência, metas de poupança e mais.',
    'onboarding.step_btc_title'         => 'Cripto',
    'onboarding.step_btc_body'          => 'Acompanhe seu portfólio de criptomoedas com preço atual e cálculo de lucro/perda.',
    'onboarding.step_projections_title' => 'Projeções',
    'onboarding.step_projections_body'  => 'Veja receitas, despesas e patrimônio projetados para os próximos 12, 24 ou 36 meses.',
    'onboarding.step_consultant_title'  => 'Consultor IA',
    'onboarding.step_consultant_body'   => 'Pergunte qualquer coisa sobre suas finanças. O IA tem acesso aos seus dados e pode ajudar no planejamento.',
    'onboarding.step_done_title'        => 'Tudo pronto!',
    'onboarding.step_done_body'         => 'Agora você conhece as principais funcionalidades. Reabra este guia pelo botão <strong>Mostrar Guia</strong> no dashboard.',

    // =========================================================
    // Perfil
    // =========================================================
    'nav.profile'              => 'Perfil',
    'profile.title'            => 'Meu Perfil',
    'profile.subtitle'         => 'Gerencie suas informações pessoais e segurança',
    'profile.tab_info'         => 'Dados Pessoais',
    'profile.tab_password'     => 'Senha',
    'profile.name'             => 'Nome completo',
    'profile.email'            => 'E-mail',
    'profile.email_hint'       => 'O e-mail não pode ser alterado.',
    'profile.phone'            => 'Celular',
    'profile.photo_change'     => 'Alterar foto',
    'profile.photo_hint'       => 'JPG ou PNG · máx 2 MB',
    'profile.plan_label'       => 'Plano Atual',
    'profile.plan_free'        => 'Gratuito',
    'profile.registered_at'    => 'Membro desde',
    'profile.current_password' => 'Senha atual',
    'profile.new_password'     => 'Nova senha',
    'profile.confirm_password' => 'Confirmar nova senha',
    'profile.btn_change_password' => 'Alterar senha',

    'flash.profile.updated'          => 'Perfil atualizado com sucesso.',
    'flash.profile.password_changed' => 'Senha alterada com sucesso.',
    'flash.profile.photo_updated'    => 'Foto atualizada com sucesso.',
    'flash.profile.photo_error'      => 'Erro ao enviar a foto. Tente novamente.',

    'err.profile.name_required' => 'O nome é obrigatório.',
    'err.profile.name_max'      => 'O nome deve ter no máximo 100 caracteres.',
    'err.profile.password_wrong'=> 'A senha atual está incorreta.',
    'err.profile.photo_size'    => 'A foto deve ter menos de 2 MB.',
    'profile.plan_expires'        => 'Expira em',
    'err.profile.photo_type'    => 'Apenas arquivos JPG e PNG são permitidos.',

    // Feature gates
    'feature.upgrade_required' => 'Este recurso requer o plano Premium. Faça upgrade para desbloqueá-lo.',

    // Planos
    'nav.plans'                  => 'Planos',
    'plans.title'                => 'Planos e Preços',
    'plans.subtitle'             => 'Escolha o plano que se encaixa na sua necessidade',
    'plans.your_plan'            => 'Seu plano atual',
    'plans.free_forever'         => 'Grátis para sempre',
    'plans.per_month'            => 'mês',
    'plans.btn_current'          => 'Plano atual',
    'plans.btn_upgrade'          => 'Fazer Upgrade para Premium',
    'plans.btn_downgrade'        => 'Voltar para Gratuito',
    'plans.upgrade_soon'         => 'Pagamento em breve. Fique ligado!',
    'plans.upgrade_note'         => 'Integração de pagamento em breve.',
    'plans.feature_dashboard'    => 'Dashboard e Análises',
    'plans.feature_incomes'      => 'Receitas e Despesas',
    'plans.feature_expenses'     => 'Lançamentos Recorrentes',
    'plans.feature_reserves'     => 'Reservas Financeiras',
    'plans.feature_budgets'      => 'Orçamentos Mensais',
    'plans.feature_assets'       => 'Gestão de Patrimônio',

    // Nomes de features (exibidos na página de planos)
    'feature.crypto_module'        => 'Portfólio Cripto',
    'feature.ai_consultor'         => 'Consultor IA Financeiro',
    'feature.advanced_projections' => 'Projeções Avançadas',
    'feature.statement_pdf'        => 'Extrato Financeiro (PDF)',

    // =========================================================
    // Legal — Privacidade e Termos
    // =========================================================
    'legal.updated'         => 'Última atualização: :date',
    'legal.back_to_login'   => 'Voltar para login',
    'legal.privacy_link'    => 'Política de Privacidade',
    'legal.terms_link'      => 'Termos de Uso',
    'legal.disclaimer'      => 'Este documento foi redigido em conformidade com a Lei Geral de Proteção de Dados Pessoais (Lei nº 13.709/2018 — LGPD). Dúvidas ou solicitações devem ser direcionadas a osaparecidos16@gmail.com.',

    // ── Política de Privacidade ──────────────────────────────
    'legal.privacy.title'   => 'Política de Privacidade',
    'legal.privacy.intro'   => 'Esta Política de Privacidade descreve como Marcos Ortolani ("Controlador") coleta, utiliza, armazena e compartilha os dados pessoais dos usuários da plataforma Money Planner ("Serviço"), em conformidade com a LGPD.',

    'legal.privacy.s1_title' => 'Quem é o Controlador',
    'legal.privacy.s1_body'  => '<p>O Controlador dos dados pessoais é <strong>Marcos Ortolani</strong>, pessoa física responsável pela operação do Money Planner. Todo contato relacionado a privacidade, exercício de direitos ou incidentes deve ser feito pelo e-mail <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>.</p>',

    'legal.privacy.s2_title' => 'Dados pessoais que coletamos',
    'legal.privacy.s2_body'  => '<p>Coletamos apenas os dados estritamente necessários para prestar o Serviço:</p><ul><li><strong>Cadastro:</strong> nome, e-mail, telefone (opcional), senha (armazenada com hash bcrypt — nunca em texto claro) e foto de perfil (opcional).</li><li><strong>Dados financeiros que você registra:</strong> receitas, despesas, reservas, criptoativos, ativos patrimoniais, orçamentos e pessoas relacionadas. Todos estes dados são de sua titularidade e inserção manual.</li><li><strong>Dados técnicos:</strong> endereço IP, data/hora de acesso e identificador de sessão, usados exclusivamente para fins de segurança e auditoria.</li></ul>',

    'legal.privacy.s3_title' => 'Finalidades do tratamento',
    'legal.privacy.s3_body'  => '<p>Utilizamos seus dados para:</p><ul><li>Autenticar seu acesso e manter sua conta ativa.</li><li>Exibir, processar e projetar seus registros financeiros no painel.</li><li>Responder perguntas no módulo de Consultor IA (quando você optar por usá-lo).</li><li>Cumprir obrigações legais aplicáveis.</li></ul><p>Não utilizamos seus dados financeiros para fins publicitários, venda a terceiros ou perfilamento comportamental.</p>',

    'legal.privacy.s4_title' => 'Bases legais',
    'legal.privacy.s4_body'  => '<p>O tratamento dos seus dados se apoia nas seguintes bases legais previstas no art. 7º da LGPD:</p><ul><li><strong>Execução de contrato</strong> (art. 7º, V): para prestar o Serviço ao qual você aderiu ao se cadastrar.</li><li><strong>Consentimento</strong> (art. 7º, I): para funcionalidades opcionais, como o uso do Consultor IA e a coleta de analytics de uso.</li><li><strong>Cumprimento de obrigação legal</strong> (art. 7º, II): quando exigido por lei ou decisão judicial.</li></ul>',

    'legal.privacy.s5_title' => 'Compartilhamento com terceiros (subcontratados)',
    'legal.privacy.s5_body'  => '<p>Para operar o Serviço, contratamos prestadores que processam dados em nosso nome (operadores, na terminologia da LGPD):</p><ul><li><strong>OpenRouter</strong> — provedor de modelos de IA usados pelo Consultor IA. Quando você envia uma pergunta ao Consultor, o conteúdo da pergunta e um resumo contextual dos seus dados financeiros é enviado à OpenRouter para geração da resposta. A OpenRouter não armazena o conteúdo para treinamento.</li><li><strong>Provedor de hospedagem</strong> — responsável pela infraestrutura onde o banco de dados e a aplicação estão hospedados.</li><li><strong>Provedor de e-mail (SMTP)</strong> — usado apenas para envio de e-mails transacionais (recuperação de senha, confirmações).</li></ul><p>Não compartilhamos seus dados com terceiros para fins comerciais ou publicitários.</p>',

    'legal.privacy.s6_title' => 'Armazenamento, retenção e segurança',
    'legal.privacy.s6_body'  => '<p>Seus dados são armazenados em servidores contratados pelo Controlador, protegidos por controles de acesso e transmissão criptografada (TLS). Senhas são armazenadas com hash bcrypt. Mantemos seus dados enquanto sua conta estiver ativa. Após solicitação de exclusão, os dados são apagados em até 30 dias, salvo obrigação legal de retenção.</p>',

    'legal.privacy.s7_title' => 'Cookies e analytics',
    'legal.privacy.s7_body'  => '<p>Utilizamos cookies estritamente necessários para manter sua sessão autenticada e para a funcionalidade "Lembrar-me" no login. Esses cookies não requerem consentimento.</p><p>Futuramente, poderemos utilizar ferramentas de analytics (como Google Analytics 4) para entender padrões de uso agregado da plataforma. Esse uso dependerá do seu consentimento explícito, que poderá ser concedido ou revogado a qualquer momento nas configurações da sua conta.</p>',

    'legal.privacy.s8_title' => 'Seus direitos como titular (LGPD, art. 18)',
    'legal.privacy.s8_body'  => '<p>Você pode, a qualquer momento e gratuitamente:</p><ul><li>Confirmar a existência de tratamento dos seus dados.</li><li>Acessar os dados que mantemos sobre você.</li><li>Corrigir dados incompletos, inexatos ou desatualizados.</li><li>Solicitar a anonimização, bloqueio ou eliminação de dados desnecessários ou tratados em desconformidade.</li><li>Solicitar a portabilidade dos seus dados.</li><li>Revogar o consentimento previamente concedido.</li><li>Solicitar a eliminação da sua conta e dos dados tratados com base no consentimento.</li></ul><p>Para exercer qualquer desses direitos, envie uma solicitação para <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>. Responderemos no prazo máximo de 15 dias corridos.</p>',

    'legal.privacy.s9_title' => 'Transferência internacional de dados',
    'legal.privacy.s9_body'  => '<p>Alguns subcontratados (em especial a OpenRouter) podem processar dados em servidores localizados fora do Brasil. Essa transferência observa as hipóteses previstas no art. 33 da LGPD e inclui mecanismos contratuais de proteção equivalentes aos aplicados no território nacional.</p>',

    'legal.privacy.s10_title' => 'Alterações nesta Política',
    'legal.privacy.s10_body'  => '<p>Esta Política pode ser atualizada para refletir mudanças no Serviço ou na legislação aplicável. Mudanças relevantes serão comunicadas pelo e-mail cadastrado ou por aviso no painel. A versão vigente estará sempre disponível nesta página, com a data da última atualização.</p>',

    // ── Termos de Uso ────────────────────────────────────────
    'legal.terms.title'   => 'Termos de Uso',
    'legal.terms.intro'   => 'Estes Termos de Uso regulam a relação entre você (usuário) e Marcos Ortolani (operador do Money Planner). Ao criar uma conta, você declara ter lido, compreendido e aceito integralmente as condições descritas abaixo.',

    'legal.terms.s1_title' => 'Aceitação dos termos',
    'legal.terms.s1_body'  => '<p>O uso do Money Planner está condicionado ao aceite destes Termos e da Política de Privacidade. Se você não concordar com qualquer disposição, não deve criar conta nem utilizar o Serviço.</p>',

    'legal.terms.s2_title' => 'Descrição do Serviço',
    'legal.terms.s2_body'  => '<p>Money Planner é uma plataforma de gestão financeira pessoal que permite ao usuário registrar receitas, despesas, reservas, criptoativos e outros ativos, visualizar projeções e interagir com um Consultor IA sobre seus próprios dados. O Serviço é oferecido em modalidade gratuita, com possibilidade futura de planos pagos para recursos adicionais.</p>',

    'legal.terms.s3_title' => 'Cadastro e responsabilidade da conta',
    'legal.terms.s3_body'  => '<p>Para utilizar o Serviço, você deve fornecer dados verdadeiros no cadastro e manter suas credenciais em sigilo. Você é o único responsável por todas as atividades realizadas em sua conta. Suspeita de acesso não autorizado deve ser comunicada imediatamente para <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>.</p>',

    'legal.terms.s4_title' => 'Uso permitido',
    'legal.terms.s4_body'  => '<p>Você se compromete a utilizar o Serviço exclusivamente para fins pessoais lícitos. É vedado:</p><ul><li>Tentar obter acesso não autorizado a contas de terceiros, ao banco de dados ou à infraestrutura.</li><li>Realizar engenharia reversa, scraping ou automatização abusiva da aplicação.</li><li>Utilizar o Serviço para processar dados de terceiros sem autorização.</li><li>Inserir conteúdo ilegal, ofensivo ou que infrinja direitos de terceiros.</li></ul>',

    'legal.terms.s5_title' => 'Titularidade dos dados',
    'legal.terms.s5_body'  => '<p>Todos os registros financeiros, orçamentos, reservas e demais dados inseridos por você permanecem de sua titularidade. O operador atua apenas como mantenedor da infraestrutura que armazena e processa esses dados em seu benefício.</p>',

    'legal.terms.s6_title' => 'Disponibilidade e ausência de SLA',
    'legal.terms.s6_body'  => '<p>O Serviço é prestado em regime de melhor esforço ("best effort"). Não há garantia formal de disponibilidade contínua (SLA). Manutenções programadas ou emergenciais podem ocorrer sem aviso prévio. Eventuais indisponibilidades serão corrigidas o mais rápido possível, mas não geram direito a indenização.</p>',

    'legal.terms.s7_title' => 'Aviso importante — não é aconselhamento financeiro',
    'legal.terms.s7_body'  => '<p>As informações, projeções e respostas geradas pelo Money Planner, incluindo aquelas produzidas pelo Consultor IA, <strong>não constituem aconselhamento financeiro, tributário, contábil ou jurídico</strong>. Elas são apenas ferramentas de organização pessoal. Decisões de investimento, crédito, tributação ou semelhantes devem ser tomadas com apoio de um profissional habilitado. O operador não se responsabiliza por decisões financeiras tomadas com base no Serviço.</p>',

    'legal.terms.s8_title' => 'Encerramento da conta',
    'legal.terms.s8_body'  => '<p>Você pode encerrar sua conta a qualquer momento, solicitando a exclusão por e-mail. O operador pode suspender ou encerrar contas que violem estes Termos, com notificação prévia quando possível. Após o encerramento, os dados são excluídos conforme definido na Política de Privacidade.</p>',

    'legal.terms.s9_title' => 'Limitação de responsabilidade',
    'legal.terms.s9_body'  => '<p>Na máxima extensão permitida pela legislação brasileira, o operador não se responsabiliza por danos indiretos, lucros cessantes ou perdas financeiras decorrentes do uso ou indisponibilidade do Serviço, ressalvados os casos de dolo ou culpa grave. O uso do Serviço é por sua conta e risco.</p>',

    'legal.terms.s10_title' => 'Lei aplicável e foro',
    'legal.terms.s10_body'  => '<p>Estes Termos são regidos pelas leis da República Federativa do Brasil. Fica eleito o foro da comarca do domicílio do operador para dirimir eventuais controvérsias, salvo direito garantido por lei ao consumidor de escolher outro foro.</p>',
];
