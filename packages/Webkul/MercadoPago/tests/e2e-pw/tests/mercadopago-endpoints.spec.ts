import { test, expect } from "../setup";
import { CartPage } from "../pages/shop/CartPage";

test.describe("mercadopago endpoints", () => {
    test("should send a visitor without a cart back to the cart page", async ({ shopPage }) => {
        const cartPage = new CartPage(shopPage);

        await shopPage.goto("mercadopago/redirect");

        await cartPage.expectOnCartPage();
        await cartPage.expectNotice("Your cart is no longer available. Please try again.");
    });

    test("should return to the cart with a notice on cancel", async ({ shopPage }) => {
        const cartPage = new CartPage(shopPage);

        await shopPage.goto("mercadopago/cancel");

        await cartPage.expectOnCartPage();
        await cartPage.expectNotice("Mercado Pago payment has been cancelled.");
    });

    test("should not create an order from a get request", async ({ shopPage }) => {
        const response = await shopPage.request.get("mercadopago/create-order", { maxRedirects: 0 });

        expect(response.status()).toBe(404);
    });

    test("should refuse to create an order without a request forgery token", async ({ shopPage }) => {
        const response = await shopPage.request.post("mercadopago/create-order", {
            headers: { Accept: "application/json" },
            maxRedirects: 0,
        });

        expect(response.status()).toBe(419);
    });

    test("should accept a webhook notification without a request forgery token", async ({ shopPage }) => {
        const response = await shopPage.request.post("mercadopago/webhook", {
            headers: { Accept: "application/json" },
            data: { type: "merchant_order", data: { id: "1" } },
            maxRedirects: 0,
        });

        expect(response.status()).toBe(200);
        expect(await response.json()).toEqual({ status: "ignored" });
    });
});
