"""Use case, sequence and activity diagrams. Each text is written in English and in French."""

from svg import CREAM, FOREST, MINT, SAND, Drawing

PLANT, CART, ACCOUNT, ORDER = "#CFEFD6", "#C6F1EA", "#F2DAEC", "#F9D8D2"
TIP, MESSAGE, CUSTOMER, PLANNED = "#FBF1BE", "#D5E3F8", "#DED9F6", "#FFFFFF"


def use_cases(t):
    d = Drawing(1800, 1000, t("Use cases", "Cas d'utilisation"))
    d.box(210, 20, 1380, 900, CREAM, 10)
    d.text(900, 45, "Edena Plants", 19, weight=600, color=FOREST)

    def case(x, y, label, color, planned=False):
        dash = ' stroke-dasharray="6 4"' if planned else ""
        d.add(f'<ellipse cx="{x}" cy="{y}" rx="128" ry="24" fill="{color}" stroke="{FOREST}" stroke-width="1.5"{dash}/>')
        d.text(x, y, label, 14, weight=500)

    def relation(source, target, kind):
        """Dashed arrow. Include points to the included case, extend to the extended case."""
        (x1, y1), (x2, y2) = source, target
        side = 128 if x2 > x1 else -128
        d.path([(x1 + side, y1), (x2 - side, y2)], end="open", dashed=True)
        d.label((x1 + x2) / 2, (y1 + y2) / 2 - 1, f"«{kind}»", 12, background=CREAM)

    left, middle, inner, right = 370, 735, 1070, 1430
    visitor = [
        (95, t("Browse the plants", "Parcourir les plantes"), PLANT),
        (155, t("View a plant", "Consulter une plante"), PLANT),
        (215, t("Manage the cart", "Gérer le panier"), CART),
        (275, t("Read the care tips", "Lire les conseils d'entretien"), TIP),
        (335, t("Contact the shop", "Contacter la boutique"), MESSAGE),
        (395, t("Create an account", "Créer un compte"), ACCOUNT),
        (455, t("Log in", "Se connecter"), ACCOUNT),
    ]
    customer = [
        (535, t("Place an order", "Passer une commande"), ORDER),
        (595, t("Follow my orders", "Suivre mes commandes"), ORDER),
        (655, t("Manage my profile", "Gérer mon profil"), ACCOUNT),
        (715, t("Manage my addresses", "Gérer mes adresses"), ACCOUNT),
        (775, t("Talk with the shop", "Échanger avec la boutique"), MESSAGE),
        (835, t("Delete my account", "Supprimer mon compte"), ACCOUNT),
        (893, t("Log out", "Se déconnecter"), ACCOUNT),
    ]
    admin = [
        (95, t("Manage the plants", "Gérer les plantes"), PLANT),
        (245, t("Manage the care tips", "Gérer les conseils"), TIP),
        (335, t("View the orders", "Consulter les commandes"), ORDER),
        (485, t("Answer the messages", "Répondre aux messages"), MESSAGE),
        (575, t("View the customers", "Consulter les clients"), CUSTOMER),
    ]
    for y, label, color in visitor:
        d.path([(115, 250), (left - 128, y)], line=1.2)
        case(left, y, label, color)
    for y, label, color in customer:
        d.path([(115, 700), (left - 128, y)], line=1.2)
        case(left, y, label, color)
    for y, label, color in admin:
        d.path([(1652, 320), (right + 128, y)], line=1.2)
        case(right, y, label, color)

    extensions = [
        (middle, 95, t("Filter, sort, search", "Filtrer, trier, rechercher"), PLANT, (left, 95)),
        (middle, 155, t("Add to the cart", "Ajouter au panier"), CART, (left, 155)),
        (inner, 95, t("Manage the photos", "Gérer les photos"), PLANT, (right, 95)),
        (inner, 170, t("Manage the varieties", "Gérer les variétés"), PLANT, (right, 95)),
        (inner, 335, t("Change the status", "Changer le statut"), ORDER, (right, 335)),
        (inner, 410, t("Cancel an order", "Annuler une commande"), ORDER, (right, 335)),
        (inner, 575, t("Ban or unban", "Bannir ou réactiver"), CUSTOMER, (right, 575)),
    ]
    for x, y, label, color, target in extensions:
        relation((x, y), target, "extend")
        case(x, y, label, color)

    for y, label, source in [
        (535, t("Choose an address", "Choisir une adresse"), 535),
        (835, t("Confirm the password", "Confirmer le mot de passe"), 835),
    ]:
        relation((left, source), (middle, y), "include")
        case(middle, y, label, ORDER if source == 535 else ACCOUNT)

    # Not available yet: the payment comes with the next version.
    relation((left, 535), (middle, 625), "include")
    case(middle, 625, t("Pay the order", "Payer la commande"), PLANNED, planned=True)
    relation((middle, 410), (inner, 410), "extend")
    case(middle, 410, t("Refund an order", "Rembourser une commande"), PLANNED, planned=True)
    d.path([(1685, 735), (middle, 735), (middle, 649)], line=1.2)
    d.path([(890, 735), (890, 480), (middle, 480), (middle, 434)], line=1.2)

    d.actor(75, 200, t("Visitor", "Visiteur"))
    d.actor(75, 650, t("Customer", "Client"))
    d.actor(1715, 270, t("Administrator", "Administrateur"))
    d.actor(1715, 710, t("Bank", "Banque"))
    # A customer can do everything a visitor does, and an administrator everything a customer does.
    d.path([(75, 630), (75, 305)], end="triangle")
    d.path([(1715, 375), (1715, 470), (1770, 470), (1770, 960), (75, 960), (75, 755)], end="triangle")
    d.box(1030, 840, 34, 20, PLANNED, 8, dashed=True)
    d.text(1076, 850, t("Dashed outline: planned with the payment", "Contour pointillé : prévu avec le paiement"), 13, "start")
    return d


