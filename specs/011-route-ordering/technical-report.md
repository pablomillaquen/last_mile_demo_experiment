# Technical Report — SPEC-011: Ordenamiento intra-ruta (VRP) sobre la estrategia elegida

**Estado**: CERRADA (2026-12-26)
**Hipótesis**: HYP-011-01
**Veredicto**: H0 documentada — ningún secuenciador supera el criterio pre-registrado v2 (D029); sin selección formal.
**Evidencia H2**: `storage/app/experimental/reports/sequencing_vial_20261227_010133.json`
(SHA-256 `ae99b82dfde48846671cc9ce600a0a908b6a2033bc63aab911d938382afcaa5a`).
**Informes de hito**: `h0-report.md`, `h1-report.md`, `h1-review.md`, `h2-criterion.md`, `h2-report.md`, `h3-report.md`.

## 1. Resumen ejecutivo

SPEC-011 investigó el efecto del **ordenamiento intra-ruta** manteniendo fija la asignación
de paquetes de B3-NearestNeighbor (congelada en H0), sobre el benchmark vial congelado de
Gran Valparaíso (10 instancias de comparación, seeds 101–110). Se compararon tres
secuenciadores: **BL-S** (baseline neutro, nearest-neighbor), **2-opt** y **Or-opt**, con
presupuestos de búsqueda congelados (`max_passes=25`, `max_evaluations=250000`).

Resultados principales (30 corridas, modo vial):

- **M-9**: 2-opt y Or-opt reducen la distancia total ~**4.98%** de forma consistente en
  10/10 instancias (media 540.16 / 540.12 km vs 568.45 km de BL-S), pero **no alcanzan el
  umbral pre-registrado de 10%**.
- **M-7**: mejora pequeña: 2-opt +2.93% (consistencia 7/10), Or-opt +0.65% (4/10); ninguno
  alcanza 10%. El trade-off M-7 ↔ M-8/M-9 no se elimina.
- **M-8**: sin degradación (media 0.925 igual a BL-S; 10/10 instancias no peores).
- **Criterio v2**: `qualifying_metrics=[]` para ambos métodos → `passes=false`,
  `verdict=h0_documented`. **No se selecciona secuenciador ni se declara ganador.**
- **2-opt vs Or-opt (descriptivo, no selección)**: M-9 agregado casi idéntico; 2-opt tiene
  mejor M-7, menor costo (M-11 medio 0.0146 s vs 0.0468 s; BL-S 0.0024 s) y convergencia
  completa (40/40 rutas vs 26/40 de Or-opt; 12 `max_passes`, 2 `max_evaluations`).

**Conclusión de investigación**: el ordenamiento intra-ruta reduce distancia (~5%) sin
degradar factibilidad, pero no lo suficiente para justificar formalmente el reemplazo del
baseline bajo el criterio establecido. No se integra a producción. HYP-011-01 no se confirma
(H0); no se afirma equivalencia estadística entre métodos.

## 2. Problema y pregunta de investigación

SPEC-010 mostró que ninguna estrategia de asignación supera CA-12 porque todas empeoran M-7;
el secuenciador neutro (nearest-neighbor) no optimiza el recorrido y su suboptimalidad se
filtra al balance temporal. SPEC-011 ataca la siguiente variable: **el orden de visita
intra-ruta**, manteniendo constante la asignación.

**Pregunta**: con la asignación de paquetes fija (B3 congelada), ¿un método de ordenamiento
intra-ruta reduce el costo vial (M-9) y/o mejora el balance de tiempo (M-7) sin degradar la
factibilidad (M-8) respecto del baseline neutro BL-S?

## 3. Hipótesis y criterio pre-registrado

**HYP-011-01**: manteniendo fija la asignación B3, reemplazar el secuenciador neutro por un
método de optimización intra-ruta reduce M-9 y mejora M-7 sin degradar M-8.
**H1**: la mejora media sobre BL-S supera el umbral práctico pre-registrado en M-9 y/o M-7
con consistencia ≥70% de instancias. **H0**: BL-S no es demostrablemente peor en este dominio.

**Criterio v2 congelado el 2026-12-26 (`config('experimental.sequencer_selection')`, D029)**:

- Baseline **BL-S**. **M-9** primaria y **M-7** secundaria evaluadas siempre; **M-8** guard
  de no degradación de la media; **M-11** informativa.
- Una métrica califica si `I_m >= 10%` **y** consistencia `>= 70%` (≥7/10 instancias
  estrictamente mejor). Se requiere ≥1 métrica calificada.
