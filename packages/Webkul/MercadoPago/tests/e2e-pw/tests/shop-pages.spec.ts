import { test, expect } from "../setup";

test.describe("mercadopago storefront pages", () => {
    test("should load home page", async ({ shopPage }) => {
        await shopPage.goto("");
        await shopPage.waitForLoadState("domcontentloaded");

        const title = await shopPage.title();
        expect(title.length).toBeGreaterThan(0);
    });

    test("should load checkout cart page", async ({ shopPage }) => {
        await shopPage.goto("checkout/cart");
        await shopPage.waitForLoadState("domcontentloaded");

        const url = shopPage.url();
        expect(url).toContain("checkout");
    });

    test("should load customer login page", async ({ shopPage }) => {
        await shopPage.goto("customer/login");
        await shopPage.waitForLoadState("domcontentloaded");

        const url = shopPage.url();
        expect(url).toContain("login");
    });

    test("should load customer register page", async ({ shopPage }) => {
        await shopPage.goto("customer/register");
        await shopPage.waitForLoadState("domcontentloaded");

        const url = shopPage.url();
        expect(url).toContain("register");
    });

    test("should load products page", async ({ shopPage }) => {
        await shopPage.goto("products");
        await shopPage.waitForLoadState("domcontentloaded");

        const url = shopPage.url();
        expect(url).toContain("products");
    });
});
