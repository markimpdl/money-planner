#!/usr/bin/env node
// =============================================================
// Money Planner — Deploy incremental via FTP/FTPS
//
// Uso:
//   node scripts/deploy/ftp-deploy.mjs            # incremental (padrão)
//   node scripts/deploy/ftp-deploy.mjs --dry-run  # só lista o que seria enviado
//   node scripts/deploy/ftp-deploy.mjs --force    # ignora o state e reenvia tudo
//
// Primeira execução: sobe tudo (respeitando includes/excludes).
// Execuções seguintes: compara o hash SHA-256 de cada arquivo
// contra o .ftp-state.json local e só envia o que mudou.
//
// Segurança:
//   - Lê credenciais de .env.deploy (gitignored)
//   - .env, .env.deploy, .git/, uploads/ nunca são enviados
//   - uploads/profile/ é PRESERVADO no servidor (fotos de usuários)
// =============================================================

import { readFileSync, readdirSync, statSync, writeFileSync, existsSync } from "node:fs";
import { createHash } from "node:crypto";
import { join, relative, posix, dirname } from "node:path";
import { fileURLToPath } from "node:url";
import * as ftp from "basic-ftp";

const SCRIPT_DIR = dirname(fileURLToPath(import.meta.url));
const REPO_ROOT  = join(SCRIPT_DIR, "..", "..");
const STATE_FILE = join(SCRIPT_DIR, ".ftp-state.json");

const ARGS = new Set(process.argv.slice(2));
const DRY_RUN = ARGS.has("--dry-run");
const FORCE   = ARGS.has("--force");

// ── Pastas/arquivos NUNCA enviados ───────────────────────────────
const EXCLUDE_PATHS = [
    ".git",
    ".github",
    ".gitignore",
    ".gitattributes",
    ".env",
    ".env.deploy",
    ".env.deploy.example",
    ".env.example",
    ".mcp.json",
    ".mcp.json.example",
    ".claude",
    ".idea",
    ".vscode",
    "doc",
    "memory",
    "node_modules",
    "vendor",
    "composer.phar",
    "composer.lock",
    "composer.json",
    // Ferramentas de desenvolvimento (testes, análise, estilo) e builds locais
    "tests",
    "phpunit.xml",
    "phpstan.neon",
    ".php-cs-fixer.dist.php",
    ".php-cs-fixer.cache",
    ".phpunit.cache",
    "build",
    "test-results",
    "playwright-report",
    // Cache de hooks de ferramentas de design (Impeccable)
    ".impeccable",
    "package.json",
    "package-lock.json",
    // Only the local-only deploy tooling is excluded; scripts/cron/* IS shipped
    // because it contains production cron jobs (e.g. purge-audit-log.php).
    "scripts/deploy",
    "scripts/dev",
    "CLAUDE.md",
    "README.md",
    "DESIGN.md",
    "PRODUCT.md",
    // Arquivos órfãos de ferramentas externas que aparecem na raiz
    "div.card-body.p-0",
    "div.table-responsive",
    "table",
    "table.datatable",
];

const EXCLUDE_PATTERNS = [
    /(^|\/)\.DS_Store$/,
    /(^|\/)Thumbs\.db$/,
    /\.swp$/,
    /\.tmp$/,
    /\.cache$/,
    /\.log$/,
];

// ── Pastas PRESERVADAS no servidor (nunca sobe/sobrescreve) ──────
// O conteúdo dentro delas não é enviado. Subimos apenas marcadores
// (placeholders) na primeira vez pra garantir que a pasta existe.
const PRESERVE_ON_SERVER = [
    "uploads/profile",
    "storage/receipts",   // comprovantes das dívidas
];

// ── Helpers ──────────────────────────────────────────────────────

function loadEnvDeploy() {
    const file = join(REPO_ROOT, ".env.deploy");
    if (!existsSync(file)) {
        console.error("❌ .env.deploy não encontrado. Copie .env.deploy.example e preencha.");
        process.exit(1);
    }
    const env = {};
    for (const raw of readFileSync(file, "utf8").split(/\r?\n/)) {
        const line = raw.trim();
        if (!line || line.startsWith("#") || !line.includes("=")) continue;
        const idx = line.indexOf("=");
        const key = line.slice(0, idx).trim();
        let val = line.slice(idx + 1).trim();
        if (val.length >= 2 && ((val[0] === '"' && val.at(-1) === '"') || (val[0] === "'" && val.at(-1) === "'"))) {
            val = val.slice(1, -1);
        }
        env[key] = val;
    }
    for (const k of ["FTP_HOST", "FTP_USER", "FTP_PASSWORD"]) {
        if (!env[k]) {
            console.error(`❌ Variável ${k} faltando em .env.deploy`);
            process.exit(1);
        }
    }
    return env;
}

function loadState() {
    if (FORCE || !existsSync(STATE_FILE)) return {};
    try { return JSON.parse(readFileSync(STATE_FILE, "utf8")); }
    catch { return {}; }
}