- Guard M-8: `mean_M8(candidato) >= mean_M8(BL-S)`.
- Desempate si ambos pasan: mayor `I_M9`, luego `I_M7`; empate persistente → no se fuerza
  ganador.
- Umbral y consistencia se evalúan sobre fracciones sin redondear; redondeo solo de
  presentación. Direcciones M-7 lower, M-8 higher, M-9 lower idénticas a SPEC-010.

## 4. Metodología / diseño experimental

- **Variable independiente**: secuenciador intra-ruta (BL-S, 2-opt, Or-opt).
- **Variables dependientes**: M-7 (balance tiempo, CV), M-8 (factibilidad), M-9 (costo vial
  del tour), M-10 (compacidad, medoid), M-11 (tiempo de cómputo de `sequence()`).
- **Controladas**: benchmark congelado (10 instancias, seeds 101–110), asignación B3
  congelada (`backend/artifacts/assignments/b3_nearest_neighbor_vial.json`), matriz vial
  única por instancia (cachés de proyección/matriz), flota 4, dominio Valparaíso, modo
  vial, parámetros de búsqueda.
- **Entrada exclusiva**: asignaciones B3 congeladas de H0; no se recalcula ni modifica la
  asignación (verificado: 30/30 `assignment_row_sha256` coinciden con el artefacto).
- **Métodos**: BL-S (nearest-neighbor, sin búsqueda), 2-opt local determinista, Or-opt
  determinista (segmentos 1–3); ambos parten del tour BL-S y solo aceptan mejoras estrictas
  de distancia (`delta < -1e-9`, delta exacto en matrices viales asimétricas).
- **Presupuestos congelados**: 2-opt y Or-opt `seed=0`, `max_passes=25`,
  `max_evaluations=250000`; Or-opt `segment_lengths=[1,2,3]`. No se ajustaron tras ver
  resultados.
- **Diagnóstico de terminación por ruta**: `search: {termination, passes, evaluations}` con
  `termination ∈ converged | max_passes | max_evaluations`.
- **Criterio**: v2 congelado (D029); aplicado mecánicamente por `SequencingReporter`.

## 5. Reproducibilidad

```bash
# 1. Verificar benchmark y estado heredado
php artisan baseline:verify

# 2. Verificar determinismo del grid completo (30 corridas × 2, sin persistir)
php artisan experimental:sequence --verify-determinism

# 3. Ejecutar la comparación H2 (30 corridas persistidas + reporte)
php artisan experimental:sequence --mode=vial --show

# 4. Suite de tests
php artisan test
```

