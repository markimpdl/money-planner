---
name: deploy-money-planner
description: "Deploy incremental do Money Planner via FTPS. A primeira execução é full; as seguintes comparam hash SHA-256 contra um state local e só enviam o que mudou. uploads/profile/ e .env nunca são sobrescritos no servidor."
version: "1.0.0"
---

# Deploy do Money Planner via FTP

Quando o usuário invocar `/deploy-money-planner`:

1. **Verifique os pré-requisitos** antes de rodar:
   - `.env.deploy` existe na raiz (credenciais FTP — gitignored)
   - `node_modules/basic-ftp/` existe (rodar `npm install` se faltar)
   - Node 18+ disponível (`node --version`)

   Se faltar qualquer coisa, diga ao usuário o que precisa e pare.

2. **Rode o script** (modo padrão é incremental):

   ```bash
   node scripts/deploy/ftp-deploy.mjs
   ```

   Flags opcionais (só use se o usuário pedir):
   - `--dry-run` — lista o que seria enviado sem enviar
   - `--force` — ignora o state e reenvia tudo

3. **Interprete a saída**:
   - Primeira execução: muitos `↑ arquivo` e contagem grande
   - Execuções seguintes: poucos ou nenhum envio ("Nada a fazer")
   - Erros comuns:
     - `ECONNREFUSED` → host errado em `.env.deploy`
     - `530 Login incorrect` → user/senha errados
     - `self-signed certificate` → setar `FTP_ALLOW_SELF_SIGNED=true` em `.env.deploy`
     - `550` em um arquivo → permissão remota; checar se o subdomínio aponta pra pasta certa
     - Timeout → checar se a hospedagem bloqueia por IP/firewall

4. **Resumo ao usuário** em 2-3 linhas: quantos arquivos enviados, status, warnings.

## Notas importantes

- **Nunca** o script envia `.env`, `.env.deploy`, `.git/`, `node_modules/`, `doc/`, `scripts/`, `.claude/`, `package.json`, `CLAUDE.md` ou arquivos `.log`/`.tmp`/`.cache`. A lista completa está em `EXCLUDE_PATHS` / `EXCLUDE_PATTERNS` no script.
- A pasta `uploads/profile/` é **preservada no servidor** — o script não envia nada dentro dela para não sobrescrever as fotos enviadas pelos usuários em produção.
- O state file (`scripts/deploy/.ftp-state.json`) é **local e gitignored**. Trocou de máquina? A próxima execução será tratada como primeira (upload completo) — mas nada no servidor será apagado, só reenviado.
- O script **não deleta** arquivos remotos. Se você renomeou ou removeu algo no repo, o arquivo órfão continua no servidor — remover manualmente via FTP se precisar.
- **Migrations SQL** (`database/migrations/*.sql`) são enviadas, mas precisam ser aplicadas manualmente no MySQL de produção. Após o deploy, rodar:
  ```bash
  mysql -u rumo_money -p rumo_money < database/migrations/NNN_descricao.sql
  ```
- Se o usuário pedir pra reverter um deploy, o script não sabe fazer rollback — oriente a voltar o código via git e rodar o deploy de novo.

## Fluxo sugerido para o usuário

```bash
# 1. Instalar dependência uma vez (primeira vez só)
npm install

# 2. Deploy incremental
npm run deploy

# 3. Aplicar migrations novas (se houver) manualmente no MySQL

# 4. Testar o site no navegador
```
