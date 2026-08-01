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

- [ ] T001 Agregar campo `deliveries` a `EvaluationResource.php` — resolver todos los `delivery_id` de `route_legs` con un query `WHERE IN`

- [ ] T002 Verificar respuesta API con curl: `deliveries` map aparece con `id`, `tracking_number`, `recipient_name`, `delivery_address`, `district`, `city`

- [ ] T003 Verificar compatibilidad: EXP-001 (sin route_legs) no incluye `deliveries`; EXP-002 lo incluye correctamente

**Checkpoint**: `GET /api/evaluations/{id}` retorna `deliveries` opcional con detalles de paquetes. No se modifica el schema de DB ni evaluaciones históricas.

---

## Phase 2: Derivación de secuencia y datos de parada (H0.5)

**Purpose**: Construir `RouteSequenceData[]` en el page component a partir de `route_legs`, `deliveries` y `settings`.

**Independent Test**: Inspeccionar `routeSequenceByRoute` en React DevTools o console.log.

- [ ] T004 Agregar `selectedRoute: number | null` al estado en `evaluations/[id]/page.tsx` (preservado al alternar modo SIMPLE/SPLIT)

- [ ] T005 Implementar `buildRouteSequence()` — agrupa `route_legs` por `route_id`, ordena por posición en array (ya ordenado por `sequence` en backend), deriva `RouteStop[]` con:
  - `sequenceOrder` (1, 2, 3...)
  - `deliveryId` (de `leg.to_delivery_id`)
  - `position` (de `leg.to_lat/lng` o bodega)
  - `distanceFromStart` (acumulado de `distance_km`)
  - `delivery` (del mapa `deliveries[deliveryId]` o `null`)

- [ ] T006 Derivar `lastDeliveryId` = `legs[length-2].to_delivery_id` (penúltimo leg → última entrega; último leg es retorno a bodega)

- [ ] T007 Pasar `routeSequenceByRoute`, `deliveries`, `selectedRoute`, `warehousePos` como props a `MapView` y `SplitMapView`

**Checkpoint**: `routeSequenceByRoute` contiene secuencia correcta para cada ruta. `selectedRoute` preservado al alternar simple ↔ split (CA10).

---

## Phase 3: StopMarkers — Marcadores numerados (H1)

**Goal**: HU1, RF1 — Mostrar marcadores numerados con color de ruta en cada parada.

