# Diagrams

The diagrams are drawn by a small Python script, so a change is readable in a pull request:

```sh
python3 docs/diagrams/build.py
```

It writes the English version here and the French version in `docs/presentation/diagrams`.
Edit the texts and the positions in `behaviour.py` and `data.py`.

## Use cases

![Use cases](use-cases.svg)

## Site map

![Site map](site-map.svg)

## Edit a plant: sequence

![Sequence diagram](sequence-edit-plant.svg)

## Edit a plant: activity

![Activity diagram](activity-edit-plant.svg)

## Classes

![Class diagram](classes.svg)

## Conceptual data model

![Conceptual data model](conceptual-data-model.svg)

## Logical data model

![Logical data model](logical-data-model.svg)

## What changed since the first version

| Diagram | Correction |
| --- | --- |
| Use cases | The customer inherits from the visitor, and the administrator from the customer: no link is drawn twice |
| Use cases | `include` and `extend` arrows have a single direction |
| Use cases | Added: contact the shop, follow an order, log out, filter and search. The administrator could read messages that nobody could send |
| Use cases | Payment and refund are marked as planned |
| Sequence | The actor is the administrator, and the system is split into front end, API and database |
| Sequence | Added: the check of the session and of the role, before any reading |
| Sequence | The alternative scenarios have the numbers of the steps they describe. The one about a password is gone |
| Sequence | The plant is read before it is compared and updated |
| Activity | Each decision has its conditions, and each error leads to a message |
| Classes | New diagram |
| Data models | English names, stock, several photos for each plant, species separated from the variety, conversations, care tips, delivery address copied on the order |
