Open `/remote/` with the configured access role (`ROLE_ADMIN` unless the app says otherwise). Each row shows a remote declared through `symfony-remote` — a configured php-api client or any service implementing `RemoteInterface` — and checks it as soon as the page is displayed; "Test" checks it again.

The states follow `symfony-remote`: `up`, `down` with the reason given by the remote, `unconfigured` with the settings that are missing. The screen checks live, stores nothing and tells nobody: a remote found down by being looked at opens no incident. What reports a remote's state is the registry's own check — `remote:status`, a scheduled one.

The page joins a menu group of its own, `remote` (`RemoteController::MENU_GROUP`), which the other screens of the remotes join after it — `symfony-remote-traffic-ds`'s. An application draws the group where it wants it:

```twig
{{ menu_items('remote') }}
```

The check is also reachable on its own, for another screen or a script holding that role:

```
GET /_api/remote/check/{key}
→ {"type": "success", "data": {"key", "label", "state", "message", "latency", "checkedAt"}}
```

An unknown key answers an error envelope.
