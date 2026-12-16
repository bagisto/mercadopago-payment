import { expect, type Page } from "@playwright/test";
import { env } from "./env";

export async function loginAsAdmin(page: Page) {
    await page.goto("admin/login");
    await page.locator('input[name="email"]').fill(env.adminEmail);
    await page.locator('input[name="password"]').fill(env.adminPassword);
    await page.press('input[name="password"]', "Enter");

    await page.waitForURL("**/admin/dashboard");
}

export async function setConfigSwitch(
    adminPage: Page,
    configPath: string,
    fieldName: string,
    enabled: boolean,
): Promise<boolean> {
    await adminPage.goto(configPath);

    const checkbox = adminPage.locator(`input[type="checkbox"][name="${fieldName}"]`);

    await expect(checkbox).toBeAttached();

    const original = await checkbox.isChecked();

    if (original !== enabled) {
        await adminPage.locator(`label:has(> input[type="checkbox"][name="${fieldName}"])`).click();

        await expect(checkbox).toBeChecked({ checked: enabled });

        const response = adminPage.waitForResponse(
            (res) =>
                res.request().method() === "POST" &&
                res.url().includes("admin/configuration"),
        );

        await adminPage.getByRole("button", { name: "Save Configuration" }).click();

        expect((await response).status()).toBeLessThan(400);

        await adminPage.goto(configPath);

        await expect(checkbox).toBeChecked({ checked: enabled });
    }

    return original;
}
