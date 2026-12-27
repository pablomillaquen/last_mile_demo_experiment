# SPEC-009 — Validación H8 y evidencia

**Fecha**: 2026-12-27
**Alcance**: validación funcional CA1–CA12 sobre datos actuales + capturas H8.
**Estado**: evidencia generada y revisada; **SPEC-009 CERRADA (2026-12-27)**; desviaciones funcionales T026/T032 aceptadas y entregables posteriores T056/T057 registrados en `tasks.md` y `spec.md` §12.
**Datos usados (seleccionados por características, no por ID fijo)**:
- Evaluación vial: **id 13**, `distance_mode=vial`, 10 rutas (1–10), 30 entregas/ruta (300), 310 `route_legs`, 150 `deliveries` con detalle.
- Evaluación geodésica: **id 5**, `distance_mode=geodesic`, 10 rutas, 300 entregas, 310 `route_legs`, 150 `deliveries`.
- La BD actual tiene evaluaciones ids 2–13 (no existe el id 19 que cita `quickstart.md`).

## Capturas H8 generadas

Carpeta: `specs/009-route-sequence-interpretation/assets/captures/`

| Archivo | Tarea | Qué demuestra |
|---|---|---|
| `01-split-marcadores.png` | T047 | SplitView: mapa Geodésico (izq) y Vial (der) con marcadores numerados, flechas e iconos en ambos |
| `02-flechas-ruta-d.png` | T048 | Ruta D aislada en SplitView: flechas siguen línea recta en geodésico y geometría OSRM en vial |
| `03-ruta-aislada-panel.png` | T049 | Ruta D aislada (resto atenuado) + `RouteSequencePanel` abierto con 30 paradas ordenadas y distancia |
| `04-popup-entrega.png` | T050 | `DeliveryPopup` de la entrega 3 de Ruta D: orden (3 de 30), modo, cliente, dirección, tracking, comuna/ciudad y distancia acumulada (22.20 km) |
| `05-fallback-sin-routelegs.png` | T051 | Fallback sin `route_legs`/`deliveries` (interceptado solo en browser): sin marcadores/flechas/polilíneas, mapa base + bodega, `Comparativa`/`Vial` deshabilitados, panel con mensaje |

## Resultados CA1–CA12

| CA | Resultado | Evidencia medida |
|---|---|---|
| **CA1** Marcadores numerados con color de ruta | ✅ Cumple | 300 `.numbered-marker` en vial 13 (y 300 en geodésica 5); números 1–30, cada uno repetido 10 veces (10 rutas × 30 entregas); 8 colores de ruta |
| **CA2** Flechas direccionales en geodésico y vial | ✅ Cumple | Modo geodésico: 174 flechas; modo vial: 271 flechas (eval 13); evaluación 5 geodésica: 174 flechas; captura 02 muestra recta vs OSRM en Ruta D |
| **CA3** Icono bodega y última entrega distintos | ✅ Cumple | 1 `.warehouse-marker` (icono B azul, tooltip Bodega) y 10 `.last-delivery-marker` (icono rojo con `!`, tooltip Última entrega) en simple; en split 1 y 10 por mapa |
| **CA4** Panel de secuencia muestra orden correcto al aislar ruta | ✅ Cumple | Ruta D (route_id 4) aislada; panel: 30 paradas; primeras 3 coinciden con API: 1 Prof. Johathan Lebsack III (Av. Concón 3779, 20.92 km), 2 Kamille Collier (Av. Maroto 7302, 21.31 km), 3 Derrick Kshlerin MD (Av. Borgoño 1496, 22.20 km) |
| **CA5** Popup muestra orden, cliente, dirección, distancia acumulada | ✅ Cumple | Popup entrega 3 de Ruta D: “Entrega 3 de 30”, modo, “Derrick Kshlerin MD”, “Av. Borgoño 1496”, “RTAD-0003”, “Concón, Viña del Mar”, “Distancia acumulada: 22.20 km” |
| **CA6** Marcadores y flechas en ambos mapas de SplitView | ✅ Cumple | 2 mapas: cada uno 300 marcadores, 10 últimas entregas, 1 bodega; flechas 164 (geodésico) y 255 (vial) |
| **CA7** RoutePanel controla visibilidad de marcadores/flechas | ✅ Cumple | Desactivar una ruta: marcadores 300→270, últimas 10→9, polilíneas 10→9, flechas 271→258; reactivar restaura 300/10/10/271; “Deseleccionar todas”: todo a 0 |
| **CA8** Aislamiento atenúa rutas no seleccionadas (opacity 0.2) | ✅ Cumple | Ruta D aislada: marcadores opacidad 1 = 30 y 0.2 = 270; flechas opacidad 1 = 19 y 0.2 = 252 (simple); en split ambos mapas mantienen 30 activos / 270 atenuados |
| **CA9** Estado preservado al alternar simple ↔ split | ✅ Cumple | Aislar Ruta D en simple → Comparativa: sigue aislada (`Salir de aislamiento`, “Aislada”, panel con Ruta D, 30/270) → volver a simple: se preserva |
| **CA10** EXP-001 sin `route_legs`: solo marcadores sin error o mensaje claro | ✅ Corregido y revalidado | Fallback sin `route_legs`/`deliveries` (interceptado en browser, build de producción): 0 marcadores/flechas/polilíneas, 1 bodega, sin crash; `Comparativa` y `Vial` deshabilitados; RoutePanel lista rutas; panel de secuencia muestra **“Sin datos de secuencia disponibles para esta evaluación”** (corrección en `RouteSequencePanel.tsx`); captura 05 regenerada |
| **CA11** Render de 300 marcadores < 200 ms | ✅ Acreditado en producción | Build de producción (`next build` + `next start`, puerto 3100), Chrome 159, macOS 27.2.1, Apple M1, 8 GB RAM, Node 22.24, Next 14.2.18, viewport 1280×540 dpr 2, evaluación vial 13 (300 marcadores, 10 rutas). 10 corridas desde respuesta de `/api/evaluations/13` hasta 300 marcadores en DOM: 1ª en frío **558 ms**; 9 en caliente: min **93.5 ms**, mediana **112.1 ms**, máx **150.3 ms**; mediana de las 10 corridas **115.05 ms**; 9/10 corridas < 200 ms. Umbral no modificado |
| **CA12** Sin recarga de datos del backend al alternar modos | ✅ Cumple | Peticiones de `/api/evaluations/13` antes y después de alternar Geodésico/Vial/Simple/Comparativa: mismas entradas, sin nuevas peticiones (9 recursos totales, 2 de la API de evaluación) |

