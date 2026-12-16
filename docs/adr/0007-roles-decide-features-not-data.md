# Roles decide features, not which data a user sees

The PRD (area E1) and sentosamart-next limit each user to a location scope: a store manager sees only their store and a regional manager only their region. We dropped that. Every role sees every store, region, report and export. A role decides only which features someone can use (managing users, stores and scheduled reports, the control page) and which alerts they receive. A refused feature returns 403 and the "Akses ditolak" page.

Regional and store managers still have an assigned region or store. It routes stockout and sales-drop alerts to the right regional managers and picks what their dashboards show first, but it never hides other stores.

## Consequences

- PRD stories 19–20, the PRD's access test ("no user sees data outside their location") and the regional manager and store manager views (design screens 12–13) are out of scope.
- Reads, reports and exports take no acting-user filter. Adding location filtering back later means adding it to every read, report and export query.
- Scheduled report recipients can be any active user.
