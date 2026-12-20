# Revisión técnica H1 — SPEC-011 (pre-H2)

**Fecha**: 2026-12-20
**Alcance**: revisión puntual solicitada tras H1, sin ejecutar H2 ni modificar el
algoritmo. Verificación de: definición de M-9, invariante de costo, prueba con
matrices viales, integridad de asignaciones y presupuesto de búsqueda.

**Resultado global**: correspondencia M-9 e invariante **confirmadas** (incluidas
matrices viales asimétricas); integridad de asignaciones **confirmada**;
presupuesto de búsqueda **limitación identificada** (ver §5).

## 1. Definición de M-9 y correspondencia con `TourCost::of()`

Cadena exacta del evaluador (`backend/app/Experimental/Evaluator/AssignmentEvaluator.php`):

1. `routeMetrics()` toma `tour_distance_km = $sequencedRoute['distance_km']`.
2. `timeMetrics()` suma `tour_distance_km` de todas las rutas no vacías →
   `M-9 = round(Σ_routes tour_distance_km, 4)`.
3. No hay otros componentes en M-9 (las penalizaciones M-6, la duración M-7/M-8 y
   M-10 son métricas separadas).
4. Todos los secuenciadores (BL-S, 2-opt, Or-opt) producen `distance_km` mediante
   `TourCost::of($distances, $tour)[0]`, que suma `distanceKm($tour[i], $tour[i+1])`
   sobre los arcos del tour (misma operación que el antiguo método privado de BL-S).

**Correspondencia**: `M-9(método) = round(Σ_rutas TourCost::of(tour_ruta).distancia, 4)`.

**Comprobación empírica (vial)**: para las 10 asignaciones congeladas, el M-9
recalculado con `TourCost` coincide con `AssignmentEvaluator::evaluate()` y con el
M-9 congelado del artefacto H0 (10/10 `frozenBL=OK`; sin diferencias > 1e-4). La
refactorización de H1 no alteró la definición de M-9.

## 2. Invariante de costo (matrices asimétricas)

Los secuenciadores parten del tour BL-S y solo aceptan movimientos con
`delta < -1e-9`:

- **2-opt** (reversión de segmento `i..j`): delta = cambio en arcos frontera
  `(i-1,i)` y `(j,j+1)` + cambio en arcos internos invertidos. El cambio interno
  se evalúa con prefijos de `d(t[k+1],t[k]) − d(t[k],t[k+1])`, válido para
  matrices dirigidas/asimétricas (recalculado tras cada movimiento).
- **Or-opt** (reubicación de segmento sin invertirlo): delta = remoción
  `(prev,first),(last,next) → (prev,next)` + inserción `(a,b) → (a,first),(last,b)`;
  los arcos internos del segmento no cambian de dirección. Válido para asimétricas.

**Verificación numérica** (matrices viales cacheadas, seeds 101/108/110, contra
`TourCost::of` real):

| Fórmula | Movimientos comprobados | Error absoluto máx. |
|---|---|---|
| delta 2-opt | 2,160 pares (i,j) | `1.67e-13` |
| delta Or-opt | 13,768 reubicaciones | `1.24e-13` |

**Prueba de la garantía**: solo se acepta una ruta si el delta exacto es negativo
(< −1e-9 ≫ error de coma flotante ~1e-13); cada ruta optimizada independientemente
tiene distancia ≤ su tour BL-S; M-9 es la suma de distancias de ruta redondeada a 4
decimales (el redondeo es monótono). Si se agota el presupuesto, se devuelve el
último tour aceptado, que sigue siendo ≤ BL-S. **La invariante M-9 ≤ BL-S se
sostiene para cualquier matriz, incluida la vial asimétrica.**

## 3. Prueba vial (sin ejecutar H2)

