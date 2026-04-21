<?php
// =============================================================
// Money Planner v2 — Translations: English (en)
// =============================================================

return [

    // =========================================================
    // Navigation
    // =========================================================
    'nav.dashboard'   => 'Dashboard',
    'nav.people'      => 'People',
    'nav.incomes'     => 'Incomes',
    'nav.expenses'    => 'Expenses',
    'nav.budgets'     => 'Budgets',
    'nav.reserves'    => 'Reserves',
    'nav.btc'         => 'BTC',
    'nav.assets'      => 'Assets',
    'nav.rates'       => 'Exchange Rates',
    'nav.projections' => 'Projections',
    'nav.statement'   => 'Statement',
    'nav.logout'      => 'Logout',
    'nav.toggle_lang' => 'Português',
    'nav.tools'       => 'Tools',
    'nav.consultant'  => 'Consultant',

    // =========================================================
    // Financial Consultant
    // =========================================================
    'consultant.title'              => 'Financial Consultant',
    'consultant.subtitle'           => 'Financial analysis and Money Planner questions',
    'consultant.welcome'            => "Hello! I'm your financial consultant. I have access to your data and can analyze your budget, answer general finance questions, and help with Money Planner. How can I help?",
    'consultant.placeholder'        => 'Type your question...',
    'consultant.send'               => 'Send',
    'consultant.clear'              => 'New conversation',
    'consultant.scope_hint'         => 'The consultant answers finance questions, your data, and Money Planner.',
    'consultant.off_topic'          => 'I can only answer questions about finance and Money Planner.',
    'consultant.api_error'          => 'Could not get a response right now. Please try again.',
    'consultant.api_not_configured' => 'The consultant is not configured yet. Contact the administrator.',
    'consultant.network_error'      => 'Connection error. Please try again.',

    // =========================================================
    // Authentication
    // =========================================================
    'auth.login'               => 'Sign in',
    'auth.register'            => 'Create account',
    'auth.logout'              => 'Logout',
    'auth.forgot_password'     => 'Forgot my password',
    'auth.reset_password'      => 'Reset password',
    'auth.email'               => 'Email',
    'auth.password'            => 'Password',
    'auth.confirm_password'    => 'Confirm password',
    'auth.name'                => 'Full name',
    'auth.phone'               => 'Phone',
    'auth.language'            => 'Language',
    'auth.consent_label'       => 'I have read and accept the :privacy and the :terms.',
    'auth.no_account'          => "Don't have an account?",
    'auth.have_account'        => 'Already have an account?',
    'auth.remember_password'   => 'Remember your password?',
    'auth.send_reset_link'     => 'Send recovery link',
    'auth.reset_your_password' => 'Create a new password',
    'auth.new_password'        => 'New password',
    'auth.confirm_new_password'=> 'Confirm new password',
    'auth.save_password'       => 'Save new password',
    'auth.subtitle'            => 'Personal financial planning',
    'auth.password_hint'       => 'At least 8 characters.',
    'auth.phone_optional'      => '(optional)',
    'auth.forgot_hint'         => 'Enter your email to receive a recovery link.',
    'auth.lang_pt'             => '🇧🇷 Português',
    'auth.lang_en'             => '🇺🇸 English',
    'auth.remember_me'         => 'Keep me signed in',
    'auth.login_required'      => 'Please sign in to continue.',

    // =========================================================
    // Validation
    // =========================================================
    'validation.required'            => 'The :field field is required.',
    'validation.email'               => 'Please enter a valid email.',
    'validation.password_min'        => 'Password must be at least 8 characters.',
    'validation.password_confirm'    => 'Passwords do not match.',
    'validation.consent_required'    => 'To create your account, you must read and accept the Privacy Policy and Terms of Use.',
    'validation.email_taken'         => 'This email is already registered.',
    'validation.invalid_credentials' => 'Incorrect email or password.',
    'validation.account_inactive'    => 'Account inactive. Please contact support.',
    'validation.token_invalid'       => 'Invalid or expired link. Please request a new one.',

    // =========================================================
    // Auth messages
    // =========================================================
    'msg.registered'          => 'Account created successfully! Please sign in.',
    'msg.password_reset_sent' => 'If the email is registered, you will receive a link shortly.',
    'msg.password_reset_ok'   => 'Password reset successfully! Please sign in.',
    'msg.logged_out'          => 'You have been signed out.',
    'msg.lang_changed'        => 'Language changed successfully.',

    // =========================================================
    // Common (buttons, labels, status)
    // =========================================================
    'btn.save'        => 'Save Changes',
    'btn.create'      => 'Register',
    'btn.cancel'      => 'Cancel',
    'btn.edit'        => 'Edit',
    'btn.delete'      => 'Delete',
    'btn.deactivate'  => 'Deactivate',
    'btn.reactivate'  => 'Reactivate',
    'btn.refresh'     => 'Refresh',
    'btn.confirm'     => 'Confirm',

    'status.active'     => 'Active',
    'status.inactive'   => 'Inactive',
    'status.active_f'   => 'Active',
    'status.inactive_f' => 'Inactive',

    'lbl.id'          => '#',
    'lbl.name'        => 'Name',
    'lbl.description' => 'Description',
    'lbl.amount'      => 'Amount',
    'lbl.currency'    => 'Currency',
    'lbl.type'        => 'Type',
    'lbl.status'      => 'Status',
    'lbl.actions'     => 'Actions',
    'lbl.created'     => 'Registered',
    'lbl.date'        => 'Date',
    'lbl.start_date'  => 'Start Date',
    'lbl.end_date'    => 'End Date',
    'lbl.notes'       => 'Notes',
    'lbl.optional'    => '(optional)',
    'lbl.equiv_aed'   => 'Equiv. AED',
    'lbl.total_aed'   => 'Total in AED (active)',
    'lbl.rate_used'   => 'Rate used',
    'lbl.none'        => '— None —',
    'lbl.none_f'      => '— None —',
    'lbl.origin'      => 'Origin',
    'lbl.variation'   => 'Change',
    'lbl.show_auto'   => 'Show automatic',
    'lbl.hide_auto'   => 'Hide automatic',
    'lbl.show_past'   => 'Show past',
    'lbl.hide_past'   => 'Hide past',
    'lbl.auto_badge'  => 'Automatic',

    'confirm.deactivate' => 'Deactivate ":name"?',
    'confirm.delete'     => 'Delete ":name"?',
    'empty.first'        => 'Register the first one.',
    'empty.first_f'      => 'Register the first one.',

    // =========================================================
    // People
    // =========================================================
    'people.title'           => 'People',
    'people.subtitle'        => 'Manage people linked to incomes and expenses',
    'people.new'             => 'New Person',
    'people.edit'            => 'Edit Person',
    'people.empty'           => 'No people registered.',
    'people.name_placeholder'=> 'Full name',
    'people.name_hint'       => 'Maximum 100 characters.',

    'flash.person.created'    => 'Person registered.',
    'flash.person.updated'    => 'Person updated.',
    'flash.person.deactivated'=> 'Person deactivated.',
    'flash.person.reactivated'=> 'Person reactivated.',
    'flash.person.not_found'  => 'Person not found.',

    'err.person.name_required' => 'Name is required.',
    'err.person.name_max'      => 'Name must be at most 100 characters.',

    // =========================================================
    // Incomes
    // =========================================================
    'income.title'            => 'Incomes',
    'income.subtitle'         => 'Unique and recurring incomes',
    'income.new'              => 'New Income',
    'income.edit'             => 'Edit Income',
    'income.empty'            => 'No incomes registered.',
    'income.col_person'       => 'Person',
    'income.col_type'         => 'Type',
    'income.col_start'        => 'Start',
    'income.col_end'          => 'End',
    'income.person_label'     => 'Person',
    'income.entry_type'       => 'Entry Type',
    'income.type_unique'      => 'One-time',
    'income.type_recurring'   => 'Recurring (monthly)',
    'income.end_hint'         => 'Only for recurring incomes.',
    'income.no_people'        => 'No active people found.',
    'income.no_people_link'   => 'Register a person',
    'income.no_people_suffix' => 'before adding incomes.',
    'income.desc_placeholder' => 'e.g.: Salary, Freelance, Rent...',

    'flash.income.created'       => 'Income registered.',
    'flash.income.updated'       => 'Income updated.',
    'flash.income.deleted'       => 'Income deleted.',
    'flash.income.not_found'     => 'Income not found.',
    'flash.income.auto_generated'=> 'Auto-generated incomes cannot be edited.',
    'flash.income.cannot_delete' => 'Cannot delete this income.',

    'err.income.person_invalid'  => 'Invalid person.',
    'err.income.desc_required'   => 'Description is required.',
    'err.income.desc_max'        => 'Description must be at most 255 characters.',
    'err.income.amount_invalid'  => 'Amount must be a positive number.',
    'err.income.currency_invalid'=> 'Invalid currency.',
    'err.income.start_required'  => 'Start date is required.',
    'err.income.end_required'    => 'End date is required for recurring incomes.',
    'err.income.end_invalid'     => 'End date must be equal to or after the start date.',

    // =========================================================
    // Expenses
    // =========================================================
    'expense.title'           => 'Expenses',
    'expense.subtitle'        => 'Unique and recurring expenses',
    'expense.new'             => 'New Expense',
    'expense.edit'            => 'Edit Expense',
    'expense.empty'           => 'No expenses registered.',
    'expense.col_category'    => 'Category',
    'expense.col_nature'      => 'Nature',
    'expense.col_type'        => 'Type',
    'expense.col_start'       => 'Start',
    'expense.col_end'         => 'End',
    'expense.category_label'  => 'Category',
    'expense.nature_label'    => 'Nature',
    'expense.nature_fixed'    => 'Fixed',
    'expense.nature_variable' => 'Variable',
    'expense.entry_type'      => 'Entry Type',
    'expense.type_unique'     => 'One-time',
    'expense.type_recurring'  => 'Recurring',
    'expense.recurrence_label'        => 'Repeat every',
    'expense.recurrence_months'       => 'Month(s)',
    'expense.recurrence_weeks'        => 'Week(s)',
    'expense.recurrence_monthly'      => 'Every month',
    'expense.recurrence_weekly'       => 'Every week',
    'expense.recurrence_every_months' => 'Every :n months',
    'expense.recurrence_every_weeks'  => 'Every :n weeks',
    'expense.end_hint'        => 'Only for recurring expenses.',
    'expense.desc_placeholder'=> 'e.g.: Rent, Supermarket, Gym...',

    'expense.cat.housing'        => 'Housing',
    'expense.cat.food'           => 'Food',
    'expense.cat.transport'      => 'Transport',
    'expense.cat.health'         => 'Health',
    'expense.cat.education'      => 'Education',
    'expense.cat.leisure'        => 'Leisure',
    'expense.cat.clothing'       => 'Clothing',
    'expense.cat.utilities'      => 'Utilities',
    'expense.cat.insurance'      => 'Insurance',
    'expense.cat.credit_card'    => 'Credit Card',
    'expense.cat.family_support' => 'Family Support',
    'expense.cat.other'          => 'Other',

    'flash.expense.created'       => 'Expense registered.',
    'flash.expense.updated'       => 'Expense updated.',
    'flash.expense.deleted'       => 'Expense deleted.',
    'flash.expense.not_found'     => 'Expense not found.',
    'flash.expense.auto_generated'=> 'Auto-generated expenses cannot be edited.',
    'flash.expense.cannot_delete' => 'Cannot delete this expense.',

    'err.expense.person_invalid'   => 'Invalid person.',
    'err.expense.desc_required'    => 'Description is required.',
    'err.expense.desc_max'         => 'Description must be at most 255 characters.',
    'err.expense.cat_invalid'      => 'Invalid category.',
    'err.expense.amount_invalid'   => 'Amount must be a positive number.',
    'err.expense.currency_invalid' => 'Invalid currency.',
    'err.expense.start_required'   => 'Start date is required.',
    'err.expense.end_required'     => 'End date is required for recurring expenses.',
    'err.expense.end_invalid'      => 'End date must be equal to or after the start date.',
    'err.expense.interval_invalid' => 'Repeat interval must be between 1 and 52.',

    // =========================================================
    // Budgets
    // =========================================================
    'budget.title'           => 'Budgets',
    'budget.subtitle'        => 'Monthly variable expense planning by category',
    'budget.new'             => 'New Budget',
    'budget.edit'            => 'Edit Budget',
    'budget.empty'           => 'No budgets registered.',
    'budget.add_another'     => 'Add another category',
    'budget.all_used'        => 'All categories already have a budget.',
    'budget.col_category'    => 'Category',
    'budget.col_amount'      => 'Monthly Budget',
    'budget.col_actual'      => 'Spent this month (AED)',
    'budget.col_usage'       => 'Usage',
    'budget.category_label'  => 'Category',
    'budget.category_fixed'  => 'cannot be changed',
    'budget.amount_label'    => 'Planned monthly amount',
    'budget.projection_note' => 'Budgets are used in projections as a baseline for variable categories with no recurring expense. They do not represent real expenses.',
    'budget.form_hint'       => 'The budget substitutes the variable recurring expense in projections when no expense is registered for the category in a given month.',

    'flash.budget.created'   => 'Budget registered.',
    'flash.budget.updated'   => 'Budget updated.',
    'flash.budget.deleted'   => 'Budget deleted.',
    'flash.budget.not_found' => 'Budget not found.',

    'err.budget.category_invalid' => 'Invalid category.',
    'err.budget.category_exists'  => 'A budget for this category already exists.',
    'err.budget.amount_invalid'   => 'Amount must be a positive number.',
    'err.budget.currency_invalid' => 'Invalid currency.',

    'dashboard.budget_title'  => 'Monthly Budget',
    'dashboard.budget_manage' => 'Manage',

    // =========================================================
    // Reserves
    // =========================================================
    'reserve.title'              => 'Reserves',
    'reserve.subtitle'           => 'Current balance of your financial reserves',
    'reserve.new'                => 'New Reserve',
    'reserve.edit'               => 'Edit Reserve',
    'reserve.empty'              => 'No reserves registered.',
    'reserve.col_original'       => 'Original Balance',
    'reserve.col_current'        => 'Current Balance',
    'reserve.col_origin'         => 'Origin',
    'reserve.balance_label'      => 'Initial balance',
    'reserve.balance_hint'       => 'Amount available at registration.',
    'reserve.from_balance_title' => 'Origin of initial balance',
    'reserve.from_balance_no'    => 'Extra deposit',
    'reserve.from_balance_no_hint'  => '(new resource)',
    'reserve.from_balance_yes'   => 'From current balance',
    'reserve.from_balance_yes_hint' => '(set aside from balance)',
    'reserve.from_balance_hint'  => 'Indicates if the initial balance came from existing incomes.',
    'reserve.edit_balance_info'  => 'The balance is managed by :link. To change the balance, register a deposit or withdrawal.',
    'reserve.edit_balance_link'  => 'movements',
    'reserve.origin_balance'     => 'From balance',
    'reserve.origin_extra'       => 'Extra',

    'reserve.type.emergency'  => 'Emergency',
    'reserve.type.savings'    => 'Savings',
    'reserve.type.investment' => 'Investment',
    'reserve.type.travel'     => 'Travel',
    'reserve.type.other'      => 'Other',

    'flash.reserve.created'    => 'Reserve registered.',
    'flash.reserve.updated'    => 'Reserve updated.',
    'flash.reserve.deactivated'=> 'Reserve deactivated.',
    'flash.reserve.reactivated'=> 'Reserve reactivated.',
    'flash.reserve.not_found'  => 'Reserve not found.',
    'flash.reserve.inactive'   => 'Reserve not found or inactive.',

    'err.reserve.name_required'   => 'Name is required.',
    'err.reserve.name_max'        => 'Name must be at most 100 characters.',
    'err.reserve.type_invalid'    => 'Invalid reserve type.',
    'err.reserve.currency_invalid'=> 'Invalid currency.',
    'err.reserve.balance_invalid' => 'Balance must be a number greater than or equal to zero.',

    // =========================================================
    // Reserve Movements
    // =========================================================
    'movement.title'           => 'Movements — :name',
    'movement.col_date'        => 'Date',
    'movement.col_type'        => 'Type',
    'movement.col_amount'      => 'Amount',
    'movement.col_link'        => 'Link',
    'movement.col_notes'       => 'Notes',
    'movement.empty'           => 'No movements registered.',
    'movement.available'       => 'Available: :amount :currency',

    'movement.btn_deposit'  => 'Deposit',
    'movement.btn_withdraw' => 'Withdraw to balance',
    'movement.btn_pay'      => 'Pay with reserve',

    'movement.type.deposit'             => 'Deposit',
    'movement.type.withdraw_to_balance' => 'Withdrawal to balance',
    'movement.type.pay_with_reserve'    => 'Payment with reserve',

    'movement.deposit.title'          => 'Register Deposit',
    'movement.deposit.confirm'        => 'Confirm Deposit',
    'movement.deposit.source_label'   => 'Deposit source',
    'movement.deposit.source_extra'   => 'Extra deposit (does not affect current balance)',
    'movement.deposit.source_balance' => 'From current balance (creates an expense automatically)',
    'movement.deposit.transfer_desc'  => 'Transfer to reserve: :name',
    'movement.withdraw.title'   => 'Withdraw to Balance',
    'movement.withdraw.confirm' => 'Confirm Withdrawal',
    'movement.withdraw.warning' => 'An <strong>income</strong> will be created automatically for the withdrawn amount.',
    'movement.pay.title'        => 'Pay with Reserve',
    'movement.pay.confirm'      => 'Confirm Payment',
    'movement.pay.warning'      => 'An <strong>expense</strong> will be created automatically for the payment amount. The reserve balance will be deducted.',
    'movement.pay.desc_label'   => 'Payment description',
    'movement.pay.desc_placeholder' => 'e.g.: Flight ticket, car repair...',

    'flash.movement.deposit_ok'  => 'Deposit registered successfully.',
    'flash.movement.withdraw_ok' => 'Withdrawal registered. Income created automatically.',
    'flash.movement.pay_ok'      => 'Payment registered. Expense created automatically.',
    'flash.movement.amount_zero' => 'Amount must be greater than zero.',
    'flash.movement.insufficient'=> 'Insufficient reserve balance.',
    'flash.movement.desc_req'    => 'Payment description is required.',
    'flash.movement.error'       => 'Error registering operation.',

    // =========================================================
    // Crypto (formerly BTC)
    // =========================================================
    'nav.crypto'            => 'Crypto',

    'crypto.title'          => 'Crypto Holdings',
    'crypto.subtitle'       => 'Your cryptocurrency portfolio and real-time valuations',
    'crypto.new'            => 'New Record',
    'crypto.total'          => 'Total Cryptos',
    'crypto.empty'          => 'No crypto records.',
    'crypto.col_symbol'     => 'Crypto',
    'crypto.col_qty'        => 'Quantity',
    'crypto.col_current_usd'=> 'Current value (USD)',
    'crypto.rate'           => 'Rate',

    // btc.* keys kept for backward compat (forms, flash messages, errors)
    'btc.title'           => 'Crypto Holdings',
    'btc.subtitle'        => 'Your cryptocurrency portfolio and real-time valuations',
    'btc.new'             => 'New Record',
    'btc.edit'            => 'Edit Crypto Record',
    'btc.form_new'        => 'New Crypto Record',
    'btc.empty'           => 'No crypto records.',
    'btc.add_first'       => 'Add the first one.',
    'btc.col_notes'       => 'Notes',
    'btc.col_qty'         => 'Quantity',
    'btc.col_buy_price'   => 'Purchase price (USD)',
    'btc.col_current_usd' => 'Current value (USD)',
    'btc.col_current_aed' => 'Current value (AED)',
    'btc.col_buy_date'    => 'Purchase date',
    'btc.amount_label'    => 'Quantity',
    'btc.amount_hint'     => 'Use up to 8 decimal places.',
    'btc.buy_price_label' => 'Purchase price in USD (unit)',
    'btc.buy_price_hint'  => 'Unit price at purchase time.',
    'btc.buy_date_label'  => 'Purchase date',
    'btc.notes_placeholder'=> 'e.g.: Binance, Cold Wallet, Monthly purchase...',
    'btc.confirm_delete'  => 'Delete this crypto record?',

    'flash.btc.created'   => 'Record registered.',
    'flash.btc.updated'   => 'Record updated.',
    'flash.btc.deleted'   => 'Record deleted.',
    'flash.btc.not_found' => 'Record not found.',

    'err.btc.symbol_invalid' => 'Invalid cryptocurrency selected.',
    'err.btc.qty_invalid'    => 'Quantity must be a positive number.',
    'err.btc.price_invalid'  => 'Purchase price must be a number greater than or equal to zero.',
    'err.btc.date_required'  => 'Purchase date is required.',

    'dashboard.crypto'      => 'Cryptos',

    // =========================================================
    // Assets
    // =========================================================
    'asset.title'           => 'Assets',
    'asset.subtitle'        => 'Registered properties and assets',
    'asset.new'             => 'New Asset',
    'asset.edit'            => 'Edit Asset',
    'asset.form_new'        => 'New Asset',
    'asset.empty'           => 'No assets registered.',
    'asset.col_value'       => 'Value',
    'asset.col_description' => 'Description',
    'asset.value_label'     => 'Value',
    'asset.value_hint'      => 'Current estimated market value.',
    'asset.name_placeholder'=> 'e.g.: Dubai Apartment, Honda Civic...',
    'asset.desc_placeholder'=> 'Additional details about the asset...',

    'asset.type.imovel'    => 'Property',
    'asset.type.automovel' => 'Vehicle',
    'asset.type.outro'     => 'Other',

    'flash.asset.created'    => 'Asset registered.',
    'flash.asset.updated'    => 'Asset updated.',
    'flash.asset.deactivated'=> 'Asset deactivated.',
    'flash.asset.reactivated'=> 'Asset reactivated.',
    'flash.asset.not_found'  => 'Asset not found.',

    'err.asset.name_required'   => 'Name is required.',
    'err.asset.name_max'        => 'Name must be at most 100 characters.',
    'err.asset.type_invalid'    => 'Invalid asset type.',
    'err.asset.amount_invalid'  => 'Value must be a number greater than or equal to zero.',
    'err.asset.currency_invalid'=> 'Invalid currency.',

    // =========================================================
    // Dashboard
    // =========================================================
    'dashboard.title'         => 'Dashboard',
    'dashboard.welcome'       => 'Welcome, :name!',
    'dashboard.stage1'        => 'Authentication configured. More features coming soon.',
    'dashboard.month_income'  => "This month's income",
    'dashboard.month_expense' => "This month's expenses",
    'dashboard.month_balance' => "This month's balance",
    'dashboard.accumulated_title' => 'Accumulated balance',
    'dashboard.accumulated_hint'  => 'Income − expenses projected to month-end (fiat only). Excludes reserves, crypto and assets.',
    'dashboard.reserves'      => 'Reserves',
    'dashboard.btc'           => 'Cryptos',
    'dashboard.assets'        => 'Assets',
    'dashboard.assets_hint'   => 'Properties, vehicles and others',
    'dashboard.total'         => 'Total Net Worth',
    'dashboard.total_hint'    => 'Reserves + BTC + Assets',
    'dashboard.rates_title'   => "Today's rates",
    'dashboard.rates_history' => 'View history',
    'dashboard.rates_empty'   => 'No rate registered.',
    'dashboard.rates_fetch'   => 'Fetch now',
    'dashboard.chart_title'   => 'Monthly overview',
    'dashboard.quick_links'   => 'Quick links',
    'dashboard.new_income'    => 'New Income',
    'dashboard.new_expense'   => 'New Expense',
    'dashboard.new_reserve'   => 'New Reserve',
    'dashboard.new_asset'     => 'New Asset',
    'dashboard.see_projections'=> 'View Projections',

    // =========================================================
    // Projections
    // =========================================================
    'display.currency'           => 'Display Currency',

    'projection.title'          => 'Financial Projections',
    'projection.subtitle'       => 'All in :currency · Rate from :date',
    'projection.subtitle_nodate'=> 'All in :currency',
    'projection.period'         => ':months months',
    'projection.total_income'   => 'Total Income',
    'projection.total_expense'  => 'Total Expenses',
    'projection.total_balance'  => 'Accumulated Balance',
    'projection.final_patrimony'=> 'Final Net Worth',
    'projection.final_hint'     => 'balance + reserves + BTC + assets',
    'projection.in_months'      => 'in :months months',
    'projection.at_end'         => 'at the end of :months months',
    'projection.col_month'      => 'Month',
    'projection.col_income'     => 'Income',
    'projection.col_expense'    => 'Expenses',
    'projection.col_saldo'      => 'Month Balance',
    'projection.col_accumulated'=> 'Accum. Balance',
    'projection.col_reserves'   => 'Reserves',
    'projection.col_btc'        => 'BTC',
    'projection.col_assets'     => 'Assets',
    'projection.col_total'      => 'Grand Total',
    'projection.evolution'      => ':months months evolution',
    'projection.table_title'    => 'Monthly Cash Flow (:currency)',
    'projection.wealth_title'   => 'Current Wealth',
    'projection.wealth_note'    => 'Current balances in AED. They vary as reserves, rates and assets are updated.',
    'projection.values_aed'     => 'Values in AED',
    'projection.values_in'      => 'Values in :currency',
    'projection.chart_y1'       => 'Income / Expenses (:currency)',
    'projection.chart_y2'       => 'Accumulated / Net Worth (:currency)',
    'projection.chart_income'   => 'Income',
    'projection.chart_expense'  => 'Expenses',
    'projection.chart_accum'    => 'Accumulated Balance',
    'projection.chart_total'    => 'Total Net Worth',

    // =========================================================
    // Exchange Rates
    // =========================================================
    'rates.title'      => "Today's Rates",
    'rates.subtitle'   => 'Exchange rates used in projections',
    'rates.update'     => 'Update Rates',
    'rates.no_rates'   => 'No rates found.',
    'rates.fetch_now'  => 'Click here to fetch rates now.',
    'rates.history'    => 'Recent History',
    'rates.date'       => 'Rate date:',
    'rates.saved'      => 'Saved at:',
    'rates.col_date'   => 'Date',
    'rates.fetch_ok'          => 'Rates updated successfully at :datetime.',
    'rates.fetch_error'       => 'Could not fetch rates. Check your connection and try again.',
    'rates.indexes_title'     => 'Brazilian Financial Indexes',
    'rates.index_cdi'         => 'CDI',
    'rates.index_selic'       => 'SELIC',
    'rates.index_ipca'        => 'IPCA',
    'rates.index_updated'     => 'Updated: :date',
    'rates.index_period_annual'=> 'Annual reference',
    'rates.indexes_note'      => 'Annual reference values used only for yield estimation on reserves. Updated automatically with exchange rates.',

    'reserve.movements_btn' => 'Movements',
    'movement.history'      => 'Movement History',

    // =========================================================
    // Yield Projection
    // =========================================================
    'yield.enabled_label'        => 'Project yield for this reserve',
    'yield.enabled_hint'         => 'When enabled, the system estimates yield based on the configured rate. This is an estimation only.',
    'yield.type_label'           => 'Yield Type',
    'yield.type.fixed'           => 'Fixed Rate',
    'yield.type.cdi'             => '% of CDI (Brazil Only)',
    'yield.type.selic'           => '% of SELIC (Brazil Only)',
    'yield.type.ipca_plus'       => 'IPCA + Rate (Brazil Only)',
    'yield.rate_value_label'     => 'Rate Value',
    'yield.frequency_label'      => 'Rate Frequency',
    'yield.frequency.monthly'    => 'Monthly',
    'yield.frequency.annual'     => 'Yearly',
    'yield.cdi_pct_label'        => 'CDI Percentage',
    'yield.selic_pct_label'      => 'SELIC Percentage',
    'yield.ipca_rate_label'      => 'IPCA Additional Spread',
    'yield.start_date_label'     => 'Yield Start Date',
    'yield.start_date_hint'      => 'Leave blank to use the reserve creation date.',
    'yield.mode_compound_note'   => 'Calculation mode: Compound interest (monthly cycle).',
    'yield.brazil_only_badge'    => 'Brazil Only',
    'yield.index_current'        => 'Current :name: :value% p.a.',
    'yield.example.cdi'          => 'e.g.: 110 = 110% of CDI',
    'yield.example.selic'        => 'e.g.: 100 = 100% of SELIC',
    'yield.example.ipca'         => 'e.g.: 6 = IPCA + 6% p.a.',
    'yield.example.fixed_monthly'=> 'e.g.: 1 = 1% per month',
    'yield.example.fixed_annual' => 'e.g.: 12 = 12% per year',

    'yield.summary_title'        => 'Yield Projection',
    'yield.principal_label'      => 'Principal Balance',
    'yield.estimated_label'      => 'Estimated Yield',
    'yield.projected_label'      => 'Projected Total',
    'yield.per_year'             => 'p.a.',
    'yield.since'                => 'Since :date',
    'yield.type_badge.fixed'     => 'Fixed Rate',
    'yield.type_badge.cdi'       => 'CDI',
    'yield.type_badge.selic'     => 'SELIC',
    'yield.type_badge.ipca_plus' => 'IPCA+',
    'yield.col_yield'            => 'Yield',
    'yield.badge_tooltip'        => 'Yield projection enabled',
    'yield.disclaimer'           => 'Projected values are estimated and may differ from actual financial institution calculations.',

    'err.yield.type_invalid'        => 'Invalid yield type.',
    'err.yield.rate_invalid'        => 'Rate value must be a positive number.',
    'err.yield.frequency_invalid'   => 'Invalid rate frequency.',
    'err.yield.start_date_invalid'  => 'Start date must be a valid date.',

    // =========================================================
    // Months (abbreviations)
    // =========================================================
    'month.short.1'  => 'Jan',
    'month.short.2'  => 'Feb',
    'month.short.3'  => 'Mar',
    'month.short.4'  => 'Apr',
    'month.short.5'  => 'May',
    'month.short.6'  => 'Jun',
    'month.short.7'  => 'Jul',
    'month.short.8'  => 'Aug',
    'month.short.9'  => 'Sep',
    'month.short.10' => 'Oct',
    'month.short.11' => 'Nov',
    'month.short.12' => 'Dec',

    // =========================================================
    // Statement (Extrato)
    // =========================================================
    'statement.title'          => 'Financial Statement',
    'statement.subtitle'       => 'Detailed view of incomes and expenses by period',
    'statement.period'         => 'Period',
    'statement.currency'       => 'Currency',
    'statement.rate_date'      => 'Exchange rate date',
    'statement.opening'        => 'Opening Balance',
    'statement.opening_hint'   => 'Balance before this month',
    'statement.total_in'       => 'Total Incomes',
    'statement.total_in_hint'  => 'Entries in this month',
    'statement.total_out'      => 'Total Expenses',
    'statement.total_out_hint' => 'Exits in this month',
    'statement.closing'        => 'Closing Balance',
    'statement.closing_hint'   => 'Balance at end of month',
    'statement.col_date'       => 'Date',
    'statement.col_type'       => 'Type',
    'statement.col_desc'       => 'Description',
    'statement.col_cat'        => 'Category',
    'statement.col_dir'        => 'Direction',
    'statement.col_amount'     => 'Amount',
    'statement.col_balance'    => 'Balance',
    'statement.dir_in'         => 'Entry',
    'statement.dir_out'        => 'Exit',
    'statement.type_income'    => 'Income',
    'statement.type_expense'   => 'Expense',
    'statement.footer_total'   => 'Monthly totals',
    'statement.empty'          => 'No financial movements were found for the selected month.',
    'statement.btn_print'      => 'Print / Save as PDF',
    'statement.filter_month'   => 'Month',
    'statement.filter_year'    => 'Year',
    'statement.filter_apply'   => 'Apply',
    'statement.currency_note'  => 'Values converted to :currency using the exchange rate from :date. Original values are stored in their respective currencies.',

    // =========================================================
    // Onboarding tour
    // =========================================================
    'onboarding.btn_show_guide'  => 'Show Guide',
    'onboarding.btn_next'        => 'Next',
    'onboarding.btn_prev'        => 'Back',
    'onboarding.btn_done'        => 'Finish',
    'onboarding.btn_skip'        => 'Skip',

    'onboarding.step_welcome_title'     => 'Welcome to Money Planner!',
    'onboarding.step_welcome_body'      => 'This quick guide shows the main features. You can skip at any time and reopen with the <strong>Show Guide</strong> button.',
    'onboarding.step_month_title'       => 'Monthly Summary',
    'onboarding.step_month_body'        => 'See your current month at a glance: total incomes, expenses and monthly balance.',
    'onboarding.step_patrimony_title'   => 'Total Wealth',
    'onboarding.step_patrimony_body'    => 'Track your total assets: reserves, crypto and other assets — converted to your display currency.',
    'onboarding.step_incomes_title'     => 'Incomes',
    'onboarding.step_incomes_body'      => 'Register your incomes here. Supports one-time and recurring entries.',
    'onboarding.step_expenses_title'    => 'Expenses',
    'onboarding.step_expenses_body'     => 'Track expenses by category. Mark as fixed or variable and set up recurring entries.',
    'onboarding.step_budgets_title'     => 'Budgets',
    'onboarding.step_budgets_body'      => 'Set a monthly spending limit per category and track progress in real time.',
    'onboarding.step_reserves_title'    => 'Reserves',
    'onboarding.step_reserves_body'     => 'Manage your financial reserves — emergency fund, savings goals and more.',
    'onboarding.step_btc_title'         => 'Crypto',
    'onboarding.step_btc_body'          => 'Track your crypto portfolio with current market prices and P&L.',
    'onboarding.step_projections_title' => 'Projections',
    'onboarding.step_projections_body'  => 'See projected income, expenses and total wealth for the next 12, 24 or 36 months.',
    'onboarding.step_consultant_title'  => 'AI Consultant',
    'onboarding.step_consultant_body'   => 'Ask anything about your finances. The AI has access to your data and can help you plan.',
    'onboarding.step_done_title'        => "You're all set!",
    'onboarding.step_done_body'         => 'You now know the main features. Reopen this guide anytime with the <strong>Show Guide</strong> button.',

    // =========================================================
    // Profile
    // =========================================================
    'nav.profile'              => 'Profile',
    'profile.title'            => 'My Profile',
    'profile.subtitle'         => 'Manage your personal information and security',
    'profile.tab_info'         => 'Personal Info',
    'profile.tab_password'     => 'Password',
    'profile.name'             => 'Full name',
    'profile.email'            => 'Email',
    'profile.email_hint'       => 'Email cannot be changed.',
    'profile.phone'            => 'Phone',
    'profile.photo_change'     => 'Change photo',
    'profile.photo_hint'       => 'JPG or PNG · max 2 MB',
    'profile.plan_label'       => 'Current Plan',
    'profile.plan_free'        => 'Free',
    'profile.registered_at'    => 'Member since',
    'profile.current_password' => 'Current password',
    'profile.new_password'     => 'New password',
    'profile.confirm_password' => 'Confirm new password',
    'profile.btn_change_password' => 'Change password',

    'flash.profile.updated'          => 'Profile updated successfully.',
    'flash.profile.password_changed' => 'Password changed successfully.',
    'flash.profile.photo_updated'    => 'Photo updated successfully.',
    'flash.profile.photo_error'      => 'Error uploading photo. Please try again.',

    'err.profile.name_required' => 'Name is required.',
    'err.profile.name_max'      => 'Name must be at most 100 characters.',
    'err.profile.password_wrong'=> 'Current password is incorrect.',
    'err.profile.photo_size'    => 'Photo must be smaller than 2 MB.',
    'profile.plan_expires'        => 'Expires on',
    'err.profile.photo_type'    => 'Only JPG and PNG files are allowed.',

    // Feature gates
    'feature.upgrade_required' => 'This feature requires a Premium plan. Upgrade to unlock it.',

    // Plans page
    'nav.plans'                  => 'Plans',
    'plans.title'                => 'Plans & Pricing',
    'plans.subtitle'             => 'Choose the plan that fits your needs',
    'plans.your_plan'            => 'Your current plan',
    'plans.free_forever'         => 'Free forever',
    'plans.per_month'            => 'month',
    'plans.btn_current'          => 'Current plan',
    'plans.btn_upgrade'          => 'Upgrade to Premium',
    'plans.btn_downgrade'        => 'Downgrade to Free',
    'plans.upgrade_soon'         => 'Payment coming soon. Stay tuned!',
    'plans.upgrade_note'         => 'Payment integration coming soon.',
    'plans.feature_dashboard'    => 'Dashboard & Analytics',
    'plans.feature_incomes'      => 'Incomes & Expenses',
    'plans.feature_expenses'     => 'Recurring Entries',
    'plans.feature_reserves'     => 'Financial Reserves',
    'plans.feature_budgets'      => 'Monthly Budgets',
    'plans.feature_assets'       => 'Asset Management',

    // Feature names (displayed in plans page)
    'feature.crypto_module'        => 'Crypto Portfolio',
    'feature.ai_consultor'         => 'AI Financial Consultant',
    'feature.advanced_projections' => 'Advanced Projections',
    'feature.statement_pdf'        => 'Financial Statement (PDF)',

    // =========================================================
    // Legal — Privacy and Terms
    // =========================================================
    'legal.updated'         => 'Last updated: :date',
    'legal.back_to_login'   => 'Back to login',
    'legal.privacy_link'    => 'Privacy Policy',
    'legal.terms_link'      => 'Terms of Use',
    'legal.disclaimer'      => 'This document was drafted in compliance with the Brazilian General Data Protection Law (Lei nº 13.709/2018 — LGPD). Questions or requests should be directed to osaparecidos16@gmail.com.',

    // ── Privacy Policy ────────────────────────────────────────
    'legal.privacy.title'   => 'Privacy Policy',
    'legal.privacy.intro'   => 'This Privacy Policy describes how Marcos Ortolani ("Controller") collects, uses, stores and shares personal data of users of the Money Planner platform ("Service"), in compliance with the LGPD.',

    'legal.privacy.s1_title' => 'Who is the Controller',
    'legal.privacy.s1_body'  => '<p>The data controller is <strong>Marcos Ortolani</strong>, the individual responsible for operating Money Planner. All contact regarding privacy, exercise of rights or incidents must be made via <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>.</p>',

    'legal.privacy.s2_title' => 'Personal data we collect',
    'legal.privacy.s2_body'  => '<p>We collect only the data strictly necessary to provide the Service:</p><ul><li><strong>Account:</strong> name, email, phone (optional), password (stored using bcrypt hash — never in plaintext) and profile photo (optional).</li><li><strong>Financial data you enter:</strong> incomes, expenses, reserves, crypto holdings, assets, budgets and related people. This data is owned by you and entered manually.</li><li><strong>Technical data:</strong> IP address, access date/time and session identifier, used exclusively for security and audit purposes.</li></ul>',

    'legal.privacy.s3_title' => 'Purposes of processing',
    'legal.privacy.s3_body'  => '<p>We use your data to:</p><ul><li>Authenticate your access and keep your account active.</li><li>Display, process and project your financial records on the dashboard.</li><li>Answer questions in the AI Consultant module (when you choose to use it).</li><li>Comply with applicable legal obligations.</li></ul><p>We do not use your financial data for advertising, sale to third parties or behavioral profiling.</p>',

    'legal.privacy.s4_title' => 'Legal bases',
    'legal.privacy.s4_body'  => '<p>Processing of your data relies on the following legal bases under art. 7 of the LGPD:</p><ul><li><strong>Performance of contract</strong> (art. 7, V): to provide the Service you signed up for.</li><li><strong>Consent</strong> (art. 7, I): for optional features, such as using the AI Consultant and usage analytics.</li><li><strong>Compliance with legal obligation</strong> (art. 7, II): when required by law or court order.</li></ul>',

    'legal.privacy.s5_title' => 'Sharing with third parties (processors)',
    'legal.privacy.s5_body'  => '<p>To operate the Service, we engage providers that process data on our behalf (processors, under LGPD terminology):</p><ul><li><strong>OpenRouter</strong> — provider of the AI models used by the AI Consultant. When you ask a question, the question content and a contextual summary of your financial data is sent to OpenRouter to generate the answer. OpenRouter does not store the content for training purposes.</li><li><strong>Hosting provider</strong> — responsible for the infrastructure hosting the database and application.</li><li><strong>Email provider (SMTP)</strong> — used only for transactional emails (password reset, confirmations).</li></ul><p>We do not share your data with third parties for commercial or advertising purposes.</p>',

    'legal.privacy.s6_title' => 'Storage, retention and security',
    'legal.privacy.s6_body'  => '<p>Your data is stored on servers contracted by the Controller, protected by access controls and encrypted transmission (TLS). Passwords are stored using bcrypt hash. We retain your data while your account is active. After a deletion request, data is removed within 30 days, unless subject to legal retention obligations.</p>',

    'legal.privacy.s7_title' => 'Cookies and analytics',
    'legal.privacy.s7_body'  => '<p>We use strictly necessary cookies to maintain your authenticated session and for the "Remember me" login feature. These cookies do not require consent.</p><p>In the future, we may use analytics tools (such as Google Analytics 4) to understand aggregate usage patterns. Such use will depend on your explicit consent, which can be granted or revoked at any time in your account settings.</p>',

    'legal.privacy.s8_title' => 'Your rights as a data subject (LGPD, art. 18)',
    'legal.privacy.s8_body'  => '<p>You may, at any time and free of charge:</p><ul><li>Confirm whether we process your data.</li><li>Access the data we hold about you.</li><li>Correct incomplete, inaccurate or outdated data.</li><li>Request anonymization, blocking or deletion of unnecessary data or data processed in non-compliance.</li><li>Request portability of your data.</li><li>Revoke consent previously granted.</li><li>Request the deletion of your account and data processed based on consent.</li></ul><p>To exercise any of these rights, send a request to <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>. We will respond within up to 15 calendar days.</p>',

    'legal.privacy.s9_title' => 'International data transfer',
    'legal.privacy.s9_body'  => '<p>Some processors (notably OpenRouter) may process data on servers located outside Brazil. Such transfers comply with the cases provided in art. 33 of the LGPD and include contractual protection mechanisms equivalent to those applied domestically.</p>',

    'legal.privacy.s10_title' => 'Changes to this Policy',
    'legal.privacy.s10_body'  => '<p>This Policy may be updated to reflect changes in the Service or applicable legislation. Material changes will be communicated by email or in-app notice. The current version will always be available on this page, with the date of the latest update.</p>',

    // ── Terms of Use ──────────────────────────────────────────
    'legal.terms.title'   => 'Terms of Use',
    'legal.terms.intro'   => 'These Terms of Use govern the relationship between you (the user) and Marcos Ortolani (operator of Money Planner). By creating an account, you declare that you have read, understood and fully accepted the conditions described below.',

    'legal.terms.s1_title' => 'Acceptance of terms',
    'legal.terms.s1_body'  => '<p>Use of Money Planner is conditional upon acceptance of these Terms and the Privacy Policy. If you do not agree with any provision, you must not create an account or use the Service.</p>',

    'legal.terms.s2_title' => 'Service description',
    'legal.terms.s2_body'  => '<p>Money Planner is a personal finance management platform that allows users to record incomes, expenses, reserves, crypto holdings and other assets, visualize projections and interact with an AI Consultant about their own data. The Service is offered free of charge, with the future possibility of paid plans for additional features.</p>',

    'legal.terms.s3_title' => 'Registration and account responsibility',
    'legal.terms.s3_body'  => '<p>To use the Service, you must provide truthful data at registration and keep your credentials confidential. You are solely responsible for all activity performed under your account. Suspected unauthorized access must be reported immediately to <a href="mailto:osaparecidos16@gmail.com">osaparecidos16@gmail.com</a>.</p>',

    'legal.terms.s4_title' => 'Permitted use',
    'legal.terms.s4_body'  => '<p>You agree to use the Service only for lawful personal purposes. It is forbidden to:</p><ul><li>Attempt unauthorized access to third-party accounts, the database or the infrastructure.</li><li>Perform reverse engineering, scraping or abusive automation of the application.</li><li>Use the Service to process third-party data without authorization.</li><li>Enter illegal, offensive or rights-infringing content.</li></ul>',

    'legal.terms.s5_title' => 'Ownership of data',
    'legal.terms.s5_body'  => '<p>All financial records, budgets, reserves and other data entered by you remain your property. The operator acts solely as the maintainer of the infrastructure that stores and processes such data for your benefit.</p>',

    'legal.terms.s6_title' => 'Availability and absence of SLA',
    'legal.terms.s6_body'  => '<p>The Service is provided on a best-effort basis. There is no formal guarantee of continuous availability (SLA). Scheduled or emergency maintenance may occur without prior notice. Any unavailability will be corrected as quickly as possible but does not entitle users to compensation.</p>',

    'legal.terms.s7_title' => 'Important notice — not financial advice',
    'legal.terms.s7_body'  => '<p>The information, projections and responses generated by Money Planner, including those produced by the AI Consultant, <strong>do not constitute financial, tax, accounting or legal advice</strong>. They are simply personal organization tools. Investment, credit, tax or similar decisions must be made with the support of a qualified professional. The operator is not liable for financial decisions taken based on the Service.</p>',

    'legal.terms.s8_title' => 'Account termination',
    'legal.terms.s8_body'  => '<p>You may terminate your account at any time by requesting deletion via email. The operator may suspend or terminate accounts that violate these Terms, with prior notice when possible. After termination, data is deleted as defined in the Privacy Policy.</p>',

    'legal.terms.s9_title' => 'Limitation of liability',
    'legal.terms.s9_body'  => '<p>To the maximum extent allowed by Brazilian law, the operator is not liable for indirect damages, loss of profits or financial losses arising from the use or unavailability of the Service, except in cases of willful misconduct or gross negligence. Use of the Service is at your own risk.</p>',

    'legal.terms.s10_title' => 'Applicable law and jurisdiction',
    'legal.terms.s10_body'  => '<p>These Terms are governed by the laws of the Federative Republic of Brazil. The courts of the operator\'s domicile are elected to settle any disputes, without prejudice to rights guaranteed by law to consumers to choose another forum.</p>',
];
