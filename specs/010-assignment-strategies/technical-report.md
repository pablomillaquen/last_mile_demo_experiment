# Technical Report — SPEC-010: Evaluación experimental de estrategias de asignación automática

**Estado**: Cerrado (2026-08-02)
**Dominio**: Gran Valparaíso (D021)
**Artefactos de evidencia**: reportes en `storage/app/experimental/reports/`, benchmark congelado en `backend/artifacts/benchmark/`, hallazgos H018–H020, decisiones D020–D027.

---

## 1. Introducción

El motor de asignación del laboratorio no posee algoritmo: las asignaciones medidas provienen de seeders deterministas y la metadata reporta `algorithm: 'unknown'`. SPEC-010 abre el programa experimental de asignación: construye el **harness de evaluación** (interfaz `AssignmentStrategy` + runner + secuenciador neutro + evaluador) y ejecuta la **primera comparación controlada** de estrategias sobre un benchmark multi-instancia congelado, siguiendo el patrón construir → medir → evidenciar del proyecto.

## 2. Problema de investigación

Asignar automáticamente ~500 paquetes a 4 vehículos (asignación manual diaria en la empresa real). La pregunta: **¿qué familia de estrategias —particionado geográfico vs construcción de rutas— produce la distribución de paquetes más balanceada y de menor costo operacional sobre red vial?**

## 3. Pregunta de investigación

- **PI-019** (cerrada en esta spec): mejor estrategia de construcción de rutas iniciales sobre red vial en Gran Valparaíso.
- **PI-020** (cerrada): cuantificación de la pérdida de cobertura vial por instancia (M-12, proyección D023).
- Aporta a **PI-012** (costo vial) y **PI-015** (escala a 500).

## 4. Hipótesis

**HYP-010-01**: las estrategias de construcción de rutas (familia B) que consideran simultáneamente la asignación y la estructura de la red vial producirán soluciones más balanceadas y de menor costo operacional que las estrategias de particionado geográfico (familia A).

- H1: existe diferencia estadística y práctica entre familias en ≥1 métrica operacional (M-7 balance o M-9 costo).
- H0: no hay diferencia significativa; cualquier estrategia razonable es equivalente en este dominio.

## 5. Metodología

**Diseño experimental** (multi-instancia determinista, D018):

- **Variable independiente**: estrategia de asignación (A1, A2, B1, B2, B3 + baselines BL-T, BL-C).
- **Variables dependientes**: M-7 (balance de tiempo, CV), M-8 (factibilidad), M-9 (costo vial del tour), M-10 (compacidad/medoid), más M-1..M-6 reutilizadas de SPEC-003.
- **Controladas**: depósito fijo, benchmark congelado (seeds y composición), matriz vial única, secuenciador neutro, flota = 4, capacidad = paquetes (`ceil(N/4)`), parámetros calibrados por protocolo común.

**Benchmark congelado** (D016, D002): 10 instancias de comparación (2 concentradas 150, 2 concentradas 300, 2 mixtas 300, 2 dispersas 500, 2 muy dispersas 500) + 3 de calibración excluidas (seeds 201–203). Valparaíso, depósito fijo, seeds fijas. Verificado con `baseline:verify` (13 instancias idénticas, SHA-256).

**Proyección vial única** (D023): cada punto se proyecta una vez con `/nearest` de OSRM antes de la matriz vial, eliminando el snapping implícito (H018/H019). M-12 (distancia de proyección) como control de calidad fuera del criterio de selección.

**Calibración común** (CA-11): parámetros por defecto en `config/experimental.php`, congelados antes de la corrida comparativa; búsqueda sobre las 3 instancias de calibración excluidas; métrica de ajuste común M-9.

**Criterio de selección pre-registrado** (CA-12): mejora media sobre el mejor baseline ≥ 10% en ≥2 de M-7/M-8/M-9, con consistencia en ≥70% de las instancias; aplicado mecánicamente a nivel estrategia.

## 6. Descripción de métricas

