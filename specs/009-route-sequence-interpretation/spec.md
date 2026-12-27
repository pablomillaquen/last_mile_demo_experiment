# Feature Specification: Interpretación de la Secuencia Operacional

**Feature Branch**: `009-route-sequence-interpretation`

**Created**: 2026-07-31

**Status**: CERRADA (2026-12-27) — validación H8 completa; desviaciones funcionales y trabajo posterior documentados en §12 y `tasks.md`

## 1. Contexto

SPEC-008 introdujo visual analytics comparativa (SplitView, RoutePanel, aislamiento) y validó
experimentalmente que el mapa podía transformarse de herramienta de visualización a herramienta
de análisis. Durante la validación, el observador identificó una limitación estructural:

> **H017**: La ausencia de indicadores de dirección de recorrido limita la interpretación
> operacional de las rutas.

El observador reportó: *"No logro determinar qué dirección tomó la ruta"* y sugirió puntos
numerados y flechas direccionales como posibles soluciones.

SPEC-008 documentó esto como una pregunta de investigación abierta (PI-018), con **D018**
sugiriendo que las futuras mejoras debían formularse como intervenciones experimentales
competidoras.

Sin embargo, tras revisar el problema, el equipo concluye que **el problema está
identificado, validado y la solución es un patrón cartográfico bien establecido**: los
marcadores numerados y las flechas direccionales son convenciones universalmente reconocidas
en sistemas de mapas (Google Maps, Apple Maps, Waze, GPS industriales). No se trata de una
hipótesis a validar estadísticamente, sino de un **gap de implementación** entre el conocimiento
visual disponible y la experiencia del usuario.

**Impacto operacional**: Sin indicadores de dirección y secuencia, el analista no puede:
1. Determinar el orden en que se visitan las entregas.
2. Saber hacia dónde avanza el vehículo en cada tramo.
3. Identificar rápidamente el inicio (bodega) y el final (última entrega) de una ruta.
4. Corroborar visualmente la secuencia de paradas sin alternar entre vistas.

Esto limita la capacidad del sistema para servir como herramienta de análisis operacional
auténtico, reduciéndolo a un visor pasivo.

---

## 2. Hipótesis

**H0**: La ausencia de indicadores de dirección y secuencia dificulta la interpretación
operacional de las rutas.

**H1 (Confirmada por H017)**: La incorporación de marcadores numerados, flechas direccionales,
iconos distintivos de inicio/fin y panel de secuencia resolverá el problema identificado,
permitiendo al analista comprender el recorrido y el orden de entregas en un solo vistazo.

> **Nota metodológica**: A diferencia de SPEC-008, esta hipótesis no se trata de validar
> experimentalmente. H017 ya confirmó la existencia del problema mediante observación
> directa de uso real. Las soluciones propuestas son patrones cartográficos establecidos.
> La hipótesis se valida mediante **criterios de aceptación funcionales y de usabilidad**.

---

## 3. Objetivo

Mejorar la capacidad del analista para comprender el recorrido y el orden de las entregas
mediante indicadores visuales de dirección y secuencia, transformando el mapa de una
herramienta de visualización pasiva a una herramienta de interpretación operacional activa.

---

## 4. Alcance

### Marcadores numerados
- Mostrar un marcador numerado en cada punada de entrega, con el mismo color de la ruta.
- El número refleja el orden de visita (1, 2, 3, ...).
- Funciona en ambos modos: geodésico y vial.
- Funciona en ambas vistas: simple y split.

### Flechas direccionales
- Renderizar flechas a lo largo de las polilíneas para indicar dirección de recorrido.
- Las flechas se distribuyen a intervalos regulares a lo largo de la polilínea.
- Adaptadas a la geometría real (segmentos de red vial en modo vial, segmentos geodésicos
  en modo geodésico).

### Iconos distintivos
- **Bodega (inicio)**: icono distintivo (🟢 / 🏠) en la posición de la bodega.
- **Última entrega (fin)**: icono distintivo (🔴 / 🏁) en la posición de la última entrega.
- Los iconos deben ser consistentes entre modo simple y split.

