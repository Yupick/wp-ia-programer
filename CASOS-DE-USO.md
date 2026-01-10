# 🔄 DIAGRAMAS DE FLUJO Y CASOS DE USO

## Plugin: WP AI Content Scheduler

---

## 📊 Diagrama de Flujo Principal

```
┌─────────────────────────────────────────────────────────────────┐
│                    INICIO: Usuario en Admin Panel               │
└────────────────────┬────────────────────────────────────────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ Escribe Prompt       │
          │ + Configuración      │
          └──────────┬───────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ Validar Formulario   │
          └──────────┬───────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ Parser extrae:       │
          │ - Temas              │
          │ - Cantidad           │
          │ - Frecuencia         │
          │ - Duración           │
          └──────────┬───────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ AI genera plan       │
          │ editorial completo   │
          └──────────┬───────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ Crear campaña en DB  │
          │ (status: generating) │
          └──────────┬───────────┘
                     │
                     ▼
          ┌──────────────────────┐
          │ Usuario ve Dashboard │
          │ con progreso 0%      │
          └──────────┬───────────┘
                     │
                     ▼
    ┌────────────────────────────────────────┐
    │    PROCESAMIENTO EN BACKGROUND          │
    │    (WP Cron / Action Scheduler)        │
    └────────────────┬───────────────────────┘
                     │
                     ▼
       ┌─────────────────────────┐
       │  Para cada post:        │
       └─────────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 1. Generar título    │
          │    con AI            │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 2. Generar contenido │
          │    (800-1200 palabras)│
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 3. Generar imagen    │
          │    (DALL-E/Unsplash) │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 4. Generar SEO       │
          │    - Meta desc       │
          │    - Keywords        │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 5. Crear post en WP  │
          │    (status: draft)   │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 6. Upload imagen     │
          │    y set featured    │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 7. Asignar categorías│
          │    tags, y metadata  │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 8. Programar fecha   │
          │    de publicación    │
          └──────────┬───────────┘
                     │
          ┌──────────▼───────────┐
          │ 9. Actualizar        │
          │    progreso en DB    │
          └──────────┬───────────┘
                     │
                     ▼
          ¿Más posts pendientes?
                     │
              Sí ◄───┤───► No
              │              │
              └──────────┐   │
                         ▼   ▼
              ┌────────────────────┐
              │ TODOS GENERADOS    │
              │ Status: completed  │
              └────────┬───────────┘
                       │
                       ▼
         ┌─────────────────────────┐
         │  WP CRON PUBLICACIÓN    │
         │  En fechas programadas  │
         └─────────────┬───────────┘
                       │
                       ▼
              ┌────────────────┐
              │ Post publicado │
              │ (status: publish)│
              └────────┬───────┘
                       │
                       ▼
              ┌────────────────┐
              │ Enviar         │
              │ notificación   │
              └────────────────┘
```

---

## 🎯 Casos de Uso Detallados

### Caso de Uso 1: Blog de Marketing Digital

**Escenario:** Una agencia de marketing quiere publicar contenido diario sobre tendencias digitales.

**Prompt del usuario:**
```
Sobre marketing digital, publicidad en redes sociales, 
SEO y email marketing, redacta un calendario de 
publicación para 2 posts diarios durante 30 días. 
Enfoque en pequeñas empresas.
```

**Configuración:**
- Posts por día: 2
- Duración: 30 días
- Fecha inicio: 1 Febrero 2026
- Modelo IA: GPT-4
- Imágenes: DALL-E 3

**Resultado esperado:**
- 60 posts generados
- Títulos como:
  - "5 Estrategias de Facebook Ads para PYMEs"
  - "SEO Local: Cómo Posicionar tu Negocio"
  - "Email Marketing: 10 Plantillas que Convierten"
- Imágenes profesionales de marketing
- Meta descripciones optimizadas
- Keywords: "marketing digital", "pymes", "seo", etc.
- Categoría: Marketing Digital
- Publicación: 2 posts/día a las 09:00 y 15:00

**Línea de tiempo:**
```
Día 1 (07-01-2026):
├─ 00:00 - Usuario crea campaña
├─ 00:01 - Parser extrae info
├─ 00:02 - AI genera plan editorial
├─ 00:03 - Inicia generación de posts
├─ 00:15 - Primeros 10 posts listos
├─ 01:00 - 30 posts generados (50%)
├─ 02:00 - 60 posts completos (100%)
└─ 02:01 - Campaña lista, posts programados

Día 2 (01-02-2026):
├─ 09:00 - Post #1 se publica automáticamente
└─ 15:00 - Post #2 se publica automáticamente

Día 3 (02-02-2026):
├─ 09:00 - Post #3 publicado
└─ 15:00 - Post #4 publicado

... (continúa 30 días)

Día 31 (01-03-2026):
└─ Campaña completada, 60 posts publicados
```

