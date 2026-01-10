# 📖 Guía de Uso - Nuevos Features v1.1.0

## 🎯 Características Implementadas

### 1. Sistema de Aprobación de Posts

**¿Qué es?**
Sistema que permite revisar y aprobar posts antes de que se publiquen automáticamente.

**¿Cómo usar?**

1. **Al crear una campaña**, marca la opción "Requerir aprobación antes de publicar"
2. **Los posts generados** se guardarán en "Posts Pendientes" sin publicarse
3. **En el menú lateral**, ve a "WP AI → Posts Pendientes"
4. **Verás una grid de cards** con los posts en espera
5. **Puedes:**
   - ✅ **Aprobar**: Post se publica automáticamente en la fecha programada
   - ❌ **Rechazar**: Post se descarta y marca como rechazado
   - 👁️ **Ver**: Ver contenido completo del post
   - 🗑️ **Eliminar**: Remover post del sistema

**Cada card muestra:**
- Título del post
- Preview de contenido (150 caracteres)
- Keywords como tags azules
- Botones de acción
- Fecha de publicación programada

---

### 2. Scheduling Avanzado por Día de Semana

**¿Qué es?**
Selector visual para elegir en qué días de la semana publicar y a qué hora específica cada día.

**¿Cómo usar?**

1. **En formulario de campaña**, encontrarás la sección "Calendario de Publicación"
2. **7 cuadrados** representan los días (Lunes a Domingo)
3. **Marca los días** en que quieres publicar
4. **Se habilita un Time Picker** para cada día seleccionado
5. **Configura la hora** específica para ese día
6. El sistema **distribuirá los posts automáticamente** en esos días

**Ejemplo:**
```
Lunes    ☑ 09:00 AM
Miércoles ☑ 02:00 PM  
Viernes  ☑ 05:00 PM

→ Si tienes 6 posts, distribuirá 2 por cada día
```

**Ventajas:**
- Mayor control sobre cuándo publican los posts
- Diferentes horarios para cada día
- Mejor engagement según día de semana

---

### 3. Integración con Unsplash (Imágenes Automáticas)

**¿Qué es?**
Sistema automático que busca y descarga imágenes de Unsplash basadas en el contenido del post.

**¿Cómo funciona?**

1. **En formulario**, selecciona "Proveedor de Imágenes → Unsplash"
2. **Cuando se genera un post**, el sistema:
   - Obtiene las palabras clave del contenido
   - Busca en Unsplash una imagen relevante
   - La descarga automáticamente
   - La asigna como imagen destacada del post
3. **Si no hay resultados**, usa una imagen aleatoria de Unsplash
4. **Si falla la API**, usa una imagen placeholder

**Configuración:**

Tu plugin viene con una **API Key Demo** que permite:
- ✅ 50 requests por hora
- ✅ Pruebas ilimitadas
- ❌ Para producción, configura tu propia key:

```
1. Ve a https://unsplash.com/oauth/applications
2. Crea una nueva aplicación
3. Copia el Access Key
4. En plugin settings: WP AI → Configuración
5. Pega la key en "Unsplash API Key"
```

**Metadata automática:**
- ✅ Crédito del fotógrafo
- ✅ Link al perfil del fotógrafo
- ✅ Alt text automático

---

### 4. Mejorar Calendario (Dropdown de Campañas)

**¿Qué es?**
En lugar de mostrar error cuando entras sin campaña, ahora muestra todas las campañas disponibles.

**¿Cómo usar?**

1. **Ve a "WP AI → Calendario"** sin parámetros
2. **Verás un grid de cards** con todas tus campañas
3. **Cada card muestra:**
   - 📝 Nombre de la campaña
   - 🎯 Status (Activa/Pausada/Completada)
   - 📊 Cantidad de posts generados
   - 📅 Fecha de creación
4. **Click en una card** → abre el calendario de esa campaña
5. **Botón "Cambiar Campaña"** en la parte superior para volver a la lista

**Diseño:**
- Cards responsivos (280px en mobile, auto en desktop)
- Hover animations suaves
- Color-coded status badges

---

## 🔧 Configuración Recomendada

### Para Workflow de Aprobación:

```
1. Crear Campaña
   ├─ Temas a generar: "Marketing, Negocios, Emprendimiento"
   ├─ Posts a generar: 10
   ├─ Días: Lunes, Miércoles, Viernes
   ├─ Horarios: 9:00 AM, 2:00 PM, 5:00 PM
   ├─ ✓ Requerir aprobación
   └─ Unsplash para imágenes

2. Sistema genera 10 posts
   └─ Los guarda en "Posts Pendientes"

3. Admin revisa los posts
   ├─ Aprueba los 8 buenos
   ├─ Rechaza los 2 que no le gustan
   └─ Los aprobados se publican en la fecha programada

4. Verificar en Calendario
   └─ Ve las publicaciones de la semana
```

