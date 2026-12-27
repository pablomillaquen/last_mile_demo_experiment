# Plan de Implementación — SPEC-009: Interpretación de la Secuencia Operacional

**Branch**: `009-route-sequence-interpretation`
**Spec**: `specs/009-route-sequence-interpretation/spec.md`
**Checklist**: `specs/009-route-sequence-interpretation/checklists/requirements.md`
**Created**: 2026-07-31

## Technical Context

### Stack

| Capa | Tecnología | Versión |
|------|-----------|---------|
| Frontend | NextJS (App Router) + TypeScript | 14 |
| Mapas | Leaflet + react-leaflet | 1.9.x / 4.x |
| UI | TailwindCSS | (configuración del proyecto) |
| API | Laravel (backend Docker) | 12 |
| Datos | PostgreSQL 16 + evaluation.json | — |
| Ruteo | OSRM v5.27 (OpenStreetMap) | — |

### Arquitectura actual (SPEC-008)

```
evaluations/[id]/page.tsx
├── RouteModeToggle          (geodésico ↔ vial, simple toggle — SPEC-007)
├── ViewModeToggle           (simple ↔ split — SPEC-008)
├── RoutePanel               (listado + toggle + aislamiento — SPEC-008)
├── MapView                  (único mapa, recibe mode prop — SPEC-007)
│   ├── TileLayer (OSM)
│   ├── Polyline[]           (rutas activas: geodésicas o viales)
│   ├── Marker (bodega)      ← REUTILIZAR para icono inicio
│   └── Marker[]             (paquetes — vacío en vista evaluación)
│
├── SplitMapView             (dos MapContainer sincronizados — SPEC-008)
│   ├── MapPanel (geodésico)   ← AGREGAR marcadores + flechas
│   └── MapPanel (vial)        ← AGREGAR marcadores + flechas
```

### Estado heredado crítico

**BUG-004** (resuelto en SPEC-008): RoutePanel no actuaba sobre MapView en modo simple.
La solución fue elevar `visibleRoutes` e `isolatedRoute` al `page.tsx` (estado compartido).
SPEC-009 **hereda este estado** y extiende la propagación a marcadores, flechas e iconos.

### Flujo de datos

1. `GET /api/evaluations/{id}` → `EvaluationResource` → `route_legs[]`, `route_metrics[]`, `metrics_summary`
2. `route_legs` contiene: `from_delivery_id`, `to_delivery_id`, `from_lat/lng`, `to_lat/lng`,
   `distance_km`, `duration_min`, `geometry`, `mode`
3. La secuencia se deriva encadenando legs: warehouse(`null`) → d1 → d2 → ... → dN → warehouse(`null`)
4. `geodesicPolylines` se construyen a partir de `from_lat/lng → to_lat/lng`
5. `vialPolylines` se construyen a partir de `geometry` concatenado por `route_id`
6. `routeColorById` y `routeNameById` se derivan del índice en `routeMetrics`

### Nuevos datos requeridos

Para los popups de entrega (HU5, RF5), se necesitan detalles de paquetes que no están en
`route_legs`. El backend debe enriquecer la respuesta:

```typescript
// route_legs[].from_delivery_info? / to_delivery_info?
// NUEVO: deliveries map en EvaluationResponse
{
  deliveries: {
    [delivery_id]: {
      id: number,
      tracking_number: string,
      recipient_name: string,
      delivery_address: string,
      district: string | null,
      city: string | null,
    }
  }
}
```

Esto **no modifica** evaluaciones históricas — el campo es opcional y MapView maneja su
ausencia con fallback (RF8).

### Dependencias externas

- Leaflet (npm: `leaflet`, `react-leaflet`, `@types/leaflet`) — ya instalado
- SVG para flechas direccionales (inline SVG en divs o `L.divIcon`)
- OSM tiles (CDN, sin API key)
- No se requieren nuevas dependencias npm

### Integraciones existentes que se extienden

