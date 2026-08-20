'use client';

import { useEffect, useState, useMemo } from 'react';
import Link from 'next/link';
import { comparisonReportsApi, ComparisonReport, StrategyData, SelectionVerdict } from '@/lib/api';

const METRIC_LABELS: Record<string, string> = {
  'M-7': 'Balance Tiempo (CV)',
  'M-8': 'Factibilidad',
  'M-9': 'Costo Vial',
  'M-10': 'Compacidad',
  'M-11': 'Tiempo Cómputo',
};

const METRIC_DIRECTION: Record<string, 'lower' | 'higher'> = {
  'M-7': 'lower',
  'M-8': 'higher',
  'M-9': 'lower',
};

const FAMILY_COLORS: Record<string, string> = {
  baseline: 'bg-gray-100 text-gray-700',
  partitioning: 'bg-purple-100 text-purple-700',
  route_building: 'bg-blue-100 text-blue-700',
};

function n(v: number | undefined | null, decimals = 2): string {
  if (v === undefined || v === null) return '—';
  return v.toLocaleString('es-CL', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}

function formatDateTime(iso: string | null): string {
  if (!iso) return '—';
  return new Date(iso).toLocaleString('es-CL', {
    year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit',
  });
}

function VerdictCard({ name, verdict }: { name: string; verdict: SelectionVerdict }) {
  return (
    <div className={`rounded border p-3 ${verdict.passes
      ? 'bg-green-50 border-green-200'
      : 'bg-red-50 border-red-200'
    }`}>
      <div className="flex items-center justify-between mb-1">
        <span className="font-mono text-sm font-medium">{name}</span>
        <span className={`text-xs font-bold px-2 py-0.5 rounded ${
          verdict.passes ? 'bg-green-200 text-green-800' : 'bg-red-200 text-red-800'
        }`}>
          {verdict.passes ? 'PASA' : 'NO PASA'}
        </span>
      </div>
      {!verdict.baseline && (
        <div className="text-xs text-gray-600 mt-1">
          Métricas mejoradas: {verdict.improved_operational_metrics}/{verdict.required_operational_metrics}
          {verdict.consistent_across_instances && ' · Consistente'}
        </div>
      )}
    </div>
  );
}

function StrategyTable({ strategies, verdicts, selectedSeed }: {
  strategies: Record<string, StrategyData>;
  verdicts: Record<string, SelectionVerdict>;
  selectedSeed: string | null;
}) {
  const [sortCol, setSortCol] = useState<string>('M-9');
  const [sortAsc, setSortAsc] = useState(true);

  const rows = useMemo(() => {
    return Object.entries(strategies).map(([name, s]) => {
      const metrics: Record<string, number> = {};
      if (selectedSeed && s.by_instance[selectedSeed]) {
        Object.entries(s.by_instance[selectedSeed]).forEach(([k, v]) => {
          if (typeof v === 'number') metrics[k] = v;
        });
      } else {
        Object.entries(s.aggregates).forEach(([k, agg]) => {
          metrics[k] = agg.mean;
        });
      }
      return { name, family: s.family, n: s.n_instances, metrics };
    });
  }, [strategies, selectedSeed]);

  const sorted = useMemo(() => {
    return [...rows].sort((a, b) => {
      const av = a.metrics[sortCol] ?? Infinity;
      const bv = b.metrics[sortCol] ?? Infinity;
      return sortAsc ? av - bv : bv - av;
    });
  }, [rows, sortCol, sortAsc]);

  const operational = ['M-7', 'M-8', 'M-9'];

  return (
    <div className="bg-white rounded border shadow-sm overflow-x-auto">
      <table className="w-full text-sm">
        <thead className="bg-gray-50 border-b">
          <tr>
            <th className="text-left py-2 px-3 text-xs font-medium text-gray-500">Estrategia</th>
            <th className="text-left py-2 px-3 text-xs font-medium text-gray-500">Familia</th>
            <th className="text-right py-2 px-3 text-xs font-medium text-gray-500">n</th>
            {operational.map((m) => (
              <th
                key={m}
                className="text-right py-2 px-3 text-xs font-medium text-gray-500 cursor-pointer hover:text-gray-700"
                onClick={() => { if (sortCol === m) setSortAsc(!sortAsc); else { setSortCol(m); setSortAsc(true); } }}
              >
                {METRIC_LABELS[m] ?? m}
                {sortCol === m && (sortAsc ? ' ▲' : ' ▼')}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {sorted.map((row) => (
            <tr key={row.name} className="border-b border-gray-100 hover:bg-gray-50">
              <td className="py-2 px-3 font-mono text-xs font-medium">{row.name}</td>
              <td className="py-2 px-3">
                <span className={`inline-block px-1.5 py-0.5 rounded text-xs font-medium ${FAMILY_COLORS[row.family] ?? 'bg-gray-100 text-gray-600'}`}>
                  {row.family}
                </span>
              </td>
              <td className="py-2 px-3 text-right text-xs text-gray-500">{row.n}</td>
              {operational.map((m) => (
                <td key={m} className="py-2 px-3 text-right font-mono text-xs">
                  {m === 'M-8' ? n(row.metrics[m], 3) : n(row.metrics[m])}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function MetricBarChart({ strategies, metric, selectedSeed }: {
  strategies: Record<string, StrategyData>;
  metric: string;
  selectedSeed: string | null;
}) {
  const data = Object.entries(strategies).map(([name, s]) => ({
    name,
    value: selectedSeed && s.by_instance[selectedSeed]
      ? (s.by_instance[selectedSeed][metric] as number ?? 0)
      : s.aggregates[metric]?.mean ?? 0,
  }));

  const maxVal = Math.max(...data.map((d) => d.value), 1);
  const barWidth = 40;

  return (
    <div className="bg-white rounded border shadow-sm p-4">
      <h3 className="text-sm font-medium text-gray-700 mb-3">{METRIC_LABELS[metric] ?? metric}</h3>
      <div className="space-y-2">
        {data.map((d) => (
          <div key={d.name} className="flex items-center gap-2">
            <span className="text-xs font-mono text-gray-600 w-28 truncate" title={d.name}>{d.name}</span>
            <div className="flex-1 bg-gray-100 rounded h-5 relative">
              <div
                className="bg-blue-500 rounded h-5 transition-all"
                style={{ width: `${(d.value / maxVal) * 100}%`, minWidth: d.value > 0 ? '2px' : '0' }}
              />
            </div>
            <span className="text-xs font-mono text-gray-700 w-16 text-right">
              {metric === 'M-8' ? n(d.value, 3) : n(d.value)}
            </span>
          </div>
        ))}
      </div>
    </div>
  );
}

function InstanceFilter({ seeds, selected, onSelect }: {
  seeds: string[];
  selected: string | null;
  onSelect: (seed: string | null) => void;
}) {
  return (
    <div className="flex flex-wrap gap-1">
      <button
        onClick={() => onSelect(null)}
        className={`px-2 py-1 rounded text-xs font-medium transition-colors ${
          selected === null ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
        }`}
      >
        Promedio
      </button>
      {seeds.map((seed) => (
        <button
          key={seed}
          onClick={() => onSelect(seed)}
          className={`px-2 py-1 rounded text-xs font-mono transition-colors ${
            selected === seed ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'
          }`}
        >
          {seed}
        </button>
      ))}
    </div>
  );
}

export default function ComparisonDetailPage({ params }: { params: { id: string } }) {
  const filename = decodeURIComponent(params.id);
  const [report, setReport] = useState<ComparisonReport | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [selectedSeed, setSelectedSeed] = useState<string | null>(null);

  useEffect(() => {
    comparisonReportsApi.get(filename)
      .then(setReport)
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, [filename]);

  if (loading) return <p className="text-gray-500">Cargando...</p>;
  if (error) return <p className="text-red-600">Error: {error}</p>;
  if (!report) return <p className="text-gray-500">Reporte no encontrado.</p>;

  const isSensitivity = filename.startsWith('sensitivity_');
  const strategyNames = Object.keys(report.strategies);
  const seeds = report.strategies[strategyNames[0]]
    ? Object.keys(report.strategies[strategyNames[0]].by_instance)
    : [];
  const verdicts = report.selection_verdict;
  const anyPasses = Object.values(verdicts).some((v) => v.passes);

  return (
    <div>
      <div className="mb-6">
        <Link href="/experiments/comparison" className="text-sm text-blue-600 hover:underline">← Comparaciones</Link>
        <h1 className="text-xl font-semibold mt-2">
          {isSensitivity ? 'Análisis de Sensibilidad' : 'Comparación de Estrategias'}
        </h1>
        <div className="flex flex-wrap items-center gap-3 mt-2 text-sm text-gray-500">
          <code className="text-xs font-mono bg-gray-100 px-1.5 py-0.5 rounded">{filename}</code>
          <span>Modo: <strong>{report.distance_mode ?? '—'}</strong></span>
          <span>Generado: {formatDateTime(report.generated_at)}</span>
        </div>
      </div>

      {!isSensitivity && report.selection_criterion && (
        <div className="bg-gray-50 rounded border p-3 mb-6 text-sm">
          <span className="font-medium">Criterio de selección:</span>{' '}
          Umbral ≥{report.selection_criterion.threshold_percent}% ·{' '}
          {report.selection_criterion.required_operational_metrics} métricas operacionales ·{' '}
          Consistencia ≥{report.selection_criterion.consistency_percent}%
        </div>
      )}

      {!isSensitivity && (
        <>
          <div className="mb-4">
            <span className="text-xs text-gray-500 mr-2">Instancia:</span>
            <InstanceFilter seeds={seeds} selected={selectedSeed} onSelect={setSelectedSeed} />
          </div>

          <div className="mb-6">
            <StrategyTable strategies={report.strategies} verdicts={verdicts} selectedSeed={selectedSeed} />
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <MetricBarChart strategies={report.strategies} metric="M-7" selectedSeed={selectedSeed} />
            <MetricBarChart strategies={report.strategies} metric="M-8" selectedSeed={selectedSeed} />
            <MetricBarChart strategies={report.strategies} metric="M-9" selectedSeed={selectedSeed} />
          </div>

          <div className="mb-6">
            <h2 className="text-sm font-medium text-gray-700 mb-3">Veredicto por estrategia</h2>
            <div className="bg-red-50 border border-red-200 rounded p-3 mb-4 text-sm text-red-700">
              {anyPasses
                ? 'Alguna estrategia supera el criterio de selección.'
                : 'Ninguna estrategia supera el criterio de selección (H0 documentada).'}
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              {Object.entries(verdicts).map(([name, v]) => (
                <VerdictCard key={name} name={name} verdict={v} />
              ))}
            </div>
          </div>
        </>
      )}

      <div className="mt-6">
        <a
          href={report.raw_url}
          target="_blank"
          rel="noopener noreferrer"
          className="text-sm text-blue-600 hover:underline"
        >
          Descargar JSON crudo →
        </a>
      </div>
    </div>
  );
}
