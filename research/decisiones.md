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

---

## D020 — Tres baselines semánticos para la comparación experimental

**Decisión**: La evaluación de estrategias de asignación automática debe distinguir **tres niveles de baseline** semánticamente distintos, nunca confundidos:

1. **Baseline operacional (BL-O)**: la asignación manual hecha por el administrador experto. Es el **objetivo del negocio** del proyecto (reemplazar el trabajo manual).
2. **Baseline técnico (BL-T)**: el seeder determinista actual (`RouteMeasurementDemoSeeder`). Es una **referencia reproducible para desarrollo**, no el objetivo.
3. **Control experimental (BL-C)**: asignación aleatoria (`RandomAssignmentSeeder`) o heurística simple. Es el **piso de rendimiento** contra el que toda estrategia debe probar ventaja.

**Contexto**: El plan de evolución original (Programa B) no definía contra qué comparar las estrategias de asignación. Existía el riesgo de optimizar contra el propio seeder de pruebas —el software que genera datos de demo— confundiendo la herramienta de desarrollo con el objetivo del negocio. El objetivo nunca fue superar al seeder sino al operador humano.

**Razón**:
- El seeder es código interno de pruebas; superarlo es trivial y no prueba valor operacional.
- El operador experto es la referencia que importa al negocio, pero aún no es medible (requiere interfaz de asignación manual o datos históricos).
- Un control aleatorio da una base estadística sólida (D016 exige comparaciones rigurosas).

**Impacto**:
- SPEC-010 implementa y mide **BL-T** y **BL-C**; **BL-O** se documenta como objetivo conceptual (supuesto S4 en spec.md) y su medición se planifica como trabajo futuro.
- Toda conclusión de SPEC-010 se interpreta con las tres anclas explícitas en el reporte comparativo.
- Se evita la falacia de "la estrategia supera al seeder, luego sirve".

**Fecha**: 2026-08-01

---

## D021 — Dominio Valparaíso + SPEC-010 única (framework y primera comparación en el mismo ciclo)

**Decisión**: 
1. **Dominio experimental**: se mantiene **Gran Valparaíso** para SPEC-010. Santiago —el problema original— queda como validación externa futura.
2. **Estructura**: SPEC-010 es **una sola spec** que construye el framework de evaluación y ejecuta la primera comparación de familias en el mismo ciclo, sin fragmentarse en 5 specs.

**Contexto**: El problema original del proyecto es una empresa de reparto en Santiago (~500 paquetes, 4 vehículos, asignación manual). El plan del asistente proponía dividir el programa de algoritmos en 5 specs (framework, clustering, heurísticas VRP, comparación, integración) y considerar ambas ciudades. Cambiar territorio y algoritmo simultáneamente rompería la continuidad experimental.

**Razón**:
- Continuidad experimental: todo el laboratorio (SPEC-001–009, red vial, métricas, visualización) está calibrado sobre Valparaíso (D006, PI-013/PI-014 abiertas). Mudarse a Santiago en esta fase invalidaría comparaciones históricas.
- Patrón del proyecto (construir → medir → evidenciar): cada spec cierra con evidencia en su propio ciclo; una spec-framework aislada no es testeable por sí misma.
- La fragmentación en 5 specs fragmentaría la evidencia y retrasaría la primera medición de HYP-010-01.
- La mención de k-means en SPEC-009 es ruido (decisión no tomada); el motor no tiene ningún algoritmo de asignación.

**Impacto**:
- SPEC-010 compara ambas familias (particionado vs construcción de rutas) en un mismo experimento, con clasificación conceptual A/B para el whitepaper.
- Santiago se registra como **validación externa futura** (PI-013/PI-014 siguen abiertas).
- SPEC-011 (orden intra-ruta/VRP) se planifica sobre la familia ganadora de SPEC-010.

**Fecha**: 2026-08-01

---

## D022 — Definición matemática de M-10 (compacidad intra-cluster) se fija en H4, no en implementación

