# PUB-003 — Portfolio Article

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v3 (SPEC-008, SPEC-009)

---

## Visual Analytics para Logística de Última Milla: De Ver a Comprender

### El problema invisible

Cuando empecé a trabajar en optimización de rutas para última milla en Valparaíso, el mapa era solo eso: un mapa. Puntos de colores, líneas entre ellos, un toggle "geodésico/vial". Funcionaba, pero **no servía para analizar**.

El problema no era técnico — OSRM ya entregaba geometrías viales reales, 22,000 puntos de geometría por evaluación. El problema era **cognitivo**: el analista no podía comparar, aislar, ni entender la dirección del recorrido.

### La evolución en tres actos

#### Acto 1: La evidencia vial (SPEC-006/007)
> *"La distancia vial es 54.3% mayor que la geodésica. Ruta D duplica su distancia (2.00×) por cruzar la bahía."*

Hallazgo contundente (H012), pero la visualización era un toggle. Para comparar, tenías que memorizar el modo geodésico, cambiar a vial, memorizar, volver. **Memoria de trabajo vs. comparación visual**.

#### Acto 2: Visual Analytics (SPEC-008)
Construí un instrumento de investigación, no una feature de producto:

**Split View** — Dos mapas, un cerebro. Geodésico a la izquierda, vial a la derecha. Zoom y pan sincronizados en <200ms. La divergencia salta a la vista.

**RoutePanel** — Lista de rutas con checkboxes. Apagas las que no importas. Haces clic en "aislar" y esa ruta brilla mientras las demás se atenúan (opacity 0.2). Contexto preservado, ruido eliminado.

**Validación real (H014–H016)**: "La función que más utilicé fue aislar una ruta". "Estos controles no añaden ruido. Por el contrario, son muy útiles." El riesgo de "más controles = más complejidad" no se cumplió.

#### Acto 3: Comprender la secuencia (SPEC-009)
Durante la validación de SPEC-008, el observador (yo) dijo: *"No logro determinar qué dirección tomó la ruta"*.

Ese fue el momento clave. **H017**: La comparación visual funciona, pero sin dirección ni secuencia, el mapa sigue siendo pasivo.

La solución no requería experimento comparativo (D019). Marcadores numerados, flechas direccionales, iconos de inicio/fin, panel de secuencia — son **patrones cartográficos universales**. Google Maps, Apple Maps, Waze, GPS industriales. Funcionan porque la convención está internalizada.

### Lo que el analista ve ahora

```
┌─────────────────────────────────────────────────────────────┐
│  SPLIT VIEW                                                 │
│  ┌──────────────────┐  ┌──────────────────┐                │
│  │   GEODÉSICO      │  │      VIAL        │  ← Sincronizados│
│  │  🟢 1 ───► 2 ───►│  │  🟢 1 ──┐   ┌─► 2│                │
│  │       │    │     │  │       ▼   ▼   │  │                │
│  │       ▼    ▼     │  │  ... curva real ...              │
│  │  3 ◄─── 4   🔴   │  │  3 ◄──┘   └──► 4 🔴              │
│  └──────────────────┘  └──────────────────┘                │
├─────────────────────────────────────────────────────────────┤
│  ROUTE PANEL                    │  SEQUENCE PANEL (aislado)│
│  ☑ Ruta A  (8 entregas)         │  1. Cliente Alpha        │
│  ☑ Ruta B  (12 entregas)  ◄───  │  2. Cliente Beta    2.3km│
│  ☐ Ruta C  (6 entregas)   aislar│  3. Cliente Gamma  5.1km │
│  ☐ Ruta D  (15 entregas)        │  4. Cliente Delta  8.7km │
│  ☐ Ruta E  (9 entregas)         │  🔴 Fin: Delta           │
└─────────────────────────────────────────────────────────────┘
```

**Popup al hacer clic en marcadores:**
> **Entrega 3 de 12**  
> Cliente: Gamma  
> Dirección: Av. Alemania 1234, Valparaíso  
> Distancia acumulada: 5.1 km (vial)  
> Tramo anterior: 2.8 km

### Hallazgos que cambian cómo trabajas

| Hallazgo | Qué significa para ti |
|----------|----------------------|
| **H014** | Encuentras la ruta con mayor divergencia vial en segundos, no minutos |
| **H015** | Aislar ≠ ocultar. Atenuación preserva contexto geoespacial |
| **H016** | Controles bien diseñados reducen carga cognitiva, no la aumentan |
| **H017→SPEC-009** | Dirección + secuencia = comprensión operacional completa |

### Métricas que importan

- **12 tests / 177 assertions** — Suite verde
- **<200ms** renderizado completo (300 entregas, 15 rutas)
- **0 recargas** de backend al alternar simple ↔ split ↔ geodésico ↔ vial
- **100% compatibilidad** EXP-001 (geodésico) y EXP-002 (vial)

### El siguiente paso: SPEC-011 (Optimizar)

SPEC-009 cierra el ciclo de **interpretación**. Ahora el analista ve el recorrido real, con dirección, secuencia y distancias.

Lo que sigue es **optimizar ese recorrido**. SPEC-011 aplicará 2-opt y Or-opt sobre la asignación B3-NearestNeighbor (mejor costo vial en SPEC-010: 568 km vs 830 km baseline). El secuenciador neutro actual (BL-S) es subóptimo y domina el trade-off de balance temporal (M-7).

La visualización ya está lista: los marcadores y flechas mostrarán el orden optimizado. Solo cambia el generador de la secuencia.

### Reflexión metodológica

Este proyecto no construyó "un mapa bonito". Construyó **evidencia** en cada capa:

1. **SPEC-003/004**: Métricas cuantitativas + experimento controlado
2. **SPEC-006/007**: Red vial real + validación de hallazgos previos (V001–V006)
3. **SPEC-008**: Instrumento visual experimental + hallazgos cualitativos (H013–H017)
4. **SPEC-009**: Mejora pragmática basada en patrón validado (H017)
5. **SPEC-010**: Framework experimental de asignación + veredicto mecánico (H020)
6. **SPEC-011**: Ordenamiento intra-ruta (próximo)

Cada capa se apoya en la anterior. Cada hallazgo tiene trazabilidad. Cada decisión está documentada.

---

*Este artículo deriva de `documento-tecnico-v3` (SPEC-008, SPEC-009). Hallazgos completos en `research/hallazgos.md` (H013–H020). Decisiones en `research/decisiones.md` (D015–D019, D020–D027). Código en `specs/008-visual-analytics-comparacion/` y `specs/009-route-sequence-interpretation/`.*