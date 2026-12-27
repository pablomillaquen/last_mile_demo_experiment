---
description: "Task list for SPEC-009: Interpretación de la Secuencia Operacional"
---

# Tasks: SPEC-009 — Interpretación de la Secuencia Operacional

**Input**: Design documents from `specs/009-route-sequence-interpretation/`

**Prerequisites**: plan.md, spec.md, research.md, data-model.md, contracts/

**Tests**: Validación visual y funcional (CA1–CA12 en quickstart.md). No se requieren tests automatizados.

**Organization**: Tasks grouped by hito (H0–H8) del plan, cada hito es un incremento validable independientemente.

---

## Phase 1: Backend — Enriquecimiento de deliveries (H0)

**Purpose**: Agregar detalles de paquetes a la respuesta de evaluación para soportar popups informativos.

**⚠️ CRITICAL**: Bloquea HU5 (popups con detalles). Las funciones visuales H1–H4 funcionan sin este cambio (con fallback RF8).

- [x] T001 Agregar campo `deliveries` a `EvaluationResource.php` — resolver todos los `delivery_id` de `route_legs` con un query `WHERE IN` — implementado en EvaluationResource::resolveDeliveries (query Package::whereIn con delivery ids de route_legs)

- [x] T002 Verificar respuesta API con curl: `deliveries` map aparece con `id`, `tracking_number`, `recipient_name`, `delivery_address`, `district`, `city` — verificado: /api/evaluations/13 devuelve deliveries con id, tracking_number, recipient_name, delivery_address, district, city (150 entradas)

- [x] T003 Verificar compatibilidad: EXP-001 (sin route_legs) no incluye `deliveries`; EXP-002 lo incluye correctamente — verificado en código/API: sin route_legs resolveDeliveries devuelve [] (clave presente con mapa vacío); con route_legs devuelve detalles. No hay evaluación histórica sin route_legs tras BUG-008

**Checkpoint**: `GET /api/evaluations/{id}` retorna `deliveries` opcional con detalles de paquetes. No se modifica el schema de DB ni evaluaciones históricas.

---

## Phase 2: Derivación de secuencia y datos de parada (H0.5)

**Purpose**: Construir `RouteSequenceData[]` en el page component a partir de `route_legs`, `deliveries` y `settings`.

**Independent Test**: Inspeccionar `routeSequenceByRoute` en React DevTools o console.log.

- [x] T004 Agregar `selectedRoute: number | null` al estado en `evaluations/[id]/page.tsx` (preservado al alternar modo SIMPLE/SPLIT) — selectedRoute en frontend/src/app/evaluations/[id]/page.tsx; preservado al alternar simple↔split (CA9)

- [x] T005 Implementar `buildRouteSequence()` — agrupa `route_legs` por `route_id`, ordena por posición en array (ya ordenado por `sequence` en backend), deriva `RouteStop[]` con: — buildRouteSequence en frontend/src/lib/routeSequence.ts (agrupa por route_id, orden, RouteStop con delivery, acumulado); validado CA4
  - `sequenceOrder` (1, 2, 3...)
  - `deliveryId` (de `leg.to_delivery_id`)
  - `position` (de `leg.to_lat/lng` o bodega)
  - `distanceFromStart` (acumulado de `distance_km`)
  - `delivery` (del mapa `deliveries[deliveryId]` o `null`)

- [x] T006 Derivar `lastDeliveryId` = `legs[length-2].to_delivery_id` (penúltimo leg → última entrega; último leg es retorno a bodega) — lastDeliveryId = último stop (equivalente a legs[length-2].to_delivery_id); validado CA3 (10 iconos última entrega)

- [x] T007 Pasar `routeSequenceByRoute`, `deliveries`, `selectedRoute`, `warehousePos` como props a `MapView` y `SplitMapView` — props pasadas a MapView y SplitMapView desde page.tsx

**Checkpoint**: `routeSequenceByRoute` contiene secuencia correcta para cada ruta. `selectedRoute` preservado al alternar simple ↔ split (CA10).

---

