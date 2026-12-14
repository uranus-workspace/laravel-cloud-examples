# first-deploy

The same starter app in three languages, as the Laravel CLI creates them, deployed on Laravel Cloud with each folder as the application's root directory.

| Folder | Created with | Cloud start command |
| --- | --- | --- |
| `php` | `laravel new php --php --react` | none, Cloud runs PHP |
| `rust` | `laravel new rust --rust` | `/var/www/bin/first-deploy` |
| `go` | `laravel new go --go` | `./app` |

The PHP app uses the React starter kit, which requires Laravel 12. Laravel 12 fails on PHP 8.6, the default for new Cloud environments, so set the environment to PHP 8.5 or upgrade to Laravel 13.

`.github/workflows/first-deploy.yml` tests all three on every pull request and, on main, deploys each one through its Cloud deploy hook once the tests pass.
