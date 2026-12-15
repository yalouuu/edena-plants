/** Statuses of an order, in order. The codes are checked by the API (OrderStatus::CODES). */
export const ORDER_STATUSES = {
  pending: "En attente",
  confirmed: "Validée",
  preparing: "En préparation",
  shipped: "En transit",
  delivered: "Livrée",
  cancelled: "Annulée",
};

/** An order in one of these statuses does not change any more. */
export const CLOSED_STATUSES = ["delivered", "cancelled"];
