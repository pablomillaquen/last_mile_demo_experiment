# Data Model — SPEC-009: Interpretación de la Secuencia Operacional

## 1. Derivación de la secuencia de entregas desde route_legs

### Secuencia implícita en los legs

`route_legs` (ya expuestos en SPEC-007) contiene la secuencia completa de cada ruta:

```typescript
interface RouteLeg {
  route_id: number;
  from_delivery_id: number | null;   // null para la primera leg (bodega)
  to_delivery_id: number | null;     // null para la última leg (retorno a bodega)
  from_lat: number;
  from_lng: number;
  to_lat: number;
  to_lng: number;
  distance_km: number;
  duration_min: number | null;
  geometry: [number, number][] | null;
  mode: 'geodesic' | 'vial';
}
```

**Orden de legs dentro de una ruta**: Los legs están ya ordenados por `sequence` del
`route_packages` en el backend (`buildRouteLegs()`, `MeasurementService.php:173`). La
secuencia es:

```
bodega → delivery[1] → delivery[2] → ... → delivery[N] → bodega
```

- Leg #0: `from_delivery_id = null` (bodega → 1er delivery)
- Leg #1..N-1: `from_delivery_id → to_delivery_id` (delivery → delivery)
- Leg #N: `to_delivery_id = null` (último delivery → bodega)

### Reconstrucción de parada (stop)

Cada parada de la ruta se deriva de los legs:

| Índice | Delivery | Posición | Descripción |
|-------|----------|----------|-------------|
| 0 | `null` | `[warehouse_lat, warehouse_lng]` | Bodega (inicio) |
| 1 | `legs[0].to_delivery_id` | `[legs[0].to_lat, legs[0].to_lng]` | 1ra entrega |
| 2 | `legs[1].to_delivery_id` | `[legs[1].to_lat, legs[1].to_lng]` | 2da entrega |
| ... | ... | ... | ... |
| N | `null` | `[warehouse_lat, warehouse_lng]` | Bodega (fin, retorno) |

