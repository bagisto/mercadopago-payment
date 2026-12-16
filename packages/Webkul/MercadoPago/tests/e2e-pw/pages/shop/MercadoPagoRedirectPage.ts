import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export type BrickBehaviour = "loading" | "ready" | "submit";

interface RecordedBrick {
    publicKey: string;
    amount: number;
}

const SDK_URL = "https://sdk.mercadopago.com/js/v2**";

function brickStub(behaviour: BrickBehaviour): string {
    return `
        window.MercadoPago = function (publicKey) {
            window.__mercadoPagoBrick = { publicKey: publicKey };

            this.bricks = function () {
                return {
                    create: function (name, containerId, settings) {
                        window.__mercadoPagoBrick.amount = settings.initialization.amount;

                        if (${JSON.stringify(behaviour)} === "loading") {
                            return new Promise(function () {});
                        }

                        settings.callbacks.onReady();

                        if (${JSON.stringify(behaviour)} === "submit") {
                            settings.callbacks.onSubmit({
                                selectedPaymentMethod: "credit_card",
                                formData: { token: "e2e-card-token", payment_method_id: "visa", installments: 1 },
                            }).catch(function () {});
                        }

                        return Promise.resolve({});
                    },
                };
            };
        };
    `;
}

export class MercadoPagoRedirectPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get loader() {
        return this.page.locator(".mp-loader");
    }

    private get paymentForm() {
        return this.page.locator("main.payment-form");
    }

    private get amountDue() {
        return this.page.locator(".mp-amount__value");
    }

    private get cancelLink() {
        return this.page.getByRole("link", { name: "Cancel and return to cart" });
    }

    async stubBrick(behaviour: BrickBehaviour) {
        await this.page.route(SDK_URL, (route) =>
            route.fulfill({
                status: 200,
                contentType: "application/javascript",
                body: brickStub(behaviour),
            }),
        );
    }

    async stubApprovedCardPayment() {
        await this.page.route("**/mercadopago/process-payment-card", (route) =>
            route.fulfill({
                status: 200,
                contentType: "application/json",
                body: JSON.stringify({ id: 1, status: "approved", status_detail: "accredited" }),
            }),
        );
    }

    async recordedBrick(): Promise<RecordedBrick> {
        await this.page.waitForFunction(
            () => typeof (window as any).__mercadoPagoBrick?.amount === "number",
        );

        return this.page.evaluate(() => (window as any).__mercadoPagoBrick);
    }

    async expectAmountDue(formattedAmount: string) {
        await expect(this.amountDue).toHaveText(formattedAmount);
    }

    async expectWaitingForBrick() {
        await expect(this.loader).toBeVisible();
        await expect(this.paymentForm).toBeHidden();
    }

    async expectBrickShown() {
        await expect(this.loader).toHaveCount(0);
        await expect(this.paymentForm).toBeVisible();
        await expect(this.cancelLink).toBeVisible();
    }

    async cancel() {
        await this.cancelLink.click();

        await expect(this.page).toHaveURL(/checkout\/cart/);
    }
}
