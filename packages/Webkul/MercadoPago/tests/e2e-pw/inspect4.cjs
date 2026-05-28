const { chromium } = require("playwright-core");
require("dotenv").config({ path: require("path").join(__dirname, ".env") });

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ 
        baseURL: process.env.APP_URL || "http://localhost:8080" 
    });
    const page = await context.newPage();

    // Login  
    await page.goto("admin/login");
    await page.fill('input[name="email"]', "admin@example.com");
    await page.fill('input[name="password"]', "admin123");
    await page.press('input[name="password"]', "Enter");
    await page.waitForURL("**/admin/dashboard", { timeout: 15000 });
    console.log("Logged in, URL:", page.url());
    
    await page.goto("admin/configuration/sales/payment_methods");
    await page.waitForURL("**/admin/configuration/**", { timeout: 10000 });
    console.log("Config URL:", page.url());

    // Wait a bit and check
    await page.waitForTimeout(2000);
    
    // Get raw HTML
    const html = await page.content();
    const trimmed = html.substring(0, 5000);
    console.log("\n--- HTML (first 5000 chars) ---");
    console.log(trimmed);

    // Check for errors in console
    page.on('console', msg => {
        if (msg.type() === 'error') console.log('CONSOLE ERROR:', msg.text());
    });

    await browser.close();
})().catch(console.error);
