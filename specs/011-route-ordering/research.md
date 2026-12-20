# Research — SPEC-011: Ordenamiento intra-ruta (VRP) sobre la estrategia elegida

## Estado: En planificación (draft)

## 1. Fundamento experimental (HYP-011-01)

Manteniendo **fija la asignación de paquetes** de la estrategia elegida (B3-NearestNeighbor por
mejor desempeño descriptivo en SPEC-010), **reemplazar el secuenciador neutro** por un método de
optimización intra-ruta reduce el costo vial del tour (M-9) y mejora el balance de tiempo (M-7)
sin degradar la factibilidad (M-8), en el benchmark congelado de Gran Valparaíso.

**Racional**:
- SPEC-010 (H020) mostró que ninguna estrategia supera CA-12 porque todas empeoran M-7: el
  secuenciador neutro (nearest-neighbor fijo) no optimiza el recorrido y su suboptimalidad se
  filtra a M-7.
- El recorrido optimizado era el alcance diferido explícito de SPEC-010 (spec.md §5, S1,
  Regla de Evolución).
- La asignación (qué paquete va en qué ruta) ya está decidida; el problema es **en qué orden**
  se visitan los paquetes de cada ruta (TSP por ruta).

**Alternativas consideradas**:
- *Optimizar asignación y orden juntos*: salta un paso; EDSE promueve complejidad incremental
  (primero se aísla el efecto del ordenamiento sobre una asignación fija).
- *Aplicar un TSP exacto (Held-Karp)*: no escala a rutas de hasta 125 paquetes; las heurísticas
  2-opt/Or-opt son suficientes para medir el efecto del orden.
- *Comparar múltiples secuenciadores desde el inicio (factorial)*: es el diseño ideal para
  KD-002, pero se reserva como etapa condicional (KD-002 §etapa 2) si SPEC-011 muestra cambios
  relevantes. SPEC-011 reduce KD-002, no lo elimina.

**Métricas de prueba** (spec.md §6): M-7 (balance en tiempo), M-8 (factibilidad), M-9 (costo vial
del tour) — todas sobre red vial real, reutilizando el evaluador de SPEC-010.

## 2. Decisiones heredadas aplicadas

- **D016** (multi-instancia): benchmark ≥10 instancias; prohibe n=1.
- **D018** (comparación justa): mismo benchmark, misma base vial, mismos parámetros; único cambio
  = el secuenciador.
- **D021** (dominio Valparaíso): continuidad experimental.
- **D024** (artefactos congelados): el benchmark congelado no se toca; `baseline:verify` idéntico.
- **D022a** (M-10 = medoid): se reutiliza sin volver a decidirse.

## 3. Hallazgos relevantes

- **H020**: ninguna estrategia supera CA-12; el trade-off M-7 ↔ M-8/M-9 domina el resultado.
  → SPEC-011 ataca M-7 vía el ordenamiento.
- **KD-002**: el ranking puede depender del acoplamiento estrategia–secuenciador. SPEC-011 lo
  reduce (aísla el efecto del ordenamiento sobre B3) pero no lo elimina.
- **H010/PI-012**: modo vial lento → batch + caché existente (no se reimplementa).

## 4. Preguntas de investigación

- **KD-001** (open): ¿puede eliminarse el trade-off M-7 ↔ M-8/M-9? SPEC-011 aporta evidencia
  parcial (si el ordenamiento mejora M-7 sin degradar M-9/M-8).
- **KD-002** (open, reduce en esta spec): ¿el ranking de asignaciones cambia al variar el
  secuenciador? SPEC-011 mide el efecto del ordenamiento sobre una asignación fija.
- **KD-003 / KD-004** (open): fuera de alcance (datos reales / otro dominio). No analizados en
  esta spec (motivos en spec.md §9 y plan.md).

## 5. Nota de diseño (decisiones pre-registradas, pre-freeze)

- **Asignación fija**: B3-NearestNeighbor (elección por desempeño descriptivo, NO validación
  definitiva; KD-002). Extraída de `assignment_runs` del grid vial de SPEC-010.
- **Baseline**: el secuenciador neutro de SPEC-010 pasa a denominarse formalmente **BL-S
  (Baseline Sequencer)**.
- **Métodos de ordenamiento (primera comparación)**: 2-opt (2-opt, 2-opt*) y Or-opt — heurísticas
  deterministas, bien entendidas, determinismo desde el día 1. Se registran como plugins del
  secuenciador (mismo contrato) sin tocar runner/evaluador.
- **Criterio de selección pre-registrado**: mejora media sobre BL-S ≥ umbral práctico en M-9 y/o
  M-7 + consistencia en ≥70% de instancias, aplicado mecánicamente a **nivel método**. Umbral y
  consistencia se congelan en `config/experimental.php` antes de la corrida (patrón CA-11/CA-12 de
  SPEC-010). Detalle operativo (fórmulas, guard M-8 y desempate) en
  [h2-criterion.md](h2-criterion.md) y `config('experimental.sequencer_selection')`.
- **Variante experimental**: el ordenamiento reemplaza al secuenciador neutro en el evaluador
  (mismo contrato). La corrida persiste el `sequencer` usado como metadata (trazabilidad).
- **KD tracking (CA-6)**: al cierre de H3/H4, cada KD-001–004 registra su estado (comprobado /
  refutado / reducido / no analizado + motivo) en el documento técnico y en evidence-matrix.

## 6. Amenazas a la validez

| Amenaza | Descripción | Mitigación |
|---------|-------------|------------|
| **Validez interna** | Conclusiones válidas solo para la asignación B3 (KD-002) | Declarada en spec.md §5.1; se reduce con SPEC-011, factorial queda como etapa condicional |
| **Validez de constructo** | M-9 mide el tour con el ordenamiento aplicado, no el TSP óptimo | El costo siempre se mide sobre el tour resultante del método; no se afirma optimalidad |
| **Validez de conclusión** | 10 instancias limitan potencia estadística | Umbral práctico + consistencia entre instancias (mismo patrón CA-12) |
| **2-opt incompleto** | Mejora local, no garantiza óptimo | No se requiere optimalidad; se mide mejora relativa vs BL-S |
| **Costo computacional** | Rutas de hasta 125 paquetes → 2-opt costoso | Número de iteraciones acotado; M-11 mide el costo |

## 7. Revisión del asistente (2026-08-02)

Comentarios del asistente externo aplicados al borrador:
- **No amarrar el objetivo a B3 como "la estrategia seleccionada/mejor"** — B3 es la elegida por
  mejor desempeño descriptivo, con KD-002 registrado; la elección es un punto de partida, no una
  validación.
- Hipótesis con **VI explícita** (el secuenciador) y **controladas** explícitas.
- **Amenaza de validez interna** nueva (solo asignación B3) → spec.md §5.1.
- **Regla de evolución**: si SPEC-011 mejora, el siguiente paso no es producción sino decidir el
  experimento factorial (KD-002 etapa 2).
- Baseline formal **BL-S**.
- **D022a** heredada explícitamente.
- H4 actualizado: actualizar roadmap experimental y registrar KD abiertos (no solo "definir la
  spec siguiente").
- Sección **"Preguntas abiertas heredadas"** (KD-001–004) con estados esperados.