---

### Caso de Uso 2: Blog de Recetas Vegetarianas

**Escenario:** Food blogger quiere crear contenido de recetas saludables.

**Prompt:**
```
Crea 45 posts sobre recetas vegetarianas saludables, 
enfocadas en ingredientes de temporada. 1 post diario, 
con imágenes de comida apetitosa. Para personas que 
buscan alimentación saludable y rápida.
```

**Flujo específico:**

```
1. Parse del Prompt
   ├─ Temas identificados: ["recetas vegetarianas", "saludable", "temporada"]
   ├─ Cantidad: 45 posts
   ├─ Frecuencia: 1 post/día
   └─ Duración: 45 días

2. Generación del Plan Editorial (AI)
   ├─ Post 1: "Ensalada de Quinoa con Aguacate y Limón"
   ├─ Post 2: "Curry de Garbanzos con Espinacas"
   ├─ Post 3: "Bowl Buddha con Tofu Marinado"
   └─ ... (42 posts más)

3. Generación de cada Post
   ├─ Contenido incluye:
   │   ├─ Introducción nutricional
   │   ├─ Lista de ingredientes
   │   ├─ Paso a paso de preparación
   │   ├─ Tips de cocina
   │   ├─ Valor nutricional
   │   └─ Variaciones posibles
   │
   ├─ Imagen generada:
   │   ├─ Prompt: "food photography, vegetarian quinoa salad
   │   │          with avocado, professional, appetizing"
   │   └─ Alt text: "Ensalada de Quinoa con Aguacate"
   │
   └─ SEO:
       ├─ Meta: "Descubre cómo preparar una deliciosa ensalada
       │         de quinoa vegetariana en 15 minutos..."
       ├─ Keywords: ["receta vegetariana", "quinoa", "saludable"]
       └─ Categoría: Recetas, Vegetariano

4. Programación
   └─ 1 post diario a las 10:00 AM durante 45 días
```

---

### Caso de Uso 3: Blog Educativo de Programación

**Escenario:** Instructor de programación quiere crear tutoriales.

**Prompt:**
```
Genera contenido educativo sobre JavaScript, React, 
Node.js y desarrollo web. 3 posts por semana durante 
3 meses. Dirigido a programadores principiantes con 
ejemplos de código.
```

**Configuración especial:**
- Posts por semana: 3
- Duración: 12 semanas (84 días)
- Total posts: 36
- Días de publicación: Lunes, Miércoles, Viernes

**Plan Editorial Generado:**

```
Semana 1:
├─ Lun: "JavaScript Básico: Variables y Tipos de Datos"
├─ Mié: "Funciones en JavaScript: Arrow Functions Explicadas"
└─ Vie: "Arrays en JS: Métodos map, filter y reduce"

Semana 2:
├─ Lun: "Introducción a React: Tu Primer Componente"
├─ Mié: "Props y State en React: ¿Cuál es la Diferencia?"
└─ Vie: "Hooks de React: useState Paso a Paso"

... (continúa 10 semanas más)
```

**Elementos especiales del post:**
```html
<article>
  <h1>JavaScript Básico: Variables y Tipos de Datos</h1>
  
  <section class="introduccion">
    <p>Aprende los fundamentos de JavaScript...</p>
  </section>
  
  <section class="conceptos">
    <h2>Tipos de Variables</h2>
    <pre><code class="language-javascript">
    // var (antiguo, evitar)
    var nombre = "Juan";
    
    // let (recomendado para variables que cambian)
    let edad = 25;
    
    // const (recomendado para constantes)
    const PI = 3.14159;
    </code></pre>
  </section>
  
  <section class="practica">
    <h2>Ejercicio Práctico</h2>
    <p>Intenta crear tus propias variables...</p>
  </section>
  
  <section class="recursos">
    <h2>Recursos Adicionales</h2>
    <ul>
      <li>MDN Documentation</li>
      <li>JavaScript.info</li>
    </ul>
  </section>
</article>
```

---

## 🔁 Flujo de Manejo de Errores

```
                    ┌─────────────────┐
                    │  Generar Post   │
                    └────────┬────────┘
                             │
                    ┌────────▼────────┐
                    │  Llamar AI API  │
                    └────────┬────────┘
                             │
                    ¿Éxito? ─┤
                             │
                   No ◄──────┤──────► Sí
                   │                  │
        ┌──────────▼─────────┐       │
        │ ¿Reintentos < 3?   │       │
        └──────────┬──────────┘       │
                   │                  │
           Sí ◄────┤────► No         │
           │                │         │
    ┌──────▼─────────┐      │         │
    │ Esperar 5 seg  │      │         │
    └──────┬─────────┘      │         │
           │                │         │
    ┌──────▼─────────┐      │         │
    │ Retry API call │      │         │
    └──────┬─────────┘      │         │
           │                │         │
           └────────────────┘         │
                   │                  │
           ┌───────▼────────┐         │
           │  Log error     │         │
           │  Marcar failed │         │
           │  Notificar     │         │
           └────────────────┘         │
                                      │
                           ┌──────────▼─────────┐
                           │  Continuar con     │
                           │  siguiente post    │
                           └────────────────────┘
```

