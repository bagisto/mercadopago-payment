import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export interface MercadoPagoSettings {
    active: boolean;
    title: string;
    sandbox: boolean;
    testPublicKey: string;
    testAccessToken: string;
}

const CONFIG_PATH = "admin/configuration/sales/payment_methods";

const FIELD_PREFIX = "sales[payment_methods][mercadopago]";

export class MercadoPagoConfigurationPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private checkbox(field: string) {
        return this.page.locator(`input[type="checkbox"][name="${FIELD_PREFIX}[${field}]"]`);
    }

    private switchLabel(field: string) {
        return this.page.locator(
            `label:has(> input[type="checkbox"][name="${FIELD_PREFIX}[${field}]"])`,
        );
    }

    private input(field: string) {
        return this.page.locator(`input[name="${FIELD_PREFIX}[${field}]"]:not([type="hidden"])`);
    }

    private get saveButton() {
        return this.page.getByRole("button", { name: "Save Configuration" });
    }

    private async open() {
        await this.visit(CONFIG_PATH);

        await expect(this.checkbox("active")).toBeAttached();
    }

    private async setSwitch(field: string, enabled: boolean) {
        if ((await this.checkbox(field).isChecked()) !== enabled) {
            await this.switchLabel(field).click();
        }

        await expect(this.checkbox(field)).toBeChecked({ checked: enabled });
    }

    private async save() {
        const response = this.page.waitForResponse(
            (res) =>
                res.request().method() === "POST" &&
                res.url().includes("admin/configuration"),
        );

        await this.saveButton.click();

        expect((await response).status()).toBeLessThan(400);

        await this.page.waitForLoadState("domcontentloaded");
    }

    private async readSettings(): Promise<MercadoPagoSettings> {
        const active = await this.checkbox("active").isChecked();

        await this.setSwitch("active", true);

        return {
            active,
            title: await this.input("title").inputValue(),
            sandbox: await this.checkbox("sandbox").isChecked(),
            testPublicKey: await this.input("test_public_key").inputValue(),
            testAccessToken: await this.input("test_access_token").inputValue(),
        };
    }

    async apply(settings: MercadoPagoSettings): Promise<MercadoPagoSettings> {
        await this.open();

        const original = await this.readSettings();

        if (settings.title) {
            await this.input("title").fill(settings.title);
        }

        await this.setSwitch("sandbox", settings.sandbox);
        await this.input("test_public_key").fill(settings.testPublicKey);
        await this.input("test_access_token").fill(settings.testAccessToken);
        await this.save();

        await this.open();
        await expect(this.input("test_public_key")).toHaveValue(settings.testPublicKey);
        await expect(this.checkbox("sandbox")).toBeChecked({ checked: settings.sandbox });

        if (!settings.active) {
            await this.open();
            await this.setSwitch("active", false);
            await this.save();

            await this.open();
            await expect(this.checkbox("active")).toBeChecked({ checked: false });
        }

        return original;
    }
}
