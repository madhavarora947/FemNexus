FACILITY DISPLAY FIX

- Selecting a facility checkbox starts a search for that category.
- Selecting more than one category queues all searches; the queue worker now drains every pending category without dropping later selections.
- Results are added to the map/list immediately after each category finishes. The user does not have to wait for every selected category before seeing the first successful results.
- The main Search selected facilities button refreshes all checked categories.
- Facilities are filtered to 5 km from the currently selected route.
- Map markers show facility name/type and a Google Maps directions link.
- The facility list also contains Google Maps directions links.
- No database changes or SQL import are needed.

Install by backing up the current SafeRoute folder, extracting this ZIP over the project folder, keeping the existing database, then hard-refreshing the browser (Ctrl+F5).

This fix addresses dropped queued category searches and delayed display. Live data availability still depends on the public OpenStreetMap Overpass service.
