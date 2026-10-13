<?php
// =============================================================
// Money Planner v2 — EntryValidator
// Regras de negócio de receitas, despesas e patrimônio, independentes
// da origem dos dados. Usado pelos formulários (Income/Expense/Asset
// Controller) e pelo Consultor IA, para que um lançamento feito pelo
// chat passe exatamente pelas mesmas validações do formulário.
//
// normalize*() recebe um array cru ($_POST ou campos vindos do LLM) e
// devolve o formato aceito pelos models. validate*() devolve os erros
// indexados pelo nome do campo (vazio = válido).
// =============================================================

require_once ROOT_PATH . '/models/Expense.php';
require_once ROOT_PATH . '/models/Asset.php';
require_once ROOT_PATH . '/models/Person.php';

class EntryValidator
{
    public const CURRENCIES = ['AED', 'BRL', 'USD', 'INR', 'EUR', 'GBP'];

    // ----------------------------------------------------------
    // Normalização
    // ----------------------------------------------------------

    public static function normalizeIncome(array $in): array
    {
        $type = self::entryType($in['entry_type'] ?? 'unique');

        return [
            'person_id'   => (int)($in['person_id'] ?? 0),
            'description' => trim((string)($in['description'] ?? '')),
            'entry_type'  => $type,
            'amount'      => self::scalar($in['amount'] ?? ''),
            'currency'    => strtoupper((string)($in['currency'] ?? 'AED')),
            'start_date'  => (string)($in['start_date'] ?? ''),
            'end_date'    => $type === 'recurring' ? (string)($in['end_date'] ?? '') : '',
        ];
    }

    public static function normalizeExpense(array $in): array
    {
        $type = self::entryType($in['entry_type'] ?? 'unique');

        $nature = $in['expense_nature'] ?? 'variable';
        $nature = in_array($nature, ['fixed', 'variable'], true) ? $nature : 'variable';

        $interval = null;
        $unit     = null;
        if ($type === 'recurring') {
            $interval = max(1, (int)($in['recurrence_interval'] ?? 1));
            $unit     = $in['recurrence_unit'] ?? 'month';
            $unit     = in_array($unit, ['week', 'month'], true) ? $unit : 'month';
        }

        return [
            'person_id'           => (int)($in['person_id'] ?? 0),
            'description'         => trim((string)($in['description'] ?? '')),
            'category'            => (string)($in['category'] ?? 'other'),
            'entry_type'          => $type,
            'expense_nature'      => $nature,
            'recurrence_interval' => $interval,
            'recurrence_unit'     => $unit,
            'amount'              => self::scalar($in['amount'] ?? ''),
            'currency'            => strtoupper((string)($in['currency'] ?? 'AED')),
            'start_date'          => (string)($in['start_date'] ?? ''),
            'end_date'            => $type === 'recurring' ? (string)($in['end_date'] ?? '') : '',
        ];
    }

    public static function normalizeAsset(array $in): array
    {
        return [
            'name'        => trim((string)($in['name'] ?? '')),
            'asset_type'  => (string)($in['asset_type'] ?? 'outro'),
            'value'       => self::scalar($in['value'] ?? ''),
            'currency'    => strtoupper((string)($in['currency'] ?? 'AED')),
            'description' => trim((string)($in['description'] ?? '')),
        ];
    }

    // ----------------------------------------------------------
    // Validação
    // ----------------------------------------------------------

    /** @return array<string,string> campo => mensagem traduzida */
    public static function validateIncome(array $data, int $userId): array
    {
        $errors = [];

        if ($data['person_id'] > 0 && !(new Person())->find($data['person_id'], $userId)) {
            $errors['person_id'] = __t('err.income.person_invalid');
        }

        if ($data['description'] === '') {
            $errors['description'] = __t('err.income.desc_required');
        } elseif (mb_strlen($data['description']) > 255) {
            $errors['description'] = __t('err.income.desc_max');
        }

        if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
            $errors['amount'] = __t('err.income.amount_invalid');
        }

        if (!in_array($data['currency'], self::CURRENCIES, true)) {
            $errors['currency'] = __t('err.income.currency_invalid');
        }

