<?php
// Estilo do OrtoFin: PSR-12 com alinhamento de "=" e "=>" preservado
// (o código usa colunas alinhadas). Rode em arquivos que você tocou:
//   vendor/bin/php-cs-fixer fix caminho/do/arquivo.php
// Verificar sem alterar:  composer cs
$finder = PhpCsFixer\Finder::create()
    ->in(__DIR__)
    ->exclude(['vendor', 'node_modules', 'storage', 'uploads', 'views'])
    ->name('*.php');

return (new PhpCsFixer\Config())
    ->setRiskyAllowed(false)
    ->setRules([
        '@PSR12'                  => true,
        'binary_operator_spaces'  => ['default' => 'at_least_single_space'],
        'array_syntax'            => ['syntax' => 'short'],
        'no_unused_imports'       => true,
        'no_trailing_whitespace'  => true,
        'single_quote'            => true,
        // O disco local tem CRLF e o Git guarda LF; quem decide o fim de linha é o Git.
        'line_ending'             => false,
        // Convenções que o código já segue.
        'blank_line_after_opening_tag' => false,
        'no_multiple_statements_per_line' => false,
        'single_line_empty_body'  => true,
        'function_declaration'    => ['closure_fn_spacing' => 'none', 'closure_function_spacing' => 'one'],
    ])
    ->setFinder($finder);
