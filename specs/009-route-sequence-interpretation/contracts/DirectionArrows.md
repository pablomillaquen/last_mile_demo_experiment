# Contract: DirectionArrows

**File**: `frontend/src/components/DirectionArrows.tsx`
**Status**: New component (SPEC-009 H2)
**Depends on**: `MapView.tsx`, `PolylineData`

## Props

| Prop | Type | Required | Default | Description |
|------|------|----------|---------|-------------|
| positions | `[number, number][]` | Sí | — | Coordenadas de la polilínea |
| color | `string` | Sí | — | Color de las flechas (coincide con la ruta) |
| visible | `boolean` | Sí | `true` | Si las flechas deben renderizarse |
| opacity | `number` | No | `0.85` | Opacidad de las flechas |
| zoom | `number` | No | — | Nivel de zoom actual (para ajuste de frecuencia) |

## Behavior

### Generación de flechas
- Distribuye flechas a intervalos regulares a lo largo de `positions`.
- El intervalo varía según `zoom`:
  - zoom 8–10: cada 500 m
  - zoom 11–14: cada 200 m
  - zoom ≥15: cada 100 m

### Renderizado
- Usa `L.divIcon` con rotación CSS (`transform: rotate(angle)`) para cada flecha.
- El icono es un triángulo apuntando hacia adelante (►).
- Cada flecha se posiciona en el punto medio del segmento correspondiente.

### Dirección
- La dirección se calcula como el ángulo del segmento `positions[i] → positions[i+1]`.
- La flecha siempre apunta en la dirección del recorrido (forward along the polyline).

### Atenuación
- Cuando `opacity < 1.0`, las flechas reciben `opacity` vía `pathOptions`.

## Edge Cases

| Caso | Comportamiento |
|------|---------------|
| `positions.length < 2` | No renderiza flechas |
| `visible = false` | No renderiza flechas |
| Geometría vial densa (22,177 puntos) | Submuestrear: calcular flechas cada 200 m, no por cada segmento. Limitar a 8–12 flechas por ruta. |
| Zoom bajo (< 8) | No renderiza flechas (solo polilínea) para evitar saturación visual |
| `zoom` undefined | Usa intervalo de 200 m por defecto |
