# Contract: DeliveryPopup

**File**: `frontend/src/components/DeliveryPopup.tsx`
**Status**: New component (SPEC-009 H5)
**Depends on**: `StopMarkers.tsx`

## Props

| Prop | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| stop | `RouteStop` | Sí | — | Datos de la parada seleccionada |
| routeMode | `'geodesic' \| 'vial'` | Sí | `'geodesic'` | Modo de distancia activo |
| deliveries | `DeliveriesMap \| undefined` | No | — | Mapa de detalles de entregas (opcional) |

## Behavior

### Contenido del popup
El popup se renderiza como hijo de un `<Marker>` (Leaflet Popup):

```
┌─────────────────────────────┐
│ Entrega 6 de 18             │   ← número de orden (stop.sequenceOrder / total)
├─────────────────────────────┤
│ Cliente: Ferretería Central │   ← deliveries[stop.deliveryId].recipient_name
│ Dirección: Av. Argentina... │   ← deliveries[stop.deliveryId].delivery_address
├─────────────────────────────┤
│ Distancia acumulada: 17.3 km│   ← stop.distanceFromStart
│ Distancia tramo: 3.2 km     │   ← stop.distanceToNext
│ Duración estimada: 8 min    │   ← stop.durationToNext
│ Modo: Vial (OSRM)           │   ← routeMode (geodésico/vial)
└─────────────────────────────┘
```

### Fallback (sin deliveries del backend)
Cuando `deliveries` es `undefined` o `stop.delivery` es `null`:

```
┌─────────────────────────────┐
│ Entrega #6                  │   ← stop.sequenceOrder (sin "de N")
├─────────────────────────────┤
│ ID: 42                      │   ← stop.deliveryId
├─────────────────────────────┤
│ Distancia acumulada: 17.3 km│
│ Distancia tramo: 3.2 km     │
│ Modo: Geodésico             │
└─────────────────────────────┘
```

### Cierre
- El popup se cierra al hacer clic en otro marcador (Leaflet gestiona esto).
- Tiene un botón `closeButton` (✕) en la esquina superior derecha.

## Edge Cases

| Caso | Comportamiento |
|------|---------------|
| `stop.delivery = null` | Muestra solo ID numérico (RF8) |
| `durationToNext = null` | Oculta la línea "Duración estimada" |
| `distanceToNext = null` | Oculta la línea "Distancia tramo" |
| Ventana pequeña | Popup se adapta ( maxWidth: 240px) |
| Múltiples popups abiertos | Leaflet cierra el anterior automáticamente |
