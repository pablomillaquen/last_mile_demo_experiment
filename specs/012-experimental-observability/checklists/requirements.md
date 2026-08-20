# SPEC-012 — Observabilidad Experimental · Checklist

## Contenido

- [x] CHK-01: D028 está registrada con la redacción revisada (research/decisiones.md)
- [x] CHK-02: El contrato de observabilidad define los 10 campos mínimos (spec.md)
- [x] CHK-03: El objetivo declara infraestructura transversal, no pantalla específica

## Integridad experimental

- [x] CHK-04: La fuente de datos es el disco experimental (no BD), coherente con D024
- [x] CHK-05: El Resource desacopla el schema interno del frontend
- [x] CHK-06: El endpoint `/raw` está disponible para inspección y trazabilidad

## Artefactos

- [x] CHK-07: Se documentaron los 12 reportes existentes (9 vial, 2 geodésico, 1 sensibilidad)
- [x] CHK-08: El reporte más reciente está identificado (`comparison_vial_20260802_004049.json`)

## Trazabilidad

- [x] CHK-09: Cada CA tiene un mecanismo de verificación definido (CA-1..CA-8)
- [x] CHK-10: Cada tarea está vinculada a al menos un CA
- [x] CHK-11: Las dependencias con D024, D028, SPEC-010 y SPEC-011 están documentadas

## Frontend

- [x] CHK-12: recharts es la librería de gráficos seleccionada (compatible con Next.js 14)
- [x] CHK-13: La navegación extiende `/experiments` coherentemente
- [x] CHK-14: El alcance visual es dashboard comparativo (no corrida individual con mapa)

## Dependencias

- [x] CHK-15: SPEC-011 referencia a SPEC-012 en su cierre (H4)
- [x] CHK-16: El contrato de observabilidad es genérico (no específico de SPEC-010)

## Validación visual D028 (2026-08-20)

Revisión en browser del reporte `comparison_vial_20260802_004049.json` (H020):

| Elemento | Estado | Evidencia |
|---|---|---|
| Qué experimento | ✓ | Filename, schema, fecha, distance_mode visibles |
| Qué condiciones | ✓ | distance_mode: vial, 10 instancias (101-110), benchmark congelado |
| Qué métodos | ✓ | 7 estrategias (BL-T, BL-C, B1-Sweep, A1-KMeans, A2-BalancedKMeans, B2-ClarkeWright, B3-NearestNeighbor) con familia y n |
| Qué resultados | ✓ | Tabla M-7/M-8/M-9 (medias + por semilla), gráficos barras sincronizados con filtro |
| Qué criterio | ✓ | CA-12: umbral ≥10%, 2 métricas operacionales, consistencia ≥70% |
| Qué evidencia | ✓ | JSON crudo descargable, filtro por semilla muestra datos por instancia |
| Veredicto | ✓ | "Ninguna estrategia supera CA-12" (H0 documentada), cards por estrategia con NO PASA |
| Navegación | ✓ | ← Comparaciones, ← Experimentos, nav bar "Comparación" |
| Consola | ✓ | Sin errores ni warnings |

**Circuito D028 cerrado**: experimento → evidencia (JSON) → observación (frontend) → decisión (H020).

## Resumen

| Sección | Checks | Estado |
|---|---|---|
| Contenido | 3/3 | Todos aprobados |
| Integridad experimental | 3/3 | Todos aprobados |
| Artefactos | 2/2 | Todos aprobados |
| Trazabilidad | 3/3 | Todos aprobados |
| Frontend | 3/3 | Todos aprobados |
| Dependencias | 2/2 | Todos aprobados |
| **Total** | **16/16** | **Todos aprobados** |
