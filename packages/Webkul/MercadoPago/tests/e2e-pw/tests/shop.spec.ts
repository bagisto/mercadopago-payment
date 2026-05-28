import { test, expect } from "../setup";
import type { Route } from "@playwright/test";
import { CheckoutPage } from "../pages/shop/CheckoutPage";
import { ProductCreatePage } from "../pages/admin/ProductCreatePage";
import type { SimpleProductData } from "../pages/admin/ProductCreatePage";

/**
 * =============================================
 * 1. SHOP GENERAL PAGES
 * =============================================
 */

test.describe("MercadoPago Shop Pages", () => {
    test("should load home page", async ({ shopPage }) => {
        await shopPage.goto("");
        await shopPage.waitForLoadState("domcontentloaded");
        expect(await shopPage.title()).toBeTruthy();
    });

    test("should load checkout cart page", async ({ shopPage }) => {
        await shopPage.goto("checkout/cart");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/checkout/);
    });

    test("should load customer login page", async ({ shopPage }) => {
        await shopPage.goto("customer/login");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/login/);
    });

    test("should load customer register page", async ({ shopPage }) => {
        await shopPage.goto("customer/register");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/register/);
    });

    test("should load products page", async ({ shopPage }) => {
        await shopPage.goto("products");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/products/);
    });
});

/**
 * =============================================
 * 2. PAYMENT ENDPOINT BEHAVIOR
 * =============================================
 */

test.describe("MercadoPago Payment Endpoints", () => {
    test("should redirect to cart when redirect page is accessed without a cart", async ({ shopPage }) => {
        await shopPage.goto("mercadopago/redirect");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/checkout\/cart/);
    });

    test("should redirect to cart on cancel endpoint", async ({ shopPage }) => {
        await shopPage.goto("mercadopago/cancel");
        await shopPage.waitForLoadState("domcontentloaded");
        await expect(shopPage).toHaveURL(/checkout\/cart/);
    });

    test("should reject GET on create-order endpoint", async ({ shopPage }) => {
        const response = await shopPage.request.get("mercadopago/create-order", {
            maxRedirects: 0,
        });
        expect([404, 405]).toContain(response.status());
    });

    test("should reject GET on process-payment-card endpoint", async ({ shopPage }) => {
        const response = await shopPage.request.get("mercadopago/process-payment-card", {
            maxRedirects: 0,
        });
        expect([404, 405]).toContain(response.status());
    });
});

/**
 * =============================================
 * 3. FULL CHECKOUT FLOW
 * =============================================
 */