- **MapView** (`frontend/src/components/MapView.tsx`) — ya acepta `visibleRoutes`,
  `isolatedRoute`, `routeColorById`, `routeNameById`
- **SplitMapView** — ya filtra polilíneas y aplica atenuación
- **RoutePanel** — ya controla toggle y aislamiento
- **page.tsx** — ya mantiene estado compartido

---

## Constitution Check

### I. Evidencia Antes de Solución
**Cumple**: H017 documentó el problema observado durante uso real de SPEC-008. Las
capturas en `assets/captures/05-direccion-ambigua.png` evidencian la ambigüedad visual.
Las soluciones propuestas (marcadores numerados, flechas) son patrones cartográficos
establecidos, no hipótesis nuevas.

### II. Decisiones Medibles
**Cumple**: Cinco métricas cuantificables (M1–M5):
- M1: Tiempo de render de marcadores (<200ms, medible)
- M2: Legibilidad de flechas (verificación visual a zoom ≥ 11)
- M3: Consistencia de números (verificación: marcador n ≈ posición leg)
- M4: Cobertura de secuencia (100% de entregas con número)
- M5: Estado preservado al alternar modo (verificación manual)

### III. Complejidad Incremental
**Cumple**: Se extiende `MapView` y `SplitMapView` sin modificar modelos backend
existentes. El único cambio backend es **agregar un campo opcional**
(`deliveries`) a `EvaluationResource` — no altera datos históricos, no modifica
esquemas de DB, no cambia DistanceService ni MeasurementService.

### IV. Modelado de Escenarios Reales
**Cumple**: Las rutas visualizadas corresponden a entregas reales de Valparaíso
(EXP-001, EXP-002). El orden de visita es el definido por el algoritmo k-means sobre
las ubicaciones reales.

### V. Optimizaciones Comparables
**Cumple**: Las flechas y marcadores numerados permiten comparar visualmente el
recorrido geodésico vs vial. En SplitView, el analista puede ver simultáneamente cómo
la secuencia de entregas se desdobla en líneas rectas vs red de calles.

### VI. Visualización como Análisis
**Cumple**: Principio central de SPEC-009. Los marcadores numerados, flechas y panel de
secuencia convierten el mapa en una herramienta de interpretación operacional, no solo
de visualización.

### VII. Conocimiento Reutilizable
**Cumple**: SPEC-009 genera evidencia visual que alimentará documento-tecnico-v3 y
eventualmente PUB-003 y PUB-004. Las capturas con marcadores numerados y flechas
demuestran cómo la interfaz permite inspeccionar el recorrido.

### VIII. Docker First
**Cumple**: Los cambios son frontend (TypeScript/React) + un mínimo de backend (PHP).
No se modifican servicios Docker, ni se requiere reconstruir contenedores. El entorno
Docker Compose existente sigue funcionando sin cambios.

### Resultado de Gates
- **Violaciones**: 0
- **Advertencias**: 0
- **Estado**: APROBADO — la implementación es conforme a los 8 principios constitucionales.

---

## Arquitectura de Componentes

```
evaluations/[id]/page.tsx
├── ViewModeToggle                         (simple ↔ split — SPEC-008)
├── RouteModeToggle                        (geodésico ↔ vial — SPEC-007)
├── RoutePanel                             (toggle + aislamiento — SPEC-008)
├── MapView                                (simple view)
│   ├── StopMarkers                        (NUEVO: marcadores numerados)
│   ├── DirectionArrows                    (NUEVO: flechas sobre polyline)
│   ├── StartEndIcons                      (NUEVO: 🟢 inicio, 🔴 fin)
│   ├── RoutePolyline                      (heredado)
│   └── WarehouseMarker                    (heredado → reutilizado como inicio)
├── SplitMapView                           (split view — SPEC-008)
│   ├── MapPanel (geodésico)
│   │   └── MapView (con marcadores + flechas)
│   └── MapPanel (vial)
│       └── MapView (con marcadores + flechas)
├── RouteSequencePanel                     (NUEVO: panel de secuencia)
│   └── (lista de entregas con orden, cliente, distancia)
└── DeliveryPopup                          (NUEVO: popup al clic en marcador)
    └── (orden, cliente, dirección, distancia acumulada)
```

