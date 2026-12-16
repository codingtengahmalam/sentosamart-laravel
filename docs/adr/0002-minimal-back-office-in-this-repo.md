# Build a minimal back office in this repo

The PRD treats the back office (regions, stores, product catalog, admin-managed users) as an existing system. No such system exists: this repo started as a bare Laravel starter kit. We build only what monitoring needs here: admin CRUD for regions and stores, admin-created users with a role (and an assigned region or store for regional and store managers), and a product catalog filled by a seeder with no CRUD screen. Public registration is turned off, and the password-reset flow doubles as the "set your password" invite. We did not integrate with a separate back office because there is none to integrate with. This follows the same decision in the sibling Next.js implementation (sentosamart-next).

## Consequences

Stores cannot move between regions. A store's region can be corrected only while the store is not connected yet; after its first successful pull the region is locked. If moving is ever needed, past sales would have to be regrouped by the store's current region.
