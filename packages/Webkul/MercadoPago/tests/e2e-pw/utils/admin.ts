import type { Page } from "@playwright/test";

export async function loginAsAdmin(page: Page) {
    const adminCredentials = {
        email: "admin@example.com",
        password: "admin123",
    };

    await page.goto("admin/login");
    await page.fill('input[name="email"]', adminCredentials.email);
    await page.fill('input[name="password"]', adminCredentials.password);
    await page.press('input[name="password"]', "Enter");

    await page.waitForURL("**/admin/dashboard");

    return adminCredentials;
}

export async function navigateToPaymentConfig(adminPage: Page) {
    await adminPage.goto("admin/configuration/sales/payment_methods");
}