**Decisión**: La métrica M-10 (compacidad intra-cluster) queda **pendiente de definición matemática formal antes de H4**. El término "centroide vial" queda **prohibido** en spec.md por ser ambiguo (no tiene definición estándar en un espacio no euclidiano). La referencia intra-cluster sobre la red vial debe elegirse entre alternativas con definición matemática precisa — p. ej. **medoid**, **punto minimizador de distancia vial**, **centroide geográfico proyectado** u otra equivalente — y esa elección se documenta como decisión formal **durante H4 (fase de diseño detallado/investigación)**, nunca como decisión implícita del código.

**Contexto**: El checklist de SPEC-010 (CHK024) detectó que "centroide vial" es una ambigüedad de especificación: un centroide es un concepto de espacio vectorial y la red vial no tiene un centroide natural. Si la definición queda para la implementación, distintos implementadores podrían calcular cosas distintas (medoid vs proyección geográfica vs minimizador vial) y M-10 dejaría de ser comparable entre corridas — rompiendo la validez del diseño experimental.

**Razón**:
- La definición de una métrica pertenece al diseño experimental, no al código (Principio II, Decisiones Medibles).
- Un medoid existe en cualquier matriz de distancias (funciona con distancias viales), es reproducible y es estándar en clustering no euclidiano.
- El punto minimizador de distancia vial es sólido pero más costoso y en muchos casos converge al medoid.
- El centroide geográfico proyectado es barato pero mezcla geometría euclidiana con métrica vial.
- Elegir la alternativa exige conocer cómo interactúa con el resto de las métricas (M-1..M-9, M-11); por eso se decide en H4, cuando el harness y el benchmark ya existen.

**Impacto**:
- spec.md §9 registra M-10 como "pendiente de definición matemática antes de H4" con el listado de alternativas candidatas.
- El checklist CHK024 se satisface solo cuando existe la definición formal (decisión D022+ o subdecisión en H4).
- El implementador de M-10 no interpreta: aplica mecánicamente la definición registrada.

**Fecha**: 2026-08-01

---

## D022a — M-10 se define como compacidad intra-cluster basada en medoid (decisión formal de H4)

**Decisión**: M-10 (compacidad intra-cluster) queda definida matemáticamente como la **media ponderada de las distancias intra-cluster de cada paquete a su medoid de ruta**:

```
M-10 = ( Σ_r Σ_{p∈r} d(p, medoid(r)) ) / N
medoid(r) = argmin_{q∈r} Σ_{p∈r} d(q, p)   (sobre la matriz de distancias activa)
```

donde `d` es la distancia de la **matriz activa** (vial si está disponible, geodésica en fallback). El medoid siempre existe en cualquier matriz de distancias, es reproducible, es estándar en clustering no euclidiano y no requiere proyectar un "centroide" sobre la red vial.

**Contexto**: La decisión D022 fijó que la definición de M-10 se elige formalmente en H4 y prohibió el término "centroide vial". Al llegar H4, se evaluaron las tres alternativas candidatas (medoid, punto minimizador de distancia vial, centroide geográfico proyectado).

**Razón**:
- El medoid es la única alternativa con existencia garantizada y reproducible sobre una matriz de distancias arbitraria (vial o geodésica), sin proyección ni post-process.
- El punto minimizador de distancia vial es más costoso (búsqueda sobre la red) y, en la práctica, tiende a coincidir con el medoid para los radios de cluster del benchmark; no justifica el costo extra.
- El centroide geográfico proyectado mezcla geometría euclidiana con métrica vial y no es estable si un paquete se mueve unos metros (el punto proyectado puede saltar de arista).
- M-10 se calcula sobre la misma matriz que alimenta al secuenciador y al evaluador, manteniendo coherencia interna (mismo dominio de distancias).

