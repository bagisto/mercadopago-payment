const { chromium } = require("playwright-core");
require("dotenv").config({ path: require("path").join(__dirname, ".env") });
const BASE_URL = process.env.APP_URL || "http://localhost:8080";

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ baseURL: BASE_URL });
    const page = await context.newPage();

    // Login
    await page.goto("admin/login");
    await page.waitForLoadState("networkidle");
    const emailInput = page.locator('input[name="email"]');
    await emailInput.fill("admin@example.com");
    await page.fill('input[name="password"]', "admin123");
    await page.press('input[name="password"]', "Enter");
    await page.waitForTimeout(3000);

    // Go to config
    await page.goto("admin/configuration/sales/payment_methods");
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(3000);

    console.log("URL:", page.url());
    console.log("TITLE:", await page.title());

    // Get full page text
    const text = await page.evaluate(() => document.body.innerText);
    console.log("\n--- FULL PAGE TEXT (first 4000 chars)---");
    console.log(text.substring(0, 4000));

    // Get page HTML for select/input names
    const html = await page.evaluate(() => {
        const inputs = Array.from(document.querySelectorAll('input[name], select[name], textarea[name]'));
        return inputs.slice(0, 30).map(i => ({
            name: i.getAttribute('name'),
            type: i.tagName,
            id: i.id
        }));
    });
    console.log("\n--- Inputs ---");
    html.forEach(h => console.log(JSON.stringify(h)));

    await browser.close();
})().catch(console.error);
