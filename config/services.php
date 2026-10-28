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
// lista em `models` e tenta o próximo quando um deles falha (indisponível,
// sem tier free, moderação, rate limit). A API aceita NO MÁXIMO 3 modelos;
// o principal repetido nos fallbacks é deduplicado, então listar o default
// aqui garante que ele entre mesmo se o .env pinar outro principal.
define('OPENROUTER_MODEL',   $_ENV['OPENROUTER_MODEL']   ?? getenv('OPENROUTER_MODEL')   ?: 'deepseek/deepseek-v4-flash-0731:free');
define('OPENROUTER_FALLBACK_MODELS',
    $_ENV['OPENROUTER_FALLBACK_MODELS'] ?? getenv('OPENROUTER_FALLBACK_MODELS')
    ?: 'deepseek/deepseek-v4-flash-0731:free,nvidia/nemotron-3-super-120b-a12b:free,google/gemma-4-31b-it:free');

// ── Login social (OAuth 2.0 / OpenID Connect) ────────────────
// Provedor sem client_id configurado não aparece na tela de entrar.
define('OAUTH_GOOGLE_CLIENT_ID',        $_ENV['OAUTH_GOOGLE_CLIENT_ID']        ?? getenv('OAUTH_GOOGLE_CLIENT_ID')        ?: '');
define('OAUTH_GOOGLE_CLIENT_SECRET',    $_ENV['OAUTH_GOOGLE_CLIENT_SECRET']    ?? getenv('OAUTH_GOOGLE_CLIENT_SECRET')    ?: '');
define('OAUTH_MICROSOFT_CLIENT_ID',     $_ENV['OAUTH_MICROSOFT_CLIENT_ID']     ?? getenv('OAUTH_MICROSOFT_CLIENT_ID')     ?: '');
define('OAUTH_MICROSOFT_CLIENT_SECRET', $_ENV['OAUTH_MICROSOFT_CLIENT_SECRET'] ?? getenv('OAUTH_MICROSOFT_CLIENT_SECRET') ?: '');
define('OAUTH_APPLE_CLIENT_ID',         $_ENV['OAUTH_APPLE_CLIENT_ID']         ?? getenv('OAUTH_APPLE_CLIENT_ID')         ?: '');
define('OAUTH_APPLE_TEAM_ID',           $_ENV['OAUTH_APPLE_TEAM_ID']           ?? getenv('OAUTH_APPLE_TEAM_ID')           ?: '');
define('OAUTH_APPLE_KEY_ID',            $_ENV['OAUTH_APPLE_KEY_ID']            ?? getenv('OAUTH_APPLE_KEY_ID')            ?: '');
define('OAUTH_APPLE_PRIVATE_KEY_PATH',  $_ENV['OAUTH_APPLE_PRIVATE_KEY_PATH']  ?? getenv('OAUTH_APPLE_PRIVATE_KEY_PATH')  ?: '');

// ── Asaas (assinatura Premium) ───────────────────────────────
// ASAAS_ENVIRONMENT: mock (padrão — nenhuma chamada ao Asaas; o checkout
// simula Pix e cartão localmente), sandbox ou production.
define('ASAAS_ENVIRONMENT',        $_ENV['ASAAS_ENVIRONMENT']        ?? getenv('ASAAS_ENVIRONMENT')        ?: 'mock');
define('ASAAS_API_KEY_SANDBOX',    $_ENV['ASAAS_API_KEY_SANDBOX']    ?? getenv('ASAAS_API_KEY_SANDBOX')    ?: '');
define('ASAAS_API_KEY_PRODUCTION', $_ENV['ASAAS_API_KEY_PRODUCTION'] ?? getenv('ASAAS_API_KEY_PRODUCTION') ?: '');
// Token que o Asaas envia no header asaas-access-token de cada webhook
// (configurado no painel do Asaas › Integrações › Webhooks).
define('ASAAS_WEBHOOK_TOKEN',      $_ENV['ASAAS_WEBHOOK_TOKEN']      ?? getenv('ASAAS_WEBHOOK_TOKEN')      ?: '');
