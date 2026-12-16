import { expect, type Locator, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";
import { TinymcePage } from "../../../utils/TinymcePage";

export interface SimpleProduct {
    sku: string;
    name: string;
    price: number;
    urlKey?: string;
}

export class ProductCreatePage extends BasePage {
    constructor(
        page: Page,
        private editor = new TinymcePage(page),
    ) {
        super(page);
    }

    private get createProductButton() {
        return this.page.getByRole("button", { name: " Create Product " });
    }

    private get productTypeSelect() {
        return this.page.locator('select[name="type"]');
    }

    private get attributeFamilySelect() {
        return this.page.locator('select[name="attribute_family_id"]');
    }

    private get skuInput() {
        return this.page.locator('input[name="sku"]');
    }

    private get saveProductButton() {
        return this.page.getByRole("button", { name: "Save Product" });
    }

    private get nameInput() {
        return this.page.locator("#name");
    }

    private get urlKeyInput() {
        return this.page.locator('input[name="url_key"]');
    }

    private get priceInput() {
        return this.page.locator('input[name="price"]');
    }

    private get weightInput() {
        return this.page.locator('input[name="weight"]');
    }

    private get inventoryInput() {
        return this.page.locator('input[name="inventories[1]"]');
    }

    private get productUpdatedToast() {
        return this.page.getByText("Product updated successfully").first();
    }

    private async fillAndConfirm(field: Locator, value: string) {
        await expect(async () => {
            await field.fill(value);
            await expect(field).toHaveValue(value, { timeout: 2000 });
        }).toPass({ timeout: 15000 });
    }

    async createSimpleProduct(product: SimpleProduct): Promise<SimpleProduct> {
        await this.visit("admin/catalog/products");

        await this.createProductButton.click();
        await this.productTypeSelect.selectOption("simple");
        await this.attributeFamilySelect.selectOption("1");
        await this.skuInput.fill(product.sku);
        await this.saveProductButton.click();

        await expect(this.page).toHaveURL(/\/admin\/catalog\/products\/edit\/\d+/);
        await this.waitForVueMount();

        await this.nameInput.fill(product.name);
        await expect(this.nameInput).toHaveValue(product.name);
        await expect(this.urlKeyInput).toHaveValue(/.+/);

        product.urlKey = await this.urlKeyInput.inputValue();

        await this.editor.fillInTinymce("#short_description_ifr", `${product.name} short description`);
        await this.editor.fillInTinymce("#description_ifr", `${product.name} description`);

        await this.fillAndConfirm(this.priceInput, product.price.toString());
        await this.fillAndConfirm(this.weightInput, "1");
        await this.fillAndConfirm(this.inventoryInput, "100");

        await this.saveProductButton.click();
        await expect(this.productUpdatedToast).toBeVisible({ timeout: 60 * 1000 });

        return product;
    }
}
