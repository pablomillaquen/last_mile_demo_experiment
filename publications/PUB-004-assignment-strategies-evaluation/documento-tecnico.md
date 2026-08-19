---
title: "Evaluación Experimental de Estrategias de Asignación Automática y Ordenamiento Intra-Ruta: Framework, Evidencia y Ruta hacia la Optimización VRP"
type: "technical-paper"
author: "Sistema"
date: "2026-08-19"
status: "published"
source_specs: ["SPEC-010", "SPEC-011"]
word_count: 0
target_audience: "technical"
---

## Introducción

Este documento técnico v4 consolida el estado del conocimiento del proyecto tras el cierre de **SPEC-010** (evaluación experimental de estrategias de asignación automática) y la planificación de **SPEC-011** (ordenamiento intra-ruta / VRP sobre la estrategia seleccionada).

La progresión del proyecto ha seguido una narrativa coherente de **construir → medir → evidenciar**:

```
SPEC-003/004  Baseline geodésico          →  Métricas, anomalías, experimento controlado
SPEC-006/007  Red vial real (OSRM)       →  H012: vial 54.3% > geodésico, TDI heterogéneo
SPEC-008/009  Visual Analytics           →  Split view, aislamiento, secuencia operacional
SPEC-010      Framework asignación       →  Harness + benchmark congelado + 7 estrategias
SPEC-011      Ordenamiento intra-ruta    →  2-opt/Or-opt sobre B3-NearestNeighbor (planificado)
```

## SPEC-010: Evaluación Experimental de Estrategias de Asignación (CERRADA 2026-08-02)

### Problema de Investigación

**PI-019**: ¿Cuál es la mejor estrategia de construcción de rutas iniciales sobre red vial en Gran Valparaíso?
**PI-020**: Cuantificación de la pérdida de cobertura vial por instancia (M-12, proyección D023).

### Hipótesis

**HYP-010-01**: Las estrategias de construcción de rutas (familia B) que consideran simultáneamente la asignación y la estructura de la red vial producirán soluciones más balanceadas y de menor costo operacional que las estrategias de particionado geográfico (familia A).

### Metodología

**Diseño experimental multi-instancia determinista (D018)**:
- **Variable independiente**: Estrategia de asignación (A1, A2, B1, B2, B3 + baselines BL-T, BL-C)
- **Variables dependientes**: M-7 (balance tiempo CV), M-8 (factibilidad), M-9 (costo vial tour), M-10 (compacidad/medoid), M-1..M-6 (reutilizadas)
- **Controladas**: Depósito fijo, benchmark congelado (seeds 101–110 + 3 calibración 201–203), matriz vial única, secuenciador neutro (nearest-neighbor desde depósito), flota = 4, capacidad = ceil(N/4)

**Benchmark congelado (D016, D024)**: 10 instancias de comparación (2 concentradas 150, 2 concentradas 300, 2 mixtas 300, 2 dispersas 500, 2 muy dispersas 500) + 3 calibración excluidas. Preservado en `backend/artifacts/benchmark/benchmark.json` + SHA-256 `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792`.

**Proyección vial única (D023)**: Cada punto proyectado una vez con `/nearest` OSRM antes de matriz vial. M-12 (distancia proyección) como control calidad fuera de criterio selección.

**Calibración común (CA-11)**: Parámetros congelados en `config/experimental.php` antes de corrida comparativa; búsqueda sobre 3 instancias calibración excluidas; métrica ajuste M-9.

**Criterio selección pre-registrado (CA-12)**: Mejora media ≥10% sobre mejor baseline en ≥2 de M-7/M-8/M-9, consistencia ≥70% instancias; aplicado mecánicamente a nivel estrategia.

### Reproducibilidad

| Elemento | Valor |
|----------|-------|
| Commit cierre | `b9d7d46` |
| Backend | PHP 8.2.31, Laravel 12.62.0 |
| OSRM | v5.27.1 |
| Benchmark SHA-256 | `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792` |
| Tests | 12 tests / 177 assertions ✅ |
| Baseline verify | 13 instancias idénticas ✅ |

**Comandos reproducción**:
```bash
php artisan experimental:benchmark    # Genera 13 instancias deterministas
php artisan baseline:verify           # Compara BD contra artefacto + SHA-256
php artisan experimental:run --strategy=all --mode=vial  # 70 corridas
php artisan experimental:report --mode=vial              # Reporte + veredicto CA-12
php artisan experimental:sensitivity --mode=vial         # Sensibilidad presupuesto (D026)
php artisan test                      # Suite completa
```

