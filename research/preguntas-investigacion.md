# Preguntas de Investigación

*Líneas de investigación activas que guían el desarrollo del proyecto.*

Cada pregunta tiene:
- **ID único**: PI-001, PI-002, ...
- **Pregunta**: Formulación clara y acotada.
- **Estado**: Abierta / Respondida / En investigación.
- **Hallazgos relacionados**: Referencias a H-XXX.
- **Fase objetivo**: En qué fase del roadmap se abordará.

---

## PI-001

**Pregunta**: ¿Cómo afecta la distribución geográfica de paquetes al balance de carga entre rutas?

**Estado**: Respondida parcialmente.

**Hallazgos relacionados**: H001, H005.

**Fase objetivo**: Fase 4 — Optimización Algorítmica.

---

## PI-002

**Pregunta**: ¿Qué variables explican mejor la aparición de anomalías operacionales?

**Estado**: Respondida.

**Hallazgos relacionados**: H004.

**Fase objetivo**: Fase 3 — Experimentación (completada).

---

## PI-003

**Pregunta**: ¿Qué métricas del sistema son invariantes ante cambios en parámetros de evaluación y cuáles son sensibles?

**Estado**: Respondida.

**Hallazgos relacionados**: H003.

**Fase objetivo**: Fase 3 — Experimentación (completada).

---

## PI-004

**Pregunta**: ¿Cuál de los parámetros de detección de anomalías (threshold, ratio) tiene mayor impacto en los resultados?

**Estado**: Respondida.

**Hallazgos relacionados**: H004.

**Fase objetivo**: Fase 3 — Experimentación (completada).

---

## PI-005

**Pregunta**: ¿Es posible reducir la penalidad operacional mediante redespliegue de entregas cercanas a bodega en rutas dedicadas?

**Estado**: Abierta.

**Hallazgos relacionados**: H006.

**Fase objetivo**: Fase 4 — Optimización Algorítmica.

---

## PI-006

**Pregunta**: ¿Cuál es el impacto de reemplazar distancias geodésicas por distancias calculadas sobre una red vial real en las métricas operacionales del sistema?

**Estado**: En investigación.

**Hallazgos relacionados**: H001–H006, V001–V006.

**Fase objetivo**: SPEC-006.

---

## PI-007

**Pregunta**: ¿Qué métricas son más sensibles al cambio de modelo de distancia?

**Estado**: En investigación.

**Hallazgos relacionados**: H001–H006, V001–V006.

**Fase objetivo**: SPEC-006.

---

## PI-008

**Pregunta**: ¿Cuál es la diferencia promedio entre distancia geodésica y distancia vial para las evaluaciones existentes?

**Estado**: En investigación.

**Hallazgos relacionados**: M001, M002.

**Fase objetivo**: SPEC-006.

---

## PI-009

**Pregunta**: ¿Se mantienen los rankings relativos de calidad entre rutas después de incorporar una red vial real?

**Estado**: En investigación.

**Hallazgos relacionados**: M004.

**Fase objetivo**: SPEC-006.

---

## PI-010

**Pregunta**: ¿Qué hallazgos obtenidos previamente (H001–H006) permanecen válidos y cuáles deben revisarse?

**Estado**: En investigación.

**Hallazgos relacionados**: V001–V006, M005.

**Fase objetivo**: SPEC-006.

---

## PI-011

**Pregunta**: ¿Existen zonas geográficas cuya configuración vial produce sistemáticamente mayores costos operacionales que los estimados por distancia geodésica?

**Estado**: En investigación.

**Hallazgos relacionados**: M006, H008.

**Fase objetivo**: SPEC-006.

---

## PI-012

**Pregunta**: ¿Cuál es el impacto computacional de reemplazar cálculo geodésico local por consultas a red vial (OSRM) en el tiempo de ejecución de una evaluación completa?

**Estado**: En investigación.

**Hallazgos relacionados**: RNF2, execution_time_sec.

**Fase objetivo**: SPEC-006.

---

## PI-013

**Pregunta**: ¿Varía el factor de desvío geodésico-vial (M002) según la morfología urbana de una ciudad? (Valparaíso topografía compleja vs Santiago trama regular vs Concepción estructura policéntrica)

**Estado**: Abierta (futura).

**Hallazgos relacionados**: M002.

**Fase objetivo**: SPEC-008+.

---

## PI-014

**Pregunta**: ¿Cuál es el impacto de la extensión geográfica del grafo OSRM (ciudad, región o país completo) sobre el costo computacional y la estabilidad de las métricas de evaluación?

**Estado**: Abierta.

**Hallazgos relacionados**: D006.

**Fase objetivo**: SPEC-008+.

---

## PI-015

**Pregunta**: ¿El tamaño de `evaluation.json` con geometría vial (~2.3 MB para 150 entregas, 5 rutas) escala linealmente con el tamaño del dataset y requiere optimización (compresión, paginación, geometría simplificada) para datasets >1000 entregas?

**Estado**: Abierta.

**Hallazgos relacionados**: H011.

**Fase objetivo**: SPEC-008+.

---

## PI-016

**Pregunta**: ¿Cómo influye la visualización selectiva y comparativa de rutas en la capacidad de interpretar diferencias entre métricas geodésicas y viales?

**Estado**: Respondida parcialmente.

**Hallazgos relacionados**: H012, H013, H014, H015.

**Fase objetivo**: SPEC-008.

---

## PI-017

**Pregunta**: ¿Qué nivel de detalle visual es necesario para comunicar eficazmente diferencias operacionales entre modelos geodésicos y viales sin introducir sobrecarga cognitiva?

**Estado**: Respondida parcialmente.

**Hallazgos relacionados**: H012, H013, H015, H016, H017.

**Fase objetivo**: SPEC-008.

---

