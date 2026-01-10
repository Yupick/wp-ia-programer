# 📦 Instalación Manual del Plugin WP AI Content Scheduler

## 🚀 Método 1: Subir ZIP desde WordPress Admin (Recomendado)

### Paso 1: Descargar el ZIP
Tienes el archivo `wp-ai-content-scheduler.zip` listo para descargar.

### Paso 2: Subir a WordPress
1. Ve a tu WordPress Admin: `https://tudominio.com/wp-admin`
2. En el menú izquierdo, ve a **Plugins → Añadir nuevo**
3. Haz clic en **Subir plugin**
4. Selecciona el archivo `wp-ai-content-scheduler.zip`
5. Haz clic en **Instalar ahora**
6. Haz clic en **Activar plugin**

### Paso 3: Configurar el Plugin
1. Una vez activado, aparecerá un nuevo menú: **AI Content**
2. Ve a **AI Content → Configuración**
3. Ingresa tu **API Key de OpenAI**
4. Selecciona tu modelo de IA preferido
5. Guarda los cambios

### Paso 4: ¡Listo para usar!
1. Ve a **AI Content → Crear Campaña**
2. Ingresa tu prompt
3. Haz clic en **Generar Contenido**
4. El sistema creará automáticamente tus posts

---

## 📋 Requisitos Previos

Antes de instalar, asegúrate de tener:

✅ **WordPress 6.0 o superior**
- Ve a Dashboard → Actualizaciones para verificar

✅ **PHP 7.4 o superior**
- Contacta a tu proveedor de hosting si no lo tienes

✅ **API Key de OpenAI**
- Regístrate en: https://platform.openai.com
- Obtén tu API Key en: https://platform.openai.com/api-keys
- Cuesta $5-20 USD/mes dependiendo del uso

---

## ⚙️ Configuración Post-Instalación

### 1. API Keys Necesarias

#### OpenAI API Key (Obligatorio)
```
1. Ve a https://platform.openai.com/api-keys
2. Haz clic en "Create new secret key"
3. Copia la clave
4. En WordPress: AI Content → Configuración
5. Pega la clave en "API Key de OpenAI"
6. Guarda
```

#### Unsplash API Key (Opcional - para imágenes gratis)
```
1. Ve a https://unsplash.com/oauth/applications
2. Crea una aplicación
3. Obtén tu "Access Key"
4. En WordPress: AI Content → Configuración
5. Pega en "Unsplash API Key"
```

### 2. Configuración Básica

**Dashboard → AI Content → Configuración**

| Opción | Valor Recomendado |
|--------|------------------|
| **Modelo de IA** | GPT-4 (mejor) o GPT-3.5 Turbo (más barato) |
| **Generador de Imágenes** | DALL-E 3 o Unsplash (gratis) |
| **Auto SEO** | ✅ Habilitado |
| **Extraer Keywords** | ✅ Habilitado |
| **Categoría por Defecto** | Tu categoría principal |

---

## 🎯 Primer Uso - Ejemplo Paso a Paso

### Crear tu Primera Campaña

1. Ve a **AI Content → Crear Campaña**

2. Rellena el formulario:
   - **Nombre**: "Mi Primer Contenido"
   - **Prompt**: 
   ```
   Crea 5 posts sobre recetas saludables, 
   1 post por día durante 5 días.
   Incluye ingredientes, pasos y beneficios para la salud.
   Optimiza para SEO con palabras clave relacionadas con comida sana.
   ```
   - **Posts por Día**: 1
   - **Duración**: 5 días
   - **Fecha de Inicio**: Hoy
   - **Modelo**: GPT-4 (o GPT-3.5 Turbo)

3. Haz clic en **Generar Contenido**

4. El sistema:
   - Analizará tu prompt
   - Generará 5 posts con contenido único
   - Creará títulos SEO-optimizados
   - Generará imágenes automáticas
   - Programará la publicación

5. Ve a **AI Content → Calendario** para ver tus posts programados

---

## 📚 Ejemplos de Prompts Efectivos

### Ejemplo 1: Blog de Recetas
```
Necesito 60 artículos sobre recetas de comida sana para diabéticos.
2 posts por día durante 30 días.
Cada post debe incluir:
- Título atractivo con keywords
- Ingredientes con cantidades
- Instrucciones paso a paso
- Valor nutricional
- Consejos para variar la receta
- Una imagen profesional del plato
Optimiza cada post para SEO con keywords sobre "recetas diabéticas"
```

### Ejemplo 2: Blog Técnico
```
Quiero 24 tutoriales sobre JavaScript para principiantes.
3 posts por semana durante 8 semanas.
Cada artículo debe tener:
- Conceptos básicos explicados
- Ejemplos de código funcionales
- Ejercicios prácticos
- Soluciones de ejercicios
- Recursos para seguir aprendiendo
Focus en SEO para "aprender javascript desde cero"
```

