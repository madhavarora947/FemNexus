SafeRoute Chandigarh Crime Dataset (2018-19 to 2023-24)

Source: User-provided Chandigarh Statistical Abstract / Police Crimes PDFs.
Tables: Table 24.3 in stat21-polcrm.pdf and corresponding Incidents of Crimes tables
(Table 23.3) in later reports. Repeated years across reports were cross-checked and
included only once.

Geographic level: Chandigarh city / UT aggregate. No sector-level or police-station-level
crime locations are supplied by this table.

Files:
- SafeRoute_Chandigarh_Crime_By_Category_2018_2024.csv: long/tidy dataset (72 rows).
- SafeRoute_Chandigarh_Annual_Crime_Totals_2018_2024.csv: published annual totals and
  reconciliation checks.
- SafeRoute_Chandigarh_Crime_Consolidated_2018_2024.xlsx: workbook with long, total,
  and wide-format sheets.

Missing/dash handling:
A dash printed in the source is retained in cases_as_published and represented as blank
in cases_numeric. It is NOT silently converted to zero. This preserves source notation.
Published totals are retained separately. The sum of numeric category values reconciles
with the published total in all six years.

Important ML limitation:
These are six annual aggregate observations, not incident-level records. They are suitable
for descriptive historical analysis, not meaningful supervised ML training or route-level
crime-risk prediction by themselves.
