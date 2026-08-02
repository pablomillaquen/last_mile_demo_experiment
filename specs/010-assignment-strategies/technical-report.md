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

## 6. Reproducibilidad

Cualquier lector debe poder repetir exactamente este experimento y obtener el mismo veredicto.

| Elemento | Valor |
|----------|-------|
| Repositorio | `enrutamiento_ultima_milla/last-mile-demo` |
| Commit de cierre | `b9d7d46` (SPEC-010: cierre H8) |
| Backend | PHP 8.2.31, Laravel Framework 12.62.0 |
| Frontend (no toca el experimento) | Next.js 14.2.18, React 18.3.1, TypeScript 5.4.5, Node 22 |
| OSRM | `osrm-routed` v5.27.1 (`last-mile-demo-osrm`) |
| Benchmark congelado (D024) | `backend/artifacts/benchmark/benchmark.json` + SHA-256 |
| SHA-256 del benchmark | `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792` |
| Configuración experimental | `backend/config/experimental.php` (flota 4, presupuesto 480, criterio 10%/2/70%) |

**Comandos para reproducir la evidencia**:

```bash
# 1. Regenerar/verificar el benchmark congelado (no modifica la BD)
php artisan experimental:benchmark        # genera las 13 instancias deterministas
php artisan baseline:verify               # compara BD contra el artefacto + SHA-256

# 2. Ejecutar el grid comparativo vial (7 estrategias × 10 instancias = 70 corridas)
php artisan experimental:run --strategy=all --mode=vial

# 3. Generar el reporte comparativo con veredicto mecánico (CA-12)
php artisan experimental:report --mode=vial

# 4. Análisis de sensibilidad de presupuesto (D026, T035)
php artisan experimental:sensitivity --mode=vial

# 5. Suite de tests (determinismo, capacidad, consistencia, veredicto)
php artisan test
```

**Resultado de la verificación de cierre** (2026-08-02):
- Suite: **12 tests / 177 assertions** en verde.
- `baseline:verify`: 13 instancias idénticas al artefacto congelado, SHA-256 OK.
- Grid vial: 70 corridas comparativas (seeds 101–110); **0 corridas** en las instancias de calibración (201–203).
- Reporte vial regenerado (`comparison_vial_20260802_004049.json`): veredicto idéntico al reporte de cierre original.

## 7. Descripción de métricas

- **M-1..M-6** (reutilizadas de SPEC-003): radio de cluster, separación mínima, balance_index, distancia a centroide, distancia a depósito, penalización operacional.
- **M-7** balance en tiempo: coeficiente de variación de la duración estimada por ruta (tour del secuenciador neutro).
- **M-8** factibilidad: fracción de rutas con duración ≤ presupuesto diario (480 min de referencia; por rango según D026).
- **M-9** costo vial del tour: suma de arcos viales del tour del secuenciador neutro.
- **M-10** compacidad: media ponderada de la distancia intra-cluster de cada paquete a su **medoid** de ruta (D022a).
- **M-11** tiempo de cómputo de la estrategia (PI-012).
- **M-12** distancia de proyección vial (control de calidad, D023).

## 8. Diseño experimental

- 7 estrategias × 10 instancias de comparación = **70 corridas** por modo.
- Modo vial: matrices OSRM `table` en batch (bloques 100×100, BUG-005 corregido) con caché en disco; fallback geodésico por par no resuelto.
- Secuenciador neutro fijo: nearest-neighbor desde depósito, idéntico a toda estrategia (S1).
- Determinismo verificado: corridas repetidas producen resultados idénticos (tests + reportes viales duplicados con veredicto idéntico).

## 9. Resultados

**Nota**: presentación objetiva de datos; interpretación en la sección 10.

### 9.1 Veredicto mecánico (CA-12), modo vial