---

## 🎨 Personalizaciones Disponibles

### Cambiar colores de tags (keywords):

En `admin-styles.css`, busca:
```css
.wpai-tag {
    background-color: #2196F3; /* Azul - cambia aquí */
    color: white;
    padding: 4px 10px;
    border-radius: 20px;
}
```

### Cambiar tamaño de cards de posts pendientes:

En `admin-styles.css`, busca:
```css
.wpai-pending-posts-grid {
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); /* 350px es el ancho mínimo */
}
```

Aumenta o disminuye el `350px` según preferencia.

---

## 🔍 Troubleshooting

### ❌ "Imágenes no se descargan"

**Solución:**
1. Verifica que la carpeta `/wp-content/uploads/` tiene permisos 755
2. Revisa el debug.log por errores de Unsplash
3. Si es por rate limit, espera 1 hora y reintenta

### ❌ "Posts no aparecen en Pendientes"

**Solución:**
1. Verifica que activaste "Requerir aprobación" al crear campaña
2. Ve a "Posts Pendientes" en el menú
3. Si está vacío, crea una nueva campaña CON aprobación activada

### ❌ "Unsplash API key inválida"

**Solución:**
1. Ve a https://unsplash.com/oauth/applications
2. Verifica que el token está activo
3. Cópialo de nuevo (sin espacios)
4. Guarda en Configuración del plugin

### ❌ "Time pickers deshabilitados"

**Solución:**
1. Abre la página de crear campaña
2. **Marca** al menos un día en el selector
3. Los time pickers se habilitarán automáticamente
4. Configura las horas deseadas

---

## 📊 Ejemplo Completo

### Escenario: Blog de Recetas

**Paso 1: Crear Campaña**
```
Título: "Recetas Semanales Enero"
Tema: "recetas caseras, cocina fácil, postres"
Posts: 21 (3 por semana)
Días: Lunes, Miércoles, Viernes
Horarios:
  - Lunes: 7:00 AM
  - Miércoles: 3:00 PM
  - Viernes: 5:00 PM
Requerir aprobación: SÍ
Imágenes: Unsplash
```

**Paso 2: Sistema genera 21 posts**
- Van todos a "Posts Pendientes"
- Cada uno con imagen de comida de Unsplash
- Cada uno con keywords (pollo, postre, receta, etc)

**Paso 3: Admin revisa**
- Abre "Posts Pendientes"
- Rechaza 2 posts (porque se repiten)
- Aprueba los otros 19

**Paso 4: Sistema publica automáticamente**
```
Semana 1:
  Lunes 7 AM: Post 1
  Miércoles 3 PM: Post 2
  Viernes 5 PM: Post 3

Semana 2:
  Lunes 7 AM: Post 4
  (y así sucesivamente...)
```

**Paso 5: Ver en Calendario**
- Dashboard muestra toda la semana
- Cada post con su fecha/hora
- Puedes hacer click para editar

---

## 🎓 Tips Pro

1. **Para máximo engagement:**
   - Lunes y Viernes: temprano (7-9 AM)
   - Miércoles: tarde (2-4 PM)

2. **Para guardar API calls:**
   - Unsplash permite 1 request/segundo
   - Genera posts en lotes, no de uno en uno

3. **Para mejor aprobación:**
   - Revisa primero 5-10 posts
   - Ajusta el prompt en la próxima campaña
   - Guarda configuraciones que funcionan

4. **Backup de posts pendientes:**
   - Antes de hacer grandes cambios
   - Exporta la BD con PhpMyAdmin
   - Ten copia de tus mejores posts aprobados

---

## 📞 Soporte y Reportes

Si encuentras issues:

1. **Revisa el debug.log:**
   ```bash
   tail -f /var/www/html/wp-content/debug.log
   ```

2. **Enable debug mode temporalmente:**
   - Edita `wp-config.php`
   - Cambia `WP_DEBUG` a `true`
   - Revisa los logs

3. **Test AJAX handlers:**
   ```javascript
   // En consola del navegador
   WPAI.approvePendingPost.call(WPAI, {currentTarget: $('.wpai-approve-post')[0]})
   ```

---

**¡Disfruta de tu plugin mejorado! 🚀**

Última actualización: Enero 8, 2024 v1.1.0
