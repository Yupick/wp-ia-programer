# Contribuir a WP AI Content Scheduler

¡Gracias por tu interés en contribuir! 🎉

## 📋 Tabla de Contenidos

- [Código de Conducta](#código-de-conducta)
- [¿Cómo puedo contribuir?](#cómo-puedo-contribuir)
- [Configuración del Entorno](#configuración-del-entorno)
- [Guías de Estilo](#guías-de-estilo)
- [Proceso de Pull Request](#proceso-de-pull-request)

## 📜 Código de Conducta

Este proyecto sigue el [Código de Conducta de Contributor Covenant](https://www.contributor-covenant.org/). Al participar, se espera que mantengas este código.

## 🤝 ¿Cómo puedo contribuir?

### Reportar Bugs

Si encuentras un bug:

1. **Verifica** que no exista un issue abierto sobre el mismo problema
2. **Crea** un nuevo issue con:
   - Título descriptivo
   - Pasos para reproducir
   - Comportamiento esperado vs actual
   - Versiones de WordPress, PHP y plugin
   - Logs o screenshots si aplica

### Sugerir Features

Para sugerir nuevas funcionalidades:

1. **Abre** un issue con el tag `enhancement`
2. **Describe** el problema que resuelve
3. **Explica** la solución propuesta
4. **Incluye** casos de uso

### Contribuir con Código

1. **Fork** el repositorio
2. **Crea** una rama desde `develop`:
   ```bash
   git checkout -b feature/mi-nueva-feature
   ```
3. **Implementa** tus cambios
4. **Escribe** tests si es necesario
5. **Commit** tus cambios siguiendo [Conventional Commits](https://www.conventionalcommits.org/)
6. **Push** a tu fork
7. **Abre** un Pull Request

## ⚙️ Configuración del Entorno

### Requisitos Previos

- PHP 7.4+
- WordPress 6.0+
- Composer
- Node.js 16+
- Git

### Setup Local

```bash
# Clonar el repositorio
git clone https://github.com/tu-usuario/wp-ai-content-scheduler.git
cd wp-ai-content-scheduler

# Instalar dependencias PHP
composer install

# Instalar dependencias JavaScript
npm install

# Copiar configuración de ejemplo
cp .env.example .env

# Editar .env con tus API keys
nano .env
```

### Estructura de Ramas

- `main` - Código estable en producción
- `develop` - Rama de desarrollo principal
- `feature/*` - Nuevas funcionalidades
- `bugfix/*` - Correcciones de bugs
- `hotfix/*` - Fixes urgentes en producción

## 📝 Guías de Estilo

### PHP

Seguimos [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/wordpress-coding-standards/php/):

```bash
# Verificar código
composer phpcs

# Auto-corregir
composer phpcbf
```

**Reglas importantes:**
- Usar tabs para indentación
- Espacios alrededor de operadores
- Nombres de funciones en snake_case
- Nombres de clases en PascalCase con prefijo WPAI_

### JavaScript

Seguimos ES6+ con ESLint:

```bash
# Verificar código
npm run lint

# Auto-formatear
npm run format
```

### CSS

- Usar CSS variables para colores
- Prefijo `.wpai-` para todas las clases
- Mobile-first approach
- Comentar secciones principales

### Commits

Usamos [Conventional Commits](https://www.conventionalcommits.org/):

```
tipo(scope): descripción

[cuerpo opcional]

[footer opcional]
```

**Tipos:**
- `feat`: Nueva funcionalidad
- `fix`: Corrección de bug
- `docs`: Cambios en documentación
- `style`: Formato, punto y coma, etc.
- `refactor`: Refactorización de código
- `test`: Añadir tests
- `chore`: Tareas de mantenimiento

**Ejemplos:**
```
feat(generator): añadir soporte para Claude 3.5 Sonnet

fix(scheduler): corregir timezone en posts programados

docs(readme): actualizar ejemplos de instalación

refactor(ai-connector): mejorar manejo de errores
```

## 🔍 Tests

### Ejecutar Tests

```bash
# Tests PHP
composer test

# Tests JavaScript
npm test

# Tests con cobertura
composer test -- --coverage-html coverage/
```

### Escribir Tests

```php
<?php
class WPAI_Test_Content_Generator extends WP_UnitTestCase {
    
    public function test_generate_campaign_creates_posts() {
        $generator = new WPAI_Content_Generator();
        
        $result = $generator->generate_campaign('Test prompt', [
            'posts_per_day' => 2,
            'duration' => 5
        ]);
        
        $this->assertTrue($result['success']);
        $this->assertEquals(10, $result['total_posts']);
    }
}
```

## 🚀 Proceso de Pull Request

### Antes de enviar

- [ ] Tests pasan: `composer test && npm test`
- [ ] Código cumple standards: `composer phpcs && npm run lint`
- [ ] Documentación actualizada
- [ ] CHANGELOG.md actualizado
- [ ] Commits siguen Conventional Commits

### Template de PR

```markdown
## Descripción
[Descripción clara de los cambios]

## Tipo de cambio
- [ ] Bug fix
- [ ] Nueva funcionalidad
- [ ] Breaking change
- [ ] Documentación

## ¿Cómo se probó?
[Descripción de tests realizados]

## Checklist
- [ ] Tests añadidos/actualizados
- [ ] Documentación actualizada
- [ ] CHANGELOG.md actualizado
- [ ] No hay warnings ni errores
```

### Revisión de Código

Todos los PRs requieren:
- ✅ Aprobación de al menos 1 maintainer
- ✅ CI/CD passing
- ✅ No conflictos con `develop`
- ✅ Código revisado

## 📚 Recursos Adicionales

- [WordPress Plugin Handbook](https://developer.wordpress.org/plugins/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [PHPUnit Documentation](https://phpunit.de/documentation.html)
- [OpenAI API Documentation](https://platform.openai.com/docs)

## 💬 Comunidad

- **Issues**: Para bugs y features
- **Discussions**: Para preguntas y discusiones
- **Email**: soporte@ejemplo.com

## 🎖️ Reconocimientos

Los contribuidores serán listados en el CHANGELOG y README.

¡Gracias por contribuir! 🙌

## ✅ Checklist de Release

Antes de etiquetar una nueva versión, el maintainer debe confirmar **cada punto** de esta lista.

### 1. Calidad de código

- [ ] `php -l wp-ai-content-scheduler.php` y todos los archivos de `includes/` y `admin/` → sin errores de sintaxis
- [ ] `composer phpcs` pasa sin errores críticos (o los warnings están documentados como excepciones aceptadas)
- [ ] No quedan instrucciones `var_dump`, `print_r` ni `die()` de depuración temporal

### 2. Tests

- [ ] `composer install` ejecutado con éxito (vendor/ actualizado)
- [ ] `composer test` (PHPUnit) → todos los tests pasan (`OK, N tests, M assertions`)
- [ ] Cobertura: los módulos críticos (`class-content-generator.php`, `class-prompt-parser.php`) tienen al menos un test de smoke

### 3. Funcional — smoke tests manuales

- [ ] Crear una campaña desde el panel admin → se generan posts correctamente
- [ ] El proveedor de IA activo (OpenAI/Groq/Claude) responde sin error 500
- [ ] El proveedor de imágenes activo (Pollinations/HuggingFace/Unsplash) adjunta imagen al post
- [ ] El cron (`wpai_publish_scheduled_post`) publica el post en la fecha/hora configurada
- [ ] Panel "🔍 Diagnóstico" (`wp-ai-diagnostic`) muestra estado correcto de cron y APIs
- [ ] Ningún error PHP en el log de WordPress tras las operaciones anteriores

### 4. Documentación y versión

- [ ] `CHANGELOG.md` tiene entrada para la nueva versión (formato `## [X.Y.Z] - YYYY-MM-DD`)
- [ ] Constante `WPAI_VERSION` en `wp-ai-content-scheduler.php` actualizada
- [ ] `Version:` en el encabezado del plugin (bloque de comentario) actualizada
- [ ] `README.md` actualizado si cambia algún requisito o funcionalidad pública

### 5. Seguridad

- [ ] Todas las queries SQL usan `$wpdb->prepare()` para parámetros variables
- [ ] Todos los inputs AJAX tienen `check_ajax_referer()` y validación de rangos
- [ ] Los datos de salida HTML usan `esc_html()` / `esc_url()` / `esc_attr()` según corresponda
- [ ] Ninguna API key ni dato sensible se loguea fuera de `WP_DEBUG`

### 6. Empaquetado

- [ ] Directorio `vendor/` **excluido** del zip de distribución (o incluir solo las dependencias de producción)
- [ ] Directorio `tests/` excluido del zip de distribución
- [ ] El archivo `.zip` resultante se instala limpio en un WordPress de prueba sin errores de activación
