# Registro de Decisiones

*Decisiones arquitectónicas, metodológicas y de diseño documentadas para trazabilidad futura.*

Formato basado en ADR (Architecture Decision Records).

---

## D001

**Decisión**: Utilizar datasets sintéticos controlados para todas las evaluaciones.

**Contexto**: Se requiere reproducibilidad total de experimentos y capacidad de generar escenarios específicos.

**Razón**: Los datos sintéticos permiten aislar variables, replicar resultados exactos y eliminar dependencias de fuentes externas.

**Impacto**: Los resultados son comparables entre experimentos, pero la generalización a operaciones reales debe validarse por separado.

**Fecha**: 2026-06-10

---

## D002

**Decisión**: Implementar motor de evaluación como proceso determinista (sin aleatoriedad).

**Contexto**: Las evaluaciones deben producir resultados idénticos al re-ejecutarse con los mismos parámetros.

**Razón**: Eliminar varianza no controlada que dificulte la comparación entre experimentos.

**Impacto**: Simplifica el diseño experimental. Cualquier diferencia entre evaluaciones es atribuible exclusivamente a cambios en parámetros o asignación.

**Fecha**: 2026-06-12

---

## D003

**Decisión**: Filesystem como fuente de verdad para experimentos; base de datos como caché de lectura.

**Contexto**: Los experimentos deben versionarse con git y ser portables entre entornos.

**Razón**: Git proporciona trazabilidad, diff, branching y recuperación sin depender de la base de datos.

**Impacto**: Los experimentos se crean y modifican como archivos; sync command actualiza la DB. La DB nunca es la fuente primaria.

**Fecha**: 2026-06-19

---

## D004

**Decisión**: No incluir foreign key `experiment_id` en la tabla de evaluaciones. Usar `JSON_CONTAINS` sobre `evaluation_ids` en experimentos.

**Contexto**: Una evaluación puede pertenecer a múltiples experimentos; forzar FK crearía dependencias unidireccionales.

**Razón**: Mantener evaluaciones independientes de experimentos permite reutilizarlas en múltiples análisis sin migraciones.

**Impacto**: Las consultas de trazabilidad inversa requieren `JSON_CONTAINS` en lugar de JOIN directo. Aceptable para el volumen actual (< 100 evaluaciones).

**Fecha**: 2026-06-19

---

## D005

**Decisión**: Separar Resultados (datos) de Análisis (interpretaciones) en el documento técnico.

**Contexto**: La mezcla de datos objetivos con interpretaciones subjetivas reduce la credibilidad metodológica.

**Razón**: Permite al lector examinar los datos sin interferencia interpretativa, y evaluar las conclusiones con transparencia.

**Impacto**: Documento técnico más extenso pero metodológicamente más sólido.

**Fecha**: 2026-06-19

---

## D006

**Decisión**: La infraestructura OSRM de SPEC-006 utilizará exclusivamente un grafo del Gran Valparaíso generado mediante extracción regional desde OSM Chile, priorizando eficiencia experimental sobre cobertura nacional.

**Contexto**: Se necesita una red vial real para revalidar hallazgos previos. El área experimental es el Gran Valparaíso (Valparaíso, Viña del Mar, Concón, Quilpué, Villa Alemana, Belloto, Limache).

**Razón**:
- Alineación directa con el área geográfica de Exp001 y Exp002.
- Reducción de ~45 min a ~7 min de preprocesamiento y de 4 GB a 1 GB RAM.
- La cobertura nacional es una línea de investigación separada (PI-013, PI-014).
- El proceso es completamente reproducible (Makefile + bounding box script).

**Impacto**: Experimentos futuros en otras ciudades requerirán construir nuevos grafos OSRM. La decisión queda documentada para evitar reproducir el debate en SPEC-008+.

**Fecha**: 2026-06-20

---

## D007

**Decisión**: Implementar DistanceService con patrón Strategy (modo geodésico ↔ vial intercambiable en tiempo de ejecución).