| Estrategia | Mejora M-7 | Mejora M-8 | Mejora M-9 | Consist. M-9 | Pasa |
|------------|-----------|-----------|-----------|-------------|------|
| A1-KMeans | −438% | +14% | +29% | 0.6 | no |
| A2-BalancedKMeans | −431% | +7% | +26% | 0.6 | no |
| B1-Sweep | −525% | +18% | +28% | 0.6 | no |
| B2-ClarkeWright | −341% | +25% | +29% | 0.6 | no |
| B3-NearestNeighbor | −376% | +32% | +32% | 0.6 | no |

### 9.2 Agregados por estrategia (modo vial, media sobre 10 instancias)

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | M-3 | M-4 (km) | M-10 (km) |
|------------|---------|-----|---------|-----|---------|----------|
| BL-T | 0.2014 | 0.700 | 830.48 | 1.005 | 4.728 | 7.373 |
| BL-C | 0.0576 | 0.600 | 1077.53 | 1.005 | 6.917 | 10.834 |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | 2.679 | 2.857 | 5.361 |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | 1.011 | 3.797 | 6.505 |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | 1.011 | 4.085 | 7.254 |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | 1.011 | 3.209 | 5.856 |
| B3-NearestNeighbor | 0.2742 | 0.925 | 568.45 | 1.011 | 4.047 | 6.664 |

### 9.3 Sensibilidad de M-8 al presupuesto (D026)

| Estrategia | 360 | 480 | 720 |
|------------|-----|-----|-----|
| BL-T | 0.525 | 0.700 | 0.900 |
| BL-C | 0.450 | 0.600 | 0.650 |
| B1-Sweep | 0.675 | 0.825 | 0.975 |
| A1-KMeans | 0.650 | 0.800 | 1.000 |
| A2-BalancedKMeans | 0.650 | 0.750 | 1.000 |
| B2-ClarkeWright | 0.700 | 0.875 | 1.000 |
| B3-NearestNeighbor | 0.725 | 0.925 | 1.000 |

### 9.4 Rendimiento (T018, PI-012)

- Matriz 300×300 vial (seed 103): M-11 = 0.176 s con caché caliente; geodésica = 0.046 s (3.8×).
- El batch + caché contienen el costo vial (H010: ~330× sin lote/caché → 3.8× con lote/caché).

### 9.5 Proyección vial por instancia (M-12, D023)

- Seeds 102/103: proyección casi nula (media < 75 m) — cobertura vial total.
- Seeds 105–110: media 1.0–1.8 km, máximos > 10 km (instancias dispersas/muy dispersas).
- Seed 101: media 2.2 km, P95 3.3 km — la instancia más afectada por falta de cobertura.

## 10. Discusión de resultados

### 10.1 Por qué ninguna estrategia supera CA-12: el trade-off estructural

El veredicto mecánico (sección 9.1) es uniforme: **todas** las estrategias mejoran M-9 (costo vial) y M-8 (factibilidad), pero **todas** empeoran M-7 (balance de tiempo). Este no es un artefacto del criterio sino una propiedad estructural del problema de asignación bajo costo de recorrido:

- **Asignar para minimizar recorrido concentra tiempo.** Las estrategias que construyen rutas por cercanía/savings (familia B) y las que particionan por compacidad (A1) producen rutas cuya duración estimada varía mucho entre sí: pocas rutas absorben la mayor parte del recorrido (M-7 sube). Los baselines asignan sin considerar el costo del tour — BL-C, al asignar por cercanía al depósito y al azar, reparte el trabajo con CV = 0.058, excepcionalmente plano.
- **La consistencia confirma la no-dominancia**: la ventaja en costo (M-9) se mantiene en solo 6 de 10 instancias (0.6 < 0.7) en todas las estrategias. No hay una estrategia que domine de forma sistemática; hay estrategias que ganan "en promedio" pero no "de forma consistente".

### 10.2 Por qué B3 (geométrico) obtiene el mejor costo vial, superando a B2 (vial)

Este es el resultado más contraintuitivo de la SPEC: la hipótesis (HYP-010-01) predecía que la construcción con información vial (B2-ClarkeWright) dominaría a las geométricas. La evidencia dice lo contrario — B3 (nearest-neighbor, geométrico) logra M-9 = 568 km, el mejor del grid.

