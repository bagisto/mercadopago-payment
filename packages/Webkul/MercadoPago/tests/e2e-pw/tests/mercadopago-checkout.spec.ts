import { test, expect } from "../setup";
import { ProductCreatePage, type SimpleProduct } from "../pages/admin/catalog/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/ProductListPage";
import {
    MercadoPagoConfigurationPage,
    type MercadoPagoSettings,
} from "../pages/admin/MercadoPagoConfigurationPage";
import { CartPage } from "../pages/shop/CartPage";
import { CheckoutPage } from "../pages/shop/CheckoutPage";
import { MercadoPagoRedirectPage } from "../pages/shop/MercadoPagoRedirectPage";
import { setConfigSwitch } from "../utils/admin";
import { uniqueStamp } from "../utils/faker";
import { formatPrice } from "../utils/prices";

const PRICE = 199;
const CHECKOUT_CONFIG_PATH = "admin/configuration/sales/checkout";
const GUEST_CHECKOUT_FIELD = "sales[checkout][shopping_cart][allow_guest_checkout]";

const SANDBOX_SETTINGS: MercadoPagoSettings = {
    active: true,
    title: "Mercado Pago",
    sandbox: true,
    testPublicKey: "TEST-e2e-public-key",
    testAccessToken: "TEST-e2e-access-token",
};

test.describe("mercadopago checkout", () => {
    let product: SimpleProduct | undefined;
    let originalSettings: MercadoPagoSettings | undefined;
    let originalGuestCheckout: boolean | undefined;

    test.beforeEach(async ({ adminPage }) => {
        originalGuestCheckout = await setConfigSwitch(
            adminPage,
            CHECKOUT_CONFIG_PATH,
            GUEST_CHECKOUT_FIELD,
            true,
        );

        originalSettings = await new MercadoPagoConfigurationPage(adminPage).apply(SANDBOX_SETTINGS);

        product = await new ProductCreatePage(adminPage).createSimpleProduct({
            sku: `SKU-MP-${uniqueStamp()}`,
            name: `mercadopago-${uniqueStamp()}`,
            price: PRICE,
        });
    });

    test.afterEach(async ({ adminPage }) => {
        if (product) {
            await new ProductListPage(adminPage).deleteProductsIfPresent([product.name]);
        }

        if (originalSettings) {
            await new MercadoPagoConfigurationPage(adminPage).apply(originalSettings);
        }

        if (originalGuestCheckout !== undefined) {
            await setConfigSwitch(adminPage, CHECKOUT_CONFIG_PATH, GUEST_CHECKOUT_FIELD, originalGuestCheckout);
        }

        product = undefined;
        originalSettings = undefined;
        originalGuestCheckout = undefined;
    });

    test("should keep the payment form hidden while the brick loads", async ({ shopPage }) => {
        const redirectPage = new MercadoPagoRedirectPage(shopPage);

        await redirectPage.stubBrick("loading");

        const checkout = new CheckoutPage(shopPage);

        await checkout.addProductToCart(product!.urlKey!);
        await checkout.payAsGuestWithMercadoPago();

        await redirectPage.expectWaitingForBrick();
    });

    test("should show the brick with the cart total and the sandbox public key", async ({ shopPage }) => {
        const redirectPage = new MercadoPagoRedirectPage(shopPage);

        await redirectPage.stubBrick("ready");

        const checkout = new CheckoutPage(shopPage);

        await checkout.addProductToCart(product!.urlKey!);
        await checkout.payAsGuestWithMercadoPago();

        await redirectPage.expectBrickShown();
        await redirectPage.expectAmountDue(formatPrice(PRICE));

        expect(await redirectPage.recordedBrick()).toEqual({
            publicKey: SANDBOX_SETTINGS.testPublicKey,
            amount: PRICE,
        });
    });

    test("should return to the cart with a notice when the customer cancels", async ({ shopPage }) => {
        const redirectPage = new MercadoPagoRedirectPage(shopPage);

        await redirectPage.stubBrick("ready");

        const checkout = new CheckoutPage(shopPage);

        await checkout.addProductToCart(product!.urlKey!);
        await checkout.payAsGuestWithMercadoPago();
        await redirectPage.cancel();

        await new CartPage(shopPage).expectNotice("Mercado Pago payment has been cancelled.");
    });

    test("should not place an order mercado pago has not confirmed", async ({ shopPage }) => {
        const redirectPage = new MercadoPagoRedirectPage(shopPage);
        const cartPage = new CartPage(shopPage);
        const alerts: string[] = [];

        shopPage.on("dialog", async (dialog) => {
            alerts.push(dialog.message());

            await dialog.accept();
        });

        await redirectPage.stubBrick("submit");
        await redirectPage.stubApprovedCardPayment();

        const checkout = new CheckoutPage(shopPage);

        await checkout.addProductToCart(product!.urlKey!);
        await checkout.payAsGuestWithMercadoPago();

        await cartPage.expectOnCartPage();

        expect(alerts).toEqual([
            "We could not confirm your payment with Mercado Pago. Your order has not been placed.",
        ]);

        await cartPage.expectItemStillInCart(product!.name);
    });
});
