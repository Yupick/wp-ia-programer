# Arquitectura del Plugin: WP AI Content Scheduler

## 🎯 Visión General

Plugin de WordPress que utiliza IA para generar, programar y publicar contenido de forma automatizada basándose en prompts del usuario.

## 📊 Diagrama de Arquitectura

```
┌─────────────────────────────────────────────────────────────────┐
│                         WORDPRESS                               │
│  ┌───────────────────────────────────────────────────────────┐  │
│  │              WP AI Content Scheduler Plugin               │  │
│  │                                                           │  │
│  │  ┌─────────────────┐      ┌─────────────────┐           │  │
│  │  │   Admin Panel   │      │  Cron System    │           │  │
│  │  │   Interface     │      │  (Scheduler)    │           │  │
│  │  └────────┬────────┘      └────────┬────────┘           │  │
│  │           │                        │                     │  │
│  │           ▼                        ▼                     │  │
│  │  ┌──────────────────────────────────────────┐           │  │
│  │  │         Content Manager                  │           │  │
│  │  │  - Parse Prompt                          │           │  │
│  │  │  - Generate Content Plan                 │           │  │
│  │  │  - Schedule Posts                        │           │  │
│  │  └──────────────┬───────────────────────────┘           │  │
│  │                 │                                        │  │
│  │                 ▼                                        │  │
│  │  ┌──────────────────────────────────────────┐           │  │
│  │  │         AI Integration Layer             │           │  │
│  │  │  - OpenAI API                            │           │  │
│  │  │  - Claude API                            │           │  │
│  │  │  - DALL-E / Stable Diffusion             │           │  │
│  │  └──────────────┬───────────────────────────┘           │  │
│  │                 │                                        │  │
│  │                 ▼                                        │  │
│  │  ┌──────────────────────────────────────────┐           │  │
│  │  │         SEO & Metadata Manager           │           │  │
│  │  │  - Keywords Extraction                   │           │  │
│  │  │  - Meta Description                      │           │  │
│  │  │  - Categories & Tags                     │           │  │
│  │  └──────────────┬───────────────────────────┘           │  │
│  │                 │                                        │  │
│  │                 ▼                                        │  │
│  │  ┌──────────────────────────────────────────┐           │  │
│  │  │         WordPress DB                     │           │  │
│  │  │  - wp_posts                              │           │  │
│  │  │  - wp_postmeta                           │           │  │
│  │  │  - custom tables                         │           │  │
│  │  └──────────────────────────────────────────┘           │  │
│  └───────────────────────────────────────────────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
                              │
                              ▼
                   ┌──────────────────────┐
                   │   External APIs      │
                   │  - OpenAI            │
                   │  - Claude            │
                   │  - Image Generation  │
                   └──────────────────────┘
```

## 🔄 Flujo de Datos

```
[Usuario] 
   │
   └──> Ingresa Prompt
          │
          ▼
   [Content Manager]
          │
          ├──> Parse del Prompt
          │    (Extrae: temas, cantidad, duración, frecuencia)
          │
          ├──> Llama a IA para generar plan editorial
          │    │
          │    └──> [AI API] Retorna estructura de posts
          │
          ├──> Para cada post:
          │    │
          │    ├──> Genera título (AI)
          │    ├──> Genera cuerpo (AI)
          │    ├──> Genera imagen (DALL-E/SD)
          │    ├──> Genera SEO (AI)
          │    └──> Extrae keywords, categorías
          │
          ├──> Crea posts en estado "borrador"
          │
          ├──> Programa fechas de publicación
          │    │
          │    └──> [WP Cron] Agenda eventos
          │
          └──> [Base de Datos]
               - Guarda posts
               - Guarda metadata
               - Guarda schedule
```

## 🏗️ Estructura de Componentes

### 1. **Admin Interface** (`/admin`)
- `class-admin-page.php` - Página principal del plugin
- `class-calendar-view.php` - Vista de calendario
- `class-settings.php` - Configuraciones

### 2. **Core Engine** (`/includes`)
- `class-content-generator.php` - Generador principal
- `class-ai-connector.php` - Conexión con APIs de IA
- `class-prompt-parser.php` - Parser de prompts
- `class-seo-manager.php` - Gestión de SEO
- `class-image-generator.php` - Generación de imágenes
- `class-scheduler.php` - Programador de posts

### 3. **Database** (`/includes/database`)
- `class-db-manager.php` - Gestión de BD
- Schema de tablas personalizadas

### 4. **Assets** (`/assets`)
- CSS para la interfaz
- JavaScript para interactividad
- Imágenes y recursos

## 🗄️ Modelo de Datos

### Tabla: `wp_ai_content_campaigns`
```sql
CREATE TABLE wp_ai_content_campaigns (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_name VARCHAR(255) NOT NULL,
    prompt TEXT NOT NULL,
    status VARCHAR(50) DEFAULT 'pending',
    total_posts INT DEFAULT 0,
    posts_generated INT DEFAULT 0,
    posts_published INT DEFAULT 0,
    start_date DATE,
    end_date DATE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### Tabla: `wp_ai_generated_posts`
```sql
CREATE TABLE wp_ai_generated_posts (
    id BIGINT(20) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    campaign_id BIGINT(20) UNSIGNED,
    post_id BIGINT(20) UNSIGNED,
    scheduled_date DATETIME,
    generation_status VARCHAR(50) DEFAULT 'pending',
    ai_model VARCHAR(100),
    tokens_used INT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (campaign_id) REFERENCES wp_ai_content_campaigns(id),
    FOREIGN KEY (post_id) REFERENCES wp_posts(ID)
);
```

## 🔌 APIs Requeridas

### OpenAI / Claude
- **Endpoint**: Completions API
- **Uso**: Generación de títulos, contenido, SEO
- **Modelos sugeridos**: GPT-4, Claude 3.5 Sonnet

### DALL-E / Stable Diffusion
- **Uso**: Generación de imágenes
- **Alternativa**: Unsplash API (imágenes libres)

## 🔒 Seguridad

1. **API Keys**: Almacenamiento seguro en wp-config.php
2. **Nonces**: Validación de formularios
3. **Capabilities**: Verificación de permisos de usuario
4. **Sanitización**: Limpieza de inputs del usuario
5. **Rate Limiting**: Control de llamadas a APIs

## ⚡ Performance

1. **Background Processing**: Uso de WP Cron para generación asíncrona
2. **Cache**: Implementación de cache para respuestas de IA
3. **Batch Processing**: Generación de posts en lotes
4. **Queue System**: Cola de trabajos para no saturar APIs

## 🎨 Tecnologías

- **Backend**: PHP 7.4+
- **Frontend**: JavaScript (Vanilla/React)
- **Styling**: CSS3, Tailwind CSS
- **APIs**: OpenAI, Claude, DALL-E
- **WordPress**: 6.0+