---

## 📱 Diagrama de Interfaz de Usuario

```
┌─────────────────────────────────────────────────────────────┐
│  WordPress Admin                                 [👤 Admin] │
├─────────────────────────────────────────────────────────────┤
│                                                              │
│  ┌─ Dashboard ┐  ┌─ Posts ┐  ┌─ 🤖 AI Content ▼ ┐        │
│                                                              │
│  ┌──────────────────────────────────────────────────────┐  │
│  │                   AI CONTENT SCHEDULER                │  │
│  │                                                        │  │
│  │  ┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓  │  │
│  │  ┃ 📝 Nueva Campaña                             ┃  │  │
│  │  ┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛  │  │
│  │                                                        │  │
│  │  Nombre: [Campaña Marketing Digital Mayo____]         │  │
│  │                                                        │  │
│  │  Prompt:                                               │  │
│  │  ┌──────────────────────────────────────────────┐    │  │
│  │  │ Escribe tu prompt aquí...                    │    │  │
│  │  │                                               │    │  │
│  │  │ Ejemplo:                                      │    │  │
│  │  │ Sobre marketing digital, SEO y redes          │    │  │
│  │  │ sociales, crea 60 posts para publicar 2       │    │  │
│  │  │ por día durante 30 días...                    │    │  │
│  │  └──────────────────────────────────────────────┘    │  │
│  │                                                        │  │
│  │  ┌──────────────┬──────────────┬──────────────┐      │  │
│  │  │Posts/día: [2]│Días: [30]    │Inicio: [📅] │      │  │
│  │  └──────────────┴──────────────┴──────────────┘      │  │
│  │                                                        │  │
│  │  ┌────────────────────────────────────────────┐      │  │
│  │  │ Modelo IA: [GPT-4 ▼]                       │      │  │
│  │  │ Imágenes:  [DALL-E 3 ▼]                    │      │  │
│  │  └────────────────────────────────────────────┘      │  │
│  │                                                        │  │
│  │  [🚀 Generar Contenido]  [💾 Guardar]               │  │
│  │                                                        │  │
│  ├────────────────────────────────────────────────────────┤
│  │                                                        │  │
│  │  ┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓  │  │
│  │  ┃ 📊 Campañas Activas                          ┃  │  │
│  │  ┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛  │  │
│  │                                                        │  │
│  │  Marketing Mayo 2026                                  │  │
│  │  ━━━━━━━━━━━━━━━━━━━━━━━━ 45%                       │  │
│  │  ⚡ 27/60 posts generados                            │  │
│  │  📅 15/60 posts publicados                           │  │
│  │  [Ver Detalles]  [Calendario]  [⋮]                   │  │
│  │                                                        │  │
│  └────────────────────────────────────────────────────────┘  │
│                                                              │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔄 Ciclo de Vida de un Post

```
1. PLANNING
   └─ Usuario crea campaña con prompt

2. GENERATION
   ├─ AI analiza requerimientos
   ├─ Genera plan editorial
   └─ Divide en posts individuales

3. CREATION
   ├─ Por cada post:
   │  ├─ Generar título (AI)
   │  ├─ Generar contenido (AI)
   │  ├─ Generar imagen (DALL-E)
   │  ├─ Generar SEO (AI)
   │  └─ Crear en WordPress

4. SCHEDULING
   ├─ Asignar fecha/hora
   ├─ Status: future
   └─ Programar con WP Cron

5. PUBLICATION
   ├─ WP Cron ejecuta
   ├─ Status: publish
   └─ Enviar notificación

6. MONITORING
   ├─ Track views
   ├─ Track engagement
   └─ Analytics
```

---

## 💡 Ejemplos de Integración

### Con Yoast SEO:
```php
// El plugin automáticamente rellena:
update_post_meta($post_id, '_yoast_wpseo_title', $seo_title);
update_post_meta($post_id, '_yoast_wpseo_metadesc', $meta_desc);
update_post_meta($post_id, '_yoast_wpseo_focuskw', $focus_keyword);
```

### Con Elementor:
```php
// Compatibilidad con page builders
update_post_meta($post_id, '_elementor_edit_mode', 'builder');
update_post_meta($post_id, '_elementor_data', $elementor_data);
```

### Con WooCommerce:
```php
// Crear posts de productos
$product = new WC_Product_Simple();
$product->set_name($title);
$product->set_description($content);
$product->save();
```

---

Este documento proporciona una visión completa de cómo funciona el plugin en diferentes escenarios reales.
