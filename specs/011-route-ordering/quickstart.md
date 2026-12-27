# Quickstart — SPEC-011: Ordenamiento intra-ruta (VRP)

**Validación rápida**: comandos y escenarios para verificar el harness de ordenamiento sin ejecutar todo el grid.

## Prerrequisitos

- Entorno Docker levantado (backend + PostgreSQL + OSRM `last-mile-demo-osrm`).
- SPEC-010 cerrada: benchmark congelado y 70 corridas viales en `assignment_runs`.

## Validación técnica

### 1. Estado heredado (H0)

```bash
php artisan baseline:verify          # 13 instancias idénticas (CA-2)
php artisan test                     # suite verde (12 tests / 177 assertions)
```

### 2. Determinismo del secuenciador (CA-4)

```bash
# ejecuta la corrida completa dos veces en memoria y compara tours, M-1..M-10 y diagnóstico
php artisan experimental:sequence --verify-determinism
```

### 3. Invariante de costo

```bash
# 2-opt/Or-opt nunca empeoran M-9 sobre BL-S (10 asignaciones congeladas)
php artisan test --filter=TourSequencerTest
```

## Validación funcional

### 4. Corrida end-to-end (asignación B3 → 2-opt → reporte)

```bash
php artisan experimental:sequence --mode=vial --show
```

- El reporte compara cada método contra BL-S (anclas) y aplica el criterio v2 congelado.
- Inspección visual de la secuencia optimizada en la visualización SPEC-009 (marcadores numerados).

## Validación estadística

### 5. Criterio de selección pre-registrado (CA-5)

```bash
php artisan experimental:sequence --mode=vial --show
```

- Mejora media sobre BL-S ≥ umbral práctico en M-9 y/o M-7 (y su consistencia ≥70%).
- Guard M-8: media ≥ BL-S.
- Veredicto mecánico por método (sin re-ajuste post-hoc).

## Validación de compatibilidad

### 6. Backward compatibility (CA-2, RNF-7)

```bash
php artisan baseline:verify          # benchmark congelado intacto
php artisan test                     # evaluaciones históricas intactas
```

## Seguimiento de KD (CA-6)

Al cierre, el documento técnico y `research/evidence-matrix.md` deben registrar el estado de cada KD:

| KD | Estado esperado | Cómo se evalúa |
|----|-----------------|----------------|
| KD-001 | Comprobar / reducir | ¿El ordenamiento mejora M-7 sin degradar M-9/M-8? |
| KD-002 | Reducir | ¿El ranking B3 cambia al variar el secuenciador? Factorial queda condicional |
| KD-003 | No analizado | Motivo: requiere datos reales, fuera de alcance |
| KD-004 | No analizado | Motivo: requiere otro grafo OSRM, fuera de alcance |
