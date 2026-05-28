variable "environment" {
  description = "Environment name (staging, production)"
  type        = string
}

variable "container_roles" {
  description = "Container roles to create per-app alert policies for"
  type        = list(string)
  default = [
    "web",
    "webhooks",
    "scheduler",
    "worker-default",
    "worker-notifications",
    "worker-analytics",
    "worker-trading",
    "worker-commissions",
    "worker-marketing",
    "worker-heavy",
    "worker-webhooks",
  ]
}
