'use client';

import { MapContainer, TileLayer, Marker, Popup, Tooltip, Polyline } from 'react-leaflet';
import L from 'leaflet';
import { Package, RouteLeg, RouteSequenceData, DeliveriesMap } from '@/lib/api';
import { settingsApi, Settings } from '@/lib/api';
import { useEffect, useState, useMemo, Fragment } from 'react';
import DirectionArrows from '@/components/DirectionArrows';
import { createNumberedIcon, createColoredIcon, createLastDeliveryIcon, warehouseIcon } from '@/lib/mapMarkers';
import 'leaflet/dist/leaflet.css';

interface PolylineData {
  positions: [number, number][];
  color: string;
  name: string;
  routeId: number;
  opacity?: number;
}

interface MapViewProps {
  packages: Package[];
  getRouteColor?: (pkg: Package) => string;
  getSequence?: (pkg: Package) => number | null;
  polylines?: PolylineData[];
  routeLegs?: RouteLeg[];
  mode?: 'geodesic' | 'vial';
  routeColorById?: Record<number, string>;
  routeNameById?: Record<number, string>;
  visibleRoutes?: Set<number>;
  isolatedRoute?: number | null;
  routeSequenceByRoute?: Record<number, RouteSequenceData>;
  deliveries?: DeliveriesMap;
  selectedRoute?: number | null;
}

// Fix default marker icons
const DefaultIcon = L.icon({
  iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
  iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
  shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
  iconSize: [25, 41],
  iconAnchor: [12, 41],
  popupAnchor: [1, -34],
});

L.Marker.prototype.options.icon = DefaultIcon;