### Panel de secuencia
- Cuando una ruta está seleccionada/aislada, mostrar un panel lateral con el orden de entregas.
- El panel muestra: número de orden, nombre del cliente, dirección, y distancia acumulada.
- El panel es colapsable y no obstruye el mapa.

### Popup de entrega
- Al hacer clic en un marcador de entrega, mostrar un popup con:
  - Número de orden (ej: "6 de 18")
  - Nombre del destinatario
  - Dirección de entrega
  - Distancia acumulada desde el inicio
  - Distancia mode (geodésico/vial) de ese tramo

### Integración con SPEC-008
- Todo funciona en SplitView (marcadores y flechas en ambos mapas sincronizados).
- RoutePanel controla la visibilidad de marcadores y flechas.
- Aislamiento atenúa marcadores y flechas de rutas no seleccionadas.
- Estado de selección preservado al alternar simple/split.

### Backend (mínimo)
- Exponer detalles de entrega (nombre, dirección) en `route_legs` o en un endpoint
  relacionado, sin modificar evaluaciones históricas.

## 5. Exclusiones

- No se introducen animaciones de recorrido ni reproducción temporal.
- No se implementan gradientes de color por tiempo.
- No se implementan narrativas de navegación ("giró a la derecha en...").
- No se modifican algoritmos de cálculo de distancia, métricas existentes o modelos
  de dominio del backend.
- No se implementa 3D ni reconstrucciones de edificios.
- No se resuelve PI-018 como experimento comparativo (puntos numerados vs flechas vs
  gradiente). Las soluciones propuestas son complementarias, no competitivas.

---

## 6. Historias de Usuario

### HU1 — Marcadores numerados (RF1)
**Como** analista logístico
**Quiero** ver un número en cada parada de la ruta
**Para** determinar el orden de visita sin alternar entre vistas

**Criterios de aceptación**:
1. Cada entrega muestra un marcador con su número de secuencia.
2. El número es visible y legible sobre el mapa.
3. El color del marcador coincide con el color de la ruta.
4. Los marcadores se ocultan cuando se desactiva la ruta.

### HU2 — Flechas direccionales (RF2)
**Como** analista logístico
**Quiero** ver flechas sobre las polilíneas de la ruta
**Para** comprender hacia dónde avanza el vehículo en cada tramo

**Criterios de aceptación**:
1. Las flechas aparecen a lo largo de la polilínea en ambos modos (geodésico/vial).
2. Las flechas siguen la dirección del recorrido.
3. Las flechas se atenúan cuando la ruta no está aislada.
4. No degradan el rendimiento del mapa.

### HU3 — Iconos de inicio y fin (RF3)
**Como** analista logístico
**Quiero** distinguir visualmente el inicio (bodega) y el fin (última entrega) de la ruta
**Para** identificar rápidamente el punto de partida y el punto final

**Criterios de aceptación**:
1. La bodega muestra un icono distintivo (🟢/🏠).
2. La última entrega muestra un icono distintivo (🔴/🏁).
3. Los iconos son consistentes entre modo simple y split.
4. Los iconos se atenúan junto con el resto de marcadores cuando la ruta no está aislada.

### HU4 — Panel de secuencia (RF4)
**Como** analista logístico
**Quiero** ver el orden de entregas en un panel lateral al seleccionar una ruta
**Para** corroborar visualmente la secuencia sin inspeccionar cada marcador individualmente

**Criterios de aceptación**:
1. Al aislar una ruta, se muestra un panel con la secuencia ordenada de entregas.
2. El panel muestra: número, cliente, dirección y distancia acumulada.
3. El panel es colapsable.
4. El panel desaparece al salir del aislamiento.

### HU5 — Popup de entrega (RF5)
**Como** analista logístico
**Quiero** hacer clic en un marcador para ver detalles de la entrega
**Para** obtener información específica sin perder contexto del mapa

**Criterios de aceptación**:
1. Al hacer clic en un marcador, se muestra un popup con: orden, cliente, dirección,
   distancia acumulada, distancia del tramo.
