import L, { divIcon } from 'leaflet';

export interface DirectionArrowData {
  position: [number, number];
  rotation: number;
}

export function getArrowIntervalByZoom(zoom: number): number {
  const metersPerPixel = 131000 / Math.pow(2, zoom);
  return Math.max(250, Math.round(metersPerPixel * 120));
}

function toRad(v: number): number {
  return v * Math.PI / 180;
}

function toDeg(v: number): number {
  return v * 180 / Math.PI;
}

export function latLngDistance(lat1: number, lng1: number, lat2: number, lng2: number): number {
  const R = 6371000;
  const phi1 = toRad(lat1);
  const phi2 = toRad(lat2);
  const dPhi = toRad(lat2 - lat1);
  const dLambda = toRad(lng2 - lng1);
  const a = Math.sin(dPhi / 2) ** 2 + Math.cos(phi1) * Math.cos(phi2) * Math.sin(dLambda / 2) ** 2;
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
  return R * c;
}

export function latLngBearing(lat1: number, lng1: number, lat2: number, lng2: number): number {
  const phi1 = toRad(lat1);
  const phi2 = toRad(lat2);
  const dLambda = toRad(lng2 - lng1);
  const y = Math.sin(dLambda) * Math.cos(phi2);
  const x = Math.cos(phi1) * Math.sin(phi2) - Math.sin(phi1) * Math.cos(phi2) * Math.cos(dLambda);
  return (toDeg(Math.atan2(y, x)) + 360) % 360;
}

export function generateDirectionArrows(
  positions: [number, number][],
  intervalMeters: number,
): DirectionArrowData[] {
  if (positions.length < 2) return [];

  const arrows: DirectionArrowData[] = [];
  let accumulated = 0;
  let nextArrowAt = intervalMeters;

  for (let i = 0; i < positions.length - 1; i++) {
    const [lat1, lng1] = positions[i];
    const [lat2, lng2] = positions[i + 1];
    const segLen = latLngDistance(lat1, lng1, lat2, lng2);

    while (accumulated + segLen >= nextArrowAt && segLen > 0) {
      const fraction = (nextArrowAt - accumulated) / segLen;
      const lat = Number(lat1) + (Number(lat2) - Number(lat1)) * fraction;
      const lng = Number(lng1) + (Number(lng2) - Number(lng1)) * fraction;
      arrows.push({
        position: [lat, lng],
        rotation: latLngBearing(lat1, lng1, lat2, lng2),
      });
      nextArrowAt += intervalMeters;
    }

    accumulated += segLen;
  }

  return arrows;
}

export const warehouseIcon = divIcon({
  className: 'warehouse-marker',
  html: `<div style="background:#2563eb;width:24px;height:24px;border-radius:4px;border:2px solid white;box-shadow:0 2px 6px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;color:white;font-size:14px;font-weight:bold;">B</div>`,
  iconSize: [24, 24],
  iconAnchor: [12, 12],
  popupAnchor: [0, -14],
});

export function createNumberedIcon(color: string, number: number): L.DivIcon {
  return divIcon({
    className: 'numbered-marker',
    html: `<div style="background:${color};width:24px;height:24px;border-radius:50%;border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,0.3);display:flex;align-items:center;justify-content:center;color:white;font-size:10px;font-weight:bold;">${number}</div>`,
    iconSize: [24, 24],
    iconAnchor: [12, 12],
    popupAnchor: [0, -14],
    tooltipAnchor: [0, -14],
  });
}

export function createColoredIcon(color: string, sequence?: number): L.DivIcon {
  const label = sequence !== undefined ? `<span style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);color:white;font-size:10px;font-weight:bold;text-shadow:0 0 2px rgba(0,0,0,0.8);">${sequence}</span>` : '';
  return divIcon({
    className: 'custom-marker',
    html: `<div style="background:${color};width:20px;height:20px;border-radius:50%;border:2px solid white;box-shadow:0 1px 3px rgba(0,0,0,0.3);position:relative;">${label}</div>`,
    iconSize: [20, 20],
    iconAnchor: [10, 10],
    popupAnchor: [0, -12],
  });
}

export function createLastDeliveryIcon(color: string): L.DivIcon {
  return L.divIcon({
    className: 'last-delivery-marker',
    html: `<div style="background:#ef4444;width:22px;height:22px;border-radius:50%;border:2px solid ${color};box-shadow:0 1px 3px rgba(0,0,0,0.4);display:flex;align-items:center;justify-content:center;color:white;font-size:12px;font-weight:bold;">!</div>`,
    iconSize: [22, 22],
    iconAnchor: [11, 11],
    popupAnchor: [0, -14],
    tooltipAnchor: [0, -14],
  });
}

export function createArrowIcon(color: string) {
  return divIcon({
    className: 'direction-arrow-marker',
    html: `<div style="width:0;height:0;border-left:5px solid transparent;border-right:5px solid transparent;border-bottom:9px solid ${color};filter:drop-shadow(0 1px 1px rgba(0,0,0,0.4));"></div>`,
    iconSize: [10, 9],
    iconAnchor: [5, 5],
    popupAnchor: [0, -5],
  });
}


