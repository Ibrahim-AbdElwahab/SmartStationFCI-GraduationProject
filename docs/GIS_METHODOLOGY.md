# GIS candidate-site analysis (Zagazig, Sharqia)

> ✍️ **للفريق:** هذا الملف يوثّق ما هو موجود فعلًا في البيانات والكود. الأجزاء المعلّمة بـ `TODO` تحتاج أن تكتبوها أنتم
> من تحليلكم في QGIS/ArcGIS (الأوزان، الطبقات، المصادر) — اللجنة غالبًا ستسأل عنها.

## 1. Output of the analysis
File: `database/data/zagazig_candidate_stations_final.geojson` — **11 candidate sites** (5 CNG, 4 EV, 2 Hybrid),
each with:

| Field | Meaning |
|---|---|
| `fid` | source feature id |
| `site_name`, `corridor` | location name and the road corridor it serves |
| `station_type` | recommended type: `EV`, `CNG` or `Hybrid` |
| `final_score` | final AHP suitability score (**0–5 scale**; stored in `ahp_suitability_score`) |
| `solar_score` | solar-suitability criterion score (stored in `solar_irradiance`) |
| `land_score` | land-suitability criterion score (stored in `land_score`) |
| `latitude`, `longitude` | WGS84 (EPSG:4326) |

Existing stations used as the baseline for the coverage comparison: `database/data/stations.geojson`
(7 CNG stations in Zagazig).

## 2. How the data is used by the system
1. `php artisan gis:import-candidates` loads the sites into PostGIS (`geography(Point, 4326)`), and assigns
   `coverage_gap_rank` = rank by `final_score` (1 = best).
2. `GET /api/v1/investor/candidate-sites` returns them as GeoJSON and adds, for every site, the **nearest verified station**
   and its great-circle distance (Haversine, km) — this is the “coverage gap” indicator shown to the investor.
3. `GET /api/v1/gis-sites` and `/analytics/summary` expose filtering by type / minimum score and aggregate counts.

## 3. TODO — complete from your analysis
- [ ] Criteria and layers used (e.g. land use, distance to main roads, solar radiation raster, distance to existing stations, population density) and the data **source + date** of each layer.
- [ ] AHP pairwise-comparison matrix, the resulting **weights**, and the **consistency ratio (CR < 0.1)**.
- [ ] How each criterion was reclassified to the 1–5 scale.
- [ ] How the 11 sites were selected (threshold, minimum spacing, exclusion zones).
- [ ] Software/tools (QGIS/ArcGIS version) and a screenshot of the final suitability map.
- [ ] Limitations (data resolution, assumptions, no real traffic counts).