2. El popup muestra el modo activo (geodésico/vial).
3. El popup se cierra al hacer clic en otro marcador o al hacer clic fuera.

### HU6 — Compatibilidad con SPEC-008 (RF6)
**Como** usuario del sistema
**Quiero** que los indicadores de dirección funcionen dentro de SplitView, RoutePanel y aislamiento
**Para** mantener la funcionalidad de análisis visual existente

**Criterios de aceptación**:
1. Los marcadores y flechas aparecen en ambos mapas del SplitView.
2. RoutePanel controla la visibilidad de marcadores y flechas.
3. El aislamiento atenúa marcadores y flechas de rutas no seleccionadas.
4. El estado se preserva al alternar simple/split.

---

## 7. Requisitos Funcionales

| ID | Descripción | Relación |
|---|---|---|
| RF1 | Mostrar marcadores numerados (1, 2, 3...) en cada parada de la ruta, con color de la ruta | HU1 |
| RF2 | Mostrar flechas direccionales a intervalos regulares a lo largo de las polilíneas | HU2 |
| RF3 | Diferenciar visualmente la bodega (inicio) con icono 🟢/🏠 y la última entrega (fin) con icono 🔴/🏁 | HU3 |
| RF4 | Mostrar un panel lateral con la secuencia ordenada de entregas al aislar una ruta | HU4 |
| RF5 | Mostrar popup con detalles de entrega (orden, cliente, dirección, distancia acumulada, distancia tramo) al hacer clic en un marcador | HU5 |
| RF6 | Los marcadores, flechas e iconos funcionan en SplitView, con control de RoutePanel y atenuación de aislamiento | HU6 |
| RF7 | El backend expone detalles de entrega (nombre, dirección) en route_legs o endpoint asociado | HU5 |
| RF8 | Si no hay detalles de entrega disponibles, el marcador/popup muestra ID numérico sin nombre | HU5 |
| RF9 | Los marcadores se actualizan en tiempo real al cambiar el modo (geodésico ↔ vial) | HU1 |
| RF10 | El panel de secuencia muestra la distancia acumulada correcta según el modo activo (geodésico/vial) | HU4 |

---

## 8. Requisitos No Funcionales

| ID | Descripción |
|---|---|
| RNF1 | El renderizado de marcadores, flechas e iconos no debe degradar el rendimiento del mapa en más del 10% con datasets de hasta 15 rutas y 300 entregas |
| RNF2 | Las flechas deben renderizarse a no más de 200ms después del renderizado de la polilínea |
| RNF3 | El panel de secuencia debe colapsarse sin perder el estado de ruta aislada |
| RNF4 | La integración con SplitView debe mantener la sincronización de mapas funcional |
| RNF5 | No se requiere recargar datos del backend al alternar simple/split o geodésico/vial |
| RNF6 | El backend no modifica evaluaciones históricas (EXP-001, EXP-002) — solo agrega datos a la respuesta API |

---

## 9. Métricas

| Métrica | Descripción | Cómo se mide |
|---|---|---|
| M1 | Tiempo de renderizado de marcadores | Tiempo desde datos recibidos hasta todos los marcadores visibles |
| M2 | Legibilidad de flechas | Verificación visual: flechas visibles a zoom level ≥ 11 |
| M3 | Consistencia de números | El número en el marcador coincide con la posición en route_legs |
| M4 | Cobertura de secuencia | Porcentaje de entregas con marcador numerado (debe ser 100%) |
| M5 | Estado preservado al alternar modo | visibleRoutes, isolatedRoute y selectedRoute preservados al cambiar simple↔split |

---

## 10. Criterios de Aceptación

