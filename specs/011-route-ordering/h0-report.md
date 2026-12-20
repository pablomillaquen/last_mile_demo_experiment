# Informe H0 — SPEC-011: Estado heredado

**Fecha**: 2026-12-20
**Estado**: H0 COMPLETADO — verificación y preparación (sin implementación de H1)
**Entorno**: Docker Compose con override temporal externo al repositorio (ver §Entorno)

## Resumen de tareas

| Tarea | Resultado | Evidencia |
|-------|-----------|-----------|
| T001 — Benchmark congelado intacto | ✅ OK | `baseline:verify`: 13 instancias idénticas; SHA-256 `benchmark.json` = `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792` |
| T002 — 70 corridas viales | ✅ OK | `assignment_runs` (distance_mode=vial): 70 filas = 7 estrategias × 10 instancias; 1 fila por celda; sin duplicados |
| T003 — Suite de tests | ✅ OK | `php artisan test`: 12 passed (177 assertions) |
| T004 — Asignaciones B3 congeladas | ✅ OK | `backend/artifacts/assignments/b3_nearest_neighbor_vial.json` + `.sha256`; 10 asignaciones; ver §T004 |

**No se ejecutó ni modificó nada de H1** (contracto `TourSequencer`, 2-opt, Or-opt: pendientes).

## T001 — Benchmark congelado

```text
$ php artisan baseline:verify
Integridad del artefacto OK (SHA-256).
Verificación OK: 13 instancias idénticas al benchmark congelado.
```

- 10 instancias de comparación (seeds 101–110) + 3 de calibración (201–203).
- Artefacto: `backend/artifacts/benchmark/benchmark.json` (659,384 bytes).
- SHA-256 registrado: `3d66465f13c46f3a918ad7a6c2a7d4efb7ff750592e03998a3209db5a9802792`.

## T002 — Corridas viales heredadas

Query sobre `assignment_runs`:

| distance_mode | filas |
|---|---|
| vial | **70** |
| geodesic | 1 (histórica, seed 103, BL-T, creada 2026-08-02 — no forma parte del grid vial) |

Por estrategia (vial): 10 cada una — `BL-T`, `BL-C`, `A1-KMeans`, `A2-BalancedKMeans`, `B1-Sweep`, `B2-ClarkeWright`, `B3-NearestNeighbor`.

- 7 estrategias × 10 instancias = 70; exactamente 1 corrida por (`strategy`, `instance_seed`) en modo vial; sin duplicados.
- B3-NearestNeighbor: 10 corridas viales (`run_id` 61–70, seeds 101–110), `family = route_building`, `params = {"insertion_rule":"nearest_to_last"}`, `app_version = 12.62.0:B3-NearestNeighbor`, `created_at = 2026-08-01T15:44:44Z`–`15:44:48Z`.

## T003 — Suite de tests

```text
$ php artisan test
Tests:    12 passed (177 assertions)
Duration: 9.97s
```

Sin regresiones ni cambios en los tests.

## T004 — Congelamiento de asignaciones B3

### Comando

Nuevo comando `experimental:freeze-assignments` (`backend/app/Console/Commands/FreezeAssignments.php`),
solo lectura de `assignment_runs` + escritura del artefacto. También dispone de `--verify`
para comprobar integridad y coincidencia BD↔artefacto congelado.

```text
$ php artisan experimental:freeze-assignments
Asignaciones congeladas: /var/www/html/artifacts/assignments/b3_nearest_neighbor_vial.json
Filas: 10 (seeds 101, 102, 103, 104, 105, 106, 107, 108, 109, 110)
SHA-256 artefacto: 62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3
SHA-256 filas (rows_sha256): acaa73266e95ad72b63de4f285397011b27a91e75e200bc3e0bdcc95c2892e96
Integridad del artefacto OK (SHA-256).
Verificación OK: 10 asignaciones B3-NearestNeighbor (vial) idénticas a assignment_runs.
```

Verificación independiente posterior:

```text
$ php artisan experimental:freeze-assignments --verify
Integridad del artefacto OK (SHA-256).
Verificación OK: 10 asignaciones B3-NearestNeighbor (vial) idénticas a assignment_runs.
```

### Hashes y procedencia

- **Artefacto**: `backend/artifacts/assignments/b3_nearest_neighbor_vial.json` (101,256 bytes)
- **SHA-256 del artefacto**: `62fa256f38fbe02fb1362a87f9e77a4d5490f63edd34e4bd93fb88ab30e1fde3`
  - registrado en `b3_nearest_neighbor_vial.json.sha256` y verificado con `shasum -a 256`.