Existe una forma de comprobar la invariante con las matrices viales de H2 sin
ejecutar el experimento comparativo: `storage/app/experimental/projections` y
`matrix` contienen las 10 proyecciones/matrices viales cacheadas (seeds 101–110).
Se cargaron con `BatchRoadDistanceProvider` (solo lectura de caché) y se
secuenciaron las 10 asignaciones B3 congeladas (script ad-hoc, sin escribir en
`assignment_runs` ni en `reports/`):

- `problems = 0` en las 10 instancias; 2-opt y Or-opt: M-9 ≤ BL-S en todas, y
  **por ruta** `distance_km` optimizada ≤ BL-S.
- Suma `TourCost` = M-9 del evaluador; BL-S reproduce el M-9 congelado de H0.
- Tiempo de la verificación: 2.73 s.
- No se interpreta como resultado experimental de H2 (no genera evidencia
  comparativa ni veredicto).

## 4. Integridad de asignaciones

Los secuenciadores reciben `assignment` (route_id => delivery_ids) y solo
reordenan los índices de cada ruta; no crean/eliminan rutas ni mueven paquetes
entre vehículos. Verificado en `TourSequencerTest` y en la prueba vial: para cada
ruta, el conjunto (ordenado) de `idAt(tour)` coincide exactamente con los
`delivery_ids` asignados; los keys de ruta se preservan.

## 5. Presupuesto de búsqueda — limitación identificada

**Estado actual**: el motivo de terminación **no se puede identificar desde la
API**: `TwoOptSequencer`/`OrOptSequencer::sequence()` devuelven solo tour,
distancia y duración; los contadores de pasadas/evaluaciones y el motivo de salida
se descartan al retornar. El contrato `TourSequencer` no lo expone.

**Diagnóstico con réplica fiel** (misma lógica de bucles; validada contra los tours
reales del `OrOptSequencer` en 16 rutas de 4 seeds: 0 discrepancias), usando los
parámetros actuales (`max_passes=25`, `max_evaluations=250000`) y las 10 matrices
viales:

| Método | converged | max_passes | max_evaluaciones | total rutas |
|---|---|---|---|---|
| 2-opt | 40 | 0 | 0 | 40 |
| Or-opt | 9 | 2 | **29** | 40 |

**Impacto**: con el presupuesto actual, la mayoría de rutas de Or-opt terminan
por **agotamiento de `max_evaluations`**, no por convergencia local. Si H2 no
registra el motivo:
- el reporte no podría distinguir una solución local estable de una solución
  truncada por presupuesto;
- la comparación podría atribuir a "método Or-opt" un resultado que depende del
  límite de búsqueda (parámetro técnico, no del método);
- sería una limitación de validez de constructo/documentación.

**Propuesta mínima (pendiente de aprobación, no aplicada)**:
1. Exponer metadatos de búsqueda por ruta en el resultado (p. ej. `search`:
   `termination` ∈ `converged|max_passes|max_evaluations`, `passes`,
   `evaluations`) o un accesor `lastDiagnostics()`; no cambia tours ni métricas.
2. Decidir antes de H2 si se mantiene `max_evaluations=250000` (registrando
   terminación por presupuesto) o se aumenta (p. ej. para permitir convergencia de
   Or-opt); cualquier cambio debe re-congelarse en `config/experimental.php`
   antes de la corrida. Si se mantiene, H2 debe reportar terminación y no
   presentar el resultado como óptimo/local convergido.

## 6. Restricciones y evidencia

- No se ejecutó H2; no se escribió en `assignment_runs` ni en `storage/.../reports`.
- `baseline:verify`: 13 instancias idénticas; artefacto B3 intacto
  (`62fa256f…`); checksum BD B3 `ad080a6e84292b6495e98f7e5c979cc8` sin cambios.
- Tests existentes: 15 passed / 335 assertions (sin cambios en esta revisión).

## Archivos de la revisión

- `specs/011-route-ordering/h1-review.md` — este informe.
- `specs/011-route-ordering/h2-criterion.md` — propuesta de criterio H2.
- `backend/config/experimental.php` — clave `sequencer_selection` (propuesta).
- `specs/011-route-ordering/research.md` — referencia al criterio pre-registrado.
