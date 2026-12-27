# Knowledge Debt (KD) — Registro del proyecto

*Artifacto propuesto dentro de EDSE (ver skill, extensión propuesta). Este archivo registra los Knowledge Debts identificados en este proyecto.*

## Naturaleza del artefacto

```
Knowledge Debt NO representa trabajo pendiente.

Knowledge Debt representa conocimiento insuficiente
demostrado mediante evidencia experimental.

Su existencia no implica una falla del proyecto.

Al contrario:

su aparición indica que el proceso experimental produjo
nuevas preguntas científicamente justificadas.

Una Knowledge Debt sólo puede cerrarse mediante nueva
evidencia obtenida en una SPEC posterior.
```

Este archivo no es una lista de pendientes: es el registro de las preguntas nuevas que la investigación produjo al alcanzar el límite de su evidencia. Cada KD documentado es señal de que el proceso experimental funcionó — descubrió incertidumbres genuinas en lugar de esconderlas.

## Definición operacional

> **Knowledge Debt (KD)**: existe una pregunta de investigación válida (PI) cuyo experimento ya se ejecutó y produjo evidencia, pero esa evidencia es **insuficiente** para tomar una decisión. La insuficiencia genera una **nueva investigación** (SPEC futura).

**Criterios estrictos de creación** — solo se registra un KD si cumple los cinco puntos:

1. Existe una **PI explícita** (o pregunta de investigación formal).
2. Existe un **experimento ejecutado** (no un TODO ni una idea).
3. Existe **evidencia** recolectada del experimento.
4. Esa evidencia es **insuficiente** para tomar una decisión (confianza < umbral, efecto no cuantificado, dominio no generalizado).
5. La insuficiencia genera una **nueva investigación** (no una implementación).

Si falta cualquiera de los cinco puntos, **no es KD** — es otra cosa:

| No es KD | Es | Tratamiento |
|----------|----|-------------|
| Celdas `—` del mapa de trazabilidad | Documentation Debt | Registrarlas como deuda documental, no como KD |
| Decisión sin enlazar a su fuente | Documentation Debt | Completar la cadena de trazabilidad |
| Hallazgo que no requirió decisión | Finding (DOCUMENTED) | Cierre de hallazgo |
| Feature deseada sin experimento | Requisito / Product Backlog | No se registra aquí |

## Distinción entre deudas

```
Technical Debt
        │
        ├── afecta el software → implementación futura

Documentation Debt
        │
        ├── afecta la documentación → trabajo documental futuro

Knowledge Debt
        │
        └── afecta el conocimiento científico → nueva investigación / SPEC
```

## Ciclo de vida del Knowledge Debt

Un KD pasa por los siguientes estados (modelo alineado con EDSE, sección 19 del skill):

```
Open → Reduced → Resolved / Refuted
   \                /
    └── Archived ──┘
```

| Estado | Significado |
|--------|-------------|
| **Open** | Pregunta válida, evidencia insuficiente, sin investigación que la haya abordado aún |
| **Reduced** | Una SPEC redujo la incertidumbre sin eliminarla (queda incertidumbre parcial) |
| **Resolved** | La evidencia de una SPEC posterior respondió la pregunta → se cierra |
| **Refuted** | La evidencia demostró que la pregunta no era válida o que el fenómeno no existe → se cierra |
| **Archived** | La pregunta dejó de ser relevante (cambio de dirección, otra investigación la respondió indirectamente, contexto obsoleto) → se archiva con justificación |

**Regla EDSE — Revisión periódica de Knowledge Debt**

> Ningún Knowledge Debt puede permanecer indefinidamente en estado **"Open" / "No analizado"**. Cada KD debe re-evaluarse periódicamente (N es un parámetro del proceso, no un número fijo) **o cuando ocurra un cambio relevante en el contexto del proyecto**: nueva evidencia, nueva SPEC, cambio de dominio, nuevos datos o modificación del problema de investigación.

> La re-evaluación puede concluir que el KD:
> * sigue siendo relevante y permanece **Open**;
> * fue **Reduced** parcialmente;
> * fue **Resolved**;
> * fue **Refuted**;
> * dejó de ser relevante y se **Archived** con su justificación.