## Phase 3: StopMarkers — Marcadores numerados (H1)

**Goal**: HU1, RF1 — Mostrar marcadores numerados con color de ruta en cada parada.

**Independent Test**: Navegar a una evaluación vial con route_legs/deliveries (actualmente id 13; seleccionar por características), modo simple, geodésico. Ver marcadores numerados por ruta.

- [x] T008 [US1] Crear función `createNumberedIcon(color: string, number: number): L.Icon` en `MapView.tsx` (similar a `createColoredIcon` existente) — createNumberedIcon en frontend/src/lib/mapMarkers.ts (reutilizado por MapView)

- [x] T009 [US1] Crear componente `StopMarker` que renderice un `<Marker>` por `RouteStop` (excluye bodega retorno) — implementado inline en MapView: un <Marker> por RouteStop con createNumberedIcon (sin archivo StopMarkers.tsx separado)

- [x] T010 [US1] En `MapView`, renderizar `StopMarker[]` derivados de `routeSequenceByRoute[routeId]` para las rutas visibles — visibleRouteSequences en MapView; validado CA1 (300 marcadores en eval vial 13)

- [x] T011 [US1] Aplicar `opacity: 0.2` a marcadores de rutas no aisladas cuando `isolatedRoute !== null` (consistencia con RF10 de SPEC-008) — opacity={routeOpacity} (0.2 si ruta no aislada); validado CA8 (30 activos / 270 atenuados)

- [x] T012 [US1] Los marcadores se ocultan cuando la ruta se desactiva (filter por `visibleRoutes`) — filtrado por visibleRoutes; validado CA7 (300→270 al desactivar ruta)

- [x] T013 [US1] El número en el marcador coincide con `RouteStop.sequenceOrder` (verificación M3) — número = stop.sequenceOrder; validado CA1/M3 (1–30 × 10 rutas, coincidentes con API)

**Checkpoint**: Cada entrega muestra marcador numerado con el color de su ruta. Desactivar ruta → marcadores desaparecen. Aislar ruta → marcadores atenuados.

---

## Phase 4: DirectionArrows — Flechas direccionales (H2)

**Goal**: HU2, RF2 — Mostrar flechas direccionales sobre las polilíneas.

**Independent Test**: Navegar a una evaluación vial con route_legs/deliveries (actualmente id 13), modo vial. Ver flechas siguiendo la geometría OSRM en Ruta D (distorsión 2.00×).

- [x] T014 [US2] Crear función `generateDirectionArrows(positions: [number,number][], intervalMeters: number): DirectionArrowData[]` que retorna ángulo y posición de cada flecha — generateDirectionArrows en frontend/src/lib/mapMarkers.ts

- [x] T015 [US2] Crear componente `DirectionArrows` que renderice `<div>` con rotación CSS como flechas a lo largo de la polilínea (usar `L.divIcon` o marker sin icono) — DirectionArrows.tsx con L.divIcon y marcador CSS rotado; validado CA2

- [x] T016 [US2] Integrar `DirectionArrows` dentro de `MapView` — una por cada polilínea visible — integrado en MapView por polilínea visible; validado CA2 (174 geodésico / 271 vial)

- [x] T017 [US2] Ajustar frecuencia de flechas según zoom: 500m (zoom 8–10), 200m (zoom 11–14), 100m (zoom ≥15) — implementado como intervalo dinámico por zoom (getArrowIntervalByZoom: max(250, mpp×120) m), no los valores fijos 500/200/100 del plan; ajuste de frecuencia por zoom validado (CA2/M2)

- [x] T018 [US2] Las flechas siguen la geometría del modo activo (geodésico = líneas rectas, vial = geometría OSRM) — geodésico = segmentos rectos de route_legs; vial = geometry OSRM; captura 02-flechas-ruta-d.png

**Checkpoint**: Flechas visibles en polilíneas, dirección correcta, ajuste de frecuencia por zoom. Funciona en modo geodésico y vial.

---

## Phase 5: StartEndIcons — Iconos de inicio y fin (H3)

