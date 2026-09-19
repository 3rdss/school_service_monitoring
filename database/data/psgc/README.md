# PSGC runtime snapshot

- Authority: Philippine Statistics Authority (PSA)
- Dataset: Philippine Standard Geographic Code, Second Quarter 2026
- Effective date: 30 June 2026
- Official publication: https://psa.gov.ph/classification/psgc/
- Official workbook: https://psa.gov.ph/system/files/scd/PSGC-2Q-2026-Publication-Datafile.xlsx
- Source workbook SHA-256: `31892bc2bdde3ea0682562d9412b5bab4d45a0be5e5a5b4f6c9d7714b94bca5d`

`psgc-2026-q2.csv` is the normalized runtime seed derived locally from the official workbook. It retains official 10-digit codes, names, geographic levels, parent codes, and city classes. The two official grouping rows without a geographic level (`City of Isabela (Not a Province)` and `Special Geographic Area`) are not selectable records; their actual child localities are attached to their official Region for the application cascade. Manila sub-municipalities remain internal hierarchy records so their Barangays resolve under City of Manila.

Expected imported counts: 18 regions, 82 provinces, 149 cities, 1,493 municipalities, 14 sub-municipalities, and 42,010 barangays (43,766 selectable/hierarchy records total).
