# Health indicators and the modules endpoint

These need `nwidart/laravel-actuator` (`composer show nwidart/laravel-actuator`).

## Module health indicators

```bash
php artisan module:make-health-indicator PaymentsHealthIndicator Billing
```

This writes `Modules/Billing/app/Health/PaymentsHealthIndicator.php` and prints the line to add to the module's service provider:

```php
protected array $healthIndicators = [
    'payments' => \Modules\Billing\Health\PaymentsHealthIndicator::class,
];
```

- The component is named `module:{lowercase module}:{key}`, here `module:billing:payments`.
- A value is a class name, or `[class, [constructor arguments]]`.
- The package also registers a `modules` indicator, which reports DOWN when an enabled module is missing on disk.
- `modules.actuator.enabled` set to `false` turns off the `modules` indicator and every module indicator. It does not affect the endpoint.
- With a cached config, run `php artisan config:cache` again after changing `$healthIndicators`.

## The modules endpoint (actuator 1.1.0+)

The endpoint is read-only and not exposed by default:

```bash
php artisan vendor:publish --tag=actuator-config
```

Then add `modules` to `actuator.exposure.include` in `config/actuator.php`.

- `GET /actuator/modules` returns the package version and every module: `name`, `enabled`, `version`, `description`, `priority`, `providers`.
- `GET /actuator/modules/{name}` returns one module. The name is case-insensitive.
- Outside local development, protect it with `actuator.modules.middleware`.

With actuator 1.5+, tasks that a module schedules carry a `module` tag on the `scheduledtasks` endpoint.
