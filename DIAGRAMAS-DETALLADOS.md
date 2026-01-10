# 🎨 DIAGRAMAS VISUALES DETALLADOS
## WP AI Content Scheduler

---

## 📊 Diagrama de Componentes Expandido

```
┌──────────────────────────────────────────────────────────────────────────┐
│                           WORDPRESS ENVIRONMENT                          │
│                                                                          │
│  ┌────────────────────────────────────────────────────────────────────┐ │
│  │                    WP AI CONTENT SCHEDULER                         │ │
│  │                                                                    │ │
│  │  ┌──────────────────────────────────────────────────────────────┐ │ │
│  │  │                      PRESENTATION LAYER                      │ │ │
│  │  │                                                              │ │ │
│  │  │  ┌─────────────┐  ┌─────────────┐  ┌─────────────┐        │ │ │
│  │  │  │   Create    │  │  Dashboard  │  │  Calendar   │        │ │ │
│  │  │  │  Campaign   │  │    View     │  │    View     │        │ │ │
│  │  │  │    Page     │  │             │  │             │        │ │ │
│  │  │  └──────┬──────┘  └──────┬──────┘  └──────┬──────┘        │ │ │
│  │  │         │                 │                 │               │ │ │
│  │  │         └─────────────────┴─────────────────┘               │ │ │
│  │  │                           │                                 │ │ │
│  │  └───────────────────────────┼─────────────────────────────────┘ │ │
│  │                              │                                   │ │
│  │  ┌───────────────────────────┼─────────────────────────────────┐ │ │
│  │  │                      AJAX LAYER                             │ │ │
│  │  │                           │                                 │ │ │
│  │  │    ┌──────────────────────┼──────────────────────┐         │ │ │
│  │  │    │  JavaScript Controller (admin-script.js)    │         │ │ │
│  │  │    │  • Form Validation                           │         │ │ │
│  │  │    │  • AJAX Requests                             │         │ │ │
│  │  │    │  • Progress Tracking                         │         │ │ │
│  │  │    │  • UI Updates                                │         │ │ │
│  │  │    └──────────────────────┬──────────────────────┘         │ │ │
│  │  │                           │                                 │ │ │
│  │  └───────────────────────────┼─────────────────────────────────┘ │ │
│  │                              │                                   │ │
│  │  ┌───────────────────────────┼─────────────────────────────────┐ │ │
│  │  │                   BUSINESS LOGIC LAYER                      │ │ │
│  │  │                           │                                 │ │ │
│  │  │  ┌────────────────────────▼──────────────────────────────┐ │ │ │
│  │  │  │          Content Generator (Orchestrator)            │ │ │ │
│  │  │  │  • Campaign Management                               │ │ │ │
│  │  │  │  • Workflow Coordination                             │ │ │ │
│  │  │  │  • Error Handling                                    │ │ │ │
│  │  │  └────┬──────────┬──────────┬──────────┬───────────────┘ │ │ │
│  │  │       │          │          │          │                   │ │ │
│  │  │  ┌────▼────┐┌────▼────┐┌───▼─────┐┌───▼──────┐          │ │ │
│  │  │  │ Prompt  ││   AI    ││  Image  ││   SEO    │          │ │ │
│  │  │  │ Parser  ││Connector││Generator││ Manager  │          │ │ │
│  │  │  └────┬────┘└────┬────┘└───┬─────┘└───┬──────┘          │ │ │
│  │  │       │          │          │          │                   │ │ │
│  │  │       └──────────┴──────────┴──────────┘                   │ │ │
│  │  │                           │                                 │ │ │
│  │  │                      ┌────▼─────┐                          │ │ │
│  │  │                      │Scheduler │                          │ │ │
│  │  │                      └────┬─────┘                          │ │ │
│  │  │                           │                                 │ │ │
│  │  └───────────────────────────┼─────────────────────────────────┘ │ │
│  │                              │                                   │ │
│  │  ┌───────────────────────────┼─────────────────────────────────┐ │ │
│  │  │                    DATA ACCESS LAYER                        │ │ │
│  │  │                           │                                 │ │ │
│  │  │                  ┌────────▼──────────┐                     │ │ │
│  │  │                  │   DB Manager      │                     │ │ │
│  │  │                  └────────┬──────────┘                     │ │ │
│  │  │                           │                                 │ │ │
│  │  └───────────────────────────┼─────────────────────────────────┘ │ │
│  │                              │                                   │ │
│  └──────────────────────────────┼───────────────────────────────────┘ │
│                                 │                                     │
│  ┌──────────────────────────────▼───────────────────────────────────┐ │
│  │                      WORDPRESS DATABASE                          │ │
│  │                                                                  │ │
│  │  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐ │ │
│  │  │  wp_posts       │  │  wp_postmeta    │  │  wp_options     │ │ │
│  │  └─────────────────┘  └─────────────────┘  └─────────────────┘ │ │
│  │                                                                  │ │
│  │  ┌──────────────────────┐  ┌──────────────────────┐            │ │
│  │  │ wp_ai_content_       │  │ wp_ai_generated_     │            │ │
│  │  │    campaigns         │  │    posts             │            │ │
│  │  └──────────────────────┘  └──────────────────────┘            │ │
│  │                                                                  │ │
│  │  ┌──────────────────────┐                                       │ │
│  │  │ wp_ai_generation_    │                                       │ │
│  │  │    logs              │                                       │ │
│  │  └──────────────────────┘                                       │ │
│  └──────────────────────────────────────────────────────────────────┘ │
│                                                                          │
│  ┌──────────────────────────────────────────────────────────────────┐ │
│  │                         WP CRON SYSTEM                           │ │
│  │                                                                  │ │
│  │  ┌────────────────┐     ┌────────────────┐                     │ │
│  │  │ wpai_process_  │────▶│wpai_publish_   │                     │ │
│  │  │   campaign     │     │scheduled_post  │                     │ │
│  │  └────────────────┘     └────────────────┘                     │ │
│  └──────────────────────────────────────────────────────────────────┘ │
└──────────────────────────────────────────────────────────────────────────┘
                                    │
                    ┌───────────────┴───────────────┐
                    │                               │
          ┌─────────▼─────────┐         ┌──────────▼──────────┐
          │   OPENAI API      │         │   UNSPLASH API      │
          │                   │         │                     │
          │  • GPT-4          │         │  • Free Images      │
          │  • GPT-3.5        │         │  • Search           │
          │  • DALL-E 3       │         │                     │
          └───────────────────┘         └─────────────────────┘
                    │
          ┌─────────▼─────────┐
          │  ANTHROPIC API    │
          │                   │
          │  • Claude 3.5     │
          │  • Claude 3 Opus  │
          └───────────────────┘
```