**Contexto**: SPEC-006 requiere que el sistema pueda calcular distancias tanto geodésicas como sobre red vial, y que todos los servicios downstream (MetricsCalculatorService, MeasurementService, buildDeliveriesFlat) funcionen con ambos modos sin duplicación de código.

**Razón**:
- Strategy pattern permitió reemplazar 13 llamadas estáticas a `HaversineService::calculate()` por un único `DistanceService::calculate()` inyectado.
- `setMode()` permite cambiar entre modos sin reconstruir el container.
- `OsrmClient` se aísla tras la interfaz de DistanceService; los servicios no saben si están usando Haversine u OSRM.

**Impacto**: Cero cambios en la API pública de MeasurementService. Retrofitting completo con inyección de dependencias. Modo vial agrega ~2–5 s por evaluación local vs modo geodésico.

**Fecha**: 2026-06-20

---

## D008

**Decisión**: Vincular pares de evaluaciones geodésica↔vial mediante `parameters_hash` (md5 de 8 campos normalizados), no mediante IDs fijos.

**Contexto**: SPEC-006 requiere comparar métricas entre modo geodésico y vial. El approach inicial usaba IDs fijos 2–7 del Exp001, lo que es frágil y no reproducible en otros entornos.

**Razón**:
- `parameters_hash` incluye 8 campos deterministas: random_seed, algorithm, algorithm_version, near_delivery_threshold_km, ignored_delivery_ratio, dataset, warehouse_lat, warehouse_lng.
- Excluye distance_mode, timestamps, IDs — campos que varían entre la evaluación geodesic y vial.
- md5 de JSON compacto (orden alfabético) es reproducible en cualquier lenguaje/entorno.

**Impacto**: Las evaluaciones ya no dependen de IDs específicos de Exp001. Cualquier par de evaluaciones con mismos parámetros (excepto distance_mode) se emparejará automáticamente. La trazabilidad hacia Exp001 es informativa mediante `baseline_reference`, no funcional.

**Fecha**: 2026-06-20

---

## D009

**Decisión**: Preservar artefactos experimentales como fuente primaria de evidencia, versionados en git junto al experimento.

**Contexto**: BUG-001 evidenció que los experimentos pueden quedar huérfanos si solo existen en BD y esta se reconstruye. Las evaluaciones históricas de Exp001 sobrevivieron como JSON en el contenedor Docker, pero no estaban protegidas contra pérdida.

**Razón**:
- Los artefactos (evaluation.json, deliveries.csv, route_metrics) se almacenan ahora en `experiments/<experimento>/artifacts/eval-<id>/`.
- El comando `evaluations:import` puede reconstruir registros en BD desde estos JSON.
- El flag `"immutable": true` en experiment.json evita que `experiments:sync` modifique experimentos históricos.
- Los experimentos históricos pueden reconstruirse incluso después de migraciones o pérdida de BD.

**Impacto**: Los experimentos son ahora auto-contenidos (JSON + CSV + reporte + experiment.json en un mismo directorio). La BD es un caché de lectura; el filesystem es la fuente de verdad. Cada evaluación ocupa ~100 KB en el repositorio (aceptable para el volumen actual).

**Fecha**: 2026-06-21

---

## D010

**Decisión**: Versionado acumulativo de publicaciones — los hallazgos nuevos no sobrescriben publicaciones anteriores.

**Contexto**: Con H012 se ha generado evidencia cuantitativa sobre la diferencia entre modelo geodésico y vial (+54.3%, 339→523 km). Esta evidencia tiene valor para publicaciones futuras. Sin embargo, las publicaciones existentes (basadas en Exp001, modelo geodésico) representan el estado del conocimiento al momento de su creación y no deben ser modificadas retroactivamente.

