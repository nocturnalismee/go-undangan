# Legacy error and performance baseline

## Evidence available

- No production error log, request/access log, APM export, uptime report, or performance measurement was provided in this checkout/session.
- The repository has no tracked `*.log`, `logs/`, or `storage/logs/` artifacts. Runtime logs are not treated as source-controlled evidence.
- CI reports cover the rewrite repository and do not represent legacy production behavior or traffic.

## Baseline decision

No reliable legacy production error rate, latency/throughput baseline, or traffic profile can be recorded from the available evidence. The baseline collection task is satisfied as “not available”; do not treat an empty repository log directory as zero errors or zero traffic.

If deployment logs or an APM export become available, record a bounded time window, request volume, status/error rates, and latency percentiles before comparing rewrite staging. Do not include personal data or credentials in the report.