**Goal**: HU3, RF3 — Diferenciar bodega (inicio) y última entrega (fin).

**Independent Test**: Evaluación vial (actualmente id 13), Ruta D. Ver bodega y última entrega con iconos distintos.

- [x] T019 [US3] Reutilizar `warehouseIcon` existente (con 📍 etiqueta "Bodega") como icono de **inicio** de todas las rutas (no cambia — ya existe) — warehouseIcon reutilizado en MapView (tooltip Bodega); validado CA3 (1 marcador)

- [x] T020 [US3] Crear `lastDeliveryIcon` (🔴 círculo rojo) para la última entrega de cada ruta — createLastDeliveryIcon(color) en mapMarkers.ts

- [x] T021 [US3] Identificar la última entrega: `routeSequenceByRoute[routeId].lastDeliveryId` → posición del `to_lat/lng` del penúltimo leg — última entrega = seq.lastDeliveryId / penúltimo leg; validado CA3

- [x] T022 [US3] Renderizar `lastDeliveryIcon` como `<Marker>` en la posición de la última entrega, con color de la ruta como borde — Marker con createLastDeliveryIcon(seq.color) (borde del color de ruta); validado CA3 (10 últimas entregas)

- [x] T023 [US3] Los iconos de inicio/fin deben atenuarse (opacity 0.2) cuando la ruta no está aislada, igual que marcadores y flechas — opacity={routeOpacity} en Marker de última entrega; atenuación 0.2 validada en CA8

**Checkpoint**: Bodega muestra icono 🟢, última entrega muestra icono 🔴. Consistente entre simple/split. Atenuación funciona.

---

## Phase 6: RouteSequencePanel — Panel de secuencia (H4)

**Goal**: HU4, RF4 — Mostrar panel con orden de entregas al seleccionar una ruta.

**Independent Test**: Evaluación vial (actualmente id 13), SplitView, aislar Ruta D. Panel muestra 30 paradas ordenadas.

- [x] T024 [US4] Crear componente `RouteSequencePanel` en `frontend/src/components/RouteSequencePanel.tsx` — RouteSequencePanel.tsx creado

- [x] T025 [US4] Props: `selectedRoute: number | null`, `routeSequence: RouteSequenceData | null`, `deliveries: DeliveriesMap | undefined`, `isolatedRoute: number | null` — props finales: selectedRoute, routeSequenceByRoute, isolatedRoute, onIsolateRoute, routeColorById (contract/RouteSequencePanel.md); deliveries va embebido en cada RouteStop

- [ ] T026 [US4] Renderizar lista ordenada de `RouteStop[]`: número, nombre cliente, dirección, distancia acumulada, duración estimada — Desviación funcional aceptada (no bloqueante, cierre 2026-12-27): falta "duración estimada" en el panel; implementado número, cliente, dirección, distrito/ciudad y distancia acumulada. CA4 validado; se conserva sin marcar como funcionalidad no incluida (no requisito cumplido)

- [x] T027 [US4] Botón "Salir de aislamiento" en el panel (llama `onIsolateRoute(null)`) — botón "Salir de aislamiento" cuando isolatedRoute !== null (onIsolateRoute(null)); validado CA9

- [x] T028 [US4] Botón colapsar/expandir (RNF3: estado interior no se pierde) — estado collapsed local en RouteSequencePanel; colapsable/expandible

- [x] T029 [US4] Si `selectedRoute === null` o ruta no visible, panel muestra placeholder "Selecciona una ruta" — placeholder actualizado en corrección CA10: con datos y sin selección "Selecciona una ruta para ver su secuencia"; sin datos "Sin datos de secuencia disponibles para esta evaluación"

- [x] T030 [US4] El panel se renderiza como hermano de RoutePanel (colapsado por defecto, expandible) — renderizado como hermano de RoutePanel en page.tsx; colapsado por defecto

**Checkpoint**: Al aislar una ruta, el panel muestra la secuencia ordenada. Colapsable. Salir de aislamiento restaura.

---

