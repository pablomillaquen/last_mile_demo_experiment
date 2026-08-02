# Feature Specification: Evaluación experimental de estrategias de asignación automática

**Feature Branch**: `010-assignment-strategies`

**Created**: 2026-08-01

**Status**: Cerrada (2026-08-02). HYP-010-01 refutada: ninguna estrategia supera CA-12 (H020, H0 documentada). Continúa a SPEC-011 (orden intra-ruta). Evidencia completa en `technical-report.md`.

## 1. Contexto

El proyecto nació del problema operacional de una empresa de reparto chilena: asignar manualmente **~500 paquetes** a **4 vehículos** cada jornada en Santiago. El cuello de botella no era el recorrido sino la **asignación de paquetes a rutas** hecha a mano por un administrador.

Desde entonces, el laboratorio evolucionó por 9 specs para **medir y visualizar** asignaciones:

- **SPEC-001 a SPEC-008** construyeron el laboratorio: simulación determinista (D002), métricas de distancia/agrupamiento (SPEC-003), comparación geodésica vs vial (SPEC-006/007, H007–H012), visual analytics (SPEC-008).
- **SPEC-009** (interpretación de secuencia de ruta) cerró el ciclo de visualización: marcadores numerados, flechas de dirección, iconos de inicio/fin, panel de secuencia y popup de entrega. La secuencia se muestra pero **nadie la genera automáticamente todavía**.

El motor **no posee un algoritmo de asignación**. Las asignaciones que se miden provienen de seeders deterministas (`RouteMeasurementDemoSeeder`: centroides fijos Concón/Quilpué/Viña) y la metadata reporta `algorithm: 'unknown'`. El `RandomAssignmentSeeder` (SPEC-002) ofrece el piso aleatorio.

**El problema real —asignar paquetes automáticamente— nunca fue atacado.** Esta spec abre el programa experimental de asignación: construye el **framework de evaluación** y ejecuta la **primera comparación** de estrategias en el mismo ciclo, siguiendo el patrón construir → medir → evidenciar de SPEC-001–009.

**Dominio**: Gran Valparaíso (decisión D021). El problema original es Santiago, pero cambiar territorio y algoritmo simultáneamente rompería la continuidad experimental (D006, PI-013/PI-014). Santiago queda como validación externa futura.

**Baselines**: tres niveles de referencia según D020 — operacional (asignación manual experta, objetivo del negocio), técnico (seeder determinista), control (aleatorio/ingenua). El motor jamás debe optimizar contra su propio seeder de pruebas; ese es solo el baseline técnico reproducible.

## 2. Hipótesis

**HYP-010-01**: "Las estrategias de **construcción de rutas** que consideran simultáneamente la asignación y la estructura de la red vial producirán soluciones **más balanceadas** y de **menor costo operacional** que las estrategias basadas únicamente en **particionado geográfico**."

- **H1 (experimental)**: existe una diferencia estadística y práctica entre las familias A (particionado) y B (construcción de rutas) en al menos una métrica operacional (balance en tiempo o costo vial).
- **H0 (nula)**: no hay diferencia significativa entre familias; cualquier estrategia razonable es equivalente en este dominio.
- **Pregunta de investigación abierta**: PI-019.

Se mide **sobre red vial** (las distancias geodésicas son inválidas cruzando la bahía — H007–H009/H012) y **sin orden intra-ruta optimizado** (un secuenciador neutro fijo se aplica por igual a todas las estrategias, aislando el efecto de la asignación; el orden intra-ruta es alcance de SPEC-011).

**Nivel de la hipótesis vs nivel de la decisión**: HYP-010-01 se formula **por familia** (es una afirmación sobre clases de enfoque: particionar vs construir con costo de recorrido). Sin embargo, la decisión final es **por estrategia**: el criterio de selección (sección Criterio de Selección) se aplica a cada estrategia individualmente, y las familias se usan solo para organizar la experimentación y el análisis exploratorio.

## 3. Objetivo

