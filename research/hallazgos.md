# Hallazgos Formales

*Registro acumulativo de conocimiento validado experimentalmente.*

Cada hallazgo tiene:
- **ID único**: H001, H002, ...
- **Enunciado**: Conclusión respaldada por evidencia.
- **Evidencia**: Experimentos, evaluaciones o SPECs que lo sustentan.
- **Impacto**: Consecuencia para el diseño del sistema o futuras investigaciones.
- **Preguntas que responde**: Referencias a PI-XXX.

---

## H001

**Enunciado**: La minimización de distancia recorrida no garantiza una distribución equilibrada de carga entre rutas.

**Evidencia**: SPEC-003, Evaluaciones 2, 4 y 6.

**Impacto**: Justifica incorporar métricas de balance operacional como criterio independiente de optimización.

**Preguntas que responde**: PI-001.

---

## H002

**Enunciado**: La selección del punto inicial de una ruta tiene un impacto significativo en la distancia total recorrida.

**Evidencia**: SPEC-004, Experimento 001.

**Impacto**: Motiva futuras estrategias de optimización geográfica del punto de partida.

**Preguntas que responde**: PI-002.

---

## H003

**Enunciado**: Las métricas globales de distancia promedio, cobertura territorial y desviación estándar son invariantes ante cambios en parámetros de detección de anomalías (threshold, ratio). Solo varían con la asignación de paquetes a rutas.

**Evidencia**: SPEC-004, Experimento 001 (Evaluaciones 2–7 comparten mismas métricas de ruta).

**Impacto**: Valida que el diseño experimental puede aislar el efecto de parámetros de anomalía sin necesidad de re-ejecutar asignaciones.

**Preguntas que responde**: PI-003.

---

## H004

**Enunciado**: El parámetro `ignored_delivery_ratio` es más discriminatorio que `near_delivery_threshold_km` para controlar la detección de anomalías. Threshold define el perímetro de búsqueda; ratio filtra la severidad.

**Evidencia**: SPEC-004, Experimento 001 (Evaluación 5 con ratio 1.5 detecta solo 4 anomalías vs 10 con ratio 2).

**Impacto**: Guía la calibración de sistemas de detección en producción: priorizar ajuste de ratio sobre threshold.

**Preguntas que responde**: PI-004.

---

## H005

**Enunciado**: La distribución de paquetes en el territorio de Valparaíso genera clusters de rutas con dispersión radicalmente distinta (Ruta A: radio 0.3 km vs Ruta E: radio 15.3 km), indicando heterogeneidad geográfica significativa.

**Evidencia**: SPEC-004, Experimento 001, sección de Rutas Destacadas.

**Impacto**: Sugiere que estrategias de optimización deben ser específicas por cluster, no uniformes para todas las rutas.

**Preguntas que responde**: PI-001, PI-005.

---

## H006

**Enunciado**: Las 10 entregas más cercanas a bodega (< 1 km) pertenecen exclusivamente a rutas del sector B, lo que sugiere una oportunidad de rediseño mediante rutas exprés locales para reducir penalidad operacional.

