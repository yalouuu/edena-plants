"""Class diagram and data models. They follow the entities of the API and the MySQL tables."""

from svg import CREAM, FOREST, MINT, SAND, Drawing

LINE = 21


def classes(t):
    d = Drawing(1800, 1000, t("Class diagram", "Diagramme de classes"))
    boxes = {}

    def entity(name, x, y, attributes, operations=(), width=300):
        height = 36 + LINE * len(attributes) + 12 + (LINE * len(operations) + 12 if operations else 0)
        d.box(x, y, width, height, CREAM, 4)
        d.box(x, y, width, 34, MINT, 4)
        d.text(x + width / 2, y + 18, name, 16, weight=600)
        top = y + 52
        for attribute in attributes:
            d.text(x + 12, top, f"- {attribute}", 13.5, "start")
            top += LINE
        if operations:
            d.path([(x, top - 6), (x + width, top - 6)], line=1)
            top += 10
            for operation in operations:
                d.text(x + 12, top, f"+ {operation}", 13.5, "start")
                top += LINE
        boxes[name] = (x, y, width, height)

    entity("Role", 30, 30, ["code: string", "label: string"], width=250)
    entity("Address", 30, 200, ["street: string", "postalCode: string", "city: string", "country: string"], width=250)
    entity("User", 390, 30,
           ["email: string", "password: string", "firstName: string", "lastName: string", "createdAt: DateTime",
            "bannedAt: ?DateTime", "deletedAt: ?DateTime"],
           ["ban(): void", "unban(): void", "isBanned(): bool", "isDeleted(): bool", "anonymize(): void"])
    entity("Conversation", 390, 480,
           ["subject: string", "contactName: string", "contactEmail: string", "createdAt: DateTime"],
           ["hasAccount(): bool", "getUnreadCount(): int"])
    entity("Message", 30, 480,
           ["content: string", "fromShop: bool", "createdAt: DateTime", "readAt: ?DateTime"],
           ["markAsRead(): void"], width=250)
    entity("CareTip", 30, 780, ["title: string", "content: string", "icon: string", "position: int"], width=250)
    entity("Order", 800, 30,
           ["reference: string", "createdAt: DateTime", "total: decimal", "shippingCost: decimal",
            "paymentId: ?string", "shippingName: string", "shippingStreet: string", "shippingPostalCode: string",
            "shippingCity: string", "shippingCountry: string"],
           ["addItem(plant, quantity): void", "isClosed(): bool", "anonymize(): void"])
    entity("OrderStatus", 800, 520, ["code: string", "label: string"])
    entity("OrderItem", 1190, 30, ["quantity: int", "unitPrice: decimal"], width=220)
    entity("PlantStatus", 1140, 300, ["code: string", "label: string"], width=220)
    entity("PlantPhoto", 1140, 520, ["path: string", "altText: string", "position: int"], width=220)
    entity("Plant", 1490, 30,
           ["price: decimal", "sizeCm: int", "stock: int", "summary: string", "createdAt: DateTime"],
           ["canBeOrdered(quantity): bool", "removeFromStock(quantity): void", "returnToStock(quantity): void"], 290)
    entity("Variety", 1490, 520, ["name: string", "description: string"], width=290)
    entity("Species", 1490, 780, ["name: string"], width=290)

    def link(points, labels, start=""):
        d.path(points, start=start)
        for x, y, content in labels:
            d.label(x, y, content, 13)

    link([(390, 80), (280, 80)], [(372, 66, "*"), (292, 66, "1")])
    link([(390, 250), (280, 250)], [(372, 236, "1"), (294, 236, "*")], "diamond")
    link([(540, 342), (540, 480)], [(566, 364, "0..1"), (554, 464, "*")])
    link([(390, 560), (280, 560)], [(372, 546, "1"), (300, 546, "1..*")], "diamond")
    link([(690, 120), (800, 120)], [(704, 106, "1"), (786, 106, "*")])
    link([(950, 363), (950, 520)], [(964, 382, "*"), (964, 504, "1")])
    link([(1100, 80), (1190, 80)], [(1120, 62, "1"), (1170, 62, "1..*")], "diamond")
    link([(1410, 80), (1490, 80)], [(1424, 64, "*"), (1478, 64, "1")])
    link([(1520, 258), (1520, 340), (1360, 340)], [(1534, 276, "*"), (1374, 326, "1")])
    link([(1570, 258), (1570, 420), (1420, 420), (1420, 570), (1360, 570)],
         [(1586, 284, "1"), (1380, 556, "0..6")], "diamond")
    link([(1660, 258), (1660, 520)], [(1674, 276, "*"), (1674, 504, "1")])
    link([(1635, 610), (1635, 780)], [(1649, 628, "*"), (1649, 764, "1")])
    d.text(800, 800, t("Full diamond: the part is deleted with its owner.", "Losange plein : l'élément est supprimé avec son propriétaire."), 14, "start")
    d.text(800, 828, t("Each class also has an identifier, except OrderItem: its order and its plant identify it.",
                       "Chaque classe a aussi un identifiant, sauf OrderItem, identifiée par sa commande et sa plante."), 14, "start")
    d.text(800, 856, t("The getters and setters are not shown.", "Les accesseurs ne sont pas représentés."), 14, "start")
    return d


