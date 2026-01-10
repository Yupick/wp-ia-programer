#!/bin/bash

echo "🚀 Setup de WP AI Content Scheduler"
echo "===================================="
echo ""

# Colores
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Verificar requisitos
echo "📋 Verificando requisitos..."

# PHP
if ! command -v php &> /dev/null; then
    echo -e "${RED}❌ PHP no encontrado${NC}"
    exit 1
fi
echo -e "${GREEN}✓${NC} PHP $(php -v | head -n 1)"

# Composer
if ! command -v composer &> /dev/null; then
    echo -e "${RED}❌ Composer no encontrado${NC}"
    exit 1
fi
echo -e "${GREEN}✓${NC} Composer instalado"

# Node
if ! command -v node &> /dev/null; then
    echo -e "${RED}❌ Node.js no encontrado${NC}"
    exit 1
fi
echo -e "${GREEN}✓${NC} Node.js $(node -v)"

# Git
if ! command -v git &> /dev/null; then
    echo -e "${RED}❌ Git no encontrado${NC}"
    exit 1
fi
echo -e "${GREEN}✓${NC} Git instalado"

echo ""
echo "📦 Instalando dependencias..."

# Instalar dependencias PHP
cd wp-ai-content-scheduler
echo "Installing PHP dependencies..."
composer install --no-interaction

# Instalar dependencias JavaScript
echo "Installing JavaScript dependencies..."
npm install

# Copiar archivo de configuración
if [ ! -f ../.env ]; then
    echo ""
    echo "📝 Creando archivo .env..."
    cp ../.env.example ../.env
    echo -e "${YELLOW}⚠️  Recuerda editar .env con tus API keys${NC}"
fi

# Crear directorios necesarios
echo ""
echo "📁 Creando estructura de directorios..."
mkdir -p assets/images
mkdir -p logs
mkdir -p tmp

echo ""
echo -e "${GREEN}✅ Setup completado!${NC}"
echo ""
echo "📚 Próximos pasos:"
echo "   1. Edita .env con tus API keys de OpenAI"
echo "   2. Copia el plugin a wp-content/plugins/"
echo "   3. Activa el plugin en WordPress"
echo "   4. Ve a AI Content → Configuración"
echo ""
echo "📖 Documentación: README.md"
echo "🚀 ¡Listo para comenzar!"