---

## 🔄 Flujo de Datos Detallado con Estados

```
┌─────────────────────────────────────────────────────────────────────┐
│ FASE 1: INICIO DE CAMPAÑA                                          │
└─────────────────────────────────────────────────────────────────────┘

Usuario → Formulario
    ├─ Prompt: "Crear 60 posts sobre marketing digital..."
    ├─ Posts/día: 2
    ├─ Duración: 30 días
    ├─ Modelo: GPT-4
    └─ Imágenes: DALL-E 3

         │
         ▼
    Validación
    ✓ Prompt > 50 caracteres
    ✓ Posts/día entre 1-10
    ✓ Duración entre 1-365
         │
         ▼
    AJAX Request
    ↓
    
┌─────────────────────────────────────────────────────────────────────┐
│ FASE 2: PROCESAMIENTO DEL PROMPT                                   │
└─────────────────────────────────────────────────────────────────────┘

Prompt Parser
    ├─ Extraer temas → ["marketing digital", "SEO", "social media"]
    ├─ Extraer cantidad → 60 posts
    ├─ Extraer frecuencia → 2/día
    ├─ Extraer duración → 30 días
    └─ Extraer requisitos → [SEO, images, scheduled]
         │
         ▼
    Parsed Data Object
    {
        topics: [...],
        quantity: 60,
        frequency: 2,
        duration: 30,
        requirements: [...]
    }
         │
         ▼

┌─────────────────────────────────────────────────────────────────────┐
│ FASE 3: GENERACIÓN DEL PLAN EDITORIAL                              │
└─────────────────────────────────────────────────────────────────────┘

AI Connector (GPT-4)
    ├─ Prompt Engineering →
    │   "Crea plan editorial para 60 posts sobre..."
    │
    ├─ API Call → OpenAI
    │
    └─ Response → Editorial Plan JSON
         │
         ▼
    Editorial Plan
    {
        "posts": [
            {
                "day": 1,
                "time": "09:00",
                "title": "10 Estrategias de Marketing Digital...",
                "description": "...",
                "keywords": ["marketing", "digital", "estrategias"],
                "category": "Marketing",
                "image_prompt": "professional marketing team..."
            },
            { ... },  // 59 posts más
        ]
    }
         │
         ▼

┌─────────────────────────────────────────────────────────────────────┐
│ FASE 4: CREACIÓN DE CAMPAÑA EN DB                                  │
└─────────────────────────────────────────────────────────────────────┘

DB Manager → INSERT
    ├─ Table: wp_ai_content_campaigns
    ├─ campaign_name: "Marketing Mayo 2026"
    ├─ prompt: "..."
    ├─ status: "generating" ◄─── ESTADO INICIAL
    ├─ total_posts: 60
    ├─ posts_generated: 0
    └─ posts_published: 0
         │
         ▼
    Campaign ID: 123
         │
         ▼

┌─────────────────────────────────────────────────────────────────────┐
│ FASE 5: PROGRAMACIÓN DE GENERACIÓN ASÍNCRONA                       │
└─────────────────────────────────────────────────────────────────────┘

WP Cron
    └─ Schedule Event: wpai_process_campaign
       ├─ Campaign ID: 123
       ├─ When: Now + 10 seconds
       └─ Callback: process_campaign_posts()
         │
         ▼
    Return to User
    {
        "success": true,
        "campaign_id": 123,
        "message": "Campaña creada. Generando contenido..."
    }
         │
         ▼
    UI Updates
    ├─ Redirect → Dashboard
    ├─ Show Progress: 0%
    └─ Start Polling (every 5s)

═══════════════════════════════════════════════════════════════════════
         BACKGROUND PROCESSING (Usuario puede cerrar browser)
═══════════════════════════════════════════════════════════════════════

┌─────────────────────────────────────────────────────────────────────┐
│ FASE 6: GENERACIÓN DE POSTS (Loop para cada post)                  │
└─────────────────────────────────────────────────────────────────────┘

For Post #1 to #60:
    │
    ├─ Status Update → "generating_post_X"
    │
    ├─ PASO 1: Generar Título
    │   ├─ AI Connector (GPT-4)
    │   ├─ Prompt: "Escribe título atractivo sobre..."
    │   └─ Result: "10 Estrategias de Marketing Digital..."
    │
    ├─ PASO 2: Generar Contenido
    │   ├─ AI Connector (GPT-4)
    │   ├─ Prompt: "Escribe artículo completo sobre..."
    │   ├─ Max tokens: 3000
    │   └─ Result: HTML con 1200 palabras
    │
    ├─ PASO 3: Generar Imagen
    │   ├─ Image Generator (DALL-E 3)
    │   ├─ Prompt: "professional marketing team..."
    │   ├─ Download image
    │   └─ Upload to WP Media Library
    │       └─ Result: Attachment ID: 456
    │
    ├─ PASO 4: Generar SEO
    │   ├─ SEO Manager
    │   ├─ Generate meta description
    │   ├─ Extract keywords
    │   └─ Optimize slug
    │       └─ Result: SEO Data Object
    │
    ├─ PASO 5: Crear Post en WordPress
    │   ├─ wp_insert_post()
    │   ├─ Status: "draft"
    │   ├─ Set featured image
    │   ├─ Set categories
    │   ├─ Set tags
    │   └─ Set meta (SEO)
    │       └─ Result: Post ID: 789
    │
    ├─ PASO 6: Programar Publicación
    │   ├─ Calculate date: 2026-05-01 09:00
    │   ├─ Update post_date
    │   ├─ Update post_status: "future"
    │   └─ Schedule WP Cron event
    │
    ├─ PASO 7: Registrar en DB
    │   ├─ Table: wp_ai_generated_posts
    │   ├─ campaign_id: 123
    │   ├─ post_id: 789
    │   ├─ status: "completed"
    │   └─ tokens_used: 2500
    │
    ├─ PASO 8: Update Campaign Progress
    │   ├─ posts_generated: +1
    │   └─ Status: "generating" (continúa)
    │
    └─ Next Post → Repeat

         │
         ▼
    All Posts Generated
    ├─ Update Campaign
    │   ├─ status: "completed" ◄─── ESTADO FINAL
    │   ├─ posts_generated: 60
    │   └─ end_date: NOW
    │
    └─ Send Notification
        └─ Email: "Campaña completada!"

═══════════════════════════════════════════════════════════════════════
                        PUBLICACIÓN AUTOMÁTICA
═══════════════════════════════════════════════════════════════════════

┌─────────────────────────────────────────────────────────────────────┐
│ FASE 7: PUBLICACIÓN PROGRAMADA (WP Cron diario)                    │
└─────────────────────────────────────────────────────────────────────┘

Día 1 (2026-05-01):
    │
    ├─ 09:00 → WP Cron: wpai_publish_scheduled_post(789)
    │   ├─ wp_publish_post(789)
    │   ├─ Update status: "publish"
    │   ├─ Update campaign.posts_published: +1
    │   └─ Log action
    │
    └─ 15:00 → WP Cron: wpai_publish_scheduled_post(790)
        ├─ wp_publish_post(790)
        └─ ...

Día 2 (2026-05-02):
    ├─ 09:00 → Post #791
    └─ 15:00 → Post #792

... (continúa 30 días)

Día 30 (2026-05-30):
    ├─ 09:00 → Post #847
    └─ 15:00 → Post #848 (último)
         │
         ▼
    Campaign Status: "published"
    All 60 posts: LIVE ✓
```

