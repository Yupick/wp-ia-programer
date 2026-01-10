# 🤖 WP AI Content Scheduler

Plugin de WordPress que utiliza Inteligencia Artificial para generar, programar y publicar contenido automáticamente.

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![WordPress](https://img.shields.io/badge/wordpress-6.0%2B-blue.svg)
![PHP](https://img.shields.io/badge/php-7.4%2B-purple.svg)
![License](https://img.shields.io/badge/license-GPL--2.0-green.svg)

## 🎯 Descripción

Imagina poder escribir un simple prompt como:

> *"Sobre marketing digital, SEO y redes sociales, redáctame un calendario de programación mensual para publicar 2 temas por día durante 30 días"*

Y que automáticamente el plugin:
- ✅ Genere 60 posts completos con contenido de calidad
- ✅ Cree títulos atractivos optimizados para SEO
- ✅ Genere imágenes relacionadas para cada publicación
- ✅ Complete metadescripciones y keywords
- ✅ Asigne categorías y etiquetas
- ✅ Programe las publicaciones en el calendario
- ✅ Publique automáticamente en las fechas programadas

**Eso es exactamente lo que hace WP AI Content Scheduler.**

## ✨ Características Principales

### 🚀 Generación Automática de Contenido
- Genera posts completos basándose en prompts simples
- Usa GPT-4, Claude o GPT-3.5 Turbo
- Contenido optimizado de 800-1200 palabras
- Estructura profesional con encabezados y listas

### 📅 Programación Inteligente
- Calcula automáticamente calendario de publicación
- Distribuye posts a lo largo del período deseado
- Publicación automática usando WP Cron
- Reprogramación flexible

### 🖼️ Generación de Imágenes
- Integración con DALL-E 3 y DALL-E 2
- Soporte para Stable Diffusion
- Fallback a Unsplash (imágenes gratuitas)
- Alt text automático para accesibilidad

### 🔍 SEO Automático
- Meta descripciones optimizadas
- Extracción inteligente de keywords
- Slugs de URL SEO-friendly
- Compatible con Yoast SEO y Rank Math

### 📊 Dashboard Intuitivo
- Vista de progreso en tiempo real
- Calendario visual de publicaciones
- Estadísticas detalladas
- Gestión fácil de campañas

## 📸 Capturas de Pantalla

Para ver ejemplos visuales de todas las interfaces, abre el archivo:
```
INTERFACES-EJEMPLO.html
```

Incluye:
- Formulario de creación de campaña
- Dashboard con progreso
- Vista de calendario
- Configuración de SEO

## 🏗️ Arquitectura

El plugin está construido con una arquitectura modular y escalable:

```
wp-ai-content-scheduler/
├── wp-ai-content-scheduler.php  # Plugin principal
├── includes/                     # Clases core
│   ├── class-content-generator.php
│   ├── class-ai-connector.php
│   ├── class-prompt-parser.php
│   ├── class-seo-manager.php
│   ├── class-image-generator.php
│   ├── class-scheduler.php
│   └── class-db-manager.php
├── admin/                        # Interfaces de administración
│   ├── class-admin-page.php
│   ├── class-calendar-view.php
│   └── class-settings.php
└── assets/                       # CSS, JS, imágenes
    ├── css/
    └── js/
```

Para más detalles, consulta:
- [ARQUITECTURA.md](ARQUITECTURA.md) - Diagramas y flujo de datos completos

## 🚀 Instalación

### Requisitos
- WordPress 6.0 o superior
- PHP 7.4 o superior
- MySQL 5.7 o superior
- API Key de OpenAI o Claude

### Pasos de Instalación

1. **Descargar el plugin:**
```bash
git clone https://github.com/tu-usuario/wp-ai-content-scheduler.git
```

2. **Copiar a WordPress:**
```bash
cp -r wp-ai-content-scheduler /ruta/a/wordpress/wp-content/plugins/
```

3. **Activar el plugin:**
- Ve a WordPress Admin → Plugins
- Encuentra "WP AI Content Scheduler"
- Click en "Activar"

4. **Configurar API Keys:**
- Ve a AI Content → Configuración
- Ingresa tu API Key de OpenAI o Claude
- Selecciona el modelo de IA deseado
- Guarda los cambios

## 🎮 Uso Rápido

### Crear tu primera campaña:

1. **Ve a AI Content → Campañas**

2. **Escribe tu prompt:**
```
Sobre tecnología blockchain, criptomonedas y NFTs, 
redáctame un calendario mensual para publicar 2 posts 
por día durante 30 días. Incluye imágenes y optimiza 
todo para SEO.
```

3. **Configura los parámetros:**
- Posts por día: 2
- Duración: 30 días
- Fecha de inicio: Selecciona fecha
- Modelo de IA: GPT-4

4. **Click en "Generar Contenido"**

5. **¡Listo!** El plugin comenzará a generar y programar tus posts automáticamente.

## 📖 Ejemplos de Prompts

### Ejemplo 1: Blog de Recetas
```
Crea 30 posts sobre recetas saludables vegetarianas, 
1 por día, con imágenes de comida apetitosa. Enfócate 
en comidas rápidas para personas ocupadas.
```

### Ejemplo 2: Blog Tecnológico
```
Genera contenido sobre desarrollo web, JavaScript, 
React y Node.js. 3 posts por semana durante 2 meses. 
Dirigido a desarrolladores principiantes.
```

### Ejemplo 3: Marketing Digital
```
Posts sobre estrategias de marketing digital, SEO, 
publicidad en redes sociales y email marketing. 
2 por día durante 45 días. Tono profesional.
```

## ⚙️ Configuración Avanzada

### Modelos de IA Disponibles
- **GPT-4:** Mejor calidad, más caro (~$0.03/1K tokens)
- **GPT-3.5 Turbo:** Buen balance precio/calidad (~$0.002/1K tokens)
- **Claude 3.5 Sonnet:** Alta calidad, alternativa a GPT-4 (~$0.015/1K tokens)

### Configuración de SEO
- Auto-generar meta descripciones: ✅
- Extraer keywords automáticamente: ✅
- Optimizar estructura de encabezados: ✅
- Generar slugs SEO-friendly: ✅

### Generadores de Imágenes
- **DALL-E 3:** Mejor calidad, $0.040/imagen
- **DALL-E 2:** Buena calidad, $0.020/imagen
- **Unsplash:** Gratis, imágenes de stock

## 💡 Mejores Prácticas

### 1. Escribe prompts específicos
❌ Mal: "Crea posts sobre comida"  
✅ Bien: "Crea 30 posts sobre recetas mediterráneas saludables, con enfoque en ingredientes de temporada"

### 2. Revisa el contenido generado
Aunque la IA es buena, siempre revisa y edita el contenido antes de publicar.

### 3. Programa con antelación
Genera contenido con al menos 1 semana de anticipación para tener tiempo de revisar.

### 4. Monitorea los costos
Revisa el dashboard de uso de tokens y costos estimados regularmente.

### 5. Personaliza categorías
Después de la primera generación, ajusta las categorías según tu estrategia de contenido.

## 🗺️ Roadmap de Desarrollo

El plugin se desarrollará en 6 fases durante 12 semanas. Para el roadmap completo, consulta:
- [ROADMAP.md](ROADMAP.md)

### Próximas Features (v1.1)
- [ ] Soporte para múltiples idiomas
- [ ] Templates de prompts guardados
- [ ] Integración con más APIs de IA (Gemini, Mistral)
- [ ] Generación de videos cortos con IA
- [ ] Analytics de rendimiento de posts

### MVP (6 semanas)
El MVP incluye las funciones esenciales:
- Generación básica con OpenAI
- Programación automática
- SEO básico
- Dashboard simple

## 🧪 Testing

El plugin incluye tests unitarios e integrados:

```bash
# Instalar dependencias
composer install

# Ejecutar tests
./vendor/bin/phpunit

# Code coverage
./vendor/bin/phpunit --coverage-html coverage
```

## 🤝 Contribuir

¡Las contribuciones son bienvenidas! Por favor:

1. Fork el proyecto
2. Crea una rama para tu feature (`git checkout -b feature/AmazingFeature`)
3. Commit tus cambios (`git commit -m 'Add some AmazingFeature'`)
4. Push a la rama (`git push origin feature/AmazingFeature`)
5. Abre un Pull Request

### Guías de Contribución
- Sigue WordPress Coding Standards
- Añade tests para nuevas funcionalidades
- Actualiza la documentación
- Usa commits descriptivos

## 📄 Licencia

Este proyecto está licenciado bajo GPL v2 o posterior - ver archivo [LICENSE](LICENSE) para detalles.

## 🙏 Agradecimientos

- OpenAI por su increíble API
- Anthropic por Claude
- La comunidad de WordPress
- Todos los contribuidores

## 📞 Soporte

- **Documentación:** [Wiki del proyecto](https://github.com/tu-usuario/wp-ai-content-scheduler/wiki)
- **Issues:** [GitHub Issues](https://github.com/tu-usuario/wp-ai-content-scheduler/issues)
- **Email:** soporte@tudominio.com
- **Twitter:** [@tu_usuario](https://twitter.com/tu_usuario)

## 💰 Costos Estimados

### APIs (uso mensual moderado):
- OpenAI GPT-4: $100-300/mes
- DALL-E: $50-150/mes
- Total: ~$150-450/mes

Para 1000 posts/mes:
- Costo aproximado: $200-400
- Costo por post: $0.20-0.40

Mucho más económico que contratar escritores o usar servicios de contenido tradicionales.

## ⚠️ Consideraciones

- **Calidad:** Siempre revisa el contenido generado antes de publicar
- **Derechos:** El contenido generado por IA puede tener consideraciones legales según tu jurisdicción
- **Costo:** Monitorea tu uso de APIs para evitar sorpresas en la facturación
- **Performance:** La generación masiva puede consumir recursos del servidor

## 🌟 ¿Por qué usar este plugin?

### Ahorra Tiempo
Lo que tomaría días o semanas de escritura manual, se hace en minutos.

### Ahorra Dinero
Más económico que contratar escritores freelance o agencias de contenido.

### Consistencia
Mantén un calendario de publicación consistente sin esfuerzo.

### Escalabilidad
Genera contenido para múltiples sitios o nichos simultáneamente.

### SEO
Contenido optimizado automáticamente para motores de búsqueda.

---

**¿Listo para revolucionar tu creación de contenido?** 🚀

[Descargar Plugin](#) | [Ver Demo](#) | [Documentación Completa](ARQUITECTURA.md)

---

Desarrollado con ❤️ para la comunidad de WordPress
