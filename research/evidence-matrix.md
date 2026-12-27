# Matriz de Evidencia

*Índice centralizado de todos los IDs del proyecto (hallazgos, preguntas, decisiones, contribuciones) con sus fuentes y evidencia asociada.*

## Mapa de Trazabilidad (PI → Experimento → Resultado → Hallazgo → Decisión → Cambio)

Cadena completa de evidencia: cada pregunta responde a un experimento que produce un resultado, formalizado en un hallazgo, gobernado por una decisión y traducido en un cambio del sistema. Las cadenas de PI-013/014/015 están abiertas (investigación futura) y se omiten; PI-018 tiene respuesta aplicada (H023) y deja abierta la comparación de representaciones.

| Pregunta | Experimento | Resultado | Hallazgo | Decisión | Cambio en el sistema |
|----------|-------------|-----------|----------|----------|----------------------|
| PI-019 | SPEC-010: grid vial (7 estrategias × 10 instancias, 70 corridas) | Ninguna estrategia supera CA-12; B3-NearestNeighbor mejor descriptivo (M-9=568.45 km, M-8=0.925); trade-off estructural M-7 ↔ M-8/M-9 | H020 | D020, D021, D025–D027 | Harness `AssignmentStrategy` + benchmark congelado; B3 candidato → SPEC-011 |
| PI-019 | SPEC-011: ordenamiento intra-ruta (BL-S, 2-opt, Or-opt × 10 instancias, 30 corridas; B3 congelada) | M-9 −4.98% ambos (cons. 10/10) sin degradar M-8; M-7 +2.93% (7/10) y +0.65% (4/10); ningún método supera umbral 10% → H0; 2-opt 40/40 converged, Or-opt 26/40 | H021, H022 | D029, D030 | TourSequencer + SequencingReporter + reporte sequencing consumible por SPEC-012 |
| PI-020 | SPEC-010: M-12 por instancia (`comparison_vial_*.json`) | Seeds 102/103 proyección casi nula (< 75 m); seeds 105–110 media 1.0–1.8 km (máx. > 10 km); seed 101 media 2.2 km, P95 3.3 km | H018, H019 | D023 | Proyección única `/nearest` previa a la matriz vial (D023) + control M-12 |
| PI-001 | SPEC-003: Evaluaciones 2,4,6 | Ruta más corta (B) no es la más equilibrada | H001 | D001 | Datasets sintéticos deterministas (motor de evaluación) |
| PI-002 | SPEC-004: Exp001 | — | H004 | — | — |
| PI-003 | SPEC-004: Exp001 | Evaluaciones 2–7 comparten métricas pese a variar parámetros | H003 | — | — |
| PI-004 | SPEC-004: Exp001 | — | H004 | — | — |
| PI-005 | SPEC-004: Exp001 | — | H006 | — | — (abierta) |
| PI-006 | SPEC-006: Exp002 | — | H007 | D006 | Grafo vial Gran Valparaíso (OSRM regional) |
| PI-007 | SPEC-006: Exp002 | — | H008 | D007 | DistanceService (Strategy Pattern geodésico/vial) |
| PI-008 | SPEC-006: Exp002 | — | H009 | — | — |
| PI-009 | SPEC-006: Exp002 | — | — | — | — |
| PI-010 | SPEC-006: Exp002 | H001–H006 persisten con red vial | V001–V006 | D010 | Framework de revalidación (V-categoría) |
| PI-011 | SPEC-006: Exp002 | — | H008, H009 | — | M006 TDI |
| PI-012 | SPEC-006: Exp002 | Modo vial ~82s vs geodésico ~0.25s (330×) | H010 | — | Batch + caché de matrices viales (RNF-3) |
| PI-015 | SPEC-006A | Eval vial 2.3MB route_legs (+2640%) | H011 | — | Escalabilidad de visualización vial |
| PI-016 | SPEC-008: Split view | Modos geodésico/vial se demuestran en split | H012–H015 | D015–D018 | Split view como intervención experimental |
| PI-017 | SPEC-008: validación visual | Aislar una ruta es la función más usada | H015–H017 | — | Controles de aislamiento |
| PI-018 | SPEC-008: validación visual + SPEC-009: validación H8 | Dirección no determinable (H017) → marcadores/flechas/panel validados CA1–CA12 | H017, H023 | D018, D019 | SPEC-009: marcadores numerados, flechas, iconos, panel de secuencia y popup; H8 con capturas 01–05 |

