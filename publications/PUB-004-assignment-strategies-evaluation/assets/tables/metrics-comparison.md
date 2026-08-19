# Tablas de Métricas — PUB-004 / SPEC-010

*Fuente: `specs/010-assignment-strategies/technical-report.md`, Sección 9*

---

## Tabla 1: Veredicto Mecánico CA-12 (Modo Vial)

| Estrategia | Mejora M-7 | Mejora M-8 | Mejora M-9 | Cons. M-9 | Pasa CA-12 |
|------------|-----------|-----------|-----------|-----------|------------|
| A1-KMeans | −438% | +14% | +29% | 0.6 | No |
| A2-BalancedKMeans | −431% | +7% | +26% | 0.6 | No |
| B1-Sweep | −525% | +18% | +28% | 0.6 | No |
| B2-ClarkeWright | −341% | +25% | +29% | 0.6 | No |
| B3-NearestNeighbor | −376% | +32% | +32% | 0.6 | No |

**Criterio CA-12**: Mejora media ≥10% sobre mejor baseline en ≥2 de {M-7, M-8, M-9} + consistencia ≥70% instancias.
**Resultado**: H0 documentada (H020) — ninguna estrategia supera el criterio.

---

## Tabla 2: Agregados por Estrategia (Media 10 Instancias, Modo Vial)

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | M-3 | M-4 (km) | M-10 (km) |
|------------|---------|-----|---------|-----|---------|----------|
| BL-T | 0.2014 | 0.700 | 830.48 | 1.005 | 4.728 | 7.373 |
| BL-C | 0.0576 | 0.600 | 1077.53 | 1.005 | 6.917 | 10.834 |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | 2.679 | 2.857 | 5.361 |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | 1.011 | 3.797 | 6.505 |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | 1.011 | 4.085 | 7.254 |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | 1.011 | 3.209 | 5.856 |
| **B3-NearestNeighbor** | **0.2742** | **0.925** | **568.45** | 1.011 | 4.047 | 6.664 |

**Leyenda métricas**:
- M-3: Balance de paquetes (entregas/ruta, ideal = 1.0)
- M-4: Distancia promedio a centroide de ruta (km)
- M-7: Balance temporal — CV de duración estimada por ruta (menor = mejor)
- M-8: Factibilidad — fracción rutas con duración ≤ presupuesto diario (480 min ref)
- M-9: Costo vial del tour — suma arcos viales del secuenciador neutro (km)
- M-10: Compacidad intra-cluster — media ponderada distancia a medoid de ruta (km, D022a)

---

## Tabla 3: Sensibilidad M-8 al Presupuesto Diario (D026)

| Estrategia | 360 min | 480 min | 720 min |
|------------|---------|---------|---------|
| BL-T | 0.525 | 0.700 | 0.900 |
| BL-C | 0.450 | 0.600 | 0.650 |
| B1-Sweep | 0.675 | 0.825 | 0.975 |
| A1-KMeans | 0.650 | 0.800 | 1.000 |
| A2-BalancedKMeans | 0.650 | 0.750 | 1.000 |
| B2-ClarkeWright | 0.700 | 0.875 | 1.000 |
| **B3-NearestNeighbor** | **0.725** | **0.925** | **1.000** |

**Observación**: En instancias concentradas (seeds 101–104), todas las estrategias logran M-8 = 1.0 incluso a 360 min — la alta densidad cerca del depósito satura el presupuesto sin afectar factibilidad (valida micro-ruteo H006).

---

## Tabla 4: Proyección Vial por Instancia (M-12, D023)

| Seed | Tipo Instancia | % Puntos Proyectados | Media Proyección (km) | Máx Proyección (km) | P95 (km) |
|------|----------------|---------------------|----------------------|---------------------|----------|
| 101 | Concentrada 150 | 28% | 2.2 | >10 | 3.3 |
| 102 | Concentrada 150 | 0% | ~0 | ~0 | ~0 |
| 103 | Concentrada 300 | 0% | ~0 | ~0 | ~0 |
| 104 | Concentrada 300 | 0% | ~0 | ~0 | ~0 |
| 105 | Mixta 300 | 5–10% | 1.0–1.8 | >10 | — |
| 106 | Mixta 300 | 5–10% | 1.0–1.8 | >10 | — |
| 107 | Dispersa 500 | 10–15% | 1.0–1.8 | >10 | — |
| 108 | Dispersa 500 | 10–15% | 1.0–1.8 | >10 | — |
| 109 | Muy dispersa 500 | 15–20% | 1.0–1.8 | >10 | — |
| 110 | Muy dispersa 500 | 15–20% | 1.0–1.8 | >10 | — |

**Seeds 102–104**: Cobertura vial total (0% proyección) — matrices viales coherentes (H019).
**Seed 101**: Peor caso — 42/150 puntos proyectados, colapso sobre Av. Altamirano (H018).
**M-12**: Métrica control calidad, fuera de criterio selección CA-12.

---

## Tabla 5: Rendimiento Computacional (M-11, PI-012)