Interpretación: **M-9 se mide sobre el tour del secuenciador neutro, no sobre la ruta construida por la estrategia.** B3 construye cada ruta insertando el paquete más cercano al último punto — que es exactamente la misma heurística que usa el secuenciador neutro. La asignación de B3 está "pre-alineada" con el recorrido que luego se mide: sus rutas son lineales y eficientes bajo nearest-neighbor. B2-ClarkeWright, en cambio, optimiza los *savings* de la matriz vial durante la construcción, pero el secuenciador neutro reordena cada ruta con su propio nearest-neighbor geodésico desde el depósito, deshaciendo parcialmente la ventaja vial construida. El beneficio de la red vial de B2 se "filtra" a través de un secuenciador que no la usa.

Este resultado matiza HYP-010-01: la red vial sí importa (B2 mejora M-9 un 29% vs BL-T), pero el acoplamiento estrategia–secuenciador es decisivo. En SPEC-011 (ordenamiento optimizado), el efecto de la red vial durante la construcción podría reaparecer porque el secuenciador ya no será neutro.

### 10.3 Por qué el balance temporal empeora y qué significa para el negocio

M-7 (CV) sube de 0.058–0.20 (baselines) a 0.25–0.36 (estrategias). Para un operador real esto significa que, aunque el recorrido total baja ~30%, **las jornadas entre vehículos quedan desbalanceadas**: un vehículo trabaja muy por encima del presupuesto mientras otro termina temprano. El trade-off M-7 ↔ M-9/M-8 es la señal más importante para el negocio: no basta minimizar kilómetros; hay que decidir el peso del balance en la función objetivo. SPEC-010 mide el trade-off; SPEC-011 y la integración productiva deben resolverlo (p. ej. restricción dura de balance o función multi-objetivo).

### 10.4 Contraste interno de la familia B (T034)

B2 (vial, savings) y B3 (geométrico, nearest) superan a B1 (Sweep) en M-9 y M-8. Sweep es el más débil de la familia porque su barrido angular desde el depósito agrupa por ángulo, no por conectividad, produciendo rutas con peor recorrido. El hallazgo relevante es que **la información vial durante la construcción no es necesaria** para lograr buen costo en este dominio: B3 lo logra con pura geometría porque su heurística coincide con el secuenciador. La ventaja vial de B2 solo se materializa en M-9 cuando el ordenamiento la aprovecha (SPEC-011).

### 10.5 El rol del balance de paquetes (M-3) en el costo

A1-KMeans es la estrategia más compacta (M-10 = 5.36, M-4 = 2.86) pero la más desbalanceada en paquetes (M-3 = 2.68, una ruta duplica a la menor) y tiene el peor M-7 (0.31). El rebalanceo de A2 (M-3 = 1.01) corrige el balance de paquetes y mejora M-7 (0.306) sin perder competitividad en M-9 (+1.7% vs A1), pero A2 solo reclama M-9 (1 métrica) y no pasa el criterio. La lección: **compactar sin balancear carga no es suficiente**; el balance de paquetes y el balance de tiempo son dimensiones distintas que ambos importan.

## 11. Lecciones aprendidas

1. **Los algoritmos que reducen recorrido tienden a desbalancear carga.** Minimizar kilómetros concentra el tiempo en pocas rutas; el balance temporal (M-7) es una dimensión ortogonal que debe ser parte de la función objetivo, no una consecuencia.
2. **La calidad del benchmark y de la medición afecta más que la elección del algoritmo.** La proyección vial (D023), el batch/caché (RNF-3) y la corrección de BUG-005 (matriz completa) tuvieron más impacto en la validez de la comparación que cualquier estrategia individual.
3. **El secuenciador neutro permitió aislar la asignación, y su elección es parte del diseño.** El acoplamiento B3–secuenciador (sección 10.2) muestra que el método de recorrido no es neutral: puede favorecer o destruir a una estrategia. La decisión del secuenciador debe registrarse y su suboptimalidad uniforme debe ser explícita (S1).
4. **OSRM requiere proyección previa.** El snapping implícito de `table` distorsiona las métricas viales (H018); la proyección única con `/nearest` (D023) y el control de calidad M-12 son obligatorios antes de cualquier medición vial.
5. **Un resultado negativo es un resultado.** Documentar H0 (ninguna estrategia supera CA-12) con veredicto mecánico y sin re-interpretar los datos es más valioso que forzar un ganador: define exactamente el problema que SPEC-011 debe atacar.
6. **La preservación de artefactos importa más que la reproducibilidad (D024).** Tras la destrucción accidental de la BD (BUG-007), el benchmark congelado versionado + SHA-256 permitió restaurar la evidencia sin regenerarla.