def table(d, name, x, y, columns, width=200, color=MINT):
    """Columns starting with * are primary keys, with # foreign keys. Returns the height."""
    height = 34 + LINE * len(columns) + 10
    d.box(x, y, width, height, CREAM, 3)
    d.box(x, y, width, 32, color, 3)
    d.text(x + width / 2, y + 17, name, 15, weight=600)
    for index, column in enumerate(columns):
        key = column.startswith("*")
        d.text(x + 12, y + 48 + index * LINE, column.lstrip("*"), 13.5, "start", 600 if key else 400,
               style='text-decoration="underline"' if key else "")
    return height


def conceptual_model(t):
    d = Drawing(1800, 1000, t("Conceptual data model", "Modèle conceptuel de données"))

    def relation(x, y, name, attributes=()):
        height = 44 + 20 * len(attributes)
        d.box(x - 72, y - 22, 144, height, SAND, 22)
        d.text(x, y, name, 14, weight=600)
        for index, attribute in enumerate(attributes):
            d.text(x, y + 22 + index * 20, attribute, 13)

    def leg(points, cardinality, position):
        d.path(points)
        d.label(*position, cardinality, 13)

    table(d, "role", 30, 40, ["*id", "code", "label"])
    table(d, "user_account", 490, 40,
          ["*id", "email", "password", "first_name", "last_name", "created_at", "banned_at", "deleted_at"], 210)
    table(d, "address", 30, 330, ["*id", "street", "postal_code", "city", "country"])
    table(d, "conversation", 490, 620, ["*id", "subject", "contact_name", "contact_email", "created_at"], 210)
    table(d, "message", 30, 620, ["*id", "content", "from_shop", "created_at", "read_at"])
    table(d, "customer_order", 960, 40,
          ["*id", "reference", "created_at", "total", "shipping_cost", "payment_id", "shipping_name",
           "shipping_street", "shipping_postal_code", "shipping_city", "shipping_country"], 220)
    table(d, "order_status", 960, 620, ["*id", "code", "label"], 220)
    table(d, "plant", 1560, 40, ["*id", "price", "size_cm", "stock", "summary", "created_at"], 210)
    table(d, "plant_status", 1290, 400, ["*id", "code", "label"])
    table(d, "plant_photo", 1290, 800, ["*id", "path", "alt_text", "position"])
    table(d, "variety", 1560, 500, ["*id", "name", "description"], 210)
    table(d, "species", 1560, 860, ["*id", "name"], 210)
    table(d, "care_tip", 30, 840, ["*id", "title", "content", "icon", "position"])

    has, belongs = t("have", "avoir"), t("belong to", "appartenir")
    leg([(230, 90), (290, 90)], "0,n", (258, 76))
    leg([(434, 90), (490, 90)], "1,1", (462, 76))
    relation(362, 90, has)
    leg([(230, 380), (290, 290)], "1,1", (250, 320))
    leg([(434, 270), (490, 230)], "0,n", (466, 232))
    relation(362, 280, t("save", "enregistrer"))
    leg([(700, 110), (758, 110)], "0,n", (729, 96))
    leg([(902, 110), (960, 110)], "1,1", (931, 96))
    relation(830, 110, t("place", "passer"))
    leg([(595, 252), (595, 398)], "0,n", (614, 280))
    leg([(595, 442), (595, 620)], "0,1", (614, 595))
    relation(595, 420, t("open", "ouvrir"))
    leg([(230, 690), (290, 690)], "1,1", (258, 676))
    leg([(434, 690), (490, 690)], "1,n", (462, 676))
    relation(362, 690, t("contain", "contenir"))
    leg([(1070, 315), (1070, 438)], "1,1", (1089, 342))
    leg([(1070, 482), (1070, 620)], "0,n", (1089, 595))
    relation(1070, 460, t("be in", "se trouver"))
    leg([(1180, 110), (1298, 110)], "1,n", (1238, 96))
    leg([(1442, 110), (1560, 110)], "0,n", (1500, 96))
    relation(1370, 110, t("include", "contenir"), ["quantity", "unit_price"])
    leg([(1390, 400), (1390, 322)], "0,n", (1409, 380))
    leg([(1390, 278), (1390, 192), (1560, 192)], "1,1", (1530, 178))
    relation(1390, 300, t("be in", "se trouver"))
    leg([(1700, 210), (1700, 338)], "1,1", (1719, 236))
    leg([(1700, 382), (1700, 500)], "0,n", (1719, 478))
    relation(1700, 360, belongs)
    leg([(1700, 607), (1700, 708)], "1,1", (1719, 632))
    leg([(1700, 752), (1700, 860)], "0,n", (1719, 836))
    relation(1700, 730, belongs)
    leg([(1600, 210), (1600, 250), (1520, 250), (1520, 620), (1390, 620), (1390, 648)], "0,n", (1500, 560))
    leg([(1390, 692), (1390, 800)], "1,1", (1409, 776))
    relation(1390, 670, t("show", "illustrer"))
    return d