- **M-1..M-6** (reutilizadas de SPEC-003): radio de cluster, separación mínima, balance_index, distancia a centroide, distancia a depósito, penalización operacional.
- **M-7** balance en tiempo: coeficiente de variación de la duración estimada por ruta (tour del secuenciador neutro).
- **M-8** factibilidad: fracción de rutas con duración ≤ presupuesto diario (480 min de referencia; por rango según D026).
- **M-9** costo vial del tour: suma de arcos viales del tour del secuenciador neutro.
- **M-10** compacidad: media ponderada de la distancia intra-cluster de cada paquete a su **medoid** de ruta (D022a).
- **M-11** tiempo de cómputo de la estrategia (PI-012).
- **M-12** distancia de proyección vial (control de calidad, D023).

## 7. Diseño experimental

- 7 estrategias × 10 instancias de comparación = **70 corridas** por modo.
- Modo vial: matrices OSRM `table` en batch (bloques 100×100, BUG-005 corregido) con caché en disco; fallback geodésico por par no resuelto.
- Secuenciador neutro fijo: nearest-neighbor desde depósito, idéntico a toda estrategia (S1).
- Determinismo verificado: corridas repetidas producen resultados idénticos (tests + reportes viales duplicados con veredicto idéntico).

## 8. Resultados

**Nota**: presentación objetiva de datos; interpretación en la sección 9.

### 8.1 Veredicto mecánico (CA-12), modo vial

| Estrategia | Mejora M-7 | Mejora M-8 | Mejora M-9 | Consist. M-9 | Pasa |
|------------|-----------|-----------|-----------|-------------|------|
| A1-KMeans | −438% | +14% | +29% | 0.6 | no |
| A2-BalancedKMeans | −431% | +7% | +26% | 0.6 | no |
| B1-Sweep | −525% | +18% | +28% | 0.6 | no |
| B2-ClarkeWright | −341% | +25% | +29% | 0.6 | no |
| B3-NearestNeighbor | −376% | +32% | +32% | 0.6 | no |

### 8.2 Agregados por estrategia (modo vial, media sobre 10 instancias)

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | M-10 (km) |
|------------|---------|-----|---------|----------|
| BL-T | 0.2014 | 0.700 | 830.48 | — |
| BL-C | 0.0576 | 0.600 | 1077.53 | — |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | — |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | — |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | — |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | — |
| B3-NearestNeighbor | 0.2742 | 0.925 | 568.45 | — |

### 8.3 Sensibilidad de M-8 al presupuesto (D026)

| Estrategia | 360 | 480 | 720 |
|------------|-----|-----|-----|
| BL-T | 0.525 | 0.700 | 0.900 |
| BL-C | 0.450 | 0.600 | 0.650 |
| B1-Sweep | 0.675 | 0.825 | 0.975 |
| A1-KMeans | 0.650 | 0.800 | 1.000 |
| A2-BalancedKMeans | 0.650 | 0.750 | 1.000 |
| B2-ClarkeWright | 0.700 | 0.875 | 1.000 |
| B3-NearestNeighbor | 0.725 | 0.925 | 1.000 |

### 8.4 Rendimiento (T018, PI-012)

- Matriz 300×300 vial (seed 103): M-11 = 0.176 s con caché caliente; geodésica = 0.046 s (3.8×).
- El batch + caché contienen el costo vial (H010: ~330× sin lote/caché → 3.8× con lote/caché).

### 8.5 Proyección vial por instancia (M-12, D023)

- Seeds 102/103: proyección casi nula (media < 75 m) — cobertura vial total.
- Seeds 105–110: media 1.0–1.8 km, máximos > 10 km (instancias dispersas/muy dispersas).
- Seed 101: media 2.2 km, P95 3.3 km — la instancia más afectada por falta de cobertura.

## 9. Análisis de resultados