> *Justificación del parámetro N flexible*: KD-003 (benchmark sintético) no se resolverá hasta que existan datos reales, y KD-004 (Valparaíso) hasta disponer de otro dominio; forzar una nueva SPEC solo porque pasaron N iteraciones no tendría sentido. En cambio, KD-001 y KD-002 tienen investigación inmediatamente relacionada (SPEC-011) y deben revisarse ahora.

## Seguimiento por SPEC (estado de cada KD en cada experimento)

Cada SPEC que toca un KD debe registrar, en su documento técnico de cierre, el estado del KD y su evidencia. Columna "Próxima evidencia esperada": qué experimento/evidencia permitiría cerrar el KD (no una tarea, sino una fuente de evidencia).

| KD | Estado | Evidencia | Próxima evidencia esperada |
|----|--------|-----------|----------------------------|
| KD-001 | Reduced | H021, `sequencing_vial_20261227_010133.json`: M-9 −4.98% (cons. 100%) sin degradar M-8; M-7 +2.93%/+0.65% (<10%) | Función objetivo multi-criterio / restricción explícita de balance |
| KD-002 | Reduced | H021/H022, `sequencing_vial_20261227_010133.json`: efecto del secuenciador aislado sobre B3 fija (10 instancias) | Experimento factorial asignación × secuenciador (condicional; no automático) |
| KD-003 | Open | Harness + T018 (matriz vial 300×300 batch+caché) | Datos reales de operación (S4 / BL-O) |
| KD-004 | Open | Resultados Gran Valparaíso (D006, D021) | Segundo dominio / otro grafo OSRM (PI-013/PI-014) |

## Registro

### KD-001 — Trade-off estructural M-7 ↔ M-8/M-9

- **PI de origen**: PI-019.
- **Experimento**: SPEC-010, grid vial (7 estrategias × 10 instancias, 70 corridas).
- **Evidencia actual**: H020 (SPEC-010: las estrategias mejoran M-9/M-8 pero empeoran M-7; ninguna pasa CA-12) y H021 (SPEC-011: sobre B3 congelada, 2-opt y Or-opt reducen M-9 ~4.98% con consistencia 10/10 y sin degradar M-8; M-7 mejora solo +2.93% (2-opt, cons. 7/10) y +0.65% (Or-opt, cons. 4/10), por debajo del umbral 10%).
- **Insuficiencia**: SPEC-011 muestra que el ordenamiento intra-ruta reduce costo sin dañar factibilidad, pero **no elimina el trade-off** ni responde la pregunta de negocio: ¿existe una estrategia o función objetivo multi-criterio capaz de mejorar simultáneamente balance temporal y costo vial? La mejora de M-7 es pequeña y no alcanza el umbral pre-registrado.
- **Próxima evidencia esperada**: investigación de funciones objetivo compuestas / restricción dura de balance (SPEC posterior).
- **Impacto**: Alta — el trade-off es la barrera para llevar la asignación automática a producción.
- **Estado**: Reduced (SPEC-011, H021).

### KD-002 — Acoplamiento estrategia-secuenciador no cuantificado