| ID | Criterio | Tipo |
|---|---|---|
| CA1 | Cada parada de entrega muestra un marcador numerado con el color de su ruta | Funcional |
| CA2 | Las flechas direccionales aparecen a lo largo de las polilíneas en modo geodésico y vial | Funcional |
| CA3 | La bodega muestra icono 🟢/🏠 y la última entrega muestra icono 🔴/🏁 | Funcional |
| CA4 | El panel de secuencia muestra el orden correcto de entregas al aislar una ruta | Funcional |
| CA5 | El popup de entrega muestra orden, cliente, dirección y distancia acumulada | Funcional |
| CA6 | Los marcadores y flechas funcionan dentro de SplitView (ambos mapas) | Compatibilidad |
| CA7 | RoutePanel controla visibilidad de marcadores y flechas (desactivar ruta → oculta marcadores) | Compatibilidad |
| CA8 | El aislamiento atenúa marcadores y flechas de rutas no seleccionadas (opacity 0.2) | Compatibilidad |
| CA9 | El estado de selección se preserva al alternar simple ↔ split | UX |
| CA10 | EXP-001 (sin route_legs) muestra solo marcadores sin error, o mensaje claro | Compatibilidad |
| CA11 | Renderizado de marcadores completa en <200ms con 300 entregas | Rendimiento |
| CA12 | No se requiere recargar datos del backend al alternar modos | Rendimiento |

---

## Restricciones

Esta especificación cumple la Constitución del proyecto:

- **Evidencia antes de solución**: H017 documentó el problema observado durante uso real. Las
  soluciones (marcadores numerados, flechas) son patrones cartográficos establecidos, no
  hipótesis nuevas.
- **Decisiones medibles**: Las métricas M1–M5 permiten cuantificar el impacto en
  legibilidad, rendimiento y consistencia.
- **Complejidad incremental**: Se extiende MapView/SplitMapView sin modificar modelos
  backend existentes. El cambio backend es mínimo (agregar detalles de entrega a la respuesta
  de API).
- **Docker First**: Los cambios son frontend (TypeScript/React) + un mínimo de backend (PHP).
  Docker Compose sigue funcionando sin cambios de infraestructura.
- **Visualización como análisis**: Los marcadores numerados y flechas convierten el mapa en
  una herramienta de interpretación operacional, no solo de visualización.
- **Optimizaciones comparables**: El panel de secuencia permite comparar visualmente el orden
  de entregas entre el recorrido geodésico y vial.

### Relación con D018

**D018** sugirió que las mejoras de visualización debían formularse como intervenciones
experimentales competidoras. SPEC-009 se desvía de este enfoque por las siguientes razones:

1. **El problema ya está validado** (H017): no se trata de una hipótesis a investigar, sino de
   un gap de implementación identificado mediante observación directa.
2. **Las soluciones son patrones establecidos**: marcadores numerados y flechas direccionales
   son convenciones universales en sistemas de mapas. No plantean incertidumbre técnica.
3. **La evolución del producto requiere avance pragmático**: la iteración investigativa
   (D015, D016) alcanzó su límite en SPEC-008. El siguiente paso es aplicar conocimiento
   acumulado a mejoras concretas.

> **Nota**: Esta desviación de D018 se documenta como **D019** en `research/decisiones.md`.
> Futuras mejoras visuales que planteen incertidumbre real sobre el enfoque seguirán el
> protocolo experimental de D018.

---

## Regla de Evolución

Esta nueva feature cumple las siguientes condiciones:

1. **Representa un problema operacional real**: H017 documentó la ausencia de indicadores de
   dirección durante el uso real del sistema.
2. **Permite medir una característica del sistema**: M1 (tiempo render), M3 (consistencia),
   M4 (cobertura de secuencia) son métricas verificables.
3. **Introduce una mejora cuantificable**: La capacidad de interpretar el recorrido y orden de
   entregas mejora de forma medible mediante marcadores numerados, flechas y panel de secuencia.
4. **Permite comparar dos estrategias distintas**: La secuencia geodésica vs vial ahora es
   visible y comparable, ya que ambas muestran marcadores numerados y flechas.

---

## Supuestos

- `route_legs` ya contiene la secuencia completa (cadenas de `from_delivery_id →
  to_delivery_id`, ordenados). La primera leg parte de la bodega (`from_delivery_id:
  null`); la última retorna a la bodega (`to_delivery_id: null`).
- La bodega está disponible vía `settingsApi` (misma lógica SPEC-007/SPEC-008).
- El backend puede enriquecer `route_legs` con detalles de paquetes (nombre, dirección)
  sin modificar evaluaciones históricas.