> **Nota**: La bodega aparece como inicio (stop #0) y fin (stop retornado). Para los
> marcadores, **solo se muestran las entregas** (stops #1..N), no el retorno a bodega.
> La bodega se marca con el icono de inicio (🟢), la última entrega con 🔴.

---

## 2. RouteSequenceData (derivado en frontend)

Construido en `evaluations/[id]/page.tsx` a partir de `route_legs`, `route_metrics`,
`settings` (bodega) y `deliveries` (opcional del backend).

```typescript
interface WarehousePosition {
  lat: number;    // de settings.warehouse_lat
  lng: number;    // de settings.warehouse_lng
}

interface DeliveryDetails {
  id: number;
  tracking_number: string;
  recipient_name: string;
  delivery_address: string;
  district: string | null;
  city: string | null;
}

interface RouteStop {
  sequenceOrder: number;     // 1, 2, 3, ... (orden de visita)
  deliveryId: number | null;  // null para bodega
  position: [number, number]; // [lat, lng]
  distanceFromStart: number;   // km acumulado desde el inicio (suma de legs anteriores)
  distanceToNext: number;     // km hasta la siguiente parada
  durationToNext: number | null; // minutos hasta la siguiente parada
  delivery: DeliveryDetails | null; // null si no hay datos del backend (EXP-001)
}

interface RouteSequenceData {
  routeId: number;
  routeName: string;
  color: string;
  mode: 'geodesic' | 'vial';
  stops: RouteStop[];           // ordenados: [bodega, d1, d2, ..., dN, retorno-bodega]
  deliveryStops: RouteStop[];    // solo entregas (excluye bodega inicio/fin)
  startPoint: [number, number];  // [warehouse_lat, warehouse_lng]
  endPoint: [number, number];    // posición de la última entrega
  totalDistance: number;          // suma de todos los legs (km)
  totalDuration: number;          // suma de todos los durations (min)
}
```

### Rules de derivación

```typescript
// Paso 1: group route_legs by route_id
const legsByRoute = groupBy(routeLegs, 'route_id');

// Paso 2: para cada ruta, construir secuencia
for (const [routeId, legs] of legsByRoute) {
  // Legs ya están en orden de sequence (del backend)
  const stops: RouteStop[] = [];
  let accumulatedDistance = 0;

  // Inicio: bodega
  stops.push({
    sequenceOrder: 0,
    deliveryId: null,
    position: [warehouse.lat, warehouse.lng],
    distanceFromStart: 0,
    distanceToNext: legs[0]?.distance_km ?? 0,
    durationToNext: legs[0]?.duration_min ?? null,
    delivery: null,
  });

  // Entregas (legs[0] a legs[N-1])
  for (let i = 0; i < legs.length - 1; i++) {  // último leg es retorno a bodega
    const leg = legs[i];
    accumulatedDistance += leg.distance_km;
    stops.push({
      sequenceOrder: i + 1,
      deliveryId: leg.to_delivery_id,
      position: [leg.to_lat, leg.to_lng],
      distanceFromStart: accumulatedDistance,
      distanceToNext: legs[i + 1]?.distance_km ?? 0,
      durationToNext: legs[i + 1]?.duration_min ?? null,
      delivery: deliveries?.[leg.to_delivery_id] ?? null,
    });
  }

  // Fin: última entrega (ya incluida en el loop anterior)
  // Nota: el último leg (legs[N]) es retorno a bodega, no se muestra como marcador
}
```

---

## 3. Estado de vista (extendido)

```typescript
// evaluations/[id]/page.tsx — estado compartido extendido

interface ViewMode = 'simple' | 'split';           // SPEC-008
interface RouteMode = 'geodesic' | 'vial';           // SPEC-007
type VisibleRoutes = Set<number>;                    // SPEC-008
type IsolatedRoute = number | null;                 // SPEC-008
type SelectedRoute = number | null;                 // NUEVO: ruta con panel de secuencia abierto

interface Spec009ViewState {
  viewMode: ViewMode;
  routeMode: RouteMode;
  visibleRoutes: VisibleRoutes;
  isolatedRoute: IsolatedRoute;
  selectedRoute: SelectedRoute;       // ← controla RouteSequencePanel
}

interface RouteSequenceMap {
  [routeId: number]: RouteSequenceData;
}

interface DeliveriesMap {
  [deliveryId: number]: DeliveryDetails;
}
```

### Reglas de transición

- `selectedRoute` se inicia en `null`.
- Al hacer clic en el nombre de una ruta en RoutePanel, `selectedRoute = routeId`.
- Al hacer clic en "Salir de aislamiento" (isolatedRoute = null), `selectedRoute = routeId`
  (el panel se mantiene, pero sin atenuación).
- Al alternar simple ↔ split, `selectedRoute` y `visibleRoutes` se preservan (CA10).
- Si `selectedRoute` ≠ null y la ruta se desactiva (removed de visibleRoutes),
  `selectedRoute` se mantiene pero el panel muestra mensaje "Ruta no visible".

---

## 4. Extensiones de PolylineData (heredado de SPEC-008)

```typescript
interface PolylineData {
  positions: [number, number][];
  color: string;
  name: string;
  routeId: number;
  opacity?: number;        // SPEC-008: atenuación en aislamiento
}
```

**Status**: Sin cambios. `PolylineData` ya incluye `routeId` y `opacity` (D017 de SPEC-008).
SPEC-009 reutiliza este tipo para filtrado de marcadores y flechas.

---

## 5. DirectionArrowData (nuevo)

Datos derivados para renderizar flechas direccionales sobre una polilínea.

```typescript
interface DirectionArrowData {
  angle: number;            // grados desde el norte, dirección del segmento
  position: [number, number]; // punto medio del segmento donde se dibuja la flecha
}
```

### Generación de flechas

```typescript
function generateDirectionArrows(positions: [number, number][], intervalMeters = 200): DirectionArrowData[] {
  const arrows: DirectionArrowData[] = [];
  let accumulatedDistance = 0;

  for (let i = 0; i < positions.length - 1; i++) {
    const p1 = positions[i];
    const p2 = positions[i + 1];
    const segmentDistance = haversineDistance(p1, p2); // km

    // Calcular ángulo del segmento
    const angle = Math.atan2(p2[1] - p1[1], p2[0] - p1[0]) * 180 / Math.PI;

    // Colocar flechas a intervalos regulares
    let distanceOnSegment = 0;
    while (distanceOnSegment < segmentDistance * 1000) {  // convertir a metros
      const fraction = distanceOnSegment / (segmentDistance * 1000);
      if (fraction > 0 && fraction < 1) {
        const lat = p1[0] + (p2[0] - p1[0]) * fraction;
        const lng = p1[1] + (p2[1] - p1[1]) * fraction;
        arrows.push({ angle, position: [lat, lng] });
      }
      distanceOnSegment += intervalMeters;
    }
  }

  return arrows;
}
```

**Intervalo de flechas**: 200 metros a nivel de pantalla. Ajustado dinámicamente según zoom:
- zoom 8–10: cada 500m
- zoom 11–14: cada 200m
- zoom ≥ 15: cada 100m

---

## 6. Backend: deliveries en EvaluationResource

### Endpoint modificado

`GET /api/evaluations/{id}` — se agrega campo `deliveries` (opcional):

```typescript
interface EvaluationResponse {
  id: number;
  // ... campos existentes (SPEC-007)
  route_legs?: RouteLeg[];
  deliveries?: {
    [deliveryId: number]: DeliveryDetails;
  };
  // ... resto
}
```

### Detalles de implementación backend

**Archivo**: `backend/app/Http/Resources/EvaluationResource.php`

```php
// Dentro de toArray(), después de cargar route_legs:
if ($this->relationLoaded('detailedMetrics')) {
    // ... código existente ...
    
    // NUEVO: enriquecer con detalles de paquetes
    $deliveryIds = collect($detailed['route_legs'] ?? [])
        ->flatMap(fn($leg) => [$leg['from_delivery_id'], $leg['to_delivery_id']])
        ->filter()
        ->unique()
        ->values();
    
    if ($deliveryIds->isNotEmpty()) {
        $packages = Package::whereIn('id', $deliveryIds)->get()->keyBy('id');
        $data['deliveries'] = $packages->map(fn($pkg) => [
            'id' => $pkg->id,
            'tracking_number' => $pkg->tracking_number,
            'recipient_name' => $pkg->recipient_name,
            'delivery_address' => $pkg->delivery_address,
            'district' => $pkg->district,
            'city' => $pkg->city,
        ])->toArray();
    }
}
```

### Compatibilidad

- **EXP-001 / EXP-002 históricas**: El campo `deliveries` es opcional. Si la DB no puede
  resolver los IDs (packages borrados), el campo se omite. El frontend maneja su ausencia
  (RF8: mostrar solo ID numérico).
- **No se modifica schema de DB**: Solo se agrega un campo a la respuesta API.
- **No se modifica `buildRouteLegs`**: Los `route_legs` ya persistidos en `evaluation.json`
  o DB no cambian. Los detalles se resuelven en tiempo de lectura.

---

## 7. Estado compartido: Mapeo de leg → delivery position

Para derivar marcadores numerados, se necesita el orden de cada delivery en la ruta:

```typescript
// Derivado de route_legs (ya ordenados por sequence en el backend)
interface RouteStopIndex {
  [routeId: number]: {
    orderMap: Map<deliveryId: number, order: number>;  // delivery_id → orden de visita
    lastDeliveryId: number | null;                      // última entrega antes de retorno
  };
}
```

### Regla

- El orden de visita se deriva de la posición del leg en el array (índice + 1).
- `lastDeliveryId` = `route_legs[routeId][route_legs[routeId].length - 2].to_delivery_id`
  (el penúltimo leg lleva a la última entrega; el último leg es retorno a bodega).

---

## 8. Validación del modelo

| Condición | Comportamiento esperado |
|-----------|------------------------|
| `route_legs` vacío (EXP-001 sin datos) | `stops` vacío, no se muestran marcadores (CA10) |
| `deliveries` no incluido en API | `delivery` = null en cada stop, popup muestra solo ID (RF8) |
| Leg con `to_delivery_id = null` (retorno a bodega) | No genera marcador de entrega (solo bodega → inicio) |
| Única ruta, múltiples entregas | Marcadores 1..N, flechas siguen la polilínea, última entrega tiene 🔴 |
| Alternar geodésico ↔ vial | Marcadores y flechas se recalculan con `mode` activo (M1) |
| Alternar simple ↔ split | `selectedRoute` preservado (CA10) |
