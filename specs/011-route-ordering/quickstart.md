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
# ejecutar un método dos veces y comparar salidas byte-idénticas
php artisan experimental:sequence --method=2-opt --seed=103 --twice
```

### 3. Invariante de costo

```bash
# 2-opt/Or-opt nunca empeoran M-9 sobre BL-S en una instancia
php artisan experimental:sequence --method=2-opt --seed=103 --invariant-check
```

## Validación funcional

### 4. Corrida end-to-end (asignación B3 → 2-opt → reporte)

```bash
php artisan experimental:sequence --method=2-opt --instances=compare
php artisan experimental:report --mode=vial --sequencer=2-opt
```

- El reporte compara cada método contra BL-S (anclas).
- Inspección visual de la secuencia optimizada en la visualización SPEC-009 (marcadores numerados).

## Validación estadística

### 5. Criterio de selección pre-registrado (CA-5)

```bash
php artisan experimental:report --mode=vial
```

- Mejora media sobre BL-S ≥ umbral práctico en M-9 y/o M-7.
- Consistencia ≥70% de instancias.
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