### Resultados

#### Veredicto Mecánico CA-12 (Modo Vial)

| Estrategia | Mejora M-7 | Mejora M-8 | Mejora M-9 | Cons. M-9 | Pasa |
|------------|-----------|-----------|-----------|-----------|------|
| A1-KMeans | −438% | +14% | +29% | 0.6 | **No** |
| A2-BalancedKMeans | −431% | +7% | +26% | 0.6 | **No** |
| B1-Sweep | −525% | +18% | +28% | 0.6 | **No** |
| B2-ClarkeWright | −341% | +25% | +29% | 0.6 | **No** |
| B3-NearestNeighbor | −376% | +32% | +32% | 0.6 | **No** |

**Resultado: Ninguna estrategia supera CA-12 → Se documenta H0 de HYP-010-01 (H020).**

#### Agregados por Estrategia (Media 10 instancias, modo vial)

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | M-3 | M-4 (km) | M-10 (km) |
|------------|---------|-----|---------|-----|---------|----------|
| BL-T | 0.2014 | 0.700 | 830.48 | 1.005 | 4.728 | 7.373 |
| BL-C | 0.0576 | 0.600 | 1077.53 | 1.005 | 6.917 | 10.834 |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | 2.679 | 2.857 | 5.361 |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | 1.011 | 3.797 | 6.505 |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | 1.011 | 4.085 | 7.254 |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | 1.011 | 3.209 | 5.856 |
| **B3-NearestNeighbor** | **0.2742** | **0.925** | **568.45** | 1.011 | 4.047 | 6.664 |

**B3-NearestNeighbor**: Mejor M-9 (568.45 km, −31.5% vs BL-T) y mejor M-8 (0.925, +32% vs BL-T).

#### Sensibilidad Presupuesto (D026) — M-8 por estrategia

| Estrategia | 360 min | 480 min | 720 min |
|------------|---------|---------|---------|
| B3-NearestNeighbor | 0.725 | **0.925** | 1.000 |
| B2-ClarkeWright | 0.700 | 0.875 | 1.000 |
| BL-T | 0.525 | 0.700 | 0.900 |

### Discusión Crítica

#### 1. Trade-off estructural M-7 ↔ M-8/M-9
Todas las estrategias mejoran costo (M-9) y factibilidad (M-8) pero **empeoran balance temporal (M-7)**. Asignar para minimizar recorrido concentra tiempo en pocas rutas. BL-C (CV 0.058) es excepcionalmente balanceado porque asigna por cercanía al depósito sin considerar costo de tour.

#### 2. Por qué B3 (geométrico) supera a B2 (vial) en M-9
**Acoplamiento estrategia–secuenciador (D022a, Sección 10.2 technical-report)**: B3 construye rutas insertando el paquete más cercano al último punto — **exactamente la misma heurística que el secuenciador neutro (nearest-neighbor desde depósito)**. La asignación de B3 está "pre-alineada" con lo que luego se mide. B2 optimiza savings viales durante construcción, pero el secuenciador neutro reordena con nearest-neighbor geodésico, deshaciendo la ventaja vial. En SPEC-011, al reemplazar el secuenciador, el valor de la red vial durante la construcción podría reaparecer.

#### 3. El balance de paquetes (M-3) importa
A1 (KMeans) es más compacta (M-10=5.36) pero desbalanceada en paquetes (M-3=2.68) y peor M-7 (0.31). A2 rebalancea paquetes (M-3=1.01) y mejora M-7 (0.306) sin perder competitividad en M-9.

### Hallazgos Formales (SPEC-010)

- **H018**: Snapping implícito OSRM colapsa puntos fuera de red (0–28% entregas con vial < geodésico; seed 101 = 28%).
- **H019**: Instancias sin zonas sin cobertura (seeds 102–104) producen matrices viales coherentes.
- **H020**: En grid vial válido, ninguna estrategia supera CA-12; se documenta H0.

### Decisiones Clave (D020–D027)

- **D020**: Tres baselines semánticos (BL-O operacional, BL-T técnico, BL-C control).
- **D021**: Dominio Valparaíso único; SPEC-010 una sola spec (framework + primera comparación).
- **D022a**: M-10 = compacidad intra-cluster basada en **medoid** (no "centroide vial").
- **D023**: Normalización vial vía `/nearest` (proyección única previa) + M-12.
- **D024**: Artefactos experimentales congelados preservados como artefacto versionado + SHA-256; tests nunca tocan BD principal.
- **D025**: Calibración común pre-registrada en `config/experimental.php` (CA-11).
- **D026**: Factibilidad por rango presupuesto + análisis sensibilidad (360–720 min).
- **D027**: Selección por estrategia con veredicto mecánico; ninguna pasa CA-12 → H0 documentada.