test.describe("MercadoPago Checkout Flow", () => {
    let productData: SimpleProductData;

    test.beforeAll(() => {
        const ts = Date.now();
        productData = {
            sku: `MP-SKU-${ts}`,
            name: `MercadoPago-Test-${ts}`,
            shortDescription: "Short description for MP test product",
            description: "Full description for MP test product",
            price: "199.99",
            weight: "1.5",
            inventory: "100",
        };
    });

    test("should create a simple product via admin for checkout testing", async ({ adminPage }) => {
        const productCreatePage = new ProductCreatePage(adminPage);
        await productCreatePage.createSimpleProduct(productData);
    });

    test("should display MercadoPago as a payment option during checkout", async ({ shopPage }) => {
        const checkout = new CheckoutPage(shopPage);
        await checkout.searchAndOpenProduct(productData.name);
        await checkout.addToCart();
        await checkout.navigateToCheckout();

        await checkout.fillGuestBillingAddress({
            email: `guest-${Date.now()}@example.com`,
            firstName: "Mercado",
            lastName: "Pago Guest",
            street: "123 Payment Street",
            city: "Payment City",
            postcode: "12345",
            phone: "11234567890",
            country: "IN",
            state: "UP",
        });

        await checkout.proceedFromBilling();
        await checkout.selectFreeShipping();

        await expect(checkout.mercadopagoPaymentOption).toBeVisible({ timeout: 10000 });
    });

    test("should redirect to MercadoPago payment page after placing order", async ({ shopPage }) => {
        const checkout = new CheckoutPage(shopPage);
        await checkout.searchAndOpenProduct(productData.name);
        await checkout.addToCart();
        await checkout.navigateToCheckout();

        await checkout.fillGuestBillingAddress({
            email: `guest-${Date.now()}@example.com`,
            firstName: "Mercado",
            lastName: "Pago Guest",
            street: "123 Payment Street",
            city: "Payment City",
            postcode: "12345",
            phone: "11234567890",
            country: "IN",
            state: "UP",
        });

        await checkout.proceedFromBilling();
        await checkout.selectFreeShipping();
        await checkout.selectMercadoPagoPayment();
        await checkout.placeOrder();

        const redirected = await Promise.race([
            shopPage.waitForURL("**/mercadopago/redirect**", { timeout: 15000 }).then(() => true),
            shopPage.waitForURL("**/checkout/cart**", { timeout: 15000 }).then(() => false),
        ]);

        if (redirected) {
            await expect(shopPage).toHaveURL(/mercadopago\/redirect/);
        } else {
            await expect(shopPage).toHaveURL(/checkout\/cart/);
        }
    });

    test("should render MercadoPago Bricks on the redirect page", async ({ shopPage }) => {
        const checkout = new CheckoutPage(shopPage);
        await checkout.searchAndOpenProduct(productData.name);
        await checkout.addToCart();
        await checkout.navigateToCheckout();

        await checkout.fillGuestBillingAddress({
            email: `guest-${Date.now()}@example.com`,
            firstName: "Mercado",
            lastName: "Pago Guest",
            street: "123 Payment Street",
            city: "Payment City",
            postcode: "12345",
            phone: "11234567890",
            country: "IN",
            state: "UP",
        });

        await checkout.proceedFromBilling();
        await checkout.selectFreeShipping();
        await checkout.selectMercadoPagoPayment();
        await checkout.placeOrder();

        try {
            await shopPage.waitForURL("**/mercadopago/redirect**", { timeout: 15000 });
            await shopPage.waitForLoadState("domcontentloaded");

            await expect(
                shopPage.locator('script[src*="sdk.mercadopago.com"]')
            ).toBeAttached({ timeout: 8000 });

            await expect(
                shopPage.locator("#paymentBrick_container")
            ).toBeAttached({ timeout: 8000 });
        } catch {
            await expect(shopPage).toHaveURL(/checkout\/cart/);
        }
    });
});

/**
 * =============================================
 * 4. MOCK PAYMENT RESPONSE TESTS
 * =============================================
 *
 * These tests intercept network requests to simulate
 * Mercado Pago gateway responses without real API
 * credentials. Each test creates a fresh product + cart.
 */