1. Construir un **harness de evaluación** (interfaz `AssignmentStrategy` + runner + evaluador de métricas) que permita medir cualquier estrategia bajo condiciones idénticas, deterministas y reproducibles.
2. Ejecutar la **primera comparación controlada** de estrategias de asignación —organizadas en dos familias, particionado y construcción de rutas— sobre un benchmark multi-instancia congelado de Gran Valparaíso.
3. Producir **evidencia formal** (hallazgos, decisiones, artefactos) suficiente para **seleccionar la estrategia (o familia)** que continuará al estudio de ordenamiento intra-ruta (SPEC-011) y, en última instancia, a la integración productiva.

## 4. Alcance

**Intervenciones experimentales** (todas implementadas como estrategias pluggables del mismo harness, con su variante exacta definida):

- **Familia A — Particionado geográfico** (K fijo = flota):
  - A1: K-Means — inicialización k-means++ (determinista con seed), convergencia por cambio de inercia < ε o máximo de iteraciones (100), K = flota.
  - A2: Balanced K-Means — A1 + rebalanceo por capacidad tras la asignación (capacidad = paquetes; ver definición de capacidad).
- **Familia B — Construcción de rutas** (construyen rutas secuencialmente considerando costo/accesibilidad):
  - B1: Sweep — barrido angular desde el depósito (punto inicial 0°), corte por capacidad de paquetes; geométrico, sin costo vial.
  - B2: Clarke-Wright (Savings) — construcción **paralela** con ahorros sobre distancias **viales**; fusiona rutas solo si no excede la capacidad; es la estrategia que usa la red vial *durante* la construcción.
  - B3: Nearest Neighbor — construcción ruta a ruta insertando el paquete más cercano al último punto, hasta capacidad.
- **Baselines** (D020):
  - BL-T (técnico): asignación del seeder determinista actual (`RouteMeasurementDemoSeeder`).
  - BL-C (control): asignación aleatoria (`RandomAssignmentSeeder`).
  - BL-O (operacional): documento como referencia conceptual/objetivo de negocio; medible solo con interfaz de asignación manual o datos históricos (fuera de alcance aquí).

**Definición de capacidad y flota**: durante SPEC-010, **capacidad = número de paquetes por vehículo** (no peso ni volumen). **Flota = 4 vehículos** en todas las instancias (el problema original usa 4 vehículos). Para las estrategias con restricción de capacidad (A2, B1, B2, B3), el límite por ruta es `ceil(N/4)`, lo que produce exactamente 4 rutas balanceadas y comparables.

**Benchmark (congelado, D016 + D002)**: 10 instancias de comparación deterministas de Gran Valparaíso, depósito fijo (bodega actual del seeder) y seeds fijas:

| Instancias | Distribución | N paquetes |
|------------|--------------|-----------|
| 2 | concentrada | 150 |
| 2 | concentrada | 300 |
| 2 | mixta | 300 |
| 2 | dispersa | 500 |
| 2 | muy dispersa | 500 |

Más **3 instancias de calibración** (1 concentrada 200, 1 mixta 350, 1 dispersa 500) con seeds distintas, **excluidas de la comparación** y reservadas al protocolo de calibración (sección Calibración de Parámetros). La composición completa queda fijada antes de ejecutar; cualquier cambio futuro se registra como decisión.

**Métricas**: reutiliza el conjunto de SPEC-003 (radio de cluster, separación mínima entre clusters, balance_index, distancia a centroide/depósito, exportación RF-17) y agrega métricas de **tiempo**, **factibilidad** y **costo vial del tour resultante**.

**Infraestructura**: el runner integra el servicio de distancias viales existente (SPEC-006, OSRM) con **agrupamiento por lotes** y caché para contener el costo (H010/PI-012: modo vial ~330× más lento).

## 5. Exclusiones

