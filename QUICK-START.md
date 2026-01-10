# 🚀 QUICK START - WP AI Content Scheduler v1.1.0

## ⚡ Instalación en 5 Minutos

### Paso 1: Descargar
```bash
# El ZIP está en:
/home/mkd/Programacion/wp-ia-programer/wp-ai-content-scheduler-v1.1.zip

# O descárgalo desde aquí (44 KB)
# Link: [tu-servidor]/wp-ai-content-scheduler-v1.1.zip
```

### Paso 2: Instalar en WordPress
```
1. Ve a Dashboard WordPress
2. Plugins → Agregar Nuevo
3. Subir Plugin (selecciona el ZIP)
4. Instalar
5. Activar
```

### Paso 3: Obtener API Keys

**Groq API (para IA):**
```
1. Ve a https://console.groq.com
2. Sign up gratuito
3. Copia tu API Key
4. En Dashboard: WP AI → Configuración
5. Pega la key en "Groq API Key"
6. Guarda
```

**Unsplash API (para imágenes - OPCIONAL):**
```
El plugin viene con una API key demo que funciona
Para producción con más requests:
1. Ve a https://unsplash.com/oauth/applications
2. Crea aplicación
3. Copia Access Key
4. En Dashboard: WP AI → Configuración
5. Pega en "Unsplash API Key"
6. Guarda
```

### Paso 4: Crear Primera Campaña

```
1. Dashboard → WP AI → Crear Campaña
2. Rellena:
   - Titulo: "Mi Primera Campaña"
   - Tema: "marketing, negocios"
   - Posts: 5
3. Selector de días:
   - ✓ Lunes (09:00)
   - ✓ Miércoles (14:00)
   - ✓ Viernes (17:00)
4. Opciones:
   - ✓ Requerir aprobación
   - ✓ Generar imágenes
   - Proveedor: Unsplash
5. Click "Generar Campaña"
```

### Paso 5: Revisar Posts

```
1. Dashboard → WP AI → Posts Pendientes
2. Verás grid de 5 posts (1 por cada distribución)
3. Para cada post:
   - ✅ APROBAR → Se publica en su fecha
   - ❌ RECHAZAR → Se descarta
   - 👁️ VER → Ver contenido completo
   - 🗑️ ELIMINAR → Borrar del sistema
4. Click "Aprobar" en los que te gusten
```

### Paso 6: Ver en Calendario

```
1. Dashboard → WP AI → Calendario
2. Si no hay campaña, ver selector
3. Click en tu campaña
4. Ver toda la semana de publicaciones
```

### ¡Listo! ✅

Tu contenido se publicará automáticamente en:
- **Lunes 9:00 AM** → Post 1
- **Miércoles 2:00 PM** → Post 2
- **Viernes 5:00 PM** → Post 3

---

## 🎯 Casos de Uso Rápidos

### Case 1: Blog 3x por semana
```
Posts: 12
Días: Lunes (9 AM), Miércoles (2 PM), Viernes (5 PM)
Aprobación: SÍ
Imágenes: Unsplash
Resultado: 12 posts revisados antes de publicar
```

### Case 2: Social Media diario
```
Posts: 30
Días: Lunes a Domingo (10 AM cada día)
Aprobación: NO (publicación automática)
Imágenes: Unsplash
Resultado: 30 posts publicados automáticamente
```

### Case 3: Contenido SEO
```
Posts: 20
Días: Lunes a Viernes (11 AM)
Aprobación: SÍ (revisar SEO)
Imágenes: Unsplash
Resultado: 20 posts optimizados y publicados
```

---

## 🔧 Troubleshooting Rápido

### ❌ "Error al generar posts"
**Solución:**
1. Verifica que la API key de Groq es válida
2. Revisa límite de requests en groq.com
3. Intenta nuevamente en 5 minutos

### ❌ "Posts no aparecen en pendientes"
**Solución:**
1. ¿Marcaste "Requerir aprobación"?
2. ¿Generaste la campaña?
3. Ve a WP AI → Posts Pendientes
4. Si no está, la campaña generó directamente

### ❌ "Imágenes no se descargan"
**Solución:**
1. Verifica permisos en /wp-content/uploads/ (755)
2. Revisa Unsplash API key
3. Revisa debug.log (/wp-content/)

### ❌ "Calendario muestra error"
**Solución:**
1. Si no hay campaña, selecciona una del dropdown
2. Click en la card de la campaña
3. Verás el calendario

---

## ✨ Features en esta Versión

```
✅ Generación inmediata de posts
✅ Scheduling por día de semana + hora
✅ Sistema de aprobación (pendientes)
✅ Imágenes automáticas de Unsplash
✅ Gestión de campañas (pausar, reanudar, eliminar)
✅ Calendario visual
✅ Notificaciones en tiempo real
✅ 100% responsive (mobile friendly)
```

---

## 📞 Ayuda

**Documentación completa:**
- [GUIA-NUEVOS-FEATURES.md](GUIA-NUEVOS-FEATURES.md) - Guía detallada
- [CAMBIOS-FASE-4.md](CAMBIOS-FASE-4.md) - Detalles técnicos
- [README.md](README.md) - Overview

**Preguntas frecuentes:**

**P: ¿Funciona sin API de Groq?**
A: No, necesitas API key de Groq para generar contenido

**P: ¿Las imágenes son gratis?**
A: Sí, Unsplash es 100% gratuito con atribución

**P: ¿Puedo cambiar horarios después?**
A: Sí, edita la campaña y vuelve a generar

**P: ¿Cuántos posts puedo crear?**
A: Ilimitados, limitado por creditos de Groq

**P: ¿Necesito plugin adicional de SEO?**
A: No, el plugin agrega keywords y meta tags automáticamente

---

## 🎓 Tips Pro

1. **Mejor horario para publicar:**
   - Blog: 9 AM o 2 PM
   - Social: 10 AM o 6 PM
   - Noticias: 7 AM o 5 PM

2. **Aprovecha la aprobación:**
   - Genera 10, aprueba 8
   - Baja tasa de error
   - Control total del contenido

3. **Usa Unsplash smartly:**
   - Las imágenes son relevantes al contenido
   - Créditos automáticos
   - Sin preocupación de derechos

4. **Patrón recomendado:**
   - Lunes-Viernes publicar
   - Fin de semana generar
   - Domingo revisar posts
   - Lunes empezar semana

---

## 🚀 Próximos Pasos

1. ✅ Instalar plugin
2. ✅ Configurar API keys
3. ✅ Crear primera campaña
4. ✅ Revisar posts pendientes
5. ✅ Aprobar posts
6. ✅ Ver en calendario
7. ✅ Dejar publicar automáticamente
8. ✅ Ver posts publicados en tu blog

---

## 📦 Versión

- **Versión:** 1.1.0
- **Fecha:** Enero 8, 2024
- **Estado:** ✅ Listo para producción
- **Tamaño:** 44 KB (ZIP comprimido)

---

**¡Empezar a automatizar tu contenido ahora! 🎉**

Cualquier duda, revisa la documentación completa incluida.