**Nota de completitud**: las celdas `—` indican que la cadena no está documentada formalmente en ese punto (estado de la pregunta en investigación/abierta, o sin decisión registrada). El mapa se completa a medida que cada pregunta se cierra con su decisión (patrón de PI-019/PI-020).

**Lectura**: el mapa conecta el conocimiento acumulado (hallazgos, decisiones) con los cambios concretos del sistema (especificaciones, código). Se actualiza al cerrar cada pregunta.

## Índice Central

| ID | Tipo | Fuente | Evidencia |
|----|------|--------|-----------|
| KD-001 | Knowledge Debt | `research/knowledge-debt.md` | SPEC-010 H020 + SPEC-011 H021, trade-off M-7↔M-8/M-9 reducido no resuelto |
| KD-002 | Knowledge Debt | `research/knowledge-debt.md` | SPEC-010 B2 vs B3 + SPEC-011 H021/H022, acoplamiento estrategia-secuenciador reducido no cuantificado |
| KD-003 | Knowledge Debt | `research/knowledge-debt.md` | SPEC-010, benchmark sintético, PI-015/PI-005 |
| KD-004 | Knowledge Debt | `research/knowledge-debt.md` | SPEC-010, dominio Valparaíso, PI-013/PI-014 |
| H001 | Hallazgo | `research/hallazgos.md` | SPEC-003, Evaluaciones 2,4,6 |
| H002 | Hallazgo | `research/hallazgos.md` | SPEC-004, Experimento 001 |
| H003 | Hallazgo | `research/hallazgos.md` | SPEC-004, Experimento 001 (Evaluaciones 2–7) |
| H004 | Hallazgo | `research/hallazgos.md` | SPEC-004, Experimento 001 (Evaluación 5) |
| H005 | Hallazgo | `research/hallazgos.md` | SPEC-004, Experimento 001 |
| H006 | Hallazgo | `research/hallazgos.md` | SPEC-004, Experimento 001 (Evaluación 2) |
| H007 | Hallazgo | `research/hallazgos.md` | SPEC-006, Exp002 (M001 = 1.62) |
| H008 | Hallazgo | `research/hallazgos.md` | SPEC-006, Exp002 (M006, Ruta D crítica 2.49) |
| H009 | Hallazgo | `research/hallazgos.md` | SPEC-006, Exp002 (0% rutas con TDI normal) |
| H010 | Hallazgo | `research/hallazgos.md` | SPEC-006, Exp002 (modo vial 330x más lento) |
| H023 | Hallazgo | `research/hallazgos.md` | SPEC-009 H8 — marcadores/flechas/panel/popup resuelven H017 (CA1–CA12; eval vial 13 / geodésica 5) |
| V001 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H001 persiste) |
| V002 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H002 persiste) |
| V003 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H003 persiste) |
| V004 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H004 persiste) |
| V005 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H005 persiste) |
| V006 | Validación | `research/hallazgos.md` | SPEC-006, Exp002 (H006 persiste) |
| PI-001 | Pregunta | `research/preguntas-investigacion.md` | Problema inicial, H001, H005 |
| PI-002 | Pregunta | `research/preguntas-investigacion.md` | Problema inicial, H004 |
| PI-003 | Pregunta | `research/preguntas-investigacion.md` | Problema inicial, H003 |
| PI-004 | Pregunta | `research/preguntas-investigacion.md` | Problema inicial, H004 |
| PI-005 | Pregunta | `research/preguntas-investigacion.md` | Problema inicial, H006 |
| PI-006 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M001 |
| PI-007 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M002 |
| PI-008 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M003 |
| PI-009 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M004 |
| PI-010 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, V001–V006, M005 |
| PI-011 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M006, H008 |
| PI-012 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, RNF2, execution_time_sec |
| PI-013 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, M002, investigación futura |
| PI-014 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006, D006, investigación futura |
| PI-015 | Pregunta | `research/preguntas-investigacion.md` | SPEC-006A, H011 |
| PI-016 | Pregunta | `research/preguntas-investigacion.md` | SPEC-008, H012–H015 |
| PI-017 | Pregunta | `research/preguntas-investigacion.md` | SPEC-008, H013, H015–H017 |
| PI-018 | Pregunta | `research/preguntas-investigacion.md` | SPEC-008, H017, dirección de recorrido |
| PI-019 | Pregunta | `research/preguntas-investigacion.md` | SPEC-010, HYP-010-01, D016, D018, D020, D021 |
| D001 | Decisión | `research/decisiones.md` | SPEC-001, Diseño metodológico |
| D002 | Decisión | `research/decisiones.md` | SPEC-002, Motor de evaluación |
| D003 | Decisión | `research/decisiones.md` | SPEC-004, ExperimentRepository |
| D004 | Decisión | `research/decisiones.md` | SPEC-004, data-model.md |
| D005 | Decisión | `research/decisiones.md` | SPEC-005, contracts/documento-tecnico.md |
| D006 | Decisión | `research/decisiones.md` | SPEC-006 — Gran Valparaíso coverage |
| D007 | Decisión | `research/decisiones.md` | SPEC-006 — DistanceService Strategy Pattern |
| D008 | Decisión | `research/decisiones.md` | SPEC-006 — parameters_hash linking |
| D009 | Decisión | `research/decisiones.md` | SPEC-006 — Preservar artefactos experimentales (BUG-001) |
| D010 | Decisión | `research/decisiones.md` | SPEC-007 — Versionado acumulativo de publicaciones |
| D011 | Decisión | `research/decisiones.md` | SPEC-007 — Documento técnico como fuente de verdad |
| D012 | Decisión | `research/decisiones.md` | SPEC-007 — Separación conocimiento acumulado vs comunicación publicada |
| D013 | Decisión | `research/decisiones.md` | PUB-002 reescritura completa ante SPEC-008 |
| D014 | Decisión | `research/decisiones.md` | PUB-001 como estándar editorial |
| D015 | Decisión | `research/decisiones.md` | SPEC-008 — Split view como intervención experimental |
| D016 | Decisión | `research/decisiones.md` | SPEC-008 — M4 como evaluación exploratoria, no controlada |
| D017 | Decisión | `research/decisiones.md` | Inmutabilidad de documentos técnicos publicados |
| D018 | Decisión | `research/decisiones.md` | SPEC-008 — Visualizaciones como intervenciones experimentales competidoras |
| D019 | Decisión | `research/decisiones.md` | SPEC-009 — Evolución productiva de la visualización (desviación de D018) |
| D020 | Decisión | `research/decisiones.md` | SPEC-010 — Tres baselines semánticos (operacional/técnico/control) |
| D021 | Decisión | `research/decisiones.md` | SPEC-010 — Dominio Valparaíso + spec única (framework y primera comparación) |
| D022 | Decisión | `research/decisiones.md` | SPEC-010 — Definición matemática de M-10 (compacidad) se fija en H4; "centroide vial" prohibido |
| D022a | Decisión | `research/decisiones.md` | SPEC-010 — M-10 = compacidad intra-cluster basada en medoid (decisión formal de H4) |
| D023 | Decisión | `research/decisiones.md` | SPEC-010 — Normalización vial de puntos de entrega (proyección única previa con `/nearest`) |
| D024 | Decisión | `research/decisiones.md` | SPEC-010 — Artefactos congelados independientes de la BD (preservación > reproducibilidad) |
| D025 | Decisión | `research/decisiones.md` | SPEC-010 — Protocolo de calibración común ejecutado con parámetros congelados (CA-11) |
| D026 | Decisión | `research/decisiones.md` | SPEC-010 — Factibilidad por rango de presupuesto + análisis de sensibilidad (S3, T035) |
| D027 | Decisión | `research/decisiones.md` | SPEC-010 — Selección por estrategia, veredicto mecánico; ninguna pasa CA-12 (H0) |
| D028 | Decisión | `research/decisiones.md` | SPEC-012 — Observabilidad experimental; todo experimento con evidencia debe ser observable (D028) |
| D029 | Decisión | `research/decisiones.md` | SPEC-011 — Criterio pre-registrado/congelado H2 + diagnóstico de búsqueda por ruta |
| D030 | Decisión | `research/decisiones.md` | SPEC-011 — H3: HYP-011-01 no confirmada (H0); sin selección; KD-001/KD-002 Reduced; factorial no automático |
| BUG-001 | Bug | `research/bugs.md` | Exp001 modificado por `experiments:sync` — inmutable agregado |
| BUG-002 | Bug | `research/bugs.md` | Mapa sin geometría vial OSRM — RESUELTO (SPEC-007) |
| BUG-003 | Bug | `research/bugs.md` | Falta selector visual geodésico/vial — RESUELTO (SPEC-007) |
| BUG-004 | Bug | `research/bugs.md` | RoutePanel no actuaba sobre MapView en modo simple — RESUELTO (SPEC-008) |
| BUG-005 | Bug | `research/bugs.md` | Matriz vial incompleta (bloques diagonales, inter-bloque en 0) — RESUELTO (SPEC-010) |
| BUG-006 | Bug | `research/bugs.md` | Reporte vial con distancias geodésicas válidas pero duraciones null — RESUELTO (SPEC-010) |
| BUG-007 | Bug | `research/bugs.md` | Suite borraba la BD principal (phpunit env sin force) — CERRADO (2026-08-01) |
| BUG-008 | Bug | `research/bugs.md` | Evaluaciones históricas incompletas (output_path + route_legs) — CERRADO (2026-08-01) |
| BUG-009 | Bug | `research/bugs.md` | Modo vial ausente en mapas — CERRADO (2026-08-01) |
| C001 | Contribución | `research/contribuciones.md` | SPEC-001, SPEC-002, SPEC-003, SPEC-004 |
| C002 | Contribución | `research/contribuciones.md` | SPEC-003, SPEC-004 |
| C003 | Contribución | `research/contribuciones.md` | SPEC-004, data-model.md |
| C004 | Contribución | `research/contribuciones.md` | SPEC-006 — Revalidation framework (categoría V) |
| C005 | Contribución | `research/contribuciones.md` | SPEC-006 — M006 Territorial Distortion Index |

