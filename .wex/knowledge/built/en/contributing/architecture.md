## Architecture

Two controllers and one page, on top of `php-remote`'s `RemoteRegistry`, as `symfony-remote` wires it.

src/Controller/Pages/RemoteController.php extends `symfony-loader`'s `AbstractPagesController` and renders `index` with `RemoteRegistry::all()` — labels and keys only, no check, so the page never waits on a remote. It carries `#[MenuItem]` for the group `remote`, first of it.

src/Api/Controller/RemoteController.php extends `symfony-api`'s `AbstractApiController`. `check/{key}` runs the remote's own check through `RemoteStatus::measure()` — timed, and turned into `Down` when it throws, as the registry does — and answers the standard envelope, the data being `RemoteStatus::toArray()` plus the key and label: the same shape `remote:status --format=json` prints. It does not go through `RemoteRegistry::check()`, which reports what it finds: a page opened would open and close incidents by being looked at.

assets/pages/remote/index.html.twig renders the table and, once, a `<template>` per state holding the design system's `marker()` for it (`checking` → running, `up` → success, `down` → error, `unconfigured` → warning). assets/pages/remote/index.ts checks every row on `pageReady()` and again on "Test": it resolves `api_remote_check` through `RoutingService`, unwraps the envelope with `js-api-entity`'s `unwrapApiEnvelope()`, and clones the marker template of the state into the row. A failure of the endpoint itself (session expired, server down) is shown on the row as `down` with its message.

Both controllers carry `#[IsGranted(RemoteAccessVoter::ATTRIBUTE)]`. src/Security/RemoteAccessVoter.php answers that attribute with the role set in `wexample_symfony_remote_ds.access_role` (`ROLE_ADMIN` by default), so each app decides who may run checks without the controllers knowing a role.

Tests: tests/Unit/Api/Controller/RemoteControllerTest.php calls the endpoint action with a registry of fixed remotes. Rendering the page needs the design system's full front stack; it is checked in the showcase through `symfony-remote-demo`.
