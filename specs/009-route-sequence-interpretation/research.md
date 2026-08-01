# Research — SPEC-009: Interpretación de la Secuencia Operacional

## Estado: Consolidado

## 1. Decisiones Técnicas

### 1. Marcadores numerados con `L.divIcon`

**Decisión**: Usar `L.divIcon` con HTML inline para renderizar marcadores numerados
que heredan el color de la ruta.

**Rationale**:
- `L.divIcon` permite renderizar HTML/CSS directamente sobre el mapa, sin necesidad de
  imágenes externas.
- El color del círculo se deriva de `routeColorById[routeId]`.
- El número se centra usando flexbox.

**Alternativas consideradas**:
- *Canvas markers*: requeriría librería adicional (`leaflet.canvas-markers`). Rechazado por
  complejidad innecesaria.
- *SVG externo*: requeriría assets estáticos y no se adapta dinámicamente al color de ruta.
  Rechazado.

**Código de referencia**:
```typescript
function createNumberedIcon(color: string, number: number) {
  return L.divIcon({
    className: 'numbered-marker',
    html: `<div style="background:${color};width:24px;height:24px;border-radius:50%;
                   border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,0.4);
                   display:flex;align-items:center;justify-content:center;
                   color:white;font-size:11px;font-weight:bold;">${number}</div>`,
    iconSize: [24, 24],
    iconAnchor: [12, 12],
    popupAnchor: [0, -14],
  });
}
```

### 2. Flechas direccionales con `L.PolylineDecorator`

**Decisión**: Usar el patrón de "arrowhead" en canvas/Leaflet mediante `L.divIcon` en
puntos calculados a lo largo de la polilínea, **o** `leaflet-arrow-drag` / `leaflet-geodesic`
si están disponibles. Fallback: divIcons con rotación.

**Rationale**:
- `L.divIcon` con `transform: rotate()` permite flechas simples sin dependencias.
- La frecuencia se ajusta al zoom para evitar sobrecarga visual.
- Funciona tanto en modo geodésico (posiciones simples) como vial (geometry OSRM).

**Alternativas consideradas**:
- *Leaflet.PolylineDecorator*: plugin externo, requiere instalación npm. Evaluado pero
  rechazado por `Complexity: Incremental` (D017).
- *SVG overlay*: complejo de sincronizar con movimiento del mapa.

### 3. Iconos de inicio/fin

**Decisión**: Reutilizar el `warehouseIcon` existente de `MapView` (🏠 estilo `B`) para el
inicio, y crear un nuevo `lastDeliveryIcon` (🔴) para la última entrega.

**Rationale**:
- El `warehouseIcon` ya existe en `MapView.tsx:38-44`. Reutilizarlo mantiene consistencia.
- La última entrega se identifica como `stops[deliveryStops.length - 1]`.

### 4. Backend: `deliveries` como campo opcional

**Decisión**: Agregar `deliveries` al `EvaluationResource` como un mapa
`[deliveryId → DeliveryDetails]`. El lookup se realiza con un solo query `WHERE IN` a la
tabla `packages`.

**Rationale**:
- Un solo query `WHERE IN` para resolver todos los delivery IDs de una evaluación es
  eficiente (<10ms para 300 entregas).
- El campo es opcional: si no hay packages en DB (caso raro), se omite sin error.
- No requiere migraciones ni cambios en el schema de DB.

**Alternativas consideradas**:
- *Resolver en frontend via `/api/packages/{id}`*: requiere N llamadas HTTP. Rechazado por
  RNF1 (rendimiento).
- *Incluir en `route_legs` durante `buildRouteLegs`*: modificaría el formato de
  `evaluation.json` histórico. Rechazado por D009/D017 (inmutabilidad).

### 5. Estado compartido en page.tsx

**Decisión**: `selectedRoute: number | null` se mantiene en `evaluations/[id]/page.tsx`,
igual que `visibleRoutes` e `isolatedRoute` (heredado de SPEC-008).

**Rationale**:
- CA10 exige preservación de estado al alternar simple ↔ split.
- El estado del page component es el ancestro común de MapView y SplitMapView.
- RouteSequencePanel también se renderiza desde el page component (como hermano de
  RoutePanel), recibiendo `selectedRoute` y callbacks como props.

### 6. No usar animaciones

**Decisión**: No implementar animación de recorrido ni reproducción temporal.

**Rationale**:
- El usuario explicitamente lo excluye en el alcance.
- Las animaciones añaden complejidad de sincronización con SplitView.
- El objetivo es interpretación estática, no demostración dinámica.

### 7. Distinción de flechas por modo

**Decisión**: Las flechas se generan a partir de las mismas posiciones que las polilíneas
del modo activo. En modo geodésico, las flechas siguen líneas rectas entre deliveries.
En modo vial, las flechas siguen la geometría OSRM (curvas reales de calles).

**Rationale**:
- La geometría de las flechas debe coincidir visualmente con la polilínea que guía al
  vehículo.

---

## 2. Unknowns resueltos

| Unknown | Resolución |
|---------|-----------|
| ¿Cómo derivar la secuencia de entregas? | De la posición de los legs en el array (ya ordenados por `sequence` en el backend) |
| ¿Necesitamos datos del paquete para los popups? | Sí. Se agrega `deliveries` al EvaluationResource (campo opcional) |
| ¿Las flechas degradan el rendimiento? | No, si se usan `divIcon` y se limita la frecuencia a zoom ≥ 11 |
| ¿Funciona en SplitView? | Sí, cada MapView interna genera sus propios marcadores y flechas |
| ¿El estado se preserva al alternar modo? | Sí, todo el estado vive en page.tsx (CA10) |

---

## 3. Riesgos validados

### Riesgo: Marcadores se solapan en zonas densas

**Impacto**: Alto — en rutas con cluster_radius < 0.5 km, los marcadores numerados
pueden superponerse y volverse ilegibles.

**Mitigación**:
- Aplicar offset radial a los marcadores cuando la distancia entre dos stops es < 30px
  a nivel de pantalla.
- A zoom bajo (< 11), ocultar marcadores numéricos y mostrar solo la polilínea + flechas.
- Alternativa: usar `leaflet.markercluster` si está disponible (verificar dependencias).

**Validación**: Probar con Ruta A (radio 0.3 km, 30 entregas agrupadas) en Valparaíso.

### Riesgo: Flechas en geometrías viales complejas (22,177 puntos)

**Impacto**: Medio — calcular flechas a lo largo de geometrías densas puede ser costoso.

**Mitigación**:
- Submuestrear la geometría: calcular flechas cada N puntos, no en cada segmento.
- Usar `requestAnimationFrame` para diferir el renderizado si hay > 15 rutas visibles.
- Limitar flechas a 8–12 por ruta (máximo visual sin saturación).

### Riesgo: Inconsistencia de números entre modo simple y split

**Impacto**: Bajo — si el orden de deliveries difiere entre modos, el analista se confunde.

**Mitigación**:
- La secuencia se deriva de `route_legs` (mismo para ambos modos). Ver data-model.md §1.
- Verificación visual: los números deben ser idénticos en geodésico y vial (M3).

### Riesgo: EXP-001 no tiene route_legs

**Impacto**: Bajo — no hay secuencia para derivar marcadores.

**Mitigación**:
- Si `route_legs` está vacío, `RouteSequenceData` está vacío. No se renderizan marcadores
  (CA10). RoutePanel muestra las rutas pero el panel de secuencia está vacío.
- El RouteModeToggle y ViewModeToggle ya manejan este caso (SPEC-007/SPEC-008).

### Riesgo: `deliveries` no disponible en API

**Impacto**: Medio — los popups no muestran nombre ni dirección.

**Mitigación**:
- RF8: fallback a mostrar solo `deliveryId` numérico en el popup.
- Mensaje en el popup: "Detalles no disponibles (evaluation histórica)".

---

## 4. Decisión D019 — Desviación del enfoque experimental de D018

**Contexto**: D018 estableció que futuras mejoras de visualización deberían formularse como
intervenciones experimentales competidoras. SPEC-009 implementa marcadores numerados, flechas
y panel de secuencia como una sola solución, no como variantes a comparar.

**Razón**:
1. **H017 validó el problema de forma directa**: el observador identificó explícitamente la
   falta de dirección como la principal limitación. No es una hipótesis a investigar.
2. **Las soluciones son patrón cartográfico universal**: marcadores numerados y flechas
   direccionales son convenciones en Google Maps, Apple Maps, Waze, Sygic, y sistemas
   GPS industriales. No plantean incertidumbre sobre si "funcionan".
3. **La evolución del producto requiere avance pragmático**: la fase experimental de
   SPEC-008 (D015, D016) alcanzó su propósito metodológico. Convertir cada mejora visual
   en un experimento comparativo frenaría la productividad del proyecto.
4. **La combinación es complementaria, no competitiva**: los marcadores numerados, flechas
   e iconos de inicio/fin trabajan juntos, no son alternativas. Un experimento comparativo
   no tendría sentido.

**Impacto**:
- SPEC-009 no ejecuta un protocolo experimental (no M4, no HYP-009-01/02).
- La validación es funcional y de usabilidad (CA1–CA12), no estadística.
- Las publicaciones derivadas (documento-tecnico-v3, PUB-003) presentarán estas
  visualizaciones como **mejora aplicada**, no como **intervención experimental no validada**.
- D018 sigue vigente para futuras mejoras que sí planteen incertidumbre real sobre el
  enfoque (ej: animación vs narrativa textual para secuencia temporal).

---

## 5. Relación con PI-018

**PI-018**: "¿Qué representación visual comunica eficazmente la secuencia operacional y
dirección de una ruta, manteniendo carga cognitiva aceptable?"

SPEC-009 aborda PI-018 con una **respuesta aplicada**, no una respuesta abierta:

- **Sí** comunica la secuencia: marcadores numerados (1, 2, 3...).
- **Sí** comunica la dirección: flechas direccionales sobre polilíneas.
- **Sí** mantiene carga cognitiva aceptable: los elementos son estáticos, no animados;
  el panel de secuencia es colapsable; el aislamiento reduce interferencias (H015).

**Estado de PI-018**: **Respondida parcialmente** (no experimentalmente, sino
implementacionalmente). La respuesta es: "marcadores numerados + flechas direccionales +
panel de secuencia colapsable", validada por observación directa durante uso del sistema
(H017) y alineada con patrones cartográficos establecidos.

> **Nota**: La respuesta completa (¿es la *mejor* representación?) queda abierta para
> futuros estudios comparativos. SPEC-009 aplica una solución de alta confianza, no la
> prueba exhaustivamente.

---

## 6. Conexión con el pipeline de publicaciones

| Artefacto | Cómo SPEC-009 lo alimenta |
|-----------|--------------------------|
| documento-tecnico-v3 | Nueva sección "8. Interpretación de la secuencia operacional" — cómo los marcadores numerados y flechas permiten inspeccionar el recorrido |
| PUB-003-visual-comparison | Capturas comparativas SplitView con marcadores numerados — el analista ve simultáneamente secuencia geodésica y vial |
| PUB-004-portfolio | Demostración de cómo la interfaz de mapa permite comprender operaciones logísticas complejas con un solo vistazo |

### Evidencia esperada

SPEC-009 producirá:

- Captura 1: SplitView con marcadores numerados (geodésico izq, vial der) — secuencia visible.
- Captura 2: Flechas direccionales sobre Ruta D (distorsión crítica 2.00×) — dirección real
  vs línea recta.
- Captura 3: Ruta aislada con panel de secuencia colapsable.
- Captura 4: Popup de entrega con detalles completos.
- Captura 5: EXP-001 sin marcadores (fallback) — compatibilidad.

---

## 7. Conclusiones

SPEC-009 representa la evolución natural de la narrativa del proyecto:

```
SPEC-003   Simular    →  Asignación manual, motor de evaluación
SPEC-006   Modelar    →  Red vial real (OSRM), geometría vial
SPEC-008   Comparar   →  SplitView, RoutePanel, aislamiento
SPEC-009   Comprender →  Marcadores numerados, flechas, panel de secuencia
```

La mejora es **exclusivamente visual y de interfaz**. No introduce nuevos algoritmos,
modelos de datos ni métricas. El único cambio backend (campo `deliveries` opcional)
enriquece la respuesta API sin alterar datos históricos.

El riesgo técnico es bajo: todos los componentes (divIcons, polyline rendering, estado
compartido) ya están implementados en SPEC-007/SPEC-008. SPEC-009 extiende patrones
establecidos, no introduce tecnologías nuevas.