## Matriz Hallazgo → Evidencia Específica

| Hallazgo | Evidencia |
|----------|-----------|
| H001 | SPEC-003: Evaluaciones 2,4,6 muestran que la ruta más corta (B) no es la más equilibrada |
| H002 | SPEC-004: Exp001 — rutas con punto de inicio distinto varían hasta 15% en distancia total |
| H003 | SPEC-004: Exp001 — Evaluaciones 2–7 comparten métricas de ruta pese a variar threshold/ratio/seed |
| H004 | SPEC-004: Exp001 — Eval 5 (ratio 1.5) detecta 4 anomalías; Eval 2 (ratio 2) detecta 10 |
| H005 | SPEC-004: Exp001 — Rutas A (0.3 km radio) vs E (15.3 km radio) en misma operación |
| H006 | SPEC-004: Exp001 — Anomalías: 10 entregas < 1 km de bodega, todas en sector B |
| H007 | SPEC-006: Exp002 — M001 = 1.6248, distancias viales 62.5% mayores que geodésicas |
| H008 | SPEC-006: Exp002 — Rutas que cruzan bahía de Valparaíso (Ruta D) tienen TDI crítico > 2.0 |
| H009 | SPEC-006: Exp002 — 0% de rutas con TDI normal (≤1.2); 60% alta o crítica |
| H010 | SPEC-006: Exp002 — Modo vial ~82s vs geodésico ~0.25s (330x más lento) |
| H011 | SPEC-006A: evaluation.json 84KB→132KB (geo route_legs) → 2.3MB (vial route_legs, +2640%) |
| H012 | SPEC-006A: Eval #18 (geodésico 339 km) vs Eval #19 (vial 523 km), +54.3%. Ruta D 2.00×. |
| H013 | SPEC-008 H1: Evaluation #14 vial. geodesicPolylines desde from/to lat/lng. vialPolylines desde geometry OSRM. |
| H014 | SPEC-008 validación visual: "La diferencia entre modos se demuestra increíblemente bien" |
| H015 | SPEC-008 validación visual: "La función que más utilicé fue aislar una ruta" |
| H016 | SPEC-008 validación visual: "Estos controles no añaden ruido, son muy útiles" |
| H017 | SPEC-008 validación visual: "No logro determinar qué dirección tomó la ruta" |
| H018 | SPEC-010 — Snapping implícito de OSRM colapsa puntos fuera de la red vial (0–28% entregas con vial < geodésica) |
| H019 | SPEC-010 — Instancias sin zonas sin cobertura (seeds 102–104) producen matrices viales coherentes |
| H020 | SPEC-010 — Ninguna estrategia supera CA-12 en el grid vial válido; se documenta H0 |
| H021 | SPEC-011 — 2-opt/Or-opt M-9 −4.98% consistente 10/10 sin degradar M-8; M-7 +2.93%/+0.65% <10%; ningún método califica (H0) |
| H022 | SPEC-011 — 2-opt converge 40/40; Or-opt 26/40 (12 max_passes, 2 max_evaluations); M-11 0.0146s vs 0.0468s |
| H023 | SPEC-009 H8 — marcadores numerados, flechas, iconos, panel y popup resuelven H017; CA1–CA12 acreditados (CA11 producción mediana 115.05 ms; CA10 fallback corregido) |

