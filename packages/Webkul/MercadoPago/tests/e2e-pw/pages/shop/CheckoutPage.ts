import { expect, type Page, type Response } from "@playwright/test";
import { BasePage } from "../BasePage";
import { generateEmail } from "../../utils/faker";

export class CheckoutPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get productForm() {
        return this.page.locator('form:has(input[name="product_id"])');
    }

    private get addToCartButton() {
        return this.productForm.getByRole("button", { name: "Add To Cart" });
    }

    private get addedToCartToast() {
        return this.page.getByText("Item Added Successfully").first();
    }

    private get cookieAcceptButton() {
        return this.page.locator(".js-cookie-consent").getByRole("button", { name: "Accept" });
    }

    private get proceedToCheckoutLink() {
        return this.page.getByRole("link", { name: "Proceed To Checkout" });
    }

    private get proceedButton() {
        return this.page.getByRole("button", { name: "Proceed" });
    }

    private get placeOrderButton() {
        return this.page.getByRole("button", { name: "Place Order" });
    }

    private textLabel(forId: string) {
        return this.page.locator(`label[for="${forId}"]`).filter({ hasText: /\S/ });
    }

    private async dismissCookieNoticeIfShown() {
        if (await this.cookieAcceptButton.isVisible()) {
            await this.cookieAcceptButton.click();

            await expect(this.cookieAcceptButton).toBeHidden();
        }
    }

    private async fillGuestAddress() {
        await this.page.getByRole("textbox", { name: "Company Name" }).fill("Webkul");
        await this.page.getByRole("textbox", { name: "First Name" }).fill("Demo");
        await this.page.getByRole("textbox", { name: "Last Name" }).fill("Guest");
        await this.page.locator('input[name="billing\\.email"]').fill(generateEmail());
        await this.page.getByRole("textbox", { name: "Street Address" }).fill("North Street");
        await this.page.locator('select[name="billing\\.country"]').selectOption("IN");
        await this.page.locator('select[name="billing\\.state"]').selectOption("UP");
        await this.page.getByRole("textbox", { name: "City" }).fill("Test City");
        await this.page.getByRole("textbox", { name: "Zip/Postcode" }).fill("123456");
        await this.page.getByRole("textbox", { name: "Phone" }).fill("2365432789");
    }

    private async waitForPaymentMethodSaved() {
        await expect
            .poll(
                async () => {
                    const response = await this.page.request
                        .get("api/checkout/onepage/summary")
                        .catch(() => null);

                    if (!response || !response.ok()) {
                        return null;
                    }

                    const body = await response.json().catch(() => null);

                    return body?.data?.payment_method ?? null;
                },
                {
                    message: "the selected payment method was never saved on the cart",
                    timeout: 30 * 1000,
                },
            )
            .toBe("mercadopago");
    }

    private async assertOrderAccepted(response: Response) {
        if (response.ok()) {
            return;
        }

        const body = await response.text().catch(() => "");

        throw new Error(`checkout failed (${response.status()}): ${body.trim().slice(0, 300)}`);
    }

    async addProductToCart(urlKey: string) {
        await this.visit(urlKey);

        await expect(this.productForm).toBeVisible();

        await this.addToCartButton.click();

        await expect(this.addedToCartToast).toBeVisible();
    }

    async payAsGuestWithMercadoPago() {
        await this.visit("checkout/cart");
        await this.dismissCookieNoticeIfShown();
        await this.proceedToCheckoutLink.click();

        await expect(this.page).toHaveURL(/checkout\/onepage/);

        await this.fillGuestAddress();
        await this.proceedButton.click();

        await this.textLabel("free_free").click();
        await expect(this.page.locator("input#free_free")).toBeChecked();

        await Promise.all([
            this.page.waitForResponse((response) =>
                response.url().includes("checkout/onepage/payment-methods"),
            ),
            this.textLabel("mercadopago").click(),
        ]);

        await expect(this.page.locator("input#mercadopago")).toBeChecked();

        await this.waitForPaymentMethodSaved();
        await expect(this.placeOrderButton).toBeEnabled({ timeout: 60 * 1000 });

        const orderResponse = this.page.waitForResponse(
            (response) =>
                response.url().includes("/api/checkout/onepage/orders")
                && response.request().method() === "POST",
            { timeout: 90 * 1000 },
        );

        await this.placeOrderButton.click();
        await this.assertOrderAccepted(await orderResponse);

        await expect(this.page).toHaveURL(/mercadopago\/redirect/, { timeout: 30 * 1000 });
    }
}
