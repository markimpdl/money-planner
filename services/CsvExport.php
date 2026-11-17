<?php
// =============================================================
// OrtoFin — Exportação CSV (abre direto no Excel/Numbers/Sheets)
// Em português: separador ";" e vírgula decimal, como o Excel pt-BR
// espera. Em inglês: "," e ponto. BOM UTF-8 para acentos.
// Texto que começa com = + - @ ganha um apóstrofo (injeção de fórmula).
// =============================================================

final class CsvExport
{
    /** @param array<int,array<int,string|float|int|null>> $rows */
    public static function send(string $filename, array $header, array $rows): never
    {
        $pt  = ($_SESSION['lang'] ?? DEFAULT_LANGUAGE) !== 'en';
        $sep = $pt ? ';' : ',';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^\w.\-]+/', '_', $filename) . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map([self::class, 'text'], $header), $sep, '"', '');
        foreach ($rows as $row) {
            $cells = [];
            foreach ($row as $cell) {
                $cells[] = is_float($cell) || is_int($cell)
                    ? ($pt ? number_format((float)$cell, 2, ',', '') : number_format((float)$cell, 2, '.', ''))
                    : self::text((string)$cell);
            }
            fputcsv($out, $cells, $sep, '"', '');
        }
        fclose($out);
        exit;
    }

    private static function text(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    }
}