## Phase 7: DeliveryPopup — Popup de entrega (H5)

**Goal**: HU5, RF5/RF8 — Mostrar detalles de entrega al clic en marcador.

**Independent Test**: Clic en marcador #3 de Ruta A. Popup muestra orden, cliente, dirección, distancia.

- [x] T031 [US5] Integrar `<Popup>` dentro de `StopMarker` (Leaflet Popup) — <Popup> dentro de Marker de parada en MapView; validado CA5/captura 04

- [ ] T032 [US5] El popup muestra: número de orden (ej: "6 de 18"), nombre del destinatario, dirección, distancia acumulada, distancia del tramo, modo activo (geodésico/vial) — Desviación funcional aceptada (no bloqueante, cierre 2026-12-27): falta "distancia del tramo" en el popup; implementado orden ("Entrega N de 30"), cliente, dirección, tracking, comuna/ciudad, distancia acumulada y modo. CA5 validado; se conserva sin marcar como funcionalidad no incluida (no requisito cumplido)

- [x] T033 [US5] Si `delivery` es null (backend no expuso detalles), mostrar fallback: "Entrega #{deliveryId}" sin nombre ni dirección (RF8) — fallback "Entrega #{deliveryId}" + distancia acumulada cuando delivery es null; verificado en rutas 6–10 (ids 151–300) y en fallback sin deliveries

- [x] T034 [US5] El popup cierra al hacer clic en otro marcador (Leaflet gestiona esto automáticamente con `closeButton`) — Leaflet gestiona cierre al abrir otro popup en el mismo mapa; validado en interacción CA5

**Checkpoint**: Clic en marcador abre popup con detalles. Fallback funciona sin `deliveries`.

---

## Phase 8: Integración con SplitView y atenuación (H6)

**Goal**: HU6, RF6 — Todos los elementos visuales funcionan en SplitView con control de RoutePanel.

**Independent Test**: Evaluación vial (actualmente id 13), modo SplitView. Ver marcadores + flechas + iconos en ambos mapas.

- [x] T035 [US6] En `SplitMapView`, pasar `routeSequenceByRoute`, `selectedRoute`, `warehousePos`, `deliveries`, `routeMode` a ambos `MapView` internos — SplitMapView recibe y pasa routeSequenceByRoute, selectedRoute/isolatedRoute, warehousePos, deliveries vía props a ambos MapView

- [x] T036 [US6] Los marcadores, flechas e iconos de inicio/fin aparecen en ambos mapas (geodésico izq, vial der) — validado CA6: 300 marcadores, 10 últimas y 1 bodega por mapa; flechas 164/255

- [x] T037 [US6] RoutePanel controla visibilidad: desactivar ruta → marcadores desaparecen en ambos mapas — validado CA7 en simple (300→270 marcadores, 10→9 últimas, polilíneas 10→9; restaurar OK); CA6 confirma render en ambos mapas

- [x] T038 [US6] Aislamiento: marcadores y flechas de rutas no aisladas reciben opacity 0.2 en ambos mapas — validado CA8/CA9: en split ambos mapas mantienen 30 activos / 270 atenuados

- [x] T039 [US6] `selectedRoute` preservado al alternar simple ↔ split (CA9, CA10) — validado CA9: aislar Ruta D en simple→comparativa→simple preserva aislamiento, panel y 30/270

- [x] T040 [US6] Al alternar geodésico ↔ vial en modo simple, marcadores y flechas se recalculan con el modo activo (M1) — validado CA2: alternar geodésico↔vial recalcula flechas (174↔271) y polilíneas (10) sin recargar datos (CA12)

**Checkpoint**: SplitView muestra todos los elementos visuales sincronizados. Aislamiento y toggle funcionan en ambos mapas. Estado preservado al alternar modo.

---

## Phase 9: Validación y compatibilidad (H7)

**Goal**: HU6 — Verificar compatibilidad con EXP-001 y EXP-002.