def edit_plant_sequence(t):
    d = Drawing(1800, 1040, t("Sequence: edit a plant", "Séquence : modifier une plante"))
    admin, front, api, database = 110, 460, 840, 1200
    for x, name in [
        (admin, t("Administrator", "Administrateur")),
        (front, t("Front end (Vue)", "Front (Vue)")),
        (api, "API (Symfony)"),
        (database, t("Database (MySQL)", "Base (MySQL)")),
    ]:
        d.path([(x, 60), (x, 1025)], dashed=True, line=1.2)
        d.box(x - 85, 18, 170, 42, MINT, 6)
        d.text(x, 39, name, 15, weight=600)
    for x, top, bottom in [(front, 90, 440), (api, 130, 400), (database, 230, 290), (front, 490, 1005),
                           (api, 585, 965), (database, 690, 745), (database, 855, 915)]:
        d.box(x - 7, top, 14, bottom - top, SAND, line=1.2)

    def message(y, source, target, label, answer=False):
        direction = 1 if target > source else -1
        offset = 7 * direction
        start = source + (offset if source != admin else 0)
        stop = target - (offset if target != admin else 0)
        d.path([(start, y), (stop, y)], end="open" if answer else "arrow", dashed=answer)
        d.text((start + stop) / 2, y - 12, label, 13.5)

    def itself(y, x, label):
        d.path([(x + 7, y - 12), (x + 42, y - 12), (x + 42, y + 12), (x + 7, y + 12)], end="arrow")
        d.text(x + 52, y, label, 13.5, "start")

    message(100, admin, front, t("1. Open the plant", "1. Ouvrir la plante"))
    message(140, front, api, "2. GET /api/admin/plants/{id}")
    itself(185, api, t("3. Check the session and the role", "3. Vérifier la session et le rôle"))
    message(240, api, database, t("4. Read the plant (SELECT)", "4. Lire la plante (SELECT)"))
    message(285, database, api, t("5. Plant found", "5. Plante trouvée"), answer=True)
    message(390, api, front, t("6. 200 + plant (JSON)", "6. 200 + plante (JSON)"), answer=True)
    message(435, front, admin, t("7. Display the filled form", "7. Afficher le formulaire rempli"), answer=True)
    message(500, admin, front, t("8. Edit and save", "8. Modifier et enregistrer"))
    itself(545, front, t("9. Check the whole numbers", "9. Vérifier les nombres entiers"))
    message(595, front, api, "10. PUT /api/admin/plants/{id}")
    itself(640, api, t("11. Check the session and the role", "11. Vérifier la session et le rôle"))
    message(700, api, database, t("12. Read the plant (SELECT)", "12. Lire la plante (SELECT)"))
    message(740, database, api, t("13. Plant found", "13. Plante trouvée"), answer=True)
    itself(795, api, t("14. Validate the data", "14. Valider les données"))
    message(865, api, database, t("15. Save the changes (UPDATE)", "15. Enregistrer (UPDATE)"))
    message(910, database, api, t("16. Plant updated", "16. Plante modifiée"), answer=True)
    message(955, api, front, t("17. 200 + plant (JSON)", "17. 200 + plante (JSON)"), answer=True)
    message(1000, front, admin, t("18. Confirm the change", "18. Confirmer la modification"), answer=True)

    notes = [
        (t("Steps 3 and 11: access refused", "Étapes 3 et 11 : accès refusé"),
         t("a. No session: 401, then the login page\nb. Not an administrator: 403, then the account page\nThe scenario stops.",
           "a. Aucune session : 401, page de connexion\nb. Pas administrateur : 403, page du compte\nLe scénario s'arrête.")),
        (t("Steps 5 and 13: unknown plant", "Étapes 5 et 13 : plante inconnue"),
         t("The API answers 404, the front end shows\na message. The scenario stops.",
           "L'API répond 404, le front affiche\nun message. Le scénario s'arrête.")),
        (t("Step 9: a number is missing", "Étape 9 : un nombre est absent"),
         t("The message appears under the field.\nBack to step 8, nothing is sent.",
           "Le message s'affiche sous le champ.\nRetour à l'étape 8, rien n'est envoyé.")),
        (t("Step 14: invalid data", "Étape 14 : données invalides"),
         t("The API answers 422 with one message\nfor each field. Back to step 8.",
           "L'API répond 422 avec un message\npar champ. Retour à l'étape 8.")),
        (t("Steps 4, 12 and 15: database error", "Étapes 4, 12 et 15 : erreur de la base"),
         t("The API answers 500 without any detail.\nNothing is saved, the scenario stops.",
           "L'API répond 500 sans détail technique.\nRien n'est enregistré, le scénario s'arrête.")),
    ]
    y = 90
    for title, content in notes:
        height = 52 + 19 * len(content.split("\n"))
        d.box(1400, y, 375, height, CREAM, 8, line=1.2)
        d.text(1418, y + 22, title, 14, "start", 600, FOREST)
        d.text(1418, y + 42 + 9 * len(content.split("\n")), content, 13.5, "start")
        y += height + 26
    return d