def logical_model(t):
    d = Drawing(1800, 1000, t("Logical data model", "Modèle logique de données"))
    table(d, "role", 30, 40, ["*id", "code", "label"])
    table(d, "user_account", 400, 40,
          ["*id", "email", "password", "first_name", "last_name", "created_at", "banned_at", "deleted_at", "#role_id"], 220)
    table(d, "address", 30, 250, ["*id", "street", "postal_code", "city", "country", "#user_id"])
    table(d, "conversation", 400, 520,
          ["*id", "subject", "contact_name", "contact_email", "created_at", "#user_id (NULL)"], 220)
    table(d, "message", 30, 520, ["*id", "content", "from_shop", "created_at", "read_at", "#conversation_id"])
    table(d, "care_tip", 30, 780, ["*id", "title", "content", "icon", "position"])
    table(d, "customer_order", 790, 40,
          ["*id", "reference", "created_at", "total", "shipping_cost", "payment_id", "shipping_name",
           "shipping_street", "shipping_postal_code", "shipping_city", "shipping_country", "#user_id", "#status_id"], 230)
    table(d, "order_status", 790, 520, ["*id", "code", "label"], 230)
    table(d, "order_item", 1180, 40, ["*#order_id", "*#plant_id", "quantity", "unit_price"])
    table(d, "plant_status", 1180, 290, ["*id", "code", "label"])
    table(d, "plant_photo", 1180, 520, ["*id", "path", "alt_text", "position", "#plant_id"])
    table(d, "plant", 1550, 40,
          ["*id", "price", "size_cm", "stock", "summary", "created_at", "#variety_id", "#status_id"], 220)
    table(d, "variety", 1550, 520, ["*id", "name", "description", "#species_id"], 220)
    table(d, "species", 1550, 780, ["*id", "name"], 220)

    def key(points, at_table, at_target):
        """The arrow goes from the foreign key to the table it names."""
        d.path(points, end="arrow")
        for x, y, content in (at_table, at_target):
            d.label(x, y, content, 13)

    key([(400, 80), (230, 80)], (382, 66, "n"), (248, 66, "1"))
    key([(230, 290), (400, 230)], (246, 270, "n"), (384, 222, "1"))
    key([(510, 520), (510, 275)], (524, 502, "n"), (528, 294, "1"))
    key([(230, 600), (400, 600)], (246, 586, "n"), (384, 586, "1"))
    key([(790, 110), (620, 110)], (774, 96, "n"), (638, 96, "1"))
    key([(905, 357), (905, 520)], (919, 376, "n"), (919, 502, "1"))
    key([(1180, 80), (1020, 80)], (1162, 66, "n"), (1038, 66, "1"))
    key([(1380, 80), (1550, 80)], (1396, 66, "n"), (1532, 66, "1"))
    key([(1550, 235), (1490, 235), (1490, 330), (1380, 330)], (1534, 221, "n"), (1398, 316, "1"))
    key([(1380, 580), (1460, 580), (1460, 420), (1590, 420), (1590, 252)], (1396, 566, "n"), (1604, 272, "1"))
    key([(1680, 252), (1680, 520)], (1694, 270, "n"), (1694, 502, "1"))
    key([(1660, 648), (1660, 780)], (1674, 668, "n"), (1674, 762, "1"))
    d.text(420, 860, t("Underlined: primary key. # : foreign key, with an arrow to the table it names.",
                       "Souligné : clé primaire. # : clé étrangère, avec une flèche vers la table désignée."), 14, "start")
    d.text(420, 888, t("The delivery address is copied on the order: the history never changes.",
                       "L'adresse de livraison est copiée dans la commande : l'historique ne change jamais."), 14, "start")
    return d
