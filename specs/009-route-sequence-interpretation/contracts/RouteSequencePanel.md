# Contract: RouteSequencePanel

**File**: `frontend/src/components/RouteSequencePanel.tsx`
**Status**: New component (SPEC-009 H4)
**Depends on**: `RoutePanel.tsx` (estilo hermano), `RouteSequenceData`

## Props

| Prop | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| selectedRoute | `number \| null` | Sí | — | ID de la ruta seleccionada (null = ninguna) |
| routeSequence | `RouteSequenceData \| null` | Sí | — | Datos de secuencia de la ruta seleccionada |
| deliveries | `DeliveriesMap \| undefined` | No | — | Mapa de detalles de entregas (opcional) |
| routeColor | `string` | No | `'#6b7280'` | Color de la ruta seleccionada |
| routeName | `string` | No | `'Ruta'` | Nombre de la ruta seleccionada |
| onClearIsolation | `() => void` | Sí | — | Callback para salir del aislamiento |
| mapHeight | `number` | No | `600` | Altura del mapa (para cálculo de scroll) |

## Behavior

### Visualización
- Lista vertical de `RouteStop[]` ordenados por `sequenceOrder`.
- Cada stop muestra:
  - **Número de orden** (círculo coloreado con el número)
  - **Nombre del cliente** (de `deliveries[deliveryId].recipient_name`, o `Entrega #{deliveryId}` si no disponible)
  - **Dirección** (de `deliveries[deliveryId].delivery_address`, o "—" si no disponible)
  - **Distancia acumulada** (de `stop.distanceFromStart`, formato km)
  - **Duración estimada** (de `stop.durationToNext`, formato min: "12 min")

### Header
- Nombre de la ruta con color indicativo.
- Botón "Salir de aislamiento".
- Botón colapsar/expandir (▼/▶).

### Colapso
- El panel puede colapsarse manteniendo el estado interior (D018: no se pierde la ruta seleccionada).
- Altura máxima: 600px (scroll interno si excede).

### Estados
| Estado | Apariencia |
|--------|-----------|
| `selectedRoute === null` | Mensaje: "Selecciona una ruta para ver su secuencia" |
| `routeSequence === null` | Mensaje: "Sin datos de secuencia (evaluación sin route_legs)" |
| Ruta no visible (desactivada) | Mensaje: "Ruta no visible — reactívala para ver la secuencia" |
| `deliveries` undefined | Stop names muestran "Entrega #{id}" (fallback RF8) |

## Edge Cases

| Caso | Comportamiento |
|------|---------------|
| 30 entregas en una ruta | Lista scrollable con scroll interno |
| Menos de 5 entregas | Lista compacta, sin scroll |
| `durationToNext = null` | Muestra "—" en duración |
| `distanceFromStart = 0` (inicio) | Muestra "0.0 km" |
| Panel colapsado y cambio de ruta | Estado interior preservado al expandir |