**Impacto**:
- `AssignmentEvaluator::compactness()` implementa mecánicamente esta definición (media ponderada sobre `avg_distance_to_medoid_km` por ruta).
- `routeMetrics` expone `avg_distance_to_medoid_km` y `delivery_ids` (para trazabilidad del cálculo).
- CHK024 queda satisfecho; spec.md §9 y la evidence-matrix se actualizan en H8.

**Fecha**: 2026-08-01

---

## D023 — Normalización vial de puntos de entrega (proyección única previa con `/nearest`)

**Decisión**: Antes de calcular cualquier matriz vial, cada punto del benchmark se proyecta **una única vez** sobre la red vial mediante el endpoint `/nearest` de OSRM. Las coordenadas originales permanecen inalteradas; las coordenadas proyectadas existen únicamente para las mediciones viales. Todas las estrategias utilizan exactamente la misma proyección, que queda persistida como artefacto reproducible (`road_projection.json`).

**Contexto**: Al ejecutar la primera matriz vial del benchmark (H6), se detectó que OSRM realiza un snapping implícito durante `table`: puntos de entrega lejos de la red vial (zonas sin cobertura de la extracción OSM) se proyectan sobre la vía más cercana, pudiendo colapsar puntos distintos sobre el mismo segmento (H018). Medición: 0–28% de entregas por instancia con distancia vial < distancia geodésica (físicamente imposible), peor seed 101 (42/150). El snapping implícito es opaco y distorsiona la variable dependiente del experimento (M-7/M-8/M-9).

**Razón**:
- Un punto del benchmark representa **una dirección de entrega**, y una dirección es accesible desde una vía; el punto matemático y el nodo vial desde el que se entrega no son necesariamente el mismo objeto. El snapping es, por tanto, una **transformación del modelo de observación**, no una corrección de datos.
- La proyección única y previa elimina el sesgo del snapping implícito sin alterar el benchmark congelado (D016): se crea una **segunda vista** del mismo conjunto (representación vial derivada), mientras la representación espacial original sigue alimentando el modo geodésico.
- Es determinista, reproducible y trazable: un artefacto por instancia, independiente de estrategia, corrida y orden.
- La alternativa de `radiuses` + fallback geodésico mezcla dos métricas distintas (red y geodésica) en una sola matriz, rompiendo la univocidad de M-9; la de regenerar el benchmark viola D016.

**Impacto**:
- `OsrmClient` gana un método `nearest()`; se crea el servicio `RoadProjector` que proyecta una vez por instancia y persiste el artefacto.
- `BatchRoadDistanceProvider` construye la matriz vial sobre las coordenadas proyectadas.
- Se agrega la métrica auxiliar **M-12** (distancia de proyección: media, mediana, máximo, P95) como control de calidad, fuera del criterio de selección (CA-12), permitiendo detectar instancias anómalas sin distorsionar las métricas principales.
- El reporte vial reporta la evidencia de proyección por instancia (porcentaje, media, máximo).
- H018 y H019 registran el hallazgo; la evidence-matrix se actualiza en H8.

**Fecha**: 2026-08-01

## D024 — Los artefactos experimentales congelados nunca dependen exclusivamente de la base de datos (preservación > reproducibilidad)

**Decisión**: Todo artefacto experimental congelado (benchmark, baseline, matrices de distancia, proyecciones) debe existir como **artefacto independiente y versionado fuera de la base de datos**, acompañado de su hash de integridad (SHA-256). La base de datos es una **copia de trabajo**; el artefacto es el activo de referencia. Los tests de investigación **jamás** ejecutan `RefreshDatabase` contra la base de datos principal (debe usarse siempre una conexión de prueba aislada, p. ej. sqlite `:memory:`).