function saveState(state) {
    if (DRY_RUN) return;
    writeFileSync(STATE_FILE, JSON.stringify(state, null, 2), "utf8");
}

function isExcluded(relPath) {
    const posixPath = relPath.split(/\\/).join("/");
    for (const ex of EXCLUDE_PATHS) {
        // Single-segment entries match the first path component;
        // multi-segment entries (e.g. "scripts/deploy") match a path prefix.
        if (ex.includes("/")) {
            if (posixPath === ex || posixPath.startsWith(ex + "/")) return true;
        } else {
            if (posixPath.split("/")[0] === ex) return true;
        }
    }
    for (const re of EXCLUDE_PATTERNS) {
        if (re.test(posixPath)) return true;
    }
    for (const preserve of PRESERVE_ON_SERVER) {
        if (posixPath === preserve || posixPath.startsWith(preserve + "/")) return true;
    }
    return false;
}

function hashFile(absPath) {
    const h = createHash("sha256");
    h.update(readFileSync(absPath));
    return h.digest("hex");
}

function walk(dir, baseRel = "") {
    const out = [];
    for (const entry of readdirSync(dir)) {
        const abs = join(dir, entry);
        const rel = baseRel ? join(baseRel, entry) : entry;
        if (isExcluded(rel)) continue;
        const st = statSync(abs);
        if (st.isDirectory()) out.push(...walk(abs, rel));
        else if (st.isFile()) out.push({ abs, rel });
    }
    return out;
}

function toRemote(rel, remoteRoot) {
    const clean = rel.split(/\\/).join("/");
    const root = remoteRoot.replace(/\/+$/, "");
    return root === "" ? "/" + clean : `${root}/${clean}`;
}

async function ensureRemoteDir(client, remotePath) {
    const dir = posix.dirname(remotePath);
    if (!dir || dir === "/" || dir === ".") return;
    await client.ensureDir(dir);
    // ensureDir muda o CWD; voltamos pra raiz pra próximos uploads absolutos
    await client.cd("/");
}

// ── Main ─────────────────────────────────────────────────────────

async function main() {
    const env = loadEnvDeploy();
    const state = loadState();
    const remoteRoot = env.FTP_REMOTE_ROOT || "/";
    const secure = (env.FTP_SECURE || "true").toLowerCase() !== "false";
    const allowSelfSigned = (env.FTP_ALLOW_SELF_SIGNED || "false").toLowerCase() === "true";

    console.log(`\n▶ Money Planner deploy`);
    console.log(`  Host    : ${env.FTP_HOST}:${env.FTP_PORT || 21}`);
    console.log(`  User    : ${env.FTP_USER}`);
    console.log(`  Secure  : ${secure ? "FTPS explícito" : "FTP simples"}`);
    console.log(`  Remote  : ${remoteRoot}`);
    console.log(`  Mode    : ${FORCE ? "FORCE (full)" : DRY_RUN ? "DRY-RUN" : "incremental"}\n`);

    const files = walk(REPO_ROOT);
    const toUpload = [];
    const newState = {};

    for (const f of files) {
        const hash = hashFile(f.abs);
        newState[f.rel] = hash;
        if (FORCE || state[f.rel] !== hash) {
            toUpload.push(f);
        }
    }

    console.log(`  Total de arquivos considerados : ${files.length}`);
    console.log(`  A enviar                       : ${toUpload.length}`);

    if (toUpload.length === 0) {
        console.log(`\n✔ Nada a fazer.\n`);
        return;
    }

    if (DRY_RUN) {
        for (const f of toUpload) console.log(`  ↑ ${f.rel.split(/\\/).join("/")}`);
        console.log(`\n(dry-run — nada foi enviado)\n`);
        return;
    }

    const client = new ftp.Client(30000);
    client.ftp.verbose = false;

    try {
        await client.access({
            host: env.FTP_HOST,
            port: Number(env.FTP_PORT || 21),
            user: env.FTP_USER,
            password: env.FTP_PASSWORD,
            secure,
            secureOptions: allowSelfSigned ? { rejectUnauthorized: false } : undefined,
        });

        let ok = 0, fail = 0;
        for (const f of toUpload) {
            const remote = toRemote(f.rel, remoteRoot);
            try {
                await ensureRemoteDir(client, remote);
                await client.uploadFrom(f.abs, remote);
                console.log(`  ↑ ${f.rel.split(/\\/).join("/")}`);
                ok++;
            } catch (err) {
                console.error(`  ✖ ${f.rel} — ${err.message}`);
                fail++;
                // Remove do state pra tentar de novo na próxima execução
                delete newState[f.rel];
            }
        }

        saveState(newState);

        console.log(`\n✔ Enviados: ${ok} | Falhas: ${fail}\n`);
        if (fail > 0) process.exit(1);
    } finally {
        client.close();
    }
}

main().catch((err) => {
    console.error(`\n❌ ${err.message}\n`);
    process.exit(1);
});
