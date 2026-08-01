# Contract: StartEndIcons

**File**: `frontend/src/components/StartEndIcons.tsx`
**Status**: New component (SPEC-009 H3)
**Depends on**: `MapView.tsx`, `RouteSequenceData`

## Props

| Prop | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| startPosition | `[number, number]` | Sí | — | Posición de la bodega (inicio) |
| endPosition | `[number, number]` | Sí | — | Posición de la última entrega (fin) |
| startColor | `string` | No | `'#2563eb'` | Color del icono de inicio |
| endColor | `string` | No | `'#ef4444'` | Color del icono de fin |
| visible | `boolean` | Sí | `true` | Si los iconos deben renderizarse |
| opacity | `number` | No | `1.0` | Opacidad de los iconos (atenuación en aislamiento) |

## Behavior

### Icono de inicio (bodega)
- Reutiliza el `warehouseIcon` existente de `MapView` (círculo azul con "B").
- Se muestra en `startPosition` (posición de la bodega).
- Es consistente: aparece en ambos mapas del SplitView.

### Icono de fin (última entrega)
- Icono distintivo: círculo rojo (🔴) con "Fin" o 🏁.
- Se muestra en `endPosition` (posición de la última entrega).
- El color del borde coincide con el color de la ruta.

### Atenuación
- Cuando `opacity < 1.0`, ambos iconos reciben `opacity`.
- El icono de inicio (bodega) atenúa junto con los demás marcadores.

## Edge Cases

| Caso | Comportamiento |
|------|---------------|
| `routeSequence` sin deliveryStops | No se muestra icono de fin; solo icono de inicio (bodega) |
| Ruta única | Iconos de inicio y fin en posiciones correctas |
| `visible = false` | No renderiza iconos |
| Múltiples rutas (SplitView) | Cada ruta muestra sus propios iconos de inicio/fin |
