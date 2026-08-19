# PUB-003 — Visualización Comparativa y Secuencia Operacional

**Estado**: Publicado
**Versión documento técnico**: v3 (SPEC-008, SPEC-009)
**Fecha**: 2026-08-19

---

## Índice de Contenidos

1. [Documento Técnico v3](documento-tecnico.md) — Consolidación SPEC-008 (Visual Analytics) + SPEC-009 (Secuencia Operacional)
2. [Resumen Ejecutivo](resumen-ejecutivo.md) — Síntesis para tomadores de decisión
3. [Artículo de Portafolio](portfolio.md) — Narrativa técnica completa para audiencia especializada
4. [Post LinkedIn](linkedin.md) — Versiones para redes profesionales (principal + thread técnico + reflexión)
5. [Assets](./assets/) — Capturas de pantalla y diagramas (ver `specs/008-visual-analytics-comparacion/assets/captures/`)

---

## Resumen de la Publicación

Esta publicación documenta la transformación del mapa de una **herramienta de visualización pasiva** a una **herramienta de interpretación operacional activa** en dos fases:

### SPEC-008: Visual Analytics para Comparación de Rutas

**Problema**: Visualización monomodo (toggle geodésico/vial), sin filtros, con solapamiento visual.

**Solución (Instrumento experimental)**:
- **Split View**: Dos mapas sincronizados (geodésico | vial), zoom/pan sincronizado <200ms
- **RoutePanel**: Listado interactivo con toggles on/off + aislamiento (atenuación opacity 0.2)
- **Compatibilidad**: EXP-001 (geodésico), EXP-002 (ambos), preserva toggle simple SPEC-007

**Hallazgos (H013–H017)**:
| Hallazgo | Descripción |
|----------|-------------|
| **H013** | Una eval. vial permite ambos modelos visualmente; métricas y visual son problemas distintos |
| **H014** | Split view reduce esfuerzo para identificar divergencias geodésico/vial |
| **H015** | Aislamiento (atenuación) reduce interferencia manteniendo contexto geoespacial |
| **H016** | RoutePanel aporta control analítico sin sobrecarga cognitiva |
| **H017** | Ausencia de indicadores de dirección limita interpretación → abre SPEC-009 |

**Validación**: Observación directa uso real (H2–H4). M4 no ejecutado formalmente por amenazas metodológicas (D016).

### SPEC-009: Interpretación de la Secuencia Operacional

**Contexto**: H017 validó el problema: *"No logro determinar qué dirección tomó la ruta"*.

**Decisión (D019)**: Implementación directa de patrones cartográficos universales (no experimento comparativo):
- Marcadores numerados (1, 2, 3...) en cada parada
- Flechas direccionales sobre polilíneas (geodésico y vial)
- Iconos distintivos: Bodega (🟢/🏠), Última entrega (🔴/🏁)
- Panel de secuencia lateral al aislar ruta (orden, cliente, dirección, distancia acumulada)
- Popup entrega al click (orden, cliente, dirección, distancias, modo activo)

**Criterios aceptación (CA1–CA12)**: Todos cumplidos — funcional, usabilidad, rendimiento (<200ms), compatibilidad EXP-001/002, estado preservado simple↔split.

---

## Trazabilidad

| Artefacto | Ubicación | SPEC |
|-----------|-----------|------|
| Documento técnico v3 | `documento-tecnico.md` | SPEC-008, SPEC-009 |
| Spec SPEC-008 | `specs/008-visual-analytics-comparacion/spec.md` | SPEC-008 |
| Spec SPEC-009 | `specs/009-route-sequence-interpretation/spec.md` | SPEC-009 |
| Hallazgos H013–H017 | `research/hallazgos.md` | SPEC-008 |
| Hallazgos H018–H020 | `research/hallazgos.md` | SPEC-010 (contexto) |
| Decisiones D015–D019 | `research/decisiones.md` | SPEC-008/009 |
| Capturas visuales | `specs/008-visual-analytics-comparacion/assets/captures/` | SPEC-008 |
| Componentes frontend | `frontend/src/components/map/` | SPEC-008/009 |

---

## Métricas de Validación (SPEC-009)

| Métrica | Valor | Criterio |
|---------|-------|----------|
| Renderizado marcadores (300 entregas) | <200ms | CA11 ✅ |
| Cobertura secuencia (entregas con marcador) | 100% | CA1, CA4 ✅ |
| Consistencia números (marcador = route_legs) | 100% | CA1 ✅ |
| Flechas visibles (zoom ≥ 11) | Sí | CA2 ✅ |
| Estado preservado simple↔split | Sí | CA9 ✅ |
| Recarga backend al alternar modos | No | CA12 ✅ |
| Tests funcionales | 12/177 assertions | ✅ |

---

## Progresión del Proyecto

```
SPEC-003  Simular          →  Asignación manual sin herramientas visuales
SPEC-006  Modelar          →  Red vial real (OSRM)
SPEC-008  Comparar         →  Split view + RoutePanel + aislamiento
SPEC-009  Comprender       →  Marcadores numerados + flechas + panel secuencia
                              ↑
Futuro:    Interpretar    →  Optimizar (SPEC-011)  →  Predecir
```

SPEC-009 cierra el ciclo de **interpretación**. SPEC-011 (ordenamiento intra-ruta/VRP sobre B3-NearestNeighbor) requiere que el analista comprenda fielmente el recorrido actual para optimizarlo. La visualización ya está preparada.

---

## Próximos Pasos

1. **SPEC-011**: Ordenamiento intra-ruta (2-opt, Or-opt) sobre B3-NearestNeighbor
2. **Validación multi-observador**: Protocolo M4 riguroso para HYP-008-01 (n>1, ciego)
3. **Animación secuencial**: Evaluar valor vs marcadores estáticos (PI-018 residual)
4. **Integración productiva**: Interfaz operador real (BL-O)

---

*Publicación derivada de `documento-tecnico-v3`. Mantiene inmutabilidad editorial (D010, D013, D014, D017). Hallazgos H013–H017, decisiones D015–D019 trazables a `research/`.*