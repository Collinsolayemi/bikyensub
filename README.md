# Bikyensub VTU Platform

Built using the **ADILDATA** VTU backend structure and dashboard UI approach.

## Included
- **Dashboard UI:** `dashboard/index.php`, `dashboard/assets/bikyensub-theme.css`, and ADILDATA dashboard modules (`dashboard/*.php`).
- **VTU Backend APIs:** Auth, Data (SME/CG/Awoof/Direct), Airtime, Cable TV, Electricity, Education Pins, Wallet & Virtual Bank Accounts, Identity Verification, and Push Notifications.
- **Postman Collection & Environment for App Development:**
  - `Bikyensub.postman_collection.json`
  - `Bikyensub.postman_environment.json`

## Setup
1. Import `adilahlx_superior.sql` (from `vtu-project`) or run `setup_tables.sql`.
2. Configure database & provider keys in `.env` and `config/*.php`.
3. Import `Bikyensub.postman_collection.json` and `Bikyensub.postman_environment.json` into Postman.
