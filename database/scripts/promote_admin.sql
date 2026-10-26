-- =============================================================
-- Promove uma conta a administrador do OrtoFin.
-- Troque o e-mail e rode no MySQL de produção (phpMyAdmin).
-- O painel fica em /admin/ e o link aparece no menu lateral.
-- =============================================================
UPDATE users SET is_admin = 1 WHERE email = 'seu-email@exemplo.com' LIMIT 1;
SELECT id, name, email, is_admin FROM users WHERE is_admin = 1;
