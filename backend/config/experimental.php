<?php

/**
 * Configuración central del experimento SPEC-010 (D018, CA-11, CA-12).
 *
 * El protocolo de calibración común (spec.md §Calibración de Parámetros):
 *   1. Parámetros por defecto documentados por estrategia (esta configuración).
 *   2. Búsqueda exploratoria común sobre las 3 instancias de calibración.
 *   3. Congelamiento pre-registrado ANTES de la corrida comparativa.
 * El criterio de selección (umbral + consistencia) también se fija aquí (CA-12).
 */

return [

    // Flota fija y capacidad = paquetes (spec.md §4).
    'fleet_size' => 4,

    // S3: presupuesto diario en minutos (referencia configurable).
    'daily_budget_min' => 480,

    // Métrica de ajuste común para la búsqueda exploratoria de calibración.
    'fit_metric' => 'M-9',

    /*
    | Criterio de selección pre-registrado (spec.md §Criterio de Selección).
    | Umbral práctico: mejora media ≥ umbral sobre el mejor baseline en al menos
    | `required_operational_metrics` de las métricas operacionales (M-7, M-8, M-9).
    | Consistencia: la ventaja debe mantenerse en ≥ consistency_percent de instancias.
    */
    'selection' => [
        'threshold_percent' => 10,
        'required_operational_metrics' => 2,
        'consistency_percent' => 70,
    ],

    // Conjunto de calibración (excluido de la corrida comparativa, CA-11).
    'calibration_seeds' => [201, 202, 203],

    /*
    | Parámetros por defecto por estrategia (paso 1 del protocolo).
    | La búsqueda exploratoria (paso 2) ajusta estos valores sobre el subconjunto
    | de calibración y los resultados se congelan en metadata (paso 3/4).
    */
    'strategies' => [

        'BL-T' => [],

        'BL-C' => [
            'seed' => 0,
        ],

        'A1-KMeans' => [
            'k' => 4,
            'init' => 'kmeans++',
            'max_iterations' => 100,
            'tolerance' => 0.001,
            'seed' => 0,
            'repetitions' => 1,
        ],

        'A2-BalancedKMeans' => [
            'k' => 4,
            'init' => 'kmeans++',
            'max_iterations' => 100,
            'tolerance' => 0.001,
            'seed' => 0,
            'repetitions' => 1,
            // D018: condiciones idénticas a B1/B2/B3 → capacidad estricta
            // (sin holgura), para que la comparación de balance no favorezca a A2.
            'capacity_tolerance' => 0,
        ],

        'B1-Sweep' => [
            'start_angle_deg' => 0.0,
            'direction' => 'clockwise',
        ],

        'B2-ClarkeWright' => [
            'variant' => 'parallel',
            'merge_criterion' => 'max_savings',
        ],

        'B3-NearestNeighbor' => [
            'insertion_rule' => 'nearest_to_last',
        ],
    ],

    /*
    | Secuenciador intra-ruta (SPEC-011, T010).
    | `sequencer` = secuenciador activo por defecto (BL-S = secuenciador neutro
    | de SPEC-010). Los métodos se resuelven por SequencerRegistry y son
    | seleccionables por corrida. Parámetros deterministas: sin aleatoriedad no
    | controlada (D002); `seed` explícita fija = 0.
    */
    'sequencer' => 'BL-S',

    'sequencers' => [
        'BL-S' => [
            'params' => [],
        ],
        '2-opt' => [
            'params' => [
                'seed' => 0,
                'max_passes' => 25,
                'max_evaluations' => 250000,
            ],
        ],
        'Or-opt' => [
            'params' => [
                'seed' => 0,
                'segment_lengths' => [1, 2, 3],
                'max_passes' => 25,
                'max_evaluations' => 250000,
            ],
        ],
    ],

    /*
    | Criterio de comparación pre-registrado y congelado para H2 (SPEC-011, CA-5).
    | Detalle operativo en specs/011-route-ordering/h2-criterion.md (congelado
    | 2026-12-26). No re-ajustar tras ver resultados.
    | - improvement_metrics M-9/M-7 se evalúan siempre (sin "claimed" mutable).
    | - Una métrica califica si I_m >= threshold_percent Y consistency_m >=
    |   consistency_percent; requiere required_qualifying_metrics calificadas.
    | - Guard: no degradación de la media en guard_metrics (M-8).
    | - Informacional: informational_metrics (M-11) no decide.
    | - Desempate si ambos métodos pasan: mayor I_m en el orden de tie_break.
    */
    'sequencer_selection' => [
        'baseline' => 'BL-S',
        'threshold_percent' => 10,
        'consistency_percent' => 70,
        'improvement_metrics' => ['M-9', 'M-7'],
        'required_qualifying_metrics' => 1,
        'guard_metrics' => ['M-8'],
        'informational_metrics' => ['M-11'],
        'tie_break' => ['M-9', 'M-7'],
    ],
];
