# Informe H4 — SPEC-011: Cierre técnico y documental

**Fecha**: 2026-12-26
**Estado**: **SPEC-011 CERRADA** — todos los criterios de aceptación verificados.

## Tareas H4

| Tarea | Resultado | Evidencia |
|---|---|---|
| T024 Checklist final | ✅ | `checklists/requirements.md` — 7/7 CA verificadas + CHK001–CHK023 |
| T025 Documento técnico | ✅ | `technical-report.md` (incluye §10 Seguimiento de Knowledge Debt) |
| T026 Siguiente investigación | ✅ | `technical-report.md` §15, D030, `research/roadmap-experimental.md` |
| T027 AGENTS.md | ✅ | SPEC-011 CERRADA; 22 hallazgos (H001–H022), 30 decisiones (D001–D030), KD-001/KD-002 Reduced, KD-003/KD-004 Open; sin spec activa |
| T028 Roadmap experimental | ✅ | `research/roadmap-experimental.md` (estado del programa, KD abiertos, próximas líneas) |
| T030 Verificación visual D028 | ✅ | Ver §3 (browser Chrome DevTools sobre `/experiments/comparison` y detalle) |

## 1. Criterios de aceptación (CA-1..CA-7)

| CA | Estado | Evidencia |
|---|---|---|
| CA-1 Contrato plugin sin tocar runner/evaluador | ✅ | `TourSequencer`, `SequencerRegistry`, `TourSequencerTest` (dependencia de interfaz verificada) |
| CA-2 Benchmark congelado intacto | ✅ | `baseline:verify` → 13 instancias idénticas; `assignment_runs` checksum B3 `ad080a6e84292b6495e98f7e5c979cc8` |
| CA-3 Grid 10 instancias + reporte | ✅ | 30 corridas en `sequencing_runs`; `sequencing_vial_20261227_010133.json` |
| CA-4 Determinismo | ✅ | `--verify-determinism` 30×2 idénticas (tours/M-1..M-10/diagnóstico; M-11 excluido) |
| CA-5 Criterio v2 mecánico | ✅ | `h2-report.md` §3–4; `h3-report.md` §0–1; `SequencingReporterTest` 8 tests |
| CA-6 Seguimiento KD | ✅ | `technical-report.md` §10; `research/knowledge-debt.md`; KD-001 Reduced, KD-002 Reduced, KD-003 Open (motivo), KD-004 Open (motivo) |
| CA-7 Observabilidad D028 | ✅ | API 13 reportes + verificación visual frontend (ver §3) |

## 2. Integridad, pruebas y repositorio

- Suite backend: **24 passed / 466 assertions** (`php artisan test`).
- TypeScript frontend: `npx tsc --noEmit` sin errores.
- `baseline:verify`: 13 instancias OK.
- Artefacto asignaciones B3 intacto: SHA-256 `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`;
  `rows_sha256` `acaa73266e95ad72b63de4f285397011b27a91e75e200bc3e0bdcc95c2892e96`.
- 30/30 filas de `sequencing_runs` con `assignment_row_sha256` coincidente y
  `assignment_artifact_sha256` correcto; `assignment_runs` sin cambios (71 filas).
- Reporte H2 persistido: SHA-256 `ae99b82dfde48846671cc9ce600a0a908b6a2033bc63aab911d938382afcaa5a`.
- Reportes SPEC-010: sin cambios estructurales (12 reportes previos intactos).

## 3. Verificación visual D028 (T030)

Realizada en browser (Chrome DevTools MCP) contra el frontend en `http://localhost:3000`
con el reporte `sequencing_vial_20261227_010133.json`:

- **Listado** `/experiments/comparison`: 13 reportes; el nuevo aparece como
  "Comparación de secuenciadores (SPEC-011)", `vial`, "3 métodos", `BL-S`, `2-opt`,
  `Or-opt`. Los 12 reportes previos de SPEC-010 siguen visibles.
