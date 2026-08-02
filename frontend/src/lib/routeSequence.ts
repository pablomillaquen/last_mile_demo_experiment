import { RouteStop, DeliveriesMap, RouteMode } from '@/lib/api';

export function buildRouteSequence(
  routeLegs: import('@/lib/api').RouteLeg[] | undefined,
  routeColorById: Record<number, string>,
  routeNameById: Record<number, string>,
  deliveries?: DeliveriesMap,
): { routeSequenceByRoute: Record<number, import('@/lib/api').RouteSequenceData>; warehousePos: [number, number] | null } {
  if (!routeLegs || routeLegs.length === 0) {
    return { routeSequenceByRoute: {}, warehousePos: null };
  }

  const grouped = new Map<number, import('@/lib/api').RouteLeg[]>();
  routeLegs.forEach((leg) => {
    const existing = grouped.get(leg.route_id) || [];
    existing.push(leg);
    grouped.set(leg.route_id, existing);
  });

  const result: Record<number, import('@/lib/api').RouteSequenceData> = {};
  let warehousePos: [number, number] | null = null;

  grouped.forEach((legs, routeId) => {
    const color = routeColorById[routeId] || '#6b7280';
    const name = routeNameById[routeId] || `Route ${routeId}`;
    const legMode: RouteMode = (legs[0]?.mode as RouteMode) || 'geodesic';

    const startPoint: [number, number] = [legs[0].from_lat, legs[0].from_lng];
    if (!warehousePos) warehousePos = startPoint;

    const stops: RouteStop[] = [];

    stops.push({
      sequenceOrder: 0,
      deliveryId: null,
      position: startPoint,
      distanceFromStart: 0,
      distanceToNext: legs[0]?.distance_km ?? 0,
      durationToNext: legs[0]?.duration_min ?? null,
      delivery: null,
    });

    let accumulatedDistance = 0;
    for (let i = 0; i < legs.length - 1; i++) {
      accumulatedDistance += legs[i].distance_km;
      const deliveryId = legs[i].to_delivery_id;

      stops.push({
        sequenceOrder: i + 1,
        deliveryId: deliveryId ?? null,
        position: [legs[i].to_lat, legs[i].to_lng],
        distanceFromStart: accumulatedDistance,
        distanceToNext: legs[i + 1]?.distance_km ?? 0,
        durationToNext: legs[i + 1]?.duration_min ?? null,
        delivery: deliveryId && deliveries ? (deliveries[deliveryId] ?? null) : null,
      });
    }

    const lastStop = stops[stops.length - 1];
    const totalDistance = legs.reduce((sum, l) => sum + l.distance_km, 0);
    const totalDuration = legs.reduce((sum, l) => sum + (l.duration_min ?? 0), 0);

    result[routeId] = {
      routeId,
      routeName: name,
      color,
      mode: legMode,
      stops,
      deliveryStops: stops.slice(1),
      startPoint,
      endPoint: lastStop?.position ?? startPoint,
      totalDistance,
      totalDuration,
      lastDeliveryId: lastStop?.deliveryId ?? null,
    };
  });

  return { routeSequenceByRoute: result, warehousePos };
}