## Observaciones / estado tras correcciones y etapa documental (2026-12-27)

1. **CA11**: acreditado en build de producción con umbral intacto (ver tabla). La medición en
   dev (450–1518 ms) no se usa como criterio; se documenta como entorno de desarrollo.
   La 1ª corrida en frío de producción (558 ms) se reporta explícitamente; las 9 corridas
   en caliente están dentro de <200 ms (mediana 112.1 ms).
   Nota de método: la medición es desde la resolución de `fetch('/api/evaluations/13')`
   hasta que `document.querySelectorAll('.numbered-marker').length >= 300` en el DOM
   (sondeo `requestAnimationFrame`), en build de producción con `ignoreCache`.
2. **CA10**: corregido el estado vacío de `RouteSequencePanel` (sin datos de secuencia →
   “Sin datos de secuencia disponibles para esta evaluación”; con datos y sin ruta
   seleccionada → “Selecciona una ruta para ver su secuencia”). Revalidado en build de
   producción tras reconstruir: 0 marcadores/flechas/polilíneas, 1 bodega, `Comparativa`
   y `Vial` deshabilitados, sin crash; captura 05 actualizada.
3. **Warnings preexistentes (deuda separada, no corregidos por decisión de alcance)**:
   `Encountered two children with the same key` en `MapsSection` por
   `files.maps.routes` duplicados (`map_route_ruta-a..e.png`), y favicon 404. No son
   causados por los componentes de secuencia de SPEC-009; se dejan documentados para un
   cambio y pruebas propios.
4. **Quickstart actualizado**: selección de evaluaciones por características (ids 2–13;
   viales 8–13, geodésicas 4–5; no asumir #19), guía de fallback sin `route_legs`
   (interceptado), expectativas de flechas al alejar zoom (se espacian; M2/CA2 solo exige
   zoom ≥11), popup actual (sin “Distancia tramo”; CA5 cumple con acumulada), y medición
   CA11 en producción con entorno registrado.
5. **H018 → H023 resuelto (etapa 2, 2026-12-27)**: H023 registrado en
   `research/hallazgos.md`, `research/evidence-matrix.md` y `PI-018`; H018 permanece
   en SPEC-010 (OSRM snapping). Tareas T054/T055 actualizadas a H023.
6. **ESTADO (etapa 3, cierre 2026-12-27)**: **SPEC-009 CERRADA**. `spec.md`, `plan.md`,
   `AGENTS.md`, checklist, `tasks.md` y roadmap sincronizados sin contradicciones.
   Decisiones de cierre: **T026** (falta duración estimada en panel) y **T032** (falta
   distancia del tramo en popup) se aceptan como desviaciones funcionales no bloqueantes
   (CA4/CA5 validados), conservadas sin marcar como funcionalidades pendientes —no como
   requisitos cumplidos—; **T056** (`documento-tecnico-v3.md` mantiene alcance SPEC-008;
   SPEC-009 consolidado en PUB-003) y **T057** (portfolio de visual analytics enriquecida;
   PUB-004 existente es de asignación) se trasladan a trabajo posterior. Las cuatro
   tareas permanecen sin marcar.
