SAFEROUTE — ON-DEMAND EMERGENCY FACILITIES

Behaviour:
- Route calculation does not automatically query or display emergency facility markers.
- Hospital, Police station and Fire station checkboxes are unchecked initially.
- After a route is selected, the user chooses a facility category. Only that category is requested from OpenStreetMap.
- Multiple categories can be selected; each checkbox starts a category-specific request.
- The Search selected facilities button refreshes only the currently checked categories.
- Category-specific results are cached in the browser for 24 hours.
- Loaded categories are merged, so loading hospitals does not erase previously loaded police/fire records.
- Markers/list are filtered to within 5 km of the selected route and retain Google Maps directions links.
- Route evidence cards recalculate when facility data arrives. The emergency coverage label clarifies that it reflects the currently loaded categories, not all facilities if the user has selected only one type.

Limitations:
- First request for a category needs an available public Overpass mirror. Public services can rate-limit or be unavailable.
- No percentage is shown before data has loaded. An unavailable result is not interpreted as zero facilities.
- OpenStreetMap is community mapped and may be incomplete or outdated.
- No SQL import is needed.
