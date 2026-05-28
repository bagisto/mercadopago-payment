export const generateName = (prefix: string = "Test") => {
    return `${prefix}-${Date.now()}`;
};

export const generateDescription = (length: number = 200) => {
    return "Test description ".repeat(Math.ceil(length / 20)).substring(0, length);
};

export const generateSku = () => {
    return `SKU-${Date.now()}`;
};

export const generatePrice = () => {
    return Math.floor(Math.random() * 1000) + 100;
};

export const generateQuantity = () => {
    return Math.floor(Math.random() * 100) + 10;
};

export const getImageFile = () => {
    return "tests/uploads/test-image.png";
};
