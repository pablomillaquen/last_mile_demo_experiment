# Informe H2 — SPEC-011: Comparación completa de secuenciadores

**Fecha**: 2026-12-26 (corrida registrada 2026-12-27 01:01:33 UTC)
**Estado**: H2 COMPLETADO — evidencia generada (sin iniciar H3)
**Entrada**: asignaciones B3 congeladas de T004
(`backend/artifacts/assignments/b3_nearest_neighbor_vial.json`,
SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`,
`integrity.rows_sha256` `acaa73266e95ad72b63de4f285397011b27a91e75e200bc3e0bdcc95c2892e96`).
**Benchmark**: congelado `backend/artifacts/benchmark/benchmark.json`, SHA-256
`3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792`.
**Criterio**: `config('experimental.sequencer_selection')` / `h2-criterion.md`
v2 congelado 2026-12-26.

## 1. Ejecución

Comando: `php artisan experimental:sequence --mode=vial --show` (T013).

- 30 corridas persistidas en `sequencing_runs` (3 secuenciadores × 10
  instancias, seeds 101–110, modo vial): `BL-S`, `2-opt`, `Or-opt`.
- Parámetros congelados (sin cambios):
  - 2-opt: `seed=0`, `max_passes=25`, `max_evaluations=250000`.
  - Or-opt: `seed=0`, `segment_lengths=[1,2,3]`, `max_passes=25`,
    `max_evaluations=250000`.
- Matriz vial única por instancia (cachés de proyección/matriz de SPEC-010,
  sin recálculo); mismas instancias y condiciones para los 3 métodos.
- **Determinismo (T014)**: `php artisan experimental:sequence --verify-determinism`
  → `Determinismo OK: 30 corridas idénticas en dos ejecuciones (tours, métricas
  M-1..M-10 y diagnóstico; M-11 tiempo excluido)`.

## 2. Resultados agregados (10 instancias)

| Método | M-7 mean (mediana; sd) | M-8 mean (mediana; sd) | M-9 mean (mediana; sd) | M-11 mean s (mediana; máx; suma) |
|---|---:|---:|---:|---:|
| BL-S | 0.2742 (0.2953; 0.1374) | 0.925 (1; 0.1601) | 568.4463 (582.7833; 314.5945) | 0.0024 (0.0015; 0.005377; 0.023979) |
| 2-opt | 0.2662 (0.3011; 0.1435) | 0.925 (1; 0.1601) | 540.1576 (555.5857; 299.061) | 0.0146 (0.0105; 0.034977; 0.145955) |
| Or-opt | 0.2724 (0.3041; 0.1429) | 0.925 (1; 0.1601) | 540.1188 (556.9998; 299.776) | 0.0468 (0.0269; 0.128425; 0.468028) |

- **M-11 en H2** = tiempo de ejecución de `sequence()` por instancia (segundos);
  costo computacional del secuenciador.
- Tiempo total de la corrida H2 (runner, incluye carga de matrices cacheadas +
  3 métodos × 10 instancias): **1.2936 s** (`run_summary.elapsed_seconds`).
- Direcciones (heredadas SPEC-010): M-7 menor mejor, M-8 mayor mejor, M-9 menor
  mejor. M-11 informativa.

## 3. Mejora relativa vs BL-S y consistencia

| Método | I(M-7)% | Cons. M-7 | I(M-8)% | Cons. M-8 | I(M-9)% | Cons. M-9 |
|---|---:|---:|---:|---:|---:|---:|
| 2-opt | +2.93 | 0.70 (7/10) | 0.00 | 0.00 | +4.98 | 1.00 (10/10) |
| Or-opt | +0.65 | 0.40 (4/10) | 0.00 | 0.00 | +4.98 | 1.00 (10/10) |

Consistencia = fracción estricta mejor que BL-S por instancia (M-8 = 0 porque
ninguna instancia mejora estrictamente M-8; el guard usa la media).

## 4. Aplicación explícita del criterio v2 (congelado)

Regla: `I_m >= 10%` **y** consistencia `>= 70%` en al menos una de `{M-9, M-7}`
(métrica calificada); guard M-8: media ≥ BL-S; `required_qualifying_metrics = 1`.

| Método | M-9 ≥10%? | Cons. M-9 ≥70%? | M-7 ≥10%? | Cons. M-7 ≥70%? | Calificadas | Guard M-8 (media ≥ BL-S) | Pasa |
|---|---|---|---|---|---|---|---:|---|
| BL-S | — | — | — | — | — | — | baseline |
| 2-opt | no (4.98%) | sí (100%) | no (2.93%) | sí (70%) | `[]` | sí (0.925 ≥ 0.925; 10/10 no peores) | **no** |
| Or-opt | no (4.98%) | sí (100%) | no (0.65%) | no (40%) | `[]` | sí (0.925 ≥ 0.925; 10/10 no peores) | **no** |

**Veredicto mecánico** (`selection_summary`): `passing_methods = []`,
`selected_method = null`, `verdict = "h0_documented"`. **Ningún método cumple
el criterio pre-registrado; no se declara ganador.** Las mejoras descriptivas
en M-9 (~5%) no constituyen selección formal.

> Precisión del guard M-8: protege la **media**, no garantiza que ninguna
> instancia individual empeore. En este resultado, además, M-8 no empeoró en
> ninguna instancia (10/10 no peores para ambos métodos); aun así, la
> distribución por instancia se reporta abajo.

## 5. Diagnósticos de terminación y presupuestos

| Método | Presupuesto | Rutas | converged | max_passes | max_evaluations | Evaluaciones (total / media / máx) | Pasadas (total / media / máx) |
|---|---|---:|---:|---:|---:|---:|---:|
| 2-opt | max_passes 25; max_evaluations 250000; seed 0 | 40 | 40 | 0 | 0 | 588,480 / 14,712 / 46,500 | 123 / 3.08 / 6 |
| Or-opt | max_passes 25; max_evaluations 250000; segment_lengths [1,2,3]; seed 0 | 40 | 26 | 12 | 2 | 3,763,260 / 94,081.5 / 250,000 | 651 / 16.28 / 25 |

Or-opt no converge en 14/40 rutas (12 `max_passes`, 2 `max_evaluations`); sus
resultados deben interpretarse con esa condición de terminación. Detalle por
ruta en `search_diagnostics.by_instance` del reporte JSON (y en
`sequencing_runs.search`).

## 6. Resultados por instancia

### M-7

| Seed | BL-S | 2-opt | Or-opt |
|---:|---:|---:|---:|
| 101 | 0.04 | 0.04 | 0.04 |
| 102 | 0.2963 | 0.2919 | 0.3115 |
| 103 | 0.1735 | 0.117 | 0.1251 |
| 104 | 0.3574 | 0.3275 | 0.3314 |
| 105 | 0.5227 | 0.5208 | 0.5117 |
| 106 | 0.376 | 0.3979 | 0.4129 |
| 107 | 0.1251 | 0.1144 | 0.1239 |
| 108 | 0.3823 | 0.3733 | 0.394 |
| 109 | 0.2942 | 0.3102 | 0.2966 |
| 110 | 0.1747 | 0.1688 | 0.1772 |

### M-8

| Seed | BL-S | 2-opt | Or-opt |
|---:|---:|---:|---:|
| 101 | 1 | 1 | 1 |
| 102 | 1 | 1 | 1 |
| 103 | 1 | 1 | 1 |
| 104 | 1 | 1 | 1 |
| 105 | 1 | 1 | 1 |
| 106 | 1 | 1 | 1 |
| 107 | 1 | 1 | 1 |
| 108 | 0.5 | 0.5 | 0.5 |
| 109 | 0.75 | 0.75 | 0.75 |
| 110 | 1 | 1 | 1 |

### M-9

| Seed | BL-S | 2-opt | Or-opt |
|---:|---:|---:|---:|
| 101 | 35.9263 | 35.9261 | 35.9262 |
| 102 | 289.8931 | 282.5512 | 274.8209 |
| 103 | 281.8362 | 260.3714 | 256.6365 |
| 104 | 283.6366 | 264.9036 | 269.2586 |
| 105 | 586.2955 | 568.2117 | 562.7672 |
| 106 | 579.271 | 542.9597 | 551.2324 |
| 107 | 930.7322 | 882.6994 | 883.0999 |
| 108 | 945.3737 | 897.5573 | 882.7511 |
| 109 | 912.0413 | 865.6785 | 873.8281 |
| 110 | 839.4574 | 800.7168 | 810.8675 |

## 7. Integridad de las asignaciones originales

- 30/30 filas de `sequencing_runs` tienen `assignment_row_sha256` igual al
  `row_sha256` de la fila correspondiente del artefacto congelado (seeds
  101–110).
- 30/30 tienen `assignment_artifact_sha256 = 62fa256f...`.
- `assignment_runs` (BD histórica) sin cambios: checksum B3
  `ad080a6e84292b6495e98f7e5c979cc8` (idéntico a H0); 71 filas totales.
- Artefacto congelado intacto (SHA-256 sin cambios); `baseline:verify`: 13
  instancias OK.
- La asignación no se recalculó: cada corrida usó `row['assignment']` del
  artefacto congelado.

## 8. Artefactos y compatibilidad con SPEC-012 (D028/T029)

- **Reporte JSON**: `backend/storage/app/experimental/reports/sequencing_vial_20261227_010133.json`
  (SHA-256 `ae99b82dfde48846671cc9ce600a0a908b6a2033bc63aab911d938382afcaa5a`).
  Schema `SPEC-011 sequencing comparison report v1`, con:
  - `strategies`: `BL-S`, `2-opt`, `Or-opt` (aggregates + by_instance);
  - `selection_criterion`: config congelada;
  - `selection_verdict` + `selection_summary` (criterio aplicado mecánicamente);
  - `search_diagnostics` (totales + por instancia/ruta);
  - `traceability` (hashes artefacto/benchmark, `assignment_rows`, `tours_sha256`
    por método/seed);
  - `conditions`, `benchmark`, `experiment`, `projection_evidence`,
    `knowledge_debt`, `run_summary`.
- **Persistencia**: tabla `sequencing_runs` (30 filas; unique
  sequencer+seed+mode; incluye `metrics`, `search`, `tours_sha256`,
  `assignment_row_sha256`, `assignment_artifact_sha256`).
- **API SPEC-012** verificada:
  - `GET /api/experimental/reports` → 13 reportes (12 previos + nuevo);
    nuevo listado con `strategies_count=3`, `strategies=[BL-S, 2-opt, Or-opt]`;
  - `GET /api/experimental/reports/sequencing_vial_20261227_010133.json` →
    200, con campos extendidos (`search_diagnostics`, `traceability`,
    `selection_summary`, `sequencer_metadata`, `selection_verdict` detallado);
  - `GET .../raw` → 200;
  - reportes SPEC-010 sin cambios estructurales (mismas claves y 7 estrategias;
    `ComparisonReportResource` solo añade extensiones cuando existen).
- Verificación visual formal del reporte en frontend: pendiente H4/T030 (la
  vista existente puede renderizar `strategies`/`selection_verdict`; el JSON
  crudo está disponible para inspección).

## 9. Seguimiento de Knowledge Debt (contexto H2; estado formal en H3)

| KD | Estado actual | Evidencia H2 disponible | Siguiente paso |
|---|---|---|---|
| KD-001 (trade-off M-7 ↔ M-8/M-9) | Open | Medición de M-7/M-8/M-9 de 2-opt/Or-opt vs BL-S sobre B3 fija en 10 instancias; ningún método califica bajo el criterio v2 (mejoras medias M-9 ~4.98%, M-7 2.93%/0.65%); M-8 sin degradación en media ni por instancia | Evaluación formal de estado en H3 (T019) contra resultados; no declarar comprobado/refutado en H2 |
| KD-002 (acoplamiento estrategia–secuenciador) | Open | Aísla el efecto del secuenciador sobre una única asignación fija (B3) en 10 instancias; no evalúa ranking de asignaciones ni interacción | Reducción formal en H3; la etapa factorial asignación × secuenciador sigue condicional a los resultados de SPEC-011 |
| KD-003 (datos reales) | Open | No analizado — benchmark sintético congelado; fuera de alcance | Sin cambio |
| KD-004 (otro dominio/grafo OSRM) | Open | No analizado — dominio único Valparaíso; fuera de alcance | Sin cambio |

## 10. Desviaciones y observaciones

1. Sin desviaciones del plan H2 ni del criterio congelado.
2. `M-11` en H2 mide solo `sequence()` por instancia (no incluye carga de
   matrices/instancia, compartida por los métodos); el tiempo total de la
   corrida se informa aparte (1.2936 s).
3. Determinismo verificado sobre tours, M-1..M-10 y diagnóstico de búsqueda;
   M-11 (tiempo) excluido por definición (no determinista).
4. Reporte generado con `generated_at` 2026-12-27T01:01:33Z (UTC del contenedor);
   fecha de trabajo 2026-12-26.

**Siguiente paso**: revisión de H2 antes de iniciar H3 (T017–T023, análisis y
estado de KD).
