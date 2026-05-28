import { Page, expect } from "@playwright/test";

/**
 * Suggested data-testid additions for Bagisto admin:
 *   data-testid="create-product-btn"
 *   data-testid="product-type-select"
 *   data-testid="product-attr-family-select"
 *   data-testid="product-sku-input"
 *   data-testid="save-product-btn"
 *   data-testid="product-name-input"
 *   data-testid="product-price-input"
 *   data-testid="product-weight-input"
 *   data-testid="product-inventory-input"
 */

export interface SimpleProductData {
    sku: string;
    name: string;
    shortDescription: string;
    description: string;
    price: string;
    weight: string;
    inventory: string;
}

export class ProductCreatePage {
    constructor(protected page: Page) {}

    // ── Locators ──────────────────────────────────────

    get createProductButton() {
        return this.page.getByRole("button", { name: /create product/i });
    }

    get productTypeSelect() {
        return this.page.locator('select[name="type"]');
    }

    get attributeFamilySelect() {
        return this.page.locator('select[name="attribute_family_id"]');
    }

    get skuInput() {
        return this.page.locator('input[name="sku"]');
    }

    get saveProductButton() {
        return this.page.getByRole("button", { name: /save product/i });
    }

    get nameInput() {
        return this.page.locator("#name");
    }

    get priceInput() {
        return this.page.locator('input[name="price"]');
    }

    get weightInput() {
        return this.page.locator('input[name="weight"]');
    }

    get inventoryInput() {
        return this.page.locator('input[name^="inventories["]').first();
    }

    get allowRmaToggle() {
        return this.page.locator('label[for="allow_rma"]');
    }

    get successToast() {
        return this.page.locator("text=Product updated successfully").first();
    }

    // ── Helpers ───────────────────────────────────────

    private async fillTinyMCE(iframeSelector: string, content: string): Promise<void> {
        const frame = this.page.frameLocator(iframeSelector);
        const body = frame.locator("body");
        await body.waitFor({ state: "visible", timeout: 10000 });
        await body.click();
        await body.press("Control+a");
        await body.press("Backspace");
        await body.pressSequentially(content);
    }

    // ── Flow ──────────────────────────────────────────

    async createSimpleProduct(data: SimpleProductData): Promise<void> {
        await this.page.goto("admin/catalog/products");
        await this.page.waitForLoadState("networkidle");

        await this.createProductButton.click();

        await this.productTypeSelect.selectOption("simple");
        await this.attributeFamilySelect.selectOption("1");
        await this.skuInput.fill(data.sku);
        await this.saveProductButton.click();

        await this.page.waitForURL(/\/admin\/catalog\/products\/edit\/\d+/);
        await this.page.waitForLoadState("networkidle");

        await this.nameInput.waitFor({ state: "visible", timeout: 10000 });
        await this.nameInput.fill(data.name);

        await this.fillTinyMCE("#short_description_ifr", data.shortDescription);
        await this.fillTinyMCE("#description_ifr", data.description);

        await this.priceInput.fill(data.price);
        await this.weightInput.fill(data.weight);
        await this.inventoryInput.fill(data.inventory);

        await this.allowRmaToggle.click();

        await this.saveProductButton.click();
        await this.successToast.waitFor({ state: "visible", timeout: 10000 });
    }
}
