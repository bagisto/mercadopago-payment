import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class CartPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    async expectOnCartPage() {
        await expect(this.page).toHaveURL(/checkout\/cart/);
    }

    async expectNotice(message: string) {
        await expect(this.page.getByText(message).first()).toBeVisible();
    }

    async expectItemStillInCart(productName: string) {
        await this.visit("checkout/cart");

        await expect(this.page.getByText(productName, { exact: true }).first()).toBeVisible();
    }
}