### Estado compartido (extendido)

```
┌─────────────────────────────────────────────┐
│  evaluations/[id]/page.tsx                   │
│                                             │
│  viewMode: 'simple' | 'split'               │
│  routeMode: 'geodesic' | 'vial'              │
│  visibleRoutes: Set<number>                  │
│  isolatedRoute: number | null                │
│  selectedRoute: number | null  ← NUEVO      │
│                                             │
│  ↓ pasa props a MapView y SplitMapView       │
│  ↓ deriva stopMarkers y directionArrows      │
└─────────────────────────────────────────────┘
```

**selectedRoute**: nueva state para rastrear cuál ruta está seleccionada en el panel
de secuencia. Se preserva al alternar simple/split (CA9, CA10).

### Flujo de datos extendido

1. Page fetch `evaluation` (incluye `deliveries` opcional del backend).
2. Page construye `routeSequenceData`: para cada ruta, ordena legs y extrae:
   - `stops: [{deliveryId, position, sequenceOrder, distanceFromStart, distanceToNext}]`
   - `startPoint: [lat, lng]` (bodega)
   - `endPoint: [lat, lng]` (última entrega)
3. Page pasa `routeSequenceData`, `deliveries`, `selectedRoute` a MapView/SplitMapView.
4. MapView renderiza: polilíneas (heredado) + StopMarkers + DirectionArrows +
   StartEndIcons.
5. Al hacer clic en un marcador → DeliveryPopup con detalles del delivery.

---

## Estados de hitos

| Hito | Descripción | Estado esperado |
|------|-------------|-----------------|
| H0 | Backend: enriquecer route_legs con delivery details | ✅ |
| H1 | StopMarkers: marcadores numerados con color de ruta | ✅ |
| H2 | DirectionArrows: flechas direccionales sobre polilíneas | ✅ |
| H3 | StartEndIcons: iconos 🟢 bodega / 🔴 última entrega | ✅ |
| H4 | RouteSequencePanel: panel de secuencia al aislar ruta | ✅ |
| H5 | DeliveryPopup: popup con detalles de entrega al clic | ✅ |
| H6 | Integración: marcadores/flechas en SplitView + atenuación | ✅ |
| H7 | Validación: EXP-001 sin deliveries, EXP-002 con datos viales | ✅ |
| H8 | Evidencia: capturas con marcadores, flechas, panel de secuencia | ✅ |

**Nota H8 (2026-12-27)**: H0–H7 implementados y validados (CA1–CA9, CA11 y CA12 acreditados; CA10 corregido y revalidado). Evidencia en `h8-validation.md` y `assets/captures/01–05`. **SPEC-009 CERRADA (2026-12-27)**: T026 (falta duración estimada) y T032 (falta distancia del tramo) se aceptaron como desviaciones funcionales no bloqueantes (CA4/CA5 validados); T056/T057 quedan como entregables posteriores (ver `tasks.md` y `spec.md` §12).

---

## Estrategia de implementación

1. **H0 primero** (backend mínimo): enriquecer `EvaluationResource` con `deliveries`.
   Validar con curl que el campo aparece en la respuesta.
2. **H1–H3** (componentes visuales básicos): StopMarkers, DirectionArrows, StartEndIcons
   en MapView simple. Validar con EXP-002 en modo geodésico.
3. **H4–H5** (interacciones): RouteSequencePanel, DeliveryPopup. Validar con clic en marcador.
4. **H6** (SplitView): integrar marcadores y flechas en ambos mapas. Validar sincronización.
5. **H7** (compatibilidad): probar EXP-001 (sin deliveries, sin route_legs).
6. **H8 al final** (evidencia): capturas con secuencia visible, flechas, panel.

---

## Validación

### Técnica
1. `npm run build` — Sin errores de compilación ✅
2. `npm run lint` — Sin errores de lint ✅
3. `php artisan test` — Backend sin errores ✅

