<?php
// =============================================================
// Money Planner v2 — Configurações de serviços externos
// Os valores são lidos do ambiente (.env ou variáveis do servidor).
// Nunca commitar chaves reais neste arquivo.
// =============================================================

// ── OpenRouter ───────────────────────────────────────────────
// Obtenha sua chave em https://openrouter.ai/keys
define('OPENROUTER_API_KEY', $_ENV['OPENROUTER_API_KEY'] ?? getenv('OPENROUTER_API_KEY') ?: '');
define('OPENROUTER_MODEL',   $_ENV['OPENROUTER_MODEL']   ?? getenv('OPENROUTER_MODEL')   ?: 'meta-llama/llama-3.3-70b-instruct:free');