- **Métodos de densidad (DBSCAN, HDBSCAN)**: se excluyen de esta primera comparación. El motivo es metodológico, no solo de costo: DBSCAN/HDBSCAN descubren la *estructura de densidad natural* de los puntos y no garantizan K=flota, lo que obligaría a una heurística de post-proceso inventada para forzar el número de vehículos — deja de evaluarse el algoritmo puro. Además, en instancias sintéticas la densidad ya se controla por diseño, lo que volvería la evidencia circular. La arquitectura de plugins permite sumarlos como extensión futura (p. ej. SPEC-010B) si el benchmark sugiere que la estructura de densidad importa.
- **Orden intra-ruta (TSP/VRP, 2-opt, OR-Tools)**: se aplica un secuenciador neutro fijo (p. ej. vecino más cercano geodésico) a todas las estrategias para aislar el efecto de la asignación. La optimización del recorrido es **SPEC-011**.
- **Datos reales de la empresa**: el benchmark es sintético (D001). La validación externa con datos reales y Santiago queda como trabajo futuro (PI-013/PI-014).
- **ML / predicción** de demanda o tiempos.
- **UI / visualización** (heredada de SPEC-008/009; no se modifica en esta spec).
- **Integración productiva** de la estrategia seleccionada: se documenta como entregable de cierre y decisión de negocio, no como código de producción en esta spec.
- **Multi-objetivo avanzado** (ventanas de tiempo, restricciones de vehículo detalladas, flota heterogénea).

## 6. Historias de Usuario

**HU-1 — Investigador define una estrategia**
Como investigador, quiero registrar una nueva estrategia de asignación en el harness sin tocar el runner ni el evaluador, para compararla bajo las mismas condiciones que las demás.

**HU-2 — Benchmark determinista**
Como investigador, quiero que el sistema genere instancias de benchmark (paquetes + depósito) reproducibles a partir de una seed y parámetros, para que cualquier corrida sea idéntica entre estrategias.

**HU-3 — Ejecución completa**
Como investigador, quiero ejecutar todas las estrategias registradas sobre todas las instancias del benchmark en una sola operación, para obtener resultados comparables sin errores de procedimiento.

**HU-4 — Comparación de resultados**
Como investigador, quiero un reporte comparativo (métricas agregadas por estrategia: balance, costo vial, factibilidad, compactación), para identificar la estrategia (o familia) superior con evidencia.

**HU-5 — Reutilización**
Como investigador, quiero que el harness persista configuraciones y resultados (seeds, parámetros, versiones), para que SPEC-011 y futuras estrategias reutilicen el framework sin reescrituras.

**HU-6 — Trazabilidad**
Como investigador, quiero que cada corrida registre la estrategia, sus parámetros y la versión del código, para que la evidencia sea auditable (metadata hoy fijada en `'unknown'`).

## 7. Requisitos Funcionales

**RF-1 — Interfaz de estrategia**
El sistema expone una interfaz `AssignmentStrategy` que recibe (instancia de benchmark, parámetros, distancias) y devuelve una asignación `{route → paquetes}`.

**RF-2 — Registro de estrategias**
El sistema permite registrar las estrategias A1–A2, B1–B3 y los baselines BL-T/BL-C como plugins del mismo harness.

**RF-3 — Generador de benchmark**
El sistema genera las instancias del benchmark congelado (§4): 10 de comparación y 3 de calibración, deterministas (semilla, cantidad de paquetes, distribución espacial, depósito) dentro del dominio de Gran Valparaíso (D016 exige multi-instancia).

**RF-4 — Secuenciador neutro**
El sistema aplica un orden intra-ruta fijo e idéntico a todas las asignaciones antes de computar métricas de recorrido. El secuenciador **no pretende aproximar la solución óptima del TSP**: es simple, determinista e igual para todas las estrategias, de modo que el único grado de libertad en la comparación sea la asignación (S1, D018).

**RF-5 — Runner de evaluación**
El sistema ejecuta estrategia × instancia → asignación y la persiste junto a la metadata (estrategia, parámetros, seed, versión).

**RF-6 — Evaluación de métricas**
El sistema computa las métricas de la sección 9 para cada asignación, reutilizando el servicio de métricas de SPEC-003 y agregando las nuevas.

**RF-7 — Distancias viales en lotes**
El runner consulta distancias viales (OSRM) en modo batch con caché; ofrece fallback geodésico con penalización documentada cuando el modo vial no está disponible (H012).

**RF-8 — Reporte comparativo**
El sistema genera un reporte con métricas agregadas (media, mediana, desviación) por estrategia y por familia, con anclas a los baselines BL-T y BL-C y la aplicación del criterio de selección pre-registrado (sección Criterio de Selección).

**RF-9 — Reproducibilidad**
El sistema garantiza determinismo: misma entrada + misma versión → mismo resultado (D002).

## 8. Requisitos No Funcionales

**RNF-1 — Determinismo**: corridas idénticas con la misma seed y versión (D002).