**Razón**:
- Las publicaciones son inmutables por definición — modificarlas con datos nuevos rompe la trazabilidad histórica del proyecto.
- Nuevos hallazgos (H012, hallazgos futuros de SPEC-008) deben generar nuevas versiones o nuevas publicaciones.
- Las capturas, métricas y resultados deben mantener trazabilidad hacia el SPEC y EXP que los originó.
- Este principio extiende D009 (artefactos inmutables) al plano de las publicaciones académicas/técnicas.

**Impacto**:
- Publicaciones históricas (basadas en Exp001) se mantienen intactas.
- Los resultados de EXP-002 y SPEC-008 se publicarán como nuevas versiones o documentos independientes.
- Las capturas comparativas generadas por SPEC-008 deberán poder incorporarse a nuevas publicaciones sin alterar las previas.
- La trazabilidad se mantiene: cada publicación referencia el SPEC y EXP que originó sus datos.

**Fecha**: 2026-06-21

---

## D011

**Decisión**: `documento-tecnico.md` es el artefacto documental principal del proyecto; toda publicación externa se deriva de una versión específica de este documento.

**Contexto**: Hasta SPEC-005, el proyecto generó `documento-tecnico.md` como fuente de verdad documental, con publicaciones derivadas (resumen ejecutivo, narrativa de conexión, artículo de portafolio, LinkedIn). SPEC-007 y EXP-002 generaron nuevos hallazgos (H007–H012) que no existían al momento de redactar la v1. Para mantener la trazabilidad y permitir que nuevas publicaciones coexistan con las históricas sin conflicto, se requiere un versionado explícito del documento técnico.

**Razón**:
- `documento-tecnico.md` (v1) captura el estado del conocimiento hasta SPEC-005 (hallazgos H001–H006, modelo geodésico).
- Los hallazgos de SPEC-006 y SPEC-007 (H007–H012, modelo vial) requieren una v2 que preserve todo el contenido de v1 y agregue las nuevas secciones.
- Las publicaciones derivadas (PUB-001, PUB-002, etc.) referencian una versión específica del documento técnico como fuente.
- El pipeline completo es: Experimentos → Hallazgos → Documento técnico → Publicaciones derivadas.

**Impacto**:
- `documento-tecnico-v1.md` permanece inmutable como snapshot histórico.
- `documento-tecnico-v2.md` consolida hallazgos acumulados (H001–H012).
- Cada PUB tiene `source-version.txt` que indica qué versión del documento técnico utilizó.
- Las publicaciones derivadas históricas (resumen-ejecutivo.md, narrativa-conexion.md, articulo-portafolio.md, linkedin-post.md) se mantienen intactas, referenciando documento-tecnico v1.
- Las nuevas publicaciones derivadas (PUB-001, PUB-002, PUB-003) referenciarán la versión que corresponda.

**Fecha**: 2026-06-21

---

## D012

**Decisión**: Separación entre conocimiento acumulado (`documentacion/`) y comunicación publicada (`PUB-*/`). Los documentos técnicos representan el estado acumulado del conocimiento del proyecto en un momento determinado. Las publicaciones representan adaptaciones de dicho conocimiento para audiencias específicas.

**Contexto**: La reorganización de `publications/` estableció dos líneas paralelas: `documentacion/` con versionado secuencial del documento técnico (v1, v2, v3...) y `PUB-*/` con publicaciones derivadas para audiencias específicas (LinkedIn, portafolio, resumen ejecutivo, artículo). Esta distinción no estaba formalizada como decisión de diseño, lo que podría generar ambigüedad en futuras iteraciones.

**Razón**:
- `documento-tecnico-v{N}.md` es la fuente de verdad del conocimiento acumulado hasta ese momento.
- `PUB-{N}` es una adaptación para una audiencia específica, basada en una versión concreta del documento técnico.
- Una publicación nunca modifica retrospectivamente el contenido de una publicación anterior.
- Un nuevo hallazgo no cambia publicaciones pasadas, pero sí genera una nueva versión del documento técnico.
- Esta separación permite que el documento técnico evolucione como línea de investigación mientras las publicaciones se mantienen como piezas de comunicación externa.