- **PI de origen**: PI-019 (sub-pregunta emergente del análisis de resultados).
- **Experimento**: SPEC-010, grid vial + análisis comparativo B2 vs B3 (technical-report §10.2).
- **Evidencia actual**: B3-NearestNeighbor (geométrico) supera a B2-ClarkeWright (vial) en M-9 (568.45 vs 593.80 km). Hipótesis explicativa: el secuenciador neutro usa nearest-neighbor, la misma heurística de B3, lo que "pre-alinea" sus rutas con la medición. SPEC-011 (H021/H022) aisló el efecto del secuenciador sobre B3 fija: 2-opt/Or-opt reducen M-9 ~4.98% (10/10 instancias) sin degradar M-8; 2-opt converge 40/40 y Or-opt 26/40.
- **Insuficiencia**: la evidencia muestra *que* existe acoplamiento y cuantifica el efecto del secuenciador solo sobre B3, pero **no cuantifica** cuánto explica la estrategia vs cuánto explica el secuenciador ni si el ranking de asignaciones cambia al variar el secuenciador (no hay experimento factorial A×B).
- **Evaluación H3 (SPEC-011)**: el efecto observado sobre B3 es modesto (~5% en M-9) y no cumple el criterio de selección; la evidencia actual **no justifica por sí sola ejecutar el factorial**. La etapa 2 sigue condicional: resolvería si el ranking de estrategias de asignación cambia con un secuenciador optimizado (efectos A, B e interacción A×B).
- **Acción futura (primera etapa)**: **SPEC-011** aborda parcialmente este KD al aislar el efecto del ordenamiento intra-ruta (2-opt/Or-opt/NN optimizado) sobre la estrategia seleccionada (B3). Esto responde si *reemplazar el secuenciador neutro* por heurísticas de optimización cambia el resultado — pero **no** responde si el ranking de asignaciones (A/B) cambia al variar el secuenciador.
- **Acción futura (segunda etapa, condicional)**: si SPEC-011 muestra cambios relevantes, una **SPEC posterior (posterior a SPEC-011; p.ej. SPEC-013)** debe ejecutar un diseño factorial **estrategia de asignación × secuenciador** (7×3 o superior, tabla factorial completa) para cuantificar el efecto de A, el efecto de B y la interacción A×B, cerrando completamente el KD. Esta segunda etapa no es automática: su necesidad depende de los resultados de SPEC-011.
- **Trazabilidad**: SPEC-010 descubre la deuda → SPEC-011 reduce la incertidumbre (H021/H022) → SPEC factorial (condicional, no automática) eliminaría la deuda.
- **Impacto**: Media — condiciona la interpretación del ranking de SPEC-010 y la elección del secuenciador en SPEC-011.
- **Estado**: Reduced (SPEC-011, H021/H022).

### KD-003 — Validación con benchmark real (más allá del sintético)

- **PI de origen**: PI-015 (escala a 500) y PI-005 (datos reales de operación).
- **Experimento**: SPEC-010, benchmark sintético determinista (D001/D016).
- **Evidencia actual**: el harness funciona y produce resultados consistentes sobre datos modelados; T018 (matriz vial 300×300 con batch+caché).
- **Insuficiencia**: los datos sintéticos modelan el dominio pero no demuestran que los resultados se mantienen con datos reales de una operación de última milla (asimetrías de demanda, zonas sin cobertura real, patrones temporales).
- **Próxima evidencia esperada**: validación externa con datos reales (S4, BL-O medible) y/o otra ciudad (PI-013/PI-014). SPEC futura de validación.
- **Impacto**: Media — la generalización a producción depende de esta evidencia.
- **Estado**: Open.

### KD-004 — Dominio Valparaíso (¿generaliza?)

- **PI de origen**: PI-013, PI-014 (abiertas, investigación futura).
- **Experimento**: SPEC-010, dominio único Gran Valparaíso (D021).
- **Evidencia actual**: resultados sobre red vial de Valparaíso; infraestructura OSRM regional (D006).
- **Insuficiencia**: el experimento responde "en Valparaíso…", no "¿generaliza a otras ciudades con distinta morfología vial (Santiago, ciudades planas)?".
- **Próxima evidencia esperada**: re-ejecutar el harness con otro grafo OSRM. Es la validación externa geográfica.
- **Impacto**: Media — la transferibilidad del resultado es una pregunta abierta explícita (PI-013/PI-014).
- **Estado**: Open.

## Estado de IDs

| Tipo | Total | Pendientes |
|------|-------|------------|
| Knowledge Debt | 4 (KD-001–KD-004) | KD-001 Reduced, KD-002 Reduced, KD-003 Open, KD-004 Open |

*Los KD se cierran cuando la evidencia de una SPEC posterior los resuelve, refuta o archiva (patrón KD → nueva SPEC → evidencia). El ciclo de vida completo y la regla de revisión periódica están definidos en la sección "Ciclo de vida".*
