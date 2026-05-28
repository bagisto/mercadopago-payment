const { chromium } = require("playwright-core");
require("dotenv").config({ path: require("path").join(__dirname, ".env") });

(async () => {
    const browser = await chromium.launch({ headless: true });
    const context = await browser.newContext({ 
        baseURL: process.env.APP_URL || "http://localhost:8080" 
    });
    const page = await context.newPage();
    
    // Listen for console
    const errors = [];
    page.on('console', msg => errors.push(`[${msg.type()}] ${msg.text()}`));
    page.on('pageerror', err => errors.push(`[PAGE ERROR] ${err.message}`));

    // Login
    await page.goto("admin/login");
    await page.waitForLoadState("load");
    console.log("Login page loaded, URL:", page.url());
    
    await page.fill('input[name="email"]', "admin@example.com");
    await page.fill('input[name="password"]', "admin123");
    await page.press('input[name="password"]', "Enter");
    
    // Wait for dashboard
    await page.waitForURL("**/admin/dashboard", { timeout: 15000 }).catch(() => {});
    console.log("After login, URL:", page.url());
    
    // Navigate to config
    await page.goto("admin/configuration/sales/payment_methods", { waitUntil: "domcontentloaded" });
    console.log("Config URL:", page.url());
    
    // Wait for JS rendering
    await page.waitForTimeout(5000);
    
    // Check what's on the page
    const bodyText = await page.evaluate(() => document.body ? document.body.innerText : 'NO BODY');
    console.log("\n--- BODY TEXT (first 1000) ---");
    console.log(bodyText.substring(0, 1000));
    
    // Check for scripts
    const scripts = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('script')).map(s => s.src || 'inline').slice(0, 10);
    });
    console.log("\n--- Scripts ---");
    scripts.forEach(s => console.log("  ", s));
    
    console.log("\n--- Errors (" + errors.length + ") ---");
    errors.slice(0, 20).forEach(e => console.log("  ", e));
    
    await browser.close();
})().catch(console.error);