**RNF-2 — Escala**: maneja hasta 500 paquetes por instancia sin degradación del runner (PI-015).

**RNF-3 — Costo vial acotado**: el modo vial opera por lotes y con caché para no multiplicar llamadas OSRM (H010/PI-012).

**RNF-4 — Extensibilidad**: registrar una estrategia nueva no exige cambios en runner ni evaluador (HU-5).

**RNF-5 — Trazabilidad**: cada corrida persiste versión del código, parámetros y seed (HU-6).

**RNF-6 — Docker First**: el harness corre en el entorno Docker existente (PHP/Laravel backend), sin dependencias locales.

**RNF-7 — Backward compatibility**: no rompe el flujo de medición/visualización existente (SPEC-003/008/009).

## 9. Métricas

Reutilizadas de SPEC-003 (no re-inventar; ver RF-6):

- **M-1** Radio del cluster (km).
- **M-2** Separación mínima entre clusters (km).
- **M-3** `balance_index` (distribución de paquetes por ruta).
- **M-4** Distancia paquete → centroide de su ruta (km).
- **M-5** Distancia paquete → depósito (km).
- **M-6** Penalización operacional (agregado exportable RF-17).

Nuevas para esta spec:

- **M-7** Balance en **tiempo** estimado por ruta (coef. de variación), con presupuesto diario configurable.
- **M-8** Factibilidad: proporción de rutas cuyo tiempo estimado ≤ presupuesto diario.
- **M-9** Costo vial total del tour resultante (suma de arcos viales del secuenciador neutro).
- **M-10** Compacidad del clúster (dispersión intra-cluster).
  > **Pendiente de definición matemática antes de H4 (D022).** La referencia intra-cluster sobre la red vial debe definirse explícitamente — p. ej. **medoid**, **punto minimizador de distancia vial**, **centroide geográfico proyectado** u otra equivalente. El término **"centroide vial" no se utilizará** por ser ambiguo (un centroide es un concepto de espacio vectorial; la red vial no tiene centroide natural). La elección se documenta como decisión formal en H4; el implementador aplica la definición registrada sin interpretarla.
- **M-11** Tiempo de cómputo de la estrategia (para PI-012).

Toda métrica vial se mide sobre la **red vial real** (OSRM); las geodésicas se reportan solo como anexo con penalización TDI documentada.

## 10. Criterios de Aceptación

- **CA-1**: el harness registra y ejecuta A1–A2, B1–B3, BL-T y BL-C sin cambios en runner/evaluador (RF-1, RF-2).
- **CA-2**: el benchmark es el congelado en §4 (10 instancias de comparación deterministas en Gran Valparaíso + 3 de calibración excluidas) (RF-3); regenerarlas produce las mismas coordenadas (D002).
- **CA-3**: todas las estrategias se ejecutan sobre todas las instancias en una operación y generan reporte (RF-8).
- **CA-4**: las métricas reutilizadas coinciden con los cálculos de SPEC-003 en las mismas asignaciones (validación de consistencia, V-revalidación H001–H006).
- **CA-5**: el secuenciador neutro es idéntico para todas las estrategias (RF-4).
- **CA-6**: el modo vial funciona en lotes con caché y hay fallback geodésico documentado (RF-7, RNF-3).
- **CA-7**: corridas repetidas producen resultados idénticos (RF-9, RNF-1).
- **CA-8**: se produce el reporte comparativo con métricas M-1 a M-11, anclas BL-T/BL-C y la aplicación del criterio de selección (RF-8).
- **CA-9**: la evidencia queda registrada: hallazgos H019+ (incluida la prueba/refutación de HYP-010-01), actualización de evidence-matrix, D020/D021 aplicadas.
- **CA-10**: se documenta la decisión experimental de distancias (vial batch vs geodésica con penalización) con su evidencia (H007–H012).
- **CA-11**: los parámetros de todas las estrategias se fijan mediante el protocolo de calibración común antes de la corrida principal, y quedan registrados en metadata (sección Calibración de Parámetros).
- **CA-12**: la estrategia seleccionada se determina aplicando el criterio de selección pre-registrado (sección Criterio de Selección), sin re-interpretaciones post-hoc.

## Diseño experimental

En terminología experimental clásica (insumo directo para el reporte y el paper):

