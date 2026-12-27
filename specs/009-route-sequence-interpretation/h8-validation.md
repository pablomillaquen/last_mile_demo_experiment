# SPEC-009 — Validación H8 y evidencia (etapa 1)

**Fecha**: 2026-12-27
**Alcance**: validación funcional CA1–CA12 sobre datos actuales + capturas H8.
**Estado**: evidencia generada; **SPEC-009 NO cerrada todavía** (hay brechas a resolver).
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
| **CA10** EXP-001 sin `route_legs`: solo marcadores sin error o mensaje claro | ⚠️ Parcial | Fallback sin `route_legs`/`deliveries` (interceptado en browser): 0 marcadores/flechas/polilíneas, 1 bodega, sin crash; `Comparativa` y `Vial` deshabilitados; RoutePanel lista rutas. **El panel de secuencia muestra “Selecciona una ruta” en lugar de un mensaje explícito “Sin datos de secuencia”** (quickstart esperaba este último) |
| **CA11** Render de 300 marcadores < 200 ms | ❌ No acreditado | Medición en frontend dev (Next dev): desde respuesta de `/api/evaluations/13` hasta 300 marcadores en DOM = **450 ms** (primer sondeo) / **1518 ms** (requestAnimationFrame); objetivo <200 ms no se cumple en el entorno actual. No existe instrumentación `console.time` en MapView |
| **CA12** Sin recarga de datos del backend al alternar modos | ✅ Cumple | Peticiones de `/api/evaluations/13` antes y después de alternar Geodésico/Vial/Simple/Comparativa: mismas entradas, sin nuevas peticiones (9 recursos totales, 2 de la API de evaluación) |

## Observaciones / brechas detectadas (antes de cerrar)

1. **CA11 es una brecha funcional pendiente**: no se acreditó <200 ms; requiere optimizar el render (p. ej. evitar re-render de 300 marcadores + 271 flechas) o definir/medir en build de producción; no cerrar sin decisión.
2. **Warnings de consola preexistentes en la página de evaluación**: React reporta `Encountered two children with the same key` para `evaluations/.../map_route_ruta-a..e.png` porque `files.maps.routes` trae duplicados y `MapsSection` usa `path` como key. No es causado por los componentes de SPEC-009, pero aparece durante la validación (y el favicon devuelve 404). Conviene corregirlo/documentarlo antes de declarar consola limpia.
3. **Desviaciones menores respecto a `quickstart.md`** (no en CA de spec):
   - IDs de evaluación `#19` no existen; usar las evaluaciones 2–13 actuales (viales 8–13, geodésicas 4–5).
   - Escenario 3 paso 5: al alejar 3 niveles el zoom, las flechas no desaparecen del todo (quedan 20); solo se reducen/espacian.
   - Popup muestra “Geodésico/Vial” (no “Vial (OSRM)”) y no muestra “Distancia tramo” (sí distancia acumulada, que es lo exigido por CA5).
4. **H018 sigue referido a SPEC-009 en tareas/PI-018**, pero H018 pertenece a SPEC-010 (OSRM snapping); pendiente resolución documental (H023) en etapa 2.
5. **ESTADO**: capturas ya en `assets/captures/`; la validación H8 queda documentada en este archivo. No se marcaron tareas ni se cambió `Status` a CERRADA; pendiente revisión de las brechas anteriores y luego etapa 2 (resolución documental/checklist/H023).
