#!/usr/bin/env bash
# =============================================================
# OrtoFin — Monta o vendor/ de PRODUÇÃO e gera build/vendor-prod.zip
#
# A hospedagem não roda Composer. O vendor/ local tem as ferramentas de
# desenvolvimento (PHPUnit, PHPStan...), que NUNCA vão para o servidor.
# Este script instala só o que o site usa (require, sem require-dev),
# a partir do composer.lock, numa pasta temporária, e zipa o resultado.
#
# Uso:  npm run vendor:zip
# Depois, no cPanel (Gerenciador de Arquivos):
#   1. renomeie vendor/ para vendor_old/ (backup)
#   2. envie build/vendor-prod.zip para a raiz e extraia (cria vendor/)
#   3. teste o site (login, e-mail de reset) e apague vendor_old/ e o zip
#
# Só é preciso quando o "require" do composer.json muda (hoje: PHPMailer).
# Composer: usa o do PATH, ou a variável COMPOSER_BIN, ou baixa um
# composer.phar verificado numa pasta temporária.
# =============================================================
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
OUT="$ROOT/build"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

if [[ -n "${COMPOSER_BIN:-}" ]]; then
  COMPOSER=($COMPOSER_BIN)
elif command -v composer >/dev/null 2>&1; then
  COMPOSER=(composer)
else
  echo "Composer não encontrado; baixando composer.phar verificado..."
  curl -sS -o "$TMP/installer.php" https://getcomposer.org/installer
  EXPECTED="$(curl -sS https://composer.github.io/installer.sig)"
  ACTUAL="$(php -r "echo hash_file('sha384', '$TMP/installer.php');")"
  [[ "$EXPECTED" == "$ACTUAL" ]] || { echo "❌ Assinatura do instalador do Composer não confere."; exit 1; }
  php "$TMP/installer.php" --quiet --install-dir="$TMP"
  COMPOSER=(php "$TMP/composer.phar")
fi

mkdir -p "$TMP/app" "$OUT"
cp "$ROOT/composer.json" "$ROOT/composer.lock" "$TMP/app/"

# --no-dev: só produção. A plataforma PHP 8.3 está fixada no composer.json.
"${COMPOSER[@]}" install --working-dir="$TMP/app" --no-dev --optimize-autoloader \
  --no-interaction --no-progress --no-scripts

# Confere que nenhuma ferramenta de desenvolvimento entrou.
for dev in phpunit phpstan friendsofphp; do
  if [[ -d "$TMP/app/vendor/$dev" ]]; then
    echo "❌ $dev apareceu no vendor de produção. Abortando."; exit 1
  fi
done

rm -f "$OUT/vendor-prod.zip"
(cd "$TMP/app" && zip -qr "$OUT/vendor-prod.zip" vendor)

echo "✔ $OUT/vendor-prod.zip"
echo "  Pacotes:"
(cd "$TMP/app" && "${COMPOSER[@]}" show --no-dev --format=text 2>/dev/null | sed 's/^/    /') || true
du -h "$OUT/vendor-prod.zip" | sed 's/^/  Tamanho: /'
