# mock-mt4

Stub MT4 trading-platform server for local development. Replaced by a real MT4
integration in M7.

## Contract endpoints (planned, fill per M7.3)

| Method | Path | Purpose |
| ------ | ---- | ------- |
| POST   | `/login`                          | Create a session token |
| POST   | `/accounts`                       | Create a trading account |
| GET    | `/accounts/{login}`               | Get account state |
| POST   | `/accounts/{login}/deposit`       | Credit funds |
| POST   | `/accounts/{login}/withdraw`      | Debit funds |
| GET    | `/accounts/{login}/positions`    | List open positions |
| GET    | `/accounts/{login}/trades`       | List historical trades |

## Running locally

This directory is mounted into the `mock-mt4` Sail service (see `compose.yaml`).
Drop static JSON fixtures into `responses/` and route via `index.php` (M7.3
work — M0 only scaffolds the directory).
