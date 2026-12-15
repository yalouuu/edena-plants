const priceFormat = new Intl.NumberFormat("fr-FR", { style: "currency", currency: "EUR" });
const dateFormat = new Intl.DateTimeFormat("fr-FR", { dateStyle: "long" });

/** @param {string|number} amount amount in euros */
export const formatPrice = (amount) => priceFormat.format(Number(amount));

/** @param {string} isoDate */
export const formatDate = (isoDate) => dateFormat.format(new Date(isoDate));

/** Full name of a plant: the same variety is sold in several sizes. */
export const plantLabel = ({ variety, sizeCm }) => `${variety.name} ${sizeCm} cm`;