- No se requiere autenticación ni permisos de usuario para acceder al visor.
- El entorno de desarrollo (Docker Compose) sigue funcionando sin cambios.

---

## Relación con publicaciones

SPEC-009 no genera hallazgos experimentales nuevos, pero **enriquece la narrativa
documental** al transformar las capturas de SPEC-008 en una herramienta de análisis operacional:

- **documento-tecnico-v3** (trabajo posterior, T056): se mantiene con alcance SPEC-008; la publicación de SPEC-009 quedó consolidada en PUB-003.
- **PUB-003**: La visualización con marcadores numerados y flechas fortalece la narrativa
  de comparación geodésico/vial.
- **PUB-004** (potencial; entregable posterior T057): demostración de cómo la interfaz
  permite inspeccionar el recorrido de una ruta con un solo vistazo. El PUB-004 existente
  corresponde a estrategias de asignación (SPEC-010/011), no a este portfolio.

---

## Evolución del proyecto

La progresión del proyecto continúa la narrativa de SPEC-008:

```
SPEC-003  Simular          →  Asignación manual sin herramientas visuales
SPEC-006  Modelar          →  Red vial real (OSRM)
SPEC-008  Comparar         →  Split view + RoutePanel + aislamiento
SPEC-009  Comprender       →  Marcadores numerados + flechas + panel de secuencia
                             ↑
Futuro:    Interpretar    →  Optimizar             →  Predecir
```

SPEC-009 cierra el ciclo de "interpretación" iniciado en SPEC-008. Las próximas fases
naturales (optimización algorítmica, predicción de tiempos) dependen de que el analista
pueda comprender fielmente el recorrido actual.

---

## 12. Cierre (2026-12-27)

**Estado**: CERRADA — alcance implementado y validado conforme a los criterios de aceptación CA1–CA12, con desviaciones funcionales y trabajo posterior explícitamente identificados.

- **Validación H8**: CA1–CA9, CA11 y CA12 acreditados; CA10 corregido y revalidado (fallback sin `route_legs`/`deliveries` muestra "Sin datos de secuencia disponibles para esta evaluación"). Evidencia en `h8-validation.md` y `assets/captures/01–05`; evaluación vial 13 y geodésica 5 seleccionadas por características. CA11 en build de producción: mediana 115.05 ms (9/10 corridas <200 ms; 1ª en frío 558 ms; umbral 200 ms intacto).
- **Desviaciones funcionales aceptadas (no bloqueantes; tareas sin marcar)**:
  - **T026**: el panel de secuencia no muestra **duración estimada** (sí número, cliente, dirección, distrito/ciudad y distancia acumulada). CA4 validado.
  - **T032**: el popup de entrega no muestra **distancia del tramo** (sí orden, cliente, dirección, tracking, comuna/ciudad, distancia acumulada y modo). CA5 validado.
  - Se registran como funcionalidades pendientes, **no** como requisitos cumplidos.
- **Trabajo posterior (tareas sin marcar)**:
  - **T056**: `publications/documentacion/documento-tecnico-v3.md` mantiene alcance SPEC-008; SPEC-009 está consolidado en `publications/PUB-003-visual-comparison/documento-tecnico.md`.
  - **T057**: portfolio de visual analytics enriquecida queda como trabajo editorial posterior; el PUB-004 existente corresponde a estrategias de asignación (SPEC-010/011).
- **Deuda externa no incluida**: warnings React de claves duplicadas en `MapsSection` (`files.maps.routes` duplicados) y favicon 404; documentados como deuda separada, no corregidos en SPEC-009.
- **Trazabilidad**: H017 atendido → **H023** (`research/hallazgos.md`, `research/evidence-matrix.md`, PI-018); H018 permanece en SPEC-010 (OSRM snapping).
- **Significado del cierre**: el alcance de SPEC-009 quedó implementado y validado conforme a sus criterios de aceptación, con desviaciones y trabajo posterior identificados; no significa que todas las funcionalidades originalmente contempladas estén completas.