def edit_plant_activity(t):
    d = Drawing(1800, 900, t("Activity: edit a plant", "Activité : modifier une plante"))
    lanes = [
        (20, 190, t("Administrator", "Administrateur")),
        (210, 250, t("Front end (Vue)", "Front (Vue)")),
        (460, 220, "API (Symfony)"),
        (680, 200, t("Database (MySQL)", "Base (MySQL)")),
    ]
    for index, (y, height, name) in enumerate(lanes):
        d.box(20, y, 1760, height, CREAM if index % 2 else "#FFFFFF", line=1.2)
        d.box(20, y, 44, height, SAND, line=1.2)
        d.text(42, y + height / 2, name, 15, weight=600, style=f'transform="rotate(-90 42 {y + height / 2})"')

    def action(x, y, label, color=MINT, width=150):
        d.box(x - width / 2, y - 27, width, 54, color, 14)
        d.text(x, y, label, 13.5)

    def decision(x, y):
        d.add(f'<path d="M{x - 18},{y} L{x},{y - 18} L{x + 18},{y} L{x},{y + 18} z" fill="{SAND}" stroke="{FOREST}" stroke-width="1.5"/>')

    def stop(x, y):
        """Flow final: this path ends, with an error."""
        d.add(f'<g stroke="{FOREST}" stroke-width="1.8" fill="#FFFFFF"><circle cx="{x}" cy="{y}" r="13"/>'
              f'<path d="M{x - 9},{y - 9} l18,18 M{x + 9},{y - 9} l-18,18"/></g>')

    def flow(*points):
        d.path(points, end="arrow")

    error = "#F9D8D2"
    admin, front_top, front, api, database = 130, 265, 395, 570, 780
    d.add(f'<circle cx="170" cy="60" r="11" fill="{FOREST}"/>')
    flow((170, 71), (170, admin - 27))
    action(170, admin, t("Open the plant", "Ouvrir la plante"))
    flow((170, admin + 27), (170, front - 27))
    action(170, front, t("Request the plant", "Demander la plante"))
    flow((170, front + 27), (170, api - 27))
    action(170, api, t("Check the session\nand the role", "Vérifier la session\net le rôle"))
    flow((245, api), (322, api))
    decision(340, api)
    flow((340, api - 18), (340, front + 27))
    d.label(340, api - 70, t("[refused]", "[refusé]"), background=CREAM)
    action(340, front, t("Show the login page\nor the account page", "Afficher la connexion\nou le compte"), error, 160)
    flow((340, front - 27), (340, front_top + 13))
    stop(340, front_top)
    flow((340, api + 18), (340, database - 27))
    d.label(340, api + 70, t("[allowed]", "[autorisé]"), background="#FFFFFF")
    action(340, database, t("Read the plant", "Lire la plante"))
    flow((415, database), (530, database), (530, front + 27))
    action(530, front, t("Display the\nfilled form", "Afficher le\nformulaire rempli"))
    flow((530, front - 27), (530, admin + 27))
    action(530, admin, t("Edit the information", "Modifier les\ninformations"))
    flow((605, admin), (675, admin))
    action(750, admin, t("Save", "Enregistrer"))
    flow((750, admin + 27), (750, front - 27))
    action(750, front, t("Check the\nwhole numbers", "Vérifier les\nnombres entiers"))
    flow((825, front), (902, front))
    decision(920, front)
    flow((920, front - 18), (920, front_top + 27))
    d.label(920, 342, t("[invalid]", "[invalide]"), background=CREAM)
    action(920, front_top, t("Show the error\nunder the field", "Afficher l'erreur\nsous le champ"), error)
    flow((920, front_top - 27), (920, 62), (530, 62), (530, admin - 27))
    flow((920, front + 18), (920, api), (990, api))
    d.label(920, 490, t("[valid]", "[valide]"), background="#FFFFFF")
    action(1070, api, t("Check the role, then\nvalidate the data", "Vérifier le rôle, puis\nvalider les données"), width=160)
    flow((1150, api), (1212, api))
    decision(1230, api)
    flow((1230, api - 18), (1230, front_top), (995, front_top))
    d.label(1230, 500, t("[invalid]", "[invalide]"), background="#FFFFFF")
    flow((1230, api + 18), (1230, database - 27))
    d.label(1230, api + 70, t("[valid]", "[valide]"), background="#FFFFFF")
    action(1230, database, t("Update the plant", "Modifier la plante"))
    flow((1305, database), (1420, database), (1420, api + 18))
    decision(1420, api)
    flow((1420, api - 18), (1420, front + 27))
    d.label(1420, 500, t("[error]", "[erreur]"), background="#FFFFFF")
    action(1420, front, t("Show an error\nmessage", "Afficher un message\nd'erreur"), error)
    flow((1420, front - 27), (1420, front_top + 13))
    stop(1420, front_top)
    flow((1438, api), (1650, api), (1650, front + 27))
    d.label(1545, api, t("[saved]", "[enregistré]"), background="#FFFFFF")
    action(1650, front, t("Confirm\nthe change", "Confirmer la\nmodification"))
    flow((1650, front - 27), (1650, admin + 15))
    d.add(f'<circle cx="1650" cy="{admin}" r="14" fill="#FFFFFF" stroke="{FOREST}" stroke-width="2"/>'
          f'<circle cx="1650" cy="{admin}" r="8" fill="{FOREST}"/>')
    return d