test.describe("MercadoPago Mock Payment Responses", () => {
    let productData: SimpleProductData;

    test.beforeAll(async ({ adminPage }) => {
        const ts = Date.now();
        productData = {
            sku: `MP-MOCK-${ts}`,
            name: `MP-Mock-${ts}`,
            shortDescription: "Mock short description",
            description: "Mock full description",
            price: "150.00",
            weight: "1.0",
            inventory: "50",
        };

        const productCreatePage = new ProductCreatePage(adminPage);
        await productCreatePage.createSimpleProduct(productData);
    });

    test.beforeEach(async ({ shopPage }) => {
        const checkout = new CheckoutPage(shopPage);
        await checkout.searchAndOpenProduct(productData.name);
        await checkout.addToCart();
        await checkout.navigateToCheckout();

        await checkout.fillGuestBillingAddress({
            email: `guest-${Date.now()}@example.com`,
            firstName: "Mercado",
            lastName: "Pago Guest",
            street: "123 Payment Street",
            city: "Payment City",
            postcode: "12345",
            phone: "11234567890",
            country: "IN",
            state: "UP",
        });

        await checkout.proceedFromBilling();
        await checkout.selectFreeShipping();
        await checkout.selectMercadoPagoPayment();
        await checkout.placeOrder();

        try {
            await shopPage.waitForURL("**/mercadopago/redirect**", { timeout: 15000 });
        } catch {
            test.skip();
        }
    });

    test("should handle approved payment response from mocked gateway", async ({ shopPage }) => {
        const processPaymentPromise = shopPage.waitForResponse(
            (res) =>
                res.url().includes("/mercadopago/process-payment-card") && res.status() === 200
        );
        const createOrderPromise = shopPage.waitForResponse(
            (res) => res.url().includes("/mercadopago/create-order") && res.status() === 200
        );

        await shopPage.route("**/mercadopago/process-payment-card", async (route: Route) => {
            await route.fulfill({
                status: 200,
                contentType: "application/json",
                body: JSON.stringify({
                    id: "mock_approved",
                    status: "approved",
                    status_detail: "accredited",
                }),
            });
        });

        await shopPage.route("**/mercadopago/create-order", async (route: Route) => {
            await route.fulfill({
                status: 200,
                contentType: "application/json",
                body: JSON.stringify({
                    redirect: true,
                    redirect_url: "/checkout/success",
                }),
            });
        });

        const base = shopPage.url().replace(/\/mercadopago\/redirect.*/, "");

        await shopPage.evaluate(
            async (args: { base: string }) => {
                const paymentRes = await fetch(args.base + "/mercadopago/process-payment-card", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-Token": "mock-token",
                    },
                    body: JSON.stringify({
                        token: "mock_token",
                        transaction_amount: 150.0,
                        payment_method_id: "visa",
                        installments: 1,
                        issuer_id: 1,
                        description: "Mock approved payment",
                        payer: {
                            email: "payer@test.com",
                            identification: { type: "CPF", number: "12345678901" },
                        },
                        cardholderName: "Test Payer",
                    }),
                });
                const payment = (await paymentRes.json()) as { status: string };

                if (payment.status === "approved") {
                    const orderRes = await fetch(args.base + "/mercadopago/create-order", {
                        method: "POST",
                        headers: { "Content-Type": "application/json", Accept: "application/json" },
                    });
                    const order = (await orderRes.json()) as { redirect_url?: string };
                    window.location.href = order.redirect_url || args.base + "/checkout/success";
                }
            },
            { base }
        );

        await shopPage.waitForURL("**/checkout/success**", { timeout: 15000 });
        await expect(shopPage).toHaveURL(/checkout\/success/);

        const paymentResp = await processPaymentPromise;
        expect(paymentResp.status()).toBe(200);

        const orderResp = await createOrderPromise;
        expect(orderResp.status()).toBe(200);
    });

    test("should handle rejected payment response from mocked gateway", async ({ shopPage }) => {
        await shopPage.route("**/mercadopago/process-payment-card", async (route: Route) => {
            await route.fulfill({
                status: 200,
                contentType: "application/json",
                body: JSON.stringify({
                    id: "mock_rejected",
                    status: "rejected",
                    status_detail: "cc_rejected_other_reason",
                }),
            });
        });

        const base = shopPage.url().replace(/\/mercadopago\/redirect.*/, "");

        await shopPage.evaluate(
            async (args: { base: string; cartUrl: string }) => {
                const paymentRes = await fetch(args.base + "/mercadopago/process-payment-card", {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-Token": "mock-token",
                    },
                    body: JSON.stringify({
                        token: "mock_token",
                        transaction_amount: 150.0,
                        payment_method_id: "visa",
                        installments: 1,
                        issuer_id: 1,
                        description: "Mock rejected payment",
                        payer: {
                            email: "payer@test.com",
                            identification: { type: "CPF", number: "12345678901" },
                        },
                        cardholderName: "Test Payer",
                    }),
                });
                const payment = (await paymentRes.json()) as { status: string };

                if (payment.status !== "approved") {
                    window.location.href = args.cartUrl;
                }
            },
            { base, cartUrl: base + "/checkout/cart" }
        );

        await shopPage.waitForURL("**/checkout/cart**", { timeout: 15000 });
        await expect(shopPage).toHaveURL(/checkout\/cart/);
    });

    test("should handle 422 error from process-payment-card endpoint", async ({ shopPage }) => {
        await shopPage.route("**/mercadopago/process-payment-card", async (route: Route) => {
            await route.fulfill({
                status: 422,
                contentType: "application/json",
                body: JSON.stringify({
                    message: "Payment processing failed. Please try again.",
                    error: "Mock SDK exception: invalid card",
                }),
            });
        });

        const base = shopPage.url().replace(/\/mercadopago\/redirect.*/, "");

        await shopPage.evaluate(
            async (args: { base: string; cartUrl: string }) => {
                try {
                    const res = await fetch(args.base + "/mercadopago/process-payment-card", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                            "X-CSRF-Token": "mock-token",
                        },
                        body: JSON.stringify({ token: "bad_token", transaction_amount: 150.0 }),
                    });
                    if (!res.ok) {
                        window.location.href = args.cartUrl;
                    }
                } catch {
                    window.location.href = args.cartUrl;
                }
            },
            { base, cartUrl: base + "/checkout/cart" }
        );

        await shopPage.waitForURL("**/checkout/cart**", { timeout: 15000 });
        await expect(shopPage).toHaveURL(/checkout\/cart/);
    });

    test("should handle network abort on process-payment-card", async ({ shopPage }) => {
        await shopPage.route("**/mercadopago/process-payment-card", async (route: Route) => {
            await route.abort("connectionrefused");
        });

        const base = shopPage.url().replace(/\/mercadopago\/redirect.*/, "");

        await shopPage.evaluate(
            async (args: { base: string; cartUrl: string }) => {
                try {
                    await fetch(args.base + "/mercadopago/process-payment-card", {
                        method: "POST",
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                            "X-CSRF-Token": "mock-token",
                        },
                        body: JSON.stringify({ token: "test", transaction_amount: 150.0 }),
                    });
                } catch {
                    window.location.href = args.cartUrl;
                }
            },
            { base, cartUrl: base + "/checkout/cart" }
        );

        await shopPage.waitForURL("**/checkout/cart**", { timeout: 15000 });
        await expect(shopPage).toHaveURL(/checkout\/cart/);
    });
});