### Ejemplo 3: Blog de Viajes
```
Genera 45 guías de destinos turísticos latinoamericanos.
Aproximadamente 2 posts por día durante 30 días.
Cada guía debe cubrir:
- Mejor época para visitar
- Lugares imprescindibles
- Restaurantes recomendados
- Presupuesto aproximado
- Tips de viajero
- Una imagen hermosa del destino
```

---

## 🔧 Troubleshooting - Solución de Problemas

### "Error: API Key inválida"
```
✅ Solución:
1. Verifica que copiaste correctamente la API Key
2. Que no haya espacios antes o después
3. Que no haya expirado en OpenAI
4. Intenta generar una nueva en platform.openai.com
```

### "Error: No hay suficientes créditos"
```
✅ Solución:
1. Ve a https://platform.openai.com/account/billing/overview
2. Añade un método de pago
3. Espera a que se procese
4. Intenta nuevamente
```

### "Los posts se quedan en 'En proceso'"
```
✅ Solución:
1. Espera unos minutos (la generación toma tiempo)
2. Recarga la página (F5)
3. Si persiste, revisa los logs:
   Dashboard → Herramientas → Logs (si está disponible)
4. Verifica que WordPress esté configurado para tareas de fondo
```

### "Las imágenes no se generan"
```
✅ Solución:
1. Verifica que tengas créditos en OpenAI para DALL-E
2. Cambia a "Unsplash" (gratis) en Configuración
3. Si usas Unsplash, ingresa tu API Key correctamente
4. Espera a que la generación termine
```

### "Los posts no se publican automáticamente"
```
✅ Solución:
1. Asegúrate de que WP-Cron esté habilitado
2. En wp-config.php, verifica que NO tengas:
   define('DISABLE_WP_CRON', true);
3. Si lo tienes, cámbialo a false
4. Los posts se publican según la programación
5. Si quieres que se publiquen ahora: 
   Edita el post manualmente y cámbia a "Publicado"
```

---

## 💰 Costos Estimados

### OpenAI API
- **GPT-3.5 Turbo**: $0.50 - $1 USD por 1000 posts
- **GPT-4**: $3 - $5 USD por 1000 posts
- **DALL-E 3**: $0.02 - $0.08 por imagen

### Por Campaña (ejemplo: 30 posts)
- Contenido con GPT-3.5: ~$0.02
- Imágenes con DALL-E 3: ~$2.40 (si 30 imágenes)
- **Total estimado**: $2.50 - $5 USD por campaña

### Alternativas Gratis/Baratas
- **Imágenes**: Usa Unsplash (gratis)
- **Más barato**: Usa GPT-3.5 Turbo en lugar de GPT-4

---

## 🚨 Consideraciones Importantes

### ⚠️ Seguridad
- **Nunca** compartas tu API Key
- **Nunca** la publiques en redes sociales
- Guárdala en un lugar seguro
- Si la expones, genera una nueva inmediatamente

### ⚠️ Límites de Uso
- OpenAI tiene rate limiting (límite de llamadas por minuto)
- No generes miles de posts en segundos
- Se recomienda máximo 10 posts simultáneamente
- Espacía las campañas grandes en varias sesiones

### ⚠️ Calidad del Contenido
- El contenido generado es punto de partida
- Siempre revisa antes de publicar
- Personaliza según tu marca
- Añade tu toque único
- No publiques sin editar

---

## 📞 Soporte

Si tienes problemas:

1. **Revisa esta documentación** - Busca tu error arriba
2. **Revisa el README.md** - Tiene más detalles técnicos
3. **Verifica WordPress.org** - Foro de plugins
4. **Contacta al desarrollador** - Ver en detalles del plugin

---

## ✅ Checklist de Instalación

- [ ] Descargué el archivo `wp-ai-content-scheduler.zip`
- [ ] Verifiqué requisitos (WordPress 6.0+, PHP 7.4+)
- [ ] Subí el ZIP desde WordPress Admin
- [ ] Activé el plugin
- [ ] Obtuve mi API Key de OpenAI
- [ ] Configuré el plugin con mi API Key
- [ ] Creé mi primera campaña de prueba
- [ ] Generé 1-5 posts de prueba
- [ ] Revisé los posts generados
- [ ] Publiqué los primeros posts
- [ ] ¡Comencé a automatizar mi contenido!

---

**¡Listo! El plugin está instalado y configurado. 🎉**

Para ayuda adicional, consulta: **README.md** y **ARQUITECTURA.md**