const COLORS = ['#3b82f6', '#ef4444', '#10b981', '#f59e0b', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316'];

export default function MapView({
  packages, getRouteColor, getSequence, polylines,
  routeLegs, mode = 'geodesic', routeColorById, routeNameById,
  visibleRoutes, isolatedRoute,
  routeSequenceByRoute,
}: MapViewProps) {
  const center: [number, number] = [-33.045, -71.55];
  const defaultColor = '#3b82f6';
  const [settings, setSettings] = useState<Settings | null>(null);

  useEffect(() => {
    settingsApi.get().then(setSettings).catch(() => {});
  }, []);

  const warehousePos: [number, number] | null = settings
    ? [parseFloat(settings.warehouse_lat), parseFloat(settings.warehouse_lng)]
    : null;

  const vialPolylines = useMemo(() => {
    if (!routeLegs || routeLegs.length === 0) return [];
    const grouped = new Map<number, RouteLeg[]>();
    routeLegs.forEach(leg => {
      const existing = grouped.get(leg.route_id) || [];
      existing.push(leg);
      grouped.set(leg.route_id, existing);
    });
    const result: PolylineData[] = [];
    grouped.forEach((legs, routeId) => {
      const color = routeColorById?.[routeId] || defaultColor;
      const name = routeNameById?.[routeId] || `Route ${routeId}`;
      const positions: [number, number][] = [];
      legs.forEach((leg, i) => {
        if (leg.geometry) {
          if (i === 0) {
            positions.push(...leg.geometry);
          } else {
            positions.push(...leg.geometry.slice(1));
          }
        }
      });
      result.push({ positions, color, name, routeId });
    });
    return result;
  }, [routeLegs, routeColorById, routeNameById]);

  const activePolylines = mode === 'vial' && vialPolylines.length > 0 ? vialPolylines : polylines;

  const displayPolylines = useMemo(() => {
    if (!activePolylines) return [];
    return activePolylines
      .filter(pl => !visibleRoutes || visibleRoutes.has(pl.routeId))
      .map(pl => ({
        ...pl,
        opacity: isolatedRoute != null
          ? (pl.routeId === isolatedRoute ? 1.0 : 0.2)
          : (pl.opacity ?? (mode === 'vial' ? 0.85 : 0.7)),
      }));
  }, [activePolylines, visibleRoutes, isolatedRoute, mode]);

  const getRouteOpacity = (routeId: number): number => {
    if (!visibleRoutes || !visibleRoutes.has(routeId)) return 0;
    if (isolatedRoute != null) {
      return routeId === isolatedRoute ? 1.0 : 0.2;
    }
    return 1.0;
  };

  const visibleRouteSequences = useMemo(() => {
    if (!routeSequenceByRoute) return [];
    return Object.values(routeSequenceByRoute).filter(seq =>
      !visibleRoutes || visibleRoutes.has(seq.routeId)
    );
  }, [routeSequenceByRoute, visibleRoutes]);

  return (
    <MapContainer center={center} zoom={12} className="w-full h-[600px] rounded border" scrollWheelZoom={true}>
      <TileLayer
        attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
        url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
      />
      {displayPolylines.filter(pl => pl.positions.length > 1).map((pl, i) => (
        <Fragment key={`pl-${pl.routeId}`}>
          <Polyline
            key={`pl-${i}`}
            positions={pl.positions}
            pathOptions={{ color: pl.color, weight: mode === 'vial' ? 2.5 : 3, opacity: pl.opacity }}
          >
            <Tooltip sticky direction="top">{pl.name}</Tooltip>
          </Polyline>
          <DirectionArrows
            key={`arrows-${i}`}
            positions={pl.positions}
            color={pl.color}
            visible={true}
            opacity={isolatedRoute != null
              ? (pl.routeId === isolatedRoute ? 1.0 : 0.2)
              : (mode === 'vial' ? 0.85 : 0.7)}
          />
        </Fragment>
      ))}
      {warehousePos && (
        <Marker position={warehousePos} icon={warehouseIcon}>
          <Tooltip permanent direction="top" offset={[0, -14]}>
            Bodega
          </Tooltip>
          <Popup>
            <div className="text-sm">
              <strong>Bodega Central</strong><br />
              Lat: {settings?.warehouse_lat}<br />
              Lng: {settings?.warehouse_lng}
            </div>
          </Popup>
        </Marker>
      )}
      {visibleRouteSequences.map(seq => {
        const routeOpacity = getRouteOpacity(seq.routeId);
        const lastStop = seq.lastDeliveryId ? seq.deliveryStops.find(s => s.deliveryId === seq.lastDeliveryId) : undefined;
        return (
          <Fragment key={`seq-${seq.routeId}`}>
            {seq.deliveryStops.map(stop => {
              const icon = createNumberedIcon(seq.color, stop.sequenceOrder);
              const delivery = stop.delivery;
              return (
                <Marker
                  key={`stop-${seq.routeId}-${stop.deliveryId ?? 'last'}`}
                  position={stop.position}
                  icon={icon}
                  opacity={routeOpacity}
                  eventHandlers={{
                    add: (e) => {
                      const markerEl = e.target.getElement();
                      if (markerEl) {
                        markerEl.style.filter = `brightness(${routeOpacity < 0.3 ? 0.5 : 1})`;
                      }
                    },
                  }}
                >
                  <Popup>
                    <div className="text-sm min-w-[200px]">
                      <div className="flex items-center justify-between mb-1">
                        <strong className="text-xs text-gray-500 uppercase">Entrega {stop.sequenceOrder} de {seq.deliveryStops.length}</strong>
                        <span className="text-xs font-mono bg-gray-100 px-1.5 py-0.5 rounded">{mode === 'vial' ? 'Vial' : 'Geodésico'}</span>
                      </div>
                      {delivery ? (
                        <>
                          <div className="font-medium mb-1">{delivery.recipient_name}</div>
                          <div className="text-xs text-gray-600 mb-1">{delivery.delivery_address}</div>
                          <div className="text-xs text-gray-500">{delivery.tracking_number}</div>
                          <div className="text-xs text-gray-500 mt-1">{delivery.district}, {delivery.city}</div>
                          <div className="text-xs text-gray-500 mt-1">
                            Distancia acumulada: {stop.distanceFromStart.toFixed(2)} km
                          </div>
                        </>
                      ) : (
                        <>
                          <div className="text-xs text-gray-500">Entrega #{stop.deliveryId ?? '?'}</div>
                          <div className="text-xs text-gray-500 mt-1">
                            Distancia acumulada: {stop.distanceFromStart.toFixed(2)} km
                          </div>
                        </>
                      )}
                    </div>
                  </Popup>
                </Marker>
              );
            })}
            {lastStop && (
              <Marker
                key={`last-${seq.routeId}`}
                position={lastStop.position}
                icon={createLastDeliveryIcon(seq.color)}
                opacity={routeOpacity}
              >
                <Tooltip permanent direction="top" offset={[0, -14]}>
                  Última entrega
                </Tooltip>
              </Marker>
            )}
          </Fragment>
        );
      })}
      {packages.map((pkg) => {
        const color = getRouteColor?.(pkg) || defaultColor;
        const seq = getSequence?.(pkg);
        const icon = pkg.assigned ? createColoredIcon(color, seq ?? undefined) : DefaultIcon;
        return (
          <Marker
            key={pkg.id}
            position={[pkg.latitude, pkg.longitude]}
            icon={icon}
          >
            <Popup>
              <div className="text-sm">
                <strong>{pkg.tracking_number}</strong><br />
                {pkg.recipient_name}<br />
                {pkg.delivery_address}<br />
                <span className={pkg.assigned ? 'text-blue-600' : 'text-gray-500'}>
                  {pkg.assigned ? 'Asignado' : 'Pendiente'}
                </span>
              </div>
            </Popup>
          </Marker>
        );
      })}
    </MapContainer>
  );
}
