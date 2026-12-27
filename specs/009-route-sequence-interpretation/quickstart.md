# Quickstart — Validación SPEC-009

## Prerequisitos

- Docker Compose ejecutándose (`docker compose up -d`)
- Backend migrado y seedeado (`docker compose exec backend php artisan migrate:fresh --seed`)
- Frontend compilado en producción para la medición de rendimiento (`npm run build && npm start`) o en dev para validación funcional
- Navegador con viewport ≥ 1024px para SplitView

## Selección de evaluaciones (por características, no por ID fijo)

Las evaluaciones actuales tienen ids 2–13. **No asumir un ID fijo**: seleccionar por
características de la respuesta (`parameters.distance_mode`, `route_legs` no vacío,
`deliveries` con detalle):

- **Vial**: `distance_mode === 'vial'`, `route_legs` con `mode === 'vial'` y `deliveries`
  con detalle (en los datos actuales: ids 8–13).
- **Geodésica**: `distance_mode === 'geodesic'`, con `route_legs` y `deliveries` (en los
  datos actuales: ids 4–5).
- **Fallback sin `route_legs`/`deliveries`**: no existe en el seed actual (el backend
  reconstruye `route_legs` para históricos, BUG-008); se valida interceptando la respuesta
  en el navegador o con un fixture (ver Escenario 9).

## Setup

```bash
API=${API:-http://localhost:8000/api}   # usar el puerto real del backend (p. ej. 8001 si hay override)

# 1. Listar evaluaciones y sus características
python3 - <<'PY'
import json, os, urllib.request
base = os.environ.get("API", "http://localhost:8000/api")
ids = [e["id"] for e in json.load(urllib.request.urlopen(base + "/evaluations"))["data"]]
for i in ids:
    e = json.load(urllib.request.urlopen(f"{base}/evaluations/{i}"))
    p = e.get("parameters") or {}
    print(i, p.get("distance_mode"), "legs=", len(e.get("route_legs") or []), "deliveries=", len(e.get("deliveries") or {}))
PY

# 2. Elegir VIAL_ID y GEO_ID por las características anteriores y verificar campos
curl -s "$API/evaluations/{VIAL_ID}" | python3 -c "import sys,json; e=json.load(sys.stdin); print('mode:', (e.get('parameters') or {}).get('distance_mode'), 'legs:', len(e.get('route_legs') or []), 'deliveries:', len(e.get('deliveries') or {}))"
curl -s "$API/evaluations/{GEO_ID}" | python3 -c "import sys,json; e=json.load(sys.stdin); print('mode:', (e.get('parameters') or {}).get('distance_mode'), 'legs:', len(e.get('route_legs') or []), 'deliveries:', len(e.get('deliveries') or {}))"

# 3. Verificar que el frontend compila (y usar build de producción para rendimiento)
cd frontend && npm run build
```

## Escenarios de validación

### Escenario 1: Marcadores numerados (modo simple, geodésico)
1. Navegar a `/evaluations/{VIAL_ID}` (evaluación vial seleccionada por características; actualmente id 13)
2. Asegurar modo "Geodésico" (RouteModeToggle)
3. Asegurar "Vista simple" (ViewModeToggle)
4. **Esperado**: Cada entrega muestra un marcador con número (1, 2, 3...) y el color de su ruta
   - En los datos actuales: 10 rutas × 30 entregas = 300 marcadores numerados
     (los nombres Ruta A–E se repiten para los route_id 1–10).
5. Verificar que el número coincide con la posición en route_legs (M3)

### Escenario 2: Marcadores numerados (modo vial)
1. En `/evaluations/{VIAL_ID}`, cambiar a modo "Vial"
2. **Esperado**: Los marcadores se recalculan — números coinciden (misma secuencia)
3. Las flechas (si se activan) siguen la geometría OSRM (curvas), no líneas rectas

### Escenario 3: Flechas direccionales
1. En `/evaluations/{VIAL_ID}`, modo vial, vista simple
2. Hacer zoom hasta nivel 12+
3. **Esperado**: Flechas direccionales visibles a lo largo de las polilíneas
   - Apuntan en dirección del recorrido (bodega → entrega 1 → ... → entrega N)
   - Ruta D: flechas siguen la curva de la bahía (geometría vial), no línea recta