## Matriz Pregunta → Hallazgos → Contribución

| Pregunta | Hallazgos | Contribución |
|----------|-----------|-------------|
| PI-001 | H001, H005 | C001, C003 |
| PI-002 | H004 | C002 |
| PI-003 | H003 | C003 |
| PI-004 | H004 | C002 |
| PI-005 | H006 | C001, C002 |
| PI-006 | H007, M001 | C004 |
| PI-007 | H007, H008, M002 | C005 |
| PI-008 | H007, M003 | C004 |
| PI-009 | M004 | C004 |
| PI-010 | V001–V006 | C004 |
| PI-011 | H008, H009, M006 | C005 |
| PI-012 | H010 | C004 |
| PI-013 | H012 | C005 |
| PI-014 | pendiente | C004 |
| PI-015 | H011 | C005 |
| PI-016 | H012, H013, H014, H015 | — |
| PI-017 | H013, H015, H016, H017 | — |
| PI-018 | H017, H023 | — |
| PI-019 | H001, H005, H006, H007–H010, H012, H018–H022 | — |
| PI-020 | H018, H019 | — |

## Knowledge Debt

*Artifacto propuesto en EDSE. Definición, criterios estrictos de creación y distinción vs deuda documental: ver `research/knowledge-debt.md` y skill EDSE.*

