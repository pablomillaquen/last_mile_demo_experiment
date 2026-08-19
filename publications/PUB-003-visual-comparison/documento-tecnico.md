---
title: "Visual Analytics para Comparación de Modelos de Distancia en Logística de Última Milla: De la Visualización Pasiva a la Interpretación Operacional"
type: "technical-paper"
author: "Sistema"
date: "2026-08-19"
status: "published"
source_specs: ["SPEC-008", "SPEC-009"]
word_count: 0
target_audience: "technical"
---

## Introducción

Los documentos técnicos v1 y v2 establecieron respectivamente: (1) un marco reproducible para evaluación de operaciones logísticas usando distancias geodésicas (SPEC-003, SPEC-004), y (2) la integración de red vial real mediante OSRM, demostrando que la distancia geodésica subestima el esfuerzo operacional en un 54.3% para el caso de Valparaíso (SPEC-006, SPEC-007, H012).

SPEC-007 resolvió la visualización básica de rutas viales sobre el mapa, introduciendo un selector geodésico/vial y geometrías de red real. Sin embargo, el análisis visual presentaba limitaciones estructurales: solo un modo visible a la vez, todas las rutas simultáneamente, sin capacidad de aislar una ruta específica, y sin indicadores de dirección de recorrido.

Este documento técnico v3 presenta la evolución desde una herramienta de visualización pasiva hacia una herramienta de **Visual Analytics** (SPEC-008) y posteriormente hacia una herramienta de **interpretación operacional activa** (SPEC-009), permitiendo al analista comparar modelos, aislar rutas y comprender la secuencia de entregas en un solo vistazo.

## Problema de Investigación

¿Cómo transformar la visualización de rutas de última milla de una representación estática a una herramienta analítica que permita: (a) comparación simultánea de modelos geodésico y vial, (b) selección y aislamiento de rutas individuales, y (c) interpretación de la dirección y secuencia operacional de cada ruta?

## Hipótesis

**HYP-008-01 (SPEC-008)**: La comparación visual simultánea (split view) y la selección individual de rutas permiten identificar patrones, diferencias y efectos operacionales que son difíciles de detectar mediante métricas agregadas o alternancia secuencial de modos.

**H0 (SPEC-009, confirmada por H017)**: La ausencia de indicadores de dirección y secuencia dificulta la interpretación operacional de las rutas. La incorporación de marcadores numerados, flechas direccionales, iconos distintivos de inicio/fin y panel de secuencia resolverá el problema, permitiendo al analista comprender el recorrido y el orden de entregas en un solo vistazo.

## Metodología

### SPEC-008: Visual Analytics Comparativa

**Diseño experimental**: Se construye un instrumento de investigación visual (no una funcionalidad de producto terminada) con las siguientes intervenciones experimentales para evaluar PI-016 y PI-017:

1. **Split View**: Dos mapas sincronizados (geodésico izquierda, vial derecha) con sincronización de zoom y desplazamiento (<200ms).
2. **RoutePanel**: Listado interactivo de rutas con toggle on/off y capacidad de aislamiento (atenuación opacity 0.2 de no seleccionadas).
3. **Compatibilidad**: Preservación del toggle simple de SPEC-007, fallback geodésico para EXP-001, ambas geometrías para EXP-002.

**Validación**: Observación directa de uso real (H2–H4) por el investigador principal, con registro de hallazgos cualitativos H013–H017. El protocolo M4 (medición cuantitativa de tiempo de identificación) no se ejecutó formalmente debido a amenazas metodológicas (n=1, conocimiento previo, efecto de aprendizaje); se documentó como demostración exploratoria (D016).

### SPEC-009: Interpretación de la Secuencia Operacional

**Contexto**: H017 de SPEC-008 identificó y validó el problema: *"No logro determinar qué dirección tomó la ruta"*. El observador sugirió explícitamente puntos numerados y flechas como soluciones.

**Decisión metodológica (D019)**: A diferencia de D018 (que exigía intervenciones experimentales competidoras), SPEC-009 implementa directamente marcadores numerados, flechas direccionales e iconos de inicio/fin como **mejora de producto**, no como experimento comparativo. Razones: (1) problema ya validado (H017), (2) soluciones son patrones cartográficos universales (Google Maps, Apple Maps, Waze), (3) soluciones complementarias, no competitivas, (4) fase experimental alcanzó su propósito metodológico.

**Alcance implementado**:
- Marcadores numerados (1, 2, 3...) en cada parada, color de la ruta, ambos modos y vistas
- Flechas direccionales a intervalos regulares sobre polilíneas (geodésico y vial)
- Iconos distintivos: bodega (🟢/🏠), última entrega (🔴/🏁)
- Panel de secuencia lateral al aislar ruta (orden, cliente, dirección, distancia acumulada)
- Popup de entrega al hacer clic (orden, cliente, dirección, distancia acumulada, distancia tramo, modo activo)
- Integración completa con SplitView, RoutePanel, aislamiento, preservación de estado simple↔split

## Resultados

### SPEC-008: Hallazgos de Visual Analytics

**H013**: Una evaluación vial contiene información suficiente para representar simultáneamente trayectorias geodésicas y viales mediante distintas interpretaciones visuales de los mismos `route_legs`. Las métricas cuantitativas continúan representando únicamente el modo de ejecución; la comparación visual y la cuantitativa son problemas distintos.

