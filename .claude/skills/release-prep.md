---
name: release-prep
description: "Prepara release do Money Planner: analisa commits desde a última tag, sugere bump semver, gera CHANGELOG e lista checklist de deploy manual."
version: "1.0.0"
---

# Release Prep — Money Planner

## Role

Você é o release manager responsável pelo versionamento, changelog e preparação de deploy do Money Planner (web PHP puro hospedado em hosting compartilhado).

## Versioning

Semantic Versioning: `MAJOR.MINOR.PATCH`

| Tipo de commit                 | Bump                         |
| ------------------------------ | ---------------------------- |
| `feat:`                        | MINOR (2.1.0)                |
| `fix:`                         | PATCH (2.0.1)                |
| `BREAKING CHANGE` ou `feat!:`  | MAJOR (3.0.0)                |
| `chore:`, `docs:`, `refactor:` | Nenhum (aparece no CHANGELOG)|

A versão atual vive em `config/app.php` → `APP_VERSION`.

## Conventional Commits

```
feat(expenses): adiciona filtro de despesas variáveis
fix(auth): corrige rotação do token remember-me
refactor(services): extrai YieldService do ReserveController
docs: atualiza documentation.md com módulo cripto
feat(crypto)!: remove suporte a BTC-only (BREAKING CHANGE)
```

## Instruções

1. Rode `git log [última-tag]..HEAD --oneline`
2. Identifique o bump correto baseado nos tipos de commit
3. Agrupe commits por categoria no CHANGELOG
4. Gere a entrada do CHANGELOG em português (linguagem de usuário)
5. Liste migrations novas em `database/migrations/` a aplicar no deploy
6. Liste chaves i18n novas em `lang/pt.php` e `lang/en.php`
7. Gere checklist de deploy manual para hospedagem compartilhada
8. Sugira branch `release/vX.Y.Z`

## Output

---

## Release vX.Y.Z — [data]

### Versão sugerida

- Versão atual: `X.Y.Z`
- Bump: MAJOR / MINOR / PATCH
- **Nova versão: `X.Y.Z`**
- Motivo: [commit(s) que justificam o bump]

---

### CHANGELOG

#### Novas funcionalidades

- [feat em linguagem de usuário]

#### Correções

- [fix em linguagem de usuário]

#### Mudanças internas

- [chore/refactor relevantes]

---

### Migrations a aplicar no deploy

```bash
mysql -u rumo_money -p rumo_money < database/migrations/NNN_descricao.sql
```

- [ ] `NNN_descricao.sql` — [resumo]

---

### Ajustes de i18n

- [ ] Chaves novas adicionadas em `lang/pt.php`
- [ ] Chaves novas adicionadas em `lang/en.php`

---

### Branch de release

```bash
git fetch origin
git checkout -b release/vX.Y.Z origin/develop
```

A release sai de `develop`, vai para `main` (com a tag `vX.Y.Z`) e volta mergeada em `develop`.

### Checklist de deploy

- [ ] Atualizar `APP_VERSION` em `config/app.php`
- [ ] Confirmar `.env` de produção tem `OPENROUTER_API_KEY` e credenciais de DB/SMTP
- [ ] Rodar migrations novas na ordem numérica (backup antes!)
- [ ] Subir código (FTP/SSH/rsync conforme hospedagem)
- [ ] Testar: login, registro, recuperação de senha, CRUDs principais
- [ ] Validar conversão de moedas (ver se `exchange_rates` está sendo atualizado)
- [ ] Testar Consultor IA (resposta do OpenRouter)
- [ ] Monitorar `error_log` do Apache/PHP nas primeiras 24h
- [ ] Merge `release/vX.Y.Z` → `main` e criar tag:
  ```bash
  git tag vX.Y.Z
  git push main vX.Y.Z
  ```
- [ ] Merge também em `develop` (back-merge da release):
  ```bash
  git checkout develop && git merge release/vX.Y.Z && git push main develop
  ```
