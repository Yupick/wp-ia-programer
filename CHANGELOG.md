# Changelog

Todos los cambios notables de este proyecto serán documentados en este archivo.

El formato está basado en [Keep a Changelog](https://keepachangelog.com/es-ES/1.0.0/),
y este proyecto adhiere a [Versionado Semántico](https://semver.org/lang/es/).

## [Unreleased]

### Planeado para v1.1
- Soporte multi-idioma
- Templates de prompts guardados
- Integración con Gemini AI
- Generación de videos cortos
- A/B testing automático

## [1.0.0] - 2026-03-01

### Added
- 🎉 **Release inicial del plugin**
- Integración con OpenAI (GPT-4, GPT-3.5 Turbo)
- Integración con Claude 3.5 Sonnet
- Generación automática de contenido basada en prompts
- Sistema de programación de posts con WP Cron
- Generación de imágenes con DALL-E 3 y DALL-E 2
- Integración con Unsplash para imágenes gratuitas
- Optimización SEO automática
- Extracción de keywords
- Generación de meta descripciones
- Dashboard con progreso en tiempo real
- Vista de calendario de publicaciones
- Panel de configuración
- Sistema de campañas
- Base de datos personalizada (3 tablas)
- Sistema de logs y auditoría
- Compatibilidad con Yoast SEO
- Compatibilidad con Rank Math
- AJAX para interacción sin recargar
- Procesamiento en background
- Sistema de notificaciones
- Manejo robusto de errores
- Rate limiting para APIs
- Sistema de retry automático
- Documentación completa
- Tests unitarios e integración

### Security
- Validación de nonces en formularios
- Sanitización de inputs
- Almacenamiento seguro de API keys
- Verificación de capacidades de usuario
- Protección contra inyección SQL
- Escape de outputs

## [0.9.0] - 2026-02-15 (Beta)

### Added
- Beta testing con usuarios seleccionados
- Funcionalidades core completas
- Interfaces de administración

### Fixed
- Bugs menores en generación de contenido
- Mejoras en performance del scheduler
- Optimización de queries de base de datos

## [0.5.0] - 2026-01-20 (Alpha)

### Added
- Prototipo funcional
- Integración básica con OpenAI
- Sistema de generación básico
- Dashboard inicial

### Known Issues
- Performance puede degradarse con >100 posts
- UI necesita pulido
- Falta documentación de usuario

## [0.1.0] - 2026-01-07 (Inicio del Proyecto)

### Added
- Estructura inicial del proyecto
- Documentación completa:
  - README.md
  - ARQUITECTURA.md
  - ROADMAP.md
  - CASOS-DE-USO.md
  - RESUMEN-EJECUTIVO.md
- Código base de todas las clases PHP
- JavaScript y CSS frontend
- Configuración de desarrollo (composer.json, package.json)
- Licencias y archivos de contribución

---

## Tipos de cambios

- `Added` - Nuevas funcionalidades
- `Changed` - Cambios en funcionalidades existentes
- `Deprecated` - Funcionalidades que serán removidas
- `Removed` - Funcionalidades removidas
- `Fixed` - Corrección de bugs
- `Security` - Cambios de seguridad

## Enlaces

- [Repositorio](https://github.com/tu-usuario/wp-ai-content-scheduler)
- [Issues](https://github.com/tu-usuario/wp-ai-content-scheduler/issues)
- [Documentación](https://github.com/tu-usuario/wp-ai-content-scheduler/wiki)