**Independent Test**: Navegar a EXP-002 (Eval #19), modo simple, geodésico. Ver marcadores 1–5 en Ruta A–E.

- [ ] T008 [US1] Crear función `createNumberedIcon(color: string, number: number): L.Icon` en `MapView.tsx` (similar a `createColoredIcon` existente)

- [ ] T009 [US1] Crear componente `StopMarker` que renderice un `<Marker>` por `RouteStop` (excluye bodega retorno)

- [ ] T010 [US1] En `MapView`, renderizar `StopMarker[]` derivados de `routeSequenceByRoute[routeId]` para las rutas visibles

- [ ] T011 [US1] Aplicar `opacity: 0.2` a marcadores de rutas no aisladas cuando `isolatedRoute !== null` (consistencia con RF10 de SPEC-008)

- [ ] T012 [US1] Los marcadores se ocultan cuando la ruta se desactiva (filter por `visibleRoutes`)

- [ ] T013 [US1] El número en el marcador coincide con `RouteStop.sequenceOrder` (verificación M3)

**Checkpoint**: Cada entrega muestra marcador numerado con el color de su ruta. Desactivar ruta → marcadores desaparecen. Aislar ruta → marcadores atenuados.

---

## Phase 4: DirectionArrows — Flechas direccionales (H2)

**Goal**: HU2, RF2 — Mostrar flechas direccionales sobre las polilíneas.

**Independent Test**: Navegar a EXP-002, modo vial. Ver flechas siguiendo la geometría OSRM en Ruta D (distorsión 2.00×).

- [ ] T014 [US2] Crear función `generateDirectionArrows(positions: [number,number][], intervalMeters: number): DirectionArrowData[]` que retorna ángulo y posición de cada flecha

- [ ] T015 [US2] Crear componente `DirectionArrows` que renderice `<div>` con rotación CSS como flechas a lo largo de la polilínea (usar `L.divIcon` o marker sin icono)

- [ ] T016 [US2] Integrar `DirectionArrows` dentro de `MapView` — una por cada polilínea visible

- [ ] T017 [US2] Ajustar frecuencia de flechas según zoom: 500m (zoom 8–10), 200m (zoom 11–14), 100m (zoom ≥15)

- [ ] T018 [US2] Las flechas siguen la geometría del modo activo (geodésico = líneas rectas, vial = geometría OSRM)

**Checkpoint**: Flechas visibles en polilíneas, dirección correcta, ajuste de frecuencia por zoom. Funciona en modo geodésico y vial.

---

## Phase 5: StartEndIcons — Iconos de inicio y fin (H3)

**Goal**: HU3, RF3 — Diferenciar bodega (inicio) y última entrega (fin).

**Independent Test**: EXP-002, Ruta D. Ver 🟢 bodega y 🔴 última entrega.

- [ ] T019 [US3] Reutilizar `warehouseIcon` existente (con 📍 etiqueta "Bodega") como icono de **inicio** de todas las rutas (no cambia — ya existe)

- [ ] T020 [US3] Crear `lastDeliveryIcon` (🔴 círculo rojo) para la última entrega de cada ruta

- [ ] T021 [US3] Identificar la última entrega: `routeSequenceByRoute[routeId].lastDeliveryId` → posición del `to_lat/lng` del penúltimo leg

- [ ] T022 [US3] Renderizar `lastDeliveryIcon` como `<Marker>` en la posición de la última entrega, con color de la ruta como borde

- [ ] T023 [US3] Los iconos de inicio/fin deben atenuarse (opacity 0.2) cuando la ruta no está aislada, igual que marcadores y flechas

**Checkpoint**: Bodega muestra icono 🟢, última entrega muestra icono 🔴. Consistente entre simple/split. Atenuación funciona.

---

## Phase 6: RouteSequencePanel — Panel de secuencia (H4)

**Goal**: HU4, RF4 — Mostrar panel con orden de entregas al seleccionar una ruta.

**Independent Test**: EXP-002, SplitView, aislar Ruta D. Panel muestra 30 paradas ordenadas.

- [ ] T024 [US4] Crear componente `RouteSequencePanel` en `frontend/src/components/RouteSequencePanel.tsx`

- [ ] T025 [US4] Props: `selectedRoute: number | null`, `routeSequence: RouteSequenceData | null`, `deliveries: DeliveriesMap | undefined`, `isolatedRoute: number | null`

- [ ] T026 [US4] Renderizar lista ordenada de `RouteStop[]`: número, nombre cliente, dirección, distancia acumulada, duración estimada

- [ ] T027 [US4] Botón "Salir de aislamiento" en el panel (llama `onIsolateRoute(null)`)

- [ ] T028 [US4] Botón colapsar/expandir (RNF3: estado interior no se pierde)

- [ ] T029 [US4] Si `selectedRoute === null` o ruta no visible, panel muestra placeholder "Selecciona una ruta"

- [ ] T030 [US4] El panel se renderiza como hermano de RoutePanel (colapsado por defecto, expandible)

**Checkpoint**: Al aislar una ruta, el panel muestra la secuencia ordenada. Colapsable. Salir de aislamiento restaura.

---

## Phase 7: DeliveryPopup — Popup de entrega (H5)

**Goal**: HU5, RF5/RF8 — Mostrar detalles de entrega al clic en marcador.

**Independent Test**: Clic en marcador #3 de Ruta A. Popup muestra orden, cliente, dirección, distancia.

- [ ] T031 [US5] Integrar `<Popup>` dentro de `StopMarker` (Leaflet Popup)

- [ ] T032 [US5] El popup muestra: número de orden (ej: "6 de 18"), nombre del destinatario, dirección, distancia acumulada, distancia del tramo, modo activo (geodésico/vial)

- [ ] T033 [US5] Si `delivery` es null (backend no expuso detalles), mostrar fallback: "Entrega #{deliveryId}" sin nombre ni dirección (RF8)

- [ ] T034 [US5] El popup cierra al hacer clic en otro marcador (Leaflet gestiona esto automáticamente con `closeButton`)

**Checkpoint**: Clic en marcador abre popup con detalles. Fallback funciona sin `deliveries`.

---

## Phase 8: Integración con SplitView y atenuación (H6)

**Goal**: HU6, RF6 — Todos los elementos visuales funcionan en SplitView con control de RoutePanel.

**Independent Test**: EXP-002, modo SplitView. Ver marcadores + flechas + iconos en ambos mapas.

- [ ] T035 [US6] En `SplitMapView`, pasar `routeSequenceByRoute`, `selectedRoute`, `warehousePos`, `deliveries`, `routeMode` a ambos `MapView` internos

- [ ] T036 [US6] Los marcadores, flechas e iconos de inicio/fin aparecen en ambos mapas (geodésico izq, vial der)

- [ ] T037 [US6] RoutePanel controla visibilidad: desactivar ruta → marcadores desaparecen en ambos mapas

- [ ] T038 [US6] Aislamiento: marcadores y flechas de rutas no aisladas reciben opacity 0.2 en ambos mapas

- [ ] T039 [US6] `selectedRoute` preservado al alternar simple ↔ split (CA9, CA10)

- [ ] T040 [US6] Al alternar geodésico ↔ vial en modo simple, marcadores y flechas se recalculan con el modo activo (M1)

**Checkpoint**: SplitView muestra todos los elementos visuales sincronizados. Aislamiento y toggle funcionan en ambos mapas. Estado preservado al alternar modo.

---

## Phase 9: Validación y compatibilidad (H7)

**Goal**: HU6 — Verificar compatibilidad con EXP-001 y EXP-002.

- [ ] T041 [US5] EXP-001 (sin `route_legs`, sin `deliveries`): MapView muestra bodega + polilínea geodésica sin marcadores. No error (CA10)

- [ ] T042 [US5] EXP-001: RoutePanel deshabilitado o muestra "Sin datos de secuencia"

- [ ] T043 [US5] EXP-002 (con `route_legs` viales y `deliveries`): todos los elementos visibles

- [ ] T044 [US5] EXP-002, Ruta D: flechas siguen geometría OSRM (curvas), no líneas rectas

- [ ] T045 [US5] Una sola ruta visible: marcadores + flechas funcionan sin error (CA9)

- [ ] T046 [US5] Todas las rutas desactivadas: solo tile layer + bodega visible. Panel muestra "Selecciona una ruta"

**Checkpoint**: EXP-001 y EXP-002 funcionan sin errores. Fallback verificado.

---

## Phase 10: Evidencia (H8)

**Goal**: HU6 — Generar capturas comparativas y documentar el cierre.

- [ ] T047 [US6] Captura 1: SplitView con marcadores numerados (geodésico izq vs vial der) — secuencia visible en ambos modos

- [ ] T048 [US6] Captura 2: Flechas direccionales sobre Ruta D (distorsión crítica 2.00×) — dirección real vs línea recta

- [ ] T049 [US6] Captura 3: Ruta aislada con RouteSequencePanel colapsable

- [ ] T050 [US6] Captura 4: DeliveryPopup con detalles completos (cliente, dirección, distancia)

- [ ] T051 [US6] Captura 5: EXP-001 sin marcadores (fallback) — compatibilidad

- [ ] T052 [US6] Ejecutar checklist de validación quickstart.md (CA1–CA12)

- [ ] T053 [US6] Registrar D019 en `research/decisiones.md` (desviación de D018 — enfoque productivo vs experimental)

- [ ] T054 [US6] Actualizar `research/hallazgos.md` con H018 (marcadores numerados resuelven ambigüedad de secuencia)

- [ ] T055 [US6] Actualizar `research/evidence-matrix.md` con trazabilidad SPEC-009 → H018, PI-018

**Checkpoint**: Evidencia completa. Hallazgos documentados. Trazabilidad verificada.

---

## Phase 11: Trabajo derivado posterior (H8 — post-SPEC-009)

**Purpose**: Esbozo de documento-tecnico-v3 y planificación editorial.

- [ ] T056 Esbozar sección 8 "Interpretación de la secuencia operacional" en `publications/documentacion/documento-tecnico-v3.md`

- [ ] T057 Planificar PUB-004 (portfolio con visual analytics enriquecida) — seguir estándar editorial D014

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
