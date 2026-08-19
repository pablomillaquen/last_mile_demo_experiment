# PUB-004 — Resumen Ejecutivo

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v4 (SPEC-010, SPEC-011)

---

## Contexto

Tras establecer la red vial real (SPEC-006/007, +54.3% distancia) y las herramientas de Visual Analytics (SPEC-008/009), el proyecto abordó la **asignación automática de paquetes a rutas** — el problema operativo central: ~500 paquetes, 4 vehículos, asignación manual diaria.

## SPEC-010: Framework Experimental y Primera Comparación (CERRADA 2026-08-02)

### Lo que se construyó

1. **Harness de evaluación**: Interfaz `AssignmentStrategy` + runner + secuenciador neutro (nearest-neighbor desde depósito) + evaluador (M-1..M-12) + reportero comparativo.
2. **Benchmark congelado**: 10 instancias de comparación + 3 calibración, Valparaíso, seeds fijas, preservado como artefacto versionado + SHA-256 (D024).
3. **Proyección vial única (D023)**: Cada punto proyectado una vez con `/nearest` OSRM antes de matriz vial; M-12 como control calidad.
4. **Calibración común pre-registrada (D025, CA-11)**: Parámetros congelados en `config/experimental.php` antes de corrida.
5. **Criterio de selección mecánico (CA-12, D027)**: Mejora ≥10% en ≥2 métricas + consistencia ≥70%.

### Estrategias Evaluadas (7 total)

| Familia | Estrategias | Enfoque |
|---------|-------------|---------|
| **Baselines** | BL-T (técnico), BL-C (control aleatorio) | Referencias |
| **A: Particionado** | A1-KMeans, A2-BalancedKMeans | Clustering geográfico |
| **B: Construcción rutas** | B1-Sweep, B2-ClarkeWright, B3-NearestNeighbor | Heurísticas VRP |

### Resultado Principal: H0 Documentada (H020)

**Ninguna estrategia supera el criterio CA-12 pre-registrado.**

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | Cons. M-9 | Veredicto |
|------------|---------|-----|---------|-----------|-----------|
| BL-T | 0.2014 | 0.700 | 830.48 | — | Baseline |
| BL-C | 0.0576 | 0.600 | 1077.53 | — | Control |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | 0.6 | ❌ |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | 0.6 | ❌ |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | 0.6 | ❌ |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | 0.6 | ❌ |
| **B3-NearestNeighbor** | **0.2742** | **0.925** | **568.45** | **0.6** | ❌ |

**B3-NearestNeighbor**: Mejor costo vial (568 km, −31.5% vs BL-T) y mejor factibilidad (0.925, +32%), pero consistencia M-9 = 0.6 < 0.7.

### Hallazgos Críticos

1. **Trade-off estructural M-7 ↔ M-8/M-9**: Todas las estrategias mejoran costo y factibilidad pero empeoran balance temporal. Asignar para minimizar recorrido concentra tiempo en pocas rutas.

2. **Acoplamiento estrategia–secuenciador**: B3 (geométrico) supera a B2 (vial) porque su heurística de construcción (nearest-to-last) **coincide con el secuenciador neutro** (nearest-neighbor desde depósito). La ventaja vial de B2 se "filtra" a través de un secuenciador que no la usa. En SPEC-011 esto puede cambiar.

3. **Balance de paquetes (M-3) es crítico**: A1 compacta pero desbalanceada (M-3=2.68) → peor M-7. A2 rebalancea (M-3=1.01) → mejora M-7 sin perder M-9.

4. **Snapping implícito OSRM (H018/H019)**: 0–28% entregas colapsadas por proyección implícita; resuelto con proyección única previa `/nearest` (D023).

### Reproducibilidad Total

- Commit: `b9d7d46` | PHP 8.2.31 | Laravel 12.62.0 | OSRM v5.27.1
- Benchmark SHA-256: `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792`
- 12 tests / 177 assertions ✅ | Baseline verify 13 instancias ✅
- 70 corridas viales (7×10) + sensibilidad presupuesto (D026)

---

## SPEC-011: Ordenamiento Intra-Ruta / VRP (EN PLANIFICACIÓN)

### Objetivo

Resolver el trade-off M-7 identificando un secuenciador que **mejore balance temporal sin degradar costo vial**, sobre la asignación fija B3-NearestNeighbor.

### Plan

- **Baseline de comparación**: BL-S (secuenciador neutro de SPEC-010)
- **Métodos**: 2-opt (primero) → Or-opt → variantes
- **Criterio**: Mejora media + consistencia ≥70% sobre BL-S en M-7, sin degradar M-9/M-8
- **Validación visual**: SPEC-009 ya muestra secuencia (marcadores, flechas, panel)

### Knowledge Debt a Evaluar en SPEC-011

| KD | Pregunta | Estado esperado |
|----|----------|-----------------|
| KD-001 | ¿Ordenamiento mejora M-7 sin degradar M-9/M-8? | Comprobar / reducir |
| KD-002 | ¿Ranking B3 cambia al variar secuenciador? | Reducir (parcial) |
| KD-003 | Validación datos reales | No analizado (fuera alcance) |
| KD-004 | Validación multi-ciudad | No analizado (fuera alcance) |

---

## Conclusión Ejecutiva

SPEC-010 entrega **evidencia, no opiniones**: un framework experimental riguroso, un benchmark versionado, y una comparación controlada cuyo veredicto mecánico documenta H0. No hay "ganador automático", pero la evidencia descriptiva señala a **B3-NearestNeighbor** como la base más sólida para continuar.

SPEC-009 ya visualiza la secuencia operacional. SPEC-011 optimizará esa secuencia (2-opt/Or-opt) y la visualización mostrará el resultado. El ciclo **Comparar → Comprender → Optimizar** avanza con evidencia en cada paso.

---

*Basado en SPEC-010 (cerrada) y planificación SPEC-011. Technical report completo en `specs/010-assignment-strategies/technical-report.md`. Hallazgos H018–H020, decisiones D020–D027, KD-001–KD-004 en `research/`.*