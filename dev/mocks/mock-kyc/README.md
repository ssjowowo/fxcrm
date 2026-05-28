# mock-kyc

Stub KYC provider for local development. Replaced by a real KYC integration
(Sumsub or Onfido) in M2.3.

## Contract endpoints (planned, fill per M2.3)

| Method | Path | Purpose |
| ------ | ---- | ------- |
| POST   | `/applicants`                     | Create an applicant |
| GET    | `/applicants/{id}`                | Get applicant state |
| POST   | `/applicants/{id}/documents`     | Upload identity / proof of address |
| POST   | `/checks`                         | Run a check |
| GET    | `/checks/{id}`                    | Get check status |
| POST   | `/webhooks/test`                  | Send a test webhook to the CRM |
