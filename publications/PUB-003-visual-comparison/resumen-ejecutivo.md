# PUB-003 — Resumen Ejecutivo

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v3 (SPEC-008, SPEC-009)

---

## Contexto

La logística de última milla en ciudades con geografía compleja como Valparaíso requiere herramientas que no solo calculen rutas, sino que permitan **interpretar** y **comparar** modelos de distancia. Los documentos técnicos previos establecieron que la distancia geodésica subestima el esfuerzo real en un 54.3% (H012), y que la red vial afecta heterogéneamente a cada ruta (TDI 1.38× a 2.00×).

## Problema

La visualización existente (SPEC-007) permitía alternar entre modos geodésico y vial, pero presentaba limitaciones críticas para el análisis:
- Un solo modo visible a la vez
- Todas las rutas simultáneamente (solapamiento visual)
- Sin capacidad de aislar una ruta específica
- Sin indicadores de dirección o secuencia de entregas

## Solución: Visual Analytics (SPEC-008 + SPEC-009)

### SPEC-008: Comparación Visual Simultánea
- **Split View**: Dos mapas sincronizados (geodésico | vial) con zoom/desplazamiento sincronizado (<200ms)
- **RoutePanel**: Listado interactivo con toggle on/off y aislamiento de rutas (atenuación opacity 0.2)
- **Compatibilidad total**: EXP-001 (geodésico), EXP-002 (ambos modos), preserva toggle simple

### SPEC-009: Interpretación de la Secuencia Operacional
- **Marcadores numerados** (1, 2, 3...) en cada parada de entrega
- **Flechas direccionales** sobre polilíneas (ambos modos: geodésico y vial)
- **Iconos distintivos**: Bodega (🟢/🏠) y última entrega (🔴/🏁)
- **Panel de secuencia lateral**: Orden, cliente, dirección, distancia acumulada al aislar ruta
- **Popup de entrega**: Detalles completos al hacer clic (orden, cliente, dirección, distancias, modo)

## Hallazgos Clave (H013–H017)

| Hallazgo | Descripción |
|----------|-------------|
| **H013** | Una evaluación vial permite representar ambos modelos simultáneamente; métricas y visualización son problemas distintos |
| **H014** | Split view reduce esfuerzo para identificar divergencias geodésico/vial sin alternar modos |
| **H015** | Aislamiento (atenuación) reduce interferencia visual manteniendo contexto geográfico |
| **H016** | RoutePanel aporta control analítico sin sobrecarga cognitiva |
| **H017** | Ausencia de indicadores de dirección limita interpretación → resuelto en SPEC-009 |

## Impacto Operacional

1. **Análisis comparativo inmediato**: El analista ve al instante qué rutas tienen mayor divergencia vial (ej. Ruta D: 2.00× por cruce de bahía)
2. **Inspección individual**: Aislar una ruta permite examinar su trazado completo sin distracción
3. **Comprensión operacional**: Números + flechas + panel de secuencia = orden de entregas en un vistazo
4. **Evidencia para decisiones**: Capturas comparativas reproducibles para documentación y portafolio

## Métricas de Validación

- **CA1–CA12**: Todos los criterios de aceptación funcionales y de usabilidad cumplidos
- **Rendimiento**: <200ms renderizado marcadores con 300 entregas
- **Compatibilidad**: EXP-001 y EXP-002 visualizables sin recarga de backend
- **Estado preservado**: Selección de rutas se mantiene al alternar simple ↔ split

## Conclusión

La progresión **SPEC-008 (Comparar) → SPEC-009 (Comprender)** transforma el mapa de una herramienta de visualización pasiva a una **herramienta de interpretación operacional activa**. El analista puede ahora: comparar modelos simultáneamente, aislar rutas para inspección detallada, y comprender la dirección y secuencia de cada recorrido sin alternar entre vistas.

Esta base visual analítica es prerrequisito para **SPEC-011 (Optimizar)**: el ordenamiento intra-ruta (VRP) sobre la estrategia B3-NearestNeighbor requiere que el analista pueda verificar visualmente la calidad del recorrido optimizado.

---

*Basado en SPEC-008 (Visual Analytics Comparativa) y SPEC-009 (Interpretación Secuencia Operacional). Hallazgos H013–H017 en `research/hallazgos.md`. Decisiones D015–D019 en `research/decisiones.md`.*