# Contract: StopMarkers

**File**: `frontend/src/components/StopMarkers.tsx`
**Status**: New component (SPEC-009 H1)
**Depends on**: `MapView.tsx`, `RouteLeg`, `DeliveriesMap`

## Props

| Prop | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| routeSequence | `RouteSequenceData` | Sí | — | Datos de secuencia de la ruta (stops, deliveryStops) |
| routeColor | `string` | Sí | — | Color de la ruta (para el marcador) |
| visible | `boolean` | Sí | `true` | Si los marcadores deben renderizarse |
| opacity | `number` | No | `1.0` | Opacidad de los marcadores (atenuación en aislamiento) |
| onStopClick | `(stop: RouteStop) => void` | Sí | — | Callback al hacer clic en un marcador |

## Behavior

### Renderizado
- Itera sobre `routeSequence.deliveryStops` (excluye bodega inicio/fin).
- Crea un `<Marker>` con `L.divIcon` en cada `stop.position`.
- El icono es un círculo con el número de secuencia (`stop.sequenceOrder`) y el color de la ruta.

### Estilos de marcador
```css
/* Círculo de 24px con borde blanco y número centrado */
background: <routeColor>
border: 2px solid white
box-shadow: 0 1px 3px rgba(0,0,0,0.3)
color: white
font-size: 11px
font-weight: bold
```

### Atenuación
- Cuando `opacity < 1.0`, todos los marcadores reciben `opacity` vía `pathOptions` en Leaflet.
- Aplica a todos los marcadores de la ruta si la ruta no está aislada.

### Interacción
- Al hacer clic en un marcador, se abre el `DeliveryPopup` (integrado como `<Popup>` hijo del `<Marker>`).
- El popup muestra los detalles del `stop.delivery` (si están disponibles).

## Edge Cases

| Caso | Comportamiento |
|------|---------------|
| `routeSequence` vacío o undefined | No renderiza marcadores |
| `visible = false` | No renderiza marcadores |
| `stop.delivery = null` (backend no expuso) | Marcador muestra número, popup muestra ID numérico (fallback RF8) |
| Más de 99 entregas | Número se muestra en dos dígitos; círculo se ajusta (mínimo 24px) |
| Marcadores superpuestos (< 10px) | No se aplica offset — se considera en Phase 9 como riesgo validado |
