'use client';

import { useEffect, useState, useMemo } from 'react';
import Link from 'next/link';
import { comparisonReportsApi, ComparisonReport, StrategyData, SelectionVerdict, SearchDiagnostics, SearchRouteDiagnostic } from '@/lib/api';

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

function shortHash(hash?: string | null): string {
  if (!hash) return '—';
  return hash.length > 18 ? `${hash.slice(0, 12)}…${hash.slice(-6)}` : hash;
}

function VerdictCard({ name, verdict }: { name: string; verdict: SelectionVerdict }) {
  const qualifying = verdict.qualifying_metrics;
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
          {qualifying !== undefined
            ? `Califican: ${qualifying.length > 0 ? qualifying.join(', ') : '—'}`
            : `Métricas mejoradas: ${verdict.improved_operational_metrics}/${verdict.required_operational_metrics}`}
          {verdict.consistent_across_instances && ' · Consistente'}
        </div>
      )}
    </div>
  );
}

function StrategyTable({ strategies, verdicts, selectedSeed, isSequencing = false }: {
  strategies: Record<string, StrategyData>;
  verdicts: Record<string, SelectionVerdict>;
  selectedSeed: string | null;
  isSequencing?: boolean;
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
            <th className="text-left py-2 px-3 text-xs font-medium text-gray-500">{isSequencing ? 'Secuenciador' : 'Estrategia'}</th>
            {!isSequencing && <th className="text-left py-2 px-3 text-xs font-medium text-gray-500">Familia</th>}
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
              {!isSequencing && (
                <td className="py-2 px-3">
                  <span className={`inline-block px-1.5 py-0.5 rounded text-xs font-medium ${FAMILY_COLORS[row.family] ?? 'bg-gray-100 text-gray-600'}`}>
                    {row.family}
                  </span>
                </td>
              )}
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

function SequencingContext({ report }: { report: ComparisonReport }) {
  const exp = report.experiment;
  const bench = report.benchmark;
  const cond = report.conditions;
  const crit = report.selection_criterion;
  const summary = report.selection_summary;
  const candidates = Object.entries(report.selection_verdict).filter(([, v]) => !v.baseline);

  return (
    <div className="space-y-4 mb-6">
      {(exp || bench || cond) && (
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-4">
          {exp && (
            <div className="bg-white rounded border shadow-sm p-4 text-sm">
              <h2 className="font-medium text-gray-700 mb-2">Pregunta e hipótesis</h2>
              <p className="text-xs text-gray-500 mb-1">{exp.spec} · {exp.hito} · {exp.hypothesis}</p>
              <p className="text-gray-700">{exp.question}</p>
              {exp.note && <p className="text-xs text-gray-500 mt-2">{exp.note}</p>}
            </div>
          )}
          {(bench || cond) && (
            <div className="bg-white rounded border shadow-sm p-4 text-sm">
              <h2 className="font-medium text-gray-700 mb-2">Benchmark y condiciones</h2>
              {bench && (
                <dl className="grid grid-cols-1 sm:grid-cols-[9rem_1fr] gap-x-3 gap-y-1 text-xs">
                  <dt className="text-gray-500">Benchmark</dt>
                  <dd className="font-mono break-all">{bench.artifact}</dd>
                  <dt className="text-gray-500">SHA-256 benchmark</dt>
                  <dd className="font-mono" title={bench.sha256 ?? ''}>{shortHash(bench.sha256)}</dd>
                  <dt className="text-gray-500">Instancias</dt>
                  <dd>{bench.n_instances} seeds ({bench.seeds.join(', ')}), modo {bench.mode}, dominio {bench.domain}; calibración excluida</dd>
                </dl>
              )}
              {cond && (
                <dl className="grid grid-cols-1 sm:grid-cols-[9rem_1fr] gap-x-3 gap-y-1 text-xs mt-3">
                  <dt className="text-gray-500">Asignación</dt>
                  <dd>{cond.assignment_strategy} (congelada: {cond.assignment_frozen ? 'sí' : 'no'}) · <span className="font-mono break-all">{cond.assignment_artifact}</span></dd>
                  <dt className="text-gray-500">SHA-256 asignación</dt>
                  <dd className="font-mono" title={cond.assignment_artifact_sha256}>{shortHash(cond.assignment_artifact_sha256)}</dd>
                  {cond.assignment_rows_sha256 && (
                    <>
                      <dt className="text-gray-500">rows_sha256</dt>
                      <dd className="font-mono" title={cond.assignment_rows_sha256}>{shortHash(cond.assignment_rows_sha256)}</dd>
                    </>
                  )}
                  <dt className="text-gray-500">Baseline</dt>
                  <dd>{cond.baseline_sequencer} · flota {cond.fleet_size} · modo {cond.distance_mode}</dd>
                  <dt className="text-gray-500">Parámetros</dt>
                  <dd className="font-mono break-all">
                    {Object.entries(cond.sequencer_params).map(([m, p]) => `${m}: ${JSON.stringify(p)}`).join(' · ')}
                  </dd>
                </dl>
              )}
            </div>
          )}
        </div>
      )}

      {(crit || summary || candidates.length > 0) && (
        <div className="bg-white rounded border shadow-sm p-4 text-sm">
          <h2 className="font-medium text-gray-700 mb-2">Criterio de selección congelado y veredicto</h2>
          {crit && (
            <p className="text-xs text-gray-600 mb-2">
              Baseline <strong>{crit.baseline ?? 'BL-S'}</strong> · Umbral ≥{crit.threshold_percent}% · Consistencia ≥{crit.consistency_percent}% ·
              Métricas de mejora: {(crit.improvement_metrics ?? []).join(', ')} (requiere ≥{crit.required_qualifying_metrics ?? 1} calificada) ·
              Guard: {(crit.guard_metrics ?? []).join(', ')} (media ≥ baseline) ·
              Info: {(crit.informational_metrics ?? []).join(', ')} · Desempate: {(crit.tie_break ?? []).join(' → ')}
            </p>
          )}
          {summary && (
            <div className={`rounded border p-3 mb-3 text-sm ${
              summary.verdict === 'h0_documented'
                ? 'bg-red-50 border-red-200 text-red-700'
                : summary.verdict === 'selected'
                  ? 'bg-green-50 border-green-200 text-green-800'
                  : 'bg-amber-50 border-amber-200 text-amber-800'
            }`}>
              {summary.verdict === 'h0_documented' && 'Ningún método supera el criterio pre-registrado (H0 documentada): no hay selección formal.'}
              {summary.verdict === 'selected' && `Método seleccionado por el criterio: ${summary.selected_method}.`}
              {summary.verdict === 'tie' && `Empate persistente entre ${(summary.tied_methods ?? summary.passing_methods).join(', ')}: no se fuerza un ganador.`}
            </div>
          )}
          {candidates.length > 0 && (
            <div className="overflow-x-auto">
              <table className="w-full text-xs bg-white rounded border">
                <thead className="bg-gray-50 text-gray-500 border-b">
                  <tr>
                    <th className="text-left py-2 px-2">Método</th>
                    <th className="text-left py-2 px-2">M-9 (mejora% · consistencia · califica)</th>
                    <th className="text-left py-2 px-2">M-7 (mejora% · consistencia · califica)</th>
                    <th className="text-left py-2 px-2">Guard M-8</th>
                    <th className="text-left py-2 px-2">Calificadas</th>
                    <th className="text-left py-2 px-2">Pasa</th>
                  </tr>
                </thead>
                <tbody>
                  {candidates.map(([name, v]) => {
                    const m9 = v.metric_evaluation?.['M-9'];
                    const m7 = v.metric_evaluation?.['M-7'];
                    const fmtMetric = (m?: typeof m9) => {
                      if (!m) return '—';
                      const imp = m.improvement_percent === null || m.improvement_percent === undefined ? '—' : `${n(m.improvement_percent, 2)}%`;
                      const cons = m.consistency_percent === undefined ? '—' : `${n(m.consistency_percent, 0)}%`;
                      return `${imp} · cons. ${cons} (${m.instances_better ?? 0}/${m.instances_total ?? 0}) · ${m.qualifies ? 'califica' : 'no califica'}`;
                    };
                    return (
                      <tr key={name} className="border-b border-gray-100">
                        <td className="py-2 px-2 font-mono font-medium">{name}</td>
                        <td className="py-2 px-2 font-mono">{fmtMetric(m9)}</td>
                        <td className="py-2 px-2 font-mono">{fmtMetric(m7)}</td>
                        <td className="py-2 px-2 font-mono">
                          {v.guard
                            ? `${v.guard.non_degraded ? 'OK' : 'FALLA'} (${v.guard.instances_not_worse}/${v.guard.instances_total} no peores; ${n(v.guard.method_mean, 3)} vs ${n(v.guard.baseline_mean, 3)})`
                            : '—'}
                        </td>
                        <td className="py-2 px-2 font-mono">{v.qualifying_metrics && v.qualifying_metrics.length > 0 ? v.qualifying_metrics.join(', ') : '—'}</td>
                        <td className="py-2 px-2 font-mono font-semibold">{v.passes ? 'SÍ' : 'NO'}</td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </div>
  );
}

function SequencingAggregatesTable({ strategies }: { strategies: Record<string, StrategyData> }) {
  const metrics = ['M-7', 'M-8', 'M-9', 'M-11'];
  return (
    <div className="bg-white rounded border shadow-sm p-4 mb-4">
      <h2 className="text-sm font-medium text-gray-700 mb-3">Resultados agregados (10 instancias)</h2>
      <div className="overflow-x-auto">
        <table className="w-full text-xs">
          <thead className="bg-gray-50 border-b text-gray-500">
            <tr>
              <th className="text-left py-2 px-3">Método</th>
              {metrics.map((m) => (
                <th key={m} className="text-right py-2 px-3">{METRIC_LABELS[m] ?? m} — mean (mediana; sd)</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {Object.entries(strategies).map(([name, s]) => (
              <tr key={name} className="border-b border-gray-100">
                <td className="py-2 px-3 font-mono font-medium">{name}</td>
                {metrics.map((m) => {
                  const a = s.aggregates[m];
                  const dec = m === 'M-11' ? 6 : 4;
                  return (
                    <td key={m} className="py-2 px-3 text-right font-mono">
                      {a ? `${n(a.mean, dec)} (${n(a.median, dec)}; ${n(a.stddev, dec)})` : '—'}
                    </td>
                  );
                })}
              </tr>
            ))}
          </tbody>
        </table>
      </div>
    </div>
  );
}

function SearchDiagnosticsPanel({ diagnostics, selectedSeed }: {
  diagnostics: Record<string, SearchDiagnostics>;
  selectedSeed: string | null;
}) {
  return (
    <div className="mb-6">
      <h2 className="text-sm font-medium text-gray-700 mb-3">Diagnóstico de búsqueda y presupuesto</h2>
      <div className="space-y-3">
        {Object.entries(diagnostics).map(([name, d]) => {
          if (!d.applicable) {
            return (
              <div key={name} className="bg-white rounded border shadow-sm p-3 text-xs text-gray-600">
                <span className="font-mono font-medium text-gray-700">{name}</span> — {d.note ?? 'Sin búsqueda local.'}
              </div>
            );
          }
          const seeds = d.by_instance ? Object.keys(d.by_instance).sort() : [];
          const shownSeeds = selectedSeed ? seeds.filter((s) => s === selectedSeed) : seeds;
          const rows: Array<{ seed: string; route: string; diag: SearchRouteDiagnostic }> = [];
          shownSeeds.forEach((seed) => {
            Object.entries(d.by_instance?.[seed] ?? {}).forEach(([route, diag]) => {
              rows.push({ seed, route, diag });
            });
          });
          const t = d.totals;
          return (
            <div key={name} className="bg-white rounded border shadow-sm p-4 text-xs">
              <div className="flex flex-wrap items-center gap-2 mb-2">
                <span className="font-mono font-medium text-sm text-gray-700">{name}</span>
                {d.budget && (
                  <span className="text-gray-500">
                    presupuesto: max_passes {d.budget.max_passes ?? '—'}, max_evaluations {d.budget.max_evaluations ?? '—'}
                    {d.budget.segment_lengths ? `, segmentos [${d.budget.segment_lengths.join(', ')}]` : ''}, seed {d.budget.seed ?? '—'}
                  </span>
                )}
              </div>
              {t && (
                <div className="flex flex-wrap gap-3 mb-2 text-gray-600">
                  <span>rutas: <strong>{t.routes}</strong></span>
                  <span>converged: <strong>{t.converged}</strong></span>
                  <span>max_passes: <strong>{t.max_passes}</strong></span>
                  <span>max_evaluations: <strong>{t.max_evaluations}</strong></span>
                  <span>evaluaciones: media <strong>{n(t.evaluations_mean, 0)}</strong> / máx <strong>{t.evaluations_max.toLocaleString('es-CL')}</strong></span>
                  <span>pasadas: media <strong>{n(t.passes_mean, 2)}</strong> / máx <strong>{t.passes_max}</strong></span>
                </div>
              )}
              <div className="max-h-60 overflow-y-auto">
                <table className="w-full text-xs">
                  <thead className="bg-gray-50 sticky top-0">
                    <tr>
                      <th className="text-left py-1 px-2">Seed</th>
                      <th className="text-left py-1 px-2">Ruta</th>
                      <th className="text-left py-1 px-2">Terminación</th>
                      <th className="text-right py-1 px-2">Pasadas</th>
                      <th className="text-right py-1 px-2">Evaluaciones</th>
                    </tr>
                  </thead>
                  <tbody>
                    {rows.map(({ seed, route, diag }) => (
                      <tr key={`${seed}-${route}`} className="border-b border-gray-100">
                        <td className="py-1 px-2 font-mono">{seed}</td>
                        <td className="py-1 px-2 font-mono">{route}</td>
                        <td className="py-1 px-2 font-mono">{diag.termination}</td>
                        <td className="py-1 px-2 text-right font-mono">{diag.passes}</td>
                        <td className="py-1 px-2 text-right font-mono">{diag.evaluations.toLocaleString('es-CL')}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}

function TraceabilityPanel({ report }: { report: ComparisonReport }) {
  const t = report.traceability;
  if (!t) return null;
  return (
    <div className="bg-white rounded border shadow-sm p-4 mb-4 text-xs">
      <h2 className="text-sm font-medium text-gray-700 mb-2">Trazabilidad y evidencia original</h2>
      <dl className="grid grid-cols-1 sm:grid-cols-[10rem_1fr] gap-x-3 gap-y-1">
        <dt className="text-gray-500">Asignación congelada</dt>
        <dd className="font-mono break-all">{t.assignment_artifact}</dd>
        <dt className="text-gray-500">SHA-256 asignación</dt>
        <dd className="font-mono break-all" title={t.assignment_artifact_sha256}>{t.assignment_artifact_sha256}</dd>
        {t.assignment_rows_sha256 && (
          <>
            <dt className="text-gray-500">rows_sha256</dt>
            <dd className="font-mono break-all" title={t.assignment_rows_sha256}>{t.assignment_rows_sha256}</dd>
          </>
        )}
        <dt className="text-gray-500">Benchmark</dt>
        <dd className="font-mono break-all">{t.benchmark_artifact}</dd>
        <dt className="text-gray-500">SHA-256 benchmark</dt>
        <dd className="font-mono break-all" title={t.benchmark_sha256 ?? ''}>{t.benchmark_sha256 ?? '—'}</dd>
        <dt className="text-gray-500">Corridas</dt>
        <dd>{t.runs_count} filas en <span className="font-mono">{t.sequencing_runs_table}</span> (misma asignación congelada para todos los métodos)</dd>
      </dl>
      {t.assignment_rows && (
        <details className="mt-2">
          <summary className="cursor-pointer text-gray-600">Hashes por instancia (row_sha256) y tours</summary>
          <div className="mt-2 max-h-56 overflow-y-auto font-mono text-[10px] leading-4">
            {Object.entries(t.assignment_rows).map(([seed, row]) => (
              <div key={seed}>
                seed {seed}: row_sha256 {shortHash(row.row_sha256)} · tours:{' '}
                {Object.entries(t.tours_sha256 ?? {}).map(([m, map]) => `${m}=${shortHash(map[seed])}`).join(' ')}
              </div>
            ))}
          </div>
        </details>
      )}
      <div className="mt-3">
        <a href={report.raw_url} target="_blank" rel="noopener noreferrer" className="text-blue-600 hover:underline">
          Abrir JSON crudo completo →
        </a>
      </div>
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
  const isSequencing = (report.schema ?? '').startsWith('SPEC-011');
  const strategyNames = Object.keys(report.strategies);
  const seeds = report.strategies[strategyNames[0]]
    ? Object.keys(report.strategies[strategyNames[0]].by_instance)
    : [];
  const verdicts = report.selection_verdict;
  const anyPasses = Object.values(verdicts).some((v) => v.passes);
  const verdictMessage = isSequencing && report.selection_summary
    ? report.selection_summary.verdict === 'h0_documented'
      ? 'Ningún método supera el criterio pre-registrado (H0 documentada): no hay selección formal.'
      : report.selection_summary.verdict === 'selected'
        ? `Método seleccionado por el criterio: ${report.selection_summary.selected_method}.`
        : 'Empate persistente: no se fuerza un ganador.'
    : anyPasses
      ? 'Alguna estrategia supera el criterio de selección.'
      : 'Ninguna estrategia supera el criterio de selección (H0 documentada).';

  return (
    <div>
      <div className="mb-6">
        <Link href="/experiments/comparison" className="text-sm text-blue-600 hover:underline">← Comparaciones</Link>
        <h1 className="text-xl font-semibold mt-2">
          {isSequencing ? 'Comparación de Secuenciadores (SPEC-011)' : isSensitivity ? 'Análisis de Sensibilidad' : 'Comparación de Estrategias'}
        </h1>
        <div className="flex flex-wrap items-center gap-3 mt-2 text-sm text-gray-500">
          <code className="text-xs font-mono bg-gray-100 px-1.5 py-0.5 rounded">{filename}</code>
          <span>Modo: <strong>{report.distance_mode ?? '—'}</strong></span>
          <span>Generado: {formatDateTime(report.generated_at)}</span>
        </div>
      </div>

      {isSequencing && <SequencingContext report={report} />}
      {isSequencing && <SequencingAggregatesTable strategies={report.strategies} />}

      {!isSensitivity && !isSequencing && report.selection_criterion && (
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
            <StrategyTable strategies={report.strategies} verdicts={verdicts} selectedSeed={selectedSeed} isSequencing={isSequencing} />
          </div>

          <div className="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <MetricBarChart strategies={report.strategies} metric="M-7" selectedSeed={selectedSeed} />
            <MetricBarChart strategies={report.strategies} metric="M-8" selectedSeed={selectedSeed} />
            <MetricBarChart strategies={report.strategies} metric="M-9" selectedSeed={selectedSeed} />
          </div>

          {isSequencing && report.search_diagnostics && (
            <SearchDiagnosticsPanel diagnostics={report.search_diagnostics} selectedSeed={selectedSeed} />
          )}

          <div className="mb-6">
            <h2 className="text-sm font-medium text-gray-700 mb-3">
              {isSequencing ? 'Veredicto por secuenciador' : 'Veredicto por estrategia'}
            </h2>
            <div className={`rounded p-3 mb-4 text-sm border ${
              anyPasses ? 'bg-green-50 border-green-200 text-green-800' : 'bg-red-50 border-red-200 text-red-700'
            }`}>
              {verdictMessage}
            </div>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              {Object.entries(verdicts).map(([name, v]) => (
                <VerdictCard key={name} name={name} verdict={v} />
              ))}
            </div>
          </div>

          {isSequencing && <TraceabilityPanel report={report} />}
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