### Funcional (evaluaciones actuales seleccionadas por características: vial 13 / geodésica 5; ver `h8-validation.md`)
4. Cada entrega muestra marcador numerado con color de ruta ✅
5. Flechas direccionales visibles a lo largo de las polilíneas ✅
6. Icono 🟢 bodega y 🔴 última entrega distintos ✅
7. Al aislar ruta, panel de secuencia muestra orden correcto ✅
8. Clic en marcador → popup con detalles ✅
9. En SplitView, marcadores y flechas en ambos mapas ✅
10. Aislamiento atenúa marcadores y flechas de rutas no seleccionadas ✅

### Rendimiento
11. Renderizado completo de marcadores en <200ms (300 entregas) ✅
12. SplitView sincroniza sin degradación ✅

### Compatibilidad
13. EXP-001: marcadores sin detalles, sin error ✅
14. Alternar simple↔split preserva selectedRoute ✅
15. Alternar geodésico↔vial actualiza marcadores y flechas ✅

---

## Riesgos y mitigaciones

| Risgo | Impacto | Mitigación |
|--------|---------|------------|
| Flechas degradan rendimiento con 300+ entregas | Alto | Espaciar flechas según zoom (`getArrowIntervalByZoom`) y filtrar por viewport; usar `L.divIcon` ligero |
| Marcadores se solapan en zonas densas | Medio | Clusterización básica con `leaflet.markercluster` (si disponible) o offset manual |
| Backend `deliveries` no disponible (EXP-001) | Bajo | Fallback: mostrar solo ID numérico en popup (RF8) |
| Flechas se superponen con polilíneas viales complejas | Medio | Ajustar frecuencia de flechas (cada ~200px de pantalla) |
| Estado `selectedRoute` se pierde al alternar modo | Medio | CA9: mantener en page.tsx, preservar al cambiar viewMode |
| Inconsistencia de números between geodésico/vial | Bajo | Derivar secuencia de route_legs mismo para ambos modos |

---

## Entregables

### Componentes frontend
- `frontend/src/components/MapView.tsx` — StopMarkers, StartEndIcons y DeliveryPopup integrados; flechas y polilíneas
- `frontend/src/components/DirectionArrows.tsx` — Flechas direccionales sobre polilínea
- `frontend/src/components/RouteSequencePanel.tsx` — Panel lateral de secuencia
- `frontend/src/components/SplitMapView.tsx` — Dos MapView sincronizados
- `frontend/src/app/evaluations/[id]/page.tsx` — Estado `selectedRoute`/`isolatedRoute` y derivación de datos
- `frontend/src/lib/routeSequence.ts` — Derivación de secuencia y paradas
- `frontend/src/lib/mapMarkers.ts` — Iconos y generación de flechas

### Backend (mínimo)
- `backend/app/Http/Resources/EvaluationResource.php` — Campo `deliveries` (`resolveDeliveries`)

### Evidencia
- `specs/009-route-sequence-interpretation/assets/captures/` — Capturas H8 01–05
- `specs/009-route-sequence-interpretation/h8-validation.md` — Validación CA1–CA12 y entorno
- `research/decisiones.md` — D019 (desviación de D018)
- `research/hallazgos.md` — H023 (resuelve H017; H018 pertenece a SPEC-010)

---

## Referencias

- H017, H023: `research/hallazgos.md`
- D018: `research/decisiones.md`
- PI-018: `research/preguntas-investigacion.md`
- BUG-004: `research/bugs.md`
- Validación H8: `specs/009-route-sequence-interpretation/h8-validation.md`
- SPEC-007 contracts: `specs/007-road-network-visualization/contracts/`
- SPEC-008 contracts: `specs/008-visual-analytics-comparacion/contracts/`
- `backend/app/Services/MeasurementService.php:168` — `buildRouteLegs()`
- `frontend/src/components/MapView.tsx:1` — componente hijo del mapa
- `frontend/src/components/SplitMapView.tsx:1` — split view con sincronización
