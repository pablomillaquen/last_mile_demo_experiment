# PUB-004 — LinkedIn Post

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v4 (SPEC-010, SPEC-011)

---

## Post Principal

🧪 **Cuando la evidencia dice "nadie gana": Mi experimento con 7 estrategias de asignación de rutas**

Llevo meses construyendo un laboratorio de última milla: métricas, red vial real (OSRM), visual analytics. En SPEC-010 abordé la pregunta central: **¿cómo asignar automáticamente ~500 paquetes a 4 vehículos?**

### El setup: rigor sobre opiniones

- **7 estrategias**: 2 baselines + 2 particionadas (KMeans) + 3 constructoras (Sweep, Clarke-Wright, Nearest Neighbor)
- **10 instancias** congeladas (seeds fijas, Valparaíso, 150–500 paquetes), benchmark versionado + SHA-256
- **Proyección vial única** `/nearest` antes de matriz OSRM (elimina snapping implícito que corrompe métricas)
- **Calibración común pre-registrada** en config, congelada antes de correr
- **Criterio de selección mecánico (CA-12)**: ≥10% mejora en ≥2 métricas + consistencia ≥70%
- **70 corridas vial**, deterministas, reproductibles por cualquiera

### El veredicto: H0 📋

```
Ninguna estrategia supera CA-12.
Todas mejoran costo (M-9: -26% a -32%) y factibilidad (M-8: +7% a +32%).
TODAS empeoran balance temporal (M-7: -341% a -525%).
Consistencia M-9 = 0.6 < 0.7 en todas.
```

**B3-NearestNeighbor** es la mejor en costo (568 km vs 830 baseline) y factibilidad (0.925), pero no pasa el umbral de consistencia.

### Lo que aprendí (más valioso que un "ganador")

1. **Trade-off estructural M-7 ↔ M-9**: Asignar para minimizar kilómetros **concentra el tiempo en pocas rutas**. El baseline aleatorio (BL-C, CV=0.058) es el más balanceado porque *no optimiza el tour*. Para el negocio: hay que decidir el peso del balance en la función objetivo.

2. **Por qué lo geométrico (B3) gana a lo vial (B2)**: B3 construye rutas con *nearest-to-last*. El secuenciador neutro usa *nearest-neighbor desde depósito*. **Son la misma heurística**. La ventaja vial de Clarke-Wright se "filtra" por un secuenciador que no la usa. En SPEC-011 (2-opt/Or-opt) esto puede cambiar.

3. **Balance de paquetes (M-3) importa**: KMeans compacto pero desbalanceado (M-3=2.68) → peor balance temporal. Balanced KMeans (M-3=1.01) corrige esto sin perder costo.

4. **OSRM miente si no lo controlas (H018)**: Snapping implícito → distancias viales < geodésicas (imposible). 28% entregas afectadas en peor caso. Solución: proyección única `/nearest` + métrica control M-12.

### Knowledge Debt honesto (KD-001 a KD-004)

| KD | Pregunta | Estado |
|----|----------|--------|
| KD-001 | ¿Función multi-objetivo que mejore balance Y costo? | Open → SPEC-011 |
| KD-002 | ¿Cambia ranking B3 si varío secuenciador? | Open → SPEC-011 (parcial) |
| KD-003 | Validación datos reales operador experto | No analizado (fuera alcance) |
| KD-004 | Validación Santiago/otro grafo OSRM | No analizado (fuera alcance) |

**Regla**: Solo marco KD como comprobado/refutado si la evidencia del spec lo demuestra. Si no, "no analizado + motivo". Nada de "futuro trabajo" vago.

### Próximo: SPEC-011 (Ordenamiento Intra-Ruta / VRP)

- Baseline: BL-S (secuenciador neutro actual)
- Métodos: 2-opt → Or-opt sobre asignación fija B3
- Criterio: Mejora M-7 + consistencia ≥70% sin degradar M-9/M-8
- Visualización lista: SPEC-009 ya muestra marcadores numerados, flechas, panel secuencia

### Reproducibilidad real

```bash
git checkout b9d7d46
php artisan experimental:benchmark
php artisan baseline:verify   # SHA-256 OK
php artisan experimental:run --strategy=all --mode=vial
php artisan experimental:report --mode=vial  # Veredicto idéntico
php artisan test              # 12 tests / 177 assertions
```

---

#LastMileLogistics #VehicleRoutingProblem #OperationsResearch #OSRM #EvidenceDriven #ReproducibleResearch #KnowledgeDebt #Laravel #TypeScript

---

## Variante Técnica (Thread)

1/7 🧪 SPEC-010: 7 estrategias × 10 instancias × modo vial = 70 corridas deterministas. Benchmark congelado SHA-256 `3d66465f...`. Criterio CA-12 pre-registrado, aplicado mecánicamente.

2/7 📊 Veredicto: H0. Todas mejoran M-9 (costo: -26% a -32%) y M-8 (factibilidad: +7% a +32%). TODAS empeoran M-7 (balance temporal: -341% a -525%). Consistencia 0.6 < 0.7.

3/7 ⚖️ Trade-off estructural: Minimizar recorrido concentra tiempo. BL-C (aleatorio, CV=0.058) es más balanceado que cualquier estrategia que optimice tour. Negocio debe ponderar balance vs costo.

4/7 🎯 B3 (NearestNeighbor, geométrico) supera a B2 (Clarke-Wright, vial) en M-9. ¿Por qué? B3 usa *nearest-to-last* = misma heurística que secuenciador neutro (*nearest-neighbor desde depósito*). Ventaja vial de B2 se pierde en re-ordenamiento.

5/7 🛣️ H018: OSRM snapping implícito corrompe matriz vial (vial < geodésico = imposible). 28% entregas en seed 101. Fix: proyección única `/nearest` previa + M-12 control calidad (D023).

6/7 📋 Knowledge Debt honesto: KD-001 (multi-objetivo), KD-002 (acoplamiento estrategia-secuenciador), KD-003 (datos reales), KD-004 (multi-ciudad). Solo marco comprobado/refutado si evidencia lo demuestra.

7/7 🔜 SPEC-011: 2-opt/Or-opt sobre asignación B3 fija. Baseline BL-S (secuenciador neutro). Criterio: mejora M-7 consistente sin degradar M-9/M-8. Visualización SPEC-009 lista para mostrar orden optimizado.

---

## Variante Reflexión Metodológica

> "No hay ganador automático. La evidencia dice H0. Y eso está bien."

En investigación aplicada, a menudo queremos un ganador. Pero **un resultado negativo bien documentado vale más que un ganador forzado**.

SPEC-010 no elige estrategia por "sentido común". Construye el experimento, lo corre, publica el veredicto mecánico. H0 define exactamente qué debe resolver SPEC-011: el secuenciador neutro es el cuello de botella del balance temporal.

La **preservación de artefactos (D024)** asegura que dentro de 6 meses, cualquiera pueda verificar que las mismas 10 instancias produjeron este veredicto. La BD es descartable; el artefacto versionado es la evidencia.

Esto es **Evidence-Driven Software Evolution** en acción: cada spec cierra con evidencia, no con opiniones. El conocimiento se acumula en `research/` (hallazgos, decisiones, KD), no en la cabeza de nadie.

---

*Technical report: `specs/010-assignment-strategies/technical-report.md`. Plan SPEC-011: `specs/011-route-ordering/plan.md`. Hallazgos H018–H020, Decisiones D020–D027, KD-001–KD-004 en `research/`.*