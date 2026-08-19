# PUB-004 — Evaluación Experimental de Estrategias de Asignación y Ordenamiento Intra-Ruta

**Estado**: Publicado
**Versión documento técnico**: v4 (SPEC-010 cerrada, SPEC-011 planificada)
**Fecha**: 2026-08-19

---

## Índice de Contenidos

1. [Documento Técnico v4](documento-tecnico.md) — Consolidación completa SPEC-010 + planificación SPEC-011
2. [Resumen Ejecutivo](resumen-ejecutivo.md) — Síntesis para tomadores de decisión
3. [Artículo de Portafolio](portfolio.md) — Narrativa técnica completa para audiencia especializada
4. [Post LinkedIn](linkedin.md) — Versiones para redes profesionales (principal + thread técnico + reflexión)
5. [Assets](./assets/) — Tablas y diagramas de apoyo

---

## Resumen de la Publicación

Esta publicación documenta el cierre de **SPEC-010** (Evaluación experimental de estrategias de asignación automática) y la planificación de **SPEC-011** (Ordenamiento intra-ruta / VRP).

### SPEC-010 — Lo Entregado (Cerrada 2026-08-02)

- **Framework experimental completo**: `AssignmentStrategy` harness + runner + secuenciador neutro + evaluador M-1..M-12 + reportero comparativo
- **Benchmark congelado versionado**: 10 instancias comparación + 3 calibración, SHA-256 `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792` (D024)
- **7 estrategias evaluadas**: BL-T, BL-C, A1-KMeans, A2-BalancedKMeans, B1-Sweep, B2-ClarkeWright, B3-NearestNeighbor
- **Proyección vial única** `/nearest` + M-12 control calidad (D023, H018/H019)
- **Calibración común pre-registrada** en `config/experimental.php` (D025, CA-11)
- **Criterio selección mecánico CA-12** (D027): ≥10% mejora en ≥2 métricas + consistencia ≥70%
- **Veredicto**: **H0 documentada (H020)** — ninguna estrategia supera CA-12
- **Evidencia descriptiva**: B3-NearestNeighbor mejor en M-9 (568 km) y M-8 (0.925)
- **Reproducibilidad total**: 12 tests / 177 assertions, `baseline:verify` 13 instancias OK
- **Knowledge Debt identificado**: KD-001 a KD-004 (documentados en `research/knowledge-debt.md`)

### SPEC-011 — Lo Planificado (En Planificación)

- **Objetivo**: Resolver trade-off M-7 (balance temporal) mediante secuenciador optimizado (2-opt, Or-opt) sobre asignación fija B3
- **Baseline comparación**: BL-S (secuenciador neutro de SPEC-010)
- **Criterio pre-registrado**: Mejora media + consistencia ≥70% sobre BL-S en M-7, sin degradar M-9/M-8
- **Evaluación KD en H3/H4**: Estado de KD-001–KD-004 contra resultados (comprobado/reducido/no analizado + motivo)
- **Integración visual**: SPEC-009 ya visualiza secuencia (marcadores, flechas, panel) → orden optimizado directamente visible

---

## Trazabilidad

| Artefacto | Ubicación | SPEC/EXP |
|-----------|-----------|----------|
| Documento técnico v4 | `documento-tecnico.md` | SPEC-010, SPEC-011 |
| Technical report SPEC-010 | `specs/010-assignment-strategies/technical-report.md` | SPEC-010 |
| Plan SPEC-011 | `specs/011-route-ordering/plan.md` | SPEC-011 |
| Hallazgos H018–H020 | `research/hallazgos.md` | SPEC-010 |
| Decisiones D020–D027 | `research/decisiones.md` | SPEC-010 |
| Knowledge Debt KD-001–KD-004 | `research/knowledge-debt.md` | SPEC-010/011 |
| Evidence matrix | `research/evidence-matrix.md` | Todas |
| Benchmark congelado | `backend/artifacts/benchmark/benchmark.json` | SPEC-010 |
| Código harness | `backend/app/Services/Experimental/` | SPEC-010 |

---

## Métricas Clave (Resumen SPEC-010, Modo Vial)

| Estrategia | M-7 (CV) | M-8 | M-9 (km) | M-3 | M-10 (km) | Pasa CA-12 |
|------------|---------|-----|---------|-----|----------|------------|
| BL-T | 0.2014 | 0.700 | 830.48 | 1.005 | 7.373 | — |
| BL-C | 0.0576 | 0.600 | 1077.53 | 1.005 | 10.834 | — |
| A1-KMeans | 0.3100 | 0.800 | 588.90 | 2.679 | 5.361 | ❌ |
| A2-BalancedKMeans | 0.3058 | 0.750 | 617.57 | 1.011 | 6.505 | ❌ |
| B1-Sweep | 0.3599 | 0.825 | 595.16 | 1.011 | 7.254 | ❌ |
| B2-ClarkeWright | 0.2540 | 0.875 | 593.80 | 1.011 | 5.856 | ❌ |
| **B3-NearestNeighbor** | **0.2742** | **0.925** | **568.45** | 1.011 | 6.664 | ❌ |

---

## Comandos de Reproducción

```bash
# 1. Verificar/regenerar benchmark congelado (no modifica BD)
php artisan experimental:benchmark
php artisan baseline:verify

# 2. Ejecutar grid comparativo vial (70 corridas)
php artisan experimental:run --strategy=all --mode=vial

# 3. Generar reporte con veredicto mecánico CA-12
php artisan experimental:report --mode=vial

# 4. Análisis sensibilidad presupuesto (D026)
php artisan experimental:sensitivity --mode=vial

# 5. Suite completa tests
php artisan test
```

**Entorno verificado**: PHP 8.2.31, Laravel 12.62.0, OSRM v5.27.1, Node 22, Next.js 14.2.18
**Commit de referencia**: `b9d7d46` (SPEC-010: cierre H8)

---

## Próximos Pasos

1. **Ejecutar SPEC-011** (H0–H4): 2-opt/Or-opt sobre B3, reporte vs BL-S, evaluación KD
2. **Documento técnico v5**: Consolidar resultados SPEC-011 + seguimiento KD
3. **PUB-005** (potencial): Síntesis final integrando SPEC-003 a SPEC-011
4. **Validaciones externas** (KD-003, KD-004): Datos reales operación + segundo dominio geográfico

---

*Publicación derivada de `documento-tecnico-v4`. Mantiene inmutabilidad editorial (D010, D013, D014, D017). Hallazgos, decisiones y knowledge debt trazables a `research/`.*