| ID | PI origen | Estado | Evidencia | Insuficiencia | Próxima evidencia esperada |
|----|-----------|--------|-----------|---------------|----------------------------|
| KD-001 | PI-019 | Reduced | H020 + H021: M-9 −4.98% (10/10) sin degradar M-8; M-7 +2.93%/+0.65% (<10%) | No elimina el trade-off; falta función objetivo multi-criterio | Función objetivo multi-criterio / restricción explícita de balance |
| KD-002 | PI-019 | Reduced | H021/H022: efecto del secuenciador aislado sobre B3 fija; no ranking ni interacción A×B | No cuantifica cuánto aporta la estrategia vs el secuenciador | Factorial asignación × secuenciador (condicional, no automático) |
| KD-003 | PI-015, PI-005 | Open | Harness válido sobre benchmark sintético | No demuestra resultados con datos reales de operación | Datos reales / BL-O |
| KD-004 | PI-013, PI-014 | Open | Resultados válidos en Gran Valparaíso | No responde si generaliza a otra morfología vial | Segundo dominio / otro grafo OSRM |

**Nota**: las celdas `—` del Mapa de Trazabilidad (sección superior) son **deuda documental** (cadena no registrada formalmente), no Knowledge Debt. Para que un `—` sea KD deben cumplirse los cinco criterios estrictos (PI explícita + experimento ejecutado + evidencia + insuficiencia + nueva investigación). Registro de deuda documental: `research/knowledge-debt.md` §"No es KD". Estados del ciclo de vida (Open / Reduced / Resolved / Refuted / Archived) y regla de revisión periódica: ver `research/knowledge-debt.md`.

## Estado de IDs

| Tipo | Total | Pendientes |
|------|-------|------------|
| Hallazgos | 23 (H001–H023) | — |
| Preguntas | 20 (PI-001–PI-020) | PI-013, PI-014, PI-015 investigación futura; PI-016, PI-017, PI-018 respondidas parcialmente; PI-019, PI-020 cerradas (SPEC-010) |
| Decisiones | 30 (D001–D030) | — |
| Contribuciones | 5 (C001–C005) | — |
| Validaciones | 6 (V001–V006) | — |
| Knowledge Debt | 4 (KD-001–KD-004) | KD-001 Reduced, KD-002 Reduced, KD-003 Open, KD-004 Open |
| Bugs | 9 (BUG-001—BUG-009) | Todos cerrados |
