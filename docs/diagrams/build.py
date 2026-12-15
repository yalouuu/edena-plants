"""Draws the diagrams of the project as SVG files: python3 docs/diagrams/build.py

The English version is for the documentation, the French one for the presentation.
"""

from pathlib import Path

import behaviour
import data

HERE = Path(__file__).parent
DIAGRAMS = {
    "use-cases": behaviour.use_cases,
    "sequence-edit-plant": behaviour.edit_plant_sequence,
    "activity-edit-plant": behaviour.edit_plant_activity,
    "site-map": behaviour.site_map,
    "classes": data.classes,
    "conceptual-data-model": data.conceptual_model,
    "logical-data-model": data.logical_model,
}

for name, draw in DIAGRAMS.items():
    draw(lambda english, french: english).save(HERE / f"{name}.svg")
    draw(lambda english, french: french).save(HERE.parent / "presentation" / "diagrams" / f"{name}.svg")
