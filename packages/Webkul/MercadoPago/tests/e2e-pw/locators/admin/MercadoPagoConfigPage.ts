import { Page, expect } from "@playwright/test";

export class AdminMercadoPagoConfigPage {
    constructor(private page: Page) {}

    // ── Locators ──────────────────────────────────────

    private toggleLabel(name: string) {
        return this.page.locator(
            `label[for="sales[payment_methods][mercadopago][${name}]"]`
        );
    }

    private checkbox(name: string) {
        return this.page.locator(
            `input[type="checkbox"][name="sales[payment_methods][mercadopago][${name}]"]`
        );
    }

    private field(name: string) {
        return this.page.locator(
            `[name="sales[payment_methods][mercadopago][${name}]"]`
        );
    }

    get activeToggle() {
        return this.toggleLabel("active");
    }

    get activeCheckbox() {
        return this.checkbox("active");
    }

    get titleInput() {
        return this.field("title");
    }

    get descriptionInput() {
        return this.page.locator(
            `textarea[name="sales[payment_methods][mercadopago][description]"]`
        );
    }

    get sandboxToggle() {
        return this.toggleLabel("sandbox");
    }

    get sandboxCheckbox() {
        return this.checkbox("sandbox");
    }

    get styleSelect() {
        return this.page.locator(
            `select[name="sales[payment_methods][mercadopago][style]"]`
        );
    }

    get publicKeyInput() {
        return this.field("public_key");
    }

    get accessTokenInput() {
        return this.field("access_token");
    }

    get testPublicKeyInput() {
        return this.field("test_public_key");
    }

    get testAccessTokenInput() {
        return this.field("test_access_token");
    }

    get saveButton() {
        return this.page.locator('button[type="submit"].primary-button:visible');
    }

    get successMessage() {
        return this.page.getByText("Configuration saved successfully").first();
    }

    // ── Navigation ────────────────────────────────────

    async navigateToPaymentConfig(): Promise<void> {
        await this.page.goto("admin/configuration/sales/payment_methods");
        await this.page.waitForLoadState("domcontentloaded");
    }

    // ── Toggle helpers ────────────────────────────────

    async setActive(active: boolean): Promise<void> {
        await this.activeToggle.waitFor({ state: "visible", timeout: 10000 });

        const isChecked = await this.activeCheckbox.isChecked();
        if (isChecked !== active) {
            await this.activeToggle.click();
            if (active) {
                await expect(this.activeCheckbox).toBeChecked();
            } else {
                await expect(this.activeCheckbox).not.toBeChecked();
            }
        }
    }

    async setSandbox(enabled: boolean): Promise<void> {
        await this.sandboxToggle.waitFor({ state: "visible", timeout: 8000 });

        const isChecked = await this.sandboxCheckbox.isChecked();
        if (isChecked !== enabled) {
            await this.sandboxToggle.click();
            if (enabled) {
                await expect(this.sandboxCheckbox).toBeChecked();
            } else {
                await expect(this.sandboxCheckbox).not.toBeChecked();
            }
        }
    }

    // ── Form fillers ──────────────────────────────────

    async fillTitle(value: string): Promise<void> {
        await this.page.fill(
            `[name="sales[payment_methods][mercadopago][title]"]`,
            value
        );
    }

    async fillDescription(value: string): Promise<void> {
        await this.page.fill(
            `textarea[name="sales[payment_methods][mercadopago][description]"]`,
            value
        );
    }

    async fillPublicKey(value: string): Promise<void> {
        await this.page.fill(
            `[name="sales[payment_methods][mercadopago][public_key]"]`,
            value
        );
    }

    async fillAccessToken(value: string): Promise<void> {
        await this.page.fill(
            `[name="sales[payment_methods][mercadopago][access_token]"]`,
            value
        );
    }

    async fillTestPublicKey(value: string): Promise<void> {
        await this.page.fill(
            `[name="sales[payment_methods][mercadopago][test_public_key]"]`,
            value
        );
    }

    async fillTestAccessToken(value: string): Promise<void> {
        await this.page.fill(
            `[name="sales[payment_methods][mercadopago][test_access_token]"]`,
            value
        );
    }

    async selectStyle(style: string): Promise<void> {
        await this.page.selectOption(
            `select[name="sales[payment_methods][mercadopago][style]"]`,
            style
        );
    }

    // ── Save ──────────────────────────────────────────

    async saveConfiguration(): Promise<void> {
        await this.saveButton.waitFor({ state: "visible", timeout: 8000 });
        await this.saveButton.click();
        await this.successMessage.waitFor({ state: "visible", timeout: 20000 });
    }

    // ── Assertions ────────────────────────────────────

    async assertActiveChecked(checked: boolean): Promise<void> {
        if (checked) {
            await expect(this.activeCheckbox).toBeChecked();
        } else {
            await expect(this.activeCheckbox).not.toBeChecked();
        }
    }

    async assertTitleValue(expected: string): Promise<void> {
        await expect(this.titleInput).toHaveValue(expected);
    }

    async assertDescriptionValue(expected: string): Promise<void> {
        await expect(this.descriptionInput).toHaveValue(expected);
    }

    async assertSandboxChecked(checked: boolean): Promise<void> {
        if (checked) {
            await expect(this.sandboxCheckbox).toBeChecked();
        } else {
            await expect(this.sandboxCheckbox).not.toBeChecked();
        }
    }

    async assertStyleValue(expected: string): Promise<void> {
        await expect(this.styleSelect).toHaveValue(expected);
    }
}