**Contexto**: Tras correr la suite de tests, se detectó que la base de datos principal había sido borrada (benchmark, runs, paquetes, rutas, evaluaciones, settings). La causa raíz no fue metodológica sino de configuración: el contenedor Docker exporta `DB_CONNECTION=pgsql`, `DB_HOST=postgres`, `DB_DATABASE=lastmile` y `APP_ENV=local` como variables de entorno reales, y PHPUnit 11 solo sobreescribe variables ya definidas cuando el elemento `<env>` lleva `force="true"` (`PhpHandler::handleEnvVariables`: `if ($force || getenv($name) === false)`). Sin `force`, las `<env>` de `phpunit.xml` (sqlite `:memory:`) eran ignoradas y `RefreshDatabase` ejecutaba `migrate` sobre postgres, destruyendo los datos. Adicionalmente, Dotenv lee `$_SERVER` antes que `$_ENV` (`ServerConstAdapter` primero en `RepositoryBuilder::DEFAULT_ADAPTERS`), y PHPUnit `<env>` no toca `$_SERVER`; por eso se requirieron entradas `<server>` en `phpunit.xml`.

**Razón**:
- El benchmark deja de ser un proceso reconstruible y pasa a ser un **activo congelado** (D016): si la BD desaparece, se restaura desde el artefacto, no se regenera.
- **Preservación ≠ Reproducibilidad**: reproducibilidad significa "puedo reconstruirlo"; preservación significa "nunca tuve que reconstruirlo". Para auditoría y publicación, la preservación es la evidencia directa de que las mismas instancias se usaron en todo el estudio; la reconstrucción (aunque determinista por seed) deja espacio para dudas metodológicas.
- Separar los mundos de test y de investigación evita que un error de configuración (o un comportamiento imprevisto de Laravel/PHPUnit) destruya el activo experimental.
- Es un problema conocido en Laravel: variables de entorno heredadas del proceso (contenedor, CI) pueden anular la configuración declarada en `phpunit.xml`; el fallo es silencioso porque los tests pasan, solo se descubre la destrucción después.

**Impacto**:
- Comandos nuevos: `php artisan baseline:export` (serializa el benchmark a `artifacts/benchmark/benchmark.json` + `.sha256`), `baseline:verify` (compara BD contra el artefacto, incluida integridad SHA-256), `baseline:restore` (recarga la BD desde el artefacto).
- `phpunit.xml`: `<env ... force="true"/>` en `APP_ENV` y todas las vars `DB_*`, más `<server .../>` para las mismas, garantizando que los tests siempre corran contra sqlite `:memory:` aunque el contenedor exporte vars pgsql.
- `tests/TestCase.php`: guard de preservación que aborta cualquier test si `config('database.default') !== 'sqlite'`, fallando de forma explícita y temprana ante un futuro cambio de configuración.
- El artefacto del benchmark queda versionado en el repositorio (`artifacts/benchmark/`), trazable e independiente del estado mutable de la BD.
- BUG-007 documenta la causa raíz de configuración; este episodio también explica la pérdida de datos del frontend reportada por el usuario (misma causa, corrida previa de la suite).

**Fecha**: 2026-08-01

## D025 — Protocolo de calibración común ejecutado con parámetros congelados en `config/experimental.php` (CA-11)

**Decisión**: Los parámetros de todas las estrategias de SPEC-010 quedan fijados por un **protocolo de calibración común pre-registrado**, materializado en `backend/config/experimental.php`, y **congelados antes** de la corrida comparativa vial (CA-11). No se re-ajusta ningún parámetro tras ver los resultados comparativos (CA-12, prohibición post-hoc).

**Contexto**: La spec exige (sección Calibración de Parámetros) que toda estrategia tenga parámetros por defecto documentados en una configuración central, una búsqueda exploratoria común y un congelamiento pre-registrado. La configuración central ya existía; al cerrar H8 se verifica que las corridas comparativas usan exactamente esos valores.

**Parámetros congelados por estrategia** (config `experimental.strategies` = lo que registran los `assignment_runs`):
- BL-T: `[]` (sin parámetros; replica el seeder determinista).
- BL-C: `{seed: 0}`.
- A1-KMeans: `{k: 4, init: 'kmeans++', max_iterations: 100, tolerance: 0.001, seed: 0, repetitions: 1}`.
- A2-BalancedKMeans: ídem A1 + `capacity_tolerance: 0` (condiciones idénticas a B1–B3, D018).
- B1-Sweep: `{start_angle_deg: 0, direction: 'clockwise'}`.
- B2-ClarkeWright: `{variant: 'parallel', merge_criterion: 'max_savings'}`.
- B3-NearestNeighbor: `{insertion_rule: 'nearest_to_last'}`.

