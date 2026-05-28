const { chromium } = require("playwright-core");
require("dotenv").config({ path: require("path").join(__dirname, ".env") });
const BASE_URL = process.env.APP_URL || "http://localhost:8080";
console.log("BASE_URL:", BASE_URL);

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ baseURL: BASE_URL });
    const page = await context.newPage();

    await page.goto("admin/login");
    await page.waitForLoadState("networkidle");
    console.log("Login page URL:", page.url());

    const emailInput = page.locator('input[name="email"]');
    if (await emailInput.isVisible()) {
        console.log("Found login form, logging in...");
        await emailInput.fill("admin@example.com");
        await page.fill('input[name="password"]', "admin123");
        await page.press('input[name="password"]', "Enter");
        await page.waitForTimeout(5000);
        console.log("After login URL:", page.url());
    }

    await page.goto("admin/configuration/sales/payment_methods");
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(3000);
    console.log("\nConfig page URL:", page.url());
    
    const bodyText = await page.locator("body").innerText();
    const mpIndex = bodyText.indexOf("Mercado Pago");
    if (mpIndex >= 0) {
        console.log("\n--- Mercado Pago section ---");
        console.log(bodyText.substring(mpIndex, mpIndex + 800));
    } else {
        console.log("\n--- No Mercado Pago found! ---");
        console.log(bodyText.substring(0, 3000));
    }

    // Check for labels with for attribute
    const labelsWithFor = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('label[for]')).map(l => ({
            for: l.getAttribute('for'),
            text: l.textContent,
            htmlfor: l.htmlFor
        }));
    });
    console.log("\n--- Labels with 'for' attribute ---");
    labelsWithFor.forEach(l => console.log(JSON.stringify(l)));

    await browser.close();
})().catch(console.error);
