# Specification Quality Checklist: Interpretación de la Secuencia Operacional

**Purpose**: Validate specification completeness and quality before proceeding to planning
**Created**: 2026-07-31
**Feature**: [spec.md](../spec.md)

## Content Quality

- [X] No implementation details (languages, frameworks, APIs) leaked into spec.md
- [X] Focused on user value and business needs (interpretar secuencia operacional)
- [X] Written for non-technical stakeholders
- [X] All mandatory sections completed (contexto, hipótesis, objetivo, alcance, exclusiones, HUs, RF, RNF, métricas, CA, restricciones, regla de evolución, supuestos)

## Requirement Completeness

- [X] No [NEEDS CLARIFICATION] markers remain
- [X] Requirements are testable and unambiguous (RF1–RF10 with explicit acceptance criteria)
- [X] Success criteria are measurable (M1–M5, CA1–CA12)
- [X] Success criteria are technology-agnostic (no implementation details in spec.md)
- [X] All acceptance scenarios are defined (CA1–CA12)
- [X] Edge cases are identified (compatibilidad EXP-001, fallback deliveries, ruta única, zoom bajo)
- [X] Scope is clearly bounded (marcadores, flechas, iconos, panel, popup — nada de animaciones/3D)
- [X] Dependencies and assumptions identified (route_legs, route_metrics, settings API)

## Feature Readiness

- [X] All functional requirements have clear acceptance criteria (CA1–CA12)
- [X] User scenarios cover primary flows (HU1–HU6)
- [X] Feature meets measurable outcomes defined in Success Criteria
- [X] No implementation details leak into specification
- [X] Relación con PI-018 y D018 documentada (desviación del enfoque experimental)

## Notes

- SPEC-009 se formula como mejora de producto, no como experimento. La hipótesis H1
  está validada por H017 (problema ya identificado).
- La desviación de D018 se documenta explícitamente como D019 en research.md.
- El checklist editorial PUB-001 (D014) se aplicará a las publicaciones derivadas
  (documento-tecnico-v3, PUB-003, PUB-004) solo cuando se activen.
- La validación es funcional/visual (CA1–CA12), no estadística — no se requiere
  protocolo experimental tipo M4 de SPEC-008.

---

## Validación H8 (2026-12-27)

**Evidencia**: `specs/009-route-sequence-interpretation/h8-validation.md` y capturas en `assets/captures/`.
**Datos**: evaluación vial id 13 y evaluación geodésica id 5, seleccionadas por características (`distance_mode`, `route_legs`, `deliveries`), no por ID fijo.

- [X] CA1 — Marcadores numerados con color de ruta: 300 marcadores (1–30 × 10 rutas) en vial 13 y geodésica 5
- [X] CA2 — Flechas direccionales en geodésico y vial: 174 (geodésico) / 271 (vial); captura 02 muestra recta vs OSRM en Ruta D
- [X] CA3 — Iconos de bodega y última entrega diferentes: 1 bodega + 10 últimas entregas; 1 + 10 por mapa en SplitView
- [X] CA4 — Panel de secuencia con orden correcto al aislar ruta: 30 paradas de Ruta D coincidentes con API
- [X] CA5 — Popup con orden, cliente, dirección y distancia acumulada: verificado en entrega 3 de Ruta D (22.20 km); captura 04
- [X] CA6 — Marcadores y flechas en ambos mapas de SplitView: 300 marcadores, 10 últimas y 1 bodega por mapa; flechas 164/255
- [X] CA7 — RoutePanel controla visibilidad: desactivar ruta 300→270 marcadores, 10→9 últimas, 10→9 polilíneas, 271→258 flechas; restaurar y deseleccionar todo OK
- [X] CA8 — Aislamiento atenúa rutas no seleccionadas: 30 marcadores opacidad 1 / 270 opacidad 0.2; 19 flechas opacidad 1 / 252 opacidad 0.2
- [X] CA9 — Estado preservado al alternar simple ↔ split: Ruta D aislada, panel y 30/270 persisten
- [X] CA10 — Fallback sin `route_legs`/`deliveries`: corregido el mensaje a "Sin datos de secuencia disponibles para esta evaluación"; revalidado en producción sin crash; `Comparativa`/`Vial` deshabilitados; captura 05
- [X] CA11 — Render de 300 marcadores < 200 ms: acreditado en build de producción (mediana 115.05 ms; 9/10 corridas <200 ms; 1ª en frío 558 ms; umbral intacto)
- [X] CA12 — Sin recarga de datos al alternar modos: mismas peticiones a `/api/evaluations/13` antes/después
- [X] Capturas H8 01–05 generadas en `assets/captures/`
- [X] Colisión H018/H023 resuelta: H023 registrado en hallazgos/evidence-matrix/PI-018; H018 permanece en SPEC-010 (OSRM snapping)
- [X] Quickstart actualizado con selección por características y diferencias observadas
- [X] Cierre formal autorizado (2026-12-27): T026/T032 aceptadas como desviaciones funcionales no bloqueantes; T056/T057 trasladadas a trabajo posterior; SPEC-009 CERRADA

### Notas para revisión final de cierre

- **Desviaciones funcionales aceptadas (no bloqueantes, cierre 2026-12-27; tareas sin marcar)**: T026 — falta **duración estimada** en el panel de secuencia (CA4 validado); T032 — falta **distancia del tramo** en el popup de entrega (CA5 validado). Se conservan como funcionalidades pendientes, no como requisitos cumplidos.
- **Entregables posteriores (tareas sin marcar, no bloquean CAs)**: T056 — `documento-tecnico-v3.md` mantiene alcance SPEC-008 y SPEC-009 está consolidado en PUB-003; T057 — portfolio de visual analytics enriquecida trasladado a trabajo editorial posterior (PUB-004 existente es de asignación).
- **Deuda externa documentada, no corregida en SPEC-009**: warnings React de claves duplicadas en `MapsSection` (`files.maps.routes` duplicados) y favicon 404.
- **Estado**: **SPEC-009 CERRADA (2026-12-27)** tras comprobar ausencia de contradicciones documentales. El cierre acredita CA1–CA12 e identifica desviaciones (T026/T032) y trabajo posterior (T056/T057); no implica que todas las funcionalidades originalmente contempladas estén completas.
