'use client';

import { useState } from 'react';
import { RouteSequenceData } from '@/lib/api';

interface RouteSequencePanelProps {
  selectedRoute: number | null;
  routeSequenceByRoute?: Record<number, RouteSequenceData>;
  isolatedRoute: number | null;
  onIsolateRoute: (routeId: number | null) => void;
  routeColorById?: Record<number, string>;
}

function n(v: number | undefined | null, decimals = 2): string {
  if (v === undefined || v === null) return '-';
  return v.toLocaleString('es-CL', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
}

export default function RouteSequencePanel({
  selectedRoute, routeSequenceByRoute,
  isolatedRoute, onIsolateRoute, routeColorById,
}: RouteSequencePanelProps) {
  const [collapsed, setCollapsed] = useState(true);

  const seq: RouteSequenceData | null = selectedRoute && routeSequenceByRoute
    ? (routeSequenceByRoute[selectedRoute] ?? null)
    : null;

  const routeColor = selectedRoute && routeColorById ? (routeColorById[selectedRoute] || '#6b7280') : '#6b7280';
  const hasSequenceData = !!routeSequenceByRoute && Object.keys(routeSequenceByRoute).length > 0;

  return (
    <div className="bg-white rounded border shadow-sm">
      <button
        onClick={() => setCollapsed(!collapsed)}
        className="w-full flex items-center justify-between px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
      >
        <span>Secuencia de Ruta</span>
        <span className="text-gray-400">{collapsed ? '◀' : '▼'}</span>
      </button>

      {!collapsed && (
        <div className="px-3 pb-3">
          {seq === null ? (
            <div className="text-xs text-gray-500 py-3 text-center">
              {hasSequenceData
                ? 'Selecciona una ruta para ver su secuencia'
                : 'Sin datos de secuencia disponibles para esta evaluación'}
            </div>
          ) : (
            <>
              <div className="flex items-center justify-between mb-2">
                <div className="flex items-center gap-2">
                  <span
                    className="w-3 h-3 rounded-full"
                    style={{ backgroundColor: routeColor }}
                  />
                  <span className="text-sm font-medium">{seq.routeName}</span>
                  <span className="text-xs text-gray-500">
                    {seq.deliveryStops.length} paradas
                  </span>
                </div>
                <div className="text-xs text-gray-500">
                  {n(seq.totalDistance)} km
                </div>
              </div>

              <div className="space-y-1 max-h-80 overflow-y-auto">
                {seq.deliveryStops.map((stop, idx) => {
                  const delivery = stop.delivery;
                  const isLast = seq.lastDeliveryId === stop.deliveryId;
                  const isFirst = idx === 0;
                  const isCurrent = stop.deliveryId != null;
                  return (
                    <div
                      key={stop.deliveryId ?? `stop-${idx}`}
                      className={`flex items-center gap-2 py-1.5 px-2 rounded text-sm ${
                        isLast ? 'bg-red-50 border-l-2 border-red-400' : 'hover:bg-gray-50'
                      }`}
                    >
                      <span
                        className="w-5 h-5 rounded-full flex items-center justify-center text-[10px] font-bold text-white shrink-0"
                        style={{ backgroundColor: routeColor }}
                      >
                        {stop.sequenceOrder}
                      </span>
                      <div className="flex-1 min-w-0">
                        {delivery ? (
                          <>
                            <div className="font-medium truncate">{delivery.recipient_name}</div>
                            <div className="text-xs text-gray-500 truncate">{delivery.delivery_address}</div>
                            <div className="text-xs text-gray-400">
                              {delivery.district}, {delivery.city}
                            </div>
                          </>
                        ) : (
                          <>
                            <div className="text-xs text-gray-500">
                              Entrega #{stop.deliveryId ?? '?'}
                            </div>
                          </>
                        )}
                      </div>
                      <div className="text-xs font-mono text-gray-600 shrink-0">
                        {n(stop.distanceFromStart)} km
                      </div>
                    </div>
                  );
                })}
              </div>

              {isolatedRoute !== null && (
                <button
                  onClick={() => onIsolateRoute(null)}
                  className="mt-3 w-full text-xs text-blue-600 hover:text-blue-800 font-medium py-1"
                >
                  Salir de aislamiento
                </button>
              )}
            </>
          )}
        </div>
      )}
    </div>
  );
}
