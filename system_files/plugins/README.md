# Installed plugins

This folder holds plugins installed by the `ozi` CLI. Plugins are **not**
maintained inside the application; they come from:

```
https://github.com/datruth14/oziDependencies.git
```

Specifically, the `dependencies/plugins/<name>/` folder on the `main` branch.

## Install / remove / browse

```bash
php ozi plugin list
php ozi plugin search <query>
php ozi plugin <name> install
php ozi plugin <name> remove
```

Installing copies the plugin folder here and adds a `require` line for its
`index.php` to `system_config.php`. Removing deletes both.

Do not hand-edit these files: `php ozi audit` verifies the SHA-256 fingerprint
recorded in `system_files/deps.sha256.json`.

The source repository, branch and paths are defined in `ozi_deps_source()` in
`system_files/libraries/ozi_comands/functions.php`.