1. **Ninguna estrategia supera CA-12** (H020): todas mejoran M-9 (costo vial) y la mayoría M-8 (factibilidad) sobre el mejor baseline, pero **todas empeoran M-7** (balance de tiempo, −341% a −525%). La consistencia de la ventaja en costo es 0.6 < 0.7 en todas.
2. **HYP-010-01 no se confirma en este dominio**: la familia B supera a la A en las tres métricas (B3 es la mejor en M-9 = 568 km y M-8 = 0.925), pero ninguna supera el umbral + consistencia → se documenta **H0**.
3. **Trade-off estructural**: asignar para minimizar recorrido (savings/vecindad) concentra tiempo en pocas rutas; los baselines —especialmente BL-C (CV 0.058)— son excepcionalmente balanceados porque asignan por cercanía al depósito sin considerar el costo del tour.
4. **Contraste interno de familia B (T034)**: Clarke-Wright (B2, usa red vial durante la construcción) y Nearest Neighbor (B3, geométrico) superan a Sweep (B1) en M-9 y M-8; la ventaja vial no es exclusiva de B2 — B3, pese a ser geométrico, obtiene el mejor costo vial.
5. **Robustez de presupuesto (D026)**: la jerarquía M-8 es estable en todo el rango 360–720; las estrategias de construcción alcanzan factibilidad plena a presupuestos ≥ 600. PI-005: instancias concentradas saturan el presupuesto (M-8 = 1.0 a 360 min).
6. **B3-NearestNeighbor** queda como candidato natural a continuar en SPEC-011 (mejor M-9, M-8 y sensibilidad), sujeto a decisión en evidencia.

## 10. Hallazgos formales

- **H018**: el snapping implícito de OSRM colapsa puntos fuera de la red vial (0–28% entregas con vial < geodésica; seed 101 = 28%).
- **H019**: las instancias sin zonas sin cobertura (seeds 102–104) producen matrices viales coherentes.
- **H020**: en el grid vial válido, ninguna estrategia supera CA-12; se documenta H0.

Detalle completo en `research/hallazgos.md`.

## 11. Limitaciones

- **Validez interna**: benchmark sintético (D001); refleja distribuciones modeladas, no datos reales.
- **Validez externa**: solo Gran Valparaíso (D021); no generalizable sin re-ejecutar el harness.
- **Validez de constructo**: M-9 mide "tour con secuenciador neutro", no el costo óptimo TSP; el orden intra-ruta se resuelve en SPEC-011.
- **Validez de conclusión**: 10 instancias limitan la potencia estadística; mitigado por umbral práctico + consistencia entre instancias.
- **BL-O** (operador experto) no es medible en esta spec (S4).

## 12. Conclusiones

SPEC-010 construye el harness de evaluación y ejecuta la primera comparación controlada. La evidencia no permite una **selección automática** de estrategia (H0 de HYP-010-01), pero sí ordena la evidencia descriptiva: la construcción de rutas mejora costo y factibilidad a expensas del balance temporal. El framework queda como base reutilizable para SPEC-011 y futuras estrategias.

## 13. Trabajo futuro

- **SPEC-011**: ordenamiento intra-ruta (VRP) sobre la estrategia seleccionada — B3-NearestNeighbor es el candidato natural por evidencia descriptiva; resuelve el trade-off M-7 del secuenciador neutro.
- **SPEC-010B** (opcional): extensión de la Familia A con DBSCAN/HDBSCAN.
- **Validación externa**: datos reales y Santiago (PI-013/PI-014).
- **Medición de BL-O** con interfaz de asignación manual o datos históricos (S4).

---

## Tabla de acrónimos

| Acrónimo | Significado |
|----------|-------------|
| BL-T / BL-C / BL-O | Baseline técnico / control / operacional (D020) |
| CA | Criterio de Aceptación |
| CV | Coeficiente de variación |
| M-x | Métrica |
| OSRM | Open Source Routing Machine |
| PI | Pregunta de Investigación |
| SPEC | Especificación de feature |
| TDI | Territorial Distortion Index |
| VRP | Vehicle Routing Problem |