### Knowledge Debt (KD-001–KD-004)

| KD | Descripción | Estado | Próxima evidencia |
|----|-------------|--------|-------------------|
| KD-001 | Función objetivo multi-criterio: ¿existe estrategia que mejore M-7 y M-9 simultáneamente? | Open | SPEC-011 / SPEC posterior |
| KD-002 | Acoplamiento estrategia–secuenciador: ¿cambia ranking B3 al variar secuenciador? | Open | SPEC-011 (parcial) + experimento factorial |
| KD-003 | Validación datos reales operación (PI-015/PI-005, BL-O medible) | Open | Datos reales / S4 |
| KD-004 | Validación externa geográfica (PI-013/PI-014, otro grafo OSRM) | Open | Segundo dominio |

---

## SPEC-011: Ordenamiento Intra-Ruta (VRP) — EN PLANIFICACIÓN

### Contexto Técnico

- **Harness heredado**: `AssignmentStrategy` + `AssignmentRunner` + `NeutralTourSequencer` (→ **BL-S**) + `AssignmentEvaluator` (M-1..M-12) + `ComparisonReporter`
- **Benchmark congelado**: 10 instancias comparación (seeds 101–110) + 3 calibración (201–203), Valparaíso, flota 4, capacidad = paquetes. SHA-256 verificado (D024).
- **Estrategia base**: **B3-NearestNeighbor** (mejor M-9=568.45 km, M-8=0.925 por evidencia descriptiva H020). *No es validación definitiva*: acoplamiento estrategia–secuenciador registrado como KD-002.
- **Secuenciador neutro (BL-S)**: Nearest-neighbor desde depósito, suboptimalidad uniforme (S1), domina trade-off M-7 observado.
- **SPEC-009 ya visualiza secuencia** → orden optimizado directamente visualizable (marcadores, flechas, panel).

### Hipótesis

**HYP-011-01**: El reemplazo del secuenciador neutro (BL-S) por heurísticas de optimización local (2-opt, Or-opt) sobre la asignación fija B3-NearestNeighbor mejorará el balance temporal (M-7) sin degradar el costo vial (M-9) ni la factibilidad (M-8), resolviendo el trade-off estructural identificado en SPEC-010.

### Metodología Planificada

**Hitos (H0–H4)**:

| Hito | Objetivo | Entregable |
|------|----------|------------|
| **H0** | Verificar estado heredado: benchmark, corridas, tests, extraer asignaciones B3 | Checklist verde |
| **H1** | Contrato secuenciador optimizado + 2-opt base | Código + tests determinismo |
| **H2** | Comparación completa: métodos × 10 instancias sobre asignación B3; reporte vs BL-S | Reporte comparativo con anclas |
| **H3** | Análisis: hallazgos H021+, decisiones, evaluación KD-001–KD-004 | Sección seguimiento KD en doc técnico |
| **H4** | Cierre: checklist, doc técnico, integración SPEC-009/UI, AGENTS.md, roadmap | Artefactos de cierre |

**Criterio de selección pre-registrado (vs BL-S)**: Mejora media y consistencia ≥70% sobre baseline BL-S en M-7 (principal), sin degradar M-9/M-8.

**Métodos a evaluar** (orden prioridad):
1. **2-opt** (simple, determinista, bien entendido)
2. **Or-opt** (relocalización de 2-3 nodos, complementario a 2-opt)
3. Variantes si presupuesto permite

### Validación Planificada

| Tipo | Criterio |
|------|----------|
| Técnica | Determinismo: 2 ejecuciones → salidas byte-idénticas |
| Técnica | Invariante de costo: 2-opt nunca empeora M-9 sobre neutro |
| Funcional | End-to-end: asignación B3 → 2-opt → reporte con anclas neutro |
| Funcional | Inspección visual secuencia optimizada en SPEC-009 |
| Estadística | Mejora media + consistencia ≥70% sobre BL-S (criterio pre-registrado) |
| Compatibilidad | Evaluaciones históricas intactas; benchmark congelado intacto |

### Seguimiento Knowledge Debt (Plan H3/H4)