        self::validateDates($data, 'income', $errors);

        return $errors;
    }

    /** @return array<string,string> campo => mensagem traduzida */
    public static function validateExpense(array $data, int $userId): array
    {
        $errors = [];

        if ($data['person_id'] > 0 && !(new Person())->find($data['person_id'], $userId)) {
            $errors['person_id'] = __t('err.expense.person_invalid');
        }

        if ($data['description'] === '') {
            $errors['description'] = __t('err.expense.desc_required');
        } elseif (mb_strlen($data['description']) > 255) {
            $errors['description'] = __t('err.expense.desc_max');
        }

        if (!array_key_exists($data['category'], Expense::categories())) {
            $errors['category'] = __t('err.expense.cat_invalid');
        }

        if (!is_numeric($data['amount']) || (float)$data['amount'] <= 0) {
            $errors['amount'] = __t('err.expense.amount_invalid');
        }

        if (!in_array($data['currency'], self::CURRENCIES, true)) {
            $errors['currency'] = __t('err.expense.currency_invalid');
        }

        self::validateDates($data, 'expense', $errors);

        if ($data['entry_type'] === 'recurring'
            && ($data['recurrence_interval'] < 1 || $data['recurrence_interval'] > 52)) {
            $errors['recurrence_interval'] = __t('err.expense.interval_invalid');
        }

        return $errors;
    }

    /** @return array<string,string> campo => mensagem traduzida */
    public static function validateAsset(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = __t('err.asset.name_required');
        } elseif (mb_strlen($data['name']) > 100) {
            $errors['name'] = __t('err.asset.name_max');
        }

        if (!array_key_exists($data['asset_type'], Asset::types())) {
            $errors['asset_type'] = __t('err.asset.type_invalid');
        }

        if (!is_numeric($data['value']) || (float)$data['value'] < 0) {
            $errors['value'] = __t('err.asset.amount_invalid');
        }

        if (!in_array($data['currency'], self::CURRENCIES, true)) {
            $errors['currency'] = __t('err.asset.currency_invalid');
        }

        return $errors;
    }

    // ----------------------------------------------------------
    // Rótulo do audit_log
    // ----------------------------------------------------------

    /**
     * Label legível gravado em audit_log.entity_label. Sobrevive à
     * exclusão da linha original, então a listagem continua legível.
     */
    public static function label(string $module, array $row): string
    {
        $name     = (string)($module === 'asset' ? ($row['name'] ?? '') : ($row['description'] ?? ''));
        $value    = number_format((float)($module === 'asset' ? ($row['value'] ?? 0) : ($row['amount'] ?? 0)), 2, ',', '.');
        $currency = (string)($row['currency'] ?? '');
        return mb_substr(trim("{$name} — {$value} {$currency}"), 0, 255);
    }

    // ----------------------------------------------------------
    // Helpers
    // ----------------------------------------------------------

    private static function validateDates(array $data, string $module, array &$errors): void
    {
        if ($data['start_date'] === '') {
            $errors['start_date'] = __t("err.{$module}.start_required");
        } elseif (!self::isDate($data['start_date'])) {
            $errors['start_date'] = __t('err.entry.date_invalid');
        }

        if ($data['entry_type'] !== 'recurring') {
            return;
        }

        if ($data['end_date'] === '') {
            $errors['end_date'] = __t("err.{$module}.end_required");
        } elseif (!self::isDate($data['end_date'])) {
            $errors['end_date'] = __t('err.entry.date_invalid');
        } elseif ($data['start_date'] !== '' && $data['end_date'] < $data['start_date']) {
            $errors['end_date'] = __t("err.{$module}.end_invalid");
        }
    }

    /** Data real no formato Y-m-d (rejeita 2026-02-30). */
    public static function isDate(string $value): bool
    {
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }

    private static function entryType(mixed $value): string
    {
        return in_array($value, ['unique', 'recurring'], true) ? $value : 'unique';
    }

    /** Valores vindos do LLM podem chegar como número; o form manda string. */
    private static function scalar(mixed $value): string
    {
        return is_scalar($value) ? trim((string)$value) : '';
    }
}
