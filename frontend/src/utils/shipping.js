/**
 * Delivery cost shown before the order. It is only an estimate for the customer:
 * the API computes the amount again when the order is placed (ShippingCalculator.php).
 */
export const SHIPPING_COST = 5.15;
export const FREE_SHIPPING_FROM = 100;

/** @param {number} productsTotal amount of the cart in euros */
export function estimateShipping(productsTotal) {
  return productsTotal >= FREE_SHIPPING_FROM ? 0 : SHIPPING_COST;
}
