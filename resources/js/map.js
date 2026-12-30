// Loaded only on pages with a map: MapLibre GL with vector tiles (OpenFreeMap
// by default), like gisela and sturis. The position of the place is looked up
// when the offer is saved, see App\Support\Geocoder.
import maplibregl from 'maplibre-gl';
import 'maplibre-gl/dist/maplibre-gl.css';

/**
 * @param {HTMLElement} container
 * @param {{language: ?string, locale: ?Object<string, string>, style: string, marker: [number, number], zoom: number}} options
 */
export function createMap(container, options) {
    const map = new maplibregl.Map({
        container,
        style: options.style,
        center: options.marker,
        zoom: options.zoom,
        // a page scrolls past the map instead of zooming it, unless with Ctrl
        cooperativeGestures: true,
        // the attribution as an (i) button, the map is small
        attributionControl: { compact: true },
        // labels of the controls in the language of the page
        locale: options.locale ?? {},
    });
    map.addControl(new maplibregl.NavigationControl({ showCompass: false }));
    // MapLibre shows the compact attribution expanded at first: only the (i) button
    map.once('load', () => {
        container.querySelector('.maplibregl-compact-show')?.classList.remove('maplibregl-compact-show');

        // names in the language of the page where OpenStreetMap knows them
        if (options.language) {
            for (const layer of map.getStyle().layers) {
                if (layer.type === 'symbol' && map.getLayoutProperty(layer.id, 'text-field')) {
                    map.setLayoutProperty(layer.id, 'text-field', ['coalesce', ['get', `name:${options.language}`], ['get', 'name']]);
                }
            }
        }
    });

    const color = getComputedStyle(document.documentElement).getPropertyValue('--color-accent').trim() || '#0069a8';
    new maplibregl.Marker({ color }).setLngLat(options.marker).addTo(map);

    return map;
}
