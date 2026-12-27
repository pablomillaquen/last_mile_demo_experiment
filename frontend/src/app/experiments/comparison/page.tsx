'use client';

import { useEffect, useState } from 'react';
import Link from 'next/link';
import { comparisonReportsApi, ComparisonReportSummary } from '@/lib/api';

function formatDateTime(iso: string | null): string {
  if (!iso) return '—';
  return new Date(iso).toLocaleString('es-CL', {
    year: 'numeric', month: '2-digit', day: '2-digit',
    hour: '2-digit', minute: '2-digit',
  });
}

function ReportCard({ report }: { report: ComparisonReportSummary }) {
  const isVial = report.distance_mode === 'vial';
  const isSensitivity = report.filename.startsWith('sensitivity_');
  const isSequencing = (report.schema ?? '').startsWith('SPEC-011');

  return (
    <Link
      href={`/experiments/comparison/${report.filename}`}
      className="block bg-white rounded border shadow-sm p-4 hover:shadow-md transition-shadow"
    >
      <div className="flex items-start justify-between mb-2">
        <code className="text-xs text-gray-500 font-mono">{report.filename}</code>
        <span className={`inline-block px-2 py-0.5 rounded text-xs font-medium ${
          isVial ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'
        }`}>
          {report.distance_mode ?? '—'}
        </span>
      </div>

      <div className="text-sm text-gray-700 mb-2">
        {isSensitivity ? 'Análisis de sensibilidad' : isSequencing ? 'Comparación de secuenciadores (SPEC-011)' : 'Comparación de estrategias'}
      </div>

      <div className="flex items-center gap-4 text-xs text-gray-500">
        {!isSensitivity && (
          <span>{report.strategies_count} {isSequencing ? 'métodos' : 'estrategias'}</span>
        )}
        <span>{formatDateTime(report.generated_at)}</span>
      </div>

      {!isSensitivity && report.strategies.length > 0 && (
        <div className="mt-2 flex flex-wrap gap-1">
          {report.strategies.map((s) => (
            <span key={s} className="inline-block px-1.5 py-0.5 bg-gray-100 rounded text-xs text-gray-600 font-mono">
              {s}
            </span>
          ))}
        </div>
      )}
    </Link>
  );
}

export default function ComparisonListPage() {
  const [reports, setReports] = useState<ComparisonReportSummary[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  useEffect(() => {
    comparisonReportsApi.list()
      .then((res) => setReports(res.data))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, []);

  return (
    <div>
      <div className="mb-6">
        <Link href="/experiments" className="text-sm text-blue-600 hover:underline">← Experimentos</Link>
        <h1 className="text-xl font-semibold mt-2">Comparaciones Experimentales</h1>
        <p className="text-sm text-gray-500 mt-1">
          Reportes comparativos generados por artisan commands. Fuente de verdad: artefactos JSON en disco experimental.
        </p>
      </div>

      {loading && <p className="text-gray-500">Cargando...</p>}
      {error && <p className="text-red-600">Error: {error}</p>}

      {!loading && !error && reports.length === 0 && (
        <p className="text-gray-500">No hay reportes comparativos disponibles.</p>
      )}

      {!loading && !error && (
        <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
          {reports.map((report) => (
            <ReportCard key={report.filename} report={report} />
          ))}
        </div>
      )}
    </div>
  );
}
