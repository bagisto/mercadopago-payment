import { test, expect } from "../setup";
import { AdminMercadoPagoConfigPage } from "../locators/admin/MercadoPagoConfigPage";

test.describe("MercadoPago Admin Configuration", () => {
    let configPage: AdminMercadoPagoConfigPage;

    test.beforeEach(async ({ adminPage }) => {
        configPage = new AdminMercadoPagoConfigPage(adminPage);
        await configPage.navigateToPaymentConfig();
    });

    test("should enable MercadoPago and configure basic settings", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        await configPage.fillTitle("Mercado Pago Payment Gateway");
        await configPage.assertTitleValue("Mercado Pago Payment Gateway");

        await configPage.fillDescription(
            "Pay securely using your credit or debit card through Mercado Pago"
        );
        await configPage.assertDescriptionValue(
            "Pay securely using your credit or debit card through Mercado Pago"
        );

        await configPage.selectStyle("default");
        await configPage.saveConfiguration();
    });

    test("should configure sandbox credentials", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        await configPage.setSandbox(true);
        await configPage.assertSandboxChecked(true);

        await configPage.fillTestPublicKey("TEST-abcd1234testpublickey");
        await expect(configPage.testPublicKeyInput).toHaveValue(
            "TEST-abcd1234testpublickey"
        );

        await configPage.fillTestAccessToken("TEST-abcd1234testaccesstoken");
        await expect(configPage.testAccessTokenInput).toHaveValue(
            "TEST-abcd1234testaccesstoken"
        );

        await configPage.selectStyle("default");
        await configPage.saveConfiguration();
    });

    test("should configure production credentials", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        await configPage.setSandbox(false);
        await configPage.assertSandboxChecked(false);

        await configPage.fillPublicKey("APP_USR-abcd1234publickey");
        await expect(configPage.publicKeyInput).toHaveValue(
            "APP_USR-abcd1234publickey"
        );

        await configPage.fillAccessToken("APP_USR-abcd1234accesstoken");
        await expect(configPage.accessTokenInput).toHaveValue(
            "APP_USR-abcd1234accesstoken"
        );

        await configPage.selectStyle("default");
        await configPage.saveConfiguration();
    });

    test("should cycle through visual style options", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        const styles = ["default", "dark", "bootstrap", "flat"] as const;

        for (const style of styles) {
            await configPage.selectStyle(style);
            await configPage.assertStyleValue(style);
        }

        await configPage.saveConfiguration();
    });

    test("should persist configured values after save and reload", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        await configPage.fillTitle("Persistent Mercado Pago");
        await configPage.fillDescription("Persistent description");
        await configPage.setSandbox(true);
        await configPage.assertSandboxChecked(true);
        await configPage.fillTestPublicKey("TEST-persistent-public-key");
        await configPage.fillTestAccessToken("TEST-persistent-access-token");
        await configPage.selectStyle("dark");
        await configPage.assertStyleValue("dark");

        await configPage.saveConfiguration();

        await configPage.navigateToPaymentConfig();

        await configPage.assertActiveChecked(true);
        await configPage.assertTitleValue("Persistent Mercado Pago");
        await configPage.assertDescriptionValue("Persistent description");
        await configPage.assertSandboxChecked(true);
        await configPage.assertStyleValue("dark");
    });

    test("should toggle sandbox mode on and off", async () => {
        await configPage.setActive(true);
        await configPage.assertActiveChecked(true);

        await configPage.setSandbox(false);
        await configPage.assertSandboxChecked(false);

        await configPage.setSandbox(true);
        await configPage.assertSandboxChecked(true);

        await configPage.saveConfiguration();
    });
});