def site_map(t):
    d = Drawing(1800, 900, t("Site map", "Arborescence du site"))

    def page(x, y, label, path, color=CREAM, width=190):
        d.box(x - width / 2, y - 28, width, 56, color, 10)
        d.text(x, y - 9, label, 14, weight=600)
        d.text(x, y + 13, path, 12)

    def branch(x, y, children):
        """Links a page to its children, all on the same row."""
        row = children[0][1]
        middle = (y + row) / 2
        d.path([(x, y + 28), (x, middle)], line=1.2)
        d.path([(min([x] + [c[0] for c in children]), middle), (max([x] + [c[0] for c in children]), middle)], line=1.2)
        for child, top in children:
            d.path([(child, middle), (child, top - 28)], line=1.2)

    def column(x, first, children, color):
        """Links a page to its children, one under the other."""
        bottom = first + 80 * len(children)
        d.path([(x - 110, first), (x - 110, bottom)], line=1.2)
        d.path([(x - 110, first), (x - 95, first)], line=1.2)
        for index, (label, path) in enumerate(children):
            y = first + 80 * (index + 1)
            d.path([(x - 110, y), (x - 85, y)], line=1.2)
            page(x + 5, y, label, path, color, 180)

    d.box(660, 22, 26, 18, CREAM, 5)
    d.text(696, 31, t("Public", "Public"), 13, "start")
    d.box(770, 22, 26, 18, MINT, 5)
    d.text(806, 31, t("Customer", "Client connecté"), 13, "start")
    d.box(950, 22, 26, 18, "#F9D8D2", 5)
    d.text(986, 31, t("Administrator", "Administrateur"), 13, "start")

    page(900, 100, t("Home", "Accueil"), "/", SAND)
    top = 250
    tops = [130, 350, 570, 790, 1010, 1230, 1450, 1670]
    branch(900, 100, [(x, top) for x in tops])
    page(tops[0], top, t("Care tips", "Conseils"), "/conseils")
    page(tops[1], top, t("Shop", "Boutique"), "/boutique")
    page(tops[2], top, t("Pre-order", "Précommande"), "/precommande")
    page(tops[3], top, "Contact", "/contact")
    page(tops[4], top, t("Cart", "Panier"), "/panier")
    page(tops[5], top, t("Log in, sign up", "Connexion, inscription"), "/connexion")
    page(tops[6], top, t("My account", "Mon compte"), "/compte", MINT)
    page(tops[7], top, "Administration", "/admin", "#F9D8D2")

    d.path([(350, 278), (350, 330), (570, 330), (570, 278)], line=1.2)
    d.path([(460, 330), (460, 372)], line=1.2)
    page(460, 400, t("Plant", "Fiche plante"), "/plantes/{id}")
    d.path([(1010, 278), (1010, 372)], line=1.2)
    page(1010, 400, t("Checkout", "Validation"), "/commande", MINT)

    column(tops[6], top, [
        (t("My information", "Mes informations"), "/compte/informations"),
        (t("My addresses", "Mes adresses"), "/compte/adresses"),
        (t("My orders", "Mes commandes"), "/compte/commandes"),
        (t("One order", "Une commande"), "/compte/commandes/{ref}"),
        (t("My messages", "Mes messages"), "/compte/messages"),
        (t("One conversation", "Une conversation"), "/compte/messages/{id}"),
    ], MINT)
    column(tops[7], top, [
        (t("Plants", "Plantes"), "/admin/plantes"),
        (t("One plant", "Une plante"), "/admin/plantes/{id}"),
        (t("Orders", "Commandes"), "/admin/commandes"),
        (t("Messages", "Messages"), "/admin/messages"),
        (t("Customers", "Clients"), "/admin/clients"),
        (t("Care tips", "Conseils"), "/admin/conseils"),
    ], "#F9D8D2")

    d.text(130, 560, t("Footer of each page", "Pied de page"), 14, weight=600, color=FOREST)
    page(130, 620, t("Terms of sale", "CGUV"), "/cguv")
    page(350, 620, t("Legal notice", "Mentions légales"), "/mentions-legales")
    page(570, 620, t("Cookies and privacy", "Cookies et données"), "/cookies")
    page(790, 620, t("Page not found", "Page introuvable"), t("any other address", "toute autre adresse"))
    return d
