# Pi Testnet for PrestaShop

A PrestaShop payment-module plugin inspired by [`emplant2000/verpi-raw`](https://github.com/emplant2000/verpi-raw). It provides a Pi Browser account-verification UI and a Pi Testnet checkout flow.

## Safety and scope

- This plugin is **Testnet-only**. The server retrieves every payment from Pi Platform and checks `network === "Pi Testnet"`, user-to-app direction, exact cart amount, cart-specific memo/metadata, cancellation status, transaction verification, and completion status before creating a PrestaShop order. Mainnet payments are rejected and must not be used for production sales.
- The Pi SDK is initialized with `sandbox: false` to follow the reference project's Pi Browser flow; this does not authorize mainnet. Network enforcement is performed server-side against the Pi Platform API.
- The account panel verifies and displays the Pi username. It does not create, link, or log in to a PrestaShop customer account; checkout still requires a normal signed-in PrestaShop customer.
- Keep the Pi Platform server API key private. It is stored in PrestaShop configuration and never rendered to client-side code.

## Install and configure

1. Zip the `piintegration/` directory (the module entry file must be at the archive root) and upload it in PrestaShop's Module Manager, or copy it to `modules/piintegration/`.
2. Install **Pi Testnet** in the module manager.
3. Open its configuration page. Add the Pi Developer Portal server API key and set the Pi-per-store-currency-unit rate. The conversion rate is multiplied by the cart total and rounded to seven decimal places; configure it deliberately for testing.
4. Register the shop URL in Pi Developer Portal and use a Pi Browser account/application configured for Pi Testnet.
5. Sign in to PrestaShop, choose **Pay with Pi (Testnet)** at checkout, and finish the wallet prompt in Pi Browser.

The web server needs PHP cURL with TLS verification enabled. Use HTTPS in deployment. Do not configure this plugin to accept real funds.

## Development notes

The module uses the Pi SDK callbacks for approval/completion and server-side Pi Platform API calls for all trust decisions. Request endpoints are tied to the current PrestaShop customer/cart and include the PrestaShop front token. No access token or server API key is persisted. See the upstream demo's security notes and [Pi Platform SDK reference](https://github.com/pi-apps/pi-platform-docs/blob/master/SDK_reference.md).
