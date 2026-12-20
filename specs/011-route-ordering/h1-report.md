# Informe H1 — SPEC-011: Contrato de secuenciador optimizado

**Fecha**: 2026-12-20
**Estado**: H1 COMPLETADO — implementación y verificación (sin iniciar H2)
**Entrada**: asignaciones B3 congeladas en H0 (`backend/artifacts/assignments/b3_nearest_neighbor_vial.json`,
SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`)

## Resumen

| Tarea | Resultado | Evidencia |
|-------|-----------|-----------|
| T005 — Contrato `TourSequencer` | ✅ OK | `backend/app/Experimental/Contracts/TourSequencer.php` (misma firma `sequence(Instance, DistanceMatrix, array $assignment): array`) |
| T006 — `NeutralTourSequencer` como BL-S | ✅ OK | Implementa `TourSequencer`; runner y evaluador tipan `TourSequencer` (verificado por reflexión en test) |
| T007 — `TwoOptSequencer` | ✅ OK | `backend/app/Experimental/Sequencer/Optimized/TwoOptSequencer.php` — 2-opt local determinista, evaluaciones acotadas, seed explícita `0` |
| T008 — `OrOptSequencer` | ✅ OK | `backend/app/Experimental/Sequencer/Optimized/OrOptSequencer.php` — Or-opt determinista (segmentos de longitud 1–3), evaluaciones acotadas, seed explícita `0` |
| T009 — Registry con metadata | ✅ OK | `SequencerRegistry`: nombre, método, determinismo y parámetros efectivos (`BL-S`, `2-opt`, `Or-opt`) |
| T010 — Config activa | ✅ OK | `config/experimental.php`: `sequencer = BL-S` por defecto; `sequencers.{name}.params`; binding de `TourSequencer` al activo |
| T011 — Determinismo (CA-4) | ✅ OK | `TourSequencerTest`: dos ejecuciones por método → resultado idéntico (`assertSame`) sobre asignación B3 congelada seed 101 |
| T012 — Invariante de costo | ✅ OK | `TourSequencerTest`: M-9 de 2-opt y Or-opt ≤ M-9 de BL-S en las **10 instancias congeladas** (matriz geodésica) |

## Decisiones técnicas

1. **Punto de partida común**: `TwoOptSequencer` y `OrOptSequencer` parten del tour de BL-S
   (nearest-neighbor) y solo aceptan movimientos con mejora estricta (`delta < -1e-9`).
   Garantiza por construcción que M-9 nunca empeora respecto de BL-S.
2. **Delta exacto para matrices asimétricas**: 2-opt calcula el delta interno de inversión
   mediante prefijos de `d(t[k+1],t[k]) - d(t[k],t[k+1])` (recalculado tras cada movimiento);
   Or-opt calcula delta de remoción + inserción. No se asume simetría (las matrices viales
   OSRM pueden ser ligeramente asimétricas).
3. **Determinismo sin aleatoriedad**: orden de búsqueda fijo, first-improvement, desempate por
   índices; `seed = 0` explícita en la metadata (D002) aunque los métodos no usan RNG.
4. **Cotización compartida**: `TourCost::of()` reemplaza el cálculo privado de BL-S para que
   distancia y duración de todos los métodos se midan con la misma definición (CA-1).
5. **Contrato y DI**: `TourSequencer` es el contrato; `NeutralTourSequencer` (BL-S) es la
   implementación por defecto. `AssignmentRunner` y `AssignmentEvaluator` dependen de la
   interfaz. `AppServiceProvider` bindea `TourSequencer` al secuenciador activo según
   `config('experimental.sequencer')`; `SequencerRegistry::make($name)` permite selección
   por corrida (base para el comando de H2/T013).
6. **Sin cambios a la asignación**: los secuenciadores solo reciben `assignment` y devuelven
   el orden por ruta; no reasignan paquetes ni leen/recalculan B3.

### Parámetros pre-registrados en `config/experimental.php`

| Secuenciador | Parámetros |
|---|---|
| `BL-S` | `[]` |
| `2-opt` | `seed: 0`, `max_passes: 25`, `max_evaluations: 250000` |
| `Or-opt` | `seed: 0`, `segment_lengths: [1,2,3]`, `max_passes: 25`, `max_evaluations: 250000` |

## Pruebas ejecutadas

```text
$ php artisan test --filter=TourSequencerTest
Tests:    3 passed (158 assertions)   Duration: 1.65s
```

- `test_registry_exposes_bl_s_2opt_oropt_and_default_sequencer_is_bl_s`
- `test_sequencers_are_deterministic_and_preserve_frozen_b3_assignment`
- `test_2opt_and_oropt_do_not_worsen_m9_against_bl_s_on_frozen_assignments`

```text
$ php artisan test
Tests:    15 passed (335 assertions)   Duration: 11.64s
```

- `baseline:verify`: 13 instancias idénticas (benchmark congelado intacto, CA-2).
- Smoke de DI del runner: `experimental:run --strategy=BL-T --seed=101 --mode=vial` →
  corrida existente omitida, 0 corridas nuevas (no se modificó la BD).
- Checksum B3 (assignment_runs) post-H1 = `ad080a6e84292b6495e98f7e5c979cc8` (idéntico a H0);
  71 filas totales; artefacto congelado sin cambios.
- La verificación de H1 usó matrices geodésicas sobre las asignaciones congeladas (rápida y
  determinista, sin invocar OSRM). La comparación experimental vial (matrices cacheadas) es H2
  y no se ejecutó.

## Archivos creados / modificados

**Creados**:
- `backend/app/Experimental/Contracts/TourSequencer.php`
- `backend/app/Experimental/Sequencer/TourCost.php`
- `backend/app/Experimental/Sequencer/SequencerRegistry.php`
- `backend/app/Experimental/Sequencer/Optimized/TwoOptSequencer.php`
- `backend/app/Experimental/Sequencer/Optimized/OrOptSequencer.php`
- `backend/tests/Feature/TourSequencerTest.php`
- `specs/011-route-ordering/h1-report.md`

**Modificados**:
- `backend/app/Experimental/Sequencer/NeutralTourSequencer.php` — implementa `TourSequencer` (BL-S), usa `TourCost`
- `backend/app/Experimental/Runner/AssignmentRunner.php` — depende de `TourSequencer`
- `backend/app/Experimental/Evaluator/AssignmentEvaluator.php` — depende de `TourSequencer`
- `backend/app/Providers/AppServiceProvider.php` — binding `TourSequencer` → secuenciador activo
- `backend/config/experimental.php` — `sequencer` y `sequencers`
- `specs/011-route-ordering/tasks.md` — T005–T012 marcadas `[x]`

## Desviaciones / observaciones

1. Sin desviaciones respecto de la planificación de H1.
2. **H2 no iniciado**: no se ejecutó la corrida comparativa vial ni se generó reporte; la
   compatibilidad con SPEC-012 (D028) corresponde a T029/T030 (H2/H4). El formato de reporte
   previsto reutiliza el schema de comparación de SPEC-010 consumible por
   `/api/experimental/reports`.
3. La verificación de T012 usó las 10 instancias congeladas en modo geodésico como prueba
   rápida de la propiedad de no empeoramiento; no sustituye la medición experimental de H2.
4. No se añadió el criterio de selección pre-registrado para secuenciadores; se fijará antes
   de la corrida comparativa en H2 (patrón CA-11/CA-12 de SPEC-010).

**Siguiente paso**: revisión de H1 antes de autorizar H2 (comparación completa + reporte).
