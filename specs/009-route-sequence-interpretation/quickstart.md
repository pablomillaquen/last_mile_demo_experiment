# Quickstart — Validación SPEC-009

## Prerequisitos

- Docker Compose ejecutándose (`docker compose up -d`)
- Backend migrado y seedeado (`docker compose exec backend php artisan migrate:fresh --seed`)
- Evaluación EXP-002 con datos viales (al menos una evaluación con `route_legs[].mode === 'vial'`)
- Evaluación EXP-001 sin datos viales (para probar fallback)
- Navegador con viewport ≥ 1024px para SplitView

## Setup

```bash
# 1. Verificar que el backend está corriendo
curl -s http://localhost:8000/api/evaluations | head -c 200

# 2. Verificar evaluación EXP-002 (vial) retorna route_legs con geometry
curl -s http://localhost:8000/api/evaluations/19 | python3 -c "
import sys,json
e = json.load(sys.stdin)
print('route_legs:', len(e.get('route_legs',[])))
print('deliveries:', len(e.get('deliveries',{})))
print('mode:', e.get('parameters',{}).get('distance_mode'))
"

# 3. Verificar EXP-001 (geodésico) no retorna route_legs
curl -s http://localhost:8000/api/evaluations/{EXP-001-ID} | python3 -c "
import sys,json
e = json.load(sys.stdin)
print('route_legs:', e.get('route_legs'))
print('deliveries:', e.get('deliveries', 'omitted'))
"

# 4. Verificar que el frontend compila
cd frontend && npm run build
```

## Escenarios de validación