- **Digest de filas (`integrity.rows_sha256`)**: `acaa73266e95ad72b63de4f285397011b27a91e75e200bc3e0bdcc95c2892e96`
- **Esquema**: `SPEC-011 frozen assignments v1` · Origen: salida de `assignment_runs` (tabla, no recalculada)

| seed | run_id | n_packages | row_sha256 |
|------|--------|-----------:|------------|
| 101 | 61 | 150 | `70187e2e516f9e01e963887646e72f5ec368ad02bbad804a49f8cd092cadecd1` |
| 102 | 62 | 150 | `b4dd5cb3cbfd600a156ce51a32796f850ba440cd87c0fd9c85ab553e6f907ade` |
| 103 | 63 | 300 | `23b11942f951089cdd0b8acb5f2767d0a92560b6cfb1f83502028535a9f1767a` |
| 104 | 64 | 300 | `04de1d19e98eb5fead3d38da933a357ce3107dacb3f74c3c5ea0bb267888734d` |
| 105 | 65 | 300 | `7fc436916a2ac2932f8219b5caf96efd9e1ac9cd5d7b55b9be224a5b86c1df99` |
| 106 | 66 | 300 | `bfb42f5751ed14cfa27897e9a3b6f946af9a216dcd544c6ff574b1521eff5204` |
| 107 | 67 | 500 | `aada2994cdaaf5c9565e24cf906284b6ff10e5ce298ed1e3e943407c11863c1e` |
| 108 | 68 | 500 | `ebb0a796a4dbac98d7f9173d6e4838bd9989c3723a4353664ea86e68f0dccdde` |
| 109 | 69 | 500 | `e437d4c5683455472543e1b46659585c486a64f8bc4d3954995d2e06ae70ff4b` |
| 110 | 70 | 500 | `9bfd20e3a16c076634210ab4e1c2a2c0f24b94734e569c62a703bd68365f544f` |

Cada `row_sha256` cubre run_id, strategy, family, params, instance_seed, n_packages,
distance_mode, app_version, created_at, updated_at, metrics y assignment (JSON canónico con
claves ordenadas). El artefacto incluye `metrics` originales de SPEC-010 como referencia
de la línea base del secuenciador neutro (no se recalcularon).

### Inmutabilidad de `assignment_runs`

Checksum MD5 de las 10 filas B3 viales (id+assignment+metrics+updated_at) **antes** y
**después** de la extracción:

- antes: `ad080a6e84292b6495e98f7e5c979cc8`
- después: `ad080a6e84292b6495e98f7e5c979cc8`

→ Las filas históricas no se modificaron. La extracción no recalcula asignaciones.

## Entorno (puertos alternativos)

- Los contenedores `last-mile-demo` estaban detenidos (~4 meses). Al retomar, el proyecto
  `siges` (`siges_api`, `siges_db`) ocupaba los puertos host **8000** y **5432**.
- Se levantó el stack con un override temporal **fuera del repositorio**
  (`/private/var/folders/h6/9t4yj6hd7j3gngst_0wj6lym0000gn/T/opencode/lastmile-ports.override.yml`):
  postgres `5433`, backend `8001`, frontend `3000`, osrm `5001`.
- No se modificaron archivos de configuración del repositorio, ni volúmenes existentes,
  ni contenedores del otro proyecto.
- API SPEC-012 verificada en `:8001` (12 reportes, show/raw 200); frontend verificado en `:3000`.

## Archivos creados / modificados

**Creados**:
- `backend/app/Console/Commands/FreezeAssignments.php` — comando `experimental:freeze-assignments` (export + `--verify`)
- `backend/artifacts/assignments/b3_nearest_neighbor_vial.json` — artefacto congelado B3
- `backend/artifacts/assignments/b3_nearest_neighbor_vial.json.sha256` — hash del artefacto
- `specs/011-route-ordering/h0-report.md` — este informe

**Modificados**:
- `specs/011-route-ordering/tasks.md` — T001–T004 marcadas `[x]`
- `specs/011-route-ordering/plan.md` — checkboxes de "Estado heredado" marcados `[x]`

## Desviaciones / observaciones

1. **Fila geodésica histórica**: `assignment_runs` contiene 71 filas: 70 viales + 1 geodésica
   (seed 103, BL-T, 2026-08-02). No es una desviación del grid vial (T002: 70 viales exactos);
   se documenta para trazabilidad.
2. **Puertos ocupados**: ver §Entorno. El override es temporal y externo al repo.
3. **Sin fallos** en T001–T004. No se añadieron tests ni se tocó H1.

**Siguiente paso**: H1 (pendiente de autorización) — contrato `TourSequencer`, `NeutralTourSequencer`
como `BL-S`, y secuenciadores optimizados (2-opt, Or-opt).