**Evidencia**: SPEC-004, Experimento 001 (Anomalías Detectadas, Evaluación #2).

**Impacto**: Abre línea de investigación en micro-ruteo local como estrategia de optimización.

**Preguntas que responde**: PI-005.

---

## H007

**Enunciado**: Las distancias sobre red vial son sistemáticamente mayores que las geodésicas en un factor de 1.62 (M001) para Gran Valparaíso, con variación por ruta entre 1.42 y 2.49 (M002).

**Evidencia**: SPEC-006, Exp002. 6 pares de evaluaciones (12 evaluaciones) comparando modo geodésico vs vial con OSRM.

**Impacto**: El uso de distancia geodésica subestima sistemáticamente los costos operacionales reales. Para planificación operativa se debe usar modo vial. Modo geodésico es aceptable solo para prototipado rápido.

**Preguntas que responde**: PI-006, PI-007, PI-008.

---

## H008

**Enunciado**: Las rutas que cruzan la bahía de Valparaíso presentan distorsión territorial crítica (TDI > 2.0, M006). En línea recta son ~23 km pero por carretera deben rodear toda la bahía (~58 km), más del doble.

**Evidencia**: SPEC-006, Exp002. Ruta D en ambas réplicas muestra TDI de 2.485 y 2.475.

**Impacto**: La geografía de Valparaíso (bahía, cerros, quebradas) genera distorsiones extremas que deben considerarse en el diseño de rutas. Las asignaciones geodésicas para sectores al otro lado de la bahía son inviables en la práctica.

**Preguntas que responde**: PI-007, PI-011.

---

## H009

**Enunciado**: En Gran Valparaíso, el 100% de las rutas tienen distorsión territorial anormal (TDI > 1.2). El 60% presenta distorsión alta o crítica.

**Evidencia**: SPEC-006, Exp002. M006: 0% normal, 40% elevada, 40% alta, 20% crítica.

**Impacto**: Ninguna ruta en Valparaíso puede considerarse libre de distorsión vial. La red vial afecta significativamente a todas las zonas del área metropolitana.

**Preguntas que responde**: PI-011.

---

## H010

**Enunciado**: El modo vial es ~330x más lento que el geodésico (~82s vs ~0.25s por evaluación) debido a ~1500 llamadas HTTP a OSRM.

**Evidencia**: SPEC-006, Exp002. Tiempos de ejecución registrados en evaluaciones 24–35.

**Impacto**: Para uso interactivo, se necesita optimización (caching, consultas por lote, o pre-cálculo). El modo geodésico es preferible para exploración iterativa.

**Preguntas que responde**: PI-012.

---

## H011

**Enunciado**: El almacenamiento de geometría vial OSRM incrementa el tamaño de `evaluation.json` de ~84 KB (sin route_legs) a ~132 KB (geodésico con route_legs, +57%) o ~2.3 MB (vial con route_legs, +2640%), debido a ~22,000 puntos de geometría para 155 legs.

**Evidencia**: SPEC-006A. Mediciones directas: baseline (84 KB), geodésico con route_legs (132 KB, 155 legs, 2 pts/leg), vial con route_legs (2.3 MB, 155 legs, 22,177 pts totales, promedio 143 pts/leg).

**Impacto**: 
1. El tamaño vial (2.3 MB) está dentro de lo aceptable para una respuesta de API que se carga una vez por evaluación (2-3s en 10 Mbps). No impacta el endpoint de listado (no incluye route_legs).
2. La estimación inicial de research.md (~200-300 KB) era precisa para modo geodésico pero subestima por ~10x el tamaño vial.
3. Para experimentos con datasets más grandes, el tamaño podría escalar linealmente (~15 KB por ruta por 10 entregas). Monitorear si supera 10 MB en producción.
4. No se requiere optimización inmediata, pero se registra para SPEC-008 (vista comparativa simultánea) donde podrían necesitarse ambas geometrías en una misma respuesta.

**Preguntas que responde**: PI-013.

## H012

**Enunciado**: La distancia vial total para 150 entregas en Valparaíso (5 rutas, 30 entregas/ruta) es 523.11 km, un 54.3% mayor que la distancia geodésica equivalente de 339.06 km, con una diferencia absoluta de +184 km.

**Evidencia**: SPEC-006A. Comparación directa Eval #18 (modo geodésico, 339.06 km) vs Eval #19 (mismo dataset, modo vial, 523.11 km). Mismo `parameters_hash`, único cambio `distance_mode`. Dataset Valparaíso Demo, 150 entregas, 5 rutas (A–E), 30 entregas/ruta.

**Desglose por ruta**:

| Ruta | Geodésico (km) | Vial (km) | Diferencia (km) | Factor |
|------|:-:|:-:|:-:|:-:|
| Ruta A | 37.87 | 53.78 | +15.91 | 1.42× |
| Ruta B | 91.46 | 126.07 | +34.61 | 1.38× |
| Ruta C | 107.09 | 176.05 | +68.96 | 1.64× |
| Ruta D | 36.35 | 72.80 | +36.45 | **2.00×** |
| Ruta E | 66.28 | 94.41 | +28.13 | 1.42× |
| **Total** | **339.06** | **523.11** | **+184.06** | **1.54×** |

**Impacto**:
1. La hipótesis de SPEC-006 (distancias viales sistemáticamente mayores que geodésicas) se confirma cuantitativamente con datos del SPEC-006A.
2. Ruta D duplica la distancia vial (factor 2.00×), consistente con el hallazgo H008 (Rutas que cruzan la bahía de Valparaíso tienen TDI crítico >2.0). Las 30 entregas de Ruta D generan 72.80 km viales vs solo 36.35 km geodésicos.
3. El factor promedio 1.54× para este dataset específico difiere del factor M001=1.62× reportado en H007/SPEC-006, sugiriendo que el factor varía con la distribución geográfica y asignación de entregas, no solo con la zona geográfica.
4. El impacto operacional es significativo: 184 km adicionales equivalen a ~3-4 horas de conducción extra por operación diaria.

**Preguntas que responde**: PI-006, PI-007, PI-008.

---

## V001–V006: Validaciones de Hallazgos Baseline con Red Vial

Todos los hallazgos H001–H006 del baseline (modo geodésico) fueron re-evaluados con modo vial. Ninguno se invalida.

| ID | Hallazgo Original | Estado | Evidencia |
|----|-------------------|--------|-----------|
| V001 | H001 (Balance) | **Válido** — balance_index = 1.0 en ambos modos | Exp002, Evaluaciones 24–35 |
| V002 | H002 (CV) | **Válido** — CV < 0.1 en modo vial | Exp002, Evaluaciones 24–35 |
| V003 | H003 (Invarianza) | **Válido** — cobertura territorial idéntica | Exp002, Evaluaciones 24–35 |
| V004 | H004 (Threshold) | **Válido** — detección de anomalías no afectada | Exp002, Evaluaciones 24–35 |
| V005 | H005 (Dispersión) | **Válido** — estructura de clusters idéntica | Exp002, Evaluaciones 24–35 |
| V006 | H006 (Micro-ruteo) | **Válido** — entregas cercanas en sector B | Exp002, Evaluaciones 24–35 |

**Implicancia**: Las conclusiones cualitativas del baseline (balance, invarianza, dispersión, anomalías) son robustas al cambio de modo de distancia. La estructura de hallazgos del sistema es estable.

**Preguntas que responde**: PI-010.

---

## H013

**Enunciado**: La validación de H1 (SplitView, SPEC-008) demostró que una evaluación vial contiene información suficiente para representar simultáneamente trayectorias geodésicas y viales mediante distintas interpretaciones visuales de los mismos `route_legs`. Sin embargo, las métricas cuantitativas (route_metrics, metrics_summary) continúan representando únicamente el modo utilizado durante la ejecución de la evaluación. Por lo tanto, la comparación visual de trayectorias y la comparación cuantitativa entre modelos constituyen problemas distintos.

**Evidencia**: SPEC-008 H1, Evaluation #14 (vial, 155 legs). `geodesicPolylines` se construyen desde `from_lat/lng → to_lat/lng` (disponible en todo leg), `vialPolylines` desde `geometry` OSRM (disponible en legs viales). Ambos paneles del SplitView muestran representaciones diferentes de los mismos datos. Las métricas de la tabla corresponden exclusivamente al modo vial (route_metrics de la evaluación, no del panel izquierdo).

**Impacto**:
1. SPEC-008 no necesita modificar su modelo de datos — el instrumento visual es válido con una sola evaluación vial.
2. La comparación cuantitativa entre modelos geodésico y vial requiere cargar dos evaluaciones pares (vía `evaluation_pairs` de EXP-002) y es un problema de diseño separado.
3. Las métricas mostradas bajo el mapa en modo split corresponden al modo de la evaluación, no al modo del panel. Esto debe documentarse explícitamente en el protocolo M4 para no confundir al observador.

**Preguntas que responde**: PI-016, PI-017.

---

## H014

**Enunciado**: La visualización comparativa simultánea (split view) reduce el esfuerzo de interpretación de diferencias entre modelos geodésico y vial, permitiendo al analista identificar rápidamente la ruta con mayor divergencia sin alternancia manual de modos.

**Evidencia**: SPEC-008, validación visual H2–H4. Observación del investigador: "La diferencia entre un modo y otro se demuestra increíblemente bien" y "Ahora resulta más fácil encontrar qué ruta presenta la mayor diferencia visual."

**Impacto**:
1. HYP-008-01 recibe respaldo cualitativo preliminar: el split view facilita la identificación de divergencias.
2. El instrumento visual cumple su función analítica, no solo decorativa.
3. La observación justifica proceder con M4 (medición cuantitativa de tiempo de identificación).

**Preguntas que responde**: PI-016.

---

## H015

**Enunciado**: El aislamiento de rutas (atenuación de no seleccionadas vs ocultación completa) aumenta la capacidad de análisis al reducir interferencia visual sin perder contexto geográfico, permitiendo inspeccionar una ruta individual dentro del entorno operacional completo.

**Evidencia**: SPEC-008, validación visual H3. Observación del investigador: "La función que más utilicé fue aislar una ruta" y "Permitió identificar una ruta correctamente, sin que las demás escondan el trazo en el mapa."

**Impacto**:
1. RF10 (atenuación en lugar de ocultación) se valida desde una perspectiva analítica: mantener las rutas atenuadas preserva el contexto geoespacial.
2. El aislamiento no es un adorno visual — cumple una función cognitiva concreta: reduce interferencia, mantiene contexto, permite inspección individual.
3. La función de aislamiento resultó ser la más utilizada durante la validación, sugiriendo que es la intervención de mayor valor analítico en SPEC-008.

**Preguntas que responde**: PI-016, PI-017.

---

## H016

**Enunciado**: El RoutePanel (listado interactivo con toggle on/off y aislamiento) aporta control analítico sin aumentar la carga cognitiva percibida, contradiciendo el riesgo de diseño identificado en la fase de planificación (PI-017: "más controles → más complejidad visual").

**Evidencia**: SPEC-008, validación visual H2–H4. Observación del investigador: "Estos controles no añaden ruido. Por el contrario, son muy útiles" y "Resultó muy útil. Creo que fue una buena decisión."

**Impacto**:
1. PI-017 recibe respuesta preliminar: el nivel de detalle visual implementado (panel + toggle + aislamiento) no introduce sobrecarga cognitiva.
2. La hipótesis de riesgo "más controles → más complejidad visual" no se cumple en este contexto experimental.
3. El panel se percibe como un complemento necesario, no como ruido visual, lo que valida la decisión de diseño D015.

**Preguntas que responde**: PI-017.

---

## H017

**Enunciado**: La ausencia de indicadores de dirección de recorrido (flechas, puntos numerados, secuencia de navegación) limita la interpretación operacional de las rutas, incluso cuando la comparación visual entre modelos geodésico y vial es efectiva.

**Evidencia**: SPEC-008, validación visual H2–H4. Observación del investigador: "No logro determinar qué dirección tomó la ruta" y sugerencias de solución: "Si existieran los puntos numerados o si la ruta tuviese forma de flechas, mostrando la dirección del movimiento."

**Impacto**:
1. La principal dificultad de uso no está en los controles ni en la visualización comparativa, sino en la comunicación de dirección y secuencia.
2. Se abre una nueva línea de investigación: ¿qué elementos visuales adicionales son necesarios para comunicar secuencia y dirección de una operación logística?
3. Potencial SPEC-009 enfocada en dirección de rutas, puntos numerados y secuencia de entregas.
4. Este hallazgo es más relevante para la evolución del proyecto que BUG-004 (defecto técnico heredado), porque revela una limitación del instrumento visual actual.

**Preguntas que responde**: PI-017 (abre futura investigación).

---

## H018

**Enunciado**: OSRM realiza un snapping implícito durante `table`: cuando un punto de entrega queda lejos de la red vial (fuera del área cubierta por la extracción OSM), OSRM proyecta el punto sobre la vía más cercana, pudiendo colapsar puntos distintos sobre el mismo segmento y producir distancias viales *menores* que la distancia geodésica — físicamente imposible en una red real.

**Evidencia**: SPEC-010, instancias del benchmark congelado (D016). Medición sobre las 10 instancias de comparación: 0–28% de las entregas por instancia quedan a >30% bajo la distancia geodésica del depósito (peor: seed 101 con 42/150 = 28%; seeds 102, 103, 104 limpias; seeds 105–110 entre 5 y 32/500). Caso concreto seed 101: dos puntos a 1.76 km geodésicos arrojan 0.02 km viales porque ambos colapsan sobre Avenida Altamirano (proyección a 1.4 y 3.1 km de su ubicación real).

**Impacto**:
1. Las matrices viales sin proyección explícita son inválidas para mediciones comparativas (M-7/M-8/M-9): distorsionan la variable dependiente.
2. La separación de la representación espacial (coordenadas originales) de la representación vial (coordenadas proyectadas) es necesaria: un punto de entrega representa una dirección accesible desde una vía, no un punto en un cerro.
3. Motiva la decisión **D023** (proyección vial única previa con `/nearest`) y la métrica de control de calidad **M-12** (distancia de proyección).

**Preguntas que responde**: PI-019 (condición de validez del modo vial), PI-012.

---

## H019

**Enunciado**: El snapping implícito de OSRM corrompe la matriz vial solo cuando el benchmark incluye zonas sin cobertura de red; las instancias cuyas entregas caen íntegramente en la red (seeds 102–104) producen matrices viales coherentes (distancia vial ≥ geodésica).

**Evidencia**: SPEC-010, medición de cobertura sobre las 10 instancias de comparación: seeds 102, 103, 104 = 0 puntos proyectados; seeds 105–110 = 1.6–6.4%; seed 101 = 28%.

**Impacto**:
1. Valida que la proyección vial es una transformación de observación (cambio de representación), no una corrección de datos defectuosos: la red vial es la que tiene cobertura parcial.
2. Permite cuantificar la severidad por instancia con M-12 y, si se desea, invalidar instancias que superen un umbral de proyección sin tocar el benchmark congelado.

**Preguntas que responde**: PI-012.

## H020

**Enunciado**: En el grid vial válido (post BUG-005), ninguna estrategia supera el criterio de selección pre-registrado (CA-12): las estrategias de ambas familias mejoran costo vial (M-9, +25% a +32% sobre el mejor baseline BL-T) y factibilidad (M-8, +7% a +32%), pero todas empeoran el balance temporal (M-7, -341% a -525%): la ventaja de costo no se mantiene en ≥70% de las instancias (consistencia M-9 = 0.6 < 0.7). Se documenta H0.

**Evidencia**: SPEC-010, reporte vial `comparison_vial_20260801_154453.json` (70 corridas, 10 instancias comparación × 7 estrategias; veredicto idéntico al reporte válido previo `comparison_vial_20260801_140448.json`):
- M-9 mean: BL-T=830.48, BL-C=1077.53, A1=588.90, A2=617.57, B1=595.16, B2=593.80, B3=568.45
- M-8 mean: BL-T=0.70, BL-C=0.60, A1=0.80, A2=0.75, B1=0.825, B2=0.875, B3=0.925
- M-7 mean: BL-T=0.2014, BL-C=0.0576, A1=0.31, A2=0.3058, B1=0.3599, B2=0.254, B3=0.2742
- Veredicto: todas reclaman M-8+M-9 (A2 solo M-9, +7.1% < umbral en M-8) pero consistencia M-9 = 0.6 → pasa = false. A2 no reclama 2 métricas.

**Impacto**:
1. HYP-010-01 (familia B construye rutas mejor balanceadas) no se confirma en este dominio: la familia B supera a la A en las tres métricas (B3 es la mejor en costo), pero ninguna supera el umbral + consistencia.
2. La comparación queda a nivel de evidencia descriptiva, no de selección automática: se debe decidir en evidencia qué estrategia continúa a SPEC-011 (ordenamiento intra-ruta), per spec §Criterio de Selección (H0).
3. M-7 revela un trade-off estructural: asignar para minimizar recorrido (savings/vecindad) concentra tiempo en pocas rutas; los baselines (especialmente BL-C, CV 0.058) son excepcionalmente balanceados porque asignan por cercanía al depósito/cluster sin considerar costo de tour.

**Preguntas que responde**: PI-019, HYP-010-01.

## H021

**Enunciado**: Bajo asignación B3 congelada y benchmark vial (10 instancias), 2-opt y Or-opt reducen M-9 aproximadamente 4.98% con consistencia 10/10 y sin degradar M-8 (media 0.925 igual a BL-S; 10/10 no peores), pero no alcanzan el umbral pre-registrado de 10% en M-9 y M-7 (+2.93% 2-opt; +0.65% Or-opt): ningún método califica → HYP-011-01 no se confirma (H0 documentada).

**Evidencia**: SPEC-011 H2/H3, reporte `sequencing_vial_20261227_010133.json` (30 corridas: BL-S, 2-opt, Or-opt × 10 instancias, vial; asignación B3 congelada):
- M-9 media: BL-S 568.4463, 2-opt 540.1576, Or-opt 540.1188 km (I: 2-opt +4.98%, Or-opt +4.98%; consistencia 10/10 ambos).
- M-7 media: BL-S 0.2742, 2-opt 0.2662 (+2.93%, cons. 7/10), Or-opt 0.2724 (+0.65%, cons. 4/10).
- M-8 media: 0.925 en los tres (guard M-8 OK; 10/10 instancias no peores).
- Criterio v2 congelado (`experimental.sequencer_selection`): `qualifying_metrics=[]`; `verdict=h0_documented`; sin selección formal.

**Impacto**:
1. El ordenamiento intra-ruta produce una mejora descriptiva consistente (~5% de distancia) sobre B3, pero insuficiente para superar el criterio pre-registrado; no se declara ganador.
2. La mejora de M-7 es pequeña y no alcanza el umbral: el trade-off M-7 ↔ M-8/M-9 no se resuelve (KD-001 pasa a Reduced).
3. 2-opt muestra mejor comportamiento descriptivo en M-7 (7/10 vs 4/10) que Or-opt, aunque el criterio no permite seleccionar.
4. En futuras publicaciones debe decirse "ambos redujeron la distancia ~5% bajo las condiciones evaluadas", no que fueron mejores algoritmos en general.

**Preguntas que responde**: PI-019 (extensión SPEC-011), HYP-011-01, KD-001.

---

## H022

**Enunciado**: Bajo los presupuestos congelados (`max_passes=25`, `max_evaluations=250000`), 2-opt converge en 40/40 rutas mientras Or-opt no converge en 14/40 (12 `max_passes`, 2 `max_evaluations`), y su costo computacional es mayor (M-11 medio 0.0468 s vs 0.0146 s de 2-opt; BL-S 0.0024 s) sin ventaja agregada en M-9 (~4.98% ambos).

**Evidencia**: SPEC-011 H2/H3, `search_diagnostics` del reporte `sequencing_vial_20261227_010133.json`:
- 2-opt: 40 rutas, converged 40, max_passes 0, max_evaluations 0; evaluaciones totales 588,480 (media 14,712; máx 46,500); pasadas totales 123.
- Or-opt: 40 rutas, converged 26, max_passes 12, max_evaluations 2; evaluaciones totales 3,763,260 (media 94,081.5; máx 250,000); pasadas totales 651.
- M-11 (tiempo de `sequence()` por instancia): media BL-S 0.0024 s, 2-opt 0.0146 s, Or-opt 0.0468 s; tiempo total de corrida 1.2936 s.
- Determinismo verificado: 30 corridas × 2 ejecuciones idénticas en tours/M-1..M-10/diagnóstico (M-11 excluido).

**Impacto**:
1. La comparación mide calidad de solución bajo un presupuesto de búsqueda definido, no optimalidad ni convergencia garantizada; los resultados de Or-opt deben interpretarse junto a su diagnóstico de terminación.
2. Or-opt no ofrece ventaja agregada en M-9 frente a 2-opt en este dominio y tiene mayor costo y terminaciones no convergentes; 2-opt es más favorable en M-7 y en determinismo de terminación (descriptivo, no selección formal).
3. El diagnóstico de terminación por ruta debe persistirse en la evidencia (H2) y ser observable vía SPEC-012 (D028); no se ajustan presupuestos post-hoc.

**Preguntas que responde**: PI-019 (extensión SPEC-011), T023 (M-11), KD-002.

---

## H023

**Enunciado**: La incorporación de marcadores numerados por orden de entrega, flechas direccionales sobre las polilíneas, iconos diferenciados de bodega/última entrega, panel de secuencia y popup de entrega permite interpretar la secuencia y dirección de una ruta en la visualización, resolviendo la limitación H017 sin degradar el rendimiento (300 marcadores <200 ms en build de producción) ni requerir recarga de datos al alternar modos.

**Evidencia**: SPEC-009 validación H8 (2026-12-27), `specs/009-route-sequence-interpretation/h8-validation.md` y capturas 01–05:
- Evaluación vial 13 (10 rutas × 30 entregas, 300 marcadores, 310 `route_legs`, 150 `deliveries`) y evaluación geodésica 5: CA1–CA9, CA11 y CA12 acreditados; CA10 corregido y revalidado (fallback sin `route_legs`/`deliveries` muestra "Sin datos de secuencia disponibles para esta evaluación").
- Flechas en ambos modos (174 geodésico / 271 vial en eval 13) y geometría OSRM en Ruta D (captura 02); aislamiento con atenuación 0.2 en marcadores y flechas (CA8); estado preservado simple↔split (CA9).
- CA11 en build de producción: mediana 115.05 ms (10 corridas; 9/10 <200 ms; 1ª en frío 558 ms).
- Fallback sin `route_legs`/`deliveries`: 0 marcadores/flechas/polilíneas, 1 bodega, sin crash; Comparativa/Vial deshabilitados.

**Impacto**:
1. H017 queda atendido mediante una respuesta aplicada (D019): la dirección y secuencia operacional son interpretables en modo simple y SplitView, en geodésico y vial.
2. PI-018 recibe respuesta aplicada; la pregunta sobre la *mejor* representación posible (comparación controlada de alternativas) queda abierta para investigación futura.
3. Se registran como deuda separada los warnings preexistentes de `MapsSection` (claves duplicadas) y el favicon 404, ajenos a los componentes de secuencia.

**Preguntas que responde**: PI-018.