- **Variable independiente**: la **estrategia de asignación** (A1, A2, B1, B2, B3 + baselines BL-T, BL-C).
- **Variables dependientes**: las métricas operacionales de la sección 9 — balance temporal (M-7), factibilidad (M-8), costo vial del tour (M-9), compactación (M-10), más las reutilizadas M-1 a M-6.
- **Variables controladas (constantes entre estrategias)**: depósito fijo, benchmark congelado (seeds y composición), matriz de distancias viales, secuenciador neutro, flota = 4 vehículos, capacidad = paquetes, parámetros calibrados por protocolo común.

El diseño es **multi-instancia determinista con condiciones idénticas** (D018): la única diferencia entre corridas es la variable independiente. Las familias se usan para organizar la experimentación y el análisis exploratorio; la decisión es por estrategia.

## Calibración de Parámetros

Todas las estrategias tienen parámetros (K-Means: inicialización/iteraciones/convergencia; Balanced: tolerancia de capacidad; Sweep: punto inicial/criterio de corte; Clarke-Wright: variante paralela/criterio de merge; Nearest Neighbor: regla de inserción). Las variantes exactas quedan fijadas en §4. Para evitar favorecer a una estrategia mediante ajustes manuales específicos, se aplica un **protocolo de calibración común**:

1. **Parámetros por defecto documentados** para cada estrategia en una configuración central.
2. **Búsqueda exploratoria común**: mismo método de búsqueda y misma métrica de ajuste para todas las estrategias.
3. **Subconjunto de calibración**: la búsqueda se ejecuta sobre las **3 instancias de calibración** (§4) —nunca sobre las 10 instancias de comparación—, evitando sobreajuste al benchmark.
4. **Congelamiento pre-registrado**: los parámetros finales se fijan y registran en metadata **antes** de ejecutar la comparación; queda prohibido re-ajustarlos tras ver los resultados comparativos.

La evidencia de la calibración (rango explorado, métrica de ajuste, valores elegidos) se persiste como parte del benchmark (CA-11).

## Criterio de Selección (pre-registrado)

El objetivo no es declarar un ganador "absoluto", sino determinar **qué estrategia individual** continúa al estudio de ordenamiento intra-ruta (SPEC-011). La hipótesis (HYP-010-01) es por familia, pero la decisión es por estrategia. Para evitar re-interpretaciones post-hoc, se define **antes de la corrida** la siguiente regla práctica:

- **Umbral práctico**: la mejora media de una estrategia sobre el mejor baseline en las métricas operacionales (M-7 balance en tiempo, M-8 factibilidad, M-9 costo vial) debe exceder un umbral práctico definido al inicio (p. ej. ≥10% en al menos dos de las tres métricas).
- **Consistencia**: la ventaja debe mantenerse en la **mayoría** de las instancias (p. ej. ≥70% de las instancias), no solo en el promedio.
- **Si ninguna estrategia supera el umbral**: se documenta la H0 (ninguna estrategia razonable domina en este dominio) y se decide en evidencia qué continúa a SPEC-011.
- **Reporte**: media, mediana y desviación de cada métrica **por estrategia** (agrupadas por familia solo para exploración), ancladas a BL-T y BL-C (RF-8).

El umbral y el porcentaje de consistencia se fijan en la fase de calibración (H4) y se registran en metadata (CA-12).

## Amenazas a la validez

- **Validez interna**: el benchmark es **sintético** (D001); los resultados reflejan las distribuciones espaciales modeladas, no datos reales de la empresa. Mitigación: distribuciones que cubren los patrones del dominio (S5) y validación externa futura con datos reales (PI-013/PI-014).
- **Validez externa**: dominio **solo Gran Valparaíso** (D021). No se generaliza a otras geografías sin re-ejecutar el harness.
- **Validez de constructo**: el **secuenciador neutro** fija un recorrido consistente pero no óptimo; M-9 mide "tour con secuenciador neutro", no el costo mínimo posible. El constructo "costo operacional" se aproxima, no se mide exacto.
- **Validez de conclusión**: el tamaño del benchmark (10 instancias) limita la potencia estadística; por eso el criterio combina umbral práctico **y** consistencia entre instancias. La amenaza del orden intra-ruta se elimina en **SPEC-011** (que optimiza el recorrido sobre la estrategia seleccionada).