4. Hacer zoom out 3 niveles
5. **Comportamiento actual**: las flechas se recalculan y espacian con el zoom (p. ej.
   174 flechas a zoom 12 → ~20 tras 3 zoom-out); no desaparecen por completo.
   **M2/CA2 solo exigen flechas visibles a zoom ≥ 11**; esto es una diferencia del
   quickstart, no un incumplimiento de SPEC-009.

### Escenario 4: Iconos de inicio y fin
1. En `/evaluations/{VIAL_ID}`, vista simple, modo geodésico
2. **Esperado**:
   - 🟢/🏠 icono en la bodega (centro de Valparaíso: -33.045, -71.62)
   - 🔴/🏁 icono en la última entrega de cada ruta
3. Verificar que el icono de fin coincide con `lastDeliveryId` derivado de route_legs

### Escenario 5: Panel de secuencia (aislamiento)
1. En `/evaluations/{VIAL_ID}`, vista simple o split
2. Hacer clic en el nombre de "Ruta D" en RoutePanel
3. **Esperado**:
   - Ruta D se aísla (opacity 1.0, demás rutas 0.2)
   - RouteSequencePanel aparece mostrando 30 paradas ordenadas
   - Cada parada: número, nombre cliente, dirección, distancia acumulada
4. Hacer clic en "Salir de aislamiento" en el panel
5. **Esperado**: Panel se cierra, todas las rutas vuelven a opacidad normal

### Escenario 6: Popup de entrega
1. En `/evaluations/{VIAL_ID}`, vista simple
2. Hacer clic en el marcador #3 de Ruta A
3. **Esperado (CA5)**: Popup muestra:
   - "Entrega N de 30"
   - Nombre del destinatario y dirección
   - Tracking, comuna y ciudad
   - "Distancia acumulada: [X.X] km"
   - Modo: "Geodésico" o "Vial"
   - **Observación**: el quickstart anterior mencionaba "Distancia tramo" y "Vial (OSRM)";
     la implementación actual muestra distancia acumulada y la etiqueta "Vial" (CA5 exige
     orden, cliente, dirección y distancia acumulada; no exige distancia del tramo).
4. Hacer clic en otro marcador
5. **Esperado**: El popup anterior se cierra, el nuevo se abre

### Escenario 7: SplitView con marcadores
1. En `/evaluations/{VIAL_ID}`, activar "Comparativa" (Vista split)
2. **Esperado**:
   - Mapa izquierdo (geodésico): marcadores + flechas + iconos visibles
   - Mapa derecho (vial): marcadores + flechas + iconos visibles
   - Ambos con los mismos números de secuencia (M3)
   - Atenuación funciona en ambos: ruta no aislada → opacity 0.2
3. Hacer clic en un marcador en el mapa izquierdo
4. **Esperado**: Popup abre en ese mapa (no afecta al derecho)

### Escenario 8: Estado preservado al alternar modo
1. En SplitView, aislar Ruta D (clic en nombre en RoutePanel)
2. Verificar que RouteSequencePanel muestra la secuencia de Ruta D
3. Cambiar a "Vista simple"
4. **Esperado**: Ruta D sigue aislada, RouteSequencePanel sigue visible (CA9)
5. Cambiar a "Comparativa"
6. **Esperado**: Estado preservado (CA9)
7. Cambiar geodésico → vial en modo simple
8. **Esperado**: Marcadores y flechas se recalculan, aislamiento preservado

### Escenario 9: Compatibilidad sin `route_legs`/`deliveries` (fallback)
1. Los datos actuales no tienen evaluaciones sin `route_legs` (el backend reconstruye para
   históricos); validar interceptando en el navegador la respuesta de `GET /api/evaluations/{id}`
   para eliminar `route_legs` y `deliveries` (o usar un fixture equivalente).
2. **Esperado**:
   - Botones "Comparativa" y "Vial" deshabilitados (CA10)
   - Vista simple funciona sin crash; mapa base + bodega, sin polilíneas ni marcadores
   - No se muestran marcadores numerados, flechas ni icono de última entrega (CA10)
   - RoutePanel puede mostrar rutas; el panel de secuencia muestra
     **"Sin datos de secuencia disponibles para esta evaluación"**
   - Sin errores funcionales de la página (los warnings preexistentes de `MapsSection` por
     claves duplicadas de mapas se registran como deuda separada; ver h8-validation.md)

