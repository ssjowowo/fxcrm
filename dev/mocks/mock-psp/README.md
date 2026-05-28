# mock-psp

Stub Payment Service Provider for local development. Replaced by a real PSP
integration in M3.2.

## Contract endpoints (planned, fill per M3.2)

| Method | Path | Purpose |
| ------ | ---- | ------- |
| POST   | `/customers`                      | Create a customer record |
| POST   | `/payment-intents`                | Create a deposit intent |
| GET    | `/payment-intents/{id}`           | Get intent state |
| POST   | `/payouts`                        | Initiate a withdrawal |
| POST   | `/refunds`                        | Refund a deposit |
| POST   | `/webhooks/test`                  | Send a test webhook to the CRM |