**Impacto**:
- `documentacion/` crece secuencialmente con cada nueva versión del conocimiento acumulado.
- `PUB-*/` crece con cada nueva publicación, referenciando siempre una versión específica vía `source-version.txt`.
- El white paper final (SPEC-009) seguirá el mismo patrón.
- La trazabilidad se mantiene explícita entre conocimiento y comunicación.

**Fecha**: 2026-06-21

---

## D013

**Decisión**: Las publicaciones derivadas deben completarse editorialmente antes de iniciar la siguiente publicación dependiente.

**Contexto**: La transición de PUB-001 a PUB-002 reveló un desbalance crítico: PUB-001 contiene narrativa completa (contexto operacional, motivación, metodología, resultados, interpretación, discusión, aprendizajes) mientras PUB-002 quedó como un placeholder estructural con títulos, listas de hallazgos y referencias sin desarrollar. El proyecto cuenta con excelente arquitectura de investigación y trazabilidad, pero el contenido editorial de PUB-002 no está a la altura de la investigación realizada.

**Razón**:
- PUB-002 contiene hallazgos más potentes que PUB-001: H012 (+54.3%) es una invalidación parcial del supuesto geodésico original, no una optimización incremental.
- Avanzar a PUB-003 con PUB-002 incompleta rompe la secuencia narrativa y la continuidad editorial.
- documento-tecnico-v2 existe con todo el contenido técnico; el cuello de botella no es técnico ni experimental, sino editorial.
- La historia científica entre SPEC-006 y SPEC-007 (el modelo vial cambió la interpretación completa de la operación logística) no está contada.

**Impacto**:
- PUB-002 debe reescribirse completamente antes de iniciar SPEC-008.
- PUB-003 se beneficiará de tener una base editorial sólida.
- El flujo editorial futuro será: cerrar PUB-N → avanzar investigación → cerrar PUB-(N+1).

**Fecha**: 2026-06-22

---

## D014

**Decisión**: PUB-001-geodesic-baseline es el estándar editorial y de formato para todas las publicaciones derivadas del proyecto. No puede modificarse retrospectivamente, pero debe usarse como referencia de calidad, profundidad narrativa y estructura para PUB-002 y posteriores.

**Contexto**: PUB-001 contiene documentos completos con narrativa, contexto operacional, motivación, interpretación de resultados, discusión, aprendizajes y adaptación al público objetivo (portafolio, ejecutivo, LinkedIn). Las publicaciones posteriores deben igualar este nivel de profundidad y estructura.

**Razón**:
- PUB-001 demostró que el proyecto puede producir publicaciones profesionales y narrativamente sólidas.
- Sin un estándar explícito, las publicaciones derivadas pueden degenerar en placeholders estructurales.
- La consistencia editorial entre publicaciones es necesaria para la credibilidad del proyecto como caso de estudio profesional.

**Impacto**:
- PUB-002 debe reescribirse siguiendo la estructura y profundidad de PUB-001.
- PUB-003 y siguientes deben cumplir el mismo estándar antes de ser marcadas como "publicadas".
- assets/ (tablas, diagramas, mapas) debe mantenerse al mismo nivel que PUB-001.

**Fecha**: 2026-06-22

---

## D015 — Split view, filtrado y aislamiento como intervenciones experimentales

**Decisión**: Split view, filtrado de rutas y aislamiento se consideran **intervenciones experimentales** para evaluar PI-016 y PI-017, no decisiones definitivas de producto.

**Contexto**: SPEC-008 define un instrumento de investigación visual, no una funcionalidad de producto terminada. Las intervenciones pueden ser validadas, modificadas o rechazadas según los hallazgos experimentales.

**Razón**:
- El éxito técnico de la implementación (SplitMapView funciona, se sincroniza) no implica la validación de la hipótesis.
- La validación de HYP-008-01 y HYP-008-02 depende de las mediciones M4 y evaluación cualitativa, no del hecho de que el componente renderice correctamente.