### Escenario 10: Ruta única
1. Cargar evaluación con una sola ruta
2. **Esperado**: Marcadores 1 a N visibles para esa ruta (CA9)
3. Flechas direccionales funcionan (CA2)
4. Icono 🔴 en la última entrega

### Escenario 11: Todas las rutas desactivadas
1. En cualquier evaluación con datos, hacer clic en "Deseleccionar todas"
2. **Esperado**: No hay marcadores, flechas ni iconos visibles. Solo tile layer + bodega
3. RouteSequencePanel (si está abierto y hay datos de secuencia) muestra "Selecciona una ruta para ver su secuencia"

### Escenario 12: Rendimiento
1. Usar **build de producción** (`npm run build && npm start`), no `next dev`.
2. Cargar evaluación con 300 entregas (10 rutas, 30 cada una).
3. **Esperado**: render de los 300 marcadores < 200 ms desde recepción de datos (M1/CA11).
   Medición H8 2026-12-27 en producción (Chrome 159, macOS 27.2.1, Apple M1, 8 GB RAM,
   viewport 1280×540): mediana 115.05 ms; 9/10 corridas <200 ms; 1ª corrida en frío 558 ms;
   corridas en caliente 93.5–150.3 ms (ver `h8-validation.md`).
4. Alternar simple ↔ split: sin degradación y sin recargar datos (CA12).

## Validación de métricas

| Métrica | Cómo validar |
|---------|-------------|
| M1: Tiempo de render de marcadores | Medir en build de producción desde recepción de datos hasta 300 marcadores en DOM (objetivo: <200ms, CA11; ver `h8-validation.md`) |
| M2: Legibilidad de flechas | Verificación visual a zoom ≥ 11 (CA2) |
| M3: Consistencia de números | Comparar números en geodésico vs vial (deben ser idénticos, CA1) |
| M4: Cobertura de secuencia | Contar marcadores: 30 entregas → 30 marcadores (100%, CA1) |
| M5: Estado preservado | Alternar simple↔split con ruta aislada y verificar (CA9) |

## Checklist de aceptación final

> Resultados de la validación H8 (2026-12-27): ver `h8-validation.md`. Checklist de validación completado. **SPEC-009 CERRADA (2026-12-27)**; desviaciones funcionales T026/T032 y entregables posteriores T056/T057 en `tasks.md`.

- [x] CA1: Marcadores numerados con color de ruta en cada entrega
- [x] CA2: Flechas direccionales en modo geodésico y vial
- [x] CA3: Icono bodega y última entrega distintos
- [x] CA4: Panel de secuencia muestra orden correcto al aislar ruta
- [x] CA5: Popup muestra orden, cliente, dirección, distancia acumulada
- [x] CA6: Marcadores y flechas en ambos mapas de SplitView
- [x] CA7: RoutePanel controla visibilidad de marcadores
- [x] CA8: Aislamiento atenúa marcadores y flechas de rutas no seleccionadas
- [x] CA9: Estado preservado al alternar simple ↔ split
- [x] CA10: Fallback sin route_legs/deliveries sin error y con mensaje claro
- [x] CA11: Renderizado completo en < 200ms (300 entregas) — build de producción, mediana 115.05 ms
- [x] CA12: No se recargan datos del backend al alternar modos

## Referencias

- Data model: `specs/009-route-sequence-interpretation/data-model.md`
- Component contracts:
  - `specs/009-route-sequence-interpretation/contracts/StopMarkers.md`
  - `specs/009-route-sequence-interpretation/contracts/DirectionArrows.md`
  - `specs/009-route-sequence-interpretation/contracts/StartEndIcons.md`
  - `specs/009-route-sequence-interpretation/contracts/RouteSequencePanel.md`
  - `specs/009-route-sequence-interpretation/contracts/DeliveryPopup.md`
- Spec: `specs/009-route-sequence-interpretation/spec.md`
- Research: `specs/009-route-sequence-interpretation/research.md`
- H017, H023: `research/hallazgos.md`
- D018: `research/decisiones.md`
- PI-018: `research/preguntas-investigacion.md`
- BUG-004: `research/bugs.md`
- Validación H8 y evidencia: `specs/009-route-sequence-interpretation/h8-validation.md`