| KD | Estado esperado | Decisión de cierre | Evidencia esperada |
|----|-----------------|-------------------|--------------------|
| KD-001 | Comprobar / reducir | ¿Ordenamiento mejora M-7 sin degradar M-9/M-8? | H021+, reporte ordenamiento |
| KD-002 | Reducir (no eliminar) | ¿Ranking B3 cambia al variar secuenciador? Factorial = SPEC condicional | H021+, análisis técnico |
| KD-003 | No analizado | Motivo: requiere datos reales, fuera alcance | — |
| KD-004 | No analizado | Motivo: requiere otro grafo OSRM, fuera alcance | — |

### Riesgos y Mitigaciones

| Riesgo | Impacto | Mitigación |
|--------|---------|------------|
| 2-opt no mejora M-7 suficiente | Medio | Medir; trade-off puede ser estructural (asignación), no del orden |
| Tamaño rutas (hasta 125 pkg) hace 2-opt costoso | Medio | Rutas balanceadas ceil(N/4); iteraciones acotadas |
| Integración secuencia (SPEC-009) exige cambios | Medio | Visualización ya consume `route_legs`; solo cambia orden generado |

### Entregables Esperados

**Backend**:
- Contrato extendido secuenciador + 2-opt, Or-opt
- Comando `experimental:sequence` (o extensión report) para ordenamiento
- Reporte comparativo neutro vs optimizado

**Evidencia**:
- Hallazgos H021+ con prueba/refutación HYP-011-01
- Decisiones nuevas (método seleccionado, criterio, alcance)
- **Sección seguimiento KD** en documento técnico: estado KD-001–KD-004
- Actualización evidence-matrix
- Documento técnico de cierre (→ `documento-tecnico-v5`)

---

## Conclusiones Generales

SPEC-010 construye el **primer framework experimental riguroso** de evaluación de estrategias de asignación en el proyecto: harness determinista, benchmark congelado versionado, calibración común, criterio de selección mecánico, preservación de artefactos (D024).

La evidencia **no permite selección automática** de estrategia (H0 de HYP-010-01), pero **ordena la evidencia descriptiva**: la construcción de rutas mejora costo y factibilidad a expensas del balance temporal, y el acoplamiento estrategia–secuenciador explica por qué la información vial no dominó en este diseño.

**B3-NearestNeighbor emerge como candidato natural para SPEC-011** por ser la mejor en M-9 y M-8 (media), con balance de paquetes correcto (M-3=1.011). El framework queda como base reutilizable para SPEC-011 y futuras estrategias.

SPEC-011 atacará directamente el **trade-off M-7 identificado como estructural**: el secuenciador neutro (BL-S) es subóptimo y domina la variabilidad temporal. El ordenamiento intra-ruta (2-opt, Or-opt) sobre la asignación fija B3 permitirá re-evaluar si la red vial aporta valor cuando el secuenciador la aprovecha (KD-002).

La **visualización SPEC-009 ya está preparada** para mostrar el resultado: marcadores numerados, flechas direccionales y panel de secuencia reflejarán el orden optimizado. El ciclo **Comparar → Comprender → Optimizar** se cierra.

---

## Trabajo Futuro Post-SPEC-011

1. **Función objetivo multi-criterio (KD-001)**: Balance (M-7) + Costo (M-9) + Factibilidad (M-8) en optimización conjunta.
2. **Experimento factorial asignación × secuenciador (KD-002 residual)**: Aislar efectos independientes.
3. **Validación datos reales / BL-O (KD-003)**: Interfaz asignación manual o datos históricos operador experto.
4. **Validación multi-ciudad / segundo grafo OSRM (KD-004)**: Santiago, Concepción.
5. **SPEC-010B (opcional)**: Familia A extendida con DBSCAN/HDBSCAN.
6. **Integración productiva**: Llevar framework a interfaz operador real.

---

### Tabla de Acrónimos

| Acrónimo | Significado |
|----------|-------------|
| BL-S | Baseline Sequencer (secuenciador neutro SPEC-010) |
| BL-T / BL-C / BL-O | Baseline técnico / control / operacional (D020) |
| CA | Criterio de Aceptación |
| CV | Coeficiente de Variación |
| KD | Knowledge Debt |
| M-x | Métrica del sistema |
| OSRM | Open Source Routing Machine |
| PI | Pregunta de Investigación |
| SPEC | Especificación formal del proyecto |
| TDI | Territorial Distortion Index |
| VRP | Vehicle Routing Problem |

---

*Documento generado a partir de los resultados de SPEC-010 (cerrada) y planificación SPEC-011 (en planificación). Hallazgos formales H018–H020, decisiones D020–D027, knowledge debt KD-001–KD-004, y evidence-matrix referenciados están documentados en `research/`. Próxima versión: `documento-tecnico-v5` tras cierre SPEC-011.*