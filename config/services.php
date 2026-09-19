<?php
// =============================================================
// Money Planner v2 — Configurações de serviços externos
// Os valores são lidos do ambiente (.env ou variáveis do servidor).
// Nunca commitar chaves reais neste arquivo.
// =============================================================

// ── OpenRouter ───────────────────────────────────────────────
// Obtenha sua chave em https://openrouter.ai/keys
define('OPENROUTER_API_KEY', $_ENV['OPENROUTER_API_KEY'] ?? getenv('OPENROUTER_API_KEY') ?: '');
// Modelo principal + fallbacks (separados por vírgula). O OpenRouter recebe a
// lista inteira em `models` e tenta o próximo quando um deles falha
// (indisponível, sem tier free, moderação, rate limit).
define('OPENROUTER_MODEL',   $_ENV['OPENROUTER_MODEL']   ?? getenv('OPENROUTER_MODEL')   ?: 'google/gemma-4-31b-it:free');
define('OPENROUTER_FALLBACK_MODELS',
    $_ENV['OPENROUTER_FALLBACK_MODELS'] ?? getenv('OPENROUTER_FALLBACK_MODELS')
    ?: 'deepseek/deepseek-v4-flash-0731:free,qwen/qwen3.8-27b:free,nvidia/nemotron-3-super-120b-a12b:free');
