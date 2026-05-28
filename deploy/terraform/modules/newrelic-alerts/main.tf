terraform {
  required_providers {
    newrelic = {
      source  = "newrelic/newrelic"
      version = "~> 3.0"
    }
  }
}

# Stub for New Relic alert policy. Concrete conditions land in M12 (Operational
# maturity); this module exists in M0 to verify the deployment plumbing.

resource "newrelic_alert_policy" "forex_crm" {
  name                = "Forex CRM / ${var.environment}"
  incident_preference = "PER_POLICY"
}

# Example placeholder condition (commented out until real metrics are wired in M12):
#
# resource "newrelic_nrql_alert_condition" "high_error_rate" {
#   policy_id   = newrelic_alert_policy.forex_crm.id
#   type        = "static"
#   name        = "High error rate / web"
#   enabled     = true
#   nrql {
#     query = "SELECT percentage(count(*), WHERE error IS TRUE) FROM Transaction WHERE appName LIKE 'Forex CRM / web%'"
#   }
#   critical {
#     operator  = "above"
#     threshold = 5
#     threshold_duration = 300
#   }
# }

output "policy_id" {
  value = newrelic_alert_policy.forex_crm.id
}