### Escenario 1: Marcadores numerados (modo simple, geodésico)
1. Navegar a `/evaluations/19` (EXP-002, Eval #19, modo vial)
2. Asegurar modo "Geodésico" (RouteModeToggle)
3. Asegurar "Vista simple" (ViewModeToggle)
4. **Esperado**: Cada entrega muestra un marcador con número (1, 2, 3...) y el color de su ruta
   - Ruta A (azul #3b82f6): 30 marcadores numerados
   - Ruta D (naranja #f59e0b): 30 marcadores numerados
5. Verificar que el número coincide con la posición en route_legs (M3)

### Escenario 2: Marcadores numerados (modo vial)
1. En `/evaluations/19`, cambiar a modo "Vial"
2. **Esperado**: Los marcadores se recalculan — números coinciden (misma secuencia)
3. Las flechas (si se activan) siguen la geometría OSRM (curvas), no líneas rectas

### Escenario 3: Flechas direccionales
1. En `/evaluations/19`, modo vial, vista simple
2. Hacer zoom hasta nivel 12+
3. **Esperado**: Flechas direccionales visibles a lo largo de las polilíneas
   - Apuntan en dirección del recorrido (bodega → entrega 1 → ... → entrega N)
   - Ruta D: flechas siguen la curva de la bahía (geometría vial), no línea recta
4. Hacer zoom out a nivel 9
5. **Esperado**: Flechas desaparecen (evitan saturación visual)

### Escenario 4: Iconos de inicio y fin
1. En `/evaluations/19`, vista simple, modo geodésico
2. **Esperado**:
   - 🟢/🏠 icono en la bodega (centro de Valparaíso: -33.045, -71.62)
   - 🔴/🏁 icono en la última entrega de cada ruta
3. Verificar que el icono de fin coincide con `lastDeliveryId` derivado de route_legs

### Escenario 5: Panel de secuencia (aislamiento)
1. En `/evaluations/19`, vista simple o split
2. Hacer clic en el nombre de "Ruta D" en RoutePanel
3. **Esperado**:
   - Ruta D se aísla (opacity 1.0, demás rutas 0.2)
   - RouteSequencePanel aparece mostrando 30 paradas ordenadas
   - Cada parada: número, nombre cliente, dirección, distancia acumulada
4. Hacer clic en "Salir de aislamiento" en el panel
5. **Esperado**: Panel se cierra, todas las rutas vuelven a opacidad normal

### Escenario 6: Popup de entrega
1. En `/evaluations/19`, vista simple
2. Hacer clic en el marcador #3 de Ruta A
3. **Esperado**: Popup muestra:
   - "Entrega 3 de 30"
   - "Cliente: [nombre del destinatario]"
   - "Dirección: [dirección]"
   - "Distancia acumulada: [X.X] km"
   - "Distancia tramo: [X.X] km"
   - "Modo: Geodésico" o "Vial (OSRM)"
4. Hacer clic en otro marcador
5. **Esperado**: El popup anterior se cierra, el nuevo se abre

### Escenario 7: SplitView con marcadores
1. En `/evaluations/19`, activar "Comparativa" (Vista split)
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
4. **Esperado**: Ruta D sigue aislada, RouteSequencePanel sigue visible (CA10)
5. Cambiar a "Comparativa"
6. **Esperado**: Estado preservado (CA10)
7. Cambiar geodésico → vial en modo simple
8. **Esperado**: Marcadores y flechas se recalculan, aislamiento preservado

### Escenario 9: Compatibilidad EXP-001 (sin route_legs)
1. Navegar a una evaluación EXP-001 (geodésico, sin route_legs)
2. **Esperado**:
   - Botón "Comparativa" está deshabilitado (CA10)
   - Vista simple funciona (polilínea geodésica)
   - No se muestran marcadores numerados (no hay secuencia) (CA10)
   - RoutePanel puede mostrar rutas pero el panel de secuencia muestra "Sin datos de secuencia"
   - No hay errores en consola

### Escenario 10: Ruta única
1. Cargar evaluación con una sola ruta
2. **Esperado**: Marcadores 1 a N visibles para esa ruta (CA9)
3. Flechas direccionales funcionan (CA2)
4. Icono 🔴 en la última entrega

### Escenario 11: Todas las rutas desactivadas
1. En cualquier evaluación con datos, hacer clic en "Deseleccionar todas"
2. **Esperado**: No hay marcadores, flechas ni iconos visibles. Solo tile layer + bodega
3. RouteSequencePanel muestra "Selecciona una ruta"

### Escenario 12: Rendimiento
1. Cargar evaluación con 300 entregas (10 rutas, 30 cada una)
2. **Esperado**: Todos los marcadores + flechas renderizados en < 200 ms (M1, CA11)
3. Alternar simple ↔ split: sin degradación (CA12)

## Validación de métricas

| Métrica | Cómo validar |
|---------|-------------|
| M1: Tiempo de render de marcadores | `console.time` en MapView al renderizar StopMarkers (objetivo: <200ms, CA11) |
| M2: Legibilidad de flechas | Verificación visual a zoom ≥ 11 (CA2) |
| M3: Consistencia de números | Comparar números en geodésico vs vial (deben ser idénticos, CA1) |
| M4: Cobertura de secuencia | Contar marcadores: 30 entregas → 30 marcadores (100%, CA1) |
| M5: Estado preservado | Alternar simple↔split con ruta aislada y verificar (CA10) |

## Checklist de aceptación final

- [ ] CA1: Marcadores numerados con color de ruta en cada entrega
- [ ] CA2: Flechas direccionales en modo geodésico y vial
- [ ] CA3: Icono 🟢 bodega y 🟒 última entrega distintos
- [ ] CA4: Panel de secuencia muestra orden correcto al aislar ruta
- [ ] CA5: Popup muestra orden, cliente, dirección, distancia acumulada
- [ ] CA6: Marcadores y flechas en ambos mapas de SplitView
- [ ] CA7: RoutePanel controla visibilidad de marcadores
- [ ] CA8: Aislamiento atenúa marcadores y flechas de rutas no seleccionadas
- [ ] CA9: Estado preservado al alternar simple ↔ split
- [ ] CA10: EXP-001 sin error (fallback)
- [ ] CA11: Renderizado completo en < 200ms (300 entregas)
- [ ] CA12: No se recargan datos del backend al alternar modos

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
- H017: `research/hallazgos.md`
- D018: `research/decisiones.md`
- PI-018: `research/preguntas-investigacion.md`
- BUG-004: `research/bugs.md`
