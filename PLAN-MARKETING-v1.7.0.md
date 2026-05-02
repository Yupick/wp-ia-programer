# Plan de Marketing v1.7.0 (Foco: Conversion)

## Objetivo
Incrementar conversion desde prueba hasta publicacion efectiva de una campana en WordPress.

## Propuesta de valor del release
- Previsualiza la campana completa antes de insertar posts en WordPress.
- Revisa y aprueba contenido con vista completa, sin trabajar a ciegas.
- Publica en HTML o en bloques Gutenberg con fallback seguro.

## Segmentos prioritarios
1. Agencias pequenas y freelancers.
2. PYMEs con blog de adquisicion SEO.
3. Creadores de contenido con bajo tiempo operativo.

## Embudo de conversion (30 dias)
1. Activacion: usuario crea su primera previsualizacion de campana.
2. Intencion: usuario aprueba al menos 1 post pendiente.
3. Valor: usuario publica al menos 1 post programado.
4. Retencion temprana: usuario crea una segunda campana en 7 dias.

## Mensajes por etapa
- Landing: "Planifica y valida tu campana antes de publicar".
- Onboarding: "Tu primer resultado en 10 minutos".
- Nurture: "Pasa de borrador a publicacion sin friccion".

## Acciones por semana
### Semana 1
- Publicar release notes orientadas a conversion.
- Grabar demo corta (3 minutos): preview -> aprobacion -> publicacion.
- Actualizar README con flujo recomendado de inicio rapido.

### Semana 2
- Secuencia de onboarding de 4 correos:
  - Dia 0: crear preview.
  - Dia 1: aprobar 1 post.
  - Dia 3: activar modo Gutenberg.
  - Dia 7: crear segunda campana.

### Semana 3
- Experimento A/B en CTA principal:
  - Variante A: "Previsualizar campana".
  - Variante B: "Generar y revisar antes de publicar".
- Medir tasa de activacion y aprobacion.

### Semana 4
- Ajustar mensajes por segmento.
- Reforzar caso de uso de agencia y pyme.
- Publicar comparativa de tiempo ahorrado (antes vs despues).

## KPI de conversion
1. Trial -> primera previsualizacion >= 60%.
2. Preview -> primera aprobacion >= 35%.
3. Aprobacion -> publicacion efectiva >= 70%.
4. Usuario con 2+ campanas en 7 dias >= 25%.

## Instrumentacion minima recomendada
- Evento: campaign_preview_generated
- Evento: pending_post_approved
- Evento: scheduled_post_published
- Evento: second_campaign_created

## Riesgos y mitigacion
- Riesgo: usuarios no entienden diferencia preview vs generar.
  - Mitigacion: copy explicito en UI y tooltip.
- Riesgo: confusion por formato HTML/Gutenberg.
  - Mitigacion: valor por defecto HTML + fallback documentado.

## Criterio de exito
En 30 dias, mejorar 20% la tasa de usuarios que pasan de prueba a primera publicacion efectiva.