**Impacto**:
- Cualquier publicación derivada (documento-tecnico-v3, PUB-003) debe explicitar que estas visualizaciones son instrumentos experimentales.
- Los hallazgos H014–H017 de SPEC-008 son evidencia exploratoria, no concluyente.

**Fecha**: 2026-06-23

---

## D016 — M4 como evaluación exploratoria (no experimental controlada)

**Decisión**: No se ejecuta el protocolo M4 como medición cuantitativa formal de HYP-008-01 debido a limitaciones metodológicas que invalidarían cualquier inferencia estadística. En su lugar, M4 se documenta como demostración exploratoria con amenazas a la validez explícitamente declaradas.

**Contexto**: El protocolo M4 original (plan.md, tareas T034–T040) planteaba 5 mediciones en modo simple + 5 en modo split con una misma evaluación (EXP-002, Ruta D conocida). Después de la validación visual de H2–H4, se identificaron las siguientes amenazas:
- n=1 observador (investigador principal, no ciego)
- Conocimiento previo de la respuesta correcta (Ruta D, factor 2.00×)
- Efecto de aprendizaje inevitable tras el primer intento
- Misma evaluación repetida 10 veces
- Imposibilidad de distinguir efecto de interfaz vs memoria vs aprendizaje

**Razón**:
- Ejecutar M4 en estas condiciones produciría datos numéricos que aparentan ser evidencia pero no lo son.
- El principio constitucional "Evidencia Antes de Solución" exige registrar las limitaciones metodológicas, no ignorarlas.
- Los hallazgos cualitativos H014–H017 constituyen evidencia más robusta y honesta que una tabla de 10 tiempos sesgados.

**Impacto**:
- HYP-008-01 queda sin evaluación cuantitativa en SPEC-008. La hipótesis sigue abierta para futuros estudios controlados (n>1, evaluaciones múltiples, observador ciego).
- HYP-008-02 se considera respondida parcialmente por H016 (el observador reporta que los controles no aumentan la carga cognitiva).
- Los hallazgos principales de SPEC-008 son H014–H017, no los resultados de M4.
- Se recomienda que cualquier futura SPEC que busque validar HYP-008-01 diseñe un protocolo con múltiples evaluaciones, respuesta variable y observadores externos.

**Fecha**: 2026-06-23

---

## D017 — Inmutabilidad de documentos técnicos publicados

**Decisión**: Una vez emitida una versión de documento técnico (v1, v2, v3, ...), su contenido se considera congelado. Los resultados de nuevas SPEC deben incorporarse en una nueva versión o en un documento derivado, nunca modificando retrospectivamente una versión ya publicada.

**Contexto**: Durante el cierre de SPEC-008, se modificó `documento-tecnico-v2.md` para incorporar los hallazgos de SPEC-008, sobrescribiendo el contenido original. Aunque la intención era mantener un solo documento actualizado, la modificación retrospectiva rompe la trazabilidad histórica: ya no es posible distinguir qué conclusiones pertenecían a v2 y cuáles fueron agregadas después durante SPEC-008.

**Razón**:
- La evidence matrix supone que los documentos son artefactos estables.
- Una versión publicada no debe mutar para incorporar resultados posteriores.
- PUB-003 necesita poder citar v2, SPEC-008 y v3 como artefactos separados.
- La trazabilidad histórica es un requisito del modelo de investigación del proyecto.

**Impacto**:
- Los documentos técnicos se versionan exclusivamente mediante nuevos archivos: `documento-tecnico-v1.md`, `v2.md`, `v3.md`, etc.
- Cada versión referencia explícitamente a la versión anterior como base.
- La evidence matrix debe apuntar a la versión correcta para cada hallazgo.
- Este incidente sirve como precedente: en el futuro, cualquier modificación a un documento publicado debe ocurrir solo si el documento estaba marcado como "borrador" o "esbozo", no como "publicado".

**Fecha**: 2026-06-23

---