## Restricciones

- **Constitución del proyecto** (verificadas en plan.md):
  - **I. Evidencia Antes de Solución**: ninguna estrategia se promueve a producción sin datos del benchmark.
  - **II. Decisiones Medibles**: toda elección (distancias, secuenciador, presupuesto, calibración, criterio de selección) queda registrada como decisión o supuesto medible.
  - **III. Complejidad Incremental**: se mide la asignación primero; el orden intra-ruta queda en SPEC-011.
  - **IV. Modelado de Escenarios Reales**: dominio Valparaíso, métricas de tiempo y factibilidad (no solo distancia).
  - **V. Optimizaciones Comparables**: condiciones idénticas (D018) para todas las estrategias; secuenciador neutro fijo.
  - **VII. Conocimiento Reutilizable**: las estrategias son plugins; el harness queda como framework para SPEC-011 y futuras intervenciones.
  - **VIII. Docker First**: todo corre en el entorno existente.
- **D016** prohíbe conclusiones con n=1 → benchmark multi-instancia.
- **D020** obliga a separar baselines (técnico vs control vs operacional) al interpretar resultados.
- **D021** fija el dominio Valparaíso.
- No se modifica `.env` ni `environment.prod.ts` (skill protección archivos críticos).

## Regla de Evolución

Esta spec se considera **cerrada** cuando:

1. El harness ejecuta el benchmark completo (todas las estrategias × todas las instancias) y produce el reporte comparativo.
2. La evidencia (hallazgos, evidencia de HYP-010-01, actualización de evidence-matrix y decisiones) queda registrada.
3. Se documenta la decisión experimental de distancias viales.
4. Se confirma que las métricas reutilizadas son consistentes con SPEC-003 (V-revalidación).
5. Los parámetros quedaron fijados por el protocolo de calibración común y el criterio de selección se aplicó de forma pre-registrada (CA-11, CA-12).

Si al cerrar hay una estrategia o familia claramente superior, SPEC-011 (orden intra-ruta sobre la seleccionada) y el trabajo de integración productiva se planifican como specs siguientes.

## Supuestos

- **S1 — Secuenciador neutro**: un orden intra-ruta fijo (p. ej. vecino más cercano) es suficiente para comparar asignaciones. El secuenciador **no pretende aproximar el TSP óptimo**: es simple, determinista e idéntico para todas las estrategias; su suboptimalidad es uniforme y no sesga la comparación (valida con CA-5). El costo vial del tour resultante (M-9) se reporta explícitamente como "tour con secuenciador neutro", no como recorrido óptimo.
- **S2 — Costo vial estable**: la red vial de Gran Valparaíso (SPEC-006/007) es representativa del operador real.
- **S3 — Presupuesto diario**: se adopta un presupuesto de tiempo configurable como referencia; la factibilidad se reporta por rango de presupuesto, no con un único umbral.
- **S4 — BL-O no medible en esta spec**: la asignación experta manual requiere interfaz o datos históricos; se referencia como objetivo (D020) y su medición se planifica como trabajo futuro.
- **S5 — Instancias sintéticas representativas**: las distribuciones espaciales del benchmark (concentrada, dispersa, mixta) cubren los patrones del dominio.

## Relación con publicaciones

- **Pregunta de investigación**: PI-019 (abierta, esta spec).
- **Cierre de PI-005** (micro-ruteo bodega, H006) como objetivo secundario de esta spec: el harness debe manejar densidades altas cerca del depósito.
- **Aporta a PI-012** (costo vial) y **PI-015** (escala hasta 500).
- **Programa B** del plan de evolución original (algoritmos de asignación/VRP).

## Evolución del proyecto

- SPEC-010 cierra con la evidencia que selecciona la estrategia (o familia) a continuar — o documenta la H0 si ninguna supera el umbral práctico.
- SPEC-011: orden intra-ruta (VRP) sobre la estrategia seleccionada.
- Extensión opcional de la Familia A (DBSCAN/HDBSCAN) como SPEC-010B si el benchmark sugiere que la estructura de densidad importa.
- Validación externa con datos reales de Santiago (PI-013/PI-014) como fase posterior, reutilizando este harness.
