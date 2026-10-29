#!/usr/bin/env bash
# Monta o pacote de produção em uma pasta temporária (uso: deploy/montar_producao.sh <pasta_destino>).
# As credenciais (banco/e-mail) são lidas do portal antigo e gravadas só no .env do pacote, nunca no git.
set -euo pipefail
RAIZ="$(cd "$(dirname "$0")/.." && pwd)"; DEST="$1"; LEGADO="$RAIZ/../app/config"
mkdir -p "$DEST"
rsync -a --exclude vendor --exclude node_modules --exclude .env --exclude 'database/database.sqlite' --exclude tests --exclude 'storage/logs' --exclude 'storage/framework/sessions' --exclude 'storage/framework/views' --exclude 'storage/framework/cache' --exclude deploy --exclude 'bootstrap/cache/*.php' "$RAIZ/" "$DEST/"
cp "$RAIZ/deploy/index.php" "$DEST/index.php"; cp "$RAIZ/deploy/htaccess-raiz" "$DEST/.htaccess"
php -r '
$c = file_get_contents($argv[1]."/config.php"); $l = file_get_contents($argv[1]."/../../login.php");
preg_match_all("/define\(\x27DB_(HOST|NAME|USER|PASS)\x27, \x27([^\x27]*)\x27/", $c, $m); $d = array_combine($m[1], $m[2]);
preg_match("/Host = \x27([^\x27]+)\x27/", $l, $h); preg_match("/Username = \x27([^\x27]+)\x27/", $l, $u); preg_match("/Password = \x27([^\x27]+)\x27/", $l, $p);
$q = fn($v) => "\"".addcslashes($v, "\"\\$")."\"";
$env = "APP_NAME=\"Portal do Aluno - Método Grisa\"\nAPP_ENV=production\nAPP_KEY=".trim(shell_exec("php ".escapeshellarg($argv[2])."/artisan key:generate --show"))."\nAPP_DEBUG=false\nAPP_URL=https://eadmetodogrisa.com.br/aluno\nAPP_LOCALE=pt_BR\nAPP_FALLBACK_LOCALE=pt_BR\nLOG_CHANNEL=single\nLOG_LEVEL=error\n".
 "DB_CONNECTION=mysql\nDB_HOST=".$d["HOST"]."\nDB_PORT=3306\nDB_DATABASE=".$d["NAME"]."\nDB_USERNAME=".$d["USER"]."\nDB_PASSWORD=".$q($d["PASS"])."\n".
 "SESSION_DRIVER=file\nSESSION_LIFETIME=10080\nSESSION_COOKIE=portal_aluno_session\nSESSION_PATH=/aluno\nSESSION_SECURE_COOKIE=true\nCACHE_STORE=file\nQUEUE_CONNECTION=sync\n".
 "MAIL_MAILER=smtp\nMAIL_HOST=".$h[1]."\nMAIL_PORT=465\nMAIL_SCHEME=smtps\nMAIL_USERNAME=".$u[1]."\nMAIL_PASSWORD=".$q($p[1])."\nMAIL_FROM_ADDRESS=".$u[1]."\nMAIL_FROM_NAME=\"Método Grisa\"\n";
file_put_contents($argv[3]."/.env", $env);' "$LEGADO" "$RAIZ" "$DEST"
mkdir -p "$DEST"/storage/{logs,framework/{cache/data,sessions,views}} "$DEST/bootstrap/cache"
for d in storage/logs storage/framework/cache/data storage/framework/sessions storage/framework/views; do printf '*\n!.gitignore\n' > "$DEST/$d/.gitignore"; done
cp "$RAIZ/composer.json" "$RAIZ/composer.lock" "$DEST/"
( cd "$DEST" && composer install --no-dev --optimize-autoloader --no-interaction --no-scripts -q && php artisan package:discover --no-interaction -q && php artisan route:cache -q )
echo "Pacote pronto em $DEST"