| Operación | Modo | Tiempo | Detalle |
|-----------|------|--------|---------|
| Matriz 300×300 | Vial (caché caliente) | 0.176 s | Batch 100×100 + caché disco |
| Matriz 300×300 | Geodésica | 0.046 s | Cálculo local Haversine |
| Factor vial/geodésico | — | **3.8×** | Con batch + caché (vs ~330× sin optimización, H010) |

**H010 original**: ~330× más lento sin lote/caché (~82s vs ~0.25s).
**Optimización SPEC-010**: Batch OSRM `table` + caché en disco → contenido a 3.8×.

---

## Tabla 6: Definición de Métricas M-1 a M-12

| ID | Nombre | Fórmula / Definición | Dominio |
|----|--------|---------------------|---------|
| M-1 | Radio de cluster | Promedio distancia entregas a centroide ruta | Geodésico/Vial |
| M-2 | Separación mínima | Mín distancia entre centroides de rutas | Geodésico/Vial |
| M-3 | Balance paquetes | Max(entregas/ruta) / Min(entregas/ruta) | Conteo |
| M-4 | Distancia a centroide | Promedio distancia entregas a centroide propia ruta | Geodésico/Vial |
| M-5 | Distancia a depósito | Promedio distancia entregas a bodega | Geodésico/Vial |
| M-6 | Penalización operacional | Suma distancia a centroide de anomalías detectadas | Geodésico/Vial |
| M-7 | Balance temporal (CV) | CV de duración estimada por ruta (secuenciador) | Vial (min) |
| M-8 | Factibilidad | Fracción rutas con duración ≤ presupuesto diario | Vial (0–1) |
| M-9 | Costo vial tour | Suma arcos viales del tour secuenciador neutro | Vial (km) |
| M-10 | Compacidad (medoid) | Media ponderada Σ<sub>p∈r</sub> d(p, medoid(r)) / N | Vial (km, D022a) |
| M-11 | Tiempo cómputo estrategia | Wall-clock asignación + secuenciación | Segundos |
| M-12 | Distancia proyección | Media/mediana/máx/P95 distancia punto original → proyectado OSRM | Vial (km, D023) |

**Nota**: M-1 a M-6 reutilizadas de SPEC-003. M-7 a M-12 nuevas en SPEC-010.

---

## Tabla 7: Configuración Experimental Congelada (D025, CA-11)

```php
// backend/config/experimental.php (extracto)
'strategies' => [
    'BL-T' => [],
    'BL-C' => ['seed' => 0],
    'A1-KMeans' => [
        'k' => 4, 'init' => 'kmeans++', 'max_iterations' => 100,
        'tolerance' => 0.001, 'seed' => 0, 'repetitions' => 1
    ],
    'A2-BalancedKMeans' => [
        'k' => 4, 'init' => 'kmeans++', 'max_iterations' => 100,
        'tolerance' => 0.001, 'seed' => 0, 'repetitions' => 1,
        'capacity_tolerance' => 0
    ],
    'B1-Sweep' => ['start_angle_deg' => 0, 'direction' => 'clockwise'],
    'B2-ClarkeWright' => ['variant' => 'parallel', 'merge_criterion' => 'max_savings'],
    'B3-NearestNeighbor' => ['insertion_rule' => 'nearest_to_last'],
],
'calibration_seeds' => [201, 202, 203],  // EXCLUIDAS de comparación
'fit_metric' => 'M-9',
'daily_budget_min' => 480,
'selection' => [
    'min_improvement_pct' => 10,
    'min_metrics_improved' => 2,
    'min_consistency' => 0.7,
],
```

---

## Tabla 8: Baseline Semánticos (D020)

| Baseline | Descripción | Rol en Comparación |
|----------|-------------|-------------------|
| **BL-O** (Operacional) | Asignación manual administrador experto | **Objetivo del negocio** (no medible en SPEC-010, S4) |
| **BL-T** (Técnico) | Seeder determinista `RouteMeasurementDemoSeeder` | Referencia reproducible desarrollo |
| **BL-C** (Control) | Asignación aleatoria `RandomAssignmentSeeder` | Piso rendimiento estadístico |

---

## Tabla 9: Knowledge Debt (KD-001 a KD-004)

| KD | Descripción | Estado SPEC-010 | Evaluación SPEC-011 |
|----|-------------|-----------------|---------------------|
| KD-001 | Función objetivo multi-criterio: ¿existe estrategia que mejore M-7 y M-9 simultáneamente? | Open | Comprobar / reducir |
| KD-002 | Acoplamiento estrategia–secuenciador: ¿cambia ranking B3 al variar secuenciador? | Open | Reducir (parcial) |
| KD-003 | Validación datos reales operación (PI-015/PI-005, BL-O medible) | Open | No analizado (fuera alcance) |
| KD-004 | Validación externa geográfica (PI-013/PI-014, otro grafo OSRM) | Open | No analizado (fuera alcance) |

**Regla**: Solo se marca KD como *comprobado/refutado* si evidencia del spec lo demuestra. En caso contrario: *no analizado + motivo*.

---

*Tablas derivadas de `specs/010-assignment-strategies/technical-report.md` y `research/`. Para uso en documento técnico, portafolio y presentaciones.*