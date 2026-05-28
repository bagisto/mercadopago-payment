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
    await page.waitForTimeout(3000);

    // Also try getting admin from DB
    console.log("URL:", page.url());
    
    // Try to find the config page
    await page.goto("admin/configuration/sales/payment_methods");
    await page.waitForLoadState("networkidle");
    await page.waitForTimeout(3000);
    
    console.log("Config URL:", page.url());
    
    // Get save button HTML
    const saveHtml = await page.evaluate(() => {
        const buttons = Array.from(document.querySelectorAll('button[type="submit"]'));
        return buttons.map(b => ({
            text: b.textContent,
            classes: b.className,
            html: b.outerHTML.substring(0, 200),
            visible: b.offsetParent !== null
        }));
    });
    console.log("\nSubmit buttons:", JSON.stringify(saveHtml, null, 2));

    // Get all labels
    const allLabels = await page.evaluate(() => {
        return Array.from(document.querySelectorAll('label')).map(l => ({
            text: l.textContent,
            htmlFor: l.getAttribute('for'),
            html: l.outerHTML.substring(0, 200)
        })).slice(0, 20);
    });
    console.log("\nLabels:", JSON.stringify(allLabels, null, 2));

    // Get Mercado Pago section
    const mpHtml = await page.evaluate(() => {
        const allElements = Array.from(document.querySelectorAll('*'));
        const mpIndex = allElements.findIndex(el => el.textContent.includes('Mercado Pago'));
        if (mpIndex >= 0) {
            let el = allElements[mpIndex];
            while (el && el.tagName !== 'DIV' && el.tagName !== 'SECTION' && el.tagName !== 'BODY') {
                el = el.parentElement;
            }
            return el ? el.outerHTML.substring(0, 3000) : 'no parent found';
        }
        return 'Mercado Pago not found';
    });
    console.log("\nMercado Pago section:", mpHtml);

    await browser.close();
})().catch(console.error);
