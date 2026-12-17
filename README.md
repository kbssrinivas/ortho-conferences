# Orthopaedic conferences - Indian and International

Data behind **https://conferences.orthoyantra.com**, a 2027 calendar of IOA state chapter conferences, national and zonal meetings, and major orthopaedic courses in India (including ATLS India provider courses).

Compiled by Dr Srinivas B S Kambhampati. Reviewed and updated monthly.

## Files

- `data.json`: the conference and course data. The website loads this file each time it is opened, so updating it here updates the live page.
- `index.html`: a copy of the webpage, kept here for reference and backup. The live page itself is hosted on the website's own server.

## data.json fields

- `lastUpdated`, `nextReview`: dates shown at the top of the page.
- `atlsCount`: number of ATLS provider courses listed.
- `events`: one entry per conference or course.
  - `g`: group (`state`, `national` or `course`).
  - `region`, `name`, `url`, `org`, `orgUrl`, `dates`, `venue`, `deadline`, `note`.
  - `start`: the first day, as YYYY-MM-DD.
  - `dl`: the abstract deadline, as YYYY-MM-DD, where known.
  - `status`: `ok` confirmed, `tent` tentative, `tbc` to be confirmed, `tba` to be announced.
- `world`: national orthopaedic association congresses outside India, one entry per association. `group` is the continent and `region` the country; the other fields are as in `events`.
- `speciality`: international speciality society meetings. `group` is the speciality and `region` the society's scope.
- `atls`: ATLS courses grouped by month, as `[month, ["dates: centre", ...]]`.

Dates and venues change and there may be mistakes. Always confirm on the official conference website before registering or booking travel.

## Copyright

© 2026 Dr Srinivas B S Kambhampati. All rights reserved. The page design and compilation may not be republished without permission; please link to https://conferences.orthoyantra.com instead. See `COPYRIGHT`.

For permission or corrections, email orthoyantra@gmail.com.