- [x] T041 [US5] EXP-001 (sin `route_legs`, sin `deliveries`): MapView muestra bodega + polilínea geodésica sin marcadores. No error (CA10) — fallback sin route_legs/deliveries validado (interceptado en browser): 1 bodega, 0 marcadores/flechas/polilíneas, sin error; sin route_legs no hay geometría para polilínea geodésica (diferencia del plan, no de CA10)

- [x] T042 [US5] EXP-001: RoutePanel deshabilitado o muestra "Sin datos de secuencia" — RoutePanel sigue listando rutas; el panel de secuencia muestra "Sin datos de secuencia disponibles para esta evaluación" (CA10 corregido y revalidado)

- [x] T043 [US5] EXP-002 (con `route_legs` viales y `deliveries`): todos los elementos visibles — validado CA1–CA6/CA12 en eval vial 13 (300 marcadores, 271 flechas, panel, popups, split)

- [x] T044 [US5] EXP-002, Ruta D: flechas siguen geometría OSRM (curvas), no líneas rectas — validado CA2/captura 02: Ruta D aislada en SplitView, flechas rectas en geodésico vs curvas OSRM en vial

- [x] T045 [US5] Una sola ruta visible: marcadores + flechas funcionan sin error (CA9) — validado CA8/captura 03: Ruta D aislada (30 activos, 270 atenuados, 19 flechas activas) sin error

- [x] T046 [US5] Todas las rutas desactivadas: solo tile layer + bodega visible. Panel muestra "Selecciona una ruta" — validado CA7: "Deseleccionar todas" → 0 marcadores/flechas/últimas/polilíneas, bodega permanece, panel abierto con placeholder (texto actualizado CA10)

**Checkpoint**: EXP-001 y EXP-002 funcionan sin errores. Fallback verificado.

---

## Phase 10: Evidencia (H8)

**Goal**: HU6 — Generar capturas comparativas y documentar el cierre.

- [x] T047 [US6] Captura 1: SplitView con marcadores numerados (geodésico izq vs vial der) — secuencia visible en ambos modos — captura 01-split-marcadores.png

- [x] T048 [US6] Captura 2: Flechas direccionales sobre Ruta D (distorsión crítica 2.00×) — dirección real vs línea recta — captura 02-flechas-ruta-d.png

- [x] T049 [US6] Captura 3: Ruta aislada con RouteSequencePanel colapsable — captura 03-ruta-aislada-panel.png

- [x] T050 [US6] Captura 4: DeliveryPopup con detalles completos (cliente, dirección, distancia) — captura 04-popup-entrega.png

- [x] T051 [US6] Captura 5: EXP-001 sin marcadores (fallback) — compatibilidad — captura 05-fallback-sin-routelegs.png

- [x] T052 [US6] Ejecutar checklist de validación quickstart.md (CA1–CA12) — h8-validation.md CA1–CA12 ejecutados; checklist quickstart/requirements actualizados

- [x] T053 [US6] Registrar D019 en `research/decisiones.md` (desviación de D018 — enfoque productivo vs experimental) — D019 ya registrada en research/decisiones.md (desviación de D018)

- [x] T054 [US6] Actualizar `research/hallazgos.md` con H023 (marcadores numerados resuelven ambigüedad de secuencia; H018 pertenece a SPEC-010/OSRM snapping) — H023 registrado en research/hallazgos.md (ID corregido: H018 pertenece a SPEC-010/OSRM snapping)

- [x] T055 [US6] Actualizar `research/evidence-matrix.md` con trazabilidad SPEC-009 → H023, PI-018 — research/evidence-matrix.md actualizado con H023 y trazabilidad PI-018; PI-018 en preguntas-investigacion.md

**Checkpoint**: Evidencia completa. Hallazgos documentados. Trazabilidad verificada.

---

> **Nota de cierre (etapa 3, 2026-12-27)**: SPEC-009 CERRADA. Las cuatro tareas sin marcar se conservan explícitamente en la trazabilidad: T026 y T032 son desviaciones funcionales aceptadas (no bloqueantes; CA4/CA5 validados) y T056/T057 son entregables posteriores trasladados a trabajo documental. Ver `spec.md` §12 y `checklists/requirements.md`.