## PI-018

**Pregunta**: ¿Qué representación visual comunica más eficazmente la secuencia operacional y dirección de una ruta logística, manteniendo una carga cognitiva aceptable para el analista?

**Contexto**: H017 identificó que la principal limitación del instrumento visual actual no está en la comparación geodésico/vial ni en los controles de filtrado, sino en la ausencia de indicadores de dirección de recorrido. El observador reportó: "No logro determinar qué dirección tomó la ruta" y sugirió puntos numerados, flechas de dirección y secuencia textual de navegación como posibles soluciones.

**Naturaleza**: Tras SPEC-008, se reframea como una decisión de evolución de producto (no investigación abierta). D019 documenta la desviación: las soluciones propuestas (marcadores numerados, flechas direccionales, iconos inicio/fin) son patrones cartográficos universales, no hipótesis a validar experimentalmente.

**Posibles intervenciones a evaluar**:
- ✅ **Marcadores numerados por orden de entrega** — implementado en SPEC-009 (RF1)
- ✅ **Flechas direccionales sobre polilíneas** — implementado en SPEC-009 (RF2)
- ⚠️ Gradiente temporal de color (inicio→fin) — excluido en SPEC-009 (sin carga visual adicional)
- ❌ Animación secuencial del recorrido — excluido en SPEC-009 (Complejidad Incremental)
- ❌ Narrativa textual automática — excluido en SPEC-009 (Complejidad Incremental)
- ℹ️ Combinaciones híbridas — posible futura extensión post-SPEC-009

**Estado**: **Respondida parcialmente** — SPEC-009 implementa y valida funcionalmente (H8, 2026-12-27) una respuesta aplicada (marcadores numerados + flechas + iconos + panel + popup; H023). La pregunta de si es la *mejor* representación posible queda abierta para futuros estudios comparativos.

**Hallazgos relacionados**: H017, H023 (SPEC-009).

**Fase objetivo**: SPEC-009 (implementada y validada H8; cierre formal pendiente de revisión final).

---

## PI-019

**Pregunta**: ¿Qué estrategia de construcción de rutas iniciales produce la mejor distribución de paquetes entre vehículos —más balanceada y de menor costo operacional sobre red vial— en el dominio de Gran Valparaíso?

**Contexto**: El motor no posee algoritmo de asignación: las asignaciones medidas provienen de seeders deterministas (`RouteMeasurementDemoSeeder`) y la metadata reporta `algorithm: 'unknown'`. El problema real del proyecto (asignación manual de ~500 paquetes a 4 vehículos) nunca fue atacado. SPEC-010 abre el programa experimental: compara dos familias (particionado geográfico vs construcción de rutas) bajo condiciones idénticas.

**Naturaleza**: Investigación experimental formal (D018). Se prueba/refuta la hipótesis HYP-010-01 mediante benchmark multi-instancia determinista (D016, D002) sobre red vial real (H007–H012).

**Posibles estrategias a evaluar**:
- **Familia A — Particionado geográfico**: K-Means, Balanced K-Means, DBSCAN, HDBSCAN.
- **Familia B — Construcción de rutas**: Sweep, Clarke-Wright/Savings, Nearest-greedy.
- **Baselines (D020)**: BL-T (seeder técnico), BL-C (aleatorio control); BL-O (operador experto) como objetivo conceptual no medible aún (S4).

**Estado**: Cerrada — SPEC-010 (2026-08-02). El benchmark vial (70 corridas, 10 instancias × 7 estrategias) no confirma HYP-010-01: ninguna estrategia supera el criterio de selección pre-registrado (CA-12). La evidencia descriptiva (H020) muestra que la familia B supera a la A en las tres métricas operacionales (B3-NearestNeighbor es la mejor en M-9 y M-8), pero el trade-off estructural con M-7 (balance de tiempo) impide la selección automática. B3 queda como candidato natural a continuar en SPEC-011, decisión en evidencia.

**Hallazgos relacionados**: H001, H005, H006, H007–H009, H010, H012, H015; H018–H020 (nuevos, SPEC-010); H021–H022 (SPEC-011).

**Fase objetivo**: SPEC-010 (cerrada).

---

## PI-020

**Pregunta**: ¿Qué fracción del benchmark congelado (D016) queda fuera de la cobertura vial de la extracción OSM, y cómo cuantifica la proyección vial (D023) esa pérdida de representación por instancia?

**Contexto**: La medición de cobertura vial del benchmark (H018, H019) detectó 0–28% de entregas por instancia con distancia vial < geodésica, producto del snapping implícito de OSRM. D023 introduce la proyección vial previa con `/nearest` y la métrica M-12 (distancia de proyección: media, mediana, máximo, P95). PI-020 formaliza la pregunta de cuantificación: ¿la proyección preserva la estructura espacial de las instancias, o instancias con proyección extrema (p. ej. seed 101) deben marcarse para invalidación automática?

**Naturaleza**: Investigación experimental complementaria — control de calidad del instrumento de medición vial (no forma parte del criterio de selección CA-12).

**Estado**: Cerrada — SPEC-010 (2026-08-02). La evidencia de proyección del reporte vial (`comparison_vial_20260801_154453.json`, M-12 por instancia) cuantifica la pérdida de representación: seeds 102, 103 con proyección casi nula (media < 75 m); seeds 105–110 con media 1.0–1.8 km y máximos > 10 km; seed 101 con media 2.2 km y P95 3.3 km (la instancia más afectada). La proyección vial única (D023) con `/nearest` queda validada como control de calidad (M-12 fuera del criterio de selección CA-12); no se declara invalidación automática de instancias, pero seed 101 se señala como candidata a revisión en SPEC-011.

**Hallazgos relacionados**: H018, H019.

**Fase objetivo**: SPEC-010 (cerrada).
