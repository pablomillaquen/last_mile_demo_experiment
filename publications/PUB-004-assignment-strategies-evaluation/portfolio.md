# PUB-004 — Portfolio Article

**Estado**: Publicado

**Documento fuente**: documento-tecnico-v4 (SPEC-010, SPEC-011)

---

## Evaluación Experimental de Estrategias de Asignación: Cuando la Evidencia Dice "Nadie Gana"

### El problema real

Una empresa de reparto en Santiago: ~500 paquetes/día, 4 vehículos, un administrador que asigna manualmente cada mañana. El objetivo del proyecto nunca fue "hacer un algoritmo bonito" — fue **reemplazar esa decisión manual con evidencia**.

Llegamos a SPEC-010 con todo listo:
- Métricas operacionales validadas (SPEC-003/004)
- Red vial real OSRM, +54.3% distancia real vs geodésica (SPEC-006/007, H012)
- Visual Analytics: split view, aislamiento, secuencia operacional (SPEC-008/009)
- Benchmark congelado, 10 instancias, seeds fijas, SHA-256 versionado (D024)

Faltaba lo central: **¿cómo asignar automáticamente los paquetes a las 4 rutas?**

### El diseño experimental: 7 estrategias, 10 instancias, 1 veredicto

No probé "un algoritmo". Construí un **harness** donde 7 estrategias compiten en igualdad de condiciones:

| Familia | Estrategias | Filosofía |
|---------|-------------|-----------|
| **Baselines** | BL-T (seeder actual), BL-C (aleatorio) | Referencias semánticas (D020) |
| **A: Particionado** | KMeans, Balanced KMeans | "Agrupa geográficamente, luego secuencia" |
| **B: Construcción** | Sweep, Clarke-Wright, Nearest Neighbor | "Construye la ruta insertando paquetes" |

**70 corridas vial** (7 estrategias × 10 instancias), deterministas, reproducibles, con proyección vial única `/nearest` (D023) y calibración común pre-registrada (D025).

**Criterio de selección (CA-12, pre-registrado, D027)**: Mejora ≥10% en ≥2 de {M-7 balance, M-8 factibilidad, M-9 costo} + consistencia ≥70% instancias. Aplicado mecánicamente.

### El veredicto: H0

```
┌────────────────────────────────────────────────────────────────────┐
│  VEREDICTO MECÁNICO CA-12 (MODO VIAL)                             │
├──────────────┬────────┬────────┬────────┬──────────┬──────┤
│ Estrategia   │ ΔM-7   │ ΔM-8   │ ΔM-9   │ Cons. M9 │ Pasa │
├──────────────┼────────┼────────┼────────┼──────────┼──────┤
│ A1-KMeans    │ −438%  │ +14%   │ +29%   │ 0.6      │  NO  │
│ A2-BalKMeans │ −431%  │ +7%    │ +26%   │ 0.6      │  NO  │
│ B1-Sweep     │ −525%  │ +18%   │ +28%   │ 0.6      │  NO  │
│ B2-ClarkeWrt │ −341%  │ +25%   │ +29%   │ 0.6      │  NO  │
│ B3-NearestN  │ −376%  │ +32%   │ +32%   │ 0.6      │  NO  │
└──────────────┴────────┴────────┴────────┴──────────┴──────┘
```

**Todas mejoran costo (M-9) y factibilidad (M-8). Todas empeoran balance (M-7). Ninguna mantiene la ventaja en ≥70% de instancias.**

### Lo que la evidencia nos enseña (más valioso que un ganador)

#### 1. Trade-off estructural: M-7 vs M-8/M-9
> Asignar para minimizar recorrido **concentra el tiempo en pocas rutas**.

BL-C (asignación aleatoria/por cercanía a depósito) logra CV = 0.058 —excepcionalmente plano— porque **no considera el costo del tour**. Las estrategias que sí lo consideran (savings, vecindad, compacidad) producen rutas donde un vehículo trabaja el doble que otro.

**Para el negocio**: No basta minimizar kilómetros. Hay que decidir el peso del balance en la función objetivo. SPEC-010 mide el trade-off; SPEC-011 debe resolverlo.

#### 2. Por qué lo "geométrico" (B3) gana a lo "vial" (B2) en M-9
Este es el hallazgo más contraintuitivo.

**B3-NearestNeighbor** construye cada ruta insertando el paquete más cercano al **último punto insertado**.
**El secuenciador neutro (BL-S)** recorre cada ruta con **nearest-neighbor desde el depósito**.

**Son la misma heurística.** La asignación de B3 está "pre-alineada" con lo que luego se mide.