- **Detalle del reporte sequencing**:
  - Título "Comparación de Secuenciadores (SPEC-011)" y metadata (filename, modo, fecha).
  - **Pregunta e hipótesis**: `SPEC-011 · H2 · HYP-011-01`, pregunta y nota de alcance.
  - **Benchmark y condiciones**: artifact y SHA-256 del benchmark, 10 seeds (101–110),
    modo vial, dominio Valparaíso, calibración excluida; asignación B3-NearestNeighbor
    congelada, artifact y SHA-256 / rows_sha256, baseline BL-S, flota 4, parámetros de
    cada secuenciador (max_passes/max_evaluations/segment_lengths/seed).
  - **Resultados agregados**: tabla por método con M-7/M-8/M-9/M-11 (mean, mediana, sd);
    valores visibles (p. ej. BL-S M-9 568,4463; 2-opt 540,1576; Or-opt 540,1188).
  - **Resultados por instancia**: filtro de instancia (Promedio, 101–110) y tabla con
    M-7/M-8/M-9 por método; al seleccionar 101 se actualizan tabla y gráficos; los
    gráficos M-7/M-8/M-9 siguen sincronizados con la semilla.
  - **Criterio de selección congelado y veredicto**: baseline, umbral 10%, consistencia
    70%, métricas de mejora M-9/M-7, requiere ≥1 calificada, guard M-8, info M-11,
    desempate M-9 → M-7; tabla por método con M-9/M-7 (mejora%, consistencia, califica),
    guard M-8 (OK, 10/10 no peores), calificadas `—` y pasa `NO`; banner
    "Ningún método supera el criterio pre-registrado (H0 documentada): no hay selección
    formal." y cards de veredicto por secuenciador (`NO PASA`).
  - **Diagnóstico de búsqueda y presupuesto**: BL-S (sin búsqueda local); 2-opt
    (max_passes 25, max_evaluations 250000, seed 0; rutas 40, converged 40, max_passes 0,
    max_evaluations 0; evaluaciones media 14.712 / máx 46.500; pasadas media 3,08 / máx 6);
    Or-opt (segmentos [1,2,3]; rutas 40, converged 26, max_passes 12, max_evaluations 2;
    evaluaciones media 94.082 / máx 250.000; pasadas media 16,28 / máx 25); tabla por ruta
    (seed, ruta, terminación, pasadas, evaluaciones) visible y filtrada al seleccionar una
    instancia (para seed 101: 2 rutas por secuenciador: NN0–NN3).
  - **Trazabilidad y evidencia original**: paths y SHA-256 de asignación congelada y
    benchmark, rows_sha256, 30 filas en `sequencing_runs`, detalle desplegable de hashes
    por instancia (`row_sha256`) y `tours_sha256` por método, y enlace
    "Abrir JSON crudo completo →" (`/api/experimental/reports/{filename}/raw`).
  - **Consola**: sin errores ni warnings.
- **No regresión SPEC-010**: `/experiments/comparison/comparison_vial_20260802_004049.json`
  renderiza "Comparación de Estrategias", 7 estrategias, tabla/gráficos/veredicto y JSON
  crudo; no aparecen secciones exclusivas de sequencing; sin errores de consola.
- **Cambios frontend**: `frontend/src/lib/api.ts` (tipos extendidos opcionales),
  `frontend/src/app/experiments/comparison/[id]/page.tsx` (componentes
  `SequencingContext`, `SequencingAggregatesTable`, `SearchDiagnosticsPanel`,
  `TraceabilityPanel`; tabla adaptada a "Secuenciador" sin familia; veredicto con
  calificadas), `frontend/src/app/experiments/comparison/page.tsx` (etiqueta
  "Comparación de secuenciadores (SPEC-011)" / "3 métodos").

## 4. Cierre formal

- **SPEC-011 CERRADA el 2026-12-26**: H0–H4 completados; CA-1..CA-7 satisfechos;
  HYP-011-01 no confirmada (H0 documentada); sin secuenciador seleccionado.
- Conclusión de investigación: el ordenamiento intra-ruta reduce M-9 ~4.98% de forma
  consistente sin degradar M-8, pero no alcanza el umbral pre-registrado (10%) ni mejora
  M-7 suficientemente; el trade-off permanece. Resultado de investigación, no tarea
  pendiente de optimización.
- Sin integración productiva; sin inicio del factorial asignación × secuenciador
  (KD-002 etapa 2 condicional y no automática); sin nuevas optimizaciones.
- Próxima línea propuesta: función objetivo multi-criterio / restricción de balance
  (KD-001) — ver `research/roadmap-experimental.md`.
