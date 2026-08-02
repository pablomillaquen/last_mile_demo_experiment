# Registro de Bugs

*Bug tracking del proyecto. Cada bug documenta una desviación del comportamiento esperado, su impacto y la solución implementada.*

---

## BUG-001

**Título**: Exp001 modificado por procesos de SPEC-006

**Estado**: RESUELTO

**Fecha detección**: 2026-06-21

### Descripción

Durante la implementación de SPEC-006, el comando `experiments:sync` sobrescribió el contenido histórico del Experimento 001:

- `experiment.json`: redujo `evaluation_ids` de [2,3,4,5,6,7] a [1,3]
- `baseline_evaluation_id` cambió de 2 a 1
- Violó el principio de inmutabilidad de evidencia experimental

### Causa raíz

El comando `experiments:sync` hace un upsert incondicional: lee `experiment.json` del filesystem y escribe el contenido en la base de datos. No existía protección para experimentos históricos. Cualquier modificación del JSON (accidental o intencional) se refleja automáticamente en la BD, perdiendo la referencia original.

### Comportamiento esperado

Exp001 debe ser inmutable. Una vez creado, ningún proceso del sistema debe poder modificar sus metadatos (evaluation_ids, baseline_evaluation_id). Los cambios de SPEC-006 deben producir nuevos artefactos (Exp002) sin alterar evidencia previamente publicada.

### Síntomas detectados

1. `experiment.json` de Exp001 contenía evaluation_ids [1,3] en lugar de [2,3,4,5,6,7]
2. `report.md` de Exp001 no se modificó, pero quedó inconsistente con `experiment.json`
3. La BD registraba evaluation_ids incorrectos tras ejecutar `experiments:sync`

### Solución aplicada

1. **Restauración**: `git checkout HEAD -- experiments/001-baseline-comparison/experiment.json`
2. **Prevención**: Se agregó campo `immutable` al JSON de experimentos (commit XXX)
3. **Protección en código**: `SyncExperiments.php` ahora detecta `immutable: true` y salta el update si el registro ya existe en BD
4. **Exp001 marcado como inmutable**: `"immutable": true` en `experiment.json`

### Archivos afectados

- `experiments/001-baseline-comparison/experiment.json` — modificado accidentalmente, restaurado
- `backend/app/Console/Commands/SyncExperiments.php` — añadida lógica immutable
- `backend/app/Models/Experiment.php` — sin cambios (soporta evaluation_ids como array)

### Verificación

```bash
$ docker compose exec backend php artisan experiments:sync
Created: 0, Updated: 1, Deleted: 0, Warnings: 1
  Warning: Experiment '001-baseline-comparison' is immutable — skipping update
```

Exp001 queda con evaluation_ids [2,3,4,5,6,7] y baseline_evaluation_id 2, preservando su valor histórico.

---

## BUG-002

**Título**: Visualización del mapa sigue usando segmentos geodésicos en modo vial

**Estado**: RESUELTO (SPEC-007)

**Prioridad**: ALTA

**Fecha detección**: 2026-06-21

**Fecha cierre**: 2026-06-21

### Descripción

El frontend renderiza las rutas en el mapa usando únicamente coordenadas de paquetes unidas con líneas rectas (geodésicas). Incluso cuando la evaluación se ejecuta en modo vial, el mapa no muestra las rutas reales sobre la red de calles.

### Impacto

1. **Evidencia visual inexistente**: No hay forma de verificar visualmente que OSRM está funcionando
2. **Portafolio incompleto**: La diferencia entre geodesia y red vial no es visible para el usuario
3. **Documentación técnica**: Los mapas generados en reportes/evaluaciones no reflejan el modo vial
4. **H007–H010**: Los hallazgos de SPEC-006 dependen de métricas, pero no tienen respaldo visual

### Síntomas

- El mapa en la UI dibuja líneas rectas entre paquetes (código: Leaflet polyline con coordinates de packages)
- El endpoint de evaluaciones retorna `route_metrics` con distancias viales correctas, pero no entrega `route_geometry` ni `geojson`
- Los mapas de evaluación (`output_path/map_overview.png`) también se generan con segmentos geodésicos

### Causa raíz

SPEC-006 implementó la integración OSRM solo a nivel de cálculo de distancias (backend consume `/route` de OSRM para obtener distancia y duración, descartando la geometría). No se almacena ni expone la geometría vial vía API, y el frontend nunca la solicita.

### Requerimientos