## 12. Hallazgos formales

- **H018**: el snapping implícito de OSRM colapsa puntos fuera de la red vial (0–28% entregas con vial < geodésica; seed 101 = 28%).
- **H019**: las instancias sin zonas sin cobertura (seeds 102–104) producen matrices viales coherentes.
- **H020**: en el grid vial válido, ninguna estrategia supera CA-12; se documenta H0.

Detalle completo en `research/hallazgos.md`.

## 13. Limitaciones

- **Validez interna**: benchmark sintético (D001); refleja distribuciones modeladas, no datos reales.
- **Validez externa**: solo Gran Valparaíso (D021); no generalizable sin re-ejecutar el harness.
- **Validez de constructo**: M-9 mide "tour con secuenciador neutro", no el costo óptimo TSP; el orden intra-ruta se resuelve en SPEC-011.
- **Validez de conclusión**: 10 instancias limitan la potencia estadística; mitigado por umbral práctico + consistencia entre instancias.
- **BL-O** (operador experto) no es medible en esta spec (S4).

## 14. Conclusiones

SPEC-010 construye el harness de evaluación y ejecuta la primera comparación controlada. La evidencia no permite una **selección automática** de estrategia (H0 de HYP-010-01), pero sí ordena la evidencia descriptiva: la construcción de rutas mejora costo y factibilidad a expensas del balance temporal, y el acoplamiento estrategia–secuenciador explica por qué la información vial no dominó en este diseño. El framework queda como base reutilizable para SPEC-011 y futuras estrategias.

## 15. Trabajo futuro

Las líneas siguientes son **Knowledge Debt** (KD-001–KD-004 en `research/knowledge-debt.md`): preguntas válidas cuya evidencia actual no permite decidir, y que justifican abrir nuevas SPECs — no son una lista arbitraria de funcionalidades.

- **SPEC-011**: ordenamiento intra-ruta (VRP) sobre la estrategia seleccionada — B3-NearestNeighbor es el candidato natural por evidencia descriptiva; resuelve el trade-off M-7 del secuenciador neutro y permite re-evaluar el valor de la red vial durante la construcción (sección 10.2). **KD-002** se aborda parcialmente: SPEC-011 mide el efecto de reemplazar el secuenciador neutro por heurísticas de optimización sobre la estrategia seleccionada; según sus resultados podrá justificar la investigación factorial posterior (asignación × secuenciador) para aislar ambos efectos.
- **KD-001** — función objetivo multi-criterio: ¿existe una estrategia/objetivo que mejore balance (M-7) y costo (M-9) simultáneamente?
- **KD-003** — validación con datos reales de operación (PI-015/PI-005, BL-O medible).
- **KD-004** — validación externa geográfica (PI-013/PI-014, otro grafo OSRM).
- **SPEC-010B** (opcional): extensión de la Familia A con DBSCAN/HDBSCAN.

---

## Tabla de acrónimos

| Acrónimo | Significado |
|----------|-------------|
| ADR | Architecture Decision Record |
| BL-T / BL-C / BL-O | Baseline técnico / control / operacional (D020) |
| CA | Criterio de Aceptación |
| CV | Coeficiente de variación |
| EDSE | Evidence-Driven Software Evolution |
| M-x | Métrica |
| OSRM | Open Source Routing Machine |
| PI | Pregunta de Investigación |
| SPEC | Especificación de feature |
| TDI | Territorial Distortion Index |
| VRP | Vehicle Routing Problem |
