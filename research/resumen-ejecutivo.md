# Resumen Ejecutivo del Proyecto

**Fecha**: 2026-06-23
**Estado**: SPEC-008 cerrada. Sin spec activa.

---

## Progresión del proyecto

```
Fase 1 (SPEC-003–005)     Fase 2 (SPEC-006–007)       Fase 3 (SPEC-008)         Fase 4 (SPEC-009)
    SIMULAR       →           MEDIR          →          INTERPRETAR      →        COMPRENDER
    ─────────                ─────────                ──────────────              ─────────────
   Motor de eval.           Red vial OSRM              Split view                  Marcadores numerados
   Asignación manual        Distancias viales          RoutePanel                  Flechas direccionales
   Dataset sintético        TDI (M006)                 Aislamiento                 Iconos inicio/fin
   Detección anomalías      Validación V001–V006       Hallazgos H014–H017         Panel de secuencia
                                                                  ↓                        Popup de entrega
                                              H017 (direccion ambigua)                   PI-018 respuesta aplicada (D019)
```

---

## Hallazgos (H001–H017)

### Baseline operacional (SPEC-003–005)

| ID | Enunciado | Fuente |
|----|-----------|--------|
| H001 | Minimizar distancia no garantiza balance de carga | SPEC-003 |
| H002 | Punto inicial impacta significativamente distancia total | SPEC-004 |
| H003 | Métricas globales son invariantes ante parámetros de anomalía | SPEC-004 |
| H004 | `ignored_delivery_ratio` es más discriminatorio que `near_delivery_threshold_km` | SPEC-004 |
| H005 | Clusters con dispersión radicalmente distinta (0.3 km vs 15.3 km radio) | SPEC-004 |
| H006 | 10 entregas < 1 km de bodega, todas en sector B — oportunidad de micro-ruteo | SPEC-004 |

### Red vial OSRM (SPEC-006–007)

| ID | Enunciado | Fuente |
|----|-----------|--------|
| H007 | Distancias viales 62.5% mayores que geodésicas (factor 1.62×) | SPEC-006 |
| H008 | Rutas que cruzan bahía de Valparaíso: distorsión crítica TDI > 2.0 | SPEC-006 |
| H009 | 100% rutas con TDI anormal; 60% alta o crítica | SPEC-006 |
| H010 | Modo vial ~330x más lento que geodésico (~82s vs ~0.25s) | SPEC-006 |
| H011 | evaluation.json: 84 KB → 2.3 MB (+2640%) con geometría vial | SPEC-006A |
| H012 | Distancia vial +54.3% sobre geodésico (339→523 km, +184 km). Ruta D: 2.00× | SPEC-006A |

### Visual analytics (SPEC-008)

| ID | Enunciado | Fuente |
|----|-----------|--------|
| H013 | geodesicPolylines y vialPolylines desde mismos route_legs | SPEC-008 |
| H014 | Split view reduce esfuerzo de interpretación visual | SPEC-008 |
| H015 | Aislamiento de rutas aumenta capacidad analítica | SPEC-008 |
| H016 | RoutePanel aporta control sin carga cognitiva | SPEC-008 |
| H017 | Ausencia de dirección de recorrido limita interpretación operacional | SPEC-008 |

---

## Preguntas de investigación (PI-001–PI-018)

| Estado | IDs |
|--------|-----|
| **Respondidas** | PI-002, PI-003, PI-004 |
| **Respondidas parcialmente** | PI-001, PI-005, PI-006, PI-007, PI-008, PI-009, PI-010, PI-011, PI-012, PI-016, PI-017, PI-018 |
| **Abiertas / investigación futura** | PI-013, PI-014, PI-015 |

### Pregunta emergente principal

> **PI-018**: ¿Qué representación visual comunica eficazmente la secuencia operacional y dirección de una ruta logística, manteniendo carga cognitiva aceptable?

PI-018 emergió de H017 (ausencia de indicadores de dirección). Tras SPEC-008, se reframea como
una decisión de evolución de producto: marcadores numerados, flechas direccionales e iconos de
inicio/fin son patrones cartográficos universales. **D019** documenta la desviación del enfoque
experimental (D018) hacia implementación directa. **SPEC-009** (CERRADA 2026-12-27) implementa la
respuesta aplicada.