**Búsqueda exploratoria**: se declaró la métrica de ajuste común (`fit_metric: M-9`) y el subconjunto de calibración (`calibration_seeds: [201, 202, 203]`). Las variantes documentadas en spec.md §4 definen los parámetros; no se introdujeron parámetros extra sin justificación metodológica.

**Verificación**: las 70 corridas comparativas viales (7 estrategias × 10 instancias) usan los valores congelados (metadata en `assignment_runs.params`); las 3 instancias de calibración quedan **excluidas** de la corrida (0 corridas viales con seeds 201–203).

**Fecha**: 2026-08-02

## D026 — Factibilidad por rango de presupuesto y análisis de sensibilidad (S3, T035)

**Decisión**: La factibilidad (M-8) se reporta **por rango de presupuesto diario**, no contra un único umbral. Se ejecuta un análisis de sensibilidad (comando `experimental:sensitivity`) que re-secuenciando las asignaciones viales persistidas (el tour del secuenciador neutro es fijo e independiente del presupuesto) evalúa M-8 para presupuestos de 360 a 720 minutos. El presupuesto de referencia del reporte comparativo es 480 min (`config('experimental.daily_budget_min')`).

**Contexto**: El supuesto S3 de la spec exige que la factibilidad se interprete como función del presupuesto y no como un valor puntual. Al cerrar H8 se ejecutó el análisis sobre las corridas viales existentes sin re-ejecutar el grid.

**Resultados (media M-8 por estrategia, presupuestos 360/480/720)**:
- BL-T: 0.525 / 0.700 / 0.900.
- BL-C: 0.450 / 0.600 / 0.650.
- B1-Sweep: 0.675 / 0.825 / 0.975.
- A1-KMeans: 0.650 / 0.800 / 1.000.
- A2-BalancedKMeans: 0.650 / 0.750 / 1.000.
- B2-ClarkeWright: 0.700 / 0.875 / 1.000.
- B3-NearestNeighbor: 0.725 / 0.925 / 1.000.

**PI-005 (densidad alta cerca de bodega)**: en las instancias concentradas (seeds 101–104), todas las estrategias logran M-8 = 1.0 incluso a presupuesto 360 — la alta densidad cerca del depósito satura el presupuesto sin afectar la factibilidad, validando que el harness maneja el micro-ruteo de bodega (H006).

**Artefacto**: `storage/app/experimental/reports/sensitivity_vial_*.json` (rango 360–720, agregados por estrategia + por instancia).

**Fecha**: 2026-08-02

## D027 — Selección por estrategia con veredicto mecánico; ninguna estrategia supera CA-12 (H0 documentada)

**Decisión**: El criterio de selección pre-registrado (umbral ≥10% + consistencia ≥70% en ≥2 de M-7/M-8/M-9, `config('experimental.selection')`) se aplica **mecánicamente a nivel de estrategia** (no de familia) en el reporte comparativo. El veredicto de la corrida vial válida (post BUG-005) es: **ninguna estrategia supera el criterio** → se documenta la **H0 de HYP-010-01** y la decisión de qué continúa a SPEC-011 se toma en evidencia (spec.md §Criterio de Selección), sin re-interpretar resultados.

**Contexto**: H020 documenta el veredicto con datos del reporte vial `comparison_vial_20260801_154453.json`. La selección automática no declara ganador; la comparación queda como evidencia descriptiva.

