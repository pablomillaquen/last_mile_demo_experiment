# PUB-003 — LinkedIn Post

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v3 (SPEC-008, SPEC-009)

---

## Post Principal

🗺️ **De ver rutas a comprender operaciones: Visual Analytics en última milla**

Hace 6 meses el mapa de mi proyecto de ruteo era un toggle: "geodésico" ↔ "vial". Funcionaba, pero no servía para *analizar*.

Hoy el mismo mapa es una herramienta de **Visual Analytics** que permite:
✅ Comparar modelos simultáneamente (split view sincronizado)
✅ Aislar una ruta sin perder contexto geoespacial
✅ Entender dirección y secuencia de entregas en un vistazo

### La evolución en 3 specs:

**SPEC-006/007** — Red vial real (OSRM). Hallazgo: distancia vial = 1.54× geodésica en Valparaíso. Ruta D duplica distancia (2.00×) por cruzar la bahía. Pero la visualización era un toggle. Memoria de trabajo vs comparación visual.

**SPEC-008** — Instrumento de investigación visual:
- Split view: dos mapas, un cerebro (geodésico | vial, zoom sincronizado <200ms)
- RoutePanel: toggles + aislamiento (atenuación 0.2, no ocultación)
- Hallazgos: H014 (split reduce esfuerzo identificación divergencias), H015 (aislamiento reduce interferencia manteniendo contexto), H016 (controles no añaden carga cognitiva)

**SPEC-009** — El gap crítico: *"No logro determinar qué dirección tomó la ruta"* (H017).
Solución: patrones cartográficos universales → marcadores numerados (1,2,3...), flechas direccionales, iconos bodega/fin (🟢/🔴), panel de secuencia lateral, popup detallado.
Validación funcional: CA1–CA12 ✅, <200ms render, 0 recargas backend.

### Por qué importa para logística real:

Un analista de operaciones en Valparaíso ahora puede:
1. Ver al instante qué rutas tienen mayor "distorsión territorial" (TDI)
2. Aislar la ruta problemática y examinar su trazado vial real
3. Leer el orden de entregas: 1→2→3... con distancias acumuladas
4. Comparar: "¿El secuenciador optimizado (SPEC-011) mejora el recorrido visual?"

### Métricas técnicas:
- 12 tests / 177 assertions passing
- Split view + RoutePanel + SequencePanel + DirectionArrows + StopMarkers + StartEndIcons + DeliveryPopup
- Compatible EXP-001 (geodésico) y EXP-002 (vial)
- Estado preservado al alternar modos

### Próximo: SPEC-011 (Optimizar)
Ordenamiento intra-ruta (2-opt, Or-opt) sobre B3-NearestNeighbor (mejor costo vial SPEC-010: 568 km vs 830 km baseline). El secuenciador neutro actual (BL-S) es subóptimo — domina el trade-off balance temporal (M-7). La visualización ya está lista para mostrar el orden optimizado.

---

#VisualAnalytics #LastMileLogistics #RouteOptimization #OSRM #Leaflet #TypeScript #Laravel #DataVisualization #OperationsResearch

---

## Variantes

### Variante Corta (para Twitter/X thread)

1/6 🗺️ El mapa de mi proyecto de última milla era un toggle geodésico/vial. Hoy es Visual Analytics: split view, aislamiento de rutas, marcadores numerados, flechas, panel de secuencia.

2/6 SPEC-006: OSRM en Valparaíso → vial 54% > geodésico. Ruta D 2.00× por bahía. Pero toggle = memoria de trabajo.

3/6 SPEC-008: Split view sincronizado (<200ms) + RoutePanel (toggles + aislamiento atenuación 0.2). Hallazgo: "la función que más usé fue aislar una ruta" (H015).

4/6 SPEC-009: Gap crítico → "No logro determinar dirección" (H017). Solución: patrones universales (Google Maps, Waze). Números, flechas, iconos 🟢🔴, panel secuencia, popup.

5/6 Resultado: Analista ve divergencia vial al instante, aísla ruta, lee secuencia 1→2→3 con distancias acumuladas. 12 tests, <200ms, 0 recargas.

6/6 Próximo: SPEC-011 optimiza el recorrido (2-opt) sobre B3-NearestNeighbor. Visualización lista para mostrar orden optimizado. #VisualAnalytics #LastMile

### Variante Técnica (para comunidad dev)

**Stack**: Laravel 12 (PHP 8.2) + Next.js 14 (TypeScript) + PostgreSQL 16 + Leaflet + OSRM v5.27.1 + Docker Compose

**Componentes SPEC-008**:
- `SplitMapView` — dos instancias Leaflet sincronizadas (center, zoom, bounds)
- `RoutePanel` — estado React: `visibleRoutes`, `isolatedRoute`, `selectedRoute`
- `useMapSync` hook — sincronización bidireccional con throttle 150ms

**Componentes SPEC-009**:
- `StopMarkers` — CircleMarker + DivIcon numerado (color ruta, zIndex por aislamiento)
- `DirectionArrows` — polilínea → interpolación puntos → SVG flechas rotadas (geodésico: segmentos rectos; vial: geometría OSRM)
- `StartEndIcons` — L.DivIcon custom (🟢/🏠 warehouse, 🔴/🏁 last delivery)
- `RouteSequencePanel` — sidebar colapsable, consumiendo `route_legs` ordenados
- `DeliveryPopup` — L.Popup con detalles enriquecidos desde backend

**Performance**: Marcadores + flechas <200ms (300 entregas). Clave: memoización de geometrías, renderizado condicional por `visibleRoutes`/`isolatedRoute`.

**Evidencia**: `specs/008-visual-analytics-comparacion/`, `specs/009-route-sequence-interpretation/`, `research/hallazgos.md` (H013–H017), `research/decisiones.md` (D015–D019).