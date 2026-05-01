#!/usr/bin/env bash
set -e

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR"

echo "=== WP AI Content Scheduler — Test Runner ==="
echo ""

# ── 1. Verificar PHP ────────────────────────────────────────────────────────
if ! command -v php &>/dev/null; then
    echo "[ERROR] PHP no está instalado. Instalá PHP 7.4+ antes de continuar."
    exit 1
fi
PHP_VERSION=$(php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;")
echo "[OK] PHP $PHP_VERSION encontrado"

# ── 2. Verificar / instalar Composer ───────────────────────────────────────
if command -v composer &>/dev/null; then
    echo "[OK] Composer encontrado: $(composer --version --no-ansi 2>/dev/null | head -1)"
else
    echo "[INFO] Composer no está instalado. Instalando..."

    # Intentar con apt primero (Debian/Ubuntu)
    if command -v apt &>/dev/null; then
        sudo apt-get install -y -q composer
    else
        # Instalación manual vía script oficial
        EXPECTED_CHECKSUM="$(php -r 'copy("https://composer.github.io/installer.sig", "php://stdout");')"
        php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
        ACTUAL_CHECKSUM="$(php -r "echo hash_file('sha384', 'composer-setup.php');")"

        if [ "$EXPECTED_CHECKSUM" != "$ACTUAL_CHECKSUM" ]; then
            echo "[ERROR] Checksum del instalador de Composer inválido. Abortando."
            rm -f composer-setup.php
            exit 1
        fi

        php composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
        rm -f composer-setup.php
    fi

    if ! command -v composer &>/dev/null; then
        echo "[ERROR] No se pudo instalar Composer automáticamente."
        echo "        Instalalo manualmente: https://getcomposer.org/download/"
        exit 1
    fi

    echo "[OK] Composer instalado: $(composer --version --no-ansi 2>/dev/null | head -1)"
fi

# ── 3. Instalar dependencias PHP ───────────────────────────────────────────
echo ""
echo "[INFO] Instalando dependencias (composer install)..."
composer install --no-interaction --prefer-dist --quiet
echo "[OK] Dependencias instaladas"

# ── 4. Verificar PHPUnit ───────────────────────────────────────────────────
if [ ! -f "vendor/bin/phpunit" ]; then
    echo "[ERROR] PHPUnit no se encontró en vendor/bin/phpunit."
    echo "        Verificá que phpunit/phpunit esté en require-dev del composer.json."
    exit 1
fi
echo "[OK] PHPUnit $(vendor/bin/phpunit --version --no-coverage 2>/dev/null | head -1)"

# ── 5. Lint rápido de archivos PHP ─────────────────────────────────────────
echo ""
echo "[INFO] Verificando sintaxis PHP..."
LINT_ERRORS=0
while IFS= read -r -d '' file; do
    if ! php -l "$file" &>/dev/null; then
        echo "[FAIL] Error de sintaxis: $file"
        LINT_ERRORS=$((LINT_ERRORS + 1))
    fi
done < <(find includes/ admin/ wp-ai-content-scheduler.php -name "*.php" -print0 2>/dev/null)

if [ "$LINT_ERRORS" -gt 0 ]; then
    echo "[ERROR] $LINT_ERRORS archivo(s) con errores de sintaxis. Corregí antes de ejecutar tests."
    exit 1
fi
echo "[OK] Sintaxis PHP sin errores"

# ── 6. Ejecutar PHPUnit ────────────────────────────────────────────────────
echo ""
echo "[INFO] Ejecutando tests..."
echo "─────────────────────────────────────────────────────"
vendor/bin/phpunit --no-coverage
echo "─────────────────────────────────────────────────────"
echo ""
echo "[OK] Tests completados."