**Veredicto por estrategia** (improved / consistencia / pasa):
- A1-KMeans: 2 métricas mejoran (M-8 +14%, M-9 +29%) pero M-7 −438% y consistencia M-9 = 0.6 < 0.7 → **no pasa**.
- A2-BalancedKMeans: 1 métrica (M-9 +26%) → **no pasa** (requiere ≥2).
- B1-Sweep: 2 métricas (M-8 +18%, M-9 +28%) pero consistencia M-9 = 0.6 → **no pasa**.
- B2-ClarkeWright: 2 métricas (M-8 +25%, M-9 +29%) pero consistencia M-9 = 0.6 → **no pasa**.
- B3-NearestNeighbor: 2 métricas (M-8 +32%, M-9 +32%) pero consistencia M-9 = 0.6 → **no pasa**.

**Impacto**: HYP-010-01 no se confirma en este dominio (H020). B3 es la mejor en M-9 y M-8 (media) y A2 la que menos reclama; la evidencia descriptiva deja a B3 como candidato natural a continuar en SPEC-011, sujeto a decisión en evidencia.

**Fecha**: 2026-08-02

## D028 — Observabilidad experimental

**Decisión**: Todo experimento o evaluación ejecutado como parte de una SPEC y que produzca artefactos de evidencia debe disponer de una representación observable en el frontend, vinculada a dichos artefactos. La representación no implica necesariamente reproducir todo el análisis experimental; debe permitir al investigador inspeccionar los resultados esenciales, su contexto y la evidencia generada.

**Contexto**: SPEC-010 produjo evidencia experimental rica (12 reportes comparativos JSON: 9 viales, 2 geodésicos, 1 de sensibilidad) con veredicto de selección CA-12, pero ninguno es observable desde el frontend. Las evaluaciones operacionales de SPEC-003/004 sí tienen representación visual completa. Esta asimetría revela que el sistema no tiene una infraestructura general de observabilidad experimental.

**Contrato mínimo de observabilidad**: Un experimento observable debe poder responder como mínimo: (1) identidad, (2) pregunta/hipótesis, (3) benchmark/dataset, (4) condiciones experimentales, (5) métodos comparados, (6) métricas y direcciones, (7) resultados agregados, (8) criterio de evaluación, (9) veredicto, (10) evidencia que lo respalda.

**Arquitectura**: Los artefactos experimentales (JSON congelados, D024) permanecen como fuente de verdad. Una capa de controller lee los JSONs del disco experimental y los expone mediante Resources que desacoplan el schema interno del frontend. El JSON crudo permanece accesible para inspección y trazabilidad.

**Consecuencia para SPEC-011**: SPEC-011 no se considera experimentalmente cerrada (H4) hasta que sus resultados puedan ser inspeccionados mediante la infraestructura de observabilidad definida por SPEC-012.

**Impacto**: Convierte la observabilidad en parte de la trazabilidad experimental, no en una mejora de UX. Establece que el investigador debe poder inspeccionar visualmente la evidencia que sustenta una afirmación experimental. Cualquier nueva SPEC que produzca evidencia comparable hereda esta capacidad.

**Fecha**: 2026-08-20

## D029 — Criterio pre-registrado y congelado para secuenciadores + diagnóstico de búsqueda (SPEC-011 H2)

**Decisión**: El criterio de comparación de secuenciadores para SPEC-011 H2 queda pre-registrado y congelado en `config('experimental.sequencer_selection')` y documentado en `specs/011-route-ordering/h2-criterion.md` (2026-12-26): baseline **BL-S**; **M-9** primaria y **M-7** secundaria evaluadas siempre; una métrica califica si mejora relativa media ≥10% y consistencia ≥70% en sus 10 instancias; se requiere ≥1 métrica calificada; guard **M-8** media ≥ BL-S; **M-11** informativa; desempate M-9 → M-7 y si persiste empate no se fuerza ganador. Se mantienen congelados los parámetros de búsqueda actuales (2-opt/Or-opt: `max_passes=25`, `max_evaluations=250000`; no se aumenta el presupuesto). Los secuenciadores 2-opt y Or-opt exponen por ruta el diagnóstico `search` (`termination` ∈ `converged|max_passes|max_evaluations`, `passes`, `evaluations`), que debe persistirse en artefactos/reporte H2 y ser observable vía SPEC-012 (D028). Las definiciones de M-7/M-8/M-9 se heredan de SPEC-010 sin redefinir.

