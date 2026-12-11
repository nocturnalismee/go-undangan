# Continuous integration

The GitHub Actions workflow at `.github/workflows/ci.yml` runs for pushes to `main` and pull requests. It installs the rewrite subproject dependencies and runs:

- Composer dependency audit and npm production dependency audit.
- Vite Plus checks, TypeScript checks, PHPStan, Pint, and the Laravel PHPUnit suite through `composer ci:check`.
- Theme manifest and path validation through `scripts/validate-themes.php`.
- A production Vite build, uploaded as a seven-day `rewrite-public-build` artifact.
- GitHub Dependency Review on pull requests.

The current rewrite has no built-in theme manifests yet. The validator reports this state and becomes strict as soon as directories appear under `rewrite/resources/themes/`. Each theme must provide `theme.json`, `license.json`, a unique lowercase kebab-case key matching its directory, a positive version, a preview, and existing relative asset paths contained inside that theme directory. The full manifest schema will be finalized with `INV-04`.