## D018 — Las mejoras de visualización deben formularse como intervenciones experimentales competidoras

**Decisión**: Las futuras mejoras de visualización (dirección de recorrido, puntos numerados, flechas, etc.) deberán formularse como intervenciones experimentales competidoras y no como funcionalidades asumidas como correctas. No se implementará una solución sin evidencia de que es superior a las alternativas.

**Contexto**: Tras SPEC-008, la pregunta abierta principal (PI-018) ya no es "cómo agregar flechas al mapa", sino "qué representación visual funciona mejor para comunicar secuencia y dirección". Este cambio de framing es coherente con la lección aprendida en D015 (intervenciones experimentales) y evita repetir el patrón de implementar una solución sin validación comparativa.

**Razón**:
- SPEC-008 demostró que implementar una solución técnica (SplitView, RoutePanel) no implica que sea la solución óptima.
- PI-018 tiene múltiples soluciones posibles (puntos numerados, flechas, gradiente, animación, narrativa textual) sin una respuesta obvia.
- Implementar una sola variante sin comparación experimental sería inconsistente con la metodología del proyecto.

**Impacto**:
- Cualquier futura SPEC derivada de PI-018 deberá diseñar un experimento donde al menos 2 variantes compitan (ej: puntos numerados vs flechas).
- Las métricas de evaluación deben definirse antes de la implementación: tiempo de interpretación, tasa de error, carga cognitiva percibida.
- No se aceptarán implementaciones de "sentido común" sin respaldo experimental.

**Fecha**: 2026-06-23

---

## D019 — Evolución productiva de la visualización: de investigación a implementación pragmática

**Decisión**: SPEC-009 resuelve PI-018 mediante implementación directa de marcadores numerados,
flechas direccionales e iconos de inicio/fin, como una **mejora de producto**, no como un
experimento comparativo de intervenciones competidoras.

**Contexto**: D018 estableció que las mejoras de visualización debían formularse como
intervenciones experimentales competidoras. Sin embargo, SPEC-008 identificó y validó el
problema (H017: "La ausencia de indicadores de dirección limita la interpretación
operacional") mediante observación directa de uso real. El observador reportó
explícitamente: *"No logro determinar qué dirección tomó la ruta"* y sugirió marcadores
numerados y flechas como soluciones.

**Razón**:
1. **El problema ya está identificado y validado** (H017). No se trata de una hipótesis
   a investigar, sino de un gap de implementación.
2. **Las soluciones propuestas son patrones cartográficos universales**. Marcadores
   numerados y flechas direccionales son convenciones en Google Maps, Apple Maps, Waze,
   y sistemas GPS industriales. No plantean incertidumbre técnica sobre si "funcionan".
3. **Las soluciones son complementarias, no competitivas**. Los marcadores numerados,
   flechas e iconos trabajan juntos. Un experimento comparativo entre variantes no tendría
   sentido — se pueden combinar.
4. **La fase experimental de SPEC-008 alcanzó su propósito metodológico**. D015 y D016
   documentaron límites de la evaluación exploratoria. Convertir cada mejora visual en un
   experimento frenaría la productividad.
5. **El valor para el portafolio**: una interfaz que combina algoritmo + experiencia de
   usuario es más impactante que una tabla de métricas aislada.

**Impacto**:
- D018 sigue vigente **para futuras mejoras que planteen incertidumbre real sobre el enfoque**
  (ej: animación secuencial vs narrativa textual). Las decisiones se toman caso por caso.
- SPEC-009 no ejecuta un protocolo experimental (no M4, no hipótesis H0/H1). La validación
  es funcional y de usabilidad (CA1–CA12 en quickstart.md).
- Las publicaciones derivadas (documento-tecnico-v3, PUB-003) presentan estas
  visualizaciones como **mejora aplicada**, no como intervención experimental validada
  estadísticamente.
- PI-018 pasa a estado: **Respondida parcialmente** (implementacionalmente, no
  experimentalmente).

**Fecha**: 2026-07-31