- **Entorno**: PHP 8.2.31 / Laravel 12.62.0 / PostgreSQL 16 / OSRM v5.27.1 (Docker Compose).
- **Artefactos y hashes**:
  - Benchmark congelado: `backend/artifacts/benchmark/benchmark.json` —
    SHA-256 `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792`.
  - Asignaciones B3 congeladas: `backend/artifacts/assignments/b3_nearest_neighbor_vial.json`
    — SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`;
    `rows_sha256` `acaa73266e95ad72b63de4f285397011b27a91e75e200bc3e0bdcc95c2892e96`.
  - Reporte H2: `storage/app/experimental/reports/sequencing_vial_20261227_010133.json` —
    SHA-256 `ae99b82dfde48846671cc9ce600a0a908b6a2033bc63aab911d938382afcaa5a`.
  - Tabla `sequencing_runs`: 30 filas (3 secuenciadores × 10 instancias), con
    `metrics`, `search`, `tours_sha256`, `assignment_row_sha256`,
    `assignment_artifact_sha256`.
- **Verificaciones**: determinismo 30×2 idénticas (tours, M-1..M-10, diagnóstico; M-11
  excluido); `assignment_runs` sin cambios (checksum B3
  `ad080a6e84292b6495e98f7e5c979cc8`, 71 filas); `baseline:verify` 13 instancias OK;
  suite **24 tests / 466 assertions** (incluye `TourSequencerTest` y
  `SequencingReporterTest`).
- **Compatibilidad**: reportes SPEC-010 intactos (12 reportes; API los sigue listando y
  renderizando); nuevo reporte consumible por `/api/experimental/reports` (13 reportes).

## 6. Definiciones de métricas (heredadas de SPEC-010, no redefinidas)

- **M-7** Balance en tiempo: coeficiente de variación de la duración estimada por ruta;
  menor es mejor.
- **M-8** Factibilidad: proporción de rutas con tiempo estimado ≤ presupuesto diario
  (`budgetMin`); mayor es mejor.
- **M-9** Costo vial: suma de distancias viales del tour resultante; menor es mejor.
- **M-10** Compacidad intra-cluster basada en medoid (D022a; no usada en el criterio).
- **M-11** Tiempo de cómputo del ordenador; en H2 se mide como tiempo de ejecución de
  `sequence()` por instancia (segundos); informativa (no decide selección).
- Origen de cálculo: `AssignmentEvaluator` de SPEC-010 (sin reimplementar) + `TourCost`
  compartido; M-9 = `round(Σ_rutas TourCost::of(tour), 4)`.

## 7. Resultados

### 7.1 Agregados (10 instancias, modo vial)

| Método | M-7 mean (mediana; sd) | M-8 mean (mediana; sd) | M-9 mean (mediana; sd) | M-11 mean s (mediana; máx; suma) |
|---|---:|---:|---:|---:|
| BL-S | 0.2742 (0.2953; 0.1374) | 0.925 (1; 0.1601) | 568.4463 (582.7833; 314.5945) | 0.0024 (0.0015; 0.005377; 0.023979) |
| 2-opt | 0.2662 (0.3011; 0.1435) | 0.925 (1; 0.1601) | 540.1576 (555.5857; 299.061) | 0.0146 (0.0105; 0.034977; 0.145955) |
| Or-opt | 0.2724 (0.3041; 0.1429) | 0.925 (1; 0.1601) | 540.1188 (556.9998; 299.776) | 0.0468 (0.0269; 0.128425; 0.468028) |

Tiempo total de la corrida H2 (runner completo, incluye carga de matrices cacheadas):
1.2936 s. Detalle por instancia (M-7/M-8/M-9) en `h2-report.md` §6 y
`by_instance` del reporte JSON.

### 7.2 Mejora relativa vs BL-S y consistencia

| Método | I(M-7)% | Cons. M-7 | I(M-8)% | Cons. M-8 | I(M-9)% | Cons. M-9 |
|---|---:|---:|---:|---:|---:|---:|
| 2-opt | +2.93 | 0.70 (7/10) | 0.00 | 0.00 | +4.98 | 1.00 (10/10) |
| Or-opt | +0.65 | 0.40 (4/10) | 0.00 | 0.00 | +4.98 | 1.00 (10/10) |

### 7.3 Aplicación del criterio y veredicto (CA-5)

| Método | ¿M-9 ≥10% y cons. ≥70%? | ¿M-7 ≥10% y cons. ≥70%? | Calificadas | Guard M-8 | Pasa |
|---|---|---|---|---|---:|
| 2-opt | no (4.98%; cons. 100%) | no (2.93%; cons. 70%) | `[]` | OK (0.925 ≥ 0.925; 10/10 no peores) | **no** |
| Or-opt | no (4.98%; cons. 100%) | no (0.65%; cons. 40%) | `[]` | OK (0.925 ≥ 0.925; 10/10 no peores) | **no** |

`selection_summary`: `passing_methods=[]`, `selected_method=null`,
`verdict="h0_documented"`. **HYP-011-01 no se confirma (H0); no hay selección formal.**

### 7.4 Diagnóstico de terminación y presupuestos

| Método | Rutas | converged | max_passes | max_evaluations | Evaluaciones total / media / máx | Pasadas total / media / máx |
|---|---:|---:|---:|---:|---:|---:|
| 2-opt | 40 | 40 | 0 | 0 | 588,480 / 14,712 / 46,500 | 123 / 3.08 / 6 |
| Or-opt | 40 | 26 | 12 | 2 | 3,763,260 / 94,081.5 / 250,000 | 651 / 16.28 / 25 |

Or-opt no converge en 14/40 rutas bajo el presupuesto congelado (12 `max_passes`, 2
`max_evaluations`). Detalle por ruta en `search_diagnostics.by_instance` del reporte y en
`sequencing_runs.search`.

### 7.5 Determinismo e integridad

- `experimental:sequence --verify-determinism` → 30 corridas × 2 idénticas en tours,
  M-1..M-10 y diagnóstico (M-11 excluido por ser tiempo no determinista).
- 30/30 filas con `assignment_row_sha256` igual al artefacto congelado; `assignment_runs`
  sin cambios; `baseline:verify` 13 instancias OK.
- Prechecks H3: umbral/consistencia sobre fracciones crudas (test 9.999% → 10.0% mostrado
  pero `threshold_met=false`; frontera 7/10 válida); direcciones idénticas a SPEC-010.

## 8. Discusión

- **Por qué no se cumple el criterio**: la reducción de M-9 es real y consistente (~5% en
  10/10), pero el umbral práctico pre-registrado (10%) no se alcanza; M-7 mejora poco y
  tampoco llega al umbral. La mejora no es suficiente para reemplazar formalmente el
  baseline BL-S.
- **No es equivalencia estadística**: no confirmar HYP-011-01 no demuestra que BL-S sea
  equivalente ni indistinguible de los métodos; solo que no se superó el criterio práctico
  congelado.
- **2-opt vs Or-opt (descriptivo)**: M-9 casi idéntico; 2-opt muestra mejor M-7, menor
  M-11 y convergencia completa; Or-opt tiene mayor costo y terminaciones no convergentes.
  Esto es evidencia descriptiva, **no** una selección formal de 2-opt.
- **Trade-off**: el ordenamiento reduce distancia sin dañar factibilidad, pero no resuelve
  el compromiso con el balance temporal (KD-001).
- **Alcance de la inferencia**: los resultados valen para la asignación B3 congelada; no se
  evaluó si el ranking de estrategias de asignación cambia con secuenciadores optimizados
  (KD-002).

## 9. Limitaciones

1. Benchmark sintético congelado (10 instancias, dominio Valparaíso): no generaliza a
   datos reales (KD-003) ni otras morfologías viales (KD-004).
2. Una sola asignación fija (B3): validez interna limitada a esa asignación (KD-002).
3. Heurísticas locales (2-opt, Or-opt) con presupuesto acotado: no optimalidad; Or-opt no
   converge en 14/40 rutas bajo el presupuesto congelado; M-11 mide `sequence()` solamente.
4. M-8 del baseline/métodos idéntico en media y 10/10 no peores; el guard es de media, no
   garantiza por instancia en general.
5. No se ajustaron parámetros ni presupuestos post-hoc; no se investigó sensibilidad al
   presupuesto.

## 10. Seguimiento de Knowledge Debt (CA-6)

| KD | Estado | Evidencia | Insuficiencia / motivo | Próxima evidencia esperada |
|---|---|---|---|---|
| **KD-001** — trade-off M-7 ↔ M-8/M-9 | **Reduced** | H020 + H021: M-9 −4.98% (10/10) sin degradar M-8; M-7 +2.93%/+0.65% (<10%) | No elimina el trade-off; falta función objetivo multi-criterio o restricción de balance | Función objetivo multi-criterio / restricción explícita de balance (SPEC posterior) |
| **KD-002** — acoplamiento estrategia–secuenciador | **Reduced** | H021/H022: efecto del secuenciador aislado sobre B3 fija (10 instancias) | No cuantifica interacción A×B ni ranking de asignaciones; evidencia actual (~5% M-9, sin criterio) **no justifica automáticamente** el factorial | Experimento factorial asignación × secuenciador (condicional, no automático) |
| **KD-003** — validación con datos reales | **Open** (no analizado) | Sin evidencia nueva; benchmark sintético | Requiere datos reales, fuera de alcance | Datos reales de operación (S4 / BL-O) |
| **KD-004** — dominio Valparaíso / generalización | **Open** (no analizado) | Sin evidencia nueva; dominio único | Requiere otro dominio/grafo OSRM, fuera de alcance | Segundo dominio / otro grafo OSRM |

## 11. Hallazgos, decisiones y contribuciones

- **H021**: 2-opt/Or-opt reducen M-9 ~4.98% (10/10) sin degradar M-8, pero no alcanzan el
  umbral 10% en M-9/M-7 → ningún método califica; H0 documentada (HYP-011-01 no confirmada).
- **H022**: 2-opt converge 40/40 rutas; Or-opt 26/40 (12 `max_passes`, 2 `max_evaluations`);
  M-11 mayor en Or-opt sin ventaja agregada en M-9; la comparación mide calidad bajo
  presupuesto definido, no optimalidad.
- **D029**: criterio v2 pre-registrado y congelado + diagnóstico de búsqueda por ruta.
- **D030**: resultado H3: H0 documentada, sin selección; KD-001/KD-002 → Reduced; factorial
  KD-002 condicional no automático; no integración productiva.
- Evidencia: `research/hallazgos.md`, `research/decisiones.md`,
  `research/evidence-matrix.md`, `research/knowledge-debt.md`.

## 12. Observabilidad experimental (D028 / CA-7)

- **API SPEC-012**: `GET /api/experimental/reports` lista 13 reportes (12 previos +
  sequencing); detalle y `/raw` del nuevo reporte → 200; reportes SPEC-010 sin cambios
  estructurales.
- **Verificación visual H4 (browser)**: `/experiments/comparison` muestra el nuevo reporte
  ("Comparación de secuenciadores (SPEC-011)", 3 métodos); el detalle muestra:
  - pregunta/hipótesis y contexto del experimento;
  - benchmark (artifact, SHA-256, seeds, modo, dominio) y condiciones (asignación B3
    congelada, hashes, baseline, parámetros);
  - resultados agregados M-7/M-8/M-9/M-11 (mean, mediana, sd) y por instancia (filtro
    101–110);
  - criterio congelado (umbral, consistencia, métricas, guard, desempate) y veredicto
    por método (`qualifying_metrics=[]`, guard M-8, `NO PASA`; mensaje H0);
  - diagnóstico de búsqueda: presupuesto, totales por terminación y tabla por ruta
    (seed, ruta, termination, passes, evaluations) filtrable por instancia;
  - trazabilidad (hashes de asignación/benchmark, 30 corridas) y enlace al JSON crudo.
  - Sin errores/warnings de consola; reporte SPEC-010 antiguo renderiza igual (7
    estrategias, sin secciones nuevas). Verificación con navegador Chrome DevTools.
- **Cierre D028**: la observabilidad visual de los resultados de SPEC-011 queda verificada
  en H4 (T030), condición de cierre cumplida.

## 13. Lecciones aprendidas

1. Instrumentar el diagnóstico de terminación cambió la interpretación: Or-opt no converge
   en 14/40 rutas; sin ese dato se habría presentado como un método simplemente "peor".
2. Verificar la invariante con matrices viales asimétricas reales (no solo geodésicas)
   evitó asumir simetría en los deltas de 2-opt/Or-opt.
3. Aplicar el criterio con fracciones sin redondear y probar la frontera 7/10 evita
   clasificaciones falsas por redondeo.
4. La corrección transparente de un diagnóstico erróneo (réplica inicial de Or-opt) y la
   comparación tour-a-tour contra la versión previa fortalecieron la confianza en H2.
5. Un resultado sin ganador es un resultado válido: la evidencia descriptiva (~5% M-9) se
   conserva sin forzar una selección no respaldada.

## 14. Conclusiones

1. HYP-011-01 **no se confirma** en el benchmark vial congelado sobre B3: ningún
   secuenciador supera el criterio pre-registrado v2 (H0 documentada).
2. 2-opt y Or-opt producen una reducción descriptiva consistente de M-9 (~4.98%, 10/10
   instancias) sin degradar M-8, pero no alcanzan el umbral del 10% ni mejoran M-7
   suficientemente (2.93%/0.65%).
3. No se selecciona secuenciador ni se integra a producción. La comparación entre métodos
   es descriptiva (2-opt más favorable en M-7, costo y convergencia; no selección formal).
4. El trade-off M-7 ↔ M-8/M-9 permanece (KD-001 Reduced); el acoplamiento
   estrategia–secuenciador se cuantificó solo sobre B3 (KD-002 Reduced; factorial
   condicional no automático).
5. La evidencia es reproducible, determinista, trazable e inspeccionable en frontend vía
   SPEC-012 (D028).

## 15. Trabajo futuro

- **No** integrar los secuenciadores a producción ni ejecutar automáticamente el factorial
  asignación × secuenciador (KD-002 etapa 2); la evidencia actual no lo justifica por sí
  sola.
- **KD-001**: explorar función objetivo multi-criterio / restricción de balance que aborde
  simultáneamente M-7, M-8 y M-9 (nueva SPEC de investigación).
- **KD-002** (condicional): factorial asignación × secuenciador solo si se decide perseguir
  la interacción/ranking; requiere justificación y pre-registro propios.
- **KD-003 / KD-004**: validación con datos reales de operación y con otro dominio/grafo
  OSRM.
- Sensibilidad al presupuesto de búsqueda (Or-opt) queda como pregunta experimental
  posterior, no como ajuste post-hoc.

## Acrónimos

BL-S: Baseline Sequencer (secuenciador neutro). M-7: balance en tiempo. M-8: factibilidad.
M-9: costo vial total. M-11: tiempo de cómputo. H0: hipótesis nula. KD: Knowledge Debt.
HYP: hipótesis. CA: criterio de aceptación. D028: observabilidad experimental.
