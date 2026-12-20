<?php

namespace App\Experimental\Sequencer;

use App\Experimental\Contracts\TourSequencer;
use App\Experimental\Sequencer\Optimized\OrOptSequencer;
use App\Experimental\Sequencer\Optimized\TwoOptSequencer;

/**
 * Registro de secuenciadores intra-ruta (SPEC-011, T009, CA-1).
 * Fuente única de verdad de los métodos elegibles; agregar un método aquí lo
 * hace seleccionable sin tocar runner ni evaluador. Expone metadata:
 * nombre, método, parámetros efectivos y determinismo.
 */
class SequencerRegistry
{
    /**
     * @var array<string, array{class: class-string<TourSequencer>, method: string, determinism: string}>
     */
    private const SEQUENCERS = [
        'BL-S' => ['class' => NeutralTourSequencer::class, 'method' => 'neutral', 'determinism' => 'deterministic'],
        '2-opt' => ['class' => TwoOptSequencer::class, 'method' => '2-opt', 'determinism' => 'deterministic'],
        'Or-opt' => ['class' => OrOptSequencer::class, 'method' => 'or-opt', 'determinism' => 'deterministic'],
    ];

    /**
     * @return array<string, array{name:string, method:string, determinism:string, params:array}>
     */
    public function all(): array
    {
        $all = [];
        foreach (array_keys(self::SEQUENCERS) as $name) {
            $all[$name] = $this->metadata($name);
        }

        return $all;
    }

    public function has(string $name): bool
    {
        return isset(self::SEQUENCERS[$name]);
    }

    /**
     * @return array{name:string, method:string, determinism:string, params:array}
     */
    public function metadata(string $name): array
    {
        if (!$this->has($name)) {
            throw new \InvalidArgumentException("Secuenciador desconocido: {$name}");
        }

        $entry = self::SEQUENCERS[$name];
        $class = $entry['class'];
        $defaults = (new $class())->defaultParams();
        $configured = config("experimental.sequencers.{$name}.params", []);
        $params = array_merge($defaults, is_array($configured) ? $configured : []);

        return [
            'name' => $name,
            'method' => $entry['method'],
            'determinism' => $entry['determinism'],
            'params' => $params,
        ];
    }

    public function make(string $name): TourSequencer
    {
        $metadata = $this->metadata($name);
        $class = self::SEQUENCERS[$name]['class'];

        return new $class($metadata['params']);
    }
}