1. El backend debe obtener la geometría de la ruta desde OSRM (`/route` retorna `geometry` en formato polyline o GeoJSON)
2. La geometría debe almacenarse o estar disponible vía API
3. El frontend debe dibujar la geometría vial usando Leaflet
4. El mapa de evaluación (reporte) debe incluir ambas geometrías (geodésica como baseline, vial como capa)

### Código relevante

- Frontend: `frontend/app/components/` (buscar Leaflet polyline, coordinates)
- API: `backend/app/Services/DistanceService.php` (llamada OSRM, ver si parsea geometry)
- Evaluación: `backend/app/Services/` (generación de mapas, ver qué geometría usa)

### Dependencias

Requiere cambios en:
- Backend (exponer geometría OSRM)
- Frontend (renderizar geometría vial)
- Generación de reportes (mapas con overlay vial)

### Solución aplicada (SPEC-006A)

1. **Backend** (`OsrmClient`): `overview=full&geometries=geojson` — OSRM devuelve geometría GeoJSON completa
2. **Backend** (`MeasurementService`): nuevo método `buildRouteLegs()` genera 155 legs (5 rutas, ~30 legs/ruta, 22,177 pts totales) con geometría vial OSRM
3. **Backend** (`EvaluationController`): expone `route_legs` en POST y GET `/api/evaluations/{id}`
4. **Frontend** (`MapView`): modo vial renderiza polilíneas desde `route_legs.geometry` agrupadas por `route_id`
5. **Fallback RF10**: si no hay `route_legs`, renderiza geodésico sin error

### Validación

