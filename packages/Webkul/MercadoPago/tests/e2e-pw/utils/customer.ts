import { Page } from "@playwright/test";

export const loginAsCustomer = async (page: Page) => {
    await page.goto("customer/login");
    await page.fill('input[name="email"]', "test@example.com");
    await page.fill('input[name="password"]', "admin123");
    await page.click('button[type="submit"]');
    await page.waitForURL("**/customer/profile**", { timeout: 30000 });
};

export const addAddress = async (page: Page) => {
    await page.goto("customer/address/create");
    
    await page.fill('input[name="address1[]"]', "123 Test Street");
    await page.fill('input[name="city"]', "Test City");
    await page.fill('input[name="postcode"]', "12345");
    
    await page.selectOption('select[name="country"]', "IN");
    await page.waitForTimeout(500);
    await page.selectOption('select[name="state"]', "UP");
    
    await page.fill('input[name="phone"]', "1234567890");
    
    await page.click('button[type="submit"]');
    await page.waitForTimeout(1000);
};

export const generateRandomEmail = () => {
    return `test${Date.now()}@example.com`;
};

export const generateRandomPassword = () => {
    return `Test${Date.now()}!`;
};
