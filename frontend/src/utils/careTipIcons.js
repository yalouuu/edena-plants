import { Droplet, Leaf, Package, Sun, Thermometer, Waves } from "@lucide/vue";

/**
 * Icons an administrator can give to a care tip. The keys are stored in the database
 * and checked by the API (CareTip::ICONS).
 */
export const CARE_TIP_ICONS = {
  package: { label: "Colis", component: Package },
  droplet: { label: "Goutte d’eau", component: Droplet },
  waves: { label: "Humidité", component: Waves },
  sun: { label: "Soleil", component: Sun },
  leaf: { label: "Feuille", component: Leaf },
  thermometer: { label: "Thermomètre", component: Thermometer },
};