---

## 🎯 Diagrama de Estados de Post

```
┌─────────┐
│ PENDING │  (Post planificado pero no generado)
└────┬────┘
     │
     ▼
┌────────────┐
│ GENERATING │  (Generando contenido con AI)
└─────┬──────┘
      │
      ▼
 ┌─────────┐
 │  DRAFT  │  (Post creado en WP como borrador)
 └────┬────┘
      │
      ▼
 ┌─────────┐
 │ FUTURE  │  (Post programado para publicación)
 └────┬────┘
      │
      ▼
┌───────────┐
│ PUBLISHED │  (Post publicado y visible)
└───────────┘

Estados de Error:
┌────────┐
│ FAILED │  (Error en generación - retry disponible)
└────────┘
```

---

## 💾 Modelo de Datos Relacional

```
┌─────────────────────────────────────┐
│   wp_ai_content_campaigns           │
├─────────────────────────────────────┤
│ PK  id                              │
│     campaign_name                   │
│     prompt (TEXT)                   │
│     status                          │
│     total_posts                     │
│     posts_generated                 │
│     posts_published                 │
│     start_date                      │
│     end_date                        │
│     created_at                      │
│     updated_at                      │
└──────────┬──────────────────────────┘
           │ 1
           │
           │ N
┌──────────▼──────────────────────────┐
│   wp_ai_generated_posts             │
├─────────────────────────────────────┤
│ PK  id                              │
│ FK  campaign_id ───────────┐        │
│ FK  post_id ───────┐       │        │
│     scheduled_date  │       │        │
│     generation_status│      │        │
│     ai_model        │       │        │
│     tokens_used     │       │        │
│     created_at      │       │        │
└─────────────────────┼───────┼────────┘
                      │       │
                      │       │
        ┌─────────────┘       │
        │                     │
        │ 1                   │ 1
        │                     │
┌───────▼───────────┐    ┌────▼─────────────────────┐
│   wp_posts        │    │   wp_ai_generation_logs  │
├───────────────────┤    ├──────────────────────────┤
│ PK  ID            │    │ PK  id                   │
│     post_title    │    │ FK  campaign_id          │
│     post_content  │    │ FK  post_id              │
│     post_status   │    │     action               │
│     post_date     │    │     details (JSON)       │
│     ...           │    │     created_at           │
└───────────────────┘    └──────────────────────────┘
```

Este archivo proporciona visualizaciones detalladas de toda la arquitectura y flujo del sistema.
