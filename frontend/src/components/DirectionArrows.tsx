'use client';

import { useEffect, useMemo, useState } from 'react';
import { Marker, useMap } from 'react-leaflet';
import L from 'leaflet';
import { generateDirectionArrows, getArrowIntervalByZoom, DirectionArrowData } from '@/lib/mapMarkers';

interface DirectionArrowsProps {
  positions: [number, number][];
  color: string;
  visible: boolean;
  opacity?: number;
}

export default function DirectionArrows({ positions, color, visible, opacity = 1 }: DirectionArrowsProps) {
  const map = useMap();
  const [zoom, setZoom] = useState(() => map.getZoom());
  const [bounds, setBounds] = useState(() => map.getBounds());

  useEffect(() => {
    const onZoomEnd = () => setZoom(map.getZoom());
    const onMoveEnd = () => setBounds(map.getBounds());
    map.on('zoomend', onZoomEnd);
    map.on('moveend', onMoveEnd);
    return () => {
      map.off('zoomend', onZoomEnd);
      map.off('moveend', onMoveEnd);
    };
  }, [map]);

  const allArrows: DirectionArrowData[] = useMemo(() => {
    if (!visible || positions.length < 2) return [];
    return generateDirectionArrows(positions, getArrowIntervalByZoom(zoom));
  }, [positions, zoom, visible, color]);

  const arrows: DirectionArrowData[] = useMemo(() => {
    const viewport = bounds.pad(0.25);
    return allArrows.filter(a => viewport.contains(a.position));
  }, [allArrows, bounds]);

  const safeOpacity = Math.min(Math.max(opacity, 0), 1);

  if (!visible) return null;

  return (
    <>
      {arrows.map((arrow, i) => (
        <Marker
          key={`arrow-${i}`}
          position={arrow.position}
          icon={L.divIcon({
            className: 'direction-arrow-marker',
            html: `<div style="opacity:${safeOpacity};transform:rotate(${arrow.rotation}deg);width:0;height:0;border-left:6px solid transparent;border-right:6px solid transparent;border-bottom:10px solid ${color};"></div>`,
            iconSize: [12, 10],
            iconAnchor: [6, 5],
          })}
        />
      ))}
    </>
  );
}