---

## Decisiones arquitectónicas (D001–D019)

| Grupo | IDs |
|-------|-----|
| Metodología experimental | D001–D004 |
| Documentación y publicaciones | D005, D010–D014 |
| Infraestructura vial | D006–D009 |
| Diseño experimental SPEC-008 | D015–D016 |
| Gestión documental | D017 |
| Evolución productiva de visualización | D019 |

### Decisiones destacadas

- **D001**: Datasets sintéticos controlados — reproducibilidad
- **D006**: Cobertura Gran Valparaíso para EXP-002
- **D007**: Strategy Pattern en DistanceService (geodésico/vial intercambiables)
- **D014**: PUB-001 como estándar editorial
- **D016**: M4 como exploratorio (no cuantitativo) — ver D016 para limitaciones
- **D017**: Inmutabilidad de documentos técnicos publicados
- **D019**: SPEC-009 como evolución productiva (no experimental) — respuesta aplicada a PI-018

---

## Contribuciones (C001–C006)

| ID | Contribución | Especificación |
|----|-------------|----------------|
| C001 | Marco reproducible para evaluación logística última milla | SPEC-001–004 |
| C002 | Sistema de detección de anomalías operacionales | SPEC-003–004 |
| C003 | Metodología experimental para comparación de configuraciones | SPEC-004 |
| C004 | Framework de revalidación experimental (categoría V) | SPEC-006 |
| C005 | Métrica de Distorsión Territorial (M006 TDI) | SPEC-006 |
| C006 | Visual analytics para diferencias geodésico/vial | SPEC-008 |

---

## Bugs cerrados (BUG-001–BUG-004)

| ID | Problema | Estado |
|----|----------|--------|
| BUG-001 | Exp001 modificado por `experiments:sync` | RESUELTO |
| BUG-002 | Mapa sin geometría vial OSRM | RESUELTO (SPEC-007) |
| BUG-003 | Falta selector visual geodésico/vial | RESUELTO (SPEC-007) |
| BUG-004 | RoutePanel no actuaba sobre MapView en modo simple | RESUELTO (SPEC-008) |

---

## Validaciones (V001–V006)

Todos los hallazgos H001–H006 del baseline (modo geodésico) fueron re-evaluados con modo vial. **Ninguno se invalida**. Las conclusiones cualitativas del baseline son robustas al cambio de modo de distancia.

---

## Estado de artefactos documentales

| Artefacto | Estado | Contenido |
|-----------|--------|-----------|
| `documento-tecnico-v1.md` | Publicado | H001–H006 (SPEC-003–005) |
| `documento-tecnico-v2.md` | Publicado | H001–H012 + V001–V006 (SPEC-006–007) |
| `documento-tecnico-v3.md` | Esbozo | H014–H017 (SPEC-008); SPEC-009 tratado en PUB-003 (H023) |
| SPEC-008 assets/ | Completado | 5 capturas, mediciones M4 exploratorias |
| SPEC-009 assets/ | Completado | 5 capturas H8 en `specs/009-route-sequence-interpretation/assets/captures/` |
| Evidence matrix | Actualizada | Trazabilidad completa H001–H023, PI-001–PI-020, D001–D030 |

---

## Próximos movimientos posibles

1. **SPEC-009 — Interpretación de la secuencia operacional** (CERRADA 2026-12-27; T026/T032 desviaciones funcionales aceptadas; T056/T057 entregables posteriores): marcadores numerados, flechas direccionales, iconos inicio/fin, panel de secuencia, popup de entrega
2. **documento-tecnico-v3 → Publicado**: Expandir sección 8 con narrativa completa (H014–H017); SPEC-009 consolidado en PUB-003 (H023)
3. **PUB-003**: Publicación derivada centrada en visual analytics (datos de SPEC-008)
4. **PUB-004** (potencial; entregable posterior T057): Portfolio con interfaz de análisis operacional (SPEC-009)
5. **Revisión metodológica**: HYP-008-01 sigue abierta para estudios controlados futuros
