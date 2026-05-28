import { Page, expect } from "@playwright/test";

/**
 * Suggested data-testid additions for Bagisto shop:
 *   data-testid="search-input"
 *   data-testid="product-card"
 *   data-testid="add-to-cart-btn"
 *   data-testid="cart-icon"
 *   data-testid="continue-checkout"
 *   data-testid="proceed-btn"
 *   data-testid="place-order-btn"
 *   data-testid="payment-method-{code}"
 *   data-testid="shipping-method-{code}"
 */

export interface GuestAddress {
    email: string;
    firstName: string;
    lastName: string;
    street: string;
    city: string;
    postcode: string;
    phone: string;
    country: string;
    state: string;
}

export class CheckoutPage {
    constructor(protected page: Page) {}

    // ── Locators ──────────────────────────────────────

    get searchInput() {
        return this.page.getByRole("textbox", { name: /search/i });
    }

    get searchResultProduct() {
        return this.page.locator(".product-card").first();
    }

    get productDetailAddToCart() {
        return this.page.getByRole("button", { name: /add to cart/i }).first();
    }

    get addCartSuccessToast() {
        return this.page.getByText("Item Added Successfully").first();
    }

    get cartIcon() {
        return this.page.locator('[class*="icon-cart"], [class*="cart-icon"], [href*="checkout/cart"]').first();
    }

    get continueToCheckout() {
        return this.page.locator('a[href*="checkout"], a:has-text("Continue to Checkout")').first();
    }

    get proceedButton() {
        return this.page.getByRole("button", { name: "Proceed" });
    }

    get freeShippingOption() {
        return this.page.getByText("Free Shipping").first();
    }

    get flatRateShippingOption() {
        return this.page.getByText("Flat Rate").first();
    }

    get mercadopagoPaymentOption() {
        return this.page.locator('label[for="mercadopago"].block').first();
    }

    get placeOrderButton() {
        return this.page.getByRole("button", { name: "Place Order" });
    }

    // ── Actions ───────────────────────────────────────

    async searchAndOpenProduct(productName: string): Promise<void> {
        const urlKey = productName
            .toLowerCase()
            .replace(/[^a-z0-9\s-]/g, "")
            .replace(/\s+/g, "-")
            .replace(/-+/g, "-")
            .replace(/^-+|-+$/g, "");

        await this.page.goto(urlKey);
        await this.page.waitForLoadState("domcontentloaded");
    }

    async addToCart(): Promise<void> {
        await this.productDetailAddToCart.waitFor({ state: "visible", timeout: 10000 });
        await this.productDetailAddToCart.click();
        await this.addCartSuccessToast.waitFor({ state: "visible", timeout: 10000 });
    }

    async navigateToCheckout(): Promise<void> {
        await this.cartIcon.click();
        await this.continueToCheckout.waitFor({ state: "visible", timeout: 5000 });
        await this.continueToCheckout.click();
        await this.page.waitForLoadState("networkidle");
    }

    async proceedFromBilling(): Promise<void> {
        await this.proceedButton.waitFor({ state: "visible", timeout: 5000 });
        await this.proceedButton.click();
        await this.page.waitForLoadState("networkidle");
    }

    async fillGuestBillingAddress(address: GuestAddress): Promise<void> {
        await this.page.getByRole("textbox", { name: /first name/i }).fill(address.firstName);
        await this.page.getByRole("textbox", { name: /last name/i }).fill(address.lastName);
        await this.page.getByRole("textbox", { name: /email/i }).fill(address.email);
        await this.page.getByRole("textbox", { name: /street/i }).fill(address.street);
        await this.page.getByRole("textbox", { name: /city/i }).fill(address.city);
        await this.page.getByRole("textbox", { name: /zip|postcode/i }).fill(address.postcode);
        await this.page.getByRole("textbox", { name: /telephone|phone/i }).fill(address.phone);

        await this.page.locator('select[name*="country"]').first().selectOption(address.country);
        await this.page.locator('select[name*="state"], select[name*="region"]').first().waitFor({
            state: "visible",
            timeout: 5000,
        });
        await this.page.locator('select[name*="state"], select[name*="region"]').first().selectOption(address.state);
    }

    async selectFreeShipping(): Promise<void> {
        await this.freeShippingOption.waitFor({ state: "visible", timeout: 10000 });
        await this.freeShippingOption.click();
    }

    async selectFlatRateShipping(): Promise<void> {
        await this.flatRateShippingOption.waitFor({ state: "visible", timeout: 10000 });
        await this.flatRateShippingOption.click();
    }

    async selectMercadoPagoPayment(): Promise<void> {
        await this.mercadopagoPaymentOption.waitFor({ state: "visible", timeout: 10000 });
        await this.mercadopagoPaymentOption.click();
    }

    async placeOrder(): Promise<void> {
        await this.placeOrderButton.waitFor({ state: "visible", timeout: 10000 });
        await this.placeOrderButton.click();
    }

    async completeGuestCheckout(productName: string): Promise<void> {
        const email = `guest-${Date.now()}@example.com`;

        await this.searchAndOpenProduct(productName);
        await this.addToCart();
        await this.navigateToCheckout();

        await this.fillGuestBillingAddress({
            email,
            firstName: "Mercado",
            lastName: "Pago Guest",
            street: "123 Payment Street",
            city: "Payment City",
            postcode: "12345",
            phone: "11234567890",
            country: "IN",
            state: "UP",
        });

        await this.proceedFromBilling();
        await this.selectFreeShipping();
        await this.selectMercadoPagoPayment();
        await this.placeOrder();
    }
}