**Contexto**: La revisión técnica H1 (`specs/011-route-ordering/h1-review.md`) verificó la correspondencia M-9↔`TourCost` y la invariante en las 10 matrices viales, y detectó que el motivo de terminación no estaba expuesto. La réplica inicial sobreestimó el agotamiento de Or-opt; la implementación instrumentada y validada tour-a-tour contra la versión previa (40 rutas, 0 discrepancias) da: 2-opt 40/40 `converged`; Or-opt 26 `converged`, 12 `max_passes`, 2 `max_evaluations` (14/40 no convergen). El revisor aprobó mantener el presupuesto y exponer el diagnóstico.

**Impacto**: El veredicto de HYP-011-01 se aplicará mecánicamente sin re-interpretación post-hoc; los resultados con terminación no convergida no podrán presentarse como óptimos locales. Cualquier cambio del criterio o de los parámetros tras la corrida invalida el pre-registro.

**Fecha**: 2026-12-26

## D030 — Resultado H3 de SPEC-011: HYP-011-01 no confirmada (H0 documentada), sin secuenciador seleccionado; KD-001/KD-002 pasan a Reduced

**Decisión**: Se aplica mecánicamente el criterio pre-registrado v2 (D029) sobre la evidencia H2 y se documenta que **ningún secuenciador supera el criterio**: `qualifying_metrics=[]`, `verdict=h0_documented`, sin ganador ni selección formal. No se integra ningún secuenciador a producción. **KD-001 y KD-002 pasan de Open a Reduced**; KD-003 y KD-004 permanecen Open (no analizados en esta SPEC por alcance). El experimento factorial asignación × secuenciador (KD-002 etapa 2) **no se ejecuta automáticamente**: la evidencia actual (efecto modesto y consistente de M-9 ~5% sobre una única asignación B3, sin criterio cumplido) no justifica por sí sola una nueva corrida factorial; queda como etapa condicional si se decide perseguir la interacción o generalizar el efecto a otras asignaciones.

**Contexto**: SPEC-011 H2 comparó BL-S, 2-opt y Or-opt sobre 10 instancias viales con asignación B3 congelada (30 corridas). Resultados: M-9 media 568.4463 (BL-S), 540.1576 (2-opt, +4.98%, consistencia 10/10), 540.1188 (Or-opt, +4.98%, 10/10); M-7 media 0.2742 (BL-S), 0.2662 (2-opt, +2.93%, 7/10), 0.2724 (Or-opt, +0.65%, 4/10); M-8 media 0.925 en los tres (guard OK, 10/10 no peores). 2-opt converge 40/40 rutas; Or-opt 26/40 (12 max_passes, 2 max_evaluations); M-11 medio 0.0146 s vs 0.0468 s (BL-S 0.0024 s). Prechecks H3: cálculos de umbral/consistencia sobre fracciones sin redondear (redondeo solo de presentación; frontera 7/10 verificada); direcciones M-7/M-8/M-9 idénticas a SPEC-010. La verificación visual D028 queda pendiente para H4 (T030).

**Impacto**: HYP-011-01 no se confirma en este dominio bajo el criterio; la conclusión pública debe limitarse a mejora descriptiva de M-9 (~5%) sin degradar M-8 y mejora pequeña de M-7. El trade-off M-7 ↔ M-8/M-9 persiste (KD-001 Reduced). La incertidumbre sobre el ranking de asignaciones con secuenciador optimizado permanece (KD-002 Reduced). Las definiciones de M-7/M-8/M-9 y los presupuestos de búsqueda no se modifican. Próxima investigación: H4 (cierre documental y verificación visual D028) y, si se decide, función objetivo multi-criterio o factorial condicional.

**Fecha**: 2026-12-26