**B2-ClarkeWright** optimiza *savings* de la matriz vial durante la construcción. Pero el secuenciador neutro reordena con *su* nearest-neighbor geodésico, deshaciendo la ventaja vial.

> **En SPEC-011, al reemplazar el secuenciador neutro por 2-opt/Or-opt, el valor de la red vial durante la construcción podría reaparecer.** (KD-002)

#### 3. El balance de paquetes (M-3) no es opcional
- A1 (KMeans): M-3 = 2.68 (una ruta duplica a la menor) → M-7 = 0.31 (peor)
- A2 (Balanced): M-3 = 1.01 (perfecto) → M-7 = 0.306 (mejor), M-9 competitivo

Compactar sin balancear carga no sirve. El balance de paquetes y el balance de tiempo son dimensiones distintas que **ambas importan**.

#### 4. OSRM te miente si no lo controlas (H018, H019)
Snapping implícito en `table`: puntos en cerros/sin cobertura → proyectados a vía más cercana → **distancias viales MENORES que geodésicas** (físicamente imposible). Seed 101: 28% entregas afectadas.

Solución (D023): Proyección única previa con `/nearest` + M-12 (control calidad). Ahora la matriz vial es coherente.

### B3-NearestNeighbor: El candidato natural para SPEC-011

No es "el ganador" — no hay ganador automático (H020). Pero por **evidencia descriptiva**:

- Mejor M-9: 568.45 km (−31.5% vs BL-T 830.48 km)
- Mejor M-8: 0.925 factibilidad (+32% vs BL-T)
- Balance paquetes correcto: M-3 = 1.011
- Compacidad competitiva: M-10 = 6.664 km

Y crucial: **su heurística coincide con el secuenciador actual**. Si cambiamos el secuenciador (SPEC-011), sabremos exactamente qué medimos.

### Knowledge Debt: Lo que SPEC-010 no resuelve (y por eso existe SPEC-011)

| KD | Pregunta | Próximo paso |
|----|----------|--------------|
| KD-001 | ¿Función objetivo que mejore M-7 Y M-9 juntas? | SPEC-011 / multi-objetivo |
| KD-002 | ¿Cambia ranking B3 si cambiamos secuenciador? | SPEC-011 (parcial) + factorial |
| KD-003 | ¿Valida con datos reales operador experto? | Fuera alcance (requiere S4/BL-O) |
| KD-004 | ¿Generaliza a Santiago/otro grafo OSRM? | Fuera alcance (requiere 2do dominio) |

**Regla del proyecto**: Solo se marca KD como *comprobado/refutado* si la evidencia del spec lo demuestra. En caso contrario: *no analizado + motivo*. Honestidad metodológica.

### Reproducibilidad: No es opcional, es la evidencia

```bash
# Cualquiera puede repetir exactamente esto:
git checkout b9d7d46
php artisan experimental:benchmark    # 13 instancias deterministas
php artisan baseline:verify           # SHA-256 OK
php artisan experimental:run --strategy=all --mode=vial  # 70 corridas
php artisan experimental:report --mode=vial              # Veredicto idéntico
php artisan test                      # 12 tests / 177 assertions
```

El benchmark está en `backend/artifacts/benchmark/benchmark.json` + `.sha256`. La BD es descartable (D024: preservación > reproducibilidad).

### La visualización ya está lista (SPEC-009)

Cuando SPEC-011 genere el orden optimizado (2-opt), el mapa ya muestra:
- Marcadores numerados 1→2→3... con flechas direccionales
- Iconos bodega (🟢) y fin (🔴)
- Panel de secuencia con distancias acumuladas
- Popup por entrega con detalle de tramo

Solo cambia el generador de `route_legs`. La interfaz de análisis no se toca.

### Reflexión: Evidencia antes de solución

Este proyecto no elige algoritmos por "sentido común" ni por papers. Construye el experimento, lo corre, documenta el veredicto — **aunque sea H0**.

H0 es un resultado. Documentar que *ninguna estrategia supera el umbral pre-registrado en este dominio* define exactamente el problema que SPEC-011 debe atacar: el secuenciador neutro es el cuello de botella, no la asignación.

---

*Código: `specs/010-assignment-strategies/`, `specs/011-route-ordering/`. Technical report: `specs/010-assignment-strategies/technical-report.md`. Hallazgos: `research/hallazgos.md` (H018–H020). Decisiones: `research/decisiones.md` (D020–D027). Knowledge debt: `research/knowledge-debt.md` (KD-001–KD-004).*