**H014**: La visualización comparativa simultánea (split view) reduce el esfuerzo de interpretación de diferencias entre modelos, permitiendo identificar rápidamente la ruta con mayor divergencia sin alternancia manual de modos. Respaldo cualitativo a HYP-008-01.

**H015**: El aislamiento de rutas (atenuación vs ocultación) aumenta la capacidad de análisis al reducir interferencia visual sin perder contexto geográfico. Fue la función más utilizada durante la validación.

**H016**: El RoutePanel aporta control analítico sin aumentar la carga cognitiva percibida, contradiciendo el riesgo de diseño identificado en PI-017.

**H017**: La ausencia de indicadores de dirección limita la interpretación operacional, incluso con comparación visual efectiva. Abre SPEC-009.

### SPEC-009: Indicadores de Dirección y Secuencia

Los criterios de aceptación CA1–CA12 validan funcionalmente la implementación:
- Marcadores numerados visibles y legibles (CA1)
- Flechas direccionales en ambos modos (CA2)
- Iconos distintivos bodega/fin (CA3)
- Panel de secuencia con orden correcto (CA4)
- Popup con detalles completos (CA5)
- Compatibilidad SplitView, RoutePanel, aislamiento (CA6–CA8)
- Estado preservado al alternar modos (CA9)
- EXP-001 compatible (CA10)
- Rendimiento <200ms para 300 entregas (CA11)
- Sin recarga de backend (CA12)

## Hallazgos Formales

**H013–H017** (SPEC-008): Documentados en `research/hallazgos.md`. Transforman el mapa de visualización pasiva a herramienta analítica.

**H018–H020** (SPEC-010, contexto para v3): Snapping implícito OSRM, cobertura vial por instancia, ninguna estrategia supera criterio CA-12.

## Limitaciones

### SPEC-008
1. **Validez visual**: Hallazgos H013–H017 basados en observación de un solo investigador (n=1, no ciego). No constituyen evidencia estadística.
2. **M4 no ejecutado**: Amenazas metodológicas impiden inferencia cuantitativa sobre HYP-008-01.
3. **Ejecución única**: Validación sobre una sola evaluación (EXP-002, Ruta D conocida).

### SPEC-009
1. **No experimental**: Validación funcional/usabilidad, no comparativa estadística.
2. **Patrones asumidos**: Marcadores y flechas son convenciones universales; no se midió su efectividad vs alternativas.
3. **Cobertura datos**: Popup requiere detalles de entrega en backend; sin ellos muestra solo ID numérico.

## Conclusiones

SPEC-008 demuestra que la **comparación visual simultánea** y el **aislamiento de rutas** son intervenciones de alto valor analítico: reducen interferencia, mantienen contexto, y permiten identificar divergencias modelo geodésico/vial que son invisibles en métricas agregadas.

SPEC-009 resuelve el gap crítico identificado en H017: la **interpretación de la secuencia operacional**. Los indicadores visuales (números, flechas, iconos, panel) convierten el mapa en una herramienta de análisis operacional activo, permitiendo al analista comprender el recorrido completo en un solo vistazo.

La progresión del proyecto consolida la narrativa:

```
SPEC-003  Simular          →  Asignación manual sin herramientas visuales
SPEC-006  Modelar          →  Red vial real (OSRM)
SPEC-008  Comparar         →  Split view + RoutePanel + aislamiento
SPEC-009  Comprender       →  Marcadores numerados + flechas + panel de secuencia
                              ↑
Futuro:    Interpretar    →  Optimizar             →  Predecir
```

SPEC-009 cierra el ciclo de "interpretación" iniciado en SPEC-008. Las próximas fases (SPEC-011: ordenamiento intra-ruta/VRP) dependen de que el analista pueda comprender fielmente el recorrido actual para luego optimizarlo.

## Trabajo Futuro

1. **SPEC-011**: Ordenamiento intra-ruta (VRP) sobre la estrategia B3-NearestNeighbor seleccionada por evidencia descriptiva en SPEC-010. El secuenciador neutro (BL-S) es subóptimo y domina el trade-off M-7; 2-opt y Or-opt permitirán re-evaluar el valor de la red vial durante la construcción.
2. **Validación multi-observador**: Diseñar protocolo M4 riguroso (n>1, evaluaciones múltiples, observador ciego) para HYP-008-01.
3. **Animación secuencial**: Evaluar si reproducción temporal aporta valor vs marcadores estáticos (PI-018 residual).
4. **Integración productiva**: Llevar la visualización analítica a interfaz de operador real (BL-O).

---

### Tabla de Acrónimos

| Acrónimo | Significado |
|----------|-------------|
| OSRM | Open Source Routing Machine |
| OSM | OpenStreetMap |
| TDI | Territorial Distortion Index (M006) |
| SPEC | Especificación formal del proyecto |
| H | Hallazgo formal (research/hallazgos.md) |
| PI | Pregunta de Investigación (research/preguntas-investigacion.md) |
| D | Decisión (research/decisiones.md) |
| KD | Knowledge Debt (research/knowledge-debt.md) |
| BL-S | Baseline Sequencer (secuenciador neutro de SPEC-010) |
| M-x | Métrica del sistema |

---

*Documento generado a partir de los resultados de SPEC-008 y SPEC-009. Hallazgos formales, preguntas de investigación, decisiones y knowledge debt referenciados están documentados en `research/`.*