- ✅ API retorna 155 route_legs para evaluación vial (Eval #19)
- ✅ Primera leg con 826 puntos de geometría OSRM
- ✅ CA3 consistencia: 0.000% diferencia entre route_legs sum y estimated_route_distance_km
- ✅ MapView renderiza geometría vial correctamente
- ✅ Fallback a geodésico para evaluaciones históricas (sin route_legs)

### Verificación final

---

## BUG-004

**Título**: MapRendererService genera mapas PNG con líneas rectas (geodésicas) incluso en evaluaciones viales

**Estado**: ABIERTO (no bloquea SPEC-008)

**Prioridad**: BAJA

**Fecha detección**: 2026-06-23

### Descripción

`MapRendererService::drawPolylines()` (L200–218) dibuja conexiones entre entregas usando `imageline()` con coordenadas `latitude/longitude`, generando siempre líneas rectas independientemente del `distance_mode` de la evaluación. Las imágenes PNG estáticas (`map_overview.png`, `map_route_*.png`, `map_anomalies.png`) no reflejan la geometría vial OSRM aunque esta exista en `route_legs`.

### Impacto

1. Las capturas PNG generadas durante evaluaciones viales muestran trayectorias geodésicas (rectas), no las rutas reales sobre calles.
2. Esto fue documentado originalmente como limitación conocida en BUG-002 (L89, L144–148), pero nunca se corrigió para el renderizado PNG.
3. El mapa interactivo Leaflet sí renderiza geometría vial correctamente (vía `route_legs.geometry`).

### Causa raíz

`MapRendererService` fue implementado antes de que existiera el concepto de `route_legs` con geometría vial. Usa `Route` → `routePackages` → coordinates para dibujar polilíneas con segmentos rectos entre puntos de entrega. No lee `route_legs.geometry` y no tiene lógica condicional por `distance_mode`.

### Código relevante

- `backend/app/Services/MapRendererService.php` L200–218 (`drawPolylines`)
- `backend/app/Services/MapRendererService.php` L60–64 (`renderRouteMap`, mismo patrón)
- `backend/app/Services/MeasurementService.php` L112–137 (llamadas a MapRendererService)

### Comportamiento esperado

- Si la evaluación tiene `distance_mode: vial` y `route_legs` con `geometry`, los mapas PNG deberían dibujar la geometría vial.
- Si no hay `route_legs` (evaluaciones históricas), fallback a geodésico (líneas rectas).

### Dependencias

- El fix requeriría pasar `route_legs` a `MapRendererService` y modificar `drawPolylines` para usar `geometry` cuando esté disponible.
- Alternativamente, generar las imágenes PNG desde el frontend (captura de Leaflet) sería un enfoque radicalmente distinto.

### Nota

Este bug no bloquea SPEC-008. El instrumento visual interactivo (SplitView, RoutePanel, aislamiento) funciona correctamente usando Leaflet. Las imágenes PNG estáticas son un artefacto secundario que puede corregirse en una iteración posterior.

✅ **Validación visual completada 2026-06-21**:
- Capturas de pantalla en modo geodésico y vial (Eval #19, 150 entregas, 5 rutas)
- Toggle Geodésico ↔ Vial funciona sin recarga de página
- Polylines geodésicos (líneas rectas entre paquetes) visibles en modo geodésico
- Polylines viales (geometría OSRM con 22,177 puntos) visibles en modo vial
- Diferencia visual clara entre ambos modos en todas las rutas
- Ruta D (factor 2.00× vial) muestra desvío más pronunciado — consistente con bahía de Valparaíso
- Fallback RF10 verificado: históricos sin route_legs renderizan geodésico sin error
- CA3 consistency 0.000% previamente validado
- 9/9 quickstart escenarios PASS

**Limitaciones documentadas** (no son bugs, son candidatos SPEC-008):
- No existe comparación simultánea geodésico/vial en una misma vista
- No existe filtrado de rutas individuales para reducir solapamiento
- No existe toggle por ruta individual

---

## BUG-003

**Título**: Falta selector visual de modo de distancia (geodésico / vial)

**Estado**: RESUELTO (SPEC-007)

**Prioridad**: MEDIA

**Fecha detección**: 2026-06-21

**Fecha cierre**: 2026-06-21

### Descripción

No existe un control en la UI que permita alternar entre visualización geodésica y vial para comparar ambas métricas directamente en el mapa.

### Comportamiento esperado

El usuario debe poder seleccionar entre:
- **Geodésico (Baseline)**: líneas rectas entre paquetes
- **Red vial OSRM**: rutas sobre calles reales

El cambio debe afectar:
- Mapa principal de rutas
- Mapas de evaluación (reportes)
- Activos generados por experimentos

### Impacto

Sin este selector, la comparación experimental no es visible para el usuario final, limitando el valor del portafolio.

### Dependencias

- BUG-002 (geometría vial disponible)

### Solución aplicada (SPEC-006A)

1. Nuevo componente `RouteModeToggle` con botones "Geodésico" / "Vial"
2. `vialAvailable` prop deshabilita "Vial" cuando no hay route_legs
3. Modo manejado como estado React puro — sin recarga de API al alternar
4. Integrado en:
   - `/map` (página principal con última evaluación)
   - `/evaluations/[id]` (detalle de evaluación, debajo de tarjetas de métricas)

### Validación

- ✅ Toggle visible y funcional en ambas páginas
- ✅ Cambio instantáneo sin llamadas de red (CA6)
- ✅ 5 cambios consecutivos sin errores (CA2)
- ✅ Vial deshabilitado si no hay route_legs (RF10)
- ✅ Fallback message visible cuando vial no disponible

### Verificación final

✅ **Validación visual completada 2026-06-21**:
- RouteModeToggle visible y funcional en `/map` y `/evaluations/[id]`
- Cambio instantáneo entre modos sin recarga de API (CA6)
- 5 cambios consecutivos sin errores (CA2)
- `vialAvailable` deshabilita "Vial" en evaluaciones históricas sin route_legs (RF10)
- Fallback message "Rutas viales no disponibles" visible cuando vial no está disponible
- Toggle presente debajo de tarjetas de métricas en página de detalle

---

## BUG-005

**Título**: `BatchRoadDistanceProvider::fetchWithFallback` solo completaba los bloques diagonales de la matriz vial, dejando todos los pares inter-bloque en 0.0 km / duración null

**Estado**: CERRADO (2026-08-01)

**Prioridad**: CRÍTICA (corrompía todas las métricas viales M-7/M-8/M-9 del benchmark)

**Fecha detección**: 2026-08-01

### Descripción

El troceo por bloques de la petición OSRM `table` iteraba solo sobre un índice `start` y calculaba `sources = destinations = range(0, blockSize-1)`, cubriendo únicamente los sub-bloques diagonales de la matriz. Para una instancia de 151 puntos con bloque de 100, los pares con `i < 100, j >= 100` (y el simétrico) quedaban en **0.0 km** con duración **null**, ya que `$distances` se inicializaba con ceros y nunca se escribían esas celdas. Medición: instancia seed 102 (cobertura limpia, proyección media 74 m) arrojaba 10,200/22,650 pares con duración null y 10,216 pares a distancia ≈ 0.

### Impacto

- El secuenciador neutro (nearest-neighbor) aprovechaba los arcos inter-bloque "gratis" (0 km), distorsionando el tour y M-9.
- Las duraciones por ruta quedaban null (basta un arco sin duración), anulando M-7/M-8 (CV sobre un único valor = 0).
- **Todas las corridas viales previas a la corrección son inválidas** (las 70 del grid vial y los reportes comparativos viales generados antes de 2026-08-01 14:05).

### Solución aplicada

1. Doble iteración `sources × destinations` sobre bloques de 100 para cubrir **todas** las celdas de la matriz (bloques diagonales y cruzados).
2. Verificación: seed 102 → nullDur = 0, pares inter-bloque poblados (depósito→punto 100 = 10.59 km, 15.8 min).
3. Caché de matrices viales limpiado (`storage/app/experimental/matrix/*.json`) para descartar matrices corruptas.
4. El grid vial completo se re-ejecuta con la corrección.

### Validación

- ✅ Matriz vial completa para seed 102: 0 pares con duración null (antes 10,200).
- ✅ Pares inter-bloque poblados con distancias/duraciones OSRM coherentes.
- ✅ Suite de tests (139 aserciones) pasa con el provider corregido.

---

## BUG-006

**Título**: `ComparisonReporter::selectionVerdict` trataba todas las métricas operacionales como "menor es mejor", invirtiendo la dirección de M-8 (factibilidad, mayor es mejor) y evaluando la consistencia sobre métricas no reclamadas

**Estado**: CERRADO (2026-08-01)

**Prioridad**: ALTA (veredicto del criterio de selección CA-12 incorrecto)

**Fecha detección**: 2026-08-01

### Descripción

El veredicto calculaba la mejora como `(base - mean) / base` para M-7, M-8 y M-9 por igual, y el mejor baseline como `min()` de las medias. Como M-8 (proporción de rutas factibles) es "mayor es mejor", una estrategia con factibilidad claramente superior a la baseline (p. ej. B3 0.925 vs BL-T 0.70) se reportaba con mejora negativa (-54%). Además, la consistencia global usaba `min(consistency)` sobre las TRES métricas operacionales, incluidas aquellas donde la estrategia no reclamaba mejora, haciendo imposible pasar el criterio cuando cualquier métrica regresaba.

### Solución aplicada

1. `METRIC_DIRECTION` por métrica: M-7 lower, M-8 higher, M-9 lower.
2. Mejor baseline respeta la dirección (`isBetter`).
3. Mejora con signo correcto por dirección (`improvement`).
4. Consistencia global evaluada solo sobre las métricas reclamadas (`claimed`), per spec §Criterio de Selección ("la ventaja debe mantenerse en la mayoría de las instancias").
5. Tests de regresión: `RoadDistanceProviderRegressionTest` (completitud de matriz vial) y `ComparisonVerdictDirectionTest` (dirección M-8 + consistencia sobre métricas reclamadas).

### Validación

- ✅ Grid vial re-ejecutado con provider corregido (70 corridas, deterministas).
- ✅ Reporte `comparison_vial_20260801_140448.json` con veredicto direccionalmente correcto.
- ✅ Suite completa: 12 tests (177 aserciones) en verde.

---

## BUG-007

**Título**: La suite de tests ejecutaba `RefreshDatabase` contra la base de datos principal (pgsql) porque las `<env>` de `phpunit.xml` eran ignoradas por variables de entorno del contenedor

**Estado**: CERRADO (2026-08-01)

**Prioridad**: CRÍTICA (destruía el benchmark congelado, los runs y todos los datos del frontend)

**Fecha detección**: 2026-08-01

### Descripción

Aunque `phpunit.xml` declara `DB_CONNECTION=sqlite` y `DB_DATABASE=:memory:`, los tests se ejecutaban contra **pgsql (lastmile)**: el contenedor Docker exporta `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_DATABASE=lastmile`, `DB_USERNAME=lastmile`, `DB_PASSWORD=lastmile` y `APP_ENV=local` como variables de entorno reales, y PHPUnit 11 solo sobreescribe variables ya definidas cuando el elemento `<env>` lleva `force="true"` (`PhpHandler::handleEnvVariables`: `if ($force || getenv($name) === false)`). Sin `force`, `RefreshDatabase` corría `migrate` (drop + recrear esquema) sobre postgres, borrando `benchmark_instances`, `assignment_runs`, `packages`, `routes`, `evaluations`, `settings` y `experiments`. Además, Dotenv lee `$_SERVER` antes que `$_ENV` (`ServerConstAdapter` es el primer adapter por defecto en `RepositoryBuilder::DEFAULT_ADAPTERS`), y PHPUnit `<env>` no toca `$_SERVER`; por ello `<env force="true">` solo no bastaba.

### Impacto

- `benchmark_instances` y `assignment_runs` eliminados (el benchmark congelado dejó de existir transitoriamente).
- Todos los datos del frontend (paquetes, rutas, evaluaciones, settings, experimentos) eliminados — pérdida de datos reportada por el usuario.
- El error es silencioso: los tests pasan; la destrucción solo se descubre después.

### Solución aplicada

1. `phpunit.xml`: `force="true"` en `<env>` de `APP_ENV` y todas las vars `DB_*`, más entradas `<server>` equivalentes (PHPUnit sobreescribe `$_SERVER` siempre en `handleServerVariables`), garantizando que los tests corran contra sqlite `:memory:` pase lo que pase en el entorno.
2. `tests/TestCase.php`: guard de preservación (D024) que aborta cualquier test si `config('database.default') !== 'sqlite'`.
3. `baseline:export` / `baseline:verify` / `baseline:restore`: el benchmark se serializa a `artifacts/benchmark/benchmark.json` + `.sha256` y se restaura desde ahí (ya no depende de la BD).

### Validación

- ✅ Suite completa: 12 tests (177 aserciones) en verde.
- ✅ Tras la suite, `config('database.default') = sqlite` y la BD principal quedó intacta (benchmark=13, packages=150, evals=12, exp=2, settings=3).
- ✅ `baseline:export` (13 instancias) + `baseline:verify` (SHA-256 e instancias idénticas) + `baseline:restore --force` OK.
- ✅ Grid vial re-ejecutado (70 runs) → reporte `comparison_vial_20260801_154453.json` con veredicto idéntico al reporte válido previo (solo difiere M-11, que no forma parte de CA-12).

## BUG-008

**Título**: Las evaluaciones históricas aparecían "incompletas" (sin rutas) tras el restore del benchmark congelado

**Estado**: CERRADO (2026-08-01)

**Prioridad**: ALTA (impactaba el análisis de todas las evaluaciones del frontend)

**Fecha detección**: 2026-08-01

### Descripción

Las evaluaciones 2–13 mostraban "evaluación incompleta, sin rutas": `EvaluationController::show`/`file` resuelven `output_path` contra `Storage::disk('local')` cuya raíz es `storage/app/private`, pero el valor guardado en BD era `experiments/exp001/artifacts/eval-N` (rutas que apuntaban a un destino inexistente; los archivos reales viven en `evaluations/<timestamp>`).

### Solución aplicada

1. Se corrigió `output_path` de las evaluaciones 2–13 vía tinker (UPDATE a `evaluations/<timestamp>` según `experiments/import-mapping.json`).
2. `EvaluationController::show` ahora reconstruye `route_legs` de forma determinista desde `deliveries_flat` (que preserva la secuencia por ruta: ids 1–30) mediante `reconstructRouteLegs()` (geodésica, haversine).
3. Para la evaluación 2 (formato más antiguo con `map_files` pero sin clave `files`) se agrega un tercer fallback que construye `files` desde `map_files`.
4. Fix de SSR en el frontend: `mapMarkers.ts` importaba leaflet (`window`) y la página `[id]` lo importaba en SSR → 500. Se extrajo `buildRouteSequence` puro a `frontend/src/lib/routeSequence.ts` (sin leaflet).

### Validación

- ✅ Verificado en navegador: evaluación 5 completa (10 polylines, 485 marcadores).
- ✅ Suite 12 tests (177 aserciones) en verde; BD intacta.

## BUG-009

**Título**: El modo vial no estaba disponible en los mapas (toggle Vial y vista Comparativa deshabilitados)

**Estado**: CERRADO (2026-08-01)

**Prioridad**: ALTA (bloqueaba comparar geodésico vs vial en las evaluaciones Exp002)

**Fecha detección**: 2026-08-01

### Descripción

En las evaluaciones Exp002 (ids 8–13, `distance_mode=vial`) el toggle Vial y la vista Comparativa aparecían deshabilitados. Los JSON históricos de esas evaluaciones no contienen `route_legs`, por lo que el fallback geodésico de BUG-008 reconstruía siempre legs `mode=geodesic` y el frontend (que habilita el modo vial solo si `routeLegs.some(leg => leg.mode === 'vial')`) lo ocultaba.

### Solución aplicada

1. `reconstructVialRouteLegs()` en `EvaluationController::show`: usa `DistanceService` en modo vial (OSRM) para reconstruir legs viales desde `deliveries_flat`, con caché en disco `experimental/evaluation_legs/eval_{id}_vial.json`.
2. Legs viales pre-generados y cacheados para las evaluaciones 8–13 (310 legs cada una, `mode=vial`, geometría ~800 pts/leg).

### Validación

- ✅ Verificado en navegador: evaluación 13 con toggle Vial y Comparativa habilitados; vista Comparativa muestra dos mapas (Geodésico + Vial) lado a lado; página general `/map` (eval 13 por max id) también renderiza vial.
- ✅ Suite 12 tests (177 aserciones) en verde.
