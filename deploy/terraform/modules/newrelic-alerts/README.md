# newrelic-alerts Terraform module

Stub module wiring New Relic alert policies for the Forex CRM. M0 only
declares an empty policy per environment to verify the deployment plumbing.

Concrete alert conditions (error-rate thresholds, latency SLOs, queue-depth
alarms) are added in **M12 — Operational maturity**.

## Usage

```hcl
module "newrelic_alerts" {
  source      = "./modules/newrelic-alerts"
  environment = "staging"
}
```

## Inputs

| Name | Type | Description |
| ---- | ---- | ----------- |
| `environment` | `string` | Environment name (staging, production) |
| `container_roles` | `list(string)` | Container roles for per-app policies |

## Outputs

| Name | Description |
| ---- | ----------- |
| `policy_id` | Created alert policy ID |
