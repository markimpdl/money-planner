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
    // BTC
    // =========================================================
    'btc.title'           => 'BTC Holdings',
    'btc.subtitle'        => 'Your bitcoins and real-time appreciation',
    'btc.new'             => 'New Record',
    'btc.edit'            => 'Edit BTC Record',
    'btc.form_new'        => 'New BTC Record',
    'btc.empty'           => 'No BTC records.',
    'btc.add_first'       => 'Add the first one.',
    'btc.col_notes'       => 'Notes',
    'btc.col_qty'         => 'BTC Amount',
    'btc.col_buy_price'   => 'Purchase price (USD)',
    'btc.col_current_usd' => 'Current value (USD)',
    'btc.col_current_aed' => 'Current value (AED)',
    'btc.col_buy_date'    => 'Purchase date',
    'btc.summary_btc'     => 'Total BTC',
    'btc.summary_usd'     => 'Value in USD',
    'btc.summary_aed'     => 'Value in AED',
    'btc.summary_rate'    => 'BTC Rate',
    'btc.amount_label'    => 'BTC Amount',
    'btc.amount_hint'     => 'Use up to 8 decimal places (e.g.: 0.00500000).',
    'btc.buy_price_label' => 'Purchase price (USD/BTC)',
    'btc.buy_price_hint'  => 'Unit price of BTC at purchase time.',
    'btc.buy_date_label'  => 'Purchase date',
    'btc.notes_placeholder'=> 'e.g.: Binance, Cold Wallet, Monthly purchase...',
    'btc.confirm_delete'  => 'Delete this BTC record?',

    'flash.btc.created'   => 'Record registered.',
    'flash.btc.updated'   => 'Record updated.',
    'flash.btc.deleted'   => 'Record deleted.',
    'flash.btc.not_found' => 'Record not found.',

    'err.btc.qty_invalid'   => 'BTC amount must be a positive number.',
    'err.btc.price_invalid' => 'Purchase price must be a number greater than or equal to zero.',
    'err.btc.date_required' => 'Purchase date is required.',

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
    'dashboard.reserves'      => 'Reserves',
    'dashboard.btc'           => 'BTC in AED',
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
    'rates.fetch_ok'   => 'Rates updated successfully at :datetime.',
    'rates.fetch_error'=> 'Could not fetch rates. Check your connection and try again.',

    'reserve.movements_btn' => 'Movements',
    'movement.history'      => 'Movement History',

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
    // Onboarding tour
    // =========================================================
    'onboarding.btn_show_guide'  => 'Show Guide',
    'onboarding.btn_next'        => 'Next',
    'onboarding.btn_prev'        => 'Back',
    'onboarding.btn_done'        => 'Finish',
    'onboarding.btn_skip'        => 'Skip',

    'onboarding.step_welcome_title'     => 'Welcome to Money Planner!',
    'onboarding.step_welcome_body'      => 'This quick guide will show you the main features of the system. You can skip at any time and restart it using the <strong>Show Guide</strong> button on this page.',

    'onboarding.step_month_title'       => 'Monthly Summary',
    'onboarding.step_month_body'        => 'These cards show your <strong>current month</strong> at a glance: total incomes, total expenses, and your monthly balance.',

    'onboarding.step_patrimony_title'   => 'Total Wealth',
    'onboarding.step_patrimony_body'    => 'Track the full picture of your financial assets: <strong>reserves</strong>, <strong>BTC</strong>, and <strong>other assets</strong> — all converted to your selected display currency.',

    'onboarding.step_incomes_title'     => 'Incomes',
    'onboarding.step_incomes_body'      => 'Register your <strong>incomes</strong> here — salaries, freelance, rental income, and more. Supports one-time and recurring entries.',

    'onboarding.step_expenses_title'    => 'Expenses',
    'onboarding.step_expenses_body'     => 'Track your <strong>expenses</strong> by category and type. Mark them as fixed or variable and set up recurring entries.',

    'onboarding.step_budgets_title'     => 'Budgets',
    'onboarding.step_budgets_body'      => 'Set a <strong>monthly spending limit</strong> per expense category and see how you are progressing against it in real time.',

    'onboarding.step_reserves_title'    => 'Reserves',
    'onboarding.step_reserves_body'     => 'Manage your <strong>financial reserves</strong> — emergency fund, travel fund, and more. Make deposits, withdrawals, and track movements.',

    'onboarding.step_btc_title'         => 'BTC Holdings',
    'onboarding.step_btc_body'          => 'Track your <strong>Bitcoin</strong> position with current market price and profit/loss calculation.',

    'onboarding.step_projections_title' => 'Projections',
    'onboarding.step_projections_body'  => 'See a <strong>forward-looking view</strong> of your finances: projected income, expenses, and total wealth for the next 12, 24, or 36 months.',

    'onboarding.step_consultant_title'  => 'Financial Consultant',
    'onboarding.step_consultant_body'   => 'Ask anything about your finances! The <strong>AI Consultant</strong> has access to your data and can help you analyze your budget and plan your goals.',

    'onboarding.step_done_title'        => "You're all set!",
    'onboarding.step_done_body'         => 'You now know the main features of Money Planner. You can reopen this guide anytime using the <strong>Show Guide</strong> button on the dashboard.',

];