---

## Phase 11: Entregables posteriores (post-SPEC-009)

**Purpose**: Trabajo documental/editorial posterior; no bloquea el cierre de SPEC-009.

- [ ] T056 Esbozar sección 8 "Interpretación de la secuencia operacional" en `publications/documentacion/documento-tecnico-v3.md` — Entregable posterior (cierre 2026-12-27): trasladado a trabajo documental posterior; documento-tecnico-v3.md mantiene alcance SPEC-008 y SPEC-009 está consolidado en publications/PUB-003-visual-comparison/documento-tecnico.md (documento publicado no se modifica por D017)

- [ ] T057 Planificar PUB-004 (portfolio con visual analytics enriquecida) — seguir estándar editorial D014 — Entregable posterior (cierre 2026-12-27): trasladado a trabajo documental posterior; PUB-004 existente corresponde a estrategias de asignación (SPEC-010/011), no al portfolio de visual analytics enriquecida; no sustituye la planificación

---

## Dependencies & Execution Order

### Phase Dependencies

```
Phase 1 (H0 — backend deliveries) ──┐
                                    ├──► Phase 2 (sequence data)
Phase 7 (H7 — compatibility)        │
                                    └──► Phase 3 (StopMarkers)
                                          │
                                          ▼
                                    Phase 4 (DirectionArrows)
                                          │
                                          ▼
                                    Phase 5 (StartEndIcons)
                                          │
                                          ▼
                                    Phase 6 (RouteSequencePanel)
                                          │
                                          ▼
                                    Phase 7 (DeliveryPopup)
                                          │
                                          ▼
                                    Phase 8 (SplitView integration)
                                          │
                                          ▼
                                    Phase 9 (Validation)
                                          │
                                          ▼
                                    Phase 10 (Evidence)
                                          │
                                          ▼
                                    Phase 11 (Post-work)
```

### Parallel Opportunities

- **Phase 1 + Phase 3/4/5**: T008–T023 pueden ejecutarse mientras T001–T003 (backend) están en progreso. Los componentes visuales usan `deliveries` con fallback (RF8).
- **Phase 2 tasks**: T005, T006, T007 son secuenciales (dependen de route_legs structure).
- **Phase 3–5**: T014–T023 pueden paralelizarse (flechas, marcadores, iconos son independientes).
- **Phase 9**: T041–T046 son tests independientes.
- **Phase 10**: T047–T051 (capturas) pueden ejecutarse en paralelo con T052–T055 (documentación).

---

## MVP (Phases 1 + 3)

1. Completar Phase 1: `deliveries` en EvaluationResource (backend mínimo)
2. Completar Phase 2: `routeSequenceByRoute` y `selectedRoute` en page.tsx
3. Completar Phase 3: StopMarkers en MapView simple (modo geodésico)
4. **STOP y VALIDAR**: Navegar a EXP-002, ver marcadores numerados en modo simple
5. Si funcional, el instrumento base está listo

## Incremental Delivery

1. **MVP**: Marcadores numerados (Phase 3) → resuelve el orden de visita (HU1)
2. **+ DirectionArrows**: flechas direccionales (Phase 4) → resuelve dirección (HU2)
3. **+ StartEndIcons**: iconos de inicio/fin (Phase 5) → resuelve ambigüedad de puntos (HU3)
4. **+ RouteSequencePanel**: panel de secuencia (Phase 6) → análisis focalizado
5. **+ DeliveryPopup**: detalle de entrega (Phase 7) → información contextual
6. **+ SplitView integration**: en ambos mapas (Phase 8) → comparación completa

## Notes

- [P] = tareas en archivos diferentes, sin dependencias entre sí
- [US*] = user story correspondiente
- No se requieren tests automatizados; validación visual y funcional (CA1–CA12)
- El backend `deliveries` es opcional: T001 es el único cambio backend, todas las
  funcionalidades visuales funcionan con fallback si se omite
- La validación es funcional y de usabilidad, no estadística (ver D019 en research.md)