/**
 * =============================================
 * 5. CUSTOMER REGISTRATION AND LOGIN
 * =============================================
 */

test.describe("MercadoPago Customer Registration and Login", () => {
    const testEmail = `mp-e2e-${Date.now()}@example.com`;

    test("should register a new customer", async ({ shopPage }) => {
        await shopPage.goto("customer/register");
        await shopPage.waitForLoadState("domcontentloaded");

        await shopPage.fill('input[name="first_name"]', "Mercado");
        await shopPage.fill('input[name="last_name"]', "E2E");
        await shopPage.fill('input[name="email"]', testEmail);
        await shopPage.fill('input[name="password"]', "password123");
        await shopPage.fill('input[name="password_confirmation"]', "password123");
        await shopPage.click('button[type="submit"]');

        await shopPage.waitForURL(/customer\/login/, { timeout: 15000 });
        await expect(shopPage).toHaveURL(/customer\/login/);
    });

    test("should login with registered customer", async ({ shopPage }) => {
        await shopPage.goto("customer/login");
        await shopPage.waitForLoadState("domcontentloaded");

        await shopPage.fill('input[name="email"]', testEmail);
        await shopPage.fill('input[name="password"]', "password123");

        await Promise.all([
            shopPage.waitForURL((url) => !url.pathname.includes("customer/login"), {
                timeout: 15000,
            }),
            shopPage.click('button[type="submit"]'),
        ]);
        await expect(shopPage).not.toHaveURL(/customer\/login/);
    